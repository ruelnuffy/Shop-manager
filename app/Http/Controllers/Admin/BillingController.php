<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Show the merchant's current subscription status and Paystack plan checkout options.
     */
    public function index(): View
    {
        $tenant = app(CurrentTenant::class)->get();
        $plans = config('services.paystack.plans', []);

        return view('admin.billing.index', [
            'tenant' => $tenant,
            'plans' => $plans,
        ]);
    }

    /**
     * Initialize a Paystack subscription payment for the authenticated merchant's store.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:starter,pro,enterprise'],
            'billing_cycle' => ['nullable', 'string', 'in:monthly,annual'],
        ]);

        $tenant = app(CurrentTenant::class)->get();
        $user = $request->user();

        if (! $tenant || ! $user) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Unable to identify your store for billing.');
        }

        $cycle = $validated['billing_cycle'] ?? 'monthly';
        $checkoutUrl = self::initializePaystackCheckout($tenant, $user, $validated['plan'], $cycle);

        if (! $checkoutUrl) {
            return redirect()->route('admin.billing.index')
                ->with('error', 'Could not connect to Paystack right now. Please try again in a moment.');
        }

        return redirect()->away($checkoutUrl);
    }

    /**
     * Handle Paystack callback after subscription checkout and activate the tenant immediately.
     */
    public function callback(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        if ($reference === '') {
            return redirect()->route('admin.billing.index')
                ->with('error', 'Missing Paystack payment reference.');
        }

        $secretKey = (string) config('services.paystack.secret_key');
        $paymentUrl = rtrim((string) config('services.paystack.payment_url', 'https://api.paystack.co'), '/');

        try {
            $response = Http::withToken($secretKey)
                ->timeout(20)
                ->get("{$paymentUrl}/transaction/verify/".urlencode($reference));

            $body = $response->json();
            if (! $response->successful() || ! ($body['status'] ?? false)) {
                return redirect()->route('admin.billing.index')
                    ->with('error', 'Unable to verify your Paystack payment. Please contact support if you were debited.');
            }

            $data = $body['data'] ?? [];
            if (($data['status'] ?? '') !== 'success') {
                return redirect()->route('admin.billing.index')
                    ->with('error', 'Payment was not completed. Please try again.');
            }

            $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
            $tenantId = $metadata['tenant_id'] ?? app(CurrentTenant::class)->id();
            $tenant = $tenantId ? Tenant::find($tenantId) : null;

            if (! $tenant) {
                return redirect()->route('admin.billing.index')
                    ->with('error', 'Could not match this payment to your store.');
            }

            $plan = (string) ($metadata['plan'] ?? $tenant->plan ?? 'starter');
            if (! in_array($plan, ['starter', 'pro', 'enterprise'], true)) {
                $plan = 'starter';
            }
            $cycle = ($metadata['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';

            self::activateTenantSubscription($tenant, $plan, $cycle, $reference);

            return redirect()->route('admin.dashboard')
                ->with('success', 'Payment successful! Your '.strtoupper($plan).' plan is now active and all store features are unlocked.');
        } catch (\Throwable $e) {
            Log::error('Paystack subscription callback verification failed', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.billing.index')
                ->with('error', 'We could not verify your payment right now. If you were debited, your store will activate automatically once Paystack confirms.');
        }
    }

    /**
     * Initialize a Paystack subscription transaction and return the authorization URL.
     */
    public static function initializePaystackCheckout(Tenant $tenant, User $user, string $plan, string $cycle = 'monthly'): ?string
    {
        $plan = in_array($plan, ['starter', 'pro', 'enterprise'], true) ? $plan : 'starter';
        $cycle = $cycle === 'annual' ? 'annual' : 'monthly';
        $planConfig = config("services.paystack.plans.{$plan}.{$cycle}");

        if (! is_array($planConfig) || empty($planConfig['code'])) {
            return null;
        }

        $secretKey = (string) config('services.paystack.secret_key');
        $paymentUrl = rtrim((string) config('services.paystack.payment_url', 'https://api.paystack.co'), '/');
        $reference = 'SUB-'.$tenant->id.'-'.strtoupper(Str::random(10));

        try {
            $response = Http::withToken($secretKey)
                ->timeout(20)
                ->post("{$paymentUrl}/transaction/initialize", [
                    'email' => $user->email,
                    'amount' => (int) $planConfig['amount'],
                    'plan' => $planConfig['code'],
                    'currency' => 'NGN',
                    'reference' => $reference,
                    'callback_url' => route('admin.billing.callback'),
                    'metadata' => [
                        'type' => 'platform_subscription',
                        'tenant_id' => $tenant->id,
                        'user_id' => $user->id,
                        'plan' => $plan,
                        'billing_cycle' => $cycle,
                    ],
                ]);

            $body = $response->json();
            if ($response->successful() && ($body['status'] ?? false) && ! empty($body['data']['authorization_url'])) {
                return (string) $body['data']['authorization_url'];
            }

            Log::warning('Paystack subscription initialize returned error', [
                'tenant_id' => $tenant->id,
                'plan' => $plan,
                'cycle' => $cycle,
                'status' => $response->status(),
                'body' => $body,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Paystack subscription initialize exception', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Activate or renew a tenant subscription idempotently for a given Paystack reference.
     */
    public static function activateTenantSubscription(Tenant $tenant, string $plan, string $cycle, string $reference): void
    {
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        $lastRef = data_get($settings, 'subscription.last_reference');

        if ($lastRef === $reference && $tenant->status === 'active') {
            return;
        }

        $baseDate = ($tenant->subscription_expires_at && $tenant->subscription_expires_at->isFuture())
            ? $tenant->subscription_expires_at->copy()
            : now();

        $newExpiry = $cycle === 'annual' ? $baseDate->addYear() : $baseDate->addMonth();

        data_set($settings, 'subscription', [
            'billing_cycle' => $cycle,
            'last_reference' => $reference,
            'last_paid_at' => now()->toIso8601String(),
            'plan_code' => config("services.paystack.plans.{$plan}.{$cycle}.code"),
        ]);

        $tenant->update([
            'plan' => $plan,
            'status' => 'active',
            'subscription_started_at' => $tenant->subscription_started_at ?? now(),
            'subscription_expires_at' => $newExpiry,
            'settings' => $settings,
        ]);

        $planAmountKobo = (int) config("services.paystack.plans.{$plan}.{$cycle}.amount", 0);
        $owner = User::withoutTenancy()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'admin')
            ->oldest()
            ->first();

        SubscriptionPayment::firstOrCreate(
            ['reference' => $reference],
            [
                'tenant_id' => $tenant->id,
                'user_id' => $owner?->id,
                'recorded_by' => null,
                'payer_name' => $owner?->name ?? $tenant->name,
                'payer_email' => $owner?->email,
                'payer_phone' => $owner?->phone,
                'plan' => $plan,
                'billing_cycle' => $cycle,
                'amount' => $planAmountKobo > 0 ? ($planAmountKobo / 100) : 0,
                'payment_channel' => 'paystack',
                'paid_at' => now(),
                'notes' => 'Auto-recorded from Paystack checkout',
            ]
        );
    }
}

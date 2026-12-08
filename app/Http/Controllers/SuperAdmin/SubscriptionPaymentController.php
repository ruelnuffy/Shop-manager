<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SubscriptionPaymentController extends Controller
{
    /**
     * Display all recorded platform subscription payments (Paystack & WhatsApp).
     */
    public function index(Request $request): View
    {
        $totalRevenue = (float) SubscriptionPayment::sum('amount');
        $totalPaymentsCount = SubscriptionPayment::count();
        $paystackCount = SubscriptionPayment::where('payment_channel', 'paystack')->count();
        $paystackRevenue = (float) SubscriptionPayment::where('payment_channel', 'paystack')->sum('amount');
        $whatsappCount = SubscriptionPayment::where('payment_channel', 'whatsapp')->count();
        $whatsappRevenue = (float) SubscriptionPayment::where('payment_channel', 'whatsapp')->sum('amount');

        $query = SubscriptionPayment::with(['tenant', 'user', 'recorder'])
            ->latest('paid_at')
            ->latest('id');

        if ($channel = $request->input('channel')) {
            if (in_array($channel, ['paystack', 'whatsapp'], true)) {
                $query->where('payment_channel', $channel);
            }
        }

        if ($plan = $request->input('plan')) {
            if ($plan !== 'all') {
                $query->where('plan', $plan);
            }
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('payer_name', 'like', "%{$search}%")
                    ->orWhere('payer_email', 'like', "%{$search}%")
                    ->orWhere('payer_phone', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            });
        }

        $payments = $query->paginate(20)->withQueryString();

        $tenants = Tenant::with([
            'users' => fn ($q) => $q->withoutTenancy()->where('role', 'admin')->oldest(),
        ])->orderBy('name')->get();

        $tenantOptions = $tenants->map(function (Tenant $tenant): array {
            $owner = $tenant->users->first();

            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'plan' => in_array($tenant->plan, ['starter', 'pro', 'enterprise'], true) ? $tenant->plan : 'starter',
                'status' => $tenant->status,
                'owner_id' => $owner?->id,
                'owner_name' => $owner?->name ?? $tenant->name,
                'owner_email' => $owner?->email ?? '',
                'owner_phone' => $owner?->phone ?? '',
            ];
        })->values();

        return view('super-admin.payments.index', compact(
            'payments',
            'totalRevenue',
            'totalPaymentsCount',
            'paystackCount',
            'paystackRevenue',
            'whatsappCount',
            'whatsappRevenue',
            'tenantOptions'
        ));
    }

    /**
     * Record a manual or verified subscription payment (Paystack or WhatsApp).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_email' => ['nullable', 'string', 'email', 'max:255'],
            'payer_phone' => ['nullable', 'string', 'max:40'],
            'plan' => ['required', 'string', 'in:starter,pro,enterprise,standard'],
            'billing_cycle' => ['required', 'string', 'in:monthly,annual'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_channel' => ['required', 'string', 'in:paystack,whatsapp'],
            'reference' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'activate_store' => ['nullable', 'boolean'],
        ]);

        $tenant = ! empty($validated['tenant_id'])
            ? Tenant::find($validated['tenant_id'])
            : null;

        $linkedUserId = null;
        if ($tenant) {
            $linkedUserId = User::withoutTenancy()
                ->where('tenant_id', $tenant->id)
                ->where('role', 'admin')
                ->oldest()
                ->value('id');
        }

        $paidAt = ! empty($validated['paid_at'])
            ? Carbon::parse($validated['paid_at'])
            : now();

        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant?->id,
            'user_id' => $linkedUserId,
            'recorded_by' => Auth::id(),
            'payer_name' => trim($validated['payer_name']),
            'payer_email' => ! empty($validated['payer_email']) ? strtolower(trim($validated['payer_email'])) : null,
            'payer_phone' => ! empty($validated['payer_phone']) ? trim($validated['payer_phone']) : null,
            'plan' => $validated['plan'],
            'billing_cycle' => $validated['billing_cycle'],
            'amount' => $validated['amount'],
            'payment_channel' => $validated['payment_channel'],
            'reference' => ! empty($validated['reference']) ? trim($validated['reference']) : null,
            'paid_at' => $paidAt,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        $activatedNote = '';
        if ($tenant && $request->boolean('activate_store')) {
            $baseDate = ($tenant->subscription_expires_at && $tenant->subscription_expires_at->isFuture())
                ? $tenant->subscription_expires_at->copy()
                : $paidAt->copy();

            $newExpiry = $validated['billing_cycle'] === 'annual'
                ? $baseDate->addYear()
                : $baseDate->addMonth();

            $settings = is_array($tenant->settings) ? $tenant->settings : [];
            data_set($settings, 'subscription', array_merge(
                is_array(data_get($settings, 'subscription')) ? data_get($settings, 'subscription') : [],
                [
                    'billing_cycle' => $validated['billing_cycle'],
                    'last_reference' => $payment->reference,
                    'last_paid_at' => $paidAt->toIso8601String(),
                    'last_channel' => $payment->payment_channel,
                ]
            ));

            $tenant->update([
                'plan' => $validated['plan'],
                'status' => 'active',
                'subscription_started_at' => $tenant->subscription_started_at ?? $paidAt,
                'subscription_expires_at' => $newExpiry,
                'expiry_reminder_sent_at' => null,
                'settings' => $settings,
            ]);

            $activatedNote = " Store '{$tenant->name}' is now active until {$newExpiry->format('M d, Y')}.";
        }

        $channelLabel = $payment->payment_channel === 'whatsapp' ? 'WhatsApp' : 'Paystack';

        return redirect()
            ->route('super-admin.payments.index')
            ->with('status', "Recorded {$channelLabel} payment of ₦".number_format((float) $payment->amount, 2)." for {$payment->payer_name}.{$activatedNote}");
    }

    /**
     * Delete a recorded subscription payment entry.
     */
    public function destroy(SubscriptionPayment $payment): RedirectResponse
    {
        $payerName = $payment->payer_name;
        $payment->delete();

        return back()->with('status', "Removed payment record for {$payerName}.");
    }
}

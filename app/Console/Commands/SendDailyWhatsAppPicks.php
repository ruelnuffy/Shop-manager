<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\WhatsAppDailyPostService;
use Illuminate\Console\Command;

class SendDailyWhatsAppPicks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:send-daily-picks {--tenant= : Optional tenant slug or ID} {--force : Re-send even if already notified today}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pick daily storefront products for each active store and email admins a ready-to-post WhatsApp link';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppDailyPostService $service): int
    {
        $force = (bool) $this->option('force');
        $tenantFilter = $this->option('tenant');
        $sentCount = 0;

        $tenants = Tenant::where('status', 'active')
            ->when(filled($tenantFilter), function ($q) use ($tenantFilter) {
                if (ctype_digit((string) $tenantFilter)) {
                    $q->where('id', (int) $tenantFilter);
                } else {
                    $q->where('slug', $tenantFilter);
                }
            })
            ->get();

        foreach ($tenants as $tenant) {
            $post = $service->getOrCreateForDate($tenant, now());

            if (! $force && $post->notified_at !== null) {
                continue;
            }

            if ($service->sendDailyReadyNotification($tenant, $post)) {
                $sentCount++;
            }
        }

        $this->info("Sent daily WhatsApp post notifications to {$sentCount} store(s).");

        return self::SUCCESS;
    }
}

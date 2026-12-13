<?php

use App\Models\OcrImportBatch;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared hosting / cPanel worker: executes queue jobs every minute with 50s max-time to prevent process overlap.
// Running in-process via Schedule::call keeps the parent PHP CLI flags (e.g. -d open_basedir="") on shared hosting.
Schedule::call(fn () => Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50]))
    ->name('queue-work-every-minute')
    ->everyMinute()
    ->withoutOverlapping(10);

// Reap OCR import batches stuck in processing for more than 10 minutes
Artisan::command('ocr:reap-stuck-batches', function () {
    $threshold = now()->subMinutes(10);
    $stuckBatches = OcrImportBatch::withoutGlobalScopes()
        ->where('status', 'processing')
        ->where('updated_at', '<', $threshold)
        ->get();

    foreach ($stuckBatches as $batch) {
        $batch->update([
            'status' => 'failed',
            'error_message' => 'OCR processing timed out after 10 minutes. The worker process may have died or stalled.',
        ]);
    }

    $this->info("Reaped {$stuckBatches->count()} stuck OCR import batches.");
})->purpose('Reap OCR import batches stuck in processing for more than 10 minutes');

Schedule::call(fn () => Artisan::call('ocr:reap-stuck-batches'))
    ->name('ocr-reap-stuck-batches')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

Schedule::call(fn () => Artisan::call('subscriptions:check-expirations'))
    ->name('subscriptions-check-expirations')
    ->dailyAt('09:00')
    ->withoutOverlapping(10);

Schedule::call(fn () => Artisan::call('whatsapp:send-daily-picks'))
    ->name('whatsapp-send-daily-picks')
    ->dailyAt('08:30')
    ->withoutOverlapping(10);

Artisan::command('app:test-cron-email {email}', function (string $email) {
    Mail::raw(
        'ShopManager cPanel cron job test succeeded at '.now()->toDateTimeString(),
        function ($message) use ($email) {
            $message->to($email)->subject('ShopManager cPanel Cron Test');
        }
    );
    Log::info("cPanel cron test email sent to {$email}");
    $this->info("Sent test email to {$email}");
})->purpose('Send a one-off cron verification email');

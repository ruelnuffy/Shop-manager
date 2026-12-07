<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MerchantStoreSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public User $user,
        public Tenant $tenant,
        public string $temporaryPassword,
        public ?string $paymentUrl = null,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $platformName = config('app.platform_name', 'ShopManager');

        return new Envelope(
            subject: "Welcome to {$platformName}! Your {$this->tenant->name} Store is Ready",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $baseUrl = rtrim((string) config('app.url', 'https://shopmanager.name.ng'), '/');

        return new Content(
            view: 'emails.merchant-store-setup',
            with: [
                'platformName' => config('app.platform_name', 'ShopManager'),
                'loginUrl' => $baseUrl.'/login',
                'billingUrl' => $baseUrl.'/admin/billing',
                'paymentUrl' => $this->paymentUrl,
                'storefrontUrl' => $baseUrl.'/s/'.$this->tenant->slug,
                'logoUrl' => $baseUrl.'/images/shopmanager-logo.png',
                'instagramUrl' => 'https://www.instagram.com/shopmanager19/',
                'twitterUrl' => 'https://x.com/ShopManager19',
                'whatsappSupportUrl' => 'https://wa.me/2349046686176',
                'supportEmail' => 'info@shopmanager.name.ng',
            ],
        );
    }
}

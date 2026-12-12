<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteVisit extends Model
{
    protected $fillable = [
        'tenant_id',
        'session_id',
        'ip_address',
        'path',
        'referer',
        'user_agent',
        'visited_on',
    ];

    protected function casts(): array
    {
        return [
            'visited_on' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Parse user_agent into human-readable device, OS, and browser details.
     *
     * @return array{device: string, os: string, browser: string, is_bot: bool}
     */
    public function deviceSummary(): array
    {
        $ua = trim((string) $this->user_agent);
        if ($ua === '') {
            return [
                'device' => 'Unknown Device',
                'os' => 'Unknown OS',
                'browser' => 'Unknown',
                'is_bot' => false,
            ];
        }

        $isBot = (bool) preg_match('/bot|crawl|spider|slurp|curl|wget|headless|uptime|monitor/i', $ua);

        $os = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Other OS',
        };

        $device = match (true) {
            $isBot => 'Bot / Crawler',
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') && preg_match('/;\s*([^;)]+?)\s+Build\//i', $ua, $m) === 1 => trim($m[1]),
            str_contains($ua, 'Android') && str_contains($ua, 'Mobile') => 'Android Phone',
            str_contains($ua, 'Android') => 'Android Tablet',
            str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows PC',
            str_contains($ua, 'Linux') => 'Linux PC',
            default => 'Unknown Device',
        };

        $browser = match (true) {
            str_contains($ua, 'WhatsApp') => 'WhatsApp',
            str_contains($ua, 'Instagram') => 'Instagram',
            str_contains($ua, 'FBAN') || str_contains($ua, 'FBAV') => 'Facebook App',
            str_contains($ua, 'Edg/') || str_contains($ua, 'EdgA/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        return [
            'device' => $device,
            'os' => $os,
            'browser' => $browser,
            'is_bot' => $isBot,
        ];
    }

    /**
     * Resolve a clean human-readable traffic source label from the referer URL.
     */
    public function sourceLabel(): string
    {
        $referer = trim((string) $this->referer);
        if ($referer === '') {
            return 'Direct';
        }

        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        if ($host === '') {
            return 'Direct';
        }

        return match (true) {
            str_contains($host, 'whatsapp') || str_contains($host, 'wa.me') => 'WhatsApp',
            str_contains($host, 'instagram') || $host === 'l.instagram.com' => 'Instagram',
            str_contains($host, 'facebook') || str_contains($host, 'fb.com') || $host === 'lm.facebook.com' => 'Facebook',
            str_contains($host, 'tiktok') => 'TikTok',
            str_contains($host, 'google.') => 'Google',
            str_contains($host, 't.co') || str_contains($host, 'twitter') || $host === 'x.com' => 'X / Twitter',
            default => $host,
        };
    }
}

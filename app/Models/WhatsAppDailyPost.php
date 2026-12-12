<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppDailyPost extends Model
{
    use BelongsToTenant;

    protected $table = 'whatsapp_daily_posts';

    protected $fillable = [
        'tenant_id',
        'post_date',
        'product_ids',
        'posted_product_ids',
        'notified_at',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'post_date' => 'date',
            'product_ids' => 'array',
            'posted_product_ids' => 'array',
            'notified_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isProductPosted(int $productId): bool
    {
        return in_array($productId, $this->posted_product_ids ?? [], true);
    }
}

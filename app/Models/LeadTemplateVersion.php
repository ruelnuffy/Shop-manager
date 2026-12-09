<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadTemplateVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'lead_template_id',
        'title',
        'body',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LeadTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(LeadTemplate::class, 'lead_template_id');
    }
}

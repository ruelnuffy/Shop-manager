<?php

namespace App\Models;

use Database\Factories\LeadTemplateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadTemplate extends Model
{
    /** @use HasFactory<LeadTemplateFactory> */
    use HasFactory;

    public const MAX_VERSION_HISTORY = 5;

    protected $fillable = [
        'step_key',
        'title',
        'body',
        'sort_order',
        'is_active',
        'is_favorite',
        'usage_count',
    ];

    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
        'is_favorite' => false,
        'usage_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_favorite' => 'boolean',
            'usage_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<LeadTemplateVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(LeadTemplateVersion::class)->orderByDesc('id');
    }

    /**
     * Record a snapshot before editing and keep only the latest 5 versions.
     */
    public function recordVersion(string $title, string $body): LeadTemplateVersion
    {
        $version = $this->versions()->create([
            'title' => $title,
            'body' => $body,
        ]);

        $keepIds = $this->versions()
            ->limit(self::MAX_VERSION_HISTORY)
            ->pluck('id')
            ->all();

        if ($keepIds !== []) {
            $this->versions()->whereNotIn('id', $keepIds)->delete();
        }

        return $version;
    }

    /**
     * @param  Builder<LeadTemplate>  $query
     * @return Builder<LeadTemplate>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<LeadTemplate>  $query
     * @return Builder<LeadTemplate>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Order with favorite scripts pinned to the top, then by sort_order.
     *
     * @param  Builder<LeadTemplate>  $query
     * @return Builder<LeadTemplate>
     */
    public function scopeOrderedForScripts(Builder $query): Builder
    {
        return $query->orderByDesc('is_favorite')->orderBy('sort_order')->orderBy('id');
    }
}

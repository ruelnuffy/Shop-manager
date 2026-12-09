<?php

namespace App\Models;

use App\Enums\LeadActivityType;
use App\Enums\LeadStage;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'business_name',
        'phone',
        'source',
        'stage',
        'pain_point',
        'tool_they_used',
        'price_quoted',
        'amount_paid',
        'next_follow_up_at',
        'notes',
    ];

    protected $attributes = [
        'stage' => 'new',
        'price_quoted' => 5000,
        'amount_paid' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => LeadStage::class,
            'price_quoted' => 'integer',
            'amount_paid' => 'integer',
            'next_follow_up_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<LeadActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function logActivity(LeadActivityType $type, string $body): LeadActivity
    {
        return $this->activities()->create([
            'type' => $type,
            'body' => $body,
        ]);
    }

    /**
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    public function scopeDueToday(Builder $query): Builder
    {
        return $query->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<=', now());
    }

    /**
     * @param  Builder<Lead>  $query
     * @return Builder<Lead>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $nested) use ($like): void {
            $nested->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('business_name', 'like', $like);
        });
    }

    public function isOverdue(): bool
    {
        return $this->next_follow_up_at !== null && $this->next_follow_up_at->isPast();
    }
}

<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 1日分の記録 */
class Day extends Model
{
    protected $fillable = ['date', 'pass_score'];

    protected $attributes = ['released_count' => 0];

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'pass_score' => 'integer',
            'released_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DayItem::class);
    }

    public function worries(): HasMany
    {
        return $this->hasMany(Worry::class);
    }

    /** チェックした項目の合計 + 流したぶん（1日の上限あり） */
    public function score(): int
    {
        return (int) $this->items->where('is_checked', true)->sum('points')
            + min($this->released_count, config('diary.release_max_points'));
    }

    public function isPassed(): bool
    {
        return $this->score() >= $this->pass_score;
    }
}

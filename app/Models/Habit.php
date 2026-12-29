<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\RepeatType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** いつもの項目 */
class Habit extends Model
{
    protected $fillable = ['title', 'points', 'repeat_type', 'on_date'];

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'points' => 'integer',
            'repeat_type' => RepeatType::class,
            'on_date' => DateOnly::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appliesTo(CarbonInterface $date): bool
    {
        return $this->repeat_type->matches($date, $this->on_date);
    }
}

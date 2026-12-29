<?php

namespace App\Models\Concerns;

use App\Models\Day;
use App\Models\Habit;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** User モデルに use して使う */
trait HasDiary
{
    public function initializeHasDiary(): void
    {
        $this->mergeCasts([
            'pass_score' => 'integer',
            'monthly_mail_enabled' => 'boolean',
        ]);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(Day::class);
    }
}

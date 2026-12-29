<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** その日の項目 */
class DayItem extends Model
{
    protected $fillable = ['title', 'points', 'is_checked'];

    protected $attributes = ['is_checked' => false];

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'points' => 'integer',
            'is_checked' => 'boolean',
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(Day::class);
    }
}

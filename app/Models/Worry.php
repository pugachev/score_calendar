<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** まだ流していないモヤモヤ */
class Worry extends Model
{
    protected $fillable = ['body'];

    protected function casts(): array
    {
        return ['body' => 'encrypted'];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(Day::class);
    }
}

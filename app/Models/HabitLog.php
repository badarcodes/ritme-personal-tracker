<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'habit_id',
    'log_date',
    'is_completed',
    'notes',
])]
class HabitLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'is_completed' => 'boolean',
        ];
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}

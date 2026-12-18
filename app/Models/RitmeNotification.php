<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'dedupe_key',
    'title',
    'message',
    'action_url',
    'read_at',
])]
class RitmeNotification extends Model
{
    use HasFactory;

    public const TYPE_GOAL_DEADLINE = 'goal_deadline';
    public const TYPE_TASK_PENDING = 'task_pending';
    public const TYPE_HABIT_REMINDER = 'habit_reminder';
    public const TYPE_MONTHLY_REVIEW = 'monthly_review';

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function iconName(): string
    {
        return match ($this->type) {
            self::TYPE_GOAL_DEADLINE => 'target',
            self::TYPE_TASK_PENDING => 'check-square',
            self::TYPE_HABIT_REMINDER => 'flame',
            self::TYPE_MONTHLY_REVIEW => 'bar-chart-3',
            default => 'bell',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this->type) {
            self::TYPE_GOAL_DEADLINE => 'bg-amber-50 text-amber-700',
            self::TYPE_TASK_PENDING => 'bg-blue-50 text-blue-700',
            self::TYPE_HABIT_REMINDER => 'bg-emerald-50 text-emerald-700',
            self::TYPE_MONTHLY_REVIEW => 'bg-indigo-50 text-indigo-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}

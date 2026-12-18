<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'goal_id',
    'goal_milestone_id',
    'title',
    'description',
    'activity_date',
    'deadline',
    'start_time',
    'end_time',
    'priority',
    'status',
    'completed_at',
    'notes',
])]
class DailyTask extends Model
{
    use HasFactory;

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<string, string>
     */
    public const PRIORITIES = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'deadline' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(GoalMilestone::class, 'goal_milestone_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->deadline->isPast()
            && ! $this->deadline->isToday()
            && ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function priorityBadgeClasses(): string
    {
        return match ($this->priority) {
            self::PRIORITY_HIGH => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            self::PRIORITY_MEDIUM => 'bg-amber-50 text-amber-700 ring-amber-200/80',
            default => 'bg-slate-100 text-slate-600 ring-slate-200/80',
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
            self::STATUS_IN_PROGRESS => 'bg-blue-50 text-blue-700 ring-blue-200/80',
            self::STATUS_CANCELLED => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            default => 'bg-slate-100 text-slate-600 ring-slate-200/80',
        };
    }

    public function formattedTimeRange(): ?string
    {
        if (! $this->start_time && ! $this->end_time) {
            return null;
        }

        $start = $this->start_time ? substr($this->start_time, 0, 5) : null;
        $end = $this->end_time ? substr($this->end_time, 0, 5) : null;

        if ($start && $end) {
            return "{$start} - {$end}";
        }

        return $start ?? $end;
    }
}

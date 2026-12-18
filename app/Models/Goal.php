<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'goal_category_id',
    'title',
    'description',
    'start_date',
    'deadline',
    'priority',
    'status',
    'target_type',
    'target_value',
    'current_value',
    'progress_percentage',
    'notes',
])]
class Goal extends Model
{
    use HasFactory;

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    public const STATUS_NOT_STARTED = 'not_started';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ON_HOLD = 'on_hold';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_CHECKLIST = 'checklist';
    public const TYPE_NUMERIC = 'numeric';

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
        self::STATUS_NOT_STARTED => 'Not Started',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_ON_HOLD => 'On Hold',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    /**
     * @var array<string, string>
     */
    public const TARGET_TYPES = [
        self::TYPE_CHECKLIST => 'Checklist (Milestone)',
        self::TYPE_NUMERIC => 'Numeric (Nilai Target)',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'deadline' => 'date',
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'progress_percentage' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GoalCategory::class, 'goal_category_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(GoalMilestone::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DailyTask::class);
    }

    /**
     * Recalculate progress percentage (clamped 0..100) and auto-sync Completed status.
     *
     * Anti double-counting:
     * - Checklist goals count milestones + standalone tasks (tasks with goal_milestone_id IS NULL).
     *   Tasks linked to a milestone contribute through that milestone, never twice.
     */
    public function recalculateProgress(bool $syncStatus = true): self
    {
        $percentage = 0;
        $criteriaMet = false;

        if ($this->target_type === self::TYPE_NUMERIC) {
            $target = (float) ($this->target_value ?? 0);
            $current = max(0.0, (float) ($this->current_value ?? 0));

            if ($target > 0) {
                $percentage = (int) min(100, max(0, round(($current / $target) * 100)));
                $criteriaMet = $current >= $target;
            }
        } else {
            $totalMilestones = $this->milestones()->count();
            $completedMilestones = $this->milestones()->where('is_completed', true)->count();

            $standaloneTasksQuery = $this->tasks()
                ->whereNull('goal_milestone_id')
                ->where('status', '!=', DailyTask::STATUS_CANCELLED);

            $totalStandaloneTasks = $standaloneTasksQuery->count();
            $completedStandaloneTasks = (clone $standaloneTasksQuery)
                ->where('status', DailyTask::STATUS_COMPLETED)
                ->count();

            $totalUnits = $totalMilestones + $totalStandaloneTasks;
            $completedUnits = $completedMilestones + $completedStandaloneTasks;

            if ($totalUnits > 0) {
                $percentage = (int) min(100, max(0, round(($completedUnits / $totalUnits) * 100)));
                $criteriaMet = $completedUnits === $totalUnits;
            }
        }

        $this->progress_percentage = $percentage;

        if ($syncStatus) {
            if ($criteriaMet) {
                $this->status = self::STATUS_COMPLETED;
            } elseif ($this->status === self::STATUS_COMPLETED) {
                $this->status = $percentage > 0 ? self::STATUS_IN_PROGRESS : self::STATUS_NOT_STARTED;
            } elseif ($this->status === self::STATUS_NOT_STARTED && $percentage > 0) {
                $this->status = self::STATUS_IN_PROGRESS;
            }
        }

        $this->save();

        if ($this->status === self::STATUS_COMPLETED) {
            app(\App\Services\RewardPointService::class)->awardForGoal($this);
        }

        return $this;
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function targetTypeLabel(): string
    {
        return $this->target_type === self::TYPE_NUMERIC ? 'Numeric' : 'Checklist';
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
            self::STATUS_ON_HOLD => 'bg-amber-50 text-amber-700 ring-amber-200/80',
            self::STATUS_CANCELLED => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            default => 'bg-slate-100 text-slate-600 ring-slate-200/80',
        };
    }

    public function formattedNumericValue(?string $value): string
    {
        if ($value === null) {
            return '0';
        }

        $float = (float) $value;

        return fmod($float, 1.0) === 0.0
            ? number_format($float, 0, ',', '.')
            : number_format($float, 2, ',', '.');
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && $this->deadline->isPast()
            && ! $this->deadline->isToday()
            && ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'goal_id',
    'title',
    'description',
    'sort_order',
    'deadline',
    'is_completed',
    'completed_at',
])]
class GoalMilestone extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'deadline' => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DailyTask::class, 'goal_milestone_id');
    }

    /**
     * Sync milestone completion state based on its linked non-cancelled daily tasks.
     */
    public function syncCompletionFromTasks(): void
    {
        $activeTasksQuery = $this->tasks()
            ->where('status', '!=', DailyTask::STATUS_CANCELLED);

        $totalTasks = $activeTasksQuery->count();

        if ($totalTasks === 0) {
            return;
        }

        $completedTasks = (clone $activeTasksQuery)
            ->where('status', DailyTask::STATUS_COMPLETED)
            ->count();

        $allCompleted = $completedTasks === $totalTasks;

        if ($this->is_completed !== $allCompleted) {
            $this->update([
                'is_completed' => $allCompleted,
                'completed_at' => $allCompleted ? now() : null,
            ]);
        }
    }
}

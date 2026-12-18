<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\GoalMilestone;

class TaskGoalSyncService
{
    /**
     * Synchronize linked milestones and goals after a DailyTask mutation
     * while preventing double-counting when a task links to both a goal and a milestone.
     */
    public function syncAfterChange(
        ?int $oldGoalId,
        ?int $oldMilestoneId,
        bool $wasCompleted,
        ?int $newGoalId,
        ?int $newMilestoneId,
        bool $isCompleted,
    ): void {
        // 1. Sync affected milestones based on their linked active tasks
        $milestoneIds = array_values(array_unique(array_filter([$oldMilestoneId, $newMilestoneId])));
        foreach ($milestoneIds as $milestoneId) {
            $milestone = GoalMilestone::query()->find($milestoneId);
            $milestone?->syncCompletionFromTasks();
        }

        // 2. Apply single-counted numeric delta when a task completes/uncompletes on a numeric goal
        if ($oldGoalId !== null && $oldGoalId === $newGoalId) {
            if ($wasCompleted !== $isCompleted) {
                $goal = Goal::query()->find($newGoalId);
                if ($goal && $goal->target_type === Goal::TYPE_NUMERIC) {
                    $delta = $isCompleted ? 1.0 : -1.0;
                    $goal->current_value = max(0.0, ((float) $goal->current_value) + $delta);
                    $goal->save();
                }
            }
        } else {
            if ($oldGoalId !== null && $wasCompleted) {
                $oldGoal = Goal::query()->find($oldGoalId);
                if ($oldGoal && $oldGoal->target_type === Goal::TYPE_NUMERIC) {
                    $oldGoal->current_value = max(0.0, ((float) $oldGoal->current_value) - 1.0);
                    $oldGoal->save();
                }
            }

            if ($newGoalId !== null && $isCompleted) {
                $newGoal = Goal::query()->find($newGoalId);
                if ($newGoal && $newGoal->target_type === Goal::TYPE_NUMERIC) {
                    $newGoal->current_value = ((float) $newGoal->current_value) + 1.0;
                    $newGoal->save();
                }
            }
        }

        // 3. Recalculate progress percentage (max 100%) and auto-status for all affected goals
        $goalIds = array_values(array_unique(array_filter([$oldGoalId, $newGoalId])));
        foreach ($goalIds as $goalId) {
            $goal = Goal::query()->find($goalId);
            $goal?->recalculateProgress(true);
        }
    }
}

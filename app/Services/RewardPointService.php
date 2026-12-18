<?php

namespace App\Services;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\PointTransaction;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RewardPointService
{
    public const POINTS_TASK_COMPLETED = 10;
    public const POINTS_HABIT_COMPLETED = 15;
    public const POINTS_GOAL_COMPLETED = 50;

    /**
     * Award server-controlled points once when a DailyTask is completed.
     */
    public function awardForTask(DailyTask $task): ?PointTransaction
    {
        if (! $task->isCompleted()) {
            return null;
        }

        return $this->awardOnce(
            userId: $task->user_id,
            points: self::POINTS_TASK_COMPLETED,
            sourceType: 'daily_task',
            sourceId: $task->id,
            description: "Menyelesaikan aktivitas: {$task->title}",
            uniqueKey: "task_completed:{$task->id}",
        );
    }

    /**
     * Award server-controlled points once per habit per date when completed.
     */
    public function awardForHabit(Habit $habit, string $dateKey): ?PointTransaction
    {
        return $this->awardOnce(
            userId: $habit->user_id,
            points: self::POINTS_HABIT_COMPLETED,
            sourceType: 'habit_log',
            sourceId: $habit->id,
            description: "Menyelesaikan habit '{$habit->name}' ({$dateKey})",
            uniqueKey: "habit_completed:{$habit->id}:{$dateKey}",
        );
    }

    /**
     * Award server-controlled points once when a Goal reaches Completed status.
     */
    public function awardForGoal(Goal $goal): ?PointTransaction
    {
        if ($goal->status !== Goal::STATUS_COMPLETED) {
            return null;
        }

        return $this->awardOnce(
            userId: $goal->user_id,
            points: self::POINTS_GOAL_COMPLETED,
            sourceType: 'goal',
            sourceId: $goal->id,
            description: "Menyelesaikan target: {$goal->title}",
            uniqueKey: "goal_completed:{$goal->id}",
        );
    }

    /**
     * Safely redeem points for a user's own reward inside a DB transaction.
     * Points cost is strictly read from the persisted Reward record, never from user request input.
     */
    public function redeem(User $user, Reward $reward): PointTransaction
    {
        if ($reward->user_id !== $user->id) {
            throw new InvalidArgumentException('Hadiah tidak ditemukan untuk akun Anda.');
        }

        if (! $reward->is_active) {
            throw new InvalidArgumentException('Hadiah ini sedang tidak aktif.');
        }

        return DB::transaction(function () use ($user, $reward): PointTransaction {
            // Lock user row to prevent concurrent double-redemption race conditions
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $balance = max(0, (int) PointTransaction::query()
                ->where('user_id', $user->id)
                ->sum('points'));

            if ($balance < $reward->points_cost) {
                throw new InvalidArgumentException(
                    "Poin Anda tidak mencukupi. Dibutuhkan {$reward->points_cost} poin, saldo Anda saat ini {$balance} poin."
                );
            }

            return PointTransaction::query()->create([
                'user_id' => $user->id,
                'type' => PointTransaction::TYPE_REDEEM,
                'points' => -$reward->points_cost,
                'source_type' => 'reward',
                'source_id' => $reward->id,
                'reward_id' => $reward->id,
                'description' => "Menukarkan hadiah: {$reward->title}",
                'unique_key' => null,
            ]);
        });
    }

    private function awardOnce(
        int $userId,
        int $points,
        string $sourceType,
        int $sourceId,
        string $description,
        string $uniqueKey,
    ): ?PointTransaction {
        $alreadyAwarded = PointTransaction::query()
            ->where('user_id', $userId)
            ->where('unique_key', $uniqueKey)
            ->exists();

        if ($alreadyAwarded) {
            return null;
        }

        return PointTransaction::query()->create([
            'user_id' => $userId,
            'type' => PointTransaction::TYPE_EARN,
            'points' => abs($points),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'reward_id' => null,
            'description' => $description,
            'unique_key' => $uniqueKey,
        ]);
    }
}

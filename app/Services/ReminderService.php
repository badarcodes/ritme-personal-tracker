<?php

namespace App\Services;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\RitmeNotification;
use App\Models\User;
use Carbon\Carbon;

class ReminderService
{
    /**
     * Generate deduplicated in-app reminders for a user.
     * Returns the number of newly created notifications.
     */
    public function generateForUser(User $user, ?Carbon $now = null): int
    {
        if (! $user->in_app_reminders) {
            return 0;
        }

        $today = ($now ? $now->copy() : now())->startOfDay();
        $todayKey = $today->toDateString();
        $created = 0;

        // 1. Approaching Goal Deadlines (today through +3 days, not completed/cancelled)
        $upcomingGoals = $user->goals()
            ->whereNotNull('deadline')
            ->whereBetween('deadline', [$todayKey, $today->copy()->addDays(3)->toDateString()])
            ->whereNotIn('status', [Goal::STATUS_COMPLETED, Goal::STATUS_CANCELLED])
            ->get();

        foreach ($upcomingGoals as $goal) {
            $daysLeft = (int) $today->diffInDays($goal->deadline->copy()->startOfDay(), false);
            $timeText = $daysLeft <= 0 ? 'hari ini' : "dalam {$daysLeft} hari";

            $created += $this->createIfNotExists($user, [
                'type' => RitmeNotification::TYPE_GOAL_DEADLINE,
                'dedupe_key' => "goal_deadline:{$goal->id}:{$todayKey}",
                'title' => "Deadline Target Mendekat: {$goal->title}",
                'message' => "Target '{$goal->title}' memiliki deadline {$timeText} ({$goal->deadline->translatedFormat('d M Y')}). Progres saat ini {$goal->progress_percentage}%.",
                'action_url' => route('goals.show', $goal),
            ]);
        }

        // 2. Incomplete Tasks Today / Overdue (1 consolidated daily summary to avoid spam)
        $pendingTasksCount = $user->dailyTasks()
            ->whereDate('activity_date', '<=', $todayKey)
            ->whereIn('status', [DailyTask::STATUS_PENDING, DailyTask::STATUS_IN_PROGRESS])
            ->count();

        if ($pendingTasksCount > 0) {
            $created += $this->createIfNotExists($user, [
                'type' => RitmeNotification::TYPE_TASK_PENDING,
                'dedupe_key' => "task_pending:{$todayKey}",
                'title' => "Ada {$pendingTasksCount} Aktivitas Belum Selesai",
                'message' => "Anda masih memiliki {$pendingTasksCount} aktivitas yang belum ditandai selesai hingga hari ini. Periksa daftar Daily Tasks Anda.",
                'action_url' => route('tasks.index', ['view' => 'today']),
            ]);
        }

        // 3. Scheduled Habits Today Not Completed Yet (1 consolidated daily summary)
        $activeHabits = $user->habits()
            ->where('is_active', true)
            ->with(['logs' => fn ($q) => $q->whereDate('log_date', $todayKey)->where('is_completed', true)])
            ->get();

        $pendingHabitNames = [];
        foreach ($activeHabits as $habit) {
            if ($habit->isScheduledOn($today) && $habit->logs->isEmpty()) {
                $pendingHabitNames[] = $habit->name;
            }
        }

        if (count($pendingHabitNames) > 0) {
            $count = count($pendingHabitNames);
            $preview = implode(', ', array_slice($pendingHabitNames, 0, 3));
            $suffix = $count > 3 ? ' dan lainnya' : '';

            $created += $this->createIfNotExists($user, [
                'type' => RitmeNotification::TYPE_HABIT_REMINDER,
                'dedupe_key' => "habit_reminder:{$todayKey}",
                'title' => "Pengingat Jadwal Habit ({$count} tersisa)",
                'message' => "Kebiasaan hari ini yang belum dicatat selesai: {$preview}{$suffix}.",
                'action_url' => route('habits.index'),
            ]);
        }

        // 4. Monthly Review Reminder (day >= 25 for current month, or day <= 5 for previous month if unsaved)
        $reviewMonth = null;
        if ($today->day >= 25) {
            $reviewMonth = $today->copy()->startOfMonth();
        } elseif ($today->day <= 5) {
            $reviewMonth = $today->copy()->subMonth()->startOfMonth();
        }

        if ($reviewMonth !== null) {
            $monthKey = $reviewMonth->format('Y-m');
            $alreadyReviewed = $user->monthlyReviews()
                ->where('review_month', $monthKey)
                ->exists();

            if (! $alreadyReviewed) {
                $created += $this->createIfNotExists($user, [
                    'type' => RitmeNotification::TYPE_MONTHLY_REVIEW,
                    'dedupe_key' => "monthly_review:{$monthKey}",
                    'title' => "Waktunya Evaluasi Bulanan ({$reviewMonth->translatedFormat('F Y')})",
                    'message' => "Lengkapi laporan Monthly Review untuk {$reviewMonth->translatedFormat('F Y')} dan catat pencapaian terbaik Anda.",
                    'action_url' => route('analytics.monthly', ['month' => $monthKey]),
                ]);
            }
        }

        return $created;
    }

    /**
     * @param  array{type: string, dedupe_key: string, title: string, message: string, action_url: ?string}  $payload
     */
    private function createIfNotExists(User $user, array $payload): int
    {
        $exists = $user->ritmeNotifications()
            ->where('dedupe_key', $payload['dedupe_key'])
            ->exists();

        if ($exists) {
            return 0;
        }

        $user->ritmeNotifications()->create($payload);

        return 1;
    }
}

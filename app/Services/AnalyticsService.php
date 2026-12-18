<?php

namespace App\Services;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\JournalEntry;
use App\Models\MonthlyReview;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AnalyticsService
{
    /**
     * Resolve start and end Carbon dates from filter parameters.
     *
     * @return array{period: string, start: Carbon, end: Carbon, label: string}
     */
    public function resolvePeriod(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        $today = now()->startOfDay();

        if ($period === 'custom' && $startDate && $endDate) {
            try {
                $start = Carbon::parse($startDate)->startOfDay();
                $end = Carbon::parse($endDate)->startOfDay();
                if ($end->lt($start)) {
                    [$start, $end] = [$end, $start];
                }

                return [
                    'period' => 'custom',
                    'start' => $start,
                    'end' => $end,
                    'label' => $start->translatedFormat('d M Y').' — '.$end->translatedFormat('d M Y'),
                ];
            } catch (\Throwable) {
                // Fall back to monthly
            }
        }

        return match ($period) {
            'weekly' => [
                'period' => 'weekly',
                'start' => $today->copy()->subDays(6),
                'end' => $today->copy(),
                'label' => '7 Hari Terakhir',
            ],
            'yearly' => [
                'period' => 'yearly',
                'start' => $today->copy()->startOfYear(),
                'end' => $today->copy()->endOfYear(),
                'label' => 'Tahun '.$today->year,
            ],
            default => [
                'period' => 'monthly',
                'start' => $today->copy()->startOfMonth(),
                'end' => $today->copy()->endOfMonth(),
                'label' => $today->translatedFormat('F Y'),
            ],
        };
    }

    /**
     * Build all metrics, Life Score, and 5 Chart.js datasets for the Analytics Dashboard.
     * Optimized with eager loading and single-pass grouping to prevent N+1 queries.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardAnalytics(User $user, Carbon $start, Carbon $end): array
    {
        $today = now()->startOfDay();
        $effectiveEnd = $end->gt($today) ? $today->copy() : $end->copy();
        if ($effectiveEnd->lt($start)) {
            $effectiveEnd = $start->copy();
        }

        // 1. Eager-load goals with category once (no N+1)
        $goals = $user->goals()->with('category')->get();
        $totalGoals = $goals->count();
        $goalsCompleted = $goals->where('status', Goal::STATUS_COMPLETED)->count();
        $goalsInProgress = $goals->where('status', Goal::STATUS_IN_PROGRESS)->count();
        $avgGoalProgress = $totalGoals > 0
            ? (int) round((float) $goals->avg('progress_percentage'))
            : 0;

        // 2. Load tasks in selected period once
        $periodTasks = $user->dailyTasks()
            ->whereBetween('activity_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', DailyTask::STATUS_CANCELLED)
            ->get();

        $totalTasks = $periodTasks->count();
        $tasksCompleted = $periodTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
        $taskCompletionRate = $totalTasks > 0
            ? (int) round(($tasksCompleted / $totalTasks) * 100)
            : null;

        // 3. Load active habits and their logs in period in 2 queries (no N+1)
        $activeHabits = $user->habits()
            ->where('is_active', true)
            ->with([
                'logs' => fn ($q) => $q
                    ->where('is_completed', true)
                    ->whereBetween('log_date', [$start->toDateString(), $effectiveEnd->toDateString()]),
            ])
            ->get();

        [$habitCompletionRate, $habitScheduledTotal, $habitCompletedTotal, $dailyHabitSeries] = $this->calculateHabitConsistencyInRange(
            $activeHabits,
            $start,
            $effectiveEnd
        );

        // 4. Load journal entries in selected period once
        $periodJournals = $user->journalEntries()
            ->whereBetween('entry_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $totalJournals = $periodJournals->count();
        $uniqueJournalDays = $periodJournals
            ->map(fn (JournalEntry $e) => $e->entry_date->toDateString())
            ->unique()
            ->count();

        // 5. Transparent Life Score (0..100) for the exact same period
        $lifeScore = $this->calculateLifeScore(
            totalTasks: $totalTasks,
            tasksCompleted: $tasksCompleted,
            habitScheduledTotal: $habitScheduledTotal,
            habitCompletedTotal: $habitCompletedTotal,
            totalGoals: $totalGoals,
            avgGoalProgress: $avgGoalProgress,
            uniqueJournalDays: $uniqueJournalDays,
            periodDaysCount: max(1, (int) $start->diffInDays($effectiveEnd) + 1),
        );

        // 6. Chart 1 & Chart 3: Daily/Monthly bucketed task completion & habit consistency
        $dailyTaskChart = $this->buildTaskTrendChart($periodTasks, $start, $effectiveEnd);
        $habitConsistencyChart = $this->buildHabitTrendChart($dailyHabitSeries, $start, $effectiveEnd);

        // 7. Chart 2 & Chart 5: 6-month goals progression & month-over-month activity comparison
        $sixMonthsStart = $today->copy()->subMonths(5)->startOfMonth();
        $sixMonthTasks = $user->dailyTasks()
            ->whereBetween('activity_date', [$sixMonthsStart->toDateString(), $today->copy()->endOfMonth()->toDateString()])
            ->where('status', '!=', DailyTask::STATUS_CANCELLED)
            ->get();

        $monthlyGoalsChart = $this->buildMonthlyGoalsChart($goals, $today);
        $monthlyComparisonChart = $this->buildMonthlyTaskComparisonChart($sixMonthTasks, $today);

        // 8. Chart 4: Category achievement chart
        $categoryChart = $this->buildCategoryAchievementChart($goals);

        return [
            'metrics' => [
                'total_goals' => $totalGoals,
                'goals_completed' => $goalsCompleted,
                'goals_in_progress' => $goalsInProgress,
                'total_tasks' => $totalTasks,
                'tasks_completed' => $tasksCompleted,
                'task_completion_rate' => $taskCompletionRate ?? 0,
                'habit_completion_rate' => $habitCompletionRate ?? 0,
                'total_journals' => $totalJournals,
                'avg_goal_progress' => $avgGoalProgress,
            ],
            'life_score' => $lifeScore,
            'charts' => [
                'daily_tasks' => $dailyTaskChart,
                'monthly_goals' => $monthlyGoalsChart,
                'habit_consistency' => $habitConsistencyChart,
                'category_achievement' => $categoryChart,
                'monthly_comparison' => $monthlyComparisonChart,
            ],
        ];
    }

    /**
     * Transparent, weighted Life Score (0..100).
     *
     * Weights:
     * - Penyelesaian Aktivitas: 30%
     * - Konsistensi Habit: 30%
     * - Pencapaian Target: 25%
     * - Konsistensi Jurnal: 15%
     *
     * Missing-data handling:
     * - Components with no data in the period are excluded from normalization so users are not penalized unfairly.
     * - If no components have data at all, score is 0 with has_data = false.
     *
     * @return array{
     *   score: int,
     *   has_data: bool,
     *   level: string,
     *   components: array<int, array{key: string, label: string, weight: int, score: int|null, has_data: bool, detail: string}>
     * }
     */
    public function calculateLifeScore(
        int $totalTasks,
        int $tasksCompleted,
        int $habitScheduledTotal,
        int $habitCompletedTotal,
        int $totalGoals,
        int $avgGoalProgress,
        int $uniqueJournalDays,
        int $periodDaysCount,
    ): array {
        $taskScore = $totalTasks > 0
            ? (int) min(100, round(($tasksCompleted / $totalTasks) * 100))
            : null;

        $habitScore = $habitScheduledTotal > 0
            ? (int) min(100, round(($habitCompletedTotal / $habitScheduledTotal) * 100))
            : null;

        $goalScore = $totalGoals > 0
            ? (int) min(100, max(0, $avgGoalProgress))
            : null;

        // Journal consistency target: at least 1 entry per day up to period length (capped at 100%)
        $journalScore = $uniqueJournalDays > 0
            ? (int) min(100, round(($uniqueJournalDays / max(1, $periodDaysCount)) * 100))
            : null;

        $components = [
            [
                'key' => 'tasks',
                'label' => 'Penyelesaian Aktivitas',
                'weight' => 30,
                'score' => $taskScore,
                'has_data' => $taskScore !== null,
                'detail' => $totalTasks > 0
                    ? "{$tasksCompleted} dari {$totalTasks} aktivitas selesai"
                    : 'Belum ada aktivitas pada periode ini',
            ],
            [
                'key' => 'habits',
                'label' => 'Konsistensi Habit',
                'weight' => 30,
                'score' => $habitScore,
                'has_data' => $habitScore !== null,
                'detail' => $habitScheduledTotal > 0
                    ? "{$habitCompletedTotal} dari {$habitScheduledTotal} jadwal habit terpenuhi"
                    : 'Belum ada jadwal habit aktif pada periode ini',
            ],
            [
                'key' => 'goals',
                'label' => 'Pencapaian Target',
                'weight' => 25,
                'score' => $goalScore,
                'has_data' => $goalScore !== null,
                'detail' => $totalGoals > 0
                    ? "Rata-rata progres {$avgGoalProgress}% dari {$totalGoals} target"
                    : 'Belum ada target yang dibuat',
            ],
            [
                'key' => 'journal',
                'label' => 'Konsistensi Jurnal',
                'weight' => 15,
                'score' => $journalScore,
                'has_data' => $journalScore !== null,
                'detail' => $uniqueJournalDays > 0
                    ? "Menulis pada {$uniqueJournalDays} dari {$periodDaysCount} hari"
                    : 'Belum ada catatan jurnal pada periode ini',
            ],
        ];

        $weightedSum = 0.0;
        $activeWeight = 0;

        foreach ($components as $component) {
            if ($component['has_data'] && $component['score'] !== null) {
                $weightedSum += $component['score'] * $component['weight'];
                $activeWeight += $component['weight'];
            }
        }

        $hasData = $activeWeight > 0;
        $finalScore = $hasData
            ? (int) min(100, max(0, round($weightedSum / $activeWeight)))
            : 0;

        $level = match (true) {
            ! $hasData => 'Belum Ada Data',
            $finalScore >= 85 => 'Sangat Konsisten',
            $finalScore >= 70 => 'Ritme Terjaga',
            $finalScore >= 50 => 'Terus Bertumbuh',
            default => 'Mulai Membangun Ritme',
        };

        return [
            'score' => $finalScore,
            'has_data' => $hasData,
            'level' => $level,
            'components' => $components,
        ];
    }

    /**
     * Build Daily Evaluation summary for a specific date.
     *
     * @return array<string, mixed>
     */
    public function buildDailyEvaluation(User $user, Carbon $date): array
    {
        $dateKey = $date->toDateString();

        $tasks = $user->dailyTasks()
            ->with(['goal', 'milestone'])
            ->whereDate('activity_date', $dateKey)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $completedTasks = $tasks->where('status', DailyTask::STATUS_COMPLETED)->values();
        $incompleteTasks = $tasks->whereIn('status', [DailyTask::STATUS_PENDING, DailyTask::STATUS_IN_PROGRESS])->values();

        $activeHabits = $user->habits()
            ->where('is_active', true)
            ->with([
                'logs' => fn ($q) => $q->whereDate('log_date', $dateKey),
            ])
            ->orderBy('name')
            ->get();

        $completedHabits = collect();
        $missedHabits = collect();

        foreach ($activeHabits as $habit) {
            if (! $habit->isScheduledOn($date)) {
                continue;
            }

            /** @var HabitLog|null $log */
            $log = $habit->logs->first();
            if ($log && $log->is_completed) {
                $completedHabits->push(['habit' => $habit, 'log' => $log]);
            } else {
                $missedHabits->push(['habit' => $habit, 'log' => $log]);
            }
        }

        $journals = $user->journalEntries()
            ->whereDate('entry_date', $dateKey)
            ->latest('id')
            ->get();

        return [
            'date' => $date,
            'completed_tasks' => $completedTasks,
            'incomplete_tasks' => $incompleteTasks,
            'completed_habits' => $completedHabits,
            'missed_habits' => $missedHabits,
            'journals' => $journals,
        ];
    }

    /**
     * Build Monthly Review report data for a given YYYY-MM month.
     *
     * @return array<string, mixed>
     */
    public function buildMonthlyReview(User $user, Carbon $month): array
    {
        $monthKey = $month->format('Y-m');
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $today = now()->startOfDay();
        $effectiveEnd = $monthEnd->gt($today) ? $today->copy() : $monthEnd->copy();

        // Goals with category eager loaded
        $allGoals = $user->goals()->with('category')->orderByDesc('progress_percentage')->get();
        $completedGoals = $allGoals->where('status', Goal::STATUS_COMPLETED)->values();
        $inProgressGoals = $allGoals->where('status', Goal::STATUS_IN_PROGRESS)->values();

        // Tasks in the month
        $monthTasks = $user->dailyTasks()
            ->whereBetween('activity_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->where('status', '!=', DailyTask::STATUS_CANCELLED)
            ->get();
        $completedTasksCount = $monthTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
        $totalTasksCount = $monthTasks->count();

        // Habits in the month
        $activeHabits = $user->habits()
            ->where('is_active', true)
            ->with([
                'logs' => fn ($q) => $q
                    ->where('is_completed', true)
                    ->whereBetween('log_date', [$monthStart->toDateString(), $effectiveEnd->toDateString()]),
            ])
            ->get();

        [$habitRate, $habitScheduled, $habitCompleted] = $effectiveEnd->gte($monthStart)
            ? $this->calculateHabitConsistencyInRange($activeHabits, $monthStart, $effectiveEnd)
            : [0, 0, 0];

        // Journals & Mood breakdown in the month
        $monthJournals = $user->journalEntries()
            ->whereBetween('entry_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderByDesc('entry_date')
            ->get();

        $moodDistribution = $monthJournals
            ->groupBy('mood')
            ->map(fn (Collection $group) => $group->count())
            ->sortDesc();

        $dominantMood = $moodDistribution->keys()->first();

        $uniqueJournalDays = $monthJournals
            ->map(fn (JournalEntry $e) => $e->entry_date->toDateString())
            ->unique()
            ->count();

        $lifeScore = $this->calculateLifeScore(
            totalTasks: $totalTasksCount,
            tasksCompleted: $completedTasksCount,
            habitScheduledTotal: $habitScheduled,
            habitCompletedTotal: $habitCompleted,
            totalGoals: $allGoals->count(),
            avgGoalProgress: $allGoals->count() > 0 ? (int) round((float) $allGoals->avg('progress_percentage')) : 0,
            uniqueJournalDays: $uniqueJournalDays,
            periodDaysCount: max(1, $effectiveEnd->gte($monthStart) ? (int) $monthStart->diffInDays($effectiveEnd) + 1 : 1),
        );

        $savedReview = $user->monthlyReviews()
            ->where('review_month', $monthKey)
            ->first();

        return [
            'month' => $month,
            'month_key' => $monthKey,
            'month_label' => $month->translatedFormat('F Y'),
            'completed_goals' => $completedGoals,
            'in_progress_goals' => $inProgressGoals,
            'total_goals' => $allGoals->count(),
            'avg_goal_progress' => $allGoals->count() > 0 ? (int) round((float) $allGoals->avg('progress_percentage')) : 0,
            'tasks_total' => $totalTasksCount,
            'tasks_completed' => $completedTasksCount,
            'habit_rate' => $habitRate ?? 0,
            'habit_completed' => $habitCompleted,
            'habit_scheduled' => $habitScheduled,
            'journals_count' => $monthJournals->count(),
            'mood_distribution' => $moodDistribution,
            'dominant_mood' => $dominantMood,
            'life_score' => $lifeScore,
            'review' => $savedReview,
        ];
    }

    /**
     * @param  Collection<int, Habit>  $habits
     * @return array{0: int|null, 1: int, 2: int, 3: array<string, array{scheduled: int, completed: int}>}
     */
    private function calculateHabitConsistencyInRange(Collection $habits, Carbon $start, Carbon $end): array
    {
        $dailySeries = [];
        $scheduledTotal = 0;
        $completedTotal = 0;

        $habitCompletedMaps = [];
        foreach ($habits as $habit) {
            $habitCompletedMaps[$habit->id] = $habit->logs
                ->where('is_completed', true)
                ->mapWithKeys(fn (HabitLog $log) => [$log->log_date->toDateString() => true]);
        }

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dateKey = $cursor->toDateString();
            $dayScheduled = 0;
            $dayCompleted = 0;

            foreach ($habits as $habit) {
                if ($habit->isScheduledOn($cursor)) {
                    $dayScheduled++;
                    if (isset($habitCompletedMaps[$habit->id][$dateKey])) {
                        $dayCompleted++;
                    }
                }
            }

            $dailySeries[$dateKey] = [
                'scheduled' => $dayScheduled,
                'completed' => $dayCompleted,
            ];

            $scheduledTotal += $dayScheduled;
            $completedTotal += $dayCompleted;

            $cursor->addDay();
        }

        $rate = $scheduledTotal > 0
            ? (int) min(100, round(($completedTotal / $scheduledTotal) * 100))
            : null;

        return [$rate, $scheduledTotal, $completedTotal, $dailySeries];
    }

    /**
     * @param  Collection<int, DailyTask>  $tasks
     * @return array{labels: array<int, string>, completed: array<int, int>, total: array<int, int>}
     */
    private function buildTaskTrendChart(Collection $tasks, Carbon $start, Carbon $end): array
    {
        $spanDays = (int) $start->diffInDays($end) + 1;
        $labels = [];
        $completed = [];
        $total = [];

        if ($spanDays <= 35) {
            $grouped = $tasks->groupBy(fn (DailyTask $t) => $t->activity_date->toDateString());
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $dayTasks = $grouped->get($key, collect());
                $labels[] = $cursor->format('d M');
                $total[] = $dayTasks->count();
                $completed[] = $dayTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
                $cursor->addDay();
            }
        } else {
            $grouped = $tasks->groupBy(fn (DailyTask $t) => $t->activity_date->format('Y-m'));
            $cursor = $start->copy()->startOfMonth();
            $endMonth = $end->copy()->startOfMonth();
            while ($cursor->lte($endMonth)) {
                $key = $cursor->format('Y-m');
                $monthTasks = $grouped->get($key, collect());
                $labels[] = $cursor->translatedFormat('M Y');
                $total[] = $monthTasks->count();
                $completed[] = $monthTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
                $cursor->addMonth();
            }
        }

        return [
            'labels' => $labels,
            'completed' => $completed,
            'total' => $total,
        ];
    }

    /**
     * @param  array<string, array{scheduled: int, completed: int}>  $dailyHabitSeries
     * @return array{labels: array<int, string>, rates: array<int, int>}
     */
    private function buildHabitTrendChart(array $dailyHabitSeries, Carbon $start, Carbon $end): array
    {
        $spanDays = (int) $start->diffInDays($end) + 1;
        $labels = [];
        $rates = [];

        if ($spanDays <= 35) {
            foreach ($dailyHabitSeries as $dateKey => $counts) {
                $labels[] = Carbon::parse($dateKey)->format('d M');
                $rates[] = $counts['scheduled'] > 0
                    ? (int) min(100, round(($counts['completed'] / $counts['scheduled']) * 100))
                    : 0;
            }
        } else {
            $monthlyBuckets = [];
            foreach ($dailyHabitSeries as $dateKey => $counts) {
                $monthKey = substr($dateKey, 0, 7);
                if (! isset($monthlyBuckets[$monthKey])) {
                    $monthlyBuckets[$monthKey] = ['scheduled' => 0, 'completed' => 0];
                }
                $monthlyBuckets[$monthKey]['scheduled'] += $counts['scheduled'];
                $monthlyBuckets[$monthKey]['completed'] += $counts['completed'];
            }

            foreach ($monthlyBuckets as $monthKey => $counts) {
                $labels[] = Carbon::createFromFormat('Y-m', $monthKey)->translatedFormat('M Y');
                $rates[] = $counts['scheduled'] > 0
                    ? (int) min(100, round(($counts['completed'] / $counts['scheduled']) * 100))
                    : 0;
            }
        }

        return [
            'labels' => $labels,
            'rates' => $rates,
        ];
    }

    /**
     * @param  Collection<int, Goal>  $goals
     * @return array{labels: array<int, string>, avg_progress: array<int, int>, completed_count: array<int, int>}
     */
    private function buildMonthlyGoalsChart(Collection $goals, Carbon $today): array
    {
        $labels = [];
        $avgProgress = [];
        $completedCount = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthEnd = $today->copy()->subMonths($i)->endOfMonth();
            $monthStart = $monthEnd->copy()->startOfMonth();

            $goalsUpToMonth = $goals->filter(fn (Goal $g) => $g->created_at->lte($monthEnd));
            $completedInMonth = $goals->filter(fn (Goal $g) => $g->status === Goal::STATUS_COMPLETED
                && $g->updated_at->between($monthStart, $monthEnd));

            $labels[] = $monthStart->translatedFormat('M Y');
            $avgProgress[] = $goalsUpToMonth->count() > 0
                ? (int) round((float) $goalsUpToMonth->avg('progress_percentage'))
                : 0;
            $completedCount[] = $completedInMonth->count();
        }

        return [
            'labels' => $labels,
            'avg_progress' => $avgProgress,
            'completed_count' => $completedCount,
        ];
    }

    /**
     * @param  Collection<int, DailyTask>  $tasks
     * @return array{labels: array<int, string>, total: array<int, int>, completed: array<int, int>}
     */
    private function buildMonthlyTaskComparisonChart(Collection $tasks, Carbon $today): array
    {
        $grouped = $tasks->groupBy(fn (DailyTask $t) => $t->activity_date->format('Y-m'));
        $labels = [];
        $total = [];
        $completed = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $today->copy()->subMonths($i)->startOfMonth();
            $key = $monthStart->format('Y-m');
            $monthTasks = $grouped->get($key, collect());

            $labels[] = $monthStart->translatedFormat('M Y');
            $total[] = $monthTasks->count();
            $completed[] = $monthTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
        }

        return [
            'labels' => $labels,
            'total' => $total,
            'completed' => $completed,
        ];
    }

    /**
     * @param  Collection<int, Goal>  $goals
     * @return array{labels: array<int, string>, avg_progress: array<int, int>, counts: array<int, int>}
     */
    private function buildCategoryAchievementChart(Collection $goals): array
    {
        $grouped = $goals->groupBy(fn (Goal $g) => $g->category?->name ?? 'Tanpa Kategori');

        $labels = [];
        $avgProgress = [];
        $counts = [];

        foreach ($grouped as $categoryName => $items) {
            $labels[] = $categoryName;
            $avgProgress[] = (int) round((float) $items->avg('progress_percentage'));
            $counts[] = $items->count();
        }

        return [
            'labels' => $labels,
            'avg_progress' => $avgProgress,
            'counts' => $counts,
        ];
    }
}

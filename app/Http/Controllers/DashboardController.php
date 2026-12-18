<?php

namespace App\Http\Controllers;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\JournalEntry;
use App\Services\AnalyticsService;
use App\Services\HabitStatisticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly HabitStatisticsService $habitStatsService,
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->startOfDay();
        $todayString = $today->toDateString();

        $todayTasks = $user->dailyTasks()
            ->with(['goal', 'milestone'])
            ->whereDate('activity_date', $todayString)
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 WHEN status = 'cancelled' THEN 2 ELSE 0 END")
            ->orderByRaw('CASE WHEN start_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('start_time')
            ->latest('id')
            ->get();

        $todayTotal = $todayTasks->count();
        $todayCompleted = $todayTasks->where('status', DailyTask::STATUS_COMPLETED)->count();
        $todayPending = $todayTasks
            ->whereIn('status', [DailyTask::STATUS_PENDING, DailyTask::STATUS_IN_PROGRESS])
            ->count();

        $upcomingDeadlines = $user->dailyTasks()
            ->with('goal')
            ->whereNotNull('deadline')
            ->whereNotIn('status', [DailyTask::STATUS_COMPLETED, DailyTask::STATUS_CANCELLED])
            ->orderBy('deadline')
            ->orderBy('activity_date')
            ->limit(5)
            ->get();

        $activeGoalsCount = $user->goals()
            ->whereIn('status', [Goal::STATUS_NOT_STARTED, Goal::STATUS_IN_PROGRESS])
            ->count();

        // Habit Tracker Summary
        $activeHabits = $user->habits()
            ->where('is_active', true)
            ->with('logs')
            ->get();

        $habitItems = $activeHabits->map(fn (Habit $habit) => [
            'habit' => $habit,
            'stats' => $this->habitStatsService->calculate($habit, $today),
        ]);

        $scheduledTodayHabits = $habitItems->filter(fn (array $item) => $item['stats']['scheduled_today']);
        $completedHabitsToday = $scheduledTodayHabits->filter(fn (array $item) => $item['stats']['completed_today'])->count();
        $habitTodayRate = $scheduledTodayHabits->count() > 0
            ? (int) round(($completedHabitsToday / $scheduledTodayHabits->count()) * 100)
            : 0;

        $topStreakHabit = $habitItems
            ->sortByDesc(fn (array $item) => $item['stats']['current_streak'])
            ->first();

        // Daily Journal Summary
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $monthJournalEntries = $user->journalEntries()
            ->whereBetween('entry_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $topMoodRow = $user->journalEntries()
            ->selectRaw('mood, COUNT(*) as total')
            ->groupBy('mood')
            ->orderByDesc('total')
            ->first();

        $latestJournal = $user->journalEntries()
            ->orderByDesc('entry_date')
            ->latest('id')
            ->first();

        // Mini Journal Writing Calendar for current month
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $journalDatesInMonth = $monthJournalEntries
            ->map(fn (JournalEntry $e) => $e->entry_date->toDateString())
            ->countBy();

        $journalCalendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $journalCalendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $monthStart->month,
                'is_today' => $cursor->isSameDay($today),
                'count' => (int) ($journalDatesInMonth[$dateKey] ?? 0),
            ];
            $cursor->addDay();
        }

        $monthlyAnalytics = $this->analyticsService->buildDashboardAnalytics($user, $monthStart, $monthEnd);

        return view('dashboard.index', [
            'user' => $user,
            'todayTasks' => $todayTasks,
            'upcomingDeadlines' => $upcomingDeadlines,
            'taskStats' => [
                'today_total' => $todayTotal,
                'today_completed' => $todayCompleted,
                'today_pending' => $todayPending,
                'active_goals' => $activeGoalsCount,
            ],
            'habitStats' => [
                'active_count' => $activeHabits->count(),
                'completed_today' => $completedHabitsToday,
                'scheduled_today' => $scheduledTodayHabits->count(),
                'today_rate' => $habitTodayRate,
                'top_streak' => $topStreakHabit,
            ],
            'journalStats' => [
                'month_count' => $monthJournalEntries->count(),
                'top_mood' => $topMoodRow?->mood,
                'top_mood_count' => (int) ($topMoodRow?->total ?? 0),
                'latest' => $latestJournal,
                'month_label' => $monthStart->translatedFormat('F Y'),
                'calendar_days' => $journalCalendarDays,
            ],
            'analyticsSummary' => [
                'life_score' => $monthlyAnalytics['life_score'],
                'avg_goal_progress' => $monthlyAnalytics['metrics']['avg_goal_progress'],
                'goals_completed' => $monthlyAnalytics['metrics']['goals_completed'],
            ],
        ]);
    }
}

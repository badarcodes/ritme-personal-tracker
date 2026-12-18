<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\HabitLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class HabitStatisticsService
{
    /**
     * Calculate complete schedule-aware statistics for a single habit.
     *
     * @return array{
     *   success_rate: int,
     *   total_completed_days: int,
     *   current_streak: int,
     *   best_streak: int,
     *   streak_unit: string,
     *   completed_today: bool,
     *   scheduled_today: bool,
     *   last_7_days: array<int, array{date: string, label: string, scheduled: bool, completed: bool, is_today: bool}>
     * }
     */
    public function calculate(Habit $habit, ?Carbon $asOf = null): array
    {
        $today = ($asOf ? $asOf->copy() : now())->startOfDay();
        $startDate = $habit->start_date->copy()->startOfDay();

        /** @var Collection<string, HabitLog> $logsByDate */
        $logsByDate = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log) => $log->log_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log) => $log->log_date->toDateString());

        $completedDates = $logsByDate
            ->filter(fn (HabitLog $log) => $log->is_completed
                && $log->log_date->copy()->startOfDay()->gte($startDate)
                && $log->log_date->copy()->startOfDay()->lte($today))
            ->keys()
            ->flip();

        $totalCompletedDays = $completedDates->count();
        $todayKey = $today->toDateString();
        $completedToday = $completedDates->has($todayKey);
        $scheduledToday = $habit->isScheduledOn($today);

        if (in_array($habit->frequency_type, [Habit::FREQ_DAILY, Habit::FREQ_SPECIFIC_DAYS], true)) {
            [$successRate, $currentStreak, $bestStreak] = $this->calculateDayBasedStats(
                $habit,
                $startDate,
                $today,
                $completedDates
            );
            $streakUnit = 'hari';
        } elseif ($habit->frequency_type === Habit::FREQ_TIMES_PER_WEEK) {
            [$successRate, $currentStreak, $bestStreak] = $this->calculateWeeklyStats(
                $habit,
                $startDate,
                $today,
                $completedDates
            );
            $streakUnit = 'minggu';
        } else {
            [$successRate, $currentStreak, $bestStreak] = $this->calculateMonthlyStats(
                $habit,
                $startDate,
                $today,
                $completedDates
            );
            $streakUnit = 'bulan';
        }

        // Last 7 days mini consistency strip
        $last7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $key = $day->toDateString();
            $last7Days[] = [
                'date' => $key,
                'label' => Habit::WEEKDAYS[$day->dayOfWeekIso] ?? $day->format('D'),
                'scheduled' => $habit->isScheduledOn($day),
                'completed' => $completedDates->has($key),
                'is_today' => $i === 0,
            ];
        }

        return [
            'success_rate' => $successRate,
            'total_completed_days' => $totalCompletedDays,
            'current_streak' => $currentStreak,
            'best_streak' => $bestStreak,
            'streak_unit' => $streakUnit,
            'completed_today' => $completedToday,
            'scheduled_today' => $scheduledToday,
            'last_7_days' => $last7Days,
        ];
    }

    /**
     * Build monthly consistency calendar cells for a single habit.
     *
     * @return array<int, array{date: string, day: int, in_month: bool, is_today: bool, is_future: bool, scheduled: bool, completed: bool, notes: ?string}>
     */
    public function buildMonthlyCalendar(Habit $habit, Carbon $month, ?Carbon $asOf = null): array
    {
        $today = ($asOf ? $asOf->copy() : now())->startOfDay();
        $gridStart = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $logsByDate = $habit->logs()
            ->whereBetween('log_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->keyBy(fn (HabitLog $log) => $log->log_date->toDateString());

        $cells = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            /** @var HabitLog|null $log */
            $log = $logsByDate->get($dateKey);

            $cells[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $month->month,
                'is_today' => $cursor->isSameDay($today),
                'is_future' => $cursor->gt($today),
                'scheduled' => $habit->isScheduledOn($cursor),
                'completed' => $log?->is_completed ?? false,
                'notes' => $log?->notes,
            ];

            $cursor->addDay();
        }

        return $cells;
    }

    /**
     * Build weekly (last 8 weeks) and monthly (last 6 months) progression charts.
     *
     * @return array{
     *   weekly: array<int, array{label: string, completed: int, target: int, rate: int}>,
     *   monthly: array<int, array{label: string, completed: int, target: int, rate: int}>
     * }
     */
    public function buildTrendCharts(Habit $habit, ?Carbon $asOf = null): array
    {
        $today = ($asOf ? $asOf->copy() : now())->startOfDay();
        $earliestDate = $today->copy()->subMonths(5)->startOfMonth();

        $completedDates = $habit->logs()
            ->where('is_completed', true)
            ->whereDate('log_date', '>=', $earliestDate->toDateString())
            ->whereDate('log_date', '<=', $today->toDateString())
            ->pluck('log_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        // Weekly chart: last 8 weeks
        $weekly = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY)->subWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
            if ($weekEnd->gt($today)) {
                $weekEnd = $today->copy();
            }

            $completed = 0;
            $scheduled = 0;
            $cursor = $weekStart->copy();
            while ($cursor->lte($weekEnd)) {
                if ($habit->isScheduledOn($cursor)) {
                    $scheduled++;
                }
                if ($completedDates->has($cursor->toDateString())) {
                    $completed++;
                }
                $cursor->addDay();
            }

            $target = match ($habit->frequency_type) {
                Habit::FREQ_TIMES_PER_WEEK => max(1, $habit->frequency_target),
                Habit::FREQ_TIMES_PER_MONTH => max(1, (int) ceil($habit->frequency_target / 4)),
                default => $scheduled,
            };

            $rate = $target > 0 ? (int) min(100, round(($completed / $target) * 100)) : 0;

            $weekly[] = [
                'label' => $weekStart->format('d/m'),
                'completed' => $completed,
                'target' => $target,
                'rate' => $rate,
            ];
        }

        // Monthly chart: last 6 months
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $today->copy()->startOfMonth()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();
            if ($monthEnd->gt($today)) {
                $monthEnd = $today->copy();
            }

            $completed = 0;
            $scheduled = 0;
            $cursor = $monthStart->copy();
            while ($cursor->lte($monthEnd)) {
                if ($habit->isScheduledOn($cursor)) {
                    $scheduled++;
                }
                if ($completedDates->has($cursor->toDateString())) {
                    $completed++;
                }
                $cursor->addDay();
            }

            $target = match ($habit->frequency_type) {
                Habit::FREQ_TIMES_PER_MONTH => max(1, $habit->frequency_target),
                Habit::FREQ_TIMES_PER_WEEK => max(1, $habit->frequency_target * 4),
                default => $scheduled,
            };

            $rate = $target > 0 ? (int) min(100, round(($completed / $target) * 100)) : 0;

            $monthly[] = [
                'label' => $monthStart->translatedFormat('M Y'),
                'completed' => $completed,
                'target' => $target,
                'rate' => $rate,
            ];
        }

        return [
            'weekly' => $weekly,
            'monthly' => $monthly,
        ];
    }

    /**
     * @param  Collection<string, int>  $completedDates
     * @return array{0: int, 1: int, 2: int} [successRate, currentStreak, bestStreak]
     */
    private function calculateDayBasedStats(Habit $habit, Carbon $startDate, Carbon $today, Collection $completedDates): array
    {
        if ($startDate->gt($today)) {
            return [0, 0, 0];
        }

        $scheduledTotal = 0;
        $completedScheduled = 0;
        $runningStreak = 0;
        $bestStreak = 0;

        $cursor = $startDate->copy();
        while ($cursor->lte($today)) {
            if (! $habit->isScheduledOn($cursor)) {
                $cursor->addDay();
                continue;
            }

            $scheduledTotal++;
            $dateKey = $cursor->toDateString();

            if ($completedDates->has($dateKey)) {
                $completedScheduled++;
                $runningStreak++;
                if ($runningStreak > $bestStreak) {
                    $bestStreak = $runningStreak;
                }
            } elseif ($cursor->lt($today)) {
                // Past scheduled day missed -> resets streak.
                // Today not completed yet -> does not break yesterday's active streak.
                $runningStreak = 0;
            }

            $cursor->addDay();
        }

        $successRate = $scheduledTotal > 0
            ? (int) min(100, round(($completedScheduled / $scheduledTotal) * 100))
            : 0;

        return [$successRate, $runningStreak, $bestStreak];
    }

    /**
     * @param  Collection<string, int>  $completedDates
     * @return array{0: int, 1: int, 2: int} [successRate, currentStreak, bestStreak]
     */
    private function calculateWeeklyStats(Habit $habit, Carbon $startDate, Carbon $today, Collection $completedDates): array
    {
        if ($startDate->gt($today)) {
            return [0, 0, 0];
        }

        $target = max(1, $habit->frequency_target);
        $weekCursor = $startDate->copy()->startOfWeek(Carbon::MONDAY);
        $currentWeekStart = $today->copy()->startOfWeek(Carbon::MONDAY);

        $totalTarget = 0;
        $totalAchievedCapped = 0;
        $runningStreak = 0;
        $bestStreak = 0;

        while ($weekCursor->lte($currentWeekStart)) {
            $weekEnd = $weekCursor->copy()->endOfWeek(Carbon::SUNDAY);
            $completedInWeek = $this->countCompletedInRange($completedDates, $weekCursor, $weekEnd);

            $totalTarget += $target;
            $totalAchievedCapped += min($completedInWeek, $target);

            if ($completedInWeek >= $target) {
                $runningStreak++;
                if ($runningStreak > $bestStreak) {
                    $bestStreak = $runningStreak;
                }
            } elseif ($weekCursor->lt($currentWeekStart)) {
                $runningStreak = 0;
            }

            $weekCursor->addWeek();
        }

        $successRate = $totalTarget > 0
            ? (int) min(100, round(($totalAchievedCapped / $totalTarget) * 100))
            : 0;

        return [$successRate, $runningStreak, $bestStreak];
    }

    /**
     * @param  Collection<string, int>  $completedDates
     * @return array{0: int, 1: int, 2: int} [successRate, currentStreak, bestStreak]
     */
    private function calculateMonthlyStats(Habit $habit, Carbon $startDate, Carbon $today, Collection $completedDates): array
    {
        if ($startDate->gt($today)) {
            return [0, 0, 0];
        }

        $target = max(1, $habit->frequency_target);
        $monthCursor = $startDate->copy()->startOfMonth();
        $currentMonthStart = $today->copy()->startOfMonth();

        $totalTarget = 0;
        $totalAchievedCapped = 0;
        $runningStreak = 0;
        $bestStreak = 0;

        while ($monthCursor->lte($currentMonthStart)) {
            $monthEnd = $monthCursor->copy()->endOfMonth();
            $completedInMonth = $this->countCompletedInRange($completedDates, $monthCursor, $monthEnd);

            $totalTarget += $target;
            $totalAchievedCapped += min($completedInMonth, $target);

            if ($completedInMonth >= $target) {
                $runningStreak++;
                if ($runningStreak > $bestStreak) {
                    $bestStreak = $runningStreak;
                }
            } elseif ($monthCursor->lt($currentMonthStart)) {
                $runningStreak = 0;
            }

            $monthCursor->addMonth();
        }

        $successRate = $totalTarget > 0
            ? (int) min(100, round(($totalAchievedCapped / $totalTarget) * 100))
            : 0;

        return [$successRate, $runningStreak, $bestStreak];
    }

    /**
     * @param  Collection<string, int>  $completedDates
     */
    private function countCompletedInRange(Collection $completedDates, Carbon $from, Carbon $to): int
    {
        $fromKey = $from->toDateString();
        $toKey = $to->toDateString();
        $count = 0;

        foreach ($completedDates->keys() as $dateKey) {
            if ($dateKey >= $fromKey && $dateKey <= $toKey) {
                $count++;
            }
        }

        return $count;
    }
}

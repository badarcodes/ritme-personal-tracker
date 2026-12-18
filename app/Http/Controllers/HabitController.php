<?php

namespace App\Http\Controllers;

use App\Http\Requests\Habits\LogHabitRequest;
use App\Http\Requests\Habits\StoreHabitRequest;
use App\Http\Requests\Habits\UpdateHabitRequest;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Services\HabitStatisticsService;
use App\Services\RewardPointService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HabitController extends Controller
{
    public function __construct(
        private readonly HabitStatisticsService $statsService,
        private readonly RewardPointService $rewardPointService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->startOfDay();
        $todayKey = $today->toDateString();

        $statusFilter = (string) $request->query('status', 'active');
        if (! in_array($statusFilter, ['active', 'inactive', 'all'], true)) {
            $statusFilter = 'active';
        }

        $allHabits = $user->habits()
            ->with('logs')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $habitsWithStats = $allHabits->map(function (Habit $habit) use ($today, $todayKey): array {
            $todayLog = $habit->logs->first(fn (HabitLog $log) => $log->log_date->toDateString() === $todayKey);

            return [
                'habit' => $habit,
                'stats' => $this->statsService->calculate($habit, $today),
                'today_log' => $todayLog,
            ];
        });

        // Today's checklist: active habits scheduled today (or flexible weekly/monthly)
        $todayChecklist = $habitsWithStats
            ->filter(fn (array $item) => $item['habit']->is_active && $item['stats']['scheduled_today'])
            ->values();

        // Filtered cards list
        $filteredHabits = $habitsWithStats->filter(function (array $item) use ($statusFilter): bool {
            return match ($statusFilter) {
                'active' => $item['habit']->is_active,
                'inactive' => ! $item['habit']->is_active,
                default => true,
            };
        })->values();

        // Monthly activity overview calendar across all active habits
        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $activeHabitIds = $allHabits->where('is_active', true)->pluck('id');
        $completedCountsByDate = HabitLog::query()
            ->whereIn('habit_id', $activeHabitIds)
            ->where('is_completed', true)
            ->whereBetween('log_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->selectRaw('log_date, COUNT(*) as total')
            ->groupBy('log_date')
            ->pluck('total', 'log_date');

        $calendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $currentMonth->month,
                'is_today' => $cursor->isSameDay($today),
                'completed_count' => (int) ($completedCountsByDate[$dateKey] ?? 0),
            ];
            $cursor->addDay();
        }

        $activeCount = $allHabits->where('is_active', true)->count();
        $completedTodayCount = $todayChecklist->where('stats.completed_today', true)->count();
        $todayRate = $todayChecklist->count() > 0
            ? (int) round(($completedTodayCount / $todayChecklist->count()) * 100)
            : 0;

        $topStreakItem = $habitsWithStats
            ->filter(fn (array $item) => $item['habit']->is_active)
            ->sortByDesc(fn (array $item) => $item['stats']['current_streak'])
            ->first();

        return view('habits.index', [
            'habitsWithStats' => $filteredHabits,
            'todayChecklist' => $todayChecklist,
            'statusFilter' => $statusFilter,
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'calendarDays' => $calendarDays,
            'summary' => [
                'active_count' => $activeCount,
                'completed_today' => $completedTodayCount,
                'today_scheduled' => $todayChecklist->count(),
                'today_rate' => $todayRate,
                'top_streak' => $topStreakItem,
            ],
        ]);
    }

    public function create(): View
    {
        return view('habits.create', [
            'categories' => Habit::CATEGORIES,
            'icons' => Habit::ICONS,
            'colors' => Habit::COLORS,
            'frequencyTypes' => Habit::FREQUENCY_TYPES,
            'weekdays' => Habit::WEEKDAYS,
        ]);
    }

    public function store(StoreHabitRequest $request): RedirectResponse
    {
        $payload = $this->normalizeFrequencyPayload($request);

        $habit = $request->user()->habits()->create([
            'name' => $request->string('name')->trim()->toString(),
            'description' => $request->input('description'),
            'category' => $request->string('category')->trim()->toString(),
            'icon' => $request->string('icon')->toString(),
            'color' => $request->string('color')->toString(),
            'frequency_type' => $payload['frequency_type'],
            'frequency_target' => $payload['frequency_target'],
            'schedule_days' => $payload['schedule_days'],
            'schedule_time' => $request->input('schedule_time') ?: null,
            'start_date' => $request->input('start_date'),
            'duration_minutes' => $request->input('duration_minutes') ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('habits.show', $habit)
            ->with('success', 'Kebiasaan baru berhasil ditambahkan.');
    }

    public function show(Request $request, Habit $habit): View
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $habit->load('logs');

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $stats = $this->statsService->calculate($habit);
        $calendarCells = $this->statsService->buildMonthlyCalendar($habit, $currentMonth);
        $charts = $this->statsService->buildTrendCharts($habit);
        $recentLogs = $habit->logs->take(10);

        return view('habits.show', [
            'habit' => $habit,
            'stats' => $stats,
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'calendarCells' => $calendarCells,
            'charts' => $charts,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function edit(Request $request, Habit $habit): View
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        return view('habits.edit', [
            'habit' => $habit,
            'categories' => Habit::CATEGORIES,
            'icons' => Habit::ICONS,
            'colors' => Habit::COLORS,
            'frequencyTypes' => Habit::FREQUENCY_TYPES,
            'weekdays' => Habit::WEEKDAYS,
        ]);
    }

    public function update(UpdateHabitRequest $request, Habit $habit): RedirectResponse
    {
        $payload = $this->normalizeFrequencyPayload($request);

        $habit->update([
            'name' => $request->string('name')->trim()->toString(),
            'description' => $request->input('description'),
            'category' => $request->string('category')->trim()->toString(),
            'icon' => $request->string('icon')->toString(),
            'color' => $request->string('color')->toString(),
            'frequency_type' => $payload['frequency_type'],
            'frequency_target' => $payload['frequency_target'],
            'schedule_days' => $payload['schedule_days'],
            'schedule_time' => $request->input('schedule_time') ?: null,
            'start_date' => $request->input('start_date'),
            'duration_minutes' => $request->input('duration_minutes') ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('habits.show', $habit)
            ->with('success', 'Kebiasaan berhasil diperbarui.');
    }

    public function toggleToday(Request $request, Habit $habit): RedirectResponse
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $todayKey = now()->toDateString();
        $existing = $habit->logs()->whereDate('log_date', $todayKey)->first();
        $nextCompleted = ! ($existing?->is_completed ?? false);

        $notes = $request->has('notes')
            ? trim((string) $request->input('notes')) ?: null
            : ($existing?->notes);

        if ($existing) {
            $existing->update([
                'is_completed' => $nextCompleted,
                'notes' => $notes,
            ]);
        } else {
            $habit->logs()->create([
                'log_date' => $todayKey,
                'is_completed' => $nextCompleted,
                'notes' => $notes,
            ]);
        }

        if ($nextCompleted) {
            $this->rewardPointService->awardForHabit($habit, $todayKey);
        }

        return back()->with(
            'success',
            $nextCompleted
                ? "Kebiasaan '{$habit->name}' berhasil dicatat selesai hari ini."
                : "Status kebiasaan '{$habit->name}' hari ini dikembalikan ke belum selesai."
        );
    }

    public function log(LogHabitRequest $request, Habit $habit): RedirectResponse
    {
        $logDate = Carbon::parse($request->input('log_date'))->toDateString();
        $existing = $habit->logs()->whereDate('log_date', $logDate)->first();

        if ($existing) {
            $existing->update([
                'is_completed' => $request->boolean('is_completed'),
                'notes' => $request->input('notes') ?: null,
            ]);
        } else {
            $habit->logs()->create([
                'log_date' => $logDate,
                'is_completed' => $request->boolean('is_completed'),
                'notes' => $request->input('notes') ?: null,
            ]);
        }

        if ($request->boolean('is_completed')) {
            $this->rewardPointService->awardForHabit($habit, $logDate);
        }

        return redirect()
            ->route('habits.show', [
                'habit' => $habit,
                'month' => Carbon::parse($logDate)->format('Y-m'),
            ])
            ->with('success', 'Catatan progres kebiasaan berhasil disimpan.');
    }

    public function destroy(Request $request, Habit $habit): RedirectResponse
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $habit->delete();

        return redirect()
            ->route('habits.index')
            ->with('success', 'Kebiasaan berhasil dihapus.');
    }

    /**
     * Normalize frequency target and schedule days according to frequency type.
     *
     * @return array{frequency_type: string, frequency_target: int, schedule_days: array<int, int>|null}
     */
    private function normalizeFrequencyPayload(Request $request): array
    {
        $type = $request->string('frequency_type')->toString();

        if ($type === Habit::FREQ_SPECIFIC_DAYS) {
            $days = collect($request->input('schedule_days', []))
                ->map(fn ($day) => (int) $day)
                ->unique()
                ->sort()
                ->values()
                ->all();

            return [
                'frequency_type' => $type,
                'frequency_target' => max(1, count($days)),
                'schedule_days' => $days,
            ];
        }

        if (in_array($type, [Habit::FREQ_TIMES_PER_WEEK, Habit::FREQ_TIMES_PER_MONTH], true)) {
            return [
                'frequency_type' => $type,
                'frequency_target' => (int) $request->input('frequency_target', 1),
                'schedule_days' => null,
            ];
        }

        return [
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'schedule_days' => null,
        ];
    }
}

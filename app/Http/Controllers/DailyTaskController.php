<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\StoreDailyTaskRequest;
use App\Http\Requests\Tasks\UpdateDailyTaskRequest;
use App\Http\Requests\Tasks\UpdateDailyTaskStatusRequest;
use App\Models\DailyTask;
use App\Services\RewardPointService;
use App\Services\TaskGoalSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyTaskController extends Controller
{
    public function __construct(
        private readonly TaskGoalSyncService $syncService,
        private readonly RewardPointService $rewardPointService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $view = (string) $request->query('view', 'today');
        if (! in_array($view, ['today', 'upcoming', 'completed', 'all'], true)) {
            $view = 'today';
        }

        $date = (string) $request->query('date', '');
        $status = (string) $request->query('status', '');
        $priority = (string) $request->query('priority', '');
        $goalId = $request->query('goal_id');
        $search = trim((string) $request->query('search', ''));

        $query = $user->dailyTasks()
            ->with(['goal', 'milestone']);

        if ($date !== '') {
            $query->whereDate('activity_date', $date);
        } else {
            match ($view) {
                'today' => $query->whereDate('activity_date', $today),
                'upcoming' => $query->whereDate('activity_date', '>', $today)
                    ->whereNotIn('status', [DailyTask::STATUS_COMPLETED, DailyTask::STATUS_CANCELLED]),
                'completed' => $query->where('status', DailyTask::STATUS_COMPLETED),
                default => null,
            };
        }

        if ($status !== '' && array_key_exists($status, DailyTask::STATUSES)) {
            $query->where('status', $status);
        }

        if ($priority !== '' && array_key_exists($priority, DailyTask::PRIORITIES)) {
            $query->where('priority', $priority);
        }

        if ($goalId !== null && $goalId !== '') {
            $query->where('goal_id', (int) $goalId);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($view === 'completed') {
            $query->orderByDesc('completed_at')->orderByDesc('activity_date');
        } else {
            $query->orderByRaw("CASE WHEN status = 'completed' THEN 1 WHEN status = 'cancelled' THEN 2 ELSE 0 END")
                ->orderBy('activity_date')
                ->orderByRaw('CASE WHEN start_time IS NULL THEN 1 ELSE 0 END')
                ->orderBy('start_time')
                ->latest('id');
        }

        $tasks = $query->paginate(12)->withQueryString();

        $tabCounts = [
            'today' => $user->dailyTasks()->whereDate('activity_date', $today)->count(),
            'upcoming' => $user->dailyTasks()
                ->whereDate('activity_date', '>', $today)
                ->whereNotIn('status', [DailyTask::STATUS_COMPLETED, DailyTask::STATUS_CANCELLED])
                ->count(),
            'completed' => $user->dailyTasks()->where('status', DailyTask::STATUS_COMPLETED)->count(),
            'all' => $user->dailyTasks()->count(),
        ];

        $goals = $user->goals()->orderBy('title')->get(['id', 'title']);

        return view('tasks.index', [
            'tasks' => $tasks,
            'activeView' => $view,
            'tabCounts' => $tabCounts,
            'goals' => $goals,
            'statuses' => DailyTask::STATUSES,
            'priorities' => DailyTask::PRIORITIES,
            'filters' => [
                'date' => $date,
                'status' => $status,
                'priority' => $priority,
                'goal_id' => $goalId,
                'search' => $search,
            ],
        ]);
    }

    public function calendar(Request $request): View
    {
        $user = $request->user();

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $selectedParam = (string) $request->query('selected', '');
        try {
            $selectedDate = $selectedParam !== ''
                ? Carbon::parse($selectedParam)->startOfDay()
                : ($currentMonth->isSameMonth(now()) ? now()->startOfDay() : $currentMonth->copy());
        } catch (\Throwable) {
            $selectedDate = $currentMonth->copy();
        }

        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $monthTasks = $user->dailyTasks()
            ->with(['goal', 'milestone'])
            ->whereBetween('activity_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $tasksByDate = $monthTasks->groupBy(fn (DailyTask $task) => $task->activity_date->toDateString());

        $calendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $dayTasks = $tasksByDate->get($dateKey, collect());

            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'isCurrentMonth' => $cursor->month === $currentMonth->month,
                'isToday' => $cursor->isToday(),
                'isSelected' => $dateKey === $selectedDate->toDateString(),
                'totalCount' => $dayTasks->count(),
                'completedCount' => $dayTasks->where('status', DailyTask::STATUS_COMPLETED)->count(),
                'pendingCount' => $dayTasks->whereNotIn('status', [DailyTask::STATUS_COMPLETED, DailyTask::STATUS_CANCELLED])->count(),
            ];

            $cursor->addDay();
        }

        $selectedTasks = $tasksByDate->get($selectedDate->toDateString(), collect());

        return view('tasks.calendar', [
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'selectedDate' => $selectedDate,
            'calendarDays' => $calendarDays,
            'selectedTasks' => $selectedTasks,
            'statuses' => DailyTask::STATUSES,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $goals = $user->goals()
            ->with('milestones')
            ->orderBy('title')
            ->get();

        $defaultDate = (string) $request->query('date', now()->toDateString());

        return view('tasks.create', [
            'goals' => $goals,
            'priorities' => DailyTask::PRIORITIES,
            'statuses' => DailyTask::STATUSES,
            'defaultDate' => $defaultDate,
        ]);
    }

    public function store(StoreDailyTaskRequest $request): RedirectResponse
    {
        $status = $request->string('status')->toString();
        $isCompleted = $status === DailyTask::STATUS_COMPLETED;

        $task = $request->user()->dailyTasks()->create([
            'goal_id' => $request->input('goal_id') ?: null,
            'goal_milestone_id' => $request->input('goal_milestone_id') ?: null,
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'activity_date' => $request->input('activity_date'),
            'deadline' => $request->input('deadline') ?: null,
            'start_time' => $request->input('start_time') ?: null,
            'end_time' => $request->input('end_time') ?: null,
            'priority' => $request->string('priority')->toString(),
            'status' => $status,
            'completed_at' => $isCompleted ? now() : null,
            'notes' => $request->input('notes'),
        ]);

        $this->syncService->syncAfterChange(
            oldGoalId: null,
            oldMilestoneId: null,
            wasCompleted: false,
            newGoalId: $task->goal_id,
            newMilestoneId: $task->goal_milestone_id,
            isCompleted: $isCompleted,
        );

        if ($isCompleted) {
            $this->rewardPointService->awardForTask($task);
        }

        return redirect()
            ->route('tasks.index', ['view' => $task->activity_date->isToday() ? 'today' : 'all'])
            ->with('success', 'Aktivitas harian berhasil ditambahkan.');
    }

    public function edit(Request $request, DailyTask $task): View
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $goals = $request->user()->goals()
            ->with('milestones')
            ->orderBy('title')
            ->get();

        return view('tasks.edit', [
            'task' => $task,
            'goals' => $goals,
            'priorities' => DailyTask::PRIORITIES,
            'statuses' => DailyTask::STATUSES,
        ]);
    }

    public function update(UpdateDailyTaskRequest $request, DailyTask $task): RedirectResponse
    {
        $oldGoalId = $task->goal_id;
        $oldMilestoneId = $task->goal_milestone_id;
        $wasCompleted = $task->isCompleted();

        $newStatus = $request->string('status')->toString();
        $isCompleted = $newStatus === DailyTask::STATUS_COMPLETED;

        $task->update([
            'goal_id' => $request->input('goal_id') ?: null,
            'goal_milestone_id' => $request->input('goal_milestone_id') ?: null,
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'activity_date' => $request->input('activity_date'),
            'deadline' => $request->input('deadline') ?: null,
            'start_time' => $request->input('start_time') ?: null,
            'end_time' => $request->input('end_time') ?: null,
            'priority' => $request->string('priority')->toString(),
            'status' => $newStatus,
            'completed_at' => $isCompleted ? ($task->completed_at ?? now()) : null,
            'notes' => $request->input('notes'),
        ]);

        $this->syncService->syncAfterChange(
            oldGoalId: $oldGoalId,
            oldMilestoneId: $oldMilestoneId,
            wasCompleted: $wasCompleted,
            newGoalId: $task->goal_id,
            newMilestoneId: $task->goal_milestone_id,
            isCompleted: $isCompleted,
        );

        if ($isCompleted) {
            $this->rewardPointService->awardForTask($task);
        }

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Aktivitas harian berhasil diperbarui.');
    }

    public function toggle(Request $request, DailyTask $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $wasCompleted = $task->isCompleted();
        $nextCompleted = ! $wasCompleted;

        $task->update([
            'status' => $nextCompleted ? DailyTask::STATUS_COMPLETED : DailyTask::STATUS_PENDING,
            'completed_at' => $nextCompleted ? now() : null,
        ]);

        $this->syncService->syncAfterChange(
            oldGoalId: $task->goal_id,
            oldMilestoneId: $task->goal_milestone_id,
            wasCompleted: $wasCompleted,
            newGoalId: $task->goal_id,
            newMilestoneId: $task->goal_milestone_id,
            isCompleted: $nextCompleted,
        );

        if ($nextCompleted) {
            $this->rewardPointService->awardForTask($task);
        }

        return back()->with(
            'success',
            $nextCompleted
                ? 'Aktivitas ditandai selesai.'
                : 'Aktivitas dikembalikan ke status Pending.'
        );
    }

    public function updateStatus(UpdateDailyTaskStatusRequest $request, DailyTask $task): RedirectResponse
    {
        $wasCompleted = $task->isCompleted();
        $newStatus = $request->string('status')->toString();
        $isCompleted = $newStatus === DailyTask::STATUS_COMPLETED;

        $task->update([
            'status' => $newStatus,
            'completed_at' => $isCompleted ? ($task->completed_at ?? now()) : null,
        ]);

        $this->syncService->syncAfterChange(
            oldGoalId: $task->goal_id,
            oldMilestoneId: $task->goal_milestone_id,
            wasCompleted: $wasCompleted,
            newGoalId: $task->goal_id,
            newMilestoneId: $task->goal_milestone_id,
            isCompleted: $isCompleted,
        );

        if ($isCompleted) {
            $this->rewardPointService->awardForTask($task);
        }

        return back()->with('success', 'Status aktivitas berhasil diperbarui.');
    }

    public function destroy(Request $request, DailyTask $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $oldGoalId = $task->goal_id;
        $oldMilestoneId = $task->goal_milestone_id;
        $wasCompleted = $task->isCompleted();

        $task->delete();

        $this->syncService->syncAfterChange(
            oldGoalId: $oldGoalId,
            oldMilestoneId: $oldMilestoneId,
            wasCompleted: $wasCompleted,
            newGoalId: null,
            newMilestoneId: null,
            isCompleted: false,
        );

        return back()->with('success', 'Aktivitas harian berhasil dihapus.');
    }
}

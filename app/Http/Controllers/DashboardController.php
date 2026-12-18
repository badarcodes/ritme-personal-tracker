<?php

namespace App\Http\Controllers;

use App\Models\DailyTask;
use App\Models\Goal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $todayTasks = $user->dailyTasks()
            ->with(['goal', 'milestone'])
            ->whereDate('activity_date', $today)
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
        ]);
    }
}

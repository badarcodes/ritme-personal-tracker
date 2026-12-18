<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goals\StoreGoalRequest;
use App\Http\Requests\Goals\UpdateGoalProgressRequest;
use App\Http\Requests\Goals\UpdateGoalRequest;
use App\Models\Goal;
use App\Models\GoalCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        GoalCategory::ensureDefaultsForUser($user);

        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category');
        $status = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', 'deadline_asc');

        $query = $user->goals()
            ->with('category')
            ->withCount([
                'milestones',
                'milestones as completed_milestones_count' => fn ($q) => $q->where('is_completed', true),
            ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($categoryId !== null && $categoryId !== '') {
            $query->where('goal_category_id', (int) $categoryId);
        }

        if ($status !== '' && array_key_exists($status, Goal::STATUSES)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'deadline_desc' => $query
                ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('deadline')
                ->latest('id'),
            'latest' => $query->latest('created_at')->latest('id'),
            default => $query
                ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
                ->orderBy('deadline')
                ->latest('id'),
        };

        $goals = $query->paginate(9)->withQueryString();

        $allGoalsSummary = [
            'total' => $user->goals()->count(),
            'in_progress' => $user->goals()->where('status', Goal::STATUS_IN_PROGRESS)->count(),
            'completed' => $user->goals()->where('status', Goal::STATUS_COMPLETED)->count(),
            'avg_progress' => (int) round((float) ($user->goals()->avg('progress_percentage') ?? 0)),
        ];

        return view('goals.index', [
            'goals' => $goals,
            'categories' => $user->goalCategories()->get(),
            'statuses' => Goal::STATUSES,
            'summary' => $allGoalsSummary,
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        GoalCategory::ensureDefaultsForUser($user);

        return view('goals.create', [
            'categories' => $user->goalCategories()->get(),
            'priorities' => Goal::PRIORITIES,
            'statuses' => Goal::STATUSES,
            'targetTypes' => Goal::TARGET_TYPES,
        ]);
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $isNumeric = $request->string('target_type')->toString() === Goal::TYPE_NUMERIC;

        $goal = $request->user()->goals()->create([
            'goal_category_id' => $request->input('goal_category_id') ?: null,
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'start_date' => $request->input('start_date') ?: null,
            'deadline' => $request->input('deadline') ?: null,
            'priority' => $request->string('priority')->toString(),
            'status' => $request->string('status')->toString(),
            'target_type' => $request->string('target_type')->toString(),
            'target_value' => $isNumeric ? $request->input('target_value') : null,
            'current_value' => $isNumeric ? ($request->input('current_value') ?? 0) : 0,
            'progress_percentage' => 0,
            'notes' => $request->input('notes'),
        ]);

        $goal->recalculateProgress(true);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Target baru berhasil ditambahkan.');
    }

    public function show(Request $request, Goal $goal): View
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $goal->load(['category', 'milestones']);

        $nextMilestoneOrder = ((int) $goal->milestones->max('sort_order')) + 1;

        return view('goals.show', [
            'goal' => $goal,
            'nextMilestoneOrder' => $nextMilestoneOrder,
        ]);
    }

    public function edit(Request $request, Goal $goal): View
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $user = $request->user();
        GoalCategory::ensureDefaultsForUser($user);

        return view('goals.edit', [
            'goal' => $goal,
            'categories' => $user->goalCategories()->get(),
            'priorities' => Goal::PRIORITIES,
            'statuses' => Goal::STATUSES,
            'targetTypes' => Goal::TARGET_TYPES,
        ]);
    }

    public function update(UpdateGoalRequest $request, Goal $goal): RedirectResponse
    {
        $isNumeric = $request->string('target_type')->toString() === Goal::TYPE_NUMERIC;

        $goal->fill([
            'goal_category_id' => $request->input('goal_category_id') ?: null,
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'start_date' => $request->input('start_date') ?: null,
            'deadline' => $request->input('deadline') ?: null,
            'priority' => $request->string('priority')->toString(),
            'status' => $request->string('status')->toString(),
            'target_type' => $request->string('target_type')->toString(),
            'target_value' => $isNumeric ? $request->input('target_value') : null,
            'current_value' => $isNumeric ? ($request->input('current_value') ?? 0) : 0,
            'notes' => $request->input('notes'),
        ]);

        $goal->recalculateProgress(true);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Target berhasil diperbarui.');
    }

    public function updateProgress(UpdateGoalProgressRequest $request, Goal $goal): RedirectResponse
    {
        if ($goal->target_type !== Goal::TYPE_NUMERIC) {
            return redirect()
                ->route('goals.show', $goal)
                ->with('warning', 'Target bertipe Checklist menghitung progres secara otomatis dari milestone.');
        }

        $goal->current_value = $request->input('current_value');
        $goal->recalculateProgress(true);

        $message = $goal->status === Goal::STATUS_COMPLETED
            ? 'Progres diperbarui menjadi 100% dan status target otomatis menjadi Completed.'
            : 'Progres target berhasil diperbarui.';

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', $message);
    }

    public function destroy(Request $request, Goal $goal): RedirectResponse
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $goal->delete();

        return redirect()
            ->route('goals.index')
            ->with('success', 'Target berhasil dihapus.');
    }
}

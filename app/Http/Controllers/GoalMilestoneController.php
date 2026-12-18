<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goals\StoreGoalMilestoneRequest;
use App\Http\Requests\Goals\UpdateGoalMilestoneRequest;
use App\Models\Goal;
use App\Models\GoalMilestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoalMilestoneController extends Controller
{
    public function store(StoreGoalMilestoneRequest $request, Goal $goal): RedirectResponse
    {
        $isCompleted = $request->boolean('is_completed');
        $sortOrder = $request->input('sort_order')
            ?: (((int) $goal->milestones()->max('sort_order')) + 1);

        $goal->milestones()->create([
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'sort_order' => (int) $sortOrder,
            'deadline' => $request->input('deadline') ?: null,
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        $goal->recalculateProgress(true);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Milestone berhasil ditambahkan.');
    }

    public function update(UpdateGoalMilestoneRequest $request, Goal $goal, GoalMilestone $milestone): RedirectResponse
    {
        $isCompleted = $request->boolean('is_completed');

        $milestone->update([
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'sort_order' => (int) $request->input('sort_order'),
            'deadline' => $request->input('deadline') ?: null,
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? ($milestone->completed_at ?? now()) : null,
        ]);

        $goal->recalculateProgress(true);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Milestone berhasil diperbarui.');
    }

    public function toggle(Request $request, Goal $goal, GoalMilestone $milestone): RedirectResponse
    {
        abort_unless(
            $goal->user_id === $request->user()->id && $milestone->goal_id === $goal->id,
            403
        );

        $nextState = ! $milestone->is_completed;
        $milestone->update([
            'is_completed' => $nextState,
            'completed_at' => $nextState ? now() : null,
        ]);

        $goal->recalculateProgress(true);

        $message = $nextState
            ? 'Milestone ditandai selesai.'
            : 'Milestone dikembalikan ke status belum selesai.';

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', $message);
    }

    public function destroy(Request $request, Goal $goal, GoalMilestone $milestone): RedirectResponse
    {
        abort_unless(
            $goal->user_id === $request->user()->id && $milestone->goal_id === $goal->id,
            403
        );

        $milestone->delete();
        $goal->recalculateProgress(true);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Milestone berhasil dihapus.');
    }
}

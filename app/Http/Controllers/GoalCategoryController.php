<?php

namespace App\Http\Controllers;

use App\Http\Requests\Goals\StoreGoalCategoryRequest;
use App\Http\Requests\Goals\UpdateGoalCategoryRequest;
use App\Models\GoalCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoalCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        GoalCategory::ensureDefaultsForUser($user);

        $categories = $user->goalCategories()
            ->withCount('goals')
            ->get();

        return view('goals.categories.index', [
            'categories' => $categories,
            'colors' => GoalCategory::COLORS,
        ]);
    }

    public function store(StoreGoalCategoryRequest $request): RedirectResponse
    {
        $request->user()->goalCategories()->create([
            'name' => $request->string('name')->trim()->toString(),
            'color' => $request->string('color')->toString(),
            'is_default' => false,
        ]);

        return redirect()
            ->route('goals.categories.index')
            ->with('success', 'Kategori target berhasil ditambahkan.');
    }

    public function update(UpdateGoalCategoryRequest $request, GoalCategory $category): RedirectResponse
    {
        $category->update([
            'name' => $request->string('name')->trim()->toString(),
            'color' => $request->string('color')->toString(),
        ]);

        return redirect()
            ->route('goals.categories.index')
            ->with('success', 'Kategori target berhasil diperbarui.');
    }

    public function destroy(Request $request, GoalCategory $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 403);

        $category->delete();

        return redirect()
            ->route('goals.categories.index')
            ->with('success', 'Kategori target berhasil dihapus.');
    }
}

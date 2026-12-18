<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\GoalCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_categories_are_provisioned_and_crud_works_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('goals.categories.index'));
        $response->assertStatus(200);
        $this->assertCount(9, $user->goalCategories()->get());
        $response->assertSee('Keuangan');
        $response->assertSee('Personal Development');
        $response->assertSee('Proyek Pribadi');

        // Create custom category
        $this->actingAs($user)->post(route('goals.categories.store'), [
            'name' => 'Spiritual',
            'color' => 'indigo',
        ])->assertRedirect(route('goals.categories.index'));

        $category = $user->goalCategories()->where('name', 'Spiritual')->firstOrFail();

        // Update category
        $this->actingAs($user)->put(route('goals.categories.update', $category), [
            'name' => 'Ibadah & Spiritual',
            'color' => 'emerald',
        ])->assertRedirect(route('goals.categories.index'));

        $this->assertDatabaseHas('goal_categories', [
            'id' => $category->id,
            'name' => 'Ibadah & Spiritual',
            'color' => 'emerald',
        ]);

        // Delete category
        $this->actingAs($user)->delete(route('goals.categories.destroy', $category))
            ->assertRedirect(route('goals.categories.index'));

        $this->assertDatabaseMissing('goal_categories', ['id' => $category->id]);
    }

    public function test_user_can_create_edit_view_filter_sort_and_delete_goals(): void
    {
        $user = User::factory()->create();
        GoalCategory::ensureDefaultsForUser($user);
        $career = $user->goalCategories()->where('name', 'Karier')->firstOrFail();
        $finance = $user->goalCategories()->where('name', 'Keuangan')->firstOrFail();

        // Create checklist goal
        $createResponse = $this->actingAs($user)->post(route('goals.store'), [
            'title' => 'Menguasai Laravel',
            'description' => 'Membangun aplikasi web profesional dengan Laravel.',
            'goal_category_id' => $career->id,
            'start_date' => '2026-12-01',
            'deadline' => '2027-02-01',
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_CHECKLIST,
            'notes' => 'Latihan rutin setiap hari.',
        ]);

        $goal = Goal::query()->where('title', 'Menguasai Laravel')->firstOrFail();
        $createResponse->assertRedirect(route('goals.show', $goal));

        // Create numeric goal with earlier deadline
        $this->actingAs($user)->post(route('goals.store'), [
            'title' => 'Dana Darurat 20 Juta',
            'goal_category_id' => $finance->id,
            'start_date' => '2026-12-01',
            'deadline' => '2027-01-15',
            'priority' => Goal::PRIORITY_MEDIUM,
            'status' => Goal::STATUS_NOT_STARTED,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 20000000,
            'current_value' => 5000000,
        ])->assertRedirect();

        // Search filter
        $this->actingAs($user)
            ->get(route('goals.index', ['search' => 'Laravel']))
            ->assertStatus(200)
            ->assertSee('Menguasai Laravel')
            ->assertDontSee('Dana Darurat 20 Juta');

        // Category filter
        $this->actingAs($user)
            ->get(route('goals.index', ['category' => $finance->id]))
            ->assertStatus(200)
            ->assertSee('Dana Darurat 20 Juta')
            ->assertDontSee('Menguasai Laravel');

        // Status filter
        $this->actingAs($user)
            ->get(route('goals.index', ['status' => Goal::STATUS_IN_PROGRESS]))
            ->assertStatus(200)
            ->assertSee('Menguasai Laravel');

        // Deadline ascending order
        $this->actingAs($user)
            ->get(route('goals.index', ['sort' => 'deadline_asc']))
            ->assertStatus(200)
            ->assertSeeInOrder(['Dana Darurat 20 Juta', 'Menguasai Laravel']);

        // Edit goal
        $this->actingAs($user)->put(route('goals.update', $goal), [
            'title' => 'Menguasai Laravel 13',
            'description' => 'Diperbarui.',
            'goal_category_id' => $career->id,
            'start_date' => '2026-12-01',
            'deadline' => '2027-03-01',
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_CHECKLIST,
            'notes' => 'Fokus MVC dan Eloquent.',
        ])->assertRedirect(route('goals.show', $goal));

        $this->assertSame('Menguasai Laravel 13', $goal->fresh()->title);

        // Delete goal
        $this->actingAs($user)->delete(route('goals.destroy', $goal))
            ->assertRedirect(route('goals.index'));

        $this->assertDatabaseMissing('goals', ['id' => $goal->id]);
    }

    public function test_checklist_goal_progress_and_auto_completed_status_from_milestones(): void
    {
        $user = User::factory()->create();
        $goal = $user->goals()->create([
            'title' => 'Menguasai Laravel',
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_NOT_STARTED,
            'target_type' => Goal::TYPE_CHECKLIST,
        ]);

        // Add 2 milestones
        $this->actingAs($user)->post(route('goals.milestones.store', $goal), [
            'title' => 'Memahami dasar Laravel',
            'sort_order' => 1,
        ])->assertRedirect(route('goals.show', $goal));

        $this->actingAs($user)->post(route('goals.milestones.store', $goal), [
            'title' => 'Membuat CRUD',
            'sort_order' => 2,
        ])->assertRedirect(route('goals.show', $goal));

        $milestones = $goal->milestones()->get();
        $this->assertCount(2, $milestones);
        $this->assertSame(0, $goal->fresh()->progress_percentage);

        // Render goal detail view with milestones
        $this->actingAs($user)
            ->get(route('goals.show', $goal))
            ->assertStatus(200)
            ->assertSee('Memahami dasar Laravel')
            ->assertSee('Membuat CRUD');

        // Complete first milestone -> 50% & In Progress
        $this->actingAs($user)->patch(route('goals.milestones.toggle', [$goal, $milestones[0]]))
            ->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(50, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_IN_PROGRESS, $goal->status);

        // Complete second milestone -> 100% & auto Completed
        $this->actingAs($user)->patch(route('goals.milestones.toggle', [$goal, $milestones[1]]))
            ->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(100, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_COMPLETED, $goal->status);

        // Uncheck one milestone -> drops back to 50% & In Progress
        $this->actingAs($user)->patch(route('goals.milestones.toggle', [$goal, $milestones[1]]))
            ->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(50, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_IN_PROGRESS, $goal->status);

        // Edit milestone
        $this->actingAs($user)->put(route('goals.milestones.update', [$goal, $milestones[1]]), [
            'title' => 'Membuat CRUD Lengkap',
            'description' => 'Dengan validasi & relasi',
            'sort_order' => 2,
            'is_completed' => true,
        ])->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(100, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_COMPLETED, $goal->status);

        // Delete milestone -> remaining 1 completed milestone still 100%
        $this->actingAs($user)->delete(route('goals.milestones.destroy', [$goal, $milestones[1]]))
            ->assertRedirect(route('goals.show', $goal));

        $this->assertSame(100, $goal->fresh()->progress_percentage);
    }

    public function test_numeric_goal_progress_is_capped_at_100_and_auto_completes(): void
    {
        $user = User::factory()->create();
        $goal = $user->goals()->create([
            'title' => 'Membaca 10 Buku',
            'priority' => Goal::PRIORITY_MEDIUM,
            'status' => Goal::STATUS_NOT_STARTED,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 10,
            'current_value' => 0,
        ]);

        // Update progress to 4 -> 40% & In Progress
        $this->actingAs($user)->patch(route('goals.progress.update', $goal), [
            'current_value' => 4,
        ])->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(40, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_IN_PROGRESS, $goal->status);

        // Update progress exceeding target (15 / 10) -> capped at 100% & auto Completed
        $this->actingAs($user)->patch(route('goals.progress.update', $goal), [
            'current_value' => 15,
        ])->assertRedirect(route('goals.show', $goal));

        $goal->refresh();
        $this->assertSame(100, $goal->progress_percentage);
        $this->assertSame(Goal::STATUS_COMPLETED, $goal->status);
    }

    public function test_users_cannot_access_or_modify_other_users_goals_or_categories(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        GoalCategory::ensureDefaultsForUser($owner);
        $ownerCategory = $owner->goalCategories()->firstOrFail();

        $ownerGoal = $owner->goals()->create([
            'title' => 'Target Pribadi Owner',
            'goal_category_id' => $ownerCategory->id,
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 100,
            'current_value' => 20,
        ]);

        $this->actingAs($otherUser)->get(route('goals.show', $ownerGoal))->assertForbidden();
        $this->actingAs($otherUser)->get(route('goals.edit', $ownerGoal))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('goals.progress.update', $ownerGoal), ['current_value' => 90])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('goals.destroy', $ownerGoal))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('goals.categories.destroy', $ownerCategory))->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_daily_tasks_and_date_time_validation_works(): void
    {
        $user = User::factory()->create();

        // Validation: deadline before activity_date & end_time before start_time
        $this->actingAs($user)
            ->post(route('tasks.store'), [
                'title' => 'Aktivitas Invalid',
                'activity_date' => '2026-12-20',
                'deadline' => '2026-12-19',
                'start_time' => '14:00',
                'end_time' => '13:00',
                'priority' => DailyTask::PRIORITY_HIGH,
                'status' => DailyTask::STATUS_PENDING,
            ])
            ->assertSessionHasErrors(['deadline', 'end_time']);

        // Create valid task
        $this->actingAs($user)
            ->post(route('tasks.store'), [
                'title' => 'Review Kode Laravel',
                'description' => 'Memeriksa controller dan validasi.',
                'activity_date' => now()->toDateString(),
                'deadline' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '10:30',
                'priority' => DailyTask::PRIORITY_HIGH,
                'status' => DailyTask::STATUS_PENDING,
                'notes' => 'Fokus pada keamanan relasi.',
            ])
            ->assertRedirect();

        $task = DailyTask::query()->where('title', 'Review Kode Laravel')->firstOrFail();
        $this->assertNull($task->completed_at);

        // Update task
        $this->actingAs($user)
            ->put(route('tasks.update', $task), [
                'title' => 'Review Kode Laravel 13',
                'description' => 'Sudah diperbarui.',
                'activity_date' => now()->toDateString(),
                'deadline' => now()->addDays(2)->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
                'priority' => DailyTask::PRIORITY_MEDIUM,
                'status' => DailyTask::STATUS_IN_PROGRESS,
                'notes' => 'Catatan baru.',
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertSame('Review Kode Laravel 13', $task->fresh()->title);
        $this->assertSame(DailyTask::STATUS_IN_PROGRESS, $task->fresh()->status);

        // Delete task
        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect();

        $this->assertDatabaseMissing('daily_tasks', ['id' => $task->id]);
    }

    public function test_views_filters_and_checklist_completion_timestamp(): void
    {
        $user = User::factory()->create();
        $goal = $user->goals()->create([
            'title' => 'Target Belajar',
            'priority' => Goal::PRIORITY_MEDIUM,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_CHECKLIST,
        ]);

        $todayTask = $user->dailyTasks()->create([
            'goal_id' => $goal->id,
            'title' => 'Tugas Hari Ini',
            'activity_date' => now()->toDateString(),
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $upcomingTask = $user->dailyTasks()->create([
            'title' => 'Tugas Mendatang',
            'activity_date' => now()->addDays(3)->toDateString(),
            'priority' => DailyTask::PRIORITY_LOW,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        // Today view
        $this->actingAs($user)
            ->get(route('tasks.index', ['view' => 'today']))
            ->assertStatus(200)
            ->assertSee('Tugas Hari Ini')
            ->assertDontSee('Tugas Mendatang');

        // Upcoming view
        $this->actingAs($user)
            ->get(route('tasks.index', ['view' => 'upcoming']))
            ->assertStatus(200)
            ->assertSee('Tugas Mendatang')
            ->assertDontSee('Tugas Hari Ini');

        // Toggle checklist -> completed_at is recorded
        $this->actingAs($user)
            ->patch(route('tasks.toggle', $todayTask))
            ->assertRedirect();

        $todayTask->refresh();
        $this->assertSame(DailyTask::STATUS_COMPLETED, $todayTask->status);
        $this->assertNotNull($todayTask->completed_at);

        // Completed view
        $this->actingAs($user)
            ->get(route('tasks.index', ['view' => 'completed']))
            ->assertStatus(200)
            ->assertSee('Tugas Hari Ini');

        // Filter by priority & goal on All view
        $this->actingAs($user)
            ->get(route('tasks.index', ['view' => 'all', 'priority' => DailyTask::PRIORITY_HIGH, 'goal_id' => $goal->id]))
            ->assertStatus(200)
            ->assertSee('Tugas Hari Ini')
            ->assertDontSee('Tugas Mendatang');

        // Status update back to pending -> completed_at cleared
        $this->actingAs($user)
            ->patch(route('tasks.status.update', $todayTask), [
                'status' => DailyTask::STATUS_PENDING,
            ])
            ->assertRedirect();

        $todayTask->refresh();
        $this->assertSame(DailyTask::STATUS_PENDING, $todayTask->status);
        $this->assertNull($todayTask->completed_at);
    }

    public function test_goal_integration_avoids_double_counting_when_linked_to_milestone_and_goal(): void
    {
        $user = User::factory()->create();

        // Checklist goal with 2 milestones
        $checklistGoal = $user->goals()->create([
            'title' => 'Menguasai Laravel',
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_NOT_STARTED,
            'target_type' => Goal::TYPE_CHECKLIST,
        ]);

        $m1 = $checklistGoal->milestones()->create(['title' => 'Dasar Laravel', 'sort_order' => 1]);
        $m2 = $checklistGoal->milestones()->create(['title' => 'CRUD & Eloquent', 'sort_order' => 2]);

        // Create task linked to BOTH goal and milestone #1
        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Pelajari Routing & Blade',
            'goal_id' => $checklistGoal->id,
            'goal_milestone_id' => $m1->id,
            'activity_date' => now()->toDateString(),
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_PENDING,
        ])->assertRedirect();

        $linkedTask = DailyTask::query()->where('title', 'Pelajari Routing & Blade')->firstOrFail();

        // Complete the task -> milestone #1 completes, goal progress MUST be exactly 50% (1/2 milestones, NOT 2/3 = 67%)
        $this->actingAs($user)->patch(route('tasks.toggle', $linkedTask))->assertRedirect();

        $this->assertTrue($m1->fresh()->is_completed);
        $this->assertFalse($m2->fresh()->is_completed);
        $this->assertSame(50, $checklistGoal->fresh()->progress_percentage);
        $this->assertSame(Goal::STATUS_IN_PROGRESS, $checklistGoal->fresh()->status);

        // Numeric goal with 1 milestone + 1 task linked to both goal & milestone -> increments current_value ONCE (+1)
        $numericGoal = $user->goals()->create([
            'title' => 'Selesaikan 2 Modul',
            'priority' => Goal::PRIORITY_MEDIUM,
            'status' => Goal::STATUS_NOT_STARTED,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 2,
            'current_value' => 0,
        ]);
        $numMilestone = $numericGoal->milestones()->create(['title' => 'Modul 1', 'sort_order' => 1]);

        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Kerjakan Modul 1',
            'goal_id' => $numericGoal->id,
            'goal_milestone_id' => $numMilestone->id,
            'activity_date' => now()->toDateString(),
            'priority' => DailyTask::PRIORITY_MEDIUM,
            'status' => DailyTask::STATUS_COMPLETED,
        ])->assertRedirect();

        $numericGoal->refresh();
        $this->assertEquals(1.0, (float) $numericGoal->current_value);
        $this->assertSame(50, $numericGoal->progress_percentage);
    }

    public function test_monthly_calendar_and_dashboard_integration_work(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $selectedDay = now()->startOfMonth()->addDays(5)->toDateString();

        $user->dailyTasks()->create([
            'title' => 'Aktivitas Selesai Hari Ini',
            'activity_date' => $today,
            'priority' => DailyTask::PRIORITY_MEDIUM,
            'status' => DailyTask::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $user->dailyTasks()->create([
            'title' => 'Aktivitas Tertunda Hari Ini',
            'activity_date' => $today,
            'deadline' => now()->addDay()->toDateString(),
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $user->dailyTasks()->create([
            'title' => 'Aktivitas Kalender Tanggal 6',
            'activity_date' => $selectedDay,
            'priority' => DailyTask::PRIORITY_LOW,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        // Calendar page shows task for selected date
        $this->actingAs($user)
            ->get(route('tasks.calendar', [
                'month' => now()->format('Y-m'),
                'selected' => $selectedDay,
            ]))
            ->assertStatus(200)
            ->assertSee('Aktivitas Kalender Tanggal 6');

        // Dashboard shows today's tasks and nearest deadline
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Total Aktivitas Hari Ini')
            ->assertSee('Aktivitas Selesai Hari Ini')
            ->assertSee('Aktivitas Tertunda Hari Ini')
            ->assertSee('Deadline Terdekat');
    }

    public function test_users_cannot_access_or_modify_other_users_tasks(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownerTask = $owner->dailyTasks()->create([
            'title' => 'Rahasia Owner',
            'activity_date' => now()->toDateString(),
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $this->actingAs($otherUser)->get(route('tasks.edit', $ownerTask))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('tasks.toggle', $ownerTask))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('tasks.status.update', $ownerTask), ['status' => DailyTask::STATUS_COMPLETED])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('tasks.destroy', $ownerTask))->assertForbidden();
    }
}

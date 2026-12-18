<?php

namespace Tests\Feature;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\Reward;
use App\Models\RitmeNotification;
use App\Models\User;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationsRewardsSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_reminders_generate_without_spam_and_respect_ownership(): void
    {
        $owner = User::factory()->create(['in_app_reminders' => true]);
        $otherUser = User::factory()->create();

        // Use a date >= 25 so all 4 reminder types trigger in one run
        $checkDate = Carbon::parse('2026-12-26');

        $owner->goals()->create([
            'title' => 'Target Mendekati Deadline',
            'deadline' => $checkDate->copy()->addDays(2)->toDateString(),
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_CHECKLIST,
            'progress_percentage' => 40,
        ]);

        $owner->dailyTasks()->create([
            'title' => 'Tugas Belum Selesai',
            'activity_date' => $checkDate->toDateString(),
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $owner->habits()->create([
            'name' => 'Olahraga Pagi',
            'category' => 'Kesehatan',
            'icon' => 'dumbbell',
            'color' => 'emerald',
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'start_date' => $checkDate->copy()->subDays(2)->toDateString(),
            'is_active' => true,
        ]);

        $service = app(ReminderService::class);
        $firstRunCount = $service->generateForUser($owner, $checkDate);
        $this->assertSame(4, $firstRunCount);

        // Second run on the SAME date MUST create 0 duplicate reminders
        $secondRunCount = $service->generateForUser($owner, $checkDate);
        $this->assertSame(0, $secondRunCount);

        // Artisan scheduler command exits cleanly
        $this->assertSame(0, Artisan::call('ritme:send-reminders'));

        $notification = $owner->ritmeNotifications()->firstOrFail();

        // Notifications page & mark read
        $this->actingAs($owner)->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee('Target Mendekati Deadline');

        $this->actingAs($otherUser)->patch(route('notifications.read', $notification))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('notifications.destroy', $notification))->assertForbidden();

        $this->actingAs($owner)->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $owner->ritmeNotifications()->whereNull('read_at')->count());
    }

    public function test_reward_points_are_server_controlled_anti_farming_and_redeemable(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        // 1. Completing a DailyTask awards +10 pts ONCE (re-toggling cannot farm points)
        $task = $owner->dailyTasks()->create([
            'title' => 'Selesaikan Tugas',
            'activity_date' => now()->toDateString(),
            'priority' => DailyTask::PRIORITY_MEDIUM,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        $this->actingAs($owner)->patch(route('tasks.toggle', $task))->assertRedirect();
        $this->assertSame(10, $owner->pointsBalance());

        // Toggle off and on again -> balance MUST remain 10 (no farming!)
        $this->actingAs($owner)->patch(route('tasks.toggle', $task))->assertRedirect();
        $this->actingAs($owner)->patch(route('tasks.toggle', $task))->assertRedirect();
        $this->assertSame(10, $owner->pointsBalance());

        // 2. Completing a Habit awards +15 pts -> total 25
        $habit = $owner->habits()->create([
            'name' => 'Membaca',
            'category' => 'Belajar',
            'icon' => 'book-open',
            'color' => 'blue',
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);
        $this->actingAs($owner)->patch(route('habits.toggle-today', $habit))->assertRedirect();
        $this->assertSame(25, $owner->pointsBalance());

        // 3. Completing a Goal awards +50 pts -> total 75
        $goal = $owner->goals()->create([
            'title' => 'Target Buku',
            'priority' => Goal::PRIORITY_MEDIUM,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 5,
            'current_value' => 0,
        ]);
        $this->actingAs($owner)->patch(route('goals.progress.update', $goal), ['current_value' => 5])->assertRedirect();
        $this->assertSame(75, $owner->pointsBalance());

        // 4. Create a reward costing 60 pts and try tampering points_cost in redeem request
        $this->actingAs($owner)->post(route('rewards.store'), [
            'title' => 'Nonton Film Favorit',
            'description' => 'Apresiasi akhir pekan.',
            'points_cost' => 60,
            'is_active' => '1',
        ])->assertRedirect(route('rewards.index'));

        $reward = Reward::query()->where('title', 'Nonton Film Favorit')->firstOrFail();

        // Tampering attempt in request body (points_cost=1) is ignored; server deducts 60 pts
        $this->actingAs($owner)->post(route('rewards.redeem', $reward), [
            'points_cost' => 1,
            'points' => 9999,
        ])->assertRedirect(route('rewards.index'));

        $this->assertSame(15, $owner->pointsBalance());

        // Insufficient points for second redemption (needs 60, balance 15)
        $this->actingAs($owner)->post(route('rewards.redeem', $reward))
            ->assertRedirect(route('rewards.index'))
            ->assertSessionHas('warning');

        $this->assertSame(15, $owner->pointsBalance());

        // Other user cannot redeem or delete owner's reward
        $this->actingAs($otherUser)->post(route('rewards.redeem', $reward))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('rewards.destroy', $reward))->assertForbidden();
    }

    public function test_enhanced_settings_avatar_upload_and_theme_preference_work(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        // Reject invalid non-image avatar
        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'timezone' => 'Asia/Jakarta',
            'theme_preference' => 'slate',
            'avatar' => UploadedFile::fake()->create('script.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('avatar');

        // Upload valid PNG avatar + update theme & reminder preferences
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => 'Pengguna Final RITME',
            'email' => $user->email,
            'bio' => 'Siap rilis produksi.',
            'timezone' => 'Asia/Jakarta',
            'theme_preference' => 'navy',
            'in_app_reminders' => '1',
            'email_notifications' => '1',
            'weekly_summary' => '1',
            'avatar' => UploadedFile::fake()->createWithContent('avatar.png', $pngBytes),
        ])->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertSame('navy', $user->theme_preference);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);

        $this->actingAs($user)->get(route('settings.avatar'))->assertStatus(200);
    }
}

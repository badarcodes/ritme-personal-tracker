<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use App\Services\HabitStatisticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_habits_with_all_fields(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->post(route('habits.store'), [
            'name' => 'Olahraga Pagi',
            'description' => 'Jogging ringan 30 menit.',
            'category' => 'Kesehatan',
            'icon' => 'dumbbell',
            'color' => 'emerald',
            'frequency_type' => Habit::FREQ_SPECIFIC_DAYS,
            'schedule_days' => [1, 3, 5],
            'schedule_time' => '06:00',
            'start_date' => now()->subDays(7)->toDateString(),
            'duration_minutes' => 30,
            'is_active' => '1',
        ]);

        $habit = Habit::query()->where('name', 'Olahraga Pagi')->firstOrFail();
        $createResponse->assertRedirect(route('habits.show', $habit));
        $this->assertSame([1, 3, 5], $habit->schedule_days);
        $this->assertSame(3, $habit->frequency_target);

        // Render index and show pages
        $this->actingAs($user)->get(route('habits.index'))
            ->assertStatus(200)
            ->assertSee('Olahraga Pagi');

        $this->actingAs($user)->get(route('habits.show', $habit))
            ->assertStatus(200)
            ->assertSee('Grafik Perkembangan Mingguan')
            ->assertSee('Grafik Perkembangan Bulanan')
            ->assertSee('Kalender Konsistensi');

        // Update habit
        $this->actingAs($user)->put(route('habits.update', $habit), [
            'name' => 'Olahraga & Stretching',
            'description' => 'Diperbarui.',
            'category' => 'Kesehatan',
            'icon' => 'heart-pulse',
            'color' => 'blue',
            'frequency_type' => Habit::FREQ_DAILY,
            'start_date' => now()->subDays(7)->toDateString(),
            'duration_minutes' => 45,
            'is_active' => '1',
        ])->assertRedirect(route('habits.show', $habit));

        $this->assertSame('Olahraga & Stretching', $habit->fresh()->name);
        $this->assertSame(Habit::FREQ_DAILY, $habit->fresh()->frequency_type);

        // Delete habit
        $this->actingAs($user)->delete(route('habits.destroy', $habit))
            ->assertRedirect(route('habits.index'));

        $this->assertDatabaseMissing('habits', ['id' => $habit->id]);
    }

    public function test_habit_log_enforces_single_record_per_habit_per_date(): void
    {
        $user = User::factory()->create();
        $habit = $user->habits()->create([
            'name' => 'Minum Air 2L',
            'category' => 'Kesehatan',
            'icon' => 'droplets',
            'color' => 'sky',
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'start_date' => now()->subDays(3)->toDateString(),
            'is_active' => true,
        ]);

        $date = now()->toDateString();

        // First log
        $this->actingAs($user)->post(route('habits.log', $habit), [
            'log_date' => $date,
            'is_completed' => '1',
            'notes' => 'Catatan awal',
        ])->assertRedirect();

        // Second log on the SAME date -> must update, NOT duplicate
        $this->actingAs($user)->post(route('habits.log', $habit), [
            'log_date' => $date,
            'is_completed' => '1',
            'notes' => 'Catatan diperbarui',
        ])->assertRedirect();

        $this->assertSame(1, HabitLog::query()->where('habit_id', $habit->id)->whereDate('log_date', $date)->count());
        $this->assertSame('Catatan diperbarui', $habit->logs()->whereDate('log_date', $date)->firstOrFail()->notes);

        // Toggle today flips completion without creating a second row
        $this->actingAs($user)->patch(route('habits.toggle-today', $habit))->assertRedirect();
        $this->assertSame(1, HabitLog::query()->where('habit_id', $habit->id)->whereDate('log_date', $date)->count());
        $this->assertFalse($habit->logs()->whereDate('log_date', $date)->firstOrFail()->is_completed);
    }

    public function test_streak_calculation_respects_specific_days_and_non_scheduled_days_do_not_fail(): void
    {
        $user = User::factory()->create();
        // Fixed reference: Monday 2026-12-07 to Friday 2026-12-11
        $monday = Carbon::parse('2026-12-07');
        $wednesday = Carbon::parse('2026-12-09');
        $friday = Carbon::parse('2026-12-11');

        $habit = $user->habits()->create([
            'name' => 'Latihan Gym',
            'category' => 'Kesehatan',
            'icon' => 'dumbbell',
            'color' => 'blue',
            'frequency_type' => Habit::FREQ_SPECIFIC_DAYS,
            'frequency_target' => 3,
            'schedule_days' => [1, 3, 5], // Mon, Wed, Fri
            'start_date' => $monday->toDateString(),
            'is_active' => true,
        ]);

        // Log Mon, Wed, Fri (Tue & Thu are NOT scheduled and have NO logs)
        foreach ([$monday, $wednesday, $friday] as $date) {
            $habit->logs()->create([
                'log_date' => $date->toDateString(),
                'is_completed' => true,
            ]);
        }

        $stats = app(HabitStatisticsService::class)->calculate($habit, $friday);

        $this->assertSame(100, $stats['success_rate']);
        $this->assertSame(3, $stats['total_completed_days']);
        $this->assertSame(3, $stats['current_streak']);
        $this->assertSame(3, $stats['best_streak']);
        $this->assertSame('hari', $stats['streak_unit']);
    }

    public function test_weekly_and_monthly_frequency_statistics_are_accurate(): void
    {
        $user = User::factory()->create();
        $service = app(HabitStatisticsService::class);

        // Weekly habit: 2x per week across 2 weeks
        $week1Mon = Carbon::parse('2026-12-07');
        $week2Sun = Carbon::parse('2026-12-20');

        $weeklyHabit = $user->habits()->create([
            'name' => 'Menulis Artikel',
            'category' => 'Produktivitas',
            'icon' => 'book-open',
            'color' => 'indigo',
            'frequency_type' => Habit::FREQ_TIMES_PER_WEEK,
            'frequency_target' => 2,
            'start_date' => $week1Mon->toDateString(),
            'is_active' => true,
        ]);

        foreach (['2026-12-08', '2026-12-10', '2026-12-15', '2026-12-18'] as $date) {
            $weeklyHabit->logs()->create(['log_date' => $date, 'is_completed' => true]);
        }

        $weeklyStats = $service->calculate($weeklyHabit, $week2Sun);
        $this->assertSame(100, $weeklyStats['success_rate']);
        $this->assertSame(2, $weeklyStats['current_streak']);
        $this->assertSame(2, $weeklyStats['best_streak']);
        $this->assertSame('minggu', $weeklyStats['streak_unit']);

        // Monthly habit: 3x per month
        $monthlyHabit = $user->habits()->create([
            'name' => 'Review Keuangan',
            'category' => 'Keuangan',
            'icon' => 'wallet',
            'color' => 'emerald',
            'frequency_type' => Habit::FREQ_TIMES_PER_MONTH,
            'frequency_target' => 3,
            'start_date' => '2026-12-01',
            'is_active' => true,
        ]);

        foreach (['2026-12-02', '2026-12-10', '2026-12-15'] as $date) {
            $monthlyHabit->logs()->create(['log_date' => $date, 'is_completed' => true]);
        }

        $monthlyStats = $service->calculate($monthlyHabit, Carbon::parse('2026-12-18'));
        $this->assertSame(100, $monthlyStats['success_rate']);
        $this->assertSame(1, $monthlyStats['current_streak']);
        $this->assertSame('bulan', $monthlyStats['streak_unit']);
    }

    public function test_dashboard_displays_habit_summary_and_other_users_are_forbidden(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $habit = $owner->habits()->create([
            'name' => 'Membaca Buku',
            'category' => 'Belajar',
            'icon' => 'book-open',
            'color' => 'blue',
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'start_date' => now()->subDays(2)->toDateString(),
            'is_active' => true,
        ]);

        $habit->logs()->create([
            'log_date' => now()->toDateString(),
            'is_completed' => true,
        ]);

        // Dashboard shows habit summary
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ringkasan Habit Tracker')
            ->assertSee('Total Habit Aktif')
            ->assertSee('Habit Selesai Hari Ini')
            ->assertSee('Keberhasilan Habit Hari Ini')
            ->assertSee('Habit Streak Tertinggi')
            ->assertSee('Membaca Buku');

        // Access control: other user cannot view, edit, log, toggle, or delete
        $this->actingAs($otherUser)->get(route('habits.show', $habit))->assertForbidden();
        $this->actingAs($otherUser)->get(route('habits.edit', $habit))->assertForbidden();
        $this->actingAs($otherUser)->patch(route('habits.toggle-today', $habit))->assertForbidden();
        $this->actingAs($otherUser)->post(route('habits.log', $habit), [
            'log_date' => now()->toDateString(),
            'is_completed' => '1',
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('habits.destroy', $habit))->assertForbidden();
    }
}

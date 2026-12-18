<?php

namespace Tests\Feature;

use App\Models\DailyTask;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAndEvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_life_score_handles_empty_partial_and_full_data_transparently(): void
    {
        $service = app(AnalyticsService::class);

        // 1. Empty user data -> score 0, has_data = false
        $empty = $service->calculateLifeScore(0, 0, 0, 0, 0, 0, 0, 7);
        $this->assertFalse($empty['has_data']);
        $this->assertSame(0, $empty['score']);

        // 2. Partial data (only tasks 100% & goals 80%, no habits/journal) -> normalized (100*30 + 80*25) / 55 = 91
        $partial = $service->calculateLifeScore(2, 2, 0, 0, 1, 80, 0, 7);
        $this->assertTrue($partial['has_data']);
        $this->assertSame(91, $partial['score']);

        // 3. Full data -> exact weighted score (100*0.3 + 50*0.3 + 80*0.25 + 100*0.15) = 80
        $full = $service->calculateLifeScore(4, 4, 4, 2, 2, 80, 7, 7);
        $this->assertTrue($full['has_data']);
        $this->assertSame(80, $full['score']);
    }

    public function test_analytics_dashboard_uses_actual_user_data_and_isolates_other_users(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $today = now()->toDateString();

        // Populate actual data for $user
        $user->goals()->create([
            'title' => 'Target Selesai',
            'priority' => Goal::PRIORITY_HIGH,
            'status' => Goal::STATUS_COMPLETED,
            'target_type' => Goal::TYPE_NUMERIC,
            'target_value' => 10,
            'current_value' => 10,
            'progress_percentage' => 100,
        ]);

        $user->dailyTasks()->create([
            'title' => 'Aktivitas Tuntas',
            'activity_date' => $today,
            'priority' => DailyTask::PRIORITY_HIGH,
            'status' => DailyTask::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $habit = $user->habits()->create([
            'name' => 'Olahraga',
            'category' => 'Kesehatan',
            'icon' => 'dumbbell',
            'color' => 'emerald',
            'frequency_type' => Habit::FREQ_DAILY,
            'frequency_target' => 1,
            'start_date' => $today,
            'is_active' => true,
        ]);
        $habit->logs()->create(['log_date' => $today, 'is_completed' => true]);

        $user->journalEntries()->create([
            'title' => 'Refleksi Hari Ini',
            'content' => 'Berjalan lancar.',
            'entry_date' => $today,
            'mood' => JournalEntry::MOOD_VERY_HAPPY,
        ]);

        // Populate data for $otherUser (must not leak)
        $otherUser->goals()->create([
            'title' => 'Target Milik Orang Lain',
            'priority' => Goal::PRIORITY_LOW,
            'status' => Goal::STATUS_IN_PROGRESS,
            'target_type' => Goal::TYPE_CHECKLIST,
            'progress_percentage' => 10,
        ]);

        // Test all 4 period filters render cleanly
        foreach ([
            ['period' => 'weekly'],
            ['period' => 'monthly'],
            ['period' => 'yearly'],
            ['period' => 'custom', 'start_date' => $today, 'end_date' => $today],
        ] as $params) {
            $this->actingAs($user)
                ->get(route('analytics.index', $params))
                ->assertStatus(200)
                ->assertSee('Indikator Ritme Pribadi')
                ->assertSee('Penyelesaian Aktivitas Harian')
                ->assertDontSee('Target Milik Orang Lain');
        }

        // Dashboard displays Life Score overview
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Life Score Bulan Ini')
            ->assertSee('Evaluasi Perkembangan RITME');
    }

    public function test_daily_evaluation_monthly_review_and_pdf_export_work(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $monthKey = now()->format('Y-m');

        $user->dailyTasks()->create([
            'title' => 'Task Selesai Evaluasi',
            'activity_date' => $today,
            'priority' => DailyTask::PRIORITY_MEDIUM,
            'status' => DailyTask::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $user->dailyTasks()->create([
            'title' => 'Task Belum Selesai Evaluasi',
            'activity_date' => $today,
            'priority' => DailyTask::PRIORITY_MEDIUM,
            'status' => DailyTask::STATUS_PENDING,
        ]);

        // Daily Evaluation page
        $this->actingAs($user)
            ->get(route('analytics.daily', ['date' => $today]))
            ->assertStatus(200)
            ->assertSee('Task Selesai Evaluasi')
            ->assertSee('Task Belum Selesai Evaluasi');

        // Save Monthly Review reflection
        $this->actingAs($user)
            ->put(route('analytics.monthly.save'), [
                'review_month' => $monthKey,
                'best_achievement' => 'Konsisten menyelesaikan modul RITME.',
                'next_month_improvements' => 'Tingkatkan jam tidur dan olahraga pagi.',
                'summary_notes' => 'Bulan yang sangat produktif.',
            ])
            ->assertRedirect(route('analytics.monthly', ['month' => $monthKey]));

        // Monthly Review page shows saved reflection
        $this->actingAs($user)
            ->get(route('analytics.monthly', ['month' => $monthKey]))
            ->assertStatus(200)
            ->assertSee('Konsisten menyelesaikan modul RITME.')
            ->assertSee('Tingkatkan jam tidur dan olahraga pagi.');

        // Export PDF returns valid PDF download
        $pdfResponse = $this->actingAs($user)
            ->get(route('analytics.monthly.pdf', ['month' => $monthKey]));

        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}

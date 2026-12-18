<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DailyJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_journal_entries_with_reflections_and_mood(): void
    {
        $user = User::factory()->create();

        $createResponse = $this->actingAs($user)->post(route('journal.store'), [
            'title' => 'Hari Produktif di RITME',
            'content' => 'Berhasil menyelesaikan modul penting dengan tenang.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_VERY_HAPPY,
            'category' => 'Refleksi Harian',
            'tags' => 'fokus, syukur, laravel',
            'reflection_achievements' => 'Menyelesaikan 3 tugas prioritas.',
            'reflection_gratitude' => 'Bersyukur atas kesehatan dan waktu yang cukup.',
            'additional_notes' => 'Pertahankan jam tidur sebelum pukul 23:00.',
        ]);

        $entry = JournalEntry::query()->where('title', 'Hari Produktif di RITME')->firstOrFail();
        $createResponse->assertRedirect(route('journal.show', $entry));

        // Detail page renders reflections & content
        $this->actingAs($user)
            ->get(route('journal.show', $entry))
            ->assertStatus(200)
            ->assertSee('Hari Produktif di RITME')
            ->assertSee('Sangat Bahagia')
            ->assertSee('Menyelesaikan 3 tugas prioritas.')
            ->assertSee('Apa hal yang saya syukuri?');

        // Update journal
        $this->actingAs($user)->put(route('journal.update', $entry), [
            'title' => 'Hari Sangat Produktif',
            'content' => 'Isi catatan diperbarui.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_HAPPY,
            'category' => 'Pembelajaran',
            'tags' => 'fokus, refleksi',
            'reflection_tomorrow' => 'Mulai pagi dengan olahraga 20 menit.',
        ])->assertRedirect(route('journal.show', $entry));

        $entry->refresh();
        $this->assertSame('Hari Sangat Produktif', $entry->title);
        $this->assertSame(JournalEntry::MOOD_HAPPY, $entry->mood);

        // Delete journal
        $this->actingAs($user)->delete(route('journal.destroy', $entry))
            ->assertRedirect(route('journal.index'));

        $this->assertDatabaseMissing('journal_entries', ['id' => $entry->id]);
    }

    public function test_photo_validation_private_storage_and_cleanup_work(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        // Reject non-image file
        $this->actingAs($owner)->post(route('journal.store'), [
            'title' => 'Upload Invalid',
            'content' => 'Tes file non gambar.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_NEUTRAL,
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        // Reject oversized image (> 2048 KB)
        $this->actingAs($owner)->post(route('journal.store'), [
            'title' => 'Upload Terlalu Besar',
            'content' => 'Tes batas ukuran.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_NEUTRAL,
            'photo' => UploadedFile::fake()->create('besar.png', 3000, 'image/png'),
        ])->assertSessionHasErrors('photo');

        // Upload valid PNG photo (genuine 1x1 PNG bytes, no GD dependency)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $validPhoto = UploadedFile::fake()->createWithContent('momen.png', $pngBytes);
        $this->actingAs($owner)->post(route('journal.store'), [
            'title' => 'Momen Sore',
            'content' => 'Langit sore sangat cerah.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_HAPPY,
            'photo' => $validPhoto,
        ])->assertRedirect();

        $entry = JournalEntry::query()->where('title', 'Momen Sore')->firstOrFail();
        $this->assertNotNull($entry->photo_path);
        Storage::disk('local')->assertExists($entry->photo_path);

        // Owner can view private photo, other user gets 403 Forbidden
        $this->actingAs($owner)->get(route('journal.photo', $entry))->assertStatus(200);
        $this->actingAs($otherUser)->get(route('journal.photo', $entry))->assertForbidden();

        // Deleting journal removes stored file
        $storedPath = $entry->photo_path;
        $this->actingAs($owner)->delete(route('journal.destroy', $entry))->assertRedirect();
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_search_mood_date_filters_and_calendar_view_work(): void
    {
        $user = User::factory()->create();
        $today = now()->toDateString();
        $otherDay = now()->startOfMonth()->addDays(4)->toDateString();

        $user->journalEntries()->create([
            'title' => 'Refleksi Bahagia',
            'content' => 'Hari yang menyenangkan bersama keluarga.',
            'entry_date' => $today,
            'mood' => JournalEntry::MOOD_VERY_HAPPY,
            'tags' => 'keluarga',
        ]);

        $user->journalEntries()->create([
            'title' => 'Hari Penuh Tantangan',
            'content' => 'Banyak pekerjaan mendadak hari ini.',
            'entry_date' => $otherDay,
            'mood' => JournalEntry::MOOD_BAD,
            'tags' => 'kerja',
        ]);

        // Search
        $this->actingAs($user)
            ->get(route('journal.index', ['search' => 'keluarga']))
            ->assertStatus(200)
            ->assertSee('Refleksi Bahagia')
            ->assertDontSee('Hari Penuh Tantangan');

        // Mood filter
        $this->actingAs($user)
            ->get(route('journal.index', ['mood' => JournalEntry::MOOD_BAD]))
            ->assertStatus(200)
            ->assertSee('Hari Penuh Tantangan')
            ->assertDontSee('Refleksi Bahagia');

        // Date filter
        $this->actingAs($user)
            ->get(route('journal.index', ['date' => $otherDay]))
            ->assertStatus(200)
            ->assertSee('Hari Penuh Tantangan');

        // Calendar view
        $this->actingAs($user)
            ->get(route('journal.calendar', ['month' => now()->format('Y-m'), 'selected' => $otherDay]))
            ->assertStatus(200)
            ->assertSee('Hari Penuh Tantangan');
    }

    public function test_dashboard_displays_journal_summary_and_other_users_cannot_access_private_journals(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $entry = $owner->journalEntries()->create([
            'title' => 'Catatan Pribadi Owner',
            'content' => 'Hanya boleh dibaca pemiliknya.',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_HAPPY,
        ]);

        // Dashboard shows journal summary
        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ringkasan Daily Journal')
            ->assertSee('Jurnal Bulan Ini')
            ->assertSee('Mood Paling Sering')
            ->assertSee('Jurnal Terakhir')
            ->assertSee('Catatan Pribadi Owner')
            ->assertSee('Kalender Menulis');

        // Privacy check: other user is strictly forbidden
        $this->actingAs($otherUser)->get(route('journal.show', $entry))->assertForbidden();
        $this->actingAs($otherUser)->get(route('journal.edit', $entry))->assertForbidden();
        $this->actingAs($otherUser)->put(route('journal.update', $entry), [
            'title' => 'Hacked',
            'content' => 'Hacked',
            'entry_date' => now()->toDateString(),
            'mood' => JournalEntry::MOOD_SAD,
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete(route('journal.destroy', $entry))->assertForbidden();
    }
}

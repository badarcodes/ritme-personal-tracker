<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'content',
    'entry_date',
    'mood',
    'photo_path',
    'category',
    'tags',
    'reflection_achievements',
    'reflection_unachieved',
    'reflection_challenges',
    'reflection_gratitude',
    'reflection_tomorrow',
    'additional_notes',
])]
class JournalEntry extends Model
{
    use HasFactory;

    public const MOOD_VERY_HAPPY = 'very_happy';
    public const MOOD_HAPPY = 'happy';
    public const MOOD_NEUTRAL = 'neutral';
    public const MOOD_BAD = 'bad';
    public const MOOD_SAD = 'sad';

    /**
     * @var array<string, array{label: string, emoji: string, badge: string}>
     */
    public const MOODS = [
        self::MOOD_VERY_HAPPY => [
            'label' => 'Sangat Bahagia',
            'emoji' => '😄',
            'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
        ],
        self::MOOD_HAPPY => [
            'label' => 'Bahagia',
            'emoji' => '🙂',
            'badge' => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        ],
        self::MOOD_NEUTRAL => [
            'label' => 'Biasa Saja',
            'emoji' => '😐',
            'badge' => 'bg-slate-100 text-slate-700 ring-slate-200/80',
        ],
        self::MOOD_BAD => [
            'label' => 'Kurang Baik',
            'emoji' => '😕',
            'badge' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
        ],
        self::MOOD_SAD => [
            'label' => 'Sedih',
            'emoji' => '😢',
            'badge' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
        ],
    ];

    /**
     * Guided daily reflection prompts.
     *
     * @var array<string, string>
     */
    public const REFLECTION_QUESTIONS = [
        'reflection_achievements' => 'Apa pencapaian saya hari ini?',
        'reflection_unachieved' => 'Apa yang belum berhasil saya lakukan?',
        'reflection_challenges' => 'Apa tantangan yang saya hadapi?',
        'reflection_gratitude' => 'Apa hal yang saya syukuri?',
        'reflection_tomorrow' => 'Apa yang ingin saya perbaiki besok?',
    ];

    /**
     * Suggested categories for journal entries.
     *
     * @var array<int, string>
     */
    public const CATEGORIES = [
        'Refleksi Harian',
        'Pekerjaan & Karier',
        'Pembelajaran',
        'Kesehatan & Diri',
        'Keluarga & Relasi',
        'Rasa Syukur',
        'Ide & Catatan',
        'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moodLabel(): string
    {
        return self::MOODS[$this->mood]['label'] ?? ucfirst($this->mood);
    }

    public function moodEmoji(): string
    {
        return self::MOODS[$this->mood]['emoji'] ?? '😐';
    }

    public function moodBadgeClasses(): string
    {
        return self::MOODS[$this->mood]['badge'] ?? 'bg-slate-100 text-slate-700 ring-slate-200/80';
    }

    /**
     * Parse comma-separated tags into a clean array.
     *
     * @return array<int, string>
     */
    public function tagList(): array
    {
        if (! $this->tags) {
            return [];
        }

        return collect(explode(',', $this->tags))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Return only filled reflection question/answer pairs.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function filledReflections(): array
    {
        $items = [];

        foreach (self::REFLECTION_QUESTIONS as $field => $question) {
            $answer = trim((string) ($this->{$field} ?? ''));
            if ($answer !== '') {
                $items[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        return $items;
    }
}

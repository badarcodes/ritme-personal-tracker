<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'description',
    'category',
    'icon',
    'color',
    'frequency_type',
    'frequency_target',
    'schedule_days',
    'schedule_time',
    'start_date',
    'duration_minutes',
    'is_active',
])]
class Habit extends Model
{
    use HasFactory;

    public const FREQ_DAILY = 'daily';
    public const FREQ_SPECIFIC_DAYS = 'specific_days';
    public const FREQ_TIMES_PER_WEEK = 'times_per_week';
    public const FREQ_TIMES_PER_MONTH = 'times_per_month';

    /**
     * @var array<string, string>
     */
    public const FREQUENCY_TYPES = [
        self::FREQ_DAILY => 'Setiap hari',
        self::FREQ_SPECIFIC_DAYS => 'Hari tertentu dalam seminggu',
        self::FREQ_TIMES_PER_WEEK => 'Beberapa kali dalam seminggu',
        self::FREQ_TIMES_PER_MONTH => 'Beberapa kali dalam sebulan',
    ];

    /**
     * @var array<int, string>
     */
    public const CATEGORIES = [
        'Kesehatan',
        'Produktivitas',
        'Belajar',
        'Personal Development',
        'Keuangan',
        'Ibadah & Spiritual',
        'Mindfulness',
        'Keluarga & Relasi',
        'Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const ICONS = [
        'flame' => 'Api (Konsistensi)',
        'heart-pulse' => 'Kesehatan',
        'dumbbell' => 'Olahraga',
        'book-open' => 'Membaca / Belajar',
        'droplets' => 'Minum Air',
        'moon' => 'Tidur / Malam',
        'sun' => 'Rutinitas Pagi',
        'brain' => 'Fokus / Pikiran',
        'code-2' => 'Coding / Skill',
        'wallet' => 'Keuangan',
        'sparkles' => 'Kebiasaan Baik',
        'footprints' => 'Jalan / Langkah',
    ];

    /**
     * @var array<string, string>
     */
    public const COLORS = [
        'blue' => 'Biru',
        'navy' => 'Navy',
        'emerald' => 'Hijau',
        'indigo' => 'Indigo',
        'sky' => 'Biru Muda',
        'amber' => 'Kuning',
        'rose' => 'Merah Muda',
        'violet' => 'Ungu',
    ];

    /**
     * ISO weekday labels (1 = Senin .. 7 = Minggu).
     *
     * @var array<int, string>
     */
    public const WEEKDAYS = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    protected function casts(): array
    {
        return [
            'frequency_target' => 'integer',
            'schedule_days' => 'array',
            'start_date' => 'date',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class)->orderByDesc('log_date');
    }

    /**
     * Determine whether this habit is scheduled on a given calendar date.
     */
    public function isScheduledOn(Carbon $date): bool
    {
        if ($date->copy()->startOfDay()->lt($this->start_date->copy()->startOfDay())) {
            return false;
        }

        return match ($this->frequency_type) {
            self::FREQ_SPECIFIC_DAYS => in_array(
                $date->dayOfWeekIso,
                array_map('intval', $this->schedule_days ?? []),
                true
            ),
            default => true,
        };
    }

    public function frequencySummary(): string
    {
        return match ($this->frequency_type) {
            self::FREQ_DAILY => 'Setiap hari',
            self::FREQ_SPECIFIC_DAYS => collect($this->schedule_days ?? [])
                ->map(fn ($day) => self::WEEKDAYS[(int) $day] ?? '')
                ->filter()
                ->implode(', ') ?: 'Hari tertentu',
            self::FREQ_TIMES_PER_WEEK => "{$this->frequency_target}x per minggu",
            self::FREQ_TIMES_PER_MONTH => "{$this->frequency_target}x per bulan",
            default => 'Setiap hari',
        };
    }

    public function iconContainerClasses(): string
    {
        return match ($this->color) {
            'navy' => 'bg-slate-900 text-white',
            'emerald' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/80',
            'indigo' => 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/80',
            'sky' => 'bg-sky-50 text-sky-600 ring-1 ring-sky-200/80',
            'amber' => 'bg-amber-50 text-amber-600 ring-1 ring-amber-200/80',
            'rose' => 'bg-rose-50 text-rose-600 ring-1 ring-rose-200/80',
            'violet' => 'bg-violet-50 text-violet-600 ring-1 ring-violet-200/80',
            default => 'bg-blue-50 text-blue-600 ring-1 ring-blue-200/80',
        };
    }

    public function progressBarClass(): string
    {
        return match ($this->color) {
            'navy' => 'bg-slate-900',
            'emerald' => 'bg-emerald-500',
            'indigo' => 'bg-indigo-600',
            'sky' => 'bg-sky-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
            'violet' => 'bg-violet-600',
            default => 'bg-blue-600',
        };
    }
}

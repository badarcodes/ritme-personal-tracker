<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'color',
    'is_default',
])]
class GoalCategory extends Model
{
    use HasFactory;

    /**
     * Default goal categories provided for every RITME user.
     *
     * @var array<int, array{name: string, color: string}>
     */
    public const DEFAULT_CATEGORIES = [
        ['name' => 'Keuangan', 'color' => 'emerald'],
        ['name' => 'Karier', 'color' => 'blue'],
        ['name' => 'Pendidikan', 'color' => 'indigo'],
        ['name' => 'Kesehatan', 'color' => 'rose'],
        ['name' => 'Personal Development', 'color' => 'sky'],
        ['name' => 'Keluarga', 'color' => 'amber'],
        ['name' => 'Relationship', 'color' => 'pink'],
        ['name' => 'Proyek Pribadi', 'color' => 'navy'],
        ['name' => 'Lainnya', 'color' => 'slate'],
    ];

    /**
     * Allowed badge color options for categories.
     *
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
        'pink' => 'Pink',
        'slate' => 'Abu-abu',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * Tailwind badge classes matching the RITME palette.
     */
    public function badgeClasses(): string
    {
        return match ($this->color) {
            'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80',
            'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-200/80',
            'rose' => 'bg-rose-50 text-rose-700 ring-rose-200/80',
            'sky' => 'bg-sky-50 text-sky-700 ring-sky-200/80',
            'amber' => 'bg-amber-50 text-amber-700 ring-amber-200/80',
            'pink' => 'bg-pink-50 text-pink-700 ring-pink-200/80',
            'navy' => 'bg-slate-900/10 text-slate-800 ring-slate-300/80',
            'slate' => 'bg-slate-100 text-slate-700 ring-slate-200/80',
            default => 'bg-blue-50 text-blue-700 ring-blue-200/80',
        };
    }

    /**
     * Ensure all default categories exist for the given user.
     */
    public static function ensureDefaultsForUser(User $user): void
    {
        if ($user->goalCategories()->exists()) {
            return;
        }

        foreach (self::DEFAULT_CATEGORIES as $category) {
            $user->goalCategories()->firstOrCreate(
                ['name' => $category['name']],
                [
                    'color' => $category['color'],
                    'is_default' => true,
                ],
            );
        }
    }
}

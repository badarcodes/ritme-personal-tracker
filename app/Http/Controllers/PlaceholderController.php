<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PlaceholderController extends Controller
{
    /**
     * @var array<string, array{title: string, icon: string, description: string, pillar: string}>
     */
    private const MODULES = [
        'goals' => [
            'title' => 'My Goals',
            'icon' => 'target',
            'pillar' => 'Impian & Target',
            'description' => 'Ruang untuk menyusun tujuan jangka panjang, target terukur, serta milestone pencapaian pribadi.',
        ],
        'tasks' => [
            'title' => 'Daily Tasks',
            'icon' => 'check-square',
            'pillar' => 'Rencana Harian',
            'description' => 'Pengelolaan daftar tugas harian yang terhubung langsung dengan prioritas dan target utama Anda.',
        ],
        'habits' => [
            'title' => 'Habit Tracker',
            'icon' => 'flame',
            'pillar' => 'Monitoring Konsistensi',
            'description' => 'Pelacakan kebiasaan rutin untuk menjaga ritme dan konsistensi langkah kecil setiap hari.',
        ],
        'journal' => [
            'title' => 'Daily Journal',
            'icon' => 'book-open',
            'pillar' => 'Refleksi & Evaluasi',
            'description' => 'Catatan harian untuk merekam pembelajaran, rasa syukur, dan evaluasi perkembangan diri.',
        ],
        'analytics' => [
            'title' => 'Analytics',
            'icon' => 'bar-chart-3',
            'pillar' => 'Evaluasi Progres',
            'description' => 'Ringkasan visual perkembangan target, produktivitas mingguan, dan tren konsistensi pribadi.',
        ],
    ];

    public function show(string $module): View
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        return view('placeholders.module', [
            'moduleKey' => $module,
            'module' => self::MODULES[$module],
        ]);
    }
}

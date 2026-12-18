<x-layouts.app title="Analytics & Evaluation" subtitle="Monitoring perkembangan target, aktivitas, kebiasaan, dan refleksi berdasarkan data aktual">
    {{-- Module Sub-Navigation --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('analytics.index') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs">
                Analytics Dashboard
            </a>
            <a href="{{ route('analytics.daily') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Daily Evaluation
            </a>
            <a href="{{ route('analytics.monthly') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Monthly Review
            </a>
        </div>

        <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600">
            <i data-lucide="calendar" class="h-3.5 w-3.5 text-blue-600"></i>
            <span>Periode: {{ $period['label'] }}</span>
        </span>
    </div>

    {{-- Period Filter Bar --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $pKey => $pLabel)
                    <a
                        href="{{ route('analytics.index', ['period' => $pKey]) }}"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors {{ $period['period'] === $pKey ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}"
                    >
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="period" value="custom">
                <input
                    type="date"
                    name="start_date"
                    value="{{ $period['start']->toDateString() }}"
                    aria-label="Tanggal mulai"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                <span class="text-xs text-slate-400">s/d</span>
                <input
                    type="date"
                    name="end_date"
                    value="{{ $period['end']->toDateString() }}"
                    aria-label="Tanggal akhir"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                <button
                    type="submit"
                    class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                >
                    Terapkan Rentang
                </button>
            </form>
        </div>
    </section>

    {{-- Life Score Card --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-center">
            <div class="flex items-center gap-5 lg:col-span-4">
                <div class="flex h-24 w-24 shrink-0 flex-col items-center justify-center rounded-2xl bg-slate-900 text-white shadow-sm">
                    <span class="text-3xl font-bold tracking-tight">{{ $lifeScore['score'] }}</span>
                    <span class="text-[10px] font-medium text-slate-400">dari 100</span>
                </div>

                <div>
                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                        Life Score &middot; {{ $lifeScore['level'] }}
                    </span>
                    <h2 class="mt-2 text-lg font-bold tracking-tight text-slate-900">Indikator Ritme Pribadi</h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        Dihitung secara transparan dari data aktual periode <strong>{{ $period['label'] }}</strong>. Skor ini hanyalah indikator motivasi, bukan penilaian mutlak atas kehidupan Anda.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-8">
                @foreach ($lifeScore['components'] as $component)
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-800">{{ $component['label'] }}</span>
                            <span class="rounded-md bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200/80">
                                Bobot {{ $component['weight'] }}%
                            </span>
                        </div>

                        <div class="mt-2 flex items-center justify-between">
                            <span class="text-xs text-slate-500">{{ $component['detail'] }}</span>
                            <span class="text-sm font-bold {{ $component['has_data'] ? 'text-blue-600' : 'text-slate-400' }}">
                                {{ $component['has_data'] ? $component['score'].'%' : '—' }}
                            </span>
                        </div>

                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                            <div
                                class="h-full rounded-full {{ $component['has_data'] ? 'bg-blue-600' : 'bg-slate-300' }}"
                                style="width: {{ $component['has_data'] ? min(100, max(0, $component['score'])) : 0 }}%"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8 Core Analytics Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Goals" :value="(string) $metrics['total_goals']" icon="target" accent="navy" helper="Seluruh target pribadi" />
        <x-stat-card label="Goals Completed" :value="(string) $metrics['goals_completed']" icon="check-circle-2" accent="emerald" helper="Target yang telah tuntas" />
        <x-stat-card label="Goals In Progress" :value="(string) $metrics['goals_in_progress']" icon="trending-up" accent="blue" helper="Target sedang berjalan" />
        <x-stat-card label="Rata-rata Progres Target" :value="$metrics['avg_goal_progress'].'%'" icon="activity" accent="amber" helper="Rata-rata persentase target" />

        <x-stat-card label="Total Tasks" :value="(string) $metrics['total_tasks']" icon="check-square" accent="navy" helper="Aktivitas pada periode ini" />
        <x-stat-card label="Tasks Completed" :value="(string) $metrics['tasks_completed']" icon="list-checks" accent="emerald" :helper="'Penyelesaian '.$metrics['task_completion_rate'].'%'" />
        <x-stat-card label="Habit Completion Rate" :value="$metrics['habit_completion_rate'].'%'" icon="flame" accent="blue" helper="Konsistensi jadwal habit" />
        <x-stat-card label="Total Jurnal" :value="(string) $metrics['total_journals']" icon="book-open" accent="amber" helper="Catatan refleksi periode ini" />
    </section>

    {{-- 5 Chart.js Visualizations --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- 1. Daily Task Completion --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900">Penyelesaian Aktivitas Harian</h3>
            <p class="mt-0.5 text-xs text-slate-500">Perbandingan aktivitas selesai dan total aktivitas pada periode terpilih.</p>
            <div class="mt-4 h-64">
                <canvas id="chartDailyTasks"></canvas>
            </div>
        </div>

        {{-- 2. Monthly Goals Progression --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900">Perkembangan Goals Bulanan</h3>
            <p class="mt-0.5 text-xs text-slate-500">Rata-rata persentase perkembangan target selama 6 bulan terakhir.</p>
            <div class="mt-4 h-64">
                <canvas id="chartMonthlyGoals"></canvas>
            </div>
        </div>

        {{-- 3. Habit Consistency --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900">Konsistensi Habit</h3>
            <p class="mt-0.5 text-xs text-slate-500">Persentase keberhasilan jadwal habit pada periode terpilih.</p>
            <div class="mt-4 h-64">
                <canvas id="chartHabitConsistency"></canvas>
            </div>
        </div>

        {{-- 4. Category Achievement --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="text-base font-bold text-slate-900">Pencapaian Berdasarkan Kategori</h3>
            <p class="mt-0.5 text-xs text-slate-500">Rata-rata persentase pencapaian target per kategori.</p>
            @if (count($charts['category_achievement']['labels']) === 0)
                <div class="mt-4 flex h-64 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 text-xs text-slate-500">
                    Belum ada target dengan kategori untuk ditampilkan.
                </div>
            @else
                <div class="mt-4 h-64">
                    <canvas id="chartCategoryAchievement"></canvas>
                </div>
            @endif
        </div>

        {{-- 5. Month-over-Month Activity Comparison --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <h3 class="text-base font-bold text-slate-900">Perbandingan Aktivitas Antarbulan</h3>
            <p class="mt-0.5 text-xs text-slate-500">Total aktivitas terjadwal dibandingkan aktivitas selesai dalam 6 bulan terakhir.</p>
            <div class="mt-4 h-72">
                <canvas id="chartMonthlyComparison"></canvas>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Chart) return;

            const chartsData = {{ \Illuminate\Support\Js::from($charts) }};
            const baseGrid = { color: 'rgba(148, 163, 184, 0.16)' };
            const baseTicks = { color: '#64748b', font: { size: 11 } };

            // 1. Daily Tasks
            const dailyCtx = document.getElementById('chartDailyTasks');
            if (dailyCtx) {
                new window.Chart(dailyCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.daily_tasks.labels,
                        datasets: [
                            {
                                label: 'Selesai',
                                data: chartsData.daily_tasks.completed,
                                backgroundColor: '#2563eb',
                                borderRadius: 6,
                            },
                            {
                                label: 'Total Aktivitas',
                                data: chartsData.daily_tasks.total,
                                backgroundColor: '#cbd5e1',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, ticks: baseTicks },
                            y: { beginAtZero: true, grid: baseGrid, ticks: { ...baseTicks, precision: 0 } },
                        },
                    },
                });
            }

            // 2. Monthly Goals
            const goalsCtx = document.getElementById('chartMonthlyGoals');
            if (goalsCtx) {
                new window.Chart(goalsCtx, {
                    type: 'line',
                    data: {
                        labels: chartsData.monthly_goals.labels,
                        datasets: [
                            {
                                label: 'Rata-rata Progres (%)',
                                data: chartsData.monthly_goals.avg_progress,
                                borderColor: '#0f172a',
                                backgroundColor: 'rgba(15, 23, 42, 0.08)',
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, ticks: baseTicks },
                            y: { beginAtZero: true, max: 100, grid: baseGrid, ticks: baseTicks },
                        },
                    },
                });
            }

            // 3. Habit Consistency
            const habitCtx = document.getElementById('chartHabitConsistency');
            if (habitCtx) {
                new window.Chart(habitCtx, {
                    type: 'line',
                    data: {
                        labels: chartsData.habit_consistency.labels,
                        datasets: [
                            {
                                label: 'Konsistensi Habit (%)',
                                data: chartsData.habit_consistency.rates,
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                fill: true,
                                tension: 0.3,
                                pointRadius: 3,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, ticks: baseTicks },
                            y: { beginAtZero: true, max: 100, grid: baseGrid, ticks: baseTicks },
                        },
                    },
                });
            }

            // 4. Category Achievement
            const catCtx = document.getElementById('chartCategoryAchievement');
            if (catCtx && chartsData.category_achievement.labels.length > 0) {
                new window.Chart(catCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.category_achievement.labels,
                        datasets: [
                            {
                                label: 'Rata-rata Progres (%)',
                                data: chartsData.category_achievement.avg_progress,
                                backgroundColor: '#3b82f6',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { beginAtZero: true, max: 100, grid: baseGrid, ticks: baseTicks },
                            y: { grid: { display: false }, ticks: baseTicks },
                        },
                    },
                });
            }

            // 5. Month-over-Month Activity Comparison
            const compCtx = document.getElementById('chartMonthlyComparison');
            if (compCtx) {
                new window.Chart(compCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.monthly_comparison.labels,
                        datasets: [
                            {
                                label: 'Total Aktivitas',
                                data: chartsData.monthly_comparison.total,
                                backgroundColor: '#94a3b8',
                                borderRadius: 6,
                            },
                            {
                                label: 'Aktivitas Selesai',
                                data: chartsData.monthly_comparison.completed,
                                backgroundColor: '#2563eb',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, ticks: baseTicks },
                            y: { beginAtZero: true, grid: baseGrid, ticks: { ...baseTicks, precision: 0 } },
                        },
                    },
                });
            }
        });
    </script>
</x-layouts.app>

<x-layouts.app title="Dashboard" subtitle="Ringkasan ruang kerja produktivitas pribadi Anda">
    {{-- Welcome Banner --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                    <span>RITME Workspace</span>
                </div>
                <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    Halo, {{ $user->name }}
                </h2>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Pantau aktivitas hari ini, periksa tenggat waktu terdekat, dan jaga ritme pencapaian target pribadi Anda.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'ritme-overview')"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                >
                    <i data-lucide="info" class="h-4 w-4 text-blue-600"></i>
                    <span>Tentang RITME</span>
                </button>
                <a
                    href="{{ route('tasks.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Aktivitas</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Total Aktivitas Hari Ini"
            :value="(string) $taskStats['today_total']"
            icon="check-square"
            accent="navy"
            helper="Jadwal aktivitas tanggal hari ini"
        />

        <x-stat-card
            label="Aktivitas Selesai"
            :value="(string) $taskStats['today_completed']"
            icon="check-circle-2"
            accent="emerald"
            helper="Terselesaikan hari ini"
        />

        <x-stat-card
            label="Aktivitas Tertunda"
            :value="(string) $taskStats['today_pending']"
            icon="clock"
            accent="amber"
            helper="Pending & In Progress hari ini"
        />

        <x-stat-card
            label="Active Goals"
            :value="(string) $taskStats['active_goals']"
            icon="target"
            accent="blue"
            helper="Target aktif yang dipantau"
        />
    </section>

    {{-- Main Dashboard Grid --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Today's Tasks List --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Daftar Aktivitas Hari Ini</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ now()->translatedFormat('l, d F Y') }} &middot; Centang langsung aktivitas yang sudah selesai.
                    </p>
                </div>
                <a
                    href="{{ route('tasks.index', ['view' => 'today']) }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700"
                >
                    <span>Lihat Semua</span>
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>

            @if ($todayTasks->isEmpty())
                <div class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-12 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-blue-600 shadow-xs ring-1 ring-slate-200/80">
                        <i data-lucide="check-square" class="h-6 w-6"></i>
                    </div>
                    <h4 class="mt-4 text-sm font-semibold text-slate-900">Belum ada aktivitas hari ini</h4>
                    <p class="mt-1.5 max-w-md text-xs leading-relaxed text-slate-500">
                        Rencanakan aktivitas harian Anda agar langkah menuju target lebih terarah dan terukur.
                    </p>
                    <a
                        href="{{ route('tasks.create') }}"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        <span>Tambah Aktivitas Hari Ini</span>
                    </a>
                </div>
            @else
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($todayTasks as $task)
                        <li class="flex items-start justify-between gap-3 py-3.5 first:pt-1 last:pb-1">
                            <div class="flex min-w-0 items-start gap-3">
                                <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="mt-0.5 shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="flex h-5 w-5 items-center justify-center rounded-md border transition-colors {{ $task->isCompleted() ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500' }}"
                                        aria-label="Toggle {{ $task->title }}"
                                    >
                                        <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>

                                <div class="min-w-0">
                                    <p class="text-sm font-semibold {{ $task->isCompleted() ? 'text-slate-400 line-through' : 'text-slate-900' }}">
                                        {{ $task->title }}
                                    </p>

                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                        @if ($task->formattedTimeRange())
                                            <span class="inline-flex items-center gap-1">
                                                <i data-lucide="clock" class="h-3 w-3"></i>
                                                <span>{{ $task->formattedTimeRange() }}</span>
                                            </span>
                                        @endif

                                        @if ($task->goal)
                                            <a href="{{ route('goals.show', $task->goal) }}" class="inline-flex items-center gap-1 font-medium text-blue-600 hover:text-blue-700">
                                                <i data-lucide="target" class="h-3 w-3"></i>
                                                <span>{{ $task->goal->title }}</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <span class="hidden rounded-lg px-2 py-0.5 text-[11px] font-medium ring-1 sm:inline-flex {{ $task->priorityBadgeClasses() }}">
                                    {{ $task->priorityLabel() }}
                                </span>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $task->statusBadgeClasses() }}">
                                    {{ $task->statusLabel() }}
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Right Column: Nearest Deadlines --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Deadline Terdekat</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Aktivitas aktif berdasarkan tenggat waktu.</p>
                    </div>
                    <a href="{{ route('tasks.calendar') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                        Kalender
                    </a>
                </div>

                @if ($upcomingDeadlines->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                        <p class="text-xs font-semibold text-slate-700">Tidak ada deadline mendesak</p>
                        <p class="mt-1 text-[11px] text-slate-500">
                            Semua aktivitas ber-deadline sudah selesai atau belum dijadwalkan.
                        </p>
                    </div>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($upcomingDeadlines as $item)
                            <li class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-3.5 transition-colors hover:border-slate-300 hover:bg-white">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('tasks.edit', $item) }}" class="text-sm font-semibold text-slate-900 hover:text-blue-600">
                                        {{ $item->title }}
                                    </a>
                                    <span class="shrink-0 rounded-lg px-2 py-0.5 text-[10px] font-semibold ring-1 {{ $item->priorityBadgeClasses() }}">
                                        {{ $item->priorityLabel() }}
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="inline-flex items-center gap-1 {{ $item->isOverdue() ? 'font-semibold text-rose-600' : 'text-slate-500' }}">
                                        <i data-lucide="calendar" class="h-3 w-3"></i>
                                        <span>{{ $item->deadline->translatedFormat('d M Y') }}</span>
                                    </span>

                                    @if ($item->goal)
                                        <span class="truncate max-w-[140px] font-medium text-blue-600">
                                            {{ $item->goal->title }}
                                        </span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>

    {{-- Habit Tracker Summary Section --}}
    <section class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Ringkasan Habit Tracker</h3>
                <p class="mt-0.5 text-xs text-slate-500">Konsistensi kebiasaan aktif dan pencapaian streak Anda hari ini.</p>
            </div>
            <a
                href="{{ route('habits.index') }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700"
            >
                <span>Buka Habit Tracker</span>
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
            </a>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Total Habit Aktif</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $habitStats['active_count'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Kebiasaan rutin aktif</p>
            </div>

            <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Habit Selesai Hari Ini</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">
                    {{ $habitStats['completed_today'] }}
                    <span class="text-sm font-medium text-slate-400">/ {{ $habitStats['scheduled_today'] }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-500">Dari jadwal hari ini</p>
            </div>

            <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Keberhasilan Habit Hari Ini</p>
                <p class="mt-2 text-2xl font-bold text-blue-600">{{ $habitStats['today_rate'] }}%</p>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                    <div class="h-full rounded-full bg-blue-600" style="width: {{ min(100, max(0, $habitStats['today_rate'])) }}%"></div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Habit Streak Tertinggi</p>
                @if ($habitStats['top_streak'])
                    @php
                        $bestHabit = $habitStats['top_streak']['habit'];
                        $bestHabitStats = $habitStats['top_streak']['stats'];
                    @endphp
                    <p class="mt-2 text-2xl font-bold text-amber-600">
                        {{ $bestHabitStats['current_streak'] }}
                        <span class="text-sm font-medium text-slate-500">{{ $bestHabitStats['streak_unit'] }}</span>
                    </p>
                    <a href="{{ route('habits.show', $bestHabit) }}" class="mt-1 block truncate text-xs font-semibold text-slate-700 hover:text-blue-600">
                        {{ $bestHabit->name }}
                    </a>
                @else
                    <p class="mt-2 text-2xl font-bold text-slate-400">—</p>
                    <p class="mt-1 text-xs text-slate-500">Belum ada habit aktif</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Daily Journal Summary Section --}}
    <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ringkasan Daily Journal</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Rekam jejak menulis jurnal dan suasana hati Anda.</p>
                </div>
                <a
                    href="{{ route('journal.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700"
                >
                    <span>Buka Daily Journal</span>
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Jurnal Bulan Ini</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ $journalStats['month_count'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Catatan pada {{ $journalStats['month_label'] }}</p>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Mood Paling Sering</p>
                    @if ($journalStats['top_mood'] && isset(\App\Models\JournalEntry::MOODS[$journalStats['top_mood']]))
                        @php
                            $topMoodMeta = \App\Models\JournalEntry::MOODS[$journalStats['top_mood']];
                        @endphp
                        <p class="mt-2 flex items-center gap-2 text-xl font-bold text-slate-900">
                            <span>{{ $topMoodMeta['emoji'] }}</span>
                            <span>{{ $topMoodMeta['label'] }}</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Tercatat {{ $journalStats['top_mood_count'] }} kali</p>
                    @else
                        <p class="mt-2 text-2xl font-bold text-slate-400">—</p>
                        <p class="mt-1 text-xs text-slate-500">Belum ada data mood</p>
                    @endif
                </div>
            </div>

            {{-- Latest Journal Card --}}
            <div class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/40 p-4">
                <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Jurnal Terakhir</p>
                @if ($journalStats['latest'])
                    @php
                        $latest = $journalStats['latest'];
                    @endphp
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('journal.show', $latest) }}" class="text-sm font-bold text-slate-900 hover:text-blue-600">
                            {{ $latest->title }}
                        </a>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $latest->moodBadgeClasses() }}">
                            <span>{{ $latest->moodEmoji() }}</span>
                            <span>{{ $latest->moodLabel() }}</span>
                        </span>
                    </div>
                    <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                        {{ $latest->content }}
                    </p>
                    <p class="mt-2 text-[11px] text-slate-400">
                        {{ $latest->entry_date->translatedFormat('l, d F Y') }}
                    </p>
                @else
                    <p class="mt-2 text-xs text-slate-500">Anda belum menulis catatan jurnal. Mulai tulis refleksi pertama Anda hari ini.</p>
                    <a
                        href="{{ route('journal.create') }}"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        <span>Tulis Jurnal</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Kalender Aktivitas Menulis Jurnal --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Kalender Menulis</h3>
                    <p class="text-xs text-slate-500">{{ $journalStats['month_label'] }}</p>
                </div>
                <a href="{{ route('journal.calendar') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                    Detail
                </a>
            </div>

            <div class="mb-1.5 grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-slate-400 uppercase">
                <div>Sn</div><div>Sl</div><div>Rb</div><div>Km</div><div>Jm</div><div>Sb</div><div>Mg</div>
            </div>

            <div class="grid grid-cols-7 gap-1">
                @foreach ($journalStats['calendar_days'] as $cell)
                    <a
                        href="{{ route('journal.calendar', ['selected' => $cell['date']]) }}"
                        title="{{ $cell['date'] }}: {{ $cell['count'] }} jurnal"
                        class="flex aspect-square items-center justify-center rounded-lg text-xs transition-colors {{ ! $cell['in_month'] ? 'bg-slate-50 text-slate-300' : ($cell['count'] > 0 ? 'bg-blue-600 text-white font-semibold' : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70') }} {{ $cell['is_today'] ? 'ring-2 ring-slate-900 ring-offset-1' : '' }}"
                    >
                        {{ $cell['day'] }}
                    </a>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded bg-blue-600"></span>
                    <span>Ada catatan jurnal</span>
                </span>
                <span class="font-semibold text-slate-700">{{ $journalStats['month_count'] }} entri</span>
            </div>
        </div>
    </section>

    {{-- Analytics & Life Score Overview --}}
    <section class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-slate-900 text-white">
                    <span class="text-xl font-bold leading-none">{{ $analyticsSummary['life_score']['score'] }}</span>
                    <span class="mt-1 text-[9px] text-slate-400">/ 100</span>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider text-blue-600 uppercase">
                        Life Score Bulan Ini &middot; {{ $analyticsSummary['life_score']['level'] }}
                    </p>
                    <h3 class="mt-0.5 text-base font-bold text-slate-900">Evaluasi Perkembangan RITME</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Rata-rata progres target: <strong>{{ $analyticsSummary['avg_goal_progress'] }}%</strong> &middot;
                        Target selesai: <strong>{{ $analyticsSummary['goals_completed'] }}</strong>.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('analytics.daily') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Daily Evaluation
                </a>
                <a href="{{ route('analytics.monthly') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Monthly Review
                </a>
                <a href="{{ route('analytics.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                    <span>Buka Analytics</span>
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- Reusable Modal: Panduan Penggunaan Aplikasi RITME --}}
    <x-modal name="ritme-overview" title="Panduan Penggunaan Aplikasi RITME" maxWidth="3xl">
        <div x-data="{ guideTab: 'alur' }" class="max-h-[70vh] overflow-y-auto pr-1 text-sm text-slate-600">
            {{-- Intro Banner --}}
            <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                <p class="text-xs leading-relaxed text-slate-700">
                    <strong class="font-bold text-slate-900">RITME (Rencana, Impian, Target, Monitoring, dan Evaluasi)</strong> adalah aplikasi produktivitas pribadi yang dirancang untuk membantu Anda menyusun tujuan hidup, mengeksekusi aktivitas harian, menjaga kebiasaan baik, mencatat refleksi, dan mengevaluasi perkembangan diri secara terukur.
                </p>
            </div>

            {{-- Tab Switcher --}}
            <div class="mt-4 flex flex-wrap gap-2 border-b border-slate-100 pb-3">
                <button
                    type="button"
                    @click="guideTab = 'alur'"
                    :class="guideTab === 'alur' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition-colors"
                >
                    Alur Penggunaan Cepat
                </button>
                <button
                    type="button"
                    @click="guideTab = 'menu'"
                    :class="guideTab === 'menu' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition-colors"
                >
                    Fungsi & Langkah Setiap Menu
                </button>
                <button
                    type="button"
                    @click="guideTab = 'tips'"
                    :class="guideTab === 'tips' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
                    class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition-colors"
                >
                    Poin, Pengingat & Tips
                </button>
            </div>

            {{-- Tab 1: Alur Penggunaan Cepat --}}
            <div x-show="guideTab === 'alur'" class="mt-4 space-y-4">
                <p class="text-xs leading-relaxed text-slate-600">
                    Jika Anda baru mulai menggunakan RITME, ikuti 5 langkah sederhana berikut agar seluruh fitur saling terhubung secara otomatis:
                </p>

                <ol class="space-y-3">
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">1</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Tetapkan Target Utama di My Goals</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Buat target jangka menengah atau panjang, pilih kategori, lalu pecah menjadi tahapan kecil (<em>Milestones</em>) atau tentukan angka target (<em>Numeric</em>).
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">2</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Rencanakan Eksekusi Harian di Daily Tasks</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Buat daftar aktivitas harian dan hubungkan dengan Target atau Milestone terkait. Saat aktivitas dicentang selesai, progres target akan ikut meningkat secara otomatis.
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">3</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Jaga Konsistensi di Habit Tracker</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Tambahkan kebiasaan positif sesuai jadwal (setiap hari, hari tertentu, mingguan, atau bulanan), lalu centang pada <em>Checklist Hari Ini</em> untuk membangun <em>streak</em>.
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">4</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Tulis Refleksi di Daily Journal</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Di akhir hari, catat cerita singkat, pilih suasana hati (<em>mood</em>), dan isi pertanyaan refleksi panduan agar pembelajaran hari ini tidak terlupakan.
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3 rounded-xl border border-slate-200/80 bg-white p-3.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-bold text-white">5</span>
                        <div>
                            <p class="text-xs font-bold text-slate-900">Pantau Progres & Evaluasi di Analytics</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                                Lihat grafik perkembangan, pantau <em>Life Score</em>, lakukan <em>Daily Evaluation</em>, dan buat laporan <em>Monthly Review</em> yang bisa dicetak atau diekspor ke PDF.
                            </p>
                        </div>
                    </li>
                </ol>
            </div>

            {{-- Tab 2: Fungsi & Langkah Setiap Menu --}}
            <div x-show="guideTab === 'menu'" x-cloak class="mt-4 space-y-3">
                @php
                    $menuGuides = [
                        [
                            'icon' => 'layout-dashboard',
                            'name' => 'Dashboard',
                            'summary' => 'Pusat ringkasan harian untuk memantau seluruh aktivitas Anda dalam satu layar.',
                            'steps' => 'Lihat jumlah aktivitas hari ini, centang tugas langsung dari daftar, cek deadline terdekat, pantau ringkasan habit, jurnal terakhir, serta Life Score bulan berjalan.',
                        ],
                        [
                            'icon' => 'target',
                            'name' => 'My Goals',
                            'summary' => 'Mengelola tujuan hidup, kategori target, tahapan milestone, dan pelacakan progres.',
                            'steps' => 'Klik "Tambah Target", pilih jenis Checklist (berbasis milestone) atau Numeric (berbasis angka target). Buka halaman Detail untuk menambah milestone atau memperbarui nilai progres. Saat mencapai 100%, status otomatis berubah menjadi Completed.',
                        ],
                        [
                            'icon' => 'check-square',
                            'name' => 'Daily Tasks',
                            'summary' => 'Mengatur daftar aktivitas harian dan menghubungkannya dengan target pribadi.',
                            'steps' => 'Gunakan tab Today, Upcoming, Completed, dan All untuk memilah tugas. Klik "Tambah Aktivitas", tentukan tanggal, deadline, prioritas, serta target/milestone terkait. Gunakan tombol Kalender Bulanan untuk melihat jadwal per tanggal.',
                        ],
                        [
                            'icon' => 'flame',
                            'name' => 'Habit Tracker',
                            'summary' => 'Membangun dan memantau konsistensi kebiasaan positif sesuai jadwal pribadi.',
                            'steps' => 'Klik "Tambah Habit" dan pilih frekuensi (setiap hari, hari tertentu, beberapa kali/minggu, atau per bulan). Tandai selesai di Checklist Hari Ini, lalu buka "Detail & Statistik" untuk melihat streak, kalender konsistensi, dan grafik perkembangan.',
                        ],
                        [
                            'icon' => 'book-open',
                            'name' => 'Daily Journal',
                            'summary' => 'Catatan harian pribadi yang dilengkapi mood tracker, foto dokumentasi, dan refleksi.',
                            'steps' => 'Klik "Tulis Jurnal", pilih emoji mood, tulis isi catatan, unggah foto opsional, dan isi sebagian atau seluruh 5 pertanyaan refleksi. Gunakan pencarian, filter mood/tanggal, atau Kalender Jurnal untuk membaca ulang catatan lama.',
                        ],
                        [
                            'icon' => 'bar-chart-3',
                            'name' => 'Analytics',
                            'summary' => 'Monitoring perkembangan berbasis data aktual, Life Score, evaluasi harian, dan laporan bulanan.',
                            'steps' => 'Pilih filter Mingguan, Bulanan, Tahunan, atau Rentang Tanggal Khusus untuk melihat 5 grafik perkembangan dan Life Score. Buka tab Daily Evaluation untuk evaluasi harian, atau Monthly Review untuk mencatat evaluasi bulanan serta Export PDF.',
                        ],
                        [
                            'icon' => 'settings',
                            'name' => 'Settings',
                            'summary' => 'Mengatur profil akun, foto profil, preferensi tema, zona waktu, notifikasi, dan kata sandi.',
                            'steps' => 'Perbarui nama, bio, unggah foto profil, pilih tema tampilan (Putih Bersih, Soft Slate, atau Navy), atur preferensi pengingat, serta ganti kata sandi secara berkala untuk menjaga keamanan akun.',
                        ],
                    ];
                @endphp

                @foreach ($menuGuides as $guide)
                    <div class="rounded-xl border border-slate-200/80 bg-white p-4">
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                                <i data-lucide="{{ $guide['icon'] }}" class="h-4 w-4"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-bold text-slate-900">{{ $guide['name'] }}</h4>
                                <p class="mt-0.5 text-xs font-medium text-slate-600">{{ $guide['summary'] }}</p>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                                    <strong class="text-slate-700">Cara menggunakan:</strong> {{ $guide['steps'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tab 3: Poin, Pengingat & Tips --}}
            <div x-show="guideTab === 'tips'" x-cloak class="mt-4 space-y-3">
                <div class="rounded-xl border border-slate-200/80 bg-white p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <i data-lucide="gift" class="h-4 w-4"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Rewards & Sistem Poin Pribadi</h4>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                Setiap kali Anda menyelesaikan Daily Task (+10 poin), Habit harian (+15 poin), atau Goal (+50 poin), saldo poin Anda bertambah otomatis. Buka menu <strong>Rewards</strong> untuk membuat daftar hadiah pribadi dan menukarkan poin sebagai bentuk apresiasi diri.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-white p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                            <i data-lucide="bell" class="h-4 w-4"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Notifikasi & Pengingat Otomatis</h4>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                Ikon lonceng di bagian atas dan menu <strong>Notifications</strong> akan mengingatkan Anda tentang deadline target yang mendekat, aktivitas yang belum selesai, jadwal habit hari ini, serta waktu evaluasi bulanan.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <h4 class="text-xs font-bold tracking-wide text-slate-800 uppercase">Tips Agar Konsisten Menggunakan RITME</h4>
                    <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-600">
                        <li>&bull; Mulai dari 1–3 target utama dan 2–3 kebiasaan ringan agar tidak terasa membebani.</li>
                        <li>&bull; Luangkan 5 menit di pagi hari untuk memeriksa <strong>Daily Tasks</strong> dan 5 menit di malam hari untuk mengisi <strong>Habit Tracker</strong> &amp; <strong>Daily Journal</strong>.</li>
                        <li>&bull; Jadikan <strong>Life Score</strong> sebagai pengingat motivasi, bukan tekanan — fokus pada konsistensi kecil setiap hari.</li>
                    </ul>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button
                type="button"
                @click="$dispatch('close-modal', 'ritme-overview')"
                class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
            >
                Mengerti, Mulai Gunakan RITME
            </button>
        </x-slot:footer>
    </x-modal>
</x-layouts.app>

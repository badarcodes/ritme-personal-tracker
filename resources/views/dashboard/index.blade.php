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

    {{-- Reusable Modal: RITME Pillars Overview --}}
    <x-modal name="ritme-overview" title="Pilar Produktivitas RITME" maxWidth="md">
        <div class="space-y-3 text-sm text-slate-600">
            <p class="leading-relaxed">
                <strong class="font-semibold text-slate-900">RITME</strong> dibangun sebagai sistem pelacakan produktivitas pribadi berbasis lima pilar utama:
            </p>
            <ul class="space-y-2 text-xs leading-relaxed">
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Rencana:</strong> Menata prioritas harian agar terarah.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Impian:</strong> Merumuskan visi jangka panjang yang bermakna.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Target:</strong> Memecah impian menjadi sasaran yang terukur.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Monitoring:</strong> Menjaga konsistensi kebiasaan dan eksekusi.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Evaluasi:</strong> Merefleksikan progres secara berkala.</span></li>
            </ul>
        </div>

        <x-slot:footer>
            <button
                type="button"
                @click="$dispatch('close-modal', 'ritme-overview')"
                class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
            >
                Mengerti
            </button>
        </x-slot:footer>
    </x-modal>
</x-layouts.app>

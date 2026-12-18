<x-layouts.app title="Habit Tracker" subtitle="Bangun konsistensi kebiasaan positif dengan checklist harian dan statistik akurat">
    {{-- Top Action Bar --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900">Pelacak Kebiasaan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Catat kebiasaan harian Anda, jaga streak sesuai jadwal, dan evaluasi konsistensi mingguan maupun bulanan.
            </p>
        </div>

        <a
            href="{{ route('habits.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
        >
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tambah Habit</span>
        </a>
    </div>

    {{-- Top Summary Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Habit Aktif"
            :value="(string) $summary['active_count']"
            icon="flame"
            accent="navy"
            helper="Kebiasaan yang sedang berjalan"
        />

        <x-stat-card
            label="Selesai Hari Ini"
            :value="$summary['completed_today'].' / '.$summary['today_scheduled']"
            icon="check-circle-2"
            accent="emerald"
            helper="Dari jadwal kebiasaan hari ini"
        />

        <x-stat-card
            label="Keberhasilan Hari Ini"
            :value="$summary['today_rate'].'%'"
            icon="trending-up"
            accent="blue"
            helper="Persentase penyelesaian hari ini"
        />

        @php
            $topStreak = $summary['top_streak'];
            $topStreakValue = $topStreak ? ($topStreak['stats']['current_streak'].' '.$topStreak['stats']['streak_unit']) : '0 hari';
            $topStreakHelper = $topStreak ? $topStreak['habit']->name : 'Belum ada streak aktif';
        @endphp
        <x-stat-card
            label="Streak Tertinggi"
            :value="$topStreakValue"
            icon="trophy"
            accent="amber"
            :helper="$topStreakHelper"
        />
    </section>

    {{-- Today's Checklist + Monthly Activity Calendar --}}
    <section class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Checklist Hari Ini --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Checklist Hari Ini</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ now()->translatedFormat('l, d F Y') }} &middot; Tandai kebiasaan yang berhasil dilakukan hari ini.
                    </p>
                </div>
                <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                    {{ $summary['today_rate'] }}% Selesai
                </span>
            </div>

            @if ($todayChecklist->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">Tidak ada jadwal habit hari ini</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Tambahkan kebiasaan baru atau aktifkan kebiasaan Anda untuk mulai mencatat progres harian.
                    </p>
                </div>
            @else
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($todayChecklist as $item)
                        @php
                            $habit = $item['habit'];
                            $stats = $item['stats'];
                            $todayLog = $item['today_log'];
                        @endphp
                        <li class="flex flex-col justify-between gap-3 py-3.5 first:pt-1 last:pb-1 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <form method="POST" action="{{ route('habits.toggle-today', $habit) }}" class="shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="flex h-6 w-6 items-center justify-center rounded-lg border transition-colors {{ $stats['completed_today'] ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500' }}"
                                        aria-label="Toggle habit {{ $habit->name }} hari ini"
                                    >
                                        <i data-lucide="check" class="h-4 w-4"></i>
                                    </button>
                                </form>

                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $habit->iconContainerClasses() }}">
                                    <i data-lucide="{{ $habit->icon }}" class="h-4 w-4"></i>
                                </div>

                                <div class="min-w-0">
                                    <a
                                        href="{{ route('habits.show', $habit) }}"
                                        class="block truncate text-sm font-semibold {{ $stats['completed_today'] ? 'text-slate-400 line-through' : 'text-slate-900 hover:text-blue-600' }}"
                                    >
                                        {{ $habit->name }}
                                    </a>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                        <span>{{ $habit->category }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $habit->frequencySummary() }}</span>
                                        @if ($habit->duration_minutes)
                                            <span>&middot;</span>
                                            <span>{{ $habit->duration_minutes }} menit</span>
                                        @endif
                                    </div>
                                    @if ($todayLog?->notes)
                                        <p class="mt-1 truncate text-[11px] text-slate-500">Catatan: {{ $todayLog->notes }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2 pl-9 sm:pl-0">
                                <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200/70">
                                    <i data-lucide="flame" class="h-3.5 w-3.5"></i>
                                    <span>{{ $stats['current_streak'] }} {{ $stats['streak_unit'] }}</span>
                                </span>
                                <a
                                    href="{{ route('habits.show', $habit) }}"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                >
                                    Statistik
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Kalender Aktivitas Bulanan --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Kalender Aktivitas</h3>
                    <p class="text-xs text-slate-500">{{ $currentMonth->translatedFormat('F Y') }}</p>
                </div>

                <div class="flex items-center gap-1">
                    <a
                        href="{{ route('habits.index', ['status' => $statusFilter, 'month' => $prevMonth]) }}"
                        class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50"
                        aria-label="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </a>
                    <a
                        href="{{ route('habits.index', ['status' => $statusFilter, 'month' => $nextMonth]) }}"
                        class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50"
                        aria-label="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>

            <div class="mb-1.5 grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-slate-400 uppercase">
                <div>Sn</div><div>Sl</div><div>Rb</div><div>Km</div><div>Jm</div><div>Sb</div><div>Mg</div>
            </div>

            <div class="grid grid-cols-7 gap-1">
                @foreach ($calendarDays as $cell)
                    @php
                        $count = $cell['completed_count'];
                        $heatClass = match (true) {
                            ! $cell['in_month'] => 'bg-slate-50 text-slate-300',
                            $count >= 3 => 'bg-emerald-600 text-white font-semibold',
                            $count === 2 => 'bg-emerald-400 text-white font-semibold',
                            $count === 1 => 'bg-emerald-100 text-emerald-800 font-semibold',
                            default => 'bg-slate-100/80 text-slate-600',
                        };
                    @endphp
                    <div
                        title="{{ $cell['date'] }}: {{ $count }} habit selesai"
                        class="flex aspect-square items-center justify-center rounded-lg text-xs {{ $heatClass }} {{ $cell['is_today'] ? 'ring-2 ring-blue-600 ring-offset-1' : '' }}"
                    >
                        {{ $cell['day'] }}
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                <span>Intensitas penyelesaian</span>
                <div class="flex items-center gap-1">
                    <span class="h-3 w-3 rounded bg-slate-100"></span>
                    <span class="h-3 w-3 rounded bg-emerald-100"></span>
                    <span class="h-3 w-3 rounded bg-emerald-400"></span>
                    <span class="h-3 w-3 rounded bg-emerald-600"></span>
                </div>
            </div>
        </div>
    </section>

    {{-- Habit Cards Header + Status Filter --}}
    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <h3 class="text-base font-bold text-slate-900">Daftar Kebiasaan & Statistik</h3>

        <div class="flex items-center gap-1.5">
            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'all' => 'Semua'] as $key => $label)
                <a
                    href="{{ route('habits.index', ['status' => $key, 'month' => $currentMonth->format('Y-m')]) }}"
                    class="rounded-xl px-3 py-1.5 text-xs font-semibold transition-colors {{ $statusFilter === $key ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Habit Cards Grid --}}
    @if ($habitsWithStats->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="flame" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900">Belum ada kebiasaan pada filter ini</h3>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-500">
                Mulai bangun rutinitas positif pertama Anda dan pantau perkembangannya setiap hari di RITME.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('habits.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Habit</span>
                </a>
            </div>
        </section>
    @else
        <section class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($habitsWithStats as $item)
                @php
                    $habit = $item['habit'];
                    $stats = $item['stats'];
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:border-slate-300 hover:shadow-sm">
                    <div>
                        {{-- Header: Icon + Name + Active Badge --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $habit->iconContainerClasses() }}">
                                    <i data-lucide="{{ $habit->icon }}" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('habits.show', $habit) }}" class="block truncate text-base font-bold text-slate-900 hover:text-blue-600">
                                        {{ $habit->name }}
                                    </a>
                                    <p class="truncate text-xs text-slate-500">{{ $habit->category }}</p>
                                </div>
                            </div>

                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $habit->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                {{ $habit->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        {{-- Schedule & Duration --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700">
                                <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                                <span>{{ $habit->frequencySummary() }}</span>
                            </span>
                            @if ($habit->duration_minutes)
                                <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700">
                                    <i data-lucide="clock" class="h-3.5 w-3.5 text-slate-400"></i>
                                    <span>{{ $habit->duration_minutes }} mnt</span>
                                </span>
                            @endif
                        </div>

                        {{-- Success Rate Bar --}}
                        <div class="mt-4">
                            <div class="mb-1.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-500">Tingkat Keberhasilan</span>
                                <span class="font-bold text-slate-900">{{ $stats['success_rate'] }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full {{ $habit->progressBarClass() }}"
                                    style="width: {{ min(100, max(0, $stats['success_rate'])) }}%"
                                ></div>
                            </div>
                        </div>

                        {{-- Streak & Completed Days Mini Metrics --}}
                        <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50/80 p-3 text-center">
                            <div>
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Current</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $stats['current_streak'] }} <span class="text-[10px] font-medium text-slate-500">{{ $stats['streak_unit'] }}</span></p>
                            </div>
                            <div class="border-x border-slate-200/80">
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Best</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $stats['best_streak'] }} <span class="text-[10px] font-medium text-slate-500">{{ $stats['streak_unit'] }}</span></p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold text-slate-400 uppercase">Berhasil</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $stats['total_completed_days'] }} <span class="text-[10px] font-medium text-slate-500">hari</span></p>
                            </div>
                        </div>

                        {{-- Last 7 Days Strip --}}
                        <div class="mt-4 grid grid-cols-7 gap-1">
                            @foreach ($stats['last_7_days'] as $day)
                                <div class="flex flex-col items-center gap-1">
                                    <span class="text-[10px] font-medium {{ $day['is_today'] ? 'text-blue-600 font-bold' : 'text-slate-400' }}">
                                        {{ $day['label'] }}
                                    </span>
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md text-[10px] {{ $day['completed'] ? 'bg-emerald-500 text-white' : ($day['scheduled'] ? 'bg-slate-100 text-slate-400' : 'bg-slate-50 text-slate-300 border border-dashed border-slate-200') }}"
                                        title="{{ $day['date'] }}"
                                    >
                                        @if ($day['completed'])
                                            <i data-lucide="check" class="h-3 w-3"></i>
                                        @elseif (! $day['scheduled'])
                                            &middot;
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Card Actions --}}
                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-4">
                        <a
                            href="{{ route('habits.show', $habit) }}"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-800"
                        >
                            <i data-lucide="bar-chart-3" class="h-3.5 w-3.5"></i>
                            <span>Detail & Statistik</span>
                        </a>

                        <a
                            href="{{ route('habits.edit', $habit) }}"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                        </a>

                        <form
                            method="POST"
                            action="{{ route('habits.destroy', $habit) }}"
                            data-confirm-delete
                            data-confirm-title="Hapus kebiasaan ini?"
                            data-confirm-text="Kebiasaan '{{ $habit->name }}' beserta seluruh riwayat pencatatannya akan dihapus permanen."
                            data-confirm-button="Ya, Hapus"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 p-2 text-rose-600 transition-colors hover:bg-rose-100"
                                title="Hapus habit"
                                aria-label="Hapus habit"
                            >
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</x-layouts.app>

<x-layouts.app :title="$habit->name" subtitle="Statistik konsistensi, streak, kalender, dan grafik perkembangan">
    {{-- Top Actions --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('habits.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Habit Tracker</span>
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('habits.edit', $habit) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50"
            >
                <i data-lucide="pencil" class="h-4 w-4 text-slate-500"></i>
                <span>Edit Habit</span>
            </a>

            <form
                method="POST"
                action="{{ route('habits.destroy', $habit) }}"
                data-confirm-delete
                data-confirm-title="Hapus kebiasaan ini?"
                data-confirm-text="Kebiasaan '{{ $habit->name }}' beserta seluruh riwayat log akan dihapus permanen."
                data-confirm-button="Ya, Hapus"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-100"
                >
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Habit Header Banner --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-start gap-4">
                <div class="flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl {{ $habit->iconContainerClasses() }}">
                    <i data-lucide="{{ $habit->icon }}" class="h-6 w-6"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $habit->category }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $habit->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                            {{ $habit->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $habit->name }}</h2>
                    @if ($habit->description)
                        <p class="mt-1 text-sm text-slate-500">{{ $habit->description }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="calendar" class="h-3.5 w-3.5 text-blue-600"></i>
                            <span>{{ $habit->frequencySummary() }}</span>
                        </span>
                        <span>Mulai: <strong>{{ $habit->start_date->translatedFormat('d M Y') }}</strong></span>
                        @if ($habit->duration_minutes)
                            <span>Durasi: <strong>{{ $habit->duration_minutes }} menit</strong></span>
                        @endif
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('habits.toggle-today', $habit) }}" class="shrink-0">
                @csrf
                @method('PATCH')
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-xs transition-colors {{ $stats['completed_today'] ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-blue-600 text-white hover:bg-blue-700' }}"
                >
                    <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                    <span>{{ $stats['completed_today'] ? 'Selesai Hari Ini' : 'Tandai Selesai Hari Ini' }}</span>
                </button>
            </form>
        </div>
    </section>

    {{-- 4 Habit Statistics Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Persentase Keberhasilan"
            :value="$stats['success_rate'].'%'"
            icon="trending-up"
            accent="blue"
            helper="Berdasarkan jadwal sejak mulai"
        />
        <x-stat-card
            label="Total Hari Berhasil"
            :value="(string) $stats['total_completed_days']"
            icon="check-circle-2"
            accent="emerald"
            helper="Akumulasi catatan selesai"
        />
        <x-stat-card
            label="Current Streak"
            :value="$stats['current_streak'].' '.$stats['streak_unit']"
            icon="flame"
            accent="amber"
            helper="Konsistensi aktif saat ini"
        />
        <x-stat-card
            label="Best Streak"
            :value="$stats['best_streak'].' '.$stats['streak_unit']"
            icon="trophy"
            accent="navy"
            helper="Rekor konsistensi tertinggi"
        />
    </section>

    {{-- Consistency Calendar + Daily Log Form --}}
    <section class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Kalender Konsistensi --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Kalender Konsistensi</h3>
                    <p class="text-xs text-slate-500">{{ $currentMonth->translatedFormat('F Y') }} &middot; Hari di luar jadwal tidak dihitung gagal.</p>
                </div>

                <div class="flex items-center gap-1.5">
                    <a
                        href="{{ route('habits.show', ['habit' => $habit, 'month' => $prevMonth]) }}"
                        class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50"
                        aria-label="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </a>
                    <a
                        href="{{ route('habits.show', $habit) }}"
                        class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Bulan Ini
                    </a>
                    <a
                        href="{{ route('habits.show', ['habit' => $habit, 'month' => $nextMonth]) }}"
                        class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50"
                        aria-label="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>

            <div class="mb-2 grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-slate-400 uppercase">
                <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
                @foreach ($calendarCells as $cell)
                    @php
                        $cellStyle = match (true) {
                            ! $cell['in_month'] => 'border-slate-100 bg-slate-50/40 text-slate-300',
                            $cell['completed'] => 'border-emerald-300 bg-emerald-500 text-white font-bold',
                            ! $cell['scheduled'] => 'border-dashed border-slate-200 bg-slate-50/60 text-slate-400',
                            $cell['is_future'] => 'border-slate-200/80 bg-white text-slate-600',
                            default => 'border-rose-200/80 bg-rose-50/50 text-rose-700 font-medium',
                        };
                    @endphp
                    <div
                        title="{{ $cell['date'] }}{{ $cell['notes'] ? ' — '.$cell['notes'] : '' }}"
                        class="flex h-11 flex-col items-center justify-center rounded-xl border text-xs {{ $cellStyle }} {{ $cell['is_today'] ? 'ring-2 ring-blue-600 ring-offset-1' : '' }}"
                    >
                        <span>{{ $cell['day'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-500"></span>Selesai</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rose-200 bg-rose-50"></span>Terjadwal (belum selesai)</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-slate-300 bg-slate-50"></span>Bukan jadwal</span>
            </div>
        </div>

        {{-- Log / Update Specific Date Form --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900">Catat Progres Harian</h3>
                <p class="mt-0.5 text-xs text-slate-500">Satu kebiasaan hanya menyimpan satu catatan per tanggal.</p>
            </div>

            <form method="POST" action="{{ route('habits.log', $habit) }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="log_date" class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal</label>
                    <input
                        id="log_date"
                        name="log_date"
                        type="date"
                        required
                        value="{{ old('log_date', now()->toDateString()) }}"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                </div>

                <div>
                    <label for="is_completed" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                    <select
                        id="is_completed"
                        name="is_completed"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="1">Selesai</option>
                        <option value="0">Belum Selesai</option>
                    </select>
                </div>

                <div>
                    <label for="notes" class="mb-1.5 block text-xs font-semibold text-slate-700">Catatan Opsional</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        placeholder="Catatan singkat pelaksanaan hari ini..."
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >{{ old('notes') }}</textarea>
                </div>

                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    <span>Simpan Catatan</span>
                </button>
            </form>
        </div>
    </section>

    {{-- Weekly & Monthly Progression Charts --}}
    <section class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Weekly Chart --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900">Grafik Perkembangan Mingguan</h3>
                <p class="mt-0.5 text-xs text-slate-500">Persentase pencapaian 8 minggu terakhir.</p>
            </div>

            <div class="flex h-48 items-end justify-between gap-2 pt-4">
                @foreach ($charts['weekly'] as $bar)
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <span class="text-[10px] font-semibold text-slate-600">{{ $bar['rate'] }}%</span>
                        <div class="flex h-32 w-full items-end justify-center rounded-lg bg-slate-100/80 p-1">
                            <div
                                class="w-full rounded-md transition-all {{ $habit->progressBarClass() }}"
                                style="height: {{ max(4, $bar['rate']) }}%"
                                title="{{ $bar['label'] }}: {{ $bar['completed'] }}/{{ $bar['target'] }} ({{ $bar['rate'] }}%)"
                            ></div>
                        </div>
                        <span class="text-[10px] font-medium text-slate-500">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Monthly Chart --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h3 class="text-base font-bold text-slate-900">Grafik Perkembangan Bulanan</h3>
                <p class="mt-0.5 text-xs text-slate-500">Persentase pencapaian 6 bulan terakhir.</p>
            </div>

            <div class="flex h-48 items-end justify-between gap-3 pt-4">
                @foreach ($charts['monthly'] as $bar)
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <span class="text-[10px] font-semibold text-slate-600">{{ $bar['rate'] }}%</span>
                        <div class="flex h-32 w-full items-end justify-center rounded-lg bg-slate-100/80 p-1">
                            <div
                                class="w-full rounded-md transition-all {{ $habit->progressBarClass() }}"
                                style="height: {{ max(4, $bar['rate']) }}%"
                                title="{{ $bar['label'] }}: {{ $bar['completed'] }}/{{ $bar['target'] }} ({{ $bar['rate'] }}%)"
                            ></div>
                        </div>
                        <span class="truncate text-[10px] font-medium text-slate-500">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Recent Logs History --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-base font-bold text-slate-900">Riwayat Pencatatan Terbaru</h3>
            <p class="mt-0.5 text-xs text-slate-500">10 catatan terakhir untuk kebiasaan ini.</p>
        </div>

        @if ($recentLogs->isEmpty())
            <p class="py-8 text-center text-sm text-slate-500">Belum ada riwayat pencatatan.</p>
        @else
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($recentLogs as $log)
                    <li class="flex flex-col justify-between gap-2 py-3 sm:flex-row sm:items-center">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $log->is_completed ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                {{ $log->is_completed ? 'Selesai' : 'Belum Selesai' }}
                            </span>
                            <span class="text-sm font-semibold text-slate-800">{{ $log->log_date->translatedFormat('l, d M Y') }}</span>
                        </div>
                        @if ($log->notes)
                            <p class="text-xs text-slate-500">{{ $log->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>

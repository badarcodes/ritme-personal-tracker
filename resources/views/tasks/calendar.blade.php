<x-layouts.app title="Kalender Aktivitas" subtitle="Pantau distribusi aktivitas harian Anda dalam tampilan kalender bulanan">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('tasks.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Daftar Aktivitas</span>
        </a>

        <a
            href="{{ route('tasks.create', ['date' => $selectedDate->toDateString()]) }}"
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
        >
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tambah Aktivitas ({{ $selectedDate->translatedFormat('d M') }})</span>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Monthly Calendar Grid --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6 xl:col-span-2">
            {{-- Month Navigation --}}
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">
                        {{ $currentMonth->translatedFormat('F Y') }}
                    </h2>
                    <p class="text-xs text-slate-500">Pilih tanggal untuk melihat daftar aktivitas hari tersebut.</p>
                </div>

                <div class="flex items-center gap-1.5">
                    <a
                        href="{{ route('tasks.calendar', ['month' => $prevMonth]) }}"
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                        aria-label="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </a>
                    <a
                        href="{{ route('tasks.calendar') }}"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        Hari Ini
                    </a>
                    <a
                        href="{{ route('tasks.calendar', ['month' => $nextMonth]) }}"
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                        aria-label="Bulan berikutnya"
                    >
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>

            {{-- Weekday Headers --}}
            <div class="mb-2 grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                <div>Sen</div>
                <div>Sel</div>
                <div>Rab</div>
                <div>Kam</div>
                <div>Jum</div>
                <div>Sab</div>
                <div>Min</div>
            </div>

            {{-- Day Cells --}}
            <div class="grid grid-cols-7 gap-1.5">
                @foreach ($calendarDays as $cell)
                    <a
                        href="{{ route('tasks.calendar', ['month' => $currentMonth->format('Y-m'), 'selected' => $cell['date']]) }}"
                        class="flex min-h-[72px] flex-col justify-between rounded-xl border p-2 transition-all sm:min-h-[84px] {{ $cell['isSelected'] ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600/30' : ($cell['isCurrentMonth'] ? 'border-slate-200/80 bg-white hover:border-slate-300 hover:bg-slate-50/70' : 'border-slate-100 bg-slate-50/50 text-slate-400') }}"
                    >
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg text-xs font-semibold {{ $cell['isToday'] ? 'bg-blue-600 text-white' : ($cell['isSelected'] ? 'text-blue-700' : ($cell['isCurrentMonth'] ? 'text-slate-800' : 'text-slate-400')) }}">
                                {{ $cell['day'] }}
                            </span>
                            @if ($cell['totalCount'] > 0)
                                <span class="rounded-md bg-slate-900/5 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">
                                    {{ $cell['totalCount'] }}
                                </span>
                            @endif
                        </div>

                        @if ($cell['totalCount'] > 0)
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if ($cell['pendingCount'] > 0)
                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600" title="{{ $cell['pendingCount'] }} aktif"></span>
                                @endif
                                @if ($cell['completedCount'] > 0)
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" title="{{ $cell['completedCount'] }} selesai"></span>
                                @endif
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-4 flex items-center gap-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                    <span>Aktivitas berjalan</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>Aktivitas selesai</span>
                </span>
            </div>
        </section>

        {{-- Selected Day Detail Panel --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-4">
                <p class="text-[11px] font-semibold tracking-wider text-blue-600 uppercase">Aktivitas Tanggal</p>
                <h3 class="mt-1 text-base font-bold text-slate-900">
                    {{ $selectedDate->translatedFormat('l, d F Y') }}
                </h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $selectedTasks->count() }} aktivitas terjadwal pada hari ini.
                </p>
            </div>

            @if ($selectedTasks->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">Tidak ada aktivitas</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Belum ada aktivitas yang dijadwalkan untuk tanggal ini.
                    </p>
                    <a
                        href="{{ route('tasks.create', ['date' => $selectedDate->toDateString()]) }}"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        <span>Buat Aktivitas</span>
                    </a>
                </div>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($selectedTasks as $task)
                        <li class="rounded-xl border p-3.5 {{ $task->isCompleted() ? 'border-emerald-200/80 bg-emerald-50/30' : 'border-slate-200/80 bg-white' }}">
                            <div class="flex items-start gap-2.5">
                                <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="mt-0.5 shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="flex h-4 w-4 items-center justify-center rounded border transition-colors {{ $task->isCompleted() ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500' }}"
                                        aria-label="Toggle {{ $task->title }}"
                                    >
                                        <i data-lucide="check" class="h-3 w-3"></i>
                                    </button>
                                </form>

                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold {{ $task->isCompleted() ? 'text-slate-500 line-through' : 'text-slate-900' }}">
                                        {{ $task->title }}
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                        @if ($task->formattedTimeRange())
                                            <span class="inline-flex items-center gap-1">
                                                <i data-lucide="clock" class="h-3 w-3"></i>
                                                <span>{{ $task->formattedTimeRange() }}</span>
                                            </span>
                                        @endif
                                        <span class="rounded-full px-2 py-0.5 font-semibold ring-1 {{ $task->statusBadgeClasses() }}">
                                            {{ $task->statusLabel() }}
                                        </span>
                                    </div>

                                    @if ($task->goal)
                                        <a
                                            href="{{ route('goals.show', $task->goal) }}"
                                            class="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-blue-600 hover:text-blue-700"
                                        >
                                            <i data-lucide="target" class="h-3 w-3"></i>
                                            <span class="truncate">{{ $task->goal->title }}</span>
                                        </a>
                                    @endif
                                </div>

                                <a
                                    href="{{ route('tasks.edit', $task) }}"
                                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                    title="Edit aktivitas"
                                >
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>

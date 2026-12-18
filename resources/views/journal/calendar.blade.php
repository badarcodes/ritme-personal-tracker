<x-layouts.app title="Kalender Jurnal" subtitle="Telusuri jejak catatan harian dan suasana hati Anda berdasarkan tanggal">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('journal.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Timeline Jurnal</span>
        </a>

        <a
            href="{{ route('journal.create', ['date' => $selectedDate->toDateString()]) }}"
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
        >
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tulis Jurnal ({{ $selectedDate->translatedFormat('d M') }})</span>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Calendar Grid --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6 xl:col-span-2">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">
                        {{ $currentMonth->translatedFormat('F Y') }}
                    </h2>
                    <p class="text-xs text-slate-500">Klik tanggal untuk membaca catatan pada hari tersebut.</p>
                </div>

                <div class="flex items-center gap-1.5">
                    <a
                        href="{{ route('journal.calendar', ['month' => $prevMonth]) }}"
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50"
                        aria-label="Bulan sebelumnya"
                    >
                        <i data-lucide="chevron-left" class="h-4 w-4"></i>
                    </a>
                    <a
                        href="{{ route('journal.calendar') }}"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Bulan Ini
                    </a>
                    <a
                        href="{{ route('journal.calendar', ['month' => $nextMonth]) }}"
                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50"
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
                @foreach ($calendarDays as $cell)
                    <a
                        href="{{ route('journal.calendar', ['month' => $currentMonth->format('Y-m'), 'selected' => $cell['date']]) }}"
                        class="flex min-h-[72px] flex-col justify-between rounded-xl border p-2 transition-all sm:min-h-[82px] {{ $cell['is_selected'] ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600/30' : ($cell['in_month'] ? 'border-slate-200/80 bg-white hover:border-slate-300 hover:bg-slate-50/70' : 'border-slate-100 bg-slate-50/50 text-slate-400') }}"
                    >
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg text-xs font-semibold {{ $cell['is_today'] ? 'bg-blue-600 text-white' : ($cell['is_selected'] ? 'text-blue-700' : ($cell['in_month'] ? 'text-slate-800' : 'text-slate-400')) }}">
                                {{ $cell['day'] }}
                            </span>
                            @if ($cell['count'] > 0)
                                <span class="text-sm leading-none" title="{{ $cell['count'] }} jurnal">{{ $cell['emoji'] }}</span>
                            @endif
                        </div>

                        @if ($cell['count'] > 0)
                            <span class="text-[10px] font-semibold text-blue-700">
                                {{ $cell['count'] }} catatan
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Selected Date Entries --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
            <div class="border-b border-slate-100 pb-4">
                <p class="text-[11px] font-semibold tracking-wider text-blue-600 uppercase">Catatan Tanggal</p>
                <h3 class="mt-1 text-base font-bold text-slate-900">
                    {{ $selectedDate->translatedFormat('l, d F Y') }}
                </h3>
                <p class="mt-0.5 text-xs text-slate-500">{{ $selectedEntries->count() }} jurnal tercatat.</p>
            </div>

            @if ($selectedEntries->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">Belum ada jurnal</p>
                    <p class="mt-1 text-xs text-slate-500">Anda belum menulis catatan pada tanggal ini.</p>
                    <a
                        href="{{ route('journal.create', ['date' => $selectedDate->toDateString()]) }}"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        <span>Tulis Jurnal</span>
                    </a>
                </div>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($selectedEntries as $entry)
                        <li class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-4 transition-colors hover:border-slate-300 hover:bg-white">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $entry->moodBadgeClasses() }}">
                                    <span>{{ $entry->moodEmoji() }}</span>
                                    <span>{{ $entry->moodLabel() }}</span>
                                </span>
                                @if ($entry->category)
                                    <span class="text-[11px] text-slate-500">{{ $entry->category }}</span>
                                @endif
                            </div>

                            <a href="{{ route('journal.show', $entry) }}" class="mt-2 block text-sm font-bold text-slate-900 hover:text-blue-600">
                                {{ $entry->title }}
                            </a>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">
                                {{ $entry->content }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>

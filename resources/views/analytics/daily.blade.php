<x-layouts.app title="Daily Evaluation" subtitle="Evaluasi harian menyeluruh atas aktivitas, kebiasaan, dan catatan refleksi">
    {{-- Sub-Navigation --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('analytics.index') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Analytics Dashboard
            </a>
            <a href="{{ route('analytics.daily') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs">
                Daily Evaluation
            </a>
            <a href="{{ route('analytics.monthly') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Monthly Review
            </a>
        </div>

        <form method="GET" action="{{ route('analytics.daily') }}" class="flex items-center gap-2">
            <a href="{{ route('analytics.daily', ['date' => $prevDate]) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50" aria-label="Hari sebelumnya">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </a>
            <input
                type="date"
                name="date"
                value="{{ $evaluation['date']->toDateString() }}"
                onchange="this.form.submit()"
                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            <a href="{{ route('analytics.daily', ['date' => $nextDate]) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50" aria-label="Hari berikutnya">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>
        </form>
    </div>

    {{-- Date Heading --}}
    <div class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900">
            Evaluasi: {{ $evaluation['date']->translatedFormat('l, d F Y') }}
        </h2>
        <p class="mt-1 text-xs text-slate-500">
            Ringkasan otomatis aktivitas, kebiasaan terjadwal, serta catatan refleksi pada tanggal terpilih.
        </p>
    </div>

    {{-- 4 Evaluation Quadrants --}}
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Aktivitas Selesai --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Aktivitas yang Selesai</h3>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                    {{ $evaluation['completed_tasks']->count() }}
                </span>
            </div>
            @if ($evaluation['completed_tasks']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Belum ada aktivitas yang selesai pada hari ini.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($evaluation['completed_tasks'] as $task)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">{{ $task->title }}</span>
                            @if ($task->goal)
                                <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700">{{ $task->goal->title }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Aktivitas Belum Selesai --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Aktivitas yang Belum Selesai</h3>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                    {{ $evaluation['incomplete_tasks']->count() }}
                </span>
            </div>
            @if ($evaluation['incomplete_tasks']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Tidak ada aktivitas tertunda pada hari ini.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($evaluation['incomplete_tasks'] as $task)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">{{ $task->title }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $task->statusBadgeClasses() }}">
                                {{ $task->statusLabel() }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Habit Berhasil --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Habit yang Berhasil</h3>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                    {{ $evaluation['completed_habits']->count() }}
                </span>
            </div>
            @if ($evaluation['completed_habits']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Belum ada habit yang berhasil dicatat pada hari ini.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($evaluation['completed_habits'] as $item)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">{{ $item['habit']->name }}</span>
                            <span class="text-xs text-slate-500">{{ $item['habit']->category }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Habit Terlewat --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Habit yang Terlewat</h3>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                    {{ $evaluation['missed_habits']->count() }}
                </span>
            </div>
            @if ($evaluation['missed_habits']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Tidak ada habit terjadwal yang terlewat pada hari ini.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($evaluation['missed_habits'] as $item)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">{{ $item['habit']->name }}</span>
                            <span class="text-xs text-slate-500">{{ $item['habit']->frequencySummary() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Catatan Refleksi --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Catatan Refleksi</h3>
                <p class="mt-0.5 text-xs text-slate-500">Diambil dari Daily Journal pada tanggal ini.</p>
            </div>
            <a
                href="{{ route('journal.create', ['date' => $evaluation['date']->toDateString()]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-700"
            >
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                <span>Tulis Refleksi</span>
            </a>
        </div>

        @if ($evaluation['journals']->isEmpty())
            <p class="py-8 text-center text-xs text-slate-500">Belum ada catatan jurnal refleksi untuk tanggal ini.</p>
        @else
            <div class="mt-4 space-y-4">
                @foreach ($evaluation['journals'] as $entry)
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('journal.show', $entry) }}" class="text-sm font-bold text-slate-900 hover:text-blue-600">
                                {{ $entry->title }}
                            </a>
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $entry->moodBadgeClasses() }}">
                                <span>{{ $entry->moodEmoji() }}</span>
                                <span>{{ $entry->moodLabel() }}</span>
                            </span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $entry->content }}</p>

                        @foreach ($entry->filledReflections() as $ref)
                            <div class="mt-2.5 rounded-lg bg-white p-3 ring-1 ring-slate-200/70">
                                <p class="text-[11px] font-semibold text-blue-700">{{ $ref['question'] }}</p>
                                <p class="mt-1 text-xs text-slate-700">{{ $ref['answer'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>

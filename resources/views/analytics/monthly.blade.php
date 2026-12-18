<x-layouts.app title="Monthly Review" subtitle="Laporan evaluasi bulanan lengkap dengan cetak dan export PDF">
    {{-- Sub-Navigation & Export Buttons --}}
    <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-center print:hidden">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('analytics.index') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Analytics Dashboard
            </a>
            <a href="{{ route('analytics.daily') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-slate-900">
                Daily Evaluation
            </a>
            <a href="{{ route('analytics.monthly') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-xs">
                Monthly Review
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('analytics.monthly', ['month' => $prevMonth]) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50" aria-label="Bulan sebelumnya">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </a>
            <span class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-800">
                {{ $report['month_label'] }}
            </span>
            <a href="{{ route('analytics.monthly', ['month' => $nextMonth]) }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50" aria-label="Bulan berikutnya">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>

            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                <i data-lucide="printer" class="h-4 w-4"></i>
                <span>Cetak</span>
            </button>

            <a
                href="{{ route('analytics.monthly.pdf', ['month' => $report['month_key']]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700"
            >
                <i data-lucide="download" class="h-4 w-4"></i>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    {{-- Monthly Summary Header --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Laporan Evaluasi Bulanan</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $report['month_label'] }}</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Ringkasan pencapaian target, aktivitas, konsistensi kebiasaan, serta refleksi bulan ini.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-2xl bg-slate-900 px-5 py-3.5 text-white">
                <div>
                    <p class="text-[10px] font-semibold tracking-wider text-slate-400 uppercase">Life Score</p>
                    <p class="text-xs font-medium text-blue-300">{{ $report['life_score']['level'] }}</p>
                </div>
                <span class="text-3xl font-bold">{{ $report['life_score']['score'] }}</span>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Target Selesai</p>
                <p class="mt-1 text-xl font-bold text-emerald-600">{{ $report['completed_goals']->count() }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Aktivitas Selesai</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $report['tasks_completed'] }} <span class="text-xs font-normal text-slate-400">/ {{ $report['tasks_total'] }}</span></p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Keberhasilan Habit</p>
                <p class="mt-1 text-xl font-bold text-blue-600">{{ $report['habit_rate'] }}%</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-[11px] font-semibold text-slate-500 uppercase">Total Jurnal</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $report['journals_count'] }}</p>
            </div>
        </div>
    </section>

    {{-- Goals Completed vs In Progress --}}
    <section class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">
                Target yang Berhasil Diselesaikan ({{ $report['completed_goals']->count() }})
            </h3>
            @if ($report['completed_goals']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Belum ada target berstatus Completed.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($report['completed_goals'] as $goal)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-semibold text-slate-800">{{ $goal->title }}</span>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">100%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <h3 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">
                Target yang Masih Berjalan ({{ $report['in_progress_goals']->count() }})
            </h3>
            @if ($report['in_progress_goals']->isEmpty())
                <p class="py-6 text-center text-xs text-slate-500">Tidak ada target berstatus In Progress.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($report['in_progress_goals'] as $goal)
                        <li class="flex items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">{{ $goal->title }}</span>
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">{{ $goal->progress_percentage }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Journal & Mood Summary --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <h3 class="border-b border-slate-100 pb-3 text-base font-bold text-slate-900">Ringkasan Jurnal & Mood</h3>

        @if ($report['mood_distribution']->isEmpty())
            <p class="py-6 text-center text-xs text-slate-500">Belum ada catatan jurnal pada bulan {{ $report['month_label'] }}.</p>
        @else
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($report['mood_distribution'] as $moodKey => $count)
                    @php
                        $meta = $moods[$moodKey] ?? ['emoji' => '😐', 'label' => $moodKey, 'badge' => 'bg-slate-100 text-slate-700 ring-slate-200'];
                    @endphp
                    <div class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold ring-1 {{ $meta['badge'] }}">
                        <span class="text-base">{{ $meta['emoji'] }}</span>
                        <span>{{ $meta['label'] }}</span>
                        <span class="rounded-md bg-white/80 px-1.5 py-0.5 text-[11px] font-bold">{{ $count }}x</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Personal Monthly Reflection Form (Best Achievement & Improvements) --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-base font-bold text-slate-900">Refleksi Evaluasi & Rencana Bulan Berikutnya</h3>
            <p class="mt-0.5 text-xs text-slate-500">Catatan ini akan tersimpan dan disertakan pada dokumen Export PDF.</p>
        </div>

        <form method="POST" action="{{ route('analytics.monthly.save') }}" class="mt-5 space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="review_month" value="{{ $report['month_key'] }}">

            <div>
                <label for="best_achievement" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Pencapaian Terbaik Bulan Ini
                </label>
                <textarea
                    id="best_achievement"
                    name="best_achievement"
                    rows="3"
                    placeholder="Tuliskan pencapaian paling membanggakan sepanjang bulan ini..."
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >{{ old('best_achievement', $report['review']?->best_achievement) }}</textarea>
            </div>

            <div>
                <label for="next_month_improvements" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Hal yang Perlu Diperbaiki Bulan Berikutnya
                </label>
                <textarea
                    id="next_month_improvements"
                    name="next_month_improvements"
                    rows="3"
                    placeholder="Kebiasaan, strategi, atau fokus yang ingin ditingkatkan di bulan depan..."
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >{{ old('next_month_improvements', $report['review']?->next_month_improvements) }}</textarea>
            </div>

            <div>
                <label for="summary_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Ringkasan Tambahan (Opsional)
                </label>
                <textarea
                    id="summary_notes"
                    name="summary_notes"
                    rows="2"
                    placeholder="Catatan penutup bulan ini..."
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >{{ old('summary_notes', $report['review']?->summary_notes) }}</textarea>
            </div>

            <div class="flex justify-end print:hidden">
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    <span>Simpan Evaluasi Bulanan</span>
                </button>
            </div>
        </form>
    </section>
</x-layouts.app>

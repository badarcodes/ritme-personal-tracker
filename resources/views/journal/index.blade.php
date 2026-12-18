<x-layouts.app title="Daily Journal" subtitle="Ruang pribadi untuk mencatat cerita harian, mood, dan refleksi diri">
    {{-- Top Action Bar --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900">Catatan Harian & Refleksi</h2>
            <p class="mt-1 text-sm text-slate-500">
                Rekam perjalanan, suasana hati, pencapaian, serta rasa syukur Anda secara pribadi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('journal.calendar') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50"
            >
                <i data-lucide="calendar-days" class="h-4 w-4 text-blue-600"></i>
                <span>Kalender Jurnal</span>
            </a>

            <a
                href="{{ route('journal.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Tulis Jurnal</span>
            </a>
        </div>
    </div>

    {{-- Search & Filter Bar --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
        <form method="GET" action="{{ route('journal.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-5">
                <label for="search" class="sr-only">Cari jurnal</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i data-lucide="search" class="h-4 w-4"></i>
                    </span>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari judul, isi catatan, kategori, atau tag..."
                        class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-4 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="mood" class="sr-only">Filter mood</label>
                <select
                    id="mood"
                    name="mood"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Mood</option>
                    @foreach ($moods as $moodKey => $moodInfo)
                        <option value="{{ $moodKey }}" @selected($filters['mood'] === $moodKey)>
                            {{ $moodInfo['emoji'] }} {{ $moodInfo['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <div class="flex gap-2">
                    <input
                        id="date"
                        name="date"
                        type="date"
                        value="{{ $filters['date'] }}"
                        aria-label="Filter tanggal"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >

                    <button
                        type="submit"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                    >
                        Filter
                    </button>
                </div>
            </div>
        </form>

        @if ($filters['search'] !== '' || $filters['mood'] !== '' || $filters['date'] !== '')
            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span>Menampilkan {{ $entries->total() }} catatan jurnal sesuai filter.</span>
                <a href="{{ route('journal.index') }}" class="font-semibold text-blue-600 hover:text-blue-700">
                    Reset Filter
                </a>
            </div>
        @endif
    </section>

    {{-- Journal Timeline --}}
    @if ($entries->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="book-open" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900">
                @if ($summary['total'] === 0)
                    Belum ada catatan jurnal
                @else
                    Tidak ada jurnal yang sesuai pencarian
                @endif
            </h3>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-500">
                @if ($summary['total'] === 0)
                    Mulai tuliskan refleksi hari ini, pilih suasana hati Anda, dan simpan momen penting secara pribadi.
                @else
                    Coba kata kunci lain atau reset filter mood dan tanggal Anda.
                @endif
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('journal.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tulis Jurnal Pertama</span>
                </a>
            </div>
        </section>
    @else
        <section class="relative space-y-5 before:hidden before:content-[''] md:before:absolute md:before:top-4 md:before:bottom-4 md:before:left-[88px] md:before:block md:before:w-px md:before:bg-slate-200">
            @foreach ($entries as $entry)
                <div class="relative flex flex-col gap-3 md:flex-row md:items-start md:gap-8">
                    {{-- Timeline Date Marker --}}
                    <div class="flex shrink-0 items-center gap-2 md:w-[72px] md:flex-col md:items-end md:pt-4 md:text-right">
                        <span class="text-xs font-bold tracking-wide text-slate-900 uppercase">
                            {{ $entry->entry_date->translatedFormat('d M') }}
                        </span>
                        <span class="text-[11px] text-slate-400">
                            {{ $entry->entry_date->format('Y') }}
                        </span>
                    </div>

                    {{-- Timeline Dot (Desktop) --}}
                    <span class="absolute top-6 left-[83px] hidden h-2.5 w-2.5 rounded-full border-2 border-white bg-blue-600 ring-2 ring-blue-100 md:block"></span>

                    {{-- Journal Card --}}
                    <article class="flex-1 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:border-slate-300 hover:shadow-sm sm:p-6">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $entry->moodBadgeClasses() }}">
                                        <span>{{ $entry->moodEmoji() }}</span>
                                        <span>{{ $entry->moodLabel() }}</span>
                                    </span>

                                    @if ($entry->category)
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                            {{ $entry->category }}
                                        </span>
                                    @endif

                                    @php
                                        $reflectionCount = count($entry->filledReflections());
                                    @endphp
                                    @if ($reflectionCount > 0)
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700">
                                            <i data-lucide="sparkles" class="h-3 w-3"></i>
                                            <span>{{ $reflectionCount }} refleksi</span>
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('journal.show', $entry) }}" class="mt-3 block">
                                    <h3 class="text-lg font-bold tracking-tight text-slate-900 transition-colors hover:text-blue-600">
                                        {{ $entry->title }}
                                    </h3>
                                </a>

                                <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                    {{ $entry->content }}
                                </p>

                                @if (count($entry->tagList()) > 0)
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                        @foreach ($entry->tagList() as $tag)
                                            <span class="rounded-md bg-slate-100/90 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                #{{ $tag }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if ($entry->photo_path)
                                <a href="{{ route('journal.show', $entry) }}" class="shrink-0 overflow-hidden rounded-xl border border-slate-200/80">
                                    <img
                                        src="{{ route('journal.photo', $entry) }}"
                                        alt="Dokumentasi {{ $entry->title }}"
                                        class="h-24 w-full object-cover sm:w-28"
                                    >
                                </a>
                            @endif
                        </div>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <span class="text-xs text-slate-400">
                                {{ $entry->entry_date->translatedFormat('l, d F Y') }}
                            </span>

                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('journal.show', $entry) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-slate-800"
                                >
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    <span>Baca Detail</span>
                                </a>

                                <a
                                    href="{{ route('journal.edit', $entry) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    <span>Edit</span>
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('journal.destroy', $entry) }}"
                                    data-confirm-delete
                                    data-confirm-title="Hapus catatan jurnal ini?"
                                    data-confirm-text="Jurnal '{{ $entry->title }}' beserta foto dokumentasinya akan dihapus permanen."
                                    data-confirm-button="Ya, Hapus"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 p-1.5 text-rose-600 transition-colors hover:bg-rose-100"
                                        title="Hapus jurnal"
                                        aria-label="Hapus jurnal"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </section>

        @if ($entries->hasPages())
            <div class="mt-6">
                {{ $entries->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>

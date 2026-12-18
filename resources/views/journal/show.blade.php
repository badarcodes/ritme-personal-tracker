<x-layouts.app :title="$journal->title" subtitle="Detail catatan harian dan refleksi pribadi">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('journal.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Daily Journal</span>
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('journal.edit', $journal) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs hover:bg-slate-50"
            >
                <i data-lucide="pencil" class="h-4 w-4 text-slate-500"></i>
                <span>Edit</span>
            </a>

            <form
                method="POST"
                action="{{ route('journal.destroy', $journal) }}"
                data-confirm-delete
                data-confirm-title="Hapus catatan jurnal ini?"
                data-confirm-text="Jurnal '{{ $journal->title }}' akan dihapus permanen beserta foto dokumentasinya."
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

    <article class="mx-auto max-w-4xl space-y-6">
        {{-- Main Journal Card --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $journal->moodBadgeClasses() }}">
                    <span class="text-sm">{{ $journal->moodEmoji() }}</span>
                    <span>{{ $journal->moodLabel() }}</span>
                </span>

                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                    <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                    <span>{{ $journal->entry_date->translatedFormat('l, d F Y') }}</span>
                </span>

                @if ($journal->category)
                    <span class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                        {{ $journal->category }}
                    </span>
                @endif
            </div>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                {{ $journal->title }}
            </h1>

            @if ($journal->photo_path)
                <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-50">
                    <img
                        src="{{ route('journal.photo', $journal) }}"
                        alt="Foto dokumentasi {{ $journal->title }}"
                        class="max-h-[460px] w-full object-contain"
                    >
                </div>
            @endif

            <div class="mt-6 text-sm leading-7 whitespace-pre-line text-slate-700 sm:text-[15px]">
                {{ $journal->content }}
            </div>

            @if (count($journal->tagList()) > 0)
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5">
                    @foreach ($journal->tagList() as $tag)
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                            #{{ $tag }}
                        </span>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Guided Reflections --}}
        @php
            $reflections = $journal->filledReflections();
        @endphp
        @if (count($reflections) > 0)
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Refleksi Harian</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Jawaban atas pertanyaan panduan evaluasi diri.</p>
                </div>

                <div class="mt-5 space-y-4">
                    @foreach ($reflections as $item)
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                            <p class="text-xs font-semibold text-blue-700">{{ $item['question'] }}</p>
                            <p class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-slate-700">
                                {{ $item['answer'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Additional Notes --}}
        @if ($journal->additional_notes)
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex items-center gap-2 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <i data-lucide="sticky-note" class="h-4 w-4 text-blue-600"></i>
                    <span>Catatan Tambahan</span>
                </div>
                <p class="mt-2.5 text-sm leading-relaxed whitespace-pre-line text-slate-700">
                    {{ $journal->additional_notes }}
                </p>
            </section>
        @endif
    </article>
</x-layouts.app>

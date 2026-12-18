@php
    $isEdit = isset($journal);
    $selectedMood = old('mood', $isEdit ? $journal->mood : \App\Models\JournalEntry::MOOD_HAPPY);
@endphp

<div class="space-y-6">
    {{-- Mood Selector --}}
    <div>
        <label class="mb-2 block text-sm font-medium text-slate-700">
            Bagaimana suasana hati Anda? <span class="text-rose-500">*</span>
        </label>
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-5">
            @foreach ($moods as $moodKey => $moodInfo)
                <label class="cursor-pointer">
                    <input
                        type="radio"
                        name="mood"
                        value="{{ $moodKey }}"
                        @checked($selectedMood === $moodKey)
                        class="peer sr-only"
                        required
                    >
                    <div class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-3 text-center transition-all hover:border-slate-300 peer-checked:border-blue-600 peer-checked:bg-blue-50/60 peer-checked:ring-2 peer-checked:ring-blue-500/20">
                        <span class="text-2xl leading-none">{{ $moodInfo['emoji'] }}</span>
                        <span class="mt-2 text-xs font-semibold text-slate-700">{{ $moodInfo['label'] }}</span>
                    </div>
                </label>
            @endforeach
        </div>
        @error('mood')
            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Main Journal Info --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">
                Judul Jurnal <span class="text-rose-500">*</span>
            </label>
            <input
                id="title"
                name="title"
                type="text"
                value="{{ old('title', $isEdit ? $journal->title : '') }}"
                required
                placeholder="Contoh: Langkah kecil yang berarti hari ini"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('title') border-rose-300 @enderror"
            >
            @error('title')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="entry_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tanggal Jurnal <span class="text-rose-500">*</span>
            </label>
            <input
                id="entry_date"
                name="entry_date"
                type="date"
                required
                value="{{ old('entry_date', $isEdit ? $journal->entry_date->format('Y-m-d') : ($defaultDate ?? now()->toDateString())) }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('entry_date') border-rose-300 @enderror"
            >
            @error('entry_date')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">
                Kategori
            </label>
            <select
                id="category"
                name="category"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                <option value="">Pilih Kategori (Opsional)</option>
                @foreach ($categories as $categoryName)
                    <option value="{{ $categoryName }}" @selected(old('category', $isEdit ? $journal->category : '') === $categoryName)>
                        {{ $categoryName }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2">
            <label for="content" class="mb-1.5 block text-sm font-medium text-slate-700">
                Isi Catatan <span class="text-rose-500">*</span>
            </label>
            <textarea
                id="content"
                name="content"
                rows="6"
                required
                placeholder="Tuliskan cerita, perasaan, pembelajaran, atau momen penting hari ini..."
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('content') border-rose-300 @enderror"
            >{{ old('content', $isEdit ? $journal->content : '') }}</textarea>
            @error('content')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tag (Pisahkan dengan koma)
            </label>
            <input
                id="tags"
                name="tags"
                type="text"
                value="{{ old('tags', $isEdit ? $journal->tags : '') }}"
                placeholder="Contoh: syukur, fokus, kerja"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>

        <div>
            <label for="photo" class="mb-1.5 block text-sm font-medium text-slate-700">
                Foto Dokumentasi (Opsional)
            </label>
            <input
                id="photo"
                name="photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800 @error('photo') border-rose-300 @enderror"
            >
            <p class="mt-1 text-[11px] text-slate-500">Format JPG, PNG, atau WEBP. Maksimal 2 MB. Disimpan secara privat.</p>
            @error('photo')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror

            @if ($isEdit && $journal->photo_path)
                <div class="mt-3 flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50 p-2.5">
                    <img
                        src="{{ route('journal.photo', $journal) }}"
                        alt="Foto saat ini"
                        class="h-12 w-12 rounded-lg object-cover"
                    >
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-600">
                        <input type="checkbox" name="remove_photo" value="1" class="h-4 w-4 rounded border-slate-300 text-rose-600">
                        <span>Hapus foto saat ini</span>
                    </label>
                </div>
            @endif
        </div>
    </div>

    {{-- Guided Reflection Questions --}}
    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-5">
        <div class="mb-4">
            <h3 class="text-sm font-bold text-slate-900">Pertanyaan Refleksi (Opsional)</h3>
            <p class="mt-0.5 text-xs text-slate-500">
                Anda dapat mengisi sebagian atau seluruh pertanyaan panduan berikut untuk evaluasi diri.
            </p>
        </div>

        <div class="space-y-4">
            @foreach ($reflectionQuestions as $field => $question)
                <div>
                    <label for="{{ $field }}" class="mb-1 block text-xs font-semibold text-slate-700">
                        {{ $question }}
                    </label>
                    <textarea
                        id="{{ $field }}"
                        name="{{ $field }}"
                        rows="2"
                        placeholder="Tuliskan jawaban refleksi Anda..."
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >{{ old($field, $isEdit ? $journal->{$field} : '') }}</textarea>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Additional Notes --}}
    <div>
        <label for="additional_notes" class="mb-1.5 block text-sm font-medium text-slate-700">
            Catatan Tambahan
        </label>
        <textarea
            id="additional_notes"
            name="additional_notes"
            rows="2"
            placeholder="Pengingat singkat atau kutipan yang ingin disimpan..."
            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
        >{{ old('additional_notes', $isEdit ? $journal->additional_notes : '') }}</textarea>
    </div>
</div>

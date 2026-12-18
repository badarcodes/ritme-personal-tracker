@php
    $isEdit = isset($goal);
    $selectedType = old('target_type', $isEdit ? $goal->target_type : \App\Models\Goal::TYPE_CHECKLIST);
@endphp

<div x-data="{ targetType: '{{ $selectedType }}' }" class="space-y-6">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nama Target <span class="text-rose-500">*</span>
            </label>
            <input
                id="title"
                name="title"
                type="text"
                value="{{ old('title', $isEdit ? $goal->title : '') }}"
                required
                placeholder="Contoh: Menguasai Laravel atau Menabung Dana Darurat"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('title') border-rose-300 @enderror"
            >
            @error('title')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">
                Deskripsi
            </label>
            <textarea
                id="description"
                name="description"
                rows="3"
                placeholder="Jelaskan alasan, cakupan, atau hasil akhir yang ingin dicapai..."
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('description') border-rose-300 @enderror"
            >{{ old('description', $isEdit ? $goal->description : '') }}</textarea>
            @error('description')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="goal_category_id" class="block text-sm font-medium text-slate-700">
                    Kategori
                </label>
                <a href="{{ route('goals.categories.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700">
                    Kelola Kategori
                </a>
            </div>
            <select
                id="goal_category_id"
                name="goal_category_id"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('goal_category_id') border-rose-300 @enderror"
            >
                <option value="">Pilih Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('goal_category_id', $isEdit ? $goal->goal_category_id : '') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('goal_category_id')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="priority" class="mb-1.5 block text-sm font-medium text-slate-700">
                Prioritas <span class="text-rose-500">*</span>
            </label>
            <select
                id="priority"
                name="priority"
                required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('priority') border-rose-300 @enderror"
            >
                @foreach ($priorities as $key => $label)
                    <option value="{{ $key }}" @selected(old('priority', $isEdit ? $goal->priority : \App\Models\Goal::PRIORITY_MEDIUM) === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('priority')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="start_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tanggal Mulai
            </label>
            <input
                id="start_date"
                name="start_date"
                type="date"
                value="{{ old('start_date', $isEdit && $goal->start_date ? $goal->start_date->format('Y-m-d') : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('start_date') border-rose-300 @enderror"
            >
            @error('start_date')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="deadline" class="mb-1.5 block text-sm font-medium text-slate-700">
                Deadline
            </label>
            <input
                id="deadline"
                name="deadline"
                type="date"
                value="{{ old('deadline', $isEdit && $goal->deadline ? $goal->deadline->format('Y-m-d') : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('deadline') border-rose-300 @enderror"
            >
            @error('deadline')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">
                Status <span class="text-rose-500">*</span>
            </label>
            <select
                id="status"
                name="status"
                required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('status') border-rose-300 @enderror"
            >
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('status', $isEdit ? $goal->status : \App\Models\Goal::STATUS_NOT_STARTED) === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="target_type" class="mb-1.5 block text-sm font-medium text-slate-700">
                Jenis Target <span class="text-rose-500">*</span>
            </label>
            <select
                id="target_type"
                name="target_type"
                x-model="targetType"
                required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('target_type') border-rose-300 @enderror"
            >
                @foreach ($targetTypes as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('target_type')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Numeric Fields (Conditional) --}}
    <div
        x-show="targetType === 'numeric'"
        x-cloak
        class="grid grid-cols-1 gap-5 rounded-xl border border-blue-100 bg-blue-50/40 p-4 sm:grid-cols-2"
    >
        <div>
            <label for="target_value" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nilai Target <span class="text-rose-500">*</span>
            </label>
            <input
                id="target_value"
                name="target_value"
                type="number"
                step="0.01"
                min="0.01"
                value="{{ old('target_value', $isEdit ? $goal->target_value : '') }}"
                placeholder="Contoh: 10000000 atau 12"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('target_value') border-rose-300 @enderror"
            >
            @error('target_value')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="current_value" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nilai Progres Saat Ini
            </label>
            <input
                id="current_value"
                name="current_value"
                type="number"
                step="0.01"
                min="0"
                value="{{ old('current_value', $isEdit ? $goal->current_value : 0) }}"
                placeholder="0"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('current_value') border-rose-300 @enderror"
            >
            @error('current_value')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <p class="text-xs text-slate-600 sm:col-span-2">
            Progres dihitung otomatis dari nilai progres dibandingkan nilai target (maksimal 100%). Status otomatis berubah menjadi <strong>Completed</strong> saat nilai mencapai target.
        </p>
    </div>

    <div
        x-show="targetType === 'checklist'"
        class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs text-slate-600"
    >
        Target bertipe <strong>Checklist</strong> menghitung persentase progres secara otomatis berdasarkan jumlah milestone yang diselesaikan di halaman detail target.
    </div>

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
            Catatan
        </label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            placeholder="Catatan tambahan, strategi, atau pengingat penting..."
            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('notes') border-rose-300 @enderror"
        >{{ old('notes', $isEdit ? $goal->notes : '') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

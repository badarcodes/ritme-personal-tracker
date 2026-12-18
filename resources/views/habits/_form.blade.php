@php
    $isEdit = isset($habit);
    $selectedFrequency = old('frequency_type', $isEdit ? $habit->frequency_type : \App\Models\Habit::FREQ_DAILY);
    $selectedDays = collect(old('schedule_days', $isEdit ? ($habit->schedule_days ?? []) : [1, 3, 5]))
        ->map(fn ($d) => (int) $d)
        ->all();
@endphp

<div x-data="{ frequencyType: '{{ $selectedFrequency }}' }" class="space-y-6">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nama Kebiasaan <span class="text-rose-500">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $isEdit ? $habit->name : '') }}"
                required
                placeholder="Contoh: Olahraga Pagi, Membaca 20 Halaman, Minum 2L Air"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('name') border-rose-300 @enderror"
            >
            @error('name')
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
                rows="2"
                placeholder="Jelaskan rutinitas atau pemicu kebiasaan ini..."
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('description') border-rose-300 @enderror"
            >{{ old('description', $isEdit ? $habit->description : '') }}</textarea>
            @error('description')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">
                Kategori <span class="text-rose-500">*</span>
            </label>
            <select
                id="category"
                name="category"
                required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('category') border-rose-300 @enderror"
            >
                @foreach ($categories as $categoryName)
                    <option value="{{ $categoryName }}" @selected(old('category', $isEdit ? $habit->category : 'Kesehatan') === $categoryName)>
                        {{ $categoryName }}
                    </option>
                @endforeach
            </select>
            @error('category')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="start_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tanggal Mulai <span class="text-rose-500">*</span>
            </label>
            <input
                id="start_date"
                name="start_date"
                type="date"
                required
                value="{{ old('start_date', $isEdit ? $habit->start_date->format('Y-m-d') : now()->toDateString()) }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('start_date') border-rose-300 @enderror"
            >
            @error('start_date')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="icon" class="mb-1.5 block text-sm font-medium text-slate-700">
                Ikon
            </label>
            <select
                id="icon"
                name="icon"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                @foreach ($icons as $iconKey => $iconLabel)
                    <option value="{{ $iconKey }}" @selected(old('icon', $isEdit ? $habit->icon : 'flame') === $iconKey)>
                        {{ $iconLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="color" class="mb-1.5 block text-sm font-medium text-slate-700">
                Warna Penanda
            </label>
            <select
                id="color"
                name="color"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                @foreach ($colors as $colorKey => $colorLabel)
                    <option value="{{ $colorKey }}" @selected(old('color', $isEdit ? $habit->color : 'blue') === $colorKey)>
                        {{ $colorLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Frequency Type --}}
        <div class="sm:col-span-2">
            <label for="frequency_type" class="mb-1.5 block text-sm font-medium text-slate-700">
                Jenis Frekuensi <span class="text-rose-500">*</span>
            </label>
            <select
                id="frequency_type"
                name="frequency_type"
                x-model="frequencyType"
                required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
                @foreach ($frequencyTypes as $freqKey => $freqLabel)
                    <option value="{{ $freqKey }}">{{ $freqLabel }}</option>
                @endforeach
            </select>
        </div>

        {{-- Specific Days Selector --}}
        <div x-show="frequencyType === 'specific_days'" x-cloak class="rounded-xl border border-blue-100 bg-blue-50/40 p-4 sm:col-span-2">
            <p class="mb-2.5 text-xs font-semibold text-slate-700">Pilih Hari Jadwal dalam Seminggu</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($weekdays as $dayNum => $dayLabel)
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:border-blue-400">
                        <input
                            type="checkbox"
                            name="schedule_days[]"
                            value="{{ $dayNum }}"
                            @checked(in_array($dayNum, $selectedDays, true))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span>{{ $dayLabel }}</span>
                    </label>
                @endforeach
            </div>
            @error('schedule_days')
                <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Times Per Week / Month Target --}}
        <div
            x-show="frequencyType === 'times_per_week' || frequencyType === 'times_per_month'"
            x-cloak
            class="rounded-xl border border-blue-100 bg-blue-50/40 p-4 sm:col-span-2"
        >
            <label for="frequency_target" class="mb-1.5 block text-sm font-medium text-slate-700">
                <span x-show="frequencyType === 'times_per_week'">Target Jumlah Hari per Minggu (1–7)</span>
                <span x-show="frequencyType === 'times_per_month'">Target Jumlah Hari per Bulan (1–31)</span>
            </label>
            <input
                id="frequency_target"
                name="frequency_target"
                type="number"
                min="1"
                :max="frequencyType === 'times_per_week' ? 7 : 31"
                value="{{ old('frequency_target', $isEdit ? $habit->frequency_target : 3) }}"
                class="block w-full max-w-xs rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('frequency_target') border-rose-300 @enderror"
            >
            @error('frequency_target')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="schedule_time" class="mb-1.5 block text-sm font-medium text-slate-700">
                Jam Pengingat / Jadwal (Opsional)
            </label>
            <input
                id="schedule_time"
                name="schedule_time"
                type="time"
                value="{{ old('schedule_time', $isEdit && $habit->schedule_time ? substr($habit->schedule_time, 0, 5) : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
        </div>

        <div>
            <label for="duration_minutes" class="mb-1.5 block text-sm font-medium text-slate-700">
                Target Durasi Opsional (Menit)
            </label>
            <input
                id="duration_minutes"
                name="duration_minutes"
                type="number"
                min="1"
                max="1440"
                value="{{ old('duration_minutes', $isEdit ? $habit->duration_minutes : '') }}"
                placeholder="Contoh: 30"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('duration_minutes') border-rose-300 @enderror"
            >
            @error('duration_minutes')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Active Status Toggle --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
        <label class="flex cursor-pointer items-start gap-3">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $isEdit ? $habit->is_active : true))
                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <span>
                <span class="block text-sm font-semibold text-slate-800">Status Kebiasaan Aktif</span>
                <span class="block text-xs text-slate-500">Kebiasaan aktif akan ditampilkan pada Checklist Hari Ini dan ringkasan Dashboard.</span>
            </span>
        </label>
    </div>
</div>

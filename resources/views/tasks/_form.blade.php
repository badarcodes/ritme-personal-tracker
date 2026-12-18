@php
    $isEdit = isset($task);
    $selectedGoalId = (string) old('goal_id', $isEdit ? ($task->goal_id ?? '') : '');
    $selectedMilestoneId = (string) old('goal_milestone_id', $isEdit ? ($task->goal_milestone_id ?? '') : '');

    $goalsMap = $goals->mapWithKeys(fn ($goal) => [
        (string) $goal->id => $goal->milestones->map(fn ($m) => [
            'id' => (string) $m->id,
            'title' => '#'.$m->sort_order.' — '.$m->title,
        ])->values()->all(),
    ])->all();
@endphp

<div
    x-data="{
        goalId: '{{ $selectedGoalId }}',
        milestoneId: '{{ $selectedMilestoneId }}',
        milestonesByGoal: {{ \Illuminate\Support\Js::from($goalsMap) }},
        get availableMilestones() {
            return this.milestonesByGoal[this.goalId] || [];
        },
        onGoalChange() {
            const exists = this.availableMilestones.some(m => m.id === this.milestoneId);
            if (!exists) {
                this.milestoneId = '';
            }
        }
    }"
    class="space-y-6"
>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nama Aktivitas <span class="text-rose-500">*</span>
            </label>
            <input
                id="title"
                name="title"
                type="text"
                value="{{ old('title', $isEdit ? $task->title : '') }}"
                required
                placeholder="Contoh: Latihan membuat CRUD Laravel 1 jam"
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
                placeholder="Rincian aktivitas yang perlu dikerjakan..."
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('description') border-rose-300 @enderror"
            >{{ old('description', $isEdit ? $task->description : '') }}</textarea>
            @error('description')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Goal & Milestone Integration --}}
        <div>
            <label for="goal_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                Target Terkait (Opsional)
            </label>
            <select
                id="goal_id"
                name="goal_id"
                x-model="goalId"
                @change="onGoalChange()"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('goal_id') border-rose-300 @enderror"
            >
                <option value="">Tidak terhubung ke target</option>
                @foreach ($goals as $goalOption)
                    <option value="{{ $goalOption->id }}">{{ $goalOption->title }}</option>
                @endforeach
            </select>
            @error('goal_id')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="goal_milestone_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                Milestone Terkait (Opsional)
            </label>
            <select
                id="goal_milestone_id"
                name="goal_milestone_id"
                x-model="milestoneId"
                :disabled="!goalId || availableMilestones.length === 0"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 disabled:bg-slate-50 disabled:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('goal_milestone_id') border-rose-300 @enderror"
            >
                <option value="">Tanpa milestone spesifik</option>
                <template x-for="m in availableMilestones" :key="m.id">
                    <option :value="m.id" x-text="m.title" :selected="m.id === milestoneId"></option>
                </template>
            </select>
            @error('goal_milestone_id')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Dates --}}
        <div>
            <label for="activity_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tanggal Aktivitas <span class="text-rose-500">*</span>
            </label>
            <input
                id="activity_date"
                name="activity_date"
                type="date"
                required
                value="{{ old('activity_date', $isEdit ? $task->activity_date->format('Y-m-d') : ($defaultDate ?? now()->toDateString())) }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('activity_date') border-rose-300 @enderror"
            >
            @error('activity_date')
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
                value="{{ old('deadline', $isEdit && $task->deadline ? $task->deadline->format('Y-m-d') : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('deadline') border-rose-300 @enderror"
            >
            @error('deadline')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Optional Time Range --}}
        <div>
            <label for="start_time" class="mb-1.5 block text-sm font-medium text-slate-700">
                Waktu Mulai (Opsional)
            </label>
            <input
                id="start_time"
                name="start_time"
                type="time"
                value="{{ old('start_time', $isEdit && $task->start_time ? substr($task->start_time, 0, 5) : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('start_time') border-rose-300 @enderror"
            >
            @error('start_time')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="end_time" class="mb-1.5 block text-sm font-medium text-slate-700">
                Waktu Selesai (Opsional)
            </label>
            <input
                id="end_time"
                name="end_time"
                type="time"
                value="{{ old('end_time', $isEdit && $task->end_time ? substr($task->end_time, 0, 5) : '') }}"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('end_time') border-rose-300 @enderror"
            >
            @error('end_time')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Priority & Status --}}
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
                    <option value="{{ $key }}" @selected(old('priority', $isEdit ? $task->priority : \App\Models\DailyTask::PRIORITY_MEDIUM) === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('priority')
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
                    <option value="{{ $key }}" @selected(old('status', $isEdit ? $task->status : \App\Models\DailyTask::STATUS_PENDING) === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
            Catatan
        </label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            placeholder="Catatan tambahan atau hasil yang diharapkan..."
            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('notes') border-rose-300 @enderror"
        >{{ old('notes', $isEdit ? $task->notes : '') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

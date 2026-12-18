<x-layouts.app :title="$goal->title" subtitle="Detail target, pemantauan progres, dan daftar milestone">
    {{-- Top Navigation & Actions --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('goals.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke My Goals</span>
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('goals.edit', $goal) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50"
            >
                <i data-lucide="pencil" class="h-4 w-4 text-slate-500"></i>
                <span>Edit Target</span>
            </a>

            <form
                method="POST"
                action="{{ route('goals.destroy', $goal) }}"
                data-confirm-delete
                data-confirm-title="Hapus target ini?"
                data-confirm-text="Target '{{ $goal->title }}' beserta seluruh milestonenya akan dihapus permanen."
                data-confirm-button="Ya, Hapus Target"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-100"
                >
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left / Main Column: Goal Detail + Milestones --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Goal Overview Card --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($goal->category)
                        <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-medium ring-1 {{ $goal->category->badgeClasses() }}">
                            {{ $goal->category->name }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200/80">
                            Tanpa Kategori
                        </span>
                    @endif

                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $goal->statusBadgeClasses() }}">
                        {{ $goal->statusLabel() }}
                    </span>

                    <span class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-medium ring-1 {{ $goal->priorityBadgeClasses() }}">
                        <i data-lucide="flag" class="h-3 w-3"></i>
                        <span>Prioritas {{ $goal->priorityLabel() }}</span>
                    </span>
                </div>

                <h2 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
                    {{ $goal->title }}
                </h2>

                @if ($goal->description)
                    <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-600">
                        {{ $goal->description }}
                    </p>
                @endif

                {{-- Metadata Grid --}}
                <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-4">
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Jenis Target</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $goal->targetTypeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Tanggal Mulai</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">
                            {{ $goal->start_date ? $goal->start_date->translatedFormat('d M Y') : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Deadline</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $goal->isOverdue() ? 'text-rose-600' : 'text-slate-800' }}">
                            {{ $goal->deadline ? $goal->deadline->translatedFormat('d M Y') : '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Progres</dt>
                        <dd class="mt-1 text-sm font-bold text-blue-600">{{ $goal->progress_percentage }}%</dd>
                    </div>
                </dl>

                @if ($goal->notes)
                    <div class="mt-6 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <i data-lucide="sticky-note" class="h-4 w-4 text-blue-600"></i>
                            <span>Catatan</span>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-600">
                            {{ $goal->notes }}
                        </p>
                    </div>
                @endif
            </section>

            {{-- Milestones Section --}}
            <section
                x-data="{
                    editingMilestone: null,
                    openEdit(milestone) {
                        this.editingMilestone = milestone;
                        $dispatch('open-modal', 'edit-milestone-modal');
                    }
                }"
                class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs"
            >
                <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Milestones & Tahapan Pencapaian</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @php
                                $completedCount = $goal->milestones->where('is_completed', true)->count();
                                $totalCount = $goal->milestones->count();
                            @endphp
                            {{ $completedCount }} dari {{ $totalCount }} milestone selesai.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                        <i data-lucide="list-checks" class="h-3.5 w-3.5 text-blue-600"></i>
                        <span>{{ $totalCount }} Tahapan</span>
                    </span>
                </div>

                {{-- Milestone List --}}
                @if ($goal->milestones->isEmpty())
                    <div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-5 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-800">Belum ada milestone</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Pecah target ini menjadi tahapan kecil agar lebih mudah dieksekusi dan dipantau.
                        </p>
                    </div>
                @else
                    <ul class="mt-5 space-y-3">
                        @foreach ($goal->milestones as $milestone)
                            <li class="flex items-start justify-between gap-3 rounded-xl border p-4 transition-colors {{ $milestone->is_completed ? 'border-emerald-200/80 bg-emerald-50/30' : 'border-slate-200/80 bg-white hover:border-slate-300' }}">
                                <div class="flex min-w-0 items-start gap-3">
                                    {{-- Toggle Completion Button --}}
                                    <form method="POST" action="{{ route('goals.milestones.toggle', [$goal, $milestone]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition-colors {{ $milestone->is_completed ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500' }}"
                                            title="{{ $milestone->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}"
                                            aria-label="Ubah status milestone {{ $milestone->title }}"
                                        >
                                            <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-500">
                                                #{{ $milestone->sort_order }}
                                            </span>
                                            <p class="text-sm font-semibold {{ $milestone->is_completed ? 'text-slate-500 line-through' : 'text-slate-900' }}">
                                                {{ $milestone->title }}
                                            </p>
                                        </div>

                                        @if ($milestone->description)
                                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                {{ $milestone->description }}
                                            </p>
                                        @endif

                                        <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                                            @if ($milestone->deadline)
                                                <span class="inline-flex items-center gap-1">
                                                    <i data-lucide="calendar" class="h-3 w-3"></i>
                                                    <span>Deadline: {{ $milestone->deadline->translatedFormat('d M Y') }}</span>
                                                </span>
                                            @endif
                                            @if ($milestone->is_completed && $milestone->completed_at)
                                                <span class="inline-flex items-center gap-1 font-medium text-emerald-700">
                                                    <i data-lucide="check-circle-2" class="h-3 w-3"></i>
                                                    <span>Selesai {{ $milestone->completed_at->translatedFormat('d M Y') }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Milestone Edit / Delete --}}
                                @php
                                    $milestonePayload = [
                                        'id' => $milestone->id,
                                        'action' => route('goals.milestones.update', [$goal, $milestone]),
                                        'title' => $milestone->title,
                                        'description' => $milestone->description ?? '',
                                        'sort_order' => $milestone->sort_order,
                                        'deadline' => $milestone->deadline ? $milestone->deadline->format('Y-m-d') : '',
                                        'is_completed' => $milestone->is_completed,
                                    ];
                                @endphp
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="openEdit({{ \Illuminate\Support\Js::from($milestonePayload) }})"
                                        class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800"
                                        title="Edit milestone"
                                        aria-label="Edit milestone"
                                    >
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('goals.milestones.destroy', [$goal, $milestone]) }}"
                                        data-confirm-delete
                                        data-confirm-title="Hapus milestone ini?"
                                        data-confirm-text="Milestone '{{ $milestone->title }}' akan dihapus dan progres target akan dihitung ulang."
                                        data-confirm-button="Ya, Hapus"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 bg-rose-50/70 p-1.5 text-rose-600 transition-colors hover:bg-rose-100"
                                            title="Hapus milestone"
                                            aria-label="Hapus milestone"
                                        >
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Add New Milestone Form --}}
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h4 class="text-sm font-semibold text-slate-900">Tambah Milestone Baru</h4>
                    <form method="POST" action="{{ route('goals.milestones.store', $goal) }}" class="mt-4 space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label for="milestone_title" class="mb-1 block text-xs font-medium text-slate-700">
                                    Nama Milestone <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="milestone_title"
                                    name="title"
                                    type="text"
                                    value="{{ old('title') }}"
                                    required
                                    placeholder="Contoh: Memahami routing dan controller"
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                                @error('title')
                                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="milestone_sort_order" class="mb-1 block text-xs font-medium text-slate-700">
                                    Urutan
                                </label>
                                <input
                                    id="milestone_sort_order"
                                    name="sort_order"
                                    type="number"
                                    min="1"
                                    value="{{ old('sort_order', $nextMilestoneOrder) }}"
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-4">
                                <label for="milestone_deadline" class="mb-1 block text-xs font-medium text-slate-700">
                                    Deadline Opsional
                                </label>
                                <input
                                    id="milestone_deadline"
                                    name="deadline"
                                    type="date"
                                    value="{{ old('deadline') }}"
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-12">
                                <label for="milestone_description" class="mb-1 block text-xs font-medium text-slate-700">
                                    Deskripsi Singkat
                                </label>
                                <input
                                    id="milestone_description"
                                    name="description"
                                    type="text"
                                    value="{{ old('description') }}"
                                    placeholder="Detail langkah atau indikator selesai (opsional)"
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                            >
                                <i data-lucide="plus" class="h-4 w-4"></i>
                                <span>Tambah Milestone</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Edit Milestone Modal --}}
                <x-modal name="edit-milestone-modal" title="Edit Milestone" maxWidth="md">
                    <template x-if="editingMilestone">
                        <form method="POST" :action="editingMilestone.action" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Nama Milestone</label>
                                <input
                                    name="title"
                                    type="text"
                                    x-model="editingMilestone.title"
                                    required
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Deskripsi</label>
                                <textarea
                                    name="description"
                                    rows="2"
                                    x-model="editingMilestone.description"
                                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                ></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Urutan</label>
                                    <input
                                        name="sort_order"
                                        type="number"
                                        min="1"
                                        x-model="editingMilestone.sort_order"
                                        required
                                        class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Deadline</label>
                                    <input
                                        name="deadline"
                                        type="date"
                                        x-model="editingMilestone.deadline"
                                        class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                    >
                                </div>
                            </div>

                            <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    name="is_completed"
                                    value="1"
                                    x-model="editingMilestone.is_completed"
                                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                <span>Tandai milestone ini sudah selesai</span>
                            </label>

                            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                <button
                                    type="button"
                                    @click="$dispatch('close-modal', 'edit-milestone-modal')"
                                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                                >
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </template>
                </x-modal>
            </section>
        </div>

        {{-- Right Column: Progress Tracking Panel --}}
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-bold text-slate-900">Progress Tracking</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Metode perhitungan: <strong>{{ $goal->targetTypeLabel() }}</strong>
                    </p>
                </div>

                <div class="mt-5">
                    <div class="flex items-end justify-between">
                        <span class="text-3xl font-bold tracking-tight text-slate-900">
                            {{ $goal->progress_percentage }}%
                        </span>
                        <span class="text-xs font-medium text-slate-500">
                            @if ($goal->target_type === \App\Models\Goal::TYPE_NUMERIC)
                                {{ $goal->formattedNumericValue($goal->current_value) }} / {{ $goal->formattedNumericValue($goal->target_value) }}
                            @else
                                {{ $goal->milestones->where('is_completed', true)->count() }} / {{ $goal->milestones->count() }} milestone
                            @endif
                        </span>
                    </div>

                    <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $goal->progress_percentage >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}"
                            style="width: {{ min(100, max(0, $goal->progress_percentage)) }}%"
                        ></div>
                    </div>
                </div>

                @if ($goal->target_type === \App\Models\Goal::TYPE_NUMERIC)
                    <form method="POST" action="{{ route('goals.progress.update', $goal) }}" class="mt-6 space-y-4 border-t border-slate-100 pt-5">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="current_value" class="mb-1.5 block text-xs font-semibold text-slate-700">
                                Perbarui Nilai Progres Aktual
                            </label>
                            <input
                                id="current_value"
                                name="current_value"
                                type="number"
                                step="0.01"
                                min="0"
                                value="{{ old('current_value', $goal->current_value) }}"
                                required
                                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('current_value') border-rose-300 @enderror"
                            >
                            @error('current_value')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-[11px] text-slate-500">
                                Target nilai: <strong>{{ $goal->formattedNumericValue($goal->target_value) }}</strong>. Progres dibatasi maksimal 100%.
                            </p>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                        >
                            <i data-lucide="trending-up" class="h-4 w-4"></i>
                            <span>Perbarui Progres</span>
                        </button>
                    </form>
                @else
                    <div class="mt-6 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs leading-relaxed text-slate-600">
                        Centang milestone di samping untuk memperbarui progres secara otomatis. Saat seluruh milestone selesai, status target akan otomatis berubah menjadi <strong>Completed</strong>.
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>

<x-layouts.app title="Daily Tasks" subtitle="Kelola aktivitas harian, checklist progres, dan keterkaitannya dengan target Anda">
    {{-- Top Action Bar --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900">Manajemen Aktivitas Harian</h2>
            <p class="mt-1 text-sm text-slate-500">
                Catat, centang, dan hubungkan aktivitas harian Anda dengan target dan milestone RITME.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('tasks.calendar') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50"
            >
                <i data-lucide="calendar-days" class="h-4 w-4 text-blue-600"></i>
                <span>Kalender Bulanan</span>
            </a>

            <a
                href="{{ route('tasks.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Tambah Aktivitas</span>
            </a>
        </div>
    </div>

    {{-- View Tabs --}}
    @php
        $tabs = [
            'today' => ['label' => "Today's Tasks", 'count' => $tabCounts['today']],
            'upcoming' => ['label' => 'Upcoming Tasks', 'count' => $tabCounts['upcoming']],
            'completed' => ['label' => 'Completed Tasks', 'count' => $tabCounts['completed']],
            'all' => ['label' => 'All Tasks', 'count' => $tabCounts['all']],
        ];
    @endphp
    <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-slate-200/80 pb-3">
        @foreach ($tabs as $tabKey => $tabInfo)
            @php
                $isActiveTab = $activeView === $tabKey && $filters['date'] === '';
            @endphp
            <a
                href="{{ route('tasks.index', ['view' => $tabKey]) }}"
                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition-colors {{ $isActiveTab ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 ring-1 ring-slate-200/80 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                <span>{{ $tabInfo['label'] }}</span>
                <span class="rounded-md px-1.5 py-0.5 text-xs {{ $isActiveTab ? 'bg-slate-800 text-slate-200' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tabInfo['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
        <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <input type="hidden" name="view" value="{{ $activeView }}">

            <div class="md:col-span-3">
                <label for="search" class="sr-only">Cari aktivitas</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i data-lucide="search" class="h-4 w-4"></i>
                    </span>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari nama aktivitas..."
                        class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-3 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                </div>
            </div>

            <div class="md:col-span-2">
                <label for="date" class="sr-only">Filter tanggal</label>
                <input
                    id="date"
                    name="date"
                    type="date"
                    value="{{ $filters['date'] }}"
                    aria-label="Filter tanggal"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div class="md:col-span-2">
                <label for="status" class="sr-only">Filter status</label>
                <select
                    id="status"
                    name="status"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="priority" class="sr-only">Filter prioritas</label>
                <select
                    id="priority"
                    name="priority"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Prioritas</option>
                    @foreach ($priorities as $priorityKey => $priorityLabel)
                        <option value="{{ $priorityKey }}" @selected($filters['priority'] === $priorityKey)>
                            {{ $priorityLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <div class="flex gap-2">
                    <select
                        id="goal_id"
                        name="goal_id"
                        aria-label="Filter target"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="">Semua Target</option>
                        @foreach ($goals as $goalOption)
                            <option value="{{ $goalOption->id }}" @selected((string) $filters['goal_id'] === (string) $goalOption->id)>
                                {{ $goalOption->title }}
                            </option>
                        @endforeach
                    </select>

                    <button
                        type="submit"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                    >
                        Filter
                    </button>
                </div>
            </div>
        </form>

        @if ($filters['date'] !== '' || $filters['status'] !== '' || $filters['priority'] !== '' || $filters['goal_id'] || $filters['search'] !== '')
            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span>Menampilkan {{ $tasks->total() }} aktivitas sesuai filter.</span>
                <a href="{{ route('tasks.index', ['view' => $activeView]) }}" class="font-semibold text-blue-600 hover:text-blue-700">
                    Reset Filter
                </a>
            </div>
        @endif
    </section>

    {{-- Task Checklist List --}}
    @if ($tasks->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="check-square" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900">Belum ada aktivitas pada tampilan ini</h3>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-500">
                Tambahkan aktivitas harian baru atau ubah tab dan filter untuk melihat jadwal aktivitas Anda lainnya.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('tasks.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Aktivitas</span>
                </a>
            </div>
        </section>
    @else
        <section class="space-y-3">
            @foreach ($tasks as $task)
                <article class="rounded-2xl border p-4 shadow-xs transition-all sm:p-5 {{ $task->isCompleted() ? 'border-emerald-200/80 bg-emerald-50/20' : 'border-slate-200/80 bg-white hover:border-slate-300' }}">
                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                        {{-- Left: Checkbox + Info --}}
                        <div class="flex min-w-0 items-start gap-3.5">
                            <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="mt-0.5 shrink-0">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="flex h-5 w-5 items-center justify-center rounded-md border transition-colors {{ $task->isCompleted() ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500' }}"
                                    title="{{ $task->isCompleted() ? 'Tandai belum selesai' : 'Tandai selesai' }}"
                                    aria-label="Toggle selesai {{ $task->title }}"
                                >
                                    <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold {{ $task->isCompleted() ? 'text-slate-500 line-through' : 'text-slate-900' }}">
                                        {{ $task->title }}
                                    </h3>

                                    <span class="inline-flex items-center gap-1 rounded-lg px-2 py-0.5 text-[11px] font-medium ring-1 {{ $task->priorityBadgeClasses() }}">
                                        <i data-lucide="flag" class="h-3 w-3"></i>
                                        <span>{{ $task->priorityLabel() }}</span>
                                    </span>

                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $task->statusBadgeClasses() }}">
                                        {{ $task->statusLabel() }}
                                    </span>
                                </div>

                                @if ($task->description)
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                                        {{ $task->description }}
                                    </p>
                                @endif

                                {{-- Metadata Row --}}
                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1.5">
                                        <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                                        <span>{{ $task->activity_date->translatedFormat('d M Y') }}</span>
                                    </span>

                                    @if ($task->formattedTimeRange())
                                        <span class="inline-flex items-center gap-1.5">
                                            <i data-lucide="clock" class="h-3.5 w-3.5 text-slate-400"></i>
                                            <span>{{ $task->formattedTimeRange() }}</span>
                                        </span>
                                    @endif

                                    @if ($task->deadline)
                                        <span class="inline-flex items-center gap-1.5 {{ $task->isOverdue() ? 'font-semibold text-rose-600' : '' }}">
                                            <i data-lucide="alert-circle" class="h-3.5 w-3.5 {{ $task->isOverdue() ? 'text-rose-500' : 'text-slate-400' }}"></i>
                                            <span>Deadline: {{ $task->deadline->translatedFormat('d M Y') }}</span>
                                        </span>
                                    @endif

                                    @if ($task->goal)
                                        <a
                                            href="{{ route('goals.show', $task->goal) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 ring-1 ring-blue-200/70 hover:bg-blue-100"
                                        >
                                            <i data-lucide="target" class="h-3 w-3"></i>
                                            <span>{{ $task->goal->title }}</span>
                                            @if ($task->milestone)
                                                <span class="text-blue-400">&middot;</span>
                                                <span class="truncate max-w-[140px]">{{ $task->milestone->title }}</span>
                                            @endif
                                        </a>
                                    @endif

                                    @if ($task->isCompleted() && $task->completed_at)
                                        <span class="inline-flex items-center gap-1 font-medium text-emerald-700">
                                            <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i>
                                            <span>Selesai {{ $task->completed_at->translatedFormat('d M Y, H:i') }}</span>
                                        </span>
                                    @endif
                                </div>

                                @if ($task->notes)
                                    <p class="mt-2 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">
                                        <strong class="font-semibold text-slate-700">Catatan:</strong> {{ $task->notes }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Right: Quick Status + Edit + Delete --}}
                        <div class="flex shrink-0 flex-wrap items-center gap-2 lg:flex-nowrap">
                            <form method="POST" action="{{ route('tasks.status.update', $task) }}">
                                @csrf
                                @method('PATCH')
                                <select
                                    name="status"
                                    aria-label="Ubah status {{ $task->title }}"
                                    onchange="this.form.submit()"
                                    class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                                >
                                    @foreach ($statuses as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}" @selected($task->status === $statusKey)>
                                            {{ $statusLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>

                            <a
                                href="{{ route('tasks.edit', $task) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                            >
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                <span>Edit</span>
                            </a>

                            <form
                                method="POST"
                                action="{{ route('tasks.destroy', $task) }}"
                                data-confirm-delete
                                data-confirm-title="Hapus aktivitas ini?"
                                data-confirm-text="Aktivitas '{{ $task->title }}' akan dihapus permanen dan progres target terkait akan disesuaikan."
                                data-confirm-button="Ya, Hapus"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 p-1.5 text-rose-600 transition-colors hover:bg-rose-100"
                                    title="Hapus aktivitas"
                                    aria-label="Hapus aktivitas"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($tasks->hasPages())
            <div class="mt-6">
                {{ $tasks->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>

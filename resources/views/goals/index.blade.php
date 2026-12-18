<x-layouts.app title="My Goals" subtitle="Kelola impian, target terukur, milestone, dan pantau progres Anda">
    {{-- Top Action Bar --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900">Daftar Target Saya</h2>
            <p class="mt-1 text-sm text-slate-500">
                Susun target pribadi secara terstruktur dan pantau pencapaiannya secara konsisten.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('goals.categories.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50"
            >
                <i data-lucide="tag" class="h-4 w-4 text-slate-500"></i>
                <span>Kategori Target</span>
            </a>

            <a
                href="{{ route('goals.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Tambah Target</span>
            </a>
        </div>
    </div>

    {{-- Summary Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Total Target"
            :value="(string) $summary['total']"
            icon="target"
            accent="navy"
            helper="Seluruh target terdaftar"
        />
        <x-stat-card
            label="Sedang Berjalan"
            :value="(string) $summary['in_progress']"
            icon="trending-up"
            accent="blue"
            helper="Status In Progress"
        />
        <x-stat-card
            label="Target Selesai"
            :value="(string) $summary['completed']"
            icon="check-circle-2"
            accent="emerald"
            helper="Status Completed"
        />
        <x-stat-card
            label="Rata-rata Progres"
            :value="$summary['avg_progress'].'%'"
            icon="activity"
            accent="amber"
            helper="Akumulasi seluruh target"
        />
    </section>

    {{-- Search, Filter & Sort Toolbar --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
        <form method="GET" action="{{ route('goals.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            {{-- Search --}}
            <div class="md:col-span-4">
                <label for="search" class="sr-only">Cari target</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i data-lucide="search" class="h-4 w-4"></i>
                    </span>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari nama target, deskripsi, catatan..."
                        class="block w-full rounded-xl border border-slate-200 bg-white py-2.5 pr-4 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                </div>
            </div>

            {{-- Category Filter --}}
            <div class="md:col-span-3">
                <label for="category" class="sr-only">Filter kategori</label>
                <select
                    id="category"
                    name="category"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category'] === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Status Filter --}}
            <div class="md:col-span-2">
                <label for="status" class="sr-only">Filter status</label>
                <select
                    id="status"
                    name="status"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Deadline Sort --}}
            <div class="md:col-span-3">
                <div class="flex gap-2">
                    <select
                        id="sort"
                        name="sort"
                        aria-label="Urutkan berdasarkan deadline"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        <option value="deadline_asc" @selected($filters['sort'] === 'deadline_asc')>Deadline Terdekat</option>
                        <option value="deadline_desc" @selected($filters['sort'] === 'deadline_desc')>Deadline Terjauh</option>
                        <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru Dibuat</option>
                    </select>

                    <button
                        type="submit"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                    >
                        Terapkan
                    </button>
                </div>
            </div>
        </form>

        @if ($filters['search'] !== '' || $filters['category'] || $filters['status'] !== '' || $filters['sort'] !== 'deadline_asc')
            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span>Menampilkan hasil filter ({{ $goals->total() }} target ditemukan).</span>
                <a href="{{ route('goals.index') }}" class="font-semibold text-blue-600 hover:text-blue-700">
                    Reset Filter
                </a>
            </div>
        @endif
    </section>

    {{-- Goals Grid --}}
    @if ($goals->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="target" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900">
                @if ($summary['total'] === 0)
                    Belum ada target yang dibuat
                @else
                    Tidak ada target yang sesuai filter
                @endif
            </h3>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-500">
                @if ($summary['total'] === 0)
                    Mulai tambahkan target pertama Anda, lengkapi dengan milestone atau nilai numerik, dan pantau progresnya di sini.
                @else
                    Coba ubah kata kunci pencarian atau reset filter kategori dan status Anda.
                @endif
            </p>
            <div class="mt-6 flex items-center justify-center gap-3">
                @if ($summary['total'] > 0)
                    <a
                        href="{{ route('goals.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Reset Filter
                    </a>
                @endif
                <a
                    href="{{ route('goals.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Target</span>
                </a>
            </div>
        </section>
    @else
        <section class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($goals as $goal)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:border-slate-300 hover:shadow-sm">
                    <div>
                        {{-- Category & Priority Row --}}
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if ($goal->category)
                                <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-medium ring-1 {{ $goal->category->badgeClasses() }}">
                                    {{ $goal->category->name }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200/80">
                                    Tanpa Kategori
                                </span>
                            @endif

                            <span class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-medium ring-1 {{ $goal->priorityBadgeClasses() }}">
                                <i data-lucide="flag" class="h-3 w-3"></i>
                                <span>{{ $goal->priorityLabel() }}</span>
                            </span>
                        </div>

                        {{-- Title & Description --}}
                        <div class="mt-4">
                            <a href="{{ route('goals.show', $goal) }}" class="group block">
                                <h3 class="line-clamp-2 text-base font-bold tracking-tight text-slate-900 transition-colors group-hover:text-blue-600">
                                    {{ $goal->title }}
                                </h3>
                            </a>
                            @if ($goal->description)
                                <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-500">
                                    {{ $goal->description }}
                                </p>
                            @endif
                        </div>

                        {{-- Status & Deadline --}}
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-semibold ring-1 {{ $goal->statusBadgeClasses() }}">
                                {{ $goal->statusLabel() }}
                            </span>

                            <span class="inline-flex items-center gap-1.5 {{ $goal->isOverdue() ? 'font-semibold text-rose-600' : 'text-slate-500' }}">
                                <i data-lucide="calendar" class="h-3.5 w-3.5"></i>
                                @if ($goal->deadline)
                                    <span>{{ $goal->deadline->translatedFormat('d M Y') }}</span>
                                @else
                                    <span>Tanpa deadline</span>
                                @endif
                            </span>
                        </div>

                        {{-- Progress Bar --}}
                        <div class="mt-5">
                            <div class="mb-1.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-600">
                                    @if ($goal->target_type === \App\Models\Goal::TYPE_NUMERIC)
                                        {{ $goal->formattedNumericValue($goal->current_value) }} / {{ $goal->formattedNumericValue($goal->target_value) }}
                                    @else
                                        {{ $goal->completed_milestones_count }}/{{ $goal->milestones_count }} Milestone
                                    @endif
                                </span>
                                <span class="font-bold text-slate-900">{{ $goal->progress_percentage }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $goal->progress_percentage >= 100 ? 'bg-emerald-500' : 'bg-blue-600' }}"
                                    style="width: {{ min(100, max(0, $goal->progress_percentage)) }}%"
                                ></div>
                            </div>
                        </div>
                    </div>

                    {{-- Card Actions --}}
                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-4">
                        <a
                            href="{{ route('goals.show', $goal) }}"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-slate-800"
                        >
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                            <span>Detail</span>
                        </a>

                        <a
                            href="{{ route('goals.edit', $goal) }}"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            <span>Edit</span>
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
                                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 p-2 text-rose-600 transition-colors hover:bg-rose-100"
                                title="Hapus target"
                                aria-label="Hapus target"
                            >
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($goals->hasPages())
            <div class="mt-6">
                {{ $goals->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>

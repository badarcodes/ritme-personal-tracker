<x-layouts.app title="Kategori Target" subtitle="Kelola kategori untuk mengelompokkan target pribadi Anda">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <a
            href="{{ route('goals.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke My Goals</span>
        </a>
    </div>

    <div
        x-data="{
            editingCategory: null,
            openEdit(category) {
                this.editingCategory = category;
                $dispatch('open-modal', 'edit-category-modal');
            }
        }"
        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
    >
        {{-- Left: Create Category Form --}}
        <section class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Kategori Baru</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Buat kategori tambahan sesuai kebutuhan rencana hidup Anda.
                </p>
            </div>

            <form method="POST" action="{{ route('goals.categories.store') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Nama Kategori <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        placeholder="Contoh: Spiritual atau Investasi"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('name') border-rose-300 @enderror"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="color" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Warna Label
                    </label>
                    <select
                        id="color"
                        name="color"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >
                        @foreach ($colors as $colorKey => $colorLabel)
                            <option value="{{ $colorKey }}" @selected(old('color', 'blue') === $colorKey)>
                                {{ $colorLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Kategori</span>
                </button>
            </form>
        </section>

        {{-- Right: Category List --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Kategori Target</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Total {{ $categories->count() }} kategori tersedia untuk akun Anda.
                    </p>
                </div>
            </div>

            <div class="mt-5 divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <div class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center rounded-lg px-3 py-1 text-xs font-semibold ring-1 {{ $category->badgeClasses() }}">
                                {{ $category->name }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $category->goals_count }} target
                            </span>
                            @if ($category->is_default)
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                                    Bawaan
                                </span>
                            @endif
                        </div>

                        @php
                            $categoryPayload = [
                                'id' => $category->id,
                                'action' => route('goals.categories.update', $category),
                                'name' => $category->name,
                                'color' => $category->color,
                            ];
                        @endphp
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="openEdit({{ \Illuminate\Support\Js::from($categoryPayload) }})"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                            >
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                <span>Edit</span>
                            </button>

                            <form
                                method="POST"
                                action="{{ route('goals.categories.destroy', $category) }}"
                                data-confirm-delete
                                data-confirm-title="Hapus kategori '{{ $category->name }}'?"
                                data-confirm-text="Target yang menggunakan kategori ini tetap tersimpan dengan status Tanpa Kategori."
                                data-confirm-button="Ya, Hapus Kategori"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-1.5 text-xs font-semibold text-rose-600 transition-colors hover:bg-rose-100"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada kategori target.</p>
                @endforelse
            </div>
        </section>

        {{-- Edit Category Modal --}}
        <x-modal name="edit-category-modal" title="Edit Kategori Target" maxWidth="sm">
            <template x-if="editingCategory">
                <form method="POST" :action="editingCategory.action" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama Kategori</label>
                        <input
                            name="name"
                            type="text"
                            x-model="editingCategory.name"
                            required
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna Label</label>
                        <select
                            name="color"
                            x-model="editingCategory.color"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                            @foreach ($colors as $colorKey => $colorLabel)
                                <option value="{{ $colorKey }}">{{ $colorLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            @click="$dispatch('close-modal', 'edit-category-modal')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </template>
        </x-modal>
    </div>
</x-layouts.app>

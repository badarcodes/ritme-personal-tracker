<x-layouts.app title="Edit Target" subtitle="Perbarui rincian, jadwal, atau kriteria target Anda">
    <div class="mb-5 flex items-center justify-between">
        <a
            href="{{ route('goals.show', $goal) }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            <span>Kembali ke Detail Target</span>
        </a>
    </div>

    <div class="mx-auto max-w-3xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-lg font-bold tracking-tight text-slate-900">Edit Target</h2>
            <p class="mt-1 text-xs text-slate-500">
                Perubahan pada jenis target atau nilai target akan otomatis menyesuaikan perhitungan progres.
            </p>
        </div>

        <form method="POST" action="{{ route('goals.update', $goal) }}" class="mt-6">
            @csrf
            @method('PUT')

            @include('goals._form', ['goal' => $goal])

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a
                    href="{{ route('goals.show', $goal) }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <i data-lucide="save" class="h-4 w-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>

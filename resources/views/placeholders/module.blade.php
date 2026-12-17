<x-layouts.app :title="$module['title']" :subtitle="$module['pillar']">
    <div class="rounded-2xl border border-slate-200/80 bg-white p-8 shadow-xs sm:p-12">
        <div class="mx-auto flex max-w-lg flex-col items-center text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="{{ $module['icon'] }}" class="h-7 w-7"></i>
            </div>

            <span class="mt-5 inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                Navigasi Placeholder &middot; {{ $module['pillar'] }}
            </span>

            <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                Modul {{ $module['title'] }}
            </h2>

            <p class="mt-2.5 text-sm leading-relaxed text-slate-500">
                {{ $module['description'] }}
            </p>

            <p class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                Halaman ini disiapkan sebagai struktur navigasi awal. Fungsionalitas penuh akan dikembangkan pada tahap berikutnya.
            </p>

            <a
                href="{{ route('dashboard') }}"
                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>
    </div>
</x-layouts.app>

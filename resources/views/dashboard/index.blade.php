<x-layouts.app title="Dashboard" subtitle="Ringkasan ruang kerja produktivitas pribadi Anda">
    {{-- Welcome Banner --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                    <span>RITME Workspace</span>
                </div>
                <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    Halo, {{ $user->name }}
                </h2>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Fondasi aplikasi RITME siap digunakan. Panel di bawah ini merupakan ringkasan awal yang akan terhubung dengan modul Goals, Tasks, Habits, dan Journal pada tahap pengembangan berikutnya.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'ritme-overview')"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                >
                    <i data-lucide="info" class="h-4 w-4 text-blue-600"></i>
                    <span>Tentang RITME</span>
                </button>
                <a
                    href="{{ route('settings.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <i data-lucide="settings" class="h-4 w-4"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Placeholder Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Active Goals"
            value="—"
            icon="target"
            accent="blue"
            helper="Belum ada target aktif"
            badge="Placeholder"
        />

        <x-stat-card
            label="Daily Tasks"
            value="—"
            icon="check-square"
            accent="navy"
            helper="Ringkasan tugas hari ini"
            badge="Placeholder"
        />

        <x-stat-card
            label="Habit Consistency"
            value="—"
            icon="flame"
            accent="emerald"
            helper="Pelacakan kebiasaan harian"
            badge="Placeholder"
        />

        <x-stat-card
            label="Journal Entries"
            value="—"
            icon="book-open"
            accent="amber"
            helper="Catatan refleksi & evaluasi"
            badge="Placeholder"
        />
    </section>

    {{-- Placeholder Content Grid --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Main Overview Placeholder --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Fokus & Progres Terkini</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Area utama untuk memantau rencana harian dan target prioritas.</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                    Tahap Fondasi
                </span>
            </div>

            <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-12 text-center mt-5">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-blue-600 shadow-xs ring-1 ring-slate-200/80">
                    <i data-lucide="layout-grid" class="h-6 w-6"></i>
                </div>
                <h4 class="mt-4 text-sm font-semibold text-slate-900">Ruang Konten Dashboard Siap Dikembangkan</h4>
                <p class="mt-1.5 max-w-md text-xs leading-relaxed text-slate-500">
                    Widget progres target, daftar tugas prioritas harian, dan ringkasan evaluasi mingguan akan ditampilkan di area ini setelah modul terkait diaktifkan.
                </p>
            </div>
        </div>

        {{-- Profile & Roadmap Summary Card --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-base font-semibold text-slate-900">Ringkasan Akun</h3>
                <p class="mt-0.5 text-xs text-slate-500">Informasi dasar pengguna yang sedang aktif.</p>
            </div>

            <div class="mt-5 flex items-center gap-3.5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white">
                    {{ $user->initials() }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-xs">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Zona Waktu</dt>
                    <dd class="font-medium text-slate-800">{{ $user->timezone ?? 'Asia/Jakarta' }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Notifikasi Email</dt>
                    <dd class="font-medium text-slate-800">{{ $user->email_notifications ? 'Aktif' : 'Nonaktif' }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Ringkasan Mingguan</dt>
                    <dd class="font-medium text-slate-800">{{ $user->weekly_summary ? 'Aktif' : 'Nonaktif' }}</dd>
                </div>
            </dl>

            <a
                href="{{ route('settings.index') }}"
                class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100"
            >
                <i data-lucide="user-cog" class="h-4 w-4 text-slate-500"></i>
                <span>Kelola Profil & Pengaturan</span>
            </a>
        </div>
    </section>

    {{-- Reusable Modal Example: RITME Pillars Overview --}}
    <x-modal name="ritme-overview" title="Pilar Produktivitas RITME" maxWidth="md">
        <div class="space-y-3 text-sm text-slate-600">
            <p class="leading-relaxed">
                <strong class="font-semibold text-slate-900">RITME</strong> dibangun sebagai sistem pelacakan produktivitas pribadi berbasis lima pilar utama:
            </p>
            <ul class="space-y-2 text-xs leading-relaxed">
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Rencana:</strong> Menata prioritas harian agar terarah.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Impian:</strong> Merumuskan visi jangka panjang yang bermakna.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Target:</strong> Memecah impian menjadi sasaran yang terukur.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Monitoring:</strong> Menjaga konsistensi kebiasaan dan eksekusi.</span></li>
                <li class="flex items-start gap-2.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-blue-600"></span><span><strong class="text-slate-800">Evaluasi:</strong> Merefleksikan progres secara berkala.</span></li>
            </ul>
        </div>

        <x-slot:footer>
            <button
                type="button"
                @click="$dispatch('close-modal', 'ritme-overview')"
                class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
            >
                Mengerti
            </button>
        </x-slot:footer>
    </x-modal>
</x-layouts.app>

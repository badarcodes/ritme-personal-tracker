<x-layouts.app title="Notifikasi & Pengingat" subtitle="Pantau pengingat deadline target, aktivitas tertunda, jadwal habit, dan evaluasi bulanan">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-slate-900">Pusat Notifikasi</h2>
            <p class="mt-1 text-sm text-slate-500">
                Pengingat terjadwal otomatis tanpa duplikasi berlebihan. Saat ini terdapat <strong>{{ $unreadCount }}</strong> notifikasi belum dibaca.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('notifications.refresh') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50"
                >
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5 text-blue-600"></i>
                    <span>Periksa Pengingat</span>
                </button>
            </form>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                    >
                        <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if ($notifications->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                <i data-lucide="bell" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 text-base font-semibold text-slate-900">Belum ada notifikasi</h3>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-slate-500">
                Pengingat otomatis akan muncul di sini saat ada deadline target mendekat, aktivitas belum selesai, jadwal habit, atau waktu evaluasi bulanan.
            </p>
        </section>
    @else
        <section class="space-y-3">
            @foreach ($notifications as $item)
                <article class="flex flex-col justify-between gap-4 rounded-2xl border p-4 shadow-xs transition-colors sm:flex-row sm:items-start sm:p-5 {{ $item->isUnread() ? 'border-blue-200 bg-blue-50/30' : 'border-slate-200/80 bg-white' }}">
                    <div class="flex min-w-0 items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $item->badgeClasses() }}">
                            <i data-lucide="{{ $item->iconName() }}" class="h-5 w-5"></i>
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">{{ $item->title }}</h3>
                                @if ($item->isUnread())
                                    <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-semibold text-white">Baru</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item->message }}</p>
                            <p class="mt-2 text-[11px] text-slate-400">{{ $item->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <form method="POST" action="{{ route('notifications.read', $item) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                {{ $item->action_url ? 'Buka' : 'Tandai Dibaca' }}
                            </button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('notifications.destroy', $item) }}"
                            data-confirm-delete
                            data-confirm-title="Hapus notifikasi ini?"
                            data-confirm-text="Notifikasi ini akan dihapus dari daftar Anda."
                            data-confirm-button="Ya, Hapus"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-xl border border-rose-200 bg-rose-50/70 p-1.5 text-rose-600 hover:bg-rose-100"
                                aria-label="Hapus notifikasi"
                            >
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($notifications->hasPages())
            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>

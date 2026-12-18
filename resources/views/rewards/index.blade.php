<x-layouts.app title="Rewards" subtitle="Sistem penghargaan pribadi untuk menjaga motivasi dan apresiasi diri">
    {{-- Point Summary Stat Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Saldo Poin Saat Ini" :value="number_format($balance, 0, ',', '.').' pts'" icon="coins" accent="blue" helper="Siap ditukarkan dengan hadiah pribadi" />
        <x-stat-card label="Total Poin Diperoleh" :value="number_format($totalEarned, 0, ',', '.').' pts'" icon="trending-up" accent="emerald" helper="Dari aktivitas, habit, dan target selesai" />
        <x-stat-card label="Total Poin Ditukar" :value="number_format($totalRedeemed, 0, ',', '.').' pts'" icon="gift" accent="amber" helper="Apresiasi diri yang telah dinikmati" />
    </section>

    {{-- Transparent Earning Rules Banner --}}
    <section class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <span class="font-bold text-slate-900">Aturan Perolehan Poin Otomatis (Server-Verified):</span>
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-lg bg-blue-50 px-2.5 py-1 font-semibold text-blue-700">+{{ $pointRules['task'] }} pts / Daily Task</span>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">+{{ $pointRules['habit'] }} pts / Habit Harian</span>
                <span class="rounded-lg bg-amber-50 px-2.5 py-1 font-semibold text-amber-700">+{{ $pointRules['goal'] }} pts / Goal Selesai</span>
            </div>
        </div>
    </section>

    <div
        x-data="{
            editingReward: null,
            openEdit(reward) {
                this.editingReward = reward;
                $dispatch('open-modal', 'edit-reward-modal');
            }
        }"
        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
    >
        {{-- Left: Create Reward Form --}}
        <section class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Hadiah Pribadi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Buat daftar apresiasi yang memotivasi Anda.</p>
            </div>

            <form method="POST" action="{{ route('rewards.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Hadiah <span class="text-rose-500">*</span></label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        required
                        value="{{ old('title') }}"
                        placeholder="Contoh: Ngopi santai di kafe favorit"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('title') border-rose-300 @enderror"
                    >
                    @error('title')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="points_cost" class="mb-1.5 block text-sm font-medium text-slate-700">Poin Dibutuhkan <span class="text-rose-500">*</span></label>
                    <input
                        id="points_cost"
                        name="points_cost"
                        type="number"
                        min="1"
                        required
                        value="{{ old('points_cost', 50) }}"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('points_cost') border-rose-300 @enderror"
                    >
                    @error('points_cost')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Deskripsi (Opsional)</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="2"
                        placeholder="Detail hadiah atau syarat pribadi..."
                        class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                    >{{ old('description') }}</textarea>
                </div>

                <input type="hidden" name="is_active" value="1">

                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Hadiah</span>
                </button>
            </form>
        </section>

        {{-- Right: Rewards Catalog & Point History --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Rewards List --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Daftar Hadiah Saya</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Tukarkan poin yang telah Anda kumpulkan dengan hadiah pilihan Anda.</p>
                </div>

                @if ($rewards->isEmpty())
                    <p class="py-10 text-center text-sm text-slate-500">Belum ada daftar hadiah. Tambahkan hadiah pertama Anda di samping.</p>
                @else
                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($rewards as $reward)
                            @php
                                $canRedeem = $reward->is_active && $balance >= $reward->points_cost;
                                $rewardPayload = [
                                    'action' => route('rewards.update', $reward),
                                    'title' => $reward->title,
                                    'description' => $reward->description ?? '',
                                    'points_cost' => $reward->points_cost,
                                    'is_active' => $reward->is_active,
                                ];
                            @endphp
                            <article class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/40 p-4">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="text-sm font-bold text-slate-900">{{ $reward->title }}</h3>
                                        <span class="shrink-0 rounded-lg bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">
                                            {{ number_format($reward->points_cost, 0, ',', '.') }} pts
                                        </span>
                                    </div>
                                    @if ($reward->description)
                                        <p class="mt-1.5 text-xs text-slate-500">{{ $reward->description }}</p>
                                    @endif
                                    <p class="mt-2 text-[11px] text-slate-400">
                                        Ditukarkan {{ $reward->transactions_count }} kali &middot; {{ $reward->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </p>
                                </div>

                                <div class="mt-4 flex items-center gap-2 border-t border-slate-200/70 pt-3">
                                    <form method="POST" action="{{ route('rewards.redeem', $reward) }}" class="flex-1">
                                        @csrf
                                        <button
                                            type="submit"
                                            @disabled(! $canRedeem)
                                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold transition-colors {{ $canRedeem ? 'bg-slate-900 text-white hover:bg-slate-800' : 'cursor-not-allowed bg-slate-200 text-slate-400' }}"
                                        >
                                            <i data-lucide="gift" class="h-3.5 w-3.5"></i>
                                            <span>{{ $canRedeem ? 'Tukar Poin' : 'Poin Belum Cukup' }}</span>
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        @click="openEdit({{ \Illuminate\Support\Js::from($rewardPayload) }})"
                                        class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50"
                                        aria-label="Edit hadiah"
                                    >
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('rewards.destroy', $reward) }}"
                                        data-confirm-delete
                                        data-confirm-title="Hapus hadiah ini?"
                                        data-confirm-text="Hadiah '{{ $reward->title }}' akan dihapus. Riwayat transaksi poin tetap tersimpan."
                                        data-confirm-button="Ya, Hapus"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-xl border border-rose-200 bg-rose-50/70 p-2 text-rose-600 hover:bg-rose-100"
                                            aria-label="Hapus hadiah"
                                        >
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Point Transactions Ledger --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Perolehan & Penggunaan Poin</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Seluruh transaksi poin tercatat permanen di server.</p>
                </div>

                @if ($transactions->isEmpty())
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada transaksi poin. Selesaikan aktivitas, habit, atau target untuk mulai mengumpulkan poin.</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($transactions as $tx)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $tx->description }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $tx->created_at->translatedFormat('d M Y, H:i') }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-bold {{ $tx->points >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $tx->points >= 0 ? '+'.$tx->points : $tx->points }} pts
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    @if ($transactions->hasPages())
                        <div class="mt-4">
                            {{ $transactions->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>

        {{-- Edit Reward Modal --}}
        <x-modal name="edit-reward-modal" title="Edit Hadiah" maxWidth="sm">
            <template x-if="editingReward">
                <form method="POST" :action="editingReward.action" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Nama Hadiah</label>
                        <input name="title" type="text" x-model="editingReward.title" required class="block w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Poin Dibutuhkan</label>
                        <input name="points_cost" type="number" min="1" x-model="editingReward.points_cost" required class="block w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Deskripsi</label>
                        <textarea name="description" rows="2" x-model="editingReward.description" class="block w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="editingReward.is_active" class="h-4 w-4 rounded border-slate-300 text-blue-600">
                        <span>Hadiah aktif</span>
                    </label>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="$dispatch('close-modal', 'edit-reward-modal')" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
                    </div>
                </form>
            </template>
        </x-modal>
    </div>
</x-layouts.app>

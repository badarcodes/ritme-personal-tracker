<x-layouts.app title="Settings" subtitle="Kelola profil pengguna, preferensi dasar, dan keamanan akun">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Profile & Basic Settings --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">Profil Pengguna & Pengaturan Dasar</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Perbarui identitas akun, bio singkat, zona waktu, serta preferensi notifikasi Anda.
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" class="mt-6 space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Nama Lengkap
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user->name) }}"
                                required
                                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('name') border-rose-300 @enderror"
                            >
                            @error('name')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Alamat Email
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('email') border-rose-300 @enderror"
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="bio" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Bio Singkat
                        </label>
                        <textarea
                            id="bio"
                            name="bio"
                            rows="3"
                            placeholder="Tuliskan fokus atau motto pengembangan diri Anda..."
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('bio') border-rose-300 @enderror"
                        >{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="timezone" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Zona Waktu
                        </label>
                        <select
                            id="timezone"
                            name="timezone"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('timezone') border-rose-300 @enderror"
                        >
                            @foreach ($timezones as $tzValue => $tzLabel)
                                <option value="{{ $tzValue }}" @selected(old('timezone', $user->timezone) === $tzValue)>
                                    {{ $tzLabel }}
                                </option>
                            @endforeach
                        </select>
                        @error('timezone')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Preferensi Dasar</p>

                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="checkbox"
                                name="email_notifications"
                                value="1"
                                @checked(old('email_notifications', $user->email_notifications))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Notifikasi Email</span>
                                <span class="block text-xs text-slate-500">Terima pengingat penting terkait target dan aktivitas akun.</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="checkbox"
                                name="weekly_summary"
                                value="1"
                                @checked(old('weekly_summary', $user->weekly_summary))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Ringkasan Evaluasi Mingguan</span>
                                <span class="block text-xs text-slate-500">Siapkan rangkuman progres mingguan untuk refleksi rutin.</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                        >
                            <i data-lucide="save" class="h-4 w-4"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Right Column: Security / Change Password --}}
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">Keamanan Kata Sandi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Gunakan kata sandi yang kuat untuk melindungi akun Anda.
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.password.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Kata Sandi Saat Ini
                        </label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('current_password') border-rose-300 @enderror"
                        >
                        @error('current_password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Kata Sandi Baru
                        </label>
                        <input
                            id="new_password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none @error('password') border-rose-300 @enderror"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Konfirmasi Kata Sandi Baru
                        </label>
                        <input
                            id="new_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                    >
                        <i data-lucide="key-round" class="h-4 w-4"></i>
                        <span>Perbarui Kata Sandi</span>
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>

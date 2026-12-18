<x-layouts.app title="Settings" subtitle="Kelola profil pengguna, foto profil, preferensi tema, notifikasi, zona waktu, dan keamanan akun">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column: Profile, Avatar, Theme & Notifications --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">Profil Pengguna & Pengaturan Dasar</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Perbarui identitas akun, foto profil, tema tampilan, zona waktu, serta preferensi notifikasi Anda.
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Avatar Upload --}}
                    <div class="flex flex-col items-start gap-4 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 sm:flex-row sm:items-center">
                        @if ($user->avatar_path)
                            <img
                                src="{{ route('settings.avatar') }}"
                                alt="Foto profil {{ $user->name }}"
                                class="h-16 w-16 shrink-0 rounded-2xl object-cover ring-2 ring-white shadow-xs"
                            >
                        @else
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-lg font-bold text-white">
                                {{ $user->initials() }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <label for="avatar" class="block text-sm font-medium text-slate-800">Foto Profil</label>
                            <input
                                id="avatar"
                                name="avatar"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800"
                            >
                            <p class="mt-1 text-[11px] text-slate-500">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                            @error('avatar')
                                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror

                            @if ($user->avatar_path)
                                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-600">
                                    <input type="checkbox" name="remove_avatar" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600">
                                    <span>Hapus foto profil saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Lengkap</label>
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
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat Email</label>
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
                        <label for="bio" class="mb-1.5 block text-sm font-medium text-slate-700">Bio Singkat</label>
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

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="timezone" class="mb-1.5 block text-sm font-medium text-slate-700">Zona Waktu</label>
                            <select
                                id="timezone"
                                name="timezone"
                                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            >
                                @foreach ($timezones as $tzValue => $tzLabel)
                                    <option value="{{ $tzValue }}" @selected(old('timezone', $user->timezone) === $tzValue)>
                                        {{ $tzLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="theme_preference" class="mb-1.5 block text-sm font-medium text-slate-700">Preferensi Tema</label>
                            <select
                                id="theme_preference"
                                name="theme_preference"
                                class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            >
                                @foreach ($themes as $themeKey => $themeLabel)
                                    <option value="{{ $themeKey }}" @selected(old('theme_preference', $user->theme_preference ?? 'light') === $themeKey)>
                                        {{ $themeLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                        <p class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Pengaturan Notifikasi & Pengingat</p>

                        <label class="flex cursor-pointer items-start gap-3">
                            <input
                                type="checkbox"
                                name="in_app_reminders"
                                value="1"
                                @checked(old('in_app_reminders', $user->in_app_reminders ?? true))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Pengingat Dalam Aplikasi</span>
                                <span class="block text-xs text-slate-500">Aktifkan pengingat terjadwal untuk deadline target, aktivitas, habit, dan evaluasi bulanan.</span>
                            </span>
                        </label>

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
            <section
                x-data="{ showPasswordForm: {{ $errors->hasAny(['current_password', 'password']) ? 'true' : 'false' }} }"
                class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs"
            >
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">Keamanan Kata Sandi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Gunakan kata sandi yang kuat untuk melindungi akun Anda.
                    </p>
                </div>

                {{-- Toggle Trigger (Shown by Default) --}}
                <div x-show="!showPasswordForm" class="mt-5 space-y-4">
                    <p class="text-xs leading-relaxed text-slate-500">
                        Untuk menjaga keamanan akun, Anda dapat mengganti kata sandi secara berkala. Klik tombol di bawah ini untuk membuka formulir ganti kata sandi.
                    </p>

                    <button
                        type="button"
                        @click="showPasswordForm = true"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-100"
                    >
                        <i data-lucide="key-round" class="h-4 w-4 text-blue-600"></i>
                        <span>Ubah Kata Sandi</span>
                    </button>
                </div>

                {{-- Change Password Form (Shown on Demand) --}}
                <form
                    x-show="showPasswordForm"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    method="POST"
                    action="{{ route('settings.password.update') }}"
                    class="mt-5 space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi Saat Ini</label>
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
                        <label for="new_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi Baru</label>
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
                        <label for="new_password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="new_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="showPasswordForm = false"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-slate-800"
                        >
                            <i data-lucide="key-round" class="h-4 w-4"></i>
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>

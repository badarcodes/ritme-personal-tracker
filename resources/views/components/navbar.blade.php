@props([
    'title' => 'Dashboard',
    'subtitle' => null,
])

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->ritmeNotifications()->whereNull('read_at')->count() : 0;
    $recentNotifications = $user
        ? $user->ritmeNotifications()->latest('created_at')->latest('id')->limit(5)->get()
        : collect();
@endphp

<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8 print:hidden">
    {{-- Left: Mobile Menu Button + Page Title --}}
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            @click="sidebarOpen = true"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 lg:hidden"
            aria-label="Buka menu navigasi"
        >
            <i data-lucide="menu" class="h-5 w-5"></i>
        </button>

        <div class="min-w-0">
            <h1 class="truncate text-base font-semibold tracking-tight text-slate-900 sm:text-lg">
                {{ $title }}
            </h1>
            @if ($subtitle)
                <p class="hidden truncate text-xs text-slate-500 sm:block">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    </div>

    {{-- Right: Date Pill + Notification Bell + User Dropdown --}}
    <div class="flex items-center gap-2 sm:gap-3">
        <div class="hidden items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 md:flex">
            <i data-lucide="calendar" class="h-3.5 w-3.5 text-blue-600"></i>
            <span>{{ now()->translatedFormat('d M Y') }}</span>
        </div>

        {{-- In-App Notifications Dropdown --}}
        <div x-data="{ notifOpen: false }" class="relative">
            <button
                type="button"
                @click="notifOpen = !notifOpen"
                @keydown.escape.window="notifOpen = false"
                class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900"
                aria-label="Notifikasi"
            >
                <i data-lucide="bell" class="h-[18px] w-[18px]"></i>
                @if ($unreadCount > 0)
                    <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-blue-600 px-1 text-[10px] font-bold text-white">
                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                    </span>
                @endif
            </button>

            <div
                x-show="notifOpen"
                x-cloak
                @click.outside="notifOpen = false"
                class="absolute right-0 mt-2 w-80 origin-top-right rounded-2xl border border-slate-200/90 bg-white p-2 shadow-lg shadow-slate-900/5"
            >
                <div class="flex items-center justify-between border-b border-slate-100 px-3 py-2">
                    <span class="text-xs font-bold text-slate-900">Notifikasi ({{ $unreadCount }})</span>
                    <a href="{{ route('notifications.index') }}" class="text-[11px] font-semibold text-blue-600 hover:text-blue-700">
                        Lihat Semua
                    </a>
                </div>

                @if ($recentNotifications->isEmpty())
                    <p class="px-3 py-6 text-center text-xs text-slate-500">Belum ada notifikasi.</p>
                @else
                    <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                        @foreach ($recentNotifications as $notif)
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="flex w-full items-start gap-2.5 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-slate-50 {{ $notif->isUnread() ? 'bg-blue-50/40' : '' }}"
                                >
                                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $notif->badgeClasses() }}">
                                        <i data-lucide="{{ $notif->iconName() }}" class="h-3.5 w-3.5"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-xs font-semibold text-slate-800">{{ $notif->title }}</span>
                                        <span class="mt-0.5 line-clamp-2 block text-[11px] text-slate-500">{{ $notif->message }}</span>
                                    </span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- User Profile Dropdown --}}
        <div x-data="{ open: false }" class="relative">
            <button
                type="button"
                @click="open = !open"
                @keydown.escape.window="open = false"
                class="flex items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white py-1.5 pr-3 pl-1.5 text-left transition-colors hover:border-slate-300 hover:bg-slate-50"
            >
                @if ($user?->avatar_path)
                    <img
                        src="{{ route('settings.avatar') }}"
                        alt="{{ $user->name }}"
                        class="h-8 w-8 rounded-lg object-cover"
                    >
                @else
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-xs font-semibold text-white">
                        {{ $user?->initials() ?? 'U' }}
                    </span>
                @endif
                <span class="hidden max-w-[140px] sm:block">
                    <span class="block truncate text-xs font-semibold text-slate-800">{{ $user?->name }}</span>
                    <span class="block truncate text-[11px] text-slate-500">{{ $user?->email }}</span>
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
            </button>

            <div
                x-show="open"
                x-cloak
                @click.outside="open = false"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-slate-200/90 bg-white p-1.5 shadow-lg shadow-slate-900/5"
            >
                <div class="border-b border-slate-100 px-3 py-2.5 sm:hidden">
                    <p class="truncate text-xs font-semibold text-slate-900">{{ $user?->name }}</p>
                    <p class="truncate text-[11px] text-slate-500">{{ $user?->email }}</p>
                </div>

                <a
                    href="{{ route('rewards.index') }}"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900"
                >
                    <i data-lucide="gift" class="h-4 w-4 text-slate-400"></i>
                    <span>Rewards & Poin</span>
                </a>

                <a
                    href="{{ route('settings.index') }}"
                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900"
                >
                    <i data-lucide="user-cog" class="h-4 w-4 text-slate-400"></i>
                    <span>Profil & Pengaturan</span>
                </a>

                <button
                    type="button"
                    @click="open = false; $dispatch('open-modal', 'logout-confirm')"
                    class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-rose-600 transition-colors hover:bg-rose-50"
                >
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    <span>Keluar</span>
                </button>
            </div>
        </div>
    </div>
</header>

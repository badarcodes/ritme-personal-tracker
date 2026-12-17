@props([
    'title' => 'Dashboard',
    'subtitle' => null,
])

@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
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

    {{-- Right: Date Pill + User Dropdown --}}
    <div class="flex items-center gap-2 sm:gap-3">
        <div class="hidden items-center gap-2 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 md:flex">
            <i data-lucide="calendar" class="h-3.5 w-3.5 text-blue-600"></i>
            <span>{{ now()->translatedFormat('d M Y') }}</span>
        </div>

        <div x-data="{ open: false }" class="relative">
            <button
                type="button"
                @click="open = !open"
                @keydown.escape.window="open = false"
                class="flex items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white py-1.5 pr-3 pl-1.5 text-left transition-colors hover:border-slate-300 hover:bg-slate-50"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-xs font-semibold text-white">
                    {{ $user?->initials() ?? 'U' }}
                </span>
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

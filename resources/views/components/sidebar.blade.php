@props(['currentRoute' => request()->route()?->getName()])

@php
    $primaryMenus = [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => 'layout-dashboard',
            'placeholder' => false,
        ],
        [
            'label' => 'My Goals',
            'route' => 'goals.index',
            'match' => 'goals.',
            'icon' => 'target',
            'placeholder' => false,
        ],
        [
            'label' => 'Daily Tasks',
            'route' => 'tasks.index',
            'match' => 'tasks.',
            'icon' => 'check-square',
            'placeholder' => false,
        ],
        [
            'label' => 'Habit Tracker',
            'route' => 'habits.index',
            'match' => 'habits.',
            'icon' => 'flame',
            'placeholder' => false,
        ],
        [
            'label' => 'Daily Journal',
            'route' => 'journal.index',
            'match' => 'journal.',
            'icon' => 'book-open',
            'placeholder' => false,
        ],
        [
            'label' => 'Analytics',
            'route' => 'analytics.index',
            'match' => 'analytics.',
            'icon' => 'bar-chart-3',
            'placeholder' => false,
        ],
        [
            'label' => 'Rewards',
            'route' => 'rewards.index',
            'match' => 'rewards.',
            'icon' => 'gift',
            'placeholder' => false,
        ],
    ];
@endphp

{{-- Mobile Backdrop --}}
<div
    x-show="sidebarOpen"
    x-cloak
    x-transition:enter="transition-opacity ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
    aria-hidden="true"
></div>

{{-- Sidebar Panel --}}
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-200 transition-transform duration-200 ease-out lg:static lg:z-auto print:hidden"
>
    {{-- Brand Header --}}
    <div class="flex h-16 items-center justify-between border-b border-slate-800/80 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-950/40">
                <i data-lucide="compass" class="h-5 w-5"></i>
            </div>
            <div>
                <span class="block text-base font-bold tracking-tight text-white">RITME</span>
                <span class="block text-[11px] font-medium tracking-wide text-slate-400">Personal Tracker</span>
            </div>
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
            aria-label="Tutup menu navigasi"
        >
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    {{-- Main Navigation --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Menu Utama">
        <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
            Ruang Kerja
        </p>

        @foreach ($primaryMenus as $item)
            @php
                $isActive = isset($item['match'])
                    ? str_starts_with((string) $currentRoute, $item['match'])
                    : $currentRoute === $item['route'];
            @endphp
            <a
                href="{{ route($item['route']) }}"
                @click="sidebarOpen = false"
                class="group flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $isActive ? 'bg-blue-600 text-white shadow-sm shadow-blue-950/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"
            >
                <span class="flex items-center gap-3">
                    <i
                        data-lucide="{{ $item['icon'] }}"
                        class="h-[18px] w-[18px] {{ $isActive ? 'text-white' : 'text-slate-400 group-hover:text-slate-200' }}"
                    ></i>
                    <span>{{ $item['label'] }}</span>
                </span>

                @if ($item['placeholder'])
                    <span class="rounded-md px-1.5 py-0.5 text-[10px] font-medium {{ $isActive ? 'bg-blue-500/50 text-blue-50' : 'bg-slate-800 text-slate-400' }}">
                        Soon
                    </span>
                @endif
            </a>
        @endforeach

        <div class="pt-5">
            <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                Akun
            </p>

            @php
                $isNotifActive = str_starts_with((string) $currentRoute, 'notifications.');
                $isSettingsActive = str_starts_with((string) $currentRoute, 'settings.');
            @endphp
            <a
                href="{{ route('notifications.index') }}"
                @click="sidebarOpen = false"
                class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $isNotifActive ? 'bg-blue-600 text-white shadow-sm shadow-blue-950/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"
            >
                <i
                    data-lucide="bell"
                    class="h-[18px] w-[18px] {{ $isNotifActive ? 'text-white' : 'text-slate-400 group-hover:text-slate-200' }}"
                ></i>
                <span>Notifications</span>
            </a>

            <a
                href="{{ route('settings.index') }}"
                @click="sidebarOpen = false"
                class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $isSettingsActive ? 'bg-blue-600 text-white shadow-sm shadow-blue-950/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"
            >
                <i
                    data-lucide="settings"
                    class="h-[18px] w-[18px] {{ $isSettingsActive ? 'text-white' : 'text-slate-400 group-hover:text-slate-200' }}"
                ></i>
                <span>Settings</span>
            </a>
        </div>
    </nav>

    {{-- Sidebar Footer --}}
    <div class="border-t border-slate-800/80 p-3">
        <div class="rounded-xl bg-slate-800/60 px-3.5 py-3">
            <p class="text-xs font-semibold text-slate-200">RITME Foundation</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-400">
                Rencana, Impian, Target, Monitoring, dan Evaluasi.
            </p>
        </div>
    </div>
</aside>

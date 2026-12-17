@php
    $types = [
        'success' => [
            'message' => session('success'),
            'bg' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'icon' => 'check-circle-2',
            'iconColor' => 'text-emerald-600',
        ],
        'warning' => [
            'message' => session('warning'),
            'bg' => 'border-amber-200 bg-amber-50 text-amber-900',
            'icon' => 'alert-triangle',
            'iconColor' => 'text-amber-600',
        ],
        'info' => [
            'message' => session('info'),
            'bg' => 'border-blue-200 bg-blue-50 text-blue-900',
            'icon' => 'info',
            'iconColor' => 'text-blue-600',
        ],
        'error' => [
            'message' => session('error'),
            'bg' => 'border-rose-200 bg-rose-50 text-rose-900',
            'icon' => 'alert-circle',
            'iconColor' => 'text-rose-600',
        ],
    ];

    $activeNotification = collect($types)->first(fn ($item) => filled($item['message']));
@endphp

@if ($activeNotification)
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 5000)"
        x-show="show"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="mb-6 flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm shadow-xs {{ $activeNotification['bg'] }}"
        role="status"
    >
        <div class="flex items-start gap-2.5">
            <i data-lucide="{{ $activeNotification['icon'] }}" class="mt-0.5 h-4 w-4 shrink-0 {{ $activeNotification['iconColor'] }}"></i>
            <p class="font-medium leading-relaxed">{{ $activeNotification['message'] }}</p>
        </div>

        <button
            type="button"
            @click="show = false"
            class="rounded-lg p-1 opacity-70 transition-opacity hover:opacity-100"
            aria-label="Tutup notifikasi"
        >
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
@endif

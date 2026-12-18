@php
    $types = [
        'success' => [
            'type' => 'success',
            'message' => session('success'),
            'bg' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'icon' => 'check-circle-2',
            'iconColor' => 'text-emerald-600',
        ],
        'warning' => [
            'type' => 'warning',
            'message' => session('warning'),
            'bg' => 'border-amber-200 bg-amber-50 text-amber-900',
            'icon' => 'alert-triangle',
            'iconColor' => 'text-amber-600',
        ],
        'info' => [
            'type' => 'info',
            'message' => session('info'),
            'bg' => 'border-blue-200 bg-blue-50 text-blue-900',
            'icon' => 'info',
            'iconColor' => 'text-blue-600',
        ],
        'error' => [
            'type' => 'error',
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
        id="ritme-flash-data"
        data-type="{{ $activeNotification['type'] }}"
        data-message="{{ $activeNotification['message'] }}"
        class="hidden"
    ></div>

    <noscript>
        <div class="mb-6 flex items-start gap-2.5 rounded-xl border px-4 py-3 text-sm {{ $activeNotification['bg'] }}" role="status">
            <p class="font-medium leading-relaxed">{{ $activeNotification['message'] }}</p>
        </div>
    </noscript>
@endif

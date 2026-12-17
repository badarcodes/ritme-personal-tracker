@props([
    'label',
    'value' => '0',
    'icon' => 'activity',
    'helper' => null,
    'badge' => null,
    'accent' => 'blue',
])

@php
    $accentStyles = [
        'blue' => 'bg-blue-50 text-blue-600 ring-blue-100',
        'navy' => 'bg-slate-100 text-slate-800 ring-slate-200',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
    ];
    $iconClasses = $accentStyles[$accent] ?? $accentStyles['blue'];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-shadow hover:shadow-sm']) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
        </div>

        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 {{ $iconClasses }}">
            <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
        </div>
    </div>

    @if ($helper || $badge)
        <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
            @if ($helper)
                <p class="truncate text-xs text-slate-500">{{ $helper }}</p>
            @endif
            @if ($badge)
                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                    {{ $badge }}
                </span>
            @endif
        </div>
    @endif
</div>

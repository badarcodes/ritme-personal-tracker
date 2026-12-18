<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — '.config('app.name', 'RITME') : config('app.name', 'RITME') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $theme = auth()->user()?->theme_preference ?? 'light';
    $bodyBg = match ($theme) {
        'slate' => 'bg-slate-100 text-slate-800',
        'navy' => 'bg-slate-200/70 text-slate-900',
        default => 'bg-slate-50 text-slate-800',
    };
@endphp
<body class="min-h-screen font-sans {{ $bodyBg }}">
    <div x-data="{ sidebarOpen: false }" class="flex min-h-screen">
        {{-- Reusable Sidebar --}}
        <x-sidebar />

        {{-- Main Content Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Reusable Topbar / Navbar --}}
            <x-navbar :title="$title ?? 'Dashboard'" :subtitle="$subtitle ?? null" />

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    {{-- Reusable Flash Notification --}}
                    <x-notification />

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Reusable Modal: Logout Confirmation --}}
    <x-modal name="logout-confirm" title="Konfirmasi Keluar" maxWidth="sm">
        <p class="text-sm leading-relaxed text-slate-600">
            Apakah Anda yakin ingin keluar dari sesi RITME saat ini? Anda dapat masuk kembali kapan saja.
        </p>

        <x-slot:footer>
            <button
                type="button"
                @click="$dispatch('close-modal', 'logout-confirm')"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
            >
                Batal
            </button>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-rose-700"
                >
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </x-slot:footer>
    </x-modal>
</body>
</html>

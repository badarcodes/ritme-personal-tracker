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
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
    <div class="grid min-h-screen lg:grid-cols-12">
        {{-- Left Brand Panel (Desktop) --}}
        <div class="relative hidden flex-col justify-between overflow-hidden bg-slate-900 p-12 text-white lg:col-span-5 lg:flex">
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-blue-600/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                    <i data-lucide="compass" class="h-5 w-5"></i>
                </div>
                <div>
                    <span class="block text-lg font-bold tracking-tight text-white">RITME</span>
                    <span class="block text-xs text-slate-400">Personal Productivity Tracker</span>
                </div>
            </div>

            <div class="relative max-w-md space-y-6">
                <h2 class="text-3xl leading-tight font-bold tracking-tight text-white">
                    Kelola hidup dengan arah yang jelas dan ritme yang terjaga.
                </h2>
                <p class="text-sm leading-relaxed text-slate-300">
                    RITME membantu Anda menyusun rencana, menetapkan impian dan target terukur, memantau progres harian, serta melakukan evaluasi perkembangan diri secara konsisten.
                </p>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <div class="rounded-xl border border-slate-800 bg-slate-800/50 p-3.5">
                        <p class="text-xs font-semibold text-blue-400">Rencana & Target</p>
                        <p class="mt-1 text-xs text-slate-400">Prioritas terstruktur setiap hari.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-800/50 p-3.5">
                        <p class="text-xs font-semibold text-blue-400">Monitoring & Evaluasi</p>
                        <p class="mt-1 text-xs text-slate-400">Pantau konsistensi dan refleksi diri.</p>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-slate-500">
                &copy; {{ date('Y') }} RITME. Rencana, Impian, Target, Monitoring, dan Evaluasi.
            </p>
        </div>

        {{-- Right Form Panel --}}
        <div class="flex flex-col justify-center px-6 py-12 sm:px-10 lg:col-span-7">
            <div class="mx-auto w-full max-w-md">
                {{-- Mobile Brand Header --}}
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white">
                        <i data-lucide="compass" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <span class="block text-lg font-bold tracking-tight text-slate-900">RITME</span>
                        <span class="block text-xs text-slate-500">Personal Productivity Tracker</span>
                    </div>
                </div>

                <x-notification />

                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>

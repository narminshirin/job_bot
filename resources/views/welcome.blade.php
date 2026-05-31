<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HirePath — Azərbaycan PHP/Laravel Vakansiya Botu</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💼</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    <style>
        body { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">

    {{-- Navbar --}}
    <nav class="border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                    <svg class="w-4.5 h-4.5 w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <span class="font-semibold text-white">HirePath</span>
            </div>
            <a href="{{ url('/dashboard') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-sm font-medium rounded-lg transition-colors">
                Admin Panel
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>
    </nav>

    {{-- Hero --}}
    <section class="max-w-6xl mx-auto px-6 pt-24 pb-20 text-center">

        {{-- Badge --}}
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-950 border border-blue-800 text-blue-400 text-sm mb-8">
            <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse"></span>
            Hər 2 saatda yeni vakansiyalar
        </div>

        {{-- Heading --}}
        <h1 class="text-5xl sm:text-6xl font-bold leading-tight text-white mb-6">
            PHP & Laravel<br>
            <span class="text-blue-500">vakansiyalarını</span><br>
            avtomatik tap
        </h1>

        <p class="text-lg text-slate-400 max-w-xl mx-auto mb-10 leading-relaxed">
            HirePath Azərbaycanın ən böyük iş saytlarını hər 2 saatda bir tararaq
            PHP/Laravel vakansiyalarını Telegram-da birbaşa sənə göndərir.
        </p>

        {{-- CTA buttons --}}
        <div class="flex flex-wrap items-center justify-center gap-4">
            <a href="{{ url('/dashboard') }}"
               class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl transition-colors text-base">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
                Admin Panelə keç
            </a>
            <a href="https://t.me/AzJobBot" target="_blank"
               class="inline-flex items-center gap-2 px-6 py-3 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold rounded-xl transition-colors text-base border border-slate-700">
                <svg class="w-5 h-5 text-sky-400" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.194 1.006.131.833.941z"/>
                </svg>
                Telegram bota qoşul
            </a>
        </div>
    </section>

    {{-- Sources --}}
    <section class="border-y border-slate-800 py-10">
        <div class="max-w-6xl mx-auto px-6">
            <p class="text-center text-sm text-slate-500 mb-6 uppercase tracking-widest font-medium">
                Təranan saytlar
            </p>
            <div class="flex flex-wrap items-center justify-center gap-6 sm:gap-10">
                @foreach(['boss.az', 'jobsearch.az', 'hellojob.az', 'isbazar.az', 'LinkedIn'] as $source)
                    <span class="text-slate-400 font-semibold text-sm hover:text-white transition-colors">
                        {{ $source }}
                    </span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="max-w-6xl mx-auto px-6 py-20">
        <h2 class="text-2xl font-bold text-center text-white mb-12">Necə işləyir?</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">

            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <div class="w-11 h-11 rounded-xl bg-blue-950 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </div>
                <h3 class="font-semibold text-white mb-2">Avtomatik tarama</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    5 iş saytı hər 2 saatda bir tərənir. Yeni PHP/Laravel vakansiyaları avtomatik əlavə edilir.
                </p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <div class="w-11 h-11 rounded-xl bg-purple-950 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <h3 class="font-semibold text-white mb-2">Anlıq bildiriş</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Yeni vakansiyalar tapıldıqdan 5 dəqiqə sonra bütün aktiv abunəçilərə Telegram vasitəsilə göndərilir.
                </p>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <div class="w-11 h-11 rounded-xl bg-green-950 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <h3 class="font-semibold text-white mb-2">Admin panel</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Bütün vakansiyaları, abunəçiləri və statistikaları admin paneldən izləyin və idarə edin.
                </p>
            </div>
        </div>
    </section>

    {{-- Bot commands --}}
    <section class="max-w-6xl mx-auto px-6 pb-20">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 sm:p-10">
            <div class="sm:flex items-center justify-between gap-10">
                <div class="mb-8 sm:mb-0">
                    <h2 class="text-xl font-bold text-white mb-2">Bot əmrləri</h2>
                    <p class="text-slate-400 text-sm">Telegram botunda istifadə edə biləcəyiniz əmrlər</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1 max-w-md">
                    @foreach([
                        ['/start', 'Abunəliyə başla'],
                        ['/stop', 'Abunəliyi dayandır'],
                        ['/latest', 'Son 5 vakansiya'],
                        ['/help', 'Kömək'],
                    ] as [$cmd, $desc])
                        <div class="flex items-center gap-3 bg-slate-800 rounded-xl px-4 py-3">
                            <code class="text-blue-400 font-mono text-sm font-semibold">{{ $cmd }}</code>
                            <span class="text-slate-400 text-sm">{{ $desc }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="border-t border-slate-800 py-8">
        <div class="max-w-6xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-slate-500 text-sm">
                <div class="w-5 h-5 bg-blue-600 rounded flex items-center justify-center">
                    <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                HirePath &mdash; Laravel v{{ app()->version() }}
            </div>
            <a href="{{ url('/dashboard') }}"
               class="text-sm text-blue-500 hover:text-blue-400 transition-colors font-medium">
                Admin Panel →
            </a>
        </div>
    </footer>

</body>
</html>

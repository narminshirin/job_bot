@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header', 'Dashboard')
@section('subheader', 'Bot statistikası və son fəaliyyət')

@section('header-actions')
    <a href="{{ url('/admin/vacancies?scope=all') }}"
       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
        Bütün vakansiyalar
    </a>
@endsection

@section('content')

{{-- Stats Grid --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-8">

    {{-- Total Vacancies --}}
    <a href="{{ url('/admin/vacancies?scope=all') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-blue-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['total_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-blue-600 transition-colors">Toplam Vakansiya</div>
        </div>
    </a>

    {{-- Sent --}}
    <a href="{{ url('/admin/vacancies?scope=all&sent=yes') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-green-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-green-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['sent_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-green-600 transition-colors">Göndərilmiş</div>
            @if($stats['total_vacancies'] > 0)
                <div class="text-xs text-green-600 mt-1">
                    {{ round($stats['sent_vacancies'] / $stats['total_vacancies'] * 100) }}% göndərildi
                </div>
            @endif
        </div>
    </a>

    {{-- Unsent --}}
    <a href="{{ url('/admin/vacancies?scope=all&sent=no') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-amber-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['unsent_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-amber-600 transition-colors">Göndərilməmiş</div>
            @if($stats['unsent_vacancies'] > 0)
                <div class="text-xs text-amber-600 mt-1">Kanallara göndərilməyi gözləyir</div>
            @endif
        </div>
    </a>

    {{-- Viewed --}}
    <a href="{{ url('/admin/vacancies?scope=all&viewed=yes') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-slate-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-slate-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['viewed_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-slate-700 transition-colors">Baxılmış</div>
        </div>
    </a>

    {{-- Unviewed (yalnız PHP/Laravel relevant queue) --}}
    <a href="{{ url('/admin/vacancies?scope=all&relevant=yes&viewed=no') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-rose-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-rose-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['unviewed_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-rose-600 transition-colors">Baxılmamış</div>
        </div>
    </a>

    {{-- Applied --}}
    <a href="{{ url('/admin/vacancies?scope=all&applied=yes') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-indigo-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-indigo-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7l-2 2-1-1"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['applied_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-indigo-600 transition-colors">Apply edilmiş</div>
        </div>
    </a>

    {{-- Active Subscribers --}}
    <a href="{{ url('/admin/subscribers') }}"
       class="group bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4 hover:border-purple-300 hover:shadow-sm transition">
        <div class="w-11 h-11 rounded-xl bg-purple-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['active_subscribers']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5 group-hover:text-purple-600 transition-colors">Aktiv Abunəçi</div>
            @if($stats['total_subscribers'] > $stats['active_subscribers'])
                <div class="text-xs text-slate-400 mt-1">
                    {{ $stats['total_subscribers'] }} ümumi
                </div>
            @endif
        </div>
    </a>
</div>

{{-- Secondary stats --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-8">

    {{-- Today's vacancies --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-slate-800">Bu gün</h3>
            <span class="text-2xl font-bold text-blue-600">{{ $stats['today_vacancies'] }}</span>
        </div>
        <p class="text-sm text-slate-500">Bu gün əlavə edilmiş vakansiya</p>
        <div class="mt-3 h-1.5 bg-slate-100 rounded-full overflow-hidden">
            @if($stats['total_vacancies'] > 0)
                <div class="h-full bg-blue-500 rounded-full"
                     style="width: {{ min(100, round($stats['today_vacancies'] / max(1, $stats['total_vacancies']) * 100 * 10)) }}%">
                </div>
            @endif
        </div>
    </div>

    {{-- Source Statistics --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 xl:col-span-2">
        <h3 class="font-semibold text-slate-800 mb-4">Mənbə üzrə paylanma</h3>
        @if($sourceStats->isEmpty())
            <p class="text-sm text-slate-400 text-center py-4">Hələ vakansiya yoxdur</p>
        @else
            <div class="space-y-3">
                @php
                    $sourceColors = [
                        'boss.az' => 'bg-blue-500',
                        'jobsearch.az' => 'bg-emerald-500',
                        'hellojob.az' => 'bg-purple-500',
                        'isbazar.az' => 'bg-orange-500',
                        'linkedin.com' => 'bg-sky-500',
                        'djinni.co' => 'bg-rose-500',
                    ];
                    $total = $sourceStats->sum('count');
                @endphp
                @foreach($sourceStats as $source)
                    @php
                        $pct = $total > 0 ? round($source->count / $total * 100) : 0;
                        $color = $sourceColors[$source->source] ?? 'bg-slate-500';
                    @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm text-slate-700">{{ $source->source }}</span>
                            <span class="text-sm font-medium text-slate-900">{{ number_format($source->count) }}
                                <span class="text-slate-400 font-normal">({{ $pct }}%)</span>
                            </span>
                        </div>
                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $color }} rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Baxılmamış PHP/Laravel vakansiyaları — prioritetə görə --}}
<div class="flex items-center justify-between mb-4">
    <h3 class="font-semibold text-slate-800">Baxılmamış vakansiyalar</h3>
    <a href="{{ url('/admin/vacancies?scope=all') }}"
       class="text-sm text-blue-600 hover:text-blue-700 font-medium">
        Hamısına bax →
    </a>
</div>

@include('vacancies._table')

@endsection

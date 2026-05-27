@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header', 'Dashboard')
@section('subheader', 'Bot statistikası və son fəaliyyət')

@section('header-actions')
    <a href="{{ url('/admin/vacancies') }}"
       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
        Bütün vakansiyalar
    </a>
@endsection

@section('content')

{{-- Stats Grid --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

    {{-- Total Vacancies --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4">
        <div class="w-11 h-11 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['total_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5">Toplam Vakansiya</div>
        </div>
    </div>

    {{-- Sent --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4">
        <div class="w-11 h-11 rounded-xl bg-green-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['sent_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5">Göndərilmiş</div>
            @if($stats['total_vacancies'] > 0)
                <div class="text-xs text-green-600 mt-1">
                    {{ round($stats['sent_vacancies'] / $stats['total_vacancies'] * 100) }}% göndərildi
                </div>
            @endif
        </div>
    </div>

    {{-- Unsent --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4">
        <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['unsent_vacancies']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5">Gözləyən</div>
            @if($stats['unsent_vacancies'] > 0)
                <div class="text-xs text-amber-600 mt-1">Göndərilməyib</div>
            @endif
        </div>
    </div>

    {{-- Active Subscribers --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start gap-4">
        <div class="w-11 h-11 rounded-xl bg-purple-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['active_subscribers']) }}</div>
            <div class="text-sm text-slate-500 mt-0.5">Aktiv Abunəçi</div>
            @if($stats['total_subscribers'] > $stats['active_subscribers'])
                <div class="text-xs text-slate-400 mt-1">
                    {{ $stats['total_subscribers'] }} ümumi
                </div>
            @endif
        </div>
    </div>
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
                        'linkedin' => 'bg-sky-500',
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

{{-- Recent Vacancies --}}
<div class="bg-white rounded-xl border border-slate-200">
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
        <h3 class="font-semibold text-slate-800">Son Vakansiyalar</h3>
        <a href="{{ url('/admin/vacancies') }}"
           class="text-sm text-blue-600 hover:text-blue-700 font-medium">
            Hamısına bax →
        </a>
    </div>

    @if($recentVacancies->isEmpty())
        <div class="px-6 py-12 text-center">
            <svg class="w-10 h-10 text-slate-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
            </svg>
            <p class="text-slate-400 text-sm">Hələ vakansiya yoxdur</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Başlıq</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden md:table-cell">Şirkət</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden lg:table-cell">Mənbə</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Status</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden xl:table-cell">Tarix</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($recentVacancies as $vacancy)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 text-sm truncate max-w-xs">{{ $vacancy->title }}</div>
                                @if($vacancy->location)
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $vacancy->location }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                <div class="text-sm text-slate-600">{{ $vacancy->company ?: '—' }}</div>
                            </td>
                            <td class="px-6 py-4 hidden lg:table-cell">
                                @php
                                    $badgeColors = [
                                        'boss.az' => 'bg-blue-100 text-blue-700',
                                        'jobsearch.az' => 'bg-emerald-100 text-emerald-700',
                                        'hellojob.az' => 'bg-purple-100 text-purple-700',
                                        'isbazar.az' => 'bg-orange-100 text-orange-700',
                                        'linkedin' => 'bg-sky-100 text-sky-700',
                                    ];
                                    $badge = $badgeColors[$vacancy->source] ?? 'bg-slate-100 text-slate-700';
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badge }}">
                                    {{ $vacancy->source }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($vacancy->sent)
                                    <span class="inline-flex items-center gap-1 text-xs text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span> Göndərildi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-xs text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Gözləyir
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden xl:table-cell">
                                <div class="text-xs text-slate-400">{{ $vacancy->created_at->diffForHumans() }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection

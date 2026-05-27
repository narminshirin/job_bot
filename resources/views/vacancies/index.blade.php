@extends('layouts.admin')

@section('title', 'Vakansiyalar')
@section('header', 'Vakansiyalar')
@section('subheader', 'Bütün scraped iş elanları')

@section('content')

@php
    $badgeColors = [
        'boss.az' => 'bg-blue-100 text-blue-700',
        'jobsearch.az' => 'bg-emerald-100 text-emerald-700',
        'hellojob.az' => 'bg-purple-100 text-purple-700',
        'isbazar.az' => 'bg-orange-100 text-orange-700',
        'linkedin' => 'bg-sky-100 text-sky-700',
    ];
@endphp

{{-- Filters --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-6">
    <form method="GET" action="{{ url('/admin/vacancies') }}" class="flex flex-wrap items-center gap-3">

        {{-- Search --}}
        <div class="flex-1 min-w-48">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Başlıq və ya şirkət axtar..."
                       class="w-full pl-10 pr-4 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>

        {{-- Source filter --}}
        <select name="source"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Bütün mənbələr</option>
            @foreach($sources as $source)
                <option value="{{ $source }}" {{ request('source') === $source ? 'selected' : '' }}>
                    {{ $source }}
                </option>
            @endforeach
        </select>

        {{-- Sent filter --}}
        <select name="sent"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Bütün statuslar</option>
            <option value="yes" {{ request('sent') === 'yes' ? 'selected' : '' }}>Göndərilmiş</option>
            <option value="no" {{ request('sent') === 'no' ? 'selected' : '' }}>Göndərilməmiş</option>
        </select>

        <button type="submit"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
            Filtrele
        </button>

        @if(request()->hasAny(['search', 'source', 'sent']))
            <a href="{{ url('/admin/vacancies') }}"
               class="px-4 py-2 text-slate-600 hover:text-slate-900 text-sm transition-colors">
                Sıfırla
            </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="bg-white rounded-xl border border-slate-200">

    {{-- Header --}}
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
        <div class="text-sm text-slate-500">
            <span class="font-semibold text-slate-900">{{ number_format($vacancies->total()) }}</span> vakansiya tapıldı
        </div>
        <div class="text-xs text-slate-400">
            Səhifə {{ $vacancies->currentPage() }} / {{ $vacancies->lastPage() }}
        </div>
    </div>

    @if($vacancies->isEmpty())
        <div class="px-6 py-16 text-center">
            <svg class="w-12 h-12 text-slate-200 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <p class="text-slate-400 font-medium">Nəticə tapılmadı</p>
            <p class="text-slate-300 text-sm mt-1">Filter şərtlərini dəyişdirin</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Vakansiya</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden md:table-cell">Şirkət / Yer</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden sm:table-cell">Maaş</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Mənbə</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Status</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden lg:table-cell">Tarix</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($vacancies as $vacancy)
                        <tr class="hover:bg-slate-50 transition-colors group">
                            <td class="px-6 py-4 max-w-xs">
                                <div class="font-medium text-slate-900 text-sm leading-snug">
                                    {{ Str::limit($vacancy->title, 60) }}
                                </div>
                                @if($vacancy->description)
                                    <div class="text-xs text-slate-400 mt-1 leading-relaxed">
                                        {{ Str::limit(strip_tags($vacancy->description), 80) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                <div class="text-sm text-slate-700">{{ $vacancy->company ?: '—' }}</div>
                                @if($vacancy->location)
                                    <div class="text-xs text-slate-400 mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        {{ $vacancy->location }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                <div class="text-sm text-slate-600">{{ $vacancy->salary ?: '—' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeColors[$vacancy->source] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $vacancy->source }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($vacancy->sent)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Göndərildi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                        Gözləyir
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden lg:table-cell">
                                <div class="text-xs text-slate-400">{{ $vacancy->created_at->format('d M Y') }}</div>
                                <div class="text-xs text-slate-300 mt-0.5">{{ $vacancy->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <a href="{{ $vacancy->url }}" target="_blank"
                                   class="text-blue-500 hover:text-blue-700 opacity-0 group-hover:opacity-100 transition-opacity"
                                   title="Orijinala bax">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($vacancies->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-sm text-slate-500">
                    {{ $vacancies->firstItem() }}–{{ $vacancies->lastItem() }} / {{ number_format($vacancies->total()) }} nəticə
                </div>
                <div class="flex items-center gap-1">
                    @if($vacancies->onFirstPage())
                        <span class="px-3 py-1.5 text-sm text-slate-300 cursor-default">← Əvvəl</span>
                    @else
                        <a href="{{ $vacancies->previousPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
                           class="px-3 py-1.5 text-sm text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                            ← Əvvəl
                        </a>
                    @endif

                    <span class="px-3 py-1.5 text-sm font-medium text-blue-600 bg-blue-50 rounded-lg">
                        {{ $vacancies->currentPage() }}
                    </span>

                    @if($vacancies->hasMorePages())
                        <a href="{{ $vacancies->nextPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
                           class="px-3 py-1.5 text-sm text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                            Sonra →
                        </a>
                    @else
                        <span class="px-3 py-1.5 text-sm text-slate-300 cursor-default">Sonra →</span>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>

@endsection

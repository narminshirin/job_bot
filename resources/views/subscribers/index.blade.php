@extends('layouts.admin')

@section('title', 'Abunəçilər')
@section('header', 'Abunəçilər')
@section('subheader', 'Telegram bot abunəçiləri')

@section('content')

{{-- Stats bar --}}
<div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-purple-100 flex items-center justify-center shrink-0">
            <svg class="w-4.5 h-4.5 w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($totalCount) }}</div>
            <div class="text-xs text-slate-500">Ümumi abunəçi</div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-green-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($activeCount) }}</div>
            <div class="text-xs text-slate-500">Aktiv</div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
        </div>
        <div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($inactiveCount) }}</div>
            <div class="text-xs text-slate-500">Deaktiv (/stop)</div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-6">
    <form method="GET" action="{{ url('/admin/subscribers') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-48">
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Ad, username axtar..."
                       class="w-full pl-10 pr-4 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>

        <select name="status"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Bütün statuslar</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktiv</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Deaktiv</option>
        </select>

        <button type="submit"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
            Filtrele
        </button>

        @if(request()->hasAny(['search', 'status']))
            <a href="{{ url('/admin/subscribers') }}"
               class="px-4 py-2 text-slate-600 hover:text-slate-900 text-sm transition-colors">
                Sıfırla
            </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="bg-white rounded-xl border border-slate-200">
    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
        <div class="text-sm text-slate-500">
            <span class="font-semibold text-slate-900">{{ number_format($subscribers->total()) }}</span> abunəçi tapıldı
        </div>
        <div class="text-xs text-slate-400">
            Səhifə {{ $subscribers->currentPage() }} / {{ $subscribers->lastPage() }}
        </div>
    </div>

    @if($subscribers->isEmpty())
        <div class="px-6 py-16 text-center">
            <svg class="w-12 h-12 text-slate-200 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <p class="text-slate-400 font-medium">Abunəçi tapılmadı</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">İstifadəçi</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden sm:table-cell">Telegram ID</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3">Status</th>
                        <th class="text-left text-xs font-medium text-slate-500 uppercase tracking-wider px-6 py-3 hidden md:table-cell">Qeydiyyat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($subscribers as $subscriber)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-purple-400 to-blue-500 flex items-center justify-center shrink-0">
                                        <span class="text-white text-xs font-semibold">
                                            {{ strtoupper(substr($subscriber->first_name ?? $subscriber->username ?? '?', 0, 1)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="font-medium text-slate-900 text-sm">
                                            {{ $subscriber->first_name ?: ($subscriber->username ?: 'İsimsiz') }}
                                        </div>
                                        @if($subscriber->username)
                                            <div class="text-xs text-blue-500 mt-0.5">{{ '@'.$subscriber->username }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                <code class="text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded font-mono blur-sm select-none hover:blur-none hover:select-text transition-all duration-200 cursor-pointer"
                                      title="Görmək üçün üzərinə gəlin">
                                    {{ $subscriber->chat_id }}
                                </code>
                            </td>
                            <td class="px-6 py-4">
                                @if($subscriber->active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                        Aktiv
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Deaktiv
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                <div class="text-xs text-slate-500">{{ $subscriber->created_at->format('d M Y') }}</div>
                                <div class="text-xs text-slate-300 mt-0.5">{{ $subscriber->created_at->diffForHumans() }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($subscribers->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-sm text-slate-500">
                    {{ $subscribers->firstItem() }}–{{ $subscribers->lastItem() }} / {{ number_format($subscribers->total()) }} nəticə
                </div>
                <div class="flex items-center gap-1">
                    @if($subscribers->onFirstPage())
                        <span class="px-3 py-1.5 text-sm text-slate-300 cursor-default">← Əvvəl</span>
                    @else
                        <a href="{{ $subscribers->previousPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
                           class="px-3 py-1.5 text-sm text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                            ← Əvvəl
                        </a>
                    @endif

                    <span class="px-3 py-1.5 text-sm font-medium text-blue-600 bg-blue-50 rounded-lg">
                        {{ $subscribers->currentPage() }}
                    </span>

                    @if($subscribers->hasMorePages())
                        <a href="{{ $subscribers->nextPageUrl() }}&{{ http_build_query(request()->except('page')) }}"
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

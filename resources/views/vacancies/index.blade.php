@extends('layouts.admin')

@section('title', 'Vakansiyalar')
@section('header', 'Vakansiyalar')
@section('subheader', 'Bütün scraped iş elanları')

@section('content')

{{-- Scope toggle: remote PHP/Laravel · AZ bazarı (PHP/Java) · bütün scraped elanlar --}}
<div class="flex items-center gap-1 mb-4 text-sm">
    <a href="{{ url('/admin/vacancies') }}"
       class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $scope === 'featured' ? 'bg-sky-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
        Remote PHP/Laravel
    </a>
    <a href="{{ url('/admin/vacancies?scope=az_market') }}"
       class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $scope === 'az_market' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
        AZ bazarı (PHP/Java)
    </a>
    <a href="{{ url('/admin/vacancies?scope=all') }}"
       class="px-3 py-1.5 rounded-lg font-medium transition-colors {{ $scope === 'all' ? 'bg-slate-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
        Bütün elanlar
    </a>
</div>

{{-- AZ bazarı stat kartları (Dashboard üslubu): baxılmamış + ümumi --}}
@if($scope === 'az_market' && $azStats)
    <div class="grid grid-cols-2 gap-4 mb-6 max-w-xl">
        {{-- Baxılmamışlar --}}
        <a href="{{ url('/admin/vacancies?scope=az_market&viewed=no') }}"
           class="group bg-white rounded-xl border border-slate-200 p-4 flex items-start gap-3 hover:border-rose-300 hover:shadow-sm transition">
            <div class="w-9 h-9 rounded-xl bg-rose-100 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900 leading-tight">{{ number_format($azStats['unviewed']) }}</div>
                <div class="text-sm text-slate-500 group-hover:text-rose-600 transition-colors">Baxılmamışlar</div>
            </div>
        </a>

        {{-- Ümumi AZ vakansiyalar (baxılmış + baxılmamış) --}}
        <a href="{{ url('/admin/vacancies?scope=az_market&viewed=') }}"
           class="group bg-white rounded-xl border border-slate-200 p-4 flex items-start gap-3 hover:border-emerald-300 hover:shadow-sm transition">
            <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900 leading-tight">{{ number_format($azStats['total']) }}</div>
                <div class="text-sm text-slate-500 group-hover:text-emerald-600 transition-colors">Ümumi AZ vakansiyalar</div>
            </div>
        </a>
    </div>
@endif

{{-- AZ bazarı bölməsi daxilində texnologiya alt-filtri --}}
@if($scope === 'az_market')
    @php $cat = request('category'); @endphp
    <div class="flex items-center gap-1 mb-4 text-sm">
        <a href="{{ url('/admin/vacancies?scope=az_market') }}"
           class="px-3 py-1 rounded-full font-medium transition-colors {{ ! in_array($cat, ['php', 'java'], true) ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Hamısı
        </a>
        <a href="{{ url('/admin/vacancies?scope=az_market&category=php') }}"
           class="px-3 py-1 rounded-full font-medium transition-colors {{ $cat === 'php' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            PHP
        </a>
        <a href="{{ url('/admin/vacancies?scope=az_market&category=java') }}"
           class="px-3 py-1 rounded-full font-medium transition-colors {{ $cat === 'java' ? 'bg-orange-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Java
        </a>
    </div>
@endif

{{-- Filters --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-6">
    <form method="GET" action="{{ url('/admin/vacancies') }}" class="flex flex-wrap items-center gap-3">

        {{-- Cari scope (və AZ bazarı kateqoriyası) filter göndərişində qorunur --}}
        @if($scope !== 'featured')
            <input type="hidden" name="scope" value="{{ $scope }}">
        @endif
        @if($scope === 'az_market' && in_array(request('category'), ['php', 'java'], true))
            <input type="hidden" name="category" value="{{ request('category') }}">
        @endif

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

        {{-- Seniority filter --}}
        <select name="seniority"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Səviyyə: hamısı</option>
            @foreach(['senior' => 'Senior', 'mid' => 'Mid', 'junior' => 'Junior', 'unknown' => 'Naməlum'] as $value => $label)
                <option value="{{ $value }}" {{ request('seniority') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        {{-- Sent filter --}}
        <select name="sent"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Göndərmə: hamısı</option>
            <option value="yes" {{ request('sent') === 'yes' ? 'selected' : '' }}>Göndərilmiş</option>
            <option value="no" {{ request('sent') === 'no' ? 'selected' : '' }}>Göndərilməmiş</option>
        </select>

        {{-- Viewed filter --}}
        <select name="viewed"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Baxış: hamısı</option>
            <option value="yes" {{ request('viewed') === 'yes' ? 'selected' : '' }}>Baxılmış</option>
            <option value="no" {{ request('viewed') === 'no' || ($scope === 'az_market' && ! request()->has('viewed')) ? 'selected' : '' }}>Baxılmamış</option>
        </select>

        {{-- Applied filter --}}
        <select name="applied"
                class="text-sm border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
            <option value="">Apply: hamısı</option>
            <option value="yes" {{ request('applied') === 'yes' ? 'selected' : '' }}>Apply edilmiş</option>
            <option value="no" {{ request('applied') === 'no' ? 'selected' : '' }}>Apply edilməmiş</option>
        </select>

        <button type="submit"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
            Filtrele
        </button>

        @if(request()->hasAny(['search', 'source', 'seniority', 'sent', 'viewed', 'applied']))
            @php
                $resetQuery = array_filter([
                    'scope'    => $scope !== 'featured' ? $scope : null,
                    'category' => $scope === 'az_market' && in_array(request('category'), ['php', 'java'], true) ? request('category') : null,
                ]);
            @endphp
            <a href="{{ url('/admin/vacancies') . ($resetQuery ? '?' . http_build_query($resetQuery) : '') }}"
               class="px-4 py-2 text-slate-600 hover:text-slate-900 text-sm transition-colors">
                Sıfırla
            </a>
        @endif
    </form>
</div>

@include('vacancies._table')

@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    function applyState(btn, pill, applied, appliedAt) {
        // Switch düyməsi
        btn.setAttribute('aria-checked', applied ? 'true' : 'false');
        btn.title = applied ? 'Apply-ı geri al' : 'Apply edilmiş kimi işarələ';
        btn.classList.toggle('bg-indigo-600', applied);
        btn.classList.toggle('bg-slate-200', !applied);

        const knob = btn.querySelector('span');
        if (knob) {
            knob.classList.toggle('translate-x-4', applied);
            knob.classList.toggle('translate-x-0.5', !applied);
        }

        // Status sütunundakı "Apply" nişanı
        if (pill) {
            pill.classList.toggle('hidden', !applied);
            if (applied && appliedAt) pill.title = appliedAt;
        }
    }

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('[data-applied-form]');
        if (!form) return;

        e.preventDefault();

        const btn = form.querySelector('[data-applied-toggle]');
        const row = form.closest('tr');
        const pill = row ? row.querySelector('[data-applied-pill]') : null;

        if (btn) btn.disabled = true;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form), // _method=PATCH və _token daxildir
        })
            .then(res => res.ok ? res.json() : Promise.reject(res))
            .then(data => applyState(btn, pill, data.applied, data.applied_at))
            .catch(() => form.submit()) // xəta olsa, adi səhifə yeniləməsinə qayıt
            .finally(() => { if (btn) btn.disabled = false; });
    });
})();
</script>
@endpush

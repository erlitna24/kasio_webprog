@extends('layouts.app')
@use('App\Support\Format')

@php
    $filters = $pageData['filters'];
    $summary = $pageData['summary'];
    $groups = collect($pageData['transactions'])->groupBy('transaction_date');
    $query = array_filter(['month' => $filters['month'], 'type' => $filters['type'], 'category_id' => $filters['category_id'] ?? null]);
    $filterCategory = $pageData['filter_category'] ?? null;
    $categoryGroups = collect($pageData['filter_categories'])->groupBy('type');
    $net = $summary['net_cashflow'];
    $netNegative = str_starts_with($net, '-');
    $tabs = ['all' => __('Semua'), 'in' => __('Masuk'), 'out' => __('Keluar')];
    // Ikon per kategori (Figma Tx Row / iconbox)
    $categoryIcons = [
        'sales' => 'tag', 'capital_in' => 'wallet', 'other_income' => 'in', 'invoice_payment' => 'file',
        'raw_materials' => 'basket', 'salaries' => 'users', 'rent' => 'store', 'utilities' => 'bolt', 'other_expenses' => 'box',
    ];
    $signed = fn (string $amount, bool $isIn) => ($isIn ? '+' : '−') . Format::rupiah($amount);
    $panelOpen = old('_form') === 'create' || ! $hasAny || request()->boolean('catat');
    // Sedang melihat satu kategori: form catat langsung memakai jenis dan kategori itu.
    $prefill = $filterCategory && $filterCategory['code'] !== 'invoice_payment' ? $filterCategory : null;
@endphp

@section('title', __('Transaksi'))

@section('content')
<div class="kas-page-head">
    <h1 class="kas-page-title">{{ __('Transaksi') }}</h1>
    <p class="kas-page-sub">{{ __('Semua uang masuk dan keluar, dicatat per hari.') }}</p>
</div>

{{-- Ponsel: tombol buka form (Figma HP — Transaksi) --}}
<button class="kas-btn kas-btn--primary kas-btn--block kas-mobile-add" type="button" data-bs-toggle="collapse"
        data-bs-target="#transaction-create-panel" aria-expanded="{{ $panelOpen ? 'true' : 'false' }}" aria-controls="transaction-create-panel">
    <x-icon name="plus" :size="16" /> {{ __('Catat transaksi') }}
</button>

<div class="kas-toolbar">
    <nav class="kas-seg" aria-label="{{ __('Saring jenis transaksi') }}">
        @foreach ($tabs as $value => $label)
            <a class="kas-seg__item @if ($filters['type'] === $value) is-active @endif" @if ($filters['type'] === $value) aria-current="true" @endif
               href="{{ route('transactions.index', ['month' => $filters['month'], 'type' => $value]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('transactions.index') }}" class="kas-pill">
        <input type="hidden" name="type" value="{{ $filters['type'] }}">
        <label for="filter-month" class="visually-hidden">{{ __('Bulan') }}</label>
        <select id="filter-month" name="month" onchange="this.form.submit()">
            @foreach ($monthOptions as $option)
                <option value="{{ $option }}" @selected($option === $filters['month'])>{{ Format::month($option) }}</option>
            @endforeach
        </select>
        <x-icon name="chev-d" :size="16" />
        @if ($filterCategory)<input type="hidden" name="category_id" value="{{ $filterCategory['id'] }}">@endif
    </form>

    {{-- Saringan kategori: "Bahan baku" dari Arus Kas/Beranda langsung terpilih --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="kas-pill kas-tx-catpill @if ($filterCategory) is-active @endif">
        <input type="hidden" name="month" value="{{ $filters['month'] }}">
        <label for="filter-category" class="visually-hidden">{{ __('Kategori') }}</label>
        <select id="filter-category" name="category_id" onchange="this.form.submit()">
            <option value="">{{ __('Semua kategori') }}</option>
            @foreach (['out' => __('Uang keluar'), 'in' => __('Uang masuk')] as $groupType => $groupLabel)
                <optgroup label="{{ $groupLabel }}">
                    @foreach ($categoryGroups[$groupType] ?? [] as $c)
                        <option value="{{ $c['id'] }}" @selected($filterCategory && $filterCategory['id'] === $c['id'])>{{ __($c['name']) }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <x-icon name="chev-d" :size="16" />
        @if ($filterCategory)
            <a href="{{ route('transactions.index', ['month' => $filters['month']]) }}" class="kas-pill__clear"
               aria-label="{{ __('Hapus saringan :category', ['category' => __($filterCategory['name'])]) }}"><x-icon name="x" :size="14" /></a>
        @endif
    </form>

    @if ($filterCategory)
        @php
            $catTotal = $filterCategory['type'] === 'in' ? $summary['total_income'] : $summary['total_expense'];
        @endphp
        <div class="kas-toolbar__sum">
            <div><span>{{ __('Total :category', ['category' => __($filterCategory['name'])]) }}</span><strong class="kas-amount {{ $filterCategory['type'] === 'in' ? 'kas-green' : 'kas-red' }}">{{ Format::rupiah($catTotal) }}</strong></div>
            <div><span>{{ __(':count transaksi', ['count' => count($pageData['transactions'])]) }}</span></div>
        </div>
    @else
    <div class="kas-toolbar__sum" aria-label="{{ $summary['is_filtered'] ? __('Ringkasan hasil filter') : __('Ringkasan bulan ini') }}">
        <div><span>{{ __('Masuk') }}</span><strong class="kas-green kas-amount">{{ Format::rupiah($summary['total_income']) }}</strong></div>
        <div><span>{{ __('Keluar') }}</span><strong class="kas-red kas-amount">{{ Format::rupiah($summary['total_expense']) }}</strong></div>
        <div><span>{{ __('Selisih') }}</span><strong class="kas-amount">{{ $netNegative ? '−' . Format::rupiah(ltrim($net, '-')) : '+' . Format::rupiah($net) }}</strong></div>
    </div>
    @endif
</div>

{{-- Ponsel: kartu ringkasan --}}
@if ($filterCategory)
    <div class="kas-sum-cards kas-sum-cards--one">
        <div class="kas-sum-card">
            <div class="kas-sum-card__label">{{ __('Total :category', ['category' => __($filterCategory['name'])]) }} · {{ __(':count transaksi', ['count' => count($pageData['transactions'])]) }}</div>
            <div class="kas-sum-card__value kas-amount {{ $filterCategory['type'] === 'in' ? 'kas-green' : 'kas-red' }}">{{ Format::rupiah($catTotal) }}</div>
        </div>
    </div>
@else
<div class="kas-sum-cards">
    <div class="kas-sum-card">
        <div class="kas-sum-card__label"><x-icon name="in" :size="16" class="kas-green" />{{ __('Masuk') }}</div>
        <div class="kas-sum-card__value kas-amount">{{ Format::rupiah($summary['total_income']) }}</div>
    </div>
    <div class="kas-sum-card">
        <div class="kas-sum-card__label"><x-icon name="out" :size="16" class="kas-red" />{{ __('Keluar') }}</div>
        <div class="kas-sum-card__value kas-amount">{{ Format::rupiah($summary['total_expense']) }}</div>
    </div>
</div>
@if ($summary['is_filtered'])
    <p class="kas-help mb-0">{{ __('Ringkasan hasil filter') }}</p>
@endif
@endif

<div class="kas-tx-layout">
    {{-- Panel catat: komputer di kanan (selalu tampil), ponsel dibuka lewat tombol --}}
    <section class="kas-card kas-tx-panel order-lg-2 collapse @if ($panelOpen) show @endif" id="transaction-create-panel" aria-labelledby="create-title">
        <h2 class="kas-tx-panel__title" id="create-title">{{ __('Catat transaksi') }}</h2>
        @include('transactions._form', [
            'formKey' => 'create',
            'action' => route('transactions.store', $query),
            'method' => 'POST',
            'submissionKey' => $submissionKey,
            'values' => ['type' => $prefill['type'] ?? 'in', 'amount' => '', 'transaction_date' => $today, 'category_id' => $prefill['id'] ?? '', 'description' => ''],
            'categories' => $pageData['form_categories'],
            'submitLabel' => __('Simpan transaksi'),
        ])
    </section>

    @if ($groups->isEmpty())
        {{-- Figma 05-Kosong/Transaksi --}}
        <section class="kas-card kas-empty flex-grow-1 order-lg-1">
            <span class="kas-empty__icon"><x-icon name="list" :size="22" /></span>
            @if (! $hasAny)
                <h2 class="kas-empty__title">{{ __('Belum ada transaksi') }}</h2>
                <p class="kas-empty__text">{{ __('Catat uang masuk atau keluar pertamamu. Saldo dan status kas akan muncul otomatis.') }}</p>
            @else
                <h2 class="kas-empty__title">{{ __('Tidak ada transaksi') }}</h2>
                <p class="kas-empty__text">{{ __('Tidak ada transaksi pada bulan atau jenis ini.') }}</p>
            @endif
        </section>
    @else
        <section class="kas-card kas-tx-list order-lg-1" aria-label="{{ __('Daftar transaksi') }}">
            @foreach ($groups as $date => $items)
                @php
                    $dayNet = $items->sum(fn ($t) => ($t['type'] === 'in' ? 1 : -1) * (int) explode('.', $t['amount'])[0]);
                @endphp
                <div class="kas-day-group">
                    <div class="kas-day">
                        <span>{{ Format::date($date, 'l, j M') }}</span>
                        <span>{{ __('Selisih') }} {{ $dayNet < 0 ? '−' . Format::rupiah(abs($dayNet)) : '+' . Format::rupiah($dayNet) }}</span>
                    </div>
                    <div class="kas-day-rows">
                    @foreach ($items as $t)
                        @php($isIn = $t['type'] === 'in')
                        {{-- Bayaran tagihan langsung ke detail tagihannya (diubah/dihapus dari Tagihan) --}}
                        <a href="{{ $t['invoice'] ? route('invoices.show', $t['invoice']['id']) : route('transactions.show', ['transaction' => $t['id']] + $query) }}" class="kas-row">
                            <span class="kas-iconbox"><x-icon :name="$categoryIcons[$t['category']['code']] ?? 'tag'" /></span>
                            <span class="kas-row__main">
                                <span class="kas-row__title">{{ __($t['category']['name']) }}</span>
                                <span class="kas-row__sub">
                                    @if ($t['invoice'])
                                        {{ trim(($t['invoice']['payment_note'] ?? '') . ' ' . ($t['invoice']['customer_name'] ?? '')) }} · {{ __('Dari tagihan') }}
                                    @else
                                        {{ $t['description'] ?: '-' }}
                                    @endif
                                </span>
                            </span>
                            <span class="kas-row__end">
                                <span class="kas-row__amount kas-amount @if ($isIn) kas-green @endif">{{ $signed($t['amount'], $isIn) }}</span>
                                <span class="kas-row__date">{{ Format::date($t['transaction_date'], 'j M') }}</span>
                            </span>
                        </a>
                    @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    @endif
</div>

@include('transactions._modals')
@endsection

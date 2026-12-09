{{-- H7 Tagihan (Figma "Desktop — Tagihan", "HP — Tagihan", 05-Kosong/Tagihan). Popup di _modals. --}}
@extends('layouts.app')
@use('App\Support\Format')

@php
    $status = $pageData['filters']['status'];
    $summary = $pageData['summary'];
    $counts = $pageData['tab_counts'];
    $statusQuery = $status === 'open' ? [] : ['status' => $status];
    $outstanding = (int) $summary['outstanding_total'];
    $overdueShare = $outstanding > 0 ? round((int) $summary['overdue_total'] * 100 / $outstanding, 1) : 0;
    $tabs = ['open' => __('invoices.tabs.open'), 'overdue' => __('invoices.tabs.overdue'), 'paid' => __('invoices.tabs.paid')];
    $createUrl = route('invoices.create', $statusQuery);
@endphp

@section('title', __('invoices.title'))

@section('content')
<div class="kas-inv-page">
    <div class="kas-inv-head">
        <div class="kas-page-head">
            <h1 class="kas-page-title">{{ __('invoices.title') }}</h1>
            <p class="kas-page-sub">{{ __('invoices.subtitle') }}</p>
        </div>
        @if ($pageData['has_any'])
            <a href="{{ $createUrl }}" class="kas-btn kas-btn--primary kas-inv-new"><x-icon name="plus" :size="16" />{{ __('invoices.new') }}</a>
        @endif
    </div>

    @if (! $pageData['has_any'])
        {{-- Keadaan kosong (05-Kosong/Tagihan) --}}
        <section class="kas-card kas-empty kas-inv-empty">
            <span class="kas-empty__icon"><x-icon name="file" :size="22" /></span>
            <h2 class="kas-empty__title">{{ __('invoices.empty.title') }}</h2>
            <p class="kas-empty__text">{{ __('invoices.empty.text') }}</p>
            <a href="{{ $createUrl }}" class="kas-btn kas-btn--primary"><x-icon name="plus" :size="16" />{{ __('invoices.new') }}</a>
        </section>
    @else
        {{-- Ringkasan: tidak berubah karena tab --}}
        <section class="kas-inv-hero" aria-labelledby="inv-outstanding-label">
            <img src="{{ asset('images/deco-dots.svg') }}" alt="" class="kas-inv-hero__dots">
            <div class="kas-inv-hero__main">
                <div>
                    <div class="kas-inv-hero__label" id="inv-outstanding-label">{{ __('invoices.summary.outstanding') }}</div>
                    <p class="kas-inv-hero__amount kas-amount">{{ Format::rupiah($summary['outstanding_total']) }}</p>
                </div>
                <div class="kas-inv-hero__bar" aria-hidden="true">
                    @if ($overdueShare > 0)<span class="is-overdue" style="flex-basis: {{ $overdueShare }}%"></span>@endif
                    @if ($overdueShare < 100)<span class="is-rest"></span>@endif
                </div>
                <div class="kas-inv-hero__stats">
                    <div class="kas-inv-hero__stat">
                        <span class="kas-inv-hero__key"><i class="is-overdue"></i>{{ __('invoices.summary.overdue') }}</span>
                        <span class="kas-inv-hero__value kas-amount">{{ Format::rupiah($summary['overdue_total']) }}</span>
                        <span class="kas-inv-hero__meta">{{ __('invoices.summary.overdue_meta', ['count' => $summary['overdue_count']]) }}</span>
                    </div>
                    <div class="kas-inv-hero__stat">
                        <span class="kas-inv-hero__key"><i></i>{{ __('invoices.summary.not_due') }}</span>
                        <span class="kas-inv-hero__value kas-amount">{{ Format::rupiah($summary['not_due_total']) }}</span>
                        <span class="kas-inv-hero__meta">{{ __('invoices.summary.count', ['count' => $summary['not_due_count']]) }}</span>
                    </div>
                </div>
            </div>
            <div class="kas-inv-hero__paid">
                <span class="kas-inv-hero__check"><x-icon name="check" :size="20" /></span>
                <span class="kas-inv-hero__paid-label">{{ __('invoices.summary.paid_month') }}</span>
                <span class="kas-inv-hero__paid-amount kas-amount">{{ Format::rupiah($summary['paid_this_month_total']) }}</span>
                <span class="kas-inv-hero__meta">
                    <span class="d-none d-lg-inline">{{ __('invoices.summary.paid_month_meta', ['count' => $summary['paid_this_month_count']]) }}</span>
                    <span class="d-lg-none">· {{ $summary['paid_this_month_count'] }}</span>
                </span>
            </div>
        </section>

        <nav class="kas-seg kas-inv-tabs" aria-label="{{ __('invoices.tabs.label') }}">
            @foreach ($tabs as $value => $label)
                <a class="kas-seg__item @if ($status === $value) is-active @endif" @if ($status === $value) aria-current="true" @endif
                   href="{{ route('invoices.index', $value === 'open' ? [] : ['status' => $value]) }}">{{ $label }} · {{ $counts[$value] }}</a>
            @endforeach
        </nav>

        @if (count($pageData['invoices']) === 0)
            <section class="kas-card kas-inv-tab-empty"><p class="m-0">{{ __('invoices.empty.' . $status) }}</p></section>
        @else
            <section class="kas-inv-grid" aria-label="{{ $tabs[$status] }}">
                @foreach ($pageData['invoices'] as $invoice)
                    @include('invoices._card', ['invoice' => $invoice, 'statusQuery' => $statusQuery])
                @endforeach
            </section>
        @endif

        <div class="kas-inv-bottom">
            <section class="kas-inv-paid" aria-labelledby="inv-paid-title">
                <div class="kas-inv-paid__head">
                    <h2 class="kas-inv-paid__title" id="inv-paid-title">{{ __('invoices.paid_list.title') }}</h2>
                    <span class="kas-inv-paid__count">{{ __('invoices.paid_list.count', ['count' => count($pageData['paid_this_month'])]) }}</span>
                </div>
                <div class="kas-inv-paid__list">
                    @forelse ($pageData['paid_this_month'] as $row)
                        <a href="{{ route('invoices.show', ['invoice' => $row['id']] + $statusQuery) }}" class="kas-inv-paid__row">
                            <span class="kas-iconbox kas-iconbox--green"><x-icon name="check" :size="20" /></span>
                            <span class="kas-row__main">
                                <span class="kas-row__title">{{ $row['customer_name'] }}</span>
                                <span class="kas-row__sub">{{ __('invoices.paid_list.paid_on', ['date' => Format::date($row['last_payment_date'], 'j M')]) }}</span>
                            </span>
                            <span class="kas-inv-paid__amount kas-amount">{{ Format::rupiah($row['total_amount']) }}</span>
                        </a>
                    @empty
                        <p class="kas-help m-0 py-2">{{ __('invoices.empty.paid') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="kas-card kas-inv-how" aria-labelledby="inv-how-title">
                <h2 class="kas-inv-how__title" id="inv-how-title">{{ __('invoices.how.title') }}</h2>
                <ol class="kas-inv-how__list">
                    @foreach (['step1', 'step2', 'step3'] as $i => $step)
                        <li><span>{{ $i + 1 }}</span>{{ __('invoices.how.' . $step) }}</li>
                    @endforeach
                </ol>
            </section>
        </div>
    @endif
</div>

@include('invoices._modals')
@endsection

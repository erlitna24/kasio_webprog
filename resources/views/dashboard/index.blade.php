{{--
  Beranda. Figma: Desktop — Beranda (1:657), HP — Beranda (1:265), 05-Kosong/Beranda-DataBelumCukup.
  Data dari DashboardController ($pageData, dokumen 11.4). Gaya: public/css/kas.css bagian "Beranda" (kas-home-*).
--}}
@use('App\Support\Format')
@use('App\Support\DateLabel')
@use('App\Support\Money')
@use('App\Support\CategoryStyle')

@extends('layouts.app')

@section('title', __('dashboard.title'))

@php
    $d = $pageData;
    $cov = $d['coverage'];
    $settings = $d['alert_settings'];
    $profile = auth()->user()->businessProfile;
    $updatedAt = DateLabel::dateTime($d['financial_data_updated_at']);
    $selectedMonth = substr($d['period']['start'], 0, 7);
    $isCurrentMonth = $selectedMonth === now()->format('Y-m');
    $periodText = $isCurrentMonth ? __('dashboard.this_month') : __('dashboard.in_month', ['month' => DateLabel::month($d['period']['start'])]);

    // Status kecukupan -> warna Tag (Figma komponen Tag: Aman / Waspada / Telat / Netral)
    $statusKey = $cov['status'];
    $tagVariant = ['safe' => 'safe', 'warning' => 'warning', 'critical' => 'danger'][$statusKey] ?? 'neutral';
    $hasDays = $cov['days'] !== null;

    // Posisi penanda di skala tiga zona (hanya tampilan)
    $marker = null;
    if ($hasDays) {
        $days = $cov['days'];
        $crit = $settings['critical_days'];
        $safe = $settings['safe_days'];
        if ($days < $crit) {
            $marker = ($days / max($crit, 1)) * 33.3;
        } elseif ($days <= $safe) {
            $marker = 33.3 + (($days - $crit) / max($safe - $crit, 1)) * 33.3;
        } else {
            $marker = 66.7 + min(($days - $safe) / max($safe, 1), 1) * 33.3;
        }
        $marker = max(2, min(98, $marker));
    }

    // Warna & ikon kategori (Figma Ring Card)
    $categoryStyle = [
        'raw_materials' => ['icon' => 'basket', 'color' => '#e0864a', 'track' => '#fbeee6'],
        'salaries' => ['icon' => 'users', 'color' => '#2f8f9d', 'track' => '#e2eff1'],
        'rent' => ['icon' => 'store', 'color' => '#7c6fbf', 'track' => '#edebf6'],
        'utilities' => ['icon' => 'bolt', 'color' => '#d9a82e', 'track' => '#faf3e2'],
        'other_expenses' => ['icon' => 'box', 'color' => '#a3a3a0', 'track' => '#f2f2f2'],
    ];
    $txIcons = [
        'sales' => 'tag', 'capital_in' => 'wallet', 'other_income' => 'in', 'invoice_payment' => 'file',
        'raw_materials' => 'basket', 'salaries' => 'users', 'rent' => 'store', 'utilities' => 'bolt', 'other_expenses' => 'box',
    ];
    $ringRadius = 22;
    $ringLength = 2 * M_PI * $ringRadius;

    $outstanding = Money::int($d['outstanding_total']);
    $overdue = Money::int($d['overdue_total']);
    $alertsOpen = $errors->alert_settings->any();
@endphp

@section('content')
<div class="kas-home-page">

    {{-- Sapaan + Catat transaksi --}}
    <div class="kas-home-head">
        <div class="kas-home-head__text">
            <h1 class="kas-home-greeting">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</h1>
            <p class="kas-home-updated">{{ $updatedAt ? __('dashboard.updated', ['datetime' => $updatedAt]) : __('dashboard.updated_none') }}</p>
        </div>
        <a href="{{ route('transactions.index', ['catat' => 1]) }}" class="kas-btn kas-btn--primary"><x-icon name="plus" :size="16" />{{ __('dashboard.record_cta') }}</a>
    </div>

    {{-- Saldo + status kecukupan --}}
    <div class="kas-home-row">
        <section class="kas-home-hero kas-home-grow" aria-labelledby="balance-title">
            <img src="{{ asset('images/deco-dots.svg') }}" alt="" class="kas-home-hero__dots">
            <div class="kas-home-hero__hello d-lg-none">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</div>
            <div class="kas-home-hero__top">
                <span class="kas-home-hero__label" id="balance-title">{{ __('dashboard.balance_title') }}</span>
                <form method="GET" action="{{ route('dashboard.index') }}" class="kas-home-month">
                    <label for="month-select" class="visually-hidden">{{ __('dashboard.month_label') }}</label>
                    <select id="month-select" name="month" onchange="this.form.submit()">
                        @foreach ($d['month_options'] as $option)
                            <option value="{{ $option['value'] }}" @selected($option['value'] === $selectedMonth)>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chev-d" :size="16" />
                    <noscript><button type="submit">{{ __('cashflow.apply') }}</button></noscript>
                </form>
            </div>
            <p class="kas-home-hero__amount kas-amount">{{ Format::rupiah($d['current_balance']) }}</p>

            @if ($d['total_income'] === null)
                <div class="kas-home-hero__note">{{ __('dashboard.before_start', ['date' => Format::date($profile->opening_balance_date)]) }}</div>
            @else
                <div class="kas-home-flowboxes">
                    <div class="kas-home-flowbox">
                        <span class="kas-home-flowbox__label">{{ __('Uang masuk') }}</span>
                        <span class="kas-home-flowbox__value kas-home-hero__in kas-amount">{{ Format::rupiah($d['total_income']) }}</span>
                    </div>
                    <div class="kas-home-flowbox">
                        <span class="kas-home-flowbox__label">{{ __('Uang keluar') }}</span>
                        <span class="kas-home-flowbox__value kas-home-hero__out kas-amount">{{ Format::rupiah($d['total_expense']) }}</span>
                    </div>
                </div>
                @if ($d['partial'])
                    <div class="kas-home-hero__note">{{ __('dashboard.calculated_from', ['date' => Format::date($d['period']['effective_start'])]) }}</div>
                @endif
            @endif
        </section>

        <a href="{{ route('transactions.index', ['catat' => 1]) }}#transaction-create-panel" class="kas-btn kas-btn--primary kas-btn--block kas-home-add">
            <x-icon name="plus" :size="16" />{{ __('dashboard.record_cta') }}
        </a>

        <section class="kas-card kas-home-status" aria-labelledby="coverage-title">
            <div class="kas-home-status__head">
                <span class="kas-tag kas-tag--{{ $tagVariant }}">{{ __('dashboard.status.'.$statusKey) }}</span>
                <span class="kas-spacer"></span>
                <button type="button" class="kas-home-chip-btn" id="open-alert-settings-btn"
                        data-bs-toggle="modal" data-bs-target="#alert-settings-modal">
                    <x-icon name="sliders" :size="16" />{{ __('dashboard.adjust_limits') }}
                </button>
            </div>

            @if ($hasDays)
                <h2 class="kas-home-status__title" id="coverage-title">
                    <span class="d-none d-lg-inline">{{ __('dashboard.days_enough', ['days' => $cov['days_label']]) }}</span>
                    <span class="d-lg-none">{{ __('dashboard.days_enough_short', ['days' => $cov['days_label']]) }}</span>
                </h2>
                <div class="kas-home-zone" aria-hidden="true">
                    <span></span><span></span><span></span>
                    <i style="left: {{ number_format($marker, 1, '.', '') }}%"></i>
                </div>
                <div class="kas-home-zone-labels">
                    <span>{{ __('dashboard.scale_critical', ['days' => $settings['critical_days']]) }}</span>
                    <span>{{ __('dashboard.scale_warning') }}</span>
                    <span>{{ __('dashboard.scale_safe', ['days' => $settings['safe_days']]) }}</span>
                </div>
                <p class="kas-home-note">
                    {{ __('dashboard.average_note', ['amount' => Format::rupiah($cov['average_daily_expense'])]) }}
                    {{ __('dashboard.advice.'.$statusKey) }}
                </p>
            @else
                {{-- Figma 05-Kosong/Beranda-DataBelumCukup --}}
                <div class="kas-home-wait">
                    <span class="kas-home-wait__icon"><x-icon :name="$statusKey === 'critical' ? 'alert' : 'clock'" :size="22" /></span>
                    <h2 class="kas-home-wait__title" id="coverage-title">{{ __('dashboard.wait_title.'.$statusKey) }}</h2>
                    <p class="kas-home-note">{{ __('dashboard.wait_text.'.$statusKey) }}</p>
                </div>
            @endif
        </section>
    </div>

    {{-- Tagihan belum lunas --}}
    <a href="{{ route('invoices.index') }}" class="kas-card kas-home-bills">
        <span class="kas-home-bills__icon"><x-icon name="file" /></span>
        @if ($outstanding === 0)
            <span class="kas-home-bills__item">
                <span class="kas-home-bills__label">{{ __('dashboard.outstanding_title') }}</span>
                <span class="kas-home-note" style="color:var(--kas-text)">{{ __('dashboard.outstanding_none') }}</span>
            </span>
        @else
            <span class="kas-home-bills__item">
                <span class="kas-home-bills__label">{{ __('dashboard.outstanding_title') }}</span>
                <span class="kas-home-bills__value kas-amount">{{ Format::rupiah($d['outstanding_total']) }}</span>
                @if ($overdue > 0)
                    <span class="kas-home-bills__overdue-line">{{ __('dashboard.outstanding_overdue', ['amount' => Format::rupiah($d['overdue_total'])]) }}</span>
                @endif
            </span>
            @if ($overdue > 0)
                <span class="kas-home-bills__divider" aria-hidden="true"></span>
                <span class="kas-home-bills__item kas-home-bills__item--overdue">
                    <span class="kas-home-bills__label">{{ __('dashboard.overdue_label') }}</span>
                    <span class="kas-home-bills__value kas-amount kas-red">{{ Format::rupiah($d['overdue_total']) }}</span>
                </span>
            @endif
        @endif
        <span class="kas-home-bills__link"><span>{{ __('dashboard.outstanding_link') }}</span><x-icon name="chev-r" :size="16" /></span>
    </a>

    {{-- Pengeluaran per kategori --}}
    <section aria-labelledby="categories-title" class="d-flex flex-column" style="gap:16px">
        <div class="kas-home-section-head">
            <h2 class="kas-home-section-title" id="categories-title">{{ __('dashboard.categories_title') }}</h2>
            <a href="{{ route('cashflow.index') }}" class="kas-home-section-link">
                <span class="d-none d-lg-inline">{{ __('dashboard.categories_link') }}</span><span class="d-lg-none">{{ __('dashboard.categories_link_short') }}</span>
            </a>
        </div>

        @if (count($d['category_breakdown']) === 0)
            <div class="kas-card"><p class="kas-home-empty-text px-4 py-2">{{ __('dashboard.categories_empty') }}</p></div>
        @else
            <div class="kas-home-rings">
                @foreach ($d['category_breakdown'] as $row)
                    @php
                        $style = $categoryStyle[$row['code']] ?? ['icon' => 'box', 'color' => '#a3a3a0', 'track' => '#f2f2f2'];
                        $status = $row['comparison_status'];
                        $meta = __('dashboard.share_of_total', ['percent' => $row['share_percent']]);
                        if ($status === 'ok') {
                            $pct = (float) $row['increase_percent'];
                            if ((int) round($pct) !== 0) {
                                $meta = $row['share_percent'].'% · '.__('dashboard.change.'.($pct > 0 ? 'up' : 'down'), ['percent' => (int) round(abs($pct))]);
                            }
                        } else {
                            $meta = $row['share_percent'].'% · '.__('dashboard.change.'.$status);
                        }
                        $arc = $ringLength * max(0, min(100, $row['share_percent'])) / 100;
                    @endphp
                    <a class="kas-home-ring-card" href="{{ route('transactions.index', ['month' => substr($d['period']['start'], 0, 7), 'type' => 'out', 'category_id' => $row['category_id']]) }}"
                       aria-label="{{ __('Lihat transaksi :category', ['category' => __('categories.'.$row['code'])]) }}">
                        <div class="kas-home-ring" style="color: {{ $style['color'] }}" aria-hidden="true">
                            <svg class="kas-home-ring__svg" width="48" height="48" viewBox="0 0 48 48">
                                <circle cx="24" cy="24" r="{{ $ringRadius }}" fill="none" stroke="{{ $style['track'] }}" stroke-width="3"/>
                                <circle cx="24" cy="24" r="{{ $ringRadius }}" fill="none" stroke="{{ $style['color'] }}" stroke-width="3" stroke-linecap="round"
                                        stroke-dasharray="{{ number_format($arc, 2, '.', '') }} {{ number_format($ringLength, 2, '.', '') }}"/>
                            </svg>
                            <x-icon :name="$style['icon']" :size="20" />
                        </div>
                        <span class="kas-home-ring-card__name">{{ __('categories.'.$row['code']) }}</span>
                        <span class="kas-home-ring-card__value kas-amount" title="{{ Format::rupiah($row['total']) }}">{{ Format::rupiahShort($row['total']) }}</span>
                        <span class="kas-home-ring-card__meta">{{ $meta }}</span>
                    </a>
                @endforeach
            </div>
            <p class="kas-home-note mb-0">
                {{ __('dashboard.compared_to', ['range' => DateLabel::range($d['comparison_period']['start'], $d['comparison_period']['end'])]) }}
            </p>
        @endif
    </section>

    {{-- Transaksi terakhir + Perlu dicek (di ponsel: Perlu dicek di atas) --}}
    <div class="kas-home-row">
        <section class="kas-home-list kas-home-grow" aria-labelledby="recent-title">
            <div class="kas-home-section-head">
                <h2 class="kas-home-section-title" id="recent-title">{{ __('dashboard.recent_title') }}</h2>
                <a href="{{ route('transactions.index') }}" class="kas-home-section-link">{{ __('dashboard.view_all') }}</a>
            </div>
            <div class="kas-home-list__body">
                @forelse ($d['recent_transactions'] as $tx)
                    @php
                        $isIn = $tx['type'] === 'in';
                        $catStyle = CategoryStyle::for($tx['category']['code']);
                        $href = $tx['invoice'] ? route('invoices.show', $tx['invoice']['id']) : route('transactions.show', $tx['id']);
                        $sub = $tx['invoice']
                            ? trim(($tx['invoice']['payment_note'] ?? '').' '.($tx['invoice']['customer_name'] ?? '')).' · '.__('dashboard.from_invoice')
                            : ($tx['description'] ?: '-');
                    @endphp
                    <a class="kas-row" href="{{ $href }}">
                        <span class="kas-iconbox" style="background: {{ $catStyle['track'] }}; color: {{ $catStyle['color'] }}" aria-hidden="true"><x-icon :name="$catStyle['icon']" /></span>
                        <span class="kas-row__main">
                            <span class="kas-row__title">{{ __('categories.'.$tx['category']['code']) }}</span>
                            <span class="kas-row__sub">{{ $sub }}</span>
                        </span>
                        <span class="kas-row__end">
                            <span class="kas-row__amount kas-amount @if ($isIn) kas-green @endif">{{ $isIn ? '+' : '−' }}{{ Format::rupiah($tx['amount']) }}</span>
                            <span class="kas-row__date">{{ Format::date($tx['transaction_date'], 'j M') }}</span>
                        </span>
                    </a>
                @empty
                    <p class="kas-home-empty-text">{{ __('dashboard.recent_empty') }}</p>
                    <a href="{{ route('transactions.index') }}" class="kas-btn kas-btn--primary mb-3 align-self-start">{{ __('dashboard.first_transaction') }}</a>
                @endforelse
            </div>
        </section>

        <section class="kas-home-list kas-home-alerts" aria-labelledby="alerts-title">
            <div class="kas-home-section-head">
                <h2 class="kas-home-section-title" id="alerts-title">{{ __('dashboard.alerts_title') }}</h2>
                @if (count($d['alerts']) > 0)
                    <span class="kas-tag kas-tag--danger" aria-label="{{ __('dashboard.alerts_count', ['count' => count($d['alerts'])]) }}">{{ count($d['alerts']) }}</span>
                @endif
            </div>
            <div class="kas-home-list__body">
                @forelse ($d['alerts'] as $alert)
                    @php
                        $isWarning = $alert['severity'] !== 'danger';
                        $icon = $alert['type'] === 'invoice_overdue' ? 'clock' : 'alert';
                    @endphp
                    <div class="kas-home-alert">
                        <span class="kas-home-alert__icon kas-home-alert__icon--{{ $isWarning ? 'warning' : 'danger' }}"><x-icon :name="$icon" /></span>
                        <span class="kas-home-alert__main">
                            <span class="kas-home-alert__title">{{ $alert['title'] }}</span>
                            <span class="kas-home-alert__desc">{{ $alert['description'] }}</span>
                        </span>
                        <a href="{{ $alert['action_url'] }}" class="kas-btn kas-btn--soft" aria-label="{{ $alert['action_label'] }}">{{ __('dashboard.alerts_view') }}</a>
                    </div>
                @empty
                    <p class="kas-home-empty-text">{{ __('dashboard.alerts_empty') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>

@include('dashboard._alert-settings-modal', ['settings' => $settings, 'open' => $alertsOpen])
@endsection

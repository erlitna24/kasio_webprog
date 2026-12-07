@use('App\Support\Format')
@use('App\Support\DateLabel')
@use('App\Support\Money')

@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
@include('dashboard._styles')

@php
    $d = $pageData;
    $cov = $d['coverage'];
    $settings = $d['alert_settings'];
    $profile = auth()->user()->businessProfile;
    $hasEntry = count($d['recent_transactions']) > 0;
    $updatedAt = DateLabel::dateTime($d['financial_data_updated_at']);

    $statusKey = $cov['status'];
    $badgeClass = ['safe' => 'safe', 'warning' => 'warning', 'critical' => 'critical'][$statusKey] ?? 'neutral';
    $badgeIcon = ['safe' => '✓', 'warning' => '!', 'critical' => '⚠'][$statusKey] ?? 'i';

    // Posisi penanda pada skala tiga segmen (hanya untuk tampilan).
    $marker = null;
    if ($cov['days'] !== null) {
        $days = $cov['days'];
        $crit = $settings['critical_days'];
        $safe = $settings['safe_days'];
        if ($days < $crit) {
            $marker = ($days / $crit) * 33.3;
        } elseif ($days <= $safe) {
            $marker = 33.3 + (($days - $crit) / max($safe - $crit, 1)) * 33.3;
        } else {
            $marker = 66.6 + min(($days - $safe) / max($safe, 1), 1) * 33.3;
        }
        $marker = max(1, min(99, $marker));
    }

    $catColors = [
        'raw_materials' => '#E08A4B', 'salaries' => '#2E8E9B', 'rent' => '#7F6FC0',
        'utilities' => '#D9A92B', 'other_expenses' => '#A3A3A3',
    ];

    $selectedMonth = substr($d['period']['start'], 0, 7);
    $monthLabel = DateLabel::month($d['period']['start']);
@endphp

<div class="kas-page container-fluid px-0">

    {{-- 1. Header --}}
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">{{ __('dashboard.greeting', ['name' => auth()->user()->name]) }}</h1>
            <div class="kas-muted">
                {{ $updatedAt ? __('dashboard.updated', ['datetime' => $updatedAt]) : __('dashboard.updated_none') }}
            </div>
        </div>
        <a href="{{ route('transactions.index') }}" class="kas-btn kas-btn--primary">+ {{ __('dashboard.record_cta') }}</a>
    </div>

    {{-- 2 + 3. Saldo dan status kecukupan --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <section class="kas-hero" aria-labelledby="balance-title">
                <div id="balance-title" class="kas-hero__label">{{ __('dashboard.balance_title') }}</div>
                <div class="kas-hero__amount my-2">{{ Format::rupiah($d['current_balance']) }}</div>

                <form method="GET" action="{{ route('dashboard.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <label for="month-select" class="kas-hero__label mb-0">{{ __('dashboard.month_label') }}</label>
                    <select id="month-select" name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach ($d['month_options'] as $option)
                            <option value="{{ $option['value'] }}" @selected($option['value'] === $selectedMonth)>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="kas-btn kas-btn--secondary kas-btn--sm">{{ __('cashflow.apply') }}</button></noscript>
                </form>

                @if ($d['total_income'] === null)
                    <div class="kas-hero__label">
                        {{ __('dashboard.before_start', ['date' => Format::date($profile->opening_balance_date)]) }}
                    </div>
                @else
                    <div class="kas-hero__flows">
                        <span class="kas-hero__in"><span aria-hidden="true">↙</span> {{ __('dashboard.money_in') }} {{ Format::rupiah($d['total_income']) }}</span>
                        <span class="kas-hero__out"><span aria-hidden="true">↗</span> {{ __('dashboard.money_out') }} {{ Format::rupiah($d['total_expense']) }}</span>
                    </div>
                    @if ($d['partial'])
                        <div class="kas-hero__label mt-1">{{ __('dashboard.calculated_from', ['date' => Format::date($d['period']['effective_start'])]) }}</div>
                    @endif
                @endif
            </section>
        </div>

        <div class="col-lg-5">
            <section class="kas-card" aria-labelledby="coverage-title">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="kas-badge kas-badge--{{ $badgeClass }}"><span aria-hidden="true">{{ $badgeIcon }}</span> {{ __('dashboard.status.'.$statusKey) }}</span>
                    <button type="button" class="kas-btn kas-btn--secondary kas-btn--sm" id="open-alert-settings-btn"
                            data-bs-toggle="modal" data-bs-target="#alert-settings-modal">{{ __('dashboard.adjust_limits') }}</button>
                </div>

                @if ($cov['days'] !== null)
                    <h2 id="coverage-title" class="h4 mb-0">{{ __('dashboard.days_approx', ['days' => $cov['days_label']]) }}</h2>
                @else
                    <h2 id="coverage-title" class="h5 mb-0">{{ __('dashboard.coverage_title') }}</h2>
                @endif

                <p class="mb-1 mt-2">{{ $cov['explanation'] }}</p>

                @if ($cov['days'] !== null)
                    <div class="kas-scale" aria-hidden="true">
                        <div class="kas-scale__seg kas-scale__seg--critical"></div>
                        <div class="kas-scale__seg kas-scale__seg--warning"></div>
                        <div class="kas-scale__seg kas-scale__seg--safe"></div>
                        <div class="kas-scale__marker" style="left: {{ number_format($marker, 1, '.', '') }}%"></div>
                    </div>
                    <div class="kas-scale__labels">
                        <span>{{ __('dashboard.scale_critical', ['days' => $settings['critical_days']]) }}</span>
                        <span>{{ __('dashboard.scale_warning') }}</span>
                        <span>{{ __('dashboard.scale_safe', ['days' => $settings['safe_days']]) }}</span>
                    </div>
                    <p class="kas-muted small mt-3 mb-0">
                        {{ __('dashboard.average_note', ['amount' => Format::rupiah($cov['average_daily_expense'])]) }}
                    </p>
                @endif
            </section>
        </div>
    </div>

    {{-- 4 + 5. Tagihan belum lunas dan Perlu dicek --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <section class="kas-card" aria-labelledby="outstanding-title">
                <h2 id="outstanding-title" class="kas-card__title mb-3">{{ __('dashboard.outstanding_title') }}</h2>
                @if (Money::int($d['outstanding_total']) === 0)
                    <p class="kas-muted mb-3">{{ __('dashboard.outstanding_none') }}</p>
                @else
                    <div class="h3 mb-1" style="overflow-wrap:anywhere">{{ Format::rupiah($d['outstanding_total']) }}</div>
                    @if (Money::int($d['overdue_total']) > 0)
                        <div class="mb-3"><span class="kas-badge kas-badge--danger">{{ __('dashboard.outstanding_overdue', ['amount' => Format::rupiah($d['overdue_total'])]) }}</span></div>
                    @else
                        <div class="mb-3"></div>
                    @endif
                @endif
                <a href="{{ route('invoices.index') }}" class="kas-btn kas-btn--secondary kas-btn--sm">{{ __('dashboard.outstanding_link') }}</a>
            </section>
        </div>

        <div class="col-lg-7">
            <section class="kas-card" aria-labelledby="alerts-title">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 id="alerts-title" class="kas-card__title">{{ __('dashboard.alerts_title') }}</h2>
                    @if (count($d['alerts']) > 0)
                        <span class="kas-count" aria-label="{{ __('dashboard.alerts_count', ['count' => count($d['alerts'])]) }}">{{ count($d['alerts']) }}</span>
                    @endif
                </div>

                @forelse ($d['alerts'] as $alert)
                    <div class="kas-alert">
                        <div class="kas-alert__icon kas-alert__icon--{{ $alert['severity'] }}" aria-hidden="true">{{ $alert['severity'] === 'danger' ? '!' : '▲' }}</div>
                        <div class="kas-alert__body">
                            <div class="kas-alert__title">{{ $alert['title'] }}</div>
                            <div class="kas-muted small">{{ $alert['description'] }}</div>
                        </div>
                        <a href="{{ $alert['action_url'] }}" class="kas-btn kas-btn--secondary kas-btn--sm">{{ $alert['action_label'] }}</a>
                    </div>
                @empty
                    <div class="kas-empty">{{ __('dashboard.alerts_empty') }}</div>
                @endforelse
            </section>
        </div>
    </div>

    {{-- 6. Pengeluaran per kategori --}}
    <div class="d-flex align-items-baseline justify-content-between mb-2">
        <h2 class="h5 mb-0">{{ __('dashboard.categories_title') }} <span class="kas-muted fw-normal">· {{ $monthLabel }}</span></h2>
        <a href="{{ route('cashflow.index') }}">{{ __('dashboard.categories_link') }}</a>
    </div>

    @if (count($d['category_breakdown']) === 0)
        <div class="kas-card kas-empty mb-4">{{ __('dashboard.categories_empty') }}</div>
    @else
        <div class="row g-3 mb-1">
            @foreach ($d['category_breakdown'] as $row)
                @php
                    $status = $row['comparison_status'];
                    $pct = (float) $row['increase_percent'];
                    if ($status === 'ok') {
                        $changeKey = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');
                        $changeText = __('dashboard.change.'.$changeKey, ['percent' => (int) round(abs($pct))]);
                    } else {
                        $changeText = __('dashboard.change.'.$status);
                    }
                @endphp
                <div class="col-6 col-md-4 col-xl">
                    <div class="kas-cat-card">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="kas-dot" style="background: {{ $catColors[$row['code']] ?? '#A3A3A3' }}" aria-hidden="true"></span>
                            <span>{{ __('categories.'.$row['code']) }}</span>
                        </div>
                        <div class="kas-cat-card__amount">{{ Format::rupiah($row['total']) }}</div>
                        <div class="kas-muted small">{{ __('dashboard.share_of_total', ['percent' => $row['share_percent']]) }} · {{ $changeText }}</div>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="kas-muted small mt-2 mb-4">
            {{ __('dashboard.compared_to', ['range' => DateLabel::range($d['comparison_period']['start'], $d['comparison_period']['end'])]) }}
        </p>
    @endif

    {{-- 7. Transaksi terakhir --}}
    <section class="kas-card" aria-labelledby="recent-title">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 id="recent-title" class="kas-card__title">{{ __('dashboard.recent_title') }}</h2>
            <a href="{{ route('transactions.index') }}">{{ __('dashboard.view_all') }}</a>
        </div>

        @forelse ($d['recent_transactions'] as $tx)
            @php
                $isIn = $tx['type'] === 'in';
                $href = $tx['invoice']
                    ? route('invoices.show', $tx['invoice']['id'])
                    : route('transactions.show', $tx['id']);
                $title = $tx['description']
                    ?: ($tx['invoice']
                        ? trim($tx['invoice']['customer_name'].($tx['invoice']['payment_note'] ? ' · '.$tx['invoice']['payment_note'] : ''))
                        : '');
            @endphp
            <a class="kas-row" href="{{ $href }}">
                <div class="kas-row__main">
                    <div class="kas-row__title">{{ __('categories.'.$tx['category']['code']) }}
                        @if ($tx['invoice'])
                            <span class="kas-badge kas-badge--neutral ms-1">{{ __('dashboard.from_invoice') }}</span>
                        @endif
                    </div>
                    @if ($title !== '')
                        <div class="kas-muted small">{{ $title }}</div>
                    @endif
                </div>
                <div class="kas-row__amount {{ $isIn ? 'kas-in' : 'kas-out' }}">
                    {{ $isIn ? '+' : '-' }}{{ Format::rupiah($tx['amount']) }}
                    <div class="kas-muted small fw-normal">{{ Format::date($tx['transaction_date']) }}</div>
                </div>
            </a>
        @empty
            <div class="kas-empty">
                <p>{{ __('dashboard.recent_empty') }}</p>
                <a href="{{ route('transactions.index') }}" class="kas-btn kas-btn--primary">{{ __('dashboard.first_transaction') }}</a>
            </div>
        @endforelse
    </section>
</div>

@include('dashboard._alert-settings-modal', ['settings' => $settings])

@if ($errors->alert_settings->any())
    <script>
        // Validasi gagal: buka lagi modal Atur batas (11.7).
        document.addEventListener('DOMContentLoaded', function () {
            var trigger = document.getElementById('open-alert-settings-btn');
            if (trigger) { trigger.click(); }
        });
    </script>
@endif
@endsection

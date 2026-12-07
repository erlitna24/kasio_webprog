@use('App\Support\Format')
@use('App\Support\DateLabel')
@use('App\Support\Money')

@extends('layouts.app')

@section('title', __('cashflow.title'))

@section('content')
@include('dashboard._styles')

@php
    $d = $pageData;
    $s = $d['summary'];
    $period = $d['period'];
    $cmp = $d['comparison_period'];
    $tab = $d['selected_tab'];
    $rows = $d['category_breakdown'];
    $chart = $d['chart'];
    $bag = $errors->cashflow;
    $updatedAt = DateLabel::dateTime($d['financial_data_updated_at']);
    $net = $s ? Money::int($s['net_cashflow']) : 0;

    $catColors = [
        'raw_materials' => '#E08A4B', 'salaries' => '#2E8E9B', 'rent' => '#7F6FC0',
        'utilities' => '#D9A92B', 'other_expenses' => '#A3A3A3',
    ];

    $totalExpense = array_sum(array_map(fn ($r) => Money::int($r['total']), $rows));
    $periodLabel = $period['type'] === 'month'
        ? DateLabel::month($period['start'])
        : DateLabel::range($period['start'], $period['end']);

    // Label ringkas untuk batang grafik: 1,9 jt / 450 rb
    $compact = function (int $v) {
        if ($v >= 1000000) {
            return rtrim(rtrim(number_format($v / 1000000, 2, ',', ''), '0'), ',').' jt';
        }
        return $v >= 1000 ? number_format($v / 1000, 0, ',', '.').' rb' : (string) $v;
    };
@endphp

<div class="kas-page container-fluid px-0">

    {{-- Header + pilihan periode --}}
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">{{ __('cashflow.title') }}</h1>
            <div class="kas-muted">{{ __('cashflow.subtitle') }}</div>
            <div class="kas-muted small mt-1">{{ $updatedAt ? __('cashflow.updated', ['datetime' => $updatedAt]) : __('cashflow.updated_none') }}</div>
        </div>
        <nav class="kas-period-tabs" aria-label="{{ __('cashflow.period_label') }}">
            <a href="{{ route('cashflow.index', ['period' => 'week']) }}" class="{{ $tab === 'week' ? 'is-active' : '' }}" @if ($tab === 'week') aria-current="page" @endif>{{ __('cashflow.week') }}</a>
            <a href="{{ route('cashflow.index') }}" class="{{ $tab === 'month' ? 'is-active' : '' }}" @if ($tab === 'month') aria-current="page" @endif>{{ __('cashflow.month') }}</a>
            <a href="{{ route('cashflow.index', ['period' => 'custom', 'start_date' => request('start_date', $period['start']), 'end_date' => request('end_date', $period['end'])]) }}" class="{{ $tab === 'custom' ? 'is-active' : '' }}" @if ($tab === 'custom') aria-current="page" @endif>{{ __('cashflow.custom') }}</a>
        </nav>
    </div>

    @if ($tab === 'custom')
        <form method="GET" action="{{ route('cashflow.index') }}" class="kas-card mb-3" novalidate>
            <input type="hidden" name="period" value="custom">
            <div class="row g-3 align-items-start">
                <div class="col-sm-5 col-md-4">
                    <label for="start_date" class="form-label">{{ __('cashflow.start_date') }}</label>
                    <input type="date" id="start_date" name="start_date" max="{{ today()->toDateString() }}"
                           class="form-control @if ($bag->has('start_date')) is-invalid @endif"
                           value="{{ request('start_date', $period['start']) }}">
                    @if ($bag->has('start_date'))<div class="invalid-feedback">{{ $bag->first('start_date') }}</div>@endif
                </div>
                <div class="col-sm-5 col-md-4">
                    <label for="end_date" class="form-label">{{ __('cashflow.end_date') }}</label>
                    <input type="date" id="end_date" name="end_date" max="{{ today()->toDateString() }}"
                           class="form-control @if ($bag->has('end_date')) is-invalid @endif"
                           value="{{ request('end_date', $period['end']) }}">
                    @if ($bag->has('end_date'))<div class="invalid-feedback">{{ $bag->first('end_date') }}</div>@endif
                </div>
                <div class="col-sm-2 col-md-4 pt-sm-4 mt-sm-2">
                    <button type="submit" class="kas-btn kas-btn--primary">{{ __('cashflow.apply') }}</button>
                </div>
            </div>
        </form>
    @endif

    {{-- Ringkasan --}}
    <section class="kas-hero mb-3" aria-label="{{ __('cashflow.title') }}">
        @if ($s === null)
            <div>{{ __('cashflow.before_start', ['date' => Format::date($d['opening_date'])]) }}</div>
        @else
            <div class="kas-summary">
                <div>
                    <div class="kas-summary__label">{{ __('cashflow.opening') }}</div>
                    <div class="kas-summary__value">{{ Format::rupiah($s['period_opening_balance']) }}</div>
                    <div class="kas-summary__sub">{{ Format::date($period['effective_start']) }}</div>
                </div>
                <div>
                    <div class="kas-summary__label">{{ __('cashflow.income') }}</div>
                    <div class="kas-summary__value" style="color:#9FF0D0">+{{ Format::rupiah($s['total_income']) }}</div>
                    <div class="kas-summary__sub">{{ __('cashflow.income_hint') }}</div>
                </div>
                <div>
                    <div class="kas-summary__label">{{ __('cashflow.expense') }}</div>
                    <div class="kas-summary__value" style="color:#FFD3CC">{{ Money::int($s['total_expense']) > 0 ? '-' : '' }}{{ Format::rupiah($s['total_expense']) }}</div>
                    <div class="kas-summary__sub">{{ __('cashflow.expense_hint', ['count' => count($rows)]) }}</div>
                </div>
                <div>
                    <div class="kas-summary__label">{{ __('cashflow.closing') }}</div>
                    <div class="kas-summary__value">{{ Format::rupiah($s['period_closing_balance']) }}</div>
                    <div class="kas-summary__sub">{{ Format::date($period['end']) }}</div>
                </div>
            </div>
            <hr style="border-color: rgba(255,255,255,.2)">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="kas-badge {{ $net >= 0 ? 'kas-badge--safe' : 'kas-badge--critical' }}">
                    <span aria-hidden="true">{{ $net >= 0 ? '▲' : '▼' }}</span> {{ $net >= 0 ? __('cashflow.surplus') : __('cashflow.deficit') }}
                </span>
                <span>{{ $net > 0 ? '+' : '' }}{{ Format::rupiah($s['net_cashflow']) }} — {{ __('cashflow.not_profit') }}</span>
            </div>
            @if ($d['partial'])
                <div class="kas-summary__sub mt-2">{{ __('cashflow.calculated_from', ['date' => Format::date($period['effective_start'])]) }}</div>
            @endif
        @endif
    </section>

    @if ($s !== null)
        <div class="row g-3 mb-3">
            {{-- Donat pengeluaran --}}
            <div class="col-lg-5">
                <section class="kas-card" aria-labelledby="donut-title">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <h2 id="donut-title" class="kas-card__title">{{ __('cashflow.expense_chart_title') }}</h2>
                        <span class="kas-muted small">{{ $periodLabel }}</span>
                    </div>

                    @if ($totalExpense === 0)
                        <div class="kas-empty">{{ __('cashflow.no_expense') }}</div>
                    @else
                        @php
                            $r = 70;
                            $circ = 2 * M_PI * $r;
                            $offset = 0;
                        @endphp
                        <div class="kas-donut">
                            <svg viewBox="0 0 200 200" role="img" aria-label="{{ __('cashflow.expense_chart_title') }}: {{ Format::rupiah($s['total_expense']) }}">
                                <circle cx="100" cy="100" r="{{ $r }}" fill="none" stroke="#EFEFEF" stroke-width="22"/>
                                @foreach ($rows as $row)
                                    @php
                                        $len = $circ * (Money::int($row['total']) / $totalExpense);
                                    @endphp
                                    <circle cx="100" cy="100" r="{{ $r }}" fill="none"
                                            stroke="{{ $catColors[$row['code']] ?? '#A3A3A3' }}" stroke-width="22"
                                            stroke-dasharray="{{ number_format($len, 3, '.', '') }} {{ number_format($circ - $len, 3, '.', '') }}"
                                            stroke-dashoffset="{{ number_format(-$offset, 3, '.', '') }}"
                                            transform="rotate(-90 100 100)"/>
                                    @php $offset += $len; @endphp
                                @endforeach
                            </svg>
                            <div class="kas-donut__center">
                                <div class="kas-donut__total">{{ Format::rupiah($s['total_expense']) }}</div>
                                <div class="kas-muted small">{{ __('cashflow.expense_total_label', ['period' => $periodLabel]) }}</div>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Per kategori + pembanding --}}
            <div class="col-lg-7">
                <section class="kas-card" aria-labelledby="category-title">
                    <div class="d-flex justify-content-between align-items-baseline mb-2 flex-wrap gap-1">
                        <h2 id="category-title" class="kas-card__title">{{ __('cashflow.by_category') }}</h2>
                        <span class="kas-muted small">{{ __('cashflow.compared_to', ['range' => DateLabel::range($cmp['start'], $cmp['end'])]) }}</span>
                    </div>

                    @forelse ($rows as $row)
                        @php
                            $status = $row['comparison_status'];
                            $pct = (float) $row['increase_percent'];
                            if ($status === 'ok') {
                                $key = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');
                                $changeText = __('cashflow.change.'.$key, ['percent' => (int) round(abs($pct))]);
                            } else {
                                $changeText = __('cashflow.change.'.$status);
                            }
                            // Klik kategori -> daftar transaksi bulan itu (hanya periode bulan, KAS-06)
                            $href = $period['type'] === 'month'
                                ? route('transactions.index', ['month' => substr($period['start'], 0, 7), 'type' => 'out', 'category_id' => $row['category_id']])
                                : null;
                        @endphp
                        @if ($href)<a href="{{ $href }}" class="kas-row">@else<div class="kas-row">@endif
                            <span class="kas-dot" style="background: {{ $catColors[$row['code']] ?? '#A3A3A3' }}" aria-hidden="true"></span>
                            <div class="kas-row__main">
                                <div class="kas-row__title">{{ __('categories.'.$row['code']) }}</div>
                                <div class="kas-muted small">
                                    {{ __('cashflow.share_label', ['percent' => $row['share_percent']]) }} · {{ $changeText }}
                                    @if ($row['previous_total'] !== null)
                                        · {{ __('cashflow.previous_label', ['amount' => Format::rupiah($row['previous_total'])]) }}
                                    @endif
                                </div>
                            </div>
                            <div class="kas-row__amount">{{ Format::rupiah($row['total']) }}</div>
                            @if ($href)<span aria-hidden="true" class="kas-muted">›</span><span class="visually-hidden">{{ __('cashflow.view_transactions') }}</span>@endif
                        @if ($href)</a>@else</div>@endif
                    @empty
                        <div class="kas-empty">{{ __('cashflow.no_expense') }}</div>
                    @endforelse
                </section>
            </div>
        </div>

        {{-- Grafik per minggu (hanya periode bulan) --}}
        @if ($chart && count($chart['labels']) > 0)
            @php
                $max = max(1, ...$chart['income'], ...$chart['expense']);
            @endphp
            <section class="kas-card" aria-labelledby="weekly-title">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h2 id="weekly-title" class="kas-card__title">{{ __('cashflow.weekly_title') }}</h2>
                    <div class="kas-legend">
                        <span><span class="kas-dot" style="background:var(--kas-teal)" aria-hidden="true"></span> {{ __('cashflow.legend_in') }}</span>
                        <span><span class="kas-dot" style="background:#C9C9C7" aria-hidden="true"></span> {{ __('cashflow.legend_out') }}</span>
                    </div>
                </div>
                <div class="kas-bars">
                    @foreach ($chart['labels'] as $i => $label)
                        <div class="kas-bars__group">
                            <div class="kas-bars__pair">
                                <div class="kas-bars__col">
                                    <span class="kas-bars__val">{{ $compact($chart['income'][$i]) }}</span>
                                    <div class="kas-bars__bar kas-bars__bar--in" style="height: {{ round($chart['income'][$i] / $max * 150) }}px"
                                         title="{{ __('cashflow.legend_in') }}: {{ Format::rupiah($chart['income'][$i]) }}"></div>
                                </div>
                                <div class="kas-bars__col">
                                    <span class="kas-bars__val">{{ $compact($chart['expense'][$i]) }}</span>
                                    <div class="kas-bars__bar kas-bars__bar--out" style="height: {{ round($chart['expense'][$i] / $max * 150) }}px"
                                         title="{{ __('cashflow.legend_out') }}: {{ Format::rupiah($chart['expense'][$i]) }}"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex gap-3 mt-2">
                    @foreach ($chart['labels'] as $i => $label)
                        <div class="flex-fill text-center small kas-muted">
                            {{ __('cashflow.week_n', ['n' => $i + 1]) }}
                            <div>{{ DateLabel::range($label, $chart['ends'][$i]) }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection

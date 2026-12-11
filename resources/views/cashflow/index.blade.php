{{--
  Arus Kas. Figma: Desktop — Arus Kas (1:983), HP — Arus Kas (1:479), 03-ArusKas/PilihTanggal (1:3722).
  Data dari CashflowController ($pageData, dokumen 11.4). Gaya: public/css/kas.css bagian "Arus Kas" (kas-cf-*).
--}}
@use('App\Support\Format')
@use('App\Support\DateLabel')
@use('App\Support\Money')

@extends('layouts.app')

@section('title', __('cashflow.title'))

@php
    $d = $pageData;
    $s = $d['summary'];
    $period = $d['period'];
    $cmp = $d['comparison_period'];
    $tab = $d['selected_tab'];
    $rows = $d['category_breakdown'];
    $chart = $d['chart'];
    $updatedAt = DateLabel::dateTime($d['financial_data_updated_at']);

    // Warna dan ikon kategori (sama dengan kartu kategori di Beranda)
    $categoryStyle = [
        'raw_materials' => ['icon' => 'basket', 'color' => '#e0864a', 'track' => '#fbeee6'],
        'salaries' => ['icon' => 'users', 'color' => '#2f8f9d', 'track' => '#e2eff1'],
        'rent' => ['icon' => 'store', 'color' => '#7c6fbf', 'track' => '#edebf6'],
        'utilities' => ['icon' => 'bolt', 'color' => '#d9a82e', 'track' => '#faf3e2'],
        'other_expenses' => ['icon' => 'box', 'color' => '#a3a3a0', 'track' => '#f2f2f2'],
    ];
    $fallbackStyle = ['icon' => 'tag', 'color' => '#a3a3a0', 'track' => '#f2f2f2'];

    // Rupiah bertanda: +Rp8.000.000 / −Rp6.050.000 (tanda minus “−”, dokumen 7.1)
    $signed = function (int $value): string {
        return ($value < 0 ? '−' : '+').Format::rupiah(abs($value));
    };

    // Label periode: "Nov 2026" untuk bulan, "1–7 Des" untuk minggu/rentang
    $periodLabel = $period['type'] === 'month'
        ? Format::date($period['start'], 'M Y')
        : DateLabel::range($period['start'], $period['end']);
    $currentRange = DateLabel::range($period['effective_start'] ?? $period['start'], $period['end']);
    $compareRange = DateLabel::range($cmp['start'], $cmp['end']);
    $footnoteRange = preg_match('/\d{4}/', $compareRange) ? $compareRange : $compareRange.' '.Format::date($cmp['end'], 'Y');

    if ($s !== null) {
        $income = Money::int($s['total_income']);
        $expense = Money::int($s['total_expense']);
        $net = Money::int($s['net_cashflow']);
        $netKey = $net > 0 ? 'surplus_text' : ($net < 0 ? 'deficit_text' : 'even_text');

        // Donat: satu lingkaran SVG per kategori, mulai dari atas searah jarum jam, celah 3 unit antarsegmen.
        $totalExpense = array_sum(array_map(fn ($r) => Money::int($r['total']), $rows));
        $donutRadius = 135;
        $donutLength = 2 * M_PI * $donutRadius;
        $donutGap = count($rows) > 1 ? 3 : 0;
        $donutSegments = [];
        $cursor = $donutGap / 2;
        foreach ($rows as $row) {
            $part = $totalExpense > 0 ? $donutLength * Money::int($row['total']) / $totalExpense : 0;
            $donutSegments[] = [
                'color' => ($categoryStyle[$row['code']] ?? $fallbackStyle)['color'],
                'dash' => max($part - $donutGap, 0.5),
                'offset' => $cursor,
            ];
            $cursor += $part;
        }

        $chartMax = ($chart && count($chart['labels']) > 0) ? max(1, ...$chart['income'], ...$chart['expense']) : 1;
        $rawStep = $chartMax / 5;
        $magnitude = 10 ** floor(log10($rawStep));
        $chartStep = 10 * $magnitude;
        foreach ([1, 2, 2.5, 5, 10] as $niceFactor) {
            if ($niceFactor * $magnitude >= $rawStep) {
                $chartStep = $niceFactor * $magnitude;
                break;
            }
        }
        $chartStep = max(1, (int) round($chartStep));
        $chartTicks = max(1, (int) ceil($chartMax / $chartStep));
        $chartAxisMax = $chartStep * $chartTicks;
    }
@endphp

@section('content')
<div class="kas-cf-page">

    {{-- Judul + pilihan periode --}}
    <div class="kas-cf-head">
        <div class="kas-cf-head__text">
            <h1 class="kas-page-title">{{ __('cashflow.title') }}</h1>
            <p class="kas-page-sub">{{ $updatedAt ? __('cashflow.updated', ['datetime' => $updatedAt]) : __('cashflow.updated_none') }}</p>
        </div>
    </div>

    <div class="kas-card kas-cf-filter">
        <nav class="kas-seg kas-cf-tabs" aria-label="{{ __('cashflow.period_label') }}">
            <a href="{{ route('cashflow.index', ['period' => 'week']) }}" class="kas-seg__item @if ($tab === 'week') is-active @endif" @if ($tab === 'week') aria-current="page" @endif>{{ __('cashflow.week') }}</a>
            <a href="{{ route('cashflow.index') }}" class="kas-seg__item @if ($tab === 'month') is-active @endif" @if ($tab === 'month') aria-current="page" @endif>{{ __('cashflow.month') }}</a>
            <a href="{{ route('cashflow.index', ['period' => 'custom']) }}" class="kas-seg__item @if ($tab === 'custom') is-active @endif"
               data-bs-toggle="modal" data-bs-target="#cashflow-range-modal" @if ($tab === 'custom') aria-current="page" @endif>
                <span class="d-none d-lg-inline">{{ __('cashflow.custom') }}</span><span class="d-lg-none">{{ __('cashflow.custom_short') }}</span>
            </a>
        </nav>
        <span class="kas-cf-filter__range">{{ __('Periode: :range', ['range' => DateLabel::range($period['start'], $period['end'])]) }}</span>
    </div>

    @if ($s === null)
        {{-- Seluruh periode sebelum tanggal mulai catat --}}
        <section class="kas-cf-hero kas-cf-hero--note">
            <img src="{{ asset('images/deco-dots.svg') }}" alt="" class="kas-cf-hero__dots">
            <p class="kas-cf-hero__text">{{ __('cashflow.before_start', ['date' => Format::date($d['opening_date'])]) }}</p>
        </section>
    @else
        {{-- Komputer: ringkasan empat angka + surplus/defisit --}}
        <section class="kas-cf-hero" aria-label="{{ __('cashflow.title') }}">
            <img src="{{ asset('images/deco-dots.svg') }}" alt="" class="kas-cf-hero__dots">
            <span class="kas-cf-hero__title">{{ __('Ringkasan') }}</span>
            <div class="kas-cf-hero__grid">
                <div class="kas-cf-stat">
                    <span class="kas-cf-stat__label">{{ __('cashflow.opening') }}</span>
                    <span class="kas-cf-stat__value kas-amount">{{ Format::rupiah($s['period_opening_balance']) }}</span>
                    <span class="kas-cf-stat__sub">{{ Format::date($period['effective_start']) }}</span>
                </div>
                <span class="kas-cf-hero__divider" aria-hidden="true"></span>
                <div class="kas-cf-stat">
                    <span class="kas-cf-stat__label">{{ __('cashflow.income') }}</span>
                    <span class="kas-cf-stat__value kas-cf-stat__value--in kas-amount">{{ $signed($income) }}</span>
                    <span class="kas-cf-stat__sub">{{ __('cashflow.income_hint') }}</span>
                </div>
                <span class="kas-cf-hero__divider" aria-hidden="true"></span>
                <div class="kas-cf-stat">
                    <span class="kas-cf-stat__label">{{ __('cashflow.expense') }}</span>
                    <span class="kas-cf-stat__value kas-cf-stat__value--out kas-amount">{{ $expense > 0 ? $signed(-$expense) : Format::rupiah(0) }}</span>
                    <span class="kas-cf-stat__sub">{{ __('cashflow.expense_hint', ['count' => count($rows)]) }}</span>
                </div>
                <span class="kas-cf-hero__divider" aria-hidden="true"></span>
                <div class="kas-cf-stat">
                    <span class="kas-cf-stat__label">{{ __('cashflow.closing') }}</span>
                    <span class="kas-cf-stat__value kas-amount">{{ Format::rupiah($s['period_closing_balance']) }}</span>
                    <span class="kas-cf-stat__sub">{{ Format::date($period['end']) }}</span>
                </div>
            </div>
            <div class="kas-cf-hero__foot">
                <span class="kas-tag {{ $net < 0 ? 'kas-tag--danger' : ($net > 0 ? 'kas-tag--safe' : 'kas-tag--neutral') }}">{{ $net < 0 ? __('cashflow.deficit') : ($net > 0 ? __('cashflow.surplus') : __('cashflow.even')) }}</span>
                <p class="kas-cf-hero__text">
                    {{ __('cashflow.'.$netKey, ['amount' => $signed($net)]) }} {{ __('cashflow.not_profit') }}
                    @if ($d['partial'])
                        {{ __('cashflow.calculated_from', ['date' => Format::date($period['effective_start'])]) }}
                    @endif
                </p>
            </div>
        </section>

        {{-- Ponsel: keluar / masuk / selisih --}}
        <div class="kas-cf-mini" aria-label="{{ __('cashflow.title') }}">
            <div class="kas-cf-mini__item">
                <span class="kas-cf-mini__label">{{ __('cashflow.short_out') }}</span>
                <span class="kas-cf-mini__value kas-red kas-amount">{{ Format::rupiah($expense) }}</span>
            </div>
            <div class="kas-cf-mini__item">
                <span class="kas-cf-mini__label">{{ __('cashflow.short_in') }}</span>
                <span class="kas-cf-mini__value kas-green kas-amount">{{ Format::rupiah($income) }}</span>
            </div>
            <div class="kas-cf-mini__item">
                <span class="kas-cf-mini__label">{{ __('cashflow.short_net') }}</span>
                <span class="kas-cf-mini__value kas-amount">{{ $signed($net) }}</span>
            </div>
        </div>

        <div class="kas-cf-row">
            {{-- Donat pengeluaran --}}
            <section class="kas-card kas-cf-donut-card" aria-labelledby="cf-donut-title">
                <div class="kas-cf-card-head kas-cf-desktop">
                    <h2 class="kas-cf-card-title" id="cf-donut-title">{{ __('cashflow.expense_chart_title') }}</h2>
                    <span class="kas-cf-card-meta">{{ $periodLabel }}</span>
                </div>
                <div class="kas-cf-donut">
                    <svg viewBox="0 0 300 300" role="img"
                         aria-label="{{ __('cashflow.expense_chart_title') }}: {{ Format::rupiah($expense) }}">
                        @if ($totalExpense === 0)
                            <circle cx="150" cy="150" r="{{ $donutRadius }}" fill="none" stroke="#efefed" stroke-width="30"/>
                        @endif
                        @foreach ($donutSegments as $seg)
                            <circle cx="150" cy="150" r="{{ $donutRadius }}" fill="none" stroke="{{ $seg['color'] }}" stroke-width="30"
                                    stroke-dasharray="{{ number_format($seg['dash'], 2, '.', '') }} {{ number_format($donutLength, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format(-$seg['offset'], 2, '.', '') }}"
                                    transform="rotate(-90 150 150)"/>
                        @endforeach
                    </svg>
                    <div class="kas-cf-donut__center">
                        <span class="kas-cf-donut__total kas-amount">{{ Format::rupiah($expense) }}</span>
                        <span class="kas-cf-donut__label">{{ __('cashflow.expense_total_label', ['period' => $periodLabel]) }}</span>
                    </div>
                </div>
                @if ($totalExpense === 0)
                    <p class="kas-cf-empty">{{ __('cashflow.no_expense') }}</p>
                @endif
            </section>

            {{-- Ponsel: saldo awal dan akhir --}}
            <section class="kas-cf-balance" aria-label="{{ __('cashflow.opening') }} / {{ __('cashflow.closing') }}">
                <div class="kas-cf-balance__row">
                    <span>{{ __('cashflow.opening_on', ['date' => Format::date($period['effective_start'], 'j M')]) }}</span>
                    <strong class="kas-amount">{{ Format::rupiah($s['period_opening_balance']) }}</strong>
                </div>
                <div class="kas-cf-balance__row">
                    <span>{{ __('cashflow.closing_on', ['date' => Format::date($period['end'], 'j M')]) }}</span>
                    <strong class="kas-amount">{{ Format::rupiah($s['period_closing_balance']) }}</strong>
                </div>
            </section>

            <h2 class="kas-cf-mobile-title">{{ __('cashflow.by_category_mobile') }}</h2>

            {{-- Per kategori + pembanding --}}
            <section class="kas-card kas-cf-cats" aria-labelledby="cf-cats-title">
                <div class="kas-cf-card-head kas-cf-desktop">
                    <h2 class="kas-cf-card-title" id="cf-cats-title">{{ __('cashflow.by_category') }}</h2>
                    <span class="kas-cf-card-meta">{{ __('cashflow.compare_range', ['current' => $currentRange, 'previous' => $compareRange]) }}</span>
                </div>

                @if (count($rows) === 0)
                    <p class="kas-cf-empty">{{ __('cashflow.no_expense') }}</p>
                @endif

                @foreach ($rows as $row)
                    @php
                        $style = $categoryStyle[$row['code']] ?? $fallbackStyle;
                        $status = $row['comparison_status'];
                        $share = (int) round((float) $row['share_percent']);
                        if ($status === 'ok') {
                            $pct = (float) $row['increase_percent'];
                            $key = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');
                            $change = __('cashflow.change.'.$key, ['percent' => (int) round(abs($pct))]);
                            if ($key !== 'flat' && $row['previous_total'] !== null) {
                                $change = __('cashflow.change_from', ['change' => $change, 'amount' => Format::rupiah($row['previous_total'])]);
                            }
                        } else {
                            $change = __('cashflow.change.'.$status);
                        }
                        $name = __('categories.'.$row['code']);
                        // Klik kategori -> daftar transaksi bulan itu (hanya periode bulan, KAS-06)
                        $href = $period['type'] === 'month'
                            ? route('transactions.index', ['month' => substr($period['start'], 0, 7), 'type' => 'out', 'category_id' => $row['category_id']])
                            : null;
                        $tag = $href ? 'a' : 'div';
                    @endphp
                    <{{ $tag }} class="kas-cf-cat" @if ($href) href="{{ $href }}" aria-label="{{ __('cashflow.view_transactions', ['category' => $name]) }}" @endif>
                        <span class="kas-iconbox" style="background: {{ $style['track'] }}; color: {{ $style['color'] }}" aria-hidden="true">
                            <x-icon :name="$style['icon']" :size="20" />
                        </span>
                        <span class="kas-cf-cat__name">{{ $name }}</span>
                        <span class="kas-cf-cat__end">
                            <span class="kas-cf-cat__amount kas-amount">{{ Format::rupiah($row['total']) }}</span>
                            <span class="kas-cf-cat__meta">{{ $share }}% · {{ $change }}</span>
                        </span>
                        @if ($href)
                            <x-icon name="chev-r" :size="18" class="kas-cf-cat__chev" />
                        @endif
                    </{{ $tag }}>
                @endforeach
            </section>
        </div>

        {{-- Ponsel: catatan bawah --}}
        <p class="kas-cf-footnote">
            {{ __('cashflow.footnote', ['range' => $footnoteRange]) }}
            @if ($d['partial'])
                {{ __('cashflow.calculated_from', ['date' => Format::date($period['effective_start'])]) }}
            @endif
        </p>

        {{-- Grafik arus kas: per hari / per minggu / per bulan mengikuti periode --}}
        @if ($chart && count($chart['labels']) > 0 && (array_sum($chart['income']) + array_sum($chart['expense'])) > 0)
            @php
                $chartCount = count($chart['labels']);
                $chartDense = $chartCount > 7;
                $chartLabel = function (int $i) use ($chart) {
                    $start = $chart['labels'][$i];
                    $end = $chart['ends'][$i];
                    if ($chart['mode'] === 'monthly') {
                        $c = \Illuminate\Support\Carbon::parse($start)->locale(app()->getLocale());
                        $full = $start === $c->copy()->startOfMonth()->toDateString() && $end === $c->copy()->endOfMonth()->toDateString();
                        return $full ? $c->translatedFormat('M Y') : DateLabel::range($start, $end);
                    }
                    return DateLabel::range($start, $end);
                };
            @endphp
            <section class="kas-card kas-cf-weekly" aria-labelledby="cf-weekly-title">
                <div class="kas-cf-weekly__head">
                    <h2 class="kas-cf-card-title" id="cf-weekly-title">{{ __('cashflow.chart_title_'.$chart['mode']) }}</h2>
                    <span class="kas-cf-legend"><i class="kas-cf-legend__in" aria-hidden="true"></i>{{ __('cashflow.legend_in') }}</span>
                    <span class="kas-cf-legend"><i class="kas-cf-legend__out" aria-hidden="true"></i>{{ __('cashflow.legend_out') }}</span>
                </div>
                <div class="kas-cf-chart-scroll">
                <div class="kas-cf-chart{{ $chartDense ? ' kas-cf-chart--dense' : '' }}" style="--kas-chart-n: {{ $chartCount }}">
                    <div class="kas-cf-chart__axis" aria-hidden="true">
                        @for ($t = 0; $t <= $chartTicks; $t++)
                            <span style="bottom: {{ number_format($t / $chartTicks * 100, 3, '.', '') }}%">{{ Format::rupiah($t * $chartStep) }}</span>
                        @endfor
                    </div>
                    <div class="kas-cf-chart__plot">
                        @for ($t = 0; $t <= $chartTicks; $t++)
                            <i class="kas-cf-chart__grid" style="bottom: {{ number_format($t / $chartTicks * 100, 3, '.', '') }}%" aria-hidden="true"></i>
                        @endfor
                        @foreach ($chart['labels'] as $i => $label)
                            <div class="kas-cf-chart__group" title="{{ $chartLabel($i) }}">
                                <span class="kas-cf-chart__bar kas-cf-chart__bar--in" style="height: {{ number_format($chart['income'][$i] / $chartAxisMax * 100, 3, '.', '') }}%"
                                      role="img" aria-label="{{ __('cashflow.legend_in') }} {{ $chartLabel($i) }}: {{ Format::rupiah($chart['income'][$i]) }}">
                                    @if ($chart['income'][$i] > 0)<em>{{ Format::rupiah($chart['income'][$i]) }}</em>@endif
                                </span>
                                <span class="kas-cf-chart__bar kas-cf-chart__bar--out" style="height: {{ number_format($chart['expense'][$i] / $chartAxisMax * 100, 3, '.', '') }}%"
                                      role="img" aria-label="{{ __('cashflow.legend_out') }} {{ $chartLabel($i) }}: {{ Format::rupiah($chart['expense'][$i]) }}">
                                    @if ($chart['expense'][$i] > 0)<em>{{ Format::rupiah($chart['expense'][$i]) }}</em>@endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <div class="kas-cf-chart__labels" aria-hidden="true">
                        @foreach ($chart['labels'] as $i => $label)
                            <span>{{ $chartLabel($i) }}</span>
                        @endforeach
                    </div>
                </div>
                </div>
            </section>
        @endif
    @endif
</div>

@include('cashflow._range-modal')
@endsection

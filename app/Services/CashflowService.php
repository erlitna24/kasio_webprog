<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Perhitungan kas bersama (Beranda, Arus Kas, peringatan). Rumus ada di dokumen bagian 4.
 * Satu-satunya sumber hitungan kas adalah tabel transactions (PR2, INV-1).
 * Semua uang dihitung sebagai integer rupiah.
 */
class CashflowService
{
    /** Saldo kas = saldo awal + uang masuk - uang keluar, dari tanggal mulai catat s.d. $asOfDate. */
    public function currentBalance(User $user, CarbonInterface|string $asOfDate): string
    {
        return Money::dec($this->balanceInt($user, $this->ymd($asOfDate)));
    }

    /**
     * Ringkasan satu periode (4.3, 4.6).
     *
     * @return array{summary: ?array, effective_start: ?string, partial: bool, before_start: bool}
     *   summary = 5 key kontrak 11.4 (atau null bila periode seluruhnya sebelum tanggal mulai catat).
     */
    public function periodSummary(User $user, CarbonInterface|string $startDate, CarbonInterface|string $endDate): array
    {
        $profile = $user->businessProfile;
        $openDate = $this->ymd($profile->opening_balance_date);
        $start = $this->ymd($startDate);
        $end = $this->ymd($endDate);

        if ($end < $openDate) {
            return ['summary' => null, 'effective_start' => null, 'partial' => false, 'before_start' => true];
        }

        $effective = max($start, $openDate);

        [$inBefore, $outBefore] = $this->sums($user, $openDate, Carbon::parse($effective)->subDay()->toDateString());
        $opening = Money::int($profile->opening_balance) + $inBefore - $outBefore;

        [$in, $out] = $this->sums($user, $effective, $end);
        $net = $in - $out;

        return [
            'summary' => [
                'period_opening_balance' => Money::dec($opening),
                'total_income' => Money::dec($in),
                'total_expense' => Money::dec($out),
                'net_cashflow' => Money::dec($net),
                'period_closing_balance' => Money::dec($opening + $net),
            ],
            'effective_start' => $effective,
            'partial' => $effective > $start,
            'before_start' => false,
        ];
    }

    /**
     * Rentang pembanding (4.6).
     *
     * @param  'week'|'month'|'custom'  $periodType
     * @return array{type: string, start: string, end: string}
     */
    public function comparisonPeriod(string $periodType, CarbonInterface|string $startDate, CarbonInterface|string $endDate): array
    {
        $s = Carbon::parse($this->ymd($startDate))->startOfDay();
        $e = Carbon::parse($this->ymd($endDate))->startOfDay();

        if ($periodType === 'week') {
            $cs = $s->copy()->subWeek();
            $ce = $e->copy()->subWeek();
        } elseif ($periodType === 'month') {
            $cs = $s->copy()->startOfMonth()->subMonthNoOverflow()->startOfMonth();
            // Bulan lampau (penuh) dibanding bulan sebelumnya penuh.
            $isFullPastMonth = $e->isSameDay($e->copy()->endOfMonth()) && $e->lt(today());
            $ce = $isFullPastMonth
                ? $cs->copy()->endOfMonth()
                : $cs->copy()->day(min($e->day, $cs->daysInMonth));
        } else {
            $length = (int) $s->diffInDays($e) + 1;
            $ce = $s->copy()->subDay();
            $cs = $ce->copy()->subDays($length - 1);
        }

        return ['type' => $periodType, 'start' => $cs->toDateString(), 'end' => $ce->toDateString()];
    }

    /**
     * Rincian pengeluaran per kategori + pembanding (KAS-03, KAS-04).
     * $period butuh 'effective_start' dan 'end'; $comparison butuh 'start' dan 'end'.
     * Hanya kategori yang punya pengeluaran di periode ini; urut terbesar.
     */
    public function categoryBreakdown(User $user, array $period, array $comparison): array
    {
        if (empty($period['effective_start'])) {
            return [];
        }

        $openDate = $this->ymd($user->businessProfile->opening_balance_date);
        $current = $this->expenseByCategory($user, $period['effective_start'], $period['end']);
        $previous = $this->expenseByCategory($user, $comparison['start'], $comparison['end']);
        $insufficient = $comparison['start'] < $openDate;

        $totalAll = array_sum($current);
        $rows = [];

        foreach (Category::where('type', 'out')->get() as $category) {
            $cur = $current[$category->id] ?? 0;
            $prev = $previous[$category->id] ?? 0;

            if ($cur === 0) {
                continue;
            }

            if ($insufficient) {
                $status = 'insufficient_data';
            } elseif ($prev === 0) {
                $status = 'new_expense';
            } else {
                $status = 'ok';
            }

            $rows[] = [
                'category_id' => $category->id,
                'code' => $category->code,
                'total' => Money::dec($cur),
                'share_percent' => $totalAll > 0 ? (int) round($cur / $totalAll * 100) : 0,
                'previous_total' => $status === 'insufficient_data' ? null : Money::dec($prev),
                'increase_percent' => $status === 'ok' ? round(($cur - $prev) / $prev * 100, 2) : null,
                'comparison_status' => $status,
            ];
        }

        usort($rows, fn ($a, $b) => Money::int($b['total']) <=> Money::int($a['total']));

        return $rows;
    }

    /**
     * Kecukupan kas (4.4). Dicek berurutan dari atas.
     *
     * @return array{status: string, days: ?float, days_label: ?string, average_daily_expense: ?string,
     *               window_start: string, window_end: string, explanation: string}
     */
    public function coverage(User $user, CarbonInterface|string $asOfDate): array
    {
        $asOf = $this->ymd($asOfDate);
        $windowStart = Carbon::parse($asOf)->subDays(29)->toDateString();
        $profile = $user->businessProfile;
        $setting = $user->alertSetting;
        $critical = (int) ($setting->critical_days ?? 14);
        $safe = (int) ($setting->safe_days ?? 30);

        $result = [
            'status' => 'insufficient_data',
            'days' => null,
            'days_label' => null,
            'average_daily_expense' => null,
            'window_start' => $windowStart,
            'window_end' => $asOf,
            'explanation' => '',
        ];

        $balance = $this->balanceInt($user, $asOf);

        // 1. Saldo <= 0
        if ($balance <= 0) {
            $result['status'] = 'critical';
            $result['explanation'] = __('dashboard.coverage.critical_zero');

            return $result;
        }

        // 2. Catatan belum mencakup 30 hari
        if ($this->ymd($profile->opening_balance_date) > $windowStart) {
            $result['explanation'] = __('dashboard.coverage.insufficient');

            return $result;
        }

        // 3. Tidak ada pengeluaran 30 hari
        [, $totalOut] = $this->sums($user, $windowStart, $asOf);
        if ($totalOut === 0) {
            $result['status'] = 'no_expenses';
            $result['explanation'] = __('dashboard.coverage.no_expenses');

            return $result;
        }

        // 4. Status dari nilai sebelum pembulatan (bandingkan dengan integer: saldo*30 vs hari*total)
        $scaled = $balance * 30;
        if ($scaled < $critical * $totalOut) {
            $status = 'critical';
        } elseif ($scaled <= $safe * $totalOut) {
            $status = 'warning';
        } else {
            $status = 'safe';
        }

        $days = $scaled / $totalOut;
        $label = $this->daysLabel($days, $critical, $safe);

        $result['status'] = $status;
        $result['days'] = round($days, 1);
        $result['days_label'] = $label;
        $result['average_daily_expense'] = number_format($totalOut / 30, 2, '.', '');
        $result['explanation'] = trans_choice('dashboard.coverage.'.$status, (int) round($days), ['days' => $label]);

        return $result;
    }

    /**
     * Grafik arus kas (KAS-05), satuan mengikuti periode:
     * - Bulan ini: per minggu, tanggal 1–7, 8–14, 15–21, 22–akhir bulan.
     * - Minggu ini: per hari.
     * - Pilih tanggal: ≤ 14 hari per hari; 15–92 hari per 7 hari mulai tanggal awal; lebih panjang per bulan.
     * Dihitung mulai 'effective_start'. Mengembalikan null bila seluruh periode sebelum mulai catat.
     *
     * @return array{mode: 'daily'|'weekly'|'monthly', labels: list<string>, ends: list<string>, income: list<int>, expense: list<int>}|null
     */
    public function periodChart(User $user, array $period): ?array
    {
        if (empty($period['effective_start'])) {
            return null;
        }

        $from = $period['effective_start'];
        $to = $period['end'];
        $type = $period['type'] ?? 'month';
        $buckets = [];

        if ($type === 'month') {
            $mode = 'weekly';
            $monthStart = Carbon::parse($period['start'])->startOfMonth();
            foreach ([[1, 7], [8, 14], [15, 21], [22, $monthStart->daysInMonth]] as [$startDay, $endDay]) {
                $bucketStart = $monthStart->copy()->day($startDay)->toDateString();
                $bucketEnd = min($monthStart->copy()->day($endDay)->toDateString(), $to);
                if ($bucketStart <= $to && $bucketEnd >= $from) {
                    $buckets[] = [$bucketStart, $bucketEnd];
                }
            }
        } else {
            $start = Carbon::parse($from);
            $end = Carbon::parse($to);
            $days = (int) $start->diffInDays($end) + 1;

            if ($type === 'week' || $days <= 14) {
                $mode = 'daily';
                for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                    $buckets[] = [$d->toDateString(), $d->toDateString()];
                }
            } elseif ($days <= 92) {
                $mode = 'weekly';
                for ($d = $start->copy(); $d->lte($end); $d->addDays(7)) {
                    $buckets[] = [$d->toDateString(), min($d->copy()->addDays(6)->toDateString(), $to)];
                }
            } else {
                $mode = 'monthly';
                for ($d = $start->copy(); $d->lte($end); $d = $d->copy()->addMonthNoOverflow()->startOfMonth()) {
                    $buckets[] = [$d->toDateString(), min($d->copy()->endOfMonth()->toDateString(), $to)];
                }
            }
        }

        $daily = [];
        $rows = Transaction::query()
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$from, $to])
            ->groupBy('transaction_date', 'type')
            ->selectRaw('transaction_date, type, SUM(amount) AS total')
            ->get();

        foreach ($rows as $row) {
            $date = $this->ymd($row->transaction_date);
            $daily[$date][$row->type] = ($daily[$date][$row->type] ?? 0) + Money::int($row->total);
        }

        $labels = $ends = $income = $expense = [];

        foreach ($buckets as [$bucketStart, $bucketEnd]) {
            $in = $out = 0;
            foreach ($daily as $date => $sums) {
                if ($date >= $bucketStart && $date <= $bucketEnd) {
                    $in += $sums['in'] ?? 0;
                    $out += $sums['out'] ?? 0;
                }
            }
            $labels[] = $bucketStart;
            $ends[] = $bucketEnd;
            $income[] = $in;
            $expense[] = $out;
        }

        return ['mode' => $mode, 'labels' => $labels, 'ends' => $ends, 'income' => $income, 'expense' => $expense];
    }

    // ------------------------------------------------------------------

    private function ymd(CarbonInterface|\DateTimeInterface|string $date): string
    {
        return Carbon::parse($date)->toDateString();
    }

    private function balanceInt(User $user, string $asOf): int
    {
        $profile = $user->businessProfile;
        [$in, $out] = $this->sums($user, $this->ymd($profile->opening_balance_date), $asOf);

        return Money::int($profile->opening_balance) + $in - $out;
    }

    /** @return array{0: int, 1: int} [uang masuk, uang keluar] untuk rentang inklusif. */
    private function sums(User $user, string $from, string $to): array
    {
        if ($from > $to) {
            return [0, 0];
        }

        $row = Transaction::query()
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$from, $to])
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) AS total_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) AS total_out")
            ->first();

        return [Money::int($row->total_in), Money::int($row->total_out)];
    }

    /** @return array<int,int> category_id => total keluar */
    private function expenseByCategory(User $user, string $from, string $to): array
    {
        if ($from > $to) {
            return [];
        }

        return Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'out')
            ->whereBetween('transaction_date', [$from, $to])
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) AS total')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->category_id => Money::int($r->total)])
            ->all();
    }

    /** Bulat; satu desimal bila dekat ambang (mis. 30,5 hari). */
    private function daysLabel(float $days, int $critical, int $safe): string
    {
        if (abs($days - $critical) < 1 || abs($days - $safe) < 1) {
            return number_format(round($days, 1), 1, app()->getLocale() === 'en' ? '.' : ',', '');
        }

        return (string) (int) round($days);
    }
}

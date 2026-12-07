<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\AlertService;
use App\Services\CashflowService;
use App\Support\DateLabel;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request, CashflowService $cashflow, AlertService $alerts)
    {
        $user = $request->user();
        $profile = $user->businessProfile;
        $today = today();

        // ?month=2026-11 ; default bulan berjalan; bulan di masa depan ditolak (11.5).
        $monthInput = $request->query('month');
        $month = $today->copy()->startOfMonth();

        if ($monthInput !== null && $monthInput !== '') {
            $parsed = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $monthInput)
                ? Carbon::createFromFormat('!Y-m', $monthInput, $today->timezone)
                : null;

            if (! $parsed || $parsed->gt($today)) {
                return redirect()->route('dashboard.index')->with('error', __('dashboard.invalid_month'));
            }

            $month = $parsed->startOfMonth();
        }

        $isCurrentMonth = $month->isSameMonth($today);
        $start = $month->toDateString();
        $end = $isCurrentMonth ? $today->toDateString() : $month->copy()->endOfMonth()->toDateString();

        // Saldo, tagihan, status, dan peringatan selalu terkini; bulan hanya mengatur masuk/keluar/kategori (4.3).
        $summary = $cashflow->periodSummary($user, $start, $end);
        $period = ['type' => 'month', 'start' => $start, 'end' => $end, 'effective_start' => $summary['effective_start']];
        $comparison = $cashflow->comparisonPeriod('month', $start, $end);

        [$outstanding, $overdue] = $this->invoiceTotals($user, $today->toDateString());

        $setting = $user->alertSetting;

        $pageData = [
            'current_balance' => $cashflow->currentBalance($user, $today),
            'period' => $period,
            'comparison_period' => $comparison,
            'total_income' => $summary['summary']['total_income'] ?? null,
            'total_expense' => $summary['summary']['total_expense'] ?? null,
            'outstanding_total' => Money::dec($outstanding),
            'overdue_total' => Money::dec($overdue),
            'financial_data_updated_at' => $profile->financial_data_updated_at
                ? Carbon::parse($profile->financial_data_updated_at)->toDateTimeString()
                : null,
            'coverage' => $cashflow->coverage($user, $today),
            'category_breakdown' => $cashflow->categoryBreakdown($user, $period, $comparison),
            'recent_transactions' => $this->recentTransactions($user),
            'alerts' => $alerts->activeAlerts($user, $today),
            'alert_settings' => [
                'expense_increase_threshold' => $this->trimDecimal((string) ($setting->expense_increase_threshold ?? '20')),
                'critical_days' => (int) ($setting->critical_days ?? 14),
                'safe_days' => (int) ($setting->safe_days ?? 30),
            ],
            'partial' => $summary['partial'],
            'month_options' => $this->monthOptions($profile->opening_balance_date, $today),
        ];

        return view('dashboard.index', ['pageData' => $pageData]);
    }

    /** @return array{0:int,1:int} [total sisa belum lunas, bagian yang telat] */
    private function invoiceTotals($user, string $today): array
    {
        $outstanding = 0;
        $overdue = 0;

        // Wajib memakai method model Invoice (11.3); tidak ada rumus sisa/telat kedua.
        foreach ($user->invoices()->withPaidAmount()->open()->get() as $invoice) {
            $remaining = Money::int($invoice->remainingAmount());
            $outstanding += $remaining;

            if ($invoice->statusOn($today) === 'overdue') {
                $overdue += $remaining;
            }
        }

        return [$outstanding, $overdue];
    }

    private function recentTransactions($user): array
    {
        return Transaction::query()
            ->where('user_id', $user->id)
            ->with(['category', 'invoicePayment.invoice'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (Transaction $t) {
                $invoice = $t->invoicePayment?->invoice;

                return [
                    'id' => $t->id,
                    'type' => $t->type,
                    'amount' => Money::dec(Money::int($t->amount)),
                    'transaction_date' => Carbon::parse($t->transaction_date)->toDateString(),
                    'category' => ['id' => $t->category->id, 'code' => $t->category->code],
                    'description' => $t->description,
                    'invoice' => $invoice ? [
                        'id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'customer_name' => $invoice->customer_name,
                        'payment_note' => $t->invoicePayment->note,
                    ] : null,
                ];
            })
            ->all();
    }

    /** Pilihan bulan: dari bulan berjalan mundur sampai bulan tanggal mulai catat (maks. 36). */
    private function monthOptions($openingDate, Carbon $today): array
    {
        $options = [];
        $cursor = $today->copy()->startOfMonth();
        $first = Carbon::parse($openingDate)->startOfMonth();

        while ($cursor->gte($first) && count($options) < 36) {
            $options[] = ['value' => $cursor->format('Y-m'), 'label' => DateLabel::month($cursor->toDateString())];
            $cursor->subMonthNoOverflow();
        }

        return $options;
    }

    private function trimDecimal(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}

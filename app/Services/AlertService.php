<?php

namespace App\Services;

use App\Models\User;
use App\Support\Format;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Peringatan "Perlu dicek" (4.7).
 * Urutan: kas kritis -> tagihan paling lama telat -> kenaikan terbesar.
 * Peringatan dihitung ulang tiap dipanggil, jadi hilang sendiri saat kondisinya tidak terpenuhi.
 */
class AlertService
{
    public function __construct(private CashflowService $cashflow)
    {
    }

    public function activeAlerts(User $user, CarbonInterface|string $asOfDate): array
    {
        $today = Carbon::parse($asOfDate)->toDateString();

        return array_merge(
            $this->cashCritical($user, $today),
            $this->overdueInvoices($user, $today),
            $this->expenseIncreases($user, $today),
        );
    }

    private function cashCritical(User $user, string $today): array
    {
        $coverage = $this->cashflow->coverage($user, $today);

        if ($coverage['status'] !== 'critical') {
            return [];
        }

        $description = $coverage['days'] !== null
            ? trans_choice('alerts.cash_critical_days', (int) round($coverage['days']), ['days' => $coverage['days_label']])
            : __('alerts.cash_critical_empty');

        return [[
            'key' => 'cash_critical',
            'type' => 'cash_critical',
            'severity' => 'danger',
            'title' => __('alerts.cash_critical_title'),
            'description' => $description,
            'related_id' => null,
            'action_label' => __('alerts.view_details'),
            'action_url' => route('cashflow.index', [], false),
        ]];
    }

    private function overdueInvoices(User $user, string $today): array
    {
        // Rumus sisa/telat hanya ada di model Invoice (11.3); jangan ditulis ulang di sini.
        $invoices = $user->invoices()->withPaidAmount()->overdue($today)->get()
            ->filter(fn ($invoice) => $invoice->statusOn($today) === 'overdue')
            ->sort(fn ($a, $b) => [Carbon::parse($a->due_date)->toDateString(), $a->id]
                <=> [Carbon::parse($b->due_date)->toDateString(), $b->id])
            ->values();

        $alerts = [];
        $todayDate = Carbon::parse($today)->startOfDay();

        foreach ($invoices as $invoice) {
            $due = Carbon::parse($invoice->due_date)->startOfDay();
            $daysLate = (int) $due->diffInDays($todayDate);

            $alerts[] = [
                'key' => 'invoice_overdue:'.$invoice->id,
                'type' => 'invoice_overdue',
                'severity' => 'danger',
                'title' => trans_choice('alerts.invoice_overdue_title', $daysLate, [
                    'name' => $invoice->customer_name,
                    'days' => $daysLate,
                ]),
                'description' => __('alerts.invoice_overdue_detail', [
                    'amount' => Format::rupiah($invoice->remainingAmount()),
                    'date' => Format::date($due),
                ]),
                'related_id' => $invoice->id,
                'action_label' => __('alerts.view_invoice'),
                'action_url' => route('invoices.show', $invoice->id, false),
            ];
        }

        return $alerts;
    }

    private function expenseIncreases(User $user, string $today): array
    {
        $start = Carbon::parse($today)->startOfMonth()->toDateString();
        $summary = $this->cashflow->periodSummary($user, $start, $today);

        if ($summary['effective_start'] === null) {
            return [];
        }

        $period = ['type' => 'month', 'start' => $start, 'end' => $today, 'effective_start' => $summary['effective_start']];
        $comparison = $this->cashflow->comparisonPeriod('month', $start, $today);

        // Ambang dalam per-seratus persen agar perbandingan "lebih dari" tepat (20% persis tidak memicu).
        $threshold = (int) round(((float) ($user->alertSetting->expense_increase_threshold ?? 20)) * 100);
        $rangeLabel = \App\Support\DateLabel::range($comparison['start'], $comparison['end']);

        $alerts = [];

        foreach ($this->cashflow->categoryBreakdown($user, $period, $comparison) as $row) {
            if ($row['comparison_status'] !== 'ok') {
                continue; // data pembanding belum cukup / pengeluaran baru: tidak memicu peringatan
            }

            $current = Money::int($row['total']);
            $previous = Money::int($row['previous_total']);

            if (($current - $previous) * 10000 <= $threshold * $previous) {
                continue;
            }

            $percent = (float) $row['increase_percent'];
            $shown = (int) round($percent);
            // Hindari "naik 20%" untuk ambang 20% bila nilai aslinya sedikit di atasnya.
            $percentLabel = $shown * 100 <= $threshold
                ? number_format($percent, 1, app()->getLocale() === 'en' ? '.' : ',', '')
                : (string) $shown;

            $alerts[] = [
                'key' => 'expense_increase:'.$row['category_id'],
                'type' => 'expense_increase',
                'severity' => 'warning',
                'title' => __('alerts.expense_increase_title', [
                    'category' => __('categories.'.$row['code']),
                    'percent' => $percentLabel,
                ]),
                'description' => __('alerts.expense_increase_detail', [
                    'current' => Format::rupiah($row['total']),
                    'previous' => Format::rupiah($row['previous_total']),
                    'range' => $rangeLabel,
                ]),
                'related_id' => $row['category_id'],
                'action_label' => __('alerts.view_details'),
                'action_url' => route('transactions.index', ['month' => substr($start, 0, 7), 'type' => 'out', 'category_id' => $row['category_id']], false),
                '_sort' => $percent,
            ];
        }

        usort($alerts, fn ($a, $b) => $b['_sort'] <=> $a['_sort']);

        return array_map(function ($alert) {
            unset($alert['_sort']);

            return $alert;
        }, $alerts);
    }
}

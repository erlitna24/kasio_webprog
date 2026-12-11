<?php

namespace App\Http\Controllers;

use App\Services\CashflowService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class CashflowController extends Controller
{
    public function index(Request $request, CashflowService $cashflow)
    {
        $user = $request->user();
        $profile = $user->businessProfile;
        $today = today();
        $openDate = Carbon::parse($profile->opening_balance_date)->startOfDay();

        $type = in_array($request->query('period'), ['week', 'month', 'custom'], true)
            ? $request->query('period')
            : 'month';

        $validator = null;
        $openRangeModal = false;

        // "Pilih tanggal" tanpa tanggal (mis. JavaScript mati): tampilkan bulan ini dan buka popup tanpa pesan error.
        if ($type === 'custom' && ! $request->filled('start_date') && ! $request->filled('end_date')) {
            $type = 'month';
            $openRangeModal = true;
        }

        if ($type === 'custom') {
            // Figma 03-ArusKas/PilihTanggal: rentang harus di antara tanggal mulai catat dan hari ini (dokumen 6.6).
            $between = __('cashflow.date_between', ['start' => $openDate->format('d/m/Y')]);
            $validator = Validator::make($request->query(), [
                'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$openDate->toDateString(), 'before_or_equal:today'],
                'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$openDate->toDateString(), 'before_or_equal:today', 'after_or_equal:start_date'],
            ], [
                'start_date.required' => __('cashflow.date_required'),
                'end_date.required' => __('cashflow.date_required'),
                'start_date.date_format' => __('cashflow.date_required'),
                'end_date.date_format' => __('cashflow.date_required'),
                'start_date.after_or_equal' => $between,
                'start_date.before_or_equal' => $between,
                'end_date.before_or_equal' => $between,
                'end_date.after_or_equal' => __('cashflow.range_reversed'),
            ], [
                'start_date' => __('cashflow.start_date'),
                'end_date' => __('cashflow.end_date'),
            ]);

            // Pesan "harus antara" lebih tepat daripada "terbalik" bila tanggal akhir sebelum tanggal mulai catat.
            $validator->after(function ($v) use ($request, $openDate, $between) {
                $end = $request->query('end_date');
                if (is_string($end) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) && $end < $openDate->toDateString()) {
                    $v->errors()->forget('end_date');
                    $v->errors()->add('end_date', $between);
                }
            });

            if ($validator->fails()) {
                // Tampilkan periode bawaan; popup dibuka lagi dengan pesan dekat isian (11.5, 6.6).
                $start = $today->copy()->startOfMonth();
                $end = $today->copy();
                $periodType = 'month';
                $openRangeModal = true;
            } else {
                $start = Carbon::parse($request->query('start_date'))->startOfDay();
                $end = Carbon::parse($request->query('end_date'))->startOfDay();
                $periodType = 'custom';
            }
        } elseif ($type === 'week') {
            $start = $today->copy()->startOfWeek(CarbonInterface::MONDAY);
            $end = $today->copy();
            $periodType = 'week';
        } else {
            $start = $today->copy()->startOfMonth();
            $end = $today->copy();
            $periodType = 'month';
        }

        $summary = $cashflow->periodSummary($user, $start, $end);
        $period = [
            'type' => $periodType,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'effective_start' => $summary['effective_start'],
        ];
        $comparison = $cashflow->comparisonPeriod($periodType, $start, $end);

        $pageData = [
            'period' => $period,
            'comparison_period' => $comparison,
            'summary' => $summary['summary'],
            'partial' => $summary['partial'],
            'opening_date' => $openDate->toDateString(),
            'category_breakdown' => $cashflow->categoryBreakdown($user, $period, $comparison),
            'chart' => $cashflow->periodChart($user, $period),
            'financial_data_updated_at' => $profile->financial_data_updated_at
                ? Carbon::parse($profile->financial_data_updated_at)->toDateTimeString()
                : null,
            'selected_tab' => $openRangeModal ? 'custom' : $type, // tab yang diklik pengguna
            'open_range_modal' => $openRangeModal,
        ];

        $view = view('cashflow.index', ['pageData' => $pageData]);

        return $validator && $validator->fails() ? $view->withErrors($validator, 'cashflow') : $view;
    }
}

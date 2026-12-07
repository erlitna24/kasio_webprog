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

        $type = in_array($request->query('period'), ['week', 'month', 'custom'], true)
            ? $request->query('period')
            : 'month';

        $validator = null;

        if ($type === 'custom') {
            $validator = Validator::make($request->query(), [
                'start_date' => ['required', 'date_format:Y-m-d'],
                'end_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:start_date'],
            ], [
                'start_date.required' => __('cashflow.date_required'),
                'end_date.required' => __('cashflow.date_required'),
                'start_date.date_format' => __('cashflow.date_required'),
                'end_date.date_format' => __('cashflow.date_required'),
                'end_date.before_or_equal' => __('cashflow.end_future'),
                'end_date.after_or_equal' => __('cashflow.range_reversed'),
            ], [
                'start_date' => __('cashflow.start_date'),
                'end_date' => __('cashflow.end_date'),
            ]);

            if ($validator->fails()) {
                // Tampilkan halaman dengan periode bawaan + pesan error dekat isian (11.5, 6.6).
                $start = $today->copy()->startOfMonth();
                $end = $today->copy();
                $periodType = 'month';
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
            'opening_date' => Carbon::parse($profile->opening_balance_date)->toDateString(),
            'category_breakdown' => $cashflow->categoryBreakdown($user, $period, $comparison),
            'chart' => $cashflow->weeklyChart($user, $period),
            'financial_data_updated_at' => $profile->financial_data_updated_at
                ? Carbon::parse($profile->financial_data_updated_at)->toDateTimeString()
                : null,
            'selected_tab' => $type, // tab yang diklik pengguna (tetap 'custom' walau tanggal salah)
        ];

        $view = view('cashflow.index', ['pageData' => $pageData]);

        return $validator && $validator->fails() ? $view->withErrors($validator, 'cashflow') : $view;
    }
}

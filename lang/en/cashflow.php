<?php

return [
    'title' => 'Cashflow',
    'subtitle' => 'Where money comes from, where money goes.',
    'updated' => 'Last updated: :datetime',
    'updated_none' => 'Last updated: none yet',

    'period_label' => 'Period',
    'week' => 'This week',
    'month' => 'This month',
    'custom' => 'Select dates',
    'custom_short' => 'Custom',

    // Select dates modal
    'range_title' => 'Select dates',
    'range_subtitle' => 'View cashflow for a specific date range.',
    'start_date' => 'Start date',
    'end_date' => 'End date',
    'apply' => 'Apply',
    'cancel' => 'Cancel',
    'close' => 'Close',
    'date_required' => 'Please enter valid dates.',
    'date_between' => 'Date must be between :start and today.',
    'end_future' => 'Date must be between :start and today.',
    'range_reversed' => 'End date cannot be earlier than start date.',

    // Summary
    'opening' => 'Opening balance',
    'income' => 'Money in',
    'income_hint' => 'all money in',
    'expense' => 'Money out',
    'expense_hint' => 'from :count categories',
    'closing' => 'Closing balance',
    'opening_on' => 'Opening balance · :date',
    'closing_on' => 'Closing balance · :date',
    'calculated_from' => 'Calculated from :date.',
    'before_start' => 'This period is completely before the recording start date (:date), so there are no figures yet.',
    'surplus' => 'Cash surplus',
    'deficit' => 'Cash deficit',
    'even' => 'Break-even',
    'surplus_text' => ':amount — money in is greater than money out.',
    'deficit_text' => ':amount — money out is greater than money in.',
    'even_text' => ':amount — money in equals money out.',
    'not_profit' => 'This is net cashflow, not business profit.',

    // Mobile summary
    'short_out' => 'Out',
    'short_in' => 'In',
    'short_net' => 'Net',
    'footnote' => 'This is net cashflow, not business profit. Compared to: :range.',

    // Donut chart
    'expense_chart_title' => 'Expenses',
    'expense_total_label' => 'out · :period',
    'no_expense' => 'No expenses in this period.',

    // By category
    'by_category' => 'By category',
    'by_category_mobile' => 'Expenses by category',
    'compare_range' => ':current vs :previous',
    'compared_to' => 'compared to :range',
    'share_label' => ':percent% of total',
    'previous_label' => 'Previous: :amount',
    'change' => [
        'up' => 'up :percent%',
        'down' => 'down :percent%',
        'flat' => 'unchanged',
        'new_expense' => 'New expense',
        'insufficient_data' => 'Not enough comparison data',
    ],
    'change_from' => ':change from :amount',
    'view_transactions' => 'View :category transactions',

    // Weekly chart
    'weekly_title' => 'Weekly',
    'chart_title_daily' => 'Daily',
    'chart_title_weekly' => 'Weekly',
    'chart_title_monthly' => 'Monthly',
    'week_n' => 'Week :n',
    'legend_in' => 'In',
    'legend_out' => 'Out',
];
{{-- Badge status + jatuh tempo di popup Detail (Figma DetailModal). --}}
@use('App\Support\Format')
@php
    $due = $invoice['due_date'] ? Format::date($invoice['due_date']) : null;
    [$variant, $label] = match ($invoice['due_state']) {
        'overdue' => ['danger', __('invoices.tag.overdue', ['days' => $invoice['days_overdue']])],
        'today' => ['warning', __('invoices.tag.today')],
        'soon' => ['warning', __('invoices.tag.soon', ['days' => $invoice['days_until_due']])],
        'later' => ['neutral', __('invoices.tag.later')],
        'paid' => ['safe', __('invoices.tag.paid')],
        default => ['neutral', __('invoices.tag.no_due')],
    };
@endphp
<div class="kas-inv-status">
    <span class="kas-tag kas-tag--{{ $variant }}">{{ $label }}</span>
    @if ($due)<span>{{ __('invoices.detail.due_on', ['date' => $due]) }}</span>@endif
</div>

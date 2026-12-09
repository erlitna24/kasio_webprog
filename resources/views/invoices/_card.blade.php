{{-- Kartu tagihan (Figma "Bill Card"). Banner: telat merah, dekat jatuh tempo kuning, lunas hijau, lainnya netral. --}}
@use('App\Support\Format')
@php
    $words = preg_split('/\s+/', trim($invoice['customer_name']));
    $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
    $state = $invoice['due_state'];
    $isPaid = $state === 'paid';
    $dueDate = $invoice['due_date'] ? Format::date($invoice['due_date'], 'j M') : null;
    $banner = match ($state) {
        'overdue' => ['danger', __('invoices.due.overdue', ['days' => $invoice['days_overdue'], 'date' => $dueDate])],
        'today' => ['warning', __('invoices.due.today', ['date' => $dueDate])],
        'soon' => ['warning', __('invoices.due.soon', ['days' => $invoice['days_until_due'], 'date' => $dueDate])],
        'later' => ['neutral', __('invoices.due.later', ['date' => $dueDate])],
        'paid' => ['safe', __('invoices.due.paid', ['date' => Format::date($invoice['last_payment_date'], 'j M')])],
        default => ['neutral', __('invoices.due.no_due')],
    };
    $detailUrl = route('invoices.show', ['invoice' => $invoice['id']] + $statusQuery);
@endphp
<article class="kas-card kas-bill">
    <div class="kas-bill__body">
        <div class="kas-bill__head">
            <span class="kas-iconbox kas-bill__initials" aria-hidden="true">{{ $initials }}</span>
            <span class="kas-row__main">
                <span class="kas-bill__name">{{ $invoice['customer_name'] }}</span>
                <span class="kas-row__sub">{{ $invoice['description'] ?: Format::date($invoice['invoice_date']) }}</span>
            </span>
        </div>
        <div class="kas-bill__amount">
            <span class="kas-bill__remaining kas-amount">{{ Format::rupiah($invoice['remaining_amount']) }}</span>
            <span class="kas-bill__of">{{ __('invoices.card.remaining_of', ['total' => Format::rupiah($invoice['total_amount'])]) }}</span>
        </div>
        <div class="kas-bill__progress" role="progressbar" aria-valuenow="{{ $invoice['paid_percent'] }}" aria-valuemin="0" aria-valuemax="100"
             aria-label="{{ __('invoices.card.progress', ['percent' => $invoice['paid_percent']]) }}">
            <span style="width: {{ $invoice['paid_percent'] }}%"></span>
        </div>
        <div class="kas-bill__paid">
            <span>{{ __('invoices.card.paid', ['amount' => Format::rupiah($invoice['paid_amount'])]) }}</span>
            <span>{{ $invoice['paid_percent'] }}%</span>
        </div>
        <div class="kas-bill__actions">
            @unless ($isPaid)
                <a href="{{ route('invoices.show', ['invoice' => $invoice['id'], 'modal' => 'payment_create'] + $statusQuery) }}" class="kas-btn kas-btn--primary">{{ __('invoices.card.record_payment') }}</a>
            @endunless
            <a href="{{ $detailUrl }}" class="kas-btn kas-btn--soft @if ($isPaid) kas-btn--block @endif"
               aria-label="{{ __('invoices.card.detail') }} {{ $invoice['customer_name'] }}">{{ __('invoices.card.detail') }}</a>
        </div>
    </div>
    <div class="kas-bill__banner kas-bill__banner--{{ $banner[0] }}">
        <x-icon :name="$isPaid ? 'check' : 'clock'" :size="16" />{{ $banner[1] }}
    </div>
</article>

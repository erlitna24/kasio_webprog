{{--
  Figma 04-Tagihan/NewModal, DetailModal, PaymentModal, DeletePayment, DeleteInvoice, DeleteRejected.
  Dibuka server lewat $pageData['modal'] (dokumen 11.7), jadi tetap jalan tanpa JavaScript.
  Ponsel: popup muncul dari bawah (gaya .kas-modal di kas.css).
  ?from=detail = dibuka dari Detail, jadi Batal kembali ke Detail; selain itu kembali ke daftar.
--}}
@use('App\Support\Format')
@use('Illuminate\Support\Str')
@php
    $modal = $pageData['modal'];
    $sel = $pageData['selected_invoice'];
    $inv = $sel['invoice'] ?? null;
    $today = $pageData['today'];
    $statusQuery = $pageData['filters']['status'] === 'open' ? [] : ['status' => $pageData['filters']['status']];
    $listUrl = route('invoices.index', $statusQuery);
    $fromDetail = request()->query('from') === 'detail';
    $detailUrl = $inv ? route('invoices.show', ['invoice' => $inv['id']] + $statusQuery) : $listUrl;
    $backUrl = $fromDetail ? $detailUrl : $listUrl;
    $withFrom = $statusQuery + ['from' => 'detail'];
@endphp

@if ($modal)
    @php
        $sizes = ['create' => 'kas-modal--wide', 'detail' => 'kas-modal--md', 'payment_create' => 'kas-modal--sm'];
    @endphp
    <style>body { overflow: hidden; }</style>
    <div class="modal-backdrop show"></div>
    <div class="modal kas-modal {{ $sizes[$modal] ?? '' }} d-block" tabindex="-1" role="dialog" aria-modal="true"
         aria-labelledby="invoice-modal-title" data-kas-static-modal data-kas-close-url="{{ $listUrl }}">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

        @if ($modal === 'create')
            {{-- ===== Tagihan baru ===== --}}
            @php
                $bag = $errors->getBag('invoice');
                $err = fn (string $key) => $bag->first($key) ?: null;
            @endphp
            <form method="POST" action="{{ route('invoices.store', $statusQuery) }}" class="modal-content" novalidate>
                @csrf
                <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) Str::uuid()) }}">
                <input type="hidden" name="initial_payment_key" value="{{ old('initial_payment_key', (string) Str::uuid()) }}">
                <div class="kas-modal__head">
                    <div class="flex-grow-1">
                        <h2 class="kas-modal__title" id="invoice-modal-title">{{ __('invoices.form.title') }}</h2>
                        <p class="kas-modal__sub">{{ __('invoices.form.subtitle') }}</p>
                    </div>
                    <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                </div>

                @if ($bag->has('submission_key'))
                    <div class="kas-alert kas-alert--danger">{{ $bag->first('submission_key') }}</div>
                @endif

                <div class="kas-inv-form">
                    <x-field for="inv-customer" :label="__('invoices.form.customer_name')" :error="$err('customer_name')" required>
                        <input type="text" id="inv-customer" name="customer_name" class="kas-input" maxlength="150" required autocomplete="off"
                               value="{{ old('customer_name') }}" @if ($err('customer_name')) aria-invalid="true" aria-describedby="inv-customer-error" @endif>
                    </x-field>
                    <x-field for="inv-phone" :label="__('invoices.form.customer_phone')" :error="$err('customer_phone')">
                        <input type="tel" id="inv-phone" name="customer_phone" class="kas-input" maxlength="25" inputmode="tel" autocomplete="off"
                               value="{{ old('customer_phone') }}" @if ($err('customer_phone')) aria-invalid="true" aria-describedby="inv-phone-error" @endif>
                    </x-field>

                    <x-field for="inv-date" :label="__('invoices.form.invoice_date')" :error="$err('invoice_date')" icon="calendar" required>
                        <input type="date" id="inv-date" name="invoice_date" class="kas-input" required
                               min="{{ $pageData['opening_balance_date'] }}" max="{{ $today }}" value="{{ old('invoice_date', $today) }}">
                    </x-field>
                    <x-field for="inv-due" :label="__('invoices.form.due_date')" :error="$err('due_date')" :help="__('invoices.form.due_help')" icon="calendar">
                        <input type="date" id="inv-due" name="due_date" class="kas-input" min="{{ $pageData['opening_balance_date'] }}" value="{{ old('due_date') }}">
                    </x-field>

                    <x-money-input name="total_amount" id="inv-total" :label="__('invoices.form.total_amount')" :value="old('total_amount')" :error="$err('total_amount')" />
                    <x-field for="inv-desc" :label="__('invoices.form.description')" :error="$err('description')">
                        <input type="text" id="inv-desc" name="description" class="kas-input" maxlength="255" value="{{ old('description') }}">
                    </x-field>

                    <p class="kas-inv-form__section">{{ __('invoices.form.down_payment_section') }}</p>

                    <x-money-input name="initial_payment_amount" id="inv-dp" :label="__('invoices.form.down_payment')" :required="false"
                                   :value="old('initial_payment_amount')" :error="$err('initial_payment_amount')" :help="__('invoices.form.down_payment_help')" />
                    <x-field for="inv-dp-date" :label="__('invoices.form.received_date')" :error="$err('initial_payment_date')" icon="calendar">
                        <input type="date" id="inv-dp-date" name="initial_payment_date" class="kas-input"
                               min="{{ $pageData['opening_balance_date'] }}" max="{{ $today }}" value="{{ old('initial_payment_date') ?: $today }}">
                    </x-field>
                </div>

                <p class="kas-inv-form__note">{{ __('invoices.form.old_invoice_note') }}</p>

                <div class="kas-modal__foot">
                    <span class="kas-spacer"></span>
                    <a href="{{ $listUrl }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
                    <button type="submit" class="kas-btn kas-btn--primary" data-kas-busy="{{ __('Menyimpan…') }}">{{ __('invoices.form.submit') }}</button>
                </div>
            </form>

        @elseif ($inv && $modal === 'detail')
            {{-- ===== Detail ===== --}}
            <div class="modal-content">
                <div class="kas-modal__head">
                    <div class="flex-grow-1 min-w-0">
                        <h2 class="kas-modal__title" id="invoice-modal-title">{{ $inv['customer_name'] }}</h2>
                        <p class="kas-modal__sub kas-inv-number">{{ $inv['invoice_number'] }}@if ($inv['customer_phone']) · {{ $inv['customer_phone'] }}@endif</p>
                    </div>
                    <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                </div>

                @include('invoices._status-tag', ['invoice' => $inv])

                <div class="kas-inv-stats">
                    <div><span>{{ __('invoices.detail.total') }}</span><strong class="kas-amount">{{ Format::rupiah($inv['total_amount']) }}</strong></div>
                    <div><span>{{ __('invoices.detail.paid') }}</span><strong class="kas-amount">{{ Format::rupiah($inv['paid_amount']) }}</strong></div>
                    <div><span>{{ __('invoices.detail.remaining') }}</span><strong class="kas-amount @if ($inv['status'] !== 'paid') kas-red @endif">{{ Format::rupiah($inv['remaining_amount']) }}</strong></div>
                </div>

                <dl class="kas-dl">
                    <div class="kas-dl__row"><dt>{{ __('invoices.detail.invoice_date') }}</dt><dd>{{ Format::date($inv['invoice_date']) }}</dd></div>
                    @if ($inv['description'])
                        <div class="kas-dl__row"><dt>{{ __('invoices.detail.description') }}</dt><dd>{{ $inv['description'] }}</dd></div>
                    @endif
                </dl>

                <div>
                    <h3 class="kas-inv-history__title">{{ __('invoices.detail.history') }}</h3>
                    @if (count($sel['payments']) === 0)
                        <p class="kas-help m-0">{{ __('invoices.detail.no_payments') }}</p>
                    @else
                        <ul class="kas-inv-history">
                            @foreach ($sel['payments'] as $p)
                                <li>
                                    <span class="kas-row__main">
                                        <span class="kas-amount">{{ Format::rupiah($p['amount']) }}</span>
                                        <span class="kas-row__sub">{{ Format::date($p['payment_date']) }}@if ($p['note']) · {{ $p['note'] }}@endif</span>
                                    </span>
                                    <a href="{{ route('invoices.show', ['invoice' => $inv['id'], 'modal' => 'payment_delete', 'payment' => $p['id']] + $withFrom) }}"
                                       class="kas-inv-history__delete" aria-label="{{ __('invoices.delete_payment.title', ['amount' => Format::rupiah($p['amount'])]) }}">
                                        <x-icon name="trash" :size="14" />{{ __('invoices.detail.delete_payment') }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="kas-modal__foot">
                    <a href="{{ route('invoices.show', ['invoice' => $inv['id'], 'modal' => 'delete'] + $withFrom) }}" class="kas-btn kas-btn--soft-danger">{{ __('invoices.detail.delete_invoice') }}</a>
                    <span class="kas-spacer"></span>
                    @if ($inv['status'] !== 'paid')
                        <a href="{{ route('invoices.show', ['invoice' => $inv['id'], 'modal' => 'payment_create'] + $withFrom) }}" class="kas-btn kas-btn--primary">{{ __('invoices.card.record_payment') }}</a>
                    @endif
                </div>
            </div>

        @elseif ($inv && $modal === 'payment_create')
            {{-- ===== Catat pembayaran ===== --}}
            @php
                $bag = $errors->getBag('payment');
                $err = fn (string $key) => $bag->first($key) ?: null;
                $actionQuery = $statusQuery + ($fromDetail ? ['from' => 'detail'] : []);
            @endphp
            <form method="POST" action="{{ route('invoice-payments.store', ['invoice' => $inv['id']] + $actionQuery) }}" class="modal-content" novalidate>
                @csrf
                <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) Str::uuid()) }}">
                <div class="kas-modal__head">
                    <div class="flex-grow-1 min-w-0">
                        <h2 class="kas-modal__title" id="invoice-modal-title">{{ __('invoices.payment.title') }}</h2>
                        <p class="kas-modal__sub kas-inv-number">{{ $inv['customer_name'] }} · {{ $inv['invoice_number'] }}</p>
                    </div>
                    <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                </div>

                @if ($bag->has('submission_key'))
                    <div class="kas-alert kas-alert--danger">{{ $bag->first('submission_key') }}</div>
                @endif

                <div class="kas-inv-remaining">
                    <span>{{ __('invoices.payment.remaining') }}</span>
                    <strong class="kas-amount">{{ Format::rupiah($inv['remaining_amount']) }}</strong>
                </div>

                <x-money-input name="amount" id="pay-amount" :label="__('invoices.payment.amount')" :value="old('amount')" :error="$err('amount')" />
                <x-field for="pay-date" :label="__('invoices.payment.date')" :error="$err('payment_date')" icon="calendar" required>
                    <input type="date" id="pay-date" name="payment_date" class="kas-input" required
                           min="{{ $inv['invoice_date'] }}" max="{{ $today }}" value="{{ old('payment_date', $today) }}">
                </x-field>
                <x-field for="pay-note" :label="__('invoices.payment.note')" :error="$err('note')" :help="__('invoices.payment.note_help')">
                    <input type="text" id="pay-note" name="note" class="kas-input" maxlength="255"
                           placeholder="{{ __('invoices.payment.note_placeholder') }}" value="{{ old('note') }}">
                </x-field>

                <div class="kas-modal__foot">
                    <span class="kas-spacer"></span>
                    <a href="{{ $backUrl }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
                    <button type="submit" class="kas-btn kas-btn--primary" data-kas-busy="{{ __('Menyimpan…') }}">{{ __('invoices.payment.submit') }}</button>
                </div>
            </form>

        @elseif ($inv && $modal === 'payment_delete' && $pageData['selected_payment'])
            {{-- ===== Hapus pembayaran ===== --}}
            @php
                $pay = $pageData['selected_payment'];
            @endphp
            <form method="POST" action="{{ route('invoice-payments.destroy', ['invoice' => $inv['id'], 'payment' => $pay['id']] + $statusQuery) }}" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="kas-modal__head">
                    <h2 class="kas-modal__title" id="invoice-modal-title">{{ __('invoices.delete_payment.title', ['amount' => Format::rupiah($pay['amount'])]) }}</h2>
                    <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                </div>
                <p class="kas-modal__text">{{ __('invoices.delete_payment.text') }}</p>
                <dl class="kas-dl">
                    <div class="kas-dl__row"><dt>{{ __('invoices.delete_payment.invoice') }}</dt><dd class="kas-inv-number">{{ $inv['customer_name'] }} · {{ $inv['invoice_number'] }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('invoices.delete_payment.date') }}</dt><dd>{{ Format::date($pay['payment_date']) }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('invoices.delete_payment.note') }}</dt><dd>{{ $pay['note'] ?: '-' }}</dd></div>
                </dl>
                <div class="kas-modal__foot">
                    <span class="kas-spacer"></span>
                    <a href="{{ $backUrl }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
                    <button type="submit" class="kas-btn kas-btn--danger" data-kas-busy="{{ __('Menghapus…') }}">{{ __('invoices.delete_payment.submit') }}</button>
                </div>
            </form>

        @elseif ($inv && $modal === 'delete')
            @if (count($sel['payments']) > 0)
                {{-- ===== Ditolak: masih ada pembayaran ===== --}}
                <div class="modal-content">
                    <div class="kas-modal__head">
                        <h2 class="kas-modal__title" id="invoice-modal-title">{{ __('invoices.delete_refused.title') }}</h2>
                        <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                    </div>
                    <div class="kas-alert kas-alert--danger kas-inv-refused">
                        <x-icon name="alert" :size="16" /><span>{{ __('invoices.delete_refused.text') }}</span>
                    </div>
                    <div class="kas-modal__foot">
                        <span class="kas-spacer"></span>
                        <a href="{{ $detailUrl }}" class="kas-btn kas-btn--primary">{{ __('invoices.delete_refused.ok') }}</a>
                    </div>
                </div>
            @else
                {{-- ===== Hapus tagihan ===== --}}
                <form method="POST" action="{{ route('invoices.destroy', ['invoice' => $inv['id']] + $statusQuery) }}" class="modal-content">
                    @csrf
                    @method('DELETE')
                    <div class="kas-modal__head">
                        <div class="flex-grow-1">
                            <h2 class="kas-modal__title" id="invoice-modal-title">{{ __('invoices.delete.title') }}</h2>
                            <p class="kas-modal__sub">{{ __('invoices.delete.text') }}</p>
                        </div>
                        <a href="{{ $listUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                    </div>
                    <dl class="kas-dl">
                        <div class="kas-dl__row"><dt>{{ __('invoices.delete.customer') }}</dt><dd>{{ $inv['customer_name'] }}</dd></div>
                        <div class="kas-dl__row"><dt>{{ __('invoices.delete.total') }}</dt><dd class="kas-amount">{{ Format::rupiah($inv['total_amount']) }}</dd></div>
                    </dl>
                    <div class="kas-modal__foot">
                        <span class="kas-spacer"></span>
                        <a href="{{ $backUrl }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
                        <button type="submit" class="kas-btn kas-btn--danger" data-kas-busy="{{ __('Menghapus…') }}">{{ __('invoices.delete.submit') }}</button>
                    </div>
                </form>
            @endif
        @endif

        </div>
    </div>
@endif

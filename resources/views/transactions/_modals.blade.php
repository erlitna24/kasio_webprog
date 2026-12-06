{{-- Figma 02-Transaksi/DetailModal, EditModal, DeleteConfirm. Dibuka server lewat $pageData['modal']. --}}
@use('App\Support\Format')
@php
    $modal = $pageData['modal'];
    $selected = $pageData['selected_transaction'];
    $closeUrl = route('transactions.index', $query);
@endphp

@if ($modal === 'detail' && $selected)
    @php($isIn = $selected['type'] === 'in')
    <div class="modal fade kas-modal" id="transaction-detail-modal" tabindex="-1" aria-labelledby="transaction-detail-title"
         aria-hidden="true" data-kas-close-url="{{ $closeUrl }}">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="kas-modal__head">
                    <h2 class="kas-modal__title" id="transaction-detail-title">{{ __('Detail transaksi') }}</h2>
                    <button type="button" class="kas-icon-btn" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></button>
                </div>
                <div>
                    <div class="kas-modal__amount-label">{{ $isIn ? __('Uang masuk') : __('Uang keluar') }}</div>
                    <div class="kas-modal__amount kas-amount {{ $isIn ? 'kas-green' : 'kas-red' }}">{{ $isIn ? '+' : '−' }}{{ Format::rupiah($selected['amount']) }}</div>
                </div>
                <dl class="kas-dl">
                    <div class="kas-dl__row"><dt>{{ __('Tanggal') }}</dt><dd>{{ Format::date($selected['transaction_date'], 'l, j M Y') }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('Kategori') }}</dt><dd>{{ __($selected['category']['name']) }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('Keterangan') }}</dt><dd>{{ $selected['description'] ?: '-' }}</dd></div>
                </dl>
                <div class="kas-modal__foot">
                    <button type="button" class="kas-btn kas-btn--soft-danger" data-kas-switch
                            data-bs-toggle="modal" data-bs-target="#transaction-delete-modal">{{ __('Hapus') }}</button>
                    <span class="kas-spacer"></span>
                    <a href="{{ route('transactions.edit', ['transaction' => $selected['id']] + $query) }}" class="kas-btn kas-btn--primary">{{ __('Ubah') }}</a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade kas-modal" id="transaction-delete-modal" tabindex="-1" aria-labelledby="transaction-delete-title"
         aria-hidden="true" data-kas-close-url="{{ $closeUrl }}">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content" action="{{ route('transactions.destroy', ['transaction' => $selected['id']] + $query) }}">
                @csrf
                @method('DELETE')
                <div class="kas-modal__head">
                    <div class="flex-grow-1">
                        <h2 class="kas-modal__title" id="transaction-delete-title">{{ __('Hapus transaksi ini?') }}</h2>
                        <p class="kas-modal__sub">{{ __('Saldo akan dihitung ulang.') }}</p>
                    </div>
                    <button type="button" class="kas-icon-btn" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></button>
                </div>
                <dl class="kas-dl">
                    <div class="kas-dl__row"><dt>{{ __('Tanggal') }}</dt><dd>{{ Format::date($selected['transaction_date']) }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('Kategori') }}</dt><dd>{{ __($selected['category']['name']) }}</dd></div>
                    <div class="kas-dl__row"><dt>{{ __('Jumlah') }}</dt><dd class="kas-amount {{ $isIn ? 'kas-green' : 'kas-red' }}">{{ $isIn ? '+' : '−' }}{{ Format::rupiah($selected['amount']) }}</dd></div>
                </dl>
                <div class="kas-modal__foot justify-content-end">
                    <button type="button" class="kas-btn kas-btn--soft" data-kas-switch
                            data-bs-toggle="modal" data-bs-target="#transaction-detail-modal">{{ __('Batal') }}</button>
                    <button type="submit" class="kas-btn kas-btn--danger" data-kas-busy="{{ __('Menghapus…') }}">{{ __('Hapus') }}</button>
                </div>
            </form>
        </div>
    </div>
    <button type="button" id="kas-auto-modal" class="d-none" data-bs-toggle="modal" data-bs-target="#transaction-detail-modal" tabindex="-1" aria-hidden="true"></button>
@endif

@if ($modal === 'edit' && $selected)
    <div class="modal fade kas-modal" id="transaction-edit-modal" tabindex="-1" aria-labelledby="transaction-edit-title"
         aria-hidden="true" data-kas-close-url="{{ $closeUrl }}">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="kas-modal__head">
                    <h2 class="kas-modal__title" id="transaction-edit-title">{{ __('Ubah transaksi') }}</h2>
                    <button type="button" class="kas-icon-btn" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></button>
                </div>
                @include('transactions._form', [
                    'formKey' => 'edit',
                    'action' => route('transactions.update', ['transaction' => $selected['id']] + $query),
                    'method' => 'PATCH',
                    'submissionKey' => null,
                    'values' => [
                        'type' => $selected['type'],
                        'amount' => explode('.', $selected['amount'])[0],
                        'transaction_date' => $selected['transaction_date'],
                        'category_id' => $selected['category']['id'],
                        'description' => $selected['description'],
                    ],
                    'categories' => $pageData['form_categories'],
                    'submitLabel' => __('Simpan perubahan'),
                    'cancelUrl' => route('transactions.show', ['transaction' => $selected['id']] + $query),
                ])
            </div>
        </div>
    </div>
    <button type="button" id="kas-auto-modal" class="d-none" data-bs-toggle="modal" data-bs-target="#transaction-edit-modal" tabindex="-1" aria-hidden="true"></button>
@endif

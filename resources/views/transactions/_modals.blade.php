{{--
  Figma 02-Transaksi/DetailModal, EditModal, DeleteConfirm. Dibuka server lewat $pageData['modal'].
  Popup ditampilkan langsung oleh server (tidak butuh JavaScript Bootstrap). Tutup = kembali ke daftar.
  Konfirmasi hapus dibuka dari detail lewat JavaScript biasa (tukar panel), sesuai dokumen 11.7.
--}}
@use('App\Support\Format')
@php
    $modal = $pageData['modal'];
    $selected = $pageData['selected_transaction'];
    $closeUrl = route('transactions.index', $query);
@endphp

@if ($selected && in_array($modal, ['detail', 'edit'], true))
    @php($isIn = $selected['type'] === 'in')
    <style>body { overflow: hidden; }</style>
    <div class="modal-backdrop show"></div>
    <div class="modal kas-modal d-block" tabindex="-1" role="dialog" aria-modal="true"
         aria-labelledby="transaction-modal-title" data-kas-static-modal data-kas-close-url="{{ $closeUrl }}">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

            @if ($modal === 'detail')
                {{-- Detail --}}
                <div class="modal-content" id="transaction-detail-panel">
                    <div class="kas-modal__head">
                        <h2 class="kas-modal__title" id="transaction-modal-title">{{ __('Detail transaksi') }}</h2>
                        <a href="{{ $closeUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                    </div>
                    <div>
                        <div class="kas-modal__amount-label">{{ $isIn ? __('Uang masuk') : __('Uang keluar') }}</div>
                        <div class="kas-modal__amount kas-amount {{ $isIn ? 'kas-green' : 'kas-red' }}">{{ $isIn ? '+' : '−' }}{{ Format::rupiah($selected['amount']) }}</div>
                    </div>
                    <dl class="kas-dl">
                        <div class="kas-dl__row"><dt>{{ __('Tanggal') }}</dt><dd>{{ Format::date($selected['transaction_date'], 'l, j M Y') }}</dd></div>
                        <div class="kas-dl__row"><dt>{{ __('Kategori') }}</dt><dd>{{ __('categories.'.$selected['category']['code']) }}</dd></div>
                        <div class="kas-dl__row"><dt>{{ __('Keterangan') }}</dt><dd>{{ $selected['description'] ?: '-' }}</dd></div>
                    </dl>
                    <div class="kas-modal__foot">
                        <button type="button" class="kas-btn kas-btn--soft-danger"
                                data-kas-toggle="#transaction-detail-panel,#transaction-delete-panel">{{ __('Hapus') }}</button>
                        <span class="kas-spacer"></span>
                        <a href="{{ route('transactions.edit', ['transaction' => $selected['id']] + $query) }}" class="kas-btn kas-btn--primary">{{ __('Ubah') }}</a>
                    </div>
                </div>

                {{-- Konfirmasi hapus --}}
                <form method="POST" class="modal-content" id="transaction-delete-panel" hidden
                      action="{{ route('transactions.destroy', ['transaction' => $selected['id']] + $query) }}">
                    @csrf
                    @method('DELETE')
                    <div class="kas-modal__head">
                        <div class="flex-grow-1">
                            <h2 class="kas-modal__title">{{ __('Hapus transaksi ini?') }}</h2>
                            <p class="kas-modal__sub">{{ __('Saldo akan dihitung ulang.') }}</p>
                        </div>
                        <a href="{{ $closeUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
                    </div>
                    <dl class="kas-dl">
                        <div class="kas-dl__row"><dt>{{ __('Tanggal') }}</dt><dd>{{ Format::date($selected['transaction_date']) }}</dd></div>
                        <div class="kas-dl__row"><dt>{{ __('Kategori') }}</dt><dd>{{ __('categories.'.$selected['category']['code']) }}</dd></div>
                        <div class="kas-dl__row"><dt>{{ __('Jumlah') }}</dt><dd class="kas-amount {{ $isIn ? 'kas-green' : 'kas-red' }}">{{ $isIn ? '+' : '−' }}{{ Format::rupiah($selected['amount']) }}</dd></div>
                    </dl>
                    <div class="kas-modal__foot justify-content-end">
                        <button type="button" class="kas-btn kas-btn--soft"
                                data-kas-toggle="#transaction-detail-panel,#transaction-delete-panel">{{ __('Batal') }}</button>
                        <button type="submit" class="kas-btn kas-btn--danger" data-kas-busy="{{ __('Menghapus…') }}">{{ __('Hapus') }}</button>
                    </div>
                </form>
            @else
                {{-- Ubah --}}
                <div class="modal-content">
                    <div class="kas-modal__head">
                        <h2 class="kas-modal__title" id="transaction-modal-title">{{ __('Ubah transaksi') }}</h2>
                        <a href="{{ $closeUrl }}" class="kas-icon-btn" aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="16" /></a>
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
            @endif

        </div>
    </div>
@endif

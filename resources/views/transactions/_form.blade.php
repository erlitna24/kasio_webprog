{{--
  Form catat/ubah transaksi (Figma "Catat transaksi" / 02-Transaksi/EditModal).
  Variabel: $formKey (create|edit), $action, $method, $values, $categories, $minDate, $today,
            $submissionKey (create) / null (edit), $submitLabel, $cancelUrl (opsional)
  Input lama dan error hanya dipakai bila form INI yang dikirim (field _form).
--}}
@php
    $useOld = old('_form') === $formKey;
    $val = fn (string $key) => $useOld ? old($key, $values[$key] ?? null) : ($values[$key] ?? null);
    $bag = $errors->getBag('transaction');
    $err = fn (string $key) => $useOld ? $bag->first($key) : null;
    $currentType = $val('type') ?: 'in';
@endphp

<form method="POST" action="{{ $action }}" data-kas-txform novalidate class="d-flex flex-column" style="gap:16px">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <input type="hidden" name="_form" value="{{ $formKey }}">
    @if ($submissionKey)
        <input type="hidden" name="submission_key" value="{{ $useOld ? old('submission_key', $submissionKey) : $submissionKey }}">
    @endif

    @if ($useOld && $bag->has('submission_key'))
        <div class="kas-alert kas-alert--danger">{{ $bag->first('submission_key') }}</div>
    @endif

    <div class="kas-seg kas-seg--full" role="radiogroup" aria-label="{{ __('Jenis') }}">
        @foreach (['in' => __('Uang masuk'), 'out' => __('Uang keluar')] as $value => $label)
            <span class="position-relative">
                <input type="radio" name="type" id="{{ $formKey }}-type-{{ $value }}" value="{{ $value }}" @checked($currentType === $value)>
                <label class="kas-seg__item kas-seg__item--{{ $value }}" for="{{ $formKey }}-type-{{ $value }}">{{ $label }}</label>
            </span>
        @endforeach
    </div>
    @if ($err('type'))<p class="kas-error">{{ $err('type') }}</p>@endif

    <x-money-input name="amount" :id="$formKey . '-amount'" :label="__('Jumlah')" :value="$val('amount')" :error="$err('amount')" />

    <x-field :for="$formKey . '-date'" :label="__('Tanggal')" :error="$err('transaction_date')" icon="calendar" required>
        <input type="date" id="{{ $formKey }}-date" name="transaction_date" class="kas-input" required
               min="{{ $minDate }}" max="{{ $today }}" value="{{ $val('transaction_date') ?: $today }}">
    </x-field>

    <x-field :for="$formKey . '-category'" :label="__('Kategori')" :error="$err('category_id')" icon="chev-d" required>
        <select id="{{ $formKey }}-category" name="category_id" class="kas-input" required
                data-selected="{{ $val('category_id') }}" data-placeholder="{{ __('Pilih kategori') }}">
            <option value="">{{ __('Pilih kategori') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category['id'] }}" data-type="{{ $category['type'] }}" data-code="{{ $category['code'] }}">{{ __('categories.'.$category['code']) }}</option>
            @endforeach
        </select>
    </x-field>

    <x-field :for="$formKey . '-description'" :label="__('Keterangan')" :error="$err('description')" :help="__('Boleh dikosongkan, maksimal 255 karakter.')">
        <input type="text" id="{{ $formKey }}-description" name="description" maxlength="255" class="kas-input" value="{{ $val('description') }}">
    </x-field>

    <p class="kas-help" data-kas-sales-hint hidden>{{ __('Pembayaran tagihan dicatat dari menu Tagihan agar tidak terhitung dua kali.') }}</p>

    @if ($cancelUrl ?? null)
        <div class="kas-modal__foot">
            <a href="{{ $cancelUrl }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
            <span class="kas-spacer"></span>
            <button type="submit" class="kas-btn kas-btn--primary" data-kas-busy="{{ __('Menyimpan…') }}">{{ $submitLabel }}</button>
        </div>
    @else
        <button type="submit" class="kas-btn kas-btn--primary kas-btn--block" data-kas-busy="{{ __('Menyimpan…') }}">{{ $submitLabel }}</button>
    @endif
</form>

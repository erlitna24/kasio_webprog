{{-- Input uang (Figma InputV2 / Money): awalan Rp, pemisah ribuan saat mengetik, yang dikirim hanya digit --}}
@props(['name', 'label', 'id' => null, 'value' => null, 'error' => null, 'help' => null, 'required' => true, 'initial' => null])
@php($id = $id ?? $name)

<div class="kas-field">
    <label for="{{ $id }}" class="kas-label">{{ $label }}@if ($required) *@endif</label>
    <div class="kas-box @if ($error) is-invalid @endif">
        <span class="kas-box__prefix">Rp</span>
        <input type="text" inputmode="numeric" autocomplete="off" maxlength="15"
               class="kas-input kas-money kas-amount" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}"
               @if ($initial !== null) data-kas-initial="{{ $initial }}" @endif
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               @required($required)>
    </div>
    @if ($error)<p class="kas-error" id="{{ $id }}-error">{{ $error }}</p>@endif
    @if ($help)<p class="kas-help">{{ $help }}</p>@endif
</div>

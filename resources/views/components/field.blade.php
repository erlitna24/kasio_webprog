{{-- Input teks/tanggal/pilihan (Figma InputV2). Isi slot = elemen <input>/<select> dengan class kas-input. --}}
@props(['for', 'label', 'error' => null, 'help' => null, 'required' => false, 'icon' => null, 'locked' => false])

<div class="kas-field">
    <label for="{{ $for }}" class="kas-label">{{ $label }}@if ($required) *@endif</label>
    <div class="kas-box @if ($error) is-invalid @endif @if ($locked) is-locked @endif">
        {{ $slot }}
        @if ($icon)<x-icon :name="$icon" :size="18" class="kas-box__icon" />@endif
    </div>
    @if ($error)<p class="kas-error" id="{{ $for }}-error">{{ $error }}</p>@endif
    @if ($help)<p class="kas-help">{{ $help }}</p>@endif
</div>

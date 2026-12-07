{{--
  Modal Atur batas. Figma: 01-Beranda/AturBatas (desktop) dan AturBatas-HP.
  Error bag: alert_settings. Bila validasi gagal ($open), modal langsung ditampilkan server (tanpa menunggu JavaScript).
--}}
@php
    $bag = $errors->alert_settings;
    $open = $open ?? false;
    $closeUrl = route('dashboard.index', request('month') ? ['month' => request('month')] : []);
    $fieldError = fn (string $key) => $bag->first($key);
@endphp

@if ($open)
    <style>body { overflow: hidden; }</style>
    <div class="modal-backdrop show"></div>
@endif

<div class="modal kas-modal @if ($open) d-block @else fade @endif" id="alert-settings-modal" tabindex="-1"
     aria-labelledby="alert-settings-title" @if ($open) role="dialog" aria-modal="true" data-kas-static-modal data-kas-close-url="{{ $closeUrl }}" @else aria-hidden="true" @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:460px">
        <form method="POST" action="{{ route('alert-settings.update') }}" class="modal-content" id="alert-settings-form" novalidate>
            @csrf
            @method('PATCH')
            @if (request('month'))
                <input type="hidden" name="month" value="{{ request('month') }}">
            @endif

            <div class="kas-modal__head">
                <div class="flex-grow-1">
                    <h2 class="kas-modal__title" id="alert-settings-title">{{ __('dashboard.settings.title') }}</h2>
                    <p class="kas-modal__sub">{{ __('dashboard.settings.subtitle') }}</p>
                </div>
                @if ($open)
                    <a href="{{ $closeUrl }}" class="kas-icon-btn" aria-label="{{ __('dashboard.settings.close') }}"><x-icon name="x" :size="16" /></a>
                @else
                    <button type="button" class="kas-icon-btn" data-bs-dismiss="modal" aria-label="{{ __('dashboard.settings.close') }}"><x-icon name="x" :size="16" /></button>
                @endif
            </div>

            <x-field for="expense_increase_threshold" :label="__('dashboard.settings.threshold')" required
                     :error="$fieldError('expense_increase_threshold')" :help="__('dashboard.settings.threshold_help')">
                <input type="text" inputmode="decimal" id="expense_increase_threshold" name="expense_increase_threshold" class="kas-input" required
                       value="{{ old('expense_increase_threshold', $settings['expense_increase_threshold']) }}">
            </x-field>

            <x-field for="critical_days" :label="__('dashboard.settings.critical_days')" required :error="$fieldError('critical_days')">
                <input type="number" inputmode="numeric" min="1" max="365" id="critical_days" name="critical_days" class="kas-input" required
                       value="{{ old('critical_days', $settings['critical_days']) }}">
            </x-field>

            <x-field for="safe_days" :label="__('dashboard.settings.safe_days')" required :error="$fieldError('safe_days')"
                     :help="$fieldError('safe_days') ? null : __('dashboard.settings.help')">
                <input type="number" inputmode="numeric" min="2" max="730" id="safe_days" name="safe_days" class="kas-input" required
                       value="{{ old('safe_days', $settings['safe_days']) }}">
            </x-field>

            <div class="kas-modal__foot">
                <button type="button" class="kas-btn kas-btn--soft" data-kas-reset-limits>{{ __('dashboard.settings.reset') }}</button>
                <span class="kas-spacer"></span>
                <button type="submit" class="kas-btn kas-btn--primary" data-kas-busy="{{ __('dashboard.settings.saving') }}">{{ __('dashboard.settings.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    // "Kembalikan bawaan": isi nilai default (20% / 14 hari / 30 hari); tetap perlu menekan Simpan.
    document.querySelector('[data-kas-reset-limits]').addEventListener('click', function () {
        document.getElementById('expense_increase_threshold').value = '20';
        document.getElementById('critical_days').value = '14';
        document.getElementById('safe_days').value = '30';
    });
</script>

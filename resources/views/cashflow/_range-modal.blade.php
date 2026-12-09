{{--
  Popup Pilih tanggal. Figma: 03-ArusKas/PilihTanggal (1:3722).
  Error bag: cashflow. Bila validasi gagal atau JavaScript mati, popup langsung ditampilkan server ($open).
--}}
@php
    $bag = $errors->cashflow;
    $open = $pageData['open_range_modal'] ?? false;
    $closeUrl = route('cashflow.index');
    $openingDate = $pageData['opening_date'];
    $maxDate = today()->toDateString();
    $startValue = request('start_date', $pageData['period']['start']);
    $endValue = request('end_date', $pageData['period']['end']);
@endphp

@if ($open)
    <style>body { overflow: hidden; }</style>
    <div class="modal-backdrop show"></div>
@endif

<div class="modal kas-modal @if ($open) d-block @else fade @endif" id="cashflow-range-modal" tabindex="-1"
     aria-labelledby="cashflow-range-title" @if ($open) role="dialog" aria-modal="true" data-kas-static-modal data-kas-close-url="{{ $closeUrl }}" @else aria-hidden="true" @endif>
    <div class="modal-dialog modal-dialog-centered">
        <form method="GET" action="{{ route('cashflow.index') }}" class="modal-content" novalidate>
            <input type="hidden" name="period" value="custom">

            <div class="kas-modal__head">
                <div class="flex-grow-1">
                    <h2 class="kas-modal__title" id="cashflow-range-title">{{ __('cashflow.range_title') }}</h2>
                    <p class="kas-modal__sub">{{ __('cashflow.range_subtitle') }}</p>
                </div>
                @if ($open)
                    <a href="{{ $closeUrl }}" class="kas-icon-btn" aria-label="{{ __('cashflow.close') }}"><x-icon name="x" :size="16" /></a>
                @else
                    <button type="button" class="kas-icon-btn" data-bs-dismiss="modal" aria-label="{{ __('cashflow.close') }}"><x-icon name="x" :size="16" /></button>
                @endif
            </div>

            <x-field for="start_date" :label="__('cashflow.start_date')" required icon="calendar" :error="$bag->first('start_date')">
                <input type="date" id="start_date" name="start_date" class="kas-input" required
                       min="{{ $openingDate }}" max="{{ $maxDate }}" value="{{ $startValue }}"
                       @if ($bag->has('start_date')) aria-invalid="true" aria-describedby="start_date-error" @endif>
            </x-field>

            <x-field for="end_date" :label="__('cashflow.end_date')" required icon="calendar" :error="$bag->first('end_date')">
                <input type="date" id="end_date" name="end_date" class="kas-input" required
                       min="{{ $openingDate }}" max="{{ $maxDate }}" value="{{ $endValue }}"
                       @if ($bag->has('end_date')) aria-invalid="true" aria-describedby="end_date-error" @endif>
            </x-field>

            <div class="kas-modal__foot">
                <span class="kas-spacer"></span>
                @if ($open)
                    <a href="{{ $closeUrl }}" class="kas-btn kas-btn--soft">{{ __('cashflow.cancel') }}</a>
                @else
                    <button type="button" class="kas-btn kas-btn--soft" data-bs-dismiss="modal">{{ __('cashflow.cancel') }}</button>
                @endif
                <button type="submit" class="kas-btn kas-btn--primary">{{ __('cashflow.apply') }}</button>
            </div>
        </form>
    </div>
</div>

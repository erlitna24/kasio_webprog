{{-- Modal Atur batas (6.4). Error bag: alert_settings. Dibuka kembali otomatis bila validasi gagal. --}}
@php($bag = $errors->alert_settings)

<div class="modal fade" id="alert-settings-modal" tabindex="-1" aria-labelledby="alert-settings-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('alert-settings.update') }}" class="modal-content" id="alert-settings-form" novalidate>
            @csrf
            @method('PATCH')
            @if (request('month'))
                <input type="hidden" name="month" value="{{ request('month') }}">
            @endif

            <div class="modal-header">
                <h2 class="modal-title fs-5" id="alert-settings-title">{{ __('dashboard.settings.title') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.settings.close') }}"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="expense_increase_threshold" class="form-label">{{ __('dashboard.settings.threshold') }}</label>
                    <input type="text" inputmode="decimal" id="expense_increase_threshold" name="expense_increase_threshold"
                           class="form-control @if ($bag->has('expense_increase_threshold')) is-invalid @endif"
                           value="{{ old('expense_increase_threshold', $settings['expense_increase_threshold']) }}" required>
                    @if ($bag->has('expense_increase_threshold'))
                        <div class="invalid-feedback">{{ $bag->first('expense_increase_threshold') }}</div>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="critical_days" class="form-label">{{ __('dashboard.settings.critical_days') }}</label>
                    <input type="number" inputmode="numeric" min="1" max="365" id="critical_days" name="critical_days"
                           class="form-control @if ($bag->has('critical_days')) is-invalid @endif"
                           value="{{ old('critical_days', $settings['critical_days']) }}" required>
                    @if ($bag->has('critical_days'))
                        <div class="invalid-feedback">{{ $bag->first('critical_days') }}</div>
                    @endif
                </div>

                <div class="mb-2">
                    <label for="safe_days" class="form-label">{{ __('dashboard.settings.safe_days') }}</label>
                    <input type="number" inputmode="numeric" min="2" max="730" id="safe_days" name="safe_days"
                           class="form-control @if ($bag->has('safe_days')) is-invalid @endif"
                           value="{{ old('safe_days', $settings['safe_days']) }}" required aria-describedby="safe_days_help">
                    @if ($bag->has('safe_days'))
                        <div class="invalid-feedback">{{ $bag->first('safe_days') }}</div>
                    @endif
                    <div id="safe_days_help" class="form-text">{{ __('dashboard.settings.help') }}</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="kas-btn kas-btn--secondary" data-bs-dismiss="modal">{{ __('dashboard.settings.cancel') }}</button>
                <button type="submit" class="kas-btn kas-btn--primary" id="alert-settings-submit">{{ __('dashboard.settings.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Tombol nonaktif saat diproses; server tetap menjadi penentu (validasi + CSRF).
    document.getElementById('alert-settings-form').addEventListener('submit', function () {
        var btn = document.getElementById('alert-settings-submit');
        btn.disabled = true;
        btn.textContent = @json(__('dashboard.settings.saving'));
    });
</script>

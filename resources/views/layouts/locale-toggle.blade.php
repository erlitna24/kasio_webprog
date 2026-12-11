{{-- Pilihan bahasa di pojok kanan bawah (Masuk, Daftar, Setup). Mengirim form #kas-locale-form di layouts/app. --}}
<div class="kas-lang kas-lang--float" role="group" aria-label="{{ __('Bahasa') }}">
    @foreach (['id', 'en'] as $code)
        <button type="submit" form="kas-locale-form" name="locale" value="{{ $code }}" lang="{{ $code }}"
                class="kas-lang__item {{ app()->getLocale() === $code ? 'is-active' : '' }}"
                aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ strtoupper($code) }}</button>
    @endforeach
</div>

{{-- Tombol mengirim form #kas-locale-form (ada di layouts/app), jadi aman diletakkan di dalam form lain. --}}
<div class="d-flex justify-content-center align-items-center gap-2" style="font-size:13px" role="group" aria-label="{{ __('Bahasa') }}">
    @foreach (['id', 'en'] as $code)
        <button type="submit" form="kas-locale-form" name="locale" value="{{ $code }}" lang="{{ $code }}"
                class="btn btn-link p-0 text-decoration-none {{ app()->getLocale() === $code ? 'fw-semibold text-body' : 'text-secondary' }}"
                style="font-size:13px" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ strtoupper($code) }}</button>
        @if (! $loop->last)<span class="kas-muted">|</span>@endif
    @endforeach
</div>

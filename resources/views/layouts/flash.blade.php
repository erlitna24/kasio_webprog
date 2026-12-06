{{-- Toast (Figma 02-Transaksi/Toast): hilang sendiri, bisa ditutup --}}
@if (session('success') || session('error'))
    <div class="kas-toast-wrap" aria-live="polite">
        @foreach (['success' => 'success', 'error' => 'error'] as $key => $variant)
            @if (session($key))
                <div class="kas-toast kas-toast--{{ $variant }}" role="status" data-kas-autohide="6000">
                    <x-icon :name="$key === 'success' ? 'check' : 'alert'" :size="16" />
                    <span>
                        {{ session($key) }}
                        @if ($key === 'success' && session('success_link'))
                            <a href="{{ session('success_link')['url'] }}">{{ session('success_link')['label'] }}</a>
                        @endif
                    </span>
                    <button type="button" class="kas-toast__close" data-kas-dismiss aria-label="{{ __('Tutup') }}"><x-icon name="x" :size="14" /></button>
                </div>
            @endif
        @endforeach
    </div>
@endif

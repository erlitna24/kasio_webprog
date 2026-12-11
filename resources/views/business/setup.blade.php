@extends('layouts.app')

@php
    $profile = $pageData['business_profile'];
    $locked = $pageData['date_locked'];
    $isEdit = $profile !== null;
    $balance = old('opening_balance', $profile['opening_balance'] ?? '');
    $dateValue = old('opening_balance_date', $profile['opening_balance_date'] ?? $today);
@endphp

{{-- Figma 00-Akun/Setup dan 00-Akun/UbahUsaha: kartu di tengah tanpa sidebar --}}
@section('bare', true)
@section('title', $isEdit ? __('Ubah data usaha') : __('Siapkan usahamu'))

@section('content')
<div class="kas-auth">
    <form method="POST" id="business-form" action="{{ $isEdit ? route('business.update') : route('business.store') }}"
          class="kas-auth__card kas-auth__card--wide" novalidate
          @if ($isEdit) data-kas-confirm-modal="business-confirm-modal" @endif>
        @csrf
        @if ($isEdit) @method('PATCH') @endif

        @include('layouts.auth-brand')
        @include('layouts.locale-switch')
        <h1 class="kas-auth__title">{{ $isEdit ? __('Ubah data usaha') : __('Siapkan usahamu') }}</h1>
        <p class="kas-auth__lead">
            {{ $isEdit ? __('Nama usaha dan saldo awal boleh diubah.') : __('Isi sekali di awal. Menu keuangan terbuka setelah ini.') }}
        </p>

        <x-field for="business_name" :label="__('Nama usaha')" :error="$errors->first('business_name')" :help="__('Contoh: Toko Bu Sari')" required>
            <input type="text" id="business_name" name="business_name" maxlength="150" required class="kas-input"
                   value="{{ old('business_name', $profile['business_name'] ?? '') }}">
        </x-field>

        <x-money-input name="opening_balance" :label="__('Saldo kas awal')" :value="$balance"
                       :initial="$isEdit ? $profile['opening_balance'] : null"
                       :error="$errors->first('opening_balance')"
                       :help="__('Uang usaha pada awal hari di bawah, sebelum transaksi hari itu.')" />

        <x-field for="opening_balance_date" :label="__('Tanggal mulai catat')" :error="$errors->first('opening_balance_date')"
                 :icon="$locked ? 'lock' : 'calendar'" :locked="$locked" required
                 :help="$locked ? __('Terkunci karena sudah ada catatan keuangan.') : __('Mundurkan tanggal minimal 29 hari agar perkiraan kecukupan kas langsung muncul, jika transaksi sejak itu dicatat.')">
            <input type="date" id="opening_balance_date" name="opening_balance_date" max="{{ $today }}" class="kas-input"
                   value="{{ $dateValue }}" @disabled($locked) @required(! $locked)>
        </x-field>

        @if ($isEdit)
            <div class="d-flex gap-2">
                <a href="{{ route('dashboard.index') }}" class="kas-btn kas-btn--soft">{{ __('Batal') }}</a>
                <button type="submit" class="kas-btn kas-btn--primary flex-grow-1" data-kas-busy="{{ __('Menyimpan…') }}">{{ __('Simpan perubahan') }}</button>
            </div>
        @else
            <button type="submit" class="kas-btn kas-btn--primary kas-btn--block" data-kas-busy="{{ __('Menyimpan…') }}">{{ __('Simpan dan mulai') }}</button>
        @endif
    </form>
</div>

@if ($isEdit)
    {{-- Figma 00-Akun/UbahUsaha-Konfirmasi --}}
    <div class="modal fade kas-modal" id="business-confirm-modal" tabindex="-1" aria-labelledby="business-confirm-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <h2 class="kas-modal__title" id="business-confirm-title">{{ __('Hitung ulang saldo?') }}</h2>
                <p class="mb-0" style="font-size:13px;color:var(--kas-muted)">
                    {{ __('Saldo kas awal berubah dari') }} <span data-kas-confirm-from></span> {{ __('menjadi') }} <span data-kas-confirm-to></span>.
                    {{ __('Seluruh saldo dan status kecukupan akan dihitung ulang.') }}
                    @if ($locked) {{ __('Tanggal mulai catat tetap.') }} @endif
                </p>
                <div class="kas-modal__foot justify-content-end">
                    <button type="button" class="kas-btn kas-btn--soft" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="button" class="kas-btn kas-btn--primary" data-kas-confirm-submit="business-form">{{ __('Ya, hitung ulang') }}</button>
                </div>
            </div>
        </div>
    </div>
    <button type="button" id="business-confirm-modal-trigger" class="d-none" data-bs-toggle="modal" data-bs-target="#business-confirm-modal" tabindex="-1" aria-hidden="true"></button>
@endif
@endsection

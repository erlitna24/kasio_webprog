@extends('layouts.app')

@section('bare', true)
@section('title', __('auth.login'))

@section('content')
<div class="kas-auth">
    <form method="POST" action="{{ route('login') }}" class="kas-auth__card" novalidate>
        @csrf
        @include('layouts.auth-brand')
        @include('layouts.locale-switch')
        <h1 class="kas-auth__title">{{ __('auth.login') }}</h1>
        <p class="kas-auth__lead">{{ __('Masuk untuk melihat catatan keuangan usahamu.') }}</p>

        {{-- Gagal masuk: satu pesan umum, tidak menyebut mana yang salah (Figma 00-Akun/Masuk-Error) --}}
        @if ($errors->any())
            <div class="kas-alert kas-alert--danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <x-field for="email" :label="__('Email')" required>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="kas-input" required autocomplete="email" autofocus>
        </x-field>

        <x-field for="password" :label="__('Kata sandi')" required>
            <input id="password" type="password" name="password" class="kas-input" required autocomplete="current-password">
        </x-field>

        <label class="kas-check">
            <input type="checkbox" name="remember" @checked(old('remember'))>
            {{ __('Ingat saya') }}
        </label>

        <button type="submit" class="kas-btn kas-btn--primary kas-btn--block" data-kas-busy="{{ __('Memproses…') }}">{{ __('auth.login') }}</button>

        <p class="text-center kas-muted mb-0" style="font-size:13px">
            {{ __('Belum punya akun?') }} <a href="{{ route('register') }}" class="text-decoration-underline" style="color:var(--kas-text)">{{ __('auth.register') }}</a>
        </p>
    </form>
</div>
@endsection

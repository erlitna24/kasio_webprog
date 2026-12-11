@extends('layouts.app')

@section('bare', true)
@section('title', __('auth.register'))

@section('content')
<div class="kas-auth">
    <form method="POST" action="{{ route('register') }}" class="kas-auth__card" novalidate>
        @csrf
        @include('layouts.auth-brand')
        @include('layouts.locale-switch')
        <h1 class="kas-auth__title">{{ __('auth.register') }}</h1>
        <p class="kas-auth__lead">{{ __('Buat akun untuk mulai mencatat kas usahamu.') }}</p>

        <x-field for="name" :label="__('Nama')" :error="$errors->first('name')" required>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="kas-input" required maxlength="100" autocomplete="name" autofocus>
        </x-field>

        <x-field for="email" :label="__('Email')" :error="$errors->first('email')" required>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="kas-input" required autocomplete="email">
        </x-field>

        <x-field for="password" :label="__('Kata sandi')" :error="$errors->first('password')" :help="__('Minimal 8 karakter.')" required>
            <input id="password" type="password" name="password" class="kas-input" required minlength="8" autocomplete="new-password">
        </x-field>

        <x-field for="password-confirm" :label="__('Ulangi kata sandi')" required>
            <input id="password-confirm" type="password" name="password_confirmation" class="kas-input" required autocomplete="new-password">
        </x-field>

        <button type="submit" class="kas-btn kas-btn--primary kas-btn--block" data-kas-busy="{{ __('Memproses…') }}">{{ __('auth.register') }}</button>

        <p class="text-center kas-muted mb-0" style="font-size:13px">
            {{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" class="text-decoration-underline" style="color:var(--kas-text)">{{ __('auth.login') }}</a>
        </p>
    </form>
</div>
@endsection

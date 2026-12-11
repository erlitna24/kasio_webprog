@php
    $authUser = auth()->user();
    $profile = $authUser?->businessProfile;
    // Halaman "bare" (Masuk, Daftar, Setup, Ubah usaha) tampil sebagai kartu di tengah, tanpa sidebar (Figma 00-Akun/*).
    $showSidebar = $profile !== null && ! $__env->hasSection('bare');
    $initials = $authUser
        ? collect(preg_split('/\s+/', trim($authUser->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('')
        : '';
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Kasio') }}</title>
    <link rel="icon" href="{{ asset('images/logo-icon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/kas.css') }}">
</head>
<body>
@if ($showSidebar)
    <div class="kas-shell">
        {{-- Ponsel: header dengan tombol menu (Figma HP — Transaksi) --}}
        <header class="kas-topbar">
            <button class="kas-icon-btn" style="width:40px;height:40px" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#kas-menu" aria-controls="kas-menu" aria-label="{{ __('Buka menu') }}">
                <x-icon name="menu" />
            </button>
            <div class="flex-grow-1 min-w-0">
                <div class="kas-topbar__title text-truncate">@yield('title')</div>
                <div class="kas-topbar__sub text-truncate">{{ $profile->business_name }}</div>
            </div>
            <a href="{{ route('business.setup') }}" class="kas-avatar kas-avatar--soft text-decoration-none text-reset" aria-label="{{ __('Ubah data usaha') }}">{{ $initials }}</a>
        </header>

        <aside class="offcanvas-lg offcanvas-start kas-sidebar" tabindex="-1" id="kas-menu" aria-label="{{ __('Menu utama') }}">
            @include('layouts.nav')
        </aside>

        <main class="kas-main">
            @yield('content')
        </main>
    </div>
@else
    <main>
        @yield('content')
    </main>
    @include('layouts.locale-toggle')
@endif

@include('layouts.flash')
@include('layouts.scripts')
@stack('scripts')
<form id="kas-locale-form" method="POST" action="{{ route('locale.update') }}" class="d-none">
    @csrf
</form>
</body>
</html>

{{-- Sidebar (komputer) dan menu geser (ponsel), Figma: Desktop — Transaksi / HP — Menu geser --}}
@php
    $items = [
        ['route' => 'dashboard.index', 'match' => 'dashboard.*', 'label' => __('Beranda'), 'icon' => 'home'],
        ['route' => 'transactions.index', 'match' => 'transactions.*', 'label' => __('Transaksi'), 'icon' => 'list'],
        ['route' => 'cashflow.index', 'match' => 'cashflow.*', 'label' => __('Arus Kas'), 'icon' => 'pie'],
        ['route' => 'invoices.index', 'match' => 'invoices.*', 'label' => __('Tagihan'), 'icon' => 'file'],
    ];
@endphp

<div class="offcanvas-body d-flex flex-column h-100">
    <div class="kas-brand" style="padding-bottom:32px">
        <span class="kas-logo"><img src="{{ asset('images/logo-icon.svg') }}" alt=""></span>
        <div class="flex-grow-1 min-w-0">
            <div class="kas-brand__name">{{ config('app.name', 'Kasio') }}</div>
            <div class="kas-brand__sub text-truncate">{{ $profile->business_name }}</div>
        </div>
        <button type="button" class="kas-icon-btn d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#kas-menu" aria-label="{{ __('Tutup') }}">
            <x-icon name="x" :size="16" />
        </button>
    </div>

    <nav class="kas-nav">
        @foreach ($items as $item)
            @php($active = request()->routeIs($item['match']))
            <a class="kas-nav__item @if ($active) is-active @endif" @if ($active) aria-current="page" @endif href="{{ route($item['route']) }}">
                <x-icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="flex-grow-1"></div>

    <div class="mb-3 d-lg-none">@include('layouts.locale-switch')</div>

    {{-- Komputer --}}
    <div class="d-none d-lg-block">
        <div class="kas-account">
            <div class="kas-account__head">
                <span class="kas-avatar">{{ $initials }}</span>
                <div class="min-w-0">
                    <div class="kas-user__name text-truncate">{{ $authUser->name }}</div>
                    <div class="kas-account__biz text-truncate">{{ $profile->business_name }}</div>
                </div>
            </div>
            <a href="{{ route('business.setup') }}" class="kas-account__row">
                <x-icon name="edit" :size="20" />
                <span>{{ __('Ubah usaha') }}</span>
            </a>
            <div class="kas-account__row">
                <x-icon name="globe" :size="20" />
                <span class="flex-grow-1">{{ __('Bahasa') }}</span>
                {{-- Tombol mengirim form #kas-locale-form di layouts/app --}}
                <div class="kas-lang" role="group" aria-label="{{ __('Bahasa') }}">
                    @foreach (['id', 'en'] as $code)
                        <button type="submit" form="kas-locale-form" name="locale" value="{{ $code }}" lang="{{ $code }}"
                                class="kas-lang__item @if (app()->getLocale() === $code) is-active @endif"
                                aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ strtoupper($code) }}</button>
                    @endforeach
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="kas-account__row kas-account__row--danger">
                    <x-icon name="logout" :size="20" />
                    <span>{{ __('auth.logout') }}</span>
                </button>
            </form>
        </div>
        <div class="kas-account__privacy">
            <x-icon name="shield" :size="14" />
            <span>{{ __('Datamu hanya bisa dilihat olehmu') }}</span>
        </div>
    </div>

    {{-- Ponsel --}}
    <div class="d-lg-none border-top pt-3">
        <div class="d-flex align-items-center gap-3 mb-2">
            <span class="kas-avatar kas-avatar--soft">{{ $initials }}</span>
            <div class="min-w-0">
                <div class="text-truncate">{{ $authUser->name }}</div>
                <div class="kas-muted text-truncate" style="font-size:13px">{{ $authUser->email }}</div>
            </div>
        </div>
        <a href="{{ route('business.setup') }}" class="kas-menu-link"><x-icon name="store" />{{ __('Ubah data usaha') }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="kas-menu-link kas-menu-link--danger"><x-icon name="logout" />{{ __('auth.logout') }}</button>
        </form>
    </div>
</div>

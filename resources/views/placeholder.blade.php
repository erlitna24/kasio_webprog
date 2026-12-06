@extends('layouts.app')

@section('title', __($title))

@section('content')
    <div class="kas-page-head">
        <h1 class="kas-page-title">{{ __($title) }}</h1>
    </div>
    <div class="kas-card kas-empty">
        <p class="kas-empty__text">{{ __('Halaman ini belum dikerjakan. Ganti routenya dengan controller modul masing-masing.') }}</p>
    </div>
@endsection

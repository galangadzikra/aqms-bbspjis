{{--
    auth/login.blade.php
    ------------------------------------------------------------------
    Login Administrator — GET/POST /login (design.md §3, §7.1; agents.md §8).
    Layout independen (layout.auth), tanpa header/footer standar.
--}}
@extends('layout.auth')

@section('title', 'Login Administrator')

@section('content')
    @include('components.auth.login-card')
@endsection

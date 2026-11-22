{{--
    layout/auth.blade.php
    ------------------------------------------------------------------
    Layout independen untuk halaman Login — TANPA header/footer standar
    (design.md §4.4). Background polos, satu card putih di tengah layar.

    Pemakaian:
        @@extends('layout.auth')
        @@section('title', 'Login Administrator')
        @@section('content')
            @@include('components.auth.login-card')
        @@endsection
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layout.partials.head')
</head>
<body>
    <div class="auth-shell">
        @yield('content')

        <p class="auth-shell__footer">
            &copy; {{ date('Y') }} Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa
        </p>
    </div>

    {{-- TODO #7: dipakai components/auth/login-card.blade.php untuk
         memuat script Google reCAPTCHA — layout ini SEBELUMNYA tidak
         punya @@stack('scripts') sama sekali (beda dari layout.admin/
         layout.public yang sudah punya). --}}
    @stack('scripts')
</body>
</html>

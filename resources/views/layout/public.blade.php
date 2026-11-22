{{--
    layout/public.blade.php
    ------------------------------------------------------------------
    Layout untuk Dashboard Public — header--expanded, tanpa login
    (design.md §3). Footer standar (bukan footer-admin).

    Pemakaian:
        @@extends('layout.public')
        @@section('title', 'Dashboard Publik')
        @@section('content')
            ...
        @@endsection
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layout.partials.head')
</head>
<body>
    <div class="page-shell">
        @include('components.layout.header', ['variant' => 'expanded'])

        <main class="page-main">
            @yield('content')
        </main>

        @include('components.layout.footer')
    </div>

    <script src="{{ asset('assets/js/dashboard-polling.js') }}?v={{ @filemtime(public_path('assets/js/dashboard-polling.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/parameter-view-toggle.js') }}?v={{ @filemtime(public_path('assets/js/parameter-view-toggle.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/parameter-chart-live.js') }}?v={{ @filemtime(public_path('assets/js/parameter-chart-live.js')) ?: '1' }}"></script>
    @stack('scripts')
</body>
</html>

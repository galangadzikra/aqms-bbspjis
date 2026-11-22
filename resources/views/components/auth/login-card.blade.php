{{--
    components/auth/login-card.blade.php
    ------------------------------------------------------------------
    Card login terpusat (design.md §7.1). Login terhubung ke tb_arsipuser
    (server sil2020) lewat Auth\LoginController/ArsipUserProvider.

    UPDATE (permintaan langsung Mitchel: "hilangkan checkbox Ingat Saya
    di halaman login"): checkbox & input `name="remember"` DIHAPUS
    total dari form ini. Sekarang login SELALU pakai sesi biasa (tanpa
    "remember me") — LoginController masih baca `$request->boolean('remember')`
    yang otomatis `false` kalau field-nya tidak ada, jadi tidak perlu
    ubah apa pun di controller.

    Catatan sejarah (BUKAN alasan penghapusan — checkbox ini sebenarnya
    sudah AMAN sejak lama): klaim lama di sini bilang App\ArsipUser
    TIDAK override getRememberTokenName(), padahal SUDAH (lihat file
    itu) — dokumentasi lama ini keliru, bukan bug beneran. Tetap
    dihapus sesuai permintaan, bukan karena masalah teknis.

    Label field ini "Username" (design.md §7.1), name atribut-nya
    "email" supaya nyambung ke $request->input('email') di
    LoginController — bukan berarti field ini masih terikat ke kolom
    `email` tabel `users`, itu cuma nama variabel di form saja.

    Logo: tinggal logo BBSPJIS sendirian (Kemenperin dihilangkan dari
    login-card, header tetap 2 logo) — ditarik dari partial bersama
    components/layout/brand-logos.blade.php lewat modifier ukuran
    'login' + showKemenperin => false.

    UPDATE (permintaan langsung Mitchel): ukuran logo di login-card
    DIKECILKAN SEDIKIT (52px -> 40px tinggi) — lihat
    .brand-logos--login .brand-logos__logo di public/assets/css/app.css.
--}}
<div class="login-card">
    @include('components.layout.brand-logos', ['size' => 'login', 'showKemenperin' => false])

    <p class="h-app-title mb-0">Sistem Pemantauan Kualitas Udara</p>
    <p class="login-card__subtitle">Login Administrator</p>

    @if ($errors->any())
        <div class="form-field__error" style="margin-bottom: var(--space-md);">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- FIX (permintaan langsung Mitchel — "kadang login juga error"):
         session('status') dipakai oleh redirect Handler@render saat
         TokenMismatchException (CSRF/sesi berakhir) -- lihat catatan
         panjang di app/Exceptions/Handler.php. SEBELUMNYA flash ini
         tidak pernah ditampilkan di mana pun (cuma dipakai di halaman
         reset password), jadi pesannya tidak pernah kelihatan user. --}}
    @if (session('status'))
        <div class="form-field__error" style="color: var(--color-status-normal-text); margin-bottom: var(--space-md);">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-field">
            <label for="email" class="form-field__label">Username</label>
            <input type="text" id="email" name="email" class="form-field__input" placeholder="admin" value="{{ old('email') }}" required autofocus>
        </div>

        {{-- UPDATE: toggle show/hide password (ikon mata). Input dibungkus
             .form-field__input-wrapper (position:relative) supaya tombol
             mata bisa nempel di kanan-dalam input (position:absolute) --
             pola yang sama seperti searchable-input.blade.php membungkus
             input untuk panel dropdown-nya. Logika toggle-nya di
             public/assets/js/toggle-password.js: gonta-ganti
             type="password"/type="text" pada input yang alamatnya
             ditunjuk lewat data-toggle-password-target, dan swap ikon
             mata/mata-coret lewat class .is-visible pada tombolnya
             sendiri (BUKAN ganti isi SVG di JS, dua ikon dirender
             sekaligus lalu disembunyikan/ditampilkan pakai CSS -- lebih
             ringan daripada render ulang ikon tiap klik). --}}
        <div class="form-field">
            <label for="password" class="form-field__label">Password</label>
            <div class="form-field__input-wrapper">
                <input type="password" id="password" name="password" class="form-field__input" placeholder="••••••••" required>
                <button type="button"
                        class="form-field__toggle-password"
                        data-toggle-password-target="password"
                        aria-label="Tampilkan password"
                        aria-pressed="false">
                    <span class="form-field__toggle-password-icon form-field__toggle-password-icon--show">
                        @include('components.ico.icon', ['name' => 'eye', 'size' => 18])
                    </span>
                    <span class="form-field__toggle-password-icon form-field__toggle-password-icon--hide">
                        @include('components.ico.icon', ['name' => 'eye-off', 'size' => 18])
                    </span>
                </button>
            </div>
        </div>

        {{-- TODO #7 (permintaan langsung Mitchel — "pasang Google
             reCAPTCHA di halaman login Admin"): v2 Checkbox ("Saya bukan
             robot", dikonfirmasi langsung, BUKAN v3 Invisible). Verifikasi
             SUNGGUHAN ada di server (Auth\LoginController::validateLogin()/
             verifikasiRecaptcha()) — widget ini di sisi client HANYA untuk
             menampilkan checkbox & mengisi field tersembunyi
             `g-recaptcha-response` yang dicek server, BUKAN satu-satunya
             pertahanan (checkbox JS bisa dilewati orang yang niat, makanya
             backend WAJIB verifikasi ulang ke Google, tidak percaya begitu
             saja pada checkbox yang tercentang di browser).

             UPDATE (permintaan langsung Mitchel: "posisi reCAPTCHA kurang
             rapi"): dibungkus .login-card__recaptcha (BUKAN .form-field
             seperti field lain) — widget ini lebar TETAP ~304px (iframe
             dari Google), .form-field rata kiri cocok untuk pasangan
             label+input biasa tapi bikin widget ini nempel kiri dengan
             sisa ruang kosong di kanan. .login-card__recaptcha nge-center
             lewat flexbox (lihat app.css §11). --}}
        <div class="login-card__recaptcha">
            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
            @error('g-recaptcha-response')
                <div class="form-field__error">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn--primary btn--block">Masuk</button>
        <a href="{{ route('dashboard.public') }}" class="btn btn--outline btn--block">Kembali ke Dashboard</a>
    </form>
</div>

@push('scripts')
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="{{ asset('assets/js/toggle-password.js') }}" defer></script>
@endpush

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * LoginController
 * ---------------------------------------------------------------------
 * Login Administrator/Auditor, divalidasi ke tb_arsipuser (server
 * sil2020) lewat ArsipUserProvider.
 *
 * Form pakai nama field "email" tapi nilainya dipetakan ke kolom
 * `login` di tb_arsipuser, bukan email sungguhan. "Ingat Saya"
 * (remember) jalan lewat parameter ke-3 Auth::attempt().
 */
class LoginController extends Controller
{
    // no-store supaya browser tidak cache halaman login dengan token CSRF basi (back-button/tab lama -> 419 Page Expired).
    public function showLoginForm()
    {
        return response(view('auth.login'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    // reCAPTCHA divalidasi ke server Google SEBELUM Auth::attempt() — captcha gagal tidak pernah sampai query tb_arsipuser.
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'g-recaptcha-response' => ['required', function ($attribute, $value, $fail) {
                if (!$this->verifikasiRecaptcha($value)) {
                    $fail('Verifikasi captcha gagal. Centang ulang kotak "Saya bukan robot", lalu coba lagi.');
                }
            }],
        ]);

        $credentials = [
            'login' => $request->input('email'),
            'password' => $request->input('password'),
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return redirect()->intended('/admin');
        }

        return back()
            ->withErrors(['email' => 'Username atau password salah.'])
            ->withInput($request->only('email'));
    }

    // cURL langsung (bukan Guzzle/Http:: facade — Laravel 6 tidak punya Http:: dan Guzzle tidak terpasang); fail-closed kalau RECAPTCHA_SECRET_KEY belum diisi di .env.
    private function verifikasiRecaptcha(?string $token): bool
    {
        $secretKey = config('services.recaptcha.secret_key');

        if (!$secretKey) {
            \Log::warning('TODO #7: RECAPTCHA_SECRET_KEY belum diisi di .env — login diblokir sampai key diisi (fail-closed, disengaja).');

            return false;
        }

        if (!$token) {
            return false;
        }

        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'secret' => $secretKey,
            'response' => $token,
            'remoteip' => request()->ip(),
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Timeout 10 detik — supaya kalau Google tidak bisa dihubungi, halaman login tidak menggantung lama.
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            \Log::error('TODO #7: gagal menghubungi server reCAPTCHA Google: ' . $curlError);

            return false;
        }

        $hasil = json_decode($response, true);

        return isset($hasil['success']) && $hasil['success'] === true;
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}

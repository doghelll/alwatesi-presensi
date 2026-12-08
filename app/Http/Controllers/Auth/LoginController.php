<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var Guru $user */
            $user = Auth::user();

            return $user->isPiket()
                ? redirect()->route('piket.dashboard')
                : redirect()->route('guru.dashboard');
        }

        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($request->input('username'));
        $password = $request->input('password');

        $throttleKey = Str::lower($loginInput).'|'.$request->ip();
        $maxAttempts = config('presensi.rate_limit_attempts', 5);
        $decayMinutes = config('presensi.rate_limit_decay_minutes', 1);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->with('error', "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.");
        }

        // Cari guru berdasarkan username atau NUPTK (tidak mencocokkan NULL nuptk)
        $guru = Guru::where('username', $loginInput)
            ->when(! empty($loginInput), function ($query) use ($loginInput) {
                $query->orWhere(function ($sub) use ($loginInput) {
                    $sub->whereNotNull('nuptk')->where('nuptk', $loginInput);
                });
            })
            ->first();

        // Verifikasi password dulu sebelum hal lain
        if (! $guru || ! Hash::check($password, $guru->password)) {
            RateLimiter::hit($throttleKey, $decayMinutes * 60);

            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah');
        }

        // Setelah password terverifikasi, periksa status akun
        if ($guru->status !== 'aktif') {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Akun tidak aktif');
        }

        // Login berhasil: bersihkan rate limit
        RateLimiter::clear($throttleKey);

        Auth::login($guru, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($guru->harus_ganti_password) {
            return redirect()->route('ganti-password');
        }

        return $guru->isPiket()
            ? redirect()->intended(route('piket.dashboard'))
            : redirect()->intended(route('guru.dashboard'));
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GantiPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.ganti-password');
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Guru $guru */
        $guru = Auth::user();

        $request->validate([
            'password_saat_ini' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'password_saat_ini.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.letters' => 'Password baru harus mengandung huruf.',
            'password.numbers' => 'Password baru harus mengandung angka.',
        ]);

        if (! Hash::check($request->password_saat_ini, $guru->password)) {
            throw ValidationException::withMessages([
                'password_saat_ini' => 'Password saat ini tidak sesuai.',
            ]);
        }

        if (Hash::check($request->password, $guru->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password baru harus berbeda dari password saat ini.',
            ]);
        }

        // Simpan langsung karena cast 'password' => 'hashed' sudah otomatis meng-hash string polos
        $guru->password = $request->password;
        $guru->harus_ganti_password = false;
        $guru->save();

        $redirectRoute = $guru->isPiket() ? 'piket.dashboard' : 'guru.dashboard';

        return redirect()->route($redirectRoute)->with('success', 'Password berhasil diperbarui.');
    }
}

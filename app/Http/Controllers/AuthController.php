<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function formMasuk()
    {
        return view('auth.masuk');
    }

    /** F-AUTH-01, F-AUTH-02 */
    public function masuk(Request $request)
    {
        if (blank($request->username) || blank($request->password)) {
            return back()->withErrors(['username' => 'Username dan password wajib diisi.'])->onlyInput('username');
        }

        if (! Auth::attempt($request->only('username', 'password'), $request->boolean('ingat'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function formPemulihan()
    {
        return view('auth.pemulihan');
    }

    /** F-AUTH-03 */
    public function kirimPemulihan(Request $request)
    {
        if (blank($request->email)) {
            return back()->withErrors(['email' => 'Isi email akun terlebih dahulu.']);
        }
        $request->validate(['email' => 'email'], ['email.email' => 'Format email tidak valid.']);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);
        }

        // Pesan sama untuk email terdaftar/tidak, agar tidak membocorkan akun.
        return back()->with('sukses', 'Jika email terdaftar, tautan pemulihan sudah dikirim. Cek kotak masuk Anda.');
    }

    public function formReset(string $token)
    {
        return view('auth.reset', ['token' => $token]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('masuk')->with('sukses', 'Kata sandi berhasil diubah. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
    }

    /** F-AUTH-04 */
    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('masuk');
    }
}

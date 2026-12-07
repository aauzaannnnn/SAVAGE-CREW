<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function index()
    {
        return view('profil.index', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'no_telepon' => 'nullable|string|max:20',
        ], [], ['name' => 'nama lengkap', 'no_telepon' => 'no. telepon']);

        $user->update($data);
        return back()->with('sukses', 'Profil berhasil disimpan.');
    }

    public function ubahPassword(Request $request)
    {
        $request->validate([
            'password_lama' => 'required|current_password',
            'password' => 'required|min:8|confirmed|different:password_lama',
        ], [
            'password_lama.current_password' => 'Kata sandi lama salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ], ['password' => 'kata sandi baru', 'password_lama' => 'kata sandi lama']);

        $request->user()->update(['password' => Hash::make($request->password)]);
        return back()->with('sukses', 'Kata sandi berhasil diubah.');
    }
}

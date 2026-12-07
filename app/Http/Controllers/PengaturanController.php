<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', ['set' => Pengaturan::ambil()]);
    }

    /** F-SET-02, F-SET-03 */
    public function update(Request $request)
    {
        $data = $request->validate([
            'lama_maks_pinjam' => 'exclude_if:tanpa_batas,1|required|integer|min:1|max:' . Pengaturan::LAMA_PALING_LAMA,
            'jam_kirim' => 'required|date_format:H:i',
        ], [
            'lama_maks_pinjam.max' => 'Lama maksimal peminjaman 1–' . Pengaturan::LAMA_PALING_LAMA . ' hari, atau pilih tanpa batas.',
            'lama_maks_pinjam.min' => 'Lama maksimal peminjaman minimal 1 hari.',
        ]);
        if ($request->boolean('tanpa_batas')) {
            $data['lama_maks_pinjam'] = Pengaturan::TANPA_BATAS;
        }

        Pengaturan::ambil()->update($data + [
            'reminder_otomatis' => $request->boolean('reminder_otomatis'),
            'catat_aktivitas' => $request->boolean('catat_aktivitas'),
        ]);

        return back()->with('pengaturan_tersimpan', true);
    }
}

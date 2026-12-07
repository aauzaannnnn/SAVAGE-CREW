<?php

namespace Database\Seeders;

use App\Models\Aset;
use App\Models\LogAktivitas;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Database\Seeder;

class TransaksiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();

        $peminjam = collect([
            // [kode, nama, jenis, kelas, WA, email]
            ['607032430011', 'Rizky Aditya', 'mahasiswa', 'D3SIA-48-02', '081311110001', 'rizky.aditya@mhs.pais.ac.id'],
            ['607032430012', 'Nadia Putri', 'mahasiswa', 'D3SIA-48-02', '081311110002', 'nadia.putri@mhs.pais.ac.id'],
            ['607032430013', 'Dimas Kurniawan', 'mahasiswa', 'D3SIA-48-01', '081311110003', null],
            ['607032430014', 'Salsa Ramadhani', 'mahasiswa', 'D3SIA-48-03', '081311110004', 'salsa.r@mhs.pais.ac.id'],
            ['19870101', 'Budi Santoso, S.T., M.Kom.', 'dosen', null, '081311110005', 'budi.santoso@pais.ac.id'],
            ['607032430015', 'Fajar Nugroho', 'mahasiswa', 'D3SIA-48-02', '081311110006', null],
        ])->mapWithKeys(fn ($r) => [$r[0] => Peminjam::updateOrCreate(['kode_peminjam' => $r[0]], [
            'nama' => $r[1], 'jenis' => $r[2], 'kelas' => $r[3], 'no_whatsapp' => $r[4], 'email' => $r[5],
        ])]);

        // [peminjam, aset, mulai (hari lalu), lama, dikembalikan?(hari lalu), kondisi kembali]
        $trx = [
            ['607032430012', 'AST-0010', 20, 3, 18, 'baik'],
            ['607032430013', 'AST-0008', 16, 2, 12, 'baik'],
            ['607032430014', 'AST-0003', 14, 3, 10, 'rusak_ringan'],
            ['607032430011', 'AST-0014', 12, 2, 11, 'rusak_berat'],
            ['19870101', 'AST-0002', 9, 2, 9, 'baik'],
            ['607032430015', 'AST-0009', 6, 1, 5, 'baik'],
            // masih dipinjam
            ['607032430011', 'AST-0007', 1, 3, null, null],    // dipinjam
            ['607032430012', 'AST-0034', 3, 3, null, null],    // jatuh tempo hari ini
            ['607032430013', 'AST-0019', 6, 2, null, null],    // terlambat 4 hari
            ['19870101', 'AST-0028', 0, 2, null, null],        // dipinjam hari ini
            ['607032430014', 'AST-0022', 2, 3, null, null],    // jatuh tempo besok
        ];

        $reminder = app(ReminderService::class);
        foreach ($trx as $i => [$kodeP, $kodeA, $mulai, $lama, $kembali, $kondisi]) {
            $aset = Aset::where('kode_aset', $kodeA)->first();
            $tglPinjam = today()->subDays($mulai);
            $p = Peminjaman::create([
                'kode_pinjam' => 'PJ-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'peminjam_id' => $peminjam[$kodeP]->id,
                'aset_id' => $aset->id,
                'user_id' => $admin->id,
                'tanggal_pinjam' => $tglPinjam,
                'lama_hari' => $lama,
                'tanggal_kembali' => $tglPinjam->copy()->addDays($lama),
                'kondisi_pinjam' => 'baik',
                'status' => $kembali === null ? 'dipinjam' : 'dikembalikan',
                'created_at' => $tglPinjam->copy()->setTime(9, 15),
            ]);

            if ($kembali === null) {
                $aset->update(['status' => 'dipinjam']);
                $reminder->jadwalkan($p);
                // reminder yang jadwalnya sudah lewat dianggap sudah terkirim
                $p->reminder()->where('jadwal_kirim', '<', now())->update(['status' => 'terkirim', 'dikirim_pada' => now()->subHours(3)]);
            } else {
                $tgl = today()->subDays($kembali);
                $telat = max(0, (int) $p->tanggal_kembali->diffInDays($tgl, false));
                $p->pengembalian()->create([
                    'tanggal_dikembalikan' => $tgl,
                    'hari_terlambat' => $telat,
                    'ketepatan' => $telat > 0 ? 'terlambat' : 'tepat_waktu',
                    'kondisi_kembali' => $kondisi,
                    'user_id' => $admin->id,
                    'created_at' => $tgl->copy()->setTime(14, 30),
                ]);
            }

            LogAktivitas::create([
                'user_id' => $admin->id, 'aksi' => 'peminjaman', 'aset_id' => $aset->id,
                'keterangan' => $aset->nama . ' dipinjam oleh ' . $peminjam[$kodeP]->nama,
                'created_at' => $tglPinjam->copy()->setTime(9, 15),
            ]);
        }

        // satu reminder gagal untuk contoh
        Peminjaman::where('kode_pinjam', 'PJ-0009')->first()?->reminder()->create([
            'jenis' => 'terlambat', 'jadwal_kirim' => now()->subHours(2), 'status' => 'gagal',
            'dikirim_pada' => now()->subHours(2), 'respon' => 'Nomor tidak terdaftar di WhatsApp',
        ]);

        LogAktivitas::create([
            'user_id' => $admin->id, 'aksi' => 'tambah_aset',
            'aset_id' => Aset::where('kode_aset', 'AST-0034')->value('id'),
            'keterangan' => 'Kamera Canon EOS ditambahkan ke master data', 'created_at' => now()->subDays(1)->setTime(10, 0),
        ]);
    }
}

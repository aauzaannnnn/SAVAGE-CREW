<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Notifikasi peminjaman lewat bot Telegram ke staff prodi. */
class ReminderController extends Controller
{
    public function index(Request $request, ReminderService $service)
    {
        $tab = $request->query('tab', 'semua');

        $q = Peminjaman::with(['peminjam', 'aset', 'reminder' => fn ($r) => $r->where('kanal', 'staff')->where('status', '!=', 'dibatalkan')->latest('id')])->aktif();
        match ($tab) {
            'terlambat' => $q->terlambat(),
            'jatuh_tempo' => $q->whereDate('tanggal_kembali', today()),
            default => null,
        };

        return view('reminder.index', [
            'tab' => $tab,
            'daftar' => $q->orderByRaw(Peminjaman::SQL_BATAS)->get(),
            'stat' => [
                'terkirim' => Reminder::where('kanal', 'staff')->where('status', 'terkirim')->whereDate('dikirim_pada', today())->count(),
                'hariIni' => Peminjaman::jatuhTempoHariIni()->count(),
                'terlambat' => Peminjaman::terlambat()->count(),
                'gagal' => Reminder::where('kanal', 'staff')->where('status', 'gagal')->count(),
            ],
            'set' => Pengaturan::ambil(),
            'ingatkan' => Peminjaman::with('peminjam', 'aset')->aktif()->orderByRaw(Peminjaman::SQL_BATAS)->get(),
        ]);
    }

    public function simpanPengaturan(Request $request, ReminderService $service)
    {
        $data = $request->validate([
            'jam_kirim' => 'required|date_format:H:i',
            'pengingat_sebelum' => 'nullable|array',
            'pengingat_sebelum.*' => 'integer|in:' . implode(',', array_keys(Pengaturan::PENGINGAT)),
        ], [], ['jam_kirim' => 'jam rekap']);

        // Notifikasi staff selalu lewat bot Telegram.
        $data['kanal_notif'] = 'telegram';
        $data['pengingat_sebelum'] = array_map('intval', $data['pengingat_sebelum'] ?? []);
        Pengaturan::ambil()->update($data + ['reminder_otomatis' => $request->boolean('reminder_otomatis')]);
        $service->sinkronPengingat();

        return back()->with('pengaturan_tersimpan', true);
    }

    /** F-RMD-05: kirim ulang notifikasi yang gagal (mis. sebelum Telegram staff dihubungkan). */
    public function kirimUlang(ReminderService $service)
    {
        $gagal = Reminder::with('peminjaman.peminjam', 'peminjaman.aset')
            ->where('kanal', 'staff')
            ->where('status', 'gagal')
            ->whereHas('peminjaman', fn ($q) => $q->where('status', 'dipinjam'))
            ->get();

        if ($gagal->isEmpty()) {
            return back()->with('sukses', 'Tidak ada notifikasi gagal yang perlu dikirim ulang.');
        }

        $ok = $gagal->filter(fn ($r) => $service->kirim($r))->count();
        $sisa = $gagal->count() - $ok;

        return back()->with($sisa ? 'gagal' : 'sukses', "{$ok} notifikasi terkirim ulang" . ($sisa ? ", {$sisa} masih gagal (cek kanal notifikasi di halaman Reminder)." : '.'));
    }

    public function kirimRekap(ReminderService $service)
    {
        $hasil = $service->kirimKeStaff($service->pesanRekap(), 'Daftar aset terlambat');
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['ok'] ? 'Daftar aset terlambat sudah dikirim lewat ' . Pengaturan::ambil()->kanal_notif_label . '.' : $hasil['respon']);
    }

    /** Dicek berkala oleh kotak QR untuk tahu kapan staff sudah menekan Start. */
    public function statusTelegram()
    {
        $set = Pengaturan::ambil();
        return response()->json(['terhubung' => $set->staffTerhubung(), 'nama' => $set->telegram_staff_nama]);
    }

    public function tesTelegram(ReminderService $service)
    {
        $hasil = $service->kirimKeStaff("🔔 Tes notifikasi PAIS\n\nKalau pesan ini masuk, notifikasi aset yang lewat deadline akan dikirim ke sini.", 'Tes notifikasi PAIS');
        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['ok'] ? 'Pesan tes terkirim lewat ' . Pengaturan::ambil()->kanal_notif_label . '.' : $hasil['respon']);
    }

    public function putusTelegram()
    {
        // Kode baru supaya QR lama tidak bisa dipakai lagi.
        Pengaturan::ambil()->update(['telegram_staff_chat_id' => null, 'telegram_staff_nama' => null, 'telegram_staff_kode' => Str::random(20)]);
        catatLog('Telegram', 'Telegram staff diputus');
        return back()->with('sukses', 'Telegram staff diputus. Scan QR baru untuk menghubungkan lagi.');
    }
}

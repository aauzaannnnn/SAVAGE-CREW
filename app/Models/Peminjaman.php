<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    protected $fillable = ['kode_pinjam', 'peminjam_id', 'aset_id', 'user_id', 'tanggal_pinjam', 'jam_pinjam', 'lama_hari', 'tanggal_kembali', 'jam_kembali', 'kondisi_pinjam', 'status'];
    protected $casts = ['tanggal_pinjam' => 'date', 'tanggal_kembali' => 'date'];

    /** Deadline dalam SQL: tanggal kembali + jam kembali (data lama tanpa jam dianggap 23:59). */
    public const SQL_BATAS = "TIMESTAMP(tanggal_kembali, COALESCE(jam_kembali, '23:59:59'))";

    public function peminjam()
    {
        return $this->belongsTo(Peminjam::class);
    }

    public function aset()
    {
        return $this->belongsTo(Aset::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pengembalian()
    {
        return $this->hasOne(Pengembalian::class);
    }

    public function reminder()
    {
        return $this->hasMany(Reminder::class);
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'dipinjam');
    }

    public function scopeJatuhTempoHariIni($q)
    {
        return $q->aktif()->whereDate('tanggal_kembali', today());
    }

    /** Sudah lewat deadline (tanggal + jam) dan belum dikembalikan. */
    public function scopeTerlambat($q)
    {
        return $q->aktif()->whereRaw(self::SQL_BATAS . ' < ?', [now()]);
    }

    /** Deadline pengembalian: tanggal kembali pada jam yang sama dengan jam pinjam. */
    public function getBatasAttribute(): Carbon
    {
        return $this->tanggal_kembali->copy()->setTimeFromTimeString($this->jam_kembali ?: '23:59:59');
    }

    /** mis. "07 Des 2026, 20.00" */
    public function getBatasTeksAttribute(): string
    {
        return tanggalIndo($this->tanggal_kembali, true) . ($this->jam_kembali ? ', ' . substr($this->jam_kembali, 0, 5) : '');
    }

    /** BR-07 */
    public function getStatusTampilAttribute(): string
    {
        if ($this->status === 'dikembalikan') {
            return 'dikembalikan';
        }
        if (now()->gt($this->batas)) {
            return 'terlambat';
        }
        return $this->tanggal_kembali->isToday() ? 'jatuh_tempo' : 'dipinjam';
    }

    /** Hari keterlambatan, dibulatkan ke atas: telat 1 menit = 1 hari. */
    public function getHariTerlambatAttribute(): int
    {
        $menit = $this->batas->diffInMinutes(now(), false);
        return $menit > 0 ? (int) ceil($menit / 1440) : 0;
    }

    /** mis. "2 hari 3 jam" atau "15 menit" */
    public function getLamaTelatAttribute(): string
    {
        $menit = (int) max(0, $this->batas->diffInMinutes(now(), false));
        $hari = intdiv($menit, 1440);
        $jam = intdiv($menit % 1440, 60);
        if ($hari) {
            return $hari . ' hari' . ($jam ? " {$jam} jam" : '');
        }
        return $jam ? "{$jam} jam" . ($menit % 60 ? ' ' . ($menit % 60) . ' menit' : '') : max(1, $menit) . ' menit';
    }

    /** Teks pengingat untuk peminjam (dikirim staff lewat tombol Ingatkan). */
    public function pesanPengingat(): string
    {
        $this->loadMissing('peminjam', 'aset');
        $nama = $this->peminjam->nama;
        $aset = "{$this->aset->nama} ({$this->aset->kode_aset})";

        if ($this->status_tampil === 'terlambat') {
            return "Halo {$nama}, aset {$aset} yang kamu pinjam sudah melewati batas pengembalian ({$this->batas_teks}, terlambat {$this->lama_telat}). "
                . 'Mohon segera dikembalikan ke Admin Prodi D3 SIA. Terima kasih.';
        }

        $templat = Pengaturan::ambil()->templat_pesan ?: Pengaturan::TEMPLAT_DEFAULT;
        return strtr($templat, [
            '[Nama Peminjam]' => $nama,
            '[Nama Aset]' => $aset,
            '[Tanggal Kembali]' => $this->batas_teks,
        ]);
    }

    /** Nomor WA format internasional tanpa "+", mis. 6281234567890. */
    public static function nomorWa(?string $no): ?string
    {
        $digit = preg_replace('/\D/', '', (string) $no);
        if ($digit === '') {
            return null;
        }
        if (str_starts_with($digit, '0')) {
            $digit = '62' . substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62' . $digit;
        }
        return strlen($digit) >= 10 ? $digit : null;
    }

    /** Link WhatsApp: dipencet langsung buka chat peminjam dengan teks siap kirim. */
    public function linkWa(): ?string
    {
        $no = self::nomorWa($this->peminjam?->no_whatsapp);
        return $no ? 'https://wa.me/' . $no . '?text=' . rawurlencode($this->pesanPengingat()) : null;
    }

    /** Link email: buka aplikasi email dengan subjek dan isi siap kirim. */
    public function linkEmail(): ?string
    {
        $email = $this->peminjam?->email;
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $subjek = ($this->status_tampil === 'terlambat' ? 'Aset terlambat dikembalikan: ' : 'Pengingat pengembalian aset: ') . $this->aset->nama;
        return 'mailto:' . $email . '?subject=' . rawurlencode($subjek) . '&body=' . rawurlencode($this->pesanPengingat());
    }
}

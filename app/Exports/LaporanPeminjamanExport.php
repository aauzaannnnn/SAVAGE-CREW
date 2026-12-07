<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPeminjamanExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data->values()->map(fn ($p, $i) => [
            $i + 1,
            $p->kode_pinjam,
            $p->peminjam->kode_peminjam,
            $p->peminjam->nama,
            $p->aset->kode_aset,
            $p->aset->nama,
            $p->tanggal_pinjam->format('d/m/Y'),
            $p->tanggal_kembali->format('d/m/Y'),
            $p->pengembalian?->tanggal_dikembalikan?->format('d/m/Y') ?? '-',
            labelStatus($p->status_tampil),
            $p->pengembalian ? labelStatus($p->pengembalian->ketepatan) : '-',
            $p->pengembalian ? labelStatus($p->pengembalian->kondisi_kembali) : '-',
        ]);
    }

    public function headings(): array
    {
        return ['No', 'ID Pinjam', 'NIM/NIP', 'Peminjam', 'ID Aset', 'Aset', 'Tgl Pinjam', 'Tgl Kembali', 'Tgl Dikembalikan', 'Status', 'Ketepatan', 'Kondisi Kembali'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Peminjaman';
    }
}

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AbsensiExport implements FromArray, ShouldAutoSize
{
    public function __construct(
        private array $rows,
        private string $label = '',
        private string $jenis = '',
    ) {}

    public function array(): array
    {
        $rows = collect($this->rows)->values();

        $hasil = [
            ['Rekap Absensi '.ucfirst($this->jenis).' Redaksi UTM TV'],
            ['Periode', $this->label],
            [],
            $this->headings(),
        ];

        foreach ($rows as $i => $row) {
            $hasil[] = [
                $i + 1,
                $this->aman($row['nama']),
                $this->aman($row['no_induk']),
                $this->aman($row['divisi']),
                $this->aman($row['slot']),
                $this->aman($row['tanggal']),
                $this->aman($row['jam']),
                $this->aman($row['status']),
                $this->aman($row['approval']),
                $this->aman($row['keterangan']),
            ];
        }

        $hasil[] = [];
        $hasil[] = ['', 'Subtotal per Divisi'];

        foreach ($rows->groupBy('divisi') as $divisi => $items) {
            $hasil[] = ['', $divisi, $items->count().' baris'];
        }

        $hasil[] = ['', 'Total', $rows->count().' baris'];

        return $hasil;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama',
            'No. Induk',
            'Divisi',
            'Slot',
            'Tanggal',
            'Jam Scan',
            'Status',
            'Approval Izin',
            'Keterangan',
        ];
    }

    private function aman(mixed $nilai): mixed
    {
        if (! is_string($nilai)) {
            return $nilai;
        }

        $teks = trim((string) preg_replace('/[\r\n\t]+/', ' ', $nilai));

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}

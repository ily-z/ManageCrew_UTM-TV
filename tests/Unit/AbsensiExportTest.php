<?php

namespace Tests\Unit;

use App\Exports\AbsensiExport;
use PHPUnit\Framework\TestCase;

class AbsensiExportTest extends TestCase
{
    public function test_menetralkan_teks_yang_dibaca_spreadsheet_sebagai_rumus(): void
    {
        $export = new AbsensiExport([[
            'nama' => '=SUM(A1:A9)',
            'no_induk' => '001',
            'divisi' => 'Reporter',
            'slot' => "@Liputan\r\nMalam",
            'tanggal' => '24/11/2026',
            'jam' => '19:00',
            'status' => 'Hadir',
            'approval' => '-',
            'keterangan' => '+cmd|test',
        ]]);

        $baris = null;
        foreach ($export->array() as $row) {
            if (($row[1] ?? null) === "'=SUM(A1:A9)") {
                $baris = $row;
                break;
            }
        }

        $this->assertNotNull($baris);
        $this->assertSame("'=SUM(A1:A9)", $baris[1]);
        $this->assertSame('001', $baris[2]);
        $this->assertSame("'@Liputan Malam", $baris[4]);
        $this->assertSame("'+cmd|test", $baris[9]);
    }
}

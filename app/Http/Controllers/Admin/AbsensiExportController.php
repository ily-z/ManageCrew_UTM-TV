<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAbsensi;
use App\Exports\AbsensiExport;
use App\Http\Controllers\Controller;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AbsensiExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $this->pastikanBoleh($request);

        $jenis = $request->query('jenis', 'piket') === 'kegiatan' ? 'kegiatan' : 'piket';
        $format = $request->query('format', 'xlsx') === 'csv' ? 'csv' : 'xlsx';
        [$awal, $akhir, $label] = $this->periode($request);
        [$divisiId, $status] = $this->filter($request);

        $rows = $jenis === 'kegiatan'
            ? $this->rowsKegiatan($awal, $akhir, $divisiId, $status)
            : $this->rowsPiket($awal, $akhir, $divisiId, $status);

        $nama = 'rekap-absensi-'.$jenis.'-'.$awal->format('Y-m').'.'.$format;

        return Excel::download(
            new AbsensiExport($rows, $label, $jenis),
            $nama,
            $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX,
        );
    }

    public function cetak(Request $request): View
    {
        $this->pastikanBoleh($request);

        $jenis = $request->query('jenis', 'piket') === 'kegiatan' ? 'kegiatan' : 'piket';
        [$awal, $akhir, $label] = $this->periode($request);
        [$divisiId, $status] = $this->filter($request);

        $rows = $jenis === 'kegiatan'
            ? $this->rowsKegiatan($awal, $akhir, $divisiId, $status)
            : $this->rowsPiket($awal, $akhir, $divisiId, $status);

        return view('reports.absensi', [
            'jenis' => $jenis,
            'label' => $label,
            'rows' => $rows,
            'ringkasan' => collect($rows)->groupBy('status')->map->count(),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function periode(Request $request): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $bulan = $request->query('bulan');

        try {
            $awal = $bulan
                ? Carbon::createFromFormat('Y-m', $bulan, $zona)->startOfMonth()
                : Carbon::now($zona)->startOfMonth();
        } catch (\Throwable) {
            $awal = Carbon::now($zona)->startOfMonth();
        }

        return [$awal, $awal->copy()->endOfMonth(), $awal->locale('id')->translatedFormat('F Y')];
    }

    private function pastikanBoleh(Request $request): void
    {
        abort_unless($request->user()?->isAdminUtama(), 403);
    }

    /**
     * @return array{0: int|null, 1: string|null}
     */
    private function filter(Request $request): array
    {
        $divisiId = $request->integer('divisi_id') ?: null;
        $status = $request->query('status');
        $valid = array_map(fn (StatusAbsensi $s) => $s->value, StatusAbsensi::cases());

        if (! is_string($status) || ! in_array($status, $valid, true)) {
            $status = null;
        }

        return [$divisiId, $status];
    }

    private function rowsPiket(Carbon $awal, Carbon $akhir, ?int $divisiId, ?string $status): array
    {
        return AbsensiPiket::with(['user.divisiRelasi:id,nama', 'jadwalPiket:id,hari,jam_mulai,jam_selesai'])
            ->whereHas('jadwalPiket', fn ($q) => $q->whereBetween('hari', [$awal->toDateString(), $akhir->toDateString()]))
            ->when($divisiId, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('divisi_id', $divisiId)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->get()
            ->sortBy(fn ($a) => [$a->jadwalPiket?->hari?->toDateString(), $a->user->name])
            ->values()
            ->map(fn ($a) => $this->row(
                $a->user,
                $a->jadwalPiket ? 'Piket '.substr($a->jadwalPiket->jam_mulai, 0, 5).' - '.substr($a->jadwalPiket->jam_selesai, 0, 5) : '-',
                $a->jadwalPiket?->hari,
                $a,
            ))
            ->all();
    }

    private function rowsKegiatan(Carbon $awal, Carbon $akhir, ?int $divisiId, ?string $status): array
    {
        return AbsensiKegiatan::with(['user.divisiRelasi:id,nama', 'kegiatan:id,nama,tanggal,lokasi'])
            ->whereHas('kegiatan', fn ($q) => $q->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()]))
            ->when($divisiId, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('divisi_id', $divisiId)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->get()
            ->sortBy(fn ($a) => [$a->kegiatan?->tanggal?->toDateString(), $a->user->name])
            ->values()
            ->map(fn ($a) => $this->row(
                $a->user,
                $a->kegiatan ? "{$a->kegiatan->nama} ({$a->kegiatan->lokasi})" : '-',
                $a->kegiatan?->tanggal,
                $a,
            ))
            ->all();
    }

    private function row(User $user, string $slot, ?Carbon $tanggal, $absensi): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');

        return [
            'nama' => $this->amanSpreadsheet($user->name),
            'no_induk' => $this->amanSpreadsheet((string) ($user->no_induk ?? '-')),
            'divisi' => $this->amanSpreadsheet($user->divisiRelasi?->nama ?? $user->divisi ?? '-'),
            'slot' => $this->amanSpreadsheet($slot),
            'tanggal' => $tanggal?->format('d/m/Y') ?? '-',
            'jam' => $absensi->waktu_scan?->copy()->timezone($zona)->format('H:i') ?? '-',
            'status' => is_object($absensi->status) ? $absensi->status->getLabel() : (string) $absensi->status,
            'approval' => is_object($absensi->status_approval_izin) ? ucfirst($absensi->status_approval_izin->value) : '-',
            'keterangan' => $this->amanSpreadsheet(str_replace("\n", ' ', (string) $absensi->keterangan)),
        ];
    }

    private function amanSpreadsheet(string $teks): string
    {
        $teks = trim($teks);

        if ($teks !== '' && $teks !== '-' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}

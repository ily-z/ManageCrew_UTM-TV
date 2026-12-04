<?php

namespace App\Filament\Widgets;

use App\Enums\StatusApprovalIzin;
use App\Enums\StatusKegiatan;
use App\Enums\StatusLogbook;
use App\Filament\Resources\AbsensiPiketResource\AbsensiPiketResource;
use App\Filament\Resources\EvaluasiBulananResource\EvaluasiBulananResource;
use App\Filament\Resources\JadwalPiket\JadwalPiketResource;
use App\Filament\Resources\Kegiatan\KegiatanResource;
use App\Filament\Resources\LogbookResource\LogbookResource;
use App\Filament\Resources\PoinResource\PoinResource;
use App\Filament\Resources\StaffMudaResource\StaffMudaResource;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\EvaluasiBulanan;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Support\DashboardCache;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $mulai = Carbon::now($zona)->startOfWeek();
        $selesai = Carbon::now($zona)->endOfWeek();
        $awalBulan = Carbon::now($zona)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::now($zona)->endOfMonth()->toDateString();

        // Koordinator melihat angka bagiannya; admin, pimred, dan redaktur melihat organisasi.
        $divisiId = auth()->user()?->isKoordinator() ? auth()->user()->divisi_id : null;
        $label = fn (string $organisasi, string $bagian) => $divisiId ? $bagian : $organisasi;

        $data = DashboardCache::remember(
            'stats:'.($divisiId ?? 'organisasi').':'.$mulai->format('o-W').':'.$awalBulan,
            function () use ($divisiId, $mulai, $selesai, $awalBulan, $akhirBulan): array {
                $anggotaDivisi = fn ($query) => $query->when(
                    $divisiId,
                    fn ($q) => $q->where('divisi_id', $divisiId),
                );

                $izinPending = AbsensiPiket::where('status_approval_izin', StatusApprovalIzin::Pending->value)
                    ->when($divisiId, fn ($q) => $q->whereHas('user', $anggotaDivisi))
                    ->count()
                    + AbsensiKegiatan::where('status_approval_izin', StatusApprovalIzin::Pending->value)
                        ->when($divisiId, fn ($q) => $q->whereHas('user', $anggotaDivisi))
                        ->count();

                $logbookMenunggu = Logbook::where('status', StatusLogbook::Dikirim)
                    ->when($divisiId, fn ($q) => $q->whereHas('user', $anggotaDivisi))
                    ->count();

                $poinRows = PoinMutasi::whereBetween('periode', [$awalBulan, $akhirBulan])
                    ->when($divisiId, fn ($q) => $q->whereIn(
                        'user_id',
                        User::crew()->aktif()->where('divisi_id', $divisiId)->select('id'),
                    ))
                    ->get(['nilai', 'periode', 'user_id']);

                $poinBulanIni = (int) $poinRows->sum('nilai');
                $poinSparkline = $poinRows
                    ->groupBy(fn ($p) => $p->periode->format('Y-m-d'))
                    ->map(fn ($grup) => (float) $grup->sum('nilai'))
                    ->sortKeys()
                    ->values()
                    ->all();

                $piket = JadwalPiket::whereBetween('hari', [$mulai->toDateString(), $selesai->toDateString()])
                    ->when($divisiId, fn ($q) => $q->whereHas('anggota', $anggotaDivisi))
                    ->count();

                $produksi = Kegiatan::where('status', StatusKegiatan::Berjalan)
                    ->when($divisiId, fn ($q) => $q->whereHas('anggota', $anggotaDivisi))
                    ->count();

                $evaluasi = EvaluasiBulanan::whereBetween('bulan', [$awalBulan, $akhirBulan])
                    ->when($divisiId, fn ($q) => $q->whereHas('user', $anggotaDivisi))
                    ->count();

                return [
                    'crew' => $anggotaDivisi(User::crew()->aktif())->count(),
                    'piket' => $piket,
                    'produksi' => $produksi,
                    'logbook' => $logbookMenunggu,
                    'izin' => $izinPending,
                    'poin' => $poinBulanIni,
                    'poinSparkline' => $poinSparkline,
                    'evaluasi' => $evaluasi,
                ];
            },
        );

        $periode = Carbon::parse($awalBulan)->locale('id')->translatedFormat('F Y');

        return [
            Stat::make($label('Crew Aktif', 'Anggota Divisi'), $data['crew'])
                ->icon('heroicon-m-users')
                ->color('success')
                ->description('Anggota crew aktif saat ini')
                ->url($this->resourceUrl(StaffMudaResource::class)),
            Stat::make('Piket Minggu Ini', $data['piket'])
                ->icon('heroicon-m-calendar-days')
                ->color('info')
                ->description('Jadwal piket '.$mulai->locale('id')->translatedFormat('d M').' – '.$selesai->locale('id')->translatedFormat('d M'))
                ->url($this->resourceUrl(JadwalPiketResource::class)),
            Stat::make('Produksi Berjalan', $data['produksi'])
                ->icon('heroicon-m-megaphone')
                ->color('warning')
                ->description('Kegiatan berstatus berjalan')
                ->url($this->resourceUrl(KegiatanResource::class)),
            Stat::make($label('Logbook Menunggu', 'Logbook Bagian'), $data['logbook'])
                ->icon('heroicon-m-book-open')
                ->color($data['logbook'] > 0 ? 'info' : 'gray')
                ->description($data['logbook'] > 0 ? 'Perlu pemeriksaan koordinator' : 'Tidak ada antrean')
                ->descriptionColor($data['logbook'] > 0 ? 'info' : 'gray')
                ->url($this->resourceUrl(LogbookResource::class)),
            Stat::make('Izin Menunggu Approval', $data['izin'])
                ->icon('heroicon-m-clock')
                ->color($data['izin'] > 0 ? 'danger' : 'gray')
                ->description($data['izin'] > 0 ? 'Perlu tindakan segera' : 'Tidak ada yang menunggu')
                ->descriptionColor($data['izin'] > 0 ? 'danger' : 'gray')
                ->url($this->resourceUrl(AbsensiPiketResource::class)),
            Stat::make($label('Poin Bulan Ini', 'Poin Bagian'), $data['poin'])
                ->icon('heroicon-m-trophy')
                ->color('success')
                ->description('Periode '.$periode)
                ->chart($data['poinSparkline'] ?? [])
                ->chartColor('success')
                ->url($this->resourceUrl(PoinResource::class)),
            Stat::make($label('Evaluasi Bulan Ini', 'Anggota Dievaluasi'), $data['evaluasi'])
                ->icon('heroicon-m-clipboard-document-check')
                ->color('info')
                ->description('Periode '.$periode)
                ->url($this->resourceUrl(EvaluasiBulananResource::class)),
        ];
    }

    protected function resourceUrl(string $resource, string $name = 'index'): ?string
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null || ! in_array($resource, $panel->getResources(), true)) {
            return null;
        }

        try {
            return $resource::getUrl($name, panel: $panel->getId());
        } catch (\Throwable) {
            return null;
        }
    }
}

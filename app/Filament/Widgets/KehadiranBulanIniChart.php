<?php

namespace App\Filament\Widgets;

use App\Enums\StatusAbsensi;
use App\Enums\StatusKegiatan;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Support\DashboardCache;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class KehadiranBulanIniChart extends ChartWidget
{
    protected ?string $heading = 'Kehadiran Bulan Ini';

    protected ?string $description = 'Piket & kegiatan, dihitung setelah sesi ditutup.';

    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    protected string $color = 'gray';

    public static function canView(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'superadmin';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $awal = Carbon::now($zona)->startOfMonth()->toDateString();
        $akhir = Carbon::now($zona)->endOfMonth()->toDateString();

        $status = [
            StatusAbsensi::Hadir->value => 'Hadir',
            StatusAbsensi::Terlambat->value => 'Terlambat',
            StatusAbsensi::Izin->value => 'Izin',
            StatusAbsensi::Sakit->value => 'Sakit',
            StatusAbsensi::Alpa->value => 'Alpa',
        ];

        $warna = [
            '#10B981',
            '#F59E0B',
            '#3B82F6',
            '#8B5CF6',
            '#EF4444',
        ];

        $data = DashboardCache::remember(
            'chart:kehadiran:'.$awal,
            function () use ($awal, $akhir, $status): array {
                $hitung = array_fill_keys(array_keys($status), 0);

                $piket = AbsensiPiket::query()
                    ->where('status', '!=', StatusAbsensi::BelumAbsen->value)
                    ->whereHas('jadwalPiket', fn ($q) => $q->whereBetween('hari', [$awal, $akhir]))
                    ->pluck('status');

                $kegiatan = AbsensiKegiatan::query()
                    ->where('status', '!=', StatusAbsensi::BelumAbsen->value)
                    ->whereHas('kegiatan', fn ($q) => $q
                        ->whereBetween('tanggal', [$awal, $akhir])
                        ->where('status', '!=', StatusKegiatan::Batal->value))
                    ->pluck('status');

                foreach ($piket->merge($kegiatan) as $nilai) {
                    $kunci = $nilai instanceof StatusAbsensi ? $nilai->value : (string) $nilai;

                    if (array_key_exists($kunci, $hitung)) {
                        $hitung[$kunci]++;
                    }
                }

                return array_values($hitung);
            },
        );

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $warna,
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => array_values($status),
        ];
    }

    protected function getOptions(): array|RawJs|null
    {
        return [
            'maintainAspectRatio' => false,
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 10, 'padding' => 12]]],
        ];
    }
}

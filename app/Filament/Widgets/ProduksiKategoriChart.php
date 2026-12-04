<?php

namespace App\Filament\Widgets;

use App\Enums\JenisKegiatan;
use App\Enums\StatusKegiatan;
use App\Models\Kegiatan;
use App\Support\DashboardCache;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class ProduksiKategoriChart extends ChartWidget
{
    protected ?string $heading = 'Produksi Bulan Ini';

    protected ?string $description = 'Jumlah kegiatan per kategori (kecuali batal), per tanggal kegiatan.';

    protected static ?int $sort = 12;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'superadmin';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $awal = Carbon::now($zona)->startOfMonth()->toDateString();
        $akhir = Carbon::now($zona)->endOfMonth()->toDateString();

        $kategori = collect(JenisKegiatan::cases())
            ->mapWithKeys(fn (JenisKegiatan $j): array => [$j->value => $j->getLabel() ?? $j->value]);

        $data = DashboardCache::remember(
            'chart:produksi-kategori:'.$awal,
            function () use ($awal, $akhir, $kategori): array {
                $hitung = $kategori->map(fn (): int => 0);

                Kegiatan::query()
                    ->whereBetween('tanggal', [$awal, $akhir])
                    ->where('status', '!=', StatusKegiatan::Batal->value)
                    ->pluck('jenis')
                    ->each(function ($jenis) use (&$hitung): void {
                        $kunci = $jenis instanceof JenisKegiatan ? $jenis->value : (string) $jenis;

                        if ($hitung->has($kunci)) {
                            $hitung[$kunci] = $hitung[$kunci] + 1;
                        }
                    });

                return $hitung->values()->all();
            },
        );

        return [
            'datasets' => [
                [
                    'label' => 'Kegiatan',
                    'data' => $data,
                    'backgroundColor' => '#283593',
                    'borderRadius' => 6,
                    'maxBarThickness' => 34,
                ],
            ],
            'labels' => $kategori->values()->all(),
        ];
    }

    protected function getOptions(): array|RawJs|null
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}

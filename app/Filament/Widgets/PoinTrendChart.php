<?php

namespace App\Filament\Widgets;

use App\Models\PoinMutasi;
use App\Support\DashboardCache;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PoinTrendChart extends ChartWidget
{
    protected ?string $heading = 'Tren Poin 6 Bulan Terakhir';

    protected ?string $description = 'Total poin masuk per bulan (periode efektif).';

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'superadmin';
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $mulai = Carbon::now($zona)->startOfMonth()->subMonths(5);

        $bulan = collect(range(0, 5))
            ->map(fn (int $i): Carbon => $mulai->copy()->addMonths($i))
            ->keyBy(fn (Carbon $tgl): string => $tgl->format('Y-m'));

        $data = DashboardCache::remember(
            'chart:poin-trend:'.$mulai->format('Y-m'),
            function () use ($mulai, $bulan): array {
                $rows = PoinMutasi::query()
                    ->where('periode', '>=', $mulai->toDateString())
                    ->get(['periode', 'nilai']);

                $perBulan = $rows
                    ->groupBy(fn (PoinMutasi $p): string => $p->periode->format('Y-m'))
                    ->map(fn ($grup): float => (float) $grup->sum('nilai'));

                return $bulan
                    ->map(fn (Carbon $tgl, string $kunci): float => (float) ($perBulan[$kunci] ?? 0))
                    ->values()
                    ->all();
            },
        );

        $labels = $bulan
            ->map(fn (Carbon $tgl): string => $tgl->locale('id')->translatedFormat('M Y'))
            ->values()
            ->all();

        return [
            'datasets' => [
                [
                    'label' => 'Poin',
                    'data' => $data,
                    'fill' => true,
                    'tension' => 0.35,
                    'borderWidth' => 2,
                    'pointRadius' => 3,
                    'pointHoverRadius' => 5,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array|RawJs|null
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}

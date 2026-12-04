<?php

namespace App\Filament\Widgets;

use App\Enums\PoinSumber;
use App\Models\PoinMutasi;
use App\Support\DashboardCache;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PoinSumberChart extends ChartWidget
{
    protected ?string $heading = 'Asal Poin Bulan Ini';

    protected ?string $description = 'Poin bersih per sumber, termasuk koreksi.';

    protected static ?int $sort = 13;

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

        $sumber = collect(PoinSumber::cases())
            ->mapWithKeys(fn (PoinSumber $s): array => [$s->value => $s->getLabel() ?? $s->value]);

        $data = DashboardCache::remember(
            'chart:poin-sumber:'.$awal,
            function () use ($awal, $akhir, $sumber): array {
                $hitung = $sumber->map(fn (): int => 0);

                PoinMutasi::query()
                    ->whereBetween('periode', [$awal, $akhir])
                    ->get(['sumber', 'nilai'])
                    ->each(function (PoinMutasi $p) use (&$hitung): void {
                        $kunci = $p->sumber instanceof PoinSumber ? $p->sumber->value : (string) $p->sumber;

                        if ($hitung->has($kunci)) {
                            $hitung[$kunci] = $hitung[$kunci] + (int) $p->nilai;
                        }
                    });

                return $hitung->values()->all();
            },
        );

        return [
            'datasets' => [
                [
                    'label' => 'Poin',
                    'data' => $data,
                    'backgroundColor' => ['#283593', '#3B82F6', '#10B981', '#F59E0B'],
                    'borderRadius' => 6,
                    'maxBarThickness' => 34,
                ],
            ],
            'labels' => $sumber->values()->all(),
        ];
    }

    protected function getOptions(): array|RawJs|null
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => ['y' => ['ticks' => ['precision' => 0]]],
            'plugins' => ['legend' => ['display' => false]],
        ];
    }
}

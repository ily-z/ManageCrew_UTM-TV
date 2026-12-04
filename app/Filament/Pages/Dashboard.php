<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

class Dashboard extends BaseDashboard
{
    protected static bool $isDiscovered = false;

    protected static ?string $title = 'Dashboard Redaksi';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getSubheading(): string|Htmlable|null
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $sekarang = Carbon::now($zona);

        return $sekarang->locale('id')->translatedFormat('l, d F Y').' · Bulan ini '.$sekarang->locale('id')->translatedFormat('F Y').' · '.$zona;
    }

    /**
     * @return array<class-string<Widget> | WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        $widgets = Filament::getWidgets();

        return array_values(array_filter(
            $widgets,
            function (string|WidgetConfiguration $widget): bool {
                $kelas = $widget instanceof WidgetConfiguration ? $widget->widget : $widget;

                return $kelas !== AccountWidget::class;
            },
        ));
    }

    /**
     * @return int | array<string, ?int>
     */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}

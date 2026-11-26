<?php

namespace App\Filament\Concerns;

use App\Enums\StatusAbsensi;
use App\Models\Division;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;

trait HasAbsensiExportActions
{
    protected function absensiExportActions(string $jenis): array
    {
        $boleh = fn () => auth()->user()?->isAdminUtama() === true;

        $form = fn (): array => [
            Select::make('bulan')
                ->label('Periode')
                ->options(fn (): array => $this->opsiBulan())
                ->default(fn (): string => now(config('app.redaksi_timezone', 'Asia/Jakarta'))->format('Y-m'))
                ->required(),
            Select::make('divisi_id')
                ->label('Divisi')
                ->options(fn () => Division::query()->orderBy('nama')->pluck('nama', 'id'))
                ->placeholder('Semua divisi'),
            Select::make('status')
                ->label('Status')
                ->options(StatusAbsensi::class)
                ->placeholder('Semua status'),
        ];

        return [
            Action::make('export')
                ->label('Export Excel')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('success')
                ->visible($boleh)
                ->form($form)
                ->action(fn (array $data) => $this->bukaAbsensi($jenis, 'export', $data)),
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-m-table-cells')
                ->visible($boleh)
                ->form($form)
                ->action(fn (array $data) => $this->bukaAbsensi($jenis, 'csv', $data)),
            Action::make('cetak')
                ->label('Cetak / PDF')
                ->icon('heroicon-m-printer')
                ->visible($boleh)
                ->form($form)
                ->action(fn (array $data) => $this->bukaAbsensi($jenis, 'cetak', $data)),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function opsiBulan(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');

        return collect(range(0, 11))
            ->mapWithKeys(function (int $i) use ($zona): array {
                $bulan = now($zona)->startOfMonth()->subMonths($i);

                return [$bulan->format('Y-m') => $bulan->locale('id')->translatedFormat('F Y')];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function bukaAbsensi(string $jenis, string $tujuan, array $data): void
    {
        $parameter = array_filter([
            'jenis' => $jenis,
            'bulan' => $data['bulan'] ?? null,
            'divisi_id' => $data['divisi_id'] ?? null,
            'status' => $data['status'] ?? null,
        ]);

        if ($tujuan === 'export') {
            $url = route('superadmin.absensi.export', $parameter);
        } elseif ($tujuan === 'csv') {
            $url = route('superadmin.absensi.export', [...$parameter, 'format' => 'csv']);
        } else {
            $url = route('superadmin.absensi.cetak', $parameter);
        }

        $this->redirect($url);
    }
}

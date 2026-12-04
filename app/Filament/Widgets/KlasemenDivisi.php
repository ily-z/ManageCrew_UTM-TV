<?php

namespace App\Filament\Widgets;

use App\Models\EvaluasiBulanan;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Support\DashboardCache;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class KlasemenDivisi extends Widget
{
    protected string $view = 'filament.widgets.klasemen-divisi';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    protected function getViewData(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $awal = Carbon::now($zona)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        $user = auth()->user();
        $divisiId = $user?->isKoordinator() ? $user->divisi_id : null;

        $data = DashboardCache::remember(
            'klasemen:'.($divisiId ?? 'organisasi').':'.$awal->format('Y-m'),
            function () use ($awal, $akhir, $divisiId, $zona): array {
                $semua = User::crew()
                    ->aktif()
                    ->with('divisiRelasi:id,nama')
                    ->orderBy('name')
                    ->get();

                $totals = PoinMutasi::whereBetween('periode', [$awal->toDateString(), $akhir->toDateString()])
                    ->selectRaw('user_id, SUM(nilai) as total')
                    ->groupBy('user_id')
                    ->pluck('total', 'user_id');

                $skor = $semua->mapWithKeys(fn (User $crew) => [$crew->id => (int) ($totals[$crew->id] ?? 0)]);
                $nilaiUnik = $skor->values()->unique()->sortDesc()->values();

                $evaluasi = EvaluasiBulanan::whereBetween('bulan', [$awal->toDateString(), $akhir->toDateString()])
                    ->whereIn('user_id', $semua->pluck('id'))
                    ->get()
                    ->keyBy('user_id');

                $rows = $semua
                    ->map(fn (User $crew) => [
                        'user' => $crew,
                        'nama' => $crew->name,
                        'inisial' => Str::of($crew->name)
                            ->explode(' ')
                            ->filter()
                            ->map(fn (string $bagian) => Str::upper(Str::substr($bagian, 0, 1)))
                            ->take(2)
                            ->implode(''),
                        'poin' => $skor[$crew->id] ?? 0,
                        'peringkat' => $nilaiUnik->search($skor[$crew->id] ?? 0) + 1,
                        'evaluasi' => $evaluasi->get($crew->id),
                    ])
                    ->when($divisiId, fn ($daftar) => $daftar->filter(fn (array $row) => $row['user']->divisi_id === $divisiId))
                    ->sortBy([['peringkat', 'asc'], ['nama', 'asc']])
                    ->values();

                return [
                    'rows' => $rows,
                    'bulan' => $awal->locale('id')->translatedFormat('F Y'),
                    'zona' => $zona,
                    'lingkup' => $divisiId ? 'Divisi' : 'Organisasi',
                    'catatan' => $divisiId
                        ? 'Peringkat dihitung dari seluruh crew aktif, lalu daftar disaring ke divisi Anda.'
                        : 'Peringkat dihitung dari seluruh crew aktif pada periode ini.',
                ];
            },
        );

        return [
            ...$data,
            'potongCatatan' => fn (?string $teks) => Str::limit((string) $teks, 70),
        ];
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\Division;
use App\Models\EvaluasiBulanan;
use App\Models\Kegiatan;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

class LaporanBulanan extends Page
{
    protected string $view = 'filament.pages.laporan-bulanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?string $navigationLabel = 'Realisasi Bulanan';

    protected static ?string $title = 'Realisasi Bulanan';

    public string $bulan;

    public ?string $divisiId = null;

    public function mount(): void
    {
        $bulan = request('bulan');

        $this->bulan = is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)
            ? $bulan
            : Carbon::now(config('app.redaksi_timezone', 'Asia/Jakarta'))->format('Y-m');

        $this->divisiId = request('divisi_id') ?: null;
    }

    public function getBulanLabel(): string
    {
        return Carbon::parse($this->bulan.'-01')->locale('id')->translatedFormat('F Y');
    }

    protected function getViewData(): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $awal = Carbon::parse($this->bulan.'-01', $zona);
        $akhir = $awal->copy()->endOfMonth();

        // Produksi per kategori — hitung per kegiatan (satu liputan dengan banyak jobdesk terhitung 1).
        $produksi = Kegiatan::where('status', '!=', 'batal')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis')
            ->map(fn ($n) => (int) $n);

        $totalCrew = User::crew()->aktif()->count();

        // Mutasi poin per crew dalam periode — peringkat organisasi dihitung dulu,
        // baru filter divisi diterapkan untuk tampilan.
        $totals = PoinMutasi::whereBetween('periode', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('user_id, SUM(nilai) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $crew = User::crew()->aktif()
            ->when($this->divisiId, fn ($q) => $q->where('divisi_id', $this->divisiId))
            ->with('divisiRelasi:id,nama')
            ->get()
            ->map(function (User $u) use ($totals) {
                $poin = (int) ($totals[$u->id] ?? 0);

                return [
                    'user' => $u,
                    'poin' => $poin,
                ];
            })
            ->sortByDesc('poin')
            ->values();

        // Peringkat organisasi terlebih dulu (meliputi semua crew), lalu tampilkan divisi terpilih.
        $orgTotals = PoinMutasi::whereBetween('periode', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('user_id, SUM(nilai) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');
        $daftarOrg = User::crew()->aktif()->pluck('id')
            ->map(fn ($id) => (int) ($orgTotals[$id] ?? 0))
            ->sortDesc()
            ->values();

        $klasemen = $crew
            ->filter(fn ($row) => $row['poin'] > 0)
            ->map(function ($row) use ($daftarOrg) {
                $posisi = $daftarOrg->search(fn ($n) => $n === $row['poin']);
                $row['peringkat'] = $posisi === false ? 0 : $posisi + 1;

                return $row;
            })
            ->values();

        // Klasemen tidak aktif: crew aktif dengan poin 0 di periode ini.
        $tidakAktif = $crew->filter(fn ($row) => $row['poin'] === 0);

        return [
            'zona' => $zona,
            'awal' => $awal->toDateString(),
            'akhir' => $akhir->toDateString(),
            'produksi' => $produksi,
            'totalCrew' => $totalCrew,
            'klasemen' => $klasemen,
            'tidakAktif' => $tidakAktif,
            'divisiOptions' => Division::aktif()->orderBy('nama')->pluck('nama', 'id'),
            'evaluasi' => EvaluasiBulanan::whereBetween('bulan', [$awal->toDateString(), $akhir->toDateString()])->count(),
        ];
    }

    public static function canAccess(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::LAPORAN_BULANAN);
    }
}

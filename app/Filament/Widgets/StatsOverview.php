<?php

namespace App\Filament\Widgets;

use App\Enums\StatusApprovalIzin;
use App\Enums\StatusKegiatan;
use App\Enums\StatusLogbook;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\EvaluasiBulanan;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\PoinMutasi;
use App\Models\User;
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

        $poinBulanIni = (int) PoinMutasi::whereBetween('periode', [$awalBulan, $akhirBulan])
            ->when($divisiId, fn ($q) => $q->whereIn(
                'user_id',
                User::crew()->aktif()->where('divisi_id', $divisiId)->select('id'),
            ))
            ->sum('nilai');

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
            Stat::make($label('Crew Aktif', 'Anggota Divisi'), $anggotaDivisi(User::crew()->aktif())->count())
                ->icon('heroicon-m-users')
                ->color('success'),
            Stat::make('Piket Minggu Ini', $piket)
                ->icon('heroicon-m-calendar-days')
                ->color('info'),
            Stat::make('Produksi Berjalan', $produksi)
                ->icon('heroicon-m-megaphone')
                ->color('warning'),
            Stat::make($label('Logbook Menunggu', 'Logbook Bagian'), $logbookMenunggu)
                ->icon('heroicon-m-book-open')
                ->color($logbookMenunggu > 0 ? 'info' : 'gray'),
            Stat::make('Izin Menunggu Approval', $izinPending)
                ->icon('heroicon-m-clock')
                ->color($izinPending > 0 ? 'danger' : 'gray'),
            Stat::make($label('Poin Bulan Ini', 'Poin Bagian'), $poinBulanIni)
                ->icon('heroicon-m-trophy')
                ->color('success'),
            Stat::make($label('Evaluasi Bulan Ini', 'Anggota Dievaluasi'), $evaluasi)
                ->icon('heroicon-m-clipboard-document-check')
                ->color('info'),
        ];
    }
}

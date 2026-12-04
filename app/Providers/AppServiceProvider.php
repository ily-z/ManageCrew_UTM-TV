<?php

namespace App\Providers;

use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\EvaluasiBulanan;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\LogbookHarian;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Observers\JadwalPiketObserver;
use App\Observers\KegiatanObserver;
use App\Support\DashboardCache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        JadwalPiket::observe(JadwalPiketObserver::class);
        Kegiatan::observe(KegiatanObserver::class);

        $flushDashboard = static fn () => DashboardCache::flush();

        foreach ([
            AbsensiKegiatan::class,
            AbsensiPiket::class,
            EvaluasiBulanan::class,
            JadwalPiket::class,
            Kegiatan::class,
            Logbook::class,
            LogbookHarian::class,
            PoinMutasi::class,
            User::class,
        ] as $model) {
            $model::saved($flushDashboard);
            $model::deleted($flushDashboard);
        }
    }
}

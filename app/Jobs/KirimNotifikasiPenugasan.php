<?php

namespace App\Jobs;

use App\Models\NotifikasiPenugasan;
use App\Services\NotifikasiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class KirimNotifikasiPenugasan implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $notifikasiId) {}

    public function handle(NotifikasiService $notifikasiService): void
    {
        $notifikasi = NotifikasiPenugasan::find($this->notifikasiId);

        if (! $notifikasi) {
            return;
        }

        $notifikasiService->kirim($notifikasi);
    }

    public function failed(Throwable $exception): void
    {
        $notifikasi = NotifikasiPenugasan::find($this->notifikasiId);

        if ($notifikasi) {
            app(NotifikasiService::class)->tandaiGagal($notifikasi, $exception->getMessage());
        }
    }
}

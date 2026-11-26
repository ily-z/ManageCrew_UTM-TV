<?php

namespace App\Services;

use App\Enums\PoinSumber;
use App\Models\PoinMutasi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PoinService
{
    public function catat(
        User $user,
        PoinSumber $sumber,
        int $sumberId,
        ?CarbonInterface $periode = null,
        ?User $oleh = null,
        ?string $keterangan = null,
        ?int $nilai = null,
    ): PoinMutasi {
        $nilai ??= $sumber->bobot();
        $periodeDate = Carbon::parse($periode ?? now(config('app.redaksi_timezone', 'Asia/Jakarta')))->toDateString();

        for ($percobaan = 0; $percobaan < 3; $percobaan++) {
            try {
                return DB::transaction(function () use ($user, $sumber, $sumberId, $periodeDate, $oleh, $keterangan, $nilai) {
                    $mutasi = PoinMutasi::where('user_id', $user->id)
                        ->where('sumber', $sumber->value)
                        ->where('sumber_id', $sumberId)
                        ->lockForUpdate()
                        ->first();

                    if ($mutasi) {
                        if ((int) $mutasi->nilai !== $nilai) {
                            $mutasi->update([
                                'nilai' => $nilai,
                                'versi' => $mutasi->versi + 1,
                                'keterangan' => $keterangan,
                                'diperbarui_oleh' => $oleh?->id,
                            ]);
                        }

                        return $mutasi->refresh();
                    }

                    return PoinMutasi::create([
                        'user_id' => $user->id,
                        'sumber' => $sumber,
                        'sumber_id' => $sumberId,
                        'periode' => $periodeDate,
                        'nilai' => $nilai,
                        'versi' => 1,
                        'keterangan' => $keterangan,
                        'diperbarui_oleh' => $oleh?->id,
                    ]);
                });
            } catch (QueryException $e) {
                if ($percobaan === 2) {
                    throw $e;
                }
            }
        }

        return PoinMutasi::where('user_id', $user->id)
            ->where('sumber', $sumber->value)
            ->where('sumber_id', $sumberId)
            ->firstOrFail();
    }

    public function batalkan(
        User $user,
        PoinSumber $sumber,
        int $sumberId,
        ?User $oleh = null,
        ?string $keterangan = null,
    ): void {
        $mutasi = PoinMutasi::where('user_id', $user->id)
            ->where('sumber', $sumber->value)
            ->where('sumber_id', $sumberId)
            ->first();

        if (! $mutasi || (int) $mutasi->nilai === 0) {
            return;
        }

        $mutasi->update([
            'nilai' => 0,
            'versi' => $mutasi->versi + 1,
            'keterangan' => $keterangan,
            'diperbarui_oleh' => $oleh?->id,
        ]);
    }

    public function saldo(User $user, ?CarbonInterface $dari = null, ?CarbonInterface $sampai = null): int
    {
        $query = PoinMutasi::where('user_id', $user->id);

        if ($dari) {
            $query->whereDate('periode', '>=', Carbon::parse($dari)->toDateString());
        }
        if ($sampai) {
            $query->whereDate('periode', '<=', Carbon::parse($sampai)->toDateString());
        }

        return (int) $query->sum('nilai');
    }

    public function rincian(User $user, ?CarbonInterface $dari = null, ?CarbonInterface $sampai = null): Collection
    {
        $query = PoinMutasi::where('user_id', $user->id);

        if ($dari) {
            $query->whereDate('periode', '>=', Carbon::parse($dari)->toDateString());
        }
        if ($sampai) {
            $query->whereDate('periode', '<=', Carbon::parse($sampai)->toDateString());
        }

        return $query
            ->selectRaw('sumber, SUM(nilai) as total, COUNT(*) as jumlah')
            ->groupBy('sumber')
            ->get()
            ->map(fn (PoinMutasi $row) => [
                'sumber' => $row->sumber->value,
                'label' => $row->sumber->getLabel(),
                'total' => (int) $row->total,
                'jumlah' => (int) $row->jumlah,
            ]);
    }

    /**
     * @return array{total: int, peringkat: int, jumlah_crew: int, poin: int}
     */
    public function peringkat(User $user, ?CarbonInterface $dari = null, ?CarbonInterface $sampai = null): array
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $dari ??= now($zona)->startOfMonth();
        $sampai ??= now($zona)->endOfMonth();

        $totals = PoinMutasi::query()
            ->whereDate('periode', '>=', Carbon::parse($dari)->toDateString())
            ->whereDate('periode', '<=', Carbon::parse($sampai)->toDateString())
            ->selectRaw('user_id, SUM(nilai) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $crew = User::crew()->aktif()->pluck('id');
        $daftar = $crew->map(fn ($id) => (int) ($totals[$id] ?? 0))
            ->sortDesc()
            ->values();

        $poin = (int) ($totals[$user->id] ?? 0);
        $posisi = $daftar->search(fn ($n) => $n === $poin);

        return [
            'total' => $poin,
            'peringkat' => $posisi === false ? 0 : $posisi + 1,
            'jumlah_crew' => $crew->count(),
            'poin' => $poin,
        ];
    }
}

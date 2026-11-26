<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\User;
use App\Services\AbsensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsensiController extends Controller
{
    public function __construct(private AbsensiService $absensiService) {}

    public function kirim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:piket,kegiatan'],
            'reference_id' => ['required', 'integer'],
            'status' => ['required', 'in:hadir,izin,sakit'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'lokasi_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lokasi_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'kunci_permintaan' => ['nullable', 'string', 'max:64'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $fotoBaru = null;
        $buktiBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('absensi/foto', 'local');
            $data['foto_file'] = $fotoBaru;
        }
        if ($request->hasFile('bukti')) {
            $buktiBaru = $request->file('bukti')->store('absensi/bukti', 'local');
            $data['bukti_file'] = $buktiBaru;
        }

        try {
            [$absensi, $tipe, $tersimpan] = $this->absensiService->kirim(
                $user,
                $data['tipe'],
                (int) $data['reference_id'],
                $data,
            );
        } catch (\Throwable $e) {
            $this->hapusBerkasBaru($fotoBaru, $buktiBaru);

            throw $e;
        }

        if ($tersimpan) {
            $this->hapusBerkasBaru($fotoBaru, $buktiBaru);
        }

        return response()->json([
            'message' => $tersimpan
                ? 'Absensi ini sudah tersimpan sebelumnya.'
                : 'Absensi berhasil dikirim.',
            'tersimpan' => $tersimpan,
            'status' => $absensi->status,
            'waktu_terima' => optional($absensi->waktu_terima)->toIso8601String(),
            'waktu_scan' => optional($absensi->waktu_scan)->format('Y-m-d H:i:s'),
            'tipe' => $tipe,
        ]);
    }

    public function ajukanIzin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:piket,kegiatan'],
            'reference_id' => ['required', 'integer'],
            'jenis' => ['required', 'in:izin,sakit'],
            'keterangan' => ['required', 'string', 'max:2000'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'kunci_permintaan' => ['nullable', 'string', 'max:64'],
        ]);

        $buktiBaru = null;
        if ($request->hasFile('bukti')) {
            $buktiBaru = $request->file('bukti')->store('absensi/bukti', 'local');
            $data['bukti_file'] = $buktiBaru;
        }

        try {
            [$absensi, , $tersimpan] = $this->absensiService->kirim(
                $request->user(),
                $data['tipe'],
                (int) $data['reference_id'],
                [
                    'status' => $data['jenis'],
                    'keterangan' => $data['keterangan'],
                    'bukti_file' => $data['bukti_file'] ?? null,
                    'kunci_permintaan' => $data['kunci_permintaan'] ?? null,
                ],
            );
        } catch (\Throwable $e) {
            $this->hapusBerkasBaru(null, $buktiBaru);

            throw $e;
        }

        if ($tersimpan) {
            $this->hapusBerkasBaru(null, $buktiBaru);
        }

        return response()->json([
            'message' => 'Pengajuan izin terkirim. Menunggu persetujuan koordinator.',
            'status' => $absensi->status,
            'status_approval_izin' => $absensi->status_approval_izin,
        ]);
    }

    public function riwayatSaya(Request $request): JsonResponse
    {
        $user = $request->user();

        $piket = AbsensiPiket::with('jadwalPiket:id,hari,jam_mulai,jam_selesai')
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->limit(60)
            ->get();

        $kegiatan = AbsensiKegiatan::with('kegiatan:id,nama,tanggal,waktu_mulai,waktu_selesai')
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->limit(60)
            ->get();

        return response()->json(compact('piket', 'kegiatan'));
    }

    public function foto(Request $request, string $tipe, int $id): StreamedResponse
    {
        return $this->berkas($request, $tipe, $id, 'foto_file');
    }

    public function bukti(Request $request, string $tipe, int $id): StreamedResponse
    {
        return $this->berkas($request, $tipe, $id, 'bukti_file');
    }

    private function hapusBerkasBaru(?string $foto, ?string $bukti): void
    {
        foreach ([$foto, $bukti] as $path) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    private function berkas(Request $request, string $tipe, int $id, string $kolom): StreamedResponse
    {
        $absensi = $tipe === 'piket' ? AbsensiPiket::findOrFail($id) : AbsensiKegiatan::findOrFail($id);

        /** @var User $user */
        $user = $request->user();

        $boleh = $absensi->user_id === $user->id || $user->canViewAllDivisions();

        if (! $boleh && $user->isKoordinator()) {
            $boleh = $absensi->user?->divisi_id !== null && $absensi->user->divisi_id === $user->divisi_id;
        }

        abort_unless($boleh, 403);

        $path = $absensi->{$kolom};

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store, private']);
    }
}

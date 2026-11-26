<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusLogbook;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\LogbookHarian;
use App\Models\LogbookRiwayat;
use App\Models\User;
use App\Services\LogbookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogbookController extends Controller
{
    public function __construct(private LogbookService $logbookService) {}

    public function index(Request $request): JsonResponse
    {
        $logbook = Logbook::with('kegiatan:id,nama,tanggal,status')
            ->where('user_id', $request->user()->id)
            // Draf dari penugasan yang sudah berakhir tidak ditampilkan lagi.
            ->where(function ($q) {
                $q->whereNull('penugasan_id')
                    ->orWhere('status', '!=', StatusLogbook::Draft->value)
                    ->orWhereHas('penugasan', fn ($p) => $p->whereNull('selesai_at'));
            })
            ->latest('submitted_at')
            ->latest('id')
            ->limit(50)
            ->get();

        $harian = LogbookHarian::where('user_id', $request->user()->id)
            ->latest('tanggal')
            ->limit(30)
            ->get();

        return response()->json(compact('logbook', 'harian'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kegiatan_id' => ['required', 'integer', 'exists:kegiatan,id'],
            'isi' => ['required', 'string', 'min:10'],
            'versi' => ['nullable', 'integer', 'min:1'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,zip', 'max:10240'],
        ]);

        $this->logbookService->pastikanPeserta(
            $request->user(),
            Kegiatan::findOrFail((int) $data['kegiatan_id']),
        );

        $lampiran = null;
        if ($request->hasFile('lampiran')) {
            $lampiran = $request->file('lampiran')->store('logbook', 'local');
        }

        try {
            $logbook = $this->logbookService->kirim(
                $request->user(),
                (int) $data['kegiatan_id'],
                $data['isi'],
                $lampiran,
                isset($data['versi']) ? (int) $data['versi'] : null,
            );
        } catch (\Throwable $e) {
            if ($lampiran) {
                Storage::disk('local')->delete($lampiran);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Logbook terkirim. Menunggu pemeriksaan.',
            'logbook' => $logbook,
        ], 201);
    }

    public function update(Request $request, Logbook $logbook): JsonResponse
    {
        if ($logbook->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($logbook->status === StatusLogbook::Disetujui) {
            return response()->json(['message' => 'Logbook sudah disetujui dan tidak bisa diubah.'], 422);
        }

        $data = $request->validate([
            'isi' => ['required', 'string', 'min:10'],
            'versi' => ['nullable', 'integer', 'min:1'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,zip', 'max:10240'],
        ]);

        $this->logbookService->pastikanBisaDiperbarui($logbook, $request->user());

        $lampiran = null;
        if ($request->hasFile('lampiran')) {
            $lampiran = $request->file('lampiran')->store('logbook', 'local');
        }

        try {
            $logbook = $this->logbookService->perbarui(
                $logbook,
                $request->user(),
                $data['isi'],
                $lampiran,
                isset($data['versi']) ? (int) $data['versi'] : $logbook->versi,
            );
        } catch (\Throwable $e) {
            if ($lampiran) {
                Storage::disk('local')->delete($lampiran);
            }

            throw $e;
        }

        return response()->json(['message' => 'Logbook diperbarui dan dikirim ulang.', 'logbook' => $logbook]);
    }

    public function harian(Request $request): JsonResponse
    {
        $harian = LogbookHarian::where('user_id', $request->user()->id)
            ->latest('tanggal')
            ->limit(30)
            ->get();

        return response()->json(['harian' => $harian]);
    }

    public function simpanHarian(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'uraian' => ['required', 'string', 'min:10'],
            'hasil' => ['nullable', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,zip', 'max:10240'],
        ]);

        $lampiran = null;
        if ($request->hasFile('lampiran')) {
            $lampiran = $request->file('lampiran')->store('logbook-harian', 'local');
        }

        $entri = $this->logbookService->kirimHarian(
            $request->user(),
            $data['tanggal'],
            $data['uraian'],
            $data['hasil'] ?? null,
            $lampiran,
        );

        return response()->json([
            'message' => 'Logbook harian tersimpan.',
            'harian' => $entri,
        ], 201);
    }

    public function lampiran(Request $request, Logbook $logbook): StreamedResponse
    {
        $this->pastikanBolehAkses($request->user(), $logbook->user_id);

        $path = $logbook->file_lampiran;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store, private']);
    }

    public function lampiranRiwayat(Request $request, LogbookRiwayat $riwayat): StreamedResponse
    {
        $this->pastikanBolehAkses($request->user(), $riwayat->logbook->user_id);

        $path = $riwayat->file_lampiran;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store, private']);
    }

    public function lampiranHarian(Request $request, LogbookHarian $harian): StreamedResponse
    {
        $this->pastikanBolehAkses($request->user(), $harian->user_id);

        $path = $harian->file_lampiran;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'no-store, private']);
    }

    private function pastikanBolehAkses(User $user, int $pemilikId): void
    {
        $boleh = $user->id === $pemilikId || $user->canViewAllDivisions();

        if (! $boleh && $user->isKoordinator()) {
            $pemilik = User::find($pemilikId);
            $boleh = $pemilik !== null && $pemilik->divisi_id !== null && $pemilik->divisi_id === $user->divisi_id;
        }

        abort_unless($boleh, 403);
    }
}

<?php

namespace App\Filament\Concerns;

use App\Models\User;
use Illuminate\Validation\ValidationException;

trait ValidatesPenilaianTarget
{
    protected function pastikanTargetPenilaianValid(int $userId, string $field = 'data.user_id'): void
    {
        $penilai = auth()->user();

        abort_unless($penilai?->canEvaluateMonthly(), 403);

        $target = User::crew()->find($userId);

        if (! $target) {
            throw ValidationException::withMessages([
                $field => 'Anggota yang dipilih bukan crew.',
            ]);
        }

        if ($penilai->isKoordinator() && $penilai->divisi_id && (int) $target->divisi_id !== (int) $penilai->divisi_id) {
            throw ValidationException::withMessages([
                $field => 'Anda hanya bisa menilai anggota divisi Anda.',
            ]);
        }
    }
}

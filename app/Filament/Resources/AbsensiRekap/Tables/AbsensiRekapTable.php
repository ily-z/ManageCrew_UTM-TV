<?php

namespace App\Filament\Resources\AbsensiRekap\Tables;

use App\Enums\StatusAbsensi;
use App\Enums\StatusApprovalIzin;
use App\Models\Division;
use App\Services\AbsensiService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select as FormSelect;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AbsensiRekapTable
{
    public static function approveRejectActions(): array
    {
        $boleh = fn () => auth()->user()?->isAdminUtama() === true;

        return [
            Action::make('approveIzin')
                ->label('Setujui Izin')
                ->icon('heroicon-m-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn ($record) => $boleh()
                    && $record->status_approval_izin === StatusApprovalIzin::Pending
                    && in_array($record->status, [StatusAbsensi::Izin, StatusAbsensi::Sakit], true))
                ->action(fn ($record) => $record->update(['status_approval_izin' => StatusApprovalIzin::Approved])),
            Action::make('rejectIzin')
                ->label('Tolak Izin')
                ->icon('heroicon-m-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn ($record) => $boleh()
                    && $record->status_approval_izin === StatusApprovalIzin::Pending
                    && in_array($record->status, [StatusAbsensi::Izin, StatusAbsensi::Sakit], true))
                ->action(fn ($record) => $record->update([
                    'status_approval_izin' => StatusApprovalIzin::Rejected,
                    'status' => StatusAbsensi::BelumAbsen,
                ])),
        ];
    }

    public static function koreksiAction(string $jenis): Action
    {
        return Action::make('koreksi')
            ->label('Koreksi Status')
            ->icon('heroicon-m-pencil-square')
            ->color('warning')
            ->visible(fn () => auth()->user()?->isAdminUtama() === true)
            ->form([
                FormSelect::make('status')
                    ->label('Status Baru')
                    ->options([
                        StatusAbsensi::Hadir->value => 'Hadir',
                        StatusAbsensi::Izin->value => 'Izin',
                        StatusAbsensi::Sakit->value => 'Sakit',
                        StatusAbsensi::Alpa->value => 'Alpa',
                    ])
                    ->required(),
                Textarea::make('alasan')
                    ->label('Alasan Koreksi')
                    ->required()
                    ->helperText('Disimpan pada riwayat koreksi dan dipakai menyesuaikan poin.'),
            ])
            ->action(function (array $data, $record) use ($jenis) {
                try {
                    app(AbsensiService::class)->koreksi(
                        auth()->user(),
                        $jenis,
                        $record->id,
                        StatusAbsensi::from($data['status']),
                        $data['alasan'],
                    );
                } catch (ValidationException $e) {
                    Notification::make()
                        ->title('Koreksi gagal')
                        ->body(collect($e->errors())->flatten()->first())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()->title('Status absensi dikoreksi dan poin disesuaikan.')->success()->send();
            });
    }

    /**
     * @param  callable(Builder, mixed, string): Builder  $tanggalQuery
     */
    public static function commonFilters(callable $tanggalQuery): array
    {
        return [
            SelectFilter::make('user')
                ->relationship('user', 'name')
                ->searchable()
                ->preload(),
            SelectFilter::make('divisi_id')
                ->label('Divisi')
                ->options(fn () => Division::query()->orderBy('nama')->pluck('nama', 'id'))
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['value'] ?? null, fn (Builder $q, $divisiId) => $q->whereHas(
                        'user',
                        fn (Builder $u) => $u->where('divisi_id', $divisiId),
                    ))),
            SelectFilter::make('status')
                ->options(StatusAbsensi::class),
            Filter::make('rentang_tanggal')
                ->form([
                    DatePicker::make('dari'),
                    DatePicker::make('sampai'),
                ])
                ->query(function (Builder $query, array $data) use ($tanggalQuery) {
                    if ($data['dari'] ?? null) {
                        $query = $tanggalQuery($query, $data['dari'], '>=');
                    }
                    if ($data['sampai'] ?? null) {
                        $query = $tanggalQuery($query, $data['sampai'], '<=');
                    }

                    return $query;
                }),
        ];
    }
}

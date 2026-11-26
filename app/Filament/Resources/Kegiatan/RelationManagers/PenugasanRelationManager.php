<?php

namespace App\Filament\Resources\Kegiatan\RelationManagers;

use App\Models\Penugasan;
use App\Models\ProduksiSlot;
use App\Models\User;
use App\Services\ProduksiService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PenugasanRelationManager extends RelationManager
{
    protected static string $relationship = 'penugasan';

    protected static ?string $title = 'Penugasan & Rolling';

    public static function canViewForRecord(Model $ownerRecord, string $panel): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $bolehKelola = fn () => auth()->user()?->isAdminUtama() === true;

        return $table
            ->defaultSort('mulai_at', 'desc')
            ->columns([
                TextColumn::make('jobdesk')
                    ->label('Jobdesk')
                    ->badge()
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Crew')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('divisi.nama')
                    ->label('Divisi Saat Ditugaskan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mulai_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i', config('app.redaksi_timezone', 'Asia/Jakarta')),
                TextColumn::make('selesai_at')
                    ->label('Selesai')
                    ->dateTime('d M Y H:i', config('app.redaksi_timezone', 'Asia/Jakarta'))
                    ->placeholder('Aktif'),
                TextColumn::make('versi')
                    ->label('Versi')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('notifikasiTerakhir.status')
                    ->label('Notifikasi')
                    ->badge()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status_penugasan')
                    ->label('Status')
                    ->options([
                        'aktif' => 'Aktif',
                        'selesai' => 'Selesai',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'aktif' => $query->whereNull('selesai_at'),
                        'selesai' => $query->whereNotNull('selesai_at'),
                        default => $query,
                    }),
                SelectFilter::make('slot_id')
                    ->label('Slot')
                    ->relationship('slot', 'jobdesk'),
            ])
            ->headerActions([
                Action::make('tugaskan')
                    ->label('Tambah / Ganti Penugasan')
                    ->icon('heroicon-m-user-plus')
                    ->color('primary')
                    ->visible(fn () => $bolehKelola())
                    ->form([
                        Select::make('slot_id')
                            ->label('Slot jobdesk')
                            ->options(fn () => $this->getOwnerRecord()->slot()->pluck('jobdesk', 'id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set, $state) => $set(
                                'diharapkan_aktif_id',
                                $state ? (ProduksiSlot::find($state)?->penugasanAktif?->id ?? 0) : 0,
                            ))
                            ->helperText('Belum ada slot? Tambahkan lewat form kegiatan.'),
                        Hidden::make('diharapkan_aktif_id'),
                        Select::make('user_id')
                            ->label('Crew pengganti')
                            ->options(fn () => User::crew()->aktif()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live(),
                        Placeholder::make('ringkasan')
                            ->content(function (Get $get) {
                                $slot = ProduksiSlot::find($get('slot_id'));
                                $lama = $slot?->penugasanAktif?->user?->name;
                                $baru = User::find($get('user_id'))?->name;

                                return 'Slot '.($slot?->jobdesk ?? '-').' · Lama: '.($lama ?? 'kosong').' → Baru: '.($baru ?? '-');
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            $slot = ProduksiSlot::findOrFail($data['slot_id']);
                            $crew = User::findOrFail($data['user_id']);

                            app(ProduksiService::class)->tugaskan(
                                $slot,
                                $crew,
                                auth()->user(),
                                (int) ($data['diharapkan_aktif_id'] ?? 0),
                            );

                            Notification::make()
                                ->title('Penugasan disimpan. Draf logbook crew baru sudah dibuat.')
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Penugasan gagal')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('ganti')
                    ->label('Ganti Crew')
                    ->icon('heroicon-m-arrows-right-left')
                    ->color('warning')
                    ->visible(fn (Penugasan $record) => $record->selesai_at === null && $bolehKelola())
                    ->modalDescription(fn (Penugasan $record) => 'Mengganti '.($record->user?->name ?? '-')
                        .' pada slot '.($record->slot?->jobdesk ?? '-')
                        .' untuk '.($record->kegiatan?->nama ?? '-').'.')
                    ->form([
                        Select::make('user_id')
                            ->label('Crew baru')
                            ->options(fn () => User::crew()->aktif()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, Penugasan $record) {
                        try {
                            app(ProduksiService::class)->ganti($record, User::findOrFail($data['user_id']), auth()->user());

                            Notification::make()
                                ->title('Crew diganti. Penugasan lama diakhiri dan draf baru dibuat.')
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Ganti crew gagal')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Penugasan $record) => $record->selesai_at === null && $bolehKelola())
                    ->action(function (Penugasan $record) {
                        app(ProduksiService::class)->batalkan($record, auth()->user());

                        Notification::make()
                            ->title('Penugasan dibatalkan. Crew kehilangan akses kirim lewat tautan lama.')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}

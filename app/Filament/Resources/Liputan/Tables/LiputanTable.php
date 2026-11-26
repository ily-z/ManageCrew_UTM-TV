<?php

namespace App\Filament\Resources\Liputan\Tables;

use App\Models\Kegiatan;
use App\Models\User;
use App\Services\ProduksiService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class LiputanTable
{
    /**
     * Jobdesk liputan beserta slug divisi yang biasanya mengisinya.
     *
     * @var array<string, string>
     */
    private const JOBDESK = [
        'Reporter' => 'reporter',
        'Campers' => 'campers',
        'Admin' => 'administrasi-kerjasama',
        'Desain' => 'desain-grafis',
        'Editor' => 'editor',
    ];

    public static function configure(Table $table): Table
    {
        $bolehKelola = fn (): bool => auth()->user()?->isAdminUtama() === true;

        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Acara')
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('tanggal')
                    ->label('Tanggal Acara')
                    ->date('D, d M Y')
                    ->sortable(),
                TextColumn::make('waktu_mulai')
                    ->label('Waktu')
                    ->time('H:i'),
                TextColumn::make('lokasi')
                    ->label('Tempat Acara')
                    ->limit(40),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('penugasan_count')
                    ->counts('penugasan')
                    ->label('Anggota Ditugaskan'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible($bolehKelola),
            ])
            ->recordActions([
                Action::make('tugaskanAnggota')
                    ->label('Tugaskan Anggota')
                    ->icon('heroicon-m-user-plus')
                    ->color('primary')
                    ->visible($bolehKelola)
                    ->modalHeading('Tugaskan Anggota Liputan')
                    ->modalDescription('Pilih crew untuk tiap jobdesk. Kolom yang dikosongkan tidak mengubah penugasan yang sudah ada.')
                    ->modalSubmitActionLabel('Simpan Penugasan')
                    ->modalWidth('xl')
                    ->form(fn (Kegiatan $record): array => self::formTugaskan($record))
                    ->action(function (Kegiatan $record, array $data): void {
                        $service = app(ProduksiService::class);
                        $jumlah = 0;

                        try {
                            foreach (self::JOBDESK as $jobdesk => $divisi) {
                                $userId = $data['jobdesk_'.$divisi] ?? null;

                                if (blank($userId)) {
                                    continue;
                                }

                                $slot = $record->slot()->firstOrCreate(
                                    ['jobdesk' => $jobdesk],
                                    ['urutan' => ((int) $record->slot()->max('urutan')) + 1],
                                );

                                if ($slot->penugasanAktif?->user_id === (int) $userId) {
                                    continue;
                                }

                                $service->tugaskan(
                                    $slot,
                                    User::findOrFail($userId),
                                    auth()->user(),
                                );

                                $jumlah++;
                            }
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Penugasan gagal')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title($jumlah > 0 ? $jumlah.' anggota berhasil ditugaskan.' : 'Tidak ada penugasan baru.')
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->visible($bolehKelola),
                DeleteAction::make()
                    ->visible($bolehKelola),
            ]);
    }

    /**
     * @return array<int, Select>
     */
    private static function formTugaskan(Kegiatan $record): array
    {
        $fields = [];

        foreach (self::JOBDESK as $jobdesk => $divisi) {
            $slot = $record->slot()->where('jobdesk', $jobdesk)->first();
            $sekarang = $slot?->penugasanAktif?->user?->name;

            $fields[] = Select::make('jobdesk_'.$divisi)
                ->label($jobdesk)
                ->options(
                    User::crew()
                        ->aktif()
                        ->whereHas('divisiRelasi', fn (Builder $query) => $query->where('slug', $divisi))
                        ->orderBy('name')
                        ->pluck('name', 'id'),
                )
                ->searchable()
                ->placeholder('Pilih crew '.$jobdesk)
                ->helperText('Saat ini: '.($sekarang ?? 'belum ada'));
        }

        return $fields;
    }
}

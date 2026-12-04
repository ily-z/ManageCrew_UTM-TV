<?php

namespace App\Filament\Resources\LogbookResource;

use App\Enums\StatusLogbook;
use App\Filament\Resources\LogbookResource\Pages\ListLogbooks;
use App\Models\Division;
use App\Models\Logbook;
use App\Services\LogbookService;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class LogbookResource extends Resource
{
    protected static ?string $model = Logbook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi';

    protected static ?string $modelLabel = 'Logbook';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::LOGBOOK);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'kegiatan:id,nama',
            'user:id,name,divisi_id',
            'user.divisiRelasi:id,nama',
            'pemeriksa:id,name',
        ]);
        $user = auth()->user();

        if ($user?->isKoordinator() && $user->divisi_id) {
            $query->whereHas('user', fn (Builder $q) => $q->where('divisi_id', $user->divisi_id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'asc')
            ->columns([
                TextColumn::make('kegiatan.nama')
                    ->label('Kegiatan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Anggota')
                    ->searchable(),
                TextColumn::make('user.divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('isi')
                    ->limit(60),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('versi')
                    ->label('Versi')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('catatan_admin')
                    ->label('Catatan Pemeriksa')
                    ->limit(40)
                    ->placeholder('-'),
                TextColumn::make('pemeriksa.name')
                    ->label('Diperiksa Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('submitted_at')
                    ->label('Dikirim')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(StatusLogbook::class)
                    ->default(StatusLogbook::Dikirim->value),
                SelectFilter::make('divisi_id')
                    ->label('Divisi')
                    ->options(fn () => Division::query()->orderBy('nama')->pluck('nama', 'id'))
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['value'] ?? null, fn (Builder $q, $divisiId) => $q->whereHas(
                            'user',
                            fn (Builder $u) => $u->where('divisi_id', $divisiId),
                        ))),
                SelectFilter::make('user')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('kegiatan')
                    ->relationship('kegiatan', 'nama')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === StatusLogbook::Dikirim
                        && auth()->user()?->canApproveLogbook())
                    ->action(function ($record) {
                        try {
                            app(LogbookService::class)->setujui($record, auth()->user(), $record->versi);
                            Notification::make()->title('Logbook disetujui. Poin ditambahkan.')->success()->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Tidak bisa menyetujui')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('mintaRevisi')
                    ->label('Minta Revisi')
                    ->icon('heroicon-m-arrow-path')
                    ->color('danger')
                    ->form([
                        Textarea::make('catatan_admin')
                            ->label('Catatan Revisi')
                            ->required()
                            ->helperText('Akan terlihat oleh anggota di web app.'),
                    ])
                    ->visible(fn ($record) => $record->status === StatusLogbook::Dikirim
                        && auth()->user()?->canApproveLogbook())
                    ->action(function (array $data, $record) {
                        try {
                            app(LogbookService::class)->mintaRevisi(
                                $record,
                                auth()->user(),
                                $data['catatan_admin'],
                                $record->versi,
                            );
                            Notification::make()->title('Revisi diminta.')->success()->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Tidak bisa meminta revisi')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->modalHeading(fn ($record) => 'Logbook '.$record->user?->name)
                    ->modalContent(fn ($record) => view('filament.logbook-detail', ['logbook' => $record])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\PoinResource;

use App\Enums\PoinSumber;
use App\Filament\Resources\PoinResource\Pages\ListPoin;
use App\Models\Division;
use App\Models\PoinMutasi;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PoinResource extends Resource
{
    protected static ?string $model = PoinMutasi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi';

    protected static ?string $modelLabel = 'Mutasi Poin';

    protected static ?int $navigationSort = 9;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::POIN);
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
        $query = parent::getEloquentQuery();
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
            ->defaultSort('periode', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Crew')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('sumber')
                    ->badge(),
                TextColumn::make('periode')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('nilai')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('versi')
                    ->label('Versi')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('keterangan')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('diperbaruiOleh.name')
                    ->label('Diperbarui Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('sumber')
                    ->options(PoinSumber::class),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPoin::route('/'),
        ];
    }
}

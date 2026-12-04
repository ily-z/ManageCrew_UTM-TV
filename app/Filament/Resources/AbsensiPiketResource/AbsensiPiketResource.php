<?php

namespace App\Filament\Resources\AbsensiPiketResource;

use App\Filament\Resources\AbsensiPiketResource\Pages\ListAbsensiPikets;
use App\Filament\Resources\AbsensiPiketResource\Tables\AbsensiPiketTable;
use App\Models\AbsensiPiket;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AbsensiPiketResource extends Resource
{
    protected static ?string $model = AbsensiPiket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $modelLabel = 'Absensi Piket';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::ABSENSI_PIKET);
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
            'user:id,name,divisi_id',
            'user.divisiRelasi:id,nama',
            'jadwalPiket',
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
        return AbsensiPiketTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAbsensiPikets::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\AbsensiKegiatanResource;

use App\Filament\Resources\AbsensiKegiatanResource\Pages\ListAbsensiKegiatans;
use App\Filament\Resources\AbsensiKegiatanResource\Tables\AbsensiKegiatanTable;
use App\Models\AbsensiKegiatan;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AbsensiKegiatanResource extends Resource
{
    protected static ?string $model = AbsensiKegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $modelLabel = 'Absensi Kegiatan';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::ABSENSI_KEGIATAN);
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
            'kegiatan:id,nama,tanggal',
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
        return AbsensiKegiatanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAbsensiKegiatans::route('/'),
        ];
    }
}

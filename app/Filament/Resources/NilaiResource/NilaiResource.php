<?php

namespace App\Filament\Resources\NilaiResource;

use App\Filament\Resources\NilaiResource\Pages\CreateNilai;
use App\Filament\Resources\NilaiResource\Pages\EditNilai;
use App\Filament\Resources\NilaiResource\Pages\ListNilais;
use App\Filament\Resources\NilaiResource\Schemas\NilaiForm;
use App\Filament\Resources\NilaiResource\Tables\NilaiTable;
use App\Models\Nilai;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class NilaiResource extends Resource
{
    protected static ?string $model = Nilai::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi';

    protected static ?string $modelLabel = 'Nilai';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::NILAI);
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->canEvaluateMonthly();
    }

    public static function canEdit($record): bool
    {
        return (bool) auth()->user()?->canEvaluateMonthly();
    }

    public static function canDelete($record): bool
    {
        return (bool) auth()->user()?->canEvaluateMonthly();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'kegiatan:id,nama',
            'user:id,name,divisi_id',
            'user.divisiRelasi:id,nama',
            'penilai:id,name',
        ]);
        $user = auth()->user();

        if ($user?->isKoordinator() && $user->divisi_id) {
            $query->whereHas('user', fn (Builder $q) => $q->where('divisi_id', $user->divisi_id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return NilaiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NilaiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNilais::route('/'),
            'create' => CreateNilai::route('/create'),
            'edit' => EditNilai::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\StaffMudaResource;

use App\Enums\UserRole;
use App\Filament\Resources\StaffMudaResource\Pages\ListStaffMuda;
use App\Filament\Resources\StaffMudaResource\Tables\StaffMudaTable;
use App\Models\User;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StaffMudaResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Anggota Crew';

    protected static ?string $navigationLabel = 'Staff Muda';

    protected static ?string $modelLabel = 'Staff Muda';

    protected static ?string $pluralModelLabel = 'Staff Muda';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::STAFF_MUDA);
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
        $query = parent::getEloquentQuery()
            ->with('divisiRelasi')
            ->where('role', UserRole::StaffMuda->value);

        $user = auth()->user();

        if ($user?->isKoordinator() && $user->divisi_id) {
            $query->where('divisi_id', $user->divisi_id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return StaffMudaTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffMuda::route('/'),
        ];
    }
}

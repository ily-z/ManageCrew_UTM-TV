<?php

namespace App\Filament\Resources\StaffAhliResource;

use App\Enums\UserRole;
use App\Filament\Resources\StaffAhliResource\Pages\ListStaffAhli;
use App\Filament\Resources\StaffAhliResource\Tables\StaffAhliTable;
use App\Models\User;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StaffAhliResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Anggota Crew';

    protected static ?string $navigationLabel = 'Staff Ahli';

    protected static ?string $modelLabel = 'Staff Ahli';

    protected static ?string $pluralModelLabel = 'Staff Ahli';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::STAFF_AHLI);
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
        return parent::getEloquentQuery()
            ->with('divisiRelasi')
            ->whereIn('role', [
                UserRole::SuperAdmin->value,
                UserRole::Admin->value,
                UserRole::StaffAhli->value,
            ]);
    }

    public static function table(Table $table): Table
    {
        return StaffAhliTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffAhli::route('/'),
        ];
    }
}

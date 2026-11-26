<?php

namespace App\Filament\Resources\Liputan;

use App\Enums\JenisKegiatan;
use App\Filament\Resources\Liputan\Pages\CreateLiputan;
use App\Filament\Resources\Liputan\Pages\EditLiputan;
use App\Filament\Resources\Liputan\Pages\ListLiputan;
use App\Filament\Resources\Liputan\Schemas\LiputanForm;
use App\Filament\Resources\Liputan\Tables\LiputanTable;
use App\Models\Kegiatan;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LiputanResource extends Resource
{
    protected static ?string $model = Kegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Liputan';

    protected static ?string $modelLabel = 'Liputan';

    protected static ?string $pluralModelLabel = 'Liputan';

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::LIPUTAN);
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->isAdminUtama();
    }

    public static function canEdit($record): bool
    {
        return (bool) auth()->user()?->isAdminUtama();
    }

    public static function canDelete($record): bool
    {
        return (bool) auth()->user()?->isAdminUtama();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('jenis', JenisKegiatan::Liputan);
    }

    public static function getNavigationItems(): array
    {
        $routeBase = static::getRouteBaseName();

        $items = [
            NavigationItem::make('Liputan')
                ->group('Liputan')
                ->icon(Heroicon::OutlinedMegaphone)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs(
                    $routeBase.'.index',
                    $routeBase.'.edit',
                ))
                ->url(static::getUrl('index')),
        ];

        if (static::canCreate()) {
            $items[] = NavigationItem::make('Tambah Liputan')
                ->group('Liputan')
                ->icon('heroicon-o-plus-circle')
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs($routeBase.'.create'))
                ->url(static::getUrl('create'));
        }

        return $items;
    }

    public static function form(Schema $schema): Schema
    {
        return LiputanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LiputanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLiputan::route('/'),
            'create' => CreateLiputan::route('/create'),
            'edit' => EditLiputan::route('/{record}/edit'),
        ];
    }
}

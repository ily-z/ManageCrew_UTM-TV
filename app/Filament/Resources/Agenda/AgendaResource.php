<?php

namespace App\Filament\Resources\Agenda;

use App\Enums\JenisKegiatan;
use App\Filament\Resources\Agenda\Pages\CreateAgenda;
use App\Filament\Resources\Agenda\Pages\EditAgenda;
use App\Filament\Resources\Agenda\Pages\ListAgenda;
use App\Filament\Resources\Agenda\Schemas\AgendaForm;
use App\Filament\Resources\Agenda\Tables\AgendaTable;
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

class AgendaResource extends Resource
{
    protected static ?string $model = Kegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $modelLabel = 'Acara';

    protected static ?string $pluralModelLabel = 'Acara';

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::AGENDA);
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
        return parent::getEloquentQuery()->where('jenis', JenisKegiatan::Agenda);
    }

    public static function getNavigationItems(): array
    {
        $routeBase = static::getRouteBaseName();

        $items = [
            NavigationItem::make('Daftar Acara')
                ->group('Agenda')
                ->icon('heroicon-o-list-bullet')
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs(
                    $routeBase.'.index',
                    $routeBase.'.edit',
                ))
                ->url(static::getUrl('index')),
        ];

        if (static::canCreate()) {
            $items[] = NavigationItem::make('Tambah Acara')
                ->group('Agenda')
                ->icon('heroicon-o-plus-circle')
                ->sort(2)
                ->isActiveWhen(fn (): bool => request()->routeIs($routeBase.'.create'))
                ->url(static::getUrl('create'));
        }

        return $items;
    }

    public static function form(Schema $schema): Schema
    {
        return AgendaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgendaTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgenda::route('/'),
            'create' => CreateAgenda::route('/create'),
            'edit' => EditAgenda::route('/{record}/edit'),
        ];
    }
}

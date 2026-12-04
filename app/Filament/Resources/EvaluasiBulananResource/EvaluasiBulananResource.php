<?php

namespace App\Filament\Resources\EvaluasiBulananResource;

use App\Filament\Resources\EvaluasiBulananResource\Pages\CreateEvaluasiBulanan;
use App\Filament\Resources\EvaluasiBulananResource\Pages\EditEvaluasiBulanan;
use App\Filament\Resources\EvaluasiBulananResource\Pages\ListEvaluasiBulanans;
use App\Filament\Resources\EvaluasiBulananResource\Schemas\EvaluasiBulananForm;
use App\Filament\Resources\EvaluasiBulananResource\Tables\EvaluasiBulananTable;
use App\Models\EvaluasiBulanan;
use App\Support\PanelMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EvaluasiBulananResource extends Resource
{
    protected static ?string $model = EvaluasiBulanan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi';

    protected static ?string $navigationLabel = 'Evaluasi Bulanan';

    protected static ?string $modelLabel = 'Evaluasi Bulanan';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return PanelMenu::allows(auth()->user()?->role, PanelMenu::EVALUASI_BULANAN);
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
            'user:id,name,divisi_id',
            'user.divisiRelasi:id,nama',
            'penilai:id,name',
        ]);
        $user = auth()->user();

        // Koordinator hanya melihat dan menilai anggota divisinya sendiri.
        if ($user?->isKoordinator() && $user->divisi_id) {
            $query->whereHas('user', fn (Builder $q) => $q->where('divisi_id', $user->divisi_id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return EvaluasiBulananForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EvaluasiBulananTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvaluasiBulanans::route('/'),
            'create' => CreateEvaluasiBulanan::route('/create'),
            'edit' => EditEvaluasiBulanan::route('/{record}/edit'),
        ];
    }
}

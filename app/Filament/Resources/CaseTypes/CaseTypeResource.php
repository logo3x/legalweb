<?php

namespace App\Filament\Resources\CaseTypes;

use App\Filament\Resources\CaseTypes\Pages\CreateCaseType;
use App\Filament\Resources\CaseTypes\Pages\EditCaseType;
use App\Filament\Resources\CaseTypes\Pages\ListCaseTypes;
use App\Filament\Resources\CaseTypes\Pages\ViewCaseType;
use App\Filament\Resources\CaseTypes\Schemas\CaseTypeForm;
use App\Filament\Resources\CaseTypes\Tables\CaseTypesTable;
use App\Models\CaseType;
use BackedEnum;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CaseTypeResource extends Resource
{
    protected static ?string $model = CaseType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $modelLabel = 'Tipo de proceso';

    protected static ?string $pluralModelLabel = 'Tipos de proceso';

    /**
     * Los nombres se muestran tal como estan escritos ("Flujos de proceso", no "Flujos De Proceso").
     */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Tipos de proceso';

    protected static ?int $navigationSort = 33;

    /**
     * Los tipos y flujos procesales son compartidos por todas las firmas: solo el superadmin los modifica.
     */
    private static function isSuperadmin(): bool
    {
        return auth()->user()?->role === 'superadmin';
    }

    public static function canCreate(): bool
    {
        return static::isSuperadmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isSuperadmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isSuperadmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::isSuperadmin();
    }

    public static function form(Schema $schema): Schema
    {
        return CaseTypeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tipo de proceso')
                ->columns(['default' => 1, 'sm' => 3])
                ->schema([
                    TextEntry::make('name')->label('Nombre'),
                    IconEntry::make('is_active')->label('Activo')->boolean(),
                    ColorEntry::make('color')->label('Color'),
                    TextEntry::make('description')->label('Descripción')->placeholder('Sin descripción')->columnSpanFull(),
                ]),
            Section::make('Flujos procesales')
                ->description('Abra un flujo para ver sus etapas paso a paso, con el plazo de cada una.')
                ->schema([
                    ViewEntry::make('flows')->hiddenLabel()->view('filament.infolists.type-flows'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return CaseTypesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCaseTypes::route('/'),
            'create' => CreateCaseType::route('/create'),
            'view' => ViewCaseType::route('/{record}'),
            'edit' => EditCaseType::route('/{record}/edit'),
        ];
    }
}

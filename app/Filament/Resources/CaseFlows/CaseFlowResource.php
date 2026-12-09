<?php

namespace App\Filament\Resources\CaseFlows;

use App\Filament\Resources\CaseFlows\Pages\CreateCaseFlow;
use App\Filament\Resources\CaseFlows\Pages\EditCaseFlow;
use App\Filament\Resources\CaseFlows\Pages\ListCaseFlows;
use App\Filament\Resources\CaseFlows\Pages\ViewCaseFlow;
use App\Filament\Resources\CaseFlows\Schemas\CaseFlowForm;
use App\Filament\Resources\CaseFlows\Tables\CaseFlowsTable;
use App\Filament\Resources\CaseTypes\CaseTypeResource;
use App\Models\CaseFlow;
use BackedEnum;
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

class CaseFlowResource extends Resource
{
    protected static ?string $model = CaseFlow::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $modelLabel = 'Flujo de proceso';

    protected static ?string $pluralModelLabel = 'Flujos de proceso';

    /**
     * Los nombres se muestran tal como estan escritos ("Flujos de proceso", no "Flujos De Proceso").
     */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Flujos de proceso';

    protected static ?int $navigationSort = 34;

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
        return CaseFlowForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Flujo procesal')
                ->columns(['default' => 1, 'sm' => 3])
                ->schema([
                    TextEntry::make('name')->label('Nombre'),
                    TextEntry::make('caseType.name')
                        ->label('Tipo de proceso')
                        ->badge()
                        ->url(fn (CaseFlow $record): ?string => $record->caseType ? CaseTypeResource::getUrl('view', ['record' => $record->caseType]) : null),
                    IconEntry::make('is_active')->label('Activo')->boolean(),
                    TextEntry::make('description')->label('Descripción')->placeholder('Sin descripción')->columnSpanFull(),
                ]),
            Section::make('Etapas paso a paso')
                ->schema([
                    ViewEntry::make('steps')->hiddenLabel()->view('filament.infolists.flow-steps'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return CaseFlowsTable::configure($table);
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
            'index' => ListCaseFlows::route('/'),
            'create' => CreateCaseFlow::route('/create'),
            'view' => ViewCaseFlow::route('/{record}'),
            'edit' => EditCaseFlow::route('/{record}/edit'),
        ];
    }
}

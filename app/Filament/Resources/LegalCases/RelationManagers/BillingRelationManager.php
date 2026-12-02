<?php

namespace App\Filament\Resources\LegalCases\RelationManagers;

use App\Filament\Resources\LegalCases\RelationManagers\Concerns\ChecksCasePermissions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BillingRelationManager extends RelationManager
{
    use ChecksCasePermissions;

    protected static function casePermissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => 'case.view',
            default => 'case.edit',
        };
    }

    protected static string $relationship = 'billingEntries';

    protected static ?string $title = 'Facturación';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Tipo')
                    ->options([
                        'hora' => 'Hora de trabajo',
                        'gasto' => 'Gasto / Expensa',
                        'concepto' => 'Concepto fijo',
                    ])
                    ->required()
                    ->default('hora')
                    ->live(),
                TextInput::make('description')
                    ->label('Descripcion')
                    ->required()
                    ->placeholder('Ej: Revision de expediente, Audiencia inicial...')
                    ->columnSpanFull(),
                DatePicker::make('entry_date')
                    ->label('Fecha')
                    ->required()
                    ->default(now()),
                TextInput::make('hours')
                    ->label('Horas')
                    ->numeric()
                    ->step(0.25)
                    ->minValue(0.25)
                    ->placeholder('Ej: 1.5')
                    ->visible(fn ($get) => $get('type') === 'hora')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $set, $get) {
                        $hours = (float) $state;
                        $rate = (float) $get('rate_per_hour');
                        if ($hours > 0 && $rate > 0) {
                            $set('amount', $hours * $rate);
                        }
                    }),
                TextInput::make('rate_per_hour')
                    ->label('Tarifa por hora ($)')
                    ->numeric()
                    ->prefix('$')
                    ->placeholder('Ej: 150000')
                    ->visible(fn ($get) => $get('type') === 'hora')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $set, $get) {
                        $rate = (float) $state;
                        $hours = (float) $get('hours');
                        if ($hours > 0 && $rate > 0) {
                            $set('amount', $hours * $rate);
                        }
                    }),
                TextInput::make('amount')
                    ->label('Monto ($)')
                    ->numeric()
                    ->prefix('$')
                    ->required()
                    ->placeholder('Ej: 250000')
                    ->helperText(fn ($get) => $get('type') === 'hora' ? 'Se calcula al salir del campo Horas o Tarifa. Puede ajustarlo manualmente si lo desea.' : null),
                Toggle::make('is_billable')
                    ->label('Facturable al cliente')
                    ->helperText('Si esta activo, el monto se incluye al generar la cuenta de cobro.')
                    ->default(true),
                Toggle::make('is_billed')
                    ->label('Cobrado')
                    ->helperText('Marquelo cuando el cliente ya pago este concepto.')
                    ->default(false),
                Select::make('user_id')
                    ->label('Abogado')
                    ->relationship('user', 'name', fn ($query) => $query->where('firm_id', auth()->user()->firm_id))
                    ->default(fn () => auth()->id())
                    ->searchable()
                    ->preload(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Registre las horas trabajadas, gastos y conceptos de este caso. Use "Registrar" arriba a la derecha para anadir la primera entrada.')
            ->emptyStateHeading('Aun no ha registrado entradas de facturacion')
            ->emptyStateDescription('Use el boton "Registrar" para anotar horas trabajadas, gastos del proceso (notarias, copias, transporte) o conceptos a cobrar al cliente. Marque cada entrada como facturable o no facturable. Luego genere la cuenta de cobro desde la pestaña Cuentas de cobro.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->columns([
                TextColumn::make('entry_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'hora' => 'info',
                        'gasto' => 'warning',
                        'concepto' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hora' => 'Hora',
                        'gasto' => 'Gasto',
                        'concepto' => 'Concepto',
                        default => $state,
                    }),
                TextColumn::make('description')
                    ->label('Descripcion')
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->description),
                TextColumn::make('hours')
                    ->label('Horas')
                    ->alignCenter()
                    ->placeholder('-')
                    ->summarize(Sum::make()->label('Total')),
                TextColumn::make('amount')
                    ->label('Monto')
                    ->money('COP', locale: 'es_CO')
                    ->sortable()
                    ->summarize(Sum::make()->money('COP', locale: 'es_CO')->label('Total')),
                IconColumn::make('is_billable')
                    ->label('Facturable')
                    ->boolean(),
                IconColumn::make('is_billed')
                    ->label('Cobrado')
                    ->boolean(),
                TextColumn::make('collectionAccount.number')
                    ->label('Cuenta de cobro')
                    ->formatStateUsing(fn ($state): string => 'N.º '.str_pad((string) $state, 4, '0', STR_PAD_LEFT))
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->label('Abogado')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('entry_date', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options([
                        'hora' => 'Horas',
                        'gasto' => 'Gastos',
                        'concepto' => 'Conceptos',
                    ]),
                SelectFilter::make('is_billable')
                    ->label('Facturable')
                    ->options([
                        '1' => 'Si',
                        '0' => 'No',
                    ]),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar')
                    ->modalHeading('Registrar entrada de facturacion')
                    ->modalSubmitActionLabel('Guardar')
                    ->modalCancelActionLabel('Cancelar')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['type'] ?? null) === 'hora' && ! empty($data['hours']) && ! empty($data['rate_per_hour'])) {
                            $data['amount'] = $data['hours'] * $data['rate_per_hour'];
                        }

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    // Una entrada incluida en una cuenta de cobro no se edita: el documento ya salio con ese valor.
                    ->hidden(fn ($record): bool => $record->collection_account_id !== null)
                    ->modalHeading('Editar entrada de facturacion')
                    ->modalSubmitActionLabel('Guardar cambios')
                    ->modalCancelActionLabel('Cancelar')
                    ->mutateFormDataUsing(function (array $data): array {
                        if (($data['type'] ?? null) === 'hora' && ! empty($data['hours']) && ! empty($data['rate_per_hour'])) {
                            $data['amount'] = $data['hours'] * $data['rate_per_hour'];
                        }

                        return $data;
                    }),
                DeleteAction::make()
                    ->hidden(fn ($record): bool => $record->collection_account_id !== null)
                    ->modalHeading('Eliminar entrada')
                    ->modalDescription('Esta accion no se puede deshacer.')
                    ->modalSubmitActionLabel('Si, eliminar')
                    ->modalCancelActionLabel('Cancelar'),
            ]);
    }
}

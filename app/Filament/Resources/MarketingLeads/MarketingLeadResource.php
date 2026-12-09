<?php

namespace App\Filament\Resources\MarketingLeads;

use App\Filament\Resources\MarketingLeads\Pages\ListMarketingLeads;
use App\Models\MarketingLead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Contactos captados en las herramientas publicas (solo lectura para el superadmin).
 */
class MarketingLeadResource extends Resource
{
    protected static ?string $model = MarketingLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $modelLabel = 'Contacto';

    protected static ?string $pluralModelLabel = 'Contactos de la calculadora';

    /**
     * Los nombres se muestran tal como estan escritos ("Flujos de proceso", no "Flujos De Proceso").
     */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Contactos (marketing)';

    protected static ?int $navigationSort = 72;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'superadmin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->placeholder('Sin nombre'),
                TextColumn::make('source')
                    ->label('Origen')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'calculadora-terminos' ? 'Calculadora de términos' : $state),
                TextColumn::make('uses_count')
                    ->label('Usos')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('consent_at')
                    ->label('Autorizó')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                IconColumn::make('unsubscribed_at')
                    ->label('Recibe correos')
                    ->state(fn (MarketingLead $record): bool => $record->unsubscribed_at === null)
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Primer uso')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('subscribed')
                    ->label('Recibe correos')
                    ->placeholder('Todos')
                    ->trueLabel('Sí')
                    ->falseLabel('Se dio de baja')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('unsubscribed_at'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('unsubscribed_at'),
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingLeads::route('/'),
        ];
    }
}

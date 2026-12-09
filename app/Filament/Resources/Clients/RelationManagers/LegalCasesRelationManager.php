<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Filament\Resources\LegalCases\LegalCaseResource;
use App\Models\LegalCase;
use App\Services\CourtAnalyticsService;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Casos del cliente, de solo lectura: cada fila abre la ficha del caso.
 * El FirmScope de LegalCase limita a un colaborador a los casos que tiene asignados.
 */
class LegalCasesRelationManager extends RelationManager
{
    protected static string $relationship = 'legalCases';

    protected static ?string $title = 'Casos';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Toque un caso para abrirlo.')
            ->recordTitleAttribute('title')
            ->defaultSort('started_at', 'desc')
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('title')
                    ->label('Caso')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (LegalCase $record): ?string => $record->external_case_number ?: $record->case_number),
                TextColumn::make('court')
                    ->label('Despacho')
                    ->formatStateUsing(fn (string $state): string => CourtAnalyticsService::normalizeCourt($state))
                    ->placeholder('Sin despacho')
                    ->wrap()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'en_espera' ? 'warning' : 'gray')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'abierto' => 'Abierto',
                        'en_progreso' => 'En progreso',
                        'en_espera' => 'En espera',
                        'cerrado' => 'Cerrado',
                        'archivado' => 'Archivado',
                        default => ucfirst($state),
                    }),
            ])
            ->recordUrl(fn (LegalCase $record): string => LegalCaseResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Este cliente aún no tiene casos')
            ->emptyStateDescription('Cuando cree un caso y elija a este cliente, aparecerá aquí.');
    }
}

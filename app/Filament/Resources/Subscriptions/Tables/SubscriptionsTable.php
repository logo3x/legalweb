<?php

namespace App\Filament\Resources\Subscriptions\Tables;

use App\Models\Subscription;
use App\Services\SubscriptionActivator;
use App\Services\WompiCheckout;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('firm.name')
                    ->label('Firma')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('plan.name')
                    ->label('Plan')
                    ->badge()
                    ->sortable(),
                TextColumn::make('billing_cycle')
                    ->label('Ciclo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'monthly' => 'Mensual',
                        'biannual' => 'Semestral',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'canceled' => 'danger',
                        'expired' => 'gray',
                        'pending' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Activa',
                        'canceled' => 'Cancelada',
                        'expired' => 'Expirada',
                        'pending' => 'Pendiente',
                        default => $state,
                    }),
                TextColumn::make('starts_at')
                    ->label('Inicio')
                    ->dateTime('d/m/Y')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Vencimiento')
                    ->dateTime('d/m/Y')
                    ->placeholder('Sin vencimiento')
                    ->sortable(),
                TextColumn::make('trial_ends_at')
                    ->label('Fin Prueba')
                    ->dateTime('d/m/Y')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('amount_in_cents')
                    ->label('Valor')
                    ->formatStateUsing(fn ($state): string => $state ? '$'.number_format($state / 100, 0, ',', '.') : '-')
                    ->placeholder('-'),
                TextColumn::make('wompi_reference')
                    ->label('Ref. Wompi')
                    ->placeholder('-')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'active' => 'Activa',
                        'canceled' => 'Cancelada',
                        'expired' => 'Expirada',
                        'pending' => 'Pendiente',
                    ]),
                SelectFilter::make('plan_id')
                    ->label('Plan')
                    ->relationship('plan', 'name'),
            ])
            ->recordActions([
                Action::make('verificar_wompi')
                    ->label('Verificar en Wompi')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Subscription $record): bool => $record->status === 'pending' && filled($record->wompi_reference))
                    ->action(function (Subscription $record): void {
                        $transaction = app(WompiCheckout::class)->fetchByReference($record->wompi_reference);
                        $status = $transaction['status'] ?? null;

                        if ($status === 'APPROVED' && app(SubscriptionActivator::class)->activate($record, $transaction)) {
                            Notification::make()->title('Pago aprobado: plan activado')->success()->send();

                            return;
                        }

                        if (in_array($status, ['DECLINED', 'ERROR', 'VOIDED'], true)) {
                            $record->update(['status' => 'canceled']);
                            Notification::make()->title('Wompi rechazó el pago: suscripción cancelada')->warning()->send();

                            return;
                        }

                        Notification::make()
                            ->title($status === null ? 'Wompi no tiene un pago con esta referencia' : 'Estado en Wompi: '.$status)
                            ->body($status === 'APPROVED' ? 'Aprobado, pero el monto o los datos no coinciden: revíselo en Wompi.' : null)
                            ->warning()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

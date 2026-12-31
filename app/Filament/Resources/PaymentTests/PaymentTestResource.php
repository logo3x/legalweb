<?php

namespace App\Filament\Resources\PaymentTests;

use App\Filament\Resources\PaymentTests\Pages\ListPaymentTests;
use App\Models\PaymentTest;
use App\Services\WompiCheckout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Pagos de prueba de la pasarela: el superadmin paga un monto bajo en Wompi para comprobar
 * el cobro, el regreso a LegalWeb y el evento, sin activar ningun plan.
 */
class PaymentTestResource extends Resource
{
    protected static ?string $model = PaymentTest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $modelLabel = 'prueba de pago';

    protected static ?string $pluralModelLabel = 'Prueba de pasarela';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Prueba de pasarela';

    protected static ?string $slug = 'prueba-pasarela';

    protected static ?int $navigationSort = 33;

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
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y h:i a')
                    ->sortable(),
                TextColumn::make('amount_in_cents')
                    ->label('Monto')
                    ->formatStateUsing(fn (int $state): string => '$'.number_format($state / 100, 0, ',', '.')),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PaymentTest::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('environment')
                    ->label('Ambiente')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'prod' ? 'Real' : ($state === 'test' ? 'Pruebas' : $state))
                    ->color(fn (string $state): string => $state === 'prod' ? 'info' : 'gray'),
                TextColumn::make('payment_method')
                    ->label('Medio')
                    ->placeholder('-'),
                TextColumn::make('status_message')
                    ->label('Detalle de Wompi')
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('reference')
                    ->label('Referencia')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('wompi_transaction_id')
                    ->label('Id en Wompi')
                    ->copyable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('verificar')
                    ->label('Verificar en Wompi')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (PaymentTest $record): bool => $record->status === 'pending')
                    ->action(function (PaymentTest $record): void {
                        $transaction = app(WompiCheckout::class)->fetchByReference($record->reference);

                        if (! $transaction) {
                            $record->update(['checked_at' => now()]);
                            Notification::make()
                                ->title('Wompi no tiene un pago con esta referencia')
                                ->body('Puede que no se haya completado el pago o que falte la llave privada (WOMPI_PRIVATE_KEY).')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->applyTransaction($transaction);

                        Notification::make()
                            ->title('Estado en Wompi: '.(PaymentTest::STATUSES[$record->status] ?? $record->status))
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Todavía no hay pagos de prueba')
            ->emptyStateDescription('Pulse «Hacer un pago de prueba» para cobrar un monto bajo con Wompi.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentTests::route('/'),
        ];
    }
}

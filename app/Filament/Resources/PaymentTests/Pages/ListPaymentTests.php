<?php

namespace App\Filament\Resources\PaymentTests\Pages;

use App\Filament\Resources\PaymentTests\PaymentTestResource;
use App\Models\PaymentTest;
use App\Services\WompiCheckout;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ListPaymentTests extends ListRecords
{
    protected static string $resource = PaymentTestResource::class;

    public function getSubheading(): string
    {
        $wompi = app(WompiCheckout::class);
        $check = fn (string $key): string => filled(config('services.wompi.'.$key)) ? 'sí' : 'FALTA';

        $environment = match ($wompi->environment()) {
            'prod' => 'Real (se cobra dinero de verdad)',
            'test' => 'Pruebas (no se cobra dinero)',
            default => 'sin configurar',
        };

        return 'Cobra un monto bajo con Wompi para comprobar el pago, el regreso a LegalWeb y la verificación. No activa ningún plan. '
            .'Ambiente: '.$environment.' · Llave de integridad: '.$check('integrity_secret')
            .' · Llave privada: '.$check('private_key').' · Secreto de eventos: '.$check('events_secret').'.';
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pagar')
                ->label('Hacer un pago de prueba')
                ->icon(Heroicon::OutlinedCreditCard)
                ->modalHeading('Pago de prueba con Wompi')
                ->modalDescription(fn (): string => app(WompiCheckout::class)->environment() === 'prod'
                    ? 'Wompi está en modo real: el cobro llega a su cuenta de Wompi (menos la comisión). Si quiere devolverlo, hágalo desde el panel de Wompi.'
                    : 'Wompi está en modo de pruebas: use las tarjetas de prueba de Wompi.')
                ->schema([
                    TextInput::make('amount')
                        ->label('Monto en pesos')
                        ->numeric()
                        ->integer()
                        ->required()
                        ->default(WompiCheckout::MIN_AMOUNT)
                        ->minValue(WompiCheckout::MIN_AMOUNT)
                        ->maxValue(50000)
                        ->helperText('Entre $1.500 (el mínimo de Wompi) y $50.000.'),
                ])
                ->modalSubmitActionLabel('Ir a pagar')
                ->action(function (array $data): void {
                    $wompi = app(WompiCheckout::class);

                    if ($wompi->environment() === 'sin configurar' || blank(config('services.wompi.integrity_secret'))) {
                        Notification::make()->title('Faltan las llaves de Wompi en el .env')->danger()->send();

                        return;
                    }

                    $test = PaymentTest::create([
                        'user_id' => auth()->id(),
                        'reference' => $wompi->testPrefix().now()->timestamp.'-'.Str::lower(Str::random(6)),
                        'amount_in_cents' => (int) $data['amount'] * 100,
                        'environment' => $wompi->environment(),
                        'status' => 'pending',
                    ]);

                    $this->redirect($wompi->checkoutUrl($test->reference, $test->amount_in_cents, route('wompi.callback')));
                }),
        ];
    }
}

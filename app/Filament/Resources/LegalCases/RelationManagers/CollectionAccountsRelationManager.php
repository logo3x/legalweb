<?php

namespace App\Filament\Resources\LegalCases\RelationManagers;

use App\Filament\Pages\FirmSettings;
use App\Filament\Resources\LegalCases\RelationManagers\Concerns\ChecksCasePermissions;
use App\Models\BillingEntry;
use App\Models\CollectionAccount;
use App\Models\LegalCase;
use App\Services\CollectionAccountService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionAccountsRelationManager extends RelationManager
{
    use ChecksCasePermissions;

    protected static string $relationship = 'collectionAccounts';

    protected static ?string $title = 'Cuentas de cobro';

    protected static function casePermissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => 'case.view',
            default => 'case.edit',
        };
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Cuentas de cobro emitidas al cliente con las entradas facturables de la pestaña Facturación.')
            ->emptyStateHeading('Aún no ha emitido cuentas de cobro')
            ->emptyStateDescription('Registre horas, gastos o conceptos en Facturación y luego use «Generar cuenta de cobro».')
            ->emptyStateIcon('heroicon-o-document-currency-dollar')
            ->defaultSort('number', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('N.º')
                    ->formatStateUsing(fn (CollectionAccount $record): string => $record->formattedNumber())
                    ->sortable(),
                TextColumn::make('issued_on')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('concept')
                    ->label('Concepto')
                    ->limit(45)
                    ->tooltip(fn (CollectionAccount $record): string => $record->concept),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('COP', locale: 'es_CO'),
                TextColumn::make('due_on')
                    ->label('Pagar antes de')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => CollectionAccount::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pagada' => 'success',
                        'anulada' => 'gray',
                        default => 'warning',
                    }),
            ])
            ->headerActions([
                $this->issueAction(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(fn (CollectionAccount $record): StreamedResponse => $this->download($record)),
                Action::make('mark_paid')
                    ->label('Marcar pagada')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (CollectionAccount $record): bool => $record->status === 'emitida')
                    ->authorize(fn (): bool => $this->canOnCase('update'))
                    ->requiresConfirmation()
                    ->modalHeading(fn (CollectionAccount $record): string => 'Marcar pagada la cuenta N.º '.$record->formattedNumber())
                    ->modalDescription('Sus entradas quedan como «Cobrado» en Facturación.')
                    ->modalSubmitActionLabel('Marcar pagada')
                    ->action(function (CollectionAccount $record): void {
                        app(CollectionAccountService::class)->markPaid($record);
                        Notification::make()->title('Cuenta marcada como pagada')->success()->send();
                    }),
                Action::make('void')
                    ->label('Anular')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (CollectionAccount $record): bool => ! $record->isVoided())
                    ->authorize(fn (): bool => $this->canOnCase('update'))
                    ->requiresConfirmation()
                    ->modalHeading(fn (CollectionAccount $record): string => 'Anular la cuenta N.º '.$record->formattedNumber())
                    ->modalDescription('El número no se vuelve a usar. Sus entradas quedan libres para incluirlas en una cuenta nueva. El PDF seguirá disponible marcado como anulado.')
                    ->modalSubmitActionLabel('Anular')
                    ->action(function (CollectionAccount $record): void {
                        app(CollectionAccountService::class)->void($record);
                        Notification::make()->title('Cuenta anulada')->success()->send();
                    }),
            ]);
    }

    /**
     * "Generar cuenta de cobro": elige las entradas pendientes, emite la cuenta y descarga el PDF.
     */
    private function issueAction(): Action
    {
        return Action::make('issue_collection_account')
            ->label('Generar cuenta de cobro')
            ->icon('heroicon-o-document-plus')
            ->authorize(fn (): bool => $this->canOnCase('create'))
            ->disabled(fn (): bool => $this->pendingOptions() === [])
            ->tooltip(fn (): ?string => $this->pendingOptions() === [] ? 'No hay entradas facturables pendientes en Facturación.' : null)
            ->modalHeading('Generar cuenta de cobro')
            ->modalDescription(fn (): HtmlString => new HtmlString($this->issuerHint()))
            ->modalSubmitActionLabel('Generar y descargar')
            ->schema([
                CheckboxList::make('entries')
                    ->label('Entradas que incluye')
                    ->options(fn (): array => $this->pendingOptions())
                    ->default(fn (): array => array_keys($this->pendingOptions()))
                    ->bulkToggleable()
                    ->required()
                    ->validationMessages(['required' => 'Elija al menos una entrada.']),
                TextInput::make('concept')
                    ->label('Por concepto de')
                    ->default(fn (): string => 'Honorarios profesionales y gastos del proceso '.$this->case()->case_number)
                    ->required()
                    ->maxLength(255),
                DatePicker::make('issued_on')
                    ->label('Fecha de la cuenta')
                    ->default(now())
                    ->required(),
                DatePicker::make('due_on')
                    ->label('Pagar a más tardar (opcional)')
                    ->default(now()->addDays(15))
                    ->afterOrEqual('issued_on'),
            ])
            ->action(function (array $data): ?StreamedResponse {
                $account = app(CollectionAccountService::class)->issue(
                    $this->case(),
                    auth()->user(),
                    $data['entries'],
                    Carbon::parse($data['issued_on']),
                    filled($data['due_on'] ?? null) ? Carbon::parse($data['due_on']) : null,
                    $data['concept'],
                );

                Notification::make()
                    ->title('Cuenta de cobro N.º '.$account->formattedNumber().' generada')
                    ->body('La descarga empieza en un momento. También la encuentra en esta pestaña.')
                    ->success()
                    ->send();

                return $this->download($account);
            });
    }

    /**
     * @return array<int, string>
     */
    private function pendingOptions(): array
    {
        return app(CollectionAccountService::class)->pendingEntries($this->case())
            ->mapWithKeys(fn (BillingEntry $entry): array => [
                $entry->id => $entry->entry_date?->format('d/m/Y').' · '.str($entry->description)->limit(60).' · $'.number_format((float) $entry->amount, 0, ',', '.'),
            ])
            ->all();
    }

    private function issuerHint(): string
    {
        $firm = auth()->user()?->firm;
        $missing = array_filter([
            blank($firm?->nit) ? 'NIT o cédula' : null,
            blank($firm?->bank_account_number) ? 'cuenta bancaria' : null,
        ]);

        $text = 'Los datos de quien cobra (nombre, NIT, cuenta bancaria y notas) se toman de <strong>Mi Firma</strong>.';

        if ($missing !== []) {
            $text .= ' <span style="color:#92400E;">Le falta: '.e(implode(' y ', $missing)).'. <a href="'.e(FirmSettings::getUrl()).'" style="text-decoration:underline;">Completarlo</a>.</span>';
        }

        return $text;
    }

    private function download(CollectionAccount $account): StreamedResponse
    {
        $service = app(CollectionAccountService::class);
        $pdf = $service->pdf($account);

        return response()->streamDownload(fn () => print ($pdf->output()), $service->fileName($account), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function case(): LegalCase
    {
        /** @var LegalCase $case */
        $case = $this->getOwnerRecord();

        return $case;
    }
}

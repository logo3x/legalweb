<?php

namespace App\Filament\Resources\LegalCases\RelationManagers;

use App\Filament\Resources\LegalCases\RelationManagers\Concerns\ChecksCasePermissions;
use App\Models\CaseFlow;
use App\Models\FlowStep;
use App\Notifications\FlowStepCompletedNotification;
use App\Services\CaseFlowAssigner;
use App\Services\JudicialCalendarService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FlowProgressRelationManager extends RelationManager
{
    use ChecksCasePermissions;

    protected static function casePermissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => 'flow.view',
            default => 'flow.manage',
        };
    }

    protected static string $relationship = 'flowProgress';

    protected static ?string $title = 'Etapas y términos';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('El flujo de proceso muestra las etapas legales de su caso. Cada paso tiene un plazo en días hábiles que empieza a correr cuando lo inicia (botón Iniciar); le avisamos 3 días hábiles antes, 1 día antes y el día del vencimiento. Los plazos se calculan con el calendario judicial colombiano.')
            ->recordTitleAttribute('flowStep.name')
            ->columns([
                TextColumn::make('flowStep.order')
                    ->label('#')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('flowStep.name')
                    ->label('Paso')
                    ->searchable(),
                TextColumn::make('flowStep.days_limit')
                    ->label('Plazo (días hábiles)')
                    ->placeholder('Sin límite')
                    ->alignCenter(),
                // Vencimiento del paso iniciado: dias habiles desde su inicio, con festivos y vacancia.
                TextColumn::make('started_at')
                    ->label('Vence')
                    ->state(function ($record): ?string {
                        if ($record->status !== 'en_progreso' || ! $record->started_at || ! $record->flowStep?->days_limit) {
                            return null;
                        }

                        return app(JudicialCalendarService::class)
                            ->calculateDeadline($record->started_at, (int) $record->flowStep->days_limit)['deadline']
                            ->format('d/m/Y');
                    })
                    ->placeholder('—')
                    ->tooltip('El plazo corre desde que se inicia el paso, en días hábiles del calendario judicial.'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completado' => 'success',
                        'en_progreso' => 'warning',
                        'pendiente' => 'gray',
                        'omitido' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completado' => 'Completado',
                        'en_progreso' => 'En Progreso',
                        'pendiente' => 'Pendiente',
                        'omitido' => 'Omitido',
                        default => $state,
                    }),
                TextColumn::make('completed_at')
                    ->label('Completado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),
                TextColumn::make('completedByUser.name')
                    ->label('Por')
                    ->placeholder('-'),
                TextColumn::make('notes')
                    ->label('Notas')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('flowStep.order', 'asc')
            ->paginated(false)
            ->emptyStateIcon('heroicon-o-queue-list')
            ->emptyStateHeading('Este caso aún no tiene etapas')
            ->emptyStateDescription('Asígnele un flujo procesal (por ejemplo, Proceso Verbal Sumario) para ver sus etapas y el plazo de cada una. Si el proceso ya va avanzado, indique en qué etapa está y las anteriores quedan como cumplidas.')
            ->emptyStateActions([$this->makeAssignFlowAction('assignFlowEmpty')])
            ->headerActions([$this->makeAssignFlowAction('assignFlow')->hidden(fn (): bool => ! $this->hasFlowSteps())])
            ->recordActions([
                Action::make('completar')
                    ->authorize(fn (): bool => $this->canOnCase('update'))
                    ->label('Completar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->form([
                        Textarea::make('notes')
                            ->label('Notas (opcional)'),
                        Toggle::make('notify_client')
                            ->label('Notificar al cliente por email')
                            ->helperText('Se informara al cliente que esta etapa fue completada')
                            ->default(false),
                    ])
                    ->action(function ($record, array $data): void {
                        $record->update([
                            'status' => 'completado',
                            'completed_at' => now(),
                            'completed_by' => auth()->id(),
                            'notes' => $data['notes'] ?? null,
                        ]);

                        if (! ($data['notify_client'] ?? false)) {
                            return;
                        }

                        $case = $record->legalCase;
                        $client = $case->client;
                        $nextStep = $case->flowProgress()
                            ->whereIn('status', ['pendiente', 'en_progreso'])
                            ->join('flow_steps', 'flow_steps.id', '=', 'case_flow_progress.flow_step_id')
                            ->orderBy('flow_steps.order')
                            ->first();

                        if ($client?->email) {
                            $client->notify(new FlowStepCompletedNotification(
                                $case,
                                $record,
                                $nextStep?->flowStep?->name
                            ));

                            Notification::make()
                                ->title('Cliente notificado')
                                ->body("Se envio email a {$client->email}")
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(fn ($record) => in_array($record->status, ['pendiente', 'en_progreso']))
                    ->requiresConfirmation()
                    ->modalHeading('Completar paso')
                    ->modalDescription(fn ($record) => "¿Marcar \"{$record->flowStep->name}\" como completado?"),
                Action::make('en_progreso')
                    ->authorize(fn (): bool => $this->canOnCase('update'))
                    ->label('Iniciar')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->action(function ($record): void {
                        $record->update(['status' => 'en_progreso']);
                    })
                    ->visible(fn ($record) => $record->status === 'pendiente'),
                Action::make('omitir')
                    ->authorize(fn (): bool => $this->canOnCase('update'))
                    ->label('Omitir')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->form([
                        Textarea::make('notes')
                            ->label('Razón')
                            ->required(),
                    ])
                    ->action(function ($record, array $data): void {
                        $record->update([
                            'status' => 'omitido',
                            'notes' => $data['notes'],
                        ]);
                    })
                    ->visible(fn ($record) => in_array($record->status, ['pendiente', 'en_progreso']))
                    ->requiresConfirmation(),
            ]);
    }

    protected function hasFlowSteps(): bool
    {
        return $this->getOwnerRecord()->flowProgress()->exists();
    }

    /**
     * Asigna (o cambia) el flujo procesal del caso. En casos importados sugiere el flujo que
     * coincide con la clase de proceso de la Rama y permite indicar la etapa en que va.
     */
    protected function makeAssignFlowAction(string $name): Action
    {
        return Action::make($name)
            ->label(fn (): string => $this->hasFlowSteps() ? 'Cambiar flujo' : 'Asignar flujo procesal')
            ->icon('heroicon-o-queue-list')
            ->color(fn (): string => $this->hasFlowSteps() ? 'gray' : 'primary')
            ->authorize(fn (): bool => $this->canOnCase('update'))
            ->visible(fn (): bool => ! $this->getOwnerRecord()->is_demo)
            ->modalHeading(fn (): string => $this->hasFlowSteps() ? 'Cambiar el flujo procesal' : 'Asignar flujo procesal')
            ->modalDescription(fn (): ?string => $this->hasFlowSteps()
                ? 'Las etapas actuales, con su estado y sus notas, se reemplazan por las del flujo que elija.'
                : null)
            ->modalSubmitActionLabel('Asignar')
            ->fillForm(fn (): array => [
                'case_flow_id' => $this->getOwnerRecord()->case_flow_id
                    ?? app(CaseFlowAssigner::class)->suggestFor($this->getOwnerRecord())?->id,
            ])
            ->form([
                Select::make('case_flow_id')
                    ->label('Flujo procesal')
                    ->options(fn (): array => CaseFlow::query()
                        ->where('is_active', true)
                        ->with('caseType')
                        ->orderBy('name')
                        ->get()
                        ->groupBy(fn (CaseFlow $flow): string => $flow->caseType?->name ?? 'Otros')
                        ->sortKeys()
                        ->map(fn ($flows): array => $flows->pluck('name', 'id')->all())
                        ->all())
                    ->helperText(function (): ?string {
                        $clase = $this->getOwnerRecord()->tyba_data['clase_proceso'] ?? null;

                        return $clase ? "Clase de proceso en la Rama Judicial: {$clase}." : null;
                    })
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('current_step_id', null)),
                Select::make('current_step_id')
                    ->label('¿En qué etapa va el proceso? (opcional)')
                    ->options(fn (Get $get): array => FlowStep::query()
                        ->where('case_flow_id', $get('case_flow_id'))
                        ->orderBy('order')
                        ->get()
                        ->mapWithKeys(fn (FlowStep $step): array => [$step->id => "{$step->order}. {$step->name}"])
                        ->all())
                    ->placeholder('Desde el principio')
                    ->helperText('Las etapas anteriores quedan como cumplidas. La que elija queda pendiente para que la inicie cuando corresponda.')
                    ->visible(fn (Get $get): bool => filled($get('case_flow_id'))),
            ])
            ->action(function (array $data): void {
                $flow = CaseFlow::query()->findOrFail($data['case_flow_id']);

                app(CaseFlowAssigner::class)->apply(
                    $this->getOwnerRecord(),
                    $flow,
                    filled($data['current_step_id'] ?? null) ? (int) $data['current_step_id'] : null,
                );

                Notification::make()
                    ->title('Etapas asignadas')
                    ->body("El caso sigue ahora el flujo «{$flow->name}».")
                    ->success()
                    ->send();
            });
    }
}

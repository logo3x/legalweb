<?php

namespace App\Filament\Resources\LegalCases\Actions;

use App\Filament\Pages\UpgradePlan;
use App\Models\Firm;
use App\Models\LegalCase;
use App\Services\CaseMonitoring;
use App\Services\FirmPlan;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;

/**
 * "Vigilar este proceso": pasa un proceso sin vigilancia al cupo del plan, dejando de vigilar
 * otro si el cupo esta lleno. En el plan Gratuito, un cambio por semana.
 */
class MonitorCaseAction
{
    public static function make(string $name = 'monitor_case'): Action
    {
        return Action::make($name)
            ->label('Vigilar este proceso')
            ->icon('heroicon-o-eye')
            ->color('warning')
            ->visible(fn (LegalCase $record): bool => ! $record->isMonitored() && in_array($record->status, FirmPlan::ACTIVE_STATUSES, true) && ! $record->trashed())
            ->authorize(fn (LegalCase $record): bool => (bool) auth()->user()?->hasCasePermission($record->getKey(), 'events.create'))
            ->modalIcon('heroicon-o-eye')
            ->modalHeading('Vigilar este proceso')
            ->modalDescription(fn (LegalCase $record): string => self::description($record))
            ->modalSubmitActionLabel('Vigilar')
            ->schema(fn (LegalCase $record): array => self::isFull($record) ? [
                Select::make('pause_id')
                    ->label('¿Cuál proceso deja de vigilar?')
                    ->helperText('Ese proceso se conserva con todo su historial; solo deja de consultarse en la Rama.')
                    ->options(fn (): array => LegalCase::query()
                        ->whereIn('status', FirmPlan::ACTIVE_STATUSES)
                        ->where('is_demo', false)
                        ->whereNull('monitoring_paused_at')
                        ->orderBy('case_number')
                        ->get()
                        ->mapWithKeys(fn (LegalCase $case): array => [$case->id => $case->case_number.' · '.str($case->title)->limit(60)])
                        ->all())
                    ->searchable()
                    ->required(),
            ] : [])
            ->modalFooterActions(fn (Action $action, LegalCase $record): array => self::isFull($record) && ! self::monitoring($record)->canSwap()
                ? [$action->getModalCancelAction()->label('Cerrar'), Action::make('upgrade')->label('Ver planes')->url(UpgradePlan::getUrl())->color('primary')]
                : [$action->getModalSubmitAction(), $action->getModalCancelAction()])
            ->action(function (LegalCase $record, array $data): void {
                $pause = isset($data['pause_id']) ? LegalCase::find($data['pause_id']) : null;

                try {
                    self::monitoring($record)->swap($record, $pause);
                } catch (\DomainException $e) {
                    Notification::make()->title('No se pudo cambiar')->body($e->getMessage())->warning()->send();

                    return;
                }

                Notification::make()
                    ->title('Proceso vigilado')
                    ->body($pause
                        ? "Desde esta noche vigilamos {$record->case_number}. {$pause->case_number} queda sin vigilancia, con todo su historial."
                        : "Desde esta noche vigilamos {$record->case_number}.")
                    ->success()
                    ->send();
            });
    }

    private static function monitoring(LegalCase $record): CaseMonitoring
    {
        return CaseMonitoring::for(Firm::findOrFail($record->firm_id));
    }

    private static function isFull(LegalCase $record): bool
    {
        $monitoring = self::monitoring($record);

        return $monitoring->limit() !== null && $monitoring->monitoredCount() >= $monitoring->limit();
    }

    private static function description(LegalCase $record): string
    {
        $monitoring = self::monitoring($record);
        $limit = $monitoring->limit();

        if (! self::isFull($record)) {
            return 'Tiene cupo libre: desde esta noche consultaremos este proceso en la Rama y le avisaremos de sus actuaciones.';
        }

        if (! $monitoring->canSwap()) {
            return "Su plan vigila {$limit} procesos y en el plan Gratuito puede cambiar uno por semana. El próximo cambio queda disponible el "
                .$monitoring->nextSwapAt()?->translatedFormat('j \\d\\e F')
                .'. Con el plan Básico vigila hasta 20 procesos y los cambia cuando quiera.';
        }

        $extra = $monitoring->nextSwapAt() === null && Firm::find($record->firm_id)?->planLimits()->tier() === 'free'
            ? ' En el plan Gratuito puede hacer un cambio por semana.'
            : '';

        return "Su plan vigila {$limit} procesos y ya están todos ocupados. Elija cuál deja de vigilar para vigilar este.{$extra}";
    }
}

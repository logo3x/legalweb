<?php

namespace App\Notifications;

use App\Models\Firm;
use App\Services\CaseMonitoring;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Aviso de que la prueba termina y la cuenta pasara al plan Gratuito con limites.
 */
class PlanLimitsNoticeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const STAGE_FIRST = 'first';

    public const STAGE_FINAL = 'final';

    public function __construct(
        public Carbon $startsAt,
        public string $stage,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->startsAt->format('d/m/Y');
        $isFinal = $this->stage === self::STAGE_FINAL;
        [$active, $recommended] = $this->firmSituation($notifiable);

        $situation = $active > self::FREE_CASES
            ? "Hoy tiene <strong>{$active} procesos activos</strong>. En el plan Gratuito quedarán vigilados {$this->freeCasesLabel()}; los demás se conservan completos, pero sin vigilancia: no los consultaremos en la Rama ni le avisaremos de sus actuaciones. Puede elegir cuáles vigilar en Casos."
            : 'Sus procesos caben en el plan Gratuito, así que los seguiremos vigilando todos los días.';

        return (new MailMessage)
            ->subject($isFinal ? 'En 3 días su cuenta pasa al plan Gratuito - LegalWeb' : 'Su prueba de LegalWeb termina pronto')
            ->view('emails.legalweb-mail', [
                'tone' => $isFinal ? 'warning' : 'info',
                'eyebrow' => $isFinal ? 'Último aviso' : 'Su prueba gratuita',
                'heading' => $isFinal ? 'En 3 días su cuenta pasa al plan Gratuito' : 'Su prueba gratuita termina pronto',
                'intro' => "A partir del <strong>{$date}</strong> su cuenta pasa al plan <strong>Gratuito</strong>, sin fecha de vencimiento. No se borra nada: sus casos, clientes y documentos se conservan.",
                'lines' => [
                    $situation,
                    'El plan Gratuito vigila '.$this->freeCasesLabel().' con revisión diaria, 1 usuario y 5 consultas de IA al mes.',
                ],
                'highlight' => $active > self::FREE_CASES
                    ? "Con {$active} procesos le conviene el plan <strong>{$recommended}</strong>. ".self::PLANS_SUMMARY
                    : self::PLANS_SUMMARY,
                'actionUrl' => url('/admin/planes'),
                'actionLabel' => 'Ver planes',
                'footerNote' => 'Si tiene dudas, responda este correo y le ayudamos.',
            ]);
    }

    /**
     * Procesos vigilados del plan Gratuito.
     */
    public const FREE_CASES = 3;

    private const PLANS_SUMMARY = 'Básico $29.900/mes vigila 20 procesos; Individual $59.900/mes, 80; Profesional $120.000/mes, ilimitados con 3 usuarios.';

    private function freeCasesLabel(): string
    {
        return self::FREE_CASES.' procesos';
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function firmSituation(object $notifiable): array
    {
        $firm = $notifiable->firm ?? null;

        if (! $firm instanceof Firm) {
            return [0, 'Gratuito'];
        }

        return [$firm->planLimits()->activeCasesCount(), CaseMonitoring::for($firm)->recommendedPlanName()];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title($this->stage === self::STAGE_FINAL ? 'En 3 días su cuenta pasa al plan Gratuito' : 'Su prueba gratuita termina pronto')
            ->body('Desde el '.$this->startsAt->format('d/m/Y').' el plan Gratuito vigila 3 procesos y 1 usuario. No se borra nada: elija cuáles vigilar o cambie de plan.')
            ->icon('heroicon-o-credit-card')
            ->iconColor($this->stage === self::STAGE_FINAL ? 'warning' : 'info')
            ->actions([
                Action::make('ver')
                    ->label('Ver planes')
                    ->url(url('/admin/planes'))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}

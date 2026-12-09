<?php

namespace App\Notifications;

use App\Models\LegalCase;
use App\Notifications\Concerns\SendsWhatsApp;
use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MonthlyReportNotification extends Notification implements ShouldQueue
{
    use Queueable, SendsWhatsApp;

    public function __construct(
        public LegalCase $case,
        public string $pdfPath,
        public string $periodo,
    ) {}

    public function via(object $notifiable): array
    {
        if ($this->case->is_demo) {
            return ['mail'];
        }

        return $this->withWhatsApp(['mail'], $notifiable);
    }

    /**
     * Aviso corto por WhatsApp: el PDF solo viaja por correo.
     */
    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $sender = $this->case->senderName();

        return new WhatsAppMessage(
            template: 'monthly.report.customer',
            variables: [
                1 => $notifiable->full_name,
                2 => $this->case->case_number,
                3 => $this->periodo,
                4 => $sender,
            ],
            fallbackText: "{$sender} - Estimado(a) {$notifiable->full_name}, el informe mensual de su proceso {$this->case->case_number} correspondiente a {$this->periodo} ya está disponible. Lo enviamos a su correo electrónico.",
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $firmName = $this->case->user?->firm?->name ?? 'LegalWeb';
        $lawyerName = $this->case->user?->name ?? 'su abogado';

        return (new MailMessage)
            ->subject("Informe mensual de su proceso - {$this->periodo}")
            ->greeting("Hola, {$notifiable->first_name}:")
            ->line("Le compartimos el informe mensual de su proceso **{$this->case->case_number}** correspondiente a **{$this->periodo}**.")
            ->line('En el PDF adjunto encontrará:')
            ->line('- Las actuaciones nuevas del mes, si las hubo.')
            ->line('- Las próximas fechas importantes.')
            ->line('- Las etapas del proceso y en cuál va.')
            ->line("Si tiene alguna pregunta, escríbale a {$lawyerName}.")
            ->salutation($firmName)
            ->attach($this->pdfPath, [
                'as' => "Informe_{$this->case->case_number}_".str_replace(' ', '_', $this->periodo).'.pdf',
                'mime' => 'application/pdf',
            ])
            // Datos para la plantilla (logo y nombre de la firma); with() los agregaria como lineas del texto.
            ->when(true, function (MailMessage $mail): void {
                $mail->viewData = [...($this->case->user?->firm?->emailBrand() ?? []), 'audience' => 'client'];
            });
    }
}

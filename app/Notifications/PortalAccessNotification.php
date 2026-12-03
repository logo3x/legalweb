<?php

namespace App\Notifications;

use App\Models\LegalCase;
use App\Notifications\Concerns\SendsWhatsApp;
use App\Notifications\Messages\WhatsAppMessage;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PortalAccessNotification extends Notification implements ShouldQueue
{
    use Queueable, SendsWhatsApp;

    /**
     * @param  bool  $acceptedTerms  true la primera vez del dia (aceptó los términos): campanita, correo y WhatsApp.
     *                               false en las visitas siguientes: solo campanita.
     */
    public function __construct(
        public LegalCase $case,
        public string $ipAddress,
        public bool $acceptedTerms = true,
    ) {}

    public function via(object $notifiable): array
    {
        if (! $this->acceptedTerms) {
            return ['database'];
        }

        return $this->withWhatsApp(['mail', 'database'], $notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        $client = $this->case->client?->full_name ?? 'Su cliente';
        $caseLabel = trim(($this->case->case_number ? "Caso {$this->case->case_number}" : 'Caso').' · '.$this->case->title, ' ·');

        return FilamentNotification::make()
            ->title($this->acceptedTerms
                ? "{$client} entró al portal del cliente"
                : "{$client} volvió a consultar el portal")
            ->body($this->acceptedTerms
                ? rtrim($caseLabel, '.').'. Aceptó los términos de uso del portal.'
                : rtrim($caseLabel, '.').'.')
            ->icon('heroicon-o-eye')
            ->iconColor('info')
            ->actions([
                Action::make('ver')
                    ->label('Ver caso')
                    ->url(url("/admin/legal-cases/{$this->case->id}"))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Portal accedido - {$this->case->case_number}")
            ->greeting("Dr(a). {$notifiable->name}")
            ->line("Su cliente ha accedido al portal del caso **{$this->case->title}** ({$this->case->case_number}).")
            ->line('Fecha: '.now()->format('d/m/Y H:i'))
            ->line("IP: {$this->ipAddress}")
            ->line('El cliente aceptó los términos y condiciones de uso del portal.')
            ->action('Ver caso', url("/admin/legal-cases/{$this->case->id}"))
            ->salutation('LegalWeb - Control inteligente de sus procesos legales')
            // Datos para la plantilla (logo y nombre de la firma); with() los agregaria como lineas del texto.
            ->when(true, function (MailMessage $mail): void {
                $mail->viewData = $this->case->user?->firm?->emailBrand() ?? [];
            });
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $client = $this->case->client?->full_name ?? 'Su cliente';
        $when = now()->format('d/m/Y H:i');

        return new WhatsAppMessage(
            template: 'portal.access.lawyer',
            variables: [1 => $notifiable->name, 2 => $client, 3 => $when],
            fallbackText: "LegalWeb - {$client} accedio al portal del caso {$this->case->case_number} el {$when}.",
        );
    }
}

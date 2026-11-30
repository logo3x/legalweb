<?php

namespace App\Notifications;

use App\Models\MarketingLead;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

/**
 * Resultado de la calculadora de terminos publica, enviado a quien lo pidio.
 */
class TermCalculatorResultNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{start: Carbon, notified: Carbon, first_day: Carbon, deadline: Carbon, days: int, mode: string, skipped: array<int, array{date: string, reason: string}>}  $result
     */
    public function __construct(
        public array $result,
        public string $resultUrl,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(MarketingLead $notifiable): MailMessage
    {
        $date = fn (Carbon $day): string => $day->locale('es')->translatedFormat('l j \d\e F \d\e Y');
        $unsubscribeUrl = URL::signedRoute('lead.unsubscribe', ['lead' => $notifiable->getKey()]);
        $nonWorking = collect($this->result['skipped'])->countBy('reason');

        $mail = (new MailMessage)
            ->subject('Vencimiento del término: '.$this->result['deadline']->format('d/m/Y'))
            ->greeting($notifiable->name ? "Hola, {$notifiable->name}" : 'Hola')
            ->line("Este es el resultado de la calculadora de términos de LegalWeb para un término de **{$this->result['days']} días hábiles**:")
            ->line($this->result['mode'] === 'mensaje_datos'
                ? '- Mensaje de datos enviado: '.$date($this->result['start']).'
- Notificación surtida (art. 8, Ley 2213 de 2022): '.$date($this->result['notified'])
                : '- Notificación: '.$date($this->result['notified']))
            ->line('- Primer día del término: '.$date($this->result['first_day']))
            ->line('- **Último día para actuar: '.$date($this->result['deadline']).'**');

        if ($nonWorking->isNotEmpty()) {
            $mail->line('Días que no se contaron: '.$nonWorking->map(fn (int $count, string $reason): string => mb_strtolower($reason).': '.$count)->implode(', ').'.');
        }

        return $mail
            ->action('Ver el detalle día por día', $this->resultUrl)
            ->line('Es un cálculo orientativo: confirme en el despacho si hubo cierres extraordinarios, que tampoco cuentan (art. 118 del CGP).')
            ->line('¿Lleva varios procesos? LegalWeb vigila la Rama Judicial cada noche, le avisa de cada actuación y cuenta los términos por usted. Puede probarlo gratis en '.url('/').'.')
            ->line("Si no quiere recibir más correos de LegalWeb, puede darse de baja aquí: {$unsubscribeUrl}")
            ->salutation('LegalWeb - Control inteligente de sus procesos legales')
            ->withSymfonyMessage(function (Email $message) use ($unsubscribeUrl): void {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}

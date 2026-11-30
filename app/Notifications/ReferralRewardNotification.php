<?php

namespace App\Notifications;

use App\Models\ReferralReward;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Aviso a la firma que invito: gano un mes gratis porque su invitado hizo su primer pago.
 */
class ReferralRewardNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?string $referredFirmName,
        public string $status,
        public ?Carbon $newEndsAt = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    private function detail(): string
    {
        return $this->status === ReferralReward::STATUS_APPLIED && $this->newEndsAt
            ? 'Ya lo sumamos a su plan: ahora vence el '.$this->newEndsAt->locale('es')->translatedFormat('j \d\e F \d\e Y').'.'
            : 'Lo guardamos para usted: se suma automáticamente a su próximo pago.';
    }

    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('Ganó 1 mes gratis')
            ->body('Un colega que usted invitó hizo su primer pago. '.$this->detail())
            ->icon('heroicon-o-gift')
            ->iconColor('success')
            ->actions([
                Action::make('ver')
                    ->label('Ver mis invitaciones')
                    ->url(url('/admin/invitar-colegas'))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ganó 1 mes gratis en LegalWeb')
            ->greeting("Hola, {$notifiable->name}")
            ->line('Un colega que usted invitó a LegalWeb acaba de hacer su primer pago. Gracias por recomendarnos.')
            ->line('**Ganó 1 mes gratis.** '.$this->detail())
            ->line('Puede seguir invitando colegas con su mismo enlace: cada uno que pague le da otro mes gratis (hasta 12 al año).')
            ->action('Ver mis invitaciones', url('/admin/invitar-colegas'))
            ->salutation('LegalWeb - Control inteligente de sus procesos legales');
    }
}

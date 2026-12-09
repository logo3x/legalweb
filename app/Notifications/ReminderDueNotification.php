<?php

namespace App\Notifications;

use App\Models\Reminder;
use App\Notifications\Concerns\SendsWhatsApp;
use App\Notifications\Messages\WhatsAppMessage;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReminderDueNotification extends Notification implements ShouldQueue
{
    use Queueable, SendsWhatsApp;

    public function __construct(public Reminder $reminder) {}

    public function via(object $notifiable): array
    {
        return $this->withWhatsApp(['mail', 'database'], $notifiable);
    }

    public function toDatabase(object $notifiable): array
    {
        $url = $this->reminder->legal_case_id
            ? url("/admin/legal-cases/{$this->reminder->legal_case_id}")
            : url('/admin/reminders');

        $color = match ($this->reminder->priority) {
            'urgente' => 'danger',
            'alta' => 'warning',
            default => 'info',
        };

        return FilamentNotification::make()
            ->title($this->reminder->title)
            ->body($this->databaseBody())
            ->icon('heroicon-o-bell-alert')
            ->iconColor($color)
            ->actions([
                Action::make('ver')
                    ->label($this->reminder->legal_case_id ? 'Ver caso' : 'Ver recordatorios')
                    ->url($url)
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    /**
     * "Caso LW-0102-2026 · Vence el 11/12/2026 a las 17:00": dice de qué caso es el recordatorio.
     */
    private function databaseBody(): string
    {
        $this->reminder->loadMissing('legalCase');
        $due = 'Vence el '.$this->reminder->due_date->format('d/m/Y').' a las '.$this->reminder->due_date->format('H:i');
        $caseNumber = $this->reminder->legalCase?->case_number;

        return $caseNumber ? "Caso {$caseNumber} · {$due}" : $due;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->reminder->loadMissing('legalCase');
        $case = $this->reminder->legalCase;

        $now = now();
        $due = $this->reminder->due_date;
        $diffDays = $due ? max(0, (int) $now->diffInDays($due, false)) : null;
        $pill = match (true) {
            $due && $due->isPast() => 'Vencido',
            $diffDays === 0 => 'Vence hoy',
            $diffDays === 1 => 'Vence mañana',
            $diffDays !== null && $diffDays <= 7 => 'Vence en '.$diffDays.' días',
            default => 'Recordatorio próximo',
        };

        $ctaUrl = $this->reminder->legal_case_id
            ? url("/admin/legal-cases/{$this->reminder->legal_case_id}")
            : url('/admin/reminders');

        $ctaLabel = $this->reminder->legal_case_id ? 'Ver caso' : 'Ver mi agenda';

        return (new MailMessage)
            ->subject('[Recordatorio] '.$this->reminder->title)
            ->view('emails.vencimiento', [
                'lawyerName' => 'Dr(a). '.($notifiable->name ?? ''),
                'pillText' => $pill,
                'headline' => 'Tiene un recordatorio pendiente en su agenda',
                'title' => $this->reminder->title,
                'dueAt' => $due?->translatedFormat('d \\d\\e F \\d\\e Y · g:i a'),
                'priorityLabel' => ucfirst($this->reminder->priority ?? 'media'),
                'caseNumber' => $case?->case_number,
                'despacho' => $case?->court,
                'description' => $this->reminder->description,
                'ctaUrl' => $ctaUrl,
                'ctaLabel' => $ctaLabel,
            ]);
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $url = $this->reminder->legal_case_id
            ? url("/admin/legal-cases/{$this->reminder->legal_case_id}")
            : url('/admin/reminders');
        $dueDate = $this->reminder->due_date->format('d/m/Y H:i');

        return new WhatsAppMessage(
            template: 'reminder.due.lawyer',
            variables: [1 => $notifiable->name, 2 => $this->reminder->title, 3 => $dueDate, 4 => $url],
            fallbackText: "LegalWeb - Recordatorio: {$this->reminder->title}. Vence: {$dueDate}. Ver: {$url}",
        );
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo diario con el respaldo cifrado de la base de datos (o el aviso de que fallo).
 * Se envia en el momento (no en cola) para que el adjunto exista al enviarlo.
 */
class DatabaseBackupNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ?string $path,
        public ?string $error = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = now()->format('d/m/Y');

        if ($this->path === null) {
            return (new MailMessage)
                ->error()
                ->subject("Respaldo de LegalWeb FALLÓ ({$date})")
                ->greeting('El respaldo de hoy no se pudo generar')
                ->line('Motivo: '.($this->error ?: 'desconocido'))
                ->line('Si dice que falta BACKUP_PASSWORD, agréguela al archivo .env del hosting (Administrador de archivos de cPanel) y abra el enlace de setup.')
                ->salutation('LegalWeb · respaldo automático');
        }

        $sizeMb = round(filesize($this->path) / 1048576, 2);
        $tooBig = $sizeMb > (int) config('backup.max_attachment_mb');

        $mail = (new MailMessage)
            ->subject("Respaldo de LegalWeb {$date}")
            ->greeting("Respaldo del {$date}")
            ->line('Archivo: **'.basename($this->path)."** ({$sizeMb} MB).")
            ->line('Está cifrado (ZIP AES-256) con la clave BACKUP_PASSWORD del .env. Para abrirlo use 7-Zip o WinRAR; para restaurarlo, importe el .sql en phpMyAdmin.')
            ->line('Una copia queda en el hosting en storage/app/private/backups (se guardan los últimos '.(int) config('backup.keep_days').' días).');

        if ($tooBig) {
            $mail->line("El archivo pesa {$sizeMb} MB y no se adjuntó (Gmail acepta hasta 25 MB). Descárguelo del hosting con el Administrador de archivos.");
        } else {
            $mail->attach($this->path, ['as' => basename($this->path), 'mime' => 'application/zip']);
        }

        return $mail->line('Contiene datos personales de clientes (Ley 1581 de 2012): no reenvíe este correo ni comparta la clave.')
            ->salutation('LegalWeb · respaldo automático');
    }
}

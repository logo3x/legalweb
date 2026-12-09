<?php

namespace App\Console\Commands;

use App\Notifications\DatabaseBackupNotification;
use App\Services\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

#[Signature('app:backup-database {--if-missing : Solo si aun no existe el respaldo de hoy}')]
#[Description('Genera el respaldo cifrado de la base de datos, lo guarda en el hosting y lo envia por correo')]
class BackupDatabase extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        if ($this->option('if-missing') && $backup->todaysBackup()) {
            $this->line('El respaldo de hoy ya existe.');

            return self::SUCCESS;
        }

        // Tras un fallo, el cron de cada minuto reintenta solo una vez por hora.
        if ($this->option('if-missing') && Cache::has('backup.database.retry_after')) {
            $this->line('El respaldo de hoy ya existe o se reintentara mas tarde.');

            return self::SUCCESS;
        }

        // Evita dos respaldos a la vez si el cron se solapa.
        $lock = Cache::lock('backup.database', 600);

        if (! $lock->get()) {
            $this->line('Ya hay un respaldo en curso.');

            return self::SUCCESS;
        }

        try {
            $path = $backup->create();
        } catch (Throwable $e) {
            Log::error('Respaldo de la base de datos fallo: '.$e->getMessage());
            Cache::put('backup.database.retry_after', true, now()->addHour());

            // Un solo correo de fallo por dia.
            if (Cache::add('backup.database.failure_mailed.'.now()->toDateString(), true, now()->endOfDay())) {
                $this->notify(new DatabaseBackupNotification(null, $e->getMessage()));
            }

            $this->error('Fallo: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }

        $this->notify(new DatabaseBackupNotification($path));
        $this->line('Respaldo creado: '.basename($path));

        return self::SUCCESS;
    }

    private function notify(DatabaseBackupNotification $notification): void
    {
        $email = (string) config('backup.email');

        if ($email === '') {
            return;
        }

        try {
            Notification::route('mail', $email)->notify($notification);
        } catch (Throwable $e) {
            // El respaldo queda en el hosting aunque el correo falle.
            Log::error('No se pudo enviar el correo del respaldo: '.$e->getMessage());
        }
    }
}

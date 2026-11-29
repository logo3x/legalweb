<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Firm;
use App\Notifications\DatabaseBackupNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

/**
 * Respaldo diario: SQL completo, cifrado, guardado en el hosting y enviado por correo.
 */
class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/lw-backup-test-'.Str::random(8);
        config([
            'backup.path' => $this->dir,
            'backup.password' => 'clave-de-prueba-123',
            'backup.email' => 'legalwebco@gmail.com',
            'backup.keep_days' => 2,
        ]);

        Notification::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_creates_an_encrypted_backup_with_the_data_and_emails_it(): void
    {
        $firm = Firm::factory()->create();
        Client::factory()->create(['firm_id' => $firm->id, 'first_name' => "Ana O'Neill"]);

        $this->artisan('app:backup-database')->assertSuccessful();

        $files = File::glob($this->dir.'/legalweb-*.zip');
        $this->assertCount(1, $files);
        $this->assertSame([], File::glob($this->dir.'/*.sql'), 'El SQL sin cifrar no queda en el hosting.');

        $zip = new ZipArchive;
        $zip->open($files[0]);
        $this->assertSame(ZipArchive::EM_AES_256, $zip->statIndex(0)['encryption_method']);
        $this->assertFalse($zip->getFromIndex(0), 'Sin la clave no se puede leer.');

        $zip->setPassword('clave-de-prueba-123');
        $sql = $zip->getFromIndex(0);
        $zip->close();

        $this->assertStringContainsString('CREATE TABLE "clients"', $sql);
        $this->assertStringContainsString("Ana O''Neill", $sql);

        Notification::assertSentOnDemand(DatabaseBackupNotification::class, function (DatabaseBackupNotification $n, array $channels, AnonymousNotifiable $notifiable) use ($files): bool {
            $mail = $n->toMail($notifiable);

            return $notifiable->routes['mail'] === 'legalwebco@gmail.com'
                && $n->path === $files[0]
                && count($mail->rawAttachments) + count($mail->attachments) === 1;
        });
    }

    public function test_runs_once_a_day_and_keeps_only_the_latest_backups(): void
    {
        File::ensureDirectoryExists($this->dir);
        File::put($this->dir.'/legalweb-2026-01-01_0200.zip', 'viejo');
        File::put($this->dir.'/legalweb-2026-01-02_0200.zip', 'viejo');

        $this->artisan('app:backup-database', ['--if-missing' => true])->assertSuccessful();
        $this->artisan('app:backup-database', ['--if-missing' => true])->expectsOutput('El respaldo de hoy ya existe.');

        $files = collect(File::glob($this->dir.'/legalweb-*.zip'))->map(fn (string $f): string => basename($f));
        $this->assertCount(2, $files);
        $this->assertNotContains('legalweb-2026-01-01_0200.zip', $files);
        Notification::assertSentOnDemandTimes(DatabaseBackupNotification::class, 1);
    }

    public function test_without_password_it_warns_once_and_does_not_create_an_unencrypted_file(): void
    {
        config(['backup.password' => null]);

        $this->artisan('app:backup-database', ['--if-missing' => true])->assertFailed();
        $this->artisan('app:backup-database', ['--if-missing' => true])->assertSuccessful();

        $this->assertSame([], File::glob($this->dir.'/legalweb-*') ?: []);
        Notification::assertSentOnDemandTimes(DatabaseBackupNotification::class, 1);
    }

    public function test_cron_backup_task_requires_the_token(): void
    {
        config(['app.cron_token' => str_repeat('a', 32)]);

        $this->get('/cron/'.str_repeat('b', 32).'/backup')->assertForbidden();
        $this->get('/cron/'.str_repeat('a', 32).'/backup')->assertOk()->assertSee('backup: Respaldo creado');
    }
}

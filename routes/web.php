<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\N8nController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RamaDocumentController;
use App\Http\Controllers\SocialCardController;
use App\Http\Controllers\WompiController;
use App\Jobs\SendMassEmailCampaign;
use App\Models\CasePermission;
use App\Models\Document;
use App\Models\FirmInvitation;
use App\Models\LegalCase;
use App\Models\MarketingLead;
use App\Models\MassEmailCampaign;
use App\Models\Reminder;
use App\Models\User;
use App\Notifications\ReminderDueNotification;
use App\Services\AIModelHealth;
use App\Services\AIModelRegistry;
use App\Services\CommercialContactWindow;
use App\Services\GeneratedFileStore;
use App\Services\ReferralProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

Route::get('/', function (Request $request) {
    // Llego con el enlace de un colega (o lo abrio antes): se le muestra su descuento.
    $referrals = app(ReferralProgram::class);
    $invited = $referrals->firmFromCode($request->query('ref') ?: $request->cookie(ReferralProgram::COOKIE)) !== null;

    return view('welcome', ['referralDiscount' => $invited ? ReferralProgram::DISCOUNT_PERCENT : null]);
});

// Paginas publicas para atraer abogados: guias, calculadora de terminos y sitemap.
Route::name('marketing.')->middleware('throttle:60,1')->group(function () {
    Route::get('/guias', [MarketingController::class, 'guides'])->name('guides');
    Route::get('/guias/{slug}', [MarketingController::class, 'guide'])->where('slug', '[a-z0-9-]+')->name('guide');
    Route::get('/herramientas/calculadora-de-terminos', [MarketingController::class, 'calculator'])->name('calculator');
    Route::get('/sitemap.xml', [MarketingController::class, 'sitemap'])->name('sitemap');
});
Route::post('/herramientas/calculadora-de-terminos/enviar', [MarketingController::class, 'sendCalculation'])
    ->middleware('throttle:5,1')
    ->name('marketing.calculator.send');

// Google Auth (rate limited)
Route::middleware('throttle:10,1')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

// Portal del Cliente (rate limited)
Route::prefix('portal')->name('portal.')->middleware('throttle:30,1')->group(function () {
    Route::get('/terminos', [PortalController::class, 'terms'])->name('terms');
    Route::get('/privacidad', [PortalController::class, 'privacy'])->name('privacy');
    Route::get('/{token}', [PortalController::class, 'show'])->name('show');
    Route::post('/{token}/aceptar', [PortalController::class, 'accept'])->name('accept');
    Route::post('/{token}/document/{document}/ready', [PortalController::class, 'documentReady'])->name('document.ready');
    Route::post('/{token}/document/{document}/link', [PortalController::class, 'documentLink'])->name('document.link');
});

// Delete invitation
Route::delete('/admin/team/delete-invite/{invitation}', function (FirmInvitation $invitation) {
    if (! auth()->user()->isAdmin() || $invitation->firm_id !== auth()->user()->firm_id) {
        abort(403);
    }

    $invitation->delete();

    return redirect('/admin/team-members');
})->middleware('auth')->name('team.delete-invite');

// Assign cases to team member
Route::post('/admin/team/assign-cases/{user}', function (User $user, Request $request) {
    $authUser = auth()->user();

    if (! $authUser->isAdmin() || $user->firm_id !== $authUser->firm_id) {
        abort(403);
    }

    $cases = (array) $request->input('cases', []);

    // Solo casos de la firma del administrador y permisos de la lista conocida.
    $firmCaseIds = LegalCase::where('firm_id', $authUser->firm_id)
        ->whereIn('id', array_keys($cases))
        ->pluck('id')
        ->all();
    $validPermissions = array_keys(CasePermission::CASE_PERMISSIONS);

    // Eliminar permisos anteriores
    CasePermission::where('user_id', $user->id)->delete();

    // Crear nuevos permisos
    foreach ($cases as $caseId => $data) {
        if (! isset($data['enabled']) || ! in_array((int) $caseId, $firmCaseIds, true)) {
            continue;
        }

        CasePermission::create([
            'user_id' => $user->id,
            'legal_case_id' => (int) $caseId,
            'permissions' => array_values(array_intersect((array) ($data['permissions'] ?? []), $validPermissions)),
            'assigned_by' => $authUser->id,
        ]);
    }

    return redirect('/admin/team-members')->with('success', 'Casos asignados correctamente.');
})->middleware('auth')->name('team.assign-cases');

// Download generated documents
Route::get('/download/{filename}', function (string $filename) {
    $filename = basename($filename);

    if (! preg_match('/^[a-zA-Z0-9_\-\.]+\.(docx|pdf|xlsx|csv)$/', $filename)) {
        abort(403, 'Tipo de archivo no permitido.');
    }

    // Reportes mensuales antiguos (nombre predecible por numero de caso): solo los adjunta el sistema.
    if (preg_match('/^reporte_.+_\d{4}_\d{2}\.pdf$/', $filename)) {
        abort(404);
    }

    // Solo busca en la carpeta privada de la firma del usuario: no se pueden bajar archivos de otra firma.
    $firmId = auth()->user()->firm_id;
    $path = $firmId ? app(GeneratedFileStore::class)->find($firmId, $filename) : null;

    if (! $path) {
        abort(404);
    }

    return response()->download($path, $filename)->deleteFileAfterSend();
})->middleware('auth')->name('download.file');

// Descarga de documentos subidos al caso. El caso se busca con FirmScope (firma y casos asignados),
// asi que solo lo descarga quien puede ver el caso. Siempre como adjunto, nunca se muestra en linea.
Route::get('/documents/{document}/file', function (Document $document) {
    if (! $document->file_path || ! LegalCase::find($document->legal_case_id)) {
        abort(404);
    }

    abort_unless(auth()->user()->hasCasePermission((int) $document->legal_case_id, 'documents.view'), 403);

    $fileName = $document->name ?: basename($document->file_path);

    // Los documentos antiguos (antes de moverlos a storage privado) siguen en el disco publico.
    foreach (['local', 'public'] as $disk) {
        if (Storage::disk($disk)->exists($document->file_path)) {
            return Storage::disk($disk)->download($document->file_path, $fileName);
        }
    }

    abort(404);
})->middleware('auth')->name('documents.file');

// Baja de campanas masivas (Ley 1581): enlace firmado incluido en cada correo masivo.
// El GET solo muestra la confirmacion: los escaneres de enlaces de los correos (Safe Links,
// antivirus) abren las URL solos y no deben dar de baja a nadie. La baja se hace por POST,
// desde el boton de la pagina o con el "cancelar suscripcion" de un clic de Gmail/Yahoo.
Route::get('/correos/baja/{user}', function (User $user, Request $request) {
    return view('mass-email-unsubscribed', [
        'email' => $user->email,
        'confirmed' => (bool) $user->mass_email_opt_out_at,
        'action' => $request->fullUrl(),
    ]);
})->middleware(['signed', 'throttle:20,1'])->name('mass-email.unsubscribe');

Route::post('/correos/baja/{user}', function (User $user) {
    if (! $user->mass_email_opt_out_at) {
        $user->forceFill(['mass_email_opt_out_at' => now()])->save();
    }

    return view('mass-email-unsubscribed', ['email' => $user->email, 'confirmed' => true, 'action' => null]);
})->middleware(['signed', 'throttle:20,1'])->name('mass-email.unsubscribe.confirm');

// Imagen de una publicacion para redes (URL firmada que entrega /n8n/publicaciones/imagen).
Route::get('/redes/imagen.jpg', SocialCardController::class)
    ->middleware(['signed', 'throttle:60,1'])
    ->name('social.image');

// Baja de los contactos de la calculadora (mismo esquema: el GET confirma y el POST da de baja).
Route::get('/correos/baja-contacto/{lead}', function (MarketingLead $lead, Request $request) {
    return view('mass-email-unsubscribed', [
        'email' => $lead->email,
        'confirmed' => (bool) $lead->unsubscribed_at,
        'action' => $request->fullUrl(),
    ]);
})->middleware(['signed', 'throttle:20,1'])->name('lead.unsubscribe');

Route::post('/correos/baja-contacto/{lead}', function (MarketingLead $lead) {
    if (! $lead->unsubscribed_at) {
        $lead->forceFill(['unsubscribed_at' => now()])->save();
    }

    return view('mass-email-unsubscribed', ['email' => $lead->email, 'confirmed' => true, 'action' => null]);
})->middleware(['signed', 'throttle:20,1'])->name('lead.unsubscribe.confirm');

// Tour completion
Route::post('/admin/tour/complete', function () {
    auth()->user()?->update(['tour_completed_at' => now()]);

    return response()->json(['ok' => true]);
})->middleware('auth')->name('tour.complete');

// Tour reset (volver a verlo)
Route::post('/admin/tour/reset', function () {
    auth()->user()?->update(['tour_completed_at' => null]);

    return redirect('/admin');
})->middleware('auth')->name('tour.reset');

// Documentos de la Rama Judicial: se descargan a traves de LegalWeb para explicar cuando la Rama no los entrega.
// Calendario privado (.ics) para Google Calendar, Outlook o el celular.
Route::get('/calendario/{token}.ics', CalendarFeedController::class)
    ->where('token', '[A-Za-z0-9]{48}')
    ->middleware('throttle:30,1')
    ->name('calendar.feed');

Route::get('/rama/documento/{documentId}', RamaDocumentController::class)
    ->whereNumber('documentId')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('rama.document');

// Wompi Payments
Route::middleware('auth')->group(function () {
    Route::post('/wompi/checkout', [WompiController::class, 'checkout'])->name('wompi.checkout');
    Route::get('/wompi/callback', [WompiController::class, 'callback'])->name('wompi.callback');
});
Route::post('/wompi/webhook', [WompiController::class, 'webhook'])->middleware('throttle:60,1')->name('wompi.webhook');

// API de lectura para n8n (token Bearer en N8N_API_TOKEN)
Route::prefix('n8n')->name('n8n.')->middleware('throttle:30,1')->group(function () {
    Route::get('/estado', [N8nController::class, 'status'])->name('status');
    Route::get('/firmas', [N8nController::class, 'firms'])->name('firms');
    Route::get('/contactos', [N8nController::class, 'leads'])->name('leads');
    Route::post('/publicaciones/imagen', [N8nController::class, 'socialImage'])->name('social-image');
    Route::get('/prospectos/plan', [N8nController::class, 'prospectPlan'])->name('prospects.plan');
    Route::post('/prospectos/{prospect}/contactado', [N8nController::class, 'prospectContacted'])->whereNumber('prospect')->name('prospects.contacted');
    Route::post('/prospectos/{prospect}/posponer', [N8nController::class, 'prospectSnooze'])->whereNumber('prospect')->name('prospects.snooze');
});

// Cron alternativo via HTTP (para hostings sin proc_open)
Route::get('/cron/{token}/{task?}', function (string $token, ?string $task = null) {
    $cronToken = (string) config('app.cron_token');

    if (strlen($cronToken) < 20 || ! hash_equals($cronToken, $token)) {
        abort(403);
    }

    $results = [];

    // Tarea: sync-tyba (diaria 3am)
    if (! $task || $task === 'sync-tyba') {
        Artisan::call('app:sync-tyba-actuaciones');
        $results[] = 'sync-tyba: OK';

        // Vigilancia de clientes por documento: corre con la sincronizacion nocturna.
        Artisan::call('app:monitor-client-processes');
        $results[] = 'monitor-clients: OK';
    }

    // Tarea: check-deadlines (diaria 8am)
    if (! $task || $task === 'check-deadlines') {
        Artisan::call('app:check-deadlines');
        $results[] = 'check-deadlines: OK';

        // Aviso diario a cada abogado de los procesos que no se pudieron consultar, y al superadmin
        // si la sincronizacion nocturna no corrio o fallo en masa.
        Artisan::call('app:notify-sync-failures');
        $results[] = 'notify-sync-failures: OK';

        // Lunes: informe de verificacion semanal de cada abogado (se envia una sola vez por semana).
        if (now()->isMonday()) {
            Artisan::call('app:send-verification-reports');
            $results[] = 'verification-reports: '.trim(Artisan::output());
        }
    }

    // Tarea: send-reminders (cada 5 min)
    // Antes usabamos ventana de "ultima hora" lo que perdia recordatorios
    // silenciosamente si el cron fallaba un dia. Ahora trackeamos cada envio
    // con notified_at y mandamos todo lo pendiente cuyo remind_at ya paso.
    // Tope de 100 por corrida para no saturar SMTP en backfill grande.
    if (! $task || $task === 'send-reminders') {
        // Soporte de catch-up: si la columna notified_at todavia no existe
        // (migracion pendiente), volvemos al comportamiento anterior.
        $hasNotifiedAt = Schema::hasColumn('reminders', 'notified_at');

        $query = Reminder::with('user')
            ->where('is_completed', false)
            ->whereNotNull('remind_at')
            ->where('remind_at', '<=', now());

        if ($hasNotifiedAt) {
            $query->whereNull('notified_at');
        } else {
            $query->where('remind_at', '>=', now()->subHour());
        }

        $reminders = $query->orderBy('remind_at')->limit(100)->get();

        $sent = 0;
        $failed = 0;
        foreach ($reminders as $reminder) {
            if (! $reminder->user) {
                continue;
            }
            try {
                $reminder->user->notify(new ReminderDueNotification($reminder));
                if ($hasNotifiedAt) {
                    $reminder->forceFill(['notified_at' => now()])->saveQuietly();
                }
                $sent++;
            } catch (Throwable $e) {
                Log::warning('send-reminders fallo: '.$e->getMessage(), ['id' => $reminder->id]);
                $failed++;
            }
        }
        $results[] = "send-reminders: {$sent} enviados".($failed > 0 ? ", {$failed} fallidos" : '');
    }

    // Respaldo diario de la base de datos (cifrado, en el hosting y por correo): cuelga del cron
    // "queue" para no exigir otra tarea en cPanel; corre una vez al dia desde la hora configurada.
    if ($task === 'backup' || ((! $task || $task === 'queue') && now()->hour >= (int) config('backup.from_hour'))) {
        try {
            Artisan::call('app:backup-database', $task === 'backup' ? [] : ['--if-missing' => true]);
            $output = trim(Artisan::output());
            if ($task === 'backup' || ! str_contains($output, 'ya existe') && ! str_contains($output, 'en curso')) {
                $results[] = 'backup: '.$output;
            }
        } catch (Throwable $e) {
            Log::error('Cron backup error: '.$e->getMessage());
            $results[] = 'backup: error';
        }
    }

    // Procesar jobs pendientes en la cola (max 50 seg)
    if (! $task || $task === 'queue') {
        $processed = 0;
        $start = time();
        while (time() - $start < 50) {
            $job = app('queue')->connection('database')->pop();
            if (! $job) {
                break;
            }
            try {
                $job->fire();
                if (! $job->isDeletedOrReleased()) {
                    $job->delete();
                }
                $processed++;
            } catch (Throwable $e) {
                // Respeta $tries y backoff() del job: reintenta mas tarde en vez de fallar al primer error.
                $maxTries = (int) ($job->maxTries() ?? 1);
                if ($job->hasFailed() || $job->attempts() >= max(1, $maxTries)) {
                    $job->fail($e);
                } else {
                    $backoff = array_map('intval', explode(',', (string) ($job->backoff() ?? '0')));
                    $delay = $backoff[min(max($job->attempts() - 1, 0), count($backoff) - 1)];
                    $job->release($delay);
                }
                Log::error('Cron queue error: '.$e->getMessage());
            }
        }
        $results[] = "queue: {$processed} job(s) procesados";
    }

    // Tareas de IA colgadas de "queue" (no exigen otro cron). Cada peticion se mantiene corta:
    // el hosting corta las que tardan mucho, asi que se mide el tiempo ya usado.
    $elapsed = fn (): float => microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : microtime(true));

    // Reintento cada hora de los procesos cuya ultima consulta a la Rama Judicial o SAMAI fallo.
    if ((! $task || $task === 'queue') && Cache::add('sync.retry_failed.tick', true, now()->addHour())) {
        try {
            Artisan::call('app:sync-tyba-actuaciones', ['--retry-failed' => true]);
            $results[] = 'sync-retry: '.trim(Artisan::output());
        } catch (Throwable $e) {
            Log::warning('sync-retry fallo: '.$e->getMessage());
        }
    }

    if (! $task || $task === 'queue') {
        $registry = app(AIModelRegistry::class);

        // Busqueda de modelos nuevos a medias (por un clic, el cron diario o una caida): avanza un tramo.
        // Si el cron de las 6:00 no corrio en mas de 30 horas, aqui empieza una nueva.
        $lastVerified = $registry->lastVerifiedAt();
        $verificationDue = ! $lastVerified || Carbon::parse($lastVerified)->lt(now()->subHours(30));

        if (($registry->refreshInProgress() || ($verificationDue && Cache::add('ai.verify_models.fallback_lock', true, now()->addHours(2))))
            && $elapsed() < 60) {
            try {
                $step = $registry->refreshStep(40);
                $results[] = $step['done']
                    ? 'ai-models: busqueda terminada, '.count($step['verified']).' modelo(s) disponibles'
                    : "ai-models: busqueda en curso ({$step['probed']} de {$step['total']})";

                if ($step['done']) {
                    app(AIModelHealth::class)->notifyChanges();
                }
            } catch (Throwable $e) {
                Log::warning('ai-models: fallo la busqueda de modelos: '.$e->getMessage());
            }
        }

        // Comprobacion automatica: cada 10 minutos prueba como maximo 2 modelos sin noticias recientes.
        if ($elapsed() < 60 && Cache::add('ai.model_health.tick', true, now()->addMinutes(10))) {
            try {
                $probed = app(AIModelHealth::class)->runScheduledCheck(2);
                $results[] = 'ai-health: '.count($probed).' modelo(s) probados';
            } catch (Throwable $e) {
                Log::warning('ai-health fallo: '.$e->getMessage());
            }
        }
    }

    // Tarea: monthly-reports (dia 1 de cada mes a las 7am)
    if ($task === 'monthly-reports') {
        Artisan::call('app:send-monthly-reports');
        $results[] = 'monthly-reports: OK';
    }

    // Tarea: check-subscription-grace (diaria 9am, avisa vencimientos y suspende impagos)
    if (! $task || $task === 'check-subscription-grace') {
        // Primero el cobro automatico con tarjeta registrada (si esta activado), luego los avisos de vencimiento.
        Artisan::call('app:charge-auto-renewals');
        Artisan::call('app:check-subscription-grace');
        // Aviso 30 y 3 dias antes de que apliquen los limites del plan Gratuito.
        Artisan::call('app:notify-plan-limits');
        // Correos automaticos de ciclo de vida (bienvenida, primer proceso, inactividad).
        Artisan::call('app:send-lifecycle-emails');
        $results[] = 'check-subscription-grace: OK';
    }

    // Tarea: setup (manual, una vez por deploy). Corre migraciones nuevas + clear caches.
    // Util cuando solo hay acceso por File Manager / git pull, sin shell/ssh.
    if ($task === 'setup') {
        try {
            Artisan::call('migrate', ['--force' => true]);
            $migrateOutput = Artisan::output();
        } catch (Throwable $e) {
            $migrateOutput = 'ERROR: '.$e->getMessage();
        }
        try {
            // Sin cache:clear: la cache guarda la lista de modelos de IA verificados, su estado y los
            // avisos ya enviados; borrarla en cada despliegue dejaba la IA sin modelos.
            Artisan::call('view:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            $clearOutput = 'caches limpiados';
        } catch (Throwable $e) {
            $clearOutput = 'ERROR clear: '.$e->getMessage();
        }
        $results[] = 'setup: migrate => '.trim($migrateOutput);
        $results[] = 'setup: '.$clearOutput;
    }

    // Tarea: verify-payments (cada 15 min, verifica pagos pendientes)
    if ($task === 'verify-payments') {
        Artisan::call('app:verify-pending-payments');
        $results[] = 'verify-payments: OK';
    }

    // Tarea: verify-ai-models (diaria, prueba los modelos de IA disponibles)
    if ($task === 'verify-ai-models') {
        // Por tramos: el hosting corta las peticiones largas; el resto lo continua el cron de cada minuto.
        Artisan::call('app:verify-ai-models', ['--budget' => 50]);
        $progress = app(AIModelRegistry::class)->refreshProgress();
        $results[] = $progress
            ? "verify-ai-models: busqueda en curso ({$progress['probed']} de {$progress['total']}), continua cada minuto"
            : 'verify-ai-models: '.count(app(AIModelRegistry::class)->verifiedModels()).' modelo(s) disponibles';
    }

    // Tarea: mass-emails (cada 5 min, despacha campañas programadas que llegaron a su hora)
    // Ley 2300: si la hora programada cae fuera del horario permitido, la campania espera a que abra.
    if ((! $task || $task === 'mass-emails') && ! app(CommercialContactWindow::class)->isOpen()) {
        $results[] = 'mass-emails: fuera del horario de la Ley 2300, las campanias programadas esperan';
    } elseif (! $task || $task === 'mass-emails') {
        $pending = MassEmailCampaign::where('status', 'programado')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($pending as $campaign) {
            SendMassEmailCampaign::dispatch($campaign->id);
        }
        $results[] = 'mass-emails: '.$pending->count().' campania(s) despachadas';
    }

    return response()->json([
        'status' => 'ok',
        'time' => now()->toDateTimeString(),
        'results' => $results,
    ]);
})->middleware('throttle:6,1');

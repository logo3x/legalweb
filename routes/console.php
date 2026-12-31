<?php

use App\Models\Reminder;
use App\Notifications\ReminderDueNotification;
use Illuminate\Support\Facades\Schedule;

Schedule::command('app:check-deadlines')->dailyAt('08:00');

Schedule::command('app:notify-sync-failures')->dailyAt('08:10');

Schedule::command('app:send-verification-reports')->weeklyOn(1, '08:15');

Schedule::command('app:sync-tyba-actuaciones --retry-failed')->hourly();

Schedule::call(function () {
    $reminders = Reminder::with('user')
        ->where('is_completed', false)
        ->whereNotNull('remind_at')
        ->where('remind_at', '<=', now())
        ->where('remind_at', '>=', now()->subHour())
        ->get();

    foreach ($reminders as $reminder) {
        if ($reminder->user) {
            $reminder->user->notify(new ReminderDueNotification($reminder));
        }
    }
})->everyFiveMinutes()->name('send-reminders');

Schedule::command('app:sync-tyba-actuaciones')->dailyAt('03:00');

Schedule::command('app:verify-ai-models')->dailyAt('06:00');

Schedule::command('app:charge-auto-renewals')->dailyAt('08:55');

Schedule::command('app:notify-plan-limits')->dailyAt('09:05');

Schedule::command('app:send-lifecycle-emails')->dailyAt('10:00');

// Pagos que quedaron pendientes (no llego el regreso ni el evento de Wompi): se consultan en Wompi.
Schedule::command('app:verify-pending-payments')->everyFifteenMinutes();

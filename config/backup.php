<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Respaldo diario de la base de datos
    |--------------------------------------------------------------------------
    |
    | Se genera una vez al dia desde el cron "queue" (a partir de las 2 a. m.), se guarda
    | cifrado en storage/app/private/backups y se envia por correo. La clave del ZIP
    | (BACKUP_PASSWORD) vive solo en el .env: sin ella no se genera el respaldo.
    |
    */

    'path' => storage_path('app/private/backups'),

    'email' => env('BACKUP_EMAIL', 'legalwebco@gmail.com'),

    'password' => env('BACKUP_PASSWORD'),

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // Hora (0-23, zona horaria de la app) desde la que se genera el respaldo del dia.
    'from_hour' => (int) env('BACKUP_FROM_HOUR', 2),

    // Gmail acepta adjuntos de hasta 25 MB; por encima, el correo avisa sin adjuntar.
    'max_attachment_mb' => (int) env('BACKUP_MAX_ATTACHMENT_MB', 20),

];

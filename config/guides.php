<?php

/*
|--------------------------------------------------------------------------
| Guias publicas (SEO)
|--------------------------------------------------------------------------
|
| Cada guia es una vista en resources/views/marketing/guides/{slug}.blade.php.
| El orden de este arreglo es el orden del listado de /guias. Al publicar una
| guia nueva basta con agregarla aqui: aparece en el listado y en el sitemap.
|
*/

return [
    'consultar-proceso-por-radicado' => [
        'title' => 'Cómo consultar un proceso judicial por número de radicado',
        'description' => 'Paso a paso para consultar un proceso en la Consulta de Procesos de la Rama Judicial con el radicado de 23 dígitos, qué significa cada parte del número y qué hacer si el proceso no aparece.',
        'summary' => 'Los 23 dígitos explicados y por qué a veces el proceso «no aparece».',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 6,
    ],
    'rama-judicial-no-busca-por-cedula' => [
        'title' => 'La Rama Judicial ya no busca procesos por cédula: alternativas',
        'description' => 'La Consulta de Procesos de la Rama Judicial dejó de permitir la búsqueda pública por número de identificación. Estas son las alternativas para encontrar los procesos de un cliente.',
        'summary' => 'Qué cambió en la consulta pública y cómo encontrar los procesos de un cliente.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 5,
    ],
    'como-contar-terminos-judiciales' => [
        'title' => 'Cómo contar términos judiciales en días hábiles (CGP y Ley 2213)',
        'description' => 'Cómo se cuentan los términos procesales en Colombia: desde cuándo corren, qué días no cuentan, vacancia judicial, festivos y la notificación por mensaje de datos de la Ley 2213 de 2022, con ejemplos.',
        'summary' => 'Desde cuándo corren, qué días no cuentan y ejemplos con vacancia y Ley 2213.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 8,
    ],
    'vigilancia-judicial' => [
        'title' => 'Vigilancia judicial: qué es y cómo dejar de revisar procesos a mano',
        'description' => 'Qué es la vigilancia judicial, qué se debe revisar en cada proceso, cuánto tiempo cuesta hacerlo a mano y cómo automatizarla con alertas por correo.',
        'summary' => 'Qué revisar en cada proceso y cómo recibir alertas automáticas.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 6,
    ],
    'consultar-procesos-samai' => [
        'title' => 'Cómo consultar procesos en SAMAI (jurisdicción contencioso administrativa)',
        'description' => 'Guía para consultar procesos del Consejo de Estado, tribunales y juzgados administrativos en SAMAI: búsqueda por radicado, por parte y qué información muestra.',
        'summary' => 'Búsqueda por radicado o por parte en el sistema de lo contencioso administrativo.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 5,
    ],
];

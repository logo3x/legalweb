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
    'notificacion-por-correo-ley-2213' => [
        'title' => 'Cómo notificar por correo electrónico según la Ley 2213 de 2022',
        'description' => 'Paso a paso de la notificación personal por mensaje de datos (artículo 8 de la Ley 2213 de 2022): qué debe afirmar bajo juramento, qué evidencias aportar, desde cuándo se entiende surtida y errores frecuentes.',
        'summary' => 'Juramento, evidencias, los dos días hábiles y los errores que anulan la notificación.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 7,
    ],
    'estados-electronicos' => [
        'title' => 'Estados electrónicos: dónde consultarlos y por qué revisarlos a diario',
        'description' => 'Qué son los estados electrónicos, dónde los publica cada despacho, cómo se cuentan los términos desde la notificación por estado y cómo funciona el traslado por correo del parágrafo del artículo 9 de la Ley 2213.',
        'summary' => 'Dónde se publican, cómo corren los términos y el traslado por correo entre partes.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 6,
    ],
    'terminos-recursos-cgp' => [
        'title' => 'Términos para interponer recursos en el Código General del Proceso',
        'description' => 'Tabla con los términos de los recursos de reposición, apelación, súplica, queja y casación en el CGP, cuándo se interponen en audiencia y cuándo por escrito, y la sustentación de la apelación según la Ley 2213.',
        'summary' => 'Reposición, apelación, súplica, queja y casación: plazos en una sola tabla.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 7,
    ],
    'plazos-accion-de-tutela' => [
        'title' => 'Acción de tutela: plazos para el fallo, la impugnación y el desacato',
        'description' => 'Los plazos clave de la acción de tutela según el Decreto 2591 de 1991: término para fallar, impugnación, segunda instancia, revisión en la Corte Constitucional y el incidente de desacato.',
        'summary' => 'Diez días para fallar, tres para impugnar y cómo funciona el desacato.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 6,
    ],
    'informar-clientes-estado-proceso' => [
        'title' => 'Cómo mantener informados a sus clientes sobre su proceso (sin llamadas)',
        'description' => 'Cómo explicarle al cliente en qué va su proceso: qué contarle, con qué frecuencia, cómo traducir las actuaciones a lenguaje claro y cómo pedirle documentos sin perseguirlo por WhatsApp.',
        'summary' => 'Qué contarle, cada cuánto y cómo traducir las actuaciones a lenguaje claro.',
        'published' => '2026-11-30',
        'updated' => '2026-11-30',
        'minutes' => 5,
    ],
];

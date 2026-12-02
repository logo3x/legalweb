@extends('marketing.guide-layout')

@section('article')
    <p>La vigilancia judicial es el seguimiento periódico de los procesos a cargo de un abogado o una firma para enterarse a tiempo de cada actuación: autos, estados, traslados, audiencias y sentencias. Es la tarea más repetitiva del litigio, y también la que más consecuencias tiene cuando falla.</p>

    <h2>Qué hay que revisar en cada proceso</h2>
    <ul>
        <li><strong>Actuaciones nuevas</strong> registradas por el despacho: autos, providencias, constancias.</li>
        <li><strong>Notificaciones por estado</strong>, que activan términos aunque nadie le avise directamente.</li>
        <li><strong>Traslados y fijaciones en lista.</strong></li>
        <li><strong>Fechas de audiencia</strong> y sus reprogramaciones.</li>
        <li><strong>Cambios de despacho</strong>: remisiones, impedimentos, conflictos de competencia.</li>
        <li><strong>Procesos nuevos contra sus clientes</strong>, que no aparecen en ninguna lista suya hasta que alguien los busca.</li>
    </ul>

    <h2>Cuánto tiempo cuesta hacerlo a mano</h2>
    <p>Un cálculo sencillo: si abrir la consulta, buscar el radicado y revisar las actuaciones toma unos 2 o 3 minutos por proceso, una cartera de 60 procesos revisada dos veces por semana son entre 4 y 6 horas semanales solo de consulta. Eso, sin contar los procesos de SAMAI u otras plataformas, que se revisan aparte.</p>
    <p>El riesgo real no es el tiempo sino el hueco: el proceso que no se revisó esa semana es justo el que tuvo un auto con término corriendo.</p>

    <h2>Las formas de hacer vigilancia</h2>
    <div class="mk-table-scroll">
        <table>
            <thead><tr><th scope="col">Forma</th><th scope="col">Ventaja</th><th scope="col">Límite</th></tr></thead>
            <tbody>
                <tr><td>Revisión manual en la consulta pública</td><td>Sin costo directo</td><td>Consume horas y depende de la disciplina de quien revisa</td></tr>
                <tr><td>Dependiente judicial o empresa de vigilancia</td><td>Revisión en el despacho</td><td>Costo mensual por proceso y reportes con retraso</td></tr>
                <tr><td>Vigilancia automática con software</td><td>Revisión diaria de todos los procesos y alertas solo de lo nuevo</td><td>Depende de lo que publiquen los sistemas de la Rama</td></tr>
            </tbody>
        </table>
    </div>

    <div class="mk-note">
        La consulta pública es informativa: los términos corren desde la notificación, no desde que usted ve la actuación. La vigilancia sirve para enterarse pronto, no reemplaza el control de las notificaciones. Vea <a href="{{ route('marketing.guide', 'como-contar-terminos-judiciales') }}">cómo contar términos judiciales</a>.
    </div>

    <h2>Cómo funciona la vigilancia automática en LegalWeb</h2>
    <ol>
        <li><strong>Importa sus procesos</strong> con el radicado, uno por uno o en lote desde Excel.</li>
        <li><strong>Cada noche</strong>, LegalWeb consulta la Rama Judicial para todos sus procesos. De los procesos de SAMAI revisa los datos generales (ponente, despacho, si se archiva); sus actuaciones se consultan en SAMAI, que las protege con una verificación «No soy un robot».</li>
        <li><strong>Le avisa por correo</strong> solo cuando hay una actuación nueva o un cambio en el proceso.</li>
        <li><strong>Cuenta los términos</strong> en días hábiles, con festivos y vacancia, y le recuerda los vencimientos.</li>
        <li>Con la <strong>vigilancia de clientes</strong>, también le avisa si a uno de sus clientes le aparece un proceso nuevo.</li>
    </ol>
    <p>Además, puede compartir con cada cliente un portal donde ve el estado de su proceso explicado en lenguaje claro, sin que tenga que llamarlo para preguntar «¿cómo va lo mío?».</p>

    <h2>Antes de elegir una herramienta, pregunte</h2>
    <ul>
        <li>¿Con qué frecuencia revisa los procesos? ¿Diario?</li>
        <li>¿Qué fuentes cubre? ¿Rama Judicial, SAMAI?</li>
        <li>¿Avisa solo de lo nuevo o manda un reporte con todo?</li>
        <li>¿Cuenta términos con festivos y vacancia judicial?</li>
        <li>¿Puedo probarla con mis procesos reales antes de pagar?</li>
    </ul>
@endsection

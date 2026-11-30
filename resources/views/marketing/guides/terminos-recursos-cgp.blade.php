@extends('marketing.guide-layout')

@section('article')
    <p>Los términos de los recursos son cortos y no admiten prórroga. Esta tabla resume los del Código General del Proceso (CGP) para tenerlos a mano. Todos son de días hábiles y corren desde el día siguiente a la notificación, salvo cuando la providencia se dicta en audiencia.</p>

    <h2>Tabla resumen</h2>
    <div class="mk-table-scroll">
        <table>
            <thead>
                <tr><th scope="col">Recurso</th><th scope="col">Contra qué</th><th scope="col">Término para interponerlo</th></tr>
            </thead>
            <tbody>
                <tr><td><strong>Reposición</strong> (arts. 318 y 319)</td><td>Autos del juez, para que los revoque o reforme</td><td>Si el auto se dicta en audiencia, verbalmente e inmediatamente. Si se dicta fuera de audiencia, por escrito dentro de los <strong>3 días</strong> siguientes a su notificación</td></tr>
                <tr><td><strong>Apelación de autos</strong> (arts. 321 y 322)</td><td>Autos apelables según el art. 321 o norma especial</td><td>En audiencia, inmediatamente después de pronunciado. Fuera de audiencia, dentro de los <strong>3 días</strong> siguientes a su notificación; puede interponerse directamente o en subsidio de la reposición</td></tr>
                <tr><td><strong>Apelación de sentencias</strong> (art. 322)</td><td>Sentencias de primera instancia</td><td>En la audiencia en que se dicta o dentro de los <strong>3 días</strong> siguientes a su notificación si se dictó por escrito. Los reparos concretos se precisan al interponerlo o dentro de los 3 días siguientes</td></tr>
                <tr><td><strong>Súplica</strong> (arts. 331 y 332)</td><td>Autos que por su naturaleza serían apelables, dictados por el magistrado sustanciador en segunda o única instancia</td><td>Dentro de los <strong>3 días</strong> siguientes a la notificación del auto</td></tr>
                <tr><td><strong>Queja</strong> (arts. 352 y 353)</td><td>El auto que niega la apelación o la casación</td><td>Se interpone en subsidio del recurso de reposición contra el auto que denegó el recurso</td></tr>
                <tr><td><strong>Casación</strong> (art. 337)</td><td>Sentencias de segunda instancia en los casos del art. 334</td><td>Dentro de los <strong>5 días</strong> siguientes a la notificación de la sentencia</td></tr>
            </tbody>
        </table>
    </div>

    <h2>La sustentación de la apelación de sentencias</h2>
    <p>En el CGP, quien apela una sentencia debe precisar los reparos concretos ante el juez de primera instancia y luego sustentarlos ante el superior. Con la Ley 2213 de 2022 (artículo 12), en los procesos civiles y de familia la apelación de sentencias se sustenta por escrito: <strong>el apelante debe sustentar a más tardar dentro de los 5 días siguientes a la ejecutoria del auto que admite el recurso</strong> o del que niega la solicitud de pruebas. Si no sustenta, el recurso se declara desierto.</p>
    <div class="mk-note mk-note--warn">
        El término de sustentación corre desde la ejecutoria del auto que admite el recurso, no desde su notificación. Ese auto queda ejecutoriado cuando vence el término para recurrirlo: revise bien la fecha.
    </div>

    <h2>Errores que más se repiten</h2>
    <ul>
        <li>Interponer por escrito un recurso contra una providencia dictada en audiencia: en audiencia se interpone verbalmente y de inmediato.</li>
        <li>Contar el término desde el día de la providencia y no desde el día siguiente a su notificación.</li>
        <li>No precisar los reparos concretos contra la sentencia dentro del término.</li>
        <li>Olvidar que el expediente al despacho suspende términos (art. 118) y, al revés, creer que una solicitud cualquiera los suspende.</li>
    </ul>

    <h2>Cuente el término sin errores</h2>
    <p>Con la <a href="{{ route('marketing.calculator') }}">calculadora de términos</a> obtiene la fecha exacta de vencimiento con festivos y vacancia. Si quiere la explicación completa del conteo, lea <a href="{{ route('marketing.guide', 'como-contar-terminos-judiciales') }}">cómo contar términos judiciales</a>.</p>
    <p>Esta guía resume las reglas generales del CGP. Revise siempre las normas especiales del proceso (por ejemplo, laboral, penal, de familia o de tutela), que pueden fijar términos distintos.</p>
@endsection

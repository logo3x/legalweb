@extends('marketing.guide-layout')

@section('article')
    <p>Un término mal contado puede costar un recurso, una contestación o el proceso entero. Esta guía resume las reglas del Código General del Proceso (CGP) y de la Ley 2213 de 2022 para contar términos en días hábiles, con dos ejemplos resueltos día por día.</p>

    <div class="mk-note">
        <strong>¿Solo necesita el resultado?</strong> La <a href="{{ route('marketing.calculator') }}">calculadora de términos</a> hace este conteo con festivos y vacancia judicial incluidos.
    </div>

    <h2>1. Desde cuándo corre el término</h2>
    <p>Según el artículo 118 del CGP, el término que se concede fuera de audiencia <strong>corre a partir del día siguiente al de la notificación</strong> de la providencia que lo concede. El día de la notificación no se cuenta.</p>
    <p>Si el término se concede en audiencia a quienes debían asistir, corre a partir de su otorgamiento.</p>

    <h2>2. Qué días no se cuentan</h2>
    <p>En los términos de días, el mismo artículo 118 excluye los días de <strong>vacancia judicial</strong> y aquellos en que <strong>por cualquier circunstancia el despacho permanezca cerrado</strong>. En la práctica no se cuentan:</p>
    <ul>
        <li>Sábados y domingos.</li>
        <li>Festivos, incluidos los que la Ley 51 de 1983 traslada al lunes.</li>
        <li>La vacancia colectiva del <strong>20 de diciembre al 10 de enero</strong>, inclusive (artículo 146 de la Ley 270 de 1996).</li>
        <li>La Semana Santa, en la que los despachos no atienden.</li>
        <li>Los cierres extraordinarios del despacho: traslados, fallas, jornadas especiales. Estos los informan el despacho o el Consejo Seccional, y ninguna calculadora los conoce de antemano.</li>
    </ul>
    <div class="mk-note mk-note--warn">
        Algunos despachos no tienen vacancia colectiva, por ejemplo los de control de garantías o de ejecución de penas, según el mismo artículo 146. Verifique el régimen del despacho de su proceso.
    </div>

    <h2>3. Términos de meses y años</h2>
    <p>Se cuentan en calendario: vencen el mismo día del mes o año correspondiente. Si ese día es inhábil o el despacho está cerrado, vence el primer día hábil siguiente (artículo 118 del CGP).</p>

    <h2>4. Notificación por mensaje de datos (Ley 2213 de 2022)</h2>
    <p>El artículo 8 de la Ley 2213 dispone que la notificación personal hecha por mensaje de datos <strong>se entiende realizada una vez transcurridos dos días hábiles siguientes al envío</strong>, y que los términos empiezan a correr a partir del día siguiente al de la notificación.</p>
    <p>La Corte Constitucional, al revisar el Decreto 806 de 2020 que antecedió a esta ley (sentencia C-420 de 2020), precisó que el término empieza a contarse cuando el iniciador recibe acuse de recibo o se puede constatar por otro medio el acceso del destinatario al mensaje. Conserve siempre la constancia de entrega o de lectura.</p>

    <h2>5. Mientras el expediente está al despacho</h2>
    <p>El artículo 118 también dispone que mientras el expediente esté al despacho no corren los términos. Cuando el proceso entra al despacho con un término corriendo, el conteo se suspende y se reanuda con la notificación de la providencia que se dicte.</p>

    <h2>Ejemplo 1: auto notificado por estado justo antes de la vacancia</h2>
    <p>Auto notificado por estado el <strong>viernes 4 de diciembre de 2026</strong>, con un término de <strong>10 días hábiles</strong>:</p>
    <div class="mk-table-scroll">
        <table>
            <thead><tr><th scope="col">Fecha</th><th scope="col">¿Cuenta?</th></tr></thead>
            <tbody>
                <tr><td>Lunes 7 de diciembre</td><td>Día 1</td></tr>
                <tr><td>Martes 8 de diciembre</td><td>No: festivo (Inmaculada Concepción)</td></tr>
                <tr><td>Miércoles 9 a viernes 11</td><td>Días 2, 3 y 4</td></tr>
                <tr><td>Lunes 14 a viernes 18</td><td>Días 5 a 9</td></tr>
                <tr><td>20 de diciembre a 10 de enero</td><td>No: vacancia judicial</td></tr>
                <tr><td>Lunes 11 de enero de 2027</td><td>No: festivo (Reyes, trasladado al lunes)</td></tr>
                <tr><td><strong>Martes 12 de enero de 2027</strong></td><td><strong>Día 10: vence el término</strong></td></tr>
            </tbody>
        </table>
    </div>
    <p>Un conteo «a ojo» en calendario habría dado el 18 de diciembre o incluso antes. Con festivos y vacancia, el término real vence casi un mes después.</p>

    <h2>Ejemplo 2: notificación personal por correo electrónico</h2>
    <p>Mensaje de datos enviado el <strong>lunes 9 de noviembre de 2026</strong>, con un término de <strong>10 días hábiles</strong> para contestar:</p>
    <ul>
        <li>Los dos días hábiles siguientes al envío son el martes 10 y el miércoles 11 de noviembre: la notificación se entiende surtida el <strong>11 de noviembre</strong>.</li>
        <li>El término empieza el jueves 12 de noviembre.</li>
        <li>El lunes 16 de noviembre es festivo (Independencia de Cartagena, trasladado), así que no cuenta.</li>
        <li>El término vence el <strong>jueves 26 de noviembre de 2026</strong>.</li>
    </ul>

    <h2>6. Hasta qué hora se puede presentar</h2>
    <p>El artículo 109 del CGP dispone que los memoriales se entienden presentados oportunamente si se reciben antes del cierre del despacho el día en que vence el término. Si envía por correo electrónico, revise el horario de atención del despacho y no lo deje para el último minuto.</p>

    <h2>Resumen</h2>
    <ul>
        <li>El término empieza el día siguiente a la notificación.</li>
        <li>No cuentan fines de semana, festivos, vacancia ni días de despacho cerrado.</li>
        <li>Con notificación por mensaje de datos, sume primero dos días hábiles al envío.</li>
        <li>Los términos de meses y años van en calendario y, si vencen en día inhábil, pasan al siguiente hábil.</li>
    </ul>
    <p>Esta guía es informativa y no reemplaza la revisión de las normas especiales de cada proceso: penal, laboral, de tutela u otras.</p>
@endsection

@extends('marketing.guide-layout')

@section('article')
    <p>El número de radicado es la forma más segura de encontrar un proceso en la Rama Judicial: identifica un solo expediente en todo el país. Esta guía explica dónde consultarlo, qué significa cada parte del número y qué hacer cuando el proceso «no aparece».</p>

    <h2>Dónde se consulta</h2>
    <p>La consulta pública se hace en la <strong>Consulta de Procesos Nacional Unificada (CPNU)</strong> de la Rama Judicial, en <code>consultaprocesos.ramajudicial.gov.co</code>, opción «Número de radicación».</p>
    <ol>
        <li>Escriba los <strong>23 dígitos</strong> seguidos, sin espacios, puntos ni guiones.</li>
        <li>Elija <strong>«Todos los procesos»</strong>. La otra opción, la de actuaciones recientes, solo muestra procesos con movimiento en los últimos 30 días.</li>
        <li>Abra el resultado para ver los sujetos procesales, el despacho y las actuaciones con su fecha.</li>
    </ol>

    <div class="mk-note">
        <strong>El error más común:</strong> buscar con la opción de actuaciones recientes. Un proceso que lleva más de un mes quieto no aparece y parece que «no existe». Vuelva a buscar con «Todos los procesos».
    </div>

    <h2>Qué significa cada parte del radicado</h2>
    <p>Los 23 dígitos no son un consecutivo al azar: describen dónde y cuándo se radicó el proceso.</p>
    <div class="mk-table-scroll">
        <table>
            <thead>
                <tr><th scope="col">Dígitos</th><th scope="col">Qué indican</th></tr>
            </thead>
            <tbody>
                <tr><td>1 a 2</td><td>Departamento (código DANE)</td></tr>
                <tr><td>3 a 5</td><td>Municipio (código DANE)</td></tr>
                <tr><td>6 a 7</td><td>Corporación o tipo de despacho</td></tr>
                <tr><td>8 a 9</td><td>Especialidad</td></tr>
                <tr><td>10 a 12</td><td>Número del despacho</td></tr>
                <tr><td>13 a 16</td><td>Año de radicación</td></tr>
                <tr><td>17 a 21</td><td>Consecutivo del proceso en ese despacho y año</td></tr>
                <tr><td>22 a 23</td><td>Instancia o recurso (suele ser 00 en la radicación inicial)</td></tr>
            </tbody>
        </table>
    </div>
    <p>Por eso, si le dieron un radicado de menos de 23 dígitos, es probable que sea el número interno del despacho o que falten los dos últimos dígitos. Pruebe agregando <code>00</code> al final.</p>

    <h2>Si el proceso no aparece</h2>
    <ul>
        <li><strong>Revise los dígitos.</strong> Un solo número cambiado lleva a otro proceso o a ninguno.</li>
        <li><strong>Busque con «Todos los procesos».</strong> Es la causa más frecuente.</li>
        <li><strong>El despacho puede publicar en otro sistema.</strong> Algunos despachos registran en TYBA (Justicia XXI Web), los procesos laborales de los distritos que migraron se consultan en el SIUGJ, y los de la jurisdicción contencioso administrativa están en <a href="{{ route('marketing.guide', 'consultar-procesos-samai') }}">SAMAI</a>.</li>
        <li><strong>Proceso recién repartido.</strong> Puede tardar unos días en aparecer después del reparto.</li>
        <li><strong>Procesos con reserva.</strong> Algunos asuntos (por ejemplo, de familia o con menores) no muestran toda la información al público.</li>
    </ul>

    <h2>Lo que la consulta no reemplaza</h2>
    <p>La información de la consulta pública es informativa. La notificación de las providencias se surte por los medios del proceso (estados, notificación personal, mensajes de datos), así que los términos se cuentan desde esa notificación y no desde la fecha en que usted vio la actuación en la consulta. Si necesita contar un término, use la <a href="{{ route('marketing.calculator') }}">calculadora de términos</a>.</p>

    <h2>Cuando son muchos procesos</h2>
    <p>Consultar uno por uno sirve para un caso puntual. Con decenas de procesos, el riesgo es que una actuación pase desapercibida entre una revisión y otra. Para eso existe la <a href="{{ route('marketing.guide', 'vigilancia-judicial') }}">vigilancia judicial automática</a>: el sistema consulta todos sus radicados cada noche y le avisa solo de lo nuevo.</p>
@endsection

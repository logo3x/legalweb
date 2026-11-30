@extends('marketing.guide-layout')

@section('article')
    <p>Buena parte de las providencias se notifican por estado, y desde la Ley 2213 de 2022 los estados se publican de forma virtual. Nadie lo llama para avisarle: si el despacho publica un estado con un auto que le corre traslado, el término empieza a correr aunque usted no lo haya visto.</p>

    <h2>Qué es un estado electrónico</h2>
    <p>Es la lista que publica el despacho con las providencias que notifica ese día. El artículo 9 de la Ley 2213 dispone que las notificaciones por estado se fijan virtualmente, con inserción de la providencia, y que no es necesario imprimirlos ni firmarlos.</p>
    <p>Que el estado incluya la providencia es una ventaja práctica: puede leer el auto completo sin pedir el expediente.</p>

    <h2>Dónde se consultan</h2>
    <ul>
        <li><strong>Micrositio del despacho</strong> en la página de la Rama Judicial: cada juzgado y tribunal tiene una sección de estados electrónicos, organizada por año y mes.</li>
        <li><strong>SAMAI</strong>, para los despachos de la jurisdicción contencioso administrativa. Vea <a href="{{ route('marketing.guide', 'consultar-procesos-samai') }}">cómo consultar procesos en SAMAI</a>.</li>
        <li><strong>Consulta de Procesos Nacional Unificada</strong>: muestra las actuaciones registradas, pero es informativa y puede no coincidir exactamente con la fecha del estado. Ante la duda, prevalece el estado publicado por el despacho.</li>
    </ul>

    <h2>Cómo se cuentan los términos</h2>
    <p>La notificación por estado se surte con su publicación, y el término corre desde el día siguiente (artículo 118 del CGP). Por eso revisar los estados una vez por semana no basta: un traslado de tres días puede vencer antes de la siguiente revisión.</p>
    <p>Para calcular el vencimiento exacto use la <a href="{{ route('marketing.calculator') }}">calculadora de términos</a>, que descuenta festivos y vacancia.</p>

    <h2>El traslado por correo entre las partes</h2>
    <p>El parágrafo del artículo 9 de la Ley 2213 prevé que, cuando una parte acredite haber enviado un escrito del que deba correrse traslado a los demás sujetos procesales mediante la remisión de la copia por un canal digital, se prescinde del traslado por secretaría. Ese traslado se entiende realizado a los dos días hábiles siguientes al del envío del mensaje, y el término respectivo empieza a correr a partir del día siguiente.</p>
    <div class="mk-note mk-note--warn">
        Esto significa que un término puede empezar a correr por un correo que le envió la contraparte, sin que haya estado ni auto del despacho. Revise el correo que registró en el proceso con la misma disciplina que los estados.
    </div>

    <h2>Una rutina que funciona</h2>
    <ol>
        <li>Revise a diario los estados de los despachos donde tiene procesos, o use una herramienta que lo haga por usted.</li>
        <li>Revise a diario el correo electrónico que registró como canal digital en sus procesos.</li>
        <li>Cada vez que encuentre una providencia, anote el término en su agenda con la fecha de vencimiento ya calculada.</li>
        <li>Si el auto exige algo del cliente (documentos, pagos), pídaselo ese mismo día.</li>
    </ol>
    <p>LegalWeb revisa cada noche las actuaciones de sus procesos en la Rama Judicial y SAMAI y le avisa por correo cuando aparece algo nuevo. Así la revisión diaria no depende de que usted se acuerde de hacerla.</p>
@endsection

@extends('marketing.guide-layout')

@section('article')
    <p>Desde la Ley 2213 de 2022, la notificación personal puede hacerse enviando la providencia por correo electrónico u otro mensaje de datos. Es rápida y barata, pero tiene requisitos que, si se omiten, abren la puerta a una nulidad. Esta guía los resume.</p>

    <h2>1. A qué dirección se puede enviar</h2>
    <p>El artículo 8 de la Ley 2213 permite enviar la notificación a la dirección electrónica o al sitio que suministre el interesado en que se realice. Esa dirección debe ser la que <strong>utiliza la persona a notificar</strong>, no cualquier correo asociado a su nombre.</p>

    <h2>2. Lo que debe afirmar y aportar</h2>
    <p>Según el mismo artículo, quien pide la notificación debe:</p>
    <ul>
        <li><strong>Afirmar bajo la gravedad del juramento</strong>, que se entiende prestado con la petición, que la dirección electrónica corresponde a la que utiliza la persona a notificar.</li>
        <li><strong>Informar cómo la obtuvo</strong>: por ejemplo, el certificado de existencia y representación legal, un contrato, la página web de la empresa o correos cruzados con esa persona.</li>
        <li><strong>Allegar las evidencias</strong> correspondientes, en particular las comunicaciones remitidas a la persona por notificar.</li>
    </ul>
    <div class="mk-note">
        Para personas jurídicas, la dirección para notificaciones judiciales que aparece en el certificado de la Cámara de Comercio suele ser la evidencia más sólida.
    </div>

    <h2>3. Qué se envía</h2>
    <p>Con la notificación se envía la providencia que se notifica y, cuando se trata del auto admisorio o del mandamiento de pago, los anexos que deban entregarse para el traslado. No se necesita citación previa ni aviso físico.</p>

    <h2>4. Desde cuándo se entiende hecha</h2>
    <p>La notificación personal por mensaje de datos <strong>se entiende realizada una vez transcurridos dos días hábiles siguientes al envío</strong>, y los términos empiezan a correr a partir del día siguiente al de la notificación (artículo 8 de la Ley 2213).</p>
    <p>La Corte Constitucional, al estudiar el Decreto 806 de 2020 que antecedió a esta ley (sentencia C-420 de 2020), precisó que el término empieza a contarse cuando el iniciador recepcione acuse de recibo o se pueda constatar por otro medio el acceso del destinatario al mensaje. Por eso conviene usar un servicio de correo certificado o pedir confirmación de lectura.</p>
    <p>Para contar el término exacto con festivos y vacancia, use la <a href="{{ route('marketing.calculator', ['modo' => 'mensaje_datos']) }}">calculadora de términos</a> con la opción «Personal por mensaje de datos».</p>

    <h2>5. Si la persona dice que no recibió el correo</h2>
    <p>El mismo artículo prevé que, cuando exista discrepancia sobre la forma en que se practicó la notificación, la parte que se considere afectada puede solicitar la declaratoria de nulidad conforme al Código General del Proceso, y que debe manifestar bajo juramento que no se enteró de la providencia.</p>

    <h2>Errores frecuentes</h2>
    <ul>
        <li>Enviar a un correo que la persona no usa (por ejemplo, uno antiguo encontrado en internet) sin evidencia de que lo utiliza.</li>
        <li>No guardar la constancia de envío y de entrega o lectura.</li>
        <li>Contar el término desde el día del envío y no desde los dos días hábiles siguientes.</li>
        <li>Olvidar los anexos cuando se notifica el auto admisorio.</li>
    </ul>

    <h2>Lista de control antes de enviar</h2>
    <ol>
        <li>¿Tengo evidencia de que la persona usa esa dirección?</li>
        <li>¿El memorial indica cómo obtuve la dirección y aporta las evidencias?</li>
        <li>¿Adjunté la providencia y los anexos?</li>
        <li>¿Uso un medio que deje constancia de entrega o lectura?</li>
        <li>¿Anoté la fecha de envío para contar los dos días hábiles?</li>
    </ol>
    <p>Esta guía es informativa y no reemplaza la revisión de la norma y de la jurisprudencia aplicable a cada caso.</p>
@endsection

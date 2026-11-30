@extends('marketing.guide-layout')

@section('article')
    <p>Durante años, buscar los procesos de una persona por su número de cédula fue el atajo de muchos abogados para encontrar demandas en contra de un cliente o revisar a una contraparte. En la consulta pública de la Rama Judicial ese atajo ya no está disponible. Estas son las alternativas que sí funcionan.</p>

    <h2>Qué cambió</h2>
    <p>En la <strong>Consulta de Procesos Nacional Unificada</strong>, la búsqueda por número de identificación dejó de estar disponible para el público. En nuestras pruebas de noviembre de 2026, la consulta por documento ya no devuelve resultados sin autenticación, mientras que la búsqueda por <strong>número de radicación</strong> y por <strong>nombre o razón social</strong> siguen funcionando.</p>

    <div class="mk-note">
        La Rama no ha publicado un cronograma para restablecer esta búsqueda. Si vuelve a estar disponible, actualizaremos esta guía.
    </div>

    <h2>Alternativa 1: buscar por nombre o razón social</h2>
    <p>Es la opción más cercana a la búsqueda por cédula, con dos cuidados:</p>
    <ul>
        <li><strong>Escriba el nombre completo</strong>, con los dos apellidos. Con nombres muy comunes la consulta devuelve demasiados resultados y puede fallar; agregar el segundo apellido suele resolverlo.</li>
        <li><strong>Busque con «Todos los procesos»</strong>, no solo los que tienen actuaciones recientes.</li>
        <li><strong>Cuidado con los homónimos.</strong> Abra cada resultado y confirme que la persona aparece como parte con los datos que usted conoce: ciudad, contraparte, tipo de proceso.</li>
        <li>Para empresas, pruebe la razón social completa y también la sigla o el nombre comercial.</li>
    </ul>

    <h2>Alternativa 2: conseguir el radicado</h2>
    <p>Con el radicado de 23 dígitos la búsqueda es exacta. Su cliente suele tenerlo sin saberlo:</p>
    <ul>
        <li>En la notificación o citación que recibió, física o por correo electrónico.</li>
        <li>En el auto admisorio o el mandamiento de pago.</li>
        <li>En los correos enviados por el despacho, que normalmente citan el radicado en el asunto.</li>
        <li>En el acta de reparto, si el proceso lo inició su cliente.</li>
    </ul>
    <p>Con el número en la mano, siga la guía <a href="{{ route('marketing.guide', 'consultar-proceso-por-radicado') }}">cómo consultar un proceso por radicado</a>.</p>

    <h2>Alternativa 3: SAMAI para lo contencioso administrativo</h2>
    <p>Los procesos ante el Consejo de Estado, los tribunales y los juzgados administrativos se consultan en SAMAI, que permite buscar por parte. Vea <a href="{{ route('marketing.guide', 'consultar-procesos-samai') }}">cómo consultar procesos en SAMAI</a>.</p>

    <h2>Alternativa 4: vigilar a sus clientes de forma automática</h2>
    <p>Si lo que necesita es enterarse cuando a uno de sus clientes le inician un proceso nuevo, la búsqueda manual por nombre tiene que repetirse cada cierto tiempo. En LegalWeb, la <strong>vigilancia de clientes</strong> hace esa búsqueda por usted: consulta la Rama por el nombre de cada cliente, revisa que aparezca como parte y le envía un correo cuando encuentra un proceso que usted aún no tiene registrado, con un aviso para descartar homónimos.</p>
@endsection

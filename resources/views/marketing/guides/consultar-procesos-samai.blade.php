@extends('marketing.guide-layout')

@section('article')
    <p>Los procesos de la jurisdicción de lo contencioso administrativo (nulidad, nulidad y restablecimiento del derecho, reparación directa, controversias contractuales, entre otros) se gestionan en <strong>SAMAI</strong>, el sistema de gestión judicial del Consejo de Estado. Muchos de estos procesos no se encuentran en la consulta unificada de la Rama, así que conviene saber buscarlos aquí.</p>

    <h2>Qué despachos están en SAMAI</h2>
    <p>SAMAI reúne los procesos del Consejo de Estado, de los tribunales administrativos y de la mayoría de juzgados administrativos del país. Si el proceso es de esta jurisdicción y no aparece en la Consulta de Procesos Nacional Unificada, búsquelo en SAMAI.</p>

    <h2>Cómo buscar un proceso</h2>
    <ol>
        <li>Entre a <code>samai.consejodeestado.gov.co</code> y abra la consulta de procesos.</li>
        <li>Elija el tipo de búsqueda:
            <ul>
                <li><strong>Por radicado:</strong> el número de 23 dígitos, igual que en la Rama. Es la búsqueda exacta.</li>
                <li><strong>Por parte:</strong> el nombre de la persona o entidad. Útil cuando no tiene el radicado, por ejemplo para encontrar demandas contra una entidad pública.</li>
            </ul>
        </li>
        <li>Seleccione la corporación o el despacho si la búsqueda arroja demasiados resultados.</li>
        <li>Abra el proceso para ver las actuaciones, las partes y, en muchos casos, las providencias.</li>
    </ol>

    <div class="mk-note">
        Al abrir el detalle de un proceso, SAMAI puede pedir la verificación «No soy un robot». Es normal: complete la verificación y continúe.
    </div>

    <h2>Diferencias con la consulta de la Rama</h2>
    <ul>
        <li>SAMAI <strong>sí permite buscar por parte</strong>, mientras que la consulta de la Rama ya <a href="{{ route('marketing.guide', 'rama-judicial-no-busca-por-cedula') }}">no busca por cédula</a>.</li>
        <li>En SAMAI suelen estar disponibles las providencias para consulta, lo que ayuda a revisar el contenido de un auto sin ir al despacho.</li>
        <li>Los estados electrónicos y la radicación de memoriales siguen las reglas de cada despacho: revise los canales que indique.</li>
    </ul>

    <h2>Los términos se cuentan igual</h2>
    <p>Aunque el proceso se rige por el CPACA, los términos de días se cuentan en días hábiles y no corren en vacancia judicial ni cuando el despacho está cerrado. Para un conteo rápido use la <a href="{{ route('marketing.calculator') }}">calculadora de términos</a>, y revise las reglas especiales del CPACA para cada actuación, como la notificación electrónica de su artículo 199.</p>

    <h2>Si lleva procesos en la Rama y en SAMAI</h2>
    <p>Revisar dos plataformas por separado duplica el trabajo. En LegalWeb tiene sus procesos de la Rama Judicial y de SAMAI en un solo lugar. De la Rama le avisa por correo de cada actuación nueva; de SAMAI revisa los datos generales (ponente, despacho, si se archiva) y le deja el enlace directo para ver sus actuaciones.</p>
@endsection

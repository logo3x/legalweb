@extends('marketing.guide-layout')

@section('article')
    <p>La pregunta que más recibe un abogado litigante no es jurídica: es «¿cómo va lo mío?». Cada llamada interrumpe el trabajo, y cada silencio largo hace que el cliente sienta que su caso está abandonado, aunque el proceso simplemente esté esperando al despacho. Esta guía propone una forma ordenada de mantenerlo informado.</p>

    <h2>1. Qué contarle</h2>
    <p>Al cliente no le sirve la lista de actuaciones tal como aparece en la consulta de la Rama. Le sirve saber cuatro cosas:</p>
    <ol>
        <li><strong>En qué etapa va el proceso</strong>, por ejemplo: «se admitió la demanda y estamos esperando que notifiquen al demandado».</li>
        <li><strong>Qué pasó desde la última vez</strong>, en una frase.</li>
        <li><strong>Qué sigue y más o menos cuándo</strong>, sin prometer fechas que dependen del despacho.</li>
        <li><strong>Qué necesita de él</strong>: documentos, pagos, asistir a una audiencia.</li>
    </ol>

    <h2>2. Cómo traducir las actuaciones</h2>
    <div class="mk-table-scroll">
        <table>
            <thead><tr><th scope="col">Lo que dice la consulta</th><th scope="col">Lo que entiende el cliente</th></tr></thead>
            <tbody>
                <tr><td>Auto admite demanda</td><td>El juez aceptó la demanda y el proceso arrancó formalmente.</td></tr>
                <tr><td>Al despacho</td><td>El expediente está en manos del juez para que decida algo. Es normal que tome tiempo.</td></tr>
                <tr><td>Fijación en lista / traslado</td><td>La otra parte (o nosotros) tiene unos días para pronunciarse sobre un escrito.</td></tr>
                <tr><td>Auto fija fecha de audiencia</td><td>Ya hay fecha para la audiencia; le confirmaré si debe asistir.</td></tr>
                <tr><td>Sentencia</td><td>El juez decidió el caso en esta instancia. Le explicaré el resultado y los pasos siguientes.</td></tr>
            </tbody>
        </table>
    </div>

    <h2>3. Cada cuánto</h2>
    <ul>
        <li><strong>Cuando pase algo importante</strong>: admisión, audiencia, sentencia, una solicitud que requiera al cliente.</li>
        <li><strong>Un resumen mensual</strong> aunque no haya novedades. «No hay novedades porque el expediente está al despacho desde el 3 de marzo» tranquiliza más que el silencio.</li>
        <li><strong>Por escrito.</strong> Lo que se dice por teléfono se olvida; lo escrito queda como constancia para usted y para el cliente.</li>
    </ul>

    <h2>4. Cómo pedirle documentos sin perseguirlo</h2>
    <ul>
        <li>Pida todo en un solo mensaje, con una lista numerada y la fecha en que lo necesita.</li>
        <li>Explique para qué sirve cada documento: el cliente colabora más cuando entiende.</li>
        <li>Ofrézcale una forma fácil de enviarlo, como un enlace de Google Drive o OneDrive, en vez de pedirle que vaya a la oficina.</li>
        <li>Lleve el control de lo pendiente y lo recibido, para no pedir dos veces lo mismo.</li>
    </ul>

    <h2>5. Cuide la información</h2>
    <p>Los datos del proceso son información del cliente protegida por el secreto profesional y por la Ley 1581 de 2012. Evite enviar documentos del caso por grupos de WhatsApp o correos con copia a terceros, y prefiera canales donde solo el cliente pueda ver su información.</p>

    <h2>Cómo lo hace LegalWeb</h2>
    <p>En LegalWeb cada cliente puede tener un <strong>portal propio</strong>, con un enlace privado, donde ve en lenguaje claro la etapa actual de su proceso, la última novedad, lo que se necesita de él y los documentos que debe aportar. Puede enviar el enlace de sus documentos desde ahí, y usted recibe el aviso. Además, LegalWeb puede generar el informe mensual del caso en PDF.</p>
@endsection

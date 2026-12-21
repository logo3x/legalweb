@extends('layouts.portal')

@section('title', 'Politica de Privacidad')

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 prose prose-gray max-w-none">
        <h1>Politica de Privacidad y Tratamiento de Datos Personales</h1>
        <p class="text-sm text-gray-500">Publicada el 21 de diciembre de 2026 | Vigente desde el 12 de enero de 2027</p>
        <p class="text-sm text-gray-500">Hasta el 11 de enero de 2027 rige la version del 30 de noviembre de 2026. Cambios: identificacion del responsable (seccion 1); contactos profesionales (2.6); correos sobre LegalWeb a los usuarios (seccion 3); datos de menores (2.3); pagos, inicio de sesion con Google, copias de seguridad y herramienta de automatizacion (seccion 9); medidas de seguridad descritas con mas precision (seccion 7); cookies con consentimiento (seccion 11) y datos de la SIC (seccion 13).</p>

        <p>En cumplimiento de la <strong>Ley Estatutaria 1581 de 2012</strong> "Por la cual se dictan disposiciones generales para la proteccion de datos personales", el <strong>Decreto 1377 de 2013</strong> (compilado en el Decreto 1074 de 2015) y demas normatividad concordante, LegalWeb establece la siguiente politica de tratamiento de datos personales.</p>

        <h2>1. Responsable del Tratamiento</h2>
        @php $legal = config('services.legal'); @endphp
        <table class="text-sm">
            <tr><td class="font-semibold pr-4">Responsable</td><td>{{ filled($legal['owner_name']) ? $legal['owner_name'].' (persona natural), quien presta el servicio LegalWeb' : 'LegalWeb' }}</td></tr>
            @if(filled($legal['owner_id']))
                <tr><td class="font-semibold pr-4">Identificacion</td><td>{{ $legal['owner_id'] }}</td></tr>
            @endif
            <tr><td class="font-semibold pr-4">Domicilio</td><td>{{ trim(implode(', ', array_filter([$legal['address'], $legal['city']]))) }}</td></tr>
            <tr><td class="font-semibold pr-4">Correo electronico</td><td>{{ $legal['email'] }}</td></tr>
            @if(filled($legal['phone']))
                <tr><td class="font-semibold pr-4">Telefono</td><td>{{ $legal['phone'] }}</td></tr>
            @endif
        </table>
        <p>Frente a los datos que cada abogado registra sobre sus clientes, el Responsable es el abogado o la firma, y LegalWeb actua como Encargado del Tratamiento.</p>

        <h2>2. Datos Personales Recopilados</h2>
        <p>La Plataforma recopila y trata las siguientes categorias de datos:</p>

        <h3>2.1. Datos de Abogados/Usuarios</h3>
        <ul>
            <li>Nombre completo y datos de identificacion</li>
            <li>Correo electronico y telefono de contacto</li>
            <li>Informacion de la firma o despacho juridico</li>
            <li>Datos de acceso: el inicio de sesion se hace con la cuenta de Google del usuario; LegalWeb no conoce ni guarda su contrasena de Google</li>
            <li>Datos de pago: plan contratado, valores y fechas; si el usuario activa el pago automatico, solo la marca y los ultimos cuatro digitos de la tarjeta (los datos completos los recibe y guarda Wompi)</li>
        </ul>

        <h3>2.2. Datos de Clientes</h3>
        <ul>
            <li>Nombre completo</li>
            <li>Tipo y numero de documento de identidad</li>
            <li>Correo electronico y telefono de contacto</li>
            <li>Direccion y ciudad</li>
        </ul>

        <h3>2.3. Datos Sensibles</h3>
        <p>Dada la naturaleza de los servicios juridicos, la Plataforma puede almacenar informacion relacionada con:</p>
        <ul>
            <li>Procesos judiciales y administrativos</li>
            <li>Informacion sobre controversias legales</li>
            <li>Documentos judiciales y probatorios</li>
            <li>Datos de ninos, ninas y adolescentes que hagan parte de procesos de familia u otros procesos, registrados por el abogado</li>
        </ul>
        <p>Los datos de menores de edad se tratan solo para la gestion del proceso en el que intervienen, respetando su interes superior y sus derechos fundamentales (art. 7 de la Ley 1581 de 2012), y no se usan para ninguna otra finalidad.</p>
        <p>Estos datos se consideran <strong>datos sensibles</strong> conforme al Art. 5 de la Ley 1581 de 2012 y reciben un nivel de proteccion reforzado. Su tratamiento requiere <strong>autorizacion expresa</strong> del titular.</p>

        <h3>2.4. Datos de Navegacion</h3>
        <ul>
            <li>Direccion IP</li>
            <li>Fecha y hora de acceso</li>
            <li>Navegador y sistema operativo (User Agent)</li>
            <li>Cookies de sesion estrictamente necesarias</li>
        </ul>

        <h3>2.5. Contactos de las herramientas publicas</h3>
        <p>Quien usa una herramienta gratuita del sitio (por ejemplo, la calculadora de terminos) y pide recibir el resultado por correo entrega su <strong>nombre (opcional) y correo electronico</strong>, junto con la fecha de su autorizacion y la direccion IP desde la que la otorgo.</p>

        <h3>2.6. Contactos profesionales</h3>
        <p>LegalWeb puede contactar a abogados y firmas de abogados para presentarles el servicio, usando unicamente datos de contacto profesional que ellos mismos publican (por ejemplo, en su pagina web o en directorios profesionales): nombre, firma, ciudad, correo y telefono profesionales y la fuente donde se encontraron. Estos datos se usan solo para enviar una presentacion del servicio. Cada mensaje identifica a LegalWeb, explica de donde se obtuvo el dato y permite pedir no volver a ser contactado; quien lo pida no recibe mas mensajes y sus datos se suprimen o se conservan solo para respetar esa solicitud.</p>

        <h2>3. Finalidades del Tratamiento</h2>
        <p>Los datos personales seran utilizados para:</p>
        <ul>
            <li>Prestacion del servicio de gestion de casos juridicos</li>
            <li>Permitir el acceso del cliente al portal de seguimiento de su caso</li>
            <li>Envio de notificaciones relacionadas con el avance del caso, por correo electronico y, si el abogado lo activa, por WhatsApp</li>
            <li>Consulta de sistemas publicos de informacion judicial (Rama Judicial y SAMAI del Consejo de Estado) para importar y actualizar procesos</li>
            <li>Vigilancia de procesos judiciales nuevos del cliente por su numero de documento, unicamente cuando el abogado la activa para ese cliente</li>
            <li>Generacion de reportes y estadisticas de uso (datos anonimizados)</li>
            <li>Cumplimiento de obligaciones legales y requerimientos judiciales</li>
            <li>Garantizar la seguridad y trazabilidad del sistema</li>
            <li>Atencion de consultas, quejas y reclamos</li>
            <li>Para los usuarios de la Plataforma: enviar por correo informacion sobre su cuenta, guias de uso, novedades del servicio y ofertas de LegalWeb. Cada correo incluye un enlace para darse de baja de los correos que no son de servicio; los avisos necesarios para la operacion de la cuenta (seguridad, pagos, vencimientos y cambios de terminos) se siguen enviando mientras la cuenta este activa</li>
            <li>Para los contactos profesionales (seccion 2.6): presentar el servicio, hasta que el titular pida no ser contactado</li>
            <li>Para los contactos de las herramientas publicas: enviar el resultado solicitado y contenido informativo sobre gestion de procesos judiciales y sobre LegalWeb, hasta que el titular se de de baja</li>
        </ul>

        <h2>4. Autorizacion y Consentimiento</h2>
        <p>Conforme al Art. 9 de la Ley 1581 de 2012:</p>
        <ul>
            <li>El <strong>abogado</strong> otorga su autorizacion al registrarse en la Plataforma y aceptar los Terminos y Condiciones.</li>
            <li>El <strong>cliente</strong> otorga su autorizacion al aceptar los terminos del Portal del Cliente al acceder por primera vez.</li>
            <li>El <strong>contacto de una herramienta publica</strong> otorga su autorizacion marcando la casilla correspondiente antes de enviar su correo. Cada correo incluye un enlace para darse de baja en cualquier momento.</li>
            <li>Para datos sensibles, se requiere autorizacion <strong>expresa y previa</strong> del titular, la cual se obtiene a traves del abogado responsable del caso.</li>
        </ul>
        <p>El abogado que registra datos de sus clientes declara haber obtenido previamente la autorizacion de estos para el tratamiento de sus datos personales conforme a la ley.</p>

        <h2>5. Derechos de los Titulares (Art. 8, Ley 1581 de 2012)</h2>
        <p>Los titulares de datos personales tienen derecho a:</p>
        <ul>
            <li><strong>Conocer, actualizar y rectificar</strong> sus datos personales.</li>
            <li><strong>Solicitar prueba</strong> de la autorizacion otorgada.</li>
            <li>Ser informado sobre el <strong>uso</strong> que se ha dado a sus datos.</li>
            <li>Presentar <strong>quejas</strong> ante la Superintendencia de Industria y Comercio (SIC) por infracciones a la ley.</li>
            <li><strong>Revocar</strong> la autorizacion y/o solicitar la <strong>supresion</strong> de sus datos, cuando no exista obligacion legal o contractual que lo impida.</li>
            <li>Acceder de forma <strong>gratuita</strong> a sus datos personales.</li>
        </ul>

        <h2>6. Procedimiento para Ejercer sus Derechos</h2>
        <p>Los titulares pueden ejercer sus derechos mediante comunicacion escrita dirigida a <strong>{{ $legal['email'] }}</strong> indicando:</p>
        <ul>
            <li>Nombre completo y documento de identidad del titular</li>
            <li>Descripcion de los hechos y solicitud concreta</li>
            <li>Direccion de correspondencia y datos de contacto</li>
            <li>Documentos que soporten la solicitud (si aplica)</li>
        </ul>
        <p>Plazos de respuesta conforme al Art. 14 de la Ley 1581 de 2012:</p>
        <ul>
            <li><strong>Consultas:</strong> maximo diez (10) dias habiles desde la recepcion.</li>
            <li><strong>Reclamos:</strong> maximo quince (15) dias habiles desde la recepcion.</li>
        </ul>

        <h2>7. Medidas de Seguridad</h2>
        <p>LegalWeb implementa medidas tecnicas, humanas y administrativas para proteger los datos personales, incluyendo:</p>
        <ul>
            <li><strong>Cifrado</strong> de los datos en transito (HTTPS/TLS)</li>
            <li><strong>Inicio de sesion con Google</strong>, que permite al usuario usar la verificacion en dos pasos de su cuenta de Google</li>
            <li><strong>Control de acceso</strong> por roles: cada usuario ve solo la informacion de su firma y los casos que se le comparten</li>
            <li><strong>Copias de seguridad</strong> diarias en archivo comprimido protegido con contrasena</li>
            <li><strong>Registro</strong> de los accesos al Portal del Cliente (fecha, hora, IP y dispositivo)</li>
            <li><strong>Enlaces del portal</strong> con codigos aleatorios dificiles de adivinar, que el abogado puede desactivar en cualquier momento</li>
            <li>Ocultamiento de los datos personales antes de enviar informacion a los proveedores de inteligencia artificial (seccion 9)</li>
        </ul>

        <h2>8. Secreto Profesional</h2>
        <p>La Plataforma reconoce y protege el <strong>secreto profesional abogado-cliente</strong> consagrado en:</p>
        <ul>
            <li>Art. 74 de la Constitucion Politica de Colombia</li>
            <li>Art. 28 de la Ley 1123 de 2007 (Codigo Disciplinario del Abogado)</li>
            <li>Art. 385 del Codigo General del Proceso (deber de confidencialidad)</li>
        </ul>
        <p>La informacion de los casos juridicos almacenada en la Plataforma se considera protegida por el secreto profesional. LegalWeb no accedera al contenido de los casos salvo para fines tecnicos estrictamente necesarios (soporte, mantenimiento) y con las debidas garantias de confidencialidad.</p>

        <h2>9. Transferencia y Transmision de Datos</h2>
        <p>LegalWeb podra realizar:</p>
        <ul>
            <li><strong>Proveedores tecnologicos:</strong> el proveedor de alojamiento web (hosting) donde funciona la Plataforma y el servicio de envio de correo electronico, que actuan como Encargados del Tratamiento conforme al Art. 25 del Decreto 1377 de 2013.</li>
            <li><strong>Inicio de sesion y copias de seguridad:</strong> Google LLC (Estados Unidos) recibe el inicio de sesion del usuario y aloja en una cuenta de correo de LegalWeb las copias de seguridad diarias, protegidas con contrasena.</li>
            <li><strong>Pagos:</strong> Wompi (Bancolombia S.A., Colombia) procesa los pagos y, si el usuario lo activa, guarda la tarjeta para el pago automatico. LegalWeb no recibe ni guarda los datos completos de la tarjeta.</li>
            <li><strong>Proveedores de inteligencia artificial:</strong> cuando el abogado usa voluntariamente el Asistente IA, la informacion del caso necesaria para la tarea se transmite a Google LLC (Gemini), a NVIDIA Corporation (NVIDIA API Catalog) y/o a OpenRouter, Inc. y a los proveedores de modelos que esta enruta, ubicados principalmente en Estados Unidos, quienes actuan como Encargados del Tratamiento. Antes de enviar la informacion, LegalWeb reemplaza los datos personales (nombre, documento, telefono, correo y direccion del cliente, nombres de las partes y datos del abogado) por marcadores como [CLIENTE] y los vuelve a poner en la respuesta dentro de LegalWeb, de modo que el proveedor de IA no recibe esos datos. Los datos publicos del proceso (radicado, despacho y funcionario judicial) si se envian. Se usan primero los proveedores que no utilizan la informacion para entrenar modelos; algunos servicios gratuitos de respaldo pueden usar el contenido que reciben para mejorar sus productos, por lo que solo reciben el texto con los datos personales ocultos.</li>
            <li><strong>Mensajeria por WhatsApp:</strong> cuando el abogado activa las notificaciones por WhatsApp, su numero de celular, su nombre y el contenido minimo del aviso (numero o titulo del caso, fecha del vencimiento, nombre del cliente cuando el aviso lo requiere) se transmiten a Twilio Inc. y a WhatsApp (Meta Platforms, Inc.), ubicados en Estados Unidos, quienes actuan como Encargados del Tratamiento para entregar el mensaje.</li>
            <li><strong>Automatizaciones del servicio:</strong> LegalWeb puede enviar eventos de uso de la Plataforma (registro de firmas, pagos, estado del plan, creacion o novedades de casos) a una herramienta de automatizacion (n8n) instalada en un servidor privado que LegalWeb administra, para comunicaciones de servicio, soporte y los correos de la seccion 3. Estos eventos incluyen datos de contacto del abogado y de la firma e identificadores de los casos, pero no datos de identificacion ni de contacto de los clientes finales. Esa herramienta tambien gestiona los contactos de las herramientas publicas y los contactos profesionales (seccion 2.6).</li>
            <li><strong>Consulta en fuentes publicas:</strong> para importar, sincronizar y vigilar procesos, la Plataforma consulta los sistemas publicos de la Rama Judicial y del Consejo de Estado (SAMAI) usando el numero de radicado, el nombre de la parte o, si el abogado activa la vigilancia, el numero de documento del cliente. Estas entidades son responsables de la informacion que publican.</li>
            <li><strong>Transmision internacional:</strong> los proveedores ubicados en Estados Unidos (Google, NVIDIA, OpenRouter, Twilio y Meta) reciben los datos como Encargados del Tratamiento, para las finalidades de esta politica y conforme a sus propias politicas de privacidad. Al aceptar esta politica, el titular autoriza esa transmision. LegalWeb no vende ni cede datos personales a terceros.</li>
        </ul>

        <h2>10. Conservacion de Datos</h2>
        <ul>
            <li>Los datos de abogados se conservan mientras la cuenta este activa y hasta <strong>un (1) ano</strong> despues de su cancelacion.</li>
            <li>Los datos de casos y clientes se conservan durante la vigencia de la relacion profesional y por un periodo adicional de <strong>cinco (5) anos</strong> para cumplir con obligaciones legales de conservacion documental.</li>
            <li>Los datos de navegacion y logs de acceso se conservan por <strong>seis (6) meses</strong>.</li>
            <li>Los datos de los contactos de las herramientas publicas se conservan mientras la autorizacion este vigente. Al darse de baja se dejan de enviar correos, y el titular puede pedir la supresion escribiendo a {{ $legal['email'] }}.</li>
            <li>Los datos de los contactos profesionales se conservan mientras sean utiles para presentar el servicio y como maximo dos (2) anos; si el titular pide no ser contactado, solo se conserva su correo para respetar esa solicitud.</li>
            <li>Transcurridos estos plazos, los datos seran eliminados de forma segura o anonimizados.</li>
        </ul>

        <h2>11. Cookies</h2>
        <p>La Plataforma utiliza <strong>cookies de sesion estrictamente necesarias</strong> para el funcionamiento del servicio, una cookie que guarda durante 60 dias el <strong>codigo de invitacion</strong> cuando alguien llega con el enlace de un colega (solo el codigo, sin datos personales), y, <strong>solo si el visitante lo acepta</strong> en el aviso de cookies, <strong>Google Analytics</strong> (Google LLC) para medir de forma agregada las visitas y el uso del sitio y del panel, y el <strong>Pixel de Meta</strong> (Meta Platforms, Inc.) para medir los anuncios en Instagram y Facebook. Si el visitante las rechaza, no se cargan. En el panel, Analytics solo recibe la ruta de la pagina con los numeros de registro ocultos y un titulo generico: nunca nombres de clientes ni contenido de los casos. Usted puede cambiar su decision con el enlace «Cookies» del pie de pagina, y bloquear o borrar las cookies desde la configuracion de su navegador.</p>

        <h2>12. Vigencia</h2>
        <p>Esta politica entra en vigencia a partir de su publicacion y permanecera vigente mientras LegalWeb trate datos personales. Cualquier modificacion sera comunicada a los titulares con al menos <strong>quince (15) dias</strong> de anticipacion.</p>

        <h2>13. Autoridad de Control</h2>
        <p>La <strong>Superintendencia de Industria y Comercio (SIC)</strong> es la autoridad encargada de vigilar el cumplimiento de la normatividad de proteccion de datos personales en Colombia.</p>
        <table class="text-sm">
            <tr><td class="font-semibold pr-4">Direccion</td><td>Carrera 7 No. 31A-36, Bogota D.C.</td></tr>
            <tr><td class="font-semibold pr-4">Correo</td><td>contactenos@sic.gov.co</td></tr>
            <tr><td class="font-semibold pr-4">Linea gratuita</td><td>01 8000 910165</td></tr>
            <tr><td class="font-semibold pr-4">Sitio web</td><td>www.sic.gov.co</td></tr>
        </table>
    </div>
@endsection

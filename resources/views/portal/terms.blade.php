@extends('layouts.portal')

@section('title', 'Terminos y Condiciones')

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 prose prose-gray max-w-none">
        <h1>Terminos y Condiciones de Uso</h1>
        <p class="text-sm text-gray-500">Version 3.5 | Publicada el 21 de diciembre de 2026 | Vigente desde el 12 de enero de 2027 | Los cambios de la seccion 14 sobre procesos vigilados aplican desde el 1 de febrero de 2027</p>
        <p class="text-sm text-gray-500">Hasta el 11 de enero de 2027 rige la version 3.4. Cambios de la version 3.5: identificacion del proveedor (seccion 20), precio final y derecho de retracto (seccion 14), como cancelar el plan y eliminar la cuenta (seccion 15) y contacto con horarios (seccion 20).</p>

        <h2>1. Objeto y Naturaleza del Servicio</h2>
        <p>LegalWeb (en adelante "la Plataforma") es una herramienta tecnologica de gestion juridica de tipo Software como Servicio (SaaS) que permite a abogados y firmas de abogados administrar casos, documentos, actuaciones, flujos procesales y comunicaciones con sus clientes.</p>
        <p><strong>DECLARACION IMPORTANTE:</strong> La Plataforma actua UNICAMENTE como un medio tecnologico de organizacion y seguimiento. NO presta servicios juridicos, NO emite conceptos legales, NO sustituye el criterio profesional del abogado y NO garantiza resultados de ningun proceso legal. Los contenidos generados por inteligencia artificial son borradores orientativos que DEBEN ser revisados, verificados y ajustados por un profesional del derecho antes de cualquier uso.</p>

        <h2>2. Definiciones</h2>
        <ul>
            <li><strong>Plataforma:</strong> El software LegalWeb, incluyendo todas sus funcionalidades, interfaces, APIs y servicios asociados.</li>
            <li><strong>Abogado/Usuario:</strong> Profesional del derecho debidamente registrado que utiliza la Plataforma.</li>
            <li><strong>Firma:</strong> La organizacion juridica (persona natural o juridica) registrada en la Plataforma.</li>
            <li><strong>Administrador:</strong> El usuario que creo la cuenta de la Firma y tiene control total sobre la misma.</li>
            <li><strong>Colaborador:</strong> Usuario invitado por el Administrador con permisos limitados sobre casos especificos.</li>
            <li><strong>Cliente:</strong> Persona que accede al Portal del Cliente mediante enlace compartido por su abogado.</li>
            <li><strong>Portal del Cliente:</strong> Interfaz de solo lectura para consulta del estado del proceso.</li>
            <li><strong>Asistente IA:</strong> Funcionalidad que utiliza modelos de inteligencia artificial para generar resumenes, sugerencias y borradores de documentos.</li>
            <li><strong>Datos Personales:</strong> Cualquier informacion vinculada a una persona natural identificada o identificable (Ley 1581 de 2012).</li>
            <li><strong>Datos Sensibles:</strong> Informacion relacionada con procesos judiciales, sanciones penales, datos de menores y cualquier dato que pueda generar discriminacion (Art. 5, Ley 1581 de 2012).</li>
        </ul>

        <h2>3. Aceptacion de los Terminos</h2>
        <p>Al registrarse en la Plataforma, el Usuario declara:</p>
        <ul>
            <li>Que ha leido, entendido y acepta integramente estos Terminos y Condiciones.</li>
            <li>Que tiene capacidad legal para contratar y obligarse conforme a la legislacion colombiana.</li>
            <li>Que si actua en representacion de una firma o persona juridica, cuenta con la autorizacion suficiente para vincularla.</li>
            <li>Que la aceptacion de estos terminos constituye un acuerdo vinculante entre el Usuario y LegalWeb.</li>
        </ul>

        <h2>4. Condiciones de Uso para Abogados</h2>
        <p>El abogado que utiliza la Plataforma declara y garantiza que:</p>
        <ul>
            <li>Cuenta con <strong>tarjeta profesional vigente</strong> expedida por el Consejo Superior de la Judicatura de Colombia.</li>
            <li>La informacion que registra corresponde a casos reales bajo su responsabilidad profesional.</li>
            <li>Ha obtenido la <strong>autorizacion expresa e informada</strong> de sus clientes para el tratamiento de datos personales conforme a la Ley 1581 de 2012 ANTES de registrarlos en la Plataforma.</li>
            <li>Es el <strong>unico responsable</strong> de la veracidad, oportunidad, actualizacion y legalidad de la informacion registrada.</li>
            <li>Mantendra la <strong>confidencialidad</strong> de sus credenciales de acceso y notificara inmediatamente cualquier uso no autorizado.</li>
            <li>No utilizara la Plataforma para fines ilicitos, fraudulentos o contrarios a la etica profesional (Ley 1123 de 2007).</li>
            <li>Es responsable de la <strong>gestion de permisos</strong> de los Colaboradores que invite, incluyendo los casos compartidos y los niveles de acceso otorgados.</li>
            <li>Entiende que los <strong>flujos de proceso</strong> y plazos son orientativos y NO sustituyen su obligacion de verificar y controlar los terminos procesales vigentes.</li>
            <li>Los <strong>recordatorios y alertas</strong> de la Plataforma son ayudas complementarias y NO eximen al abogado de su deber profesional de control de terminos.</li>
        </ul>

        <h2 id="ia">5. Uso del Asistente de Inteligencia Artificial</h2>
        <p>La Plataforma incluye funcionalidades de IA para generacion de resumenes, sugerencias y borradores de documentos. El Usuario reconoce y acepta que:</p>
        <ul>
            <li>Los contenidos generados por IA son <strong>borradores orientativos</strong> que requieren revision profesional obligatoria.</li>
            <li>La IA puede generar informacion <strong>imprecisa, incompleta o desactualizada</strong>. Es responsabilidad exclusiva del abogado verificar toda ley, articulo, jurisprudencia o dato legal citado.</li>
            <li>LegalWeb <strong>NO garantiza</strong> la exactitud, vigencia ni aplicabilidad de los contenidos generados por IA.</li>
            <li>El uso de contenidos generados por IA <strong>sin la debida revision profesional</strong> es responsabilidad exclusiva del abogado.</li>
            <li>El uso del Asistente IA es <strong>opcional</strong>. Solo se envia informacion a un proveedor de IA cuando el Usuario solicita expresamente un resumen, una sugerencia o un borrador.</li>
            <li>Se envia unicamente la informacion del caso necesaria para la tarea solicitada. Antes de enviar la informacion, LegalWeb reemplaza los datos personales (nombre, documento, telefono, correo y direccion del cliente, nombres de las partes y datos del abogado) por marcadores como [CLIENTE] y los vuelve a poner en la respuesta dentro de LegalWeb, de modo que el proveedor de IA no recibe esos datos. Los datos publicos del proceso (radicado, despacho y funcionario judicial) si se envian. Se usan primero los proveedores que no utilizan la informacion para entrenar modelos; algunos servicios gratuitos de respaldo pueden usar el contenido que reciben para mejorar sus productos, por lo que solo reciben el texto con los datos personales ocultos.</li>
            <li>Los proveedores de IA (actualmente Google, mediante Gemini, NVIDIA, mediante NVIDIA API Catalog, y los modelos disponibles a traves de OpenRouter) actuan como <strong>Encargados del Tratamiento</strong>, se ubican principalmente en Estados Unidos y procesan la informacion por canales cifrados, conforme a sus propias politicas de privacidad y condiciones de servicio, las cuales pueden incluir la conservacion temporal de la informacion.</li>
            <li>El abogado, en su calidad de Responsable del Tratamiento de los datos de sus clientes y obligado al <strong>secreto profesional</strong> (Ley 1123 de 2007), decide en cada caso si utiliza el Asistente IA. Al usarlo, declara contar con la autorizacion de sus clientes para este tratamiento y autoriza a LegalWeb a transmitir dicha informacion a los proveedores de IA.</li>
            <li>Se recomienda no registrar en la descripcion del caso datos sensibles que no sean necesarios (por ejemplo, de salud o de menores de edad).</li>
            <li>LegalWeb no almacena las consultas ni respuestas de IA mas alla de la sesion activa.</li>
        </ul>

        <h2>6. Condiciones del Portal del Cliente</h2>
        <p>El cliente que accede al Portal declara y acepta que:</p>
        <ul>
            <li>El enlace de acceso es <strong>personal e intransferible</strong>.</li>
            <li>La informacion mostrada es de caracter <strong>informativo</strong> y puede no reflejar el estado procesal en tiempo real.</li>
            <li>La Plataforma <strong>no sustituye</strong> la comunicacion directa con su abogado.</li>
            <li>Autoriza el registro de su direccion IP, fecha, hora y dispositivo de acceso para fines de <strong>trazabilidad</strong>.</li>
            <li>La informacion esta protegida por el <strong>secreto profesional</strong> (Art. 74 C.P., Art. 28 Ley 1123 de 2007).</li>
            <li>No reproducira, distribuira ni divulgara la informacion a terceros no autorizados.</li>
        </ul>

        <h2>7. Colaboradores y Gestion de Permisos</h2>
        <p>El Administrador de la Firma es responsable de:</p>
        <ul>
            <li>Verificar la identidad y competencia profesional de los Colaboradores que invite.</li>
            <li>Asignar permisos apropiados y proporcionales a la funcion de cada Colaborador.</li>
            <li>Revocar oportunamente el acceso de Colaboradores que ya no deban tenerlo.</li>
            <li>Supervisar el uso que los Colaboradores hagan de la informacion compartida.</li>
        </ul>
        <p>LegalWeb <strong>no es responsable</strong> por el uso indebido que un Colaborador haga de la informacion a la que tenga acceso por autorizacion del Administrador.</p>

        <h2>8. Propiedad de los Datos</h2>
        <ul>
            <li>Los datos registrados por el Usuario (casos, clientes, documentos, actuaciones) son y seguiran siendo <strong>propiedad del Usuario</strong>.</li>
            <li>LegalWeb actua unicamente como <strong>Encargado del Tratamiento</strong> conforme al Art. 25 del Decreto 1377 de 2013.</li>
            <li>El Usuario puede solicitar en cualquier momento la <strong>exportacion</strong> de sus datos en formato estandar.</li>
            <li>En caso de terminacion del servicio, LegalWeb mantendra los datos disponibles para descarga durante <strong>treinta (30) dias</strong>, transcurridos los cuales seran eliminados de forma segura.</li>
        </ul>

        <h2>9. Propiedad Intelectual</h2>
        <p>Todos los elementos de la Plataforma (diseno, codigo fuente, logotipos, textos, interfaces, algoritmos) son propiedad exclusiva de LegalWeb y estan protegidos por la legislacion colombiana e internacional de propiedad intelectual (Ley 23 de 1982, Ley 1915 de 2018, Decision Andina 351 de 1993). Se prohibe su reproduccion, modificacion, distribucion o uso no autorizado.</p>

        <h2>10. Datos de la Rama Judicial y Fuentes Externas</h2>
        <p>La Plataforma permite consultar informacion publica de procesos judiciales a traves de la API de la Rama Judicial de Colombia (consultaprocesos.ramajudicial.gov.co). El Usuario reconoce y acepta que:</p>
        <ul>
            <li>LegalWeb actua como <strong>intermediario tecnologico</strong> que facilita el acceso a informacion publica. No es fuente primaria de la informacion judicial.</li>
            <li>La informacion proviene directamente de los sistemas de la Rama Judicial y puede contener <strong>errores, omisiones o retrasos</strong> en la actualizacion.</li>
            <li>LegalWeb <strong>no garantiza</strong> la exactitud, completitud, oportunidad ni vigencia de los datos consultados de la Rama Judicial, de SAMAI (Consejo de Estado) o de cualquier otra fuente publica.</li>
            <li>De SAMAI solo se obtienen los datos generales del proceso; las actuaciones deben verificarse directamente en SAMAI. La vigilancia por documento puede omitir procesos reservados o no publicados, o traer homonimos: el abogado debe confirmar cada resultado.</li>
            <li>Los avisos por correo, WhatsApp o en la Plataforma son una ayuda: no reemplazan la revision directa de los expedientes ni el control de terminos a cargo del abogado.</li>
            <li>Los plazos y vencimientos calculados son <strong>estimaciones</strong> basadas en el calendario judicial y las normas procesales vigentes. NO sustituyen la obligacion del abogado de verificar los plazos directamente en el expediente.</li>
            <li>La sincronizacion automatica de actuaciones es una <strong>herramienta complementaria</strong>. La falta de sincronizacion, retrasos o errores en la misma NO eximen al abogado de su deber de seguimiento procesal.</li>
            <li>LegalWeb <strong>no es responsable</strong> por la indisponibilidad del servicio de la Rama Judicial ni por cambios en su API o estructura de datos.</li>
            <li>El uso de la informacion judicial consultada se rige por las condiciones de uso de la Rama Judicial de Colombia.</li>
        </ul>

        <h2>11. Provision del Servicio "Tal Cual" (As-Is)</h2>
        <p>La Plataforma se proporciona <strong>"TAL CUAL" y "SEGUN DISPONIBILIDAD"</strong>, sin garantias de ningun tipo, ya sean expresas o implicitas, incluyendo pero no limitandose a:</p>
        <ul>
            <li>Garantias de comerciabilidad, idoneidad para un proposito particular o no infraccion.</li>
            <li>Garantias de que el servicio sera ininterrumpido, oportuno, seguro o libre de errores.</li>
            <li>Garantias de que los resultados obtenidos seran precisos o confiables.</li>
            <li>Garantias de que la calidad de cualquier servicio, informacion u otro material obtenido cumplira con las expectativas del usuario.</li>
        </ul>
        <p>El Usuario asume <strong>todo el riesgo</strong> en cuanto a la calidad y el rendimiento de la Plataforma. En ningun caso LegalWeb, sus directores, desarrolladores, empleados o proveedores seran responsables por danos directos, indirectos, incidentales, especiales, consecuentes o punitivos derivados del uso o la imposibilidad de uso de la Plataforma.</p>

        <h2>12. Exencion y Limitacion de Responsabilidad</h2>
        <p>LegalWeb:</p>
        <ul>
            <li><strong>No es responsable</strong> por el resultado de los procesos legales gestionados a traves de la Plataforma.</li>
            <li><strong>No garantiza</strong> la disponibilidad ininterrumpida del servicio, aunque hara esfuerzos comercialmente razonables por mantener una disponibilidad del 99.5%.</li>
            <li><strong>No es responsable</strong> por la veracidad, legalidad o actualidad de la informacion registrada por los usuarios.</li>
            <li><strong>No reemplaza</strong> la obligacion del abogado de cumplir con sus deberes profesionales, incluyendo el control de terminos procesales, la revision de documentos y la asesoria a sus clientes.</li>
            <li><strong>No asume responsabilidad</strong> por perdida de datos derivada de caso fortuito, fuerza mayor, acciones de terceros o negligencia del usuario.</li>
            <li><strong>No es responsable</strong> por decisiones tomadas con base en contenidos generados por el Asistente IA sin la debida revision profesional.</li>
            <li>La responsabilidad maxima de LegalWeb por cualquier reclamacion no excedera el valor pagado por el Usuario en los ultimos <strong>doce (12) meses</strong> de servicio.</li>
        </ul>

        <h2>13. Indemnizacion</h2>
        <p>El Usuario se compromete a indemnizar y mantener indemne a LegalWeb, sus directores, empleados y representantes, de cualquier reclamacion, demanda, perdida, dano o gasto (incluyendo honorarios de abogados) que surja de:</p>
        <ul>
            <li>El incumplimiento de estos Terminos.</li>
            <li>El uso negligente o indebido de la Plataforma.</li>
            <li>La violacion de derechos de terceros, incluyendo derechos de privacidad.</li>
            <li>La publicacion de informacion falsa, ilegal o que infrinja derechos de propiedad intelectual.</li>
            <li>El uso de contenidos generados por IA sin la debida revision profesional.</li>
        </ul>

        <h2>14. Planes y Pagos</h2>
        <ul>
            <li>La Plataforma ofrece planes con diferentes niveles de funcionalidad y capacidad. Los precios y limites vigentes de cada plan se publican en la pagina de planes.</li>
            <li>Toda cuenta nueva inicia con una prueba gratuita de tres (3) meses con todas las funciones. Al terminar, la cuenta pasa al plan Gratuito, sin fecha de vencimiento, salvo que el usuario contrate un plan de pago.</li>
            <li><strong>Procesos vigilados.</strong> Cada plan vigila un numero maximo de procesos activos: LegalWeb los consulta en la Rama Judicial o en SAMAI y avisa sus actuaciones. Si la cuenta tiene mas procesos activos de los que su plan vigila, <strong>LegalWeb no borra ninguno</strong>: los que excedan el limite se conservan completos pero quedan <strong>sin vigilancia</strong>, es decir, no se consultan ni se avisan sus actuaciones, hasta que el usuario elija cuales vigilar, cierre o archive otros procesos, o mejore su plan. Si el usuario no elige, LegalWeb mantiene vigilados los procesos con el termino pendiente mas cercano y, despues, los de actuacion mas reciente.</li>
            <li>La revision de los procesos sin vigilancia corresponde exclusivamente al abogado, quien debe consultarlos directamente en la Rama Judicial o en SAMAI. LegalWeb identifica en la Plataforma, en el resumen diario y en el informe semanal cuales procesos estan sin vigilancia.</li>
            <li>En el plan Gratuito, el usuario puede cambiar un proceso vigilado por otro una (1) vez cada siete (7) dias. En los planes de pago puede hacerlo sin restriccion.</li>
            <li>Si la cuenta tiene mas usuarios de los que permite su plan, los usuarios que excedan el limite quedan en pausa, sin perder su informacion, y el administrador de la firma conserva el acceso. Al mejorar el plan se reactivan.</li>
            <li>Al contratar o mejorar un plan, los procesos sin vigilancia que quepan en el nuevo plan vuelven a vigilarse y se consultan en cuanto se confirma el pago.</li>
            <li><strong>Precio final.</strong> Los precios publicados estan en pesos colombianos y son el valor total que paga el usuario por el periodo contratado, sin cargos adicionales de LegalWeb. Los costos que cobre su banco o el medio de pago, si los hay, no dependen de LegalWeb.</li>
            <li>Los planes de pago se pagan por adelantado por el periodo elegido. LegalWeb <strong>no realiza cobros automaticos</strong> salvo que el usuario registre una tarjeta y autorice expresamente el pago automatico de la renovacion, autorizacion que puede retirar en cualquier momento desde Mi Plan.</li>
            <li>Los pagos se realizan a traves de la pasarela Wompi y se rigen por sus terminos de servicio.</li>
            <li><strong>Derecho de retracto.</strong> Conforme al articulo 47 de la Ley 1480 de 2011, el usuario puede retractarse de la compra de un plan dentro de los <strong>cinco (5) dias habiles</strong> siguientes al pago, escribiendo al correo de contacto de la seccion 20 con el nombre de la firma y la fecha del pago. LegalWeb devolvera la totalidad del dinero pagado dentro de los treinta (30) dias calendario siguientes, por el mismo medio de pago o por transferencia, y la cuenta volvera al plan Gratuito sin perder su informacion.</li>
            <li>El incumplimiento en el pago podra resultar en la suspension o degradacion del plan.</li>
            <li>Fuera del derecho de retracto y de los demas casos previstos en la ley, no se realizan reembolsos por periodos parciales de uso.</li>
            <li>LegalWeb se reserva el derecho de modificar los precios con <strong>treinta (30) dias</strong> de preaviso.</li>
        </ul>

        <h2>15. Suspension y Terminacion</h2>
        <p>LegalWeb se reserva el derecho de suspender o terminar el acceso cuando:</p>
        <ul>
            <li>Se detecte uso indebido, fraudulento o contrario a estos terminos.</li>
            <li>Se incumplan las obligaciones de pago.</li>
            <li>Se reciba orden judicial o administrativa.</li>
            <li>Se comprometa la seguridad de la Plataforma o de datos de otros usuarios.</li>
            <li>Se utilice la Plataforma para actividades ilicitas o contrarias a la etica profesional.</li>
        </ul>
        <p>El Usuario puede cancelar en cualquier momento, sin penalidad:</p>
        <ul>
            <li><strong>Cancelar el plan de pago:</strong> basta con no renovarlo. Si registro una tarjeta para el pago automatico, puede quitarla en Mi Plan. El plan sigue activo hasta la fecha de vencimiento ya pagada y luego la cuenta pasa al plan Gratuito, sin perder informacion.</li>
            <li><strong>Eliminar la cuenta:</strong> el administrador de la firma puede pedirlo escribiendo, desde el correo con el que inicia sesion, al correo de contacto de la seccion 20. LegalWeb confirma la solicitud y la atiende dentro de los quince (15) dias habiles siguientes. Aplica la clausula de retencion de datos del numeral 8.</li>
        </ul>

        <h2>16. Disponibilidad y Mantenimiento</h2>
        <ul>
            <li>LegalWeb realizara mantenimientos programados preferiblemente en horarios de baja demanda.</li>
            <li>Se notificaran mantenimientos mayores con al menos <strong>24 horas</strong> de anticipacion.</li>
            <li>LegalWeb no sera responsable por interrupciones causadas por terceros (proveedores de hosting, internet, ataques informaticos).</li>
        </ul>

        <h2>17. Ley Aplicable y Resolucion de Controversias</h2>
        <p>Estos terminos se rigen por las leyes de la Republica de Colombia. Las partes acuerdan:</p>
        <ul>
            <li>Intentar resolver cualquier controversia de manera directa y amigable.</li>
            <li>En caso de no lograrlo, acudir a un Centro de Conciliacion y Arbitraje autorizado en Barrancabermeja, Santander</li>
            <li>Subsidiariamente, someterse a la jurisdiccion de los jueces y tribunales de Barrancabermeja, Santander, Colombia.</li>
        </ul>

        <h2>18. Modificaciones</h2>
        <p>LegalWeb se reserva el derecho de modificar estos terminos. Los cambios seran notificados con al menos <strong>quince (15) dias</strong> de antelacion. El uso continuado despues de la fecha de vigencia constituye aceptacion de los nuevos terminos. Para cambios sustanciales se requerira aceptacion expresa.</p>

        <h2>19. Disposiciones Finales</h2>
        <ul>
            <li>Si alguna clausula es declarada nula o inaplicable, las demas mantendran plena vigencia.</li>
            <li>La falta de ejercicio de un derecho no constituye renuncia al mismo.</li>
            <li>Estos terminos constituyen el acuerdo completo entre las partes respecto al uso de la Plataforma.</li>
        </ul>

        <h2>20. Identificacion del Proveedor y Contacto</h2>
        @php $legal = config('services.legal'); @endphp
        <ul>
            @if(filled($legal['owner_name']))
                <li><strong>Proveedor:</strong> {{ $legal['owner_name'] }}@if(filled($legal['owner_id'])), {{ $legal['owner_id'] }}@endif, persona natural que presta el servicio LegalWeb.</li>
            @endif
            <li><strong>Domicilio:</strong> {{ trim(implode(', ', array_filter([$legal['address'], $legal['city']]))) }}</li>
            @if(filled($legal['phone']))
                <li><strong>Telefono:</strong> {{ $legal['phone'] }}</li>
            @endif
            <li><strong>Correo para consultas, peticiones, quejas, reclamos, retracto y datos personales:</strong> {{ $legal['email'] }}</li>
            <li><strong>Horario de atencion:</strong> lunes a viernes de 8:00 a. m. a 5:00 p. m. (hora de Colombia), excepto festivos. Los mensajes recibidos fuera de ese horario se responden el siguiente dia habil.</li>
        </ul>
    </div>
@endsection

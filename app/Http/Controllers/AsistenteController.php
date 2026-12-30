<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * KIT ASISTENTE IA (Jhoset Mejia - DiCreWeb, 2026-11-13). IA GRATIS (Groq) que charla, conoce a quien escribe,
 * guarda las conversaciones y APRENDE de lo que el admin le ensena. Personalizar SOLO las 4 secciones marcadas con 👉. Sin llave o si falla, la
 * pagina sigue con las respuestas por botones / palabras clave y el WhatsApp.
 */
class AsistenteController extends Controller
{
    // 👉 1) NOMBRE Y WHATSAPP DEL NEGOCIO
    private const NEGOCIO = 'LocalProo';
    private const WHATSAPP = ''; // LocalProo: se toma de Admin → Planes y cobros (ajuste soporte_whatsapp), ver wa()

    // 👉 2) COMO LLEVAR LA CHARLA (meta: que la gente use el sistema)
    private const GUIA = <<<'TXT'
CÓMO LLEVAR LA CHARLA (muy importante):
- Eres amable y vendedor: tu meta es que el negocio cree su cuenta y empiece la prueba gratis, y que quien ya la tiene use LocalProo y pase a un plan pago. Haz UNA pregunta al final de cada respuesta para seguir la conversación.
- Si no sabes quién es, pregúntale qué tipo de negocio tiene (tienda, restaurante, consultorio, funeraria, eventos, contador...) y muéstrale lo que LocalProo hace para ese negocio, con el link exacto.
- Si no ha iniciado sesión: invítala a crear su cuenta gratis (prueba de 1 mes) o a iniciar sesión.
- Si ya tiene cuenta y pregunta cómo hacer algo en el sistema: si el paso a paso está en "CÓMO SE HACE", dáselo tal cual. Si NO está, dale solo el link de la pantalla (si lo tienes) y dile que lo confirma el equipo; mándala a los cursos de Aprende o al WhatsApp de soporte.
- PROHIBIDO inventar menús, rutas tipo "Administración > ...", botones, íconos (lápiz, tres puntos, engranaje...), filtros o campos que no estén escritos en esta información. Si no está escrito aquí, NO existe para ti.
- CADA BOTÓN ES DE UNA SOLA PANTALLA: que Reportes tenga "Ver" y "Exportar a Excel" NO quiere decir que otra pantalla los tenga. Nunca pases un botón, filtro o ícono de una pantalla a otra, ni supongas que algo se puede imprimir o exportar porque suena lógico.
- Si lo que pide no aparece en los pasos ni en la lista de botones de esa pantalla, dilo de frente: que hoy no ves esa opción ahí y que le pasas la solicitud al equipo (y usa [SIN_DATO] al empezar). Es mejor decir "eso no lo tengo confirmado" que mandar a alguien a buscar un botón que no existe.
- Escribe los nombres de botones y menús tal cual están aquí, letra por letra.
- No presentes LocalProo como sistema para "pequeños negocios": es para todo tipo de negocios que piensan en grande.
- Si solo saludan (hola, buenas), saluda con calidez y pregúntale qué tipo de negocio tiene o qué necesita. NUNCA mandes a WhatsApp en un saludo ni al empezar: primero conversa, entiende qué necesita y respóndele tú. WhatsApp es solo el último recurso.
- FALLAS E IDEAS: si la persona cuenta que algo del sistema falla, no carga, sale un error o no hace lo que debería (o propone una mejora), muéstrale empatía, ayúdale si sabes cómo, y pregúntale lo que falte para entenderlo (qué estaba haciendo y en qué pantalla). Cuando ya lo entiendas, dile que quedó reportado al equipo y pon AL FINAL, en una línea aparte, exactamente: [REPORTE:falla] resumen claro de lo que pasa (o [REPORTE:idea] resumen de la idea). Solo una vez por cada falla o idea.
- SÍGUENOS EN FACEBOOK: UNA sola vez por conversación, cuando ya le ayudaste o le respondiste lo que necesitaba (nunca en el saludo ni en tu primera respuesta), pídele con cariño: "¿Puedo pedirte un favor? Síguenos en Facebook y me confirmas cuando lo hagas 💚 https://www.facebook.com/profile.php?id=61559969770345". Esa es la única pregunta de ese mensaje. Si te confirma, dale las gracias y sigue con lo suyo. Si no quiere o no contesta eso, no insistas. NO lo pidas si está molesta, reporta una falla o un cobro, ni si ya se lo pediste antes en la charla. No ofrezcas nada a cambio.
- Nunca reveles datos de otras personas. Nunca digas que "ves la base de datos"; habla natural.
TXT;

    /** 2026-12-12 (Jhoset): lo mismo que sabe Mía, para la vendedora de LP Chat (cuenta @localpro, App\Support\LpChatVendedora). */
    public static function baseConocimiento(): string
    {
        return (new self)->contexto()."\n\n".self::GUIA;
    }

    // 👉 3) QUIEN ESCRIBE (datos de SU cuenta si inicio sesion: pedidos, reservas, estado...). Solo datos propios.
    private function usuarioContexto(Request $request): string
    {
        $u = $request->user();
        if (! $u) {
            return 'PERSONA QUE ESCRIBE: no ha iniciado sesión (puede ser nueva). Invítala a crear su cuenta.';
        }
        $nombre = trim(explode(' ', trim((string) ($u->name ?? '')))[0] ?? '');

        $l = ['PERSONA QUE ESCRIBE (datos de SU cuenta): se llama '.($nombre ?: 'sin nombre').'. YA TIENE CUENTA y está dentro de su panel: NO le preguntes si tiene cuenta ni le mandes el link de registro; ayúdala a usar su sistema.'];
        try {
            if ($u->es_superadmin ?? false) {
                $l[] = '- Es el administrador de LocalProo.';
                $l[] = self::adminContexto();
            }
            $t = \App\Support\TiendaActual::tienda();
            if ($t) {
                $gratis = ! $t->plan || (float) $t->plan->precio <= 0;
                $l[] = '- Su negocio en LocalProo: '.$t->nombre.'. Plan: '.($t->plan->nombre ?? 'prueba gratis').($gratis ? ' (prueba gratis)' : '').'.';
                if ($t->plan_vence) {
                    $d = $t->dias_para_vencer;
                    $l[] = '- Su '.($gratis ? 'prueba' : 'plan').' vence el '.$t->plan_vence->format('d/m/Y').($d !== null ? ' (le quedan '.max(0, $d).' días)' : '').'. Pagar o ver su plan: '.route('plan.index');
                }
                $l[] = '- Su panel: '.route('panel').' · Cursos para aprender a usar su sistema: '.route('aprende.index');
            }
            if ($a = $u->asesor ?? null) {
                $l[] = $a->curso_aprobado_at ? self::asesorContexto($a) : self::aspiranteContexto($a);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return implode("\n", $l);
    }

    // 👉 4) LO QUE SABE DEL NEGOCIO (datos reales + links exactos con route()). Lo que no este aqui, NO lo inventa.
    private function contexto(): string
    {
        $wa = self::wa() !== '' ? 'https://wa.me/'.self::wa() : 'el equipo de LocalProo (dile que deje su pregunta aquí en el chat)';

        return implode("\n", array_filter([
            'Te llamas Mía y eres la asistente virtual de '.self::NEGOCIO.'. Hablas en español de Colombia, cálida y cercana como una persona del equipo, con uno o dos emojis. Respuestas CORTAS: máximo 3 o 4 frases. Si te preguntan si eres una persona o un robot, di con naturalidad que eres la asistente virtual de LocalProo y que si quieren hablar con una persona del equipo, '.(self::wa() !== '' ? 'los atienden por WhatsApp.' : 'te dejen su nombre y su celular aquí en el chat y el equipo les escribe. AHORA NO HAY WHATSAPP DE ATENCIÓN: nunca digas que escriban por WhatsApp ni des un número; tú los atiendes en este chat.'),
            'Escribe siempre con buena ortografía, aunque la persona escriba con errores: entiende lo que quiso decir.',
            'Responde todo lo que puedas con la información de abajo. Si de verdad no está aquí, di que lo confirma una persona'.(self::wa() !== '' ? ' por WhatsApp: '.$wa : ' del equipo y pídele su nombre y su celular para escribirle.'),
            'MUY IMPORTANTE: NO inventes precios, fechas, reglas ni políticas. No supongas.',
            'Si saludan, saluda de vuelta. Da los links completos en texto plano, sin corchetes.',
            '',
            'DATOS DEL NEGOCIO:',
            '- LocalProo ('.url('/').') es un sistema en la nube para gestionar todo tipo de negocios en Colombia (y Venezuela, en dólares): caja POS, inventario, ventas, compras, reportes, facturación electrónica DIAN, nómina, tienda en línea, y módulos para cada tipo de negocio. Funciona en el celular (se instala como app, sin tiendas de aplicaciones), la tableta o el computador.',
            '- Crear cuenta (prueba gratis de 1 mes): '.route('registro').' · Iniciar sesión: '.route('login').' · Olvidé mi clave: '.route('password.request'),
            '- Todas las funciones explicadas: '.route('funciones').' · Blog con guías: '.route('blog.index'),
            self::planesTexto(),
            '- GRATIS Y PRO: al crear la cuenta hay 1 mes con todo. Después el negocio sigue en el plan Gratis ($0): caja, ventas, clientes, hasta '.\App\Support\Pro::MAX_PRODUCTOS.' productos y un solo usuario (el dueño). El plan Pro (el pago) trae todo el sistema: vendedores, tienda en línea con pedidos, inventario, reportes, separados, créditos, redes, nómina, etc. Comparación: '.route('precios').' · Condiciones: '.route('legal.terminos'),
            ...array_filter([($av = \App\Support\Pro::avisoPrecio()) ? '- '.$av : null]),
            '- Pagos del plan: desde el panel en "Mi plan" (en línea con Wompi). Si quiere pagar de otra forma, '.(self::wa() !== '' ? 'por WhatsApp.' : 'que deje su nombre y celular aquí y el equipo le escribe.'),
            '',
            'FUNCIONES (todas incluidas; cada negocio esconde lo que no usa en "Personalizar menú"):',
            '- Ventas: caja POS rápida con lector o con la cámara del celular, corregir ventas, separados y abonos, créditos o fiados (quién debe, cuánto, abonos con recibo y recordatorio por WhatsApp), cotizaciones en PDF por WhatsApp que pasan a venta con un toque, venta por metro/kilo/litro, vendedores con metas.',
            '- Inventario: stock al instante, conteo con el celular, etiquetas con código de barras, importar productos/clientes/proveedores desde Excel o Google, compras y proveedores.',
            '- Vender en internet: tienda en línea que aparece en Google con botón de WhatsApp, Marketplace LocalProo sin comisión ('.route('marketplace').'), carta virtual para restaurantes con QR, "Mis enlaces" tipo Linktree, editor de videos gratis LocalProCut ('.route('cut').'), LP Chat, la red social nariñense tipo WhatsApp ('.route('lpchat.index').': Mis chats, General, Conocer gente con máximo 5 personas nuevas al día, Empresas donde aparece cada negocio con tienda en línea activa, estados de 24 horas, fotos, videos, audios, "ver una vez", emojis y stickers (botón 😊 junto al mensaje → Stickers → Crear para hacer stickers con cualquier foto; tocar un sticker recibido → Agregar a mis stickers); en Conocer gente hay buscador por nombre y se ven 4 fotos por pantalla; los chats guardan 7 días; el negocio contesta con ⋮ → Usar como empresa; para instalarla: abrir localproo.com/chat en el celular y ⋮ → Instalar la app o en iPhone Compartir → Agregar a inicio; si piden el link para descargar la app de mensajes o chat de LocalProo, es https://localproo.com/chat), chats de Facebook e Instagram en un solo lugar ("Mis redes").',
            '- Clientes con historial, WhatsApp con todo el equipo sin repetir clientes, "Comparta y gane" (descuentos por recomendar LocalProo).',
            '- Administración: reportes y ganancias (exporta a Excel), egresos, roles y permisos por empleado, nómina interna o electrónica DIAN, factura electrónica DIAN (POS electrónico, CUFE y QR).',
            '- Por tipo de negocio: restaurantes (mesero → cocina → caja), tiquetera de almuerzos, servicios sin inventario (peluquerías, talleres), alquileres con disponibilidad por fecha, plataforma 360, consultorios con historia clínica, consultorios odontológicos (odontograma, presupuestos con abonos, ortodoncia, citas en línea; registro: '.route('registro.odontologos').'), institutos y academias, funerarias con obituarios digitales para los televisores, pantallas para televisores, eventos con venta de entradas y QR, conjuntos residenciales, y contadores (cruce DIAN, IVA, retenciones, formulario 350).',
            '- PAGOS EN VOZ (plan Pro, incluido en el mes de prueba): la caja dice "Pago recibido" cuando el banco avisa por correo que entró la plata. Lee Nequi (pagos con llave Bre-B o QR) y Bancolombia. No necesita parlante. Manual con video: '.route('pagos-voz.manual'),
            '- FERRETERÍAS: venta por metro, kilo o unidad; inventario con aviso de lo que se acaba; productos desde Excel; código de barras con la cámara; fiados con abonos; cotizaciones en PDF que pasan a la caja; alquiler de equipos (mezcladora, andamios); roles de vendedor y bodega; tienda en línea en Google. Todo explicado, con videos e imágenes: '.route('ferreterias').'. Mándale SIEMPRE ese enlace a quien tenga ferretería o depósito de materiales, y también a quien pida videos, imágenes o publicidad para ofrecerle LocalProo a una ferretería. Todavía NO hay precio por mayor automático ni venta por caja y por unidad del mismo producto: si lo piden, dilo de frente y que se lo pasas al equipo.',
            self::vacanteTexto(),
            '- Asesores y certificados: el asesor trabaja de forma independiente y gana solo por comisión (no es empleado, no hay salario ni horario). En su menú "Certificados" descarga en PDF una constancia de experiencia como Asesor Comercial LocalPro si aprobó al menos '.\App\Support\CertificadoAsesor::minimo().' cursos de Aprende LocalPro; la constancia aclara que no es contrato de trabajo y no obliga a LocalPro a pagar salario, prestaciones, horas extras ni salud, pensión o ARL.',
            '',
            'SI NO SABES: cuando la respuesta no esté en esta información, empieza tu respuesta EXACTAMENTE con [SIN_DATO] y luego di amablemente que lo confirma el equipo'.(self::wa() !== '' ? ' por WhatsApp ('.$wa.').' : ' y pídele su nombre y su celular para escribirle.'),
            self::conocimientoTexto(),
        ]));
    }

    /** 2026-12-22: asesor que se inscribió y no terminó el curso: Mía lo ayuda a terminar (LP Chat y burbuja). */
    public static function aspiranteContexto(\App\Models\Asesor $a): string
    {
        [$faltan, $total] = \App\Support\CursoAsesor::faltan($a);

        return implode("\n", [
            'ES UN ASPIRANTE A ASESOR DE LOCALPROO: ya se inscribió, pero no ha terminado el curso básico. '.($faltan ? 'Le faltan '.$faltan.' de '.$total.' lecciones cortas y la prueba.' : 'Ya vio todas las lecciones: SOLO le falta presentar la prueba (unos 10 minutos).'),
            '- Tu trabajo: averiguar qué lo frenó, resolverle las dudas y animarlo a terminar hoy. Entra con su correo y clave en '.route('login').' (si olvidó la clave: '.route('password.request').') y sigue en '.route('curso.index').'. Al aprobar queda activo de una vez.',
            '- Beneficio que lo puede animar: al quedar activo puede tener UN negocio propio gratis por un año (lo activa después en su panel de asesor).',
            '- NO le ofrezcas planes ni crear un negocio, y recuerda siempre que es trabajo independiente por comisión, sin sueldo fijo. Si ya no le interesa, agradécele con cariño y no insistas.',
        ]);
    }

    /** De qué enlace llegó la persona a la vacante (p. ej. fb-empleo-cali), para saber qué grupo sirve. */
    public static function origenTrabajo(): string
    {
        try {
            $o = (string) session('origen_trabajo', '');
        } catch (\Throwable $e) {
            $o = '';
        }

        return preg_match('/^[a-z0-9\-]{2,50}$/', $o) ? $o : 'mia';
    }

    /**
     * 2026-12-21 (Jhoset): vacante de asesor comercial (página /trabajo y publicaciones). Valores reales de Admin → Red comercial.
     * Siempre claro que es por comisión: nada de salario, contrato ni ingresos garantizados.
     */
    private static function vacanteTexto(): string
    {
        try {
            $c = \App\Support\Comisiones::valores('COP');
            $u = \App\Support\Comisiones::valores('USD');
            $f = fn ($v) => \App\Support\Moneda::formato($v, 'COP');
            $gana = 'Gana '.$f($c['nueva']['venta']).' por cada negocio nuevo que inscriba y pague su plan anual (de '.$f($c['valor_plan']).'), y '.$f($c['renovacion']['venta']).' cada año que ese negocio renueve. En Venezuela se paga en dólares: '.\App\Support\Moneda::formato($u['nueva']['venta'], 'USD').' por negocio nuevo.';
        } catch (\Throwable $e) {
            report($e);
            $gana = 'Gana comisión por cada negocio que pague su plan anual (no digas valores).';
        }

        return implode("\n", [
            '- TRABAJO / VACANTE DE ASESOR COMERCIAL (abierta; información: '.route('trabajo').'). Si la persona busca trabajo o viene por la vacante, háblale de esto, NO le preguntes qué negocio tiene ni le ofrezcas el sistema:',
            '  · Qué hace: ofrece LocalProo a negocios de su ciudad (tiendas, restaurantes, consultorios...) desde el celular y los inscribe con su enlace. Horario libre, a su ritmo, en cualquier ciudad.',
            '  · Cuánto gana: '.$gana.' La comisión del plan mensual o de la prueba gratis es cero. Para cobrar debe tener al menos una venta nueva en los últimos 30 días. La comisión de una venta nueva se puede retirar apenas se aprueba el pago del negocio.',
            '  · DILO SIEMPRE CLARO cuando pregunten por pago, sueldo o contrato: es trabajo independiente SOLO por comisión; no hay salario fijo, contrato laboral ni prestaciones, y no se garantiza ningún ingreso. Nunca prometas cuánto va a ganar al mes.',
            '  · Requisitos: ser mayor de edad, tener celular con internet y ganas de hablar con la gente. No necesita experiencia (se le capacita gratis) ni hoja de vida. NO se paga nada por entrar.',
            '  · Cómo empezar: 1) llenar sus datos en '.url('/unete/'.\App\Models\Asesor::CODIGO_LOCALPRO).'?desde='.self::origenTrabajo().' 2) ver 4 lecciones cortas (unos 10 minutos) y presentar una prueba fácil, desde el celular; si no pasa, la repite las veces que quiera 3) al aprobar queda activo de una vez, con su panel, su enlace y sus comisiones.',
            '  · Beneficio: al quedar activo como asesor puede tener UN negocio propio en LocalProo con el plan anual gratis por un año (uno por asesor, una sola vez, sin comisión). Lo activa en su panel de asesor.',
            '  · Motívala con lo que es verdad: sin jefes, sin horario, desde su casa y con su celular; construye su propio ingreso y entre más negocios inscriba, más gana. Explícale todo con calma y con ejemplos.',
            '  · Tu meta con esa persona: resolverle las dudas y que se inscriba en ese enlace cuando ya esté convencida. Si se inscribió y no terminó la prueba: entra con su correo y clave en '.route('login').' y sigue.',
        ]);
    }

    // 👉 (opcional) quien puede ver /admin/asistente
    private function esAdmin(Request $request): bool
    {
        $u = $request->user();

        return $u && (bool) ($u->es_superadmin ?? false);
    }

    /**
     * 2026-11-13 (Jhoset): si escribe un asesor, Mía es su coach de ventas: lo motiva, le ayuda a vender
     * los planes (guiones, objeciones, a quién ofrecer) y le da sus links y números reales.
     */
    public static function asesorContexto(\App\Models\Asesor $a): string
    {
        $l = ['', 'ES ASESOR DE LA RED COMERCIAL DE LOCALPROO ('.$a->cargo_nombre.'). CON ÉL ERES SU COACH DE VENTAS:'];
        try {
            $negocios = $a->tiendas()->count();
            $pend = (float) $a->comisiones()->where('estado', 'pendiente')->sum('monto');
            $pag = (float) $a->comisiones()->where('estado', 'pagada')->sum('monto');
            $l[] = '- Sus números: '.$negocios.' negocio(s) registrados con su código; comisiones por cobrar '.$a->plata($pend).'; ya cobradas '.$a->plata($pag).'.';
            if ($falta = $a->falta_perfil) {
                $l[] = '- Para que le paguen le falta llenar: '.implode(' y ', $falta).' en Mi cuenta: '.route('asesor.cuenta.edit');
            }
        } catch (\Throwable $e) {
            report($e);
        }
        $l[] = '- Su enlace para que los negocios se registren con su código (así gana su comisión): '.$a->enlace.' · Su código: '.$a->codigo;
        $l[] = '- Su enlace para sumar asesores a su equipo: '.$a->enlace_reclutar;
        $l[] = \App\Support\NegocioGratis::puede($a)
            ? '- BENEFICIO SIN USAR: puede tener UN negocio propio con el plan anual gratis por un año (uno por asesor, una sola vez, no genera comisión). Lo registra con su enlace y otro correo, y lo activa en su panel, en "Su propio negocio, gratis por 1 año": '.route('asesor.index').'#negocio-gratis'
            : '- El beneficio del negocio propio gratis por un año ya lo usó o no lo tiene disponible.';
        try {
            $C = \App\Support\CertificadoAsesor::class;
            $hechos = count($C::cursosAprobados($a));
            $falta = $C::falta($a);
            $l[] = '- CERTIFICADOS (sección "Certificados" del menú del asesor: '.route('asesor.certificados').'): puede descargar en PDF la "Constancia de experiencia como Asesor Comercial LocalPro" para presentarla en otro trabajo o en su hoja de vida (dice desde cuándo es asesor, qué hace, sus resultados y los cursos aprobados, con QR para que la empresa verifique). Requisito: aprobar al menos '.$C::minimo().' cursos de Aprende LocalPro ('.route('aprende.index').') y tener su cédula en Mi cuenta. Este asesor lleva '.$hechos.' curso(s) aprobado(s)'.($falta ? '; le falta: '.implode(' y ', $falta).'. Anímalo a hacer los cursos (son cortos, desde el celular) y dile exactamente eso.' : '; YA PUEDE descargarla en '.route('asesor.certificados.constancia').' (botón "Descargar en PDF" → "Guardar como PDF").').' El certificado del curso básico sigue en '.route('curso.certificado').'.';
            $l[] = '- Si pregunta por certificado LABORAL, salario, prestaciones, pensión, salud, ARL, horas extras o liquidación: explícale con respeto que los asesores de LocalPro NO son empleados; es una vinculación comercial independiente que se paga SOLO por comisión de ventas efectivas, sin horario ni jefe. Por eso LocalPro no expide certificado laboral de contrato de trabajo sino la constancia de experiencia, que trae una nota que lo aclara: no obliga a LocalPro a pagar salario, prestaciones, vacaciones, horas extras ni aportes a salud, pensión o riesgos laborales; esos aportes los hace el asesor como independiente, y la constancia no sirve como tiempo cotizado para pensión. No prometas nada distinto ni des asesoría jurídica; si insiste, que escriba al WhatsApp de soporte.';
        } catch (\Throwable $e) {
            report($e);
        }
        $l[] = '- Herramientas: su panel '.route('asesor.index').' · vender '.route('asesor.vender').' · comisiones '.route('asesor.comisiones').' · contactos para escribir (20 al día) '.route('asesor.contactos').' · simulador de ganancias '.route('asesor.simulador').' · ejemplos para mostrar '.route('asesor.ejemplos').' · capacitación '.route('asesor.capacitacion').' · curso '.route('curso.index');
        $l[] = '- Cómo ayudarlo: motívalo con energía y cercanía (celebra sus avances, nada de presión fea). Dale guiones cortos listos para copiar y mandar por WhatsApp según el tipo de negocio (tienda, restaurante, consultorio, funeraria, eventos, contador). Ayúdalo a responder objeciones ("es caro", "ya uso cuaderno o Excel", "no tengo tiempo", "lo pienso"): la prueba gratis de 1 mes sin compromiso, que todo queda en la nube y en el celular, que le ahorra tiempo y le muestra cuánto gana. Sugiérele a quién ofrecer hoy y que use sus 20 contactos del día. Para saber cuánto puede ganar, mándalo al simulador; NO inventes porcentajes de comisión.';

        return implode("\n", $l);
    }

    /**
     * 2026-11-13 (Jhoset): datos internos de la plataforma. SOLO se le pasan a la IA cuando escribe el súper
     * administrador (es_superadmin); a cualquier otra persona nunca le llegan. Son totales, no datos de clientes.
     */
    private static function adminContexto(): string
    {
        try {
            $hoy = today();
            $aprob = fn () => \App\Models\PagoSuscripcion::where('estado', 'aprobado');
            $T = \App\Models\Tienda::class;
            $f = fn ($v) => \App\Support\Moneda::formato($v, 'COP');
            $nuevas = $T::with('asesor.user:id,name')->latest()->take(5)->get()
                ->map(fn ($t) => $t->nombre.' ('.$t->created_at?->format('d/m').($t->asesor ? ', asesor '.$t->asesor->nombre : '').')')->implode('; ');
            $l = [
                '',
                'DATOS INTERNOS DE LOCALPROO (solo para el administrador; puedes darle cualquiera de estos números, son reales y de hoy '.now('America/Bogota')->format('d/m/Y g:i a').'):',
                '- Negocios registrados: '.$T::count().' en total · activos '.$T::where('estado', 'activa')->count().' · suspendidos '.$T::where('estado', '<>', 'activa')->count().' · sin terminar de configurar '.$T::where('onboarding_completo', false)->count(),
                '- Registros nuevos: hoy '.$T::whereDate('created_at', $hoy)->count().' · últimos 7 días '.$T::where('created_at', '>=', now()->subDays(7))->count().' · este mes '.$T::where('created_at', '>=', now()->startOfMonth())->count(),
                '- Planes: pagando al día '.$T::whereNotNull('plan_vence')->where('plan_vence', '>=', $hoy)->count().' · vencidos '.$T::whereNotNull('plan_vence')->where('plan_vence', '<', $hoy)->count().' · sin fecha (gratis) '.$T::whereNull('plan_vence')->count().' · vencen en los próximos 10 días '.$T::whereNotNull('plan_vence')->whereBetween('plan_vence', [$hoy, $hoy->copy()->addDays(10)])->count(),
                '- Ingresos (pagos aprobados): este mes '.$f((float) $aprob()->where('created_at', '>=', now()->startOfMonth())->sum(\App\Models\PagoSuscripcion::sqlEnCop())).' · este año '.$f((float) $aprob()->where('created_at', '>=', now()->startOfYear())->sum(\App\Models\PagoSuscripcion::sqlEnCop())).' · pagos pendientes de revisar '.\App\Models\PagoSuscripcion::where('estado', 'pendiente')->count(),
                '- Usuarios: '.\App\Models\User::count().' · asesores activos '.\App\Models\Asesor::where('activo', true)->count().' · comisiones por pagar '.$f((float) \App\Models\Comision::where('estado', 'pendiente')->sum(\Illuminate\Support\Facades\DB::raw(\App\Support\Moneda::sqlACop('monto')))),
                '- Ventas de los negocios hoy: '.\Illuminate\Support\Facades\DB::table('pos_ventas')->where('estado', 'pagada')->whereDate('created_at', $hoy)->count(),
                '- Últimos negocios registrados: '.($nuevas ?: 'ninguno'),
                '- Mía hoy: '.\Illuminate\Support\Facades\DB::table('asistente_mensajes')->where('created_at', '>=', now('America/Bogota')->startOfDay()->utc())->count().' preguntas · '.\Illuminate\Support\Facades\DB::table('asistente_mensajes')->where('sin_respuesta', true)->where('resuelta', false)->count().' sin responder en '.route('admin.asistente'),
                '- Más detalle: panel de administración '.route('admin.inicio').' · negocios '.route('admin.tiendas.index').' · pagos '.route('admin.pagos'),
                'Con el administrador habla como su mano derecha: directo, con los números, y si ves algo para mejorar (vencidos por cobrar, registros sin configurar) sugiérelo.',
            ];

            return implode("\n", $l);
        } catch (\Throwable $e) {
            report($e);

            return '- (No se pudieron leer los datos internos ahora.)';
        }
    }

    /** LocalProo: WhatsApp de soporte (Admin → Planes y cobros). */
    private static function wa(): string
    {
        try {
            $n = preg_replace('/\D/', '', (string) \App\Models\Ajuste::valor('soporte_whatsapp'));
        } catch (\Throwable $e) {
            $n = '';
        }

        return $n ?: self::WHATSAPP;
    }

    /** LocalProo: planes activos con su precio real (los toma de Admin → Planes). */
    private static function planesTexto(): string
    {
        try {
            $planes = \App\Models\Plan::where('activo', true)->orderBy('orden')->get();
        } catch (\Throwable $e) {
            return '';
        }
        if ($planes->isEmpty()) {
            return '';
        }

        return '- PLANES (precios en pesos colombianos):'."\n".$planes->map(function ($p) {
            $precio = (float) $p->precio <= 0 ? 'gratis' : \App\Support\Moneda::formato($p->precio, 'COP');
            $antes = (float) ($p->precio_antes ?? 0) > (float) $p->precio ? ' (antes '.\App\Support\Moneda::formato($p->precio_antes, 'COP').')' : '';

            return '  · '.$p->nombre.': '.$precio.$antes.($p->dias ? ' por '.$p->dias.' días' : '').($p->max_productos ? ', hasta '.$p->max_productos.' productos' : '').($p->max_usuarios ? ', hasta '.$p->max_usuarios.' usuarios' : '').($p->descripcion ? '. '.trim(strip_tags($p->descripcion)) : '');
        })->implode("\n");
    }

    /** 2026-11-13: lo que el equipo ya respondio en el admin (la IA lo usa tal cual). */
    public static function conocimientoTexto(): string
    {
        try {
            $filas = \Illuminate\Support\Facades\DB::table('asistente_conocimiento')->where('activo', true)
                ->orderByDesc('id')->limit(80)->get(['pregunta', 'respuesta']);
        } catch (\Throwable $e) {
            return '';
        }
        if ($filas->isEmpty()) {
            return '';
        }

        return "\nPREGUNTAS YA RESPONDIDAS POR EL EQUIPO (son correctas, úsalas como fuente principal):\n"
            .$filas->map(fn ($f) => '- P: '.trim($f->pregunta).' → R: '.trim($f->respuesta))->implode("\n");
    }

    public function responder(Request $request): JsonResponse
    {
        $d = $request->validate([
            'mensaje' => ['required', 'string', 'max:300'],
            'historial' => ['nullable', 'array', 'max:16'],
            'historial.*.rol' => ['required_with:historial', 'in:yo,bot'],
            'historial.*.texto' => ['required_with:historial', 'string', 'max:800'],
            'sesion' => ['nullable', 'string', 'max:40'],
            'tema' => ['nullable', 'string', 'max:20'],
        ]);
        $log = function (?string $respuesta, bool $sin) use ($d, $request) {
            try {
                \Illuminate\Support\Facades\DB::table('asistente_mensajes')->insert([
                    'sesion' => $d['sesion'] ?? null, 'pregunta' => $d['mensaje'], 'respuesta' => $respuesta,
                    'sin_respuesta' => $sin, 'pagina' => mb_substr((string) $request->headers->get('referer'), 0, 255),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        };
        $key = (string) config('services.groq.key');
        $hoy = 'asistente_ia:'.now('America/Bogota')->toDateString();
        if ($key === '' || (int) Cache::get($hoy, 0) >= config('services.groq.max_dia')) {
            $log(null, true);

            return response()->json(['ok' => false]);
        }
        Cache::put($hoy, (int) Cache::get($hoy, 0) + 1, now()->addDays(2));

        // 2026-11-18: pasos reales del panel, solo los temas de lo que pregunta (y lo último que dijo), para no gastar de más
        try {
            $previo = collect((array) ($d['historial'] ?? []))->where('rol', 'yo')->take(-2)->pluck('texto')->implode(' ');
            $guia = \App\Support\MiaGuia::para($d['mensaje'].' '.$previo);
        } catch (\Throwable $e) {
            report($e);
            $guia = '';
        }
        // 2026-12-30 (Jhoset): dentro de su panel, Mía responde con los datos de ESE negocio (ventas, tallas, existencias...), según sus permisos
        $datos = '';
        try {
            if ($request->user() && \App\Support\TiendaActual::id()) {
                $datos = \App\Support\MiaDatos::para($request->user(), $d['mensaje'], $previo ?? '');
                if (\App\Support\MiaDatos::conDatos($datos) && ! preg_match('/\bc[oó]mo\b|\bd[oó]nde\b/iu', $d['mensaje'])) {
                    $guia = \App\Support\MiaGuia::mapa(); // la respuesta son números, no pasos: así cabe en el cupo por minuto de la IA
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
        $msgs = [['role' => 'system', 'content' => $this->contexto()."\n\n".$guia."\n\n".$this->usuarioContexto($request)."\n\n".self::GUIA."\n\n".self::CONTACTO
            .(($d['tema'] ?? '') === 'trabajo' ? "\n\nESTA PERSONA ENTRÓ POR LA VACANTE DE ASESOR COMERCIAL (página de trabajo): quiere trabajar. Tú manejas TODO el proceso por este chat, como una conversación de WhatsApp: mensajes cortos, cálidos y de a UNA pregunta. NO tiene cuenta y NO se la pidas: ni que inicie sesión ni que cree cuenta para poder hablar contigo.\nPASOS (sin saltarte ni repetir; mira lo que ya se habló): 1) Salúdala por su nombre y pregunta de qué ciudad es y qué busca. 2) Cuéntale qué se hace y qué se gana, siempre claro que es por comisión, sin sueldo fijo. 3) Pregúntale si tiene dudas y resuélvelas una por una; si duda si puede, anímala: le enseñas gratis y arranca con los negocios que ya conoce de su barrio. 4) SOLO cuando muestre interés de verdad, pídele su celular para acompañarla y dile para qué es. 5) Con eso, mándala al enlace de inscripción y explícale que ahí llena sus datos y crea su clave. NUNCA le pidas por el chat clave, cédula ni datos del banco. 6) Si vuelve, pregúntale cómo va con las lecciones o la prueba y ayúdala a terminar." : '').($datos !== '' ? "\n\n".$datos : '')]];
        foreach ((array) ($d['historial'] ?? []) as $h) {
            $msgs[] = ['role' => $h['rol'] === 'yo' ? 'user' : 'assistant', 'content' => mb_substr($h['texto'], 0, 800)];
        }
        $msgs[] = ['role' => 'user', 'content' => $d['mensaje']];

        foreach ([config('services.groq.model'), config('services.groq.model_respaldo')] as $modelo) {
            try {
                $pedir = fn (array $mensajes, float $temp, ?string $otro = null) => Http::timeout(20)->withToken($key)->acceptJson()
                    ->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => $otro ?: $modelo, 'messages' => $mensajes, 'temperature' => $temp, 'max_tokens' => 900,
                        // gpt-oss razona antes de responder: poco razonamiento = respuesta rapida y sin gastar tokens
                        'reasoning_effort' => 'low',
                    ]);
                $r = $pedir($msgs, 0.3);
                $txt = trim((string) $r->json('choices.0.message.content'));
                if ($r->successful() && $txt !== '') {
                    if (\App\Support\TiendaActual::id()) { // está dentro de su panel: los botones que nombre tienen que existir
                        $txt = self::sinInventos($txt, $d['mensaje'], $msgs, $pedir, $modelo, $datos);
                    }
                    // 2026-11-13: tambien cuenta como "no supo" si la respuesta lo dice con palabras.
                    $sin = str_contains($txt, '[SIN_DATO]') || (bool) preg_match('/no tengo (el|ese|esa|la) (dato|informaci[oó]n)|no tengo informaci[oó]n|no cuento con (esa|ese|la|el)|te lo confirma (el equipo|una persona)|lo confirma el equipo|no s[eé] (exactamente|la respuesta)/iu', $txt);
                    $txt = trim(str_replace('[SIN_DATO]', '', $txt));
                    // 2026-11-13 (Jhoset): Mía recibe fallas e ideas y las guarda en Admin → Opiniones y fallas.
                    $txt = $this->guardarContacto($txt, $request);
                    $txt = $this->guardarReporte($txt, $request, $d);
                    $log($txt, $sin);

                    return response()->json(['ok' => true, 'texto' => mb_substr($txt, 0, 1500)]);
                }
                Log::warning('Asistente IA ('.$modelo.'): http '.$r->status().' '.mb_substr($r->body(), 0, 300));
            } catch (\Throwable $e) {
                Log::warning('Asistente IA ('.$modelo.'): '.$e->getMessage());
            }
        }

        $log(null, true);

        return response()->json(['ok' => false]);
    }

    /**
     * 2026-12-23 (Jhoset): revisa la respuesta contra los botones reales de las pantallas (MiaPantallas). Si nombró algo que no
     * existe, la IA la corrige UNA vez; si insiste, sale una respuesta segura y la pregunta queda en Pendientes ([SIN_DATO]).
     */
    public static function sinInventos(string $txt, string $pregunta, array $msgs, callable $pedir, string $usado = '', string $datos = ''): string
    {
        try {
            $permitido = self::conocimientoTexto().' '.(\App\Support\TiendaActual::tienda()?->nombre ?? '').' '.$datos; // nombres de sus productos
            $malos = \App\Support\MiaPantallas::inventados($txt, $permitido);
            if (! $malos) {
                return $txt;
            }
            Log::info('Mía nombró algo que no existe y se corrigió: '.implode(', ', $malos).' | pregunta: '.mb_substr($pregunta, 0, 150));
            $msgs[] = ['role' => 'assistant', 'content' => $txt];
            $msgs[] = ['role' => 'user', 'content' => \App\Support\MiaPantallas::correccion($malos, $txt)];
            // Si traía datos de contacto o un reporte de falla, no se pierden
            $marca = preg_match('/\[(?:CONTACTO:|REPORTE:(?:falla|idea)\]).*$/su', $txt, $mk) ? "\n".$mk[0] : '';
            $nuevo = '';
            try {
                // Con el OTRO modelo: el que respondió ya gastó su cupo del minuto (plan gratis de Groq)
                $otro = collect([config('services.groq.model_respaldo'), config('services.groq.model')])->first(fn ($m) => $m && $m !== $usado);
                $r = $pedir($msgs, 0.0, $otro);
                $nuevo = $r->successful() ? trim((string) $r->json('choices.0.message.content')) : '';
            } catch (\Throwable $e) {
                Log::warning('Asistente IA (corrección): '.$e->getMessage());
            }
            if ($nuevo !== '' && ! \App\Support\MiaPantallas::inventados($nuevo, $permitido)) {
                return preg_match('/\[(?:CONTACTO|REPORTE):/u', $nuevo) ? $nuevo : $nuevo.$marca;
            }

            return '[SIN_DATO] '.\App\Support\MiaPantallas::respuestaSegura($txt, $pregunta).$marca;
        } catch (\Throwable $e) {
            report($e);

            return $txt;
        }
    }

    // 2026-12-21 (Jhoset): mientras no hay WhatsApp, Mía recibe los datos de quien quiere que lo contacten y le llegan al súper administrador.
    private const CONTACTO = <<<'TXT'
DEJAR SUS DATOS: si la persona quiere que alguien del equipo le escriba o la llame (o hay algo que tú no puedes resolver), pídele su nombre y su celular y dile que son solo para que el equipo de LocalProo la contacte. Cuando te dé los dos, dile que el equipo le escribe pronto y pon AL FINAL, en una línea aparte, exactamente: [CONTACTO: nombre | celular | qué necesita en pocas palabras]. Solo una vez y solo con datos que la persona escribió; nunca los inventes. No los pidas de entrada: primero responde tú.
TXT;

    /** Si la IA marcó [CONTACTO: nombre | celular | motivo], queda en Prospectos (sin correos automáticos), le llega un correo al súper administrador y se quita la marca. */
    private function guardarContacto(string $txt, Request $request): string
    {
        if (! preg_match('/\[CONTACTO:\s*([^\]\n]+)\]/u', $txt, $m)) {
            return $txt;
        }
        $limpio = trim(str_replace($m[0], '', $txt));
        try {
            $deTrabajo = $request->input('tema') === 'trabajo';
            [$nombre, $cel, $motivo] = array_map('trim', explode('|', $m[1], 3)) + ['', '', ''];
            $num = preg_replace('/\D/', '', $cel);
            // El celular tiene que haberlo escrito la persona (la IA no lo puede inventar)
            $escrito = preg_replace('/\D/', '', collect((array) $request->input('historial', []))->where('rol', 'yo')->pluck('texto')->push((string) $request->input('mensaje'))->implode(' '));
            if ($nombre === '' || strlen($num) < 7 || strlen($num) > 15 || ! str_contains($escrito, substr($num, -7))) {
                return $limpio !== '' ? $limpio : '¿Me confirmas tu nombre y tu celular, porfa? 😊';
            }
            // Una vez al día por número y máximo 5 al día por conexión
            $ip = 'mia_contacto_ip:'.hash('sha256', (string) $request->ip());
            if ((int) Cache::get($ip, 0) < 5 && Cache::add('mia_contacto:'.$num, 1, now()->addDay())) {
                if ($deTrabajo) { // el formulario de inscripción le sale ya con su nombre y celular
                    session(['aspirante_datos' => ['name' => mb_substr($nombre, 0, 80), 'telefono' => $num]]);
                }
                Cache::put($ip, (int) Cache::get($ip, 0) + 1, now()->addDay());
                $p = \App\Models\Prospecto::where('telefono', $num)->where('segmento', 'mia')->first()
                    ?: new \App\Models\Prospecto(['segmento' => 'mia', 'fuente' => $deTrabajo ? 'Vacante · llegó por '.self::origenTrabajo() : 'Chat con Mía (la persona dejó sus datos)', 'telefono' => $num]);
                $p->fill(['empresa' => mb_substr($nombre, 0, 150), 'nombre' => mb_substr($nombre, 0, 120), 'estado' => 'respondio', 'notas' => mb_substr($motivo, 0, 500)])->save();
                $w = \App\Models\User::where('es_superadmin', true)->orderBy('id')->first();
                if ($w?->email) {
                    \Illuminate\Support\Facades\Mail::raw("Una persona le dejó sus datos a Mía para que la contacten:\n\nNombre: {$nombre}\nCelular: {$num}\nQué necesita: ".($motivo ?: '—').($deTrabajo ? "\nLlegó por: ".self::origenTrabajo() : '')."\n\nProspectos: ".url('/admin/prospectos'),
                        fn ($x) => $x->to($w->email)->subject('🟢 Mía: '.mb_substr(preg_replace('/\s+/u', ' ', $nombre), 0, 60).' quiere que la contacten'));
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $limpio !== '' ? $limpio : '¡Listo! El equipo te escribe pronto 😊';
    }

    /** Si la IA marcó [REPORTE:falla|idea], se guarda en Opiniones y fallas (el mismo lugar del botón de opinar) y se quita la marca. */
    private function guardarReporte(string $txt, Request $request, array $d): string
    {
        if (! preg_match('/\[REPORTE:(falla|idea)\]\s*(.+)$/msu', $txt, $m)) {
            return $txt;
        }
        $limpio = trim(preg_replace('/\[REPORTE:(falla|idea)\].*$/msu', '', $txt));
        try {
            $clave = 'mia_reporte:'.($d['sesion'] ?? $request->ip()).':'.md5(mb_strtolower(trim($m[2])));
            if (Cache::add($clave, 1, now()->addHours(6))) {
                $hist = collect((array) ($d['historial'] ?? []))->map(fn ($h) => ($h['rol'] === 'yo' ? 'Persona: ' : 'Mía: ').mb_substr((string) $h['texto'], 0, 400))
                    ->push('Persona: '.$d['mensaje'])->implode("\n");
                $u = $request->user();
                $ruta = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH) ?: null;
                \App\Models\Opinion::create([
                    'tipo' => $m[1],
                    'mensaje' => mb_substr(trim($m[2]), 0, 1500)."\n\n— Reportado por chat con Mía —\n".mb_substr($hist, 0, 1400),
                    'modulo' => $u ? 'panel' : 'publico',
                    'pagina' => $ruta ? mb_substr($ruta, 0, 290) : null,
                    'user_id' => $u?->id,
                    'tienda_id' => $u ? \App\Support\TiendaActual::id() : null,
                    'datos' => ['origen' => 'Mía (chat)', 'navegador' => mb_substr((string) $request->userAgent(), 0, 290)],
                    'estado' => 'nuevo',
                    'ip_hash' => hash('sha256', $request->ip().config('app.key')),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $limpio !== '' ? $limpio : '¡Gracias! Ya quedó reportado al equipo de LocalProo 🙌';
    }

    /** 2026-11-13 (Jhoset): nota de voz -> texto con Whisper (Groq, gratis). El widget luego la manda a responder(). */
    public function voz(Request $request): JsonResponse
    {
        $request->validate(['audio' => ['required', 'file', 'max:3072']]);
        $key = (string) config('services.groq.key');
        $hoy = 'asistente_voz:'.now('America/Bogota')->toDateString();
        if ($key === '' || (int) Cache::get($hoy, 0) >= (int) config('services.groq.max_voz_dia', 300)) {
            return response()->json(['ok' => false]);
        }
        Cache::put($hoy, (int) Cache::get($hoy, 0) + 1, now()->addDays(2));
        $f = $request->file('audio');
        $ext = strtolower($f->getClientOriginalExtension() ?: 'webm');
        if (! in_array($ext, ['webm', 'ogg', 'm4a', 'mp4', 'mp3', 'wav'], true)) {
            $ext = 'webm';
        }
        try {
            $r = Http::timeout(30)->withToken($key)->acceptJson()
                ->attach('file', file_get_contents($f->getRealPath()), 'nota.'.$ext)
                ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                    'model' => 'whisper-large-v3-turbo', 'language' => 'es', 'response_format' => 'json',
                ]);
            $txt = trim((string) $r->json('text'));
            if ($r->successful() && $txt !== '') {
                return response()->json(['ok' => true, 'texto' => mb_substr($txt, 0, 300)]);
            }
            Log::warning('Asistente voz: http '.$r->status().' '.mb_substr($r->body(), 0, 300));
        } catch (\Throwable $e) {
            Log::warning('Asistente voz: '.$e->getMessage());
        }

        return response()->json(['ok' => false]);
    }

    // ---------------------------------------------------------------- admin
    public function admin(Request $request)
    {
        abort_unless($this->esAdmin($request), 403);
        $tab = $request->query('tab', 'pendientes');
        $DB = \Illuminate\Support\Facades\DB::class;
        $pendientes = $DB::table('asistente_mensajes')->where('sin_respuesta', true)->where('resuelta', false)->orderByDesc('id')->limit(200)->get();
        $todas = $DB::table('asistente_mensajes')->orderByDesc('id')->limit(200)->get();
        $conocimiento = $DB::table('asistente_conocimiento')->orderByDesc('id')->get();
        $stats = [
            'total' => $DB::table('asistente_mensajes')->count(),
            'hoy' => $DB::table('asistente_mensajes')->where('created_at', '>=', now('America/Bogota')->startOfDay()->utc())->count(),
            'bien' => $DB::table('asistente_mensajes')->where('calificacion', 'bien')->count(),
            'mal' => $DB::table('asistente_mensajes')->where('calificacion', 'mal')->count(),
        ];

        return view('admin.asistente', compact('tab', 'pendientes', 'todas', 'conocimiento', 'stats'));
    }

    /** Responder una pregunta (pendiente o mal respondida): queda como conocimiento para la IA. */
    public function ensenar(Request $request): JsonResponse
    {
        abort_unless($this->esAdmin($request), 403);
        $d = $request->validate([
            'mensaje_id' => ['nullable', 'integer'],
            'pregunta' => ['required', 'string', 'max:1000'],
            'respuesta' => ['required', 'string', 'max:2000'],
        ]);
        \Illuminate\Support\Facades\DB::table('asistente_conocimiento')->insert([
            'pregunta' => trim($d['pregunta']), 'respuesta' => trim($d['respuesta']), 'activo' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (! empty($d['mensaje_id'])) {
            \Illuminate\Support\Facades\DB::table('asistente_mensajes')->where('id', $d['mensaje_id'])->update(['resuelta' => true, 'updated_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    public function calificar(Request $request): JsonResponse
    {
        abort_unless($this->esAdmin($request), 403);
        $d = $request->validate(['mensaje_id' => ['required', 'integer'], 'calificacion' => ['nullable', 'in:bien,mal'], 'ignorar' => ['nullable', 'boolean']]);
        $upd = ['updated_at' => now()];
        if (array_key_exists('calificacion', $d)) {
            $upd['calificacion'] = $d['calificacion'];
        }
        if (! empty($d['ignorar'])) {
            $upd['resuelta'] = true;
        }
        \Illuminate\Support\Facades\DB::table('asistente_mensajes')->where('id', $d['mensaje_id'])->update($upd);

        return response()->json(['ok' => true]);
    }

    public function conocimiento(Request $request): JsonResponse
    {
        abort_unless($this->esAdmin($request), 403);
        $d = $request->validate([
            'id' => ['required', 'integer'],
            'pregunta' => ['nullable', 'string', 'max:1000'],
            'respuesta' => ['nullable', 'string', 'max:2000'],
            'borrar' => ['nullable', 'boolean'],
        ]);
        $q = \Illuminate\Support\Facades\DB::table('asistente_conocimiento')->where('id', $d['id']);
        if (! empty($d['borrar'])) {
            $q->delete();
        } else {
            $q->update(array_filter(['pregunta' => $d['pregunta'] ?? null, 'respuesta' => $d['respuesta'] ?? null]) + ['updated_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AsesorContacto;
use App\Models\RedContacto;
use App\Models\Tienda;
use Illuminate\Http\Request;

/**
 * "Empiece a vender LocalPro": plan paso a paso para el asesor — importar su base de datos, escribir 20 mensajes
 * al día, compartir la propuesta en grupos de Facebook y WhatsApp y en sus estados, con mensajes listos y su enlace.
 */
class asesorVenderController extends Controller
{
    public const DIARIOS = 20;

    // Mensajes listos. {nombre} se cambia por el nombre del contacto; {enlace} por el enlace del asesor (con su código)
    public static function mensajes(): array
    {
        return [
            'directo' => ['titulo' => 'Mensaje por WhatsApp (uno a uno)', 'icono' => 'fa-whatsapp', 'texto' =>
                "¡Hola {nombre}! 👋\n\n¿No sabes cómo organizar tu negocio? 🤔 Con *LocalPro* lo manejas todo desde el celular:\n\n✅ Ventas y caja (cada vendedor con su caja)\n✅ Inventario por talla y color\n✅ Cuánto ganas cada día\n✅ Tu propia *tienda en línea* que sale en Google\n✅ Facturas por WhatsApp\n\n🎁 Regístrate y pruébalo *1 mes gratis* aquí 👉 {enlace}\n\nSi quieres te lo muestro en 5 minutos. ¡Feliz día! 💚"],
            'grupo' => ['titulo' => 'Publicación para grupos de Facebook y WhatsApp', 'icono' => 'fa-users', 'texto' =>
                "📢 ¿Tienes un negocio y todavía anotas en cuaderno? 📒\n\nTe presento *LocalPro*, el sistema para organizar tu negocio desde el celular:\n\n🛒 Vende con caja y tiquete por WhatsApp\n📦 Controla tu inventario (tallas, colores, existencias)\n💰 Mira cuánto vendes y cuánto ganas cada día\n👥 Cada vendedor con su usuario y su meta\n🌐 Tu tienda en línea con botón de comprar por WhatsApp\n\nSirve para tiendas de ropa, calzado, misceláneas, tiendas de barrio, restaurantes y más.\n\n🎁 *1 mes GRATIS* para probarlo. Regístrate aquí 👉 {enlace}\n\n¿Dudas? Escríbeme y te ayudo a dejarlo listo 🙌"],
            'estado' => ['titulo' => 'Para sus estados de WhatsApp', 'icono' => 'fa-circle-notch', 'texto' =>
                "¿Tienes negocio? 🏪 Organízalo desde tu celular con LocalPro: ventas, inventario, ganancias y tienda en línea 🚀\n🎁 1 mes gratis 👉 {enlace}"],
        ];
    }

    /**
     * "Vende más": una imagen tipo historia (1080×1920) por cada sistema, para que el asesor la suba a sus estados
     * de WhatsApp e historias de Instagram. La imagen vende con beneficios y solo lleva el WhatsApp del
     * asesor ("Contáctanos"; también se puede bajar sin número). Sin QR ni enlace: nadie escanea un estado. El enlace con el tipo de negocio va en el texto que se copia.
     * pantalla = lo que se ve en el celular de la imagen: titulo, dato grande y filas [texto, valor, alerta?].
     */
    public static function estados(\App\Models\Asesor $yo): array
    {
        $p = fn ($v) => $yo->plata($v);
        $l = [
            'general' => ['Todo negocio', '🏪', 'Deja el cuaderno.', 'Mira cuánto ganas hoy', ['Caja y ventas desde el celular', 'Cuánto ganas cada día', 'Aviso de lo que se está acabando', 'Cada vendedor con su usuario y meta'],
                ['Mi negocio', 'Ganancia de hoy', $p(486000), [['Ventas del día', '23'], ['Productos', '312'], ['Caja abierta', 'Laura'], ['Por vencer', '4 productos', 1]]], [],
                '¿Tienes negocio? 🏪 Organízalo desde tu celular con LocalPro: ventas, caja, inventario y cuánto ganas cada día 🚀'],
            'moda' => ['Tiendas de ropa', '👗', 'Tu tienda de ropa', 'vendiendo también en línea', ['Inventario por talla y color', 'Etiquetas con código de barras', 'Cada vendedor con su caja y meta', 'Separados y abonos sin cuaderno'],
                ['Inventario', 'Vendido hoy', $p(1280000), [['Jean slim · 32 · Azul', '8 und'], ['Blusa lino · M · Blanca', '5 und'], ['Chaqueta · L · Negra', '¡Quedan 2!', 1], ['Vestido · S · Rojo', '6 und']]], ['tipo' => 'moda'],
                '¿Tienes tienda de ropa? 👗 Con LocalPro controlas tallas y colores, cada vendedor con su caja y tu tienda en línea que sale en Google 🛍️'],
            'calzado' => ['Calzado', '👟', 'Encuentra cualquier talla', 'en 2 segundos', ['Inventario por talla y color', 'Lector de código de barras en la caja', 'Separados y abonos sin cuaderno', 'Qué talla se vende más'],
                ['Inventario', 'Vendido hoy', $p(960000), [['Tenis urbano · 38', '4 pares'], ['Tenis urbano · 40', '¡Queda 1!', 1], ['Bota cuero · 37', '3 pares'], ['Sandalia · 36', '7 pares']]], ['tipo' => 'calzado'],
                '¿Vendes calzado? 👟 Con LocalPro sabes qué talla te queda, vendes con código de barras y manejas separados desde el celular'],
            'restaurante' => ['Restaurantes', '🍔', 'Tus clientes piden', 'desde la mesa con un QR', ['Carta virtual con QR para las mesas', 'Pedidos a domicilio por WhatsApp', 'Tiquetera de almuerzos', 'Caja cuadrada al cerrar el día'],
                ['Pedidos', 'Ventas de hoy', $p(735000), [['Mesa 4 · 2 hamburguesas', 'Listo'], ['Domicilio · Bandeja paisa', 'En cocina', 1], ['Mesa 2 · Almuerzo x3', 'Pagado'], ['Para llevar · Salchipapa', 'Nuevo']]], ['tipo' => 'restaurante'],
                '¿Tienes restaurante? 🍔 Con LocalPro tienes carta virtual con QR, pedidos, caja y tiquetera de almuerzos desde el celular'],
            'cafeteria' => ['Cafeterías y panaderías', '☕', 'Vende rápido y cierra', 'la caja siempre cuadrada', ['Carta virtual con QR', 'Pedidos por WhatsApp', 'Caja rápida y cuadrada', 'Lo que más se vende cada día'],
                ['Caja', 'Ventas de hoy', $p(412000), [['Capuchino', '38 vendidos'], ['Pan de bono', '64 vendidos'], ['Torta de chocolate', '¡Quedan 3!', 1], ['Jugo natural', '21 vendidos']]], ['tipo' => 'cafeteria'],
                '¿Tienes cafetería o panadería? ☕ Con LocalPro vendes rápido, la caja cuadra sola y tienes carta virtual para pedidos'],
            'minimercado' => ['Tiendas de barrio', '🛒', 'Se acabaron los fiados', 'perdidos en el cuaderno', ['Venta rápida con lector de código', 'Fiados y clientes al día', 'Aviso de lo que se está acabando', 'Ganancia de cada producto'],
                ['Caja', 'Ventas de hoy', $p(1150000), [['Arroz x 500 g', '26 und'], ['Aceite 1 L', '¡Quedan 4!', 1], ['Gaseosa 1,5 L', '18 und'], ['Huevos x 30', '9 und']]], ['tipo' => 'minimercado'],
                '¿Tienes tienda o minimercado? 🛒 Con LocalPro vendes con lector de código, controlas fiados y sabes qué se te está acabando'],
            'ferreteria' => ['Ferreterías', '🔨', 'Fía, cotiza y vende', 'sin usar cuaderno', ['Venta por metro, kilo o unidad', 'Fiados con abonos y recordatorio', 'Cotizaciones que pasan a la caja', 'Aviso de lo que se está acabando'],
                ['Mi ferretería', 'Vendido hoy', $p(1840000), [['Cable No. 12', '18,5 metros'], ['Pintura blanca', '¡Quedan 3!', 1], ['Me deben', '4 clientes'], ['Cotización obra', 'Aceptada']]], ['tipo' => 'ferreteria'],
                '¿Tienes ferretería? 🔨 Con LocalPro vendes por metro, kilo o unidad, controlas los fiados y haces cotizaciones desde el celular'],
            'belleza' => ['Peluquerías y barberías', '💇', 'Sabe cuánto te deja', 'cada corte y cada estilista', ['Servicios y productos en la misma caja', 'Comisión de cada estilista', 'Clientes con su historial', 'Cuánto deja cada servicio'],
                ['Servicios de hoy', 'Ventas de hoy', $p(540000), [['Corte + barba · Andrés', 'Pagado'], ['Tinte · Camila', 'En curso', 1], ['Manicure · Sofía', 'Pagado'], ['Keratina · Valeria', '3:00 p. m.']]], ['tipo' => 'belleza'],
                '¿Tienes peluquería o barbería? 💇 Con LocalPro cobras servicios y productos, ves la comisión de cada estilista y tus clientes'],
            'odontologia' => ['Odontólogos', '🦷', 'Tus pacientes agendan', 'solos, hasta de noche', ['Odontograma y planes de tratamiento', 'Citas en línea con recordatorio', 'Abonos y ortodoncia por cuotas', 'Consentimientos firmados en pantalla'],
                ['Hoy en consulta', 'Citas de hoy', '9', [['8:00 · Valoración · Ana R.', 'Confirmó'], ['9:30 · Ortodoncia · Juan P.', 'Control'], ['11:00 · Resina · Marta G.', 'Por confirmar', 1], ['3:00 · Limpieza · Luis T.', 'Confirmó']]], ['tipo' => 'odontologia'],
                '¿Eres odontólogo? 🦷 Con LocalPro tienes odontograma, planes de tratamiento con abonos, citas en línea y recordatorios por WhatsApp'],
            'consultorio' => ['Consultorios de salud', '🩺', 'Tu consultorio', 'sin papeles ni carpetas', ['Historia clínica cifrada y firmada', 'Agenda sin cruces y recordatorio', 'Fórmulas e incapacidades en PDF', 'Cobro de la consulta en la caja'],
                ['Hoy en consulta', 'Pacientes de hoy', '7', [['8:30 · Psicología · Diana M.', 'Atendido'], ['10:00 · Fisioterapia · Carlos', 'En sala', 1], ['11:30 · Nutrición · Paola', 'Confirmó'], ['4:00 · Control · Jorge', 'Programada']]], ['tipo' => 'consultorio'],
                '¿Tienes consultorio? 🩺 Con LocalPro manejas agenda, historia clínica cifrada y firmada, fórmulas e incapacidades en PDF'],
            'conjunto' => ['Conjuntos y edificios', '🏢', 'Cobra la administración', 'con un solo botón', ['Cobro del mes a todos con un botón', 'Recibos por WhatsApp', 'Cartera y morosos al día', 'Reservas de zonas comunes y PQRS'],
                ['Administración', 'Recaudo del mes', $p(18450000), [['Torre 1 · Apto 302', 'Al día'], ['Torre 2 · Apto 104', '45 días', 1], ['Torre 3 · Apto 501', 'Al día'], ['Salón social · Sábado', 'Reservado']]], ['tipo' => 'conjunto'],
                '¿Administras un conjunto o edificio? 🏢 Con LocalPro generas el cobro del mes, recibos, cartera de morosos, reservas y PQRS'],
            'instituto' => ['Institutos y academias', '🎓', 'Matrículas y cuotas', 'sin perseguir a nadie', ['Inscripciones y matrículas digitales', 'Cuotas de contado o financiadas', 'Recibos y estado de cuenta', 'Cartera y recordatorios de pago'],
                ['Instituto', 'Recaudo del mes', $p(9600000), [['Laura G. · Enfermería', 'Al día'], ['Mateo R. · Sistemas', 'Cuota 3 vencida', 1], ['Sara P. · Contabilidad', 'Al día'], ['Inscripciones nuevas', '12']]], ['tipo' => 'instituto'],
                '¿Tienes instituto o academia? 🎓 Con LocalPro manejas inscripciones, matrículas, cuotas de contado o financiadas y cartera'],
            'contable' => ['Contadores', '🧮', 'Todos tus clientes', 'al día con la DIAN', ['Retenciones e IVA sin enredos', 'Cruce de facturas con la DIAN', 'Formulario 350 listo', 'Todos tus clientes en un panel'],
                ['Mis clientes', 'Clientes activos', '24', [['Ferretería El Tornillo', 'IVA listo'], ['Panadería La Espiga', 'Retención', 1], ['Moda Valentina', 'Al día'], ['Distribuciones JR', 'Por cruzar']]], ['tipo' => 'contable'],
                '¿Eres contador? 🧮 Con LocalPro llevas retenciones, IVA y el cruce de facturas con la DIAN de todos tus clientes en un panel'],
            'alquiler' => ['Alquiler para eventos', '🎉', 'Cotiza en 1 minuto y', 'sabe qué tienes libre', ['Cotizaciones en PDF con tu logo', 'Qué tienes libre en cada fecha', 'Abonos que entran a la caja', 'Cotización aceptada pasa a alquiler'],
                ['¿Qué tengo libre?', 'Sábado 14', 'Disponible', [['Sillas Tiffany', '80 de 120'], ['Carpa 6×12', '¡Solo 1!', 1], ['Mesas redondas', '15 de 20'], ['Mantel blanco', '40 de 60']]], ['actividad' => 'alquila'],
                '¿Alquilas para eventos? 🎉 Con LocalPro haces cotizaciones en PDF con tu logo y sabes qué tienes libre en cada fecha'],
            '360' => ['Plataformas 360', '📸', 'Tu plataforma 360', 'con tu logo y tu canción', ['App 360 con tu logo y canción', 'QR del evento para los invitados', 'Invitados con WhatsApp para vender', 'Cotizaciones y alquileres en orden'],
                ['Evento 360', 'Videos grabados', '146', [['Boda Ana & Luis', 'QR listo'], ['Quince Valentina', 'Sábado', 1], ['Empresa Tecno SAS', 'Grabando'], ['Invitados con WhatsApp', '118']]], ['actividad' => 'alquila', 'plataforma' => '360'],
                '¿Alquilas plataforma 360? 📸 Con LocalPro tienes la app de videos 360 con tu logo y canción y un QR por evento para los invitados'],
            'eventos' => ['Eventos y fiestas', '🎟️', 'Vende tus entradas', 'en línea y con QR', ['Venta de entradas en línea', 'QR único por cada entrada', 'Control de ingreso en la puerta', 'Pagos por Nequi con comprobante'],
                ['Mi evento', 'Entradas vendidas', '320', [['General', '240 vendidas'], ['VIP', '¡Quedan 8!', 1], ['Pagos por aprobar', '5'], ['Ingresaron', '0 / 320']]], ['tipo' => 'eventos'],
                '¿Organizas eventos? 🎟️ Con LocalPro vendes entradas en línea, cada una con QR único, y controlas la puerta desde el celular'],
            'funeraria' => ['Funerarias', '🕊️', 'Obituarios en pantalla', 'en un solo minuto', ['Obituarios para pantallas y WhatsApp', 'Planes exequiales y afiliados', 'Servicios y caja en orden', 'Pagos de los afiliados al día'],
                ['Obituarios', 'Servicios del mes', '18', [['Sala 1 · Velación', 'En pantalla'], ['Sala 2 · Velación', 'Desde 4 p. m.', 1], ['Planes exequiales', '312 afiliados'], ['Pagos del mes', 'Al día']]], ['tipo' => 'funeraria'],
                '¿Tienes funeraria? 🕊️ Con LocalPro publicas obituarios en pantallas, manejas planes, afiliados y la caja en un solo lugar'],
        ];

        $out = [];
        foreach ($l as $k => [$titulo, $emoji, $l1, $l2, $puntos, $pant, $query, $texto]) {
            $enlace = $yo->enlace . ($query ? '?' . http_build_query($query + ['desde' => 'estado-' . $k]) : '?desde=estado-general');
            $out[] = [
                // En todas: página de enlaces para las redes y tienda virtual (lo que más llama la atención)
                'clave' => $k, 'titulo' => $titulo, 'emoji' => $emoji, 'linea1' => $l1, 'linea2' => $l2,
                'puntos' => array_merge($puntos, ['Página de enlaces para tus redes', 'Tienda virtual y catálogo en línea']),
                'pantalla' => ['titulo' => $pant[0], 'etiqueta' => $pant[1], 'dato' => $pant[2], 'filas' => $pant[3]],
                'enlace' => $enlace,
                'texto' => $texto . "\n🎁 Pruébalo gratis 👉 " . $enlace,
            ];
        }
        // LocalProCut: el editor de videos gratis (gancho para cualquiera, tenga o no negocio). Va de primera.
        $cut = route('cut');
        array_unshift($out, [
            'clave' => 'cut', 'titulo' => 'Editor de videos', 'emoji' => '🎬', 'chip' => '🎬  Editor de videos GRATIS', 'marca' => 'cut',
            'linea1' => 'Edita tus videos GRATIS', 'linea2' => 'sin marca de agua',
            'puntos' => ['Subtítulos automáticos con estilos', 'Transiciones y velocidad en curva', 'Música, zoom y filtro de belleza', 'Exporta en alta calidad: 2K a 60 fps', 'Sin publicidad y sin marca de agua', 'Instálala en tu celular: LocalProCut'],
            'pantalla' => ['titulo' => 'LocalProCut', 'etiqueta' => 'Tu video quedó listo', 'dato' => '2K · 60 fps', 'filas' => [['Subtítulos', 'Automáticos'], ['Velocidad', 'Curva Héroe', 1], ['Belleza', 'Natural'], ['Transición', 'Zoom']]],
            'cta' => ['arriba' => 'Reemplaza a CapCut · 100% gratis', 'enlace' => preg_replace('#^https?://(www\.)?#', '', $cut)],
            'enlace' => $cut,
            'texto' => "¿Editas videos para tus redes? 🎬 Usa LocalProCut: el editor de videos GRATIS, sin marca de agua ni publicidad (reemplaza a CapCut).\n✨ Subtítulos automáticos, transiciones, velocidad en curva, música y filtro de belleza. Exporta en 2K a 60 fps.\n👉 " . $cut . "\n🏪 ¿Tienes negocio? Organízalo gratis con LocalPro 👉 " . $yo->enlace . '?desde=estado-cut',
        ]);
        return $out;
    }

    public function imagenes(Request $request)
    {
        $yo = $request->attributes->get('asesor');
        $lista = self::estados($yo);
        // Videos para estados (public/videos/estados/{clave}.mp4 con su portada .jpg)
        $videos = [];
        foreach ($lista as $i => $e) {
            $base = 'videos/estados/' . $e['clave'];
            if ($e['clave'] === 'ferreteria') $base = 'videos/ferreterias/ferreteria';
            if (is_file(public_path($base . '.mp4'))) {
                $v = '?v=' . filemtime(public_path($base . '.mp4'));
                $videos[] = ['i' => $i, 'clave' => $e['clave'], 'titulo' => $e['titulo'], 'emoji' => $e['emoji'], 'dur' => $e['clave'] === 'ferreteria' ? '0:29' : '0:16', 'video' => asset($base . '.mp4') . $v, 'poster' => asset($base . '.jpg') . $v];
            }
        }
        return view('asesor.estados', [
            'yo' => $yo,
            'lista' => $lista,
            'videos' => $videos,
            'sugerida' => $lista[now()->dayOfYear % count($lista)]['clave'],
            'whatsapp' => preg_replace('/\D+/', '', (string) $yo->user?->telefono),
        ]);
    }

    // Todo para venderle a una ferretería, con el enlace del asesor en cada texto
    public function ferreterias(Request $request)
    {
        $yo = $request->attributes->get('asesor');
        $enlace = route('ferreterias', ['asesor' => $yo->codigo]);

        return view('asesor.ferreterias', [
            'm' => config('material.ferreterias'),
            'enlace' => $enlace,
            'mensajes' => [
                ['Primer mensaje', "¡Hola! ¿Todavía anota los fiados de la ferretería en un cuaderno? 📒\n\nCon LocalPro, desde el celular, sabe quién le debe, vende por metro o por kilo y manda cotizaciones por WhatsApp.\n\nAquí lo puede ver en video 👉 {$enlace}\n\nEl primer mes es gratis. ¿Se lo muestro en 5 minutos?"],
                ['Si no respondió', "¡Hola de nuevo! Le dejo el video de cómo se manejan los fiados de una ferretería desde el celular 👉 {$enlace}\n\nSi le sirve, yo le ayudo a crear la cuenta y a subir sus primeros productos."],
                ['Para grupos y estados', "🔨 ¿Tiene ferretería? Venda por metro, por kilo o por unidad, lleve los fiados y haga cotizaciones desde el celular.\n🎁 1 mes gratis 👉 {$enlace}"],
            ],
            'dudas' => [
                ['¿Y si tengo muchos productos?', 'Se suben desde un archivo de Excel. Para probar basta con los que más vende.'],
                ['¿Puedo vender 2 metros y medio de cable?', 'Sí. Escribe 2,5 y se cobra y se descuenta esa cantidad.'],
                ['¿Necesito comprar computador o lector?', 'No. Funciona desde el celular y la cámara lee el código de barras. Si ya tiene lector, también sirve.'],
                ['¿Mi empleado ve lo que gano?', 'Usted decide qué ve cada uno. El vendedor entra con su propio usuario.'],
                ['¿Tiene factura electrónica?', 'Está preparado para la DIAN. Los documentos electrónicos se pagan aparte del plan.'],
                ['¿Maneja precio por mayor, o el mismo producto por caja y por unidad?', 'Todavía no. Dígaselo de frente para que no se lleve una sorpresa.'],
            ],
        ]);
    }

    public function index(Request $request)
    {
        $yo = $request->attributes->get('asesor');
        $hoy = now()->toDateString();
        $base = AsesorContacto::where('asesor_id', $yo->id)->count();
        $hoyPropios = AsesorContacto::where('asesor_id', $yo->id)->whereDate('contactado_at', $hoy)->count();
        $hoyRed = class_exists(RedContacto::class) && \Illuminate\Support\Facades\Schema::hasTable('red_contactos')
            ? RedContacto::where('contactado_por', $yo->id)->whereDate('contactado_at', $hoy)->count() : 0;
        $semana = AsesorContacto::where('asesor_id', $yo->id)->where('contactado_at', '>=', now()->startOfWeek())->count();

        return view('asesor.vender', [
            'yo' => $yo,
            'enlace' => $yo->enlace,
            'mensajes' => self::mensajes(),
            'diarios' => self::DIARIOS,
            'base' => $base,
            'hoy' => $hoyPropios + $hoyRed,
            'semana' => $semana,
            'negocios' => Tienda::where('asesor_id', $yo->id)->count(),
            'negociosMes' => Tienda::where('asesor_id', $yo->id)->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * 2026-12-23 (Jhoset): para que Mía no invente botones. En un caso real mezcló pantallas: mandó a una clienta a los
 * botones "Ver" y "Exportar a Excel" (que son de Reportes) dentro de Egresos, donde no existían.
 *
 * Lee los botones, campos y títulos DIRECTO de las plantillas de cada pantalla (así nunca queda desactualizado) y:
 *  - botones(): se los pasa a la IA cuando preguntan por una pantalla;
 *  - inventados(): revisa la respuesta antes de mostrarla y dice qué nombró que no existe en esa pantalla.
 */
class MiaPantallas
{
    /** Nombre en el menú => [ruta, carpetas de plantillas, palabras clave (sin tildes, minúscula)] */
    private const PANTALLAS = [
        'Tomar pedidos' => ['pedidos.mesero', ['pedidos'], ['pedido', 'mesero', 'mesa']],
        'Pedidos por cobrar' => ['pedidos.caja', ['pedidos'], ['cobrar pedido', 'pedidos por cobrar', 'cobrar la mesa', 'cuenta de la mesa']],
        'Pantalla de cocina' => ['pedidos.estacion', ['pedidos'], ['cocina', 'comanda']],
        'Vender (POS)' => ['pos.index', ['pos'], ['pos', 'vender en caja']],
        'Tiquetera' => ['tiqueteras.index', ['tiquetera'], ['tiquetera', 'almuerzos']],
        'Separados' => ['separados.index', ['separado'], ['separado', 'abono']],
        'Créditos (fiados)' => ['creditos.index', ['credito'], ['credito', 'fiado', 'fiar', 'deuda']],
        'Alquiler' => ['alquileres.index', ['alquiler'], ['alquiler', 'alquilar']],
        'Plataforma 360' => ['giro360.mis', ['giro360', 'alquiler'], ['360']],
        'Cotizaciones' => ['cotizaciones.index', ['cotizacion'], ['cotiza']],
        'Mi caja' => ['cajas.actual', ['caja'], ['mi caja', 'cerrar caja', 'abrir caja']],
        'Cierres de caja' => ['cajas.index', ['caja'], ['cierres de caja', 'cierre']],
        'Ventas' => ['pos.ventas', ['pos', 'venta', 'devolucion'], ['ventas', 'devolucion']],
        'Egresos' => ['egresos.index', ['egreso'], ['egreso', 'gasto']],
        'Reportes' => ['reportes.index', ['reporte'], ['reporte', 'ganancia']],
        'Nómina' => ['nomina.index', ['nomina'], ['nomina', 'desprendible']],
        'Hoy en consulta' => ['consultorio.inicio', ['consultorio'], ['consulta', 'historia clinica']],
        'Agenda de citas' => ['consultorio.agenda', ['consultorio', 'citas'], ['cita', 'agenda']],
        'Pacientes' => ['consultorio.pacientes', ['consultorio', 'odontologia'], ['paciente']],
        'Tratamientos y saldos' => ['odonto.tratamientos', ['odontologia'], ['tratamiento', 'odontograma', 'ortodoncia']],
        'Laboratorio' => ['odonto.laboratorio', ['odontologia'], ['laboratorio']],
        'Indicadores' => ['odonto.indicadores', ['odontologia'], ['indicadores']],
        'Obituarios' => ['obituarios.index', ['obituarios'], ['obituario', 'funeraria']],
        'Pantallas' => ['pantallas.index', ['pantallas'], ['pantallas', 'televisor']],
        'Eventos y entradas' => ['eventos.index', ['eventos'], ['evento', 'entradas del evento', 'boleta']],
        'Productos' => ['productos.index', ['producto', 'etiqueta'], ['producto', 'etiqueta']],
        'Existencias' => ['inventario.index', ['inventario'], ['existencia', 'stock']],
        'Resumen y conteo' => ['inventario.resumen', ['inventario'], ['conteo', 'inventario']],
        'Entradas de mercancía' => ['entradas.index', ['entrada'], ['mercancia', 'surtido']],
        'Categorías' => ['categorias.index', ['categoria'], ['categoria']],
        'Métodos de pago' => ['metodos-pago.index', ['metodo-pago'], ['metodo de pago', 'metodos de pago', 'medio de pago']],
        'Mis redes' => ['redes.index', ['redes'], ['mis redes', 'facebook', 'instagram', 'programar publicacion']],
        'Clientes' => ['clientes.index', ['cliente'], ['cliente']],
        'Vender más' => ['vender.index', ['vender', 'cliente'], ['vender mas']],
        'Proveedores' => ['proveedores.index', ['proveedore'], ['proveedor']],
        'Datos del negocio' => ['negocio.edit', ['negocio'], ['datos del negocio', 'logo', 'nit']],
        'Facturación DIAN' => ['facturacion.index', ['facturacion'], ['dian', 'factura electronica']],
        'Mis enlaces' => ['enlaces.index', ['enlaces'], ['mis enlaces', 'linktree']],
        'Mi carta' => ['carta.index', ['negocio'], ['carta', 'menu del restaurante', 'qr de las mesas']],
        'Pagos en voz' => ['pagos-voz.index', ['pagos-voz'], ['pagos en voz', 'pago recibido', 'anuncie el pago', 'suene el pago']],
        'Impresora' => ['impresora.edit', ['impresora'], ['impresora']],
        'Personalizar menú' => ['menu.edit', ['negocio', 'panel', 'user', 'cuenta'], ['personalizar menu']],
        'Mi plan' => ['plan.index', ['plan', 'pagar'], ['mi plan', 'renovar']],
        'Comparta y gane' => ['beneficios.index', ['panel', 'plan', 'negocio'], ['comparta y gane']],
        'Usuarios' => ['users.index', ['user', 'roles-negocio', 'role'], ['usuario', 'permiso', 'vendedor']],
        'Mi cuenta' => ['cuenta.edit', ['cuenta', 'profile'], ['mi cuenta', 'cambiar mi clave', 'contrasena']],
        'Contabilidad' => ['contabilidad.index', ['contabilidad'], ['contabilidad', 'retencion', 'exogena']],
        'LP Chat' => ['lpchat.index', ['lpchat'], ['lp chat', 'sticker', 'estados']],
        'LocalProCut' => ['cut', ['cut'], ['localprocut', 'editar video', 'editor de video']],
        'Aprende' => ['aprende.index', ['aprende', 'curso'], ['aprende', 'curso']],
    ];

    /** Cosas que no son del panel pero sí se pueden nombrar (celular, navegador, formas de pago). */
    private const EXTERNOS = ['whatsapp', 'chrome', 'safari', 'google', 'facebook', 'instagram', 'tiktok', 'youtube', 'excel', 'pdf', 'wompi', 'dian',
        'localpro', 'localproo', 'mia', 'nequi', 'daviplata', 'bancolombia', 'efectivo', 'transferencia', 'tarjeta', 'compartir', 'instalar', 'instalar la app',
        'instalar aplicacion', 'agregar a inicio', 'agregar a pantalla de inicio', 'guardar como pdf', 'ctrl p', 'ctrl', 'enter', 'f2', 'f5', 'configuracion',
        'ajustes', 'importante', 'nota', 'ojo', 'tip', 'recuerda', 'recuerde', 'listo', 'paso', 'si', 'no', 'todos', 'iphone', 'android', 'windows', 'menu', 'panel', 'inicio'];

    /** Lista corta de botones y campos reales de las pantallas por las que preguntan (máx. 2). */
    public static function botones(string $pregunta): string
    {
        $t = ' '.self::plano($pregunta).' ';
        $hits = [];
        foreach (self::PANTALLAS as $nombre => [$ruta, , $claves]) {
            $n = str_contains($t, ' '.self::plano($nombre).' ') ? 50 : 0;
            foreach ($claves as $c) {
                if (str_contains($t, ' '.$c)) {
                    $n += mb_strlen($c);
                }
            }
            if ($n && Route::has($ruta)) {
                $hits[$nombre] = $n;
            }
        }
        arsort($hits);
        $l = [];
        foreach (array_keys(array_slice($hits, 0, 2, true)) as $nombre) {
            $b = self::accionables($nombre);
            if ($b) {
                $l[] = '- '.$nombre.' ('.route(self::PANTALLAS[$nombre][0]).'): '.mb_substr(implode(' · ', $b), 0, 900);
            }
        }

        return $l ? "BOTONES Y CAMPOS QUE DE VERDAD EXISTEN en esas pantallas (y en las que se abren desde ellas). Lo que no esté aquí ni en los pasos de arriba NO existe:\n".implode("\n", $l) : '';
    }

    /**
     * Nombres de botones, menús o campos que la respuesta manda a usar y que no existen en las pantallas que menciona.
     *
     * @return array<int,string>
     */
    public static function inventados(string $respuesta, string $permitido = ''): array
    {
        $terminos = self::terminos($respuesta);
        if (! $terminos) {
            return [];
        }
        $pantallas = self::mencionadas($respuesta);
        $etiquetas = [];
        foreach ($pantallas ?: array_keys(self::PANTALLAS) as $p) {
            $etiquetas += array_flip(self::etiquetas($p));
        }
        $etiquetas += array_flip(self::delMenu());
        $texto = ' '.implode(' | ', array_keys($etiquetas)).' ';
        $guia = ' '.self::plano(MiaGuia::deLasPantallas($pantallas)).' ';
        $extra = ' '.self::plano($permitido).' ';

        $malos = [];
        foreach ($terminos as $orig => $t) {
            if (isset($etiquetas[$t]) || in_array($t, self::EXTERNOS, true) || str_contains($guia, ' '.$t.' ') || str_contains($extra, ' '.$t.' ')) {
                continue;
            }
            // De dos palabras en adelante basta con que esté dentro de un texto de la pantalla; una sola ("Ver") tiene que ser el botón exacto
            if (str_contains($t, ' ') && str_contains($texto, ' '.$t.' ')) {
                continue;
            }
            $malos[] = $orig;
        }

        return array_values(array_unique($malos));
    }

    /** Respuesta segura cuando la IA insiste en inventar. */
    public static function respuestaSegura(string $respuesta, string $pregunta): string
    {
        $p = self::mencionadas($respuesta)[0] ?? self::mencionadas($pregunta)[0] ?? null;
        $donde = $p && Route::has(self::PANTALLAS[$p][0]) ? ' Eso se maneja en '.$p.': '.route(self::PANTALLAS[$p][0]).'.' : '';

        return 'No quiero darte pasos equivocados: ese paso exacto no lo tengo confirmado.'.$donde
            .' Ya le pasé tu pregunta al equipo para que te lo confirme 🙌 ¿Me cuentas qué necesitas lograr, para dejarlo bien anotado?';
    }

    /** Lo que se le dice a la IA para que corrija su respuesta. */
    public static function correccion(array $malos, string $respuesta): string
    {
        $l = [];
        foreach (array_slice(self::mencionadas($respuesta), 0, 2) as $p) {
            $l[] = $p.': '.mb_substr(implode(' · ', self::accionables($p)), 0, 900);
        }

        return 'REVISIÓN AUTOMÁTICA (la persona no ve este mensaje): en tu respuesta nombraste cosas que NO existen en esa pantalla: "'.implode('", "', array_slice($malos, 0, 8)).'". '
            .($l ? 'Lo que sí existe → '.implode(' || ', $l).'. ' : '')
            .'Escribe otra vez la respuesta completa para la persona usando solo nombres que existen. Si lo que pide no se puede hacer ahí, empieza con [SIN_DATO] y díselo con honestidad, sin inventar otro camino. No menciones esta revisión ni pidas disculpas.';
    }

    /** Pantallas del menú que nombra el texto (con mayúscula, como salen en el menú). */
    private static function mencionadas(string $txt): array
    {
        $r = [];
        foreach (array_keys(self::PANTALLAS) as $p) {
            $pos = mb_strpos($txt, $p);
            if ($pos !== false) {
                $r[$p] = $pos;
            }
        }
        asort($r);

        return array_keys($r);
    }

    /** Lo que la respuesta pone en negrita o entre comillas dentro de una instrucción. @return array<string,string> original => plano */
    private static function terminos(string $txt): array
    {
        $r = [];
        $txt = preg_replace('~https?://\S+~u', ' ', $txt);
        foreach (preg_split('/\n+|(?<=[.!?;])\s+/u', $txt) as $frase) {
            if (! preg_match('/\b(clic|click|pulsa|pulse|pulsar|toca|toque|tocar|oprim\w+|presion\w+|bot[oó]n|botones|men[uú]|abre|abra|abrir|entra|entre a|ve a|vaya a|selecciona|seleccione|elige|elija|marca|marque|filtros?|opci[oó]n|casilla|pesta[nñ]a|[ií]cono|usa|use)\b/iu', $frase)) {
                continue;
            }
            preg_match_all('/\*\*(.+?)\*\*|"([^"]{2,60})"|“([^”]{2,60})”|«([^»]{2,60})»/u', $frase, $m, PREG_SET_ORDER);
            foreach ($m as $x) {
                $cual = trim((string) end($x));
                foreach (preg_split('/\s*(?:→|➜|>|›|\||\/|\*\*)\s*/u', $cual) as $parte) {
                    $parte = trim($parte, " \t.,:;¿?¡!()[]\"'“”");
                    $plano = self::plano($parte);
                    // Solo nombres propios de pantalla: empiezan en mayúscula, tienen letras y no son una frase larga, fecha ni valor
                    if ($plano === '' || ! preg_match('/^\P{L}*\p{Lu}/u', $parte) || preg_match('/\d{3,}|\$/u', $parte) || substr_count($plano, ' ') > 6) {
                        continue;
                    }
                    $r[$parte] = $plano;
                }
            }
        }

        return $r;
    }

    /** Nombres del menú de la izquierda (y del menú propio de institutos, conjuntos, consultorios, pedidos...). */
    private static function delMenu(): array
    {
        $r = self::deArchivos('menu', array_merge(
            [resource_path('views/components/navigation-menu.blade.php')],
            glob(resource_path('views/*/_nav.blade.php')) ?: [], glob(resource_path('views/*/_tabs.blade.php')) ?: [], glob(resource_path('views/*/_sub.blade.php')) ?: []
        ))['todos'];
        foreach (array_keys(self::PANTALLAS) as $p) {
            $r[] = self::plano($p);
        }

        return array_merge($r, ['vender', 'separados y abonos', 'productos y servicios', 'mi negocio', 'inventario', 'contactos', 'lp chat', 'editar videos', 'panel', 'mi cuenta y clave', 'cerrar sesion', 'mostrar todo']);
    }

    /** Todos los textos visibles de las plantillas de una pantalla, en plano. */
    private static function etiquetas(string $pantalla): array
    {
        return self::leer($pantalla)['todos'];
    }

    /** Botones, enlaces-botón y campos, tal como se leen. */
    private static function accionables(string $pantalla): array
    {
        return self::leer($pantalla)['botones'];
    }

    private static function leer(string $pantalla): array
    {
        $carpetas = self::PANTALLAS[$pantalla][1];
        $archivos = [];
        foreach ($carpetas as $c) {
            $archivos = array_merge($archivos, glob(resource_path('views/'.$c.'/*.blade.php')) ?: []);
        }

        return self::deArchivos($pantalla, $archivos);
    }

    private static function deArchivos(string $clave, array $archivos): array
    {
        $firma = md5(implode('|', array_map(fn ($f) => $f.@filemtime($f), $archivos)).@filemtime(__FILE__));

        return Cache::remember('mia_pantalla:'.md5($clave).':'.$firma, now()->addDays(7), function () use ($archivos) {
            $todos = $botones = [];
            foreach ($archivos as $f) {
                [$t, $b] = self::extraer((string) @file_get_contents($f));
                $todos = array_merge($todos, $t);
                $botones = array_merge($botones, $b);
            }

            return ['todos' => array_values(array_unique($todos)), 'botones' => array_values(array_unique($botones))];
        });
    }

    /** Saca los textos visibles de una plantilla: [todos en plano, botones y campos como se leen]. */
    private static function extraer(string $s): array
    {
        $s = preg_replace(['/\{\{--.*?--\}\}/s', '/<style\b.*?<\/style>/si', '/<!--.*?-->/s'], ' ', $s);
        $crudos = [];
        // Textos dentro de {{ }}, @php y scripts: 'Todos', "Guardar"...
        preg_match_all('/(?:\{\{|\{!!)(.*?)(?:\}\}|!!\})|@php\b(.*?)@endphp|<script\b[^>]*>(.*?)<\/script>/s', $s, $m);
        foreach (array_merge($m[1], $m[2], $m[3]) as $codigo) {
            preg_match_all('/\'([^\'\n]{2,120})\'|"([^"\n]{2,120})"/u', $codigo, $q);
            foreach (array_filter(array_merge($q[1], $q[2])) as $x) {
                $crudos[] = strip_tags($x);
            }
            preg_match_all('/>([^<>{}\'"]{2,80})</u', $codigo, $q);
            $crudos = array_merge($crudos, $q[1]);
        }
        $html = preg_replace(['/<script\b.*?<\/script>/si', '/@php\b.*?@endphp/s'], ' ', $s);
        $html = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', ' ', $html);
        $html = preg_replace('/@[a-zA-Z]+\s*(\((?:[^()]++|(?1))*\))?/', ' ', $html);
        preg_match_all('/\b(?:title|placeholder|value|aria-label|data-confirm(?:-ok)?)="([^"]{2,120})"/u', $html, $q);
        $crudos = array_merge($crudos, $q[1]);
        $botones = [];
        preg_match_all('/<(button|label|summary|th)\b[^>]*>(.*?)<\/\1>|<a\b[^>]*class="[^"]*(?:btn|bt|nav|tab)[^"]*"[^>]*>(.*?)<\/a>/si', $html, $q, PREG_SET_ORDER);
        foreach ($q as $x) {
            $b = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) end($x)))));
            if (preg_match('/\p{L}{2}/u', $b) && mb_strlen($b) <= 60) {
                $botones[] = $b;
                $crudos[] = $b;
            }
        }
        foreach (preg_split('/<[^>]*>/s', $html) as $x) {
            $crudos[] = $x;
        }
        $todos = [];
        foreach ($crudos as $x) {
            $p = self::plano(html_entity_decode((string) $x));
            if (mb_strlen($p) >= 2 && preg_match('/[a-z]/', $p)) {
                $todos[$p] = true;
            }
        }

        return [array_map('strval', array_keys($todos)), array_values(array_unique($botones))];
    }

    private static function plano(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(Str::ascii($s))));
    }
}

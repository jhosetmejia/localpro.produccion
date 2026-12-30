<?php

namespace App\Support;

use App\Models\Egreso;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 2026-12-30 (Jhoset): Mía le responde a cada negocio con SUS datos (qué se vende más, qué talla, cuánto vendió, qué queda...).
 * Solo se arma lo que tiene que ver con la pregunta, siempre de la tienda actual y solo lo que el usuario puede ver en el panel:
 * ventas y ganancia con "ver-reportes", existencias con "ver-inventario"/"ver-producto", egresos con "ver-egresos-todos", fiados con "usar-creditos".
 * A la IA NUNCA se le mandan nombres, teléfonos ni deudas de clientes: solo totales, productos y nombre de pila de los vendedores.
 */
class MiaDatos
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // Palabras de la pregunta que no son nombres de productos
    private const COMUNES = ['venta', 'vende', 'vendo', 'vendi', 'vendio', 'vendido', 'vendida', 'vendiendo', 'vender', 'talla', 'color', 'producto', 'tienda', 'negocio',
        'cuanto', 'cuanta', 'cual', 'cuale', 'como', 'esta', 'este', 'mejor', 'menos', 'queda', 'quedan', 'tengo', 'tiene', 'hoy', 'ayer', 'semana', 'pasado', 'pasada',
        'vendedor', 'vendedora', 'ganancia', 'inventario', 'stock', 'para', 'todo', 'toda', 'dime', 'quiero', 'necesito', 'puede', 'puedes', 'hacer', 'haga', 'hagas', 'sentido', 'pues',
        'favor', 'porfa', 'hola', 'gracia', 'dinero', 'plata', 'precio', 'unidad', 'cantidad', 'ultimo', 'ultima', 'agotado', 'agotada', 'gasto', 'egreso', 'cliente'];

    private const SIN = 'SIN DATOS EN ESTA PREGUNTA';

    /** ¿Se armaron números para esta pregunta? */
    public static function conDatos(string $texto): bool
    {
        return $texto !== '' && ! str_contains($texto, self::SIN);
    }

    public static function para(User $u, string $mensaje, string $previo = ''): string
    {
        if (! TiendaActual::id()) {
            return '';
        }
        $regla = "DATOS DEL NEGOCIO DE ESTA PERSONA (esto manda sobre lo anterior):\n"
            .'- SÍ puedes responderle con los datos de su negocio: ventas, lo más vendido, tallas, ganancia, existencias, egresos y fiados. Cuando pregunte por ellos, responde TÚ, directo y con el número. '
            .'PROHIBIDO pedirle nombre o celular para eso, o decir que el equipo lo revisa. Si antes en esta charla lo hiciste, corrige y responde ya. '
            .'Usa SOLO los números de aquí abajo, sin calcular ni suponer otros, y di siempre de qué fechas son.';

        $t = self::plano($mensaje.' '.$previo);
        // "¿Cómo registro una venta?" es de pasos; "¿cómo van mis ventas?" o "¿cuánto vendí?" son datos
        $m = self::plano($mensaje);
        $pasos = preg_match('/\b(como|donde|en que parte|abrir|cerrar|crear|cambiar|subir|anular|borrar|eliminar|editar|registrar|agregar|configurar|imprimir|corregir|devolver|poner|quitar|activar|desactivar|instalar|conectar)\b/', $m)
            && ! preg_match('/\bcomo (me |nos |le )?(va|van|voy|vamos|esta|estan|estoy|estuvo|fue|fueron|ando|anda)\b|\b(cuant[oa]s?|cual(es)?|que (producto|talla|color|vend|es lo)\w*|mas vendid\w*|lo que mas)\b/', $m);
        $quiere = fn (string $r) => (bool) preg_match('/\b('.$r.')/', $t);
        $ventas = $quiere('vend|venta|factur|gan[aeo]|utilidad|rentab|talla|color|mejor|promedio|vendedor|report|como (va|voy)');
        $stock = $quiere('qued|stock|exist|inventari|agot|hay |tengo|surtir|pedir|comprar|quiet|rota');
        $gastos = $quiere('egres|gast|gan[aeo]|utilidad|quedo');
        $fiados = $quiere('fia|credito|deben|deuda|cartera');
        if ($pasos || ! ($ventas || $stock || $gastos || $fiados)) {
            return $regla."\n- ".self::SIN." (En esta pregunta no se necesitaron datos. Si pide uno, dile que te pregunte, por ejemplo: \"¿qué es lo que más vendí este mes?\".)";
        }

        $puede = fn (string ...$p) => ($u->es_superadmin ?? false) || collect($p)->contains(fn ($x) => $u->can($x));
        $pro = ($u->es_superadmin ?? false) || Pro::tiene(TiendaActual::tienda());
        [$desde, $hasta, $cuando, $dicho] = self::periodo(self::plano($mensaje), self::plano($previo));
        [$ids, $filtro] = ($ventas || $stock) ? (self::productos(self::plano($mensaje)) ?? self::productos(self::plano($previo)) ?? [null, '']) : [null, ''];

        $l = [$regla];
        if ($ventas || $gastos) {
            if (! $pro) {
                $l[] = '- Los reportes son del plan Pro y este negocio está en el plan Gratis: díselo con amabilidad. Plan: '.route('plan.index');
            } elseif (! $puede('ver-reportes')) {
                $l[] = '- ESTE USUARIO NO TIENE PERMISO para ver ventas totales ni ganancias. No se las des: dile que el dueño se lo puede activar en Usuarios (permiso "Ver reportes").';
            } else {
                array_push($l, ...self::ventas($desde, $hasta, $cuando, $dicho, $ids, $filtro, $quiere('vendedor|quien|emplead'), $puede('ver-egresos-todos')));
            }
        }
        if ($gastos && $pro && $puede('ver-egresos-todos')) {
            array_push($l, ...self::egresos($desde, $hasta, $cuando));
        }
        if ($stock && $puede('ver-inventario', 'ver-producto')) {
            array_push($l, ...self::existencias($ids, $filtro, $pro && $puede('ver-reportes') && $quiere('quiet|rota|no se vend|menos')));
        }
        if ($fiados && $pro && $puede('usar-creditos')) {
            $c = DB::table('creditos')->where('tienda_id', TiendaActual::id())->where('estado', 'activo')
                ->selectRaw('COALESCE(SUM(total-abonado),0) d, COUNT(DISTINCT cliente_nombre) n, COALESCE(SUM(CASE WHEN vence_en < ? THEN total-abonado ELSE 0 END),0) v', [Carbon::today()->toDateString()])->first();
            $l[] = '- Fiados hoy: le deben '.dinero($c->d).' entre '.$c->n.' cliente(s); ya vencido '.dinero($c->v).'. Quién debe se ve en Créditos (fiados): '.route('creditos.index');
        }
        $l[] = '- Si lo que pregunta no está en estos datos, dile qué sí le puedes decir y mándalo a Reportes: '.route('reportes.index').'. No pidas sus datos de contacto por eso.';

        return mb_substr(implode("\n", $l), 0, 4500);
    }

    private static function ventas(Carbon $desde, Carbon $hasta, string $cuando, bool $dicho, ?array $ids, string $filtro, bool $porVendedor, bool $conEgresos): array
    {
        $hoy = Carbon::today();
        $l = ['- Vendido en total (ya sin devoluciones): '.collect([
            'hoy' => [$hoy, $hoy], 'esta semana' => [$hoy->copy()->startOfWeek(), $hoy], 'este mes' => [$hoy->copy()->startOfMonth(), $hoy],
            'el mes pasado' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
        ])->map(function ($r, $n) {
            [$neto, $num] = self::neto($r[0], $r[1]);

            return $n.' '.dinero($neto).' ('.$num.' ventas)';
        })->implode(' · ').'.'];

        [$neto, $num] = self::neto($desde, $hasta);
        $costo = (float) self::items($desde, $hasta)->sum(DB::raw('i.costo*(i.cantidad-COALESCE(d.dev,0))'));
        $gastos = $conEgresos ? (float) self::egresosDe($desde, $hasta)->where('categoria', '!=', 'mercancia')->sum('valor') : 0;
        $l[] = '- '.Str::ucfirst($cuando).': vendió '.dinero($neto).' en '.$num.' ventas; costo de lo vendido '.dinero($costo)
            .($conEgresos ? '; egresos '.dinero($gastos).'; ganancia real '.dinero($neto - $costo - $gastos) : '; ganancia sin restar egresos '.dinero($neto - $costo))
            .($costo <= 0 && $neto > 0 ? '. OJO: sus productos no tienen precio de costo, así que esa ganancia no es real: dile que lo ponga' : '').'.';

        // Lo más vendido; si en esas fechas no hubo y no pidió unas fechas, se mira el último año
        $filas = self::vendido($desde, $hasta, $ids);
        if ($filas->isEmpty() && ! $dicho) {
            [$desde, $cuando] = [$hoy->copy()->subYear(), 'en el último año'];
            $filas = self::vendido($desde, $hasta, $ids);
        }
        $que = $filtro !== '' ? ' de "'.$filtro.'"' : '';
        if ($filas->isEmpty()) {
            $l[] = '- Lo más vendido'.$que.' '.$cuando.': no hubo ventas.';
        } else {
            $suma = fn (Collection $f, string $k) => $f->filter(fn ($x) => trim((string) $x->$k) !== '')->groupBy($k)->map(fn ($g) => (float) $g->sum('u'))->sortDesc();
            $lista = fn (Collection $c, int $n) => $c->take($n)->map(fn ($v, $k) => $k.': '.self::num($v))->implode(', ');
            $l[] = '- LO MÁS VENDIDO'.$que.' '.$cuando.' (unidades, de mayor a menor; ya sin devoluciones):';
            $n = 0;
            foreach ($filas->groupBy('descripcion')->sortByDesc(fn ($g) => $g->sum('u'))->take(10) as $nombre => $g) {
                $tallas = $lista($suma($g, 'talla'), 6);
                $l[] = '  '.(++$n).'. '.$nombre.': '.self::num($g->sum('u')).' unidades, '.dinero($g->sum('m')).($tallas !== '' ? ' (tallas → '.$tallas.')' : '');
            }
            foreach (['talla' => 'Tallas', 'color' => 'Colores'] as $k => $txt) {
                if ($s = $lista($suma($filas, $k), 8)) {
                    $l[] = '- '.$txt.' más vendidos'.$que.' '.$cuando.': '.$s.'.';
                }
            }
        }

        if ($porVendedor) {
            $v = DB::table('pos_ventas as v')->join('users as u', 'u.id', '=', 'v.user_id')->where('v.tienda_id', TiendaActual::id())->where('v.estado', 'pagada')
                ->whereBetween('v.created_at', self::dias($desde, $hasta))->groupBy('u.id', 'u.name')->selectRaw('u.name, SUM(v.total) t, COUNT(*) n')->orderByDesc('t')->limit(8)->get();
            $l[] = '- Por vendedor '.$cuando.' (sin restar devoluciones): '.($v->map(fn ($x) => strtok(trim((string) $x->name), ' ').' '.dinero($x->t).' ('.$x->n.' ventas)')->implode(', ') ?: 'sin ventas').'.';
        }

        return $l;
    }

    private static function egresos(Carbon $desde, Carbon $hasta, string $cuando): array
    {
        $e = self::egresosDe($desde, $hasta)->selectRaw('categoria, SUM(valor) t')->groupBy('categoria')->orderByDesc('t')->get();

        return ['- Egresos '.$cuando.': '.($e->isEmpty() ? 'no hay anotados' : dinero($e->sum('t')).' en total → '.$e->map(fn ($x) => (Egreso::CATEGORIAS[$x->categoria][0] ?? 'Otros').' '.dinero($x->t))->implode(', ')
            .($e->contains('categoria', 'mercancia') ? '. La compra de mercancía no se resta en la ganancia: se descuenta al venderse' : '')).'.'];
    }

    private static function existencias(?array $ids, string $filtro, bool $quietos): array
    {
        $base = fn () => DB::table('producto_variantes as v')->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->where('v.tienda_id', TiendaActual::id())->where('p.tienda_id', TiendaActual::id())->where('v.estado', 1)->where('p.estado', 1)->where('p.es_servicio', false)->where('p.controla_inventario', true);
        $nombre = fn ($x) => $x->nombre.(trim($x->talla.' '.$x->color) !== '' ? ' ('.trim($x->talla.' '.$x->color).')' : '');
        $l = [];
        if ($ids !== null) {
            $f = $base()->whereIn('p.id', $ids)->orderByDesc('v.stock')->get(['p.nombre', 'v.talla', 'v.color', 'v.stock']);
            $l[] = '- EXISTENCIAS HOY de "'.$filtro.'": '.self::num($f->sum('stock')).' unidades en total.'.($f->isEmpty() ? ' No hay productos con inventario.' : '');
            foreach ($f->groupBy('nombre')->take(10) as $n => $g) {
                $l[] = '  · '.$n.': '.$g->take(10)->map(fn ($x) => (trim($x->talla.' '.$x->color) ?: 'quedan').' '.self::num($x->stock))->implode(', ');
            }
        } else {
            $pocos = $base()->whereBetween('v.stock', [0.001, 2])->orderBy('v.stock')->limit(12)->get(['p.nombre', 'v.talla', 'v.color', 'v.stock']);
            $l[] = '- Existencias hoy: '.self::num($base()->sum('v.stock')).' unidades en total; '.$base()->where('v.stock', '<=', 0)->count().' referencias agotadas.';
            if ($pocos->isNotEmpty()) {
                $l[] = '- Se están acabando (quedan 2 o menos): '.$pocos->map(fn ($x) => $nombre($x).' '.self::num($x->stock))->implode(', ').'.';
            }
        }
        if ($quietos) {
            $q = $base()->when($ids !== null, fn ($q) => $q->whereIn('p.id', $ids))->where('v.stock', '>', 0)->where('p.created_at', '<', Carbon::today()->subDays(60))
                ->whereNotExists(fn ($s) => $s->from('pos_venta_items as i')->join('pos_ventas as pv', 'pv.id', '=', 'i.pos_venta_id')->join('producto_variantes as v2', 'v2.id', '=', 'i.producto_variante_id')
                    ->whereColumn('v2.producto_id', 'p.id')->where('pv.estado', 'pagada')->where('pv.created_at', '>=', Carbon::today()->subDays(60)))
                ->groupBy('p.id', 'p.nombre')->selectRaw('p.nombre, SUM(v.stock) s')->orderByDesc('s')->limit(10)->get();
            $l[] = '- Sin una sola venta en los últimos 60 días: '.($q->map(fn ($x) => $x->nombre.' ('.self::num($x->s).')')->implode(', ') ?: 'ninguno').'.';
        }

        return $l;
    }

    /** [vendido menos devoluciones, número de ventas], igual que "Ventas netas" de Reportes. */
    private static function neto(Carbon $desde, Carbon $hasta): array
    {
        $r = self::dias($desde, $hasta);
        $v = DB::table('pos_ventas')->where('tienda_id', TiendaActual::id())->where('estado', 'pagada')->whereBetween('created_at', $r)->selectRaw('COALESCE(SUM(total),0) t, COUNT(*) n')->first();
        $d = (float) DB::table('devoluciones')->where('tienda_id', TiendaActual::id())->whereNull('anulada_en')->whereBetween('created_at', $r)->sum('total');

        return [(float) $v->t - $d, (int) $v->n];
    }

    /** Lo vendido en esas fechas, con lo que se devolvió de cada renglón (d.dev). */
    private static function items(Carbon $desde, Carbon $hasta)
    {
        $dev = DB::table('devolucion_items as di')->join('devoluciones as dv', 'dv.id', '=', 'di.devolucion_id')->whereNull('dv.anulada_en')
            ->where('dv.tienda_id', TiendaActual::id())->groupBy('di.pos_venta_item_id')->selectRaw('di.pos_venta_item_id, SUM(di.cantidad) dev, SUM(di.subtotal) monto');

        return DB::table('pos_venta_items as i')->join('pos_ventas as v', 'v.id', '=', 'i.pos_venta_id')->leftJoinSub($dev, 'd', 'd.pos_venta_item_id', '=', 'i.id')
            ->where('v.tienda_id', TiendaActual::id())->where('v.estado', 'pagada')->whereBetween('v.created_at', self::dias($desde, $hasta));
    }

    private static function vendido(Carbon $desde, Carbon $hasta, ?array $ids): Collection
    {
        return self::items($desde, $hasta)
            ->when($ids !== null, fn ($q) => $q->join('producto_variantes as pv', 'pv.id', '=', 'i.producto_variante_id')->whereIn('pv.producto_id', $ids))
            ->groupBy('i.descripcion', 'i.talla', 'i.color')
            ->selectRaw('i.descripcion, i.talla, i.color, SUM(i.cantidad-COALESCE(d.dev,0)) u, SUM(i.subtotal-COALESCE(d.monto,0)) m')
            ->get()->filter(fn ($x) => (float) $x->u > 0)->values();
    }

    private static function egresosDe(Carbon $desde, Carbon $hasta)
    {
        return DB::table('egresos')->where('tienda_id', TiendaActual::id())->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()]);
    }

    /** Fechas de las que habla: [desde, hasta, cómo decirlo, si la persona las dijo]. Primero lo último que escribió. */
    private static function periodo(string $mensaje, string $previo): array
    {
        $h = Carbon::today();
        foreach ([$mensaje, $previo] as $t) {
            $d = null;
            if (preg_match('/\bmes pasado\b|\bmes anterior\b/', $t)) $d = [$h->copy()->subMonthNoOverflow()->startOfMonth(), $h->copy()->subMonthNoOverflow()->endOfMonth(), 'el mes pasado'];
            elseif (preg_match('/\bsemana pasada\b/', $t)) $d = [$h->copy()->subWeek()->startOfWeek(), $h->copy()->subWeek()->endOfWeek(), 'la semana pasada'];
            elseif (preg_match('/\bano pasado\b|\bano anterior\b/', $t)) $d = [$h->copy()->subYear()->startOfYear(), $h->copy()->subYear()->endOfYear(), 'el año pasado'];
            elseif (preg_match('/\bayer\b/', $t)) $d = [$h->copy()->subDay(), $h->copy()->subDay(), 'ayer'];
            elseif (preg_match('/\b('.implode('|', self::MESES).')\b/', $t, $m)) {
                $i = Carbon::create($h->year, array_search($m[1], self::MESES) + 1, 1);
                if ($i->gt($h)) $i->subYear();
                $d = [$i, $i->copy()->endOfMonth()->min($h), 'en '.$m[1].' de '.$i->year];
            }
            elseif (preg_match('/\b(este mes|del mes|en el mes|mes actual)\b/', $t)) $d = [$h->copy()->startOfMonth(), $h->copy(), 'este mes'];
            elseif (preg_match('/\bsemana\b/', $t)) $d = [$h->copy()->startOfWeek(), $h->copy(), 'esta semana'];
            elseif (preg_match('/\b(este|del|en el|todo el) ano\b/', $t)) $d = [$h->copy()->startOfYear(), $h->copy(), 'este año'];
            elseif (preg_match('/\bhoy\b/', $t)) $d = [$h->copy(), $h->copy(), 'hoy'];
            if ($d) {
                return [$d[0], $d[1], $d[2].' ('.$d[0]->format('d/m/Y').($d[0]->isSameDay($d[1]) ? '' : ' al '.$d[1]->format('d/m/Y')).')', true];
            }
        }

        return [$h->copy()->subDays(29), $h, 'en los últimos 30 días', false];
    }

    /** Productos de la tienda de los que habla el texto, por nombre o categoría, aunque esté mal escrito ("chaqieta"). null = ninguno. */
    private static function productos(string $texto): ?array
    {
        $pide = array_filter(array_unique(self::raices($texto)), fn ($p) => strlen($p) >= 4 && ! in_array($p, self::COMUNES, true) && ! in_array($p, self::MESES, true));
        if (! $pide) {
            return null;
        }
        $cats = DB::table('categoria_producto as cp')->join('categorias as c', 'c.id', '=', 'cp.categoria_id')->join('caracteristicas as k', 'k.id', '=', 'c.caracteristica_id')
            ->join('productos as p', 'p.id', '=', 'cp.producto_id')->where('p.tienda_id', TiendaActual::id())->get(['cp.producto_id', 'k.nombre'])->groupBy('producto_id');
        $deProducto = $vocabulario = [];
        foreach (DB::table('productos')->where('tienda_id', TiendaActual::id())->pluck('nombre', 'id') as $id => $n) {
            $deProducto[$id] = array_flip(self::raices(self::plano($n.' '.(isset($cats[$id]) ? $cats[$id]->pluck('nombre')->implode(' ') : ''))));
            $vocabulario += $deProducto[$id];
        }
        $palabras = [];
        foreach ($pide as $p) {
            $mejor = isset($vocabulario[$p]) ? $p : null;
            $tope = strlen($p) >= 8 ? 2 : (strlen($p) >= 5 ? 1 : 0);
            foreach ($mejor || ! $tope ? [] : array_keys($vocabulario) as $v) {
                $v = (string) $v;
                if (strlen($v) >= 4 && ($d = levenshtein($p, $v)) <= $tope) {
                    [$mejor, $tope] = [$v, $d - 1];
                    if ($tope < 0) break;
                }
            }
            if ($mejor !== null) $palabras[$mejor] = true;
        }
        if (! $palabras) {
            return null;
        }
        // Se quedan los que cumplen más palabras: "chaqueta dama" no trae las de hombre
        $puntos = array_filter(array_map(fn ($d) => count(array_intersect_key($palabras, $d)), $deProducto));
        $ids = array_keys($puntos, max($puntos), true);

        return [$ids, implode(' ', array_keys($palabras))];
    }

    private static function raices(string $plano): array
    {
        return array_map(fn ($p) => strlen($p) > 4 ? preg_replace('/s$/', '', $p) : $p, preg_split('/ +/', $plano, -1, PREG_SPLIT_NO_EMPTY));
    }

    private static function plano(string $t): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(Str::ascii($t))));
    }

    private static function dias(Carbon $desde, Carbon $hasta): array
    {
        return [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()];
    }

    private static function num($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    }
}

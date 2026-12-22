<?php

namespace App\Support;

use App\Models\PagoSuscripcion;
use App\Models\Plan;
use App\Models\Tienda;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 2026-12-21 (Jhoset): meta de 100 ventas entre diciembre de 2026 y enero de 2027.
 * Panel del súper administrador: cuántas van, cuántas faltan por día y a quién escribirle hoy
 * (negocios en prueba o recién vencidos, según lo que ya hicieron en el sistema). No envía nada solo: abre WhatsApp.
 */
class Meta100
{
    public const DESDE = '2026-12-01';
    public const HASTA = '2027-01-31';
    public const META = 100;
    public const FESTIVOS = ['2026-12-08', '2026-12-25', '2027-01-01', '2027-01-11'];

    /** No venden productos por la caja: su avance no se mide con productos ni ventas. */
    public const SIN_CAJA = ['funeraria', 'eventos', 'contable', 'conjunto', 'odontologia', 'consultorio', 'instituto'];

    public static function vigente(): bool
    {
        return today()->between(Carbon::parse(self::DESDE), Carbon::parse(self::HASTA));
    }

    /** Días de trabajo que quedan (lunes a sábado, sin festivos), contando hoy. */
    public static function diasHabiles(): int
    {
        $n = 0;
        for ($d = today(); $d->lte(Carbon::parse(self::HASTA)); $d = $d->copy()->addDay()) {
            if (!$d->isSunday() && !in_array($d->toDateString(), self::FESTIVOS, true)) $n++;
        }
        return $n;
    }

    public static function resumen(): array
    {
        $desde = Carbon::parse(self::DESDE);
        // Negocios distintos con un pago real aprobado en estas fechas (sin pagos de prueba ni planes de creador)
        $ventas = PagoSuscripcion::where('estado', 'aprobado')->where('monto', '>', 0)
            ->where('referencia', 'not like', PagoSuscripcion::PREFIJO_PRUEBA . '%')
            ->whereBetween('created_at', [$desde, Carbon::parse(self::HASTA)->endOfDay()])
            ->whereNotIn('plan_id', Plan::whereIn('nombre', Plan::CREADOR_PLANES)->pluck('id'))
            ->distinct()->count('tienda_id');
        $faltan = max(0, self::META - $ventas);
        $dias = self::diasHabiles();
        return [
            'meta' => self::META, 'ventas' => $ventas, 'faltan' => $faltan, 'dias' => $dias,
            'porDia' => $dias ? round($faltan / $dias, 1) : $faltan,
            'registros' => Tienda::where('created_at', '>=', $desde)->count(),
            'porOrigen' => Tienda::where('created_at', '>=', $desde)->whereNotNull('origen')->selectRaw('origen, count(*) n')
                ->groupBy('origen')->orderByDesc('n')->limit(6)->pluck('n', 'origen')->all(),
        ];
    }

    /** Negocios en prueba (o vencidos hace 45 días o menos) con el mensaje que les toca. Primero los más cerca de pagar. */
    public static function porEscribir(int $max = 30): Collection
    {
        $tiendas = Tienda::with('plan')->where('estado', 'activa')->whereNotNull('plan_vence')
            ->whereBetween('plan_vence', [today()->subDays(45), today()->addDays(75)])
            ->whereDoesntHave('usuarios', fn ($u) => $u->where('es_superadmin', true))
            ->where(fn ($q) => $q->whereNull('tipo_negocio')->orWhere('tipo_negocio', '<>', 'creador'))
            ->whereNotNull('telefono')->where('telefono', '<>', '')->get()
            ->filter(fn ($t) => AvisosPlan::esPrueba($t));
        $ids = $tiendas->pluck('id');
        $productos = DB::table('productos')->whereIn('tienda_id', $ids)->selectRaw('tienda_id, count(*) n')->groupBy('tienda_id')->pluck('n', 'tienda_id');
        $ventas = DB::table('pos_ventas')->whereIn('tienda_id', $ids)->where('estado', 'pagada')->selectRaw('tienda_id, count(*) n')->groupBy('tienda_id')->pluck('n', 'tienda_id');

        return $tiendas->map(function ($t) use ($productos, $ventas) {
            $np = (int) ($productos[$t->id] ?? 0);
            $nv = (int) ($ventas[$t->id] ?? 0);
            $quedan = (int) today()->diffInDays($t->plan_vence, false);
            $edad = (int) $t->created_at->copy()->startOfDay()->diffInDays(today());
            [$orden, $etapa, $msg] = self::etapa($t, $np, $nv, $quedan, $edad);
            $tel = preg_replace('/\D/', '', Paises::datos($t->pais)['indicativo'] . ltrim(preg_replace('/\D/', '', $t->telefono), '0'));
            return (object) ['tienda' => $t, 'orden' => $orden, 'etapa' => $etapa, 'productos' => $np, 'ventas' => $nv, 'quedan' => $quedan,
                'enlace' => 'https://wa.me/' . $tel . '?text=' . rawurlencode($msg)];
        })->filter(fn ($x) => $x->orden > 0)->sortBy([['orden', 'asc'], ['ventas', 'desc'], ['quedan', 'asc']])->take($max)->values();
    }

    /** @return array{0:int,1:string,2:string} orden (0 = hoy no hace falta escribirle), etapa y mensaje */
    public static function etapa(Tienda $t, int $productos, int $ventas, int $quedan, int $edad): array
    {
        $hola = 'Hola, le escribo de LocalPro por ' . $t->nombre . '. ';
        $vence = $t->plan_vence->locale('es')->isoFormat('D [de] MMMM');
        $llevan = $ventas === 1 ? 'Ya registró 1 venta' : "Ya registró $ventas ventas";
        if ($quedan < 0 && in_array($t->tipo_negocio, self::SIN_CAJA, true)) {
            return [1, 'Vencido', $hola . "Su prueba terminó el $vence. ¿Quiere seguir? Le ayudo con las dudas y le envío el enlace para activar su plan."];
        }
        if ($quedan < 0) {
            return $ventas > 0
                ? [1, 'Vencido, sí lo usó', $hola . "$llevan en el sistema y su prueba terminó el $vence. ¿Quiere seguir? Le envío el enlace para activar su plan."]
                : [5, 'Vencido, no lo usó', $hola . "Su prueba terminó el $vence y vimos que no alcanzó a usarlo. ¿Qué le faltó? Si quiere, le ayudo a dejarlo listo."];
        }
        if (in_array($t->tipo_negocio, self::SIN_CAJA, true)) {
            if ($quedan <= 7) {
                return [2, 'Por terminar la prueba', $hola . "Su prueba va hasta el $vence. ¿Cómo le ha ido con el sistema? Si activa su plan ahora, los días gratis que le quedan se suman."];
            }
            return $edad >= 3 ? [4, 'Preguntarle cómo va', $hola . '¿Cómo le ha ido con el sistema? Si quiere, en 10 minutos le muestro lo que le sirve para su negocio.'] : [0, 'Va bien', ''];
        }
        if ($ventas > 0 && ($quedan <= 7 || $edad >= 7)) {
            return [2, 'Listo para ofrecerle el plan', $hola . "$llevan en el sistema. Su prueba va hasta el $vence. Si activa su plan ahora, no pierde los días gratis que le quedan: se suman. ¿Le envío el enlace?"];
        }
        if ($productos === 0 && $edad >= 1) {
            return [3, 'Sin productos', $hola . '¿Le ayudo a subir sus primeros 3 productos? Son 10 minutos y queda listo para vender desde el celular.'];
        }
        if ($ventas === 0 && $edad >= 3) {
            return [4, 'Sin su primera venta', $hola . 'Ya tiene productos en el sistema. ¿Hacemos juntos su primera venta? Es un momento y le muestro cómo ver lo que gana.'];
        }
        return [0, 'Va bien', ''];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Asesor;
use App\Models\Comision;
use App\Models\Tienda;
use Illuminate\Http\Request;

// Panel de la red comercial (asesores y líderes). No tiene caja ni ventas: solo sus negocios, su red y sus comisiones.
class asesorPanelController extends Controller
{
    public function index(Request $request)
    {
        $yo = $request->attributes->get('asesor')->load('user', 'padre.user');
        $ids = array_keys($yo->arbolVisible());
        // Sus sumas van en su moneda (Venezuela: dólares o bolívares). Cada comisión guarda la moneda en que se generó
        // y se pasa a la suya con las tasas del panel (por si Venezuela cambió de moneda).
        $moneda = $yo->moneda;
        $comisiones = Comision::where('asesor_id', $yo->id);
        $suma = fn ($q) => \App\Support\Moneda::sumar($q, 'monto', $moneda);
        $negocios = Tienda::with('plan')->where('asesor_id', $yo->id)->latest()->get();

        // ----- Mis ganancias del mes (motivación: meta = salario mínimo) -----
        $cfg = \App\Support\Comisiones::valores($moneda);
        $porVenta = (float) $cfg['nueva']['venta'];
        $salario = \App\Support\Comisiones::salario($moneda);
        $mes = $suma((clone $comisiones)->where('estado', '<>', 'anulada')->where('created_at', '>=', now()->startOfMonth()));
        $ventasMes = (int) (clone $comisiones)->where('estado', '<>', 'anulada')->where('concepto', 'venta')->where('tipo', 'nueva')->where('created_at', '>=', now()->startOfMonth())->count();
        $diasMes = now()->daysInMonth; $hoy = now()->day;
        $faltan = max(0, $salario - $mes);
        $ganancias = [
            'mes' => $mes,
            'ventasMes' => $ventasMes,
            'meta' => $salario,
            'avance' => $salario > 0 ? min(100, round($mes / $salario * 100)) : 0,
            'faltan' => $faltan,
            'ventasFaltan' => $porVenta > 0 ? (int) ceil($faltan / $porVenta) : 0,
            'porVenta' => $porVenta,
            'proyeccion' => $hoy > 0 ? round($mes / $hoy * $diasMes, \App\Support\Moneda::esExtranjera($moneda) ? 0 : -3) : 0,
            'diasRestantes' => $diasMes - $hoy,
            'anio' => $suma((clone $comisiones)->where('estado', '<>', 'anulada')->where('created_at', '>=', now()->startOfYear())),
        ];

        // Lo que ya ganó por cada negocio, y quiénes ya pagaron (los pagos de prueba no cuentan)
        $porNegocio = Comision::where('asesor_id', $yo->id)->where('estado', '<>', 'anulada')
            ->selectRaw("tienda_id, MAX(moneda) moneda, SUM(monto) total, SUM(CASE WHEN estado = 'pendiente' THEN monto ELSE 0 END) pendiente")
            ->groupBy('tienda_id')->get()->keyBy('tienda_id');
        $real = fn ($q) => $q->dePlan()->where('estado', 'aprobado')->where('monto', '>', 0)
            ->where('referencia', 'not like', \App\Models\PagoSuscripcion::PREFIJO_PRUEBA . '%');
        $pagaron = $real(\App\Models\PagoSuscripcion::whereIn('tienda_id', $negocios->pluck('id')))->pluck('tienda_id')->unique()->flip();

        // Pagos de los últimos 7 días de SUS negocios, con lo que usted ganó en cada uno
        $recientes = $real(\App\Models\PagoSuscripcion::with(['tienda:id,nombre,asesor_id', 'plan:id,nombre'])
            ->whereIn('tienda_id', $negocios->pluck('id'))
            ->where('updated_at', '>=', now()->subDays(7)))->latest('updated_at')->take(5)->get()
            ->each(fn ($p) => $p->mi_comision = (float) Comision::where('pago_suscripcion_id', $p->id)->where('asesor_id', $yo->id)->where('estado', '<>', 'anulada')->sum('monto'));

        // Lo que gana por cada negocio que aún no paga, en la moneda en que ese negocio paga
        $porVentaNegocio = fn ($t) => (float) \App\Support\Comisiones::valores($t->moneda_cobro)['nueva']['venta'];

        return view('asesor.index', [
            'porVentaNegocio' => $porVentaNegocio,
            'ganancias' => $ganancias,
            'porNegocio' => $porNegocio,
            'pagaron' => $pagaron,
            'recientes' => $recientes,
            'yo' => $yo,
            'negocios' => $negocios,
            'resumen' => [
                'pendiente' => $suma((clone $comisiones)->where('estado', 'pendiente')),
                'pagada' => $suma((clone $comisiones)->where('estado', 'pagada')),
                'mes' => $mes,
                'equipo' => count($ids) - 1,
                'negociosRed' => Tienda::whereIn('asesor_id', $ids)->count(),
            ],
            'porVencer' => Tienda::where('asesor_id', $yo->id)->whereNotNull('plan_vence')
                ->whereBetween('plan_vence', [today()->subDays(15), today()->addDays(30)])->orderBy('plan_vence')->get(),
            'ultimas' => Comision::with('tienda:id,nombre')->where('asesor_id', $yo->id)->latest()->take(8)->get(),
            'aspirantes' => Asesor::with('user:id,name,email,telefono')->where('reclutado_por', $yo->id)->where('estado', 'pendiente')->latest()->get(),
            'enCurso' => Asesor::with('user:id,name,telefono')->where('reclutado_por', $yo->id)->where('estado', 'capacitacion')->latest()->get(),
            'sumados' => Asesor::with('user:id,name,telefono')->where('reclutado_por', $yo->id)->where('estado', 'activo')->latest()->take(30)->get(),
            'progreso' => \App\Support\RedComercial::progreso($yo),
            'gratisUsado' => \App\Support\NegocioGratis::usado($yo),
            'gratisPuede' => \App\Support\NegocioGratis::puede($yo),
            'gratisOpciones' => \App\Support\NegocioGratis::puede($yo) ? \App\Support\NegocioGratis::opciones($yo) : collect(),
        ]);
    }

    // Beneficio del asesor activo: un negocio propio gratis por un año
    public function negocioGratis(Request $request)
    {
        $datos = $request->validate(['tienda_id' => 'required|integer'], ['tienda_id.required' => 'Elija el negocio.', 'tienda_id.integer' => 'Elija el negocio.']);
        $error = \App\Support\NegocioGratis::activar($request->attributes->get('asesor'), (int) $datos['tienda_id']);
        return $error
            ? redirect()->route('asesor.index')->withErrors($error)
            : redirect()->route('asesor.index')->with('success', '🎁 ¡Listo! Su negocio quedó con un año gratis de LocalPro.');
    }

    public function red(Request $request)
    {
        $yo = $request->attributes->get('asesor');
        // Su gente de abajo + la que sumó con su enlace (aunque esté con su líder o haciendo el curso)
        $arbol = $yo->arbolVisible();
        $ids = array_keys($arbol);
        $gente = Asesor::with('user:id,name,telefono')->whereIn('id', $ids)->get();
        $negocios = Tienda::with('plan:id,nombre')->whereIn('asesor_id', $ids)->orderBy('nombre')->get()->groupBy('asesor_id');

        return view('asesor.red', [
            'yo' => $yo,
            'raices' => $gente->where('id', $yo->id),
            'hijos' => $gente->where('id', '<>', $yo->id)->groupBy(fn ($a) => $arbol[$a->id]),
            'negocios' => $negocios,
            'total' => $negocios->flatten()->count(),
        ]);
    }

    public function comisiones(Request $request)
    {
        $yo = $request->attributes->get('asesor');
        $lista = Comision::with('tienda:id,nombre')->where('asesor_id', $yo->id)
            ->when($request->estado, fn ($q, $e) => $q->where('estado', $e))
            ->latest()->paginate(30)->withQueryString();
        return view('asesor.comisiones', ['yo' => $yo, 'lista' => $lista, 'estado' => $request->estado]);
    }
}

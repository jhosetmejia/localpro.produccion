<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\PosVenta;
use App\Models\PosVentaCorreccion;
use App\Models\Separado;
use App\Models\Tienda;
use App\Models\Tiquetera;
use App\Support\Dian\Impuestos;
use App\Support\TiendaActual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Corregir venta (error al digitar): el administrador baja la cantidad de productos que se registraron de más
 * y/o corrige el precio (ej. se vendió en $150.000 y se digitó $125.000),
 * aunque la caja de ese día ya esté cerrada. Todo cuadra solo:
 * - Los productos vuelven al inventario (movimiento "correccion").
 * - Se recalculan subtotal, descuento, total, IVA y ganancia de la venta (los reportes salen de ahí).
 * - Se baja el pago (por defecto el efectivo) y la caja de ese día recalcula total de ventas, efectivo esperado
 *   y diferencia (el faltante que dejó el error desaparece). No mueve plata de la caja de hoy.
 * - Queda el registro de quién corrigió, cuándo y por qué.
 */
class correccionVentaController extends Controller
{
    public static function esAdmin(): bool
    {
        $u = Auth::user();
        return (bool) ($u && ($u->es_superadmin || $u->hasAnyRole(['dueno', 'administrador'])));
    }

    // El cajero puede cambiar solo la forma de pago de las ventas de SU caja mientras esté abierta (el dueño recibe el aviso)
    public static function cajeroPuedeCambiarPago(PosVenta $venta): bool
    {
        if (self::esAdmin() || !$venta->caja_id || $venta->estado !== 'pagada') return false;
        $caja = Caja::abiertaDe(Auth::id());
        return $caja && (int) $caja->id === (int) $venta->caja_id;
    }

    // true = admin (corrige todo) · false = cajero (solo forma de pago) · 403 si no puede
    private function permiso(PosVenta $venta): bool
    {
        if (self::esAdmin()) return true;
        abort_unless(self::cajeroPuedeCambiarPago($venta), 403, 'Solo el dueño o el administrador puede corregir ventas. El cajero puede cambiar la forma de pago solo en las ventas de su caja abierta.');
        return false;
    }

    // Por qué no se puede corregir esta venta (null = sí se puede)
    public static function bloqueo(PosVenta $venta): ?string
    {
        if ($venta->estado !== 'pagada') return ($sep = $venta->paso_a_separado) ? 'Esta venta ya se pasó al separado ' . $sep['separado_numero'] . '.' : 'Esta venta está anulada.';
        $doc = $venta->documento;
        if ($doc && $doc->estado !== 'rechazado') return 'Esta venta salió como documento electrónico ante la DIAN: corríjala con una devolución (genera la nota crédito).';
        if (Devolucion::vigentes()->where('pos_venta_id', $venta->id)->exists()) return 'Esta venta ya tiene devoluciones: no se puede corregir.';
        if (Separado::where('pos_venta_id', $venta->id)->exists()) return 'Esta venta viene de un separado: no se puede corregir aquí.';
        if (\App\Models\Credito::where('pos_venta_id', $venta->id)->where('estado', '<>', 'anulado')->exists()) return 'Esta venta quedó fiada: no se puede corregir aquí. Haga la devolución de lo que sobró (se descuenta de lo que debe) o anúlela si la caja sigue abierta.';
        if (class_exists(Alquiler::class) && Alquiler::where('pos_venta_id', $venta->id)->exists()) return 'Esta venta viene de un alquiler: no se puede corregir aquí.';
        return null;
    }

    // Por qué no se puede pasar esta venta a separado (null = sí se puede)
    public static function bloqueoSeparado(PosVenta $venta): ?string
    {
        if ($b = self::bloqueo($venta)) return $b;
        if (Pedido::where('pos_venta_id', $venta->id)->exists()) return 'Esta venta viene de un pedido: no se puede pasar a separado.';
        if (Tiquetera::where('pos_venta_id', $venta->id)->exists()) return 'Esta venta es de una tiquetera: no se puede pasar a separado.';
        foreach ($venta->pagos as $p) {
            if (($p->moneda ?? null) === 'VES') return 'Esta venta se pagó en bolívares: no se puede pasar a separado.';
            if ($p->metodo && ($p->metodo->es_credito || $p->metodo->interno)) return 'Esta venta se pagó con "' . $p->metodo->nombre . '": no se puede pasar a separado.';
        }
        return null;
    }

    // Métodos a los que se puede cambiar un pago (en pesos, no crédito)
    public static function metodosCambio()
    {
        $q = MetodoPago::activos();
        if (\Illuminate\Support\Facades\Schema::hasColumn('metodos_pago', 'moneda')) $q->where(fn ($w) => $w->whereNull('moneda')->orWhere('moneda', 'COP'));
        return $q->get(['id', 'nombre', 'es_efectivo']);
    }

    public function create(PosVenta $venta)
    {
        $soloPago = !$this->permiso($venta);
        $venta->load(['items', 'pagos.metodo', 'caja.user:id,name', 'user:id,name', 'correcciones.user:id,name']);
        return view('pos.corregir', ['venta' => $venta, 'bloqueo' => self::bloqueo($venta), 'metodos' => self::metodosCambio(), 'soloPago' => $soloPago,
            // La opción "Fue un separado" sale si el negocio maneja separados (solo dueño o administrador)
            'verSeparado' => !$soloPago && (TiendaActual::tienda()?->enMenu('separados') ?? true),
            'bloqueoSeparado' => $soloPago ? null : self::bloqueoSeparado($venta)]);
    }

    /**
     * La venta en realidad fue un separado: se anula la venta y se crea el separado con la MISMA fecha, vendedor y caja.
     * - Los productos siguen por fuera del inventario disponible (guardados para el cliente).
     * - Lo que pagó queda como abono en la caja de ese día; si ya está cerrada, se recalcula el cierre.
     */
    public function pasarASeparado(Request $request, PosVenta $venta)
    {
        abort_unless(self::esAdmin(), 403, 'Solo el dueño o el administrador puede pasar una venta a separado.');
        $d = $request->validate([
            'cantidades' => 'required|array',
            'cantidades.*' => 'nullable|numeric|min:0',
            'precios' => 'required|array',
            'precios.*' => 'nullable|numeric|min:0|max:999999999',
            'descuento' => 'nullable|numeric|min:0|max:999999999',
            'cliente_id' => 'nullable|integer',
            'cliente_nombre' => 'required|string|min:2|max:80',
            'cliente_telefono' => 'nullable|string|max:20',
            'cliente_correo' => 'nullable|email|max:120',
            'abonos' => 'nullable|array',
            'abonos.*' => 'required|numeric|min:0|max:999999999',
            'metodos' => 'nullable|array',
            'metodos.*' => 'nullable|integer',
            'vence_en' => 'nullable|date|after_or_equal:' . $venta->created_at->toDateString(),
            'motivo' => 'nullable|string|max:255',
        ], [
            'cliente_nombre.required' => 'Escriba el nombre del cliente que separó.',
            'abonos.*.required' => 'Escriba cuánto abonó el cliente ese día (0 si no abonó).',
            'vence_en.after_or_equal' => 'El plazo no puede ser antes del día en que se hizo el separado.',
        ]);

        $res = DB::transaction(function () use ($venta, $d) {
            Tienda::whereKey(TiendaActual::id())->lockForUpdate()->first(); // numeración de separados y abonos
            $venta = PosVenta::with(['items.variante.producto', 'pagos.metodo', 'documento'])->whereKey($venta->id)->lockForUpdate()->first();
            if ($b = self::bloqueoSeparado($venta)) throw ValidationException::withMessages(['cantidades' => $b]);

            $caja = $venta->caja_id ? Caja::whereKey($venta->caja_id)->lockForUpdate()->first() : null;
            $esperadoAntes = $caja ? $caja->efectivoEsperado() : null;
            $fecha = $venta->created_at->copy();

            // 1) Qué se separó y en cuánto
            $lineas = [];
            foreach ($venta->items as $item) {
                $cant = round((float) ($d['cantidades'][$item->id] ?? $item->cantidad), 3);
                if ($cant > (float) $item->cantidad + 0.0001) throw ValidationException::withMessages(['cantidades' => 'Solo se puede bajar la cantidad. Para separar más, haga otro separado.']);
                if ($cant <= 0) continue;
                $precio = round((float) ($d['precios'][$item->id] ?? $item->precio), 2);
                if ($precio <= 0) throw ValidationException::withMessages(['cantidades' => 'El precio de "' . $item->descripcion . '" debe ser mayor a $0.']);
                $lineas[] = ['item' => $item, 'cantidad' => $cant, 'precio' => $precio, 'subtotal' => round($cant * $precio, 2)];
            }
            if (!$lineas) throw ValidationException::withMessages(['cantidades' => 'Deje al menos un producto en el separado.']);
            $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);
            $total = round($subtotal - min((float) ($d['descuento'] ?? 0), $subtotal), 2);

            // 2) Lo que de verdad abonó con cada pago
            $validos = self::metodosCambio()->keyBy('id');
            $abonos = [];
            foreach ($venta->pagos as $p) {
                $monto = round((float) ($d['abonos'][$p->id] ?? 0), 2);
                if ($monto <= 0) continue;
                $m = (int) ($d['metodos'][$p->id] ?? 0) ?: (int) $p->metodo_pago_id;
                if ($m !== (int) $p->metodo_pago_id && !$validos->has($m)) throw ValidationException::withMessages(['abonos' => 'Ese método de pago no está disponible.']);
                $abonos[] = ['monto' => $monto, 'metodo' => $m];
            }
            $abonado = round(array_sum(array_column($abonos, 'monto')), 2);
            if ($abonado > $total + 0.004) throw ValidationException::withMessages(['abonos' => 'El abono no puede ser mayor que el total del separado (' . dinero($total) . ').']);

            // 3) El separado, con la fecha y el vendedor de la venta
            $tel = preg_replace('/\D/', '', (string) ($d['cliente_telefono'] ?? ''));
            $sep = Separado::create([
                'numero' => 'SEP-' . str_pad((string) (Separado::count() + 1), 6, '0', STR_PAD_LEFT),
                'cliente_id' => Cliente::whereKey($d['cliente_id'] ?? 0)->value('id'),
                'cliente_nombre' => trim($d['cliente_nombre']),
                'cliente_telefono' => $tel ?: null,
                'cliente_correo' => trim((string) ($d['cliente_correo'] ?? '')) ?: null,
                'user_id' => $venta->user_id,
                'total' => $total, 'abonado' => 0, 'estado' => 'activo',
                'vence_en' => $d['vence_en'] ?? null,
                'nota' => 'Se había registrado como la venta ' . $venta->numero,
            ]);
            foreach ($lineas as $l) {
                $sep->items()->create([
                    'producto_variante_id' => $l['item']->producto_variante_id, 'descripcion' => mb_substr($l['item']->descripcion, 0, 120),
                    'talla' => $l['item']->talla, 'color' => $l['item']->color,
                    'cantidad' => $l['cantidad'], 'precio' => $l['precio'], 'subtotal' => $l['subtotal'],
                ]);
            }

            // 4) Inventario: vuelve lo vendido y sale lo separado (queda el rastro de los dos movimientos)
            foreach ($venta->items as $item) {
                if ($item->variante && $item->variante->controla) $item->variante->moverStock((float) $item->cantidad, 'correccion', $venta->numero, 'La venta era un separado: pasó a ' . $sep->numero);
            }
            foreach ($lineas as $l) {
                $v = $l['item']->variante;
                if ($v && $v->controla) $v->moverStock(-$l['cantidad'], 'separado', $sep->numero, 'Viene de la venta ' . $venta->numero);
            }

            // 5) La venta deja de contar y los abonos entran a la caja de ese día
            $venta->update(['estado' => 'anulada', 'anulada_en' => now(), 'anulada_por' => Auth::id(), 'corregida_en' => now()]);
            $ultimo = null;
            foreach ($abonos as $a) {
                $ultimo = separadoController::registrarAbono($sep, $a['monto'], $a['metodo'], $caja?->id, 'Abono inicial');
                $ultimo->forceFill(['user_id' => $venta->user_id, 'created_at' => $fecha, 'updated_at' => $fecha])->save();
            }
            $sep->forceFill(['created_at' => $fecha, 'updated_at' => $fecha])->save();

            // 6) Si la caja de ese día ya está cerrada, se recalcula el cierre (lo contado no cambia)
            $esperadoDespues = null;
            if ($caja) {
                $caja->refresh();
                $esperadoDespues = $caja->efectivoEsperado();
                if ($caja->estado === 'cerrada') {
                    $caja->update([
                        'total_ventas' => (float) $caja->ventas()->where('estado', 'pagada')->sum('total'),
                        'efectivo_esperado' => $esperadoDespues,
                        'diferencia' => $caja->diferencia !== null ? round((float) $caja->diferencia + ((float) $esperadoAntes - $esperadoDespues), 2) : null,
                    ]);
                }
            }

            PosVentaCorreccion::create([
                'tienda_id' => TiendaActual::id(), 'pos_venta_id' => $venta->id, 'caja_id' => $caja?->id, 'user_id' => Auth::id(),
                'total_antes' => (float) $venta->total, 'total_despues' => 0,
                'esperado_antes' => $esperadoAntes, 'esperado_despues' => $esperadoDespues,
                'detalle' => ['tipo' => 'separado', 'separado_id' => $sep->id, 'separado_numero' => $sep->numero, 'total' => $total, 'abonado' => $abonado],
                'motivo' => trim((string) ($d['motivo'] ?? '')) ?: 'Era un separado, no una venta',
            ]);

            return ['sep' => $sep, 'abono' => $ultimo?->id, 'caja' => $caja?->fresh()];
        }, 3);

        $s = $res['sep'];
        $msg = '✅ La venta ' . $venta->numero . ' ahora es el separado ' . $s->numero . ' con fecha ' . $s->created_at->format('d/m/Y') . '. Abonó ' . dinero($s->abonado) . ' y le falta ' . dinero($s->saldo) . '.';
        if ($res['caja'] && $res['caja']->estado === 'cerrada' && $res['caja']->diferencia !== null) {
            $dif = (float) $res['caja']->diferencia;
            $msg .= ' La caja de ese día ' . (abs($dif) < 0.01 ? 'quedó cuadrada.' : ($dif < 0 ? 'quedó con faltante de ' . dinero(abs($dif)) . '.' : 'quedó con sobrante de ' . dinero($dif) . '.'));
        }
        return redirect()->route('separados.show', $s)->with('success', $msg)->with('abono_nuevo', $res['abono']);
    }

    public function store(Request $request, PosVenta $venta)
    {
        $soloPago = !$this->permiso($venta);
        $datos = $request->validate([
            'cantidades' => $soloPago ? 'nullable|array' : 'required|array',
            'cantidades.*' => 'nullable|numeric|min:0',
            'precios' => 'nullable|array',
            'precios.*' => 'nullable|string|max:20',
            'pago_id' => 'nullable|integer',
            'metodos' => 'nullable|array',
            'metodos.*' => 'nullable|integer',
            'motivo' => 'required|string|min:3|max:255',
        ], ['motivo.required' => 'Escriba el motivo de la corrección (ej. "se digitaron 2 de más").']);
        // El cajero solo cambia la forma de pago: productos y precios quedan como están
        if ($soloPago) { $datos['cantidades'] = []; $datos['precios'] = []; }

        $res = DB::transaction(function () use ($venta, $datos, $soloPago) {
            $venta = PosVenta::with(['items.variante', 'pagos.metodo', 'documento'])->whereKey($venta->id)->lockForUpdate()->first();
            if ($b = self::bloqueo($venta)) throw ValidationException::withMessages(['cantidades' => $b]);

            $caja = $venta->caja_id ? Caja::whereKey($venta->caja_id)->lockForUpdate()->first() : null;
            $esperadoAntes = $caja ? $caja->efectivoEsperado() : null;
            $totalAntes = (float) $venta->total;

            // 1) Productos: la cantidad solo se baja (digitada de más); el precio se puede subir o bajar
            $cambios = [];
            foreach ($venta->items as $item) {
                if (!array_key_exists($item->id, $datos['cantidades'])) continue;
                $nueva = round((float) $datos['cantidades'][$item->id], 3);
                $antes = (float) $item->cantidad;
                $precioAntes = (float) $item->precio;
                $txt = $datos['precios'][$item->id] ?? null;
                $precioNuevo = ($txt === null || trim($txt) === '') ? $precioAntes : (float) preg_replace('/\D/', '', $txt);
                if ($nueva > $antes + 0.0001) {
                    throw ValidationException::withMessages(['cantidades' => 'Solo se puede bajar la cantidad. Para vender más, haga una venta nueva.']);
                }
                if ($nueva > 0 && $precioNuevo <= 0) {
                    throw ValidationException::withMessages(['cantidades' => 'El precio real de "' . $item->descripcion . '" debe ser mayor a $0.']);
                }
                if (abs($nueva - $antes) < 0.0001 && abs($precioNuevo - $precioAntes) < 0.5) continue;
                $quita = round($antes - $nueva, 3);
                if ($quita > 0 && $item->variante && $item->variante->controla) {
                    $item->variante->moverStock($quita, 'correccion', $venta->numero, 'Corrección de venta por error al digitar');
                }
                $cambios[] = ['producto' => trim($item->descripcion . ' ' . ($item->talla ? 'T.' . $item->talla : '') . ' ' . ($item->color ?: '')),
                    'antes' => $antes, 'despues' => $nueva, 'precio' => $precioAntes, 'precio_despues' => $precioNuevo];
                if ($nueva <= 0) $item->delete();
                else $item->update(['cantidad' => $nueva, 'precio' => $precioNuevo, 'subtotal' => round($nueva * $precioNuevo, 2)]);
            }
            // Cambio de método de pago (ej. se registró en Efectivo y fue Transferencia)
            $validos = self::metodosCambio()->keyBy('id');
            $cambiosMetodo = [];
            foreach ($venta->pagos as $p) {
                $m = (int) ($datos['metodos'][$p->id] ?? 0);
                if (!$m || $m === (int) $p->metodo_pago_id || ($p->moneda ?? null) === 'VES') continue;
                if (!$validos->has($m)) throw ValidationException::withMessages(['cantidades' => 'Ese método de pago no está disponible.']);
                $cambiosMetodo[$p->id] = $m;
            }
            if ($soloPago && !$cambiosMetodo) throw ValidationException::withMessages(['cantidades' => 'No cambió la forma de pago.']);
            if ($soloPago && (!$caja || $caja->estado !== 'abierta')) throw ValidationException::withMessages(['cantidades' => 'Su caja ya está cerrada: pídale al dueño o al administrador que haga el cambio.']);
            if (!$cambios && !$cambiosMetodo) throw ValidationException::withMessages(['cantidades' => 'No cambió ninguna cantidad, precio ni método de pago.']);

            $items = $venta->items()->get();
            $pagosDet = [];

            if ($items->isEmpty()) {
                // Se quitaron todos los productos: la venta queda anulada (la caja deja de contarla) y el saldo a favor usado vuelve al cliente
                foreach ($venta->pagos as $p) Devolucion::moverSaldo($p, (float) $p->monto);
                $venta->update(['estado' => 'anulada', 'anulada_en' => now(), 'anulada_por' => Auth::id(), 'corregida_en' => now()]);
                $totalDespues = 0.0;
            } else {
                // 2) Totales e impuestos de la venta, igual que en la caja
                $subtotal = round($items->sum(fn ($i) => (float) $i->subtotal), 2);
                $descuento = min((float) $venta->descuento, $subtotal);
                $totalDespues = round($subtotal - $descuento, 2);
                $imp = Impuestos::calcular($items->map(fn ($i) => ['total' => (float) $i->subtotal, 'impuesto' => $i->impuesto ?: 'ninguno'])->all(), $descuento);
                foreach ($items->values() as $k => $i) {
                    $li = $imp['lineas'][$k];
                    $i->update(['base' => $li['base'], 'iva_valor' => $li['iva'], 'iva_tasa' => $li['tasa']]);
                }
                $venta->update(['subtotal' => $subtotal, 'descuento' => $descuento, 'total' => $totalDespues,
                    'base_gravable' => $imp['base'], 'impuestos' => $imp['impuestos'], 'impuestos_detalle' => $imp['detalle'] ?: null, 'corregida_en' => now()]);

                // 3) Pagos: primero el pago elegido, luego el efectivo, luego los demás
                $sobra = round((float) $venta->pagos->sum('monto') - $totalDespues, 2);
                $orden = $venta->pagos->sortBy(fn ($p) => [(int) $p->id !== (int) ($datos['pago_id'] ?? 0), !($p->metodo->es_efectivo ?? false), -(float) $p->monto])->values();
                // Se cobró más de lo registrado (precio mal digitado): la diferencia se suma a ese pago
                if ($sobra < -0.004 && ($p = $orden->first())) {
                    $nuevo = round((float) $p->monto - $sobra, 2);
                    Devolucion::moverSaldo($p, $sobra);
                    $pagosDet[] = ['metodo' => $p->metodo->nombre ?? 'Pago', 'antes' => (float) $p->monto, 'despues' => $nuevo];
                    $extra = ($p->moneda ?? null) === 'VES' && (float) $p->monto > 0 ? ['monto_moneda' => round((float) $p->monto_moneda * $nuevo / (float) $p->monto, 2)] : [];
                    $p->update(['monto' => $nuevo] + $extra);
                    $sobra = 0;
                }
                foreach ($orden as $p) {
                    if ($sobra <= 0.004) break;
                    $resta = round(min($sobra, (float) $p->monto), 2);
                    $nuevo = round((float) $p->monto - $resta, 2);
                    Devolucion::moverSaldo($p, $resta);
                    $pagosDet[] = ['metodo' => $p->metodo->nombre ?? 'Pago', 'antes' => (float) $p->monto, 'despues' => $nuevo];
                    if ($nuevo <= 0.004) $p->delete();
                    else {
                        $extra = ($p->moneda ?? null) === 'VES' && (float) $p->monto > 0 ? ['monto_moneda' => round((float) $p->monto_moneda * $nuevo / (float) $p->monto, 2)] : [];
                        $p->update(['monto' => $nuevo] + $extra);
                    }
                    $sobra = round($sobra - $resta, 2);
                }
            }

            // Se aplica el nuevo método a los pagos que quedan
            $metodosDet = [];
            if ($cambiosMetodo && !$items->isEmpty()) {
                foreach (\App\Models\PosVentaPago::with('metodo')->whereIn('id', array_keys($cambiosMetodo))->get() as $p) {
                    Devolucion::moverSaldo($p, (float) $p->monto); // ya no se paga con el saldo a favor
                    $metodosDet[] = ['antes' => $p->metodo->nombre ?? 'Pago', 'despues' => $validos[$cambiosMetodo[$p->id]]->nombre, 'monto' => (float) $p->monto];
                    $p->update(['metodo_pago_id' => $cambiosMetodo[$p->id]]);
                }
            }

            // 4) Caja de ese día: si ya está cerrada, se recalcula lo guardado en el cierre (el contado no cambia)
            $esperadoDespues = null;
            if ($caja) {
                $caja->refresh();
                $esperadoDespues = $caja->efectivoEsperado();
                if ($caja->estado === 'cerrada') {
                    $caja->update([
                        'total_ventas' => (float) $caja->ventas()->where('estado', 'pagada')->sum('total'),
                        'efectivo_esperado' => $esperadoDespues,
                        'diferencia' => $caja->diferencia !== null ? round((float) $caja->diferencia + ((float) $esperadoAntes - $esperadoDespues), 2) : null,
                    ]);
                }
            }

            PosVentaCorreccion::create([
                'tienda_id' => TiendaActual::id(), 'pos_venta_id' => $venta->id, 'caja_id' => $caja?->id, 'user_id' => Auth::id(),
                'total_antes' => $totalAntes, 'total_despues' => $totalDespues,
                'esperado_antes' => $esperadoAntes, 'esperado_despues' => $esperadoDespues,
                'detalle' => ['productos' => $cambios, 'pagos' => $pagosDet, 'metodos' => $metodosDet] + ($soloPago ? ['por_cajero' => true] : []), 'motivo' => $datos['motivo'],
            ]);

            return ['menos' => $totalAntes - $totalDespues, 'total' => $totalDespues, 'caja' => $caja?->fresh(), 'anulada' => $items->isEmpty()];
        }, 3);

        if ($soloPago) {
            return redirect()->route('pos.ventas')->with('success', '✅ Venta ' . $venta->numero . ': se cambió la forma de pago y su caja ya quedó al día. El dueño recibe el aviso.');
        }
        $dif = (float) $res['menos'];
        $msg = '✅ Venta ' . $venta->numero . ' corregida: ahora vale ' . dinero($res['total'])
            . (abs($dif) < 0.01 ? '' : ' (' . ($dif > 0 ? dinero($dif) . ' menos' : dinero(-$dif) . ' más') . ')')
            . '. Inventario, reportes y ganancia ya están al día.';
        if ($res['anulada']) $msg = '✅ Se quitaron todos los productos: la venta ' . $venta->numero . ' quedó anulada y los productos volvieron al inventario.';
        if ($res['caja'] && $res['caja']->estado === 'cerrada') {
            $d = (float) $res['caja']->diferencia;
            $msg .= ' La caja de ese día ' . (abs($d) < 0.01 ? 'quedó cuadrada.' : ($d < 0 ? 'quedó con faltante de ' . dinero(abs($d)) . '.' : 'quedó con sobrante de ' . dinero($d) . '.'));
        }
        return redirect()->route('pos.ventas')->with('success', $msg);
    }
}

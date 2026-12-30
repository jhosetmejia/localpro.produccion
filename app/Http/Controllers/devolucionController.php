<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Devolucion;
use App\Models\DocumentoElectronico;
use App\Models\MetodoPago;
use App\Models\Negocio;
use App\Models\PosVenta;
use App\Models\ProductoVariante;
use App\Support\TiendaActual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cambios y devoluciones de ventas del POS.
 * - Reembolso: se devuelve el dinero desde la caja abierta del vendedor.
 * - Cambio: queda un saldo a favor (nota crédito NC-…) para usar en otra compra.
 */
class devolucionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:devolver-venta', ['only' => ['create', 'store']]);
        $this->middleware('permission:devolver-venta|usar-pos', ['only' => ['show', 'saldo']]);
    }

    public function create(PosVenta $venta)
    {
        if (!Caja::abiertaDe(Auth::id())) {
            return redirect()->route('cajas.abrir')->with('success', 'Abra su caja para poder hacer devoluciones.');
        }
        abort_if($venta->estado !== 'pagada', 422, 'Esta venta está anulada.');

        $venta->load(['items', 'pagos.metodo', 'devoluciones.user:id,name']);
        $devuelto = $this->devueltoPorItem($venta);
        return view('devolucion.create', [
            'venta' => $venta,
            'devuelto' => $devuelto,
            'metodos' => MetodoPago::activos()->get(),
        ]);
    }

    public function store(Request $request, PosVenta $venta)
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return redirect()->route('cajas.abrir');
        }

        $datos = $request->validate([
            'tipo' => 'required|in:reembolso,cambio',
            'metodo_pago_id' => 'required_if:tipo,reembolso|nullable|integer',
            'motivo' => 'nullable|string|max:255',
            'cantidades' => 'required|array',
            'cantidades.*' => 'nullable|numeric|min:0|max:100000',
        ], ['metodo_pago_id.required_if' => 'Elija cómo le devuelve el dinero al cliente.']);

        $dev = DB::transaction(function () use ($venta, $caja, $datos) {
            \App\Models\Tienda::whereKey(TiendaActual::id())->lockForUpdate()->first();
            $venta = PosVenta::whereKey($venta->id)->lockForUpdate()->firstOrFail();
            if ($venta->estado !== 'pagada') {
                throw ValidationException::withMessages(['cantidades' => 'Esta venta está anulada.']);
            }
            Caja::exigirAbierta($caja->id);
            $venta->load('items.variante.producto');
            $devuelto = $this->devueltoPorItem($venta);

            $lineas = [];
            foreach ($venta->items as $item) {
                $cant = round((float) ($datos['cantidades'][$item->id] ?? 0), 3);
                if ($cant <= 0) {
                    continue;
                }
                $max = round((float) $item->cantidad - (float) ($devuelto[$item->id] ?? 0), 3);
                if ($cant > $max + 0.0005) {
                    throw ValidationException::withMessages(['cantidades' => "De {$item->descripcion} solo se pueden devolver {$max}."]);
                }
                $lineas[] = [$item, $cant];
            }
            if (!$lineas) {
                throw ValidationException::withMessages(['cantidades' => 'Indique cuántas unidades devuelve el cliente.']);
            }

            // Si la venta tuvo descuento, se devuelve proporcional a lo que realmente pagó
            $factor = $venta->subtotal > 0 ? (($venta->subtotal - $venta->descuento) / $venta->subtotal) : 1;
            $total = round(collect($lineas)->sum(fn ($l) => $l[1] * $l[0]->precio) * $factor, 2);

            // Venta fiada con saldo: lo devuelto primero baja la deuda; no se entrega plata que el cliente no ha pagado
            $credito = \App\Models\Credito::where('pos_venta_id', $venta->id)->where('estado', 'activo')->lockForUpdate()->first();
            $aDeuda = $credito ? min($total, $credito->saldo) : 0.0;
            if ($aDeuda > 0) $datos['tipo'] = 'cambio';

            $metodo = null;
            if ($datos['tipo'] === 'reembolso') {
                $metodo = MetodoPago::activos()->whereKey($datos['metodo_pago_id'])->first();
                if (!$metodo) {
                    throw ValidationException::withMessages(['metodo_pago_id' => 'Método de pago no válido.']);
                }
                if ($metodo->es_efectivo && $caja->efectivoEsperado() < $total) {
                    throw ValidationException::withMessages(['metodo_pago_id' => 'No hay suficiente efectivo en la caja para devolver ' . dinero($total) . '.']);
                }
            }

            $dev = Devolucion::create([
                'codigo' => TiendaActual::tienda()->siguienteNumeroNc(),
                'pos_venta_id' => $venta->id,
                'caja_id' => $caja->id,
                'user_id' => Auth::id(),
                'tipo' => $datos['tipo'],
                'metodo_pago_id' => $metodo?->id,
                'total' => $total,
                'saldo_disponible' => $datos['tipo'] === 'cambio' ? round($total - $aDeuda, 2) : 0,
                'motivo' => $datos['motivo'] ?? null,
            ]);

            if ($aDeuda > 0) {
                \App\Models\Credito::abonar(collect([$credito]), $aDeuda, ['devolucion_id' => $dev->id, 'nota' => 'Devolución de mercancía ' . $dev->codigo]);
            }

            foreach ($lineas as [$item, $cant]) {
                $dev->items()->create([
                    'pos_venta_item_id' => $item->id,
                    'producto_variante_id' => $item->producto_variante_id,
                    'cantidad' => $cant,
                    'precio' => $item->precio,
                    'subtotal' => round($cant * $item->precio * $factor, 2),
                ]);
                // La prenda vuelve al inventario
                if ($item->variante && $item->variante->controla) {
                    $item->variante->moverStock($cant, 'devolucion', $dev->codigo, $venta->numero);
                }
            }

            // Venta facturada electrónicamente: la devolución va a la DIAN como nota crédito parcial
            \App\Support\Dian\Facturador::enviarDespues(\App\Support\Dian\Facturador::notaCredito(
                $venta, 'Devolución ' . $dev->codigo . ($dev->motivo ? ': ' . $dev->motivo : ''), '1', $dev,
                collect($lineas)->map(fn ($l) => ['item_id' => $l[0]->id, 'cantidad' => $l[1]])->all(), $total
            ));

            return $dev;
        }, 3);

        $bajo = (float) \App\Models\CreditoAbono::where('devolucion_id', $dev->id)->sum('monto');
        if ($bajo > 0) {
            return redirect()->route('devoluciones.show', $dev)->with('success', 'Devolución registrada. Se descontaron ' . dinero($bajo) . ' de lo que debe el cliente.'
                . ($dev->saldo_disponible > 0 ? ' Le quedan ' . dinero($dev->saldo_disponible) . ' de saldo a favor con el código ' . $dev->codigo . '.' : ''));
        }
        return redirect()->route('devoluciones.show', $dev)->with('success', $dev->tipo === 'cambio'
            ? 'Cambio registrado. El cliente tiene ' . dinero($dev->total) . ' de saldo a favor con el código ' . $dev->codigo . '.'
            : 'Devolución registrada. Entregue ' . dinero($dev->total) . ' al cliente.');
    }

    // Comprobante de la devolución / nota crédito (80 mm)
    public function show(Devolucion $devolucion)
    {
        return view('devolucion.show', [
            'dev' => $devolucion->load(['items.ventaItem', 'venta', 'metodo', 'user:id,name']),
            'negocio' => Negocio::datos(),
        ]);
    }

    // Por qué no se puede anular esta devolución (null = sí se puede)
    public static function bloqueoAnular(Devolucion $dev): ?string
    {
        if ($dev->anulada_en) return 'Esta devolución ya está anulada.';
        if ($dev->venta?->estado !== 'pagada') return 'La venta de esta devolución está anulada.';
        if (\App\Models\CreditoAbono::where('devolucion_id', $dev->id)->exists()) return 'Esta devolución bajó lo que debía el cliente en una venta fiada: no se puede anular.';
        if ($dev->tipo === 'cambio' && (float) $dev->saldo_disponible + 0.004 < (float) $dev->total) return 'El cliente ya usó el saldo a favor ' . $dev->codigo . ': no se puede anular.';
        if (DocumentoElectronico::where('devolucion_id', $dev->id)->where('estado', '<>', 'rechazado')->exists()) return 'Esta devolución salió como nota crédito ante la DIAN: no se puede anular.';
        if ($dev->tipo === 'reembolso' && ($dev->metodo->moneda ?? null) === 'VES') return 'La devolución se hizo en bolívares: no se puede anular aquí.';
        return null;
    }

    /**
     * Anular una devolución registrada por error (el cliente no devolvió nada). Solo dueño o administrador.
     * La prenda vuelve a salir del inventario, el saldo a favor queda en cero y, si se había devuelto dinero,
     * deja de restarse en esa caja (si ya está cerrada, se recalcula el cierre; lo contado no cambia).
     */
    public function anular(Devolucion $devolucion)
    {
        abort_unless(correccionVentaController::esAdmin(), 403, 'Solo el dueño o el administrador puede anular una devolución.');
        $caja = DB::transaction(function () use ($devolucion) {
            PosVenta::whereKey($devolucion->pos_venta_id)->lockForUpdate()->first();
            $dev = Devolucion::whereKey($devolucion->id)->lockForUpdate()->firstOrFail();
            if ($b = self::bloqueoAnular($dev)) throw ValidationException::withMessages(['devolucion' => $b]);

            foreach ($dev->items()->get() as $i) {
                $v = $i->producto_variante_id ? ProductoVariante::with('producto')->whereKey($i->producto_variante_id)->lockForUpdate()->first() : null;
                if (!$v || !$v->controla) continue;
                if ((float) $v->stock + 0.0005 < (float) $i->cantidad) {
                    throw ValidationException::withMessages(['devolucion' => 'No se puede anular: "' . $v->producto->nombre . '" ya no está en el inventario (se vendió o se separó después de la devolución).']);
                }
                $v->moverStock(-(float) $i->cantidad, 'correccion', $dev->codigo, 'Devolución anulada: se había registrado por error');
            }

            $caja = $dev->tipo === 'reembolso' ? Caja::whereKey($dev->caja_id)->lockForUpdate()->first() : null;
            $antes = $caja ? $caja->efectivoEsperado() : 0.0;
            $dev->update(['anulada_en' => now(), 'anulada_por' => Auth::id(), 'saldo_disponible' => 0]);
            if ($caja && $caja->estado === 'cerrada') {
                $despues = $caja->efectivoEsperado();
                $caja->update([
                    'efectivo_esperado' => $despues,
                    'diferencia' => $caja->diferencia !== null ? round((float) $caja->diferencia + ($antes - $despues), 2) : null,
                ]);
            }
            return $caja?->fresh();
        }, 3);
        $msg = '✅ Devolución ' . $devolucion->codigo . ' anulada: la venta queda como estaba y el producto sale otra vez del inventario.'
            . ($devolucion->tipo === 'cambio' ? ' El saldo a favor quedó en cero.' : '');
        if ($caja && $caja->estado === 'cerrada' && $caja->diferencia !== null) {
            $d = (float) $caja->diferencia;
            $msg .= ' La caja de ese día ' . (abs($d) < 0.01 ? 'quedó cuadrada.' : ($d < 0 ? 'quedó con faltante de ' . dinero(abs($d)) . '.' : 'quedó con sobrante de ' . dinero($d) . '.'));
        }
        return redirect()->route('pos.ventas')->with('success', $msg);
    }

    // El POS consulta el saldo a favor de una nota crédito
    public function saldo(Request $request)
    {
        $codigo = strtoupper(trim((string) $request->get('codigo')));
        $dev = Devolucion::where('codigo', $codigo)->where('tipo', 'cambio')->first();
        if (!$dev || $dev->saldo_disponible <= 0) {
            return response()->json(['message' => $dev ? ($dev->anulada_en ? 'Esa nota crédito está anulada.' : 'Esa nota crédito ya fue usada.') : 'No existe esa nota crédito.'], 404);
        }
        return response()->json(['codigo' => $dev->codigo, 'saldo' => (float) $dev->saldo_disponible, 'metodo_id' => MetodoPago::saldoAFavor()->id]);
    }

    private function devueltoPorItem(PosVenta $venta): array
    {
        return DB::table('devolucion_items as di')
            ->join('devoluciones as d', 'd.id', '=', 'di.devolucion_id')
            ->where('d.pos_venta_id', $venta->id)
            ->whereNull('d.anulada_en')
            ->groupBy('di.pos_venta_item_id')
            ->select('di.pos_venta_item_id', DB::raw('SUM(di.cantidad) as c'))
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->pos_venta_item_id => round((float) $r->c, 3)] /* con decimales: lo que se vende por metro o kilo */)
            ->all();
    }
}

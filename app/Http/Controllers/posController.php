<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\MetodoPago;
use App\Models\Negocio;
use App\Models\PosVenta;
use App\Models\ProductoVariante;
use App\Support\CajaSegura;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class posController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except('facturaPublica');
        $this->middleware('permission:usar-pos', ['only' => ['index', 'buscar', 'store', 'clientes', 'crearCliente', 'actualizarCliente', 'tasa']]);
        $this->middleware('permission:usar-pos|ver-cajas', ['only' => ['ticket', 'ventas']]);
        $this->middleware('permission:anular-venta-pos', ['only' => ['anular']]);
    }

    public function index()
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return redirect()->route('cajas.abrir')->with('success', 'Abra su caja para empezar a vender.');
        }
        $tienda = \App\Support\TiendaActual::tienda();
        return view('pos.index', [
            'caja' => $caja,
            'metodos' => MetodoPago::activos()->get(\Illuminate\Support\Facades\Schema::hasColumn('metodos_pago', 'moneda') ? ['id', 'nombre', 'es_efectivo', 'moneda'] : ['id', 'nombre', 'es_efectivo']),
            // Venezuela: total en dólares y en bolívares a la tasa del día
            'bs' => $tienda?->pais === 'VE' ? [
                'activo' => $tienda->usa_bolivares,
                'tasa' => $tienda->tasa_bs_vigente,
                'fecha' => optional($tienda->tasa_bs_fecha)->toIso8601String(),
                'vieja' => !$tienda->tasa_bs_fecha || !$tienda->tasa_bs_fecha->isToday(),
                'propia' => (float) $tienda->tasa_bs > 0,
                'puede' => Auth::user()->can('editar-negocio'),
                'url' => route('pos.tasa'),
            ] : null,
            'negocio' => Negocio::datos(),
            'pedido' => $this->pedidoParaCobrar(),
            'cotizacion' => $this->cotizacionParaVender(),
            // Dejar a crédito lo que falta: solo quien tiene el permiso
            'fiado' => creditoController::puedeFiar() ? MetodoPago::fiado()->id : null,
        ]);
    }

    // Cotización que se pasa a venta: productos con el precio cotizado, el descuento y el cliente ya puestos
    private function cotizacionParaVender(): ?array
    {
        $id = (int) request()->query('cotizacion');
        $c = $id ? \App\Models\Cotizacion::with(['items.producto.variantes', 'cliente.persona'])->find($id) : null;
        if (!$c || $c->pos_venta_id || $c->estado === 'rechazada') return null;
        $items = $avisos = $usado = [];
        foreach ($c->items as $i) {
            $p = $i->producto;
            if (!$p || !$p->estado) { $avisos[] = $i->descripcion . ' (no es un producto de su inventario)'; continue; }
            $vs = $p->variantes->where('estado', 1)->values();
            if ($vs->count() !== 1) { $avisos[] = $i->descripcion . ($vs->count() ? ' (elija la talla o color en la caja)' : ' (sin existencias creadas)'); continue; }
            $v = $vs->first()->setRelation('producto', $p);
            if (isset($usado[$v->id])) { $avisos[] = $i->descripcion . ' (está repetido en la cotización: revise la cantidad)'; continue; }
            $usado[$v->id] = true;
            $cant = (float) $i->cantidad;
            if (!$p->es_fraccion && floor($cant) != $cant) $avisos[] = $i->descripcion . ' (se vende por unidades enteras: se cotizaron ' . cantidad($cant) . ')';
            if (!$p->es_fraccion) $cant = max(1, floor($cant));
            if ($v->controla && (float) $v->stock < $cant) {
                $avisos[] = $i->descripcion . ' (se cotizaron ' . cantidad($cant) . ' y hay ' . cantidad(max(0, (float) $v->stock)) . ')';
                $cant = $p->es_fraccion ? round((float) $v->stock, 3) : floor((float) $v->stock);
                if ($cant <= 0) continue;
            }
            $items[] = ['producto_id' => $p->id, 'variante_id' => $v->id, 'nombre' => $p->nombre, 'etiqueta' => $v->etiqueta, 'precio' => (float) $i->precio, 'stock' => round((float) $v->stock, 3),
                'controla' => (bool) $p->controla_inventario, 'cantidad' => $cant, 'fraccion' => $p->es_fraccion, 'unidad_txt' => $p->unidad_corta,
                'unidad_pl' => \App\Models\Producto::UNIDADES[$p->unidad ?: 'und'][2] ?? 'unidades'];
        }
        return ['id' => $c->id, 'numero' => $c->numero, 'items' => $items, 'avisos' => $avisos, 'descuento' => (float) $c->descuento,
            'precios' => (object) $this->preciosCotizados($c),
            'cliente' => $c->cliente?->persona ? self::datosCliente($c->cliente) : null, 'cliente_nombre' => $c->cliente_nombre, 'cliente_telefono' => $c->cliente_telefono,
            'volver' => route('cotizaciones.show', $c)];
    }

    // [producto_id => precio cotizado] (si el producto está repetido, manda la primera línea)
    private function preciosCotizados(\App\Models\Cotizacion $c): array
    {
        return $c->items->whereNotNull('producto_id')->unique('producto_id')->mapWithKeys(fn ($i) => [(int) $i->producto_id => (float) $i->precio])->all();
    }

    // Pedido de restaurante que caja va a cobrar: el POS lo abre con sus productos cargados
    private function pedidoParaCobrar(): ?array
    {
        $id = (int) request()->query('pedido');
        if (!$id || !\Illuminate\Support\Facades\Schema::hasTable('pedidos')) return null;
        $p = \App\Models\Pedido::with('items.variante.producto')->where('pagado', false)->whereNotIn('estado', ['anulado', 'cerrado'])->find($id);
        if (!$p) return null;
        $items = [];
        foreach ($p->items->where('estado', '<>', 'anulado') as $i) {
            $v = $i->variante;
            if (!$v || !$v->producto) continue;
            $items[] = ['variante_id' => $v->id, 'nombre' => $v->producto->nombre, 'etiqueta' => $v->etiqueta, 'precio' => $v->precio_final,
                'stock' => round((float) $v->stock, 3), 'controla' => (bool) $v->producto->controla_inventario, 'cantidad' => (float) $i->cantidad];
        }
        return ['id' => $p->id, 'titulo' => $p->titulo, 'cliente' => $p->cliente_nombre, 'items' => $items, 'volver' => route('pedidos.caja')];
    }

    // Busca prendas por nombre, código del producto o código de barras de la talla/color
    public function buscar(Request $request)
    {
        // Etiquetas viejas (antes del código basado en el producto) siguen funcionando
        $q = \App\Support\CodigoBarras::resolver(trim((string) $request->get('q')));

        $variantes = ProductoVariante::query()
            ->with('producto:id,nombre,codigo,precio_venta,precio_costo,img_path,controla_inventario,unidad,disponible')
            ->where('estado', 1)
            ->whereHas('producto', fn ($p) => $p->where('estado', 1))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('codigo_barras', $q)
                        ->orWhereHas('producto', fn ($p) => $p->where('nombre', 'like', "%$q%")->orWhere('codigo', 'like', "%$q%"));
                });
            })
            // Lo agotado no se carga (ahorra recursos): solo sale si lo buscan exacto por código o código de barras
            ->where(function ($w) use ($q) {
                $w->where('stock', '>', 0)
                    ->orWhereHas('producto', fn ($p) => $p->where('controla_inventario', 0));
                if ($q !== '') {
                    $w->orWhere('codigo_barras', $q)->orWhereHas('producto', fn ($p) => $p->where('codigo', $q));
                }
            })
            ->orderByDesc('stock')
            ->limit(120)
            ->get();

        // El costo solo lo ve quien registra entradas (no los vendedores)
        $verCosto = Auth::user()->can('ver-entradas');

        // Agrupadas por producto para elegir talla y color en el POS
        $productos = $variantes->groupBy('producto_id')->map(function ($grupo) use ($verCosto) {
            $p = $grupo->first()->producto;
            return [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'codigo' => $p->codigo,
                'precio' => (float) $p->precio_venta,
                'img' => $p->img_path ? asset('storage/productos/' . $p->img_path) : null,
                'stock' => round((float) $grupo->sum('stock'), 3),
                'controla' => (bool) $p->controla_inventario,
                // Desactivado por el negocio: sale en gris y no se deja agregar
                'pausado' => $p->disponible === false,
                'unidad' => $p->unidad ?: 'und',
                'unidad_txt' => $p->unidad_corta,
                'unidad_pl' => \App\Models\Producto::UNIDADES[$p->unidad ?: 'und'][2] ?? 'unidades',
                'fraccion' => $p->es_fraccion,
                'variantes' => $grupo->sortBy(['talla', 'color'])->values()->map(fn ($v) => [
                    'id' => $v->id,
                    'talla' => $v->talla,
                    'color' => $v->color,
                    'etiqueta' => $v->etiqueta,
                    'stock' => round((float) $v->stock, 3),
                    'precio' => $v->precio_final,
                    'codigo_barras' => $v->codigo_barras,
                    'costo' => $verCosto ? $v->costo_final : null,
                ]),
            ];
        })->values();

        // Si escanearon un código de barras exacto, el POS lo agrega directo
        $exacta = $q !== '' ? $variantes->firstWhere('codigo_barras', $q) : null;

        // Lo buscaron exacto por código y está agotado: el POS avisa que hay que agregar existencia
        $agotado = $productos->first(fn ($p) => $p['controla'] && $p['stock'] <= 0);
        if ($exacta && $exacta->producto?->controla_inventario && (float) $exacta->stock <= 0) $exacta = null;
        if ($exacta && $exacta->producto?->disponible === false) $exacta = null;

        return response()->json([
            'productos' => $productos,
            'exacta' => $exacta ? $exacta->id : null,
            'agotado' => $agotado ? ['nombre' => $agotado['nombre'], 'codigo' => $agotado['codigo']] : null,
            'hay_productos' => $productos->isNotEmpty() || \App\Models\Producto::where('estado', 1)->exists(),
            // Escanearon una etiqueta en blanco que todavía no tiene producto
            'etiqueta_nueva' => $productos->isEmpty() && $q !== '' && \App\Support\CodigoBarras::libre($q) ? $q : null,
        ]);
    }

    public function store(Request $request)
    {
        $caja = Caja::abiertaDe(Auth::id());
        if (!$caja) {
            return response()->json(['message' => 'Su caja está cerrada. Ábrala para vender.'], 422);
        }

        $datos = $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.variante_id' => 'required|integer|exists:producto_variantes,id',
            'items.*.cantidad' => 'required|numeric|min:0.001|max:100000',
            'descuento' => 'nullable|numeric|min:0|max:999999999',
            'pagos' => 'required|array|min:1|max:6',
            'pagos.*.metodo_id' => 'required|integer|exists:metodos_pago,id',
            'pagos.*.monto' => 'required|numeric|min:0|max:999999999',
            'pagos.*.referencia' => 'nullable|string|max:60',
            'pagos.*.monto_moneda' => 'nullable|numeric|min:0|max:99999999999',
            'cliente_id' => 'nullable|integer',
            'cliente_nombre' => 'nullable|string|max:80',
            'cliente_telefono' => 'nullable|string|max:20',
            'factura_electronica' => 'nullable|boolean',
            'pedido_id' => 'nullable|integer',
            'clave_descuento' => 'nullable|string|max:20',
            'cotizacion_id' => 'nullable|integer',
            'credito_dias' => 'nullable|integer|min:0|max:365',
        ], [
            'items.required' => 'Agregue al menos una prenda.',
            'pagos.required' => 'Indique cómo pagó el cliente.',
        ]);

        // No se vende sin cliente, a menos que el dueño lo permita en Datos del negocio (2026-12-30)
        if (\App\Support\TiendaActual::tienda()->cliente_obligatorio
            && !(!empty($datos['cliente_id']) && \App\Models\Cliente::whereKey($datos['cliente_id'])->exists())
            && !(!empty($datos['cliente_nombre']) && !empty($datos['cliente_telefono']))) {
            throw ValidationException::withMessages(['cliente_id' => 'Falta el cliente. Búsquelo o créelo con el botón "Nuevo" para poder cobrar.']);
        }

        $venta = DB::transaction(function () use ($datos, $caja) {
            // De a una venta por negocio (numeración, y que dos cajas a la vez no se traben entre sí)
            \App\Models\Tienda::whereKey(\App\Support\TiendaActual::id())->lockForUpdate()->first();
            // Bloquea las tallas/colores vendidos para que dos cajas no vendan la misma unidad
            $ids = collect($datos['items'])->pluck('variante_id')->unique();
            $variantes = ProductoVariante::with('producto:id,codigo,nombre,precio_venta,precio_costo,controla_inventario,unidad,impuesto')
                ->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            if ($variantes->count() !== $ids->count()) {
                throw ValidationException::withMessages(['items' => 'Algún producto ya no está disponible. Recargue el POS.']);
            }

            $pedidas = collect($datos['items'])->groupBy('variante_id')->map(fn ($g) => round($g->sum(fn ($i) => (float) $i['cantidad']), 3));
            foreach ($pedidas as $id => $cant) {
                $v = $variantes[$id];
                // Lo que se vende por unidad va en números enteros; por metro/kilo/litro acepta decimales
                if (!$v->producto->es_fraccion && floor($cant) != $cant) {
                    throw ValidationException::withMessages(['items' => "{$v->producto->nombre} se vende por unidades enteras."]);
                }
                if ($v->controla && (float) $v->stock + 0.0005 < $cant) {
                    throw ValidationException::withMessages([
                        'items' => "No hay suficiente {$v->producto->nombre} ({$v->etiqueta}). Disponibles: " . cantidad($v->stock, $v->producto->unidad ?: 'und') . '.',
                    ]);
                }
            }

            // Precio oficial de cada talla/color (no se confía en el que envía el navegador)
            // Si viene de una cotización, manda el precio cotizado (se lee de la cotización, no del navegador)
            $cotizacion = !empty($datos['cotizacion_id']) ? \App\Models\Cotizacion::with('items')->whereKey($datos['cotizacion_id'])->lockForUpdate()->first() : null;
            if (!empty($datos['cotizacion_id']) && (!$cotizacion || $cotizacion->pos_venta_id || $cotizacion->estado === 'rechazada')) {
                throw ValidationException::withMessages(['items' => 'Esta cotización ya se vendió o no está disponible. Ábrala de nuevo desde Cotizaciones.']);
            }
            $cotizados = $cotizacion ? $this->preciosCotizados($cotizacion) : [];
            $items = collect($datos['items'])->map(fn ($i) => array_merge($i, ['precio' => $cotizados[(int) $variantes[$i['variante_id']]->producto_id] ?? $variantes[$i['variante_id']]->precio_final]));
            $subtotal = $items->sum(fn ($i) => round($i['cantidad'] * $i['precio'], 2));
            $descuento = min((float) ($datos['descuento'] ?? 0), $subtotal);
            // Lo cotizado por debajo del precio de lista cuenta como descuento: el tope del cajero no se salta con una cotización
            $rebaja = round($items->sum(fn ($i) => max(0, $variantes[$i['variante_id']]->precio_final - $i['precio']) * $i['cantidad']), 2);
            $autorizado = $this->revisarDescuento($descuento + $rebaja, $subtotal + $rebaja, (string) ($datos['clave_descuento'] ?? ''));
            $total = round($subtotal - $descuento, 2);
            // IVA / impoconsumo incluidos en el precio: se separa base e impuesto de cada línea (con el descuento repartido)
            $imp = \App\Support\Dian\Impuestos::calcular($items->map(fn ($i) => [
                'total' => round($i['cantidad'] * $i['precio'], 2), 'impuesto' => $variantes[$i['variante_id']]->producto->impuesto ?? 'ninguno',
            ])->all(), $descuento);

            $metodos = MetodoPago::where('activo', true)->whereIn('id', collect($datos['pagos'])->pluck('metodo_id'))->get()->keyBy('id');
            if ($metodos->count() !== collect($datos['pagos'])->pluck('metodo_id')->unique()->count()) {
                throw ValidationException::withMessages(['pagos' => 'Algún método de pago no está disponible. Recargue el POS.']);
            }
            // Venezuela: los métodos en bolívares reciben Bs y se pasan a dólares con la tasa de la tienda (no la del navegador)
            $tiendaVe = \App\Support\TiendaActual::tienda();
            $tasaBs = $tiendaVe?->usa_bolivares ? $tiendaVe->tasa_bs_vigente : 0.0;
            $pagos = collect($datos['pagos'])->map(function ($p) use ($metodos, $tasaBs) {
                if (($metodos[$p['metodo_id']]->moneda ?? null) === 'VES') {
                    if ($tasaBs <= 0) {
                        throw ValidationException::withMessages(['pagos' => 'Falta la tasa del día para cobrar en bolívares. Póngala en la caja (botón Tasa).']);
                    }
                    $bs = round((float) ($p['monto_moneda'] ?? ((float) $p['monto'] * $tasaBs)), 2);
                    $p['monto_moneda'] = $bs;
                    $p['monto'] = round($bs / $tasaBs, 4);
                    $p['moneda'] = 'VES';
                } else {
                    unset($p['monto_moneda']);
                }
                return $p;
            })->filter(fn ($p) => $p['monto'] > 0)->values();
            // Con bolívares, la conversión puede dejar un centavo de diferencia: se ajusta al pago en Bs
            $faltaBs = round($total - $pagos->sum('monto'), 4);
            if ($tasaBs > 0 && $faltaBs > 0 && $faltaBs < 0.0105 && ($k = $pagos->search(fn ($p) => ($p['moneda'] ?? null) === 'VES')) !== false) {
                $pagos[$k] = array_merge($pagos[$k], ['monto' => $pagos[$k]['monto'] + $faltaBs]);
            }
            $pagos = $pagos->map(fn ($p) => array_merge($p, ['monto' => round($p['monto'], 4)]));
            $pagado = round($pagos->sum('monto'), 2);
            if ($pagado + 0.001 < $total) {
                throw ValidationException::withMessages(['pagos' => 'El pago no alcanza: faltan ' . dinero($total - $pagado)]);
            }
            // Solo el efectivo puede dar cambio
            $cambio = round($pagado - $total, 2);
            // Lo que queda fiado
            $fiado = round($pagos->filter(fn ($p) => $metodos[$p['metodo_id']]->es_fiado)->sum('monto'), 2);
            if ($fiado > 0) {
                if (!creditoController::puedeFiar()) throw ValidationException::withMessages(['pagos' => 'Usted no puede dejar ventas fiadas. Pídale al dueño que le dé ese permiso en Usuarios.']);
                if (empty($datos['cliente_id'])) throw ValidationException::withMessages(['cliente_id' => 'Para fiar elija el cliente de la lista o créelo con el botón "Nuevo".']);
                if ($cambio > 0.009) throw ValidationException::withMessages(['pagos' => 'Lo que paga más lo que queda debiendo supera el total. Baje el valor fiado.']);
            }
            $efectivoRecibido = $pagos->filter(fn ($p) => $metodos[$p['metodo_id']]->es_efectivo)->sum('monto');
            if ($cambio > 0 && $cambio - $efectivoRecibido > 0.001) {
                throw ValidationException::withMessages(['pagos' => 'Los pagos que no son en efectivo no pueden superar el total.']);
            }

            // Pagos con saldo a favor (nota crédito de un cambio): se valida y se descuenta el saldo
            foreach ($pagos as $p) {
                if (!$metodos[$p['metodo_id']]->es_credito || $metodos[$p['metodo_id']]->es_fiado) {
                    continue;
                }
                $nc = \App\Models\Devolucion::where('codigo', strtoupper(trim((string) ($p['referencia'] ?? ''))))
                    ->where('tipo', 'cambio')->lockForUpdate()->first();
                if (!$nc || $nc->saldo_disponible + 0.001 < $p['monto']) {
                    throw ValidationException::withMessages(['pagos' => 'La nota crédito no tiene saldo suficiente.']);
                }
                $nc->decrement('saldo_disponible', $p['monto']);
            }

            // Cliente: el elegido en el buscador, o uno nuevo si escribieron nombre y teléfono
            $clienteId = null;
            if (!empty($datos['cliente_id'])) {
                $clienteId = \App\Models\Cliente::whereKey($datos['cliente_id'])->value('id');
            } elseif (!empty($datos['cliente_nombre']) && !empty($datos['cliente_telefono'])) {
                $tel = preg_replace('/\D/', '', $datos['cliente_telefono']);
                $existente = \App\Models\Persona::where('telefono', $tel)->whereHas('cliente')->first();
                if ($existente) {
                    $clienteId = $existente->cliente->id;
                } else {
                    $persona = \App\Models\Persona::create([
                        'razon_social' => $datos['cliente_nombre'],
                        'direccion' => '',
                        'telefono' => $tel,
                        'tipo_persona' => 'natural',
                        'documento_id' => \App\Models\Documento::orderByRaw("tipo_documento = 'Cédula de ciudadanía' desc")->value('id'),
                        'numero_documento' => 'TEL-' . $tel,
                    ]);
                    $clienteId = $persona->cliente()->create(['persona_id' => $persona->id])->id;
                }
            }

            // Documento que sale: tiquete, POS electrónico o factura electrónica (si el cliente la pide)
            $tienda = \App\Models\Tienda::whereKey(\App\Support\TiendaActual::id())->lockForUpdate()->first();
            Caja::exigirAbierta($caja->id);
            if (!empty($datos['factura_electronica']) && !\App\Support\Pro::tiene($tienda)) throw ValidationException::withMessages(['factura_electronica' => 'La factura electrónica es del plan Pro.']);
            $tipoDoc = \App\Support\Dian\Facturador::tipoDocumento($tienda, !empty($datos['factura_electronica']));
            $adquiriente = \App\Support\Dian\Facturador::adquiriente($clienteId ? \App\Models\Cliente::with('persona.documento')->find($clienteId) : null);
            if (!empty($datos['factura_electronica']) && $tipoDoc !== 'fe') {
                throw ValidationException::withMessages(['pagos' => 'La factura electrónica no está activa en este negocio. Actívela en Facturación DIAN o venda con tiquete.']);
            }
            if ($tipoDoc === 'fe') {
                if ($adquiriente['numero'] === \App\Support\Dian\Catalogos::CONSUMIDOR_FINAL['numero']) {
                    throw ValidationException::withMessages(['cliente_id' => 'Para factura electrónica elija un cliente con cédula o NIT (no consumidor final).']);
                }
                if (empty($adquiriente['email'])) {
                    throw ValidationException::withMessages(['cliente_id' => 'Para factura electrónica el cliente necesita correo: allí le llega. Agréguelo con "Actualizar datos".']);
                }
            }
            \App\Support\Dian\Facturador::asegurarNumeracion($tienda, $tipoDoc);

            $venta = PosVenta::create([
                'numero' => $tipoDoc === 'fe' ? $tienda->siguienteNumeroFe() : $tienda->siguienteNumeroPos(),
                'tipo_doc' => $tipoDoc,
                'base_gravable' => $imp['base'],
                'impuestos' => $imp['impuestos'],
                'impuestos_detalle' => $imp['detalle'] ?: null,
                'adquiriente' => $clienteId || $tipoDoc !== 'tiquete' ? $adquiriente : null,
                'caja_id' => $caja->id,
                'user_id' => Auth::id(),
                'cliente_id' => $clienteId,
                'cliente_nombre' => $datos['cliente_nombre'] ?? null,
                'cliente_telefono' => $datos['cliente_telefono'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'total' => $total,
                'cambio' => max($cambio, 0),
                'estado' => 'pagada',
            ] + ($tasaBs > 0 ? ['tasa_bs' => $tasaBs] : []));

            foreach ($items->values() as $k => $i) {
                $v = $variantes[$i['variante_id']];
                $li = $imp['lineas'][$k];
                $venta->items()->create([
                    'impuesto' => $li['impuesto'],
                    'iva_tasa' => $li['tasa'],
                    'base' => $li['base'],
                    'iva_valor' => $li['iva'],
                    'producto_variante_id' => $v->id,
                    'descripcion' => $v->producto->nombre,
                    'talla' => $v->talla,
                    'color' => $v->color,
                    'cantidad' => $i['cantidad'],
                    'precio' => $i['precio'],
                    'costo' => $v->costo_final,
                    'subtotal' => round($i['cantidad'] * $i['precio'], 2),
                ]);
                if ($v->controla) {
                    $v->moverStock(-round((float) $i['cantidad'], 3), 'venta', $venta->numero);
                }
            }

            // El cambio se descuenta del efectivo para que la caja cuadre
            $cambioPendiente = max($cambio, 0);
            foreach ($pagos as $p) {
                $monto = (float) $p['monto'];
                if ($cambioPendiente > 0 && $metodos[$p['metodo_id']]->es_efectivo) {
                    $resta = min($cambioPendiente, $monto);
                    $monto -= $resta;
                    $cambioPendiente -= $resta;
                }
                if ($monto > 0) {
                    $enBs = ($p['moneda'] ?? null) === 'VES';
                    $venta->pagos()->create([
                        'metodo_pago_id' => $p['metodo_id'],
                        'monto' => round($monto, 2),
                        'referencia' => $p['referencia'] ?? null,
                    ] + ($enBs ? [
                        'moneda' => 'VES',
                        // Si se dio cambio de un efectivo en Bs, lo que queda en caja es lo recibido menos el cambio
                        'monto_moneda' => $monto < (float) $p['monto'] ? round($monto * $tasaBs, 2) : (float) $p['monto_moneda'],
                        'tasa' => $tasaBs,
                    ] : []));
                }
            }

            // Lo fiado queda como deuda del cliente (la plata entra a la caja cuando abone en Créditos)
            if ($fiado > 0) {
                $cli = \App\Models\Cliente::with('persona')->find($clienteId);
                if (!$cli) throw ValidationException::withMessages(['cliente_id' => 'Ese cliente ya no está disponible. Búsquelo de nuevo.']);
                $dias = (int) ($datos['credito_dias'] ?? 30);
                \App\Models\Credito::create([
                    'numero' => \App\Models\Credito::siguienteNumero(), 'cliente_id' => $cli->id, 'cliente_nombre' => mb_substr((string) $cli->persona?->razon_social, 0, 120),
                    'user_id' => Auth::id(), 'pos_venta_id' => $venta->id, 'total' => $fiado, 'estado' => 'activo', 'vence_en' => $dias > 0 ? today()->addDays($dias) : null,
                ]);
            }
            $cotizacion?->update(['estado' => 'aceptada', 'pos_venta_id' => $venta->id]);

            // Factura / POS electrónico: queda registrado y se envía al proveedor apenas se guarde la venta
            \App\Support\Dian\Facturador::enviarDespues(\App\Support\Dian\Facturador::registrarVenta($venta));

            // Descuento alto de un cajero: queda registrado para el dueño
            $pct = $subtotal + $rebaja > 0 ? round(($descuento + $rebaja) / ($subtotal + $rebaja) * 100, 1) : 0;
            if ($autorizado || ($pct >= CajaSegura::DESCUENTO_ALTO && !CajaSegura::encargado())) {
                CajaSegura::evento($autorizado ? 'descuento_autorizado' : 'descuento_alto', $caja, $descuento + $rebaja, 'Venta ' . $venta->numero . ': ' . str_replace('.', ',', (string) $pct) . '% de ' . dinero($subtotal + $rebaja));
            }

            // Pedido de restaurante cobrado: queda pagado y (si paga primero) pasa a las estaciones
            if (!empty($datos['pedido_id']) && \Illuminate\Support\Facades\Schema::hasTable('pedidos')) {
                $ped = \App\Models\Pedido::whereKey($datos['pedido_id'])->lockForUpdate()->first();
                if ($ped && !$ped->pagado && $ped->estado !== 'anulado') $ped->marcarPagado($venta);
            }

            return $venta;
        }, 3);

        return response()->json([
            'tipo_doc' => $venta->tipo_doc,
            'id' => $venta->id,
            'numero' => $venta->numero,
            'total' => (float) $venta->total,
            'cambio' => (float) $venta->cambio,
            'tasa_bs' => (float) ($venta->tasa_bs ?? 0),
            'ticket_url' => route('pos.ticket', $venta),
            'factura_url' => $venta->url_factura,
            'whatsapp' => $venta->whatsapp_numero,
        ]);
    }

    /**
     * Tope de descuento del cajero (Cierres de caja → Seguridad de la caja). Para pasarse, el dueño escribe su clave en el POS.
     * Devuelve true si se autorizó con clave.
     */
    private function revisarDescuento(float $descuento, float $subtotal, string $clave): bool
    {
        if ($descuento <= 0 || $subtotal <= 0 || CajaSegura::encargado()) return false;
        $cfg = CajaSegura::config();
        if ($cfg['tope_desc'] === null || $descuento <= round($subtotal * $cfg['tope_desc'] / 100, 2) + 0.01) return false;

        $tope = str_replace('.', ',', (string) $cfg['tope_desc']) . '%';
        if (!$cfg['clave']) {
            throw ValidationException::withMessages(['descuento' => "Usted puede dar hasta $tope de descuento. Para dar más, pídale al dueño que haga la venta."]);
        }
        $intentos = 'caja-clave:' . \App\Support\TiendaActual::id() . ':' . Auth::id();
        $negar = fn (string $m) => throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json(['message' => $m, 'pide_clave' => true], 422));
        if ($clave === '') $negar("El descuento pasa del $tope permitido. Pídale al dueño o administrador que escriba su clave.");
        if (RateLimiter::tooManyAttempts($intentos, 5)) $negar('Demasiados intentos con la clave. Espere 10 minutos o baje el descuento.');
        if (!CajaSegura::claveCorrecta($clave)) {
            RateLimiter::hit($intentos, 600);
            $negar('Esa clave no es. Intente de nuevo o baje el descuento.');
        }
        RateLimiter::clear($intentos);
        return true;
    }

    // Venezuela: el dueño o administrador pone la tasa del día de su tienda (o vuelve a la tasa general de LocalPro)
    public function tasa(Request $request)
    {
        abort_unless(Auth::user()->can('editar-negocio'), 403, 'Solo el dueño o el administrador cambian la tasa.');
        $tienda = \App\Support\TiendaActual::tienda();
        abort_unless($tienda?->pais === 'VE', 404);
        $d = $request->validate(['tasa' => 'nullable|numeric|min:0|max:100000000'], [], ['tasa' => 'tasa']);
        $tasa = round((float) ($d['tasa'] ?? 0), 4);
        $tienda->forceFill(['tasa_bs' => $tasa > 0 ? $tasa : null, 'tasa_bs_at' => $tasa > 0 ? now() : null])->save();
        $tienda->refresh();
        return response()->json([
            'tasa' => $tienda->tasa_bs_vigente,
            'propia' => (float) $tienda->tasa_bs > 0,
            'activo' => $tienda->usa_bolivares,
            'mensaje' => $tasa > 0 ? 'Tasa guardada: US$1 = Bs ' . number_format($tasa, 2, ',', '.') : 'Listo: su tienda usa la tasa general de LocalPro.',
        ]);
    }

    // Busca clientes de la tienda por nombre, teléfono o documento
    public function clientes(Request $request)
    {
        $q = trim((string) $request->get('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $lista = \App\Models\Cliente::with('persona')
            ->whereHas('persona', fn ($p) => $p->where(fn ($w) => $w->where('razon_social', 'like', "%$q%")->orWhere('telefono', 'like', "%$q%")->orWhere('numero_documento', 'like', "%$q%")))
            ->limit(8)->get()
            ->map(fn ($c) => self::datosCliente($c));
        return response()->json($lista);
    }

    // Datos del cliente para la caja, con la lista de lo que le falta (para pedírselo al comprar)
    public static function datosCliente(\App\Models\Cliente $c): array
    {
        $p = $c->persona;
        $doc = (string) $p->numero_documento;
        $sinDoc = $doc === '' || (bool) preg_match('/^(TEL-|IMP-|C-)/', $doc);
        $faltan = array_keys(array_filter([
            'documento' => $sinDoc,
            'telefono' => !$p->telefono,
            'email' => !$p->email,
            'direccion' => trim((string) $p->direccion) === '',
        ]));
        return [
            'id' => $c->id, 'nombre' => $p->razon_social, 'telefono' => $p->telefono,
            'documento' => $sinDoc ? '' : $doc, 'email' => $p->email, 'direccion' => $p->direccion, 'faltan' => $faltan,
        ];
    }

    // "Actualizar datos": completa lo que le falta al cliente desde la caja
    public function actualizarCliente(Request $request, \App\Models\Cliente $cliente)
    {
        $d = $request->validate([
            'documento' => ['nullable', 'string', 'max:20', \App\Support\Validar::documento()],
            'telefono' => ['nullable', 'string', 'max:20', \App\Support\Validar::celular()],
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:80',
        ], ['email.email' => 'El correo no es válido.', 'direccion.max' => 'La dirección es muy larga (máximo 80 letras).']);
        $p = $cliente->persona;
        $cambios = [];
        $doc = preg_replace('/[^0-9A-Za-z-]/', '', (string) ($d['documento'] ?? ''));
        if ($doc !== '' && $doc !== $p->numero_documento) {
            if (\App\Models\Persona::where('numero_documento', $doc)->where('id', '<>', $p->id)->exists()) {
                return response()->json(['message' => 'Esa cédula ya está registrada con otro cliente.'], 422);
            }
            $cambios['numero_documento'] = $doc;
        }
        $tel = \App\Support\Validar::limpiarTel($d['telefono'] ?? '');
        if ($tel !== '') $cambios['telefono'] = $tel;
        if (!empty($d['email'])) $cambios['email'] = mb_strtolower(trim($d['email']));
        if (trim((string) ($d['direccion'] ?? '')) !== '') $cambios['direccion'] = trim($d['direccion']);
        if ($cambios) $p->update($cambios);
        return response()->json(self::datosCliente($cliente->fresh('persona')));
    }

    // Crea un cliente desde la caja (nombre, cédula, WhatsApp y dirección)
    public function crearCliente(Request $request)
    {
        $d = $request->validate([
            'nombre' => 'required|string|min:2|max:80',
            'documento' => ['nullable', 'string', 'max:20', \App\Support\Validar::documento()],
            'telefono' => ['nullable', 'string', 'max:20', \App\Support\Validar::celular()],
            'direccion' => 'nullable|string|max:80',
        ], [
            'nombre.required' => 'Escriba el nombre del cliente.',
            'documento.max' => 'La cédula es muy larga.',
            'telefono.max' => 'El WhatsApp es muy largo.',
            'direccion.max' => 'La dirección es muy larga (máximo 80 letras).',
        ]);
        $doc = preg_replace('/[^0-9A-Za-z-]/', '', (string) ($d['documento'] ?? ''));
        $tel = preg_replace('/\D/', '', (string) ($d['telefono'] ?? ''));
        // Donde el cliente es obligatorio, un nombre solo no sirve: se pide cédula o WhatsApp
        if ($doc === '' && $tel === '' && \App\Support\TiendaActual::tienda()->cliente_obligatorio) {
            throw ValidationException::withMessages(['telefono' => 'Escriba la cédula o el WhatsApp del cliente.']);
        }

        // Si ya existe en esta tienda (misma cédula o mismo WhatsApp), se devuelve ese
        $existente = \App\Models\Cliente::with('persona')->whereHas('persona', function ($p) use ($doc, $tel) {
            $p->where(function ($w) use ($doc, $tel) {
                if ($doc !== '') $w->orWhere('numero_documento', $doc);
                if ($tel !== '') $w->orWhere('telefono', $tel);
            });
        })->when($doc === '' && $tel === '', fn ($q) => $q->whereRaw('1 = 0'))->first();

        if ($existente) {
            $c = $existente;
            $existia = true;
        } else {
            $c = DB::transaction(function () use ($d, $doc, $tel) {
                $persona = \App\Models\Persona::create([
                    'razon_social' => trim($d['nombre']),
                    'direccion' => trim((string) ($d['direccion'] ?? '')),
                    'telefono' => $tel ?: null,
                    'tipo_persona' => 'natural',
                    'documento_id' => \App\Models\Documento::orderByRaw("tipo_documento = 'Cédula de ciudadanía' desc")->value('id'),
                    'numero_documento' => $doc ?: ($tel ? 'TEL-' . $tel : 'C-' . now()->format('ymdHis')),
                ]);
                return $persona->cliente()->create(['persona_id' => $persona->id])->load('persona');
            });
            $existia = false;
        }

        return response()->json(self::datosCliente($c) + ['existia' => $existia]);
    }

    // Tiquete para impresora térmica de 80 mm
    public function ticket(PosVenta $venta)
    {
        $this->autorizar($venta);
        return view('pos.ticket', [
            'venta' => $venta->load(['items', 'pagos.metodo', 'user:id,name', 'documento']),
            'negocio' => Negocio::datos(),
        ]);
    }

    // Factura que ve el cliente desde el enlace de WhatsApp (enlace firmado, sin iniciar sesión)
    public function facturaPublica(Request $request, PosVenta $venta)
    {
        abort_unless($request->hasValidSignature(), 403, 'El enlace de la factura no es válido.');
        // La factura se muestra con los datos, moneda y zona horaria de la tienda que vendió
        \App\Support\TiendaActual::set($venta->tienda_id);
        $zona = \App\Support\Paises::datos(optional($venta->tienda)->pais)['zona'];
        date_default_timezone_set($zona);
        config(['app.timezone' => $zona]);
        return view('pos.factura', [
            'venta' => $venta->load(['items', 'pagos.metodo', 'user:id,name', 'documento']),
            'negocio' => Negocio::datos(),
        ]);
    }

    public function ventas(Request $request)
    {
        $todas = Auth::user()->can('ver-cajas-todas');
        $ventas = PosVenta::with(['user:id,name', 'pagos.metodo', 'documento', 'correcciones:id,pos_venta_id,detalle', 'items.variante.producto'])
            ->when(!$todas, fn ($q) => $q->where('user_id', Auth::id()))
            ->when($request->get('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")->orWhere('cliente_nombre', 'like', "%$t%")->orWhere('cliente_telefono', 'like', "%$t%")))
            ->latest()
            ->paginate(30)
            ->withQueryString();
        return view('pos.ventas', compact('ventas'));
    }

    // Anula la venta y devuelve las prendas al inventario
    public function anular(PosVenta $venta)
    {
        DB::transaction(function () use ($venta) {
            \App\Models\Tienda::whereKey(\App\Support\TiendaActual::id())->lockForUpdate()->first();
            $venta = PosVenta::whereKey($venta->id)->lockForUpdate()->first();
            if ($venta->estado !== 'pagada') {
                return;
            }
            abort_if(Caja::whereKey($venta->caja_id)->lockForUpdate()->value('estado') !== 'abierta', 422, 'Solo se pueden anular ventas de una caja abierta.');
            abort_if(\App\Models\Separado::where('pos_venta_id', $venta->id)->exists(), 422, 'Esta venta es un separado que ya se entregó: los abonos ya entraron a la caja. Si el cliente devuelve la prenda, haga una devolución.');
            abort_if(\App\Models\Devolucion::vigentes()->where('pos_venta_id', $venta->id)->exists(), 422, 'Esta venta tiene devoluciones; no se puede anular.');
            // Fiada: si ya abonaron no se anula; si no, la deuda desaparece con la venta
            $credito = \App\Models\Credito::where('pos_venta_id', $venta->id)->where('estado', '<>', 'anulado')->lockForUpdate()->first();
            abort_if($credito && $credito->abonado > 0, 422, 'Esta venta fiada ya tiene abonos; no se puede anular.');
            $credito?->update(['estado' => 'anulado']);
            \App\Models\Cotizacion::where('pos_venta_id', $venta->id)->update(['pos_venta_id' => null, 'estado' => 'pendiente']);
            foreach ($venta->items as $item) {
                if ($item->variante && $item->variante->controla) {
                    $item->variante->moverStock((float) $item->cantidad, 'anulacion', $venta->numero);
                }
            }
            $venta->update(['estado' => 'anulada', 'anulada_en' => now(), 'anulada_por' => Auth::id()]);
            // Lo que pagó con saldo a favor vuelve a su nota crédito
            foreach ($venta->pagos()->with('metodo')->get() as $p) \App\Models\Devolucion::moverSaldo($p, (float) $p->monto);
            // Si ya salió como documento electrónico, la anulación se hace con nota crédito ante la DIAN
            $nc = \App\Support\Dian\Facturador::notaCredito($venta, 'Anulación de la venta ' . $venta->numero, '2');
            \App\Support\Dian\Facturador::enviarDespues($nc);
            if ($nc) session()->flash('nc', $nc->numero);
        }, 3);
        return back()->with('success', 'Venta anulada y prendas devueltas al inventario.' . (session('nc') ? ' Se generó la nota crédito electrónica ' . session('nc') . ' para la DIAN.' : ''));
    }

    private function autorizar(PosVenta $venta): void
    {
        abort_unless((int) $venta->user_id === (int) Auth::id() || Auth::user()->can('ver-cajas-todas'), 403);
    }
}

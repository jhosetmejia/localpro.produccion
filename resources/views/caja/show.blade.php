@extends('layouts.app')

@section('title', 'Caja #' . $caja->id)

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small>{{ $caja->user->name ?? '' }} · {{ $caja->abierta_en->format('d/m/Y h:i a') }}{{ $caja->user?->retirado_en ? ' · se retiró el ' . $caja->user->retirado_en->format('d/m/Y') : '' }}</small><h1>Caja #{{ $caja->id }} <span>{{ $caja->estado }}</span></h1></div>
        <div class="lp-quick">
            @if ($caja->estado === 'abierta' && (int) $caja->user_id === (int) auth()->id())
                <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="fa-solid fa-cash-register me-1"></i>Ir al POS</a>
                <a href="{{ route('cajas.cerrar') }}" class="btn btn-dark"><i class="fa-solid fa-lock me-1"></i>Cerrar caja</a>
            @elseif ($caja->estado === 'abierta' && $encargado)
                <a href="{{ route('cajas.cerrarOtra', $caja) }}" class="btn btn-dark"><i class="fa-solid fa-lock me-1"></i>Cerrar esta caja</a>
            @elseif ($caja->estado === 'cerrada')
                <a href="{{ route('cajas.reporte', $caja) }}" target="_blank" class="btn btn-dark"><i class="fa-solid fa-print me-1"></i>Imprimir cuadre</a>
            @endif
        </div>
    </div>
    @include('layouts.partials.lp-flash')

    @php $dif = $caja->diferencia === null ? null : (float) $caja->diferencia; $min = \App\Support\CajaSegura::minimo(); $noCuadro = $dif !== null && abs($dif) >= $min; @endphp

    @if ($caja->nota_apertura)
    <div class="lp-box mb-3"><b>Nota al abrir:</b> {{ $caja->nota_apertura }}</div>
    @endif
    @if ($caja->estado === 'anulada')
    <div class="lp-box mb-3"><b><i class="fa-solid fa-ban me-1"></i>Caja anulada</b> el {{ $caja->cerrada_en?->format('d/m/Y h:i a') }}. No cuenta en ningún cuadre.<br><b>Motivo:</b> {{ $caja->nota_cierre }}</div>
    @endif
    @if ($anulable)
    <details class="lp-box mb-3" {{ $errors->has('motivo_anular') ? 'open' : '' }}>
        <summary style="cursor:pointer;list-style:none"><h3 class="mb-0"><span><i class="fa-solid fa-ban me-1"></i> ¿Se abrió por error? Anular caja</span></h3><small class="text-muted">Se puede porque no tiene ventas ni otros movimientos.</small></summary>
        <form method="post" action="{{ route('cajas.anular', $caja) }}" class="mt-3" data-confirm="¿Anular la caja #{{ $caja->id }}?" data-confirm-texto="Queda en el historial como anulada, con el motivo. No se puede deshacer." data-confirm-ok="Sí, anular" data-peligro>
            @csrf
            <label class="form-label" for="motivoAnular">Motivo</label>
            <input name="motivo_anular" id="motivoAnular" class="form-control mb-2" minlength="3" maxlength="200" value="{{ old('motivo_anular') }}" placeholder="Ej: se abrió por error" required>
            <button class="btn btn-dark"><i class="fa-solid fa-ban me-1"></i>Anular caja</button>
        </form>
    </details>
    @endif

    @if ($noCuadro)
    <div class="lp-box mb-3" style="border:2px solid {{ $dif < 0 ? '#f3b6cf' : '#f1d58a' }}">
        <h3 class="mb-1" style="color:{{ $dif < 0 ? '#b0206a' : '#8a6400' }}"><span><i class="fa-solid fa-scale-unbalanced me-1"></i>{{ $dif < 0 ? 'Faltaron' : 'Sobraron' }} @pesos(abs($dif))</span></h3>
        <p class="mb-2">Debía haber <b>@pesos($caja->efectivo_esperado)</b> y se contaron <b>@pesos($caja->efectivo_contado)</b>.</p>
        @if ($caja->explicacion)
        <p class="mb-0"><b>Explicación:</b> {{ $caja->explicacion }}</p>
        @else
        <form method="post" action="{{ route('cajas.explicar', $caja) }}">
            @csrf
            <label class="form-label">¿Qué pasó? <span class="text-muted fw-normal">(se escribe una sola vez)</span></label>
            <input name="explicacion" class="form-control mb-2" minlength="5" maxlength="160" value="{{ old('explicacion') }}" placeholder="Ej: di mal un cambio de $10.000" required>
            <button class="btn btn-dark"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar explicación</button>
        </form>
        @endif
    </div>
    @endif

    @if ($ciego)
    <div class="lp-box mb-3 d-flex gap-3 align-items-center">
        <i class="fa-solid fa-eye-slash" style="font-size:1.6rem;color:#16b34a"></i>
        <div><b>El cuadre sale al cerrar.</b><br><small class="text-muted">Cuando cierre la caja, cuente el efectivo y el sistema le dice si cuadró.</small></div>
    </div>
    @else
    <div class="lp-kpis">
        <div class="lp-kpi hero"><div class="ic"><i class="fa-solid fa-sack-dollar"></i></div><div class="lbl">Entró</div><div class="val">@pesos($totales->sum('total'))</div><div class="sub">{{ $ventas->where('estado', 'pagada')->count() }} ventas{{ ($ab = $caja->totalAbonos()) != 0 ? ' + abonos ' . dinero($ab) : '' }}</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-money-bill-wave"></i></div><div class="lbl">Efectivo que debe haber</div><div class="val">@pesos($esperado)</div><div class="sub">Incluye la base de @pesos($caja->monto_inicial)</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-scale-balanced"></i></div><div class="lbl">Diferencia</div><div class="val">{{ $dif === null ? '—' : ($noCuadro ? ($dif < 0 ? 'Faltó ' : 'Sobró ') . dinero(abs($dif)) : 'Cuadró') }}</div><div class="sub">{{ $caja->estado === 'abierta' ? 'Se calcula al cerrar' : ($caja->estado === 'anulada' ? 'Caja anulada' : 'Contó ' . dinero($caja->efectivo_contado)) }}</div></div>
    </div>
    @endif

    @if ($caja->estado === 'cerrada' && $caja->deja_en_caja !== null)
    <div class="lp-box mb-3">Quedaron <b>@pesos($caja->deja_en_caja)</b> en el cajón y se entregaron <b>@pesos(max(0, $caja->efectivo_contado - $caja->deja_en_caja))</b>{{ $caja->entrega_a ? ' a ' . $caja->entrega_a : '' }}.</div>
    @endif

    @unless ($ciego)
    @include('caja._movimientos')
    @endunless

    @if ($caja->estado === 'abierta' && (int) $caja->user_id === (int) auth()->id())
    <details class="lp-box mb-3" {{ $errors->hasAny(['valor', 'recibe']) ? 'open' : '' }}>
        <summary style="cursor:pointer;list-style:none"><h3 class="mb-0"><span><i class="fa-solid fa-hand-holding-dollar me-1"></i> Retirar efectivo de la caja</span></h3><small class="text-muted">Para guardar o consignar plata a mitad de turno. No es un gasto.</small></summary>
        <form method="post" action="{{ route('cajas.retiro') }}" class="mt-3" data-confirm="¿Registrar el retiro?" data-confirm-texto="Esa plata deja de contar en su caja y el dueño recibe el aviso." data-confirm-ok="Sí, registrar">
            @csrf
            <div class="row g-2">
                <div class="col-sm-4"><label class="form-label">Valor</label><input data-dinero type="number" name="valor" min="0" step="{{ paso_dinero() }}" class="form-control" value="{{ old('valor') }}" required></div>
                <div class="col-sm-4"><label class="form-label">¿Quién recibe la plata?</label><input name="recibe" class="form-control" maxlength="80" value="{{ old('recibe') }}" required></div>
                <div class="col-sm-4"><label class="form-label">Nota (opcional)</label><input name="nota" class="form-control" maxlength="255" value="{{ old('nota') }}" placeholder="Ej: para consignar"></div>
            </div>
            <button class="btn btn-dark mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Registrar retiro</button>
        </form>
    </details>
    @endif

    @if ($encargado && $caja->estado === 'cerrada')
    <details class="lp-box mb-3">
        <summary style="cursor:pointer;list-style:none"><h3 class="mb-0"><span><i class="fa-solid fa-pen me-1"></i> Corregir el conteo</span></h3><small class="text-muted">Si al cerrar escribieron mal el efectivo contado.</small></summary>
        <form method="post" action="{{ route('cajas.recontar', $caja) }}" class="mt-3">
            @csrf
            <div class="row g-2">
                <div class="col-sm-5"><label class="form-label">Efectivo contado de verdad</label><input data-dinero type="number" name="efectivo_contado" min="0" step="{{ paso_dinero() }}" class="form-control" value="{{ (float) $caja->efectivo_contado }}" required></div>
                <div class="col-sm-7"><label class="form-label">Motivo</label><input name="motivo" class="form-control" minlength="3" maxlength="200" required></div>
            </div>
            <button class="btn btn-dark mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar corrección</button>
        </form>
    </details>
    @endif

    @if ($eventos->isNotEmpty())
    <div class="lp-box mb-3">
        <h3><span><i class="fa-solid fa-shield-halved me-1"></i> Para revisar en esta caja</span></h3>
        <ul class="lp-list">
            @foreach ($eventos as $ev)
            @php $tp = \App\Support\CajaSegura::TIPOS[$ev->tipo] ?? ['fa-vault', '', 5, $ev->tipo]; @endphp
            <li><div class="av"><i class="fa-solid {{ $tp[0] }}"></i></div><div class="t"><b>{{ $tp[3] }}</b><small>{{ $ev->created_at->format('d/m h:i a') }} · {{ $ev->user->name ?? '—' }}{{ $ev->detalle ? ' · ' . $ev->detalle : '' }}</small></div>@if ($ev->valor !== null)<span class="m">@pesos(abs($ev->valor))</span>@endif</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="lp-grid">
        <div class="lp-box">
            <h3>Ventas del turno</h3>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>N.º</th><th>Hora</th><th>Cliente</th><th>Pago</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($ventas as $v)
                    <tr class="{{ $v->estado === 'anulada' ? 'opacity-50' : '' }}">
                        <td class="fw-bold">{{ $v->numero }}</td>
                        <td>{{ $v->created_at->format('h:i a') }}</td>
                        <td>{{ $v->cliente_nombre ?? 'Mostrador' }}</td>
                        <td><small>{{ $v->pagos->map(fn ($p) => $p->metodo->nombre)->implode(', ') }}</small></td>
                        <td class="fw-bold">@pesos($v->total) @if ((float) $v->descuento > 0)<small class="d-block text-muted fw-normal">Desc. @pesos($v->descuento)</small>@endif @if($v->estado === 'anulada')<span class="badge bg-danger">Anulada</span>@endif</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('pos.ticket', $v) }}" target="_blank" class="btn btn-sm btn-info"><i class="fa-solid fa-receipt"></i></a>
                            @if ($v->estado === 'pagada' && $caja->estado === 'abierta')
                            @can('anular-venta-pos')
                            <form method="post" action="{{ route('pos.anular', $v) }}" class="d-inline" data-confirm="¿Anular la venta {{ $v->numero }}?" data-confirm-texto="Las prendas vuelven al inventario y la venta no suma en la caja." data-confirm-ok="Sí, anular" data-peligro>@csrf<button class="btn btn-sm btn-danger"><i class="fa-solid fa-ban"></i></button></form>
                            @endcan
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="lp-empty">Aún no hay ventas en esta caja.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @unless ($ciego)
        <div class="lp-box">
            <h3>Por método de pago</h3>
            <ul class="lp-list">
                @forelse ($totales as $t)
                <li><div class="av"><i class="fa-solid {{ $t->es_efectivo ? 'fa-money-bill-wave' : 'fa-mobile-screen-button' }}"></i></div><div class="t"><b>{{ $t->nombre }}</b><small>{{ $t->ventas }} venta(s)</small></div><span class="m">@pesos($t->total)</span></li>
                @empty
                <li class="lp-empty">Sin pagos todavía.</li>
                @endforelse
                @foreach ($reembolsos as $r)
                <li><div class="av" style="color:#b0206a"><i class="fa-solid fa-rotate-left"></i></div><div class="t"><b>Devoluciones en {{ $r->nombre }}</b><small>{{ $r->n }} devolución(es)</small></div><span class="m" style="color:#b0206a">-@pesos($r->total)</span></li>
                @endforeach
                @php $egCaja = $caja->totalEgresos(); @endphp
                @if ($egCaja > 0)
                <li><div class="av" style="color:#b0206a"><i class="fa-solid fa-arrow-trend-down"></i></div><div class="t"><b>Egresos pagados con la caja</b><small>{{ $caja->egresos()->count() }} egreso(s) · <a href="{{ route('egresos.index') }}">ver</a></small></div><span class="m" style="color:#b0206a">-@pesos($egCaja)</span></li>
                @endif
                @if (($rtCaja = $caja->totalRetiros()) > 0)
                <li><div class="av" style="color:#0f4c81"><i class="fa-solid fa-hand-holding-dollar"></i></div><div class="t"><b>Retiros de efectivo</b><small>Plata sacada a mitad de turno</small></div><span class="m" style="color:#b0206a">-@pesos($rtCaja)</span></li>
                @endif
            </ul>
        </div>
        @endunless
    </div>
</div>
@endsection

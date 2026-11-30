@extends('layouts.app')

@section('title', 'Facturación de mi plan')

@section('content')
<style>
    .fx-wrap{display:grid;grid-template-columns:220px 1fr;gap:18px;align-items:start}
    .fx-nav{position:sticky;top:80px;background:#fff;border:1.5px solid #e3efe5;border-radius:18px;padding:10px}
    .fx-nav small{display:block;font-weight:800;color:#5b665e;padding:6px 10px;text-transform:uppercase;letter-spacing:.06em;font-size:.72rem}
    .fx-nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;color:#151a17;text-decoration:none;font-weight:700}
    .fx-nav a:hover{background:#f1f8f3}
    .fx-nav a i{width:18px;text-align:center;color:#16b34a}
    .fx-sec{scroll-margin-top:90px}
    .fx-estado{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
    .fx-estado .ok{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;font-size:1.3rem;flex:none}
    .fx-tabla td,.fx-tabla th{vertical-align:middle;white-space:nowrap}
    .fx-seg{display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px dashed #e3efe5}
    .fx-seg:last-child{border-bottom:0}
    .fx-seg i{color:#16b34a;margin-top:4px;width:18px;text-align:center}
    @media (max-width:860px){.fx-wrap{grid-template-columns:1fr}.fx-nav{position:static;display:flex;overflow-x:auto;gap:4px}.fx-nav small{display:none}.fx-nav a{white-space:nowrap}}
</style>
@php
    $f = fn ($v, $m = 'COP') => \App\Support\Moneda::formato($v, $m);
    $vencido = $tienda->plan_vencido;
    $diasRestan = $tienda->plan_vence && !$vencido ? (int) today()->diffInDays($tienda->plan_vence) : null;
@endphp
<div class="lp-dash">
    <div class="lp-hello">
        <div><small>LocalPro</small><h1>Facturación de <span>mi plan</span></h1><span class="text-muted fw-semibold">{{ $tienda->nombre }}</span></div>
        <a href="{{ route('plan.index') }}" class="btn btn-light"><i class="fa-solid fa-gem me-1"></i>Ver planes</a>
    </div>
    @include('layouts.partials.lp-flash')

    <div class="fx-wrap">
        <nav class="fx-nav">
            <small>Facturación</small>
            <a href="#suscripcion"><i class="fa-solid fa-crown"></i>Suscripción</a>
            <a href="#historial"><i class="fa-solid fa-clock-rotate-left"></i>Historial de pagos</a>
            <a href="#datos"><i class="fa-solid fa-id-card"></i>Datos de facturación</a>
            <a href="#medios"><i class="fa-solid fa-credit-card"></i>Medios de pago</a>
        </nav>

        <div>
            {{-- Suscripción --}}
            <div class="lp-box mb-3 fx-sec" id="suscripcion">
                <h3><span>Suscripción</span></h3>
                <div class="fx-estado">
                    <div class="ok" style="background:{{ $vencido ? '#ffe9f3' : '#e8f8ec' }};color:{{ $vencido ? '#9b1c5a' : '#11702f' }}"><i class="fa-solid {{ $vencido ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i></div>
                    <div style="flex:1;min-width:220px">
                        <div class="fw-bold fs-5">Licencia LocalProo · {{ $tienda->plan->nombre ?? 'Prueba gratis' }}</div>
                        <div class="text-muted fw-semibold">
                            @if (!$tienda->plan_vence) Sin vencimiento
                            @elseif ($vencido) <span style="color:#9b1c5a">Venció el {{ $tienda->plan_vence->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</span>
                            @else Activa hasta el <b>{{ $tienda->plan_vence->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</b> ({{ $diasRestan }} {{ $diasRestan === 1 ? 'día' : 'días' }})
                            @endif
                        </div>
                        @if ($ultimo && $ultimo->periodo_desde)
                            <small class="text-muted">Último período pagado: {{ $ultimo->duracion_texto }}, del {{ $ultimo->periodo_desde->format('d/m/Y') }} al {{ optional($ultimo->periodo_hasta)->format('d/m/Y') }}.</small>
                        @endif
                    </div>
                    <a href="{{ route('plan.index') }}" class="btn {{ $vencido || ($diasRestan !== null && $diasRestan <= 30) ? 'btn-success' : 'btn-light' }} fw-bold" style="border-radius:999px"><i class="fa-solid fa-rotate me-1"></i>Renovar</a>
                </div>
                <div class="row g-2 mt-2">
                    <div class="col-6"><div class="p-3 rounded-4" style="background:#f4f8f5"><small class="text-muted fw-bold d-block">Pagos realizados</small><b class="fs-5">{{ $numPagos }}</b></div></div>
                    <div class="col-6"><div class="p-3 rounded-4" style="background:#f4f8f5"><small class="text-muted fw-bold d-block">Total pagado</small><b class="fs-5">{{ $f($totalPagado, $tienda->moneda_cobro) }}</b></div></div>
                </div>
            </div>

            {{-- Historial --}}
            <div class="lp-box mb-3 fx-sec" id="historial">
                <h3><span>Historial de pagos</span></h3>
                <p class="text-muted small">Cada pago aprobado tiene su comprobante con el período que cubre. Descárguelo en PDF o envíeselo a su contador.</p>
                @if ($pagos->count())
                <div class="table-responsive">
                    <table class="table align-middle fx-tabla">
                        <thead><tr><th>Fecha</th><th>Concepto</th><th>Período</th><th class="text-end">Valor</th><th>Estado</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($pagos as $pg)
                            <tr>
                                <td class="small">{{ $pg->created_at->format('d/m/Y') }}<br><span class="text-muted">{{ $pg->referencia }}</span></td>
                                <td><b>{{ $pg->plan->nombre ?? 'Plan' }}</b>@if ($pg->estado === 'aprobado')<br><small class="text-muted">{{ $pg->duracion_texto }}</small>@endif</td>
                                <td class="small">{{ $pg->periodo_desde ? $pg->periodo_desde->format('d/m/Y') . ' → ' . optional($pg->periodo_hasta)->format('d/m/Y') : '—' }}</td>
                                <td class="text-end fw-bold">{{ $pg->monto_texto }}</td>
                                <td><span class="badge {{ $pg->estado === 'aprobado' ? 'bg-success' : ($pg->estado === 'pendiente' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ $pg->estado === 'aprobado' ? 'Pagado' : ucfirst($pg->estado) }}</span></td>
                                <td class="text-end">
                                    @if ($pg->estado === 'aprobado')
                                        <a href="{{ $pg->url_comprobante }}" target="_blank" class="btn btn-sm btn-dark" style="border-radius:999px"><i class="fa-solid fa-file-arrow-down me-1"></i>Comprobante</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $pagos->fragment('historial')->links() }}
                @else
                    <div class="lp-empty">Aún no hay pagos registrados.</div>
                @endif
            </div>

            {{-- Datos de facturación --}}
            <div class="lp-box mb-3 fx-sec" id="datos">
                <h3><span>Datos de facturación</span></h3>
                <p class="text-muted small">Así salen sus datos en los comprobantes de pago de LocalProo. Si cambia algo, los comprobantes se actualizan.</p>
                @can('editar-negocio')
                <form method="post" action="{{ route('plan.datosFacturacion') }}" class="row g-2">
                    @csrf @method('PUT')
                    <div class="col-md-6"><label class="form-label">Razón social o nombre del titular</label><input name="razon_social" class="form-control" maxlength="120" value="{{ old('razon_social', $tienda->razon_social) }}" placeholder="{{ $tienda->nombre }}"></div>
                    <div class="col-8 col-md-4"><label class="form-label">NIT o cédula</label><input name="nit" class="form-control" maxlength="30" inputmode="numeric" value="{{ old('nit', $tienda->nit) }}"></div>
                    <div class="col-4 col-md-2"><label class="form-label">DV</label><input name="dv" class="form-control" maxlength="1" inputmode="numeric" value="{{ old('dv', $tienda->dv) }}"></div>
                    <div class="col-md-6"><label class="form-label">Dirección</label><input name="direccion" class="form-control" maxlength="120" value="{{ old('direccion', $tienda->direccion) }}"></div>
                    <div class="col-md-6"><label class="form-label">Ciudad</label><input name="ciudad" class="form-control" maxlength="80" value="{{ old('ciudad', $tienda->ciudad) }}"></div>
                    <div class="col-md-6"><label class="form-label">Correo para comprobantes</label><input name="email_facturacion" type="email" class="form-control" maxlength="120" value="{{ old('email_facturacion', $tienda->email_facturacion) }}" placeholder="{{ $tienda->email }}"></div>
                    <div class="col-md-6 d-flex align-items-end"><button class="btn btn-success fw-bold w-100" style="border-radius:999px"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar datos</button></div>
                </form>
                @else
                    <div class="small"><b>{{ $tienda->razon_social ?: $tienda->nombre }}</b>{{ $tienda->nit ? ' · NIT ' . $tienda->nit : '' }}<br><span class="text-muted">Solo el dueño o el administrador del negocio puede cambiarlos.</span></div>
                @endcan
            </div>

            {{-- Medios de pago --}}
            <div class="lp-box mb-3 fx-sec" id="medios">
                <h3><span>Medios de pago</span></h3>
                <div class="fx-seg"><i class="fa-solid fa-building-columns"></i><div><b>Pago en línea con Wompi (Bancolombia)</b><br><small class="text-muted">Tarjeta débito o crédito, PSE, Nequi o botón Bancolombia. {{ $wompi ? '' : '(Por ahora el pago se coordina por WhatsApp con LocalProo.)' }}</small></div></div>
                <div class="fx-seg"><i class="fa-solid fa-lock"></i><div><b>Sus datos de pago están protegidos</b><br><small class="text-muted">LocalProo no ve ni guarda los números de su tarjeta ni sus claves: el pago lo procesa Wompi, pasarela de pagos de Bancolombia.</small></div></div>
                <div class="fx-seg"><i class="fa-solid fa-hand-holding-dollar"></i><div><b>Sin cobros automáticos</b><br><small class="text-muted">Nunca le cobramos sin que usted pague. Le avisamos por correo y en el sistema antes de que venza su plan.</small></div></div>
                <div class="fx-seg"><i class="fa-solid fa-file-contract"></i><div><b>Condiciones claras</b><br><small class="text-muted">Lo que incluye el plan, los cambios de precio (avisados con 30 días) y qué pasa si no renueva están en las <a href="{{ route('legal.terminos') }}" target="_blank">condiciones de uso</a>.</small></div></div>
                @if ($soporte)
                <div class="fx-seg"><i class="fa-brands fa-whatsapp"></i><div><b>¿Dudas con un pago?</b><br><small><a href="https://wa.me/{{ $soporte }}?text={{ rawurlencode('Hola LocalProo, tengo una duda con un pago de ' . $tienda->nombre . ' (#' . $tienda->id . ')') }}" target="_blank" class="fw-bold" style="color:#16b34a">Escríbanos por WhatsApp</a></small></div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

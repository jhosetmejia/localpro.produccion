@extends('layouts.app')

@section('title', 'Pagos Bre-B')

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><i class="fa-solid fa-crown me-1"></i>Administrador LocalPro</small><h1>Pagos <span>Bre-B</span></h1></div>
        <div class="lp-kpi" style="padding:.8rem 1.2rem"><div class="lbl">Aprobado hoy por Bre-B</div><div class="val" style="font-size:1.8rem">{{ \App\Support\Moneda::formato($hoy, 'COP', true) }}</div></div>
    </div>
    @include('layouts.partials.lp-flash')

    @if ($llave === '')
    <div class="lp-box mb-3" style="background:#fff5d6;border-color:#f3e0a6">
        <p class="mb-0 small">Bre-B está apagado: ponga su llave en <a href="{{ route('admin.planes.index') }}#breb">Planes y cobros</a>. Mientras no haya llave, NES y PFN siguen cobrando solo con Wompi.</p>
    </div>
    @endif

    <div class="lp-box mb-3">
        <h3><span><i class="fa-solid fa-hourglass-half me-1"></i> Por revisar ({{ $pend->count() }})</span></h3>
        <p class="small text-muted">Revise en la app de su banco que la plata llegó a la llave <b>{{ $llave ?: '—' }}</b> y apruebe. Al aprobar, se entrega solo en NES/PFN.</p>
        @forelse ($pend as $p)
        <div class="d-flex gap-3 flex-wrap align-items-center py-2" style="border-bottom:1px solid #eef2ef">
            <div class="flex-grow-1" style="min-width:220px">
                <b>{{ \App\Support\Moneda::formato($p->monto, 'COP', true) }}</b> · {{ strtoupper($p->origen) }} · {{ $p->concepto }}
                <small class="d-block text-muted">{{ $p->nombre ?: 'Sin nombre' }}{{ $p->telefono ? ' · ' . $p->telefono : '' }} · subió el comprobante {{ $p->breb_at->timezone('America/Bogota')->format('d/m h:i a') }} · {{ $p->referencia }}</small>
            </div>
            <a class="btn btn-sm btn-light" target="_blank" href="{{ route('admin.pagosBreb.archivo', $p) }}"><i class="fa-solid fa-receipt me-1"></i>Ver comprobante</a>
            <form method="post" action="{{ route('admin.pagosBreb.aprobar', $p) }}" class="m-0" data-confirm="¿La plata ya está en la cuenta?" data-confirm-texto="Se aprueba el pago de {{ \App\Support\Moneda::formato($p->monto, 'COP', true) }} y se entrega en {{ strtoupper($p->origen) }}." data-confirm-ok="Sí, aprobar">@csrf<button class="btn btn-sm btn-success"><i class="fa-solid fa-check me-1"></i>Aprobar</button></form>
            <form method="post" action="{{ route('admin.pagosBreb.rechazar', $p) }}" class="m-0" data-confirm="¿Rechazar este pago?" data-confirm-texto="La plata no llegó o el comprobante no corresponde." data-confirm-ok="Sí, rechazar" data-peligro>@csrf<button class="btn btn-sm btn-outline-danger">Rechazar</button></form>
        </div>
        @empty
        <p class="lp-empty mb-0">No hay comprobantes por revisar.</p>
        @endforelse
    </div>

    <div class="lp-box">
        <h3><span><i class="fa-solid fa-clock-rotate-left me-1"></i> Últimos revisados</span></h3>
        @forelse ($hechos as $p)
        <div class="d-flex gap-2 flex-wrap align-items-center py-1 small" style="border-bottom:1px solid #eef2ef">
            <span class="badge {{ $p->estado === 'aprobado' ? 'bg-success' : 'bg-secondary' }}">{{ $p->estado }}</span>
            <b>{{ \App\Support\Moneda::formato($p->monto, 'COP', true) }}</b> · {{ strtoupper($p->origen) }} · {{ $p->concepto }} · {{ $p->nombre }}
            <span class="text-muted ms-auto">{{ $p->updated_at->timezone('America/Bogota')->format('d/m h:i a') }}{{ $p->estado === 'aprobado' && ! $p->notificado_at ? ' · entregando…' : '' }}</span>
        </div>
        @empty
        <p class="lp-empty mb-0">Todavía nada.</p>
        @endforelse
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Créditos (fiados)')

@push('css')
<style>
.cr-fil{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem}
.cr-fil a{border-radius:999px;padding:.45rem .9rem;font-weight:800;font-size:.85rem;text-decoration:none;background:#fff;border:1.5px solid #e3ebe6;color:#151a17}
.cr-fil a.on{background:#0b0d0c;color:#a6f34a;border-color:#0b0d0c}
.cr-row{display:flex;gap:.5rem;align-items:stretch;margin-bottom:.6rem}
.cr-card{flex:1 1 auto;min-width:0;display:flex;gap:1rem;align-items:center;flex-wrap:wrap;background:#fff;border:1.5px solid #e3ebe6;border-radius:20px;padding:.9rem 1rem;text-decoration:none;color:inherit}
.cr-card:hover{border-color:#2fd15a;color:inherit}
.cr-card .t{flex:1 1 200px;min-width:0}.cr-card .t b{display:block}
.cr-card small{color:#6b7570;font-weight:600}
.cr-card .m{text-align:right}.cr-card .m b{display:block;font-size:1.1rem}
.cr-est{font-size:.72rem;font-weight:800;border-radius:999px;padding:.2rem .6rem;white-space:nowrap;background:#e8f8ec;color:#11702f}
.cr-est.v{background:#fde8e8;color:#9b1c1c}
.cr-wa{flex:none;width:54px;border-radius:20px;background:#25d366;color:#fff;display:grid;place-items:center;font-size:1.45rem;text-decoration:none}
.cr-wa:hover{background:#1ebe5b;color:#fff}
</style>
@endpush

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><i class="fa-solid fa-hand-holding-dollar me-1"></i>Ventas</small><h1>Créditos <span>(fiados)</span></h1>
            <span class="text-muted fw-semibold">Quién le debe, cuánto y desde cuándo. Cada abono entra a su caja.</span></div>
        <div class="lp-quick"><a href="{{ route('pos.index') }}" class="btn btn-primary btn-lg"><i class="fa-solid fa-cash-register me-1"></i>Vender (POS)</a></div>
    </div>
    @include('layouts.partials.lp-flash')

    <div class="lp-kpis">
        <div class="lp-kpi hero"><div class="ic"><i class="fa-solid fa-hand-holding-dollar"></i></div><div class="lbl">Le deben</div><div class="val">{{ dinero($kpi['debe']) }}</div><div class="sub">{{ $kpi['clientes'] }} {{ $kpi['clientes'] == 1 ? 'cliente' : 'clientes' }}</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-calendar-xmark"></i></div><div class="lbl">Vencido</div><div class="val">{{ dinero($kpi['vencido']) }}</div><div class="sub">Ya pasó la fecha de pago</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-coins"></i></div><div class="lbl">Abonos de este mes</div><div class="val">{{ dinero($kpi['mes']) }}</div><div class="sub">Recibidos en caja</div></div>
    </div>

    <div class="lp-box">
        <form method="get" class="d-flex gap-2 mb-3 flex-wrap">
            <input type="hidden" name="ver" value="{{ $ver }}">
            <input name="q" value="{{ $q }}" class="form-control" style="max-width:320px" placeholder="Buscar: cliente, celular o cédula">
            <button class="btn btn-dark">Buscar</button>
        </form>
        <div class="cr-fil">
            @foreach (['todos' => 'Todos los que deben', 'vencidos' => 'Vencidos', 'aldia' => 'Al día'] as $k => $v)
            <a href="{{ route('creditos.index', ['ver' => $k, 'q' => $q ?: null]) }}" class="{{ $ver === $k ? 'on' : '' }}">{{ $v }}</a>
            @endforeach
        </div>
        @forelse ($lista as $c)
        @php
            $vence = $c->vence ? \Carbon\Carbon::parse($c->vence) : null;
            $venc = $vence && $vence->lt(today());
            $tel = \App\Http\Controllers\creditoController::telefono($c->cliente);
        @endphp
        <div class="cr-row">
            <a class="cr-card" href="{{ route('creditos.cuenta', $c->cliente_id) }}">
                <div class="t"><b>{{ $c->cliente?->persona?->razon_social ?? 'Cliente' }}</b>
                    <small>{{ $c->compras }} {{ $c->compras == 1 ? 'compra fiada' : 'compras fiadas' }} · desde el {{ \Carbon\Carbon::parse($c->desde)->format('d/m/Y') }}{{ $vence ? ' · paga el ' . $vence->format('d/m/Y') : '' }}</small></div>
                <div class="m"><small>Debe</small><b>{{ dinero($c->debe) }}</b>@if ($c->vencido > 0 && $c->vencido < $c->debe)<small>vencido {{ dinero($c->vencido) }}</small>@endif</div>
                <span class="cr-est {{ $venc ? 'v' : '' }}">{{ $venc ? 'Vencido hace ' . (int) $vence->diffInDays(today()) . ' d' : 'Al día' }}</span>
            </a>
            @if ($tel)<a class="cr-wa" target="_blank" rel="noopener" title="Recordarle por WhatsApp" aria-label="Recordarle por WhatsApp" href="https://wa.me/{{ $tel }}?text={{ rawurlencode(\App\Http\Controllers\creditoController::recordatorio($c->cliente, (float) $c->debe)) }}"><i class="fa-brands fa-whatsapp"></i></a>@endif
        </div>
        @empty
        <div class="lp-empty text-center py-4">
            <div style="font-size:2.2rem">🤝</div>
            <b>{{ $q !== '' || $ver !== 'todos' ? 'No hay clientes con deuda en esta búsqueda.' : 'Nadie le debe.' }}</b>
            <div class="text-muted">Para fiar: en Vender (POS) elija el cliente, toque <b>Cobrar</b> y luego <b>"Fiar lo que falta (a crédito)"</b>.</div>
        </div>
        @endforelse
        {{ $lista->links() }}
    </div>
</div>
@endsection

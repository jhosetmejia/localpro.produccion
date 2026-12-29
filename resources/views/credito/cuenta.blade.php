@extends('layouts.app')

@section('title', 'Cuenta de ' . ($cliente->persona->razon_social ?? 'cliente'))

@push('css')
<style>
.cu-top{background:#0b0d0c;color:#fff;border-radius:24px;padding:1.2rem 1.3rem;margin-bottom:1rem;display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center}
.cu-top small{color:#9fe3b0;font-weight:700}.cu-top h2{font-size:1.5rem;font-weight:900;margin:.1rem 0 0}
.cu-top .d{text-align:right}.cu-top .d b{display:block;font-size:1.9rem;font-weight:900;color:#ffcc33;line-height:1.1}.cu-top .d b.ok{color:#2fd15a}
.cu-abonar{background:linear-gradient(180deg,#f4fcf6,#fff);border:1.5px solid #bfeccb}
.cu-wa{background:#25d366;color:#fff;border:0}.cu-wa:hover{background:#1fb457;color:#fff}
.cu-c{border-bottom:1px solid #eef3ef;padding:.7rem 0}.cu-c:last-child{border:0}
.cu-c .f{display:flex;justify-content:space-between;gap:.8rem;align-items:flex-start}
.cu-c small{color:#6b7570;font-weight:600;display:block}
.cu-e{font-size:.72rem;font-weight:800;border-radius:999px;padding:.15rem .55rem;background:#fff5d6;color:#8a6400;white-space:nowrap}
.cu-e.pagado{background:#e8f8ec;color:#11702f}.cu-e.vencido{background:#fde8e8;color:#9b1c1c}.cu-e.anulado{background:#eef1ef;color:#6b7570}
</style>
@endpush

@section('content')
@php
    $tel = \App\Http\Controllers\creditoController::telefono($cliente);
    $ultimo = session('abono_nuevo') ? $abonos->firstWhere('id', session('abono_nuevo')) : null;
@endphp
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><i class="fa-solid fa-hand-holding-dollar me-1"></i>Créditos</small><h1>Cuenta del <span>cliente</span></h1></div>
        <div class="lp-quick"><a href="{{ route('creditos.index') }}" class="btn btn-light btn-lg"><i class="fa-solid fa-arrow-left me-1"></i>Créditos</a></div>
    </div>
    @include('layouts.partials.lp-flash')

    @if ($ultimo)
    <div class="lp-box mb-3 d-flex gap-2 flex-wrap align-items-center" style="border-color:#bfeccb">
        <div class="flex-grow-1"><b><i class="fa-solid fa-receipt me-1" style="color:#16b34a"></i>Abono {{ $ultimo->numero }} de {{ dinero($ultimo->monto) }}.</b> <span class="text-muted">Entréguele su recibo:</span></div>
        @if ($tel)<a class="btn cu-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $tel }}?text={{ rawurlencode(\App\Http\Controllers\creditoController::mensajeAbono($ultimo, $cliente)) }}"><i class="fa-brands fa-whatsapp me-1"></i>Enviar por WhatsApp</a>@endif
        <a class="btn btn-dark" target="_blank" href="{{ route('creditos.recibo', $ultimo) }}"><i class="fa-solid fa-print me-1"></i>Imprimir recibo</a>
    </div>
    @endif

    <div class="cu-top">
        <div><small>Cliente</small><h2>{{ $cliente->persona->razon_social }}</h2><span style="color:#c9d3cc">{{ $cliente->persona->telefono ?: 'Sin WhatsApp' }}</span></div>
        <div class="d"><small>{{ $deuda > 0 ? 'Debe' : 'No debe nada' }}</small><b class="{{ $deuda > 0 ? '' : 'ok' }}">{{ dinero($deuda) }}</b>@if ($vencido > 0)<span style="color:#ffb4b4;font-weight:700">Vencido: {{ dinero($vencido) }}</span>@endif</div>
    </div>

    <div class="lp-grid">
        <div>
            @if ($deuda > 0)
            <form method="post" action="{{ route('creditos.abonar', $cliente) }}" class="lp-box cu-abonar mb-3">
                @csrf
                <h3><span><i class="fa-solid fa-coins me-1"></i> Recibir abono</span></h3>
                @if (!$caja)<p class="small fw-bold" style="color:#a86b00">Para recibir el abono primero <a href="{{ route('cajas.abrir') }}">abra su caja</a>.</p>@endif
                <div class="row g-2 align-items-end">
                    <div class="col-sm-5"><label class="form-label">¿Cuánto abona?</label><input name="monto" id="crMonto" data-dinero type="number" min="0" step="{{ paso_dinero() }}" class="form-control form-control-lg fw-bold" required placeholder="0"></div>
                    <div class="col-sm-4"><label class="form-label">¿Cómo pagó?</label><select name="metodo_id" class="form-select form-select-lg" data-nativo>@foreach ($metodos as $m)<option value="{{ $m->id }}">{{ $m->nombre }}</option>@endforeach</select></div>
                    <div class="col-sm-3 d-grid"><button class="btn btn-primary btn-lg">Abonar</button></div>
                    <div class="col-12"><input name="nota" class="form-control" maxlength="200" placeholder="Nota (opcional)" aria-label="Nota"></div>
                </div>
                <button type="button" class="btn btn-sm btn-light mt-2" onclick="document.getElementById('crMonto').value={{ $deuda }}">Paga todo ({{ dinero($deuda) }})</button>
                <small class="text-muted d-block mt-2">El abono se descuenta primero de la compra más vieja.</small>
            </form>
            @endif

            <div class="lp-box mb-3">
                <h3><span><i class="fa-solid fa-bag-shopping me-1"></i> Lo que se llevó fiado</span></h3>
                @foreach ($creditos as $c)
                @php $e = $c->vencido ? 'vencido' : $c->estado; @endphp
                <div class="cu-c" @if ($c->estado === 'anulado') style="opacity:.55" @endif>
                    <div class="f">
                        <div><b>{{ $c->numero }}</b> <span class="cu-e {{ $e }}">{{ ['activo' => 'Debe', 'vencido' => 'Vencido', 'pagado' => 'Pagado', 'anulado' => 'Venta anulada'][$e] }}</span>
                            <small>{{ $c->created_at->format('d/m/Y') }}{{ $c->vence_en ? ' · paga el ' . $c->vence_en->format('d/m/Y') : ' · sin fecha de pago' }}@if ($c->venta) · <a target="_blank" href="{{ route('pos.ticket', $c->venta) }}">venta {{ $c->venta->numero }}</a>@endif</small>
                            <small>{{ $c->venta?->items->map(fn ($i) => cantidad($i->cantidad) . ' ' . $i->descripcion)->implode(', ') }}</small></div>
                        <div class="text-end"><b>{{ dinero($c->estado === 'activo' ? $c->saldo : $c->total) }}</b>@if ($c->estado === 'activo' && $c->abonado > 0)<small>de {{ dinero($c->total) }}</small>@endif</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <div>
            <div class="lp-box mb-3">
                <h3><span><i class="fa-solid fa-receipt me-1"></i> Abonos</span></h3>
                <ul class="lp-list">
                    @forelse ($abonos as $a)
                    <li @if ($a->anulado) style="opacity:.5" @endif>
                        <div class="av"><i class="fa-solid {{ $a->caja_id ? 'fa-coins' : 'fa-rotate-left' }}"></i></div>
                        <div class="t"><b>{{ dinero($a->monto) }}{{ $a->metodo ? ' · ' . $a->metodo->nombre : '' }}</b><small>@if ($a->anulado)<span class="badge bg-danger">Anulado</span> @endif{{ $a->numero }} · {{ $a->created_at->format('d/m/Y h:i a') }}{{ $a->user ? ' · ' . $a->user->name : '' }} · quedó debiendo {{ dinero($a->saldo_despues) }}{{ $a->nota ? ' · ' . $a->nota : '' }}</small></div>
                        <div class="d-flex gap-1">
                            <a class="btn btn-sm btn-dark" target="_blank" title="Imprimir recibo" aria-label="Imprimir recibo {{ $a->numero }}" href="{{ route('creditos.recibo', $a) }}"><i class="fa-solid fa-print"></i></a>
                            @if ($puedeAnular && !$a->anulado && $a->caja_id)
                            <form method="post" action="{{ route('creditos.abonos.anular', $a) }}" data-confirm="¿Anular el abono {{ $a->numero }}?" data-confirm-texto="Úselo solo si esos {{ dinero($a->monto) }} nunca entraron o se registraron por error. Dejan de contar en la caja y el cliente vuelve a deberlos." data-confirm-ok="Sí, anular" data-peligro>
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" title="Anular abono" aria-label="Anular abono {{ $a->numero }}"><i class="fa-solid fa-ban"></i></button>
                            </form>
                            @endif
                        </div>
                    </li>
                    @empty
                    <li class="lp-empty">Aún no hay abonos.</li>
                    @endforelse
                </ul>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <button type="button" class="btn btn-sm btn-light" id="crCopiar" data-url="{{ $publico }}"><i class="fa-regular fa-copy me-1"></i>Copiar enlace de la cuenta</button>
                    @if ($tel && $deuda > 0)<a class="btn btn-sm cu-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $tel }}?text={{ rawurlencode($recordatorio) }}"><i class="fa-brands fa-whatsapp me-1"></i>Recordarle el pago</a>@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.getElementById('crCopiar').addEventListener('click', function () {
    var b = this, u = b.dataset.url;
    (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { LP.toast('Enlace copiado', 'ok'); })
        .catch(function () { var i = document.createElement('input'); i.className = 'form-control'; i.readOnly = true; i.value = u; b.replaceWith(i); i.select(); });
});
</script>
@endpush

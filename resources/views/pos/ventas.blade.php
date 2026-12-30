@extends('layouts.app')

@section('title', 'Ventas POS')

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small>POS</small><h1>Ventas del <span>punto de venta</span></h1></div>
        <div class="lp-quick">@can('usar-pos')<a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="fa-solid fa-cash-register me-1"></i>Abrir POS</a>@endcan
            @if (auth()->user()->es_superadmin || auth()->user()->hasAnyRole(['dueno', 'administrador']))<a href="{{ route('pos.olvidada') }}" class="btn btn-light border"><i class="fa-solid fa-clock-rotate-left me-1"></i>Registrar venta olvidada</a>@endif</div>
    </div>
    @include('layouts.partials.lp-flash')
    <div class="lp-box">
        <form class="row g-2 mb-3" method="get">
            <div class="col-md-9"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por número, cliente o teléfono"></div>
            <div class="col-md-3 d-grid"><button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>Buscar</button></div>
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>N.º</th><th>Fecha</th><th>Vendedor</th><th>Cliente</th><th>Pago</th><th>Total</th><th></th></tr></thead>
                <tbody>
                @php
                    $esAdminCv = \App\Http\Controllers\correccionVentaController::esAdmin();
                    $miCajaCv = $esAdminCv ? null : \App\Models\Caja::abiertaDe(auth()->id())?->id;
                @endphp
                @forelse ($ventas as $v)
                <tr class="{{ $v->estado === 'anulada' ? 'opacity-50' : '' }}">
                    <td class="fw-bold">{{ $v->numero }}
                        @if ($v->documento)<small class="d-block fw-bold" style="color:{{ $v->documento->estado_info[1] }}">{{ $v->tipo_doc === 'fe' ? 'FE' : 'POS-e' }} · {{ $v->documento->estado_info[0] }}</small>@endif
                        <button type="button" class="vp-ver" data-vp="{{ $v->id }}" aria-label="Ver los productos de la venta {{ $v->numero }}"><i class="fa-regular fa-eye"></i> {{ $v->items->count() === 1 ? '1 producto' : $v->items->count() . ' productos' }}</button>
                        <template id="vp-{{ $v->id }}" data-numero="{{ $v->numero }}">
                            <p class="text-muted small mb-2">{{ $v->created_at->format('d/m/Y h:i a') }} · {{ $v->cliente_nombre ?? 'Mostrador' }}</p>
                            @foreach ($v->items as $i)
                            @php $fotoVp = $i->variante?->producto?->foto_url; @endphp
                            <div class="vp-item">
                                @if ($fotoVp)<img src="{{ $fotoVp }}" alt="" loading="lazy">@else<span class="vp-sin"><i class="fa-solid fa-box"></i></span>@endif
                                <div class="vp-fila"><div class="vp-txt"><b>{{ $i->descripcion }}</b>
                                    @if ($i->talla || $i->color)<small>{{ implode(' · ', array_filter([$i->talla, $i->color])) }}</small>@endif
                                    <small>{{ cantidad($i->cantidad) }} x {{ dinero($i->precio) }}</small></div>
                                <b class="text-nowrap fs-5">{{ dinero($i->subtotal) }}</b></div>
                            </div>
                            @endforeach
                            @if ($v->descuento > 0)<div class="vp-tot"><span>Descuento</span><span>-{{ dinero($v->descuento) }}</span></div>@endif
                            <div class="vp-tot fw-bold fs-5"><span>Total</span><span>{{ dinero($v->total) }}</span></div>
                        </template>
                    </td>
                    <td class="text-nowrap">{{ $v->created_at->format('d/m/Y h:i a') }}</td>
                    <td>{{ $v->user->name ?? '—' }}</td>
                    <td>{{ $v->cliente_nombre ?? 'Mostrador' }}@if($v->cliente_telefono)<br><small class="text-muted">{{ $v->cliente_telefono }}</small>@endif</td>
                    <td><small>{{ $v->pagos->map(fn ($p) => $p->metodo->nombre)->implode(', ') }}</small></td>
                    <td class="fw-bold">@pesos($v->total) @if($v->paso_a_separado)<a href="{{ route('separados.show', $v->paso_a_separado['separado_id']) }}" class="badge bg-primary text-decoration-none">Pasó a separado {{ $v->paso_a_separado['separado_numero'] }}</a>@elseif($v->estado === 'anulada')<span class="badge bg-danger">Anulada</span>@endif @if($v->registrada_despues_en)<span class="badge bg-info text-dark" title="Registrada el {{ $v->registrada_despues_en->format('d/m/Y h:i a') }}">Registrada después</span>@endif @if($v->corregida_en && !$v->paso_a_separado)<span class="badge bg-warning text-dark" title="Corregida el {{ $v->corregida_en->format('d/m/Y h:i a') }}">Corregida</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('pos.ticket', $v) }}" target="_blank" class="btn btn-sm btn-dark"><i class="fa-solid fa-receipt"></i></a>
                        @if ($v->estado === 'pagada' && $esAdminCv)
                        <a href="{{ route('pos.corregir', $v) }}" class="btn btn-sm btn-light border" title="Corregir venta (error al digitar)"><i class="fa-solid fa-pen-to-square"></i></a>
                        @elseif ($v->estado === 'pagada' && $miCajaCv && (int) $v->caja_id === (int) $miCajaCv)
                        <a href="{{ route('pos.corregir', $v) }}" class="btn btn-sm btn-light border" title="Cambiar forma de pago"><i class="fa-solid fa-money-bill-transfer"></i></a>
                        @endif
                        @if ($v->estado === 'pagada')
                        @can('devolver-venta')
                        <a href="{{ route('devoluciones.create', $v) }}" class="btn btn-sm btn-warning" title="Cambio o devolución"><i class="fa-solid fa-right-left"></i></a>
                        @endcan
                        @endif
                        <a href="{{ $v->url_factura }}" target="_blank" class="btn btn-sm btn-info" title="Factura del cliente"><i class="fa-solid fa-file-invoice"></i></a>
                        @if ($v->whatsapp_numero)
                        <a href="https://wa.me/{{ $v->whatsapp_numero }}?text={{ rawurlencode('Hola, aquí está su factura ' . $v->numero . ': ' . $v->url_factura) }}" target="_blank" class="btn btn-sm btn-success"><i class="fa-brands fa-whatsapp"></i></a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="lp-empty">Aún no hay ventas en el POS.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $ventas->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- Productos de la venta: una sola ventana para toda la lista --}}
<div class="modal fade" id="vpModal" tabindex="-1" aria-labelledby="vpTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:22px">
            <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-bold" id="vpTitulo">Venta</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body" id="vpCuerpo"></div>
        </div>
    </div>
</div>
@endsection

@push('css')
<style>
.vp-ver{display:block;border:0;background:none;padding:4px 0;font-size:.78rem;font-weight:500;color:#6b7570;white-space:nowrap}
.vp-ver:hover,.vp-ver:focus-visible{color:#0b0d0c;text-decoration:underline}
.vp-item{padding:0 0 14px;margin-bottom:14px;border-bottom:1px solid #e8ece9}
.vp-fila{display:flex;align-items:flex-start;gap:12px;padding-top:12px}
.vp-item img{display:block;width:100%;height:min(380px,48vh);border-radius:16px;object-fit:contain;background:#fff}
.vp-sin{display:grid;place-items:center;height:120px;border-radius:16px;font-size:2rem;background:#eef3ef;color:#6b7570}
.vp-txt{flex:1;min-width:0;overflow-wrap:anywhere}
.vp-txt b{font-size:1.1rem}
.vp-txt small{display:block;color:#6b7570}
.vp-tot{display:flex;justify-content:space-between;padding-top:10px}
</style>
@endpush

@push('js')
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.vp-ver');
    if (!b) return;
    var t = document.getElementById('vp-' + b.dataset.vp);
    document.getElementById('vpTitulo').textContent = 'Venta ' + t.dataset.numero;
    document.getElementById('vpCuerpo').replaceChildren(t.content.cloneNode(true));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('vpModal')).show();
});
</script>
@endpush

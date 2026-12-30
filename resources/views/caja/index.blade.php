@extends('layouts.app')

@section('title', 'Cajas')

@push('css')
<style>
/* En celular cada caja se ve como una tarjeta (nada queda escondido a la derecha) */
@media (max-width:767.98px){
.cj-tabla thead{display:none}
.cj-tabla,.cj-tabla tbody{display:block}
.cj-tabla tr{display:grid;grid-template-columns:1fr 1fr;gap:.45rem .8rem;border:1.5px solid #e3ebe6;border-radius:16px;padding:.8rem;margin-bottom:.8rem}
.cj-tabla td{border:0;padding:0;white-space:normal}
.cj-tabla td[data-t]::before{content:attr(data-t);display:block;font-size:.72rem;font-weight:700;color:#6b7570}
.cj-tabla td:last-child,.cj-tabla td.lp-empty{grid-column:1/-1}
}
</style>
@endpush

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small>Caja</small><h1>{{ $todas ? 'Cajas del negocio' : 'Mis cajas' }}</h1></div>
        <div class="lp-quick">@can('usar-pos')<a href="{{ route('cajas.actual') }}" class="btn btn-primary"><i class="fa-solid fa-cash-register me-1"></i>Mi caja actual</a>@endcan</div>
    </div>
    @include('layouts.partials.lp-flash')
    <div class="lp-box">
        <div class="table-responsive">
            <table class="table align-middle cj-tabla">
                <thead><tr><th>#</th>@if ($todas)<th>Vendedor</th>@endif<th>Apertura</th><th>Cierre</th><th>Base</th><th>Entró</th><th>Debe haber</th><th>Contó</th><th>Resultado</th><th></th></tr></thead>
                <tbody>
                @forelse ($cajas as $c)
                @php $abierta = $c->estado === 'abierta'; $anulada = $c->estado === 'anulada'; $oculto = $abierta && $ciego; $vieja = $abierta && $c->abierta_en->lt(now()->subDay()); @endphp
                <tr>
                    <td class="fw-bold" data-t="Caja">#{{ $c->id }}</td>
                    @if ($todas)<td class="fw-bold" data-t="Vendedor">{{ $c->user->name ?? '—' }} @if ($c->user?->retirado_en)<small class="text-muted fw-normal d-block">Se retiró el {{ $c->user->retirado_en->format('d/m/Y') }}</small>@endif</td>@endif
                    <td class="text-nowrap" data-t="Apertura">{{ $c->abierta_en->format('d/m h:i a') }}</td>
                    <td class="text-nowrap" data-t="Cierre">{{ $c->cerrada_en?->format('d/m h:i a') ?? '—' }}</td>
                    <td data-t="Base">@pesos($c->monto_inicial)</td>
                    <td data-t="Entró">{{ $oculto ? '—' : dinero($entro[$c->id] ?? 0) }}</td>
                    <td class="fw-bold" data-t="Debe haber">{{ $anulada ? '—' : ($oculto ? 'Sale al cerrar' : dinero($debe[$c->id] ?? 0)) }}</td>
                    <td data-t="Contó">{{ $c->efectivo_contado !== null ? dinero($c->efectivo_contado) : '—' }}</td>
                    <td data-t="Resultado">
                        @if ($anulada) <span class="badge bg-secondary">Anulada</span>
                        @elseif ($abierta) <span class="badge {{ $vieja ? 'bg-warning text-dark' : 'bg-success' }}">{{ $vieja ? 'Sin cerrar' : 'Abierta' }}</span>
                        @elseif ($c->diferencia === null) —
                        @elseif (abs($c->diferencia) < \App\Support\CajaSegura::minimo()) <span class="badge bg-success">Cuadró</span>
                        @else <span class="badge {{ $c->diferencia < 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $c->diferencia < 0 ? 'Faltó' : 'Sobró' }} @pesos(abs($c->diferencia))</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('cajas.show', $c) }}" class="btn btn-sm btn-dark">Ver</a>
                        @if ($abierta && $encargado && (int) $c->user_id !== (int) auth()->id())<a href="{{ route('cajas.cerrarOtra', $c) }}" class="btn btn-sm btn-light"><i class="fa-solid fa-lock me-1"></i>Cerrar</a>@endif
                        @if (!$abierta && !$anulada)<a href="{{ route('cajas.reporte', $c) }}" target="_blank" class="btn btn-sm btn-info" title="Imprimir cuadre"><i class="fa-solid fa-print"></i></a>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="lp-empty">Aún no hay cajas registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <small class="text-muted d-block mb-2"><b>Entró</b>: ventas y abonos por todos los métodos. <b>Debe haber</b>: solo efectivo (base + lo que entró en efectivo − devoluciones, gastos y retiros).</small>
        {{ $cajas->links('pagination::bootstrap-5') }}
    </div>

    @if ($encargado)
    <details class="lp-box mt-3" id="seguridad" {{ $errors->hasAny(['clave', 'tope_desc', 'foto_desde']) ? 'open' : '' }}>
        <summary style="cursor:pointer;list-style:none"><h3 class="mb-0"><span><i class="fa-solid fa-shield-halved me-1"></i> Seguridad de la caja</span></h3><small class="text-muted">Reglas para sus vendedores. A usted no le aplican.</small></summary>
        <form method="post" action="{{ route('cajas.seguridad') }}" class="mt-3" autocomplete="off">
            @csrf
            <input type="hidden" name="ciega" value="0">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="ciega" value="1" id="segCiega" @checked($cfg['ciega'])><label class="form-check-label fw-bold" for="segCiega">Cierre a ciegas</label></div>
            <small class="text-muted d-block mb-3">El vendedor cuenta la plata sin ver cuánto debe haber. El resultado sale después de cerrar.</small>
            <input type="hidden" name="un_cajon" value="0">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="un_cajon" value="1" id="segCajon" @checked($cfg['un_cajon'])><label class="form-check-label fw-bold" for="segCajon">Todos usan el mismo cajón</label></div>
            <small class="text-muted d-block mb-3">Quien abre debe recibir lo que dejó el último que cerró. Si pone otra cantidad, tiene que explicar y a usted le llega el aviso. Déjelo apagado si cada vendedor tiene su propio cajón.</small>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="segTope">Descuento máximo del vendedor (%)</label><input type="number" inputmode="decimal" min="0" max="100" step="any" name="tope_desc" id="segTope" class="form-control" value="{{ old('tope_desc', $cfg['tope_desc']) }}" placeholder="Sin tope"><small class="text-muted">Vacío: sin tope. 0: no puede dar descuentos.</small></div>
                <div class="col-md-6"><label class="form-label" for="segClave">Clave para autorizar más descuento</label><input type="password" inputmode="numeric" name="clave" id="segClave" class="form-control" maxlength="8" autocomplete="new-password" placeholder="{{ $cfg['clave'] ? 'Ya tiene clave: escriba otra para cambiarla' : 'De 4 a 8 números' }}">
                    @if ($cfg['clave'])<label class="small d-flex gap-2 align-items-center mt-1"><input type="checkbox" name="quitar_clave" value="1"> Quitar la clave</label>@else<small class="text-muted">Usted la escribe en el celular o computador del vendedor.</small>@endif</div>
                <div class="col-md-6"><label class="form-label">Pedir foto del recibo en gastos desde</label><input data-dinero type="number" min="0" step="{{ paso_dinero() }}" name="foto_desde" class="form-control" value="{{ old('foto_desde', $cfg['foto_desde']) }}" placeholder="No pedir"><small class="text-muted">Solo para gastos que salen de la caja. Vacío: no se pide.</small></div>
            </div>
            <button class="btn btn-primary mt-3"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar seguridad</button>
        </form>
    </details>
    @endif
</div>
@endsection

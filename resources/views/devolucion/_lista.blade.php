{{-- Devoluciones ya registradas de una venta, con el botón para anular una hecha por error (dueño o administrador) --}}
@if ($venta->devoluciones->isNotEmpty())
<div class="lp-box mb-3">
    <h3>Devoluciones de esta venta</h3>
    @foreach ($venta->devoluciones as $d)
    @php $noAnular = \App\Http\Controllers\devolucionController::bloqueoAnular($d); @endphp
    <div class="d-flex flex-wrap gap-2 align-items-center border-bottom py-2">
        <div class="flex-grow-1">
            <b>{{ $d->codigo }}</b> · {{ $d->tipo === 'cambio' ? 'Saldo a favor' : 'Dinero devuelto' }} · <b>@pesos($d->total)</b>
            @if ($d->anulada_en) <span class="badge bg-danger">Anulada</span>@endif
            <small class="d-block text-muted">{{ $d->created_at->format('d/m/Y h:i a') }} · {{ $d->user->name ?? '—' }}{{ $d->motivo ? ' · ' . $d->motivo : '' }}{{ $d->anulada_en ? ' · Anulada el ' . $d->anulada_en->format('d/m/Y h:i a') . ' por ' . ($d->anulador->name ?? '—') : '' }}</small>
            @if ($noAnular && !$d->anulada_en)<small class="d-block text-muted">{{ $noAnular }}</small>@endif
        </div>
        <a class="btn btn-sm btn-dark" target="_blank" href="{{ route('devoluciones.show', $d) }}" title="Ver comprobante" aria-label="Ver comprobante {{ $d->codigo }}"><i class="fa-solid fa-print"></i></a>
        @if (!$noAnular && \App\Http\Controllers\correccionVentaController::esAdmin())
        <form method="post" action="{{ route('devoluciones.anular', $d) }}" data-confirm="¿Anular la devolución {{ $d->codigo }}?" data-confirm-texto="Úselo solo si se registró por error y el cliente no devolvió nada. El producto sale otra vez del inventario{{ $d->tipo === 'cambio' ? ' y el saldo a favor queda en cero' : ' y el dinero deja de restarse en la caja' }}." data-confirm-ok="Sí, anular" data-peligro>
            @csrf
            <button class="btn btn-sm btn-outline-danger fw-bold"><i class="fa-solid fa-ban me-1"></i>Anular devolución</button>
        </form>
        @endif
    </div>
    @endforeach
</div>
@endif

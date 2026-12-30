{{-- Aprobar a mano un pago pendiente que el negocio pagó por fuera. Uso: @include('admin._aprobar-pago', ['pago' => $pg]) --}}
@if ($pago->aprobable && $pago->tienda_id)
<form method="post" action="{{ route('admin.pagos.aprobar', $pago) }}" class="d-flex gap-1 flex-wrap mt-1 align-items-center" data-confirm="¿Aprobar este pago a mano?" data-confirm-texto="{{ $pago->concepto }} por {{ $pago->monto_texto }}. {{ $pago->es_ampliacion ? 'El cupo de productos sube de una vez.' : 'El plan se activa o se extiende de una vez.' }} Hágalo solo si ya recibió la plata." data-confirm-ok="Sí, ya me pagó">
    @csrf
    <select name="metodo" class="form-select form-select-sm" style="width:auto;min-width:130px" aria-label="Cómo pagó">@foreach (\App\Models\PagoSuscripcion::FORMAS_MANUALES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
    <button class="btn btn-sm btn-success"><i class="fa-solid fa-check me-1"></i>Aprobar</button>
</form>
@endif

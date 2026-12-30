{{-- Botón que lleva directo a pagar el paquete de productos extra (pago único). Uso: @include('plan._ampliar', ['clase' => 'btn btn-success']) --}}
@can('editar-negocio')
<form method="post" action="{{ route('plan.ampliar') }}" class="m-0 text-center">@csrf
    <button type="submit" class="{{ $clase ?? 'btn btn-success' }}" style="border:0;border-radius:999px;font-weight:800"><i class="fa-solid fa-plus me-1"></i>Pagar {{ \App\Support\AmpliarProductos::precioTexto() }} y sumar {{ number_format(\App\Support\AmpliarProductos::cantidad(), 0, ',', '.') }}</button>
</form>
@else
<small class="fw-bold">Pídale al dueño que lo amplíe en Mi plan.</small>
@endcan

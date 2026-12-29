<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Recibo de abono {{ $a->numero }}</title>
@include('pos._ticket-css')
</head>
<body>
<div class="acc">
    <button class="p" onclick="window.print()">🖨 Imprimir</button>
    @if ($tel && !$a->anulado)<a class="w" target="_blank" href="https://wa.me/{{ $tel }}?text={{ rawurlencode($wa) }}">WhatsApp</a>@endif
    @if ($cliente)<a class="d" href="{{ route('creditos.cuenta', $cliente) }}">Volver</a>@endif
</div>
<div class="tk">
    @if ($negocio->logo_url)<img class="logo" src="{{ $negocio->logo_url }}" alt="">@endif
    <div class="c b big">{{ $negocio->nombre }}</div>
    <div class="c">
        @if ($negocio->nit)NIT {{ $negocio->nit }}<br>@endif
        @if ($negocio->direccion){{ $negocio->direccion }}@if ($negocio->ciudad), {{ $negocio->ciudad }}@endif<br>@endif
        @if ($negocio->telefono)Tel. {{ $negocio->telefono }}@endif
    </div>
    <hr>
    <div class="c b xl">RECIBO DE ABONO</div>
    @if ($a->anulado)<div class="c b xl">*** ANULADO ***</div>@endif
    <hr>
    <table>
        <tr><td>Recibo</td><td class="r b">{{ $a->numero }}</td></tr>
        <tr><td>Fecha</td><td class="r">{{ $a->created_at->format('d/m/Y h:i a') }}</td></tr>
        <tr><td>Cliente</td><td class="r">{{ $cliente?->persona?->razon_social }}</td></tr>
        <tr><td>Atendió</td><td class="r">{{ $a->user->name ?? '' }}</td></tr>
        <tr><td>Forma de pago</td><td class="r">{{ $a->metodo->nombre ?? $a->nota }}</td></tr>
    </table>
    <hr>
    <table>
        @foreach ($a->detalle as $x)<tr><td>Abono a {{ $x['numero'] }}</td><td class="r">{{ dinero($x['monto'], false) }}</td></tr>@endforeach
        <tr class="b xl"><td>ABONÓ</td><td class="r">{{ dinero($a->monto) }}</td></tr>
        <tr class="b big"><td>QUEDA DEBIENDO</td><td class="r">{{ dinero($a->saldo_despues) }}</td></tr>
    </table>
    <hr>
    @if ($a->saldo_despues <= 0 && !$a->anulado)<div class="c b">*** ¡A PAZ Y SALVO! ***</div>@endif
    <div class="c" style="font-size:10px">Conserve este recibo.</div>
    <div class="c" style="margin-top:2mm;font-size:10px">Sistema LocalProo · localproo.com</div>
</div>
</body>
</html>

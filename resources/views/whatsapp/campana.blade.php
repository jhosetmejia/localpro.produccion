@extends('layouts.app')

@section('title', 'WhatsApp masivo · ' . $k->nombre)

@section('content')
@php $n = fn ($x) => number_format($x, 0, ',', '.'); $porEnviar = in_array($k->estado, ['borrador', 'pausada'], true); @endphp
<div class="lp-dash">
    @component('whatsapp._cab', ['titulo' => e($k->nombre), 'sub' => $k->estado_texto . ($k->programada_para?->isFuture() ? ' para el ' . $k->programada_para->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a') : ''), 'cuenta' => $cuenta, 'tab' => $tab])@endcomponent
    @if ($k->error)<div class="alert alert-warning"><i class="fa-solid fa-circle-exclamation me-1"></i>{{ $k->error }}</div>@endif

    <div class="row g-3">
        <div class="col-lg-7">
            @if ($k->estado !== 'borrador')
            <div class="wa-num">
                @foreach (['' => ['Personas', $r['total']], 'pendiente' => ['Por enviar', $r['pendientes']], 'entregado' => ['Entregados', $r['entregados']], 'leido' => ['Leídos', $r['leidos']], 'respondieron' => ['Contestaron', $r['respondieron']], 'fallido' => ['No llegaron', $r['fallidos']], 'omitido' => ['No se enviaron', $r['omitidos']]] as $v => [$t, $x])
                <a href="{{ route('whatsapp.campana', ['campana' => $k->id, 'ver' => $v ?: null]) }}" class="{{ (string) $ver === (string) $v ? 'on' : '' }}"><b>{{ $n($x) }}</b>{{ $t }}</a>
                @endforeach
            </div>
            @endif

            @if ($porEnviar && $r['pendientes'])
            <div class="lp-box mb-3">
                <h3><span>{{ $k->estado === 'pausada' ? 'Seguir enviando' : 'Revise y envíe' }}</span></h3>
                <p class="mb-2">Va a salir para <b>{{ $n($r['pendientes']) }} personas</b>.@if ($k->estado === 'borrador') Meta le cobra cerca de <b>${{ $n($costo) }}</b> si llegan todos (tarifa de Colombia, sin impuestos).@endif</p>
                <form method="post" action="{{ route('whatsapp.campana.probar', $k) }}" class="d-flex gap-2 mb-3 flex-wrap">@csrf
                    <input name="telefono" type="tel" class="form-control" style="max-width:210px" placeholder="Su celular" aria-label="Celular para la prueba" required><button class="btn btn-light">Enviarme una prueba</button></form>
                <form method="post" action="{{ route('whatsapp.campana.enviar', $k) }}" data-confirm="¿Enviar a {{ $n($r['pendientes']) }} personas?" data-confirm-texto="Los mensajes que salgan no se pueden devolver." data-confirm-ok="Sí, enviar">@csrf
                    <label class="d-flex gap-2 mb-1"><input type="radio" class="form-check-input" name="cuando" value="ahora" checked> <span>Ahora{{ $horario ? '' : ': sale el ' . $proximo->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a') }}</span></label>
                    <label class="d-flex gap-2 mb-2 align-items-center flex-wrap"><input type="radio" class="form-check-input m-0" name="cuando" value="programar" id="cPr"> Programar <input type="datetime-local" name="programada_para" class="form-control" style="width:auto" min="{{ now()->format('Y-m-d\TH:i') }}" onfocus="document.getElementById('cPr').checked=true" aria-label="Fecha y hora"></label>
                    <button class="btn btn-dark btn-lg"><i class="fa-solid fa-paper-plane me-1"></i>Enviar campaña</button>
                </form>
                <small class="text-muted d-block mt-2">La Ley 2300 de 2023 solo permite publicidad de lunes a viernes de 7 a. m. a 7 p. m. y sábados de 8 a. m. a 3 p. m., sin domingos ni festivos. Lo que falte sigue solo en el siguiente horario.</small>
            </div>
            @endif

            <div class="d-flex gap-2 mb-3 flex-wrap">
                @if ($k->estado === 'enviando')<form method="post" action="{{ route('whatsapp.campana.pausar', $k) }}">@csrf<button class="btn btn-warning">Pausar</button></form>@endif
                @if (in_array($k->estado, ['borrador', 'enviando', 'pausada'], true))<form method="post" action="{{ route('whatsapp.campana.cancelar', $k) }}" data-confirm="{{ $k->estado === 'borrador' ? '¿Eliminar este borrador?' : '¿Cancelar la campaña?' }}" data-confirm-texto="{{ $k->estado === 'borrador' ? 'No se ha enviado nada.' : 'A quienes faltan no les llega. No se puede reanudar.' }}" data-confirm-ok="Sí" data-peligro>@csrf<button class="btn btn-outline-danger">{{ $k->estado === 'borrador' ? 'Eliminar borrador' : 'Cancelar campaña' }}</button></form>@endif
            </div>

            <div class="lp-box"><ul class="lp-list">
                @forelse ($envios as $e)
                <li><div class="t"><b>{{ $e->nombre ?: '+' . $e->telefono }}</b><small>+{{ $e->telefono }}{{ $e->enviado_en ? ' · ' . $e->enviado_en->format('d/m h:i a') : '' }}{{ $e->respondio_en ? ' · contestó' : '' }}</small>@if ($e->error)<small class="d-block" style="color:#b0173f">{{ $e->error }}</small>@endif</div>
                    <small class="fw-bold">{{ \App\Models\WaEnvio::ESTADOS[$e->estado] ?? $e->estado }}</small></li>
                @empty
                <li class="lp-empty">Nadie en este grupo.</li>
                @endforelse
            </ul><div class="mt-2">{{ $envios->links() }}</div></div>
        </div>
        <div class="col-lg-5"><div class="lp-box"><h3><span>El mensaje</span></h3>@include('whatsapp._vista', ['p' => $p])
            @if ($k->estado !== 'borrador')<small class="text-muted d-block mt-2">Costo aproximado hasta ahora: ${{ $n($costo) }} por {{ $n($r['entregados']) }} entregados. Meta se lo cobra directamente.</small>@endif</div></div>
    </div>
</div>
@if ($k->estado === 'enviando' && !$k->programada_para?->isFuture() && $horario)
<script>setTimeout(function () { location.reload(); }, 15000);</script>
@endif
@endsection

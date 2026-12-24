@extends('layouts.app')

@section('title', 'WhatsApp masivo · Nueva campaña')

@section('content')
<div class="lp-dash">
    @component('whatsapp._cab', ['titulo' => 'Nueva <span>campaña</span>', 'cuenta' => $cuenta, 'tab' => $tab])@endcomponent
    @if ($plantillas->isEmpty() || !$autorizados)
    <div class="lp-box">
        <h3><span>Todavía falta algo</span></h3>
        @if ($plantillas->isEmpty())<p>No tiene plantillas aprobadas. <a href="{{ route('whatsapp.plantillas') }}">Crear o revisar plantillas</a></p>@endif
        @if (!$autorizados)<p class="mb-0">No ha agregado personas autorizadas. <a href="{{ route('whatsapp.personas') }}">Agregar personas</a></p>@endif
    </div>
    @else
    <form method="post" action="{{ route('whatsapp.campana.guardar') }}" class="lp-box">@csrf
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small fw-bold mb-1" for="cNo">Nombre de la campaña</label><input id="cNo" name="nombre" maxlength="100" class="form-control" value="{{ old('nombre') }}" placeholder="Promo de enero" required></div>
            <div class="col-md-6"><label class="form-label small fw-bold mb-1" for="cLi">¿A quién?</label><select id="cLi" name="lista" class="form-select" data-nativo><option value="">Todas las personas autorizadas ({{ $autorizados }})</option>@foreach ($listas as $l => $n)<option value="{{ $l }}" @selected(old('lista') === (string) $l)>{{ $l }} ({{ $n }})</option>@endforeach</select></div>
            <div class="col-12"><span class="form-label small fw-bold mb-1 d-block">Mensaje</span>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($plantillas as $p)
                    <label style="cursor:pointer;width:min(340px,100%)"><span class="d-flex gap-2 mb-1 fw-bold"><input type="radio" name="plantilla_id" value="{{ $p->id }}" class="form-check-input" required @checked((int) old('plantilla_id', $plantillas->count() === 1 ? $p->id : 0) === $p->id)> {{ $p->titulo }}</span>@include('whatsapp._vista', ['p' => $p])</label>
                    @endforeach
                </div></div>
            <div class="col-12"><button class="btn btn-dark btn-lg">Continuar</button> <small class="text-muted ms-2">Todavía no se envía: primero ve el costo y hace una prueba.</small></div>
        </div>
    </form>
    @endif
</div>
@endsection

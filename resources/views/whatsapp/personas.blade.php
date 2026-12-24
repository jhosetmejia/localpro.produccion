@extends('layouts.app')

@section('title', 'WhatsApp masivo · Personas autorizadas')

@section('content')
<div class="lp-dash">
    @component('whatsapp._cab', ['titulo' => 'Personas <span>autorizadas</span>', 'sub' => 'Solo se le escribe a quien dijo que sí.', 'cuenta' => $cuenta, 'tab' => $tab])@endcomponent

    <details class="lp-box mb-3" @if ($errors->any() || !$nSi) open @endif>
        <summary class="fw-bold" style="cursor:pointer;font-size:1.1rem"><i class="fa-solid fa-user-plus me-1"></i>Agregar personas</summary>
        <form method="post" action="{{ route('whatsapp.personas.guardar') }}" class="row g-3 mt-1">@csrf
            <div class="col-lg-6"><label class="form-label small fw-bold mb-1" for="aTx">Pegue nombre y celular, uno por línea (también desde Excel)</label>
                <textarea id="aTx" name="texto" rows="9" class="form-control" placeholder="María Pérez, 3001234567&#10;Juan Gómez, 315 987 6543">{{ old('texto') }}</textarea></div>
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-1 gap-2"><span class="small fw-bold">O marque sus clientes</span>@if ($clientes->count())<input id="aBu" class="form-control form-control-sm" style="max-width:190px" placeholder="Buscar" aria-label="Buscar cliente">@endif</div>
                <div style="border:1.5px solid #e3ebe6;border-radius:14px;max-height:232px;overflow:auto;padding:.4rem .7rem" id="aCl">
                    @forelse ($clientes as $c)
                    <label class="d-flex gap-2 py-1 align-items-center"><input type="checkbox" class="form-check-input m-0" name="clientes[]" value="{{ $c['id'] }}"> <span class="flex-fill">{{ $c['nombre'] }}</span> <small class="text-muted">+{{ $c['tel'] }}</small></label>
                    @empty
                    <p class="text-muted small my-2">No hay clientes con celular por agregar.</p>
                    @endforelse
                </div></div>
            <div class="col-md-7"><label class="form-label small fw-bold mb-1" for="aOr">¿Cómo le autorizaron?</label><input id="aOr" name="origen" maxlength="200" class="form-control" value="{{ old('origen') }}" placeholder="Lo aceptaron al comprar en la tienda" required></div>
            <div class="col-md-5"><label class="form-label small fw-bold mb-1" for="aLi">Lista (opcional)</label><input id="aLi" name="lista" maxlength="60" class="form-control" value="{{ old('lista') }}" placeholder="Clientes de diciembre" list="aLis"><datalist id="aLis">@foreach ($listas as $l => $n)<option value="{{ $l }}">@endforeach</datalist></div>
            <div class="col-12"><label class="d-flex gap-2"><input type="checkbox" name="declara" value="1" class="form-check-input mt-1" required><span>Estas personas <b>me autorizaron</b> a enviarles promociones por WhatsApp y puedo demostrarlo si lo piden.</span></label></div>
            <div class="col-12"><button class="btn btn-dark">Agregar</button></div>
        </form>
    </details>

    <div class="lp-box">
        <form class="d-flex gap-2 mb-2 flex-wrap align-items-center">
            <a href="{{ route('whatsapp.personas') }}" class="btn btn-sm {{ $ver === 'autorizados' ? 'btn-dark' : 'btn-light' }}">Autorizados ({{ $nSi }})</a>
            <a href="{{ route('whatsapp.personas', ['ver' => 'bajas']) }}" class="btn btn-sm {{ $ver === 'bajas' ? 'btn-dark' : 'btn-light' }}">No quieren recibir ({{ $nNo }})</a>
            <input type="hidden" name="ver" value="{{ $ver }}"><input name="q" value="{{ $q }}" class="form-control form-control-sm ms-auto" style="max-width:230px" placeholder="Nombre, celular o lista" aria-label="Buscar">
        </form>
        <ul class="lp-list">
            @forelse ($personas as $a)
            <li><div class="t"><b>{{ $a->nombre ?: '+' . $a->telefono }}</b><small>+{{ $a->telefono }}{{ $a->lista ? ' · ' . $a->lista : '' }} · {{ $a->acepta ? 'autorizó el ' . $a->acepto_at?->format('d/m/Y') : 'pidió la baja el ' . $a->baja_at?->format('d/m/Y') }}</small><small class="d-block">{{ $a->origen }}</small></div>
                @if ($a->acepta)<form method="post" action="{{ route('whatsapp.persona.baja', $a) }}" data-confirm="¿Dejar de escribirle a {{ $a->nombre ?: '+' . $a->telefono }}?" data-confirm-texto="No le llegarán más campañas. Solo puede volver si la persona misma lo reactiva en WhatsApp." data-confirm-ok="Sí, quitar" data-peligro>@csrf<button class="btn btn-sm btn-outline-danger">Quitar</button></form>@endif
            </li>
            @empty
            <li class="lp-empty">{{ $ver === 'bajas' ? 'Nadie ha pedido la baja.' : 'No hay personas aquí todavía.' }}</li>
            @endforelse
        </ul>
        <div class="mt-2">{{ $personas->links() }}</div>
    </div>
</div>
<script>
(function () { var b = document.getElementById('aBu'); if (!b) return; b.addEventListener('input', function () { var q = b.value.toLowerCase(); document.querySelectorAll('#aCl label').forEach(function (l) { l.classList.toggle('d-none', l.textContent.toLowerCase().indexOf(q) < 0); l.classList.toggle('d-flex', l.textContent.toLowerCase().indexOf(q) >= 0); }); }); b.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); })();
</script>
@endsection

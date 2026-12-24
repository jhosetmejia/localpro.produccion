@extends('layouts.app')

@section('title', 'WhatsApp masivo · Plantillas')

@section('content')
<div class="lp-dash">
    @component('whatsapp._cab', ['titulo' => 'Sus <span>plantillas</span>', 'sub' => 'El mensaje que Meta revisa y aprueba antes de poder enviarlo.', 'cuenta' => $cuenta, 'tab' => $tab])
        @slot('accion')<form method="post" action="{{ route('whatsapp.plantillas.actualizar') }}" class="lp-quick">@csrf<button class="btn btn-light btn-lg"><i class="fa-solid fa-rotate me-1"></i>Actualizar</button></form>@endslot
    @endcomponent

    <div class="lp-box mb-3">
        <h3><span>Nueva plantilla</span></h3>
        <form method="post" action="{{ route('whatsapp.plantilla.guardar') }}" enctype="multipart/form-data" class="row g-3" id="fPl">@csrf
            <div class="col-lg-7"><div class="row g-3">
                <div class="col-md-7"><label class="form-label small fw-bold mb-1" for="pTi">Nombre (solo lo ve usted)</label><input id="pTi" name="titulo" maxlength="80" class="form-control" value="{{ old('titulo') }}" placeholder="Promoción de enero" required></div>
                <div class="col-md-5"><label class="form-label small fw-bold mb-1" for="pCa">Tipo</label>
                    <select id="pCa" name="categoria" class="form-select" data-nativo><option value="MARKETING" @selected(old('categoria') !== 'UTILITY')>Promoción</option><option value="UTILITY" @selected(old('categoria') === 'UTILITY')>Aviso (pedido, pago, cita)</option></select></div>
                <div class="col-12"><label class="form-label small fw-bold mb-1" for="pCu">Mensaje</label>
                    <textarea id="pCu" name="cuerpo" rows="6" maxlength="1000" class="form-control" required placeholder="Hola {nombre}, esta semana tenemos 20 % de descuento en toda la tienda. ¡Lo esperamos!">{{ old('cuerpo') }}</textarea>
                    <div class="d-flex justify-content-between align-items-center mt-1 gap-2"><button type="button" class="btn btn-sm btn-light" id="pNo">Poner el nombre del cliente</button><small class="text-muted"><span id="pN">0</span>/1000</small></div></div>
                <div class="col-12"><label class="form-label small fw-bold mb-1" for="pIm">Foto (opcional)</label><input id="pIm" type="file" name="imagen" accept="image/jpeg,image/png" class="form-control"></div>
                <div class="col-md-5"><label class="form-label small fw-bold mb-1" for="pBt">Botón (opcional)</label><input id="pBt" name="boton_texto" maxlength="25" class="form-control" value="{{ old('boton_texto') }}" placeholder="Ver productos"></div>
                <div class="col-md-7"><label class="form-label small fw-bold mb-1" for="pBu">Enlace del botón</label><input id="pBu" name="boton_url" type="url" maxlength="500" class="form-control" value="{{ old('boton_url') }}" placeholder="{{ $tienda?->catalogo_activo && $tienda->slug ? $tienda->url_catalogo : 'https://…' }}"></div>
                <div class="col-12"><button class="btn btn-dark btn-lg">Enviar a Meta para aprobar</button></div>
            </div></div>
            <div class="col-lg-5">
                <span class="form-label small fw-bold mb-1 d-block">Así le llega</span>
                <div class="wa-chat"><div class="wa-msg"><img id="vIm" alt="" hidden><div class="tx" id="vTx"></div><div class="pie vPr">{{ \App\Models\WaPlantilla::PIE_BAJA }}</div><div class="bt" id="vBt" hidden></div><div class="bt vPr"><i class="fa-solid fa-reply me-1"></i>{{ \App\Models\WaPlantilla::BOTON_BAJA }}</div></div></div>
                <small class="text-muted mt-2 vPr">El aviso y el botón para no recibir más van siempre en las promociones: evitan que la gente reporte su número.</small>
                <small class="text-muted mt-2" id="vUt" style="display:none">Los avisos son solo sobre algo que el cliente ya pidió o compró. Si trae una oferta, Meta lo cobra como promoción o lo rechaza.</small>
            </div>
        </form>
    </div>

    @forelse ($plantillas as $p)
    <div class="lp-box mb-2">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-2">
            <div><b>{{ $p->titulo }}</b> <span class="wa-et" style="background:{{ $p->estado_color }}">{{ $p->estado_texto }}</span> <small class="text-muted">{{ $p->categoria_texto }}</small>
                @if ($p->motivo)<small class="d-block" style="color:#b0173f">{{ $p->motivo }}</small>@endif</div>
            <form method="post" action="{{ route('whatsapp.plantilla.borrar', $p) }}" data-confirm="¿Borrar esta plantilla?" data-confirm-texto="También se borra en Meta." data-confirm-ok="Sí, borrar" data-peligro>@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Borrar</button></form>
        </div>
        @include('whatsapp._vista', ['p' => $p])
    </div>
    @empty
    <div class="lp-box lp-empty">Todavía no tiene plantillas. Cree la primera arriba.</div>
    @endforelse
</div>
<script>
(function () {
    var $ = function (i) { return document.getElementById(i); };
    function ver() {
        var t = $('pCu').value;
        $('pN').textContent = t.length;
        $('vTx').textContent = (t || $('pCu').placeholder).replace('{nombre}', 'María');
        var pr = $('pCa').value === 'MARKETING';
        document.querySelectorAll('.vPr').forEach(function (x) { x.style.display = pr ? 'block' : 'none'; });
        $('vUt').style.display = pr ? 'none' : 'block';
        $('vBt').hidden = !$('pBt').value.trim(); $('vBt').textContent = $('pBt').value;
        $('pNo').disabled = t.indexOf('{nombre}') >= 0;
    }
    ['pCu', 'pBt', 'pCa'].forEach(function (i) { $(i).addEventListener('input', ver); $(i).addEventListener('change', ver); });
    $('pNo').addEventListener('click', function () { var c = $('pCu'), a = c.selectionStart || 0; c.value = c.value ? c.value.slice(0, a) + '{nombre}' + c.value.slice(a) : 'Hola {nombre}, '; c.focus(); ver(); });
    $('pIm').addEventListener('change', function () { var f = this.files[0]; $('vIm').hidden = !f; if (f) $('vIm').src = URL.createObjectURL(f); });
    $('fPl').addEventListener('submit', function () { var b = this.querySelector('button.btn-lg'); b.disabled = true; b.textContent = 'Enviando a Meta…'; });
    ver();
})();
</script>
@endsection

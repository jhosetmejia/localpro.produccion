@extends('layouts.app')

@section('title', 'Mis redes · Contenido')

@push('css')
<style>
.ct-pasos{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1.1rem}
.ct-pasos button{border:1.5px solid #e3ebe6;background:#fff;color:#33403a;border-radius:999px;padding:.6rem 1.1rem;min-height:44px;font-weight:800}
.ct-pasos button.on{background:#0b0d0c;border-color:#0b0d0c;color:#a6f34a}
.ct-pasos .n{background:#a6f34a;color:#0b0d0c;border-radius:999px;font-size:.74rem;padding:.05rem .45rem;margin-left:.3rem}
.ct-pasos button.on .n{background:#fff}
.ct-marca{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:1.4rem}
@media (max-width:860px){.ct-marca{grid-template-columns:minmax(0,1fr)}}
.ct-logo{display:grid;place-items:center;min-height:150px;border:2px dashed #bfeccb;border-radius:20px;background:#fff;position:relative;cursor:pointer;padding:1rem;text-align:center}
.ct-logo img{max-width:100%;max-height:120px;object-fit:contain}
.ct-logo input{position:absolute;inset:0;opacity:0;cursor:pointer}
.ct-dos{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem}
.ct-obj{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.7rem;margin-bottom:1.3rem}
.ct-obj button,.ct-prod button{border:2px solid #e3ebe6;background:#fff;border-radius:18px;text-align:left;color:#1c2420}
.ct-obj button{padding:.9rem 1rem}.ct-obj b{display:block}.ct-obj small{color:#5b6660}
.ct-obj button.on,.ct-prod button.on{border-color:#16b34a;background:#f4fcf6}
.ct-prod{display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:.7rem;margin:.9rem 0 1.1rem}
.ct-prod button{padding:.45rem;display:flex;flex-direction:column}
.ct-prod button:disabled{cursor:not-allowed}.ct-prod button:disabled img{opacity:.45}
.ct-prod img{width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:13px;background:#f1f5f2}
.ct-prod b{font-size:.86rem;line-height:1.25;margin-top:.45rem}.ct-prod s{color:#5b6660;font-size:.78rem}
.ct-prod .no{color:#8a5a00;font-size:.78rem;font-weight:700;margin-top:.2rem}
.ct-op{display:flex;gap:.6rem;align-items:flex-start;font-weight:700;margin-bottom:.6rem;cursor:pointer}.ct-op input{width:20px;height:20px;accent-color:#16b34a;flex:none;margin-top:.1rem}.ct-op small{display:block;font-weight:500;color:#5b6660}
.ct-piezas{display:grid;grid-template-columns:repeat(auto-fill,minmax(285px,1fr));gap:1.1rem;align-items:start}
.ct-pz{background:#fff;border:1.5px solid #e3ebe6;border-radius:20px;overflow:hidden}
.ct-img{aspect-ratio:4/5;background:#eef2ef;display:grid;place-items:center;text-align:center;color:#5b6660;font-weight:700;position:relative}
.ct-img.v{background:#0b0d0c}.ct-img img,.ct-img video{width:100%;height:100%;object-fit:contain;position:absolute;inset:0}
.ct-cu{padding:.9rem}.ct-cu .cab{display:flex;justify-content:space-between;gap:.5rem;font-size:.84rem;font-weight:800;margin-bottom:.5rem}
.ct-est{color:#5b6660}.ct-est.aprobada,.ct-est.publicada{color:#11702f}.ct-est.programada{color:#1d4fb8}.ct-est.error{color:#b0173f}
.ct-cu textarea{font-size:.92rem;min-height:170px}
.ct-bot{display:grid;grid-template-columns:1fr 1fr;gap:.45rem;margin-top:.6rem}.ct-bot .todo{grid-column:1/-1}.ct-bot .btn{min-height:44px;font-weight:800}
.ct-aviso{background:#fff5d6;color:#6b4e00;border-radius:12px;padding:.6rem .75rem;font-size:.86rem;font-weight:700;margin-bottom:.6rem}
.ct-fila{display:grid;grid-template-columns:72px minmax(0,1fr) auto;gap:.9rem;align-items:center;border:1.5px solid #e3ebe6;border-radius:18px;padding:.8rem;margin-bottom:.7rem;background:#fff}
.ct-fila>img{width:72px;height:90px;object-fit:cover;border-radius:12px;background:#f1f5f2}
.ct-acc{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;justify-content:flex-end}.ct-acc .btn{min-height:44px;font-weight:800}
@media (max-width:760px){.ct-fila{grid-template-columns:60px minmax(0,1fr)}.ct-fila>img{width:60px;height:75px}.ct-acc{grid-column:1/-1;justify-content:stretch}.ct-acc>*{flex:1 1 100%}}
.ct-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#0b0d0c;color:#fff;border-radius:16px;padding:.8rem 1.2rem;font-weight:700;z-index:2000;max-width:min(92vw,520px);box-shadow:0 12px 34px rgba(0,0,0,.3)}
.ct-toast.mal{background:#9b1c3d}
</style>
@endpush

@section('content')
@php $f = fn ($k) => old($k, $marca->$k); @endphp
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><i class="fa-solid fa-hashtag me-1"></i>Mis redes</small><h1>Contenido para <span>sus redes</span></h1>
            <span class="text-muted fw-semibold">Escoja sus productos y le armamos las publicaciones con su marca. Usted aprueba y salen solas.</span></div>
    </div>
    @include('layouts.partials.lp-flash')
    @include('redes._tabs')

    <div class="ct-pasos" id="pasos">
        <button type="button" data-paso="marca">1. Mi marca</button>
        <button type="button" data-paso="crear">2. Crear</button>
        <button type="button" data-paso="revisar">3. Revisar <span class="n" id="nRev" hidden></span></button>
        <button type="button" data-paso="programar">4. Programar <span class="n" id="nPro" hidden></span></button>
    </div>

    <section class="lp-box" id="p-marca" hidden>
        <form method="post" action="{{ route('contenido.marca') }}" enctype="multipart/form-data" class="ct-marca">
            @csrf
            <div>
                <label class="form-label" for="logo">Logo</label>
                <label class="ct-logo">
                    <img id="logoPrev" src="{{ $logo }}" alt="Logo de {{ $tienda->nombre }}" @if (!$logo) style="display:none" @endif>
                    <span id="logoVacio" @if ($logo) style="display:none" @endif>Toque para subir su logo</span>
                    <input type="file" name="logo" id="logo" accept="image/png,image/jpeg,image/webp" aria-label="Subir logo">
                </label>
                <small class="text-muted d-block mt-1 mb-3">Mejor en PNG y grande, para que no se vea borroso.</small>
                <div class="ct-dos">
                    <div><label class="form-label" for="color">Color principal</label><input type="color" class="form-control form-control-color w-100" id="color" name="color" value="{{ $f('color') }}"></div>
                    <div><label class="form-label" for="acento">Color del precio</label><input type="color" class="form-control form-control-color w-100" id="acento" name="acento" value="{{ $f('acento') }}"></div>
                </div>
            </div>
            <div>
                <div class="mb-3"><label class="form-label" for="vende">Qué vende</label><input class="form-control" id="vende" name="vende" maxlength="160" value="{{ $f('vende') }}" placeholder="Ej. Ropa para dama y caballero"></div>
                <div class="mb-3"><label class="form-label" for="direccion">Dónde queda</label><input class="form-control" id="direccion" name="direccion" maxlength="160" value="{{ $f('direccion') }}"></div>
                <div class="ct-dos mb-3">
                    <div><label class="form-label" for="whatsapp">WhatsApp</label><input class="form-control" id="whatsapp" name="whatsapp" maxlength="20" inputmode="tel" value="{{ $f('whatsapp') }}"></div>
                    <div><label class="form-label" for="desde_anio">Desde qué año</label><input class="form-control" id="desde_anio" name="desde_anio" inputmode="numeric" maxlength="4" value="{{ $f('desde_anio') }}"></div>
                </div>
                <div class="ct-dos mb-3">
                    <div><label class="form-label" for="tono">Cómo le habla al cliente</label><select class="form-select" id="tono" name="tono" data-nativo>@foreach (\App\Models\ContenidoMarca::TONOS as $k => $v)<option value="{{ $k }}" @selected($f('tono') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="form-label" for="hashtags">Hashtags</label><input class="form-control" id="hashtags" name="hashtags" maxlength="200" value="{{ $f('hashtags') }}"></div>
                </div>
                <div class="mb-3"><label class="form-label" for="historia">Sobre su marca</label><textarea class="form-control" id="historia" name="historia" rows="3" maxlength="600" placeholder="Qué la hace distinta, para quién es. La IA usa solo lo que escriba aquí.">{{ $f('historia') }}</textarea></div>
                <div class="mb-3"><label class="form-label" for="evitar">Palabras que no quiere usar</label><input class="form-control" id="evitar" name="evitar" maxlength="300" value="{{ $f('evitar') }}" placeholder="Ej. barato, remate"></div>
                <button class="btn btn-primary btn-lg w-100">Guardar mi marca</button>
            </div>
        </form>
    </section>

    <section class="lp-box" id="p-crear" hidden>
        <h3><span>¿Qué quiere lograr?</span></h3>
        <div class="ct-obj" id="objs">
            @foreach (\App\Support\Contenido::OBJETIVOS as $k => [$n, $d])<button type="button" data-obj="{{ $k }}"><b>{{ $n }}</b><small>{{ $d }}</small></button>@endforeach
        </div>
        <h3><span>¿Con qué productos?</span></h3>
        <input type="search" class="form-control" id="q" placeholder="Buscar por nombre o código" aria-label="Buscar productos">
        <div class="ct-prod" id="prods"></div>
        <label class="ct-op"><input type="checkbox" id="reel" checked><span>Armar también un reel con todos<small>Desde 2 productos. Sale sin música: se la puede poner en LocalProCut.</small></span></label>
        <label class="ct-op"><input type="checkbox" id="recorte"><span>Quitar el fondo de las fotos<small>Mejor en computador: la primera vez descarga la herramienta y se demora.</small></span></label>
        <button type="button" class="btn btn-primary btn-lg w-100 mt-2" id="btnCrear" disabled>Escoja un producto</button>
        <p class="small text-muted mt-2 mb-0" id="cupo"></p>
    </section>

    <section id="p-revisar" hidden><div class="ct-piezas" id="piezas"></div></section>

    <section id="p-programar" hidden>
        @if ($cuentas->isEmpty())
        <div class="lp-box mb-3">Para publicar, primero <a href="{{ route('redes.cuentas') }}">conecte su página de Facebook</a>. Mientras tanto puede descargar las piezas en Revisar.</div>
        @else
        <div class="lp-box mb-3">
            <label class="form-label" for="cuenta">Se publica en</label>
            <select id="cuenta" class="form-select" data-nativo @disabled($cuentas->count() === 1)>@foreach ($cuentas as $c)<option value="{{ $c->id }}" data-ig="{{ $c->ig_usuario }}">{{ $c->page_nombre }}{{ $c->ig_usuario ? ' · @' . $c->ig_usuario : '' }}</option>@endforeach</select>
            <div class="d-flex gap-3 mt-2 flex-wrap">
                <label class="ct-op mb-0"><input type="checkbox" id="enFb" checked><span>Facebook</span></label>
                <label class="ct-op mb-0"><input type="checkbox" id="enIg" checked><span>Instagram</span></label>
            </div>
        </div>
        @endif
        <div id="filas"></div>
    </section>
</div>
@endsection

@push('js')
<script>
window.LP_CONTENIDO = {!! json_encode([
    'base' => route('contenido.index'), 'subir' => route('redes.video.subir'), 'cut' => asset('js/cut') . '/',
    'piezas' => $piezas, 'usadas' => $usadas, 'tope' => \App\Support\Contenido::TOPE_MES, 'maxProd' => \App\Support\Contenido::MAX_PRODUCTOS, 'parteMb' => $parteMb,
    'marca' => ['nombre' => $tienda->nombre, 'logo' => $logo, 'color' => $marca->color, 'acento' => $marca->acento, 'direccion' => $marca->direccion, 'whatsapp' => $marca->whatsapp, 'ciudad' => $tienda->ciudad],
    'hayMarca' => (bool) $marca->exists, 'errores' => $errors->any(),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
</script>
<script type="module" src="{{ asset('js/contenido.js') }}?v={{ @filemtime(public_path('js/contenido.js')) }}"></script>
@endpush

{{-- Todo para venderle LocalPro a una ferretería: videos, imágenes y textos con el enlace del asesor. Material: config/material.php --}}
@extends('layouts.app')

@section('title', 'Venda a ferreterías')

@push('css')
<style>
.vf-hero{background:#0b0d0c;color:#fff;border-radius:28px;padding:1.6rem;margin-bottom:1rem}
.vf-hero h1{font-size:clamp(1.6rem,4vw,2.3rem);font-weight:900;line-height:1.1;margin:0 0 .5rem}
.vf-hero h1 em{font-style:normal;color:#a6f34a}
.vf-hero p{color:#c9d3cc;font-weight:500;margin:0 0 1rem;max-width:58ch}
.vf-hero .btn{border-radius:999px;font-weight:800;min-height:44px;display:inline-flex;align-items:center;justify-content:center;gap:.4rem}
.vf-link{background:rgba(255,255,255,.08);border-radius:14px;padding:.7rem .9rem;font-weight:700;overflow-wrap:anywhere;margin-bottom:.8rem}
.vf h2{font-size:1.25rem;font-weight:900;margin:1.6rem 0 .3rem}
.vf .sub{color:#55605a;font-weight:600;margin:0 0 .8rem}
.vf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:1rem}
.vf-c{background:#fff;border:1.5px solid #e3ebe6;border-radius:22px;padding:.7rem;display:flex;flex-direction:column;gap:.6rem}
.vf-c video,.vf-c img{width:100%;height:auto;display:block;border-radius:15px;background:#0b0d0c}
.vf-c video{aspect-ratio:9/16}.vf-c img{aspect-ratio:4/5;object-fit:cover}
.vf-c h3{font-size:1rem;font-weight:900;margin:0}
.vf-t{white-space:pre-line;overflow-wrap:anywhere;color:#26302a;font-size:.95rem;margin:0}
.vf-d{background:#fff;border:1.5px solid #e3ebe6;border-radius:16px;padding:.8rem 1rem;margin-bottom:.6rem}
.vf-d b{display:block}
.fe-ac{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:auto}
.fe-ac a,.fe-ac button{font:inherit;font-weight:800;font-size:.88rem;border-radius:999px;padding:.7rem .5rem;text-align:center;border:1.5px solid #d6e0d9;background:#fff;color:#0b0d0c;cursor:pointer;text-decoration:none;min-height:44px}
.fe-ac .p{background:#0b0d0c;color:#a6f34a;border-color:#0b0d0c}.fe-ac .t{grid-column:1/-1}
.fe-toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,20px);background:#0b0d0c;color:#fff;border-radius:999px;padding:.7rem 1.2rem;font-weight:800;opacity:0;transition:.2s;pointer-events:none;z-index:3100;max-width:92vw;text-align:center}
.fe-toast.on{opacity:1;transform:translate(-50%,0)}
</style>
@endpush

@section('content')
@php $archivo = fn (string $r) => asset($r) . '?v=' . (@filemtime(public_path($r)) ?: 1); @endphp
<div class="lp-dash vf">
    <div class="vf-hero">
        <h1>Venda LocalPro a <em>ferreterías</em></h1>
        <p>Todos los textos llevan su enlace. La ferretería que se registre por ahí queda a su nombre.</p>
        <div class="vf-link">{{ $enlace }}</div>
        <div class="d-flex gap-2 flex-wrap" data-url="" data-texto="{{ $enlace }}">
            <button type="button" class="btn btn-success" data-copiar><i class="fa-regular fa-copy"></i>Copiar mi enlace</button>
            <a class="btn btn-light" href="{{ $enlace }}" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i>Ver lo que ve el cliente</a>
        </div>
    </div>

    <h2>Qué escribirle</h2>
    <p class="sub">Copie el mensaje, cambie lo que quiera y mándelo.</p>
    <div class="vf-g">
        @foreach ($mensajes as [$t, $x])
        <div class="vf-c">
            <h3>{{ $t }}</h3>
            <p class="vf-t">{{ $x }}</p>
            <div class="fe-ac" data-url="" data-texto="{{ $x }}">
                <a class="p" href="https://wa.me/?text={{ rawurlencode($x) }}" target="_blank" rel="noopener">WhatsApp</a>
                <button type="button" data-copiar>Copiar</button>
            </div>
        </div>
        @endforeach
    </div>

    <h2>Videos</h2>
    <p class="sub">Para estados, historias y reels. Al compartir, el texto queda copiado para pegarlo.</p>
    <div class="vf-g">
        @foreach ($m['videos'] as [$clave, $t, $x, $texto])
        <div class="vf-c">
            <video src="{{ $archivo("videos/ferreterias/$clave.mp4") }}" poster="{{ $archivo("videos/ferreterias/$clave.jpg") }}" controls playsinline preload="none"></video>
            <h3>{{ $t }}</h3>
            @include('partials._material-acciones', ['url' => $archivo("videos/ferreterias/$clave.mp4"), 'nombre' => "localpro-ferreterias-$clave.mp4", 'mime' => 'video/mp4', 'texto' => str_replace('{enlace}', $enlace, $texto)])
        </div>
        @endforeach
    </div>

    <h2>Imágenes</h2>
    <p class="sub">Para Facebook, Instagram o WhatsApp. Si quiere una con su número, está en <a href="{{ route('asesor.estados') }}">Vende más</a>.</p>
    <div class="vf-g">
        @foreach ($m['imagenes'] as [$clave, $t, $texto])
        <div class="vf-c">
            <img src="{{ $archivo("img/ferreterias/$clave.jpg") }}" width="1080" height="1350" alt="{{ $t }}" loading="lazy">
            <h3>{{ $t }}</h3>
            @include('partials._material-acciones', ['url' => $archivo("img/ferreterias/$clave.jpg"), 'nombre' => "localpro-ferreterias-$clave.jpg", 'mime' => 'image/jpeg', 'texto' => str_replace('{enlace}', $enlace, $texto)])
        </div>
        @endforeach
    </div>

    <h2>Lo que le van a preguntar</h2>
    @foreach ($dudas as [$p, $r])
    <div class="vf-d"><b>{{ $p }}</b>{{ $r }}</div>
    @endforeach
    <p class="mt-3"><a href="{{ route('blog.show', 'programa-para-ferreterias') }}" target="_blank" rel="noopener">Artículo del blog para mandarle a quien quiera leer más</a></p>
</div>
<div class="fe-toast" id="feToast" role="status" aria-live="polite"></div>
@endsection

@push('js')
@include('partials._material-js')
@endpush

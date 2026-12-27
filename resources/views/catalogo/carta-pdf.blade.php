@php
    $lugar = $tienda->ciudad ?: '';
    $titulo = 'Carta · ' . $tienda->nombre . ($lugar ? ' · ' . $lugar : '');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
{{-- Se puede agrandar con los dedos para leer la letra pequeña --}}
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=6, viewport-fit=cover">
<title>{{ $titulo }}</title>
<meta name="description" content="Carta de {{ $tienda->nombre }}{{ $lugar ? ' en ' . $lugar : '' }}.">
<link rel="canonical" href="{{ str_replace('://www.', '://', $tienda->url_carta) }}">
<meta name="robots" content="{{ $tienda->en_google ? 'index, follow' : 'noindex, follow' }}">
<meta property="og:title" content="{{ $titulo }}">
<meta property="og:url" content="{{ $tienda->url_carta }}">
@if ($tienda->logo_url)<meta property="og:image" content="{{ $tienda->logo_url }}"><link rel="icon" href="{{ $tienda->logo_url }}">@endif
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#e9efe9;color:#0b0d0c;font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;min-height:100vh}
main{max-width:900px;margin:0 auto}
main img{display:block;width:100%;height:auto;background:#fff;margin-bottom:6px}
.solo{padding:22vh 24px 40px;text-align:center}
.solo h1{font-size:1.6rem;margin-bottom:18px}
.btn{display:inline-block;background:#0b0d0c;color:#fff;font-weight:800;text-decoration:none;border-radius:999px;padding:15px 28px;font-size:1.05rem}
footer{text-align:center;padding:16px 16px calc(24px + env(safe-area-inset-bottom));font-size:.85rem;color:#5b665e;font-weight:600}
footer a{color:inherit}
</style>
</head>
<body>
<main>
    @forelse ($carta->paginas as $i => $p)
    <img src="{{ $p['url'] }}" @if ($p['ancho'] && $p['alto']) width="{{ $p['ancho'] }}" height="{{ $p['alto'] }}" @endif alt="Carta de {{ $tienda->nombre }}, página {{ $i + 1 }}" @if ($i > 0) loading="lazy" @endif>
    @empty
    <div class="solo"><h1>Carta de {{ $tienda->nombre }}</h1><a class="btn" href="{{ $carta->pdf_url }}">Abrir la carta</a></div>
    @endforelse
</main>
<footer>@if ($carta->pdf_url && count($carta->paginas))<a href="{{ $carta->pdf_url }}">Descargar en PDF</a> · @endif Hecho con LocalPro</footer>
</body>
</html>

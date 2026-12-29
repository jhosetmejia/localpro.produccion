{{-- Página para ferreterías: lo que hace LocalPro por ellas y el material (videos e imágenes) para compartir --}}
@php
    $m = config('material.ferreterias');
    $titulo = 'Programa para ferreterías: ventas, inventario, cotizaciones y fiados | LocalPro';
    $desc = 'Maneje su ferretería desde el celular: venta por metro, kilo o unidad, inventario, cotizaciones en PDF, fiados con abonos y tienda en línea en Google. 1 mes gratis.';
    $og = asset('img/ferreterias/og.jpg');
    // ?asesor=LCP-00012: el registro queda a nombre de ese asesor
    $asesor = preg_match('/^[A-Za-z0-9\-]{3,20}$/', (string) request('asesor')) ? request('asesor') : null;
    $desde = preg_match('/^[a-z0-9\-]{2,40}$/', (string) request('desde')) ? request('desde') : 'ferreterias';
    $q = ['tipo' => $m['tipo'], 'desde' => $desde];
    $registro = $asesor ? route('referido', [$asesor] + $q) : route('registro', $q);
    $compartir = route('ferreterias', array_filter(['asesor' => $asesor]));
    $archivo = fn (string $r) => asset($r) . '?v=' . (@filemtime(public_path($r)) ?: 1);
    $beneficios = [
        ['fa-ruler-combined', 'Por metro, kilo o unidad', 'Cable por metro, puntilla por kilo, tornillo suelto. El inventario se descuenta exacto.'],
        ['fa-hand-holding-dollar', 'Fiados sin cuaderno', 'Quién le debe, cuánto y desde cuándo. Recibe abonos con recibo y recuerda el pago por WhatsApp.'],
        ['fa-file-signature', 'Cotizaciones en PDF', 'Con su logo, por WhatsApp. Si el cliente acepta, pasa a la caja con los precios cotizados.'],
        ['fa-boxes-stacked', 'Inventario al día', 'Le avisa qué se está acabando. Suba sus productos desde Excel y use código de barras con la cámara.'],
        ['fa-calendar-days', 'Alquiler de equipos', 'Mezcladora, andamios, taladros: fechas, abonos y devolución.'],
        ['fa-globe', 'Tienda en Google', 'Sus productos en línea con botón de compra por WhatsApp.'],
        ['fa-users-gear', 'Cada empleado con su usuario', 'El vendedor vende, el bodeguero maneja existencias y usted ve las ganancias.'],
        ['fa-file-invoice-dollar', 'Factura electrónica', 'Preparado para la DIAN. Los documentos electrónicos se pagan aparte del plan.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es-CO">
<head>
    @include('layouts.partials.landing-head')
    <title>{{ $titulo }}</title>
    <meta name="description" content="{{ $desc }}" />
    <link rel="canonical" href="{{ route('ferreterias') }}" />
    <meta name="robots" content="index,follow,max-image-preview:large" />
    <meta property="og:type" content="website" />
    <meta property="og:locale" content="es_CO" />
    <meta property="og:title" content="{{ $titulo }}" />
    <meta property="og:description" content="{{ $desc }}" />
    <meta property="og:url" content="{{ route('ferreterias') }}" />
    <meta property="og:image" content="{{ $og }}" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta name="twitter:card" content="summary_large_image" />
    <style>
        .fe-hero{padding:52px 0 26px}
        .fe-hero .wrap{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:36px;align-items:center}
        .fe-hero h1{font-size:clamp(2.1rem,5.4vw,3.6rem);line-height:1.06;margin:.5rem 0 .9rem}
        .fe-hero p{font-size:1.1rem;line-height:1.6;color:#4b5550;max-width:560px}
        .fe-hero img{width:100%;height:auto;max-width:420px;border-radius:28px;display:block;margin:0 auto;box-shadow:0 30px 60px -30px rgba(0,40,15,.55)}
        .fe-sec{padding:38px 0}
        .fe-sec h2{font-size:clamp(1.6rem,3.8vw,2.3rem);margin:0 0 .35rem}
        .fe-sec .wrap > p{color:#5b6560;margin:0 0 20px;max-width:640px}
        .fe-b{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:14px}
        .fe-b article{border:1.5px solid #e2e9e4;border-radius:20px;padding:18px;background:#fff}
        .fe-b .ic{width:42px;height:42px;border-radius:13px;background:#eafaf0;color:#11702f;display:grid;place-items:center;font-size:1.1rem;margin-bottom:10px}
        .fe-b h3{font-size:1.05rem;margin:0 0 4px}.fe-b p{margin:0;color:#4b5550;line-height:1.5;font-size:.95rem}
        .fe-m{display:grid;grid-template-columns:repeat(auto-fill,minmax(235px,1fr));gap:18px}
        .fe-m.v{grid-template-columns:repeat(auto-fill,minmax(250px,300px))}
        .fe-c{border:1.5px solid #e2e9e4;border-radius:22px;padding:10px;background:#fff;display:flex;flex-direction:column;gap:10px}
        .fe-c img,.fe-c video{width:100%;height:auto;display:block;border-radius:15px;background:#0b0d0c}
        .fe-c video{aspect-ratio:9/16}.fe-c img{aspect-ratio:4/5;object-fit:cover}
        .fe-c h3{font-size:1rem;margin:0 4px}.fe-c small{color:#5b6560;display:block;font-weight:500;margin-top:2px}
        .fe-ac{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:auto}
        .fe-ac a,.fe-ac button{font:inherit;font-weight:800;font-size:.88rem;border-radius:999px;padding:.7rem .5rem;text-align:center;border:1.5px solid #d6e0d9;background:#fff;color:#0b0d0c;cursor:pointer;text-decoration:none;min-height:44px}
        .fe-ac .p{background:#0b0d0c;color:#a6f34a;border-color:#0b0d0c}.fe-ac .t{grid-column:1/-1}
        .fe-toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,20px);background:#0b0d0c;color:#fff;border-radius:999px;padding:.7rem 1.2rem;font-weight:800;opacity:0;transition:.2s;pointer-events:none;z-index:60;max-width:92vw;text-align:center}
        .fe-toast.on{opacity:1;transform:translate(-50%,0)}
        @media (max-width:820px){.fe-hero{padding-top:28px}.fe-hero .wrap{grid-template-columns:1fr;gap:22px}.fe-hero img{max-width:320px}}
        @media (max-width:560px){.fe-m,.fe-m.v{grid-template-columns:1fr}.fe-b{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <nav class="nav-links">
            <a class="link" href="{{ route('funciones') }}">Funciones</a>
            <a class="link link-blog" href="#material">Videos e imágenes</a>
            <div class="nav-cta">
                <a class="btn btn-ghost" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-ink" href="{{ $registro }}">Crear cuenta</a>
            </div>
        </nav>
    </div>
</header>

<main>
    <section class="fe-hero">
        <div class="wrap">
            <div>
                <h1 class="serif">Su ferretería, <span class="grad-text">en su celular</span></h1>
                <p>Venda por metro, por kilo o por unidad. Sepa qué se acaba, quién le debe y cuánto ganó hoy. Todo desde el celular, con app.</p>
                <div class="hero-actions" style="margin-top:20px">
                    <a class="btn btn-amber" href="{{ $registro }}"><i class="fa-solid fa-gift"></i> Probar 1 mes gratis</a>
                    <a class="btn btn-ghost" href="#material"><i class="fa-solid fa-play"></i> Ver los videos</a>
                </div>
            </div>
            <img src="{{ $archivo('img/ferreterias/su-ferreteria.jpg') }}" width="1080" height="1350" alt="LocalPro en un celular con las ventas, el inventario y los fiados de una ferretería" fetchpriority="high">
        </div>
    </section>

    <section class="fe-sec">
        <div class="wrap">
            <h2 class="serif">Hecho para el día a día de una ferretería</h2>
            <p>Usted enciende lo que usa y esconde lo demás.</p>
            <div class="fe-b">
                @foreach ($beneficios as [$ico, $t, $x])
                <article><div class="ic"><i class="fa-solid {{ $ico }}"></i></div><h3>{{ $t }}</h3><p>{{ $x }}</p></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="fe-sec" id="material">
        <div class="wrap">
            <h2 class="serif">Videos</h2>
            <p>Listos para estados, historias y reels. Al compartir, el texto queda copiado para pegarlo.</p>
            <div class="fe-m v">
                @foreach ($m['videos'] as [$clave, $t, $x, $texto])
                <div class="fe-c">
                    <video src="{{ $archivo("videos/ferreterias/$clave.mp4") }}" poster="{{ $archivo("videos/ferreterias/$clave.jpg") }}" controls playsinline preload="none"></video>
                    <h3>{{ $t }}<small>{{ $x }}</small></h3>
                    @include('partials._material-acciones', ['url' => $archivo("videos/ferreterias/$clave.mp4"), 'nombre' => "localpro-ferreterias-$clave.mp4", 'mime' => 'video/mp4', 'texto' => str_replace('{enlace}', $compartir, $texto)])
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="fe-sec" style="padding-top:0">
        <div class="wrap">
            <h2 class="serif">Imágenes</h2>
            <p>Para publicar en Facebook, Instagram o mandar por WhatsApp.</p>
            <div class="fe-m">
                @foreach ($m['imagenes'] as [$clave, $t, $texto])
                <div class="fe-c">
                    <img src="{{ $archivo("img/ferreterias/$clave.jpg") }}" width="1080" height="1350" alt="{{ $t }}" loading="lazy">
                    <h3>{{ $t }}</h3>
                    @include('partials._material-acciones', ['url' => $archivo("img/ferreterias/$clave.jpg"), 'nombre' => "localpro-ferreterias-$clave.jpg", 'mime' => 'image/jpeg', 'texto' => str_replace('{enlace}', $compartir, $texto)])
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="wrap"><div class="box">
            <h2 class="serif">Pruébelo <span class="grad-text">1 mes gratis</span></h2>
            <p>Cree su cuenta y suba sus productos desde Excel. Si prefiere, nuestro equipo se los carga.</p>
            <div class="hero-actions"><a class="btn btn-amber" href="{{ $registro }}">Crear mi cuenta</a></div>
        </div></div>
    </section>
</main>

<footer class="footer">
    <div class="wrap">
        <span>© {{ date('Y') }} LocalProo · Todos los derechos reservados</span>
        <span style="display:flex;gap:14px;flex-wrap:wrap"><a href="{{ route('funciones') }}">Funciones</a><a href="{{ route('blog.show', 'programa-para-ferreterias') }}">Guía para ferreterías</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('legal.privacidad') }}">Privacidad</a><a href="{{ route('legal.terminos') }}">Condiciones</a></span>
    </div>
</footer>
<div class="fe-toast" id="feToast" role="status" aria-live="polite"></div>
@include('partials._material-js')
@includeIf('partials.asistente-widget')
</body>
</html>

@php
    use App\Support\{Moneda, Pro};
    $anual = \App\Models\Plan::where('activo', true)->whereNotIn('nombre', \App\Models\Plan::CREADOR_PLANES)->where('precio', '>', 0)->where('dias', '>=', 365)->orderBy('precio')->first();
    $precio = (float) ($anual->precio ?? Pro::PRECIO_NUEVO);
    $maxP = $anual->max_productos ?? 400;
    $aviso = Pro::avisoPrecio();
    $gratis = [
        'Caja para vender (POS) desde el celular o el computador',
        'Hasta ' . Pro::MAX_PRODUCTOS . ' productos, con foto, tallas y colores',
        '1 usuario: el dueño',
        'Abrir y cerrar caja, ventas y devoluciones',
        'Clientes y métodos de pago',
        'Tiquete impreso o por WhatsApp',
        'App en el celular',
    ];
    $pro = [
        ['Todo lo del plan Gratis', 'y sin el límite de un solo usuario'],
        [($maxP ? 'Hasta ' . number_format($maxP, 0, ',', '.') . ' productos' : 'Productos ilimitados'), $maxP ? 'se pueden ampliar' : null],
        ['Vendedores con sus permisos', null],
        ['Tienda en línea con pedidos por WhatsApp', null],
        ['Pagos en voz', 'la caja dice "Pago recibido" (Nequi y Bancolombia)'],
        ['Inventario completo', 'mercancía, conteos y etiquetas'],
        ['Reportes, gastos y ganancias', null],
        ['Separados, créditos (fiados) y cotizaciones', null],
        ['Mis redes', 'Facebook, Instagram y correo en un solo lugar'],
        ['Nómina y alquileres', null],
        ['Factura electrónica DIAN', 'los documentos se pagan aparte'],
        ['Herramientas para su tipo de negocio', 'restaurantes, consultorios, eventos, contadores, institutos y más'],
    ];
    $titulo = 'Planes de LocalProo: Gratis y Pro';
    $desc = 'Use LocalProo gratis para vender con hasta ' . Pro::MAX_PRODUCTOS . ' productos, o pase a Pro y use todo el sistema por ' . Moneda::formato($precio, 'COP') . ' al año.';
@endphp
<!DOCTYPE html>
<html lang="es-CO">
<head>
    @include('layouts.partials.landing-head')
    <title>{{ $titulo }}</title>
    <meta name="description" content="{{ $desc }}" />
    <link rel="canonical" href="{{ route('precios') }}" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="{{ $titulo }}" />
    <meta property="og:description" content="{{ $desc }}" />
    <meta property="og:url" content="{{ route('precios') }}" />
    <meta property="og:image" content="{{ asset('img/og/negocios.png') }}" />
    <style>
        .pr{padding:52px 0 60px}
        .pr-cab{text-align:center;max-width:680px;margin:0 auto 30px}
        .pr-cab h1{font-size:clamp(2rem,5.5vw,3.2rem);line-height:1.1;margin:.6rem 0 .7rem}
        .pr-cab p{color:var(--muted);font-size:1.08rem;margin:0}
        .pr-dos{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:20px;max-width:960px;margin:0 auto;align-items:start}
        .pr-p{border:2px solid var(--line);border-radius:28px;padding:28px 26px;background:#fff}
        .pr-p.pro{background:var(--black);color:#fff;border-color:var(--black);box-shadow:0 40px 80px -40px rgba(22,179,74,.7)}
        .pr-p h2{font-size:1.35rem;margin:0}
        .pr-v{font-size:clamp(2.3rem,7vw,3.1rem);font-weight:800;letter-spacing:-.03em;line-height:1.1;margin:.35rem 0 .2rem}
        .pr-v small{font-size:1rem;font-weight:700;letter-spacing:0;opacity:.7}
        .pr-s{margin:0 0 18px;color:var(--muted);font-weight:600}
        .pro .pr-s{color:#c9d3cc}
        .pr-p ul{list-style:none;padding:0;margin:0 0 22px}
        .pr-p li{display:flex;gap:.65rem;padding:.42rem 0;font-weight:700;line-height:1.4}
        .pr-p li::before{content:"✓";flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:.8rem;background:var(--soft);color:var(--green-2)}
        .pro li::before{background:var(--lime);color:var(--black)}
        .pr-p li small{display:block;font-weight:600;opacity:.72}
        .pr-p .btn{width:100%;justify-content:center;text-align:center}
        .pr-aviso{max-width:960px;margin:20px auto 0;background:var(--soft);border:1.5px solid #c9efd2;border-radius:18px;padding:14px 18px;font-weight:600}
        .pr-notas{max-width:960px;margin:22px auto 0;color:var(--muted);line-height:1.6}
        @media (max-width:760px){.pr{padding-top:32px}.pr-dos{grid-template-columns:minmax(0,1fr)}}
    </style>
</head>
<body>
<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <nav class="nav-links">
            <a class="link" href="{{ route('funciones') }}">Funciones</a>
            <a class="link" href="{{ route('marketplace') }}">Marketplace</a>
            <div class="nav-cta">
                @auth<a class="btn btn-ink" href="{{ route('panel') }}">Mi panel</a>
                @else<a class="btn btn-ghost" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-ink" href="{{ route('registro', ['desde' => 'planes']) }}">Crear cuenta</a>@endauth
            </div>
        </nav>
    </div>
</header>
<main class="pr">
    <div class="wrap">
        <div class="pr-cab">
            <span class="eyebrow">Gratis o Pro</span>
            <h1 class="serif">Empiece gratis. Pase a Pro cuando su negocio lo pida.</h1>
            <p>Al crear su cuenta tiene 1 mes con todo. Después sigue gratis con lo básico, o activa Pro.</p>
        </div>
        <div class="pr-dos">
            <section class="pr-p">
                <h2>Gratis</h2>
                <div class="pr-v">$0</div>
                <p class="pr-s">Para empezar a vender. Sin tarjeta.</p>
                <ul>@foreach ($gratis as $g)<li><span>{{ $g }}</span></li>@endforeach</ul>
                @guest<a class="btn btn-ghost" href="{{ route('registro', ['desde' => 'planes-gratis']) }}">Empezar gratis</a>@endguest
            </section>
            <section class="pr-p pro">
                <h2>Pro</h2>
                <div class="pr-v">{{ Moneda::formato($precio, 'COP') }} <small>al año</small></div>
                <p class="pr-s">Todo el sistema. Menos de {{ Moneda::formato(ceil($precio / 12 / 100) * 100, 'COP') }} al mes.</p>
                <ul>@foreach ($pro as [$a, $b])<li><span>{{ $a }}@if ($b)<small>{{ $b }}</small>@endif</span></li>@endforeach</ul>
                <a class="btn btn-amber" href="{{ auth()->check() ? route('plan.index') : route('registro', ['desde' => 'planes-pro']) }}">{{ auth()->check() ? 'Activar Pro' : 'Probar Pro 1 mes gratis' }}</a>
            </section>
        </div>
        @if ($aviso)<div class="pr-aviso">{{ $aviso }}</div>@endif
        <div class="pr-notas">
            <p><b>¿Y si tenía Pro y se vence?</b> Su negocio pasa a Gratis. Lo que ya registró queda guardado y vuelve a estar disponible al activar Pro.</p>
            <p>El editor de videos <a href="{{ route('cut') }}">LocalProCut</a> es gratis para todos. En Venezuela los planes se cobran en dólares. <a href="{{ route('legal.terminos') }}">Condiciones de uso</a>.</p>
        </div>
    </div>
</main>
<footer class="footer">
    <div class="wrap">
        <span>© {{ date('Y') }} LocalProo · Todos los derechos reservados</span>
        <span style="display:flex;gap:14px;flex-wrap:wrap"><a href="{{ route('funciones') }}">Funciones</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('legal.privacidad') }}">Privacidad</a><a href="{{ route('legal.terminos') }}">Condiciones</a></span>
    </div>
</footer>
</body>
</html>

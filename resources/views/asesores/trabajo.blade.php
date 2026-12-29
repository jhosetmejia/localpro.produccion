{{-- Vacante de asesor comercial (pública): se comparte en redes. Mía se abre sola y atiende. Valores: Admin → Red comercial. --}}
@php $f = fn ($v) => \App\Support\Moneda::formato($v, 'COP'); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.landing-head')
    <title>Trabaje como asesor comercial — LocalPro</title>
    <meta name="description" content="Buscamos asesores comerciales independientes: gane comisión por cada negocio que inscriba, desde su celular y con capacitación gratis." />
    <meta property="og:title" content="Buscamos asesores comerciales · LocalPro" />
    <meta property="og:description" content="Trabajo independiente por comisión, desde el celular y con capacitación gratis. Escríbanos para recibir más información." />
    <meta property="og:image" content="{{ url('/img/og/trabajo-asesores.jpg') }}" />
    {{-- v=2: Facebook guarda la imagen por dirección; si se cambia la imagen, subir el número --}}
    <meta property="og:url" content="{{ route('trabajo', ['v' => 2]) }}" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <style>
        .tj{max-width:820px;margin:0 auto;padding:44px 0 130px}
        .tj h1{font-size:clamp(2.2rem,7vw,3.6rem);line-height:1.04;margin:1rem 0 1rem}
        .tj h1 em{font-style:normal;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}
        .tj h2{font-size:1.5rem;margin:2.4rem 0 1rem}
        .tj .lead{font-size:1.12rem;color:var(--muted)}
        .tj .cj{background:var(--white);border:1px solid var(--line);border-radius:22px;padding:22px}
        .tj .dos{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .tj .cj b.n{display:block;font-size:2rem;letter-spacing:-.03em}
        .tj .cj p{color:var(--muted);margin:.2rem 0 0}
        .tj .claro{background:#0b0d0c;color:#fff;border-radius:22px;padding:20px 22px;margin-top:14px;line-height:1.5}
        .tj .claro b{color:#a6f34a}
        .tj ol{padding-left:1.3rem;line-height:1.8}
        @media (max-width:560px){.tj .dos{grid-template-columns:1fr}.tj{padding-top:28px}.tj .btn{width:100%}}
    </style>
</head>
<body>
<header class="nav"><div class="wrap">
    <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
    <a class="btn btn-ink" href="{{ $unete }}">Inscribirme</a>
</div></header>
<main class="wrap"><div class="tj">
    <span class="eyebrow"><i></i> Vacante abierta</span>
    <h1 class="serif">Buscamos <em>asesores comerciales</em></h1>
    <p class="lead">Ofrezca LocalPro a los negocios de su ciudad desde su celular: ventas, caja, inventario y tienda en línea en una sola app. Usted los inscribe con su enlace y gana comisión.</p>
    <div class="hero-actions">
        <button type="button" class="btn btn-amber" onclick="window.miaAbrir && window.miaAbrir()">💬 Preguntarle a Mía</button>
        <a class="btn btn-ghost" href="{{ $unete }}">Inscribirme</a>
    </div>

    <h2 class="serif" id="pago">Cuánto se gana</h2>
    <div class="dos">
        <div class="cj"><b class="n">{{ $f($c['nueva']['venta']) }}</b><p>por cada negocio nuevo que pague su plan anual de {{ $f($c['valor_plan']) }}</p></div>
        <div class="cj"><b class="n">{{ $f($c['renovacion']['venta']) }}</b><p>cada año que ese negocio renueve</p></div>
    </div>
    <div class="claro"><b>Para que lo tenga claro:</b> es una actividad independiente y se paga solo por comisión. No hay salario fijo, contrato laboral ni prestaciones, y lo que gane depende de sus ventas. El plan mensual y la prueba gratis no pagan comisión, y para cobrar debe tener al menos una venta nueva en los últimos 30 días.</div>

    <div class="cj" style="margin-top:14px"><b>🎁 Un negocio propio gratis por 1 año.</b><p>Al quedar activo como asesor puede tener un negocio suyo en LocalPro con el plan anual sin pagar.</p></div>

    <h2 class="serif">Qué necesita</h2>
    <div class="cj">Ser mayor de edad, un celular con internet y ganas de hablar con la gente. No pedimos experiencia ni hoja de vida, y <b>no se paga nada por entrar</b>.</div>

    <h2 class="serif">Cómo empezar</h2>
    <div class="cj"><ol>
        <li>Llene sus datos básicos.</li>
        <li>Vea 4 lecciones cortas (unos 10 minutos) y presente una prueba fácil, desde el celular.</li>
        <li>Al aprobar queda activo, con su panel, su enlace y sus comisiones.</li>
    </ol></div>
    <div class="hero-actions"><a class="btn btn-amber" href="{{ $unete }}">Inscribirme gratis</a></div>
</div></main>
@include('partials.asistente-widget', ['miaTema' => 'trabajo'])
</body>
</html>

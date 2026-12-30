{{-- Página pública de Pagos en voz: qué es, demostración de la voz, videos y manual para configurarlo --}}
@php
    use App\Support\PagosVoz;
    $titulo = 'Parlante de pagos en su celular: anuncia Bre-B, Nequi y Bancolombia';
    $desc = 'Su caja dice "Pago recibido" cuando entra la plata. Manual paso a paso para configurarlo con Nequi, llave Bre-B y Bancolombia. Sin comprar parlante.';
    $archivo = fn (string $r) => asset($r) . '?v=' . (@filemtime(public_path($r)) ?: 1);
    $desde = preg_match('/^[a-z0-9\-]{2,40}$/', (string) request('desde')) ? request('desde') : 'pagos-en-voz';
    $registro = route('registro', ['desde' => $desde]);
    $og = asset('img/pagos-voz/og.jpg');
    $videos = [
        ['pago-recibido', 'La caja le dice cuándo entró la plata', 'Así suena un pago en su negocio.'],
        ['configurar', 'Actívelo en 4 pasos', 'Lo que hay que hacer, resumido.'],
    ];
    $faq = [
        ['¿Tengo que comprar un parlante o un datáfono?', 'No. Suena en el celular, la tableta o el computador donde tiene abierta la caja. Si el local es ruidoso puede conectar un parlante Bluetooth.'],
        ['¿Con qué bancos funciona?', 'Con los avisos por correo de Nequi (pagos con llave Bre-B o QR) y de Bancolombia. Su cliente puede pagar desde otro banco, si la plata llega a una de esas cuentas.'],
        ['Me pagaron por Nequi y no sonó, ¿por qué?', 'Lo más común es que el cliente envió directo al número de celular y Nequi no mandó correo. Pídale que pague con su llave Bre-B o su QR.'],
        ['¿Me piden la clave del banco?', 'Nunca. Solo se conecta el correo donde el banco le avisa, con una contraseña de aplicación que puede borrar cuando quiera.'],
        ['¿Un pantallazo falso lo puede hacer sonar?', 'No. La caja no mira pantallazos: comprueba la firma digital del correo del banco y que vaya dirigido al correo de su negocio.'],
        ['¿Puedo tener cuentas de varias personas?', 'Sí, hasta ' . PagosVoz::MAX_CORREOS . ' correos, cada uno con su nombre. Cada persona crea y escribe su propia contraseña de aplicación.'],
        ['¿Cuánto cuesta?', 'Está incluido en el plan Pro. Al crear la cuenta tiene 1 mes con todo, sin tarjeta, para probarlo.'],
    ];
    $datos = [
        ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)],
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'LocalPro', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Pagos en voz', 'item' => route('pagos-voz.manual')],
        ]],
    ];
    foreach ($videos as [$clave, $t, $x]) {
        $datos[] = ['@context' => 'https://schema.org', '@type' => 'VideoObject', 'name' => $t, 'description' => $x . ' ' . $desc, 'thumbnailUrl' => asset("videos/pagos-voz/$clave.jpg"), 'contentUrl' => asset("videos/pagos-voz/$clave.mp4"), 'uploadDate' => '2026-12-30T12:00:00-05:00'];
    }
@endphp
<!DOCTYPE html>
<html lang="es-CO">
<head>
    @include('layouts.partials.landing-head')
    <title>{{ $titulo }}</title>
    <meta name="description" content="{{ $desc }}" />
    <link rel="canonical" href="{{ route('pagos-voz.manual') }}" />
    <meta name="robots" content="index,follow,max-image-preview:large,max-video-preview:-1" />
    <meta property="og:type" content="website" />
    <meta property="og:locale" content="es_CO" />
    <meta property="og:title" content="{{ $titulo }}" />
    <meta property="og:description" content="{{ $desc }}" />
    <meta property="og:url" content="{{ route('pagos-voz.manual') }}" />
    <meta property="og:image" content="{{ $og }}" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta name="twitter:card" content="summary_large_image" />
    @foreach ($datos as $d)
    <script type="application/ld+json">{!! json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    <style>
        .pm-hero{padding:52px 0 26px}
        .pm-hero .wrap{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:36px;align-items:center}
        .pm-hero h1{font-size:clamp(2.1rem,5.4vw,3.6rem);line-height:1.06;margin:0 0 .9rem}
        .pm-hero p{font-size:1.1rem;line-height:1.6;color:#4b5550;max-width:560px}
        .pm-hero img{width:100%;height:auto;max-width:420px;border-radius:28px;display:block;margin:0 auto;box-shadow:0 30px 60px -30px rgba(0,40,15,.55)}
        .pm-sec{padding:38px 0}.pm-sec h2{font-size:clamp(1.6rem,3.8vw,2.3rem);margin:0 0 .5rem}
        .pm-lee{max-width:760px}.pm-lee p,.pm-lee li{color:#3f4a44;line-height:1.65}
        .pm-lee .wrap ul,.pm-lee>ul{padding-left:1.15rem}.pm-lee li{margin-bottom:.35rem}.pm-lee a:not(.btn){color:#11702f;font-weight:700;text-decoration:underline;overflow-wrap:anywhere}.nb{white-space:nowrap}
        .pm-paso{display:grid;grid-template-columns:46px minmax(0,1fr);gap:16px;padding:24px 0;border-top:1.5px solid #e2e9e4}
        .pm-paso .n{width:46px;height:46px;border-radius:15px;background:#0b0d0c;color:#a6f34a;display:grid;place-items:center;font-weight:800;font-size:1.2rem}
        .pm-paso h3{font-size:1.25rem;margin:.55rem 0 .5rem}.pm-paso ol,.pm-paso ul{padding-left:1.15rem;margin:.4rem 0}.pm-paso h4{font-size:1rem;margin:1rem 0 .2rem}
        .pm-ojo{background:#fff6d9;border:1.5px solid #ffcc33;border-radius:16px;padding:14px 16px;margin:12px 0;color:#3d3000;line-height:1.55}
        .pm-v{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,300px));gap:20px}
        .pm-v video{width:100%;aspect-ratio:9/16;display:block;border-radius:20px;background:#0b0d0c}.pm-v h3{font-size:1.05rem;margin:10px 0 0}
        .pm-lee details{border:1.5px solid #e2e9e4;border-radius:16px;padding:14px 16px;margin-bottom:10px;background:#fff}.pm-lee summary{font-weight:800;cursor:pointer}.pm-lee details p{margin:.6rem 0 0}
        .pm-aviso{position:fixed;left:50%;top:18px;transform:translate(-50%,-30px);z-index:90;width:min(400px,calc(100vw - 28px));background:linear-gradient(135deg,#a6f34a,#2fd15a 45%,#16b34a);color:#0b0d0c;border-radius:22px;padding:1rem 1.2rem;font-weight:700;opacity:0;pointer-events:none;transition:.25s;box-shadow:0 18px 44px -14px rgba(0,0,0,.55)}
        .pm-aviso.on{opacity:1;transform:translate(-50%,0)}.pm-aviso b{display:block;font-size:2rem;line-height:1.15;font-weight:800}
        @media (max-width:820px){.pm-hero{padding-top:28px}.pm-hero .wrap{grid-template-columns:1fr;gap:26px}.pm-hero img{max-width:320px}}
        @media (max-width:560px){.pm-paso{grid-template-columns:1fr;gap:4px}}
        @media (prefers-reduced-motion:reduce){.pm-aviso{transition:none}}
    </style>
</head>
<body>
<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <nav class="nav-links">
            <a class="link" href="#manual">Manual</a>
            <a class="link link-blog" href="{{ route('precios') }}">Planes</a>
            <div class="nav-cta">
                <a class="btn btn-ghost" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-ink" href="{{ $registro }}">Crear cuenta</a>
            </div>
        </nav>
    </div>
</header>
<main>
    <section class="pm-hero">
        <div class="wrap">
            <div>
                <h1 class="serif">Su caja le dice <span class="grad-text">"Pago recibido"</span></h1>
                <p>Cuando le entra plata a Nequi por llave <span class="nb">Bre-B</span> o QR, o a Bancolombia, su celular lo dice en voz alta con el valor. Sin comprar parlante y sin depender del pantallazo del cliente.</p>
                <div class="hero-actions" style="margin-top:20px">
                    <button type="button" class="btn btn-ink" id="pmOir"><i class="fa-solid fa-volume-high"></i> Escuchar cómo suena</button>
                    <a class="btn btn-amber" href="{{ $registro }}"><i class="fa-solid fa-gift"></i> Probar 1 mes gratis</a>
                </div>
            </div>
            <img src="{{ $archivo('img/pagos-voz/pago-recibido.jpg') }}" width="1080" height="1350" alt="Celular con la caja de LocalPro que anuncia en voz alta un pago recibido de 50.000 pesos" fetchpriority="high">
        </div>
    </section>

    <section class="pm-sec" id="videos">
        <div class="wrap">
            <h2 class="serif">Véalo en video</h2>
            <div class="pm-v" style="margin-top:18px">
                @foreach ($videos as [$clave, $t, $x])
                <div><video src="{{ $archivo("videos/pagos-voz/$clave.mp4") }}" poster="{{ $archivo("videos/pagos-voz/$clave.jpg") }}" controls playsinline preload="none"></video><h3>{{ $t }}</h3></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pm-sec" id="manual">
        <div class="wrap pm-lee">
            <h2 class="serif">Manual para configurarlo</h2>
            <p>LocalPro se entera del pago por el correo que le manda su banco. Por eso lo primero es que ese correo le llegue.</p>

            <div class="pm-paso"><span class="n">1</span><div>
                <h3>Que el banco le avise por correo</h3>
                <h4>Nequi</h4>
                <ul>
                    <li>Tenga su correo confirmado en la app de Nequi.</li>
                    <li>Registre su <b>llave Bre-B</b> en Nequi o use su <b>QR</b>, y cobre con eso.</li>
                </ul>
                <div class="pm-ojo"><b>Importante:</b> si el cliente envía directo a su número de celular, puede que Nequi no mande correo y la caja no suene. Pídale que pague con la llave o el QR.</div>
                <h4>Bancolombia</h4>
                <ul>
                    <li>Entre a la Sucursal Virtual → Ajustes → Seguridad → <b>Alertas y Notificaciones</b>. Le pide la clave dinámica.</li>
                    <li>Escoja el correo y un valor mínimo bajito, para que avise también las ventas pequeñas.</li>
                    <li>Si la cuenta es de empresa, compruebe primero que el correo sí llega.</li>
                </ul>
            </div></div>

            <div class="pm-paso"><span class="n">2</span><div>
                <h3>Compruebe que el correo llega</h3>
                <p>Pida que le pasen $1.000 y busque el correo del banco en su bandeja de entrada. Si está en "No deseado", márquelo como correo seguro. Si no llegó, revise el paso 1 antes de seguir.</p>
            </div></div>

            <div class="pm-paso"><span class="n">3</span><div>
                <h3>Cree una contraseña de aplicación</h3>
                <p>Es una contraseña aparte, solo para LocalPro. <b>No es la clave del banco</b> ni la de su correo. En Gmail:</p>
                <ol>
                    <li>Active la <b>verificación en dos pasos</b> en su cuenta de Google.</li>
                    <li>Entre a <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>.</li>
                    <li>Escriba el nombre "LocalPro" y toque Crear.</li>
                    <li>Copie las 16 letras que aparecen.</li>
                </ol>
                <p>También sirven Yahoo, iCloud, Zoho y el correo de su dominio en Hostinger. Hotmail y Outlook no sirven.</p>
                <div class="pm-ojo"><b>Use un correo solo para el negocio.</b> LocalPro guarda la contraseña cifrada y solo abre los correos del banco, pero esa contraseña da acceso a todo el buzón. No se la mande a nadie por chat.</div>
            </div></div>

            <div class="pm-paso"><span class="n">4</span><div>
                <h3>Agregue el correo en LocalPro</h3>
                <ol>
                    <li>Entre a <b>Mi negocio → Pagos en voz</b>.</li>
                    <li>Póngale un nombre a la cuenta, por ejemplo "Nequi de María".</li>
                    <li>Escriba el correo y la contraseña de aplicación.</li>
                    <li>Toque <b>Probar y agregar</b>.</li>
                </ol>
                <p>Repita con cada cuenta. Si el correo es de otra persona, que ella misma cree y escriba su contraseña.</p>
            </div></div>

            <div class="pm-paso"><span class="n">5</span><div>
                <h3>Active el sonido y haga la prueba</h3>
                <ol>
                    <li>Toque <b>Probar sonido</b> en cada celular o computador de la caja, con el volumen arriba.</li>
                    <li>Abra la caja y déjela en pantalla.</li>
                    <li>Haga un pago de $1.000 y espere el anuncio.</li>
                </ol>
            </div></div>
        </div>
    </section>

    <section class="pm-sec" id="no-suena">
        <div class="wrap pm-lee">
            <h2 class="serif">Si no suena, revise esto</h2>
            <ul>
                <li><b>¿Le llegó el correo del banco?</b> Si no llegó, la caja no tiene cómo enterarse. Vuelva al paso 1.</li>
                <li><b>¿La caja está abierta en la pantalla?</b> Con el celular bloqueado o en otra aplicación no suena.</li>
                <li><b>¿Tocó la pantalla al entrar?</b> El celular solo deja sonar después de un toque. El botón debe decir "Voz activa".</li>
                <li><b>¿Está en silencio?</b> Suba el volumen y en iPhone quite el modo silencio.</li>
                <li><b>¿Dice "Pagos en voz sin conexión"?</b> Cree otra contraseña de aplicación y agregue el correo de nuevo.</li>
                <li><b>¿Se demora?</b> Depende de lo que tarde el banco en mandar el correo.</li>
            </ul>
            <p>Es una ayuda para la caja. En ventas grandes revise su cuenta antes de entregar.</p>
        </div>
    </section>

    <section class="pm-sec" id="preguntas">
        <div class="wrap pm-lee">
            <h2 class="serif" style="margin-bottom:16px">Preguntas frecuentes</h2>
            @foreach ($faq as [$p, $r])
            <details><summary>{{ $p }}</summary><p>{{ $r }}</p></details>
            @endforeach
            <div class="hero-actions" style="margin-top:26px">
                <a class="btn btn-amber" href="{{ $registro }}"><i class="fa-solid fa-gift"></i> Probar 1 mes gratis</a>
                <a class="btn btn-ghost" href="{{ route('pagos-voz.index') }}">Ya tengo cuenta: configurarlo</a>
            </div>
        </div>
    </section>
</main>
<footer class="footer">
    <div class="wrap">
        <span>© {{ date('Y') }} LocalProo · Todos los derechos reservados</span>
        <span style="display:flex;gap:14px;flex-wrap:wrap"><a href="{{ route('funciones') }}">Funciones</a><a href="{{ route('precios') }}">Planes</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('legal.privacidad') }}">Privacidad</a><a href="{{ route('legal.terminos') }}">Condiciones</a></span>
    </div>
</footer>
<div class="pm-aviso" id="pmAviso" role="status" aria-live="polite">✅ Pago recibido<b>$ 50.000</b>Ana Pérez · Ejemplo</div>
<script>
(function () {
    // Demostración: suena la misma grabación en todos los celulares (no depende de las voces instaladas)
    var a = null, av = document.getElementById('pmAviso'), t;
    document.getElementById('pmOir').addEventListener('click', function () {
        a = a || new Audio({{ Js::from($archivo('videos/pagos-voz/demo.mp3')) }});
        a.currentTime = 0; var p = a.play(); if (p) p.catch(function () {});
        av.classList.add('on'); clearTimeout(t); t = setTimeout(function () { av.classList.remove('on'); }, 5500);
    });
})();
</script>
@includeIf('partials.asistente-widget')
</body>
</html>

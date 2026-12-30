<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.landing-head')
    <meta name="description" content="LocalPRO: sistema para gestionar ventas, compras, inventario, clientes y proveedores de su negocio desde cualquier lugar." />
    <title>LocalPRO — Te ayudamos a gestionar tu negocio</title>
</head>
<body>

<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <nav class="nav-links">
            <a class="link" href="{{ route('funciones') }}">Funciones</a>
            <a class="link" href="{{ route('precios') }}">Planes</a>
            <a class="link" href="#como-funciona">Cómo funciona</a>
            <a class="link" href="{{ route('marketplace') }}">Marketplace</a>
            <a class="link link-blog" href="{{ route('blog.index') }}">Blog</a>
            <div class="nav-cta">
                <a class="btn btn-ghost" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-ink" href="{{ route('registro') }}">Empezar gratis</a>
            </div>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="wrap">
            <div>
                <span class="eyebrow rise"><i></i> POS e inventario para cualquier negocio</span>
                <h1 class="serif rise d1">Te ayudamos a <em>gestionar</em> tu negocio.</h1>
                <p class="lead rise d2">Caja, inventario con stock actualizado, clientes y su <b>propia tienda en línea que aparece en Google</b>. Para tiendas de ropa, calzado, ferreterías, restaurantes, minimercados y más. Desde el celular o el computador.</p>
                <div class="hero-actions rise d3">
                    <a class="btn btn-amber" href="{{ route('registro') }}"><i class="fa-solid fa-gift"></i> Empezar 1 mes gratis</a>
                    <a class="btn btn-ghost" href="{{ route('login') }}"><i class="fa-solid fa-arrow-right-to-bracket"></i> Ingresar</a>
                </div>
                <button type="button" class="app-card rise d3" id="btnDescargarApp" onclick="window.lpInstalarApp && window.lpInstalarApp()">
                    <span class="app-ico"><i class="fa-solid fa-mobile-screen-button"></i></span>
                    <span class="app-txt"><b>Descargue la app</b><small>Instálela en su celular en segundos, sin tiendas de apps</small></span>
                    <i class="fa-solid fa-download app-flecha"></i>
                </button>
                <a class="app-card rise d3" href="{{ route('funciones') }}" style="text-decoration:none;color:inherit;margin-top:10px;display:flex!important">
                    <span class="app-ico"><i class="fa-solid fa-list-check"></i></span>
                    <span class="app-txt"><b>Ver todas las funciones que tiene LocalProo</b><small>Revíselas con calma, una por una</small></span>
                    <i class="fa-solid fa-arrow-right app-flecha"></i>
                </a>
                <p class="hero-note"><span>🎁 1 mes gratis</span><span>🌐 Página web en Google</span><span>📱 App en su celular</span></p>
            </div>

            <div class="mock rise d2" aria-hidden="true">
                <div class="chip chip-1"><span><i class="fa-solid fa-check"></i></span> Venta registrada</div>
                <div class="chip chip-2"><span><i class="fa-solid fa-boxes-stacked"></i></span> Stock al día</div>
                <div class="mock-top"><span></span><span></span><span></span></div>
                <div class="mock-grid">
                    <div class="kpi hl"><small>Ventas hoy</small><b>$1.2M</b></div>
                    <div class="kpi"><small>Productos</small><b>348</b></div>
                    <div class="kpi"><small>Clientes</small><b>126</b></div>
                </div>
                <div class="chart">
                    <div style="height:38%"></div><div style="height:55%"></div><div style="height:46%"></div>
                    <div style="height:70%"></div><div style="height:92%"></div><div style="height:64%"></div><div style="height:78%"></div>
                </div>
                <div class="mock-row"><span>Venta #0482 · Factura</span><em>+ $86.500</em></div>
                <div class="mock-row"><span>Compra a proveedor</span><em>+ 40 und.</em></div>
            </div>
        </div>
    </section>

    <div class="marquee" aria-hidden="true"><div class="marquee-track">
        <span>Caja POS</span><span>Stock actualizado</span><span>Tienda en línea</span><span>Sale en el Marketplace LocalProo</span><span>Aparece en Google</span><span>Comprar por WhatsApp</span><span>Promociones y liquidaciones</span><span>Escanear con la cámara del celular</span><span>Conteo de inventario con el celular</span><span>Etiquetas para mercancía nueva</span><span>Prendas por talla y categoría</span><span>Clientes desde los contactos del celular</span><span>Contactar clientes nuevos cada día</span><span>WhatsApp con todo su equipo</span><span>Importar desde Excel o Google</span><span>Corregir ventas y cuadrar la caja</span><span>Comparta y gane descuentos</span><span>Separados y abonos</span><span>Tiquetera para restaurantes</span><span>Carta virtual para restaurantes</span><span>Control de egresos</span><span>Historia clínica para consultorios</span><span>Matrículas y cuotas para institutos</span><span>Agenda de citas con WhatsApp</span><span>Factura electrónica DIAN</span><span>Chats de Facebook e Instagram</span><span>Metas de vendedores</span><span>Niveles y certificados</span><span>Reportes y ganancias</span>
        <span>Caja POS</span><span>Stock actualizado</span><span>Tienda en línea</span><span>Sale en el Marketplace LocalProo</span><span>Aparece en Google</span><span>Comprar por WhatsApp</span><span>Promociones y liquidaciones</span><span>Escanear con la cámara del celular</span><span>Conteo de inventario con el celular</span><span>Etiquetas para mercancía nueva</span><span>Prendas por talla y categoría</span><span>Clientes desde los contactos del celular</span><span>Contactar clientes nuevos cada día</span><span>WhatsApp con todo su equipo</span><span>Importar desde Excel o Google</span><span>Corregir ventas y cuadrar la caja</span><span>Comparta y gane descuentos</span><span>Separados y abonos</span><span>Tiquetera para restaurantes</span><span>Carta virtual para restaurantes</span><span>Control de egresos</span><span>Historia clínica para consultorios</span><span>Matrículas y cuotas para institutos</span><span>Agenda de citas con WhatsApp</span><span>Factura electrónica DIAN</span><span>Chats de Facebook e Instagram</span><span>Metas de vendedores</span><span>Niveles y certificados</span><span>Reportes y ganancias</span>
    </div></div>

    <section class="section" id="funciones">
        <div class="wrap">
            <div class="section-head">
                <span class="eyebrow">Todo lo que incluye</span>
                <h2 class="serif">Todo su negocio, <span class="grad-text">en un solo lugar.</span></h2>
                <p>Cada módulo está pensado para el día a día de un negocio local: rápido de usar y fácil de entender.</p>
            </div>
            <div class="features">
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-cash-register"></i></div>
                    <h3>Caja (POS) rápida</h3>
                    <p>Venda en segundos con o sin lector de código, varios medios de pago, tiquete o factura por WhatsApp y cuadre de caja exacto.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-boxes-stacked"></i></div>
                    <h3>Stock actualizado al instante</h3>
                    <p>Cada venta descuenta el inventario. Tallas y colores, alertas de lo que se acaba y entradas de mercancía con su costo.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-globe"></i></div>
                    <h3>Tienda en línea en Google</h3>
                    <p>Su página web con productos por categorías, botón Comprar por WhatsApp y cada producto con su propia página para que lo encuentren en Google.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-file-excel"></i></div>
                    <h3>Importe sus productos</h3>
                    <p>¿Ya tiene 1.000 productos en Excel? Súbalo y quedan listos. O envíenos el archivo y nuestro equipo se los carga.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-ruler-combined"></i></div>
                    <h3>Vende por metro, kilo o litro</h3>
                    <p>Vidrio, telas, cables, carnes o granos: venda 1,5 m o 0,250 kg y el inventario queda exacto.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-bullseye"></i></div>
                    <h3>Vendedores con metas</h3>
                    <p>Cree vendedores para su caja: ven sus ventas y cuánto les falta para su meta, sin ver sus ganancias.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-chart-line"></i></div>
                    <h3>Reportes y ganancia del día</h3>
                    <p>Sepa cuánto vendió, cuánto ganó, su hora pico y sus productos estrella. Exporte todo a Excel.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-people-group"></i></div>
                    <h3>Clientes y WhatsApp</h3>
                    <p>Guarde sus clientes con su historial y envíeles mensajes y promociones por WhatsApp. ¿Ya los tiene en Excel? Súbalos en un instante.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-hashtag"></i></div>
                    <h3>Facebook e Instagram en un solo lugar</h3>
                    <p>Responda los chats de Messenger e Instagram desde LocalPro, envíe sus productos con foto y precio en un toque y publique en las dos redes al tiempo.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-scissors"></i></div>
                    <h3>Editor de videos gratis: LocalProCut</h3>
                    <p>Edite sus videos para redes en el celular: subtítulos automáticos, transiciones, velocidad en curva y filtro de belleza. Sin marca de agua ni publicidad. <a href="{{ route('cut') }}" style="font-weight:800">Abrir LocalProCut</a></p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    <h3>Preparado para la DIAN</h3>
                    <p>IVA separado en cada venta, resoluciones de numeración con aviso de vencimiento, POS electrónico y factura electrónica con CUFE y código QR, a través de un proveedor autorizado.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-box-archive"></i></div>
                    <h3>Separados y abonos</h3>
                    <p>El cliente separa la prenda y paga por partes. Cada abono con su recibo por WhatsApp, cuánto le falta y la prenda guardada a su nombre.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-users-gear"></i></div>
                    <h3>Nómina opcional</h3>
                    <p>Liquide la quincena o el mes de sus empleados y saque los desprendibles. Solo interna o con nómina electrónica DIAN: usted decide.</p>
                </article>
                <article class="feature">
                    <div class="ico"><i class="fa-solid fa-mobile-screen"></i></div>
                    <h3>App en su celular</h3>
                    <p>Instálela como app en el celular o úsela en el computador. Todo en la nube, sin instalar programas.</p>
                </article>
            </div>
            <p style="margin-top:22px;text-align:center"><a class="btn btn-ink" href="{{ route('funciones') }}"><i class="fa-solid fa-list-check"></i> Ver todas las funciones</a></p>
            @php $vp = (float) \App\Models\Ajuste::valor('red_valor_plan', 220000); $antes = (float) (\App\Models\Plan::where('activo', true)->whereNotIn('nombre', \App\Models\Plan::CREADOR_PLANES)->where('precio', '>', 0)->where('dias', '>=', 365)->value('precio_antes') ?? 0); @endphp
            <div class="plus">
                <div class="plus-t">
                    <span class="eyebrow">El plus de LocalProo</span>
                    <h3 class="serif">Por solo @if ($antes > $vp)<s style="opacity:.55;font-size:.75em">${{ number_format($antes, 0, ',', '.') }}</s> @endif${{ number_format($vp, 0, ',', '.') }} al año: sistema completo + su página web en Google.</h3>
                    <p>Empiece con <b>1 mes gratis con todo</b> (hasta 100 productos y usuarios ilimitados). Después sigue <b>gratis con lo básico</b> o pasa a <a href="{{ route('precios') }}" style="color:inherit;font-weight:800">Pro</a>, todo el sistema: menos de ${{ number_format(ceil($vp / 12 / 100) * 100, 0, ',', '.') }} al mes. <b>Páguelo en línea</b> con tarjeta, PSE o Nequi y se activa al instante.</p>
                </div>
                <a class="btn btn-amber" href="{{ route('registro') }}"><i class="fa-solid fa-gift"></i> Empezar gratis</a>
            </div>
        </div>
    </section>

    <section class="section" id="como-funciona" style="padding-top:0">
        <div class="wrap">
            <div class="steps">
                <div class="section-head">
                    <span class="eyebrow">Cómo funciona</span>
                    <h2 class="serif">Empiece en tres pasos.</h2>
                    <p>Sin instalaciones ni configuraciones difíciles.</p>
                </div>
                <div class="steps-grid">
                    <div class="step"><b>01</b><h3>Cree su cuenta</h3><p>Sus datos como dueño en menos de un minuto.</p></div>
                    <div class="step"><b>02</b><h3>Configure su tienda</h3><p>Tipo de negocio, sus primeros productos y formas de pago, en 3 minutos.</p></div>
                    <div class="step"><b>03</b><h3>Venda y comparta</h3><p>Abra su caja, venda en el POS y comparta su tienda en línea con sus clientes. Funciona en cualquier país y moneda.</p></div>
                </div>
            </div>
        </div>
    </section>

    @php $blog = array_slice(config('blog', []), 0, 3, true); @endphp
    @if ($blog)
    <section class="section" id="blog" style="padding-top:0">
        <div class="wrap">
            <div class="section-head">
                <span class="eyebrow">Blog</span>
                <h2 class="serif">Guías para <span class="grad-text">su negocio.</span></h2>
                <p>Artículos cortos para vender más y llevar mejor las cuentas.</p>
            </div>
            <div class="features">
                @foreach ($blog as $slug => $a)
                <a class="feature" href="{{ route('blog.show', $slug) }}" style="text-decoration:none;color:inherit">
                    <div class="ico"><i class="fa-solid {{ $a['icono'] }}"></i></div>
                    <h3>{{ $a['titulo'] }}</h3>
                    <p>{{ $a['resumen'] }}</p>
                </a>
                @endforeach
            </div>
            <p style="margin-top:22px"><a class="btn btn-ink" href="{{ route('blog.index') }}">Ver todos los artículos</a></p>
        </div>
    </section>
    @endif

    <section class="section" id="localprocut" style="padding-top:0">
        <div class="wrap">
            <div class="section-head">
                <span class="eyebrow">Nuevo · Gratis</span>
                <h2 class="serif">Edite sus videos con <span class="grad-text">LocalProCut.</span></h2>
                <p>El editor de videos de LocalProo, gratis y sin marca de agua: subtítulos automáticos con estilos, transiciones, velocidad en curva, música, zoom y filtro de belleza natural. Desde el celular o el computador, y se instala como app.</p>
            </div>
            <p><a class="btn btn-amber" href="{{ route('cut') }}"><i class="fa-solid fa-scissors me-1"></i> Abrir el editor gratis</a> <a class="btn btn-ink" href="{{ route('blog.show', 'editor-de-videos-gratis-sin-marca-de-agua-localprocut') }}">Cómo funciona</a></p>
        </div>
    </section>

    <section class="section" id="marketplace" style="padding-top:0">
        <div class="wrap">
            <div class="section-head">
                <span class="eyebrow">Marketplace</span>
                <h2 class="serif">Compre en nuestro <span class="grad-text">Marketplace.</span></h2>
                <p>Productos de tiendas locales impulsados por LocalProo. Busque, compare precios y compre directo por WhatsApp.</p>
            </div>
            <p><a class="btn btn-amber" href="{{ route('marketplace') }}"><i class="fa-solid fa-store me-1"></i> Ir al Marketplace</a></p>
        </div>
    </section>

    <section class="cta">
        <div class="wrap"><div class="box">
            <h2 class="serif">Su negocio, <span class="grad-text">más ordenado</span> desde hoy.</h2>
            <p>Cree su cuenta gratis o ingrese si ya tiene una.</p>
            <div class="hero-actions">
                <a class="btn btn-amber" href="{{ route('registro') }}">Empezar gratis</a>
                <a class="btn btn-ink" href="{{ route('login') }}">Ingresar</a>
                <button type="button" class="btn btn-app" onclick="window.lpInstalarApp && window.lpInstalarApp()"><i class="fa-solid fa-mobile-screen-button"></i> Descargar app</button>
            </div>
        </div></div>
    </section>
</main>

<footer class="footer">
    <div class="wrap">
        <span>© {{ date('Y') }} LocalProo · Todos los derechos reservados</span>
        <span style="display:flex;gap:14px;flex-wrap:wrap"><a href="{{ route('funciones') }}">Funciones</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('legal.privacidad') }}">Privacidad</a><a href="{{ route('legal.terminos') }}">Condiciones</a><a href="{{ route('legal.eliminar') }}">Eliminar mis datos</a></span>
    </div>
</footer>

@unless (request()->is('admin*'))
@include('partials.asistente-widget')
@endunless
</body>
</html>

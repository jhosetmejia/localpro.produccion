<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="LocalPro - Sistema de gestión para negocios" />
    <meta name="author" content="LocalProo" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title') · LocalPro</title>
    @stack('css-datatable')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4bw+/aepP/YC94hEpVNVgiZdgIC5+VKNBQNGCHeKRQN+PtmoHDEXuppvnDJzQIu9" crossorigin="anonymous">
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="{{ asset('css/panel.css') }}?v=18" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    @include('layouts.partials.pwa')
    @include('layouts.partials.lp-ui')
    @stack('css')
</head>

<body class="sb-nav-fixed">

    <x-navigation-header />

    <div id="layoutSidenav">

        <x-navigation-menu />

        <div id="layoutSidenav_content">

            @if (auth()->user()->es_superadmin && session()->has('tienda_visitada'))
            <div style="background:#0b0d0c;color:#fff;padding:.6rem 1.2rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;font-weight:700;font-size:.9rem">
                <span><i class="fa-solid fa-eye me-1" style="color:#a6f34a"></i> Está viendo la tienda <b style="color:#a6f34a">{{ \App\Support\TiendaActual::tienda()?->nombre }}</b> como administrador</span>
                <form method="post" action="{{ route('admin.tiendas.salir') }}">@csrf<button class="btn btn-sm btn-primary py-1">Volver al panel de tiendas</button></form>
            </div>
            @endif
            @include('layouts.partials.donde-estoy')
            @php $tPlan = \App\Support\TiendaActual::tienda(); $lpBloq = ($lpPlanBloqueado ?? false) && !auth()->user()->es_superadmin; @endphp
            {{-- 2026-11-30 (Jhoset): franja roja de pagar con la fecha límite; al vencer, el panel se ve pero bloqueado hasta que pague --}}
            @if ($lpBloq)
            <div class="lp-franja-pago pro">
                <span><i class="fa-solid fa-lock me-1"></i> {{ $lpPlanMotivo ?? 'Esta función es del plan Pro.' }}</span>
                <a href="{{ route('precios') }}" class="lp-franja-btn">Ver plan Pro</a>
            </div>
            @elseif ($tPlan && $tPlan->plan_vence && $tPlan->dias_para_vencer !== null && $tPlan->dias_para_vencer <= 15 && $tPlan->dias_para_vencer >= 0 && !request()->routeIs('plan.*') && auth()->user()?->can('editar-negocio'))
            @php $grat = !$tPlan->plan || (float) $tPlan->plan->precio <= 0; @endphp
            <div class="lp-franja-pago">
                <span><i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $tPlan->dias_para_vencer === 0 ? '¡Hoy es el último día de su ' . ($grat ? 'prueba gratis' : 'plan') . '!' : 'Le quedan ' . $tPlan->dias_para_vencer . ' ' . ($tPlan->dias_para_vencer === 1 ? 'día' : 'días') . ' de su ' . ($grat ? 'prueba gratis' : 'plan') . '.' }} <b>Fecha límite de pago: {{ $tPlan->plan_vence->format('d/m/Y') }}.</b> <span class="sub">Si no paga, desde el {{ $tPlan->plan_vence->copy()->addDay()->format('d/m/Y') }} pasa al plan Gratis: {{ \App\Support\Pro::MAX_PRODUCTOS }} productos y solo el dueño.</span></span>
                <a href="{{ route('plan.index') }}" class="lp-franja-btn">Pagar ahora</a>
            </div>
            @elseif ($tPlan && !\App\Support\Pro::tiene($tPlan) && request()->routeIs('panel'))
            <div class="lp-franja-pago pro">
                <span>Está en el plan Gratis: caja, {{ \App\Support\Pro::MAX_PRODUCTOS }} productos y un usuario. Lo demás sigue guardado.</span>
                <a href="{{ route('precios') }}" class="lp-franja-btn">Ver plan Pro</a>
            </div>
            @endif
            <style>
            .lp-franja-pago{position:sticky;top:56px;z-index:1030;background:#d62839;color:#fff;padding:.65rem 1.2rem;font-weight:700;font-size:.92rem;display:flex;justify-content:space-between;gap:.6rem 1rem;flex-wrap:wrap;align-items:center;box-shadow:0 6px 18px -8px rgba(214,40,57,.7)}
            .lp-franja-pago .sub{font-weight:600;opacity:.92}
            .lp-franja-pago.pro{background:#0b0d0c;box-shadow:none}.lp-franja-pago.pro .lp-franja-btn{background:#a6f34a;color:#0b0d0c}
            .lp-franja-btn{background:#fff;color:#d62839;font-weight:900;border-radius:99px;padding:.35rem 1.1rem;text-decoration:none;white-space:nowrap}
            .lp-franja-btn:hover{color:#a3121f}
            .lp-bloq-main{position:relative}
            .lp-bloq-main>.lp-bloq-cont{pointer-events:none;user-select:none;filter:grayscale(.55);opacity:.6}
            .lp-bloq-velo{position:absolute;inset:0;z-index:20;cursor:not-allowed}
            .lp-bloq-aviso{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:1060;background:#0b0d0c;color:#fff;border-radius:18px;padding:.8rem 1rem .8rem 1.2rem;display:none;align-items:center;gap:.8rem;box-shadow:0 18px 40px rgba(0,0,0,.35);font-weight:600;max-width:calc(100vw - 24px)}
            .lp-bloq-aviso.on{display:flex}
            </style>
            @if ($lpBloq)
            <main class="lp-bloq-main">
                <div class="lp-bloq-cont" aria-hidden="true" inert>@yield('content')</div>
                <div class="lp-bloq-velo" title="Función del plan Pro"></div>
            </main>
            <div class="lp-bloq-aviso" id="lp-bloq-aviso"><span>🔒 Esta función es del plan Pro.</span><a href="{{ route('precios') }}" class="lp-franja-btn" style="background:#a6f34a;color:#0b0d0c">Ver Pro</a></div>
            <script>
            (function () {
                var av = document.getElementById('lp-bloq-aviso'), t;
                document.querySelector('.lp-bloq-velo').addEventListener('click', function () { av.classList.add('on'); clearTimeout(t); t = setTimeout(function () { av.classList.remove('on'); }, 4000); });
                // Nada de formularios ni teclas dentro del contenido bloqueado
                document.addEventListener('submit', function (e) { if (e.target.closest('.lp-bloq-cont')) { e.preventDefault(); av.classList.add('on'); } }, true);
            })();
            </script>
            @else
            <main>
                @yield('content')
            </main>
            @endif

            <x-footer />

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm" crossorigin="anonymous"></script>  
    <script src="{{ asset('js/scripts.js') }}"></script>
    <script src="{{ asset('js/optimizar-imagenes.js') }}?v=1"></script>
    <script>
    // Celular: tocar la zona oscura o elegir una opción cierra el menú
    (function () {
        var movil = function () { return window.innerWidth < 992; };
        var abierto = function () { return document.body.classList.contains('sb-sidenav-toggled'); };
        var cerrar = function () { document.body.classList.remove('sb-sidenav-toggled'); };
        var contenido = document.getElementById('layoutSidenav_content');
        if (contenido) {
            contenido.addEventListener('click', function (e) {
                if (movil() && abierto()) { e.preventDefault(); e.stopPropagation(); cerrar(); }
            }, true);
        }
        document.querySelectorAll('#sidenavAccordion a.nav-link[href]:not([href="#"])').forEach(function (a) {
            a.addEventListener('click', function () { if (movil()) cerrar(); });
        });
    })();
    </script>
    @auth
    {{-- Guía con foco (como CapCut): ilumina lo que toca hacer. Se abre con ?foco=N desde Primeros pasos --}}
    <script src="{{ asset('js/lp-foco.js') }}?v=1"></script>
    @if (ctype_digit((string) request('foco')))
    <script>window.addEventListener('load', function () { LPFoco.iniciar({!! json_encode(\App\Support\PrimerosPasos::foco((int) request('foco')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}, { boton: '¡A trabajar!' }); });</script>
    @endif
    @endauth
    {{-- Botón "Opinar / reportar falla" en todo el panel + errores del navegador que se reportan solos (Admin → Opiniones y fallas) --}}
    <script>window.LP_OPINION = {!! json_encode(['modulo' => \Illuminate\Support\Str::before((string) request()->route()?->getName(), '.') ?: 'panel', 'sesion' => true]) !!};</script>
    <script src="{{ asset('js/lp-opinion.js') }}?v={{ @filemtime(public_path('js/lp-opinion.js')) }}"></script>
    @stack('js')

{{-- Mía en todo el panel (también admin): se abre con el botón de abajo a la izquierda, sin la burbuja verde --}}
@include('partials.asistente-widget', ['miaSinBoton' => true])
</body>


</html>

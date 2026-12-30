@php
    // Marca como activo el enlace de la sección actual
    $on = fn ($patron) => request()->routeIs($patron) ? 'active' : '';
    $tiendaMenu = \App\Support\TiendaActual::tienda();
    $ver = fn ($k) => !$tiendaMenu || $tiendaMenu->enMenu($k);
@endphp
<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion lp-side" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">

                @if (auth()->user()->es_superadmin)
                <div class="sb-sidenav-menu-heading">LocalPro</div>
                <a class="nav-link {{ $on('admin.inicio') }}" href="{{ route('admin.inicio') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gauge-high"></i></div>
                    Panel LocalPro
                </a>
                <a class="nav-link {{ $on('admin.centro*') }}" href="{{ route('admin.centro') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tower-broadcast"></i></div>
                    Centro de control
                </a>
                <a class="nav-link {{ $on('admin.tiendas.*') }}" href="{{ route('admin.tiendas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-crown"></i></div>
                    Empresas inscritas
                </a>
                @php $dom = config('app.dominio'); $mkt = route('marketplace'); $mktNav = app()->environment('production') && $dom ? 'https://www.' . $dom . parse_url($mkt, PHP_URL_PATH) : $mkt; @endphp
                <a class="nav-link" href="{{ $mktNav }}" data-app-href="{{ $mkt }}" target="_blank" rel="noopener">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-store"></i></div>
                    Ver todas las tiendas
                </a>
                <a class="nav-link {{ $on('admin.marketplace*') }}" href="{{ route('admin.marketplace') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-palette"></i></div>
                    Configuración del marketplace
                </a>
                <a class="nav-link {{ $on('admin.planes.*') }}" href="{{ route('admin.planes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gem"></i></div>
                    Planes y cobros
                </a>
                @php $impPend = \App\Models\Importacion::where('tipo', 'solicitud')->where('estado', 'pendiente')->count(); @endphp
                <a class="nav-link {{ $on('admin.importaciones') }}" href="{{ route('admin.importaciones') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-import"></i></div>
                    Cargar productos @if ($impPend)<span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c">{{ $impPend }}</span>@endif
                </a>
                <a class="nav-link {{ $on('admin.auditoria') }}" href="{{ route('admin.auditoria') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-stethoscope"></i></div>
                    Auditoría
                </a>
                <a class="nav-link {{ $on('admin.facturacion') }}" href="{{ route('admin.facturacion') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice"></i></div>
                    Facturación DIAN
                </a>
                <a class="nav-link {{ $on('admin.pagos') }}" href="{{ route('admin.pagos') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    Pagos recibidos
                </a>
                <a class="nav-link {{ $on('admin.usuarios') }}" href="{{ route('admin.usuarios') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-users"></i></div>
                    Usuarios del sistema
                </a>
                <a class="nav-link {{ $on('admin.donaciones*') }}" href="{{ route('admin.donaciones') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gift"></i></div>
                    Donaciones
                </a>
                <a class="nav-link {{ $on('admin.giro360*') }}" href="{{ route('admin.giro360') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-video"></i></div>
                    Clientes 360
                </a>
                @php try { $opNuevas = \App\Models\Opinion::where('estado', 'nuevo')->count(); } catch (\Throwable $e) { $opNuevas = 0; } @endphp
                <a class="nav-link {{ $on('admin.opiniones*') }}" href="{{ route('admin.opiniones') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-comment-dots"></i></div>
                    Opiniones y fallas @if ($opNuevas)<span class="badge rounded-pill ms-auto" style="background:#ff5c9a;color:#fff">{{ $opNuevas }}</span>@endif
                </a>
                @php try { $fallasAb = \App\Models\ErrorCliente::where('resuelto', false)->count(); } catch (\Throwable $e) { $fallasAb = 0; } @endphp
                <a class="nav-link {{ $on('admin.fallas') }}" href="{{ route('admin.fallas') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-bug"></i></div>
                    Fallas @if ($fallasAb)<span class="badge rounded-pill ms-auto" style="background:#e5243b;color:#fff">{{ $fallasAb }}</span>@endif
                </a>
                <a class="nav-link {{ request()->routeIs('admin.sitio*') || request()->routeIs('admin.cut*') ? 'active' : '' }}" href="{{ route('admin.sitio') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-chart-line"></i></div>
                    Visitas y uso
                </a>
                <a class="nav-link {{ $on('admin.redes*') }}" href="{{ route('admin.redes') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-hashtag"></i></div>
                    Redes de los negocios
                </a>
                <a class="nav-link {{ $on('admin.eventos*') }}" href="{{ route('admin.eventos') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-ticket"></i></div>
                    Eventos
                </a>
                @php $asPend = 0; try { $asPend = \Illuminate\Support\Facades\DB::table('asistente_mensajes')->where('sin_respuesta', true)->where('resuelta', false)->count(); } catch (\Throwable $e) {} @endphp
                <a class="nav-link {{ $on('admin.asistente*') }}" href="{{ route('admin.asistente') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-robot"></i></div>
                    Asistente IA @if ($asPend > 0) <span class="badge rounded-pill ms-1" style="background:#ff5c9a">{{ $asPend }}</span> @endif
                </a>
                <a class="nav-link {{ $on('admin.pruebas*') }}" href="{{ route('admin.pruebas') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-vial-circle-check"></i></div>
                    Probar sistemas
                </a>
                <a class="nav-link {{ $on('admin.prospectos*') }}" href="{{ route('admin.prospectos') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-bullhorn"></i></div>
                    Prospectos
                </a>
                <a class="nav-link {{ $on('admin.red.*') }}" href="{{ route('admin.red.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-sitemap"></i></div>
                    Red comercial
                </a>
                <a class="nav-link" href="{{ route('asesor.simulador') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-calculator"></i></div>
                    Simulador de ganancias
                </a>
                <a class="nav-link {{ $on('asesor.estados') }}" href="{{ route('asesor.estados') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-photo-film"></i></div>
                    Imágenes y videos para estados
                </a>
                <a class="nav-link {{ $on('asesor.ejemplos') }}" href="{{ route('asesor.ejemplos') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-eye"></i></div>
                    Ejemplos para mostrar
                </a>
                <a class="nav-link" href="{{ route('asesor.capacitacion') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    Capacitación del equipo
                </a>
                @endif

                @if (auth()->user()->asesor)
                <div class="sb-sidenav-menu-heading">{{ $tiendaMenu ? '🤝 Asesor LocalPro' : 'Red comercial' }}</div>
                <a class="nav-link {{ $on('asesor.index') }}" href="{{ route('asesor.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gauge"></i></div>
                    Mi panel
                </a>
                <a class="nav-link {{ $on('asesor.vender') }}" href="{{ route('asesor.vender') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-rocket"></i></div>
                    Empiece a vender <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">20 AL DÍA</span>
                </a>
                <a class="nav-link {{ $on('asesor.estados') }}" href="{{ route('asesor.estados') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-bullhorn"></i></div>
                    Vende más · estados <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                <a class="nav-link" href="{{ route('cut') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-scissors"></i></div>
                    Editar videos · App <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                <a class="nav-link" href="{{ route('lpchat.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-comments"></i></div>
                    LP Chat · App <span class="badge rounded-pill ms-auto" style="background:#00a884;color:#fff;font-size:.6rem">NUEVO</span>
                </a>
                <a class="nav-link {{ $on('asesor.red') }}" href="{{ route('asesor.red') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-sitemap"></i></div>
                    Mi red
                </a>
                <a class="nav-link {{ $on('asesor.comisiones') }}" href="{{ route('asesor.comisiones') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-coins"></i></div>
                    Mis comisiones
                </a>
                <a class="nav-link {{ $on('curso.*') }}" href="{{ route('curso.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-user-graduate"></i></div>
                    Mi curso y certificado @if (auth()->user()->asesor->curso_aprobado_at)<i class="fa-solid fa-circle-check ms-auto" style="color:#a6f34a"></i>@else<span class="badge rounded-pill ms-auto" style="background:#f5b544;color:#0b0d0c;font-size:.6rem">PENDIENTE</span>@endif
                </a>
                <a class="nav-link {{ $on('asesor.certificados*') }}" href="{{ route('asesor.certificados') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-award"></i></div>
                    Certificados <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                @if (!auth()->user()->tienda_id)
                <a class="nav-link {{ $on('aprende.*') }}" href="{{ route('aprende.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-book-open"></i></div>
                    Aprende (cursos de ventas)
                </a>
                @endif
                <a class="nav-link" href="{{ route('asesor.simulador') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-calculator"></i></div>
                    Simulador de ganancias
                </a>
                <a class="nav-link {{ $on('asesor.ejemplos') }}" href="{{ route('asesor.ejemplos') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-eye"></i></div>
                    Ejemplos para mostrar
                </a>
                <a class="nav-link" href="{{ route('asesor.capacitacion') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    Capacitación del equipo
                </a>
                @if (auth()->user()->asesor->curso_aprobado_at && auth()->user()->asesor->activo && !$tiendaMenu?->mod_contable && \Illuminate\Support\Facades\Route::has('contabilidad.index'))
                <a class="nav-link {{ $on('contabilidad.*') }}" href="{{ route('contabilidad.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    Contabilidad <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                @endif
                @endif

                @if ($tiendaMenu || (!auth()->user()->asesor && !auth()->user()->es_superadmin))
                <div class="sb-sidenav-menu-heading">{{ $tiendaMenu ? (auth()->user()->asesor ? '🏪 Tienda ' : '') . \Illuminate\Support\Str::limit($tiendaMenu->nombre, 22) : 'Inicio' }}</div>
                @php $esConsultorio = $tiendaMenu?->es_consultorio && $tiendaMenu?->mod_consultorio; @endphp
                <a class="nav-link {{ $on('panel') }}" href="{{ $esConsultorio ? route('panel', ['ventas' => 1]) : route('panel') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid {{ $esConsultorio ? 'fa-chart-line' : 'fa-house' }}"></i></div>
                    {{ $esConsultorio ? 'Ventas del consultorio' : 'Panel' }}
                </a>

                @if ($tiendaMenu && $tiendaMenu->es_instituto)
                <div class="sb-sidenav-menu-heading">Instituto</div>
                @php $menuInst = [
                    ['instituto.inicio', 'instituto.inicio', 'fa-school', 'Resumen'],
                    ['instituto.inscripcion', 'instituto.inscripcion', 'fa-user-plus', 'Nueva inscripción'],
                    ['instituto.estudiantes', 'instituto.estudiante*', 'fa-user-graduate', 'Estudiantes'],
                    ['instituto.programas', 'instituto.programas*', 'fa-book-open', 'Programas'],
                    ['instituto.pagos', 'instituto.pagos', 'fa-receipt', 'Pagos y recibos'],
                    ['instituto.cartera', 'instituto.cartera', 'fa-triangle-exclamation', 'Cartera y morosos'],
                ]; @endphp
                @foreach ($menuInst as [$r, $pat, $ic, $txt])
                <a class="nav-link {{ $on($pat) }}" href="{{ route($r) }}"><div class="sb-nav-link-icon"><i class="fa-solid {{ $ic }}"></i></div>{{ $txt }}</a>
                @endforeach
                @can('editar-negocio')
                <a class="nav-link {{ $on('negocio.*') }}" href="{{ route('negocio.edit') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gear"></i></div>Datos del instituto</a>
                <a class="nav-link {{ $on('beneficios.*') }}" href="{{ route('beneficios.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gift"></i></div>Comparta y gane</a>
                <a class="nav-link {{ $on('plan.*') }}" href="{{ route('plan.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gem"></i></div>Mi plan</a>
                @endcan
                @can('ver-user')
                <a class="nav-link {{ $on('users.*') }}" href="{{ route('users.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-user-gear"></i></div>Usuarios</a>
                @endcan
                <a class="nav-link {{ $on('aprende.*') }}" href="{{ route('aprende.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-graduation-cap"></i></div>Aprende</a>
                @elseif ($tiendaMenu && $tiendaMenu->es_conjunto)
                <div class="sb-sidenav-menu-heading">Administración</div>
                @php $menuConj = [
                    ['conjunto.inicio', 'conjunto.inicio', 'fa-building', 'Resumen del conjunto'],
                    ['conjunto.unidades', 'conjunto.unidad*', 'fa-door-closed', 'Unidades y residentes'],
                    ['conjunto.cobros', 'conjunto.cobros*', 'fa-file-invoice', 'Cobros de administración'],
                    ['conjunto.pagos', 'conjunto.pagos', 'fa-receipt', 'Pagos y recibos'],
                    ['conjunto.cartera', 'conjunto.cartera', 'fa-triangle-exclamation', 'Cartera y morosos'],
                    ['conjunto.gastos', 'conjunto.gastos', 'fa-wallet', 'Gastos'],
                    ['conjunto.comunicados', 'conjunto.comunicados', 'fa-bullhorn', 'Comunicados'],
                    ['conjunto.pqrs', 'conjunto.pqrs', 'fa-headset', 'PQRS'],
                    ['conjunto.reservas', 'conjunto.reservas', 'fa-calendar-check', 'Zonas comunes'],
                ]; @endphp
                @foreach ($menuConj as [$r, $pat, $ic, $txt])
                <a class="nav-link {{ $on($pat) }}" href="{{ route($r) }}"><div class="sb-nav-link-icon"><i class="fa-solid {{ $ic }}"></i></div>{{ $txt }}</a>
                @endforeach
                @can('editar-negocio')
                <a class="nav-link {{ $on('negocio.*') }}" href="{{ route('negocio.edit') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gear"></i></div>Datos del conjunto</a>
                <a class="nav-link {{ $on('plan.*') }}" href="{{ route('plan.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gem"></i></div>Mi plan</a>
                <a class="nav-link {{ $on('beneficios.*') }}" href="{{ route('beneficios.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-gift"></i></div>Comparta y gane</a>
                @endcan
                @can('ver-user')
                <a class="nav-link {{ $on('users.*') }}" href="{{ route('users.index') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-user-gear"></i></div>Usuarios</a>
                @endcan
                @else
                @if ($tiendaMenu?->mod_contable && (auth()->user()->can('contabilidad') || auth()->user()->can('editar-negocio')) && \Illuminate\Support\Facades\Route::has('contabilidad.index') && $ver('contabilidad'))
                <a class="nav-link {{ $on('contabilidad.*') }}" href="{{ route('contabilidad.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-calculator"></i></div>
                    Contabilidad <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                @endif
                @if ($tiendaMenu?->mod_consultorio && (auth()->user()->can('agenda-consultorio') || auth()->user()->can('historia-clinica')) && $ver('consultorio'))
                @php $esOdonto = $tiendaMenu->es_odontologia; @endphp
                <div class="sb-sidenav-menu-heading">{{ $esOdonto ? 'Consultorio odontológico' : 'Consultorio' }}</div>
                <a class="nav-link {{ $on('consultorio.inicio') }}" href="{{ route('consultorio.inicio') }}"><div class="sb-nav-link-icon"><i class="fa-solid {{ $esOdonto ? 'fa-tooth' : 'fa-house-medical' }}"></i></div>Hoy en consulta</a>
                <a class="nav-link {{ $on('consultorio.agenda') }}" href="{{ route('consultorio.agenda') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-calendar-check"></i></div>Agenda de citas</a>
                <a class="nav-link {{ $on('consultorio.pacientes*') }} {{ $on('consultorio.paciente') }} {{ $on('consultorio.atencion*') }} {{ $on('odonto.odontograma') }} {{ $on('odonto.perio') }} {{ $on('odonto.consentimiento*') }}" href="{{ route('consultorio.pacientes') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-users"></i></div>Pacientes</a>
                @if ($esOdonto && \Illuminate\Support\Facades\Route::has('odonto.tratamientos'))
                <a class="nav-link {{ $on('odonto.tratamientos') }}" href="{{ route('odonto.tratamientos') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>Tratamientos y saldos</a>
                <a class="nav-link {{ $on('odonto.laboratorio') }}" href="{{ route('odonto.laboratorio') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-flask"></i></div>Laboratorio</a>
                @if (auth()->user()->es_superadmin || auth()->user()->can('editar-negocio'))
                <a class="nav-link {{ $on('odonto.indicadores') }} {{ $on('odonto.comisiones') }} {{ $on('odonto.insumos') }}" href="{{ route('odonto.indicadores') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-chart-line"></i></div>Indicadores</a>
                @endif
                @endif
                @endif
                @if ($tiendaMenu?->mod_obituarios && (auth()->user()->can('gestionar-obituarios') || auth()->user()->can('editar-negocio')) && \Illuminate\Support\Facades\Route::has('obituarios.index'))
                @if ($ver('obituarios'))<a class="nav-link {{ $on('obituarios.*') }}" href="{{ route('obituarios.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-dove"></i></div>
                    Obituarios
                </a>@endif
                @endif
                @if ($tiendaMenu?->mod_pantallas && auth()->user()->can('editar-negocio') && $ver('pantallas') && \Illuminate\Support\Facades\Route::has('pantallas.index'))
                <a class="nav-link {{ $on('pantallas.*') }}" href="{{ route('pantallas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tv"></i></div>
                    Pantallas
                </a>
                @endif
                @if ($tiendaMenu?->mod_eventos && \App\Models\Evento::puedeAlgo() && $ver('eventos') && \Illuminate\Support\Facades\Route::has('eventos.index'))
                <a class="nav-link {{ $on('eventos.*') }}" href="{{ route('eventos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-ticket"></i></div>
                    Eventos y entradas
                </a>
                @endif
                @if ($tiendaMenu?->mod_pedidos && $ver('pedidos') && \Illuminate\Support\Facades\Route::has('pedidos.index') && \Illuminate\Support\Facades\Schema::hasTable('pedidos'))
                @php
                    $uM = auth()->user();
                    $admP = $uM->es_superadmin || $uM->can('pedidos-administrar');
                    $porCobrarM = ($admP || $uM->can('pedidos-cobrar')) ? \App\Models\Pedido::where('estado', 'por_cobrar')->where('pagado', false)->count() : 0;
                @endphp
                @if ($admP || $uM->can('pedidos-tomar'))
                <a class="nav-link {{ $on('pedidos.mesero') }} {{ $on('pedidos.crear') }}" href="{{ route('pedidos.mesero') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-bell-concierge"></i></div>Tomar pedidos</a>
                @endif
                @if ($admP || $uM->can('pedidos-cobrar'))
                <a class="nav-link {{ $on('pedidos.caja') }}" href="{{ route('pedidos.caja') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-receipt"></i></div>Pedidos por cobrar @if ($porCobrarM)<span class="badge rounded-pill ms-auto" style="background:#f59e0b;color:#0b0d0c">{{ $porCobrarM }}</span>@endif</a>
                @endif
                @if ($admP || $uM->can('pedidos-preparar'))
                <a class="nav-link {{ $on('pedidos.estacion') }}" href="{{ route('pedidos.estacion') }}"><div class="sb-nav-link-icon"><i class="fa-solid fa-fire-burner"></i></div>Pantalla de cocina</a>
                @endif
                @endif
                @can('usar-pos')
                @if ($ver('pos'))<a class="nav-link {{ $on('pos.index') }}" href="{{ route('pos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cash-register"></i></div>
                    Vender (POS)
                </a>@endif
                @if ($tiendaMenu?->usa_tiquetera && $ver('tiquetera') && \Illuminate\Support\Facades\Route::has('tiqueteras.index'))
                @php $tqAct = \Illuminate\Support\Facades\Schema::hasTable('tiqueteras') ? \App\Models\Tiquetera::where('estado', 'activa')->count() : 0; @endphp
                <a class="nav-link {{ $on('tiqueteras.*') }}" href="{{ route('tiqueteras.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-ticket"></i></div>
                    Tiquetera @if ($tqAct)<span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c">{{ $tqAct }}</span>@endif
                </a>
                @endif
                @php $sepAct = \Illuminate\Support\Facades\Schema::hasTable('separados') ? \App\Models\Separado::where('estado', 'activo')->count() : 0; @endphp
                @if ($ver('separados'))<a class="nav-link {{ $on('separados.*') }}" href="{{ route('separados.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-box-archive"></i></div>
                    Separados y abonos @if ($sepAct)<span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c">{{ $sepAct }}</span>@endif
                </a>@endif
                @if ($ver('creditos') && \Illuminate\Support\Facades\Schema::hasTable('creditos'))
                @php $credVenc = \App\Models\Credito::where('estado', 'activo')->whereDate('vence_en', '<', today())->distinct()->count('cliente_id'); @endphp
                <a class="nav-link {{ $on('creditos.*') }}" href="{{ route('creditos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                    Créditos (fiados) @if ($credVenc)<span class="badge rounded-pill ms-auto" style="background:#ffcc33;color:#0b0d0c" title="Clientes con pagos vencidos">{{ $credVenc }}</span>@endif
                </a>@endif
                @if ($tiendaMenu?->mod_alquiler)
                @php $alqHoy = \App\Models\Alquiler::where('estado', 'programado')->whereDate('fecha', today())->count(); @endphp
                @if ($ver('alquiler'))<a class="nav-link {{ $on('alquileres.*') }}" href="{{ route('alquileres.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    Alquiler @if ($alqHoy)<span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c" title="Alquileres para hoy">{{ $alqHoy }}</span>@endif
                </a>@endif
                @endif
                @if ($tiendaMenu?->mod_360 && $ver('plataforma360'))
                <a class="nav-link {{ $on('giro360.mis*') }}" href="{{ route('giro360.mis') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-camera-rotate"></i></div>
                    Plataforma 360
                </a>
                @endif
                @if ($ver('cotizaciones') && \Illuminate\Support\Facades\Route::has('cotizaciones.index') && \Illuminate\Support\Facades\Schema::hasTable('cotizaciones'))<a class="nav-link {{ $on('cotizaciones.*') }}" href="{{ route('cotizaciones.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-signature"></i></div>
                    Cotizaciones
                </a>@endif
                @if ($ver('caja'))<a class="nav-link {{ $on('cajas.show') || $on('cajas.abrir') || $on('cajas.cerrar') ? 'active' : '' }}" href="{{ route('cajas.actual') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-vault"></i></div>
                    Mi caja
                </a>@endif
                @endcan
                @canany(['usar-pos', 'ver-cajas'])
                @if ($ver('ventas'))<a class="nav-link {{ $on('pos.ventas') }}" href="{{ route('pos.ventas') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-receipt"></i></div>
                    Ventas
                </a>@endif
                @endcanany
                @canany(['registrar-egresos', 'ver-egresos-todos'])
                @if ($ver('egresos'))<a class="nav-link {{ $on('egresos.*') }}" href="{{ route('egresos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-arrow-trend-down"></i></div>
                    Egresos
                </a>@endif
                @endcanany
                @can('ver-reportes')
                @if ($ver('reportes'))<a class="nav-link {{ $on('reportes.*') }}" href="{{ route('reportes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-chart-pie"></i></div>
                    Reportes
                </a>@endif
                @endcan
                @if (auth()->user()->can('gestionar-nomina') || auth()->user()->can('editar-negocio'))
                @if ($ver('nomina'))<a class="nav-link {{ $on('nomina.*') }}" href="{{ route('nomina.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-users-gear"></i></div>
                    Nómina
                </a>@endif
                @endif
                @can('ver-cajas-todas')
                @if ($ver('cierres'))<a class="nav-link {{ $on('cajas.index') }}" href="{{ route('cajas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                    Cierres de caja
                </a>@endif
                @endcan

                @canany(['ver-inventario', 'ver-producto', 'ver-categoria', 'ver-entradas'])
                @if ($ver('productos') || $ver('existencias') || $ver('entradas') || $ver('categorias'))<div class="sb-sidenav-menu-heading">Inventario</div>@endif
                @endcanany
                @can('ver-producto')
                @if ($ver('productos'))<a class="nav-link {{ $on('productos.*') }}" href="{{ route('productos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid {{ $tiendaMenu?->icono_producto ?? 'fa-box' }}"></i></div>
                    {{ $tiendaMenu?->mod_servicios ? 'Productos y servicios' : 'Productos' }}
                </a>@endif
                @endcan
                @can('ver-inventario')
                @if ($ver('existencias'))<a class="nav-link {{ $on('inventario.index') }} {{ $on('inventario.movimientos') }}" href="{{ route('inventario.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-warehouse"></i></div>
                    Existencias
                </a>@endif
                @if ($ver('existencias'))<a class="nav-link {{ $on('inventario.resumen') }} {{ $on('inventario.conteos.*') }}" href="{{ route('inventario.resumen') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                    Resumen y conteo
                </a>@endif
                @endcan
                @can('ver-entradas')
                @if ($ver('entradas'))<a class="nav-link {{ $on('entradas.*') }}" href="{{ route('entradas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-truck-ramp-box"></i></div>
                    Entradas de mercancía
                </a>@endif
                @endcan
                @can('ver-categoria')
                @if ($ver('categorias'))<a class="nav-link {{ $on('categorias.*') }}" href="{{ route('categorias.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tags"></i></div>
                    Categorías
                </a>@endif
                @endcan

                @canany(['responder-redes', 'publicar-redes', 'editar-negocio'])
                @php $redesNl = \Illuminate\Support\Facades\Schema::hasTable('redes_conversaciones') ? \App\Models\RedConversacion::where('no_leidos', '>', 0)->count() : 0; @endphp
                @if ($ver('redes'))<a class="nav-link {{ $on('redes.*') }}" href="{{ route('redes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-hashtag"></i></div>
                    Mis redes @if ($redesNl)<span class="badge rounded-pill ms-auto" style="background:#ff3b6b;color:#fff">{{ $redesNl }}</span>@else<span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>@endif
                </a>@endif
                @endcanany
                @if ($tiendaMenu && $ver('cut'))<a class="nav-link {{ $on('cut') }}" href="{{ route('cut') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-scissors"></i></div>
                    Editar videos · App <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>@endif
                @if ($tiendaMenu)<a class="nav-link" href="{{ route('lpchat.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-comments"></i></div>
                    LP Chat · clientes <span class="badge rounded-pill ms-auto" style="background:#00a884;color:#fff;font-size:.6rem">NUEVO</span>
                </a>@endif

                @canany(['ver-cliente', 'ver-proveedore'])
                @if ($ver('clientes') || $ver('proveedores'))<div class="sb-sidenav-menu-heading">Contactos</div>@endif
                @endcanany
                @if (auth()->user()->tienda_id && \Illuminate\Support\Facades\Route::has('aprende.index'))
                <a class="nav-link {{ $on('aprende.*') }}" href="{{ route('aprende.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    Aprende <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">CURSOS</span>
                </a>
                @endif
                @can('ver-cliente')
                @if ($ver('clientes'))<a class="nav-link {{ request()->routeIs('clientes.*') && !request()->routeIs('clientes.contactar', 'clientes.contactos', 'clientes.importar*') ? 'active' : '' }}" href="{{ route('clientes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-people-group"></i></div>
                    Clientes
                </a>
                <a class="nav-link {{ request()->routeIs('vender.*', 'clientes.contactar', 'clientes.contactos', 'clientes.importar*') ? 'active' : '' }}" href="{{ route('vender.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-rocket"></i></div>
                    Vender más <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>@endif
                @endcan
                @can('ver-proveedore')
                @if ($ver('proveedores'))<a class="nav-link {{ $on('proveedores.*') }}" href="{{ route('proveedores.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-handshake"></i></div>
                    Proveedores
                </a>@endif
                @endcan

                @canany(['ver-user', 'ver-metodo-pago', 'editar-negocio', 'gestionar-enlaces', 'usar-pos'])
                <div class="sb-sidenav-menu-heading">Mi negocio</div>
                @endcanany
                @can('editar-negocio')
                <a class="nav-link {{ $on('negocio.*') }}" href="{{ route('negocio.edit') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-store"></i></div>
                    Datos del negocio
                </a>
                @endcan
                @can('facturacion-dian')
                @if (!$tiendaMenu?->pais || $tiendaMenu->pais === 'CO')
                @if ($ver('facturacion'))<a class="nav-link {{ $on('facturacion.*') }}" href="{{ route('facturacion.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    Facturación DIAN
                </a>@endif
                @endif
                @endcan
                @canany(['editar-negocio', 'gestionar-enlaces'])
                @if (\Illuminate\Support\Facades\Route::has('enlaces.index'))
                @if ($ver('enlaces'))<a class="nav-link {{ $on('enlaces.*') }}" href="{{ route('enlaces.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-link"></i></div>
                    Mis enlaces <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>@endif
                @endif
                @endcanany
                @can('editar-negocio')
                @if ($tiendaMenu && $tiendaMenu->usa_carta && \Illuminate\Support\Facades\Route::has('carta.index'))
                <a class="nav-link {{ $on('carta.*') }}" href="{{ route('carta.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-utensils"></i></div>
                    Mi carta <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                @endif
                @endcan
                @if ($tiendaMenu && $tiendaMenu->catalogo_activo && $tiendaMenu->slug)
                @if ($ver('catalogo'))<a class="nav-link" href="{{ $tiendaMenu->url_catalogo_navegador }}" data-app-href="{{ $tiendaMenu->url_catalogo }}" target="_blank" rel="noopener">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-globe"></i></div>
                    Mi catálogo en línea
                </a>@endif
                @endif
                @can('ver-metodo-pago')
                @if ($ver('metodos'))<a class="nav-link {{ $on('metodos-pago.*') }}" href="{{ route('metodos-pago.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-credit-card"></i></div>
                    Métodos de pago
                </a>@endif
                @endcan
                @can('editar-negocio')
                @if (!$tiendaMenu?->pais || $tiendaMenu->pais === 'CO')
                <a class="nav-link {{ $on('pagos-voz.*') }}" href="{{ route('pagos-voz.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-volume-high"></i></div>
                    Pagos en voz <span class="badge rounded-pill ms-auto" style="background:#a6f34a;color:#0b0d0c;font-size:.6rem">NUEVO</span>
                </a>
                @endif
                @endcan
                @canany(['editar-negocio', 'usar-pos'])
                <a class="nav-link {{ $on('impresora.*') }}" href="{{ route('impresora.edit') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-print"></i></div>
                    Impresora
                </a>
                @endcanany
                @can('editar-negocio')
                @if (\Illuminate\Support\Facades\Route::has('menu.edit'))
                <a class="nav-link {{ $on('menu.*') }}" href="{{ route('menu.edit') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-sliders"></i></div>
                    Personalizar menú
                </a>
                @endif
                <a class="nav-link {{ $on('plan.*') }}" href="{{ route('plan.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gem"></i></div>
                    Mi plan
                </a>
                <a class="nav-link {{ $on('beneficios.*') }}" href="{{ route('beneficios.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-gift"></i></div>
                    Comparta y gane
                </a>
                @endcan
                @can('ver-user')
                <a class="nav-link {{ $on('users.*') }}" href="{{ route('users.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-user-gear"></i></div>
                    Usuarios
                </a>
                @endcan
                @can('editar-negocio')
                @if (\Illuminate\Support\Facades\Route::has('roles-negocio.index'))
                <a class="nav-link {{ $on('roles-negocio.*') }}" href="{{ route('roles-negocio.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-id-badge"></i></div>
                    Roles del negocio
                </a>
                @endif
                @endcan
                @endif
                @endif

            </div>
        </div>
        <details class="lp-cuenta" id="lpCuenta">
            <summary class="sb-sidenav-footer" aria-label="Opciones de la cuenta">
                <span class="lp-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div style="min-width:0;flex:1">
                    <div class="small">Sesión iniciada</div>
                    <b style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ auth()->user()->name }}</b>
                </div>
                <i class="fa-solid fa-chevron-up lp-cuenta-flecha"></i>
            </summary>
            <div class="lp-cuenta-menu">
                <a href="#" class="lp-solo-navegador" onclick="event.preventDefault();window.lpInstalarApp&&window.lpInstalarApp()">
                    <span class="ic"><i class="fa-solid fa-mobile-screen-button"></i></span>
                    <span class="tx"><b>Instalar la app</b><small>Úsela en el celular como una app</small></span>
                </a>
                {{-- 2026-11-13 (Jhoset): el botón de abajo a la izquierda ahora es Mía; opinar/reportar falla queda aquí --}}
                <a href="#" onclick="event.preventDefault();window.miaAbrir&&window.miaAbrir()">
                    <span class="ic"><i class="fa-solid fa-robot"></i></span>
                    <span class="tx"><b>Hablar con Mía</b><small>Tu asistente: dudas, audios y fallas</small></span>
                </a>
                <a href="#" onclick="event.preventDefault();window.LPOpinion&&window.LPOpinion.abrir()">
                    <span class="ic"><i class="fa-solid fa-bug"></i></span>
                    <span class="tx"><b>Opinar o reportar una falla</b><small>Con captura de pantalla</small></span>
                </a>
                <a href="{{ route('cuenta.edit') }}">
                    <span class="ic"><i class="fa-regular fa-user"></i></span>
                    <span class="tx"><b>Mi cuenta y clave</b><small>Datos y contraseña</small></span>
                </a>
                <a href="{{ route('logout') }}" class="salir">
                    <span class="ic"><i class="fa-solid fa-arrow-right-from-bracket"></i></span>
                    <span class="tx"><b>Cerrar sesión</b><small>Salir de LocalPro</small></span>
                </a>
            </div>
        </details>
        <script>
        (function () {
            var d = document.getElementById('lpCuenta');
            if (!d) return;
            document.addEventListener('click', function (e) { if (d.open && !d.contains(e.target)) d.open = false; });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') d.open = false; });
        })();
        </script>
    </nav>
</div>

@extends('layouts.app')

@section('title', 'Mi plan')

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small>LocalPro</small><h1>Mi <span>plan</span></h1><span class="text-muted fw-semibold">{{ $tienda->nombre }}</span></div>
        @can('editar-negocio')<a href="{{ route('plan.pagos') }}" class="btn btn-dark" style="border-radius:999px"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Facturación y comprobantes</a>@endcan
    </div>
    @include('layouts.partials.lp-flash')
    @include('layouts.partials.cuenta-regresiva')

    @if (($avisoPr = \App\Support\Pro::avisoPrecio()) && $tienda->moneda_cobro === 'COP')
    <div class="lp-box mb-3" style="background:#f2fbf3;border-color:#c9efd2"><b>{{ $avisoPr }}</b> <a href="{{ route('precios') }}" style="color:#11702f;font-weight:800">Ver qué trae Gratis y qué trae Pro</a></div>
    @endif

    @if ($tienda->plan_vencido)
    <div class="lp-box mb-3" style="background:#ffe9f3;border-color:#ffc3de">
        <h3 style="color:#9b1c5a"><span><i class="fa-solid fa-circle-exclamation me-1"></i> Su plan venció el {{ $tienda->plan_vence->format('d/m/Y') }}</span></h3>
        @php
            $borraPV = $tienda->datos_depurados ? null : \App\Support\AvisosPlan::fechaBorrado($tienda);
            $gratisPV = $borraPV !== null;
        @endphp
        @if ($tienda->datos_depurados)
        <p class="mb-0" style="color:#9b1c5a">Como la prueba terminó sin activar un plan, se eliminaron los productos, imágenes y ventas del negocio. Sus datos de contacto siguen guardados: active un plan y vuelva a empezar cuando quiera.</p>
        @elseif ($gratisPV)
        <p class="mb-0" style="color:#9b1c5a">Su prueba gratis terminó. Active un plan a más tardar el <b>{{ $borraPV->copy()->subDay()->locale('es')->isoFormat('D [de] MMMM') }}</b>: después de esa fecha se eliminan sus productos, imágenes, ventas y clientes (así lo dicen las <a href="{{ route('legal.terminos') }}" target="_blank" style="color:inherit;font-weight:800">condiciones de uso</a>).</p>
        @else
        <p class="mb-0" style="color:#9b1c5a">Ahora está en el plan Gratis: sigue vendiendo con {{ \App\Support\Pro::MAX_PRODUCTOS }} productos y un usuario. Lo demás está guardado y vuelve al activar Pro.</p>
        @endif
    </div>
    @endif

    @if (!$tienda->plan_vencido && $tienda->plan_vence && $tienda->plan_vence->isFuture() && \App\Support\AvisosPlan::esPrueba($tienda))
    <div class="lp-box mb-3" style="background:#e9fbef;border-color:#bfeecd">
        <h3 style="color:#11702f"><span><i class="fa-solid fa-gift me-1"></i> Pague hoy y no pierde sus días gratis</span></h3>
        <p class="mb-0" style="color:#11702f">Su prueba va hasta el <b>{{ $tienda->plan_vence->locale('es')->isoFormat('D [de] MMMM') }}</b>. Si activa su plan ahora, empieza a contar después de esa fecha: los días que le quedan se suman.</p>
    </div>
    @endif

    @if ($tienda->codigo)
    @php $saldoRef = (float) ($tienda->saldo_referidos ?? 0); $mRef = $tienda->moneda_cobro; @endphp
    <div class="lp-box mb-3" style="background:linear-gradient(120deg,#0b0d0c,#18301f);border-color:#0b0d0c;color:#fff">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div style="min-width:0;flex:1">
                <div class="fw-bold" style="color:#a6f34a;font-size:.8rem;text-transform:uppercase;letter-spacing:.08em"><i class="fa-solid fa-gift me-1"></i>Comparta y gane</div>
                <div class="fw-bold fs-5">Use LocalPro <span style="color:#a6f34a">gratis</span>: comparta su link con 10 emprendedores</div>
                <small style="color:#c9d3cc"><b style="color:#fff">1 mes gratis</b> por cada emprendedor que se una con su código {{ $tienda->codigo }} y complete sus primeros pasos. Además, gane {{ \App\Support\Moneda::formato(\App\Support\Referidos::valor($mRef), $mRef) }} de por vida cada vez que pague su plan anual: se descuenta de su plan. Su colega recibe 1 mes gratis.@if ($saldoRef > 0) <b style="color:#fff">Su saldo: {{ \App\Support\Moneda::formato($saldoRef, $mRef) }}</b> (se descuenta solo al pagar el plan anual).@endif</small>
            </div>
            <a href="{{ route('beneficios.index') }}" class="btn rounded-pill fw-bold" style="background:#a6f34a;color:#0b0d0c"><i class="fa-solid fa-gift me-1"></i>Ver mis beneficios</a>
        </div>
    </div>
    @endif

    <div class="lp-kpis dos">
        <div class="lp-kpi hero">
            <div class="ic"><i class="fa-solid fa-gem"></i></div>
            <div class="lbl">Plan actual</div>
            <div class="val">{{ \App\Support\Pro::tiene($tienda) ? ($tienda->plan && !$tienda->plan->es_gratis ? 'Pro · ' . $tienda->plan->nombre : 'Pro · prueba') : 'Gratis' }}</div>
            <div class="sub">{{ $tienda->plan_vence ? ($tienda->plan_vencido ? 'Vencido' : 'Vence el ' . $tienda->plan_vence->locale('es')->isoFormat('D [de] MMMM [de] YYYY')) : 'Sin vencimiento' }}</div>
        </div>
        <div class="lp-kpi">
            <div class="ic"><i class="fa-solid fa-headset"></i></div>
            <div class="lbl">¿Necesita ayuda?</div>
            <div class="val" style="font-size:1.4rem">Soporte LocalPro</div>
            <div class="sub">@if ($soporte)<a href="https://wa.me/{{ preg_replace('/\D/', '', $soporte) }}?text={{ rawurlencode('Hola LocalPro, necesito ayuda con mi tienda ' . $tienda->nombre . ' (#' . $tienda->id . ')') }}" target="_blank" class="fw-bold" style="color:#16b34a">Escribir por WhatsApp</a>@else Escríbanos desde la página principal @endif</div>
        </div>
    </div>

    <div class="lp-box mb-3" style="background:linear-gradient(120deg,#0b0d0c,#163b22);color:#fff;border:0">
        <div class="d-flex gap-3 align-items-center flex-wrap">
            <div style="width:56px;height:56px;border-radius:18px;background:linear-gradient(135deg,#a6f34a,#16b34a);display:grid;place-items:center;font-size:1.5rem;color:#0b0d0c;flex:none"><i class="fa-solid fa-globe"></i></div>
            <div style="flex:1;min-width:220px">
                <b style="font-size:1.15rem">Plus: su página web con tienda en línea que aparece en Google</b>
                <div style="color:#b9c6be;font-weight:600">Sus productos por categorías, botón <b style="color:#a6f34a">Comprar</b> por WhatsApp y cada producto con su propia página para que lo encuentren en los resultados de búsqueda. Incluida en los planes pagos.</div>
            </div>
            <a href="{{ $tienda->url_catalogo_navegador }}" target="_blank" rel="noopener" class="btn" style="background:#a6f34a;color:#0b0d0c;font-weight:800;border-radius:999px">Ver mi tienda en línea</a>
            @if ($tienda->usa_carta)<a href="{{ $tienda->url_carta_navegador }}" target="_blank" rel="noopener" class="btn" style="background:#1d1916;color:#f5ede1;border:2px solid #d9a441;font-weight:800;border-radius:999px">🍽️ Ver mi carta virtual</a>@endif
        </div>
    </div>

    @php $usoP = \App\Support\TiendaActual::uso('productos'); @endphp
    @if ($usoP && !$usoP['gratis'])
    @php $pctP = min(100, round($usoP['actual'] / max(1, $usoP['max']) * 100)); @endphp
    <div class="lp-box mb-3" id="ampliar">
        <div class="d-flex gap-3 align-items-center flex-wrap">
            <div style="flex:1;min-width:220px">
                <b style="font-size:1.1rem"><i class="fa-solid fa-box me-1" style="color:#16b34a"></i>Productos: {{ number_format($usoP['actual'], 0, ',', '.') }} de {{ number_format($usoP['max'], 0, ',', '.') }}</b>
                @if ($usoP['extra'])<small class="text-muted d-block">Incluye {{ number_format($usoP['extra'], 0, ',', '.') }} productos extra que amplió con LocalPro.</small>@endif
                <div class="progress mt-2" style="height:8px;border-radius:99px"><div class="progress-bar" style="width:{{ $pctP }}%;background:{{ $pctP >= 100 ? '#e0245e' : '#16b34a' }}"></div></div>
                <small class="d-block mt-2 fw-semibold">¿Necesita más? <b>{{ \App\Support\AmpliarProductos::oferta() }}</b>. Pague en línea y se suman solos.</small>
            </div>
            @if (!$tienda->plan_vencido)@include('plan._ampliar')@endif
        </div>
    </div>
    @endif

    <div class="lp-counts mb-3" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
        @foreach ($planes as $p)
        <div class="lp-count" style="padding:1.4rem;{{ (int) $tienda->plan_id === (int) $p->id ? 'border-color:#2fd15a;box-shadow:0 0 0 4px rgba(47,209,90,.15)' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <b style="font-size:1.25rem">{{ $p->nombre }}</b>
                @if ((int) $tienda->plan_id === (int) $p->id)<span class="badge bg-success">Su plan</span>@endif
            </div>
            @unless ($p->es_gratis) @include('plan._promo') @endunless
            <div style="font-size:1.8rem;font-weight:800;letter-spacing:-.03em;margin:.4rem 0">{{ $p->es_gratis ? 'Gratis' : $p->precioTexto($tienda) }}<small style="font-size:.85rem;color:var(--lp-muted)">{{ $p->es_gratis ? '' : ' ' . $tienda->moneda_cobro . ($p->dias ? ' / ' . ($p->dias >= 365 ? 'año' : ($p->dias >= 28 ? 'mes' : $p->dias . ' días')) : '') }}</small></div>
            @if (!$p->es_gratis && $tienda->usa_bolivares)<small class="d-block fw-bold mb-1" style="color:#5b665e">Equivale a {{ \App\Support\Moneda::formato(round($p->precioEn($tienda->moneda_cobro) * $tienda->tasa_bs_vigente, 2), 'VES') }} a la tasa de hoy</small>@endif
            @if ($p->es_gratis)
            <p class="text-muted small mb-2">El primer mes con todo; después, lo básico para vender.</p>
            <p class="small fw-bold mb-3" style="color:#11702f">Hasta {{ \App\Support\Pro::MAX_PRODUCTOS }} productos · un usuario (el dueño)</p>
            @else
            <p class="text-muted small mb-2">{{ $p->descripcion }}</p>
            <p class="small fw-bold mb-3" style="color:#11702f"><i class="fa-solid fa-box me-1"></i>{{ $p->max_productos ? 'Hasta ' . number_format($p->max_productos, 0, ',', '.') . ' productos' . ($p->es_gratis ? '' : ' (ampliable)') : 'Productos ilimitados' }} · <i class="fa-solid fa-users ms-1 me-1"></i>{{ (float) $p->precio <= 0 && !$p->dias ? '1 mes · ' : '' }}{{ $p->max_usuarios ? ($p->max_usuarios > 1 ? 'Dueño + ' . ($p->max_usuarios - 1) . ' vendedores' : 'Solo el dueño') : 'Vendedores ilimitados' }}</p>
            @endif
            @unless ($p->es_gratis)
                @include('plan._promo_fin')
                @can('editar-negocio')
                <form method="post" action="{{ route('plan.pagar', $p) }}">@csrf
                    @include('plan._donacion')
                    @if (\App\Support\OnePay::aplica((float) $p->precioEn($tienda->moneda_cobro), $tienda->moneda_cobro))
                    <button class="btn btn-success w-100 mb-2" name="breb" value="1"><i class="fa-solid fa-bolt me-1"></i>Pagar con Bre-B (desde su banco)</button>
                    @endif
                    <button class="btn {{ $wompi ? 'btn-primary' : 'btn-success' }} w-100">
                        @if ($wompi)<i class="fa-solid fa-credit-card me-1"></i>Pagar en línea @else<i class="fa-brands fa-whatsapp me-1"></i>Pagar con LocalPro @endif
                    </button>
                </form>
                @endcan
            @endunless
        </div>
        @endforeach
    </div>
    @if ($wompi)<p class="text-muted small"><i class="fa-solid fa-lock me-1"></i>Pagos seguros con Wompi (Bancolombia): tarjeta, PSE, Nequi o Bancolombia.</p>@endif

    @if ($pagos->count())
    <div class="lp-box">
        <h3><span>Historial de pagos</span>@can('editar-negocio')<a href="{{ route('plan.pagos') }}#historial" class="btn btn-sm btn-light">Ver todo</a>@endcan</h3>
        <ul class="lp-list">
            @foreach ($pagos as $pg)
            <li><div class="av"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="t"><b>{{ $pg->concepto }} · {{ $pg->monto_texto }}</b><small>{{ $pg->created_at->format('d/m/Y') }} · {{ ucfirst($pg->metodo) }}{{ $pg->periodo_hasta ? ' · hasta ' . $pg->periodo_hasta->format('d/m/Y') : ($pg->es_ampliacion ? ' · pago único' : '') }}</small></div>
                @if ($pg->estado === 'aprobado')<a href="{{ $pg->url_comprobante }}" target="_blank" class="btn btn-sm btn-light me-1" title="Comprobante de pago (soporte para el contador)"><i class="fa-solid fa-file-invoice me-1"></i>Comprobante</a>@endif
                <span class="badge {{ $pg->estado === 'aprobado' ? 'bg-success' : ($pg->estado === 'pendiente' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ ucfirst($pg->estado) }}</span></li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endsection

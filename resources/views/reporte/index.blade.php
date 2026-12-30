@extends('layouts.app')

@section('title', 'Reportes')

@section('content')
@php $max = max(1, collect($barras)->max('total')); $q = request()->only(['periodo', 'desde', 'hasta', 'anio']); $plata = fn ($v) => ($v < 0 ? '−' : '') . dinero(abs($v)); @endphp
<div class="lp-dash" id="rpTodo">
    <div class="lp-hello">
        <div><small>Reportes</small><h1>¿Cómo va su <span>negocio</span>?</h1><span class="text-muted fw-semibold">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</span></div>
        <div class="lp-quick">
            <div class="dropdown">
                <button class="btn btn-dark dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-file-excel me-1"></i>Exportar a Excel</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('reportes.exportar', ['tipo' => 'ventas'] + $q) }}">Ventas del periodo</a></li>
                    <li><a class="dropdown-item" href="{{ route('reportes.exportar', ['tipo' => 'productos'] + $q) }}">Productos vendidos</a></li>
                    <li><a class="dropdown-item" href="{{ route('reportes.exportar', ['tipo' => 'inventario'] + $q) }}">Inventario actual</a></li>
                </ul>
            </div>
        </div>
    </div>

    <form class="lp-box mb-3 d-flex flex-wrap gap-2 align-items-end" method="get">
        @foreach (['hoy' => 'Hoy', 'ayer' => 'Ayer', 'semana' => 'Esta semana', 'mes' => 'Este mes', 'mes_pasado' => 'Mes pasado', 'ano' => 'Año'] as $k => $txt)
            <button name="periodo" value="{{ $k }}" class="btn {{ $periodo === $k ? 'btn-primary' : 'btn-info' }}">{{ $txt }}</button>
        @endforeach
        <div class="d-flex gap-2 align-items-end ms-md-auto flex-wrap">
            <div><label class="form-label mb-1">Desde</label><input type="date" name="desde" class="form-control" value="{{ $desde->format('Y-m-d') }}"></div>
            <div><label class="form-label mb-1">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ $hasta->format('Y-m-d') }}"></div>
            <button name="periodo" value="rango" class="btn btn-dark">Ver</button>
        </div>
    </form>
    @if ($egresos)
    <style>
        .rp-check{display:inline-flex;align-items:center;gap:.6rem;margin-bottom:1rem;padding:.55rem 1.1rem;border:1.5px solid var(--lp-line);border-radius:999px;background:#fff;font-weight:700;cursor:pointer}
        .rp-check input{width:1.25rem;height:1.25rem;margin:0;accent-color:#16b34a;flex:none}
        #rpTodo .rp-sin{display:none}#rpTodo.sin-gastos .rp-sin{display:revert}#rpTodo.sin-gastos .rp-con{display:none!important}
    </style>
    <label class="rp-check"><input type="checkbox" id="rpGastos" checked> Mostrar con gastos</label>
    <script>
        // Con o sin gastos: se queda como lo dejó aunque cambie de día, mes o año
        (function () {
            var todo = document.getElementById('rpTodo'), c = document.getElementById('rpGastos'), K = 'lp_reportes_sin_gastos';
            function poner() { todo.classList.toggle('sin-gastos', !c.checked); }
            try { c.checked = localStorage.getItem(K) !== '1'; } catch (e) {}
            poner();
            c.addEventListener('change', function () { poner(); try { localStorage.setItem(K, c.checked ? '0' : '1'); } catch (e) {} });
        })();
    </script>
    @endif

    <div class="lp-kpis rp-kpis">
        <div class="lp-kpi hero"><div class="ic"><i class="fa-solid fa-sack-dollar"></i></div><div class="lbl">Ventas netas</div><div class="val">@pesos($resumen['neto'])</div><div class="sub">{{ $resumen['num'] }} ventas · promedio @pesos($resumen['promedio'])</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-chart-line"></i></div>@if ($egresos)<div class="rp-con"><div class="lbl">Ganancia real</div><div class="val" style="color:{{ $resumen['queda'] < 0 ? '#d92d20' : '#16b34a' }}">{{ $plata($resumen['queda']) }}</div><div class="sub">Ya restados {{ dinero($egresos['restan']) }} de gastos</div></div> @endif
            <div class="{{ $egresos ? 'rp-sin' : '' }}"><div class="lbl">Ganancia</div><div class="val" style="color:{{ $resumen['ganancia'] < 0 ? '#d92d20' : '#16b34a' }}">{{ $plata($resumen['ganancia']) }}</div><div class="sub">Sin restar gastos · margen {{ number_format($resumen['margen'], 1, ',', '.') }}%</div></div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-tags"></i></div><div class="lbl">Descuentos</div><div class="val">@pesos($resumen['descuentos'])</div><div class="sub">Costo de lo vendido @pesos($resumen['costo'])</div></div>
        <div class="lp-kpi"><div class="ic"><i class="fa-solid fa-rotate-left"></i></div><div class="lbl">Devoluciones</div><div class="val">@pesos($resumen['devuelto'])</div><div class="sub">Hora pico: {{ $horaPico !== null ? \Carbon\Carbon::createFromTime($horaPico)->format('g a') : '—' }}</div></div>
    </div>
    @if ($resumen['costo'] == 0 && $resumen['num'] > 0)
        <div class="alert border-0 mb-3" style="background:#fff5d6;color:#8a6400"><i class="fa-solid fa-lightbulb me-1"></i> Para ver la ganancia real, ponga el <b>precio de costo</b> en sus productos o registre sus <b>entradas de mercancía</b>.</div>
    @endif

    <style>
        .rp-kpis .val{font-size:clamp(1.15rem,1.75vw,1.6rem);white-space:nowrap}
        .rp-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;padding-bottom:.35rem}
        .rp-meses{display:flex;gap:8px;height:{{ $egresos ? 315 : 270 }}px;min-width:{{ count($barras) * 88 }}px}
        .sin-gastos .rp-meses{height:295px}
        .rp-mes{flex:1 1 0;min-width:0;max-width:170px;display:flex;flex-direction:column;align-items:center;gap:.35rem}
        .rp-col{flex:1 1 0;min-height:0;width:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:.25rem}
        .rp-col b{flex:none;font-size:.74rem;line-height:1.1rem;white-space:nowrap}
        .rp-col i{flex:none;display:block;width:100%;min-height:3px;border-radius:12px 12px 4px 4px;background:#bfe3c8}
        .rp-mes.actual .rp-col i{background:var(--lp-grad)}
        .rp-mes>span{font-size:.8rem;font-weight:700;line-height:1.1rem}
        .rp-mes small{font-size:.7rem;color:var(--lp-muted);line-height:1rem;white-space:nowrap}
        .rp-mes small.sale{color:#d92d20;font-weight:700}.rp-mes small.queda{color:#0f8f3a;font-weight:700}
    </style>
    <div class="lp-box mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h3 class="mb-0">{{ $porMes ? 'Ventas por mes' : 'Ventas por día' }}</h3>
            @if ($periodo === 'ano')
            <div class="d-flex align-items-center gap-2">
                <a class="btn btn-sm btn-info" href="{{ route('reportes.index', ['periodo' => 'ano', 'anio' => $desde->year - 1]) }}" aria-label="Ver {{ $desde->year - 1 }}"><i class="fa-solid fa-chevron-left"></i></a>
                <b>{{ $desde->year }}</b>
                @if ($desde->year < now()->year)
                <a class="btn btn-sm btn-info" href="{{ route('reportes.index', ['periodo' => 'ano', 'anio' => $desde->year + 1]) }}" aria-label="Ver {{ $desde->year + 1 }}"><i class="fa-solid fa-chevron-right"></i></a>
                @endif
            </div>
            @endif
        </div>
        @if ($egresos)
        <small class="text-muted d-block mb-2">Debajo de cada {{ $porMes ? 'mes' : 'día' }}: <span class="rp-con"><b style="color:#d92d20">gastos</b> y <b style="color:#0f8f3a">lo que le quedó</b> después del costo y los gastos.</span><span class="rp-sin"><b style="color:#0f8f3a">la ganancia</b> después del costo, sin restar los gastos.</span></small>
        @endif
        <div class="rp-scroll" id="rpMeses">
            <div class="rp-meses">
                @foreach ($barras as $m)
                <div class="rp-mes {{ $m['actual'] ? 'actual' : '' }}">
                    <div class="rp-col">
                        @if (!$m['futuro'])
                        <b>{{ dinero($m['total']) }}</b>
                        <i style="height:calc((100% - 1.35rem) * {{ round(max(0, $m['total']) / $max, 4) }})"></i>
                        @endif
                    </div>
                    <span>{{ $m['label'] }}</span>
                    <small>{{ $m['futuro'] ? '—' : $m['n'] . ($m['n'] === 1 ? ' venta' : ' ventas') }}</small>
                    @if ($egresos)
                    <small class="sale rp-con">{{ $m['futuro'] ? '' : $plata(-$m['egresos']) }}&nbsp;</small>
                    <small class="rp-con {{ $m['queda'] < 0 ? 'sale' : 'queda' }}">{{ $m['futuro'] ? '' : $plata($m['queda']) }}&nbsp;</small>
                    <small class="rp-sin {{ $m['ganancia'] < 0 ? 'sale' : 'queda' }}">{{ $m['futuro'] ? '' : $plata($m['ganancia']) }}&nbsp;</small>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <script>
        // Cuando no caben todas las barras, arranca mostrando el día o mes actual (o el último)
        (function () {
            var caja = document.getElementById('rpMeses'), mes = caja.querySelector('.actual') || caja.querySelector('.rp-mes:last-child');
            if (mes) caja.scrollLeft = mes.getBoundingClientRect().right - caja.getBoundingClientRect().right;
        })();
    </script>

    @if ($egresos)
    <div class="lp-box mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h3 class="mb-0">¿Cuánto le quedó?</h3>
            <a class="btn btn-sm btn-info" href="{{ route('egresos.index', ['desde' => $desde->format('Y-m-d'), 'hasta' => $hasta->format('Y-m-d')]) }}">Ver gastos</a>
        </div>
        <style>.rp-cuenta .t b{white-space:normal}</style>
        <ul class="lp-list rp-cuenta">
            <li><div class="av"><i class="fa-solid fa-sack-dollar"></i></div><div class="t"><b>Ventas netas</b><small>Ya sin devoluciones</small></div><span class="m">{{ $plata($resumen['neto']) }}</span></li>
            <li><div class="av"><i class="fa-solid fa-tags"></i></div><div class="t"><b>Costo de lo vendido</b><small>Lo que le costó esa mercancía</small></div><span class="m" style="color:#d92d20">{{ $plata($resumen['ganancia'] - $resumen['neto']) }}</span></li>
            @forelse ($egresos['tipos'] as $e)
            <li class="rp-con"><div class="av"><i class="fa-solid {{ $e['icono'] }}"></i></div><div class="t"><b>{{ $e['nombre'] }}</b><small>{{ $e['n'] }} {{ $e['n'] === 1 ? 'egreso' : 'egresos' }}</small></div><span class="m" style="color:#d92d20">{{ $plata(-$e['total']) }}</span></li>
            @empty
            <li class="rp-con"><div class="av"><i class="fa-solid fa-receipt"></i></div><div class="t"><b>Egresos</b><small>No hay egresos anotados en este periodo</small></div><span class="m">{{ dinero(0) }}</span></li>
            @endforelse
            <li class="rp-con"><div class="av"><i class="fa-solid fa-chart-line"></i></div><div class="t"><b>{{ $resumen['queda'] < 0 ? 'Perdió' : 'Le quedó' }}</b></div><span class="m" style="font-size:1.15rem;color:{{ $resumen['queda'] < 0 ? '#d92d20' : '#16b34a' }}">{{ $plata($resumen['queda']) }}</span></li>
            <li class="rp-sin"><div class="av"><i class="fa-solid fa-chart-line"></i></div><div class="t"><b>{{ $resumen['ganancia'] < 0 ? 'Perdió' : 'Ganancia sin restar gastos' }}</b></div><span class="m" style="font-size:1.15rem;color:{{ $resumen['ganancia'] < 0 ? '#d92d20' : '#16b34a' }}">{{ $plata($resumen['ganancia']) }}</span></li>
        </ul>
        @if ($egresos['mercancia'] > 0)
        <small class="text-muted rp-con">Además anotó {{ dinero($egresos['mercancia']) }} en compra de mercancía. No se resta aquí porque la mercancía se descuenta cuando se vende, con el precio de costo de cada producto.</small>
        @endif
    </div>
    @endif

    <div class="lp-grid">
        <div class="lp-box">
            <h3>Lo más vendido</h3>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Producto</th><th class="text-end">Unid.</th><th class="text-end">Vendido</th><th class="text-end">Ganancia</th></tr></thead>
                    <tbody>
                    @forelse ($top as $p)
                    <tr><td><b>{{ $p->descripcion }}</b> <small class="text-muted">{{ trim(($p->talla ?? '') . ' ' . ($p->color ?? '')) }}</small></td><td class="text-end">{{ $p->unidades }}</td><td class="text-end">@pesos($p->monto)</td><td class="text-end" style="color:#16b34a">@pesos($p->monto - $p->costo)</td></tr>
                    @empty
                    <tr><td colspan="4" class="lp-empty">Sin ventas en este periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="lp-box mb-3">
                <h3>Por vendedor</h3>
                <ul class="lp-list">
                    @forelse ($porVendedor as $v)
                    <li><div class="av"><i class="fa-solid fa-user"></i></div><div class="t"><b>{{ $v->name }}</b><small>{{ $v->n }} ventas</small></div><span class="m">@pesos($v->t)</span></li>
                    @empty
                    <li class="lp-empty">Sin ventas.</li>
                    @endforelse
                </ul>
            </div>
            <div class="lp-box">
                <h3>Por método de pago</h3>
                <ul class="lp-list">
                    @forelse ($porMetodo as $m)
                    <li><div class="av"><i class="fa-solid fa-wallet"></i></div><div class="t"><b>{{ $m->nombre }}</b></div><span class="m">@pesos($m->t)</span></li>
                    @empty
                    <li class="lp-empty">Sin pagos.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

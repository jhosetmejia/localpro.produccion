@extends('layouts.app')

@section('title', 'Cerrar caja')

@section('content')
<div class="lp-dash" style="max-width:720px;margin:0 auto">
    @include('layouts.partials.lp-flash')
    <div class="lp-hello"><div><small>Caja abierta desde {{ $caja->abierta_en->format('d/m/Y h:i a') }}</small><h1>Cerrar <span>caja</span></h1></div></div>

    @if ($ajena)
    <div class="mb-3 p-3 fw-bold" style="background:#fff5d6;color:#8a6400;border-radius:16px"><i class="fa-solid fa-user-lock me-1"></i>Va a cerrar la caja de {{ $caja->user->name ?? 'otro vendedor' }}. Queda anotado que la cerró usted.</div>
    @endif
    @if ($ciego)
    <div class="mb-3 p-3 d-flex gap-3 align-items-center" style="background:#f3faf5;border:1.5px solid #cfeedd;color:#11702f;border-radius:16px"><i class="fa-solid fa-coins" style="font-size:1.5rem"></i><span><b>Cuente toda la plata del cajón</b>, incluida la base con la que abrió. Al cerrar, el sistema le dice si cuadró.</span></div>
    @else

    <div class="lp-box mb-3">
        <h3>Lo que vendió en este turno</h3>
        <ul class="lp-list">
            <li><div class="av"><i class="fa-solid fa-piggy-bank"></i></div><div class="t"><b>Base inicial</b><small>Efectivo con el que abrió</small></div><span class="m">@pesos($caja->monto_inicial)</span></li>
            @forelse ($totales as $t)
            <li><div class="av"><i class="fa-solid {{ $t->es_efectivo ? 'fa-money-bill-wave' : 'fa-mobile-screen-button' }}"></i></div><div class="t"><b>{{ $t->nombre }}</b><small>{{ $t->ventas }} venta(s)</small></div><span class="m">@pesos($t->total){!! ($t->moneda ?? null) === 'VES' && $t->total_bs > 0 ? '<small class="d-block text-muted">' . e(\App\Support\Moneda::formato($t->total_bs, 'VES')) . '</small>' : '' !!}</span></li>
            @empty
            <li class="lp-empty">No hubo ventas en este turno.</li>
            @endforelse
            @foreach ($reembolsos as $r)
            <li><div class="av" style="color:#b0206a"><i class="fa-solid fa-rotate-left"></i></div><div class="t"><b>Devoluciones en {{ $r->nombre }}</b><small>{{ $r->n }} devolución(es)</small></div><span class="m" style="color:#b0206a">-@pesos($r->total)</span></li>
            @endforeach
            @php $egCaja = $caja->totalEgresos(); @endphp
            @if ($egCaja > 0)
            <li><div class="av" style="color:#b0206a"><i class="fa-solid fa-arrow-trend-down"></i></div><div class="t"><b>Egresos pagados con la caja</b><small>{{ $caja->egresos()->count() }} egreso(s) · <a href="{{ route('egresos.index') }}">ver</a></small></div><span class="m" style="color:#b0206a">-@pesos($egCaja)</span></li>
            @endif
            @if (($rtCaja = $caja->totalRetiros()) > 0)
            <li><div class="av" style="color:#0f4c81"><i class="fa-solid fa-hand-holding-dollar"></i></div><div class="t"><b>Retiros de efectivo</b><small>Plata sacada a mitad de turno</small></div><span class="m" style="color:#b0206a">-@pesos($rtCaja)</span></li>
            @endif
        </ul>
        <div class="d-flex justify-content-between align-items-center mt-3 p-3" style="background:var(--lp-black);color:#fff;border-radius:16px">
            <span class="fw-bold">{{ $bs ? 'Efectivo en dólares que debe haber' : 'Efectivo que debe haber en caja' }}</span>
            <span class="fs-4 fw-bold" style="color:var(--lp-lime)">@pesos($esperado)</span>
        </div>
        @if ($bs)
        <div class="d-flex justify-content-between align-items-center mt-2 p-3" style="background:#0f3d22;color:#fff;border-radius:16px">
            <span class="fw-bold">Efectivo en bolívares que debe haber</span>
            <span class="fs-4 fw-bold" style="color:var(--lp-lime)">{{ \App\Support\Moneda::formato($bs['esperado'], 'VES') }}</span>
        </div>
        @endif
    </div>

    @include('caja._movimientos')
    @endif

    <form method="post" action="{{ $ajena ? route('cajas.guardarCierreOtra', $caja) : route('cajas.guardarCierre') }}" class="lp-box" data-confirm="¿Cerrar la caja?" data-confirm-texto="{{ $ciego ? 'Revise bien el conteo: después de cerrar solo lo puede corregir el dueño.' : 'Después no se puede vender hasta abrir una caja nueva.' }}" data-confirm-ok="Sí, cerrar caja">
        @csrf
        <h3>Cuente el efectivo</h3>
        @php $mon = moneda(); $billetes = ['COP' => [100000, 50000, 20000, 10000, 5000, 2000, 1000], 'USD' => [100, 50, 20, 10, 5, 1]][$mon['moneda']] ?? []; @endphp
        @if ($billetes)
        <details class="mb-3 p-3" style="background:#f7faf8;border:1.5px solid #e3ebe6;border-radius:16px" id="porBilletes" {{ $ciego ? 'open' : '' }}>
            <summary class="fw-bold" style="cursor:pointer"><i class="fa-solid fa-money-bills me-1"></i>Contar por billetes</summary>
            <div class="row g-2 mt-1">
                @foreach ($billetes as $b)
                <div class="col-6 d-flex align-items-center gap-2"><span class="small fw-bold text-end" style="width:74px">@pesos($b)</span><span class="text-muted">×</span><input type="number" inputmode="numeric" min="0" step="1" data-billete="{{ $b }}" class="form-control" aria-label="Cuántos billetes de {{ dinero($b) }}" placeholder="0"></div>
                @endforeach
                <div class="col-12"><label class="form-label small mb-1" for="monedas">Monedas (total)</label><input data-dinero type="number" id="monedas" min="0" step="{{ paso_dinero() }}" class="form-control"></div>
            </div>
            <small class="text-muted d-block mt-2">El total pasa solo a "Efectivo contado".</small>
        </details>
        @endif
        <label class="form-label">Efectivo contado</label>
        <div class="input-group mb-2">
            <span class="input-group-text fw-bold" style="border-radius:12px 0 0 12px">{{ moneda()['simbolo'] }}</span>
            <input data-dinero type="number" id="contado" name="efectivo_contado" min="0" step="{{ paso_dinero() }}" class="form-control form-control-lg fw-bold" value="{{ old('efectivo_contado') }}" required>
        </div>
        <div id="dif" class="fw-bold mb-3"></div>
        @if ($bs)
        <label class="form-label">Bolívares en efectivo contados</label>
        <div class="input-group mb-2">
            <span class="input-group-text fw-bold" style="border-radius:12px 0 0 12px">Bs</span>
            <input data-dinero type="number" id="contadoBs" name="efectivo_bs_contado" min="0" step="0.01" class="form-control form-control-lg fw-bold" value="{{ old('efectivo_bs_contado') }}" required>
        </div>
        <div id="difBs" class="fw-bold mb-3"></div>
        @endif
        <label class="form-label">¿Cuánto deja en el cajón para el próximo turno?{!! $encargado ? ' <span class="text-muted fw-normal">(opcional)</span>' : '' !!}</label>
        <div class="input-group mb-2">
            <span class="input-group-text fw-bold" style="border-radius:12px 0 0 12px">{{ moneda()['simbolo'] }}</span>
            <input data-dinero type="number" id="deja" name="deja_en_caja" min="0" step="{{ paso_dinero() }}" class="form-control fw-bold" value="{{ old('deja_en_caja') }}" @required(!$encargado)>
        </div>
        <div class="d-flex gap-2 mb-3">
            <button type="button" class="btn btn-sm btn-info" id="dejaTodo">Todo lo contado</button>
            <button type="button" class="btn btn-sm btn-info" id="dejaNada">Nada</button>
        </div>
        <label class="form-label">¿A quién le entrega el resto? <span class="text-muted fw-normal">(opcional)</span></label>
        <input name="entrega_a" class="form-control mb-3" maxlength="80" value="{{ old('entrega_a') }}">
        <label class="form-label">Nota de cierre (opcional)</label>
        <input name="nota_cierre" class="form-control mb-4" maxlength="255" value="{{ old('nota_cierre') }}" placeholder="Ej: Hoy no hubo novedades">
        <button class="btn btn-dark btn-lg w-100"><i class="fa-solid fa-lock me-1"></i>Cerrar caja e imprimir cuadre</button>
    </form>
</div>
@endsection

@push('js')
<script>
(function () {
    var inp = document.getElementById('contado'), deja = document.getElementById('deja'), monedas = document.getElementById('monedas');
    var billetes = document.querySelectorAll('[data-billete]');
    function poner(el, v) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); }
    function sumar() {
        var t = parseFloat(monedas.value) || 0;
        billetes.forEach(function (b) { t += (parseInt(b.value, 10) || 0) * parseFloat(b.dataset.billete); });
        poner(inp, Math.round(t * 100) / 100);
    }
    billetes.forEach(function (b) { b.addEventListener('input', sumar); });
    if (monedas) monedas.addEventListener('input', sumar);
    document.getElementById('dejaTodo').addEventListener('click', function () { poner(deja, inp.value || 0); });
    document.getElementById('dejaNada').addEventListener('click', function () { poner(deja, 0); });
})();
@unless ($ciego)
(function () {
    var esperado = {{ (float) $esperado }}, inp = document.getElementById('contado'), out = document.getElementById('dif');
    var M = @json(moneda());
    var fmt = function (n) {
        var t = Math.abs(n).toFixed(M.decimales).split('.');
        t[0] = t[0].replace(/\B(?=(\d{3})+(?!\d))/g, M.miles);
        return M.simbolo + t.join(M.decimal);
    };
    inp.addEventListener('input', function () {
        if (inp.value === '') { out.textContent = ''; return; }
        var d = parseFloat(inp.value) - esperado;
        out.style.color = Math.abs(d) < (M.decimales ? 0.005 : 1) ? '#11702f' : (d < 0 ? '#b0206a' : '#8a6400');
        out.textContent = Math.abs(d) < (M.decimales ? 0.005 : 1) ? '✔ La caja cuadra exacto' : (d < 0 ? 'Faltan ' + fmt(d) : 'Sobran ' + fmt(d));
    });
    @if ($bs)
    var esperadoBs = {{ (float) $bs['esperado'] }}, ib = document.getElementById('contadoBs'), ob = document.getElementById('difBs');
    var fmtBs = {!! \App\Support\Moneda::js('VES') !!};
    ib.addEventListener('input', function () {
        if (ib.value === '') { ob.textContent = ''; return; }
        var d = parseFloat(ib.value) - esperadoBs;
        ob.style.color = Math.abs(d) < 0.005 ? '#11702f' : (d < 0 ? '#b0206a' : '#8a6400');
        ob.textContent = Math.abs(d) < 0.005 ? '✔ Los bolívares cuadran exacto' : (d < 0 ? 'Faltan ' + fmtBs(-d) : 'Sobran ' + fmtBs(d));
    });
    @endif
})();
@endunless
</script>
@endpush

<!DOCTYPE html>
<html lang="es">
<head>
    @include('curso._head')
    <title>Pagar con Bre-B · {{ $tienda->nombre }} · LocalPro</title>
    <style>
        .qr{display:block;width:100%;max-width:260px;margin:6px auto 10px;border-radius:18px;border:1.5px solid var(--line);background:#fff}
        .llave{display:flex;align-items:center;gap:10px;background:#f4f8f5;border:1.5px dashed #16b34a;border-radius:16px;padding:12px 14px;margin:10px 0}
        .llave b{flex:1;min-width:0;font-size:1.25rem;word-break:break-all}
        .llave button{margin:0;border:0;border-radius:999px;padding:.55rem .9rem;font-weight:800;background:#0b0d0c;color:#fff;font-family:inherit;cursor:pointer;flex:none}
        ol.pasos{padding-left:1.2rem;margin:.4rem 0 .8rem}
        ol.pasos li{margin:.3rem 0}
        .esperando{display:flex;align-items:center;gap:10px;justify-content:center;color:var(--mut);font-weight:700;margin-top:6px}
        .punto{width:10px;height:10px;border-radius:50%;background:#16b34a;animation:lat 1.2s infinite}
        @keyframes lat{0%,100%{opacity:.25}50%{opacity:1}}
    </style>
</head>
<body>
<div class="w">
    <div class="top"><span class="brand"><b>L</b>LocalPro · Pagos</span></div>
    @if ($prueba)<div class="msg mal">⚠️ Modo de PRUEBA de OnePay: no se mueve plata real.</div>@endif
    <div class="hero">
        <small>{{ $tienda->nombre }}</small>
        <h1>{{ \App\Support\Moneda::formato(\App\Support\Wompi::pesos($pago), 'COP', true) }}</h1>
        <p>Plan {{ $pago->plan->nombre ?? '' }} · Ref. {{ $pago->referencia }}</p>
    </div>
    <div class="card">
        <b style="font-size:1.15rem">Pague con Bre-B desde su banco</b>
        <ol class="pasos">
            <li>Abra la app de su banco o billetera (Nequi, Bancolombia, Daviplata, Nu…) y entre a <b>Bre-B</b>.</li>
            <li><b>Escanee este código</b>@if ($alias) o pague a la llave de abajo @endif. El valor ya va incluido.</li>
            <li>Confirme. Su plan se activa solo en segundos; no cierre esta página.</li>
        </ol>
        @if ($qr)<img class="qr" src="{{ $qr }}" alt="Código QR Bre-B para pagar">@endif
        @if ($alias)
            <div class="llave"><b>{{ $alias }}</b><button type="button" data-copiar="{{ $alias }}">Copiar llave</button></div>
            <p style="color:var(--mut);font-size:.88rem;margin:0">Si paga con la llave, envíe exactamente {{ \App\Support\Moneda::formato(\App\Support\Wompi::pesos($pago), 'COP', true) }}.</p>
        @endif
        @if ($vence)<p style="color:var(--mut);font-size:.85rem;margin:.6rem 0 0">El código vence {{ \Illuminate\Support\Carbon::parse($vence)->timezone('America/Bogota')->locale('es')->diffForHumans() }}.</p>@endif
        <div class="esperando" id="esp"><span class="punto"></span> Esperando el pago…</div>
    </div>
    <a class="btn btn-l btn-block" href="{{ $tienda->url_pago }}">Pagar de otra forma</a>
    <div class="pie"><i class="fa-solid fa-lock"></i> Pago procesado por OnePay · LocalProo</div>
</div>
<script>
document.querySelectorAll('[data-copiar]').forEach(function (b) {
    b.addEventListener('click', function () {
        var t = b.getAttribute('data-copiar'), txt = b.textContent;
        var listo = function () { b.textContent = '¡Copiada!'; setTimeout(function () { b.textContent = txt; }, 1600); };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(listo, function () { viejo(t); listo(); }); } else { viejo(t); listo(); }
    });
});
function viejo(t) { var a = document.createElement('textarea'); a.value = t; a.setAttribute('readonly', ''); a.style.position = 'fixed'; a.style.opacity = '0'; document.body.appendChild(a); a.select(); a.setSelectionRange(0, 99999); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(a); }
(function revisar() {
    fetch({{ \Illuminate\Support\Js::from($estadoUrl) }}, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
            if (d && d.ir) { document.getElementById('esp').textContent = d.estado === 'aprobado' ? '✅ ¡Pago recibido!' : 'El código venció.'; location.href = d.ir; return; }
            setTimeout(revisar, 4000);
        })
        .catch(function () { setTimeout(revisar, 6000); });
})();
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    @include('curso._head')
    <title>Pagar · {{ $sistema }} · LocalPro</title>
    <style>
        .llave{display:flex;align-items:center;gap:10px;background:#f4f8f5;border:1.5px dashed #16b34a;border-radius:16px;padding:12px 14px;margin:10px 0}
        .llave b{flex:1;min-width:0;font-size:1.25rem;letter-spacing:.02em;word-break:break-all}
        .llave button{margin:0;border:0;border-radius:999px;padding:.55rem .9rem;font-weight:800;background:#0b0d0c;color:#fff;font-family:inherit;cursor:pointer;flex:none}
        .ops{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 2px}
        .chip{display:inline-block;background:#e8f8ec;color:#11702f;font-weight:800;border-radius:999px;padding:.2rem .7rem;font-size:.78rem}
        ol.pasos{padding-left:1.2rem;margin:.6rem 0}
        ol.pasos li{margin:.35rem 0}
        .archivo{display:block;border:1.5px dashed var(--line);border-radius:16px;padding:16px;text-align:center;font-weight:700;cursor:pointer;margin:10px 0;background:#fff}
        .archivo input{display:block;margin:10px auto 0;max-width:100%}
        .qr{display:block;max-width:220px;width:100%;margin:10px auto;border-radius:16px;border:1.5px solid var(--line)}
        .o{text-align:center;color:var(--mut);font-weight:700;margin:14px 0}
    </style>
</head>
<body>
<div class="w">
    <div class="top"><span class="brand"><b>L</b>LocalPro · Pagos</span></div>

    <div class="hero">
        <small>{{ $sistema }}</small>
        <h1>{{ \App\Support\Moneda::formato($p->monto, 'COP', true) }}</h1>
        <p>{{ $p->concepto }}<br><span style="font-size:.85rem">Ref. {{ $p->referencia }}</span></p>
    </div>

    @if ($errors->any())<div class="msg mal">{{ $errors->first() }}</div>@endif

    @if (session('enviado') || $p->breb_at)
        <div class="card">
            <div class="msg ok" style="margin:0 0 10px">✅ Recibimos su comprobante.</div>
            <p style="margin:0">Estamos revisando que el pago haya llegado. Apenas se confirme, se activa solo en {{ $sistema }} (normalmente en pocos minutos). No tiene que hacer nada más.</p>
            <a class="btn btn-k btn-block" style="margin-top:14px" href="{{ $volver }}">Volver a {{ $sistema }}</a>
        </div>
    @else
        @if ($breb)
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                <b style="font-size:1.15rem">Pagar con Bre-B</b><span class="chip">Inmediato · desde cualquier banco</span>
            </div>
            <ol class="pasos">
                <li>Abra la app de su banco o billetera (Nequi, Bancolombia, Daviplata, Nu…) y entre a <b>Bre-B</b> o <b>Transferir con llave</b>.</li>
                <li>Pague <b>exactamente {{ \App\Support\Moneda::formato($p->monto, 'COP', true) }}</b> a esta llave:</li>
            </ol>
            <div class="llave"><b id="llave">{{ $llave }}</b><button type="button" data-copiar="{{ $llave }}">Copiar</button></div>
            @if ($titular || $banco)<p style="color:var(--mut);font-size:.9rem;margin:0">A nombre de <b>{{ $titular ?: 'LocalPro' }}</b>@if ($banco) · {{ $banco }}@endif. Revise que el nombre coincida antes de enviar.</p>@endif
            <div class="ops"><button type="button" class="btn btn-l" style="margin:0;padding:.5rem .9rem;font-size:.9rem" data-copiar="{{ (int) $p->monto }}">Copiar valor</button></div>
            @if ($qr)
                <p class="o">o escanee el QR desde la app de su banco</p>
                <img class="qr" src="{{ $qr }}" alt="Código QR Bre-B" loading="lazy">
            @endif
            <form method="post" action="{{ url(\Illuminate\Support\Facades\URL::signedRoute('pagoDirecto.comprobante', ['ref' => $p->referencia], now()->addDays(3), false)) }}" enctype="multipart/form-data" style="margin:0" id="fComp">
                @csrf
                <label class="archivo">3. Suba la captura del pago
                    <input type="file" name="comprobante" accept="image/*,application/pdf" required>
                </label>
                <button class="btn btn-g btn-block" style="margin:0" id="bComp">Ya pagué, enviar comprobante</button>
            </form>
        </div>
        @endif

        @if ($wompi)
            @if ($breb)<p class="o">o si prefiere</p>@endif
            <div class="card">
                <b>Tarjeta, PSE, Nequi o botón Bancolombia</b>
                <p style="color:var(--mut);margin:.3rem 0 12px">Pago en línea con Wompi; se activa al instante.</p>
                <a class="btn {{ $breb ? 'btn-l' : 'btn-g' }} btn-block" href="{{ url(\Illuminate\Support\Facades\URL::signedRoute('pagoDirecto.wompi', ['ref' => $p->referencia], now()->addDays(3), false)) }}"><i class="fa-solid fa-credit-card"></i> Pagar en línea</a>
            </div>
        @endif
        <a class="btn btn-l btn-block" href="{{ $volver }}">Volver sin pagar</a>
    @endif

    <div class="pie"><i class="fa-solid fa-lock"></i> Pago procesado por LocalProo para {{ $sistema }}</div>
</div>
<script>
document.querySelectorAll('[data-copiar]').forEach(function (b) {
    b.addEventListener('click', function () {
        var t = b.getAttribute('data-copiar'), txt = b.textContent;
        var listo = function () { b.textContent = '¡Copiado!'; setTimeout(function () { b.textContent = txt; }, 1600); };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(listo, function () { viejo(t); listo(); }); }
        else { viejo(t); listo(); }
    });
});
function viejo(t) { var a = document.createElement('textarea'); a.value = t; a.setAttribute('readonly', ''); a.style.position = 'fixed'; a.style.opacity = '0'; document.body.appendChild(a); a.select(); a.setSelectionRange(0, 99999); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(a); }
var f = document.getElementById('fComp');
if (f) f.addEventListener('submit', function () { var b = document.getElementById('bComp'); b.disabled = true; b.textContent = 'Enviando…'; });
</script>
</body>
</html>

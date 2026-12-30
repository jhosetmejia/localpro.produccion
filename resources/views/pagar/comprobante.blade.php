<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Comprobante de pago {{ $pago->referencia }} · LocalProo</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:#f4f8f5;color:#151a17;line-height:1.5}
        .w{max-width:780px;margin:0 auto;padding:16px}
        .hoja{background:#fff;border:1.5px solid #e3efe5;border-radius:20px;padding:28px}
        .cab{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:2px solid #0b0d0c;padding-bottom:16px;margin-bottom:18px;flex-wrap:wrap}
        .marca{display:flex;align-items:center;gap:10px;font-weight:800;font-size:1.25rem}
        .marca b{width:38px;height:38px;border-radius:11px;background:#0b0d0c;color:#a6f34a;display:grid;place-items:center}
        .emisor{font-size:.85rem;color:#5b665e;margin-top:6px}
        .num{text-align:right}
        .num h1{font-size:1.05rem;margin:0;text-transform:uppercase;letter-spacing:.04em}
        .num div{font-size:.88rem;color:#5b665e}
        .num .ref{font-weight:800;color:#151a17;font-size:1rem}
        h2{font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;color:#5b665e;margin:0 0 6px}
        .bloque{margin-bottom:18px}
        .datos{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:4px 18px;font-size:.93rem}
        .datos span{color:#5b665e}
        table{width:100%;border-collapse:collapse;font-size:.93rem}
        th{background:#0b0d0c;color:#fff;text-align:left;padding:9px 10px;font-size:.8rem;text-transform:uppercase;letter-spacing:.04em}
        td{padding:11px 10px;border-bottom:1px solid #e3efe5;vertical-align:top}
        .r{text-align:right;white-space:nowrap}
        .total td{font-weight:800;font-size:1.05rem;border-bottom:0;border-top:2px solid #0b0d0c}
        .vig{background:#e8f8ec;border:1.5px solid #bfe8c9;border-radius:14px;padding:14px 16px;margin:18px 0;font-size:.98rem}
        .vig b{color:#0b5d25}
        .nota{font-size:.78rem;color:#6b7570;margin-top:18px;border-top:1px dashed #e3efe5;padding-top:12px}
        .acc{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0}
        .btn{display:inline-flex;align-items:center;gap:.4rem;border:0;border-radius:999px;padding:.75rem 1.2rem;font-weight:800;text-decoration:none;cursor:pointer;font-size:.95rem;font-family:inherit}
        .btn-k{background:#0b0d0c;color:#fff}.btn-w{background:#25d366;color:#fff}
        @media print{
            body{background:#fff}
            .w{padding:0;max-width:none}
            .hoja{border:0;border-radius:0;padding:0}
            .acc{display:none}
            th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .vig,.marca b{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        }
    </style>
</head>
<body>
@php
    $moneda = $pago->moneda ?: 'COP';
    $fmt = fn ($v, $m = null) => \App\Support\Moneda::formato($v, $m ?? $moneda, true);
    $abono = (float) ($pago->abono_saldo ?? 0);
    $donacion = (float) ($pago->donacion ?? 0);
    $bruto = (float) $pago->monto + $abono;
    $desde = $pago->periodo_desde;
    $hasta = $pago->periodo_hasta;
    $fechaLarga = fn ($d) => $d ? $d->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : '';
    $planNombre = $pago->concepto;
    $metodos = ['wompi' => 'Pago en línea (Wompi: tarjeta, PSE, Nequi o Bancolombia)', 'saldo' => 'Saldo a favor por referidos', 'efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'nequi' => 'Nequi'];
@endphp
<div class="w">
    <div class="acc">
        <button type="button" class="btn btn-k" onclick="window.print()">🖨️ Imprimir o guardar en PDF</button>
        <a class="btn btn-w" target="_blank" href="https://wa.me/?text={{ rawurlencode('Comprobante de pago LocalProo de ' . $tienda->nombre . ' (' . $planNombre . ', ' . $pago->duracion_texto . ($desde && $hasta ? ', del ' . $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y') : '') . '): ' . $pago->url_comprobante) }}">Enviar por WhatsApp</a>
    </div>

    <div class="hoja">
        <div class="cab">
            <div>
                <div class="marca"><b>L</b>LocalProo</div>
                <div class="emisor">
                    {{ $responsable ?: 'LocalProo' }}@if ($nit) · NIT {{ $nit }}@endif<br>
                    Pasto, Nariño, Colombia · {{ $correo }}@if ($soporte) · WhatsApp +{{ $soporte }}@endif<br>
                    localproo.com
                </div>
            </div>
            <div class="num">
                <h1>Comprobante de pago</h1>
                <div class="ref">N.º CP-{{ str_pad($pago->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div>Ref. {{ $pago->referencia }}</div>
                <div>Fecha de pago: {{ ($pago->updated_at ?? $pago->created_at)->format('d/m/Y') }}</div>
                <div>Estado: <b style="color:#11702f">Pagado</b></div>
            </div>
        </div>

        <div class="bloque">
            <h2>Cliente</h2>
            <div class="datos">
                <div><span>Negocio:</span> <b>{{ $tienda->razon_social ?: $tienda->nombre }}</b></div>
                @if ($tienda->razon_social && $tienda->razon_social !== $tienda->nombre)<div><span>Nombre comercial:</span> {{ $tienda->nombre }}</div>@endif
                @if ($tienda->nit)<div><span>NIT / C.C.:</span> {{ $tienda->nit }}{{ $tienda->dv !== null && $tienda->dv !== '' ? '-' . $tienda->dv : '' }}</div>@endif
                @if ($tienda->direccion || $tienda->ciudad)<div><span>Dirección:</span> {{ trim($tienda->direccion . ($tienda->direccion && $tienda->ciudad ? ', ' : '') . $tienda->ciudad) }}</div>@endif
                @if ($tienda->telefono)<div><span>Teléfono:</span> {{ $tienda->telefono }}</div>@endif
                @if ($tienda->email_facturacion ?: $tienda->email)<div><span>Correo:</span> {{ $tienda->email_facturacion ?: $tienda->email }}</div>@endif
            </div>
        </div>

        <table>
            <thead><tr><th>Descripción</th><th class="r">Valor</th></tr></thead>
            <tbody>
                <tr>
                    <td>
                        @if ($pago->es_ampliacion)
                        <b>Ampliación del software LocalProo — {{ $planNombre }}</b><br>
                        Pago único: sube el límite de productos del negocio. No es una mensualidad.
                        @else
                        <b>Licencia de uso del software LocalProo — {{ $planNombre }}</b><br>
                        Servicio contratado por <b>{{ $pago->duracion_texto }}</b>@if ($desde && $hasta), del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}@endif.
                        <br><small style="color:#5b665e">Uso del sistema en la nube para un negocio: ventas, inventario, caja, catálogo y demás módulos del plan.</small>
                        @endif
                    </td>
                    <td class="r">{{ $fmt($bruto) }}</td>
                </tr>
                @if ($abono > 0)
                <tr><td>Descuento: saldo a favor por referidos</td><td class="r">− {{ $fmt($abono) }}</td></tr>
                @endif
                <tr class="total"><td>Total pagado por el servicio</td><td class="r">{{ $fmt($pago->monto) }}</td></tr>
            </tbody>
        </table>
        @if (\App\Support\Moneda::esExtranjera($moneda) && $pago->cobro_cop)
            <div style="font-size:.85rem;color:#5b665e;margin-top:6px">Cobrado en pesos colombianos: {{ $fmt($pago->cobro_cop, 'COP') }}</div>
        @endif
        @if ($donacion > 0)
            <div style="font-size:.85rem;color:#5b665e;margin-top:6px">Además, el cliente hizo una donación voluntaria de {{ $fmt($donacion, 'COP') }} (no hace parte del servicio).</div>
        @endif

        @unless ($pago->es_ampliacion)
        <div class="vig">
            📅 <b>Vigencia del servicio: {{ $pago->duracion_texto }}</b>@if ($desde && $hasta) — desde el <b>{{ $fechaLarga($desde) }}</b> hasta el <b>{{ $fechaLarga($hasta) }}</b>@endif.
            @if ($hasta && $desde && $desde->diffInDays($hasta) >= 359)
                <br>El pago cubre los doce (12) meses del período; no hay cobros mensuales durante esta vigencia.
            @endif
        </div>
        @endunless

        <div class="datos" style="font-size:.88rem">
            <div><span>Medio de pago:</span> {{ $metodos[$pago->metodo] ?? ucfirst((string) $pago->metodo) }}</div>
            <div><span>Referencia:</span> {{ $pago->referencia }}</div>
        </div>

        <div class="nota">
            Este documento es el soporte del pago y de la vigencia del servicio contratado con LocalProo, conforme a las
            condiciones de uso publicadas en localproo.com/terminos. Puede verificar su autenticidad abriendo el enlace con el que lo recibió.
            Generado el {{ now()->format('d/m/Y H:i') }}.
        </div>
    </div>
</div>
</body>
</html>

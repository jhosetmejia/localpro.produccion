<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Egresos {{ $desde->format('d-m-Y') }} a {{ $hasta->format('d-m-Y') }}</title>
<style>
  @page { size: letter; margin: 12mm; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #e9efe9; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #0b0d0c; font-size: 13px; line-height: 1.35; }
  .acc { display: flex; gap: 8px; justify-content: center; margin: 14px auto; max-width: 420px; padding: 0 12px; }
  .acc a, .acc button { flex: 1; border: 0; border-radius: 999px; padding: 11px 14px; font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; text-decoration: none; text-align: center; }
  .p { background: linear-gradient(135deg,#a6f34a,#2fd15a 45%,#16b34a); color: #0b0d0c; } .d { background: #0b0d0c; color: #fff; }
  .ayuda { text-align: center; color: #55605a; margin: 0 12px 12px; }
  .hoja { max-width: 216mm; margin: 0 auto 24px; background: #fff; padding: 12mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); }
  .cab { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; border-bottom: 2px solid #0b0d0c; padding-bottom: 10px; margin-bottom: 12px; }
  .cab img { max-height: 56px; max-width: 150px; display: block; margin-bottom: 6px; }
  h1 { font-size: 20px; margin: 0; } h2 { font-size: 14px; margin: 18px 0 6px; }
  .r { text-align: right; white-space: nowrap; } .g { color: #55605a; }
  .tabla { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; }
  th { text-align: left; border-bottom: 1.5px solid #0b0d0c; padding: 5px 6px; font-size: 12px; } th.r { text-align: right; }
  td { border-bottom: 1px solid #d9e0db; padding: 5px 6px; vertical-align: top; overflow-wrap: anywhere; } td.f, td.r { white-space: nowrap; overflow-wrap: normal; }
  tr { break-inside: avoid; page-break-inside: avoid; } thead { display: table-header-group; }
  .tot td { border-bottom: 0; border-top: 2px solid #0b0d0c; font-weight: 800; font-size: 15px; }
  .res { max-width: 420px; break-inside: avoid; page-break-inside: avoid; }
  @media (max-width: 600px) { .hoja { padding: 14px; } .tabla table { min-width: 620px; } }
  @media print { body { background: #fff; } .acc, .ayuda { display: none !important; } .hoja { max-width: none; margin: 0; padding: 0; box-shadow: none; } .tabla { overflow: visible; } .tabla table { min-width: 0; } }
</style>
</head>
<body>
<div class="acc">
    <button type="button" class="p" onclick="window.print()">Imprimir</button>
    <a class="d" href="{{ $volver }}">Volver</a>
</div>
<p class="ayuda">Para guardarlo en PDF, toque Imprimir y elija "Guardar como PDF".</p>
<div class="hoja">
    <div class="cab">
        <div>
            @if ($negocio->logo_url)<img src="{{ $negocio->logo_url }}" alt="">@endif
            <b>{{ $negocio->nombre }}</b>
            @if ($negocio->nit)<div class="g">NIT {{ $negocio->nit }}</div>@endif
        </div>
        <div style="text-align:right">
            <h1>Egresos</h1>
            <div>Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</div>
            @if ($tipo)<div>Tipo: <b>{{ $tipo }}</b></div>@endif
            @if ($quien)<div>{{ $quien }}</div>@endif
            <div class="g">Impreso el {{ now()->format('d/m/Y h:i a') }}</div>
        </div>
    </div>

    @if ($lista->isEmpty())
    <p>No hay egresos con esos filtros.</p>
    @else
    <div class="tabla">
        <table>
            <thead><tr><th>Fecha</th><th>¿En qué se gastó?</th><th>Tipo</th><th>Forma de pago</th><th>Anotado por</th><th class="r">Valor</th></tr></thead>
            <tbody>
                @foreach ($lista as $e)
                <tr>
                    <td class="f">{{ $e->fecha->format('d/m/Y') }}</td>
                    <td>{{ $e->concepto }}@if ($e->nota)<div class="g">{{ $e->nota }}</div>@endif</td>
                    <td>{{ $e->categoria_nombre }}</td>
                    <td>{{ $e->metodo->nombre ?? '—' }}</td>
                    <td>{{ $e->user->name ?? '—' }}</td>
                    <td class="r">{{ dinero($e->valor) }}</td>
                </tr>
                @endforeach
                <tr class="tot"><td colspan="5">TOTAL ({{ $lista->count() }} {{ $lista->count() === 1 ? 'egreso' : 'egresos' }})</td><td class="r">{{ dinero($total) }}</td></tr>
            </tbody>
        </table>
    </div>
    @if ($porCategoria->count() > 1)
    <div class="res">
        <h2>Resumen por tipo de gasto</h2>
        <table>
            @foreach ($porCategoria as $nombre => $c)
            <tr><td>{{ $nombre }} <span class="g">({{ $c['n'] }})</span></td><td class="r">{{ dinero($c['total']) }}</td></tr>
            @endforeach
        </table>
    </div>
    @endif
    @endif
</div>
</body>
</html>

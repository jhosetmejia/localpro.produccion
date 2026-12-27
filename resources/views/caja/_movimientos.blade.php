{{-- Detalle de cada movimiento de dinero del turno: de dónde sale cada valor de la caja --}}
@php $movs = $caja->movimientos(); @endphp
@if ($movs->isNotEmpty())
<style>
/* En celular cada movimiento va en su renglón, con el valor siempre a la vista */
@media (max-width:767.98px){
.cj-mov thead{display:none}
.cj-mov,.cj-mov tbody{display:block}
.cj-mov tr{display:grid;grid-template-columns:1fr auto;gap:.1rem .8rem;border-bottom:1px solid #eef2ef;padding:.6rem 0}
.cj-mov td{border:0;padding:0}
.cj-mov td:nth-child(2){order:1}.cj-mov td:nth-child(5){order:2}.cj-mov td:nth-child(3){order:3;grid-column:1/-1}.cj-mov td:nth-child(4){order:4}.cj-mov td:nth-child(1){order:5;color:#6b7570;text-align:right}
}
</style>
<details class="lp-box mb-3" {{ $movs->count() <= 8 ? 'open' : '' }}>
    <summary style="cursor:pointer;list-style:none" class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <h3 class="mb-0"><span><i class="fa-solid fa-list-ul me-1"></i> Movimientos del turno</span></h3>
        <span class="small text-muted fw-bold">{{ $movs->count() }} movimiento(s) · tocar para ver / ocultar</span>
    </summary>
    <div class="table-responsive mt-3">
        <table class="table table-sm align-middle mb-0 cj-mov" style="font-size:.88rem">
            <thead><tr><th>Hora</th><th>Qué fue</th><th>Detalle</th><th>Cómo</th><th class="text-end">Valor</th></tr></thead>
            <tbody>
            @foreach ($movs as $m)
            <tr>
                <td class="text-nowrap">{{ \Carbon\Carbon::parse($m->hora)->format('h:i a') }}</td>
                <td class="text-nowrap"><b>{{ $m->tipo }}</b><br><small class="text-muted">{{ $m->numero }}</small></td>
                <td style="min-width:190px">{{ $m->detalle }}@if (!empty($m->extra))<br><small class="text-muted">{{ $m->extra }}</small>@endif</td>
                <td class="text-nowrap">{{ $m->nombre }}@if ($m->es_efectivo) <span class="badge rounded-pill" style="background:#dcfce7;color:#14753a">Efectivo</span>@endif</td>
                <td class="text-end text-nowrap fw-bold" style="color:{{ $m->monto < 0 ? '#b0206a' : 'inherit' }}">{{ $m->monto < 0 ? '-' : '' }}{{ dinero(abs($m->monto)) }}
                    @if (!empty($m->retiro_id) && !empty($encargado))
                    <form method="post" action="{{ route('cajas.retiro.anular', $m->retiro_id) }}" class="d-inline" data-confirm="¿Anular este retiro?" data-confirm-texto="Esa plata vuelve a contar en lo que debe haber en la caja." data-confirm-ok="Sí, anular" data-peligro>@csrf<button class="btn btn-sm btn-light" title="Anular retiro"><i class="fa-solid fa-ban" style="color:#b0173f"></i></button></form>
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <small class="text-muted d-block mt-2">Solo lo marcado como <b>Efectivo</b> cuenta para el dinero que debe haber en el cajón. Nequi, transferencias y tarjetas nunca cuentan como efectivo.</small>
</details>
@endif

{{-- 2026-12-21 (Jhoset): meta de 100 ventas (dic 2026 - ene 2027) y a quién escribirle hoy --}}
<div class="lp-grid mb-3">
    <div class="lp-box">
        <h3><span><i class="fa-solid fa-bullseye me-1"></i> Meta: {{ $meta['meta'] }} ventas</span><small class="text-muted">1 de diciembre al 31 de enero</small></h3>
        <div class="fw-bold" style="font-size:2rem;line-height:1.1">{{ $meta['ventas'] }} <small class="text-muted" style="font-size:1rem">de {{ $meta['meta'] }}</small></div>
        <div style="height:12px;border-radius:99px;background:#e3efe5;overflow:hidden;margin:10px 0"><div style="height:100%;width:{{ min(100, $meta['ventas'] / $meta['meta'] * 100) }}%;background:linear-gradient(90deg,#a6f34a,#16b34a)"></div></div>
        <p class="mb-2">@if ($meta['faltan'])Faltan <b>{{ $meta['faltan'] }}</b> en {{ $meta['dias'] }} días de trabajo: <b>{{ number_format($meta['porDia'], 1, ',', '.') }} por día</b>.@else<b>¡Meta cumplida!</b>@endif</p>
        <small class="text-muted fw-semibold">{{ $meta['registros'] }} registros nuevos desde el 1 de diciembre</small>
        @foreach ($meta['porOrigen'] as $origen => $n)
        <div class="d-flex justify-content-between small border-top py-1"><span style="overflow-wrap:anywhere">{{ $origen }}</span><b>{{ $n }}</b></div>
        @endforeach
    </div>
    <div class="lp-box">
        <h3><span><i class="fa-brands fa-whatsapp me-1"></i> A quién escribirle hoy</span><small class="text-muted">{{ $escribir->count() }}</small></h3>
        <ul class="lp-list" style="max-height:420px;overflow:auto">
            @forelse ($escribir as $x)
            <li>
                <div class="t"><b><a href="{{ route('admin.tiendas.show', $x->tienda) }}" class="text-decoration-none" style="color:inherit">{{ $x->tienda->nombre }}</a></b>
                    <small>{{ $x->etapa }} · {{ $x->productos }} productos · {{ $x->ventas }} ventas · {{ $x->quedan < 0 ? 'venció hace ' . abs($x->quedan) . ' días' : 'le quedan ' . $x->quedan . ' días' }}</small></div>
                <a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="{{ $x->enlace }}" aria-label="Escribir por WhatsApp a {{ $x->tienda->nombre }}"><i class="fa-brands fa-whatsapp"></i></a>
            </li>
            @empty
            <li class="lp-empty">Hoy no hay nadie pendiente.</li>
            @endforelse
        </ul>
    </div>
</div>

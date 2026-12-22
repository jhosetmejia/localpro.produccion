{{-- 2026-12-21 (Jhoset): qué canal trae más negocios (App\Support\Canales) --}}
<div class="lp-box mb-3">
    <h3><span><i class="fa-solid fa-signal me-1"></i> Qué canal funciona mejor</span><a href="{{ route('admin.sitio') }}" class="small">Ver visitas</a></h3>
    <p class="fw-bold mb-2" style="color:#11702f">{{ \App\Support\Canales::consejo($canales) }}</p>
    <div style="overflow-x:auto">
        <table class="table table-sm align-middle mb-1" style="font-size:.88rem">
            <thead><tr><th>Canal</th><th class="text-end">Visitas</th><th class="text-end">Registros</th><th class="text-end">Lo usan</th><th class="text-end">Pagaron</th></tr></thead>
            <tbody>
                @forelse ($canales as $c)
                <tr><td class="fw-semibold">{{ $c['canal'] }}</td><td class="text-end">{{ number_format($c['personas'], 0, ',', '.') }}</td><td class="text-end">{{ $c['registros'] }}</td><td class="text-end">{{ $c['usan'] }}</td><td class="text-end fw-bold">{{ $c['pagan'] }}</td></tr>
                @empty
                <tr><td colspan="5" class="text-muted">Todavía no hay datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <small class="text-muted">Desde el 1 de diciembre. Visitas: personas nuevas. Lo usan: ya registraron al menos una venta en la caja.</small>
</div>

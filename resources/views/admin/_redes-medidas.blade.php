{{-- Página de LocalPro: qué formato trae más gente (redes:medir-localpro). "—" = Meta no entregó ese dato --}}
@php
    $lpF = collect($medidas['filas']);
    $lpNom = ['texto' => 'Solo texto', 'imagen' => 'Imagen', 'reel' => 'Reel'];
    $lpProm = fn ($g, $k) => ($n = $g->pluck($k)->filter(fn ($v) => $v !== null))->isEmpty() ? '—' : str_replace('.', ',', (string) round($n->avg(), 1));
    $lpCols = ['reacciones' => 'Me gusta', 'comentarios' => 'Comentarios', 'visitas' => 'Visitas', 'registros' => 'Registros'];
@endphp
<div class="lp-box mb-3">
    <b>Página de LocalPro: qué funciona más</b>
    <small class="text-muted d-block mb-2">Promedio por publicación, Facebook e Instagram juntos. Actualizado {{ $medidas['al'] }}.</small>
    <div class="table-responsive">
        <table class="table table-sm mb-2">
            <thead><tr><th>Formato</th><th class="text-end">Salieron</th>@foreach ($lpCols as $c)<th class="text-end">{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($lpNom as $k => $nombre)
                @php $g = $lpF->where('formato', $k); @endphp
                <tr><td><b>{{ $nombre }}</b></td><td class="text-end">{{ $g->count() }}</td>@foreach ($lpCols as $c => $x)<td class="text-end">{{ $lpProm($g, $c) }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <details>
        <summary class="fw-semibold">Ver una por una</summary>
        <div class="table-responsive mt-2">
            <table class="table table-sm mb-0">
                <thead><tr><th>Publicación</th><th>Salió</th>@foreach ($lpCols as $c)<th class="text-end">{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($lpF->sortByDesc('salio') as $f)
                    <tr><td>@if ($f['url'])<a href="{{ $f['url'] }}" target="_blank" rel="noopener">{{ $lpNom[$f['formato']] }} · {{ $f['tema'] }}</a>@else{{ $lpNom[$f['formato']] }} · {{ $f['tema'] }}@endif</td><td>{{ $f['salio'] }}</td>@foreach ($lpCols as $c => $x)<td class="text-end">{{ $f[$c] ?? '—' }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>

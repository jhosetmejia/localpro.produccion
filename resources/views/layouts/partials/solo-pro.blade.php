{{-- Cuadro de función Pro. Uso: @include('layouts.partials.solo-pro', ['titulo' => '…', 'texto' => '…']) --}}
<div class="lp-box mb-3" style="background:linear-gradient(120deg,#0b0d0c,#163b22);color:#fff;border:0">
    <div class="d-flex gap-3 align-items-center flex-wrap">
        <div style="flex:1;min-width:220px">
            <span class="badge rounded-pill mb-2" style="background:#a6f34a;color:#0b0d0c">PRO</span>
            <b class="d-block" style="font-size:1.15rem">{{ $titulo }}</b>
            <div style="color:#c9d3cc;font-weight:600">{{ $texto }}</div>
        </div>
        <a href="{{ route('plan.index') }}" class="btn" style="background:#a6f34a;color:#0b0d0c;font-weight:800;border-radius:999px"><i class="fa-solid fa-gem me-1"></i>Pásate a Pro</a>
    </div>
</div>

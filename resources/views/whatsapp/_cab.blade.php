{{-- Encabezado y pestañas de WhatsApp masivo --}}
<div class="lp-hello">
    <div><small><i class="fa-brands fa-whatsapp me-1"></i>WhatsApp masivo</small><h1>{!! $titulo !!}</h1>
        <span class="text-muted fw-semibold">{{ $sub ?? ($cuenta ? $cuenta->page_nombre : 'Envíos por la API oficial de WhatsApp.') }}</span></div>
    {{ $accion ?? '' }}
</div>
@include('layouts.partials.lp-flash')
@include('redes._tabs')
@if ($cuenta)
<div class="wa-sub">
    <a href="{{ route('whatsapp.index') }}" class="{{ $tab === 'campanas' ? 'on' : '' }}">Campañas</a>
    <a href="{{ route('whatsapp.plantillas') }}" class="{{ $tab === 'plantillas' ? 'on' : '' }}">Plantillas</a>
    <a href="{{ route('whatsapp.personas') }}" class="{{ $tab === 'personas' ? 'on' : '' }}">Personas autorizadas</a>
</div>
@if ($cuenta->estado === 'error')
<div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $cuenta->error }}</div>
@endif
@endif
<style>
.wa-sub{display:flex;gap:1.2rem;overflow-x:auto;border-bottom:1.5px solid #e3ebe6;margin-bottom:1rem;scrollbar-width:none}
.wa-sub a{padding:.5rem .1rem;font-weight:800;color:#5b665e;text-decoration:none;white-space:nowrap;border-bottom:3px solid transparent;margin-bottom:-1.5px}
.wa-sub a.on{color:#0b0d0c;border-color:#16b34a}
.wa-et{display:inline-block;border-radius:999px;color:#fff;font-size:.74rem;font-weight:800;padding:.15rem .6rem;white-space:nowrap}
.wa-chat{background:#e9e2d8;border-radius:18px;padding:1rem;max-width:380px}
.wa-msg{background:#fff;border-radius:4px 14px 14px 14px;overflow:hidden;font-size:.93rem;box-shadow:0 1px 1px rgba(0,0,0,.12)}
.wa-msg img{width:100%;max-height:220px;object-fit:cover;display:block}
.wa-msg .tx{padding:.6rem .75rem;white-space:pre-wrap;word-break:break-word}
.wa-msg .pie{padding:0 .75rem .5rem;color:#6b7570;font-size:.8rem}
.wa-msg .bt{border-top:1px solid #eee;text-align:center;color:#0b7bc1;font-weight:700;padding:.5rem}
.wa-num{display:grid;grid-template-columns:repeat(auto-fit,minmax(105px,1fr));gap:.6rem;margin-bottom:1rem}
.wa-num a{background:#fff;border:1.5px solid #e3ebe6;border-radius:16px;padding:.7rem .9rem;text-decoration:none;color:#33403a;font-weight:700;font-size:.82rem}
.wa-num a.on{border-color:#16b34a}
.wa-num b{display:block;font-size:1.5rem;font-weight:900;color:#0b0d0c;line-height:1.15}
</style>

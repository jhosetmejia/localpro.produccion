{{-- 2026-11-30 (Jhoset): pantallas completas (POS…) con plan vencido: se ven, pero bloqueadas, con la franja roja de pagar. --}}
@if (($lpPlanBloqueado ?? false) && !auth()->user()?->es_superadmin)
@php $tPB = \App\Support\TiendaActual::tienda(); @endphp
<div style="position:fixed;inset:0;z-index:2147483000;cursor:not-allowed;background:rgba(255,255,255,.35);backdrop-filter:grayscale(.6)" title="Pague su plan para usar esta función"></div>
<div style="position:fixed;top:0;left:0;right:0;z-index:2147483001;background:#d62839;color:#fff;padding:.7rem 1.2rem;font:700 .95rem/1.4 system-ui,sans-serif;display:flex;justify-content:space-between;gap:.6rem 1rem;flex-wrap:wrap;align-items:center">
    <span>🔒 Su plan venció el {{ $tPB?->plan_vence?->format('d/m/Y') }}. Pague para volver a usar LocalProo: su información sigue guardada.</span>
    <span style="display:flex;gap:.5rem"><a href="{{ route('panel') }}" style="color:#fff;font-weight:800;text-decoration:none;padding:.35rem .6rem">Volver</a><a href="{{ route('plan.vencido') }}" style="background:#fff;color:#d62839;font-weight:900;border-radius:99px;padding:.35rem 1.1rem;text-decoration:none">Pagar ahora</a></span>
</div>
@endif

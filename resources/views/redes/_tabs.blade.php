{{-- Pestañas de "Mis redes" --}}
@php $sinLeerTab = \App\Models\RedConversacion::where('no_leidos', '>', 0)->count(); @endphp
<div class="rd-tabs">
    @canany(['responder-redes', 'editar-negocio'])
    <a href="{{ route('redes.index') }}" class="{{ request()->routeIs('redes.index') ? 'on' : '' }}"><i class="fa-regular fa-comments"></i> Mensajes @if ($sinLeerTab)<span class="n">{{ $sinLeerTab }}</span>@endif</a>
    @endcanany
    @canany(['publicar-redes', 'editar-negocio'])
    <a href="{{ route('redes.publicar') }}" class="{{ request()->routeIs('redes.publicar') ? 'on' : '' }}"><i class="fa-regular fa-paper-plane"></i> Publicar</a>
    @if (\App\Support\Contenido::activo(\App\Support\TiendaActual::tienda()))
    <a href="{{ route('contenido.index') }}" class="{{ request()->routeIs('contenido.*') ? 'on' : '' }}"><i class="fa-solid fa-wand-magic-sparkles"></i> Contenido</a>
    @endif
    @endcanany
    <a href="{{ route('cut') }}"><i class="fa-solid fa-scissors"></i> Editar videos <span class="n" style="background:#a6f34a;color:#0b0d0c">Gratis</span></a>
    @can('editar-negocio')
    @if (\App\Support\WhatsApp::visible())
    <a href="{{ route('whatsapp.index') }}" class="{{ request()->routeIs('whatsapp.*') ? 'on' : '' }}"><i class="fa-brands fa-whatsapp"></i> WhatsApp masivo</a>
    @endif
    <a href="{{ route('redes.cuentas') }}" class="{{ request()->routeIs('redes.cuentas') ? 'on' : '' }}"><i class="fa-solid fa-link"></i> Cuentas</a>
    @endcan
</div>
@once
<style>
.rd-tabs{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem;background:#fff;border:1.5px solid #e3ebe6;border-radius:999px;padding:.3rem;width:fit-content;max-width:100%}
.rd-tabs a{display:inline-flex;align-items:center;gap:.45rem;border-radius:999px;padding:.55rem 1.1rem;font-weight:800;text-decoration:none;color:#33403a;font-size:.92rem}
.rd-tabs a.on{background:#0b0d0c;color:#a6f34a}
.rd-tabs .n{background:#ff3b6b;color:#fff;border-radius:999px;font-size:.72rem;padding:.05rem .45rem;min-width:20px;text-align:center}
.rd-fb{color:#1877f2}.rd-ig{background:linear-gradient(45deg,#f9a825,#e91e63,#8e24aa);-webkit-background-clip:text;background-clip:text;color:transparent}
.rd-ico{width:20px;height:20px;border-radius:6px;display:inline-grid;place-items:center;color:#fff;font-size:.72rem;flex:none}
.rd-ico.facebook{background:#1877f2}.rd-ico.instagram{background:linear-gradient(45deg,#f9a825,#e91e63 55%,#8e24aa)}.rd-ico.correo{background:#ea4335}.rd-ico.youtube{background:#ff0000}.rd-ico.whatsapp{background:#25d366}
</style>
@endonce
{{-- Editor de videos gratis a la mano en todas las pantallas de Mis redes --}}
@include('redes._video-cut')
@include('cut._boton-panel')

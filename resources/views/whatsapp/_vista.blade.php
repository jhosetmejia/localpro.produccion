{{-- Cómo le llega el mensaje a la persona --}}
<div class="wa-chat"><div class="wa-msg">
    @if ($p->imagen_url)<img src="{{ $p->imagen_url }}" alt="Foto de la plantilla">@endif
    <div class="tx">{{ $p->textoPara('María Pérez') }}</div>
    @if ($p->categoria === 'MARKETING')<div class="pie">{{ \App\Models\WaPlantilla::PIE_BAJA }}</div>@endif
    @if ($p->boton_url)<div class="bt"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>{{ $p->boton_texto }}</div>@endif
    @if ($p->categoria === 'MARKETING')<div class="bt"><i class="fa-solid fa-reply me-1"></i>{{ \App\Models\WaPlantilla::BOTON_BAJA }}</div>@endif
</div></div>

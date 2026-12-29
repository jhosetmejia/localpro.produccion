{{-- Asistente IA (kit DiCreWeb): lo que pregunta la gente, lo que no supo responder y lo que el equipo le enseña --}}
@extends('layouts.app')

@section('title', 'Asistente IA')

@section('content')
    <div style="padding:20px 16px;">
        {{-- Material de publicidad que Mía comparte (config/material.php) --}}
        @foreach (config('material', []) as $mat)
        <div class="lp-box mb-3">
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-2">
                <div><b>📣 Publicidad para {{ mb_strtolower($mat['nombre']) }}</b><div class="small text-muted">{{ count($mat['videos']) }} videos y {{ count($mat['imagenes']) }} imágenes. Mía manda este enlace a quien pregunte por una ferretería.</div></div>
                <div class="d-flex gap-2 flex-wrap"><a class="btn btn-dark btn-sm" target="_blank" href="{{ route($mat['ruta']) }}#material">Ver y descargar</a>
                <button type="button" class="btn btn-light btn-sm" data-url="{{ route($mat['ruta']) }}" onclick="navigator.clipboard.writeText(this.dataset.url).then(function () { LP.toast('Enlace copiado', 'ok'); })">Copiar enlace</button></div>
            </div>
            <div style="display:flex;gap:8px;overflow-x:auto">
                @foreach ($mat['videos'] as $v)<a target="_blank" href="{{ asset("videos/{$mat['ruta']}/{$v[0]}.mp4") }}" title="{{ $v[1] }}" style="flex:none;position:relative"><img src="{{ asset("videos/{$mat['ruta']}/{$v[0]}.jpg") }}" alt="Video: {{ $v[1] }}" height="150" loading="lazy" style="border-radius:12px"><span style="position:absolute;left:6px;bottom:6px;background:#0b0d0c;color:#a6f34a;border-radius:99px;padding:1px 8px;font-size:.72rem;font-weight:800">▶ Video</span></a>@endforeach
                @foreach ($mat['imagenes'] as $v)<a target="_blank" href="{{ asset("img/{$mat['ruta']}/{$v[0]}.jpg") }}" title="{{ $v[1] }}" style="flex:none"><img src="{{ asset("img/{$mat['ruta']}/{$v[0]}.jpg") }}" alt="{{ $v[1] }}" height="150" loading="lazy" style="border-radius:12px"></a>@endforeach
            </div>
        </div>
        @endforeach
        @include('partials.asistente-admin', ['rutas' => [
            'base' => route('admin.asistente'),
            'ensenar' => route('admin.asistente.ensenar'),
            'calificar' => route('admin.asistente.calificar'),
            'conocimiento' => route('admin.asistente.conocimiento'),
        ]])
    </div>
@endsection

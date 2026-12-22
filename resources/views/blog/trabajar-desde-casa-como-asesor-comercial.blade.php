@extends('blog._base')
@section('titulo', $a['titulo'])
@section('descripcion', $a['resumen'])
@section('volver')@endsection
@section('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $a['titulo'], 'description' => $a['resumen'], 'datePublished' => $a['publicado'], 'dateModified' => $a['publicado'], 'inLanguage' => 'es-CO', 'mainEntityOfPage' => url()->current(), 'author' => ['@type' => 'Organization', 'name' => 'LocalProo', 'url' => url('/')]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('cuerpo')
@php $c = \App\Support\Comisiones::valores('COP'); $f = fn ($v) => \App\Support\Moneda::formato($v, 'COP'); @endphp
<h1>{{ $a['titulo'] }}</h1>
<div class="f">{{ $a['fecha'] }} · {{ $a['minutos'] }} min de lectura</div>

<p>Trabajar desde casa, sin jefe y con horario propio suena muy bien, pero hay ofertas que esconden la parte importante: cómo se gana de verdad. Aquí le contamos con claridad cómo es ser <b>asesor comercial independiente de LocalPro</b>.</p>

<h2>Qué hace un asesor</h2>
<p>Le muestra LocalPro a los negocios que conoce: la tienda del barrio, el restaurante, la peluquería, el consultorio. LocalPro les lleva la caja, el inventario y les da una tienda en línea desde el celular. Si el negocio quiere probarlo, usted lo inscribe con su enlace.</p>

<h2>Cómo se gana</h2>
<ul>
    <li><b>{{ $f($c['nueva']['venta']) }}</b> por cada negocio nuevo que pague su plan anual de {{ $f($c['valor_plan']) }}.</li>
    <li><b>{{ $f($c['renovacion']['venta']) }}</b> cada año que ese negocio renueve.</li>
</ul>
<div class="box"><b>Sin letra pequeña:</b> es una actividad independiente y se paga solo por comisión. No hay sueldo fijo, contrato laboral ni prestaciones, y lo que gane depende de sus ventas. El plan mensual y la prueba gratis no pagan comisión, y para cobrar debe tener al menos una venta nueva en los últimos 30 días.</div>

<h2>Cómo saber si una oferta de trabajo desde casa es seria</h2>
<ul>
    <li><b>No le cobran por entrar.</b> Si le piden plata para un kit, un curso o un cupo, desconfíe.</li>
    <li><b>Le dicen por escrito cómo se gana</b> y si hay sueldo o no.</li>
    <li><b>No le piden claves ni datos del banco</b> para inscribirse.</li>
    <li><b>Hay un producto real</b> que alguien compra y usa.</li>
</ul>

<h2>Cómo empezar</h2>
<ol>
    <li>Escríbale a Mía, nuestra asistente virtual. No necesita crear cuenta para preguntar.</li>
    <li>Llene sus datos, vea las lecciones cortas y presente la prueba básica.</li>
    <li>Al aprobar queda activo, con su panel y su enlace.</li>
</ol>
<p>Un buen primer paso es hacer una lista de diez negocios que ya conoce y mostrarles la app en el celular.</p>

<a class="cta" href="{{ route('trabajo', ['desde' => 'blog-trabajo']) }}">Preguntarle a Mía</a>
@endsection

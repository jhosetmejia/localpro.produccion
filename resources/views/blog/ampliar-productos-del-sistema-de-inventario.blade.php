@extends('blog._base')
@section('titulo', $a['titulo'])
@section('descripcion', $a['resumen'])
@section('volver')@endsection
@section('jsonld')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $a['titulo'], 'description' => $a['resumen'], 'datePublished' => $a['publicado'], 'dateModified' => $a['publicado'], 'inLanguage' => 'es-CO', 'mainEntityOfPage' => url()->current(), 'author' => ['@type' => 'Organization', 'name' => 'LocalProo', 'url' => url('/')], 'publisher' => ['@type' => 'Organization', 'name' => 'LocalProo', 'url' => url('/')]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('cuerpo')
<h1>{{ $a['titulo'] }}</h1>
<div class="f">{{ $a['fecha'] }} · {{ $a['minutos'] }} min de lectura</div>

<p>Cada plan de LocalProo incluye una cantidad de productos. Si su negocio crece y la completa, no tiene que cambiar de plan ni escribirle a nadie: amplía el límite usted mismo.</p>

<h2>Cómo se hace</h2>
<ol>
    <li>Entre a <b>Mi negocio → Mi plan</b>. Ahí ve cuántos productos lleva y cuántos le permite su plan.</li>
    <li>Toque el botón verde de <b>pagar y sumar productos</b>.</li>
    <li>Pague en línea con tarjeta, PSE, Nequi o Bancolombia.</li>
    <li>Cuando se aprueba el pago, los productos se suman solos y puede seguir creando.</li>
</ol>

<div class="box">
    <b>Cuánto cuesta:</b> {{ \App\Support\AmpliarProductos::oferta() }}. No es una mensualidad: ese paquete no se le vuelve a cobrar.
</div>

<h2>Antes de ampliar, revise esto</h2>
<ul>
    <li>Los productos <b>ocultos no cuentan</b> para el límite. Si hay algunos que ya no vende, ocúltelos y libera espacio.</li>
    <li>La ampliación funciona con los planes pagos. En la prueba gratis, primero active su plan.</li>
    <li>El comprobante del pago queda en Mi plan, en el historial, por si su contador lo pide.</li>
</ul>

<a class="cta" href="{{ route('registro', array_filter(['tipo' => config('blog_roles.' . ($a['rol'] ?? 'negocios') . '.tipo'), 'desde' => 'blog:' . $slug])) }}">Pruebe LocalProo gratis</a>
<p style="text-align:center;color:#6b7570">¿Ya tiene LocalProo? Búsquelo en: <b>Mi negocio → Mi plan</b>.</p>
@endsection

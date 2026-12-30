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

<p>Diciembre se vende mucho, enero se siente flojo… pero ¿cuánto más y cuánto menos? Si toca sumar cuaderno por cuaderno, nadie lo hace. En LocalProo el <b>reporte de ventas por mes</b> ya está hecho con lo que usted cobra en la caja.</p>

<h2>Cómo ver las ventas de todo el año</h2>
<ol>
    <li>Entre a <b>Reportes</b> en el menú.</li>
    <li>Toque el botón <b>Año</b>.</li>
    <li>En <b>Ventas por mes</b> ve una barra por cada mes: entre más vendió, más alta. Arriba de cada una sale el total y abajo cuántas ventas hubo.</li>
    <li>Debajo de cada mes salen los <b>egresos</b> y <b>lo que le quedó</b>.</li>
    <li>¿Quiere comparar? Quite el check de <b>Mostrar con gastos</b> y vea la ganancia sin restarlos. También funciona por día, semana y mes.</li>
    <li>¿Quiere ver el año pasado? Use las flechas al lado del año.</li>
</ol>

<div class="box">
    <b>En la misma pantalla</b> quedan la ganancia, los descuentos, lo más vendido, las ventas por vendedor y por método de pago de todo ese año.
</div>

<h2>¿Cuánto le quedó de verdad?</h2>
<p>Vender no es ganar. En <b>¿Cuánto le quedó?</b> LocalProo toma las ventas, les resta el costo de lo vendido y los <b>egresos</b> que anotó (arriendo, servicios, pagos a empleados, publicidad…) y le muestra la ganancia real. La compra de mercancía no se resta dos veces: se descuenta cuando se vende, con el precio de costo de cada producto.</p>

<h2>O pregúnteselo a Mía</h2>
<p>Mía, la asistente de LocalProo, le responde con los datos de su negocio. Abra la burbuja de ayuda en su panel y escríbale, por ejemplo: <b>¿qué es lo que más se vende y en qué talla?</b>, <b>¿cuánto gané el mes pasado?</b> o <b>¿cuántas me quedan?</b> Cada empleado solo recibe lo que usted le deja ver.</p>

<h2>Para qué le sirve</h2>
<ul>
    <li><b>Comprar a tiempo:</b> si junio y diciembre son sus meses altos, pida la mercancía antes.</li>
    <li><b>Mover los meses flojos:</b> planee ahí sus promociones.</li>
    <li><b>Poner metas reales:</b> compare con el mismo mes del año anterior.</li>
    <li><b>Hablar con su contador:</b> exporte las ventas del año a Excel y envíeselas.</li>
</ul>

<a class="cta" href="{{ route('registro', array_filter(['tipo' => config('blog_roles.' . ($a['rol'] ?? 'negocios') . '.tipo'), 'desde' => 'blog:' . $slug])) }}">Pruebe LocalProo gratis</a>
<p style="text-align:center;color:#6b7570">¿Ya tiene LocalProo? Búsquelo en: <b>Ventas → ✏️ Corregir venta</b> y <b>Ventas → Registrar venta olvidada</b>.</p>
@endsection

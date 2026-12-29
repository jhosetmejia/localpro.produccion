@extends('blog._base')
@section('titulo', $a['titulo'])
@section('descripcion', $a['resumen'])
@section('volver')@endsection
@section('cuerpo')
@php $v = fn (string $r) => asset($r) . '?v=' . (@filemtime(public_path($r)) ?: 1); @endphp
<style>
.fv{display:block;width:100%;max-width:320px;height:auto;aspect-ratio:9/16;margin:18px auto;border-radius:20px;background:#0b0d0c}
.fi{display:block;width:100%;max-width:440px;height:auto;margin:18px auto;border-radius:20px}
</style>

<h1>{{ $a['titulo'] }}</h1>
<div class="f">{{ $a['fecha'] }} · {{ $a['minutos'] }} min de lectura</div>

<p>Un programa para ferreterías tiene que resolver cosas que otros negocios no tienen: vender 3,5 metros de cable, saber cuánta puntilla queda por kilo, fiarle al maestro de obra y cotizar una lista larga sin volver a escribirla al vender. Esto es lo que conviene revisar antes de escoger uno, y cómo lo hace LocalPro.</p>

<video class="fv" src="{{ $v('videos/ferreterias/ferreteria.mp4') }}" poster="{{ $v('videos/ferreterias/ferreteria.jpg') }}" controls playsinline preload="none"></video>

<h2>Vender por metro, por kilo o por unidad</h2>
<p>Si el programa solo maneja unidades enteras, el inventario del cable, la manguera, la cadena o la puntilla nunca va a cuadrar. En LocalPro cada producto tiene su unidad de medida: usted escribe 3,5 metros o 0,250 kilos, el precio se calcula y se descuenta esa cantidad exacta.</p>

<h2>Inventario de muchas referencias</h2>
<p>Pasar cientos de productos a mano es lo que más frena. Puede subirlos desde un archivo de Excel y buscarlos por nombre o por código de barras, con la cámara del celular o con un lector. A cada producto le pone un mínimo y el sistema le avisa cuando se está acabando.</p>

<h2>Fiados y créditos de los clientes</h2>
<p>El cuaderno no suma, no avisa y se pierde. Desde la caja puede dejar fiada toda la venta o una parte, con la fecha en que le van a pagar. Después:</p>
<ul>
    <li>Ve cuánto le debe cada cliente y qué está vencido.</li>
    <li>Recibe abonos, que se descuentan de la compra más vieja y entran a la caja del día.</li>
    <li>Entrega el recibo y le recuerda el pago por WhatsApp.</li>
</ul>
<video class="fv" src="{{ $v('videos/ferreterias/fiados.mp4') }}" poster="{{ $v('videos/ferreterias/fiados.jpg') }}" controls playsinline preload="none"></video>

<h2>Cotizaciones que se convierten en venta</h2>
<p>Arme la cotización de la obra y mándela en PDF con su logo por WhatsApp. Si el cliente acepta, toque <b>Pasar a venta</b>: la caja se abre con los productos y los precios que cotizó.</p>
<img class="fi" src="{{ $v('img/ferreterias/cotizaciones.jpg') }}" width="1080" height="1350" loading="lazy" alt="Cotización de una ferretería en el celular, lista para pasar a venta">

<h2>Alquiler de herramienta y equipos</h2>
<p>Si además alquila mezcladora, andamios o taladros, lleva las fechas, los abonos y la devolución en el mismo sistema.</p>

<h2>Empleados y caja</h2>
<p>Cada persona entra con su usuario. El vendedor vende, el bodeguero maneja existencias y usted ve las ganancias. Cada vendedor abre y cierra su propia caja, así se sabe de quién es un faltante.</p>

<h2>Que lo encuentren en internet</h2>
<p>Sus productos quedan en una tienda en línea con botón para pedir por WhatsApp, preparada para aparecer en Google.</p>

<h2>Lo que todavía no hace</h2>
<div class="ojo">LocalPro aún no aplica precio por mayor automático ni maneja el mismo producto por caja y por unidad a la vez. Si su ferretería depende de eso, téngalo en cuenta antes de decidir.</div>

<h2>Cómo empezar</h2>
<ol>
    <li>Cree su cuenta y escoja <b>Ferretería</b> como tipo de negocio.</li>
    <li>Suba los productos que más vende. No hace falta tenerlos todos el primer día.</li>
    <li>Abra la caja y haga las ventas de un día completo en el sistema.</li>
    <li>Pase los fiados que tiene en el cuaderno a medida que esos clientes vuelvan a comprar.</li>
</ol>

<a class="cta" href="{{ route('registro', ['tipo' => 'ferreteria', 'desde' => 'blog:' . $slug]) }}">Probar LocalPro 1 mes gratis en mi ferretería</a>
<p style="text-align:center;color:#6b7570">Vea todas las funciones, con videos e imágenes, en <a href="{{ route('ferreterias') }}">LocalPro para ferreterías</a>.</p>
<p style="color:#6b7570">Vea también: <a href="{{ route('blog.show', 'codigo-de-barras-escanee-con-el-celular') }}">Código de barras con la cámara del celular</a>.</p>
@endsection

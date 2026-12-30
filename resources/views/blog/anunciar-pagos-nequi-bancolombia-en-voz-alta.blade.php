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

<p>Fila en la caja, un cliente le muestra un pantallazo y usted no sabe si la plata de verdad entró. O le toca parar todo, abrir la app del banco y buscar el movimiento. Y si el que atiende es un empleado, ni siquiera puede mirar su cuenta.</p>
<p>Con <b>Pagos en voz</b>, LocalProo lo dice por usted: <b>"Pago recibido: 50.000 pesos, de Laura"</b>.</p>

<h2>Cómo funciona</h2>
<ol>
    <li>Su cliente le paga con su llave Bre-B o su QR a Nequi, o le transfiere a Bancolombia.</li>
    <li>El banco le manda a usted un correo avisando que entró la plata.</li>
    <li>LocalProo lee ese aviso, comprueba que lo envió el banco y la caja lo anuncia con el valor en grande.</li>
</ol>
<p>Usted sigue usando la misma cuenta y la misma llave de siempre. LocalProo no recibe su plata ni le cobra comisión por esos pagos.</p>

<h2>Por qué un pantallazo no lo engaña</h2>
<p>La caja no mira lo que muestra el cliente. Solo suena cuando el correo trae la firma digital del banco y va dirigido al correo de su negocio. Un comprobante editado, un correo falso o el aviso reenviado de otra persona no la hacen sonar.</p>

<h2>Varias cuentas, a nombre de varias personas</h2>
<p>En muchos negocios el Nequi está a nombre de uno y el Bancolombia a nombre de otro. No hay problema: puede agregar hasta 10 correos y ponerle nombre a cada cuenta, para saber a cuál llegó el pago.</p>

<h2>Actívelo en 4 pasos</h2>
<ol>
    <li>Asegúrese de que su banco le avise los pagos <b>por correo</b>. En Nequi pida que le paguen con la llave o el QR.</li>
    <li>Cree una <b>contraseña de aplicación</b> en ese correo. No es la clave del banco; en Gmail son 16 letras.</li>
    <li>En LocalProo entre a <b>Mi negocio → Pagos en voz</b>, escriba el correo y la contraseña y toque <b>Probar y agregar</b>.</li>
    <li>Toque <b>Probar sonido</b> en cada celular o computador de la caja.</li>
</ol>

<div class="box">
    <b>Un consejo de seguridad:</b> use un correo solo para el negocio. LocalProo guarda la contraseña cifrada y solo abre los correos de los bancos, pero esa contraseña da acceso a todo el buzón.
</div>

<p>¿Quiere verlo con detalle? Aquí está el <a href="{{ route('pagos-voz.manual') }}#manual"><b>manual completo con video</b></a>.</p>

<h2>Lo que debe saber antes</h2>
<ul>
    <li>Suena con la caja abierta en la pantalla. Con el celular bloqueado no suena.</li>
    <li>El anuncio depende de lo que tarde el banco en mandar el correo.</li>
    <li>Por ahora lee los avisos de Nequi y Bancolombia.</li>
    <li>Si le envían directo al número de Nequi, sin usar la llave ni el QR, puede que Nequi no mande correo. En ese caso no suena.</li>
    <li>Es una ayuda para la caja. En ventas grandes revise su cuenta antes de entregar.</li>
</ul>

<h2>¿Cuánto cuesta?</h2>
<p>Está incluido en el <b>plan Pro</b> y lo puede usar en su primer mes, que trae todo. Compare lo que trae cada plan en <a href="{{ route('precios') }}">Gratis y Pro</a>.</p>

<a class="cta" href="{{ route('registro', array_filter(['tipo' => config('blog_roles.' . ($a['rol'] ?? 'negocios') . '.tipo'), 'desde' => 'blog:' . $slug])) }}">Pruebe LocalProo gratis</a>
<p style="text-align:center;color:#6b7570">¿Ya tiene LocalProo? Búsquelo en: <b>Mi negocio → Pagos en voz</b>.</p>
@endsection

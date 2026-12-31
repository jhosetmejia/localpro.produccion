<?php

use App\Http\Controllers\importarController;
use App\Http\Controllers\importarClientesController;
use App\Http\Controllers\separadoController;
use App\Http\Controllers\alquilerController;
use App\Http\Controllers\redesController;
use App\Http\Controllers\metaWebhookController;
use App\Http\Controllers\adminImportacionController;
use App\Http\Controllers\adminPlanController;
use App\Http\Controllers\adminRedController;
use App\Http\Controllers\adminTiendaController;
use App\Http\Controllers\asesorPanelController;
use App\Http\Controllers\aspiranteController;
use App\Http\Controllers\bienvenidaController;
use App\Http\Controllers\cajaController;
use App\Http\Controllers\catalogoController;
use App\Http\Controllers\cuentaController;
use App\Http\Controllers\cursoController;
use App\Http\Controllers\conjuntoController;
use App\Http\Controllers\adminInicioController;
use App\Http\Controllers\categoriaController;
use App\Http\Controllers\clienteController;
use App\Http\Controllers\devolucionController;
use App\Http\Controllers\entradaController;
use App\Http\Controllers\etiquetaController;
use App\Http\Controllers\homeController;
use App\Http\Controllers\inventarioController;
use App\Http\Controllers\loginController;
use App\Http\Controllers\logoutController;
use App\Http\Controllers\metodoPagoController;
use App\Http\Controllers\negocioController;
use App\Http\Controllers\planController;
use App\Http\Controllers\posController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\profileController;
use App\Http\Controllers\proveedorController;
use App\Http\Controllers\recuperarController;
use App\Http\Controllers\registroController;
use App\Http\Controllers\reporteController;
use App\Http\Controllers\userController;
use App\Http\Controllers\varianteController;
use App\Http\Controllers\unirseController;
use App\Http\Controllers\wompiController;
use App\Http\Controllers\pagarController;
use Illuminate\Support\Facades\Route;

/*
| LocalPro — plataforma POS para muchas tiendas.
| Cada tienda solo ve sus propios datos (ver App\Http\Middleware\ResolverTienda).
*/

// ===== Público =====
Route::get('/', [homeController::class, 'index'])->name('panel');
Route::get('/login', [loginController::class, 'index'])->name('login');
Route::post('/login', [loginController::class, 'login'])->middleware('throttle:10,1');
// Página para que el trabajador descargue la app (link que se comparte por WhatsApp)
Route::get('/app', fn () => view('auth.app'))->name('app.descargar');
Route::get('/logout', [logoutController::class, 'logout'])->name('logout');
Route::get('/registro', [registroController::class, 'index'])->name('registro');
// Enlace corto para contadores: abre el registro con el tipo "Contador / analista contable" y la herramienta activa
// Enlace corto para institutos y academias: abre el registro con el tipo "Instituto / academia"
Route::get('/institutos', fn () => redirect()->route('registro', ['tipo' => 'instituto'] + request()->only('desde')))->name('registro.institutos');
// Enlace corto para negocios que solo alquilan (sonido, trajes, salones, carpas, equipos…): el registro nace como "Solo alquila"
Route::get('/alquiler', fn () => redirect()->route('registro', ['actividad' => 'alquila'] + request()->only('desde', 'tipo')))->name('registro.alquiler');
Route::get('/alquiler-360', fn () => redirect()->route('registro', ['actividad' => 'alquila', 'plataforma' => '360', 'desde' => request('desde', 'alquiler-360')]))->name('registro.360');
// Creadores de contenido (desde LocalProCut → Programar en redes): cuenta solo con Mis redes, Editar videos y Mis enlaces
Route::get('/creadores', fn () => redirect()->route('registro', ['tipo' => 'creador'] + request()->only('desde')))->name('registro.creadores');
Route::get('/contadores', fn () => redirect()->route('registro', ['tipo' => 'contable'] + request()->only('desde')))->name('registro.contadores');
// Enlace corto para odontólogos: el registro nace como "Consultorio odontológico"
Route::get('/odontologos', fn () => redirect()->route('registro', ['tipo' => 'odontologia'] + request()->only('desde')))->name('registro.odontologos');
Route::get('/contadores/{codigo}', [registroController::class, 'referidoContador'])->where('codigo', '[A-Za-z0-9\-]+')->name('registro.contadores.asesor');
Route::post('/registro', [registroController::class, 'store'])->middleware(['throttle:5,1', 'antibot']);
Route::get('/recuperar', [recuperarController::class, 'formulario'])->name('password.request');
Route::post('/recuperar', [recuperarController::class, 'enviar'])->middleware(['throttle:5,1', 'antibot'])->name('password.email');
Route::get('/recuperar/codigo', [recuperarController::class, 'formularioCodigo'])->name('password.codigo');
Route::post('/recuperar/codigo', [recuperarController::class, 'guardarNueva'])->middleware('throttle:10,1')->name('password.update');
Route::get('/restablecer/{token}', [recuperarController::class, 'enlaceViejo'])->name('password.reset');
Route::get('/t/{slug}', [catalogoController::class, 'show'])->where('slug', '[a-z0-9-]+')->middleware('throttle:120,1')->name('catalogo.show');
Route::get('/t/{slug}/compartir.jpg', [catalogoController::class, 'imagenCompartir'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1')->name('catalogo.compartir');
Route::get('/t/{slug}/yo', [catalogoController::class, 'yo'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1')->name('catalogo.yo');
Route::get('/t/{slug}/carta', [catalogoController::class, 'carta'])->where('slug', '[a-z0-9-]+')->middleware('throttle:120,1')->name('catalogo.carta');
Route::post('/t/{slug}/carta/pedido', [catalogoController::class, 'cartaPedido'])->where('slug', '[a-z0-9-]+')->middleware('throttle:6,1')->name('catalogo.carta.pedido');
Route::get('/t/{slug}/carta-ia', [catalogoController::class, 'cartaIa'])->where('slug', '[a-z0-9-]+')->middleware('throttle:120,1')->name('catalogo.carta.ia');
Route::get('/t/{slug}/carta/imprimir', [catalogoController::class, 'cartaImprimir'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1')->name('catalogo.carta.imprimir');
Route::get('/t/{slug}/p/{producto}', [catalogoController::class, 'producto'])->where(['slug' => '[a-z0-9-]+', 'producto' => '[0-9]+(-[a-z0-9-]*)?'])->middleware('throttle:120,1')->name('catalogo.producto');
// LocalProo Marketplace: todas las tiendas en línea y sus productos en un solo lugar
// Asistente IA de la página (burbuja de ayuda)
Route::post('/asistente/ia', [\App\Http\Controllers\AsistenteController::class, 'responder'])->middleware('throttle:15,1')->name('asistente.ia');
Route::post('/asistente/voz', [\App\Http\Controllers\AsistenteController::class, 'voz'])->middleware('throttle:6,1')->name('asistente.voz');
Route::get('/marketplace', [\App\Http\Controllers\marketplaceController::class, 'index'])->middleware('throttle:120,1')->name('marketplace');
Route::get('/mercado', fn () => redirect()->route('marketplace', request()->query(), 301));
// 2026-11-17 (Jhoset): Nariño ExpoShow pregunta (servidor a servidor, firmado) si su marca ya creó su cuenta/tienda aquí.
Route::get('/api/nes/tienda', function (\Illuminate\Http\Request $request) {
    $email = strtolower(trim((string) $request->query('email')));
    $ts = (int) $request->query('ts');
    $firma = \App\Support\ConexionNes::firma($email.'|'.$ts);
    abort_unless($firma && hash_equals($firma, (string) $request->query('f')) && abs(time() - $ts) < 600, 403);
    $u = \App\Models\User::whereRaw('LOWER(email) = ?', [$email])->first();
    $t = $u?->tienda;

    return response()->json($t ? ['existe' => true, 'nombre' => $t->nombre, 'url' => $t->url_catalogo] : ['existe' => (bool) $u]);
})->middleware('throttle:120,1')->name('nes.tienda');
Route::get('/sitemap.xml', [catalogoController::class, 'sitemap'])->name('sitemap');
// 2026-12-19 (Jhoset): Bre-B con OnePay para planes (aviso firmado + página con el QR que se confirma sola)
Route::post('/webhooks/onepay', [\App\Http\Controllers\onepayController::class, 'aviso'])->middleware('throttle:120,1')->name('webhooks.onepay');
Route::get('/pagar/breb/{ref}', [\App\Http\Controllers\onepayController::class, 'pagina'])->where('ref', '[A-Za-z0-9\-]+')->middleware(['signed:relative', 'throttle:60,1'])->name('onepay.pagina');
Route::get('/pagar/breb/{ref}/estado', [\App\Http\Controllers\onepayController::class, 'estado'])->where('ref', '[A-Za-z0-9\-]+')->middleware(['signed:relative', 'throttle:60,1'])->name('onepay.estado');
Route::post('/webhooks/wompi', [wompiController::class, 'evento'])->middleware('throttle:60,1');
// 2026-11-30: pagos con Wompi de NES por medio de LocalPro (cuenta compartida). Servidor a servidor con firma HMAC.
Route::post('/api/pagos-externos/{origen}', [\App\Http\Controllers\pagosExternosController::class, 'crear'])->where('origen', '[a-z]+')->middleware('throttle:60,1')->name('pagosExternos.crear');
Route::post('/api/pagos-externos/{origen}/estado', [\App\Http\Controllers\pagosExternosController::class, 'estado'])->where('origen', '[a-z]+')->middleware('throttle:120,1')->name('pagosExternos.estado');
Route::get('/pagos-externos/retorno', [\App\Http\Controllers\pagosExternosController::class, 'retorno'])->middleware('throttle:60,1')->name('pagosExternos.retorno');
Route::get('/webhooks/meta', [metaWebhookController::class, 'verificar']);
// Páginas legales (las pide Meta para aprobar la app)
foreach (['privacidad' => 'privacidad', 'terminos' => 'terminos', 'eliminar-datos' => 'eliminar'] as $ruta => $vista) {
    Route::get('/' . $ruta, fn () => view('legal.' . $vista, ['correo' => \App\Models\Ajuste::valor('correo_legal') ?: config('mail.from.address')]))->name('legal.' . $vista);
}
// Giro 360: página pública para las máquinas de video 360 (graba, edita con velocidad curva y guarda el cliente)
// LocalProCut: editor de video en el navegador (todo pasa en el equipo del usuario, nada se sube)
Route::get('/cut', function () {
    // El editor solo ejecuta código de LocalPro; solo se conecta a LocalPro y a los servidores de modelos (datos)
    $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' blob:; worker-src 'self' blob:; "
        . "connect-src 'self' blob: data: https://storage.googleapis.com https://huggingface.co https://*.huggingface.co https://*.hf.co; "
        . "img-src 'self' blob: data:; media-src 'self' blob: data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' data: https://fonts.gstatic.com; manifest-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
    return response()->view('cut.index', ['anunciosCut' => \App\Support\AnunciosCut::lista()])->withHeaders([
        'Content-Security-Policy' => $csp,
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        // Que el celular no guarde la página vieja: siempre HTML al día con el cut.js nuevo (E41)
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->name('cut');
Route::redirect('/localprocut', '/cut');
// Botón "Opinar / reportar falla" (panel y LocalProCut) y errores del navegador que se reportan solos
Route::post('/opinion', [\App\Http\Controllers\opinionController::class, 'guardar'])->middleware('throttle:6,1')->name('opinion.guardar');
Route::post('/opinion/error', [\App\Http\Controllers\opinionController::class, 'error'])->middleware('throttle:20,1')->name('opinion.error');
// Contador de LocalProCut (visitas, qué hace cada persona, si comparte, instala o se registra)
Route::post('/cut/visita', [\App\Http\Controllers\cutVisitasController::class, 'visita'])->middleware('throttle:20,1')->name('cut.visita');
Route::post('/cut/evento', [\App\Http\Controllers\cutVisitasController::class, 'evento'])->middleware('throttle:60,1')->name('cut.evento');
Route::get('/cut/marca', [\App\Http\Controllers\cutMarcaController::class, 'datos'])->middleware('throttle:30,1')->name('cut.marca');
Route::post('/visita/latido', [\App\Http\Middleware\ContarVisita::class, 'latido'])->middleware('throttle:10,1')->name('visita.latido');
Route::get('/opinion/mias', [\App\Http\Controllers\opinionController::class, 'mias'])->middleware(['auth', 'throttle:30,1'])->name('opinion.mias');
Route::get('/360', [\App\Http\Controllers\giro360Controller::class, 'index'])->name('giro360');
Route::view('/360/audio', 'giro360.audio')->name('giro360.audio');
Route::view('/360/avanzado', 'giro360.avanzado')->name('giro360.avanzado');
Route::post('/360/cliente', [\App\Http\Controllers\giro360Controller::class, 'guardar'])->middleware('throttle:120,1')->name('giro360.cliente');
Route::post('/360/codigo', [\App\Http\Controllers\giro360Controller::class, 'codigo'])->middleware('throttle:40,1')->name('giro360.codigo');
Route::middleware('auth')->group(function () {
    Route::get('/mi-360', [\App\Http\Controllers\giro360Controller::class, 'mis'])->name('giro360.mis');
    Route::get('/mi-360/exportar', [\App\Http\Controllers\giro360Controller::class, 'misExportar'])->name('giro360.mis.exportar');
});
Route::get('/360/e/{token}', [\App\Http\Controllers\evento360Controller::class, 'publico'])->where('token', '[a-z0-9]{8,16}')->name('giro360.evento');
Route::get('/360/logos', [\App\Http\Controllers\giro360Controller::class, 'logos'])->middleware('throttle:120,1')->name('giro360.logos');
Route::middleware(['auth', \App\Http\Middleware\Puede360::class])->group(function () {
    Route::post('/360/logos', [\App\Http\Controllers\giro360Controller::class, 'subirLogo'])->name('giro360.logos.subir');
    Route::post('/360/logos/{id}/borrar', [\App\Http\Controllers\giro360Controller::class, 'borrarLogo'])->where('id', '[a-z0-9]{10}')->name('giro360.logos.borrar');
    Route::post('/360/canciones', [\App\Http\Controllers\giro360Controller::class, 'subirCancion'])->name('giro360.canciones.subir');
    Route::post('/360/canciones/{id}/borrar', [\App\Http\Controllers\giro360Controller::class, 'borrarCancion'])->where('id', '[a-z0-9]{10}')->name('giro360.canciones.borrar');
});
// Mis enlaces: página tipo Linktree de cada negocio (localproo.com/@negocio)
Route::get('/@{slug}', [\App\Http\Controllers\enlacesController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('enlaces.publico');
Route::get('/@{slug}/ir/{enlace}', [\App\Http\Controllers\enlacesController::class, 'ir'])->where(['slug' => '[a-z0-9-]+', 'enlace' => '[0-9]+'])->middleware('throttle:120,1')->name('enlaces.ir');
Route::get('/l/{slug}', fn (string $slug) => redirect('/@' . $slug, 301))->where('slug', '[a-z0-9-]+');
// Consultorios: el paciente pide su cita en línea, confirma o cancela con el enlace del recordatorio y ve su portal (sin clave)
Route::controller(\App\Http\Controllers\citasPublicasController::class)->group(function () {
    Route::get('/citas/{slug}', 'show')->where('slug', '[a-z0-9-]+')->name('citas.publica');
    Route::get('/citas/{slug}/horas', 'horas')->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1')->name('citas.horas');
    Route::post('/citas/{slug}', 'store')->where('slug', '[a-z0-9-]+')->middleware('throttle:6,1')->name('citas.store');
    Route::get('/cita/{token}', 'confirmar')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('citas.confirmar');
    Route::post('/cita/{token}', 'responder')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('citas.responder');
    Route::get('/paciente/{token}', 'portal')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('paciente.portal');
    Route::get('/paciente/{token}/plan/{plan}', 'portalPlan')->where('token', '[A-Za-z0-9]{40}')->whereNumber('plan')->middleware('throttle:60,1')->name('paciente.plan');
    Route::get('/paciente/{token}/consentimiento/{id}', 'portalConsentimiento')->where('token', '[A-Za-z0-9]{40}')->whereNumber('id')->middleware('throttle:60,1')->name('paciente.consentimiento');
});

// Blog público (artículos para compartir con negocios y asesores)
Route::get('/donaciones', fn () => redirect('/blog/navidad-localproo-ayudas-para-los-ninos-de-pasto'))->name('donaciones');
// Todas las funciones de LocalProo explicadas con calma (página pública para Google)
Route::get('/funciones', fn () => view('funciones'))->name('funciones');
Route::get('/planes', fn () => view('precios'))->name('precios'); // Gratis o Pro
// Página para ferreterías, con sus videos e imágenes para compartir (?asesor=LCP-00012 deja el registro a nombre del asesor)
Route::view('/ferreterias', 'ferreterias')->name('ferreterias');
Route::view('/anunciar-pagos', 'pagos-voz.manual')->name('pagos-voz.manual'); // Pagos en voz: página pública con el manual
Route::redirect('/ferreteria', '/ferreterias', 301);
Route::get('/blog', fn () => view('blog.index', ['articulos' => config('blog')]))->name('blog.index');
// Páginas del blog por tipo de cliente (contadores, funerarias, negocios): atraen búsquedas y llevan al registro con el tipo elegido
Route::get('/blog/para/{rol}', function (string $rol) {
    $r = config('blog_roles.' . $rol);
    abort_unless($r, 404);
    $articulos = collect(config('blog'))->filter(fn ($a) => ($a['rol'] ?? 'negocios') === $rol)->all();
    return view('blog.rol', ['r' => $r, 'rolKey' => $rol, 'articulos' => $articulos]);
})->where('rol', '[a-z]+')->name('blog.rol');
// El artículo del QR se cambió por el del código de barras (19/10/2026)
Route::permanentRedirect('/blog/codigo-qr-para-negocios-escanee-con-el-celular', '/blog/codigo-de-barras-escanee-con-el-celular');
Route::get('/blog/{slug}', function (string $slug) {
    $a = config('blog.' . $slug);
    abort_unless($a, 404);
    return view('blog.' . $slug, ['a' => $a, 'slug' => $slug]);
})->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::post('/webhooks/meta', [metaWebhookController::class, 'evento'])->middleware('throttle:6000,1'); // cada mensaje masivo trae 3 avisos (enviado, entregado, leído)
// Enlace de pago de un negocio (firmado): lo usa el dueño o su asesor para pagar el plan con Wompi sin entrar al sistema
Route::get('/pagar/retorno', [pagarController::class, 'retorno'])->name('pagar.retorno');
// Comprobante de pago del plan (firmado): soporte para el contador con la vigencia del servicio (p. ej. un año)
Route::get('/comprobante-plan/{pago}', [pagarController::class, 'comprobante'])->whereNumber('pago')->middleware(['signed:relative', 'throttle:60,1'])->name('pagar.comprobante');
// Estado de un separado para el cliente (enlace firmado que se envía por WhatsApp)
Route::get('/cotizacion/{cotizacion}', [\App\Http\Controllers\cotizacionController::class, 'publica'])->whereNumber('cotizacion')->middleware(['signed:relative', 'throttle:60,1'])->name('cotizaciones.publica');
Route::get('/mi-separado/{separado}', [separadoController::class, 'publico'])->whereNumber('separado')->middleware('signed:relative')->name('separados.publico');
// Estado de cuenta de un cliente con créditos (enlace firmado que se envía por WhatsApp)
Route::get('/mi-cuenta/{cliente}', [\App\Http\Controllers\creditoController::class, 'publico'])->whereNumber('cliente')->middleware(['signed:relative', 'throttle:60,1'])->name('creditos.publico');
Route::get('/pagar/{tienda}', [pagarController::class, 'show'])->whereNumber('tienda')->middleware('signed:relative')->name('pagar.show');
Route::post('/pagar/{tienda}/{plan}', [pagarController::class, 'ir'])->whereNumber(['tienda', 'plan'])->middleware(['signed:relative', 'throttle:10,1'])->name('pagar.ir');
Route::get('/factura/{venta}', [posController::class, 'facturaPublica'])->name('factura.publica');
// Factura de ejemplo con datos inventados (para que los asesores muestren cómo queda)
Route::get('/ejemplo/factura', [\App\Http\Controllers\asesorEjemplosController::class, 'factura'])->middleware('throttle:60,1')->name('ejemplo.factura');
// Enlace de un asesor: el negocio que se inscribe queda en su red
Route::get('/r/{codigo}', [registroController::class, 'referido'])->where('codigo', '[A-Za-z0-9\-]+')->name('referido');

// Enlace para sumar asesores a la red: se inscribe, hace un curso corto y al aprobarlo queda como asesor
Route::get('/unete/{codigo}', [aspiranteController::class, 'form'])->where('codigo', '[A-Za-z0-9\-]+')->name('unete.form');
Route::post('/unete/{codigo}', [aspiranteController::class, 'store'])->where('codigo', '[A-Za-z0-9\-]+')->middleware('throttle:5,1');

// 2026-12-21 (Jhoset): vacante de asesor comercial para publicar en redes; Mía atiende ahí mismo. /empleo y /vacantes llevan a la misma.
Route::get('/trabajo', function () {
    // ?desde=fb-empleo-cali: de qué grupo o publicación llegó (queda en Visitas, en el prospecto y en la inscripción)
    $d = (string) request()->query('desde', '');
    if (preg_match('/^[a-z0-9\-]{2,50}$/', $d)) session(['origen_trabajo' => $d]);
    $o = \App\Http\Controllers\AsistenteController::origenTrabajo();

    return view('asesores.trabajo', ['c' => \App\Support\Comisiones::valores('COP'), 'unete' => url('/unete/' . \App\Models\Asesor::CODIGO_LOCALPRO) . '?desde=' . ($o === 'mia' ? 'pagina-trabajo' : $o)]);
})->middleware('throttle:120,1')->name('trabajo');
Route::get('/vacantes', fn () => redirect()->route('trabajo', request()->only('desde')));
Route::get('/empleo', fn () => redirect()->route('trabajo', request()->only('desde')));
// Enlace corto para que Mía atienda a cualquiera: localproo.com/mia
Route::get('/mia', fn () => redirect(url('/') . '?mia'))->name('mia');

// Curso básico del aspirante a asesor y su certificado
Route::middleware('auth')->prefix('curso')->name('curso.')->group(function () {
    Route::get('/', [cursoController::class, 'index'])->name('index');
    Route::get('/leccion/{n}', [cursoController::class, 'leccion'])->whereNumber('n')->name('leccion');
    Route::post('/leccion/{n}', [cursoController::class, 'completar'])->whereNumber('n')->name('completar');
    Route::get('/examen', [cursoController::class, 'examen'])->name('examen');
    Route::post('/examen', [cursoController::class, 'calificar'])->middleware('throttle:20,1')->name('calificar');
    Route::get('/resultado', [cursoController::class, 'resultado'])->name('resultado');
    Route::get('/certificado', [cursoController::class, 'certificado'])->name('certificado');
    Route::post('/reiniciar', [cursoController::class, 'reiniciar'])->name('reiniciar');
});
// Resultado de la prueba básica que el aspirante le comparte a su reclutador (código del asesor, ej. LCP-00012)
Route::get('/prueba/{codigo}', [cursoController::class, 'verPrueba'])->where('codigo', '[A-Za-z0-9\-]+')->name('prueba.ver');
// El código siempre empieza con letra (CERT-00001); así no se cruza con /certificado/{nivel} del panel
Route::get('/certificado/{codigo}', [cursoController::class, 'verificar'])->where('codigo', '[A-Za-z][A-Za-z0-9\-]*')->name('certificado.verificar');

// Verificación pública de la constancia de experiencia del asesor (enlace firmado del QR)
Route::get('/constancia/{codigo}', [\App\Http\Controllers\asesorCertificadosController::class, 'verificar'])->where('codigo', '[A-Za-z0-9\-]+')->name('constancia.verificar');

// ===== Panel de la red comercial (asesores y líderes) =====
Route::middleware(['auth', 'asesor'])->prefix('asesor')->name('asesor.')->group(function () {
    Route::get('/', [asesorPanelController::class, 'index'])->name('index');
    Route::get('/red', [asesorPanelController::class, 'red'])->name('red');
    Route::post('/negocio-gratis', [asesorPanelController::class, 'negocioGratis'])->middleware('throttle:10,1')->name('negocio.gratis');
    Route::get('/comisiones', [asesorPanelController::class, 'comisiones'])->name('comisiones');
    Route::get('/vender', [\App\Http\Controllers\asesorVenderController::class, 'index'])->name('vender');
    Route::get('/estados', [\App\Http\Controllers\asesorVenderController::class, 'imagenes'])->name('estados');
    // Certificados: curso básico + constancia de experiencia en PDF (pide mínimo 2 cursos de Aprende)
    Route::get('/certificados', [\App\Http\Controllers\asesorCertificadosController::class, 'index'])->name('certificados');
    Route::get('/certificados/constancia', [\App\Http\Controllers\asesorCertificadosController::class, 'constancia'])->name('certificados.constancia');
    Route::post('/aspirantes/{aspirante}', [aspiranteController::class, 'decidir'])->name('aspirantes.decidir');
    Route::post('/equipo/{aspirante}/desactivar', [aspiranteController::class, 'desactivar'])->name('equipo.desactivar');
});
// Mi cuenta (todos los usuarios): datos y clave
Route::middleware('auth')->group(function () {
    Route::get('/cuenta', [cuentaController::class, 'edit'])->name('cuenta.edit');
    // Campanita de notificaciones: al abrirla se marcan como vistas (se apaga el número rojo)
    Route::post('/notificaciones/vistas', function () { \App\Support\Notificaciones::marcarVistas(auth()->user()); return response()->noContent(); })->name('notificaciones.vistas');
    Route::put('/cuenta', [cuentaController::class, 'update'])->name('cuenta.update');
});
// Simulador de ganancias para reclutar: solo asesores, líderes y el administrador
Route::middleware('auth')->get('/asesor/simulador', [unirseController::class, 'index'])->name('asesor.simulador');
Route::middleware('auth')->get('/asesor/contactos', [\App\Http\Controllers\asesorContactosController::class, 'index'])->name('asesor.contactos');
Route::middleware('auth')->post('/asesor/contactos', [\App\Http\Controllers\asesorContactosController::class, 'subir'])->name('asesor.contactos.subir');
Route::middleware('auth')->post('/asesor/contactos/{contacto}/marcar', [\App\Http\Controllers\asesorContactosController::class, 'marcar'])->whereNumber('contacto')->name('asesor.contactos.marcar');
Route::middleware('auth')->post('/asesor/contactos/compartir', [\App\Http\Controllers\asesorContactosController::class, 'compartir'])->name('asesor.contactos.compartir');
Route::middleware('auth')->post('/asesor/contactos/lider/{contacto}/marcar', [\App\Http\Controllers\asesorContactosController::class, 'marcarLider'])->whereNumber('contacto')->name('asesor.contactos.lider.marcar');
Route::middleware('auth')->post('/asesor/contactos/red/{contacto}/marcar', [\App\Http\Controllers\asesorContactosController::class, 'marcarRed'])->whereNumber('contacto')->name('asesor.contactos.red.marcar');
Route::middleware('auth')->get('/asesor/capacitacion', [unirseController::class, 'capacitacion'])->name('asesor.capacitacion');
Route::middleware('auth')->get('/asesor/ejemplos', [\App\Http\Controllers\asesorEjemplosController::class, 'index'])->name('asesor.ejemplos');

// ===== Asistente de configuración de la tienda nueva =====
Route::middleware(['auth', 'tienda:asistente'])->prefix('bienvenida')->name('bienvenida.')->group(function () {
    Route::get('/', [bienvenidaController::class, 'index'])->name('index');
    Route::post('/negocio', [bienvenidaController::class, 'negocio'])->name('negocio');
    Route::post('/productos', [bienvenidaController::class, 'productos'])->name('productos');
    Route::post('/cobro', [bienvenidaController::class, 'cobro'])->name('cobro');
    Route::get('/paso/{paso}', [bienvenidaController::class, 'irAPaso'])->whereNumber('paso')->name('paso');
});

// ===== Instituto / academia =====
Route::middleware(['auth', 'tienda', 'instituto'])->prefix('instituto')->name('instituto.')->controller(\App\Http\Controllers\institutoController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('/programas', 'programas')->name('programas');
    Route::post('/programas', 'programaGuardar')->name('programas.store');
    Route::post('/programas/ejemplo', 'programasEjemplo')->name('programas.ejemplo');
    Route::put('/programas/{programa}', 'programaGuardar')->name('programas.update');
    Route::get('/estudiantes', 'estudiantes')->name('estudiantes');
    Route::get('/inscripcion', 'inscripcion')->name('inscripcion');
    Route::post('/estudiantes', 'estudianteGuardar')->name('estudiantes.store');
    Route::get('/estudiantes/{estudiante}', 'estudiante')->name('estudiante');
    Route::get('/estudiantes/{estudiante}/editar', 'inscripcion')->name('estudiante.editar');
    Route::put('/estudiantes/{estudiante}', 'estudianteGuardar')->name('estudiantes.update');
    Route::post('/estudiantes/{estudiante}/estado', 'estadoGuardar')->name('estudiante.estado');
    Route::get('/estudiantes/{estudiante}/formato-inscripcion', 'formatoInscripcion')->name('formato.inscripcion');
    Route::get('/estudiantes/{estudiante}/matricula', 'matricula')->name('matricula');
    Route::post('/estudiantes/{estudiante}/matricula', 'matriculaGuardar')->name('matricula.store');
    Route::post('/estudiantes/{estudiante}/cobro', 'cargoGuardar')->name('cargo.store');
    Route::post('/estudiantes/{estudiante}/pago', 'pagoGuardar')->name('pago.store');
    Route::get('/matriculas/{matricula}/formato', 'formatoMatricula')->name('formato.matricula');
    Route::post('/matriculas/{matricula}/anular', 'matriculaAnular')->name('matricula.anular');
    Route::post('/cobros/{cargo}/anular', 'cargoAnular')->name('cargo.anular');
    Route::get('/pagos', 'pagos')->name('pagos');
    Route::get('/pagos/{pago}', 'recibo')->name('recibo');
    Route::post('/pagos/{pago}/anular', 'pagoAnular')->name('pago.anular');
    Route::get('/cartera', 'cartera')->name('cartera');
    Route::post('/configuracion', 'config')->name('config');
});

// ===== Administración de conjuntos residenciales =====
Route::middleware(['auth', 'tienda', 'conjunto'])->prefix('conjunto')->name('conjunto.')->controller(conjuntoController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('/unidades', 'unidades')->name('unidades');
    Route::post('/unidades', 'unidadGuardar')->name('unidades.store');
    Route::post('/unidades/lote', 'unidadesLote')->name('unidades.lote');
    Route::get('/unidades/{unidad}', 'unidad')->name('unidad');
    Route::put('/unidades/{unidad}', 'unidadGuardar')->name('unidades.update');
    Route::post('/unidades/{unidad}/pago', 'pagoGuardar')->name('pago.store');
    Route::get('/cobros', 'cobros')->name('cobros');
    Route::post('/cobros/mes', 'generarMes')->name('cobros.mes');
    Route::post('/cobros/especial', 'cargoEspecial')->name('cobros.especial');
    Route::post('/cobros/intereses', 'generarIntereses')->name('cobros.intereses');
    Route::post('/cobros/{cargo}/anular', 'cargoAnular')->name('cobros.anular');
    Route::get('/pagos', 'pagos')->name('pagos');
    Route::get('/pagos/{pago}', 'recibo')->name('recibo');
    Route::post('/pagos/{pago}/anular', 'pagoAnular')->name('pago.anular');
    Route::get('/cartera', 'cartera')->name('cartera');
    Route::get('/gastos', 'gastos')->name('gastos');
    Route::post('/gastos', 'gastoGuardar')->name('gastos.store');
    Route::delete('/gastos/{gasto}', 'gastoBorrar')->name('gastos.destroy');
    Route::get('/comunicados', 'comunicados')->name('comunicados');
    Route::post('/comunicados', 'comunicadoGuardar')->name('comunicados.store');
    Route::get('/pqrs', 'pqrs')->name('pqrs');
    Route::post('/pqrs', 'pqrsGuardar')->name('pqrs.store');
    Route::put('/pqrs/{pqrs}', 'pqrsGuardar')->name('pqrs.update');
    Route::get('/reservas', 'reservas')->name('reservas');
    Route::post('/reservas', 'reservaGuardar')->name('reservas.store');
    Route::post('/reservas/{reserva}/cancelar', 'reservaCancelar')->name('reservas.cancelar');
    Route::post('/configuracion', 'config')->name('config');
});

// ===== Consultorio (salud particular): pacientes, agenda e historia clínica =====
Route::middleware(['auth', 'tienda'])->prefix('consultorio')->name('consultorio.')->controller(\App\Http\Controllers\consultorioController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');
    Route::get('/agenda', 'agenda')->name('agenda');
    Route::post('/citas', 'citaGuardar')->name('citas.store');
    Route::put('/citas/{cita}', 'citaGuardar')->whereNumber('cita')->name('citas.update');
    Route::post('/citas/{cita}/estado', 'citaEstado')->whereNumber('cita')->name('citas.estado');
    Route::get('/pacientes', 'pacientes')->name('pacientes');
    Route::get('/pacientes/nuevo', 'pacienteForm')->name('pacientes.create');
    Route::post('/pacientes', 'pacienteGuardar')->name('pacientes.store');
    Route::get('/pacientes/{paciente}', 'paciente')->whereNumber('paciente')->name('paciente');
    Route::get('/pacientes/{paciente}/editar', 'pacienteForm')->whereNumber('paciente')->name('pacientes.edit');
    Route::put('/pacientes/{paciente}', 'pacienteGuardar')->whereNumber('paciente')->name('pacientes.update');
    Route::delete('/pacientes/{paciente}', 'pacienteBorrar')->whereNumber('paciente')->name('pacientes.destroy');
    Route::post('/pacientes/{paciente}/atencion', 'atencionNueva')->whereNumber('paciente')->name('atencion.nueva');
    Route::get('/pacientes/{paciente}/historia', 'historiaCompleta')->whereNumber('paciente')->name('historia');
    Route::get('/atenciones/{atencion}', 'atencion')->whereNumber('atencion')->name('atencion');
    Route::put('/atenciones/{atencion}', 'atencionGuardar')->whereNumber('atencion')->name('atencion.guardar');
    Route::post('/atenciones/{atencion}/cerrar', 'atencionCerrar')->whereNumber('atencion')->name('atencion.cerrar');
    Route::post('/atenciones/{atencion}/nota', 'atencionNota')->whereNumber('atencion')->name('atencion.nota');
    Route::get('/atenciones/{atencion}/imprimir', 'imprimir')->whereNumber('atencion')->name('atencion.imprimir');
    Route::get('/cie10', 'cie')->name('cie');
    Route::get('/configuracion', 'configuracion')->name('configuracion');
    Route::post('/configuracion', 'configuracionGuardar')->name('configuracion.guardar');
});

// ===== Consultorio odontológico: odontograma, planes de tratamiento con abonos, consentimientos y radiografías =====
Route::middleware(['auth', 'tienda'])->prefix('consultorio')->name('odonto.')->controller(\App\Http\Controllers\odontologiaController::class)->group(function () {
    Route::get('/pacientes/{paciente}/odontograma', 'odontograma')->whereNumber('paciente')->name('odontograma');
    Route::post('/pacientes/{paciente}/odontograma', 'odontogramaGuardar')->whereNumber('paciente')->name('odontograma.guardar');
    Route::post('/odontogramas/{odontograma}/plan', 'odontogramaPlan')->whereNumber('odontograma')->name('odontograma.plan');
    Route::get('/tratamientos', 'tratamientos')->name('tratamientos');
    Route::post('/pacientes/{paciente}/tratamientos', 'planCrear')->whereNumber('paciente')->name('plan.crear');
    Route::get('/tratamientos/{plan}', 'plan')->whereNumber('plan')->name('plan');
    Route::put('/tratamientos/{plan}', 'planGuardar')->whereNumber('plan')->name('plan.guardar');
    Route::get('/tratamientos/{plan}/presupuesto', 'presupuesto')->whereNumber('plan')->name('plan.presupuesto');
    Route::post('/tratamientos/{plan}/items', 'itemGuardar')->whereNumber('plan')->name('item.store');
    Route::put('/tratamientos/{plan}/items/{item}', 'itemGuardar')->whereNumber(['plan', 'item'])->name('item.update');
    Route::delete('/tratamientos/{plan}/items/{item}', 'itemBorrar')->whereNumber(['plan', 'item'])->name('item.destroy');
    Route::post('/tratamientos/{plan}/items/{item}/hecho', 'itemHecho')->whereNumber(['plan', 'item'])->name('item.hecho');
    Route::post('/tratamientos/{plan}/abonos', 'abono')->whereNumber('plan')->name('abono');
    Route::get('/abonos-tratamiento/{abono}/recibo', 'recibo')->whereNumber('abono')->name('abono.recibo');
    Route::get('/pacientes/{paciente}/consentimientos/nuevo', 'consentimientoNuevo')->whereNumber('paciente')->name('consentimiento.nuevo');
    Route::post('/pacientes/{paciente}/consentimientos', 'consentimientoGuardar')->whereNumber('paciente')->name('consentimiento.guardar');
    Route::get('/consentimientos/{consentimiento}', 'consentimiento')->whereNumber('consentimiento')->name('consentimiento');
    Route::post('/pacientes/{paciente}/adjuntos', 'adjuntoSubir')->whereNumber('paciente')->name('adjunto.subir');
    Route::get('/adjuntos/{adjunto}', 'adjunto')->whereNumber('adjunto')->name('adjunto');
    Route::delete('/adjuntos/{adjunto}', 'adjuntoBorrar')->whereNumber('adjunto')->name('adjunto.borrar');
    Route::post('/tratamientos/{plan}/controles', 'controlGuardar')->whereNumber('plan')->name('control.guardar');
    Route::get('/pacientes/{paciente}/periodontograma', 'periodontograma')->whereNumber('paciente')->name('perio');
    Route::post('/pacientes/{paciente}/periodontograma', 'periodontogramaGuardar')->whereNumber('paciente')->name('perio.guardar');
    Route::get('/laboratorio', 'laboratorio')->name('laboratorio');
    Route::post('/laboratorio', 'laboratorioGuardar')->name('laboratorio.guardar');
    Route::post('/laboratorio/{orden}/estado', 'laboratorioEstado')->whereNumber('orden')->name('laboratorio.estado');
    Route::get('/insumos', 'insumos')->name('insumos');
    Route::post('/insumos', 'insumoGuardar')->name('insumo.guardar');
    Route::delete('/insumos/{insumo}', 'insumoBorrar')->whereNumber('insumo')->name('insumo.borrar');
    Route::get('/comisiones', 'comisiones')->name('comisiones');
    Route::post('/comisiones', 'comisionesGuardar')->name('comisiones.guardar');
    Route::get('/indicadores', 'indicadores')->name('indicadores');
});

// ===== Pantallas de la tienda =====
// "Aprende LocalPro": cursos para el dueño, su equipo y los asesores
Route::middleware('auth')->prefix('aprende')->name('aprende.')->group(function () {
    Route::get('/', [\App\Http\Controllers\academiaController::class, 'index'])->name('index');
    Route::get('/{curso}', [\App\Http\Controllers\academiaController::class, 'curso'])->where('curso', '[a-z0-9-]+')->name('curso');
    Route::post('/{curso}/leccion/{n}', [\App\Http\Controllers\academiaController::class, 'leccion'])->where('curso', '[a-z0-9-]+')->whereNumber('n')->name('leccion');
    Route::post('/{curso}/prueba', [\App\Http\Controllers\academiaController::class, 'prueba'])->where('curso', '[a-z0-9-]+')->middleware('throttle:30,1')->name('prueba');
});

Route::middleware(['auth', 'tienda'])->group(function () {
    // Paso "comparte tu tienda": se marca hecho y abre WhatsApp con el enlace de la tienda en línea
    Route::get('/compartir-tienda', function () {
        $t = \App\Support\TiendaActual::tienda();
        \App\Models\Ajuste::guardar('t' . $t->id . '_compartio', now()->toDateTimeString());
        $msg = '¡Hola! 👋 Le comparto la página de ' . $t->nombre . ': vea nuestros productos y compre por WhatsApp 👉 ' . $t->url_catalogo;
        return redirect()->away('https://wa.me/?text=' . rawurlencode($msg));
    })->name('panel.compartir');
    // Paso "comparte tus enlaces": se marca hecho y abre WhatsApp con la página de Mis enlaces (localproo.com/@negocio)
    Route::get('/compartir-enlaces', function () {
        $t = \App\Support\TiendaActual::tienda();
        abort_unless($t->enlaces_activo && $t->slug, 404);
        \App\Models\Ajuste::guardar('t' . $t->id . '_compartio_enlaces', now()->toDateTimeString());
        $msg = '¡Hola! 👋 Aquí están todas las redes y enlaces de ' . $t->nombre . ' en un solo lugar: síganos y escríbanos 👉 ' . route('enlaces.publico', $t->slug);
        return redirect()->away('https://wa.me/?text=' . rawurlencode($msg));
    })->name('panel.compartirEnlaces');
    Route::get('/certificado/{nivel}', function (int $nivel) {
        $nv = \App\Support\Niveles::calcular();
        abort_unless($nivel >= 1 && $nivel <= $nv['logrados'], 404);
        return view('panel.certificado', ['nivel' => $nivel, 'tienda' => $nv['tienda'], 'nombre' => \App\Support\Niveles::nombre($nivel)]);
    })->whereNumber('nivel')->name('panel.certificado');
    Route::post('/equipo/{user}/meta', [\App\Http\Controllers\metaController::class, 'guardar'])->name('equipo.meta');

    // Importar productos desde Excel (va antes de productos/{producto})
    Route::get('/productos/importar', [importarController::class, 'index'])->name('productos.importar');
    Route::get('/productos/importar/plantilla', [importarController::class, 'plantilla'])->name('productos.importar.plantilla');
    Route::post('/productos/importar', [importarController::class, 'subir'])->name('productos.importar.subir');
    Route::get('/productos/importar/revisar', [importarController::class, 'revisar'])->name('productos.importar.revisar');
    Route::post('/productos/importar/confirmar', [importarController::class, 'confirmar'])->name('productos.importar.confirmar');
    Route::post('/productos/importar/cancelar', [importarController::class, 'cancelar'])->name('productos.importar.cancelar');
    Route::post('/productos/importar/equipo', [importarController::class, 'solicitar'])->name('productos.importar.solicitar');

    Route::get('/clientes/importar', [importarClientesController::class, 'index'])->name('clientes.importar');
    Route::get('/vender-mas', [\App\Http\Controllers\venderMasController::class, 'index'])->name('vender.index');
    Route::get('/clientes/contactar', [\App\Http\Controllers\contactarController::class, 'index'])->name('clientes.contactar');
    Route::post('/clientes/contactar/mas', [\App\Http\Controllers\contactarController::class, 'mas'])->name('clientes.contactar.mas');
    Route::post('/clientes/contactar/compartir', [\App\Http\Controllers\contactarController::class, 'compartir'])->name('clientes.contactar.compartir');
    Route::post('/clientes/contactar/ajustes', [\App\Http\Controllers\contactarController::class, 'ajustes'])->name('clientes.contactar.ajustes');
    Route::post('/clientes/{cliente}/contactado', [\App\Http\Controllers\contactarController::class, 'marcar'])->whereNumber('cliente')->name('clientes.contactado');
    Route::get('/clientes/{cliente}/contactado', [\App\Http\Controllers\contactarController::class, 'revisar'])->whereNumber('cliente')->name('clientes.contactado.revisar');
    Route::get('/clientes/crear-base', [importarClientesController::class, 'contactos'])->name('clientes.contactos');
    Route::get('/clientes/importar/plantilla', [importarClientesController::class, 'plantilla'])->name('clientes.importar.plantilla');
    Route::post('/clientes/importar', [importarClientesController::class, 'subir'])->name('clientes.importar.subir');
    Route::get('/clientes/importar/revisar', [importarClientesController::class, 'revisar'])->name('clientes.importar.revisar');
    Route::post('/clientes/importar/confirmar', [importarClientesController::class, 'confirmar'])->name('clientes.importar.confirmar');
    Route::post('/clientes/importar/cancelar', [importarClientesController::class, 'cancelar'])->name('clientes.importar.cancelar');

    // Permisos extra de cada vendedor (los da el dueño)
    Route::get('/users/{user}/permisos', [userController::class, 'permisos'])->whereNumber('user')->name('users.permisos');
    Route::put('/users/{user}/permisos', [userController::class, 'guardarPermisos'])->whereNumber('user')->name('users.permisos.guardar');
    Route::post('/users/{user}/compartir-accesos', [userController::class, 'compartirAccesos'])->whereNumber('user')->middleware('throttle:20,1')->name('users.compartir');

    Route::post('/productos/{producto}/disponible', [ProductoController::class, 'disponible'])->whereNumber('producto')->name('productos.disponible');
    Route::delete('/productos/{producto}/eliminar', [ProductoController::class, 'eliminar'])->whereNumber('producto')->name('productos.eliminar');
    Route::delete('/categorias/{categoria}/eliminar', [categoriaController::class, 'eliminar'])->whereNumber('categoria')->name('categorias.eliminar');
    // Importar proveedores desde Excel, CSV u hoja de Google (mismo importador inteligente de clientes)
    Route::get('/proveedores/importar', [\App\Http\Controllers\importarProveedoresController::class, 'index'])->name('proveedores.importar');
    Route::get('/proveedores/importar/plantilla', [\App\Http\Controllers\importarProveedoresController::class, 'plantilla'])->name('proveedores.importar.plantilla');
    Route::post('/proveedores/importar', [\App\Http\Controllers\importarProveedoresController::class, 'subir'])->name('proveedores.importar.subir');
    Route::get('/proveedores/importar/revisar', [\App\Http\Controllers\importarProveedoresController::class, 'revisar'])->name('proveedores.importar.revisar');
    Route::post('/proveedores/importar/confirmar', [\App\Http\Controllers\importarProveedoresController::class, 'confirmar'])->name('proveedores.importar.confirmar');
    Route::post('/proveedores/importar/cancelar', [\App\Http\Controllers\importarProveedoresController::class, 'cancelar'])->name('proveedores.importar.cancelar');
    Route::resources([
        'categorias' => categoriaController::class,
        'productos' => ProductoController::class,
        'clientes' => clienteController::class,
        'proveedores' => proveedorController::class,
        'users' => userController::class,
        'profile' => profileController::class,
    ]);

    // POS
    Route::get('/pos', [posController::class, 'index'])->name('pos.index');
    Route::get('/separados', [separadoController::class, 'index'])->name('separados.index');
    Route::get('/egresos', [\App\Http\Controllers\egresoController::class, 'index'])->name('egresos.index');
    Route::get('/egresos/imprimir', [\App\Http\Controllers\egresoController::class, 'imprimir'])->name('egresos.imprimir');
    Route::get('/egresos/exportar', [\App\Http\Controllers\egresoController::class, 'exportar'])->name('egresos.exportar');
    Route::post('/egresos', [\App\Http\Controllers\egresoController::class, 'store'])->middleware('throttle:30,1')->name('egresos.store');
    Route::put('/egresos/{egreso}', [\App\Http\Controllers\egresoController::class, 'update'])->whereNumber('egreso')->middleware('throttle:30,1')->name('egresos.update');
    Route::delete('/egresos/{egreso}', [\App\Http\Controllers\egresoController::class, 'destroy'])->whereNumber('egreso')->name('egresos.destroy');

    // Alquileres: servicios que el negocio pone en alquiler
    Route::get('/alquileres', [alquilerController::class, 'index'])->name('alquileres.index');
    Route::get('/alquileres/nuevo', [alquilerController::class, 'create'])->name('alquileres.create');
    Route::post('/alquileres', [alquilerController::class, 'store'])->name('alquileres.store');
    Route::get('/alquileres/{alquiler}/editar', [alquilerController::class, 'edit'])->whereNumber('alquiler')->name('alquileres.edit');
    Route::get('/alquileres/{alquiler}/360', [\App\Http\Controllers\evento360Controller::class, 'form'])->whereNumber('alquiler')->name('alquileres.e360');
    Route::post('/alquileres/{alquiler}/360', [\App\Http\Controllers\evento360Controller::class, 'guardar'])->whereNumber('alquiler')->name('alquileres.e360.guardar');
    Route::put('/alquileres/{alquiler}', [alquilerController::class, 'update'])->whereNumber('alquiler')->name('alquileres.update');
    Route::post('/alquileres/{alquiler}/cobrar', [alquilerController::class, 'cobrar'])->whereNumber('alquiler')->name('alquileres.cobrar');
    Route::post('/alquileres/{alquiler}/abonar', [alquilerController::class, 'abonar'])->whereNumber('alquiler')->name('alquileres.abonar');
    Route::match(['post', 'put'], '/alquileres/{alquiler}/corregir-pago', [alquilerController::class, 'corregirPago'])->whereNumber('alquiler')->name('alquileres.corregirPago');
    Route::post('/alquileres/{alquiler}/entrega', [alquilerController::class, 'entrega'])->whereNumber('alquiler')->name('alquileres.entrega');
    Route::get('/alquileres/{alquiler}/documento', [alquilerController::class, 'documento'])->whereNumber('alquiler')->name('alquileres.documento');
    Route::post('/alquileres/{alquiler}/estado', [alquilerController::class, 'estado'])->whereNumber('alquiler')->name('alquileres.estado');
    Route::delete('/alquileres/{alquiler}', [alquilerController::class, 'destroy'])->whereNumber('alquiler')->name('alquileres.destroy');

    // Créditos (fiados): quién debe, abonos y recibos. Se fía desde el POS al cobrar
    Route::controller(\App\Http\Controllers\creditoController::class)->prefix('creditos')->name('creditos.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/cliente/{cliente}', 'cuenta')->whereNumber('cliente')->name('cuenta');
        Route::post('/cliente/{cliente}/abonar', 'abonar')->whereNumber('cliente')->middleware('throttle:30,1')->name('abonar');
        Route::get('/abonos/{abono}/recibo', 'recibo')->whereNumber('abono')->name('recibo');
        Route::post('/abonos/{abono}/anular', 'anularAbono')->whereNumber('abono')->name('abonos.anular');
    });

    // Cotizaciones: productos creados o líneas libres, PDF con el logo, enlace por WhatsApp y disponibilidad por fechas
    Route::controller(\App\Http\Controllers\cotizacionController::class)->prefix('cotizaciones')->name('cotizaciones.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nueva', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
        Route::get('/productos', 'productos')->name('productos');
        Route::get('/clientes', 'clientes')->name('clientes');
        Route::get('/disponibilidad', 'disponibilidad')->name('disponibilidad');
        Route::get('/disponibilidad/ver', 'calendario')->name('calendario');
        Route::get('/{cotizacion}', 'show')->whereNumber('cotizacion')->name('show');
        Route::get('/{cotizacion}/editar', 'edit')->whereNumber('cotizacion')->name('edit');
        Route::put('/{cotizacion}', 'update')->whereNumber('cotizacion')->name('update');
        Route::post('/{cotizacion}/estado', 'estado')->whereNumber('cotizacion')->name('estado');
        Route::get('/{cotizacion}/alquiler', 'alquiler')->whereNumber('cotizacion')->name('alquiler');
        Route::get('/{cotizacion}/vender', 'vender')->whereNumber('cotizacion')->name('vender');
        Route::delete('/{cotizacion}', 'destroy')->whereNumber('cotizacion')->name('destroy');
    });

    // Mis redes (Facebook e Instagram)
    Route::get('/mis-redes', [redesController::class, 'index'])->name('redes.index');
    // Creador de contenido que tiene emprendimiento: se le activa todo el sistema y pasa por la bienvenida (tipo de negocio, productos, cobro)
    Route::post('/mi-emprendimiento', function () {
        $t = \App\Support\TiendaActual::tienda();
        abort_unless($t && $t->tipo_negocio === 'creador' && (auth()->user()->hasRole('dueno') || auth()->user()->es_superadmin), 403);
        $t->forceFill(['tipo_negocio' => 'otro', 'onboarding_completo' => false, 'onboarding_paso' => 2, 'menu_oculto' => [], 'catalogo_activo' => true])->save();
        return redirect()->route('bienvenida.index')->with('success', '¡Vamos a montar su emprendimiento! Cuéntenos qué vende.');
    })->name('creador.emprendimiento');
    Route::get('/mis-redes/chats', [redesController::class, 'lista'])->name('redes.lista');
    Route::get('/mis-redes/chats/{conversacion}', [redesController::class, 'mensajes'])->whereNumber('conversacion')->name('redes.mensajes');
    Route::post('/mis-redes/chats/{conversacion}/enviar', [redesController::class, 'enviar'])->whereNumber('conversacion')->middleware('throttle:60,1')->name('redes.enviar');
    Route::post('/mis-redes/chats/{conversacion}/etiqueta', [redesController::class, 'etiqueta'])->whereNumber('conversacion')->name('redes.etiqueta');
    Route::post('/mis-redes/chats/{conversacion}/cliente', [redesController::class, 'guardarCliente'])->whereNumber('conversacion')->name('redes.cliente');
    Route::post('/mis-redes/actualizar', [redesController::class, 'sincronizar'])->middleware('throttle:10,1')->name('redes.sincronizar');
    Route::get('/mis-redes/productos', [redesController::class, 'productos'])->name('redes.productos');
    Route::get('/mis-redes/publicar', [redesController::class, 'publicar'])->name('redes.publicar');
    Route::post('/mis-redes/publicar', [redesController::class, 'guardarPublicacion'])->middleware('throttle:20,1')->name('redes.publicar.guardar');
    Route::post('/mis-redes/video', [redesController::class, 'subirVideo'])->middleware('throttle:400,1')->name('redes.video.subir');
    Route::get('/mis-redes/publicaciones/estado', [redesController::class, 'estadoPublicaciones'])->name('redes.publicaciones.estado');
    Route::get('/mis-redes/youtube/conectar', [redesController::class, 'youtubeConectar'])->name('redes.youtube.conectar');
    Route::get('/mis-redes/youtube/retorno', [redesController::class, 'youtubeRetorno'])->name('redes.youtube.retorno');
    Route::post('/mis-redes/publicaciones/{publicacion}/reintentar', [redesController::class, 'reintentar'])->whereNumber('publicacion')->name('redes.reintentar');
    Route::delete('/mis-redes/publicaciones/{publicacion}', [redesController::class, 'borrarPublicacion'])->whereNumber('publicacion')->name('redes.publicacion.borrar');
    // 2026-12-30: Contenido (piezas y reels con la marca y los productos del negocio). Piloto: solo Abril Store
    Route::controller(\App\Http\Controllers\contenidoController::class)->prefix('mis-redes/contenido')->name('contenido.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/marca', 'marca')->middleware('throttle:20,1')->name('marca');
        Route::get('/productos', 'productos')->name('productos');
        Route::get('/mes', 'mesBuscar')->name('mes');
        Route::post('/mes', 'mesGuardar')->middleware('throttle:120,1')->name('mes.guardar');
        Route::post('/crear', 'crear')->middleware('throttle:10,1')->name('crear');
        Route::post('/{pieza}/archivo', 'archivo')->whereNumber('pieza')->middleware('throttle:60,1')->name('archivo');
        Route::post('/{pieza}/texto', 'texto')->whereNumber('pieza')->middleware('throttle:40,1')->name('texto');
        Route::post('/{pieza}/plantilla', 'plantilla')->whereNumber('pieza')->middleware('throttle:40,1')->name('plantilla');
        Route::post('/{pieza}/actualizar', 'actualizar')->whereNumber('pieza')->middleware('throttle:20,1')->name('actualizar');
        Route::post('/{pieza}/estado', 'estado')->whereNumber('pieza')->middleware('throttle:60,1')->name('estado');
        Route::post('/{pieza}/publicar', 'publicar')->whereNumber('pieza')->middleware('throttle:20,1')->name('publicar');
        Route::post('/{pieza}/cancelar', 'cancelar')->whereNumber('pieza')->middleware('throttle:20,1')->name('cancelar');
    });
    Route::get('/mis-redes/cuentas', [redesController::class, 'cuentasVista'])->name('redes.cuentas');
    Route::get('/mis-redes/conectar', [redesController::class, 'conectar'])->name('redes.conectar');
    Route::post('/mis-redes/correo', [redesController::class, 'conectarCorreo'])->middleware('throttle:10,1')->name('redes.correo');
    Route::get('/mis-redes/conectar/retorno', [redesController::class, 'callback'])->name('redes.callback');
    Route::get('/mis-redes/conectar/paginas', [redesController::class, 'elegir'])->name('redes.elegir');
    Route::post('/mis-redes/conectar/paginas', [redesController::class, 'guardarPaginas'])->name('redes.elegir.guardar');
    // WhatsApp masivo por la API oficial de Meta
    Route::controller(\App\Http\Controllers\whatsappController::class)->prefix('mis-redes/whatsapp')->name('whatsapp.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/conectar', 'conectar')->middleware('throttle:10,1')->name('conectar');
        Route::post('/conectar-manual', 'conectarManual')->middleware('throttle:10,1')->name('conectar.manual');
        Route::get('/campanas/nueva', 'campanaNueva')->name('campana.nueva');
        Route::post('/campanas', 'campanaGuardar')->middleware('throttle:20,1')->name('campana.guardar');
        Route::get('/campanas/{campana}', 'campana')->whereNumber('campana')->name('campana');
        Route::post('/campanas/{campana}/enviar', 'campanaEnviar')->whereNumber('campana')->name('campana.enviar');
        Route::post('/campanas/{campana}/pausar', 'campanaPausar')->whereNumber('campana')->name('campana.pausar');
        Route::post('/campanas/{campana}/cancelar', 'campanaCancelar')->whereNumber('campana')->name('campana.cancelar');
        Route::post('/campanas/{campana}/probar', 'campanaProbar')->whereNumber('campana')->middleware('throttle:10,1')->name('campana.probar');
        Route::get('/plantillas', 'plantillas')->name('plantillas');
        Route::post('/plantillas', 'plantillaGuardar')->middleware('throttle:20,1')->name('plantilla.guardar');
        Route::post('/plantillas/actualizar', 'plantillasActualizar')->middleware('throttle:10,1')->name('plantillas.actualizar');
        Route::delete('/plantillas/{plantilla}', 'plantillaBorrar')->whereNumber('plantilla')->name('plantilla.borrar');
        Route::get('/personas', 'personas')->name('personas');
        Route::post('/personas', 'personasGuardar')->middleware('throttle:20,1')->name('personas.guardar');
        Route::post('/personas/{persona}/baja', 'personaBaja')->whereNumber('persona')->name('persona.baja');
    });
    Route::post('/mis-redes/cuentas/{cuenta}/desconectar', [redesController::class, 'desconectar'])->whereNumber('cuenta')->name('redes.desconectar');
    // Tiquetera (restaurantes y cafeterías): almuerzos prepagados
    Route::get('/tiqueteras', [\App\Http\Controllers\tiqueteraController::class, 'index'])->name('tiqueteras.index');
    Route::get('/tiqueteras/nueva', [\App\Http\Controllers\tiqueteraController::class, 'create'])->name('tiqueteras.create');
    Route::post('/tiqueteras', [\App\Http\Controllers\tiqueteraController::class, 'store'])->name('tiqueteras.store');
    Route::get('/tiqueteras/{tiquetera}', [\App\Http\Controllers\tiqueteraController::class, 'show'])->whereNumber('tiquetera')->name('tiqueteras.show');
    Route::post('/tiqueteras/{tiquetera}/usar', [\App\Http\Controllers\tiqueteraController::class, 'usar'])->whereNumber('tiquetera')->name('tiqueteras.usar');
    Route::post('/tiqueteras/usos/{uso}/anular', [\App\Http\Controllers\tiqueteraController::class, 'anularUso'])->whereNumber('uso')->name('tiqueteras.uso.anular');
    Route::get('/separados/nuevo', [separadoController::class, 'create'])->name('separados.create');
    Route::post('/separados', [separadoController::class, 'store'])->name('separados.store');
    Route::get('/separados/{separado}', [separadoController::class, 'show'])->whereNumber('separado')->name('separados.show');
    Route::post('/separados/{separado}/abonar', [separadoController::class, 'abonar'])->whereNumber('separado')->name('separados.abonar');
    Route::post('/separados/{separado}/entregar', [separadoController::class, 'entregar'])->whereNumber('separado')->name('separados.entregar');
    Route::post('/separados/{separado}/cancelar', [separadoController::class, 'cancelar'])->whereNumber('separado')->name('separados.cancelar');
    Route::get('/separados/abonos/{abono}/recibo', [separadoController::class, 'recibo'])->whereNumber('abono')->name('separados.recibo');
    Route::post('/separados/abonos/{abono}/anular', [separadoController::class, 'anularAbono'])->whereNumber('abono')->name('separados.abonos.anular');
    Route::get('/pos/buscar', [posController::class, 'buscar'])->name('pos.buscar');
    Route::post('/pos/ventas', [posController::class, 'store'])->name('pos.store');
    Route::post('/pos/tasa', [posController::class, 'tasa'])->middleware('throttle:30,1')->name('pos.tasa');
    Route::get('/pos/ventas', [posController::class, 'ventas'])->name('pos.ventas');
    Route::get('/pos/ventas/{venta}/ticket', [posController::class, 'ticket'])->name('pos.ticket');
    Route::post('/pos/ventas/{venta}/anular', [posController::class, 'anular'])->name('pos.anular');
    Route::get('/pos/ventas/olvidada', [\App\Http\Controllers\ventaOlvidadaController::class, 'create'])->name('pos.olvidada');
    Route::post('/pos/ventas/olvidada', [\App\Http\Controllers\ventaOlvidadaController::class, 'store'])->name('pos.olvidada.guardar');
    Route::get('/pos/ventas/{venta}/corregir', [\App\Http\Controllers\correccionVentaController::class, 'create'])->name('pos.corregir');
    Route::post('/pos/ventas/{venta}/corregir', [\App\Http\Controllers\correccionVentaController::class, 'store'])->name('pos.corregir.guardar');
    Route::post('/pos/ventas/{venta}/a-separado', [\App\Http\Controllers\correccionVentaController::class, 'pasarASeparado'])->name('pos.a-separado');
    Route::get('/pos/ventas/{venta}/devolucion', [devolucionController::class, 'create'])->name('devoluciones.create');
    Route::post('/pos/ventas/{venta}/devolucion', [devolucionController::class, 'store'])->name('devoluciones.store');
    Route::get('/devoluciones/{devolucion}', [devolucionController::class, 'show'])->name('devoluciones.show');
    Route::post('/devoluciones/{devolucion}/anular', [devolucionController::class, 'anular'])->whereNumber('devolucion')->name('devoluciones.anular');
    Route::get('/pos/clientes', [posController::class, 'clientes'])->name('pos.clientes');
    Route::post('/pos/clientes', [posController::class, 'crearCliente'])->name('pos.clientes.crear');
    Route::post('/pos/clientes/{cliente}/datos', [posController::class, 'actualizarCliente'])->whereNumber('cliente')->name('pos.clientes.datos');
    Route::get('/pos/saldo', [devolucionController::class, 'saldo'])->name('pos.saldo');

    // Caja
    Route::get('/cajas', [cajaController::class, 'index'])->name('cajas.index');
    Route::get('/cajas/abrir', [cajaController::class, 'abrir'])->name('cajas.abrir');
    Route::post('/cajas/abrir', [cajaController::class, 'guardarApertura'])->name('cajas.guardarApertura');
    Route::get('/cajas/actual', [cajaController::class, 'actual'])->name('cajas.actual');
    Route::get('/cajas/cerrar', [cajaController::class, 'cerrar'])->name('cajas.cerrar');
    Route::post('/cajas/cerrar', [cajaController::class, 'guardarCierre'])->name('cajas.guardarCierre');
    Route::post('/cajas/retiro', [cajaController::class, 'retiro'])->middleware('throttle:20,1')->name('cajas.retiro');
    Route::post('/cajas/retiros/{retiro}/anular', [cajaController::class, 'anularRetiro'])->whereNumber('retiro')->name('cajas.retiro.anular');
    Route::post('/cajas/seguridad', [cajaController::class, 'seguridad'])->name('cajas.seguridad');
    Route::get('/cajas/{caja}/cerrar', [cajaController::class, 'cerrarOtra'])->whereNumber('caja')->name('cajas.cerrarOtra');
    Route::post('/cajas/{caja}/cerrar', [cajaController::class, 'guardarCierreOtra'])->whereNumber('caja')->name('cajas.guardarCierreOtra');
    Route::post('/cajas/{caja}/anular', [cajaController::class, 'anular'])->whereNumber('caja')->name('cajas.anular');
    Route::post('/cajas/{caja}/explicar', [cajaController::class, 'explicar'])->whereNumber('caja')->name('cajas.explicar');
    Route::post('/cajas/{caja}/recontar', [cajaController::class, 'recontar'])->whereNumber('caja')->name('cajas.recontar');
    Route::get('/cajas/{caja}', [cajaController::class, 'show'])->name('cajas.show');
    Route::get('/cajas/{caja}/reporte', [cajaController::class, 'reporte'])->name('cajas.reporte');

    // Entradas de mercancía
    Route::resource('entradas', entradaController::class)->only(['index', 'create', 'store', 'show']);

    // Etiquetas con código de barras
    Route::get('/etiquetas', [etiquetaController::class, 'todas'])->name('etiquetas.todas');
    Route::get('/etiquetas/nuevas', [etiquetaController::class, 'nuevas'])->name('etiquetas.nuevas');
    Route::post('/etiquetas/nuevas', [etiquetaController::class, 'generar'])->name('etiquetas.generar');
    Route::get('/etiquetas/nuevas/{lote}', [etiquetaController::class, 'lote'])->where('lote', '[0-9]{12}')->name('etiquetas.lote');
    Route::get('/productos/{producto}/etiquetas', [etiquetaController::class, 'producto'])->name('etiquetas.producto');
    Route::get('/entradas/{entrada}/etiquetas', [etiquetaController::class, 'entrada'])->name('etiquetas.entrada');

    // Inventario, tallas y colores
    Route::get('/inventario', [inventarioController::class, 'index'])->name('inventario.index');
    Route::get('/inventario/movimientos', [inventarioController::class, 'movimientos'])->name('inventario.movimientos');
    // Resumen por talla/categoría/color y conteo físico (sistema vs. bodega)
    Route::get('/inventario/resumen', [\App\Http\Controllers\inventarioConteoController::class, 'resumen'])->name('inventario.resumen');
    Route::get('/inventario/conteos', [\App\Http\Controllers\inventarioConteoController::class, 'index'])->name('inventario.conteos.index');
    Route::post('/inventario/conteos', [\App\Http\Controllers\inventarioConteoController::class, 'store'])->name('inventario.conteos.store');
    Route::get('/inventario/conteos/{conteo}', [\App\Http\Controllers\inventarioConteoController::class, 'show'])->whereNumber('conteo')->name('inventario.conteos.show');
    Route::post('/inventario/conteos/{conteo}/contar', [\App\Http\Controllers\inventarioConteoController::class, 'contar'])->whereNumber('conteo')->middleware('throttle:600,1')->name('inventario.conteos.contar');
    Route::post('/inventario/conteos/{conteo}/aplicar', [\App\Http\Controllers\inventarioConteoController::class, 'aplicar'])->whereNumber('conteo')->name('inventario.conteos.aplicar');
    Route::post('/inventario/conteos/{conteo}/cancelar', [\App\Http\Controllers\inventarioConteoController::class, 'cancelar'])->whereNumber('conteo')->name('inventario.conteos.cancelar');
    Route::get('/productos/{producto}/variantes', [varianteController::class, 'index'])->name('productos.variantes');
    Route::post('/productos/{producto}/variantes', [varianteController::class, 'store'])->name('variantes.store');
    Route::put('/variantes/{variante}', [varianteController::class, 'update'])->name('variantes.update');
    Route::post('/variantes/{variante}/ajustar', [varianteController::class, 'ajustar'])->name('variantes.ajustar');
    Route::delete('/variantes/{variante}', [varianteController::class, 'destroy'])->name('variantes.destroy');

    // Reportes
    Route::get('/reportes', [reporteController::class, 'index'])->name('reportes.index');
    Route::get('/reportes/exportar/{tipo}', [reporteController::class, 'exportar'])->whereIn('tipo', ['ventas', 'productos', 'inventario'])->name('reportes.exportar');

    // Plan de LocalPro
    Route::get('/beneficios', [\App\Http\Controllers\beneficiosController::class, 'index'])->name('beneficios.index');
    // Impresora de tiquetes (papel, ancho, margen, letra y corte)
    Route::get('/impresora', [\App\Http\Controllers\impresoraController::class, 'edit'])->name('impresora.edit');
    Route::post('/impresora', [\App\Http\Controllers\impresoraController::class, 'update'])->name('impresora.update');
    Route::delete('/impresora', [\App\Http\Controllers\impresoraController::class, 'borrar'])->name('impresora.borrar');
    Route::get('/impresora/prueba', [\App\Http\Controllers\impresoraController::class, 'prueba'])->middleware('throttle:120,1')->name('impresora.prueba');
    Route::get('/mi-carta', [\App\Http\Controllers\miCartaController::class, 'index'])->name('carta.index');
    Route::get('/mi-carta/imprimir', [\App\Http\Controllers\miCartaController::class, 'imprimir'])->name('carta.imprimir');
    Route::get('/mi-carta/qr', [\App\Http\Controllers\miCartaController::class, 'qr'])->name('carta.qr');
    Route::post('/mi-carta/pdf', [\App\Http\Controllers\miCartaController::class, 'guardarPdf'])->middleware('throttle:20,1')->name('carta.pdf.guardar');
    Route::post('/mi-carta/pdf/qr', [\App\Http\Controllers\miCartaController::class, 'qrPdf'])->name('carta.pdf.qr');
    Route::delete('/mi-carta/pdf', [\App\Http\Controllers\miCartaController::class, 'borrarPdf'])->name('carta.pdf.borrar');
    Route::post('/mi-carta/ia', [\App\Http\Controllers\miCartaController::class, 'guardarIa'])->middleware('throttle:20,1')->name('carta.ia.guardar');
    Route::get('/mi-carta/ia', [\App\Http\Controllers\miCartaController::class, 'verIa'])->name('carta.ia.ver');
    Route::delete('/mi-carta/ia', [\App\Http\Controllers\miCartaController::class, 'borrarIa'])->name('carta.ia.borrar');
    Route::post('/mi-carta/ia/qr', [\App\Http\Controllers\miCartaController::class, 'qrIa'])->name('carta.ia.qr');
    Route::post('/mi-carta/ia/compartir', [\App\Http\Controllers\miCartaController::class, 'compartirIa'])->name('carta.ia.compartir');
    Route::get('/mi-carta/disenos/{id}', [\App\Http\Controllers\miCartaController::class, 'verPublica'])->whereNumber('id')->middleware('throttle:60,1')->name('carta.disenos.ver');
    Route::post('/mi-carta/disenos/{id}', [\App\Http\Controllers\miCartaController::class, 'usarPublica'])->whereNumber('id')->middleware('throttle:20,1')->name('carta.disenos.usar');
    Route::post('/mi-carta/disenos/{id}/ocultar', [\App\Http\Controllers\miCartaController::class, 'ocultarPublica'])->whereNumber('id')->name('carta.disenos.ocultar');
    Route::get('/mi-plan', [planController::class, 'index'])->name('plan.index');
    Route::get('/mi-plan/vencido', [planController::class, 'vencido'])->name('plan.vencido');
    Route::post('/mi-plan/aviso-prueba', [planController::class, 'avisoPruebaVisto'])->name('plan.avisoPrueba');
    Route::post('/mi-plan/ampliar-productos', [planController::class, 'ampliar'])->middleware('throttle:10,1')->name('plan.ampliar');
    Route::post('/mi-plan/{plan}/pagar', [planController::class, 'pagar'])->name('plan.pagar');
    Route::get('/mi-plan/retorno', [planController::class, 'retorno'])->name('plan.retorno');
    // Facturación del plan (como en Hostinger): suscripción, historial de pagos con comprobantes, datos de facturación y medios de pago
    Route::get('/mi-plan/pagos', [planController::class, 'pagos'])->name('plan.pagos');
    Route::put('/mi-plan/datos-facturacion', [planController::class, 'datosFacturacion'])->name('plan.datosFacturacion');

    // Configuración del negocio
    Route::get('/metodos-pago', [metodoPagoController::class, 'index'])->name('metodos-pago.index');
    Route::post('/metodos-pago', [metodoPagoController::class, 'store'])->name('metodos-pago.store');
    Route::put('/metodos-pago/{metodo}', [metodoPagoController::class, 'update'])->name('metodos-pago.update');
    // Pagos en voz: la caja dice "Pago recibido" cuando el banco avisa por correo
    Route::get('/pagos-en-voz', [\App\Http\Controllers\pagosVozController::class, 'index'])->name('pagos-voz.index');
    Route::post('/pagos-en-voz', [\App\Http\Controllers\pagosVozController::class, 'guardar'])->middleware('throttle:20,1')->name('pagos-voz.guardar');
    Route::post('/pagos-en-voz/correos', [\App\Http\Controllers\pagosVozController::class, 'agregar'])->middleware('throttle:6,1')->name('pagos-voz.agregar');
    Route::delete('/pagos-en-voz/correos/{correo}', [\App\Http\Controllers\pagosVozController::class, 'quitar'])->whereNumber('correo')->name('pagos-voz.quitar');
    Route::get('/pagos-en-voz/estado', [\App\Http\Controllers\pagosVozController::class, 'estado'])->middleware('throttle:120,1')->name('pagos-voz.estado');
    // Mis enlaces (página tipo Linktree del negocio)
    Route::prefix('mis-enlaces')->name('enlaces.')->controller(\App\Http\Controllers\enlacesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/perfil', 'perfil')->name('perfil');
        Route::post('/', 'store')->name('store');
        Route::put('/{enlace}', 'update')->whereNumber('enlace')->name('update');
        Route::post('/{enlace}/alternar', 'alternar')->whereNumber('enlace')->name('alternar');
        Route::post('/{enlace}/mover/{dir}', 'mover')->whereNumber('enlace')->whereIn('dir', ['arriba', 'abajo'])->name('mover');
        Route::delete('/{enlace}', 'destroy')->whereNumber('enlace')->name('destroy');
        Route::post('/estadisticas/reiniciar', 'reiniciar')->name('reiniciar');
        Route::post('/publicar', 'publicar')->name('publicar');
        Route::post('/catalogo/alternar', 'alternarCatalogo')->name('catalogo');
    });
    // Personalizar menú (esconder lo que el negocio no usa)
    Route::get('/negocio/menu', [\App\Http\Controllers\menuController::class, 'edit'])->name('menu.edit');
    Route::put('/negocio/menu', [\App\Http\Controllers\menuController::class, 'update'])->name('menu.update');
    Route::get('/primeros-pasos', [homeController::class, 'primerosPasos'])->name('primeros.pasos');
    Route::get('/negocio', [negocioController::class, 'edit'])->name('negocio.edit');
    Route::put('/negocio', [negocioController::class, 'update'])->name('negocio.update');
    Route::post('/negocio/servicios', [negocioController::class, 'activarServicios'])->name('negocio.servicios');
    // Facturación electrónica DIAN
    Route::get('/facturacion', [\App\Http\Controllers\facturacionController::class, 'index'])->name('facturacion.index');
    Route::put('/facturacion', [\App\Http\Controllers\facturacionController::class, 'update'])->name('facturacion.update');
    Route::post('/facturacion/revisar', [\App\Http\Controllers\facturacionController::class, 'revisar'])->middleware('throttle:20,1')->name('facturacion.revisar');
    Route::post('/facturacion/impuesto', [\App\Http\Controllers\facturacionController::class, 'impuestoMasivo'])->name('facturacion.impuesto');
    Route::get('/facturacion/documentos/{documento}', [\App\Http\Controllers\facturacionController::class, 'documento'])->whereNumber('documento')->name('facturacion.documento');
    Route::post('/facturacion/documentos/{documento}/reintentar', [\App\Http\Controllers\facturacionController::class, 'reintentar'])->whereNumber('documento')->middleware('throttle:30,1')->name('facturacion.reintentar');
});

// ===== Administrador de la plataforma =====
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [adminInicioController::class, 'index'])->name('inicio');
    // 2026-11-25 (Jhoset): Centro de control en vivo (LocalPro + PFN + NES)
    Route::get('/centro', [\App\Http\Controllers\adminCentroController::class, 'index'])->name('centro');
    Route::get('/centro/datos', [\App\Http\Controllers\adminCentroController::class, 'datos'])->middleware('throttle:60,1')->name('centro.datos');
    Route::get('/usuarios', [adminInicioController::class, 'usuarios'])->name('usuarios');
    Route::post('/usuarios/{user}/clave', [adminInicioController::class, 'clave'])->name('usuarios.clave');
    Route::post('/usuarios/{user}/correo', [adminInicioController::class, 'correo'])->name('usuarios.correo');
    Route::get('/pagos', [adminInicioController::class, 'pagos'])->name('pagos');
    Route::post('/pagos/verificar', [adminInicioController::class, 'verificarPagos'])->name('pagos.verificar');
    Route::post('/pagos/{pago}/aprobar', [adminTiendaController::class, 'aprobarPago'])->whereNumber('pago')->name('pagos.aprobar');
    Route::get('/tiendas', [adminTiendaController::class, 'index'])->name('tiendas.index');
    Route::get('/tiendas/nueva', [adminTiendaController::class, 'create'])->name('tiendas.create');
    Route::post('/tiendas', [adminTiendaController::class, 'store'])->name('tiendas.store');
    Route::get('/tiendas/{tienda}', [adminTiendaController::class, 'show'])->name('tiendas.show');
    Route::post('/tiendas/{tienda}/estado', [adminTiendaController::class, 'estado'])->name('tiendas.estado');
    Route::post('/tiendas/{tienda}/entrar', [adminTiendaController::class, 'entrar'])->name('tiendas.entrar');
    Route::get('/redes', [\App\Http\Controllers\adminRedesController::class, 'index'])->name('redes');
    Route::post('/redes/{tienda}/abrir', [\App\Http\Controllers\adminRedesController::class, 'abrir'])->name('redes.abrir');
    Route::get('/eventos', [\App\Http\Controllers\adminEventosController::class, 'index'])->name('eventos');
    Route::get('/donaciones', [\App\Http\Controllers\adminDonacionesController::class, 'index'])->name('donaciones');
    Route::get('/opiniones', [\App\Http\Controllers\adminOpinionesController::class, 'index'])->name('opiniones');
    Route::get('/fallas', [\App\Http\Controllers\adminOpinionesController::class, 'fallas'])->name('fallas');
    Route::get('/visitas', [\App\Http\Controllers\adminSitioController::class, 'index'])->name('sitio');
    Route::get('/visitas/vivo', [\App\Http\Controllers\adminSitioController::class, 'vivo'])->name('sitio.vivo');
    Route::get('/cut', [\App\Http\Controllers\adminCutController::class, 'index'])->name('cut');
    Route::get('/cut/vivo', [\App\Http\Controllers\adminCutController::class, 'vivo'])->name('cut.vivo');
    Route::post('/cut/anuncios', [\App\Http\Controllers\adminCutAnunciosController::class, 'guardar'])->name('cut.anuncios');
    Route::post('/opiniones/{opinion}/estado', [\App\Http\Controllers\adminOpinionesController::class, 'estado'])->whereNumber('opinion')->name('opiniones.estado');
    Route::get('/opiniones/{opinion}/foto', [\App\Http\Controllers\adminOpinionesController::class, 'foto'])->whereNumber('opinion')->name('opiniones.foto');
    Route::post('/opiniones/errores/{error}/resuelto', [\App\Http\Controllers\adminOpinionesController::class, 'errorResuelto'])->whereNumber('error')->name('opiniones.error');
    Route::post('/opiniones/errores/limpiar', [\App\Http\Controllers\adminOpinionesController::class, 'erroresLimpiar'])->name('opiniones.limpiar');
    Route::get('/360', [\App\Http\Controllers\giro360Controller::class, 'admin'])->name('giro360');
    Route::get('/asistente', [\App\Http\Controllers\AsistenteController::class, 'admin'])->name('asistente');
    Route::post('/asistente/ensenar', [\App\Http\Controllers\AsistenteController::class, 'ensenar'])->name('asistente.ensenar');
    Route::post('/asistente/calificar', [\App\Http\Controllers\AsistenteController::class, 'calificar'])->name('asistente.calificar');
    Route::post('/asistente/conocimiento', [\App\Http\Controllers\AsistenteController::class, 'conocimiento'])->name('asistente.conocimiento');
    Route::post('/360/codigo', [\App\Http\Controllers\giro360Controller::class, 'cambiarCodigo'])->name('giro360.codigo');
    Route::get('/360/exportar', [\App\Http\Controllers\giro360Controller::class, 'exportar'])->name('giro360.exportar');
    Route::post('/donaciones', [\App\Http\Controllers\adminDonacionesController::class, 'guardar'])->name('donaciones.guardar');
    Route::get('/donaciones/exportar', [\App\Http\Controllers\adminDonacionesController::class, 'exportar'])->name('donaciones.exportar');
    Route::post('/eventos/{evento}/abrir', [\App\Http\Controllers\adminEventosController::class, 'abrir'])->whereNumber('evento')->name('eventos.abrir');
    Route::post('/tiendas/{tienda}/plan', [adminTiendaController::class, 'plan'])->name('tiendas.plan');
    Route::post('/tiendas/{tienda}/prueba', [adminTiendaController::class, 'prueba'])->name('tiendas.prueba');
    Route::post('/tiendas/{tienda}/pago', [adminTiendaController::class, 'pago'])->name('tiendas.pago');
    Route::post('/tiendas/{tienda}/productos-extra', [adminTiendaController::class, 'productosExtra'])->name('tiendas.productosExtra');
    Route::delete('/tiendas/{tienda}', [adminTiendaController::class, 'eliminar'])->name('tiendas.eliminar');
    Route::post('/tiendas/{tienda}/pago-prueba', [adminTiendaController::class, 'pagoPrueba'])->name('tiendas.pagoPrueba');
    Route::post('/tiendas/{tienda}/ventas-historicas', [adminTiendaController::class, 'ventasHistoricas'])->name('tiendas.ventasHistoricas');
    Route::get('/marketplace', [\App\Http\Controllers\adminMarketplaceController::class, 'index'])->name('marketplace');
    Route::post('/marketplace', [\App\Http\Controllers\adminMarketplaceController::class, 'guardar'])->name('marketplace.guardar');
    Route::get('/planes', [adminPlanController::class, 'index'])->name('planes.index');
    Route::post('/planes', [adminPlanController::class, 'guardar'])->name('planes.guardar');
    Route::post('/salir-de-tienda', [adminTiendaController::class, 'salir'])->name('tiendas.salir');
    Route::post('/vista', [adminTiendaController::class, 'vista'])->name('vista');
    Route::get('/importaciones', [adminImportacionController::class, 'index'])->name('importaciones');
    Route::get('/auditoria', [adminInicioController::class, 'auditoria'])->name('auditoria');
    Route::get('/facturacion', [\App\Http\Controllers\adminFacturacionController::class, 'index'])->name('facturacion');
    Route::post('/facturacion', [\App\Http\Controllers\adminFacturacionController::class, 'guardar'])->name('facturacion.guardar');
    Route::post('/facturacion/cola', [\App\Http\Controllers\adminFacturacionController::class, 'enviarCola'])->middleware('throttle:6,1')->name('facturacion.cola');
    Route::post('/auditoria', [adminInicioController::class, 'correrAuditoria'])->middleware('throttle:6,1')->name('auditoria.correr');
    Route::get('/importaciones/{importacion}/archivo', [adminImportacionController::class, 'descargar'])->name('importaciones.archivo');
    Route::post('/importaciones/{importacion}/atender', [adminImportacionController::class, 'atender'])->name('importaciones.atender');
    Route::post('/importaciones/{importacion}/estado', [adminImportacionController::class, 'estado'])->name('importaciones.estado');
    Route::get('/red', [adminRedController::class, 'index'])->name('red.index');
    Route::post('/red', [adminRedController::class, 'store'])->name('red.store');
    // Base de contactos de LocalPro para todos los asesores (a cada persona se le escribe una sola vez)
    Route::get('/red/contactos', [\App\Http\Controllers\adminRedContactosController::class, 'index'])->name('red.contactos');
    Route::post('/red/contactos', [\App\Http\Controllers\adminRedContactosController::class, 'subir'])->name('red.contactos.subir');
    Route::post('/red/contactos/ajustes', [\App\Http\Controllers\adminRedContactosController::class, 'ajustes'])->name('red.contactos.ajustes');
    Route::post('/red/contactos/{contacto}/liberar', [\App\Http\Controllers\adminRedContactosController::class, 'liberar'])->whereNumber('contacto')->name('red.contactos.liberar');
    Route::get('/red/comisiones', [adminRedController::class, 'comisiones'])->name('red.comisiones');
    Route::post('/red/comisiones/pagar', [adminRedController::class, 'pagar'])->name('red.pagar');
    Route::post('/red/comisiones/{comision}/anular', [adminRedController::class, 'anular'])->name('red.anular');
    Route::post('/red/valores', [adminRedController::class, 'valores'])->name('red.valores');
    Route::post('/red/{asesor}/ascender', [adminRedController::class, 'ascender'])->name('red.ascender');
    Route::get('/red/{asesor}', [adminRedController::class, 'show'])->name('red.show');
    Route::put('/red/{asesor}', [adminRedController::class, 'update'])->name('red.update');
    Route::post('/tiendas/{tienda}/asesor', [adminRedController::class, 'asignar'])->name('tiendas.asesor');
    // Prospección automática (firmas contables): envío diario, lista y resultados
    Route::get('/pruebas', [\App\Http\Controllers\adminPruebasController::class, 'index'])->name('pruebas');
    Route::post('/pruebas/ejecutar', [\App\Http\Controllers\adminPruebasController::class, 'ejecutar'])->middleware('throttle:10,1')->name('pruebas.ejecutar');
    Route::post('/pruebas/recorrido', [\App\Http\Controllers\adminPruebasController::class, 'recorrido'])->middleware('throttle:10,1')->name('pruebas.recorrido');
    Route::get('/prospectos', [\App\Http\Controllers\adminProspectosController::class, 'index'])->name('prospectos');
    Route::post('/prospectos/ajustes', [\App\Http\Controllers\adminProspectosController::class, 'guardar'])->name('prospectos.guardar');
    Route::post('/prospectos/agregar', [\App\Http\Controllers\adminProspectosController::class, 'agregar'])->name('prospectos.agregar');
    Route::post('/prospectos/prueba', [\App\Http\Controllers\adminProspectosController::class, 'prueba'])->middleware('throttle:6,1')->name('prospectos.prueba');
    Route::post('/prospectos/correr', [\App\Http\Controllers\adminProspectosController::class, 'correr'])->middleware('throttle:6,1')->name('prospectos.correr');
    Route::post('/prospectos/{prospecto}/estado', [\App\Http\Controllers\adminProspectosController::class, 'estado'])->name('prospectos.estado');
});

// Enlace de baja de los correos comerciales (un clic; también POST para el botón "Cancelar suscripción" del correo)
Route::match(['get', 'post'], '/baja/{token}', [\App\Http\Controllers\adminProspectosController::class, 'baja'])->where('token', '[A-Za-z0-9]{10,40}')->middleware('throttle:30,1')->name('prospectos.baja');

Route::get('/401', fn () => view('pages.401'));
Route::get('/404', fn () => view('pages.404'));
Route::get('/500', fn () => view('pages.500'));

// Nómina y nómina electrónica DIAN
require __DIR__ . '/nomina.php';
require __DIR__ . '/obituarios.php';
require __DIR__ . '/pantallas.php';
require __DIR__ . '/eventos.php';
require __DIR__ . '/contabilidad.php';
require __DIR__ . '/pedidos.php';

// 2026-11-17 (Jhoset): LP Chat (LocalProChat), la red social de LocalProo tipo WhatsApp. App instalable aparte en /chat.
// Límites por persona de LP Chat: RouteServiceProvider (lpchat, lpchat-60, lpchat-30, lpchat-20, lpchat-10)
Route::prefix('chat')->name('lpchat.')->group(function () {
    $C = \App\Http\Controllers\lpchatController::class;
    $K = \App\Http\Controllers\lpchatCuentaController::class;
    Route::get('/', [$C, 'index'])->name('index');
    Route::get('/entrar', [$K, 'entrar'])->name('entrar');
    Route::get('/terminos', [$C, 'terminos'])->name('terminos');
    Route::post('/entrar', [$K, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('/registro', [$K, 'registro'])->middleware('throttle:6,1')->name('registro');
    Route::post('/salir', [$K, 'salir'])->name('salir');
    Route::get('/conectar/{origen}', [$K, 'conectar'])->where('origen', '[a-z]+')->middleware('throttle:30,1')->name('conectar');
    Route::post('/api/sincronizar/{origen}', [$K, 'sincronizar'])->where('origen', '[a-z]+')->middleware('throttle:10,1')->name('sincronizar');
    Route::post('/api/importar/{origen}', [$K, 'importar'])->where('origen', '[a-z]+')->middleware('throttle:120,1')->name('importar');
    Route::post('/api/grupo-agregar/{origen}', [$K, 'grupoAgregar'])->where('origen', '[a-z]+')->middleware('throttle:30,1')->name('grupo-agregar'); // 2026-11-28
    Route::get('/api/exportar/{origen}', [$K, 'exportar'])->where('origen', '[a-z]+')->middleware('throttle:120,1')->name('exportar');
    Route::post('/api/usuarios/{origen}', [$K, 'usuarios'])->where('origen', '[a-z]+')->middleware('throttle:60,1')->name('usuarios');
    // 2026-11-29 (Jhoset): asistentes de otros sistemas (ECO · Garantía Total) escriben en LP Chat como su bot (firma HMAC).
    Route::post('/api/bot/{bot}/enviar', [\App\Http\Controllers\lpchatBotsController::class, 'enviar'])->where('bot', '[a-z0-9-]+')->middleware('throttle:120,1')->name('bot.enviar');
    Route::post('/api/bot/{bot}/probar', [\App\Http\Controllers\lpchatBotsController::class, 'probar'])->where('bot', '[a-z0-9-]+')->middleware('throttle:30,1')->name('bot.probar');
    Route::get('/bots/admin', [\App\Http\Controllers\lpchatBotsController::class, 'admin'])->name('bots.admin');
    Route::get('/api/destinatarios/{origen}', [$K, 'destinatarios'])->where('origen', '[a-z]+')->middleware('throttle:60,1')->name('destinatarios'); // 2026-12-05
    Route::get('/api/no-leidos/{origen}', [$K, 'noLeidos'])->where('origen', '[a-z]+')->middleware('throttle:120,1')->name('noleidos');
    Route::get('/u/{codigo}', [$C, 'link'])->where('codigo', '[a-z0-9-]+')->name('link');
    Route::get('/g/{codigo}', [$C, 'unirse'])->where('codigo', '[a-z0-9]+')->name('unirse');
    Route::get('/pro/admin', [$C, 'proAdmin'])->name('pro.admin');
    Route::post('/pro/admin/{plan}', [$C, 'proRevisar'])->whereNumber('plan')->name('pro.revisar');
    Route::get('/pro/admin/{plan}/comprobante', [$C, 'proComprobante'])->whereNumber('plan')->name('pro.comprobante');
    Route::get('/adjunto/{mensaje}', [$C, 'adjunto'])->whereNumber('mensaje')->middleware('throttle:lpchat')->name('adjunto');
    Route::get('/sticker/{id}', [$C, 'sticker'])->whereNumber('id')->middleware('throttle:lpchat')->name('sticker');
    Route::get('/estado/{id}/archivo', [$C, 'archivoEstado'])->whereNumber('id')->middleware('throttle:lpchat')->name('estado.archivo');
    Route::prefix('api')->middleware('throttle:lpchat')->group(function () use ($C) {
        Route::get('/chats', [$C, 'chats'])->name('chats');
        Route::get('/push/clave', [$C, 'pushClave'])->name('push.clave');
        Route::post('/push', [$C, 'pushGuardar'])->middleware('throttle:lpchat-20')->name('push.guardar');
        Route::get('/aviso', [$C, 'aviso'])->name('aviso');
        Route::get('/mis-vinculos', [$C, 'misVinculos'])->name('vinculos');
        Route::get('/chat/{id}', [$C, 'mensajes'])->whereNumber('id')->name('mensajes');
        Route::post('/chat/{id}/enviar', [$C, 'enviar'])->whereNumber('id')->middleware('throttle:lpchat-60')->name('enviar');
        Route::post('/chat/{id}/escribiendo', [$C, 'escribiendo'])->whereNumber('id')->name('escribiendo');
        Route::post('/chat/{id}/{accion}', [$C, 'accion'])->whereNumber('id')->where('accion', 'aceptar|descartar|borrar|bloquear|desbloquear|denunciar|mover|archivar|silenciar|fijar|noleido|favorito|vaciar')->name('accion');
        Route::get('/stickers', [$C, 'stickers'])->name('stickers');
        Route::post('/stickers', [$C, 'crearSticker'])->middleware('throttle:lpchat-20')->name('stickers.crear');
        Route::post('/stickers/guardar/{mensaje}', [$C, 'guardarSticker'])->whereNumber('mensaje')->middleware('throttle:lpchat-20')->name('stickers.guardar');
        Route::post('/stickers/{id}/{accion}', [$C, 'stickerAccion'])->whereNumber('id')->where('accion', 'borrar|favorito')->name('stickers.accion');
        Route::get('/conocer', [$C, 'conocer'])->middleware('throttle:lpchat-30')->name('conocer');
        Route::get('/empresas', [$C, 'empresas'])->middleware('throttle:lpchat-60')->name('empresas');
        Route::post('/empresas/contactar', [$C, 'contactarEmpresa'])->middleware('throttle:lpchat-20')->name('empresas.contactar');
        Route::post('/cuenta', [$C, 'cuenta'])->name('cuenta');
        Route::get('/pro', [$C, 'pro'])->name('pro');
        Route::post('/pro', [$C, 'pagarPro'])->middleware('throttle:lpchat-10')->name('pro.pagar');
        Route::get('/estados', [$C, 'estados'])->name('estados');
        Route::post('/estados', [$C, 'subirEstado'])->middleware('throttle:lpchat-20')->name('estados.subir');
        Route::get('/estados/de/{usuario}', [$C, 'estadosDe'])->whereNumber('usuario')->name('estados.de');
        Route::post('/estados/{id}/visto', [$C, 'verEstado'])->whereNumber('id')->name('estados.visto');
        Route::post('/estados/{id}/borrar', [$C, 'borrarEstado'])->whereNumber('id')->name('estados.borrar');
        Route::post('/abrir', [$C, 'abrir'])->middleware('throttle:lpchat-30')->name('abrir');
        Route::post('/abrir-enlace', [$C, 'abrirEnlace'])->middleware('throttle:lpchat-30')->name('abrir.enlace');
        Route::post('/nuevo', [$C, 'nuevo'])->middleware('throttle:lpchat-30')->name('nuevo');
        Route::get('/contactos', [$C, 'contactos'])->name('contactos');
        // 2026-11-28 (Jhoset): al seleccionar mensajes: reaccionar, eliminar, reenviar e info.
        Route::post('/mensaje/{id}/reaccion', [\App\Http\Controllers\lpchatMensajesController::class, 'reaccion'])->whereNumber('id')->middleware('throttle:lpchat-60')->name('msg.reaccion');
        Route::get('/mensaje/{id}/info', [\App\Http\Controllers\lpchatMensajesController::class, 'info'])->whereNumber('id')->name('msg.info');
        Route::post('/mensajes/borrar', [\App\Http\Controllers\lpchatMensajesController::class, 'borrar'])->middleware('throttle:lpchat-30')->name('msg.borrar');
        Route::post('/mensajes/reenviar', [\App\Http\Controllers\lpchatMensajesController::class, 'reenviar'])->middleware('throttle:lpchat-20')->name('msg.reenviar');
        // 2026-11-28 (Jhoset): llamadas de voz y videollamadas.
        Route::post('/llamada', [\App\Http\Controllers\lpchatLlamadasController::class, 'llamar'])->middleware('throttle:lpchat-20')->name('llamada.llamar');
        Route::get('/llamada/entrante', [\App\Http\Controllers\lpchatLlamadasController::class, 'entrante'])->name('llamada.entrante');
        Route::get('/llamada/{id}', [\App\Http\Controllers\lpchatLlamadasController::class, 'estado'])->whereNumber('id')->name('llamada.estado');
        Route::post('/llamada/{id}/senal', [\App\Http\Controllers\lpchatLlamadasController::class, 'senal'])->whereNumber('id')->name('llamada.senal');
        Route::post('/llamada/{id}/{accion}', [\App\Http\Controllers\lpchatLlamadasController::class, 'accion'])->whereNumber('id')->where('accion', 'aceptar|rechazar|colgar')->name('llamada.accion');
        Route::post('/grupo', [$C, 'crearGrupo'])->middleware('throttle:lpchat-10')->name('grupo.crear');
        Route::get('/grupo/{id}', [$C, 'grupo'])->whereNumber('id')->name('grupo');
        Route::post('/grupo/{id}/{accion}', [$C, 'grupoAccion'])->whereNumber('id')->where('accion', 'agregar|quitar|admin|editar|link')->name('grupo.accion');
        Route::match(['get', 'post'], '/perfil', [$C, 'perfil'])->name('perfil');
        Route::get('/perfil/{usuario}', [$C, 'perfilDe'])->whereNumber('usuario')->name('perfil.de');
    });
    // 2026-11-25 (Jhoset): link estándar para chatear con alguien: localproo.com/chat/{usuario} (el @ único de LP Chat, PFN y NES).
    // Va de último para no tapar ninguna otra página del chat.
    Route::get('/{codigo}', [$C, 'link'])->where('codigo', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('persona');
});
Route::redirect('/lpchat', '/chat');
Route::redirect('/localprochat', '/chat');

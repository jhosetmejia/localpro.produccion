<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * 2026-11-18 (Jhoset): lo que Mía sabe de CÓMO SE USA el panel de LocalProo, sacado de las pantallas reales.
 * Para no gastar la IA gratis, a cada pregunta solo se le pasan los temas que tienen que ver (palabras clave),
 * más el mapa corto del menú. Si se cambia una pantalla (botones, nombres), actualizar aquí.
 */
class MiaGuia
{
    /** Mapa corto del menú de la izquierda (siempre va). */
    public static function mapa(): string
    {
        return implode("\n", [
            'MAPA DEL MENÚ DE LA IZQUIERDA DEL PANEL (nombres reales; cada negocio puede esconder lo que no usa en "Personalizar menú", así que puede que no vea alguno):',
            '- Arriba: Panel. Luego, según el negocio: Tomar pedidos, Pedidos por cobrar, Pantalla de cocina (restaurantes), Vender (POS), Tiquetera, Separados y abonos, Créditos (fiados), Alquiler, Plataforma 360, Cotizaciones, Mi caja, Ventas, Egresos, Reportes, Nómina, Cierres de caja. Consultorios: Hoy en consulta, Agenda de citas, Pacientes. Funerarias: Obituarios, Pantallas. Eventos: Eventos y entradas.',
            '- Sección Inventario: Productos (o "Productos y servicios"), Existencias, Resumen y conteo, Entradas de mercancía, Categorías, Mis redes, Editar videos · App, LP Chat.',
            '- Sección Contactos: Aprende, Clientes, Vender más, Proveedores.',
            '- Sección Mi negocio: Datos del negocio, Facturación DIAN, Mis enlaces, Mi carta, Pagos en voz, Impresora, Personalizar menú, Mi plan, Comparta y gane, Usuarios.',
            'No existe un menú "Administración > ..." para estas opciones: se entra directo por su nombre en el menú. Si no ve una opción, puede estar escondida en Mi negocio → Personalizar menú (botón "Mostrar todo") o su usuario no tiene permiso (lo da el dueño en Usuarios).',
        ]);
    }

    /** Temas con sus palabras clave (sin tildes, en minúscula) y los pasos reales. */
    private static function temas(): array
    {
        $r = fn (string $n, array $p = []) => Route::has($n) ? route($n, $p) : '';

        return [
            [['egreso', 'gasto', 'gaste', 'salida de plata', 'pago del arriendo', 'pague', 'pagos a empleados', 'pago a empleados', 'pagos de nomina'], implode("\n", [
                'EGRESOS (gastos del negocio) · '.$r('egresos.index'),
                '- Anotar: menú Egresos → cuadro "Anotar egreso": ¿En qué se gastó?, Valor, Fecha, Tipo de gasto, ¿Cómo se pagó?; si es en efectivo y tiene la caja abierta, la casilla "Lo saqué de mi caja" lo descuenta del efectivo esperado. Foto del recibo y nota son opcionales. Botón "Guardar egreso".',
                '- Editar: en la lista de la derecha (filtros Desde, Hasta, Tipo, Quién y botón Filtrar) toque el lápiz ✏️ al lado del valor; se abre el formulario debajo; botón "Guardar cambios". El vendedor solo edita los suyos mientras su caja siga abierta (o el mismo día si no tenía caja); el dueño o administrador, todos. Con la caja ya cerrada, el valor y la forma de pago quedan fijos.',
                '- Imprimir o sacar en Excel: en Egresos, primero filtre (Desde, Hasta, Tipo, Quién → botón "Filtrar"; para lo pagado a trabajadores, Tipo "Pagos a empleados") y luego, arriba, botón "Imprimir" (hoja con todos los egresos filtrados y el total; ahí también se guarda en PDF) o "Exportar a Excel".',
                '- Borrar: botón de la caneca 🗑️ al lado del egreso (mismas reglas). Si había salido de la caja, vuelve a sumarse al efectivo.',
                '- El vendedor ve los suyos y los de sus compañeros; no ve los que anota el administrador.',
            ])],
            [['imagen', 'imagenes', 'foto', 'logo', 'portada'], implode("\n", [
                'IMÁGENES: cambiar una foto o el logo (si solo dice "una imagen", pregúntele cuál: ¿de un producto, el logo o la de sus enlaces?)',
                '- Foto de un producto: Productos ('.$r('productos.index').') → busque el producto → "Editar" → en "Foto" elija la nueva (en el celular puede tomarla con la cámara) → "Guardar cambios". La nueva reemplaza a la anterior. Si el producto no tiene foto, toque "Subir foto" en la lista.',
                '- Si el producto tiene colores: en "Editar", más abajo, cada color puede llevar su propia foto.',
                '- Logo del negocio: Mi negocio → "Datos del negocio" ('.$r('negocio.edit').') → al final, "Logo" → elija la imagen (PNG o JPG, máximo 2 MB; para el tiquete se ve mejor en blanco y negro) → "Guardar cambios". Para quitarlo: casilla "Quitar logo".',
                '- Foto de "Mis enlaces": Mis enlaces ('.$r('enlaces.index').') → "Perfil y diseño" → "Foto de perfil" → "Guardar perfil". Si no sube una, usa el logo.',
            ])],
            [['clave', 'contrasena', 'mantener sesion', 'mantener la sesion', 'se cierra', 'me saca', 'iniciar sesion', 'inicio sesion', 'mi correo', 'mi cuenta', 'mi celular', 'mi nombre', 'cerrar sesion', 'salir del sistema', 'codigo de comercio'], implode("\n", [
                'MI CUENTA Y CLAVE · '.$r('cuenta.edit'),
                '- Abajo del menú de la izquierda toque su nombre → "Mi cuenta y clave". Ahí cambia Nombre y Celular / WhatsApp → "Guardar".',
                '- Cambiar la clave: en "Cambiar clave" escriba Clave actual, Clave nueva (mínimo 8 caracteres) y "Repita la clave nueva" → "Guardar".',
                '- El correo con el que entra no se cambia ahí. Si olvidó la clave y no puede entrar: '.$r('password.request'),
                '- La clave de un vendedor la cambia el dueño en Usuarios → "Editar" o "Compartir accesos por WhatsApp".',
                '- Para no escribir la clave a cada rato: al entrar marque "Mantener sesión iniciada" (dura 90 días en ese equipo). Solo en su propio celular o computador: en uno compartido, otra persona podría entrar a su cuenta. Se quita con "Cerrar sesión" o cambiando la clave.',
                '- Salir: toque su nombre → "Cerrar sesión".',
            ])],
            [['categoria'], implode("\n", [
                'CATEGORÍAS · '.$r('categorias.index'),
                '- Crear: menú Categorías → en "Nueva categoría" escriba el nombre (ej. Chaquetas) y, si quiere, una descripción → "Agregar".',
                '- Cambiar el nombre, ocultar o eliminar: en "Sus categorías", los botones al lado de cada una.',
                '- Ponerla a un producto: Productos → "Editar" → "Categoría" → "Guardar cambios".',
            ])],
            [['metodo de pago', 'metodos de pago', 'medio de pago', 'forma de pago nueva', 'nequi', 'daviplata', 'addi', 'sistecredito'], implode("\n", [
                'MÉTODOS DE PAGO · '.$r('metodos-pago.index'),
                '- Crear: menú Métodos de pago → "Nuevo método" → Nombre (ej. Bancolombia QR, Addi) y "Orden en el POS" → marque "Es efectivo" solo si es plata en billetes (cuenta en el cuadre de caja y puede dar cambio) → "Crear". Sale de una vez al cobrar.',
                '- Cambiarlo o dejar de usarlo: en "Métodos del negocio" toque el lápiz; quite "Activo" para que no salga en la caja → "Guardar".',
            ])],
            [['promo', 'descuento', 'oferta', 'liquidacion', 'rebaj'], implode("\n", [
                'DESCUENTOS Y PROMOCIONES',
                '- Descuento en una venta: Vender (POS) ('.$r('pos.index').') → agregue los productos → en "Descuento" escriba el valor en plata (no el porcentaje) → "Cobrar". Si pasa del tope que puso el dueño, al cobrar pide la clave del dueño.',
                '- Producto en promoción: Productos ('.$r('productos.index').') → "Editar" → marque "Está en promoción o liquidación" → en "Precio antes" ponga el precio viejo y en "Precio de venta" el rebajado → "Guardar cambios". En la tienda en línea sale como oferta, con el precio anterior tachado.',
            ])],
            [['instal', 'aplicacion', 'la app', 'como app', 'icono en el celular'], implode("\n", [
                'INSTALAR LOCALPRO EN EL CELULAR',
                '- Entre desde el celular a su panel → abra el menú ☰ → toque su nombre (abajo) → "Instalar la app". En Android sale el instalador; en iPhone le muestra los pasos: Compartir → Agregar a inicio. Queda con su ícono, sin tienda de aplicaciones.',
            ])],
            [['compart', 'mi tienda', 'mi catalogo', 'enlace de la tienda', 'link de la tienda'], implode("\n", [
                'COMPARTIR SU TIENDA EN LÍNEA · '.$r('negocio.edit'),
                '- Mi negocio → "Datos del negocio" → sección "Tienda en línea" → "Copiar" y pegue el enlace en WhatsApp o en sus redes; "Ver" la abre. Debe estar marcada "Tienda en línea visible al público".',
                '- Un producto sale ahí si tiene foto (o marcó "Mostrar aunque no tenga foto") y no está oculto.',
            ])],
            [['cantidad', 'unidades', 'ajust', 'cambiar stock', 'cambio el stock', 'sumar stock', 'mas tallas', 'agregar tallas', 'agrego tallas'], implode("\n", [
                'CAMBIAR CANTIDADES Y TALLAS DE UN PRODUCTO',
                '- Productos ('.$r('productos.index').') → en el producto, botón "Tallas" (o "Stock" si no tiene tallas). Agregar: en "Agregar tallas y colores" toque las tallas y colores y ponga "Cantidad de cada una". Corregir lo que hay: en "Inventario por talla y color", botón "Stock" de esa talla.',
                '- Si llegó mercancía de un proveedor es mejor "Entradas de mercancía" ('.$r('entradas.index').'): suma al inventario y guarda el costo.',
            ])],
            [['producto', 'servicio', 'precio', 'foto', 'importar', 'excel', 'talla', 'color', 'codigo de barras', 'etiqueta', 'catalogo', 'agotado', 'desactivar', 'ocultar'], implode("\n", [
                'PRODUCTOS · '.$r('productos.index'),
                '- Crear: Productos → botón "Nuevo producto" (o "Nuevo servicio"). Paso 1 ¿Qué va a vender? (Producto: lleva inventario · Servicio: sin stock), nombre, precio de venta, se vende por (unidad, metro, kilo, litro...), foto (opcional; sin foto no sale en el catálogo a menos que marque "Mostrar aunque no tenga foto"), "Mostrar en el catálogo en línea". Paso 2 ¿Cuántas unidades tiene? (cantidad, o tallas/colores con "Este producto tiene tallas o colores" → escribir tallas y colores separados por coma → Aplicar → cantidad de cada una), código de barras (puede escanearlo con el botón Escanear). Paso 3 Categoría, precio de costo, código, descripción, "Controlar inventario" (apagar para comidas preparadas o servicios). Botón Guardar.',
                '- Muchos de una vez: Productos → "Importar Excel".',
                '- Editar: en la lista, botón "Editar" del producto. También: "Subir foto", "Etiquetas", "Desactivar" (se acabó: deja de ofrecerse sin borrarlo) / "Activar", "Ocultar", "Eliminar" / "Restaurar".',
                '- Filtros de la lista: Activos, Productos, Servicios, Poco stock, Agotados, Ocultos; y "Escanear" con la cámara para buscar.',
                '- Etiquetas con código de barras: botones "Ver todas las etiquetas" y "Etiquetas para mercancía nueva" arriba en Productos.',
            ])],
            [['pagos en voz', 'voz', 'pago recibido', 'anunci', 'suene', 'parlante', 'llave', 'bre-b', 'breb', 'comprobante falso'], implode("\n", [
                'PAGOS EN VOZ (la caja dice "Pago recibido" cuando entra plata por llave o transferencia) · '.$r('pagos-voz.index'),
                '- Es una función PRO: la tienen los negocios con plan pago al día y los que están en su mes de prueba.',
                '- Nequi manda correo cuando le pagan con la llave Bre-B o el QR; si envían directo al número de celular puede no llegar correo y entonces no suena. Manual público con video: '.route('pagos-voz.manual'),
                '- Funciona con los correos de aviso de Nequi y Bancolombia. Otros bancos todavía no. Puede tener hasta 10 correos, de cuentas a nombre de personas distintas (por ejemplo, el Nequi de uno y el Bancolombia de otro), cada uno con su nombre.',
                '- Mi negocio → "Pagos en voz": en "Mis correos de pagos" poner el correo y su contraseña de aplicación (nunca la clave del banco) → "Probar y agregar". Luego "Probar sonido" en cada celular o computador. Suena con la página de la caja (POS) o de Pagos en voz abierta, no con el celular bloqueado.',
                '- Depende de lo que tarde el correo del banco. Es una ayuda: en ventas grandes se debe revisar la cuenta antes de entregar. No registra la venta ni mueve la caja.',
            ])],
            [['carta', 'menu del restaurante', 'subir pdf', 'pdf', 'qr', 'escane', 'qr de las mesas'], implode("\n", [
                'MI CARTA (restaurantes y cafeterías) · '.$r('carta.index'),
                '- Si ya tiene su carta hecha en PDF o en fotos: Mi carta → "¿Ya tiene su carta hecha? Súbala en PDF" → botón "Subir PDF" (si ya hay una, "Cambiar mi carta"). El QR de las mesas la abre tal cual; al cambiarla, el QR sigue siendo el mismo. Con esa carta los clientes solo miran, no piden desde el QR.',
                '- Para volver a la carta de LocalPro con pedidos: apague "El QR de las mesas abre esta carta" o toque "Borrar".',
                '- Sacar el QR: botón "Imprimir QR para las mesas".',
            ])],
            [['vender', 'venta', 'pos', 'cobrar', 'caja', 'tiquete', 'ticket', 'factura', 'cliente en la venta', 'escanear', 'saldo a favor', 'nota credito', 'tasa', 'bolivar'], implode("\n", [
                'VENDER EN LA CAJA (POS) · '.$r('pos.index'),
                '- Si no tiene caja abierta, primero "Abrir caja": base de caja (efectivo inicial) y nota → "Abrir caja e ir al POS".',
                '- En el POS: busque o escanee el producto (botón de la cámara) → "Agregar a la venta". A la derecha "Venta actual" (botón Vaciar para empezar de cero). Botón "Cobrar" (tecla F2): elegir forma de pago, cliente (puede crear uno con "Nuevo" o seguir sin cliente), "Usar saldo a favor (nota crédito)" si tiene, y la casilla "El cliente pide factura electrónica" (necesita cliente con cédula o NIT y correo). "Confirmar venta" (Enter). Después: "Imprimir tiquete", "Enviar factura por WhatsApp" o "Nueva venta".',
                '- Arriba del POS: "Mi turno" (ventas de su turno), "Cerrar caja", "Panel". En Venezuela, botón "Tasa" para la tasa del día en bolívares.',
            ])],
            [['correg', 'anul', 'devol', 'un cambio', 'cambio de talla', 'cambio de prenda', 'cambio de producto', 'cambiar la prenda', 'cambiar una prenda', 'me equivoque', 'error en la venta', 'forma de pago', 'venta olvidada', 'olvide registrar', 'ventas', 'era un separado', 'era separado', 'fue un separado', 'pasar a separado', 'pase como venta', 'anular devolucion', 'anular la devolucion', 'devolucion por error', 'deshacer', 'nota credito'], implode("\n", [
                'VENTAS HECHAS: corregir, cambiar pago, devolver, anular · '.$r('pos.ventas'),
                '- Menú Ventas: lista con N.º, fecha, vendedor, cliente, pago y total. Botones de cada venta: tiquete 🧾, "Corregir venta (error al digitar)" (ícono de lápiz con cuadro), "Cambiar forma de pago" (ícono de billete), "Cambio o devolución" (ícono de flechas), factura y WhatsApp.',
                '- Ver qué productos se vendieron: en Ventas, debajo del número de cada venta, toque "👁 N productos". Se abre una ventana con foto, talla o color, cantidad, precio y total.',
                '- Si se registró como venta y en realidad era un separado: Ventas → "Corregir venta" (lápiz) → "Fue un separado": ponga cuánto abonó, cliente y plazo → "Pasar a separado". Queda con la fecha de la venta y el abono en la caja de ese día. Solo dueño o administrador.',
                '- Devolución registrada por error (el cliente no devolvió nada): Ventas → "Corregir venta" (lápiz) de esa venta → en "Devoluciones de esta venta", botón rojo "Anular devolución" (dueño o administrador). El producto sale otra vez del inventario y el saldo a favor queda en cero. No se puede si el saldo ya se usó, si el producto se vendió otra vez o si salió nota crédito ante la DIAN.',
                '- "Registrar venta olvidada": botón arriba en Ventas, para una venta que no se anotó a tiempo.',
                '- Anular: en Mi caja (caja abierta), en "Ventas del turno", botón rojo 🚫 de la venta; las cosas vuelven al inventario y no suma en la caja. Solo si su usuario tiene el permiso de anular.',
            ])],
            [['abrir caja', 'abrir la caja', 'abri caja', 'abri la caja', 'abro caja', 'abre caja', 'abre la caja', 'apertura', 'saco plata', 'sacar plata', 'saco efectivo', 'sacar efectivo', 'retir', 'cerrar caja', 'cerrar la caja', 'cierro la caja', 'cierro caja', 'abro la caja', 'cuadre', 'cierre', 'turno', 'base', 'efectivo', 'mi caja', 'faltante', 'sobrante', 'diferencia'], implode("\n", [
                'CAJA: abrir, ver y cerrar · '.$r('cajas.actual'),
                '- Abrir: Mi caja (o al entrar al POS) → "Abrir caja": base de caja y nota → "Abrir caja e ir al POS". Si la base no es la misma plata que quedó en el último cierre, el vendedor debe escribir en la nota por qué.',
                '- Ver el turno: Mi caja → ventas del turno; botones "Ir al POS" y "Cerrar caja". El dueño también ve cuánto debe haber, los movimientos y el resumen por método de pago. "Retirar efectivo de la caja": para sacar plata a mitad de turno (valor y quién la recibe); no es un gasto.',
                '- Cerrar: "Cerrar caja" → cuente toda la plata del cajón, incluida la base → "Efectivo contado" → cuánto deja en el cajón para el próximo turno → "Cerrar caja e imprimir cuadre". Con el cierre a ciegas el vendedor NO ve cuánto debe haber: si pregunta cuánto debe dar, dígale que escriba lo que contó y que el resultado sale al cerrar. Si falta o sobra, escribe qué pasó.',
                '- Cierres de caja ('.$r('cajas.index').'): por cada caja sale base, entró (ventas y abonos), debe haber, contó y resultado; botón "Ver" e imprimir. Si una caja se abrió por error y no tiene movimientos, el dueño entra a "Ver" y usa "Anular caja" (pide el motivo). El dueño o administrador también puede "Cerrar" la caja de un vendedor que la dejó abierta, "Corregir el conteo" (dentro de "Ver") y, abajo, "Seguridad de la caja": cierre a ciegas, descuento máximo del vendedor, clave para autorizar más y foto obligatoria del recibo.',
            ])],
            [['no cuadra', 'no me cuadra', 'cuadrar', 'descuadr', 'deja cerrar', 'faltante', 'sobrante', 'falta plata', 'sobra plata', 'debe haber', 'deben haber', 'deberia haber', 'debe aver', 'deben aver', 'deben avr', 'efectivo esperado', 'esperado en caja', 'de mas en la caja', 'separado cancelado', 'cancele el separado', 'cancele un separado', 'anular el abono', 'anular un abono', 'anular abono', 'abono mal', 'abono por error', 'un solo envio', 'una sola transferencia'], implode("\n", [
                'LA CAJA NO CUADRA o "no me deja cerrar" · '.$r('cajas.actual'),
                '- La caja SIEMPRE se puede cerrar aunque falte o sobre: en "Efectivo contado" se escribe lo que de verdad hay en el cajón → "Cerrar caja e imprimir cuadre" → "Sí, cerrar caja". La diferencia queda anotada y se puede arreglar después. Nunca aconsejes escribir un valor que no es.',
                '- "Efectivo que debe haber en caja" = base inicial + ventas en Efectivo + abonos en Efectivo − devoluciones, egresos y retiros en efectivo. Nequi, transferencias y tarjetas no cuentan. Si el negocio tiene cierre a ciegas, ese valor solo lo ve el dueño antes de cerrar.',
                '- Para encontrar el error (dueño o administrador): Cierres de caja → "Ver" → "Movimientos del turno": ahí sale cada venta y abono con su forma de pago. Busque lo que dice Efectivo y no entró en efectivo, o lo que está repetido.',
                '- Si es una VENTA con la forma de pago mal: Ventas → "Cambiar forma de pago" (el cajero, mientras su caja esté abierta) o "Corregir venta" (dueño o administrador, aunque la caja ya esté cerrada). Revise primero la fecha y el número: el cambio afecta la caja del día de ESA venta, no la de hoy.',
                '- Si es un ABONO de separado (mal registrado, repetido o de un separado cancelado): el abono de un separado cancelado SIGUE contando en la caja si no se marcó "Devolverle el dinero abonado". El dueño o administrador entra a Separados → abre ese separado (los cancelados están en el filtro "Cancelados") → en Abonos toca el botón rojo 🚫 "Anular abono" → "Sí, anular". Deja de contar y la caja se vuelve a cuadrar sola aunque ya esté cerrada. Solo si esa plata nunca entró; si sí entró y se devolvió, no se anula.',
                '- Un solo envío que paga dos cosas (ej. $150.000 por Nequi: $100.000 de una venta y $50.000 de abono): se registra la venta por $100.000 en Nequi y el abono por $50.000 también en Nequi. No poner una parte en Efectivo.',
                '- El vendedor no puede anular abonos: que cierre con lo que hay y le avise al dueño.',
            ])],
            [['credito', 'fiado', 'fiar', 'fio', 'deuda', 'debe', 'deben', 'cartera', 'moroso', 'por cobrar'], implode("\n", [
                'CRÉDITOS (FIADOS) · '.$r('creditos.index'),
                '- Es para cuando el cliente SE LLEVA la mercancía y paga después. Si la mercancía se queda guardada hasta que pague, eso es un separado.',
                '- Fiar: Vender (POS) → agregue los productos → elija el cliente (o créelo con "Nuevo"; es obligatorio) → "Cobrar" → si da algo hoy, escríbalo en su forma de pago → "Fiar lo que falta (a crédito)" → elija cuándo paga → "Confirmar venta". El tiquete sale con lo que queda debiendo y espacio para la firma.',
                '- Ver quién debe: menú "Créditos (fiados)". Filtros "Todos los que deben", "Vencidos" y "Al día"; buscador por cliente, celular o cédula; botón de WhatsApp para recordarle el pago.',
                '- Recibir un abono: toque el cliente → "Recibir abono": cuánto abona y cómo pagó → "Abonar" ("Paga todo" pone el total). Necesita la caja abierta: la plata entra a esa caja. Se descuenta primero de la compra más vieja. Recibo impreso o por WhatsApp.',
                '- Lo fiado NO cuenta como efectivo en la caja; solo entra lo que el cliente abona.',
                '- Quién puede fiar: el dueño y el administrador. A un vendedor se lo permite el dueño en Usuarios → "Permisos del vendedor" → "Vender a crédito (fiar)". Recibir abonos puede cualquiera que use la caja.',
                '- Abono por error: el dueño o administrador abre la cuenta del cliente y toca el botón rojo 🚫 "Anular abono". Venta fiada por error: se anula en Mi caja con la caja abierta, si no tiene abonos.',
                '- Si no ve la opción en el menú: Mi negocio → Personalizar menú.',
            ])],
            [['separado', 'abono', 'apartar', 'plazo'], implode("\n", [
                'SEPARADOS Y ABONOS · '.$r('separados.index'),
                '- Menú "Separados y abonos" → "Nuevo separado": 1. qué separa, 2. cliente (nombre, WhatsApp, correo), 3. abono (descuento, plazo para pagar, cuánto abona hoy, cómo pagó, nota) → "Separar y registrar abono".',
                '- Quién vendió y quién entregó: en la lista, debajo de cada separado sale "Vendió" y, si ya se entregó, "Entregó" con la fecha. Los entregados están en el filtro "Entregados".',
                '- En la lista: buscar, filtrar por estado, ver cuánto le falta; tocar el separado para abrirlo y registrar más abonos; botón de WhatsApp para escribirle al cliente.',
                '- Cancelar: dentro del separado, "Cancelar separado"; la prenda vuelve al inventario. Marque "Devolverle el dinero abonado" solo si le devuelve la plata desde su caja; si no, el abono sigue contando en la caja.',
                '- Abono registrado por error: el dueño o administrador abre el separado (también cancelado) y toca el botón rojo 🚫 "Anular abono". No se puede si el separado ya se entregó o si el dinero ya se devolvió.',
                '- Se registró como venta y era un separado: Ventas → "Corregir venta" → "Fue un separado" (dueño o administrador). No sirve para ventas con factura electrónica, con devoluciones o pagadas con saldo a favor.',
            ])],
            [['cliente', 'contacto', 'base de datos', 'whatsapp a clientes', 'vender mas'], implode("\n", [
                'CLIENTES · '.$r('clientes.index'),
                '- Menú Clientes: "Añadir un cliente", "Añadir base de datos de clientes" / "Subir mi Excel", "Crear base de datos (contactos del celular)", "Vender más".',
                '- En la lista, por cliente: WhatsApp, "Ver compras", "Editar", "Eliminar" (o "Restaurar").',
                '- También se crea un cliente desde el POS al cobrar (botón "Nuevo").',
            ])],
            [['proveedor', 'entrada', 'mercancia', 'llego', 'compra', 'surtido', 'inventario', 'existencia', 'conteo', 'stock', 'cuanto tengo', 'cuanto tenemos'], implode("\n", [
                'INVENTARIO Y MERCANCÍA',
                '- Mercancía que llega: Inventario → "Entradas de mercancía" ('.$r('entradas.index').') → "Nueva entrada": proveedor (opcional), fecha, N.º de factura, productos que llegaron con cantidad y costo → "Guardar entrada y sumar al inventario".',
                '- Ver cuánto hay: "Existencias" ('.$r('inventario.index').') o "Resumen y conteo" ('.$r('inventario.resumen').', "¿Cuánto tenemos?" por categoría, talla y color, botón Imprimir). Se pueden elegir varias categorías a la vez: cada una queda al lado con una ✕ para quitarla y el total se recalcula.',
                '- Conteo físico con el celular: Resumen y conteo → "Hacer conteo físico" (o "Seguir contando" si dejó uno a medias).',
                '- Proveedores: Contactos → Proveedores ('.$r('proveedores.index').').',
            ])],
            [['usuario', 'empleado', 'vendedor', 'permiso', 'rol', 'acceso', 'clave del trabajador', 'cajero'], implode("\n", [
                'USUARIOS Y PERMISOS · '.$r('users.index'),
                '- Mi negocio → Usuarios → "Añadir nuevo usuario": nombres, email, WhatsApp, contraseña, confirmar y Rol ("Crear o editar roles" si necesita otro) → Guardar.',
                '- Por usuario: "Editar", "Permisos del vendedor", "Compartir accesos por WhatsApp" (le manda el usuario y una clave nueva opcional), "Retirar empleado" (el bote de basura: pide cerrar primero su caja si la tiene abierta; pierde el acceso al instante y sus ventas quedan a su nombre como ex empleado). Abajo sale la lista "Ex empleados" con la fecha.',
            ])],
            [['reporte', 'ganancia', 'cuanto vendi', 'informe', 'exportar', 'lo mas vendido', 'estadistica'], implode("\n", [
                'REPORTES · '.$r('reportes.index'),
                '- Menú Reportes ("¿Cómo va su negocio?"): elegir Desde y Hasta → "Ver". Muestra ventas por día, lo más vendido (unidades, vendido, ganancia), por vendedor y por método de pago.',
                '- Los egresos ya se restan: "¿Cuánto le quedó?" muestra ventas netas menos costo de lo vendido menos egresos por tipo (arriendo, servicios, pagos a empleados…), en el periodo elegido. La compra de mercancía anotada en Egresos no se resta, porque la mercancía se descuenta al venderse con el precio de costo. Solo lo ve quien puede ver todos los egresos (dueño, administrador o contador).',
                '- Con o sin gastos: casilla "Mostrar con gastos", arriba. Marcada resta los egresos; desmarcada muestra la ganancia sin restarlos. Aplica igual en Hoy, Ayer, Esta semana, Este mes, Mes pasado, Año o las fechas que elija, y se queda como la dejó. En "Ventas por día" sale cada día con su total, los gastos (rojo) y lo que quedó (verde); las barras se deslizan de lado.',
                '- Ver todo el año: botón "Año". Sale "Ventas por mes": una barra por cada mes con el total vendido (ya sin devoluciones) y cuántas ventas hubo; debajo, los egresos del mes (rojo) y lo que quedó (verde). Con las flechas al lado del año se ven los años anteriores.',
                '- "Exportar a Excel": Ventas del periodo, Productos vendidos o Inventario actual.',
            ])],
            [['cotizacion', 'cotizar', 'presupuesto'], implode("\n", [
                'COTIZACIONES · '.$r('cotizaciones.index'),
                '- Menú Cotizaciones → "Nueva cotización". En la lista: filtrar por fechas y estado, buscar, y tocar una para verla, mandarla por WhatsApp o en PDF.',
                '- Cuando el cliente la acepta: abra la cotización → "Pasar a venta". Se abre la caja con los productos, los precios cotizados y el cliente ya puestos; solo falta "Cobrar" (también se puede fiar). Lo escrito a mano, sin producto creado, no pasa: la caja lo avisa en "Revise". No sale en cotizaciones con fecha de alquiler (esas usan "Pasar a alquiler").',
            ])],
            [['impresora', 'imprimir', 'imprimo', 'recibo', 'reimprim', 'copia del', 'tiquete sale', 'comanda', 'papel'], implode("\n", [
                'IMPRESORA · '.$r('impresora.edit'),
                '- Mi negocio → Impresora: elegir "Impresora de caja" (tiquetes, facturas, cuadre, recibos) o "Impresora de cocina" (comandas). Ajustar medidas, "Letra más oscura (negrita)" si sale pálido, si aplica solo a este computador o a todos → "Imprimir prueba" y "Guardar". "Valores de fábrica" para volver a como venía.',
                '- Volver a imprimir el recibo de una venta: menú Ventas → busque la venta → botón del tiquete 🧾.',
            ])],
            [['datos del negocio', 'mi negocio', 'telefono', 'whatsapp del negocio', 'direccion', 'logo', 'nit', 'nombre del negocio', 'tienda en linea', 'catalogo en linea', 'direccion de mi tienda', 'pie del tiquete', 'modulo', 'menu', 'esconder', 'no me aparece', 'no veo', 'personalizar'], implode("\n", [
                'DATOS DEL NEGOCIO, TIENDA EN LÍNEA Y MENÚ',
                '- Mi negocio → "Datos del negocio" ('.$r('negocio.edit').'): nombre, NIT, tipo de negocio, dirección, WhatsApp, correo, dirección del catálogo en línea, mensaje al pie del tiquete, logo. Sección "Tienda en línea": copiar/ver el enlace, "Tienda en línea visible al público" y qué productos mostrar (solo con existencias o todos). Sección Caja: "Pedir siempre el cliente para cobrar". Botón "Guardar cambios".',
                '- Mi negocio → "Personalizar menú" ('.$r('menu.edit').'): marcar lo que se muestra; botones "Guardar menú", "Usar lo sugerido" y "Mostrar todo".',
            ])],
            [['plan', 'pagar', 'mensualidad', 'vence', 'vencio', 'suscripcion', 'renovar', 'wompi', 'ampliar productos'], implode("\n", [
                'MI PLAN · '.$r('plan.index'),
                '- Mi negocio → "Mi plan": ve el plan, cuándo vence, botón "Pagar en línea" (Wompi), ampliar productos (botón "Pagar … y sumar …": pago único en línea, los productos se suman solos al aprobarse, sin escribirle a nadie) e historial de pagos. Si quiere pagar de otra forma: "Escribir por WhatsApp" ahí mismo.',
            ])],
            [['dian', 'factura electronica', 'facturacion', 'resolucion', 'rut', 'pos electronico', 'cufe'], implode("\n", [
                'FACTURACIÓN DIAN · '.$r('facturacion.index'),
                '- Mi negocio → "Facturación DIAN": "Lo que necesita para estar bien ante la DIAN", Datos del RUT (razón social, NIT, DV, tipo de persona, CIIU, responsabilidades, municipio, correo), "POS electrónico" (resolución, prefijo, fechas, rango) y "Factura electrónica (cuando el cliente la pide)" (clave técnica, ambiente) → Guardar. Abajo, "Documentos electrónicos" con botones Ver y "Enviar de nuevo"; "Revisar mi última venta como la vería la DIAN".',
                '- Para facturar en una venta: en el POS al cobrar, casilla "El cliente pide factura electrónica".',
            ])],
            [['nomina', 'sueldo', 'salario', 'liquidar', 'desprendible', 'prima'], implode("\n", [
                'NÓMINA · '.$r('nomina.index'),
                '- Menú Nómina: primero "Empleados" para registrarlos. "Liquidar un periodo": Desde, Hasta, Fecha de pago → "Crear y calcular"; en Periodos, botón "Abrir" para verlo. "Nómina electrónica" para enviarla a la DIAN. Configuración: cómo maneja la nómina, pago, prefijo, exoneración (Art. 114-1 E.T.).',
            ])],
            [['masivo', 'campaña', 'plantilla', 'whatsapp masivo', 'difusion'], implode("\n", [
                'WHATSAPP MASIVO (API oficial de Meta) · '.$r('whatsapp.index').' · se está activando por etapas: si en Mis redes no le sale la pestaña "WhatsApp masivo", todavía no está disponible para ese negocio.',
                '- Mis redes → pestaña "WhatsApp masivo": "Conectar mi WhatsApp"; "Plantillas" (escribir y "Enviar a Meta para aprobar"); "Personas autorizadas" → "Agregar personas"; "Nueva campaña" → "Continuar" → "Enviarme una prueba" → "Enviar campaña" (ahora o programada). Se puede pausar o cancelar.',
                '- Solo se escribe a quien autorizó; Meta cobra los mensajes directamente al negocio; la publicidad solo sale de lunes a viernes 7 a. m.–7 p. m. y sábados 8 a. m.–3 p. m. (Ley 2300 de 2023).',
            ])],
            [['enlace', 'linktree', 'link en bio', 'mis enlaces'], implode("\n", [
                'MIS ENLACES (tipo Linktree) · '.$r('enlaces.index'),
                '- Mi negocio → "Mis enlaces": "Agregar" (enlace, título, destacar, fechas para aparecer/ocultarse), subir/bajar, ocultar, editar ✏️, eliminar; "Perfil y diseño" (foto, descripción, tema, botones, redes) → "Guardar perfil"; "Publicar ahora", "Copiar", "Compartir", "QR"; estadísticas.',
            ])],
        ];
    }

    /** Temas que tienen que ver con lo que pregunta (máx. 3). */
    public static function para(string $texto): string
    {
        $temas = self::temas();
        $t = mb_strtolower(\Illuminate\Support\Str::ascii($texto));
        $t .= self::corregidas($t, $temas); // "cmabio la imajen" también se entiende
        $hits = [];
        foreach ($temas as $i => [$claves, $txt]) {
            $n = 0;
            foreach ($claves as $c) {
                if (str_contains($t, $c)) {
                    $n += mb_strlen($c);
                }
            }
            if ($n) {
                $hits[$i] = [$n, $txt];
            }
        }
        uasort($hits, fn ($a, $b) => $b[0] <=> $a[0]);
        $txt = array_column(array_slice($hits, 0, 3), 1);

        // 2026-12-23: cada tema va marcado como de SU pantalla (Mía estaba pasando los botones de Reportes a Egresos)
        $txt = array_map(fn ($x) => '=== PANTALLA: '.strtok($x, "\n")." (estos botones son SOLO de esta pantalla) ===\n".trim((string) strstr($x, "\n")), $txt);
        $botones = MiaPantallas::botones($t);

        return "CÓMO SE HACE (pasos reales del panel; usa SOLO estos, no inventes otros):\n"
            .'CÓMO EXPLICARLO: si pregunta cómo hacer algo, ayúdale TÚ de una vez: pasos cortos y numerados (1., 2., 3.), uno por renglón, máximo 6, con los nombres exactos y el link de la pantalla (aquí puedes pasarte de 4 frases). No mandes a los cursos ni pidas datos si los pasos están aquí. '
            .'Termina preguntando si le salió. Si ya lo intentó y no pudo, pregunta en qué paso va o qué mensaje le sale. Si la pregunta sirve para dos cosas, pregunta cuál.'."\n".self::mapa()
            .($txt ? "\n\n".implode("\n\n", $txt) : '')
            .($botones !== '' ? "\n\n".$botones : '');
    }

    /** Palabras mal escritas que se parecen a una clave ("cmabio", "imajen", "catergoria"): se agregan bien escritas. Solo de 6 letras o más. */
    private static function corregidas(string $t, array $temas): string
    {
        $claves = array_merge(...array_column($temas, 0));
        $buenas = array_unique(array_filter(preg_split('/ +/', implode(' ', $claves)), fn ($p) => strlen($p) >= 6));
        $r = '';
        foreach (array_unique(preg_split('/[^a-z0-9]+/', $t, -1, PREG_SPLIT_NO_EMPTY)) as $p) {
            if (strlen($p) < 6 || collect($buenas)->contains(fn ($b) => str_starts_with($p, $b))) {
                continue;
            }
            $letras = count_chars($p, 3).strlen($p);
            foreach ($buenas as $b) {
                $d = levenshtein($p, $b);
                if ($d === 1 || ($d === 2 && (strlen($p) >= 9 || $letras === count_chars($b, 3).strlen($b)))) {
                    $r .= ' '.$b;
                    break;
                }
            }
        }

        return $r;
    }

    /** Los pasos escritos a mano de las pantallas dadas (para revisar la respuesta). Sin pantallas, todos. */
    public static function deLasPantallas(array $pantallas): string
    {
        $r = [];
        foreach (self::temas() as [, $txt]) {
            $titulo = mb_strtolower((string) strtok($txt, "\n"));
            $ok = ! $pantallas;
            foreach ($pantallas as $p) {
                $ok = $ok || str_contains($titulo, mb_strtolower($p === 'Vender (POS)' ? '(pos)' : $p))
                    || (in_array($p, ['Mi caja', 'Cierres de caja'], true) && str_contains($titulo, 'caja'))
                    || (in_array($p, ['Existencias', 'Resumen y conteo', 'Entradas de mercancía', 'Proveedores'], true) && str_contains($titulo, 'inventario'))
                    || ($p === 'Personalizar menú' && str_contains($titulo, 'menú'));
            }
            if ($ok) {
                $r[] = $txt;
            }
        }

        return implode("\n", $r);
    }
}

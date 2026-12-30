<?php

namespace App\Support;

use App\Models\Ajuste;

/**
 * Curso básico para aspirantes a asesor: corto y sencillo.
 * Lecciones cortas (se pasan con "Entendido") + examen fácil de 10 preguntas (intentos ilimitados) + certificado.
 * Quien aprueba queda como asesor activo automáticamente.
 * Cada función nueva del sistema se agrega aquí (lección y preguntas) con 'nuevo' => 'AAAA-MM' para que la red la conozca.
 */
class CursoAsesor
{
    // Lección con tarea práctica: subir su base de datos y escribir a sus primeros contactos
    public const LECCION_CONTACTOS = 7;
    public const TAREA_MINIMO = 3; // contactos escritos para dar la tarea por hecha

    // 2026-12-25: para presentar la prueba y quedar activo bastan las 4 primeras (unos 10 minutos, lo que se promete en la vacante).
    // Las demás quedan abiertas en el curso para aprender a vender más, sin frenar a quien apenas empieza.
    public const OBLIGATORIAS = 4;

    // Preguntas de la prueba: solo lo que se ve en las lecciones obligatorias
    public const PREGUNTAS_PRUEBA = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 17, 39];

    /** Números de las lecciones que hay que ver para presentar la prueba */
    public static function obligatorias(): array
    {
        return array_slice(array_keys(self::lecciones()), 0, self::OBLIGATORIAS);
    }

    /** [lecciones obligatorias que le faltan, total de obligatorias]. */
    public static function faltan(\App\Models\Asesor $a): array
    {
        $todas = self::obligatorias();

        return [count(array_diff($todas, array_map('intval', $a->curso_modulos ?? []))), count($todas)];
    }

    public static function notaMinima(): int
    {
        return (int) Ajuste::valor('curso_nota_minima', 70);
    }

    public static function cantidadPreguntas(): int
    {
        return max(5, (int) Ajuste::valor('curso_preguntas', 10));
    }

    private static function plata(float $v): string
    {
        return Moneda::formato($v, Moneda::actual());
    }

    /** Lecciones: cada una con título, ícono, minutos y bloques de contenido (párrafos y viñetas) */
    public static function lecciones(): array
    {
        $v = Comisiones::valores(Moneda::actual());
        $plan = self::plata($v['valor_plan']);
        $com = self::plata($v['nueva']['venta']);
        $renov = self::plata($v['renovacion']['venta']);
        $mes = self::plata(ceil($v['valor_plan'] / 12 / 100) * 100);

        return [
            1 => [
                'titulo' => 'Qué es LocalPro',
                'icono' => 'fa-store',
                'minutos' => 2,
                'intro' => 'LocalPro es el sistema para que cualquier negocio venda, controle su inventario y su caja desde el celular o el computador.',
                'puntos' => [
                    'Sirve para tiendas de ropa, minimercados, misceláneas, restaurantes, cafeterías, ferreterías y muchos negocios más.',
                    'También sirve para administrar conjuntos residenciales y edificios.',
                    'No hay que instalar nada: funciona en el navegador del celular o del computador.',
                    'El dueño del negocio sabe al instante cuánto vendió, qué se le está acabando y cuánto ganó.',
                    '🎬 <b>Regalo por registrarse:</b> usted (y cada negocio que inscriba) tiene <b>LocalProCut</b>, el editor de videos de LocalPro, <b>gratis y sin publicidad ni marca de agua</b>. Instálelo en su celular como la app <b>LocalProCut</b> (botón "Descargar app" en localproo.com/cut) y úselo para sus estados y redes.',
                ],
                'clave' => 'LocalPro ayuda a los negocios a organizarse y a saber exactamente cuánto ganan cada día.',
            ],
            2 => [
                'titulo' => 'Conozca la herramienta',
                'icono' => 'fa-cash-register',
                'minutos' => 3,
                'intro' => 'Esto es lo que usted le va a mostrar a los negocios. No tiene que saberlo todo: con estas funciones es suficiente.',
                'puntos' => [
                    '<b>Caja (POS):</b> para vender rápido, buscando el producto o escaneando su código de barras.',
                    '<b>Código de barras:</b> LocalPro crea el código de cada producto (y de cada talla y color), imprime las etiquetas y se escanea con la <b>cámara del celular</b>: no hay que comprar lector. Sirve para vender y para contar el inventario.',
                    '<b>Inventario:</b> el stock se descuenta solo con cada venta y avisa lo que se está acabando.',
                    '<b>Abrir y cerrar caja:</b> cada vendedor cuadra su caja al final del turno.',
                    '<b>Factura:</b> se imprime o se envía por WhatsApp si el negocio no tiene impresora.',
                    '<b>Página web del negocio:</b> sus productos por categorías con botón "Comprar por WhatsApp" y que aparece en Google.',
                    '<b>Reportes:</b> ventas del día, productos más vendidos, clientes y metas para los vendedores.',
                    '<b>Mis enlaces:</b> una página tipo Linktree (localproo.com/@negocio) con su WhatsApp, redes, promociones y tienda en línea, para ponerla en la biografía de Instagram o TikTok o en un código QR del mostrador. Muestra cuántas visitas y clics tiene.',
                    '<b>Editor de videos LocalProCut (gratis):</b> el negocio edita los videos de sus productos en el celular, como en CapCut: subtítulos automáticos, transiciones, velocidad en curva, música, zoom y filtro de belleza, <b>sin marca de agua ni publicidad</b>, y exporta en alta calidad. Se instala como app. Úselo para convencer: "además le damos un editor de videos gratis".',
                    '<b>Nómina (opcional):</b> si el negocio tiene empleados, liquida el mes o la quincena y saca los desprendibles. El negocio escoge: <b>sin DIAN</b> (solo interna) o <b>nómina electrónica DIAN</b>. También sirve si paga más o menos del mínimo.',
                ],
                'clave' => 'Si una persona sabe usar WhatsApp, sabe usar LocalPro.',
            ],
            3 => [
                'titulo' => 'Cómo se inscribe un negocio',
                'icono' => 'fa-handshake',
                'minutos' => 2,
                'intro' => 'Vender LocalPro es fácil porque el negocio lo prueba gratis antes de pagar.',
                'puntos' => [
                    'Usted tendrá un <b>código propio</b> (por ejemplo LCP-00012) y un <b>enlace</b> para inscribir negocios.',
                    'El negocio se registra con su enlace o escribiendo su código: así queda a su nombre.',
                    'Arranca con <b>1 mes de prueba gratis</b>.',
                    'Cuando termina la prueba, el negocio paga su plan anual de <b>' . $plan . '</b> (menos de ' . $mes . ' al mes).',
                    'Ayúdele a subir sus primeros productos y a hacer su primera venta: el que vende el primer día, se queda.',
                ],
                'clave' => 'Siempre inscriba el negocio con su enlace o su código, para que la venta quede a su nombre.',
            ],
            4 => [
                'titulo' => 'Cómo gana usted',
                'icono' => 'fa-sack-dollar',
                'minutos' => 2,
                'intro' => 'Usted gana cada vez que un negocio que inscribió paga su plan anual.',
                'puntos' => [
                    'Por cada negocio nuevo que paga su plan anual gana <b>' . $com . '</b>.',
                    'Cada año que ese negocio renueva, usted gana <b>' . $renov . '</b>, de por vida.',
                    'Si usted suma a otro asesor, gana <b>' . self::plata($v['nueva']['arriba']) . '</b> por cada negocio que él venda o renueve.',
                    'La comisión de una venta nueva la puede retirar apenas el negocio paga; las de renovación se pagan una vez al mes.',
                    'Para recibir sus comisiones debe estar activo: hacer <b>mínimo una venta nueva cada mes</b>. Si ese mes no vende, su parte queda para LocalPro.',
                    'También puede sumar asesores a su equipo y crecer a líder de zona, de ciudad y más.',
                    'En su panel verá sus negocios, sus comisiones y su enlace para compartir.',
                ],
                'clave' => 'Entre más negocios inscriba y acompañe, más gana, y las renovaciones le siguen pagando cada año.',
            ],
            5 => [
                'titulo' => 'Funciones nuevas para cada tipo de negocio',
                'icono' => 'fa-wand-magic-sparkles',
                'minutos' => 3,
                'nuevo' => '2026-10',
                'intro' => 'LocalPro se adapta al tipo de negocio. Estas funciones le ayudan a convencer a negocios que antes pensaban que el sistema no era para ellos.',
                'puntos' => [
                    '<b>Funerarias – Obituarios:</b> escriben el nombre, suben la foto y eligen la sala de velación; el obituario sale solo en el televisor de cada sala. Trae plantillas listas (con flores, palomas, cielo), animaciones, video de fondo, logo sin fondo y descarga en imagen o video para redes (el video dura lo que elijan: de 10 segundos a 2 minutos). Las fechas de nacimiento y fallecimiento salen completas (07-12-1980 / 27-03-2026) y el botón "Enviar por WhatsApp" manda la imagen del obituario con los datos de las exequias. El lugar de velación sale debajo de las exequias (fecha, lugar, hora) y en la plantilla se puede mover u ocultar; el "En memoria de" debajo de la foto viene oculto para no repetir el nombre y se activa si la funeraria lo quiere. Se activa solo al elegir el tipo "Funeraria".',
                    '<b>Eventos, fiestas y conciertos – LocalProo Eventos:</b> el organizador crea el evento con su afiche, fecha, precio de la etapa y su Nequi, y comparte la página localproo.com/evento/nombre. Cada persona toca "Comprar entrada", se registra (nombre, correo, documento o tarjeta de identidad, una clave y los campos que el organizador quiera pedir), paga por Nequi y manda el comprobante por WhatsApp con el mensaje ya escrito. El organizador ve quién avisó el pago, toca "Aprobar pago" y el sistema le genera a la persona su entrada con QR único (le llega al correo y la ve en "Mi entrada", también en PDF). En la puerta se escanea el QR con el celular: solo deja entrar una vez. Ya trae roles listos para el equipo del evento: Administrador del evento, Contabilidad (aprueba pagos), Logística (información y puerta), Diseño (afiches, logo, estilo) y Puerta.',
                    '<b>Roles listos según el tipo de negocio:</b> al registrarse, cada negocio ya trae sus roles (ropa: Vendedor, Bodega, Redes; ferretería o minimercado: Vendedor, Bodega, Contador; belleza: Caja, Estilista; funeraria: Recepción, Salas; consultorio: Recepción, Profesional de salud; restaurante: Caja, Mesero, Cocina, Bar; eventos: Contabilidad, Logística, Diseño, Puerta) y el menú limpio de lo que no usa. El dueño solo crea los usuarios y elige el rol. Guía: blog "Roles y permisos para su equipo".',
                    '<b>Un curso para cada tipo de negocio:</b> en el menú <b>Aprende</b>, arriba sale "Empiece aquí": el curso de cómo manejar su sistema según su tipo (restaurante, funeraria, eventos, ropa y calzado, tienda o ferretería, belleza, contador, consultorio, instituto). Al inscribir un negocio, muéstreselo para que aprenda solo.',
                    '<b>Eventos – promociones y compras en grupo:</b> el organizador arma sus promos en Editar → Promociones ("Compra 2 y la 3.ª es gratis", "Compra 5 y la 6.ª con 50 % de descuento") y define cuántas entradas puede comprar una persona. El comprador llena los datos de sus acompañantes, ve el total con el ahorro, paga una sola vez y cada uno recibe su propio QR. Si alguien ya compró y después quiere otra entrada, toca "Comprar otra entrada" en la página del evento: le envía el enlace por WhatsApp a su acompañante o le crea una cuenta nueva en su celular (cada entrada es personal y el ingreso es único).',
                    '<b>Eventos – recomendaciones para el organizador:</b> que pruebe todo en Borrador (se registra él mismo en incógnito, aprueba, escanea en Puerta y anula la prueba), que arme su formulario en Editar → Formulario de registro, que cree su equipo en Usuarios con los roles listos (Administrador del evento, Contabilidad, Logística, Diseño, Puerta) y que apruebe pagos varias veces al día. Todo está en el blog de venta de entradas.',
                    '<b>Restaurantes – Pedidos:</b> al crear un restaurante o cafetería ya vienen listos los roles (Administrador, Caja, Mesero, Cocina, Bar) con sus permisos; el dueño solo asigna a su gente. El mesero toma el pedido en el celular con el nombre del cliente o la mesa; caja lo cobra en el POS (el negocio elige si paga primero o al final); cada estación (cocina, cafetería, bar, entradas, paseos) lo ve en su pantalla y lo marca listo; al mesero le suena el aviso y marca entregado. El dueño crea <b>roles propios</b> (Caja, Mesero, Cocina, Granjero…) con los permisos que quiera, y ve el cierre del día por mesero y por estación.',
                    '<b>Separados por vencer (nov 2026):</b> en la <b>campanita de notificaciones 🔔</b> de arriba (como la de Facebook) salen los separados que vencen en los próximos 5 días o ya vencieron, con lo que le falta al cliente y un botón de WhatsApp para recordarle. Al cliente que dejó su correo le llega un aviso solo 3 días antes, el día que vence y al día siguiente. Usted como asesor también ve la campanita con los separados de sus negocios y puede escribirle al negocio con un toque. Blog: "Separados con abonos: LocalProo le avisa".',
                    '<b>Personalizar menú:</b> el dueño apaga las secciones que no usa y su menú queda limpio. Por ejemplo, una funeraria no necesita tallas ni separados. No se borra nada: se puede volver a prender.',
                    '<b>Consultorios odontológicos:</b> al registrarse como "Consultorio odontológico" (enlace corto <b>localproo.com/odontologos</b>) el sistema queda armado para la clínica dental: odontograma gráfico en rojo y azul, plan de tratamiento que sale solo del odontograma, abonos a la caja con el saldo de cada paciente, consentimientos firmados en la pantalla y radiografías. Además: citas en línea, recordatorio automático con confirmación, portal del paciente, ortodoncia con cuotas y controles, periodontograma, recetas dentales, laboratorio, comisiones por odontólogo, insumos que se descuentan solos e indicadores con la lista de pacientes para control. No le salen alquiler, recetas de cocina ni eventos.',
                    '<b>Negocios de servicios:</b> al registrarse el dueño marca "¿Ofrece servicios?" (y si ya tiene cuenta, lo activa con un clic en Productos). Crea servicios como cortes, consultas, reparaciones o asesorías que no llevan stock ni inventario: siempre están disponibles para vender en la caja, en pedidos y en el catálogo, y los administra aparte en la pestaña Servicios. Sirve para peluquerías, barberías, talleres, consultorios, lavaderos, academias y profesionales independientes.',
                    '<b>Palabras e íconos según el negocio:</b> una tienda de ropa ve "prendas", una ferretería "productos", una funeraria "planes y servicios". Los servicios no salen como "Agotado".',
                    '<b>Tienda en línea solo con existencias:</b> el dueño escoge si su página muestra todos los productos o solo los que tiene en inventario, para no recibir pedidos de lo que no hay.',
                    '<b>Ampliar productos:</b> si un negocio con plan pago llega al límite, entra a <b>Mi plan</b> y toca el botón verde de pagar. Son ' . \App\Support\AmpliarProductos::oferta() . '. Paga en línea y los productos se suman solos, sin escribirle a nadie. No genera comisión.',
                    '<b>Tienda en línea ordenada:</b> arriba sale "Lo más económico" y cada categoría va en una fila que se desliza, del más barato al más caro; la página ya no queda larguísima (botón "Ver más productos") y trae un botón para subir. Cada producto sale en Google con su foto, precio y nombre de la tienda.',
                    '<b>Marketplace:</b> localproo.com/marketplace reúne todas las tiendas y sus productos; tiene páginas por ciudad y tipo de negocio que salen en Google (ej. "Tiendas en Pasto"). Cada tienda en línea y la página principal llevan el botón "Compre en nuestro Marketplace".',
                    '<b>Permisos del vendedor:</b> el dueño decide qué más puede hacer cada vendedor además de vender: crear o editar productos, registrar entradas de mercancía, hacer devoluciones, ver reportes, etc. Se hace en Usuarios → menú del vendedor → Permisos. Nunca puede manejar usuarios, datos del negocio ni el plan.',
                    '<b>Fotos livianas automáticas:</b> las fotos que suben se achican solas sin perder calidad, para que la página cargue rápido en el celular.',
                ],
                'clave' => 'Antes de mostrar LocalPro, pregunte qué tipo de negocio es: así le enseña justo la función que le resuelve su problema.',
            ],
            6 => [
                'titulo' => 'Contabilidad para contadores',
                'icono' => 'fa-calculator',
                'minutos' => 4,
                'nuevo' => '2026-10',
                'intro' => 'Los contadores son un gran cliente: cada uno lleva muchos negocios. LocalPro tiene una herramienta hecha para ellos.',
                'puntos' => [
                    '<b>Qué hace:</b> el contador sube el listado de facturas de la DIAN y la contabilidad de su cliente (Contapyme, Siigo, World Office, en Excel). LocalPro cruza factura por factura y le muestra lo que no está contabilizado, las diferencias de IVA y las retenciones que faltaron o sobraron.',
                    '<b>Qué le deja listo:</b> el borrador de la declaración de retenciones (Formulario 350), el resumen del IVA, un Excel de papel de trabajo y los certificados de retención.',
                    '<b>Calendario tributario:</b> le muestra cuándo vence la retención y el IVA de cada cliente según su NIT y le avisa al correo 3 días antes y el mismo día.',
                    '<b>Datos de ejemplo:</b> con el botón "Probar con datos de ejemplo" el contador ve todo funcionando en un minuto, sin subir nada suyo. Úselo para hacer la demostración.',
                    '<b>Cómo inscribirlo:</b> mándele su enlace para contadores <b>localproo.com/contadores/SU-CÓDIGO</b> (está en su panel). La cuenta queda como contador, con la herramienta lista y a su nombre.',
                    '<b>Usted también la tiene:</b> en su panel, en Red comercial → Contabilidad, con su propio espacio, para mostrarla o para llevar clientes de un analista contable.',
                    '<b>Lo que no hace:</b> no presenta la declaración en la DIAN. Deja el borrador listo; la presenta el contador con su firma electrónica.',
                ],
                'clave' => 'Un contador que usa LocalPro le puede recomendar el sistema a todos los negocios que atiende.',
            ],
            self::LECCION_CONTACTOS => [
                'titulo' => 'Su base de datos: 20 contactos al día',
                'icono' => 'fa-address-book',
                'minutos' => 5,
                'nuevo' => '2026-10',
                'tarea' => 'contactos',
                'intro' => 'El asesor que más gana es el que más negocios contacta. Sus contactos del celular son su primera base de datos, y LocalPro le ayuda a escribirles todos los días.',
                'puntos' => [
                    '<b>Su herramienta "Mis contactos":</b> exporta los contactos de su celular (Android, Samsung, iPhone o Google) y los sube. No se repiten.',
                    '<b>20 al día:</b> cada día le salen 20 contactos con un botón verde. Al tocarlo se abre WhatsApp con un mensaje listo, con el nombre de la persona y <b>su enlace de prueba gratis</b>. Arriba del mensaje elige <b>Con nombre</b> ("¡Hola María!") o <b>Sin nombre</b> (solo "¡Hola!"), útil cuando el contacto está guardado con un apodo o un nombre raro. Si se inscriben, el negocio queda a su nombre.',
                    '<b>Lo mismo para los negocios:</b> el dueño que usa LocalPro también puede subir los contactos de su celular en Clientes → "Crear base de datos" y escribirles con "Contactar clientes": a cada vendedor le salen 20 al día con el enlace de su tienda en línea. Muéstreselo: es una razón fuerte para que compren.',
                    '<b>Respeto:</b> escriba de 9 a. m. a 7 p. m. y si alguien no quiere más mensajes, márquelo y no le vuelva a escribir.',
                ],
                'clave' => 'Tarea de esta lección: suba sus contactos y escríbale a ' . self::TAREA_MINIMO . ' personas. Cuando lo haga, se activa el botón para seguir.',
            ],
            8 => [
                'titulo' => 'Sus herramientas: editor de videos gratis y estados',
                'icono' => 'fa-scissors',
                'minutos' => 3,
                'nuevo' => '2026-11',
                'intro' => 'LocalPro le da todo para que se promocione en sus estados y redes sin pagar nada: imágenes listas y un editor de videos gratis.',
                'puntos' => [
                    '🎬 <b>LocalProCut, su editor de videos GRATIS:</b> en el menú <b>Editar videos · App</b> (o localproo.com/cut). Edite como en CapCut: cortar, ordenar los clips manteniéndolos presionados, <b>subtítulos automáticos</b>, música, velocidad, transiciones, filtros y su logo encima. <b>Sin marca de agua ni publicidad</b>. Toque <b>Descargar la app</b> y le queda el ícono en el celular.',
                    '📢 <b>Vende más · estados:</b> imágenes listas para sus estados de WhatsApp, con su enlace de prueba gratis. Publique una cada día.',
                    '🎥 <b>Videos que venden:</b> grábese 15 a 30 segundos mostrando LocalPro en un negocio real (la caja, el inventario, la tienda en línea), póngale subtítulos automáticos en LocalProCut y súbalo a sus estados, TikTok y Reels.',
                    '🎁 <b>Úselo como gancho:</b> "le regalo un editor de videos para sus redes y además le organizo su negocio". Cada negocio que inscriba también lo tiene gratis.',
                    '💬 <b>LP Chat, la red social nariñense (nuevo):</b> en <b>localproo.com/chat</b> (menú <b>LP Chat · App</b>). Es como WhatsApp: Mis chats, General, Conocer gente, Empresas, estados, fotos, videos, audios, "ver una vez", <b>emojis y stickers propios</b> (😊 junto al mensaje → Stickers → Crear, con cualquier foto; los que te envían se guardan tocándolos). <b>Todo negocio con tienda en línea activa sale en Empresas</b> con su logo y descripción, y sus clientes le escriben gratis; el negocio contesta con <b>⋮ → Usar como empresa</b> y le avisa la campanita. Gancho: "con LocalProo su negocio también aparece en LP Chat". <b>Links de chat:</b> si en un mensaje llega el link de un chat (de LP Chat, NES o PFN), al darle clic se abre ahí mismo el chat con esa persona, como en WhatsApp.',
                    '🤝 Cuando alguien termina un video, el editor le invita a compartirlo con un amigo y a registrarse: más gente conoce LocalPro.',
                ],
                'clave' => 'Publique en sus estados todos los días: una imagen de "Vende más" o un video hecho con LocalProCut. Lo que no se ve, no se vende.',
            ],
        ];
    }

    /** Banco de preguntas fáciles: [id => [pregunta, [opciones], índice correcto]] */
    public static function preguntas(): array
    {
        $v = Comisiones::valores(Moneda::actual());
        $plan = self::plata($v['valor_plan']);
        $com = self::plata($v['nueva']['venta']);

        // Preguntas desde el punto de vista del asesor: siempre sobre el negocio que él inscribe y acompaña
        return [
            1 => ['Un dueño de negocio le pregunta qué es LocalPro. ¿Qué le responde?', ['Un sistema para que su negocio venda y controle su inventario y su caja desde el celular', 'Una red social para negocios', 'Un banco para emprendedores'], 0],
            2 => ['El negocio que usted va a inscribir no tiene computador. ¿Puede usar LocalPro?', ['No, necesita un computador especial', 'Sí, funciona en el navegador del celular, sin instalar nada', 'Solo si compra una impresora'], 1],
            3 => ['¿Qué pasa con el inventario del negocio que usted inscribió cuando hace una venta?', ['El dueño tiene que descontarlo a mano', 'No cambia', 'Se descuenta solo con cada venta'], 2],
            4 => ['El negocio que usted inscribió no tiene impresora. ¿Cómo le entrega la factura a su cliente?', ['No puede facturar', 'Se la envía por WhatsApp', 'Tiene que comprar una impresora primero'], 1],
            5 => ['Cuando usted inscribe un negocio con su enlace, ¿cuánto tiempo lo puede usar gratis?', ['1 mes', '1 semana', 'No tiene prueba gratis'], 0],
            6 => ['Al terminar la prueba gratis, ¿cuánto paga al año el negocio que usted inscribió?', [$plan, self::plata(Moneda::convertir(20000, Moneda::COP, Moneda::actual())), self::plata(Moneda::convertir(1000000, Moneda::COP, Moneda::actual()))], 0],
            7 => ['¿Qué debe hacer para que el negocio que usted consiguió quede a su nombre?', ['Llamar a LocalPro después', 'Que se registre con su enlace o escriba su código de asesor', 'Nada, todos los negocios quedan a su nombre'], 1],
            8 => ['¿Cuándo gana usted la comisión de ' . $com . ' por el negocio que inscribió?', ['Apenas el negocio se registra', 'Cuando el negocio paga su plan anual', 'Cada vez que el negocio vende algo'], 1],
            9 => ['¿Qué necesita usted para seguir activo y recibir sus comisiones?', ['Hacer mínimo una venta nueva cada mes', 'Pagar una mensualidad a LocalPro', 'Nada'], 0],
            10 => ['¿Qué le ofrece la página web al negocio que usted inscribió?', ['Solo mostrar su logo', 'Sus productos por categorías con botón para comprar por WhatsApp y aparecer en Google', 'Juegos para sus clientes'], 1],
            11 => ['Un administrador de un conjunto residencial le pregunta si LocalPro le sirve. ¿Qué le responde?', ['Sí, para cobrar la administración, registrar pagos, ver morosos y más', 'No, solo sirve para tiendas de ropa', 'Solo sirve para restaurantes'], 0],
            12 => ['Acaba de inscribir un negocio. ¿Qué es lo mejor que puede hacer en ese momento?', ['Irse y volver cuando termine la prueba', 'Ayudarle a subir sus primeros productos y hacer su primera venta', 'Cobrarle de una vez'], 1],
            13 => ['El negocio que usted inscribió renueva su plan al año siguiente. ¿Qué pasa con usted?', ['Gana una comisión de renovación', 'Pierde su comisión', 'No pasa nada'], 0],
            14 => ['El dueño del negocio que usted inscribió tiene 2 vendedores. ¿Cómo controla la plata de cada uno?', ['No se puede', 'Cada vendedor abre y cierra su caja con cuadre exacto', 'Anotándolo en un cuaderno'], 1],
            15 => ['Un negocio quiere llevar la nómina de sus empleados en LocalPro, pero no quiere enviarla a la DIAN. ¿Se puede?', ['No, toda nómina se envía obligatoriamente a la DIAN', 'Sí, escoge "Nómina sin DIAN" y la maneja solo de forma interna', 'Solo si paga un plan adicional'], 1],
            17 => ['Un negocio quiere un solo enlace para poner en la biografía de Instagram con su WhatsApp, su ubicación y sus promociones. ¿Qué le muestra?', ['Mis enlaces: su página localproo.com/@negocio', 'Que cree una página web aparte', 'No se puede'], 0],
            18 => ['En "Mis enlaces", el negocio quiere que una promoción desaparezca sola cuando se acabe. ¿Qué hace?', ['La borra a mano ese día', 'Programa el enlace con fecha "hasta"', 'Cambia de tema'], 1],
            19 => ['Una funeraria le pregunta si LocalPro le sirve para mostrar los obituarios en los televisores de sus salas. ¿Qué le responde?', ['No, solo sirve para tiendas', 'Sí: con Obituarios elige la sala, sube la foto y el obituario sale solo en el televisor de esa sala', 'Solo si compra un televisor especial'], 1],
            20 => ['El dueño de un negocio dice que el menú tiene muchas opciones que no usa. ¿Qué le muestra?', ['Personalizar menú: apaga lo que no usa sin borrar nada', 'Que cree otra cuenta', 'Que no se puede cambiar'], 0],
            21 => ['Un negocio no quiere que en su página aparezcan productos que ya no tiene. ¿Qué hace?', ['Borra los productos', 'En los datos del negocio elige mostrar solo los productos con existencias', 'Desactiva la página'], 1],
            22 => ['Un contador le pregunta qué hace la herramienta de Contabilidad de LocalPro. ¿Qué le responde?', ['Cruza las facturas de la DIAN con su contabilidad, revisa IVA y retenciones y le deja el borrador del 350', 'Le presenta las declaraciones en la DIAN sin revisar', 'Solo sirve para imprimir facturas'], 0],
            23 => ['¿Cuál es la mejor forma de mostrarle la herramienta de Contabilidad a un contador en pocos minutos?', ['Pedirle todos los archivos de sus clientes primero', 'Usar el botón "Probar con datos de ejemplo"', 'Mandarle un PDF'], 1],
            24 => ['¿Con qué enlace inscribe a un contador para que su cuenta quede como contador y a su nombre?', ['localproo.com/contadores/SU-CÓDIGO', 'Cualquier enlace de internet', 'No se puede inscribir contadores'], 0],
            25 => ['Un contador le pregunta si LocalPro presenta la declaración en la DIAN por él. ¿Qué le responde?', ['Sí, la envía sola', 'No: deja el borrador listo y él la presenta en la DIAN con su firma electrónica', 'Sí, pero solo los lunes'], 1],
            26 => ['¿Cómo le ayuda el calendario tributario al contador?', ['Le muestra cuándo vence la retención y el IVA de cada cliente y le avisa al correo antes del vencimiento', 'Le cambia las fechas de la DIAN', 'No sirve para contadores'], 0],
            27 => ['El dueño quiere que su vendedor de confianza también pueda crear productos, pero no ver las ganancias. ¿Qué hace?', ['Le da su propia clave de dueño', 'En Usuarios → Permisos le activa "Crear productos" y deja apagado "Ver reportes"', 'No se puede: solo el dueño crea productos'], 1],
            28 => ['¿Cuántos contactos le salen cada día en "Mis contactos" para ofrecerles LocalPro?', ['20, con el mensaje y su enlace de prueba gratis listos', 'Ninguno, hay que escribir todo a mano', 'Solo 1 a la semana'], 0],
            29 => ['Un dueño de negocio quiere conseguir clientes nuevos. ¿Qué le muestra de LocalPro?', ['Que suba los contactos de su celular en Clientes y use "Contactar clientes" para escribirles con el enlace de su tienda', 'Que compre una base de datos por internet', 'Nada, LocalPro no ayuda con eso'], 0],
            30 => ['Un restaurante quiere que la cocina solo prepare lo que ya se pagó. ¿Cómo lo deja en LocalPro?', ['En Pedidos → Configurar elige "Paga primero": el pedido llega a cocina apenas caja lo cobra', 'No se puede, la cocina ve todo siempre', 'Tiene que llamar a soporte'], 0],
            31 => ['Una granja tiene taquilla de entradas, paseos con animales y restaurante. ¿Cómo organiza a su equipo?', ['Crea roles propios (Entradas, Paseos con animales, Cocina…) y cada estación ve en su pantalla solo lo que le toca', 'Todos deben usar el mismo usuario', 'LocalPro solo sirve para tiendas de ropa'], 0],
            32 => ['Una barbería vende cortes y también ceras para el cabello. ¿Cómo lo maneja en LocalPro?', ['Activa servicios: los cortes los crea como Servicio (sin inventario, siempre disponibles) y las ceras como Producto con su cantidad', 'Tiene que inventar una cantidad de 999 cortes', 'LocalPro solo sirve para productos'], 0],
            33 => ['Un organizador de fiestas quiere vender las entradas por Nequi y que nadie entre dos veces con la misma boleta. ¿Qué le muestra?', ['LocalProo Eventos: la gente se registra en la página del evento, él aprueba el pago y cada uno recibe un QR único que se escanea una sola vez en la puerta', 'Que imprima boletas de papel', 'Que use un Excel'], 0],
            34 => ['Un organizador ya creó su evento. ¿Qué le recomienda antes de compartir el enlace?', ['Dejarlo en Borrador, registrarse él mismo, aprobar, escanear en Puerta y anular la prueba', 'Publicarlo de una vez sin revisar', 'Imprimir las boletas'], 0],
            35 => ['Un odontólogo le pregunta cómo sabe cuánto le debe cada paciente. ¿Qué le muestra?', ['El plan de tratamiento: total, abonos que entran a la caja y saldo, y la lista "Tratamientos y saldos"', 'Que lo anote en un cuaderno', 'Que haga una venta por cada cita'], 0],
            37 => ['Un odontólogo pierde muchas citas porque los pacientes no llegan. ¿Qué le muestra?', ['El recordatorio automático con enlace para confirmar o cancelar, y las citas en línea', 'Que llame a cada paciente', 'Nada, eso no se puede'], 0],
            38 => ['Un ortodoncista quiere saber quién le debe cuotas. ¿Qué le muestra?', ['El plan de ortodoncia con cuota mensual: le dice quién va atrasado y le arma el mensaje de cobro', 'Una hoja de Excel aparte', 'Los separados'], 0],
            36 => ['Un odontólogo ya marcó caries y extracciones en el odontograma. ¿Cómo arma el presupuesto?', ['Con "Pasar al plan de tratamiento": se arma solo con lo que está en rojo y los precios de sus servicios', 'Lo escribe en Word', 'Tiene que crear una cotización de alquiler'], 0],
            39 => ['Un negocio le dice que paga una app para editar los videos de sus redes. ¿Qué le muestra de LocalPro?', ['LocalProCut: el editor de videos gratis, sin marca de agua ni publicidad, que se instala como app', 'Que siga pagando su app', 'Que LocalPro no sirve para redes'], 0],
            41 => ['¿Qué herramientas le da LocalPro para promocionarse en sus estados?', ['Imágenes listas en "Vende más · estados" y LocalProCut, el editor de videos gratis', 'Ninguna, todo lo tiene que pagar aparte', 'Solo un correo de bienvenida'], 0],
            40 => ['Una tienda de ropa tiene muchos separados que se vencen sin que el cliente vuelva. ¿Qué le muestra?', ['La campanita de notificaciones con los separados por vencer y que pida el correo del cliente: le llega un aviso 3 días antes, el día que vence y al día siguiente', 'Que borre los separados', 'Que llame a cada cliente todos los días'], 0],
            16 => ['El negocio que usted inscribió le paga a un empleado menos del salario mínimo por medio tiempo. ¿Puede liquidarlo en LocalPro?', ['No, el sistema solo acepta el salario mínimo', 'Sí, con la liquidación personalizada pone el salario que pagan', 'Solo si lo envía a la DIAN'], 1],
        ];
    }

    /** Escoge las preguntas del examen al azar */
    public static function armarExamen(): array
    {
        $ids = array_values(array_intersect(self::PREGUNTAS_PRUEBA, array_keys(self::preguntas())));
        shuffle($ids);
        return array_slice($ids, 0, min(self::cantidadPreguntas(), count($ids)));
    }
}

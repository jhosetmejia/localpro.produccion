<?php

namespace App\Support;

/**
 * "Aprende LocalPro": cursos cortos para el dueño del negocio y su equipo (vendedores).
 * Cada curso tiene lecciones de 2 a 4 minutos y una prueba fácil de 3 preguntas al final.
 * 'para' => 'todos' (dueño y equipo) o 'dueno' (dueño y administrador).
 * 'accion' => [nombre de la ruta, texto del botón] para practicar en la herramienta.
 */
class Academia
{
    public static function cursos(): array
    {
        return self::cursosNegocio() + self::cursosAsesor();
    }

    private static function plata($v): string
    {
        return Moneda::formato($v, Moneda::actual());
    }

    // Cursos para los asesores de LocalPro (la red comercial)
    public static function cursosAsesor(): array
    {
        $v = Comisiones::valores(Moneda::actual());
        $plan = self::plata($v['valor_plan']);
        $com = self::plata($v['nueva']['venta']);
        $renov = self::plata($v['renovacion']['venta']);
        $usd = Moneda::esExtranjera($v['moneda']); // lleva centavos (US$ o Bs)
        $otra = fn ($cop) => self::plata(Moneda::convertir($cop, Moneda::COP, $v['moneda']));
        $mes = self::plata($usd ? ceil($v['valor_plan'] / 12 * 100) / 100 : ceil($v['valor_plan'] / 12 / 100) * 100);
        $dia = self::plata($usd ? ceil($v['valor_plan'] / 365 * 100) / 100 : ceil($v['valor_plan'] / 365 / 100) * 100);

        return [
            'asesor-prospectar' => [
                'titulo' => 'Encontrar negocios para visitar', 'icono' => 'fa-map-location-dot', 'color' => '#16b34a', 'para' => 'asesor',
                'resumen' => 'Dónde están sus clientes, a quién hablarle y cómo organizar su día para vender todos los días.',
                'lecciones' => [
                    ['titulo' => 'Quién es su cliente ideal', 'min' => 3, 'accion' => null, 'contenido' => [
                        'Su cliente es el <b>dueño de un negocio pequeño o mediano</b> que todavía anota en cuaderno o en Excel: tiendas de ropa, calzado, misceláneas, tiendas de barrio, ferreterías, papelerías, restaurantes, peluquerías.',
                        'Las mejores señales: tiene inventario (muchos productos), varios vendedores o se queja de que "no sabe cuánto gana".',
                        'Empiece por lo cercano: <b>su barrio, su familia, sus amigos con negocio</b> y los negocios donde usted ya compra.',
                    ], 'tip' => 'Haga una lista de 20 negocios conocidos antes de salir a la calle. La confianza vende el doble.'],
                    ['titulo' => 'Sus contactos y la base de LocalPro', 'min' => 3, 'accion' => ['asesor.contactos', 'Ir a Mis contactos'], 'contenido' => [
                        'En <b>Mis contactos</b> suba los contactos de su celular: cada día le salen 20 para escribirles con su enlace de prueba gratis.',
                        'Además, LocalPro le da <b>contactos de negocios para hoy</b>. A cada persona se le escribe una sola vez: si usted le escribe, no le sale a ningún otro asesor.',
                        'Si usted tiene asesores en su red, marque <b>"Compartir mi base de datos con mis asesores"</b>: ellos también escriben a sus contactos (cada uno con su enlace) y a nadie se le escribe dos veces.',
                        'Si alguien se inscribe con su enlace, el negocio queda a su nombre automáticamente.',
                    ], 'tip' => 'Escriba sus 20 contactos en la mañana y dedique la tarde a visitar.'],
                    ['titulo' => 'La rutina que da resultados', 'min' => 2, 'accion' => null, 'contenido' => [
                        '<b>20 mensajes</b> por WhatsApp + <b>5 visitas</b> a negocios + <b>1 demostración</b> al día. Eso, todos los días, da ventas cada semana.',
                        'Anote a quién visitó y qué le dijo: el que dijo "más adelante" es su venta del próximo mes.',
                        'Vender es un juego de números: de cada 10 negocios que le escuchan, 2 o 3 prueban LocalPro.',
                    ], 'tip' => 'Su meta: un salario mínimo al mes son pocos planes anuales. Mire su barra de meta en el panel.'],
                ],
                'prueba' => [
                    ['p' => '¿Cuál es un buen cliente para LocalPro?', 'o' => ['Un negocio que anota todo en cuaderno', 'Una persona sin negocio', 'Un banco'], 'r' => 0],
                    ['p' => '¿Qué pasa si un negocio se inscribe con su enlace?', 'o' => ['Queda a su nombre automáticamente', 'Queda a nombre de otro asesor', 'No pasa nada'], 'r' => 0],
                    ['p' => '¿Cuál es la rutina diaria recomendada?', 'o' => ['20 mensajes, 5 visitas y 1 demostración', 'Un mensaje a la semana', 'Esperar a que lo llamen'], 'r' => 0],
                ],
            ],

            'asesor-presentar' => [
                'titulo' => 'Presentar LocalPro en 5 minutos', 'icono' => 'fa-mobile-screen-button', 'color' => '#0ea5e9', 'para' => 'asesor',
                'resumen' => 'Cómo mostrar LocalPro desde su celular para que el dueño quiera probarlo ese mismo día.',
                'lecciones' => [
                    ['titulo' => 'Abra con el dolor del dueño', 'min' => 3, 'accion' => null, 'contenido' => [
                        'No empiece hablando del sistema. Pregunte: <b>"¿Usted sabe cuánto ganó la semana pasada?"</b> o <b>"¿Cómo controla lo que venden sus empleados?"</b>',
                        'Escuche. Casi todos dicen: "más o menos", "lo anoto en un cuaderno", "se me pierde mercancía". Ese es el problema que LocalPro resuelve.',
                    ], 'tip' => 'El dueño compra tranquilidad y control, no un programa.'],
                    ['titulo' => 'La demostración', 'min' => 4, 'accion' => ['asesor.capacitacion', 'Ver la capacitación'], 'contenido' => [
                        'Muestre solo 3 cosas, en este orden: <b>1) vender en la caja</b> y mandar el tiquete por WhatsApp, <b>2) el panel</b> con ventas y ganancia del día, <b>3) la tienda en línea</b> que sale en Google.',
                        'Si tiene vendedores, muéstrele que <b>cada uno abre su caja</b> y que ellos no ven las ganancias.',
                        'Termine mostrando <b>Vender más</b>: su base de clientes y el WhatsApp marketing. Eso le trae plata nueva.',
                        'Si vende ropa, calzado o mercancía, muestre el <b>código de barras</b>: en <b>Ejemplos</b> hay etiquetas de muestra y una caja de prueba. Escanee con la cámara de su celular y el dueño ve cómo cae la prenda con su precio, sin comprar lector.',
                    ], 'tip' => 'Practique la demostración con un familiar hasta que la haga en menos de 5 minutos.'],
                    ['titulo' => 'Cierre con la prueba gratis', 'min' => 2, 'accion' => ['asesor.index', 'Ver mi enlace'], 'contenido' => [
                        'No pida la venta de una: ofrezca la <b>prueba gratis de 1 mes</b> con su enlace. Es fácil decir que sí a algo gratis.',
                        'Inscríbalo ahí mismo, con él, desde el celular. Créele 3 productos y hagan juntos la primera venta.',
                        'Un negocio que ya hizo su primera venta en LocalPro casi nunca vuelve al cuaderno.',
                    ], 'tip' => 'Nunca deje la inscripción "para después": el 80 % de los "después lo hago" nunca lo hacen.'],
                ],
                'prueba' => [
                    ['p' => '¿Con qué conviene empezar la conversación?', 'o' => ['Con una pregunta sobre el problema del dueño', 'Leyendo todas las funciones', 'Hablando del precio'], 'r' => 0],
                    ['p' => '¿Qué tres cosas se muestran en la demostración?', 'o' => ['Caja, panel y tienda en línea', 'Solo el logo', 'Los términos y condiciones'], 'r' => 0],
                    ['p' => '¿Cuándo es mejor inscribir al negocio?', 'o' => ['Ahí mismo, con él', 'Otro mes', 'Nunca'], 'r' => 0],
                ],
            ],

            'asesor-objeciones' => [
                'titulo' => 'Objeciones y cierre del plan anual', 'icono' => 'fa-comments-dollar', 'color' => '#f59e0b', 'para' => 'asesor',
                'resumen' => "Responder \"está caro\", \"ya tengo cuaderno\" y convertir la prueba gratis en plan anual de $plan.",
                'lecciones' => [
                    ['titulo' => '"Está caro"', 'min' => 3, 'accion' => null, 'contenido' => [
                        "El plan anual vale <b>$plan</b>: son unos <b>$mes al mes</b>, menos de <b>$dia al día</b>.",
                        'Compárelo: "¿Cuánto pierde al mes en mercancía que no sabe dónde quedó o en ventas que no se anotaron?" Casi siempre es más que eso.',
                        'Recuérdele que incluye la caja, el inventario, los vendedores, la tienda en línea y Vender más, todo en uno.',
                    ], 'tip' => 'Hable de "menos que un tinto al día", no de la cifra completa.'],
                    ['titulo' => '"Ya tengo cuaderno" y "no sé de tecnología"', 'min' => 3, 'accion' => null, 'contenido' => [
                        '"El cuaderno no le dice cuánto ganó, ni le avisa qué se está acabando, ni le vende por internet."',
                        'Para el que no sabe de tecnología: "Si sabe mandar un WhatsApp, sabe usar LocalPro. Y yo lo acompaño la primera semana."',
                        '"Déjeme pensarlo": pregunte con respeto <b>"¿Qué es lo que lo hace dudar?"</b>. Ahí sale la verdadera objeción.',
                    ], 'tip' => null],
                    ['titulo' => 'De prueba gratis a plan anual', 'min' => 3, 'accion' => ['asesor.index', 'Ver mis negocios'], 'contenido' => [
                        'La prueba dura 1 mes. Llame o visite al negocio en la <b>semana 1</b> (que esté usando) y en la <b>semana 2</b>, cuando le faltan 15 días (que vea sus reportes y active su plan).',
                        "Cuando el negocio paga el plan anual cuenta como <b>venta nueva</b>: usted gana <b>$com</b>, y cada año que renueve gana <b>$renov</b> de por vida. Para cobrar debe hacer mínimo una venta nueva cada mes.",
                        'Cobre con el botón <b>Cobrar</b> de Mis negocios: le llega al negocio un enlace para pagar con tarjeta, PSE o Nequi.',
                    ], 'tip' => 'El negocio que ve su ganancia en el panel se renueva solo. Ayúdelo a poner los costos de sus productos.'],
                ],
                'prueba' => [
                    ['p' => "El plan anual de $plan equivale aproximadamente a…", 'o' => ["$mes al mes", $otra(500000) . ' al mes', $otra(1000) . ' al año'], 'r' => 0],
                    ['p' => 'El cliente dice "déjeme pensarlo". ¿Qué pregunta?', 'o' => ['¿Qué es lo que lo hace dudar?', 'Nada, se va', 'Le baja el precio a la mitad'], 'r' => 0],
                    ['p' => '¿Cuándo gana usted la comisión de venta nueva?', 'o' => ['Cuando el negocio paga el plan anual', 'Cuando empieza la prueba gratis', 'Cuando lo saluda'], 'r' => 0],
                ],
            ],

            'asesor-equipo' => [
                'titulo' => 'Construya su equipo y suba de rango', 'icono' => 'fa-sitemap', 'color' => '#8b5cf6', 'para' => 'asesor',
                'resumen' => 'Sumar asesores con su enlace, acompañarlos y crecer de asesor a líder.',
                'lecciones' => [
                    ['titulo' => 'Sumar asesores', 'min' => 3, 'accion' => ['asesor.red', 'Ver mi red'], 'contenido' => [
                        'Comparta su enlace para sumar asesores (<b>localproo.com/unete/SU-CÓDIGO</b>) con personas que quieran un ingreso extra: estudiantes, vendedores, mamás emprendedoras.',
                        'Al registrarse hacen el curso con certificado y quedan en su línea. En su panel ve quién va haciendo el curso y puede animarlo por WhatsApp.',
                    ], 'tip' => 'Sume personas que ya venden algo: tienen contactos y saben hablar con clientes.'],
                    ['titulo' => 'Acompañe a su gente', 'min' => 3, 'accion' => ['aprende.index', 'Ver cómo va mi línea'], 'contenido' => [
                        'Su equipo gana si usted le enseña. Pídales que hagan los cursos de <b>Aprende</b>: aquí ve cómo va cada uno.',
                        'Hagan juntos las primeras visitas: el nuevo aprende mirándolo vender.',
                        'Felicite en público cada primera venta del equipo: eso motiva más que cualquier regaño.',
                    ], 'tip' => 'Una reunión corta por WhatsApp cada lunes con metas de la semana mantiene al equipo activo.'],
                    ['titulo' => 'Cómo se sube de rango', 'min' => 2, 'accion' => ['asesor.index', 'Ver mi avance'], 'contenido' => [
                        'Para subir de rango necesita negocios que <b>pagaron su plan anual</b> y asesores que usted sumó y están activos. Su barra de avance está en el panel.',
                        'Las pruebas gratis no cuentan hasta que el negocio paga.',
                        'Por cada negocio que venda o renueve alguien que usted sumó gana una comisión, y al subir gana también por las ventas y renovaciones de su equipo. Recuerde: para cobrar debe hacer mínimo una venta nueva cada mes.',
                    ], 'tip' => null],
                ],
                'prueba' => [
                    ['p' => '¿Cómo suma un asesor a su línea?', 'o' => ['Con su enlace /unete', 'Llamando a LocalPro', 'No se puede'], 'r' => 0],
                    ['p' => '¿Las pruebas gratis cuentan para subir de rango?', 'o' => ['No, hasta que el negocio pague', 'Sí, todas', 'Solo las de los lunes'], 'r' => 0],
                    ['p' => '¿Qué ayuda más a que su equipo venda?', 'o' => ['Enseñarles y acompañarlos', 'Dejarlos solos', 'Regañarlos'], 'r' => 0],
                ],
            ],
        ];
    }

    // Cursos para los negocios (dueño y vendedores)
    public static function cursosNegocio(): array
    {
        return [
            'localprocut' => [
                'titulo' => 'LocalProCut: edite videos gratis (curso básico)', 'icono' => 'fa-scissors', 'color' => '#7a3dff', 'para' => ['todos', 'asesor'],
                'resumen' => 'Edite los videos de su negocio en el celular como en CapCut, gratis y sin marca de agua: cortar, ordenar, subtítulos automáticos, música, efectos y exportar para estados, TikTok y Reels.',
                'lecciones' => [
                    ['titulo' => 'Qué es LocalProCut y cómo abrirlo', 'min' => 2, 'accion' => ['cut', 'Abrir LocalProCut'], 'contenido' => [
                        '<b>LocalProCut</b> es el editor de videos de LocalProo: <b>gratis, sin marca de agua y sin publicidad</b>. Funciona en el celular (iPhone o Android) y en el computador.',
                        'Ábralo en el menú <b>Editar videos · App</b>, con el botón <b>Editar videos · LocalProCut</b> del inicio, en <b>Mis redes</b> o en <b>localproo.com/cut</b>.',
                        'Sus videos <b>no se suben a internet</b>: todo se edita en su propio equipo. Por eso es privado y no gasta datos subiendo el video.',
                        'Si no tiene la app de LocalPro, toque <b>Descargar la app LocalProCut</b>: le queda su propio ícono. En iPhone: Safari → Compartir → <b>Agregar a inicio</b>.',
                    ], 'tip' => 'Su edición queda guardada en el equipo: si cierra la página, al volver le pregunta si quiere seguir editando.'],
                    ['titulo' => 'Agregar, cortar y ordenar sus videos', 'min' => 3, 'accion' => ['cut', 'Practicar'], 'contenido' => [
                        'Toque <b>+ Agregar videos o fotos</b> y escoja uno o varios. Quedan en la <b>línea de tiempo</b>, uno detrás de otro.',
                        'Toque un clip para ver sus herramientas: <b>Dividir</b> corta donde está la línea blanca, <b>Eliminar</b> quita el pedazo que sobra y los <b>bordes blancos</b> del clip se arrastran para recortar el inicio o el final.',
                        '<b>Para cambiar el orden</b>, mantenga presionado un clip: todos se vuelven cuadritos, arrástrelo a su nuevo lugar y suéltelo.',
                        '¿Se equivocó? La flecha <b>↩ Deshacer</b> lo devuelve.',
                    ], 'tip' => 'Corte los primeros segundos aburridos: en redes la gente decide en 2 segundos si sigue viendo.'],
                    ['titulo' => 'Subtítulos automáticos y textos', 'min' => 3, 'accion' => ['cut', 'Poner subtítulos'], 'contenido' => [
                        'En <b>Subtítulos</b>, toque <b>Generar subtítulos automáticos</b>: el editor escucha el video y escribe lo que se dice (español, inglés o portugués). La primera vez descarga el modelo de voz.',
                        'Escoja un <b>estilo</b> (TikTok, palabra resaltada, karaoke, neón…), el tamaño, el color, cuántas palabras salen a la vez y la altura.',
                        'Con <b>Editar textos</b> corrige las palabras que la inteligencia artificial no entendió.',
                        'En <b>Texto</b> agrega un título o un precio en el momento que quiera ("¡2x1 hoy!").',
                    ], 'tip' => 'Muchas personas ven los videos sin sonido: con subtítulos entienden su mensaje igual.'],
                    ['titulo' => 'Música, velocidad, efectos y belleza', 'min' => 3, 'accion' => ['cut', 'Probar efectos'], 'contenido' => [
                        '<b>Audio:</b> agregue música de su celular, <b>extraiga el audio</b> de otro video, cambie el volumen o silencie el sonido original.',
                        '<b>Velocidad:</b> más rápido o cámara lenta, o en <b>curva</b> (Montaje, Héroe, Bala…) para darle ritmo.',
                        '<b>Transición:</b> toque el rombo ◇ entre dos clips y escoja fundido, zoom, giro, destello…',
                        '<b>Efectos, Filtros, Ajustar y Retoque:</b> cambie colores, brillo o ponga el filtro de belleza natural. Con dos dedos sobre el video hace <b>zoom</b>; con un dedo escoge qué parte se ve.',
                        '<b>Stickers y Superposición:</b> ponga emojis o su <b>logo</b> encima del video.',
                    ], 'tip' => 'Menos es más: un efecto y una transición bien puestos se ven más profesionales que diez.'],
                    ['titulo' => 'Exportar y compartir', 'min' => 3, 'accion' => ['cut', 'Exportar un video'], 'contenido' => [
                        'En <b>Relación de aspecto</b> deje <b>9:16</b> para estados, TikTok y Reels (16:9 para YouTube).',
                        'Escoja la <b>Portada</b>: el cuadro que se ve antes de darle play.',
                        'Toque <b>Exportar</b>: <b>1080p</b> es la mejor opción para redes. Deje la pantalla abierta hasta que termine (en el celular tarda un poco más).',
                        'Al final toque <b>Descargar</b> o <b>Compartir video</b> para mandarlo directo a WhatsApp, TikTok o Instagram.',
                    ], 'tip' => 'Ideas que venden: el producto en uso, "llegó mercancía nueva", el antes y después, y la promoción del día en sus estados.'],
                ],
                'prueba' => [
                    ['p' => '¿Cuánto cuesta usar LocalProCut?', 'o' => ['Es gratis, sin marca de agua ni publicidad', 'Se paga por cada video', 'Es gratis pero deja marca de agua'], 'r' => 0],
                    ['p' => '¿Cómo cambia el orden de un clip en la línea de tiempo?', 'o' => ['Lo mantiene presionado y lo arrastra a su nuevo lugar', 'Tiene que borrar todo y empezar de nuevo', 'No se puede'], 'r' => 0],
                    ['p' => '¿Qué formato usa para estados de WhatsApp, TikTok y Reels?', 'o' => ['Vertical 9:16', 'Horizontal 16:9', 'Cuadrado 1:1'], 'r' => 0],
                ],
            ],
            'primeros-pasos' => [
                'no_tipos' => ['eventos'], 'titulo' => 'Primeros pasos en LocalPro', 'icono' => 'fa-seedling', 'color' => '#16b34a', 'para' => 'todos',
                'resumen' => 'Conozca el panel, sus productos y cómo hacer su primera venta en 10 minutos.',
                'lecciones' => [
                    ['titulo' => 'Su panel en un vistazo', 'min' => 2, 'accion' => ['panel', 'Ir al panel'], 'contenido' => [
                        'El <b>panel</b> es la pantalla de inicio: ahí ve las ventas del día, lo que lleva del mes y los avisos importantes.',
                        'El <b>menú</b> de la izquierda (en el celular, el botón ☰ de arriba) lleva a todo: caja, productos, clientes, reportes y Vender más.',
                        'Si algo no le aparece en el menú, es porque su usuario no tiene permiso. El dueño lo activa en <b>Usuarios</b>.',
                    ], 'tip' => 'Agregue LocalPro a la pantalla de inicio de su celular: en Chrome toque ⋮ → "Agregar a la pantalla principal". Queda como una app.'],
                    ['titulo' => 'Sus productos', 'rutas' => [['productos', 'Nuevo producto']], 'min' => 3, 'accion' => ['productos.index', 'Ver mis productos'], 'contenido' => [
                        'Cada producto tiene nombre, precio de venta, costo y cantidad en inventario. Si vende ropa o calzado, puede manejar <b>tallas y colores</b>.',
                        'El <b>costo</b> es importante: con él LocalPro le calcula la ganancia real de cada venta.',
                        '¿Ya tiene sus productos en Excel? Súbalos en <b>Productos → Importar</b> y no tiene que crearlos uno por uno.',
                        '¿Ofrece <b>servicios</b> (cortes, consultas, reparaciones, asesorías, clases)? Actívelos en <b>Productos → Activar servicios</b> o en <b>Datos del negocio → Módulos</b>. Al crear elige <b>Producto</b> o <b>Servicio</b>: el servicio no lleva cantidad ni inventario, nunca sale "Agotado" y siempre está disponible para vender. Los ve aparte en la pestaña <b>Servicios</b>.',
                    ], 'tip' => 'Póngale foto a cada producto: se ve en la caja y en su tienda en línea, y vende mucho más.'],
                    ['titulo' => 'Su primera venta', 'rutas' => [['pos', 'Abrir la caja', 'Agregar productos', 'Cobrar']], 'min' => 3, 'accion' => ['pos.index', 'Abrir la caja'], 'contenido' => [
                        'Para vender primero se <b>abre la caja</b> con la plata que hay en el cajón (la base).',
                        'Busque el producto por nombre o código, agréguelo, elija cómo pagó el cliente (efectivo, Nequi, tarjeta…) y toque <b>Cobrar</b>.',
                        'El tiquete se imprime o se envía por <b>WhatsApp</b> al cliente si no tiene impresora.',
                    ], 'tip' => 'Registre TODAS las ventas, también las pequeñas. Así sus reportes dicen la verdad.'],
                ],
                'prueba' => [
                    ['p' => '¿Qué se hace antes de empezar a vender en el día?', 'o' => ['Abrir la caja con la base', 'Borrar las ventas de ayer', 'Cambiar los precios'], 'r' => 0],
                    ['p' => '¿Para qué sirve poner el costo de cada producto?', 'o' => ['Para que LocalPro calcule la ganancia', 'No sirve para nada', 'Para que el cliente lo vea'], 'r' => 0],
                    ['p' => 'Si el cliente no quiere tiquete de papel, ¿qué puede hacer?', 'o' => ['Enviárselo por WhatsApp', 'No registrar la venta', 'Anotarla en un cuaderno'], 'r' => 0],
                ],
            ],

            'caja' => [
                'no_tipos' => ['eventos'], 'titulo' => 'La caja paso a paso', 'icono' => 'fa-cash-register', 'color' => '#0ea5e9', 'para' => 'todos',
                'resumen' => 'Abrir, vender escaneando el código de barras, cobrar, devoluciones, anotar los gastos y cerrar la caja sin descuadres.',
                'lecciones' => [
                    ['titulo' => 'Abrir la caja', 'min' => 2, 'accion' => ['pos.index', 'Ir a la caja'], 'contenido' => [
                        'Cada vendedor abre <b>su propia caja</b> al empezar el turno, con el dinero que recibe en el cajón.',
                        'Cuente la base delante de quien se la entrega y escríbala exacta.',
                    ], 'tip' => 'Una caja por persona: así cada uno responde por sus ventas y su plata.'],
                    ['titulo' => 'Cobrar bien', 'min' => 3, 'accion' => ['metodos-pago.index', 'Ver métodos de pago'], 'contenido' => [
                        'Elija siempre el <b>método de pago real</b>: si pagó por Nequi, márquelo como Nequi, no como efectivo. Al cierre, eso es lo que cuadra.',
                        'Si el cliente paga con billete grande, LocalPro le dice cuánto devolver.',
                        'Para dejar un producto apartado use <b>Separados</b>: el cliente abona y se le entrega al completar. En la lista ve <b>quién lo vendió</b> y <b>quién lo entregó</b>.',
                        '¿Restaurante o cafetería? Venda <b>tiqueteras</b> (por ejemplo, 20 almuerzos pagados por adelantado) en el menú <b>Tiquetera</b>: cada día busca al cliente y toca <b>Marcar almuerzo</b>, sin volver a cobrarle.',
                        '¿Restaurante, cafetería o granja? Use <b>Pedidos</b>: el mesero toma el pedido en el celular, caja lo cobra, la cocina (o la cafetería, las entradas…) lo ve en su pantalla y al mesero le suena cuando está listo. El manual completo está en <b>Pedidos → Cómo funciona</b>.',
                    ], 'tip' => 'Revise la transferencia en su celular ANTES de entregar el producto.'],
                    ['titulo' => 'Devoluciones y cambios', 'min' => 2, 'accion' => ['pos.ventas', 'Ver ventas'], 'contenido' => [
                        'Para ver <b>qué se vendió</b>, en Ventas toque <b>👁 productos</b> debajo del número de la venta: salen la foto, la talla o color, la cantidad y el precio.',
                        'Busque la venta original y haga la <b>devolución</b> desde ahí: el producto vuelve al inventario y la plata sale de la caja.',
                        'Si registró una devolución <b>por error</b>, el dueño o el administrador entra a <b>Corregir venta</b> de esa venta y toca <b>Anular devolución</b>.',
                        'Nunca borre una venta para "corregir": haga la devolución. Así queda registro de todo.',
                        'Si en la caja se digitaron productos <b>de más</b> (aunque la caja ya esté cerrada), el dueño o el administrador usa <b>Corregir venta</b> en Ventas: baja la cantidad o corrige el precio mal digitado (ej. se vendió en $150.000 y se registró en $125.000) o el método de pago (Efectivo por Transferencia), el producto vuelve al inventario y la caja y los reportes se cuadran solos.',
                        'Si se registró como venta y era un <b>separado</b>, el dueño o el administrador entra a <b>Corregir venta</b> y toca <b>Fue un separado</b>: queda con la misma fecha y lo que pagó pasa como abono.',
                        'Si un <b>abono</b> quedó mal registrado o repetido, el dueño o el administrador abre el separado (aunque esté cancelado) y toca el botón rojo <b>Anular abono</b>: deja de contar y la caja se cuadra sola. Si cancela un separado sin marcar <b>Devolverle el dinero</b>, el abono sigue contando en la caja.',
                        'Si se vendió algo y <b>no se registró</b>, el dueño o el administrador usa <b>Registrar venta olvidada</b> en Ventas: queda con la fecha y en la caja de ese día, descuenta el inventario y el cierre se vuelve a cuadrar.',
                    ], 'tip' => 'Si al cerrar le sobra o le falta plata por un error al digitar, avísele al dueño: con Corregir venta o Registrar venta olvidada la caja queda cuadrada.'],
                    ['titulo' => 'Cerrar la caja sin descuadres', 'min' => 3, 'accion' => ['cajas.index', 'Ver mis cajas'], 'contenido' => [
                        'Al final del turno cuente el efectivo y escriba lo que hay. LocalPro compara con lo que debería haber.',
                        'Si hay <b>faltante o sobrante</b>, escriba el motivo en la nota. Es normal un error pequeño; lo importante es explicarlo.',
                        'El dueño ve el reporte de cada cierre con las ventas por método de pago.',
                    ], 'tip' => 'Cierre todos los días, aunque haya vendido poco: una caja abierta varios días mezcla las ventas y es más difícil encontrar un descuadre.'],
                    ['titulo' => 'Anotar los egresos (gastos)', 'min' => 3, 'accion' => ['egresos.index', 'Ir a Egresos'], 'contenido' => [
                        'Cada vez que salga plata del negocio (un domicilio, bolsas, el internet, un arreglo) anótela en <b>Egresos</b>: qué fue, cuánto, el tipo de gasto y cómo se pagó. Si tiene el recibo, tómele una foto.',
                        'Si lo paga <b>en efectivo con la plata de su caja abierta</b>, LocalPro lo descuenta solo del efectivo que debe haber. Así la caja cuadra al cerrar y no aparece un "faltante".',
                        'Usted ve <b>sus egresos y los de sus compañeros</b>. Los que anota el dueño o el administrador solo los ve él. El dueño ve todo y sabe en qué se va la plata del negocio.',
                    ], 'tip' => 'Anote el gasto en el momento, no al final del día: así no se le olvida y la caja cuadra.'],
                    ['titulo' => 'Vender escaneando el código de barras', 'min' => 2, 'accion' => ['pos.index', 'Probar en la caja'], 'contenido' => [
                        'Cada producto (y cada talla y color) tiene su <b>código de barras</b> en la etiqueta. En la caja toque el botón de la <b>cámara</b> 📷, apunte a la etiqueta y el producto cae a la venta con su precio. Suena un pitido en cada lectura.',
                        'La cámara queda abierta: escanee una prenda tras otra y al final cobre. Si el negocio tiene <b>pistola lectora</b>, también sirve: el código entra solo.',
                        'Si una etiqueta no se lee (arrugada, rota o con poca luz), busque el producto por nombre y pídale al dueño que la vuelva a imprimir.',
                    ], 'tip' => 'Escanear evita equivocarse de talla, color o precio: lo que se vende es exactamente lo que se descuenta del inventario.'],
                    ['titulo' => 'Su impresora de tiquetes', 'rutas' => [['impresora', 'Tamaño del rollo', 'Imprimir prueba', 'Guardar']], 'min' => 3, 'accion' => ['impresora.edit', 'Ajustar mi impresora'], 'contenido' => [
                        '¿El tiquete sale <b>cortado o corrido</b>? Entre al menú <b>Impresora</b> (lo puede hacer el dueño, el administrador o <b>el cajero</b> desde su computador) y elija su rollo: <b>80 mm</b> (el más común) o <b>58 mm</b>. LocalPro ya dibuja el tiquete con el ancho real que imprime (72 o 48 mm) y centrado.',
                        'Ajuste con las barras: <b>Ancho que imprime</b> (si se cortan las letras de los lados), <b>Mover a los lados</b> (si sale corrido), <b>Tamaño de la letra</b>, <b>Negrita</b> (si sale pálido) y <b>Espacio al final</b> (para que el cortador no corte el texto).',
                        'Toque <b>Imprimir prueba</b>: las marcas <b>|&lt;</b> y <b>&gt;|</b> deben salir completas a los dos lados. Cuando quede bien, <b>Guardar</b>: aplica al tiquete, los recibos y la comanda de cocina.',
                        '<b>¿Tiene varias cajas o varios computadores?</b> Cada uno puede tener su propio ajuste: en <b>¿Para qué computador es este ajuste?</b> marque <b>Solo este computador</b> y guarde (el cajero siempre guarda así). Ese equipo queda con su impresora y no cambia los demás. El dueño puede marcar <b>Todos los computadores</b> para un ajuste general. Si borran el historial del navegador, toca guardarlo otra vez.',
                        'En la ventana de imprimir de Chrome (una sola vez por computador): elija la impresora térmica, <b>Márgenes: Ninguno</b>, <b>Escala 100 %</b> y quite <b>Encabezados y pies de página</b>.',
                        '¿Tiene <b>dos impresoras</b> (caja y cocina)? Ajuste cada una en su pestaña: <b>Impresora de caja</b> (tiquetes, facturas, cuadre, recibos) e <b>Impresora de cocina</b> (comandas). Lo mejor es tener cada una en su propio aparato: Chrome recuerda la impresora de cada uno. Si están en el mismo computador, revise en la ventana de imprimir cuál está elegida.',
                        'Los ajustes son <b>solo de su negocio</b>: no cambian los tiquetes de otros. Si algo quedó mal, toque <b>Quitar el ajuste de este computador</b> (o el dueño, <b>Quitar el ajuste general del negocio</b>) y vuelve a salir como venía.',
                    ], 'tip' => 'En el tiquete también sale el botón "¿Sale cortado? Ajustar impresora" para llegar rápido.'],
                ],
                'prueba' => [
                    ['p' => 'El tiquete sale cortado a los lados. ¿Dónde lo arregla?', 'o' => ['En el menú Impresora, eligiendo el rollo y ajustando el ancho', 'Comprando otra impresora', 'Cambiando los precios'], 'r' => 0],
                    ['p' => 'El negocio tiene dos cajas, cada una con una impresora de distinto tamaño. ¿Cómo se ajusta?', 'o' => ['No se puede, las dos deben ser iguales', 'En cada computador: Impresora → elegir el rollo → "Solo este computador" → Guardar', 'Llamando a soporte cada día'], 'r' => 1],
                    ['p' => 'Pagó un domicilio con $8.000 de la caja. ¿Qué hace?', 'o' => ['Lo anoto en Egresos', 'No anoto nada', 'Lo saco y lo repongo otro día'], 'r' => 0],
                    ['p' => 'El cliente pagó por Nequi. ¿Cómo se registra?', 'o' => ['Como Nequi', 'Como efectivo', 'No se registra'], 'r' => 0],
                    ['p' => 'Si me equivoqué en una venta, ¿qué hago?', 'o' => ['Hago una devolución', 'Borro la venta', 'Lo dejo así'], 'r' => 0],
                    ['p' => 'Ayer se vendió algo y no se registró. ¿Qué se hace?', 'o' => ['El dueño o el administrador usa "Registrar venta olvidada" con la caja de ayer', 'Se vende hoy como si fuera de hoy', 'No se hace nada'], 'r' => 0],
                    ['p' => 'Al cerrar falta plata. ¿Qué hago?', 'o' => ['Escribo el motivo en la nota del cierre', 'No cierro la caja', 'Cambio el valor de una venta'], 'r' => 0],
                    ['p' => '¿Cómo agrego rápido una prenda a la venta?', 'o' => ['Escaneo su código de barras con la cámara', 'Escribo el precio a mano', 'Le tomo una foto y la envío'], 'r' => 0],
                ],
            ],

            'tecnicas-de-venta' => [
                'no_tipos' => ['eventos'], 'titulo' => 'Técnicas de venta', 'icono' => 'fa-handshake', 'color' => '#f59e0b', 'para' => ['todos', 'asesor'],
                'resumen' => 'Cómo atender, ofrecer y cerrar la venta en el mostrador y por WhatsApp.',
                'lecciones' => [
                    ['titulo' => 'El saludo que vende', 'min' => 2, 'accion' => null, 'contenido' => [
                        'Salude en los primeros <b>10 segundos</b>, con una sonrisa y mirando a los ojos. El cliente que se siente ignorado se va.',
                        'Cambie "¿le ayudo en algo?" (la respuesta casi siempre es "no, gracias") por una pregunta abierta: <b>"¿Busca algo para usted o para regalar?"</b>',
                    ], 'tip' => 'Aprenda el nombre de sus clientes frecuentes. Es lo que más fideliza.'],
                    ['titulo' => 'Escuchar antes de ofrecer', 'min' => 3, 'accion' => null, 'contenido' => [
                        'Haga 2 o 3 preguntas: <b>¿para qué ocasión? ¿qué talla o tamaño? ¿qué colores le gustan?</b>',
                        'Muestre <b>máximo 3 opciones</b>. Con demasiadas, el cliente se confunde y dice "lo pienso".',
                        'Hable de lo que gana el cliente ("le dura años", "le queda perfecto para el trabajo"), no solo del producto.',
                    ], 'tip' => null],
                    ['titulo' => 'Cuando dicen "está caro"', 'min' => 3, 'accion' => null, 'contenido' => [
                        'No baje el precio de una. Primero pregunte: <b>"¿Comparado con qué?"</b> y explique la calidad o la garantía.',
                        'Ofrezca una alternativa más económica, o <b>separado con abono</b> si no le alcanza hoy.',
                        'Si da descuento, que sea por algo: llevar 2 unidades, pagar en efectivo, cliente frecuente.',
                    ], 'tip' => 'Un "no" de hoy puede ser un cliente de mañana: pida su WhatsApp para avisarle de promociones.'],
                    ['titulo' => 'Cerrar y vender más', 'min' => 3, 'accion' => null, 'contenido' => [
                        'Cierre con una pregunta de opción: <b>"¿Se lleva la negra o la azul?"</b> en vez de "¿se lo lleva?".',
                        'Antes de cobrar ofrezca un <b>complemento</b>: a la camisa, el cinturón; al celular, el protector. Así sube el valor de cada venta.',
                        'Despídase invitando a volver y a seguir su tienda en línea.',
                    ], 'tip' => null],
                ],
                'prueba' => [
                    ['p' => '¿Cuál pregunta ayuda más a vender al saludar?', 'o' => ['¿Busca algo para usted o para regalar?', '¿Le ayudo en algo?', '¿Va a comprar?'], 'r' => 0],
                    ['p' => '¿Cuántas opciones conviene mostrar a la vez?', 'o' => ['Máximo 3', 'Todas las que haya', 'Solo una'], 'r' => 0],
                    ['p' => 'El cliente dice "está caro". ¿Qué hace primero?', 'o' => ['Preguntar "¿comparado con qué?" y explicar el valor', 'Bajar el precio de una', 'Decirle que se vaya'], 'r' => 0],
                ],
            ],

            'vender-mas' => [
                'no_tipos' => ['eventos'], 'titulo' => 'Vender más con LocalPro', 'icono' => 'fa-rocket', 'color' => '#22c55e', 'para' => 'todos',
                'resumen' => 'Base de datos, WhatsApp marketing, tienda en línea y redes para conseguir más clientes.',
                'lecciones' => [
                    ['titulo' => 'Su base de datos de clientes', 'min' => 3, 'accion' => ['vender.index', 'Ir a Vender más'], 'contenido' => [
                        'El activo más valioso de su negocio son sus clientes. Guarde el <b>nombre y el WhatsApp</b> de cada uno en cada venta.',
                        'Suba su Excel o los contactos de su celular en <b>Vender más</b>: LocalPro los organiza sin repetir a nadie.',
                    ], 'tip' => 'Pida el WhatsApp con un motivo: "para avisarle cuando llegue mercancía nueva".'],
                    ['titulo' => 'WhatsApp marketing', 'min' => 3, 'accion' => ['clientes.contactar', 'Contactar clientes'], 'contenido' => [
                        'Cada día a usted y a su equipo les salen clientes para escribirles con un toque, con un mensaje listo y el enlace de su tienda.',
                        'A cada persona se le escribe <b>una sola vez</b>: nadie del equipo le repite el mensaje.',
                        'Marque <b>"Compartir mi base de datos con mis asesores"</b> para que sus vendedores también reciban contactos; ellos eligen si mandan su mensaje o el mensaje normal.',
                        'Escriba de 9 a. m. a 7 p. m. y si alguien pide no recibir más mensajes, márquelo como "No le interesa" (Ley 1581 de datos personales).',
                    ], 'tip' => 'Lo mejor es poco y todos los días: 20 mensajes diarios venden más que 500 de una vez.'],
                    ['titulo' => 'Su tienda en línea', 'min' => 2, 'accion' => ['negocio.edit', 'Configurar mi tienda'], 'contenido' => [
                        'Su catálogo en internet con botón de <b>comprar por WhatsApp</b>, que además aparece en Google.',
                        'Compártala en sus estados de WhatsApp, en la biografía de Instagram y en sus grupos. En el panel ve cuántas visitas tiene.',
                        'Los productos salen siempre <b>del más barato al más caro</b>: los precios bajos enganchan al cliente y lo hacen seguir mirando.',
                    ], 'tip' => 'Publique en sus estados un producto distinto cada día con el enlace de su tienda.'],
                    ['titulo' => 'Su tienda en el Marketplace LocalProo', 'min' => 2, 'accion' => ['negocio.edit', 'Configurar mi tienda'], 'contenido' => [
                        'En <b>localproo.com/marketplace</b> están todas las tiendas en línea de LocalPro, como un Mercado Libre de negocios locales.',
                        'Su tienda y sus productos aparecen solos: basta con tener la tienda en línea activa y productos con foto.',
                        'El cliente busca un producto, compara precios y entra a su tienda a comprarle por WhatsApp. Usted no paga comisión por esas ventas.',
                    ], 'tip' => 'Ponga buenas fotos y precios claros: en el Marketplace su producto queda al lado del de otras tiendas.'],
                    ['titulo' => 'Facebook, Instagram y Mis enlaces', 'min' => 2, 'accion' => ['redes.index', 'Ir a Mis redes'], 'contenido' => [
                        'En <b>Mis redes</b> responde los mensajes de Messenger e Instagram en un solo lugar y publica sus productos con foto y precio.',
                        'En <b>Mis enlaces</b> arma una página con su WhatsApp, redes y promociones para poner en un código QR en el mostrador.',
                    ], 'tip' => 'Responda rápido: el cliente que escribe por redes casi siempre le escribe también a la competencia.'],
                    ['titulo' => 'Edite sus videos gratis con LocalProCut', 'min' => 3, 'accion' => ['cut', 'Abrir LocalProCut'], 'contenido' => [
                        'Con su cuenta tiene <b>LocalProCut</b>, el editor de videos de LocalProo: gratis, <b>sin marca de agua y sin publicidad</b>. Está en el menú <b>Editar videos · App</b> y en <b>Mis redes</b>.',
                        'Agregue sus videos o fotos y use la barra de abajo, igual que CapCut: <b>Editar</b> (dividir, zoom, volumen), <b>Audio</b> (música o extraer audio), <b>Texto</b>, <b>Subtítulos automáticos</b>, <b>Velocidad</b> (normal o en curva), <b>Transición</b> y <b>Filtros</b> de belleza.',
                        'Toque <b>Exportar</b> y elija la calidad: 1080p, 2K a 60 fps (4K en el computador). Lo descarga o lo comparte directo a WhatsApp, TikTok o Instagram.',
                        'Puede instalarlo como app en su celular con el botón <b>Descargar app</b>: le queda el ícono <b>LocalProCut</b>.',
                    ], 'tip' => 'Un video corto (15 a 30 segundos) del producto en uso, con subtítulos, vende más que una foto. Publíquelo en sus estados todos los días.'],
                    ['titulo' => 'Comparta LocalProo y gane', 'min' => 2, 'accion' => ['beneficios.index', 'Ver mi código'], 'contenido' => [
                        'Su negocio tiene un <b>código (LCT-…)</b> y un enlace. Compártalo con otros dueños de negocio: su colega recibe <b>1 mes gratis</b>.',
                        'Cada vez que ese negocio pague su <b>plan anual</b>, a usted se le abona un valor <b>de por vida</b>, que se descuenta solo cuando paga su propio plan. Si alcanza, su plan le sale gratis.',
                        'Además, los negocios que recomiendan LocalProo reciben primero las herramientas nuevas y recursos como cursos y plantillas.',
                    ], 'tip' => 'Compártalo con el vecino, su proveedor o un amigo emprendedor: la recomendación de un colega vale más que cualquier anuncio.'],
                    // Solo para los negocios que ya pueden conectar su WhatsApp
                    ...(WhatsApp::visible() ? [['titulo' => 'WhatsApp masivo: una promoción para todos sus clientes', 'min' => 4, 'accion' => ['whatsapp.index', 'Ir a WhatsApp masivo'], 'contenido' => [
                        'Entre a <b>Mis redes → WhatsApp masivo</b> y toque <b>Conectar mi WhatsApp</b>. Puede seguir usando el mismo número en su celular.',
                        'En el <b>Administrador de WhatsApp</b> de Meta agregue el medio de pago: Meta le cobra directamente cada mensaje entregado (cerca de $46 por promoción en Colombia).',
                        'En <b>Plantillas</b> escriba el mensaje, con foto y botón si quiere, y envíelo a Meta para que lo apruebe.',
                        'En <b>Personas autorizadas</b> agregue a quienes le dieron permiso: pegue los números desde Excel o marque sus clientes.',
                        'En <b>Nueva campaña</b> elija la plantilla y la lista, hágase una prueba y toque <b>Enviar campaña</b>. Después ve quién la recibió, la leyó y contestó. Las respuestas llegan a <b>Mensajes</b>.',
                    ], 'tip' => 'Escriba solo a quien le autorizó. Si varias personas reportan su número, WhatsApp le frena los envíos.']] : []),
                ],
                'prueba' => [
                    ['p' => '¿Qué dato es clave guardar de cada cliente?', 'o' => ['Su WhatsApp', 'Su color favorito', 'Nada'], 'r' => 0],
                    ['p' => '¿Qué funciona mejor para escribir a los clientes?', 'o' => ['Pocos mensajes todos los días', '500 mensajes de una vez', 'Escribir a medianoche'], 'r' => 0],
                    ['p' => '¿Qué necesita para que sus productos salgan en el Marketplace LocalProo?', 'o' => ['Tener la tienda en línea activa y productos con foto', 'Pagar un anuncio aparte', 'Llamar a cada cliente'], 'r' => 0],
                    ['p' => 'Alguien pide que no le escriban más. ¿Qué hace?', 'o' => ['Lo marca como "No le interesa"', 'Le sigue escribiendo', 'Le escribe desde otro número'], 'r' => 0],
                    ['p' => '¿Con qué edita gratis los videos de sus productos, sin marca de agua?', 'o' => ['Con LocalProCut, en el menú Editar videos · App', 'Pagando un programa aparte', 'No se puede'], 'r' => 0],
                ],
            ],

            'inventario' => [
                'no_tipos' => ['eventos'], 'titulo' => 'Inventario sin pérdidas', 'icono' => 'fa-boxes-stacked', 'color' => '#8b5cf6', 'para' => 'dueno',
                'resumen' => 'Entradas de mercancía, etiquetas con código de barras, existencias, conteo físico con el celular y cómo evitar faltantes.',
                'lecciones' => [
                    ['titulo' => 'Registrar la mercancía que llega', 'min' => 3, 'accion' => ['inventario.index', 'Ver inventario'], 'contenido' => [
                        'Cada vez que llega mercancía, regístrela como <b>entrada</b> (o compra): suma al inventario y guarda el costo.',
                        'Si cambia el costo del proveedor, actualícelo: así la ganancia de los reportes es real.',
                        '¿Tiene la lista de proveedores en Excel o en una hoja de Google? En <b>Proveedores → Importar Excel de proveedores</b> la sube y LocalPro reconoce solo las columnas (nombre, NIT, celular, correo, dirección).',
                    ], 'tip' => 'Imprima las etiquetas con código de barras al registrar la entrada: vender después es mucho más rápido.'],
                    ['titulo' => 'Revisar existencias', 'min' => 2, 'accion' => ['inventario.movimientos', 'Ver movimientos'], 'contenido' => [
                        'En <b>Inventario</b> ve cuánto queda de cada producto, talla y color, y en <b>Movimientos</b> quién vendió, devolvió o ajustó.',
                        'En <b>Resumen por talla y categoría</b> puede elegir <b>varias categorías a la vez</b> (ej. Chaqueta Dama y Chaqueta Hombre): se suman, y con la <b>✕</b> quita la que no quiera.',
                        'Haga un conteo físico al menos una vez al mes y compare con LocalPro. Si no cuadra, revise los movimientos.',
                    ], 'tip' => null],
                    ['titulo' => 'Qué comprar y qué no', 'min' => 2, 'accion' => ['reportes.index', 'Ver reportes'], 'contenido' => [
                        '¿No sabe cómo hacer algo? Pregúntele a <b>Mía</b>: "¿cómo abro la caja?", "¿cómo creo un egreso?", "¿cómo cambio una foto?" y le da los pasos.',
                        'También pregúntele a <b>Mía</b> (la burbuja de ayuda) y ella le responde con los datos de su negocio: "¿qué chaqueta se vende más y en qué talla?", "¿cuánto gané este mes?", "¿cuántas me quedan?".',
                        'En <b>Reportes</b> mire los productos más vendidos: de esos nunca se debe quedar sin existencias.',
                        'Los que llevan meses sin venderse son plata quieta: póngalos en <b>promoción</b> y compre menos de esos.',
                    ], 'tip' => 'Compre seguido y poco de lo que rota, en vez de mucho de todo.'],
                    ['titulo' => 'Conteo físico con el celular', 'min' => 3, 'accion' => ['inventario.conteos.index', 'Hacer un conteo'], 'contenido' => [
                        'En <b>Inventario → Resumen</b> ve cuántas prendas tiene por <b>talla</b>, por <b>categoría</b> y por <b>color</b>, y cuánta plata hay en mercancía.',
                        'Para contar, abra un <b>Conteo físico</b> (de toda la tienda o de una categoría), toque <b>Escanear prendas</b> y pase la cámara por cada etiqueta: cada lectura suma una. También puede escribir la cantidad.',
                        'Al tocar <b>Terminé</b> el sistema le dice cuáles <b>están</b>, cuáles <b>faltan</b>, cuáles <b>no aparecieron</b> y cuáles <b>sobran</b>. El dueño revisa y con <b>Ajustar inventario</b> el sistema queda igual a lo físico.',
                    ], 'tip' => 'Active "Contar a ciegas" para que quien cuenta no vea lo que dice el sistema: así el conteo sale honesto.'],
                    ['titulo' => 'Etiquetas con código de barras', 'min' => 3, 'accion' => ['etiquetas.todas', 'Ver mis etiquetas'], 'contenido' => [
                        'LocalPro le crea un <b>código de barras a cada producto</b>, y uno distinto a <b>cada talla y color</b> (por ejemplo P011302 = camiseta, talla M, negra). Así el inventario se descuenta de la prenda exacta.',
                        'Si el producto ya trae <b>código de fábrica</b> (EAN o UPC), escríbalo o escanéelo en la talla y color del producto y LocalPro lo reconoce.',
                        'Para imprimir: <b>Productos → Etiquetas</b> (de un producto o de todos) o, cuando llega mercancía, <b>Entrada → Etiquetas de lo que llegó</b>. Elija cuántas, qué mostrar (nombre, precio, talla y color) y el papel: <b>rollo de 50 × 25 mm</b> (impresora de etiquetas) u <b>hoja carta</b> con 40 o 24 por hoja en cualquier impresora.',
                        'No necesita comprar lector: en la caja y en el conteo se escanea con la <b>cámara del celular</b>.',
                    ], 'tip' => 'Pegue la etiqueta en una parte plana de la prenda y en negro sobre blanco: así se lee al primer intento.'],
                    ['titulo' => 'Selle la mercancía antes de crearla', 'min' => 3, 'accion' => ['etiquetas.nuevas', 'Imprimir etiquetas en blanco'], 'contenido' => [
                        '¿Llegó mucha mercancía o quedó algo sin código? No tiene que crear todo primero: en <b>Productos → Etiquetas para mercancía nueva</b> imprima códigos de barras <b>en blanco</b> (sin nombre ni precio).',
                        'Péguelos a toda la mercancía de una vez. Después, cuando cree cada producto, en cada <b>talla y color</b> toque <b>Escanear</b> y pase la etiqueta: el producto queda con <b>ese código</b> y no hay que volver a imprimir.',
                        'Lo más fácil es <b>un código por talla/color</b> con varias copias. Si prendas iguales quedaron con códigos distintos, escanéelos todos en la misma talla/color: todos sirven en la caja y en el conteo.',
                        'Si en el conteo o en la caja escanea una etiqueta que todavía no tiene producto, LocalPro le avisa y le deja crearlo con ese código.',
                    ], 'tip' => 'Imprima un lote al recibir el pedido del proveedor y selle mientras desempaca: el inventario queda listo el mismo día.'],
                ],
                'prueba' => [
                    ['p' => 'Llegó mercancía nueva. ¿Qué hago en LocalPro?', 'o' => ['Registrarla como entrada', 'Nada, se suma sola', 'Crear el producto otra vez'], 'r' => 0],
                    ['p' => '¿Cada cuánto conviene hacer conteo físico?', 'o' => ['Al menos una vez al mes', 'Nunca', 'Cada 5 años'], 'r' => 0],
                    ['p' => '¿Qué hago con lo que lleva meses sin venderse?', 'o' => ['Ponerlo en promoción', 'Comprar más de eso', 'Subirle el precio'], 'r' => 0],
                    ['p' => 'En el conteo físico escaneé todas las prendas y toqué Terminé. ¿Qué me muestra?', 'o' => ['Cuáles están, cuáles faltan y cuáles sobran', 'Nada, hay que contar en un cuaderno', 'Solo el total de ventas'], 'r' => 0],
                    ['p' => 'Llegaron 20 camisetas nuevas. ¿Cómo saco sus etiquetas con código de barras?', 'o' => ['Desde la entrada: Etiquetas de lo que llegó', 'Las dibujo a mano', 'No se puede, hay que comprar un lector'], 'r' => 0],
                    ['p' => 'Llegó mercancía que todavía no está creada. ¿Cómo la sello con código de barras ya?', 'o' => ['Imprimo etiquetas en blanco y al crear el producto escaneo la etiqueta', 'Espero a crear todo para poder etiquetar', 'Le pego el precio a mano'], 'r' => 0],
                ],
            ],

            'contabilidad' => [
                'titulo' => 'Contabilidad fácil para su negocio', 'icono' => 'fa-calculator', 'color' => '#ef4444', 'para' => 'dueno',
                'resumen' => 'Venta no es ganancia: gastos, ganancia real, IVA y facturación electrónica sin enredos.',
                'lecciones' => [
                    ['titulo' => 'Vender no es ganar', 'min' => 3, 'accion' => ['reportes.index', 'Ver mis reportes'], 'contenido' => [
                        'En <b>Reportes</b> toque <b>Año</b>: ve una barra por cada mes con el total que vendió, y sabe de una cuáles son sus meses buenos y cuáles los flojos. Debajo salen los egresos del mes y <b>lo que le quedó</b>. En <b>Este mes</b> lo ve día por día, y con la casilla <b>Mostrar con gastos</b> compara con y sin ellos.',
                        '<b>Ventas</b> es todo lo que entra. <b>Ganancia</b> es lo que queda después de pagar la mercancía y los gastos.',
                        'Fórmula sencilla: <b>Ganancia = Ventas − Costo de la mercancía − Gastos</b> (arriendo, servicios, nómina, domicilios…).',
                        'LocalPro calcula la ganancia de cada venta con el costo de los productos. Por eso es clave tenerlo al día.',
                    ], 'tip' => 'Separe la plata del negocio de la plata de la casa. Páguese un sueldo fijo a usted mismo.'],
                    ['titulo' => 'Registre sus gastos', 'min' => 2, 'accion' => ['gastos', 'Registrar gastos'], 'contenido' => [
                        'Anote cada gasto en <b>Gastos</b>: arriendo, luz, internet, bolsas, transporte, publicidad.',
                        'Con los gastos registrados, el reporte del mes le dice si de verdad ganó plata y cuánto.',
                    ], 'tip' => 'Guarde la foto de cada factura de compra o gasto: le sirve a su contador.'],
                    ['titulo' => 'IVA en palabras sencillas', 'min' => 3, 'accion' => ['facturacion.index', 'Ver facturación'], 'contenido' => [
                        'Si su negocio es <b>responsable de IVA</b> (aparece en su RUT), el IVA que cobra no es suyo: es de la DIAN y se declara.',
                        'En LocalPro cada producto tiene su impuesto (IVA 19 %, 5 %, exento, excluido…) y el precio ya lo incluye. LocalPro separa la base y el impuesto en cada venta.',
                        'Si no es responsable de IVA, sus productos van "sin impuesto" y entrega tiquete. Ante la duda, pregúntele a su contador.',
                    ], 'tip' => null],
                    ['titulo' => 'Facturación electrónica y reportes para el contador', 'min' => 3, 'accion' => ['facturacion.index', 'Revisar mi preparación'], 'contenido' => [
                        'Cuando la DIAN lo obligue, LocalPro genera la <b>factura electrónica o el POS electrónico</b> desde la misma caja.',
                        'En <b>Facturación DIAN</b> está la revisión de preparación: le dice qué le falta (RUT, resoluciones, IVA de los productos).',
                        'Cada mes descargue los reportes de ventas y gastos en Excel y envíeselos a su contador.',
                    ], 'tip' => 'Un buen contador no es un gasto: le evita multas y le ayuda a pagar los impuestos justos.'],
                ],
                'prueba' => [
                    ['p' => 'Vendí 10 millones, la mercancía me costó 6 y gasté 2. ¿Cuánto gané?', 'o' => ['2 millones', '10 millones', '4 millones'], 'r' => 0],
                    ['p' => 'Si soy responsable de IVA, el IVA que cobro es…', 'o' => ['De la DIAN, se declara', 'Mío para gastar', 'Del cliente'], 'r' => 0],
                    ['p' => '¿Para qué registro los gastos en LocalPro?', 'o' => ['Para saber si de verdad estoy ganando', 'No sirve', 'Solo por cumplir'], 'r' => 0],
                ],
            ],

            'equipo' => [
                'titulo' => 'Dirigir a su equipo', 'icono' => 'fa-people-group', 'color' => '#0b0d0c', 'para' => 'dueno',
                'resumen' => 'Usuarios, permisos, metas de venta y cómo motivar a sus vendedores.',
                'lecciones' => [
                    ['titulo' => 'Usuarios y permisos', 'min' => 2, 'accion' => ['users.index', 'Ver mi equipo'], 'contenido' => [
                        'Cree un usuario para cada vendedor: nunca compartan la misma clave.',
                        'Al ingresar puede marcar <b>Mantener sesión iniciada</b> para no escribir la clave cada vez. Hágalo solo en su propio equipo, no en el computador que usan los vendedores.',
                        'Los vendedores <b>no ven ganancias ni costos</b>, solo sus ventas y su meta. Usted decide qué más pueden hacer.',
                    ], 'tip' => 'Cuando alguien deje de trabajar con usted, desactive su usuario el mismo día.'],
                    ['titulo' => 'Metas que motivan', 'min' => 3, 'accion' => ['users.index', 'Poner metas'], 'contenido' => [
                        'Póngale a cada vendedor una <b>meta de ventas</b>: él ve en su panel cuánto lleva y cuánto le falta.',
                        'Una meta buena es alcanzable pero exigente: tome lo que vendió el mes pasado y súbale un 10 %.',
                        'Reconozca en público al que cumple: un premio pequeño motiva más que un regaño.',
                    ], 'tip' => 'Pídales a sus vendedores que hagan estos cursos: Aprende LocalPro también es para ellos.'],
                ],
                'prueba' => [
                    ['p' => '¿Los vendedores pueden compartir una misma clave?', 'o' => ['No, cada uno tiene su usuario', 'Sí, es mejor', 'Da igual'], 'r' => 0],
                    ['p' => 'Una buena meta de ventas es…', 'o' => ['Alcanzable pero exigente', 'Imposible de cumplir', 'Cero'], 'r' => 0],
                    ['p' => 'Un vendedor dejó de trabajar. ¿Qué hago?', 'o' => ['Desactivo su usuario ese día', 'Lo dejo activo', 'Le cambio el nombre'], 'r' => 0],
                ],
            ],

            // Solo aparece en institutos y academias (y para los asesores, que lo venden)
            'instituto' => [
                'titulo' => 'Su instituto en LocalPro', 'icono' => 'fa-graduation-cap', 'color' => '#6366f1', 'para' => ['todos', 'asesor'], 'modulo' => 'es_instituto', 'tipos' => ['instituto'],
                'resumen' => 'Programas, inscripciones, matrículas de contado o a crédito, cuotas, recibos y cartera de estudiantes.',
                'lecciones' => [
                    ['titulo' => 'Programas e inscripciones', 'min' => 3, 'accion' => ['instituto.programas', 'Ver programas'], 'contenido' => [
                        'En <b>Programas</b> cree los técnicos o cursos que ofrece, con la duración y el <b>valor del semestre y de la inscripción</b>. Puede cargar los de ejemplo y editarlos.',
                        'En cada programa ponga su lista de precios: <b>precio pleno</b>, <b>precio de contado</b> (con descuento) y <b>financiado</b> (cuota inicial + número de cuotas). LocalPro calcula el valor de cada cuota y el % de descuento.',
                        'En <b>Nueva inscripción</b> llena el mismo formulario de papel: datos personales, trabajo, estudios y acudiente. El consecutivo sale solo.',
                        'Marque las <b>autorizaciones</b> de datos personales (Ley 1581 de 2012) y de uso de imagen. Con un botón imprime el formulario lleno para que lo firme.',
                    ], 'tip' => 'Si el programa tiene valor de inscripción, el cobro queda cargado al aspirante desde el primer día.'],
                    ['titulo' => 'La matrícula y las cuotas', 'min' => 3, 'accion' => ['instituto.estudiantes', 'Ver estudiantes'], 'contenido' => [
                        'En la ficha del estudiante toque <b>Matricular</b>: programa, periodo, semestre, jornada y módulos pendientes.',
                        'Elija <b>contado</b> o <b>crédito</b>: si el programa tiene sus precios, el valor, la cuota inicial y el número de cuotas se llenan solos (y los puede cambiar). El sistema arma las cuotas con la fecha de pago de cada mes.',
                        'Imprima el <b>formato de matrícula</b> lleno, con las autorizaciones y las firmas.',
                    ], 'tip' => 'Las cuotas vencen el día que usted elija (por defecto el 5: se pagan del 1 al 5 de cada mes).'],
                    ['titulo' => 'Pagos, recibos y cartera', 'min' => 2, 'accion' => ['instituto.cartera', 'Ver cartera'], 'contenido' => [
                        'En la ficha del estudiante registre cada pago: se aplica a la cuota más antigua y sale un <b>recibo numerado</b> para imprimir o enviar por WhatsApp.',
                        'En <b>Cartera y morosos</b> ve quién debe, cuánto y desde hace cuántos días, y le recuerda por WhatsApp con un toque.',
                        'Solo el dueño o el administrador pueden anular recibos, cobros o matrículas.',
                    ], 'tip' => 'Recuerde los pagos los primeros días del mes: así casi nadie se atrasa.'],
                ],
                'prueba' => [
                    ['p' => 'Un estudiante paga el semestre en cuotas. ¿Qué elijo al matricularlo?', 'o' => ['Crédito, con la cuota inicial y el número de cuotas', 'Contado', 'No se puede'], 'r' => 0],
                    ['p' => '¿Dónde veo quién está atrasado con las cuotas?', 'o' => ['En Cartera y morosos', 'En Programas', 'En ningún lado'], 'r' => 0],
                    ['p' => 'Al registrar un pago, ¿a qué cuota se aplica?', 'o' => ['A la más antigua primero', 'A la última', 'A ninguna'], 'r' => 0],
                ],
            ],

            // Solo aparece en negocios con el módulo Eventos (y para los asesores, que lo venden)
            'eventos' => [
                'titulo' => 'Venda entradas con LocalProo Eventos', 'icono' => 'fa-ticket', 'color' => '#a855f7', 'para' => ['todos', 'asesor'], 'modulo' => 'mod_eventos', 'tipos' => ['eventos'],
                'resumen' => 'Página del evento, registro de compradores, pago por Nequi con comprobante por WhatsApp, aprobar pagos y escanear el QR en la puerta.',
                'lecciones' => [
                    ['titulo' => 'Cree el evento y comparta la página', 'rutas' => [['eventos', 'Nuevo evento', 'Guardar evento']], 'min' => 3, 'accion' => ['eventos.create', 'Crear evento'], 'contenido' => [
                        'En <b>Eventos y entradas → Nuevo evento</b> escriba el nombre, la fecha y hora, el lugar y la publicidad. Suba el <b>afiche</b> (vertical se ve mejor en celular) y, si quiere, un segundo afiche con la información.',
                        'Ponga la <b>etapa</b> (ej. "Primera etapa"), el <b>precio</b> y hasta cuándo va esa etapa. Para la segunda etapa solo cambie nombre, precio y fecha: los que ya se registraron conservan su precio.',
                        'Escriba su <b>Nequi</b> (o la cuenta donde recibe) y el <b>WhatsApp</b> donde le mandan el comprobante. Cambie el estado a <b>Publicado</b> y copie el enlace <b>localproo.com/evento/…</b> para Instagram, TikTok y WhatsApp.',
                    ], 'tip' => 'Mientras está en Borrador solo usted ve la página: úsela para revisar cómo queda antes de publicar.'],
                    ['titulo' => 'Cómo compra la gente', 'min' => 2, 'accion' => null, 'contenido' => [
                        'La persona abre la página, toca <b>Comprar entrada</b> y llena sus datos: nombre, correo, cédula o tarjeta de identidad, celular, fecha de nacimiento, una <b>clave</b> y las preguntas que el organizador agregue en <b>Formulario de registro</b>. Toca <b>Terminar registro</b>.',
                        'Le sale: <b>"Envía tu pago a este Nequi"</b> con el número y el valor, y el botón <b>Enviar comprobante de pago</b>, que abre su WhatsApp con el mensaje listo ("Hola, ya pagué aquí está mi comprobante" + su nombre, documento y número de registro). Solo adjunta la captura.',
                        'Si es menor de edad, debe marcar que su padre, madre o acudiente autoriza el registro. Todos autorizan el tratamiento de datos (Ley 1581 de 2012).',
                    ], 'tip' => null],
                    ['titulo' => 'Aprobar pagos', 'rutas' => [['eventos', 'Compradores', 'Por aprobar', 'Aprobar pago']], 'min' => 2, 'accion' => ['eventos.index', 'Ver mis eventos'], 'contenido' => [
                        'En el evento, la pestaña <b>Por aprobar</b> muestra primero (con borde verde) a los que ya tocaron "Enviar comprobante". Compare la captura que le llegó por WhatsApp con el nombre y el valor.',
                        'Toque <b>Aprobar pago</b> (puede anotar la referencia de Nequi). El sistema le genera la entrada con <b>QR único</b>, le manda un correo y usted le puede avisar por WhatsApp con un toque.',
                        'Si se equivocó: <b>Deshacer</b> la devuelve a Por aprobar y <b>Anular</b> deja el QR sin servir. Si alguien olvidó la clave, <b>Restablecer clave</b> le da una clave temporal para enviársela.',
                    ], 'tip' => 'Descargue la lista en Excel para cuadrar con los movimientos de su Nequi.'],
                    ['titulo' => 'La puerta: escanear el QR', 'rutas' => [['eventos', 'Puerta', 'Escanear el QR']], 'min' => 2, 'accion' => null, 'contenido' => [
                        'La persona entra a <b>Mi entrada</b> con su correo y su clave y muestra el QR (se recomienda descargarlo en <b>PDF</b> por si no hay internet).',
                        'En la puerta abra <b>Puerta</b> en el celular y escanee: <b>verde</b> = puede entrar; <b>rojo</b> = ya se usó o no existe; <b>naranja</b> = el pago no está aprobado. Cada QR sirve <b>una sola vez</b>, aunque dos porteros escaneen a la vez.',
                        'Si no lee el QR, busque por número de documento y toque <b>Dejar entrar</b>. Para que alguien solo maneje la puerta, créele el rol <b>Puerta (eventos)</b> en Roles del negocio.',
                    ], 'tip' => 'Revise el documento contra el nombre que sale en pantalla: así nadie entra con el QR de otro.'],
                    ['titulo' => 'Su formulario de registro y dónde está cada cosa', 'rutas' => [['eventos', 'Compradores', 'Editar', 'Formulario de registro', 'Agregar campo'], ['eventos', 'Compradores', 'Editar', 'Estilo, logo y afiches (columna derecha)']], 'min' => 3, 'accion' => ['eventos.index', 'Ver mis eventos'], 'contenido' => [
                        'En <b>Editar → Formulario de registro</b> decide si pide fecha de nacimiento y celular. Con <b>Agregar campo</b> crea sus propias preguntas (texto, número, fecha, lista de opciones o Sí/No) y las marca como obligatorias u opcionales; la papelera las quita. Las respuestas salen en Compradores y en el Excel.',
                        'Fecha, lugar, precio, etapa y Nequi: <b>Editar</b>. Afiche, logo, estilo (ej. Terror) y color: columna derecha de <b>Editar</b>. Pagos: <b>Compradores → Por aprobar</b>. Lista: <b>Excel</b>. Entrada: <b>Puerta</b>.',
                        'En <b>Editar → Publicación</b> elige si la página muestra "X personas han visto este evento". En Compradores ve las visitas y qué porcentaje se registró.',
                    ], 'tip' => 'Pida solo lo necesario: cada pregunta de más hace que menos gente termine el registro.'],
                    ['titulo' => 'Promociones y compras en grupo', 'rutas' => [['eventos', 'Compradores', 'Editar', 'Promociones', 'Agregar promoción']], 'min' => 3, 'accion' => ['eventos.index', 'Ver mis eventos'], 'contenido' => [
                        'En <b>Editar → Entrada y venta</b> ponga el <b>máximo de entradas por compra</b> (ej. 10). Así una persona puede comprar para sus amigos: llena el nombre y el documento de cada uno y <b>cada uno recibe su propio QR</b>.',
                        'En <b>Editar → Promociones</b> toque <b>Agregar promoción</b>: escriba cuántas compra (ej. 2) y qué pasa con la siguiente (<b>Gratis</b> o un % de descuento). Ejemplos: "Compra 2 y la 3.ª es gratis", "Compra 5 y la 6.ª con 50 % de descuento". Puede ponerle fecha de fin y apagarla cuando quiera.',
                        'La promo sale en la página del evento y el comprador ve el total con el ahorro al elegir la cantidad. El sistema calcula el precio de cada entrada (no se puede cambiar desde el navegador) y, si hay varias promos, aplica la que más le ahorra.',
                        'Toda la compra se paga con un solo comprobante: en <b>Compradores</b> aprueba en la fila del comprador y se aprueban todas sus entradas juntas.',
                        '¿Alguien ya compró y quiere otra entrada para un amigo? Como cada entrada es personal y el ingreso es único, en la página del evento toca <b>Comprar otra entrada</b>: puede <b>enviar el enlace por WhatsApp</b> para que el amigo se registre con sus datos, o <b>crear una cuenta nueva en su celular</b> (se cierra su sesión y su entrada sigue guardada). El amigo paga y recibe su propio QR.',
                    ], 'tip' => 'Las promos se repiten: con "compra 2 y la 3.ª gratis", quien compra 6 lleva 2 gratis. Úselas en preventa o los últimos días para mover la venta.'],
                    ['titulo' => 'Antes de publicar: haga una prueba completa', 'rutas' => [['eventos', 'Compradores', 'Editar', 'Publicación: Borrador'], ['eventos', 'Puerta', 'Escanear el QR de prueba']], 'min' => 3, 'accion' => null, 'contenido' => [
                        'Deje el evento en <b>Borrador</b> (solo usted ve la página) y ábrala en su celular: revise afiche, fecha, precio y que el Nequi esté bien escrito.',
                        'Regístrese como comprador en una <b>ventana de incógnito</b> o en otro celular, con un correo suyo. Toque <b>Enviar comprobante</b> y mire que abra el WhatsApp correcto.',
                        'Apruebe ese registro, revise el correo y el QR en <b>Mi entrada</b> (y el PDF). Escanéelo en <b>Puerta</b>: verde la primera vez, rojo la segunda. Luego <b>anule</b> la entrada de prueba y cambie el evento a <b>Publicado</b>.',
                    ], 'tip' => 'El día del evento: celulares con batería y datos, brillo alto, un portero por fila y pídale a la gente que descargue el PDF de su entrada.'],
                    ['titulo' => 'Su equipo: Contabilidad, Logística, Diseño y Puerta', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Al activar Eventos ya quedan creados los roles <b>Administrador del evento</b>, <b>Contabilidad</b>, <b>Logística</b>, <b>Diseño</b> y <b>Puerta</b>. No tiene que inventarlos.',
                        '<b>Contabilidad</b> aprueba o rechaza pagos y baja el Excel. <b>Logística</b> edita fecha, lugar, descripción, condiciones y redes, y usa la puerta. <b>Diseño</b> cambia afiches, logo, estilo y color. El precio, el Nequi y publicar solo los toca el <b>Administrador del evento</b>.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona y elija su rol. Al entrar a LocalProo llega directo a Eventos y no ve ventas, caja ni inventario. Los permisos de cada rol se cambian en <b>Roles del negocio</b>.',
                    ], 'tip' => 'Dele a cada persona solo lo que necesita: así nadie cambia el precio o el Nequi por error.'],
                ],
                'prueba' => [
                    ['p' => '¿Cuándo recibe la persona su entrada con QR?', 'o' => ['Cuando usted aprueba el pago', 'Apenas se registra', 'El día del evento'], 'r' => 0],
                    ['p' => 'Un QR ya se usó y alguien lo vuelve a mostrar en la puerta. ¿Qué pasa?', 'o' => ['Sale en rojo: "ya se usó" y no deja entrar', 'Deja entrar otra vez', 'Se borra el evento'], 'r' => 0],
                    ['p' => 'Pasó la primera etapa y ahora la entrada vale más. ¿Qué hace?', 'o' => ['Edita el evento: cambia la etapa, el precio y la fecha', 'Crea un evento nuevo', 'No se puede'], 'r' => 0],
                    ['p' => 'Quiere que quien compre 2 entradas lleve la 3.ª gratis. ¿Qué hace?', 'o' => ['Editar → Promociones: Compra 2, la siguiente Gratis', 'Bajar el precio a todos', 'No se puede'], 'r' => 0],
                    ['p' => 'Alguien ya tiene su entrada y quiere comprar otra para un amigo. ¿Qué le dice?', 'o' => ['Que toque Comprar otra entrada y le envíe el enlace por WhatsApp o le cree una cuenta nueva', 'Que vuelva a comprar con su misma cuenta', 'No se puede'], 'r' => 0],
                    ['p' => 'Su diseñadora debe cambiar el afiche, pero no el precio. ¿Qué rol le da?', 'o' => ['Diseño', 'Administrador del evento', 'Contabilidad'], 'r' => 0],
                    ['p' => 'Una persona olvidó su clave. ¿Qué hace?', 'o' => ['Restablecer clave y enviarle la clave temporal', 'Borra su registro', 'Le crea otra cuenta con el mismo correo'], 'r' => 0],
                ],
            ],

            // Solo aparece en negocios con el módulo Consultorio (y para los asesores, que lo venden)
            'consultorio' => [
                'titulo' => 'Su consultorio en LocalPro', 'icono' => 'fa-user-doctor', 'color' => '#0ea5e9', 'para' => ['todos', 'asesor'], 'modulo' => 'mod_consultorio', 'tipos' => ['consultorio'],
                'resumen' => 'Pacientes, agenda de citas, historia clínica firmada, fórmulas e incapacidades, y cómo se cuida la información.',
                'lecciones' => [
                    ['titulo' => 'Pacientes y agenda', 'min' => 3, 'accion' => ['consultorio.agenda', 'Ir a la agenda'], 'contenido' => [
                        'Cree cada paciente con su documento, celular y fecha de nacimiento. Marque la <b>autorización de tratamiento de datos</b> (Ley 1581 de 2012).',
                        'En <b>Agenda</b> elige el día, busca el paciente y le pone hora, duración y motivo. El sistema no deja cruzar dos citas del mismo profesional.',
                        'Con el botón <b>Recordar</b> le manda el recordatorio por WhatsApp en un toque. Cuando confirme, márquela como <b>Confirmó</b>.',
                    ], 'tip' => 'Recuerde las citas el día anterior: baja mucho la cantidad de pacientes que no llegan.'],
                    ['titulo' => 'La historia clínica', 'min' => 4, 'accion' => ['consultorio.pacientes', 'Ver pacientes'], 'contenido' => [
                        'Desde la cita o la ficha del paciente toque <b>Atender</b>. Elija el tipo de historia: medicina general, odontología, psicología, estética, fisioterapia o nutrición.',
                        'Escriba motivo, enfermedad actual, signos vitales (el IMC sale solo), examen, <b>diagnósticos CIE-10</b> (busque por palabra, ej. "lumbago") y plan.',
                        'Mientras escribe se guarda solo. Al terminar toque <b>Cerrar y firmar</b>: queda con su nombre y registro y <b>ya no se puede cambiar</b>. Si se equivocó, agregue una <b>nota aclaratoria</b>.',
                    ], 'tip' => 'Suba su firma y su registro profesional en "Mi perfil y firma": salen en todo lo que imprima.'],
                    ['titulo' => 'Fórmulas, incapacidades y cobro', 'min' => 2, 'accion' => ['consultorio.inicio', 'Ir al consultorio'], 'contenido' => [
                        'Escriba la fórmula (un medicamento por línea) y los días de incapacidad en la misma atención. Al cerrarla, imprímalas o guárdelas en PDF para el paciente.',
                        'Cobre la consulta en la <b>caja</b> como cualquier venta: consulta de primera vez, control, valoración o paquete de sesiones.',
                    ], 'tip' => null],
                    ['titulo' => 'La información está protegida', 'min' => 2, 'accion' => null, 'contenido' => [
                        'La historia clínica es <b>reservada</b>: solo la ven los usuarios con permiso de Historia clínica. Recepción maneja la agenda y los datos de contacto.',
                        'Lo clínico se guarda <b>cifrado</b>, y el dueño ve quién abrió, escribió o imprimió cada historia.',
                        'Un paciente con historia clínica <b>no se puede borrar</b>: la ley obliga a conservarla.',
                    ], 'tip' => 'Nunca preste su usuario: lo que se firma con él queda a su nombre.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b>, <b>Recepción del consultorio</b> (agenda, caja y pacientes) y <b>Profesional de salud</b> (agenda e historia clínica). Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => 'Cerré una atención y me equivoqué en una dosis. ¿Qué hago?', 'o' => ['Agrego una nota aclaratoria', 'Borro la atención', 'Le pido a LocalPro que la cambie'], 'r' => 0],
                    ['p' => '¿Quién puede ver la historia clínica?', 'o' => ['Solo quien tiene permiso de Historia clínica', 'Cualquier usuario del negocio', 'Cualquier persona con el enlace'], 'r' => 0],
                    ['p' => '¿Cómo le recuerdo la cita al paciente?', 'o' => ['Con el botón Recordar por WhatsApp', 'No se puede', 'Llamando a LocalPro'], 'r' => 0],
                    ['p' => '¿Qué hay que pedirle al paciente al registrarlo?', 'o' => ['La autorización de tratamiento de datos', 'La clave de su correo', 'Nada'], 'r' => 0],
                ],
            ],

            // Consultorio odontológico (tipo "odontologia"): odontograma, planes con abonos, consentimientos y radiografías
            'odontologia' => [
                'titulo' => 'Su consultorio odontológico en LocalPro', 'icono' => 'fa-tooth', 'color' => '#0891b2', 'para' => ['todos', 'asesor'], 'tipos' => ['odontologia'],
                'resumen' => 'Odontograma por caras, plan de tratamiento que sale del odontograma, abonos y saldos, consentimientos firmados en la pantalla y radiografías.',
                'lecciones' => [
                    ['titulo' => 'El odontograma', 'min' => 4, 'accion' => ['consultorio.pacientes', 'Ver pacientes'], 'contenido' => [
                        'Abra el paciente y toque <b>Odontograma</b> (o, dentro de una atención, <b>Abrir el odontograma gráfico</b>). Elija la dentición: permanente, temporal o mixta.',
                        'Toque una herramienta y luego la cara de la pieza (vestibular, lingual, mesial, distal u oclusal). <b>Rojo</b> es lo que hay que tratar; <b>azul</b>, lo que ya está hecho.',
                        'Las de "toda la pieza" (extracción indicada, ausente, endodoncia, corona, implante…) se marcan tocando cualquier parte del diente. Tocar otra vez con la misma herramienta lo quita; <b>Borrar</b> limpia.',
                        'Sin herramienta, tocar una pieza la selecciona para ponerle una nota. Al <b>Guardar</b> queda una versión nueva con fecha: las anteriores se pueden ver en "Versiones".',
                    ], 'tip' => 'Haga el odontograma inicial en la primera cita y uno nuevo en cada control: así ve cómo avanza el tratamiento.'],
                    ['titulo' => 'Plan de tratamiento y presupuesto', 'min' => 3, 'accion' => ['odonto.tratamientos', 'Ver tratamientos'], 'contenido' => [
                        'En el odontograma toque <b>Pasar al plan de tratamiento</b>: se arma solo con lo que está en rojo y los precios de sus servicios (resina por superficie, exodoncia, endodoncia…).',
                        'En el plan ajuste valores, agregue procedimientos o un descuento, e imprima el <b>presupuesto</b> con su logo y su firma, o mándelo por WhatsApp.',
                        'Cuando el paciente acepte, toque <b>El paciente aprobó</b>. A medida que hace cada procedimiento, márquelo con el chulo verde.',
                    ], 'tip' => 'Ponga sus precios en Productos (son servicios): así el presupuesto sale con los valores correctos.'],
                    ['titulo' => 'Abonos y saldos', 'min' => 2, 'accion' => ['odonto.tratamientos', 'Tratamientos y saldos'], 'contenido' => [
                        'Con la caja abierta, en el plan escriba el abono y la forma de pago y toque <b>Recibir abono</b>. Entra a su caja y sale en el cierre.',
                        'Imprima el recibo o envíelo por WhatsApp: le dice al paciente cuánto abonó y cuánto le falta.',
                        'En <b>Tratamientos y saldos</b> ve lo que le deben en total, los presupuestos sin aprobar y los abonos del mes.',
                    ], 'tip' => 'Recepción y la auxiliar pueden recibir abonos sin ver la historia clínica.'],
                    ['titulo' => 'Consentimientos y radiografías', 'min' => 3, 'accion' => ['consultorio.pacientes', 'Ver pacientes'], 'contenido' => [
                        'En la ficha del paciente toque <b>Consentimiento</b>, elija el tipo (exodoncia, endodoncia, implantes, blanqueamiento, ortodoncia, anestesia o el del acudiente de un menor) y escriba el procedimiento.',
                        'El paciente lee, pregunta y <b>firma con el dedo</b> en la pantalla. Queda guardado con fecha, hora y huella: ya no se puede cambiar. Imprímalo o guárdelo en PDF si quiere una copia.',
                        'Con <b>Radiografías y fotos</b> sube periapicales, panorámicas y fotos de antes y después. Quedan privadas y solo las ve el odontólogo.',
                    ], 'tip' => 'Firme siempre el consentimiento antes de una exodoncia, una endodoncia o una cirugía.'],
                    ['titulo' => 'Citas en línea, recordatorios y portal del paciente', 'min' => 3, 'accion' => ['consultorio.configuracion', 'Activar citas en línea'], 'contenido' => [
                        'En <b>Mi perfil y firma → Citas en línea</b> active "Recibir citas por internet", marque los días, el horario y la hora de almuerzo. Comparta el enlace o póngalo en Mis enlaces (sale solo el botón "Pedir cita en línea").',
                        'El día antes, a las 9 a. m., a los pacientes con correo les llega el <b>recordatorio</b> con un botón para confirmar o cancelar. En la Agenda sale "Recordar las citas de mañana" con un botón de WhatsApp por paciente, con el mismo enlace.',
                        'En la ficha del paciente, <b>Portal del paciente</b> le manda por WhatsApp su enlace personal: ve sus citas, sus tratamientos, lo que lleva pagado y sus consentimientos.',
                    ], 'tip' => 'Las citas que piden los pacientes salen en la agenda con la etiqueta morada "En línea".'],
                    ['titulo' => 'Ortodoncia, periodontograma, recetas y laboratorio', 'min' => 4, 'accion' => ['odonto.laboratorio', 'Ir a laboratorio'], 'contenido' => [
                        '<b>Ortodoncia:</b> en la ficha toque "Ortodoncia", ponga inicio, cuota inicial, cuota mensual y meses. El sistema le dice si el paciente va <b>atrasado</b> y le arma el mensaje de cobro. En cada control registre arcos, ligaduras y elásticos.',
                        '<b>Periodontograma:</b> escriba la profundidad de los 6 sitios por pieza (salta solo al siguiente), marque sangrado y placa, movilidad y furca. Calcula el promedio, los sitios de 4 y 6 mm y el % de sangrado, y guarda versiones para comparar.',
                        '<b>Recetas:</b> en la atención, en Fórmula, toque una receta lista (ibuprofeno, amoxicilina, clorhexidina, postquirúrgico…) y ajuste la dosis.',
                        '<b>Laboratorio:</b> registre cada corona o prótesis que envía, con fecha de entrega y costo. Le avisa cuáles van atrasadas y marca cuándo llegó y cuándo se instaló.',
                        '<b>Historia por pieza:</b> en el odontograma toque un diente y vea todo lo que se le ha hecho y planeado.',
                    ], 'tip' => null],
                    ['titulo' => 'Indicadores, comisiones e insumos (dueño)', 'min' => 3, 'accion' => ['odonto.indicadores', 'Ver indicadores'], 'contenido' => [
                        '<b>Indicadores:</b> ingresos del mes, pacientes nuevos, % de inasistencia, presupuestos aprobados, lo que le deben y la lista <b>"Es hora de su control"</b> con los pacientes que no vienen hace 6 meses, para invitarlos por WhatsApp.',
                        '<b>Comisiones:</b> ponga el % de cada odontólogo y vea cuánto produjo cada uno en el mes (procedimientos marcados como hechos).',
                        '<b>Insumos:</b> diga qué gasta cada procedimiento (resina, carpules, guantes…). Al marcarlo hecho se descuenta del inventario; si lo desmarca, vuelve.',
                    ], 'tip' => 'Revise "Es hora de su control" cada semana: es la forma más barata de llenar la agenda.'],
                    ['titulo' => 'Su equipo y su página', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su consultorio trae roles listos: <b>Administrador</b>, <b>Recepción del consultorio</b>, <b>Odontólogo(a)</b> y <b>Auxiliar de odontología</b>. Cree a cada persona en Usuarios y elija su rol.',
                        'Su menú viene limpio: sin alquiler, recetas ni eventos. Si algún día lo necesita, lo muestra en <b>Personalizar menú</b>.',
                        'En <b>Mis enlaces</b> su página sale con el diseño "Sonrisa": póngala en su Instagram para que los pacientes le escriban por WhatsApp.',
                    ], 'tip' => null],
                ],
                'prueba' => [
                    ['p' => '¿Qué significa el color rojo en el odontograma?', 'o' => ['Lo que hay que tratar', 'Lo que ya está hecho', 'Que la pieza está sana'], 'r' => 0],
                    ['p' => '¿Cómo arma el presupuesto rápido?', 'o' => ['Con "Pasar al plan de tratamiento" desde el odontograma', 'Escribiéndolo en un papel', 'No se puede'], 'r' => 0],
                    ['p' => 'El paciente abona $200.000 en efectivo. ¿Dónde queda ese dinero?', 'o' => ['En la caja abierta de quien lo recibió, y sale en el cierre de caja', 'En ninguna parte', 'En la cuenta de LocalProo'], 'r' => 0],
                    ['p' => '¿Se puede cambiar un consentimiento ya firmado?', 'o' => ['No: queda guardado con su huella y no se modifica', 'Sí, cuando quiera', 'Solo el paciente'], 'r' => 0],
                    ['p' => '¿Cómo confirma el paciente su cita de mañana?', 'o' => ['Con el enlace del recordatorio (correo o WhatsApp): toca "Confirmo que voy"', 'Llamando a LocalProo', 'No se puede'], 'r' => 0],
                    ['p' => '¿Dónde ve qué pacientes de ortodoncia van atrasados en sus cuotas?', 'o' => ['En el plan de ortodoncia y en Indicadores', 'En ninguna parte', 'En Mis enlaces'], 'r' => 0],
                ],
            ],

            // ===== Cursos por tipo de negocio: "Cómo manejar su sistema" =====
            'restaurante' => [
                'titulo' => 'Su restaurante o cafetería en LocalPro', 'icono' => 'fa-burger', 'color' => '#f97316', 'para' => ['todos', 'asesor'], 'modulo' => 'mod_pedidos', 'tipos' => ['restaurante', 'cafeteria'],
                'resumen' => 'Pedidos de mesero a caja y cocina, roles del equipo, cobrar antes o al final, avisos de "listo", cancelar pedidos, adelantar en cocina, pedidos desde el QR de la mesa, QR para imprimir, diseños de carta y cierre del día.',
                'lecciones' => [
                    ['titulo' => 'Configure sus pedidos', 'rutas' => [['pedidos', 'Configurar', 'Estaciones y forma de cobro']], 'min' => 3, 'accion' => ['pedidos.configurar', 'Configurar pedidos'], 'contenido' => [
                        'En <b>Pedidos → Configurar</b> elija cómo cobra: <b>paga primero</b> (el pedido llega a cocina cuando la caja cobra) o <b>paga al final</b> (llega de una y el mesero pide la cuenta al terminar).',
                        'Cree sus <b>estaciones</b> (Cocina, Bar, Cafetería…) y diga qué estación prepara cada producto o categoría.',
                        'Si quiere, active la <b>pantalla para clientes</b>: un televisor que muestra "Su pedido está listo, Juan".',
                    ], 'tip' => 'Empiece con una sola estación (Cocina) y agregue Bar cuando el equipo ya esté cómodo.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['roles-negocio.index', 'Ver roles'], 'contenido' => [
                        'Los roles ya vienen creados: <b>Administrador, Caja, Mesero, Cocina, Bar</b> (o Cafetería). Revíselos en <b>Roles del negocio</b> y ajuste permisos si quiere.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona y elija su rol. Al entrar, cada uno llega directo a su pantalla: el mesero a sus pedidos, la cocina a su estación.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién tomó, cobró o preparó cada pedido.'],
                    ['titulo' => 'Mesero, caja y cocina en acción', 'rutas' => [['pedidos', 'Tomar pedido', 'Enviar']], 'min' => 3, 'accion' => ['pedidos.mesero', 'Tomar un pedido'], 'contenido' => [
                        'El <b>mesero</b> toca "Tomar pedido", pone mesa o nombre del cliente y notas por producto ("sin cebolla").',
                        'Puede elegir <b>varios productos</b>: cada toque suma uno más (el producto se pone verde con la cantidad) y con <b>−</b> quita uno. Funciona igual cuando busca por nombre. En el celular, la barra de abajo muestra cuántos lleva y el total; tóquela para ir al pedido y enviarlo.',
                        'La <b>caja</b> ve los pedidos por cobrar, toca <b>Cobrar</b> y se abre la caja (POS) con el pedido cargado.',
                        'Si un pedido no va (el cliente se arrepintió o es falso), en Caja toque <b>Cancelar</b>: pide confirmación, la fila se va con una animación y también sale de la cocina. Un pedido ya cobrado se anula desde Ventas para devolver la plata.',
                        'La <b>cocina</b> ve las tarjetas con reloj (amarillo a los 10 min, rojo a los 20), marca <b>Todo listo</b> y al mesero le suena el aviso para entregar.',
                    ], 'tip' => 'Haga una ronda de prueba con el equipo antes de abrir: un pedido completo de mesero a entregado.'],
                    ['titulo' => 'Cierre del día', 'rutas' => [['pedidos', 'Cierre']], 'min' => 2, 'accion' => ['pedidos.cierre', 'Ver el cierre'], 'contenido' => [
                        'En <b>Pedidos → Cierre</b> ve los pedidos del día, lo cobrado y lo que quedó pendiente.',
                        'Cierre la caja con el conteo del efectivo para que cuadre con las ventas.',
                    ], 'tip' => null],
                    ['titulo' => 'Carta virtual y platos agotados', 'min' => 3, 'accion' => ['productos.index', 'Ver productos'], 'contenido' => [
                        'En el panel toque <b>Ver mi carta virtual</b>: su menú por categorías con pedido por WhatsApp (domicilio, recoger o en la mesa). Compártala o póngala en un QR en las mesas.',
                        'En <b>Mi carta → Imprimir QR para las mesas</b> sale la hoja lista: su logo, el QR (con el logo en el centro), "Escanee y vea nuestra carta" y abajo pequeño "Hecho con LocalProo". Elija 1, 4 o 6 por hoja y escriba las mesas (ej. <b>1-10</b>) para sacar un QR por mesa con el número.',
                        'En <b>Mi negocio</b> elija el diseño de la carta: <b>Bistró</b>, <b>Fresca</b>, <b>Parrilla</b> o <b>Huerta</b>. Con "Ver cómo queda" los compara antes de guardar.',
                        'Para almuerzos no tiene que poner cantidades: apague <b>Controlar inventario</b>. Cuando se acaben, en <b>Productos</b> toque <b>Desactivar</b>: sale "Agotado por hoy" y nadie lo puede pedir (ni en la carta, ni en la caja, ni con los meseros). Al día siguiente toque <b>Activar</b>.',
                    ], 'tip' => 'Desactivar no borra el plato ni sus ventas: solo lo deja de ofrecer hasta que lo active.'],
                    ['titulo' => 'Cocina: adelantar los pedidos por cobrar', 'rutas' => [['pedidos', 'Estaciones', 'Ver por cobrar (adelantar)']], 'min' => 2, 'accion' => ['pedidos.estacion', 'Abrir la cocina'], 'contenido' => [
                        'En <b>Pedidos → Estaciones</b> está el interruptor <b>Ver por cobrar (adelantar)</b> (viene prendido). Los pedidos que el mesero mandó a caja y aún no pagan salen en <b>naranja con borde punteado</b> y la etiqueta 💰 <b>Por cobrar</b>.',
                        'La cocina los puede ir preparando y marcando listos. Si termina antes, la tarjeta dice <b>"Adelantado: cuando lo paguen ya está listo"</b>.',
                        'Cuando caja cobra, el pedido pasa a normal y <b>suena el aviso</b>. Si ya estaba listo, al mesero le aparece de una para llevarlo.',
                        'Orden de la pantalla: primero lo pagado por hacer, después lo por cobrar y al final lo listo.',
                    ], 'tip' => 'Adelante solo lo que es seguro (mesas ocupadas, clientes conocidos): lo que no se paga no debe salir de la cocina.'],
                    ['titulo' => 'El cliente pide desde el QR de la mesa (autogestión)', 'rutas' => [['pedidos', 'Configurar', 'Pedidos desde el QR de la mesa'], ['carta', 'Imprimir QR para las mesas']], 'min' => 3, 'accion' => ['pedidos.configurar', 'Ver la configuración'], 'contenido' => [
                        'El cliente escanea el QR de su mesa: la carta abre en <b>"En la mesa"</b> con el número de mesa puesto. Escribe su nombre, elige los platos y toca <b>Enviar pedido a caja</b>.',
                        'Le sale <b>"¡Pedido hecho con éxito! Acérquese a caja a pagar"</b> con su <b>número de pedido</b> en grande.',
                        'En <b>Caja</b> llega con sonido, en morado y marcado <b>Autogestión</b>. Cuando el cliente se acerca, búsquelo por su <b>nombre o el número</b> y toque Cobrar: ahí pasa a la cocina.',
                        'Viene protegido contra bots y pedidos falsos: pocos intentos por minuto, máximo de pedidos por persona y precios puestos por el sistema. Si entra uno falso, toque <b>Cancelar</b>. Se apaga en <b>Pedidos → Configurar</b>.',
                    ], 'tip' => 'Domicilio y Recoger siguen llegando por WhatsApp; solo "En la mesa" va directo a caja.'],
                    ['titulo' => 'Su carta con IA y diseños de otros negocios', 'rutas' => [['carta', 'Nueva carta con tu IA'], ['carta', 'Diseños de otros negocios', 'Usar este']], 'min' => 3, 'accion' => ['carta.index', 'Ir a Mi carta'], 'contenido' => [
                        'En <b>Mi carta → Nueva carta con tu IA</b> su propia IA (ChatGPT, Claude o Gemini) le diseña la carta; la pega y LocalPro le pone sus platos y precios solos.',
                        'Al guardarla le pregunta <b>"¿Quiere que su diseño sea público?"</b>. Si dice que sí, otros negocios lo pueden usar como plantilla (como en Canva) con <b>sus</b> platos y precios; los suyos nunca se comparten.',
                        'En <b>Diseños de otros negocios</b> ve las cartas que otros compartieron ya armadas con sus platos. Toque <b>Usar este</b> y queda como su carta personalizada.',
                        'Actívela con <b>"Usar esta carta en el QR de las mesas"</b>: trae el botón "Pedir en línea" para seguir recibiendo pedidos.',
                    ], 'tip' => 'Compartir su diseño ayuda a otros negocios y su nombre sale como autor del diseño.'],
                ],
                'prueba' => [
                    ['p' => 'En modo "paga primero", ¿cuándo llega el pedido a la cocina?', 'o' => ['Cuando la caja lo cobra', 'Apenas el mesero lo toma', 'Al día siguiente'], 'r' => 0],
                    ['p' => '¿Dónde crea el usuario de un mesero nuevo?', 'o' => ['Usuarios → Nuevo usuario, con el rol Mesero', 'En Productos', 'No se puede'], 'r' => 0],
                    ['p' => 'La tarjeta de un pedido se puso roja en la cocina. ¿Qué significa?', 'o' => ['Lleva más de 20 minutos', 'Ya se pagó', 'Se anuló'], 'r' => 0],
                    ['p' => 'Se acabaron los almuerzos de hoy. ¿Qué hace para que no los pidan en la carta?', 'o' => ['En Productos toca Desactivar en el almuerzo', 'Borra el producto', 'Cambia el precio a cero'], 'r' => 0],
                    ['p' => 'Un cliente pidió desde el QR de la mesa. ¿Qué tiene que hacer?', 'o' => ['Acercarse a caja a pagar con su nombre o número de pedido', 'Esperar a que la cocina le cobre', 'Volver a pedir por WhatsApp'], 'r' => 0],
                    ['p' => 'En la cocina una tarjeta sale naranja con "Por cobrar". ¿Qué significa?', 'o' => ['El cliente aún no paga, pero se puede ir adelantando', 'Ya se pagó y está atrasado', 'Se anuló'], 'r' => 0],
                    ['p' => 'Un pedido de caja es falso o el cliente se fue. ¿Qué hace?', 'o' => ['Toca Cancelar en Caja', 'Lo deja ahí para siempre', 'Lo cobra igual'], 'r' => 0],
                    ['p' => '¿Cómo saca un QR distinto para cada mesa?', 'o' => ['En Mi carta → Imprimir QR, escribiendo las mesas (ej. 1-10)', 'Tomándole foto a la pantalla', 'No se puede'], 'r' => 0],
                ],
            ],

            'funeraria' => [
                'titulo' => 'Su funeraria en LocalPro', 'icono' => 'fa-dove', 'color' => '#64748b', 'para' => ['todos', 'asesor'], 'modulo' => 'mod_obituarios', 'tipos' => ['funeraria'],
                'resumen' => 'Salas de velación, plantillas, obituarios en el televisor de cada sala y cómo compartirlos por WhatsApp.',
                'lecciones' => [
                    ['titulo' => 'Salas y televisores', 'rutas' => [['obituarios', 'Salas', 'Código del TV']], 'min' => 3, 'accion' => ['obituarios.index', 'Ver obituarios'], 'contenido' => [
                        'Cree cada <b>sala de velación</b>. Cada una tiene un <b>código de 4 números</b> para su televisor.',
                        'En el navegador del TV escriba <b>localproo.com/tv</b> y digite el código con el control. Queda en pantalla completa y se actualiza sola.',
                        'Para recepción está la <b>pantalla general</b>, que rota todos los obituarios activos.',
                    ], 'tip' => 'Si el TV no es Smart, un Fire TV Stick o Google TV con navegador funciona muy bien.'],
                    ['titulo' => 'Plantillas', 'rutas' => [['obituarios', 'Plantillas', 'Nueva plantilla']], 'min' => 2, 'accion' => ['obituarios.plantillas', 'Ver plantillas'], 'contenido' => [
                        'Elija un diseño (mármol, negro y dorado, cielo, floral, vela, sencillo), la medida de la pantalla y el fondo: color, imagen o video.',
                        'Agregue animaciones suaves, su frase y su logo. Las plantillas se reutilizan y se pueden copiar.',
                        'En <b>Dónde sale el lugar de velación</b> elija <b>Debajo de las exequias</b> (recomendado: fecha, lugar, hora y luego velación), sobre la foto, debajo de la foto o <b>No mostrarlo</b>.',
                        '<b>"En memoria de"</b> debajo de la foto viene apagado porque el nombre ya sale arriba; actívelo con su interruptor si lo quiere.',
                    ], 'tip' => 'Con "Usar el mismo logo, título y pie en todas mis plantillas" estos ajustes se copian a todas.'],
                    ['titulo' => 'Crear y mostrar un obituario', 'rutas' => [['obituarios', 'Nuevo obituario', 'Guardar', 'Ver ya en la pantalla']], 'min' => 3, 'accion' => ['obituarios.create', 'Nuevo obituario'], 'contenido' => [
                        'Llene nombre, foto, fechas, exequias y quiénes invitan (una línea por grupo). La vista previa se ve en vivo.',
                        '<b>Guarde</b>: la pantalla solo muestra lo guardado. Con <b>Ver ya en la pantalla</b> sale de inmediato en la sala.',
                        'Descargue la imagen o el video y envíela por <b>WhatsApp</b> a la familia.',
                    ], 'tip' => 'Si el TV muestra la pantalla de espera, revise que el obituario esté guardado, asignado a esa sala y con fecha "hasta" futura.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b>, <b>Recepción</b> (obituarios, caja y clientes), <b>Salas y obituarios</b> (solo obituarios) y <b>Contador</b>. Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => '¿Cómo abre el TV de una sala?', 'o' => ['localproo.com/tv y el código de 4 números', 'Con su clave de LocalPro', 'Por Bluetooth'], 'r' => 0],
                    ['p' => 'El obituario no sale en el TV. ¿Qué hace primero?', 'o' => ['Tocar "Ver ya en la pantalla"', 'Borrar la sala', 'Apagar el TV un día'], 'r' => 0],
                    ['p' => '¿La vista previa en vivo ya sale en el TV?', 'o' => ['No, hay que guardar', 'Sí, siempre', 'Solo los lunes'], 'r' => 0],
                ],
            ],

            'moda' => [
                'titulo' => 'Su tienda de ropa, calzado o accesorios', 'icono' => 'fa-shirt', 'color' => '#ec4899', 'para' => ['todos', 'asesor'], 'tipos' => ['moda', 'calzado', 'accesorios'],
                'resumen' => 'Tallas y colores, etiquetas con código, separados con abonos y su catálogo en línea.',
                'lecciones' => [
                    ['titulo' => 'Tallas y colores', 'rutas' => [['productos', 'Editar producto', 'Tallas y colores']], 'min' => 3, 'accion' => ['productos.index', 'Ver productos'], 'contenido' => [
                        'Cree el producto una vez y agregue sus <b>variantes</b>: cada talla y color con su propia cantidad.',
                        'En la caja elige la talla y el color, y el inventario baja solo de esa combinación.',
                    ], 'tip' => 'Revise cada semana qué tallas se agotan primero para pedir mejor.'],
                    ['titulo' => 'Etiquetas con código', 'min' => 2, 'accion' => ['etiquetas.todas', 'Imprimir etiquetas'], 'contenido' => [
                        'Imprima etiquetas con código para cada prenda. En la caja la busca rápido sin escribir.',
                        'Cuando le llega mercancía nueva, imprima solo las etiquetas de esa entrada.',
                    ], 'tip' => null],
                    ['titulo' => 'Separados y catálogo', 'rutas' => [['separados', 'Nuevo separado'], ['catalogo', 'Compartir enlace']], 'min' => 3, 'accion' => ['separados.index', 'Ver separados'], 'contenido' => [
                        'Con <b>Separados</b> el cliente aparta una prenda con un abono, paga en cuotas y se la lleva al terminar. El producto queda reservado.',
                        'Pídale el <b>correo</b> al cliente al separar: 3 días antes de que venza, el día que vence y al día siguiente le llega un aviso con lo que le falta. Usted ve en la <b>campanita 🔔</b> de arriba los separados por vencer y le recuerda por WhatsApp con un toque (o en Separados → <b>Por vencer</b>).',
                        'Active su <b>catálogo en línea</b> y compártalo por WhatsApp e Instagram: los clientes ven fotos, tallas y precios.',
                    ], 'tip' => 'Fotos claras y con buena luz venden más en el catálogo.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b>, <b>Vendedor</b> (caja, clientes y separados), <b>Bodega e inventario</b> (productos, entradas y proveedores) y <b>Redes y ventas en línea</b> (Mis redes, Mis enlaces y catálogo). Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => '¿Cómo maneja la misma camisa en talla S, M y L?', 'o' => ['Un producto con variantes de talla', 'Tres productos sin relación', 'No se puede'], 'r' => 0],
                    ['p' => 'Un cliente quiere apartar un vestido y pagarlo en cuotas. ¿Qué usa?', 'o' => ['Separados', 'Un egreso', 'Borrar el producto'], 'r' => 0],
                    ['p' => '¿Para qué sirven las etiquetas con código?', 'o' => ['Para buscar rápido la prenda en la caja', 'Para cambiar el precio', 'Para nada'], 'r' => 0],
                ],
            ],

            'tienda' => [
                'titulo' => 'Su tienda, minimercado o ferretería', 'icono' => 'fa-basket-shopping', 'color' => '#16a34a', 'para' => ['todos', 'asesor'], 'tipos' => ['minimercado', 'ferreteria', 'papeleria', 'tecnologia', 'otro'],
                'resumen' => 'Cargar muchos productos rápido, recibir mercancía de proveedores, vencimientos y ventas por metro o kilo.',
                'lecciones' => [
                    ['titulo' => 'Cargue sus productos rápido', 'rutas' => [['productos', 'Importar', 'Subir el Excel']], 'min' => 3, 'accion' => ['productos.importar', 'Importar productos'], 'contenido' => [
                        'Si ya los tiene en Excel, súbalos en <b>Productos → Importar</b>: el sistema revisa y le muestra antes de guardar.',
                        'Ponga a cada producto su <b>costo</b> y su <b>precio</b>: así LocalPro le calcula la ganancia real.',
                    ], 'tip' => 'Use el código de barras del empaque como código del producto para encontrarlo rápido en la caja.'],
                    ['titulo' => 'Llegó mercancía', 'rutas' => [['entradas', 'Nueva entrada', 'Elegir proveedor']], 'min' => 2, 'accion' => ['entradas.index', 'Ver entradas'], 'contenido' => [
                        'Registre lo que le llega en <b>Entradas</b>, con su <b>proveedor</b>. El inventario sube solo.',
                        'Así sabe a quién le compró, cuánto y a qué precio.',
                    ], 'tip' => null],
                    ['titulo' => 'Vencimientos, metros y kilos', 'rutas' => [['negocio', 'Módulos', 'Fechas de vencimiento']], 'min' => 2, 'accion' => ['negocio.edit', 'Datos del negocio'], 'contenido' => [
                        'En <b>Datos del negocio → Módulos</b> active <b>Fechas de vencimiento</b> para manejar lotes y recibir alertas de lo que está por vencer.',
                        'Si vende por metro, kilo o litro, active <b>Vender por metro, kilo o litro</b> y en la caja venda con decimales.',
                    ], 'tip' => 'Ponga adelante en el estante lo que vence primero.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b>, <b>Vendedor</b> (caja y clientes), <b>Bodega e inventario</b> (productos, entradas de mercancía y proveedores) y <b>Contador</b> (reportes, cierres, egresos y facturación). Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => 'Tengo 500 productos en Excel. ¿Qué hago?', 'o' => ['Productos → Importar', 'Crearlos uno por uno', 'No usarlos'], 'r' => 0],
                    ['p' => 'Me llegó un pedido del proveedor. ¿Dónde lo registro?', 'o' => ['En Entradas', 'En Egresos', 'En Clientes'], 'r' => 0],
                    ['p' => 'Vendo cable por metros. ¿Qué activo?', 'o' => ['Vender por metro, kilo o litro', 'Separados', 'Eventos'], 'r' => 0],
                ],
            ],

            'servicios' => [
                'titulo' => 'Su negocio de belleza y servicios', 'icono' => 'fa-spa', 'color' => '#a855f7', 'para' => ['todos', 'asesor'], 'tipos' => ['belleza'],
                'resumen' => 'Servicios sin inventario, productos para la venta y clientes que vuelven.',
                'lecciones' => [
                    ['titulo' => 'Servicios y productos', 'rutas' => [['productos', 'Activar servicios']], 'min' => 3, 'accion' => ['productos.index', 'Ver productos'], 'contenido' => [
                        'Cree sus <b>servicios</b> (cortes, tintes, manicure, barba…): no manejan inventario y siempre están disponibles.',
                        'Los <b>productos</b> que vende (shampoo, cremas) sí llevan inventario. En la caja cobra los dos juntos.',
                    ], 'tip' => 'Si no le aparece la opción de servicios, actívela en Datos del negocio → Módulos.'],
                    ['titulo' => 'Clientes que vuelven', 'rutas' => [['clientes', 'Escribir por WhatsApp']], 'min' => 2, 'accion' => ['clientes.index', 'Ver clientes'], 'contenido' => [
                        'Ponga el cliente en cada venta: así sabe qué se hizo y cuándo volvió.',
                        'Desde <b>Clientes</b> escríbales por WhatsApp a los que no han vuelto, con una promoción.',
                    ], 'tip' => 'Un mensaje al mes a sus clientes frecuentes trae de vuelta a muchos.'],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b>, <b>Caja</b> y <b>Estilista / barbero</b> (cobra sus servicios y ve sus clientes). Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => '¿Un corte de cabello lleva inventario?', 'o' => ['No, es un servicio', 'Sí, siempre', 'Depende del día'], 'r' => 0],
                    ['p' => '¿Para qué pongo el cliente en cada venta?', 'o' => ['Para saber cuándo volvió y escribirle', 'No sirve', 'Para subir el precio'], 'r' => 0],
                    ['p' => '¿Puedo cobrar un servicio y un producto en la misma venta?', 'o' => ['Sí', 'No', 'Solo con tarjeta'], 'r' => 0],
                ],
            ],

            'contador' => [
                'titulo' => 'Contabilidad para contadores: retenciones e IVA', 'icono' => 'fa-calculator', 'color' => '#0f766e', 'para' => ['todos', 'asesor'], 'modulo' => 'mod_contable', 'tipos' => ['contable'],
                'resumen' => 'Sus clientes, cruce del listado DIAN con la contabilidad, borrador del 350, IVA y calendario tributario.',
                'lecciones' => [
                    ['titulo' => 'Pruebe con datos de ejemplo', 'rutas' => [['contabilidad', 'Probar con datos de ejemplo']], 'min' => 2, 'accion' => ['contabilidad.index', 'Ir a Contabilidad'], 'contenido' => [
                        'Toque <b>Probar con datos de ejemplo</b>: se crea una empresa de ejemplo con un mes cargado para ver todo funcionando.',
                        'Descargue los archivos de muestra para ver qué columnas espera el sistema.',
                    ], 'tip' => null],
                    ['titulo' => 'Sus clientes y el mes', 'rutas' => [['contabilidad', 'Nuevo cliente', 'Abrir el mes', 'Subir archivos', 'Cruce']], 'min' => 3, 'accion' => ['contabilidad.index', 'Ver mis clientes'], 'contenido' => [
                        'Cree cada cliente con su NIT y si es agente de retención, autorretenedor, si practica reteIVA y su periodicidad de IVA.',
                        'Abra el mes y suba el <b>listado de la DIAN</b> y la <b>base contable</b> (por columnas o auxiliar por cuenta).',
                        'Revise el <b>cruce</b>: lo que no está contabilizado, lo que no tiene factura DIAN y las retenciones que faltaron o sobraron.',
                    ], 'tip' => 'La revisión final siempre es suya: el sistema no presenta en la DIAN.'],
                    ['titulo' => 'Calendario y recordatorios', 'rutas' => [['contabilidad', 'Calendario']], 'min' => 2, 'accion' => ['contabilidad.calendario', 'Ver calendario'], 'contenido' => [
                        'El calendario muestra los vencimientos de retención e IVA de cada cliente según el último dígito del NIT.',
                        'Le llega un correo 3 días antes y el mismo día. Marque "Presentado" para que no le vuelva a avisar.',
                    ], 'tip' => null],
                    ['titulo' => 'Su equipo y sus roles', 'rutas' => [['roles', 'Revisar los roles'], ['usuarios', 'Nuevo usuario', 'Elegir su rol']], 'min' => 2, 'accion' => ['users.index', 'Crear usuarios'], 'contenido' => [
                        'Su negocio ya trae roles listos: <b>Administrador</b> y <b>Auxiliar contable</b> (solo el módulo de Contabilidad). Revíselos en <b>Roles del negocio</b> y cambie lo que cada uno puede hacer.',
                        'En <b>Usuarios → Nuevo usuario</b> cree a cada persona con su correo y una clave, y elija su rol. Cada uno ve solo lo de su rol; los datos del negocio, los usuarios y los roles solo los maneja el dueño.',
                        'Si cambia los permisos de un rol, se actualizan para todas las personas que lo tienen. Lo que haga en su negocio no afecta a ningún otro negocio.',
                    ], 'tip' => 'Un usuario por persona: así sabe quién vendió, cobró o cambió cada cosa.'],
                ],
                'prueba' => [
                    ['p' => '¿Qué dos archivos se cruzan cada mes?', 'o' => ['El listado DIAN y la base contable', 'Dos facturas', 'Ninguno'], 'r' => 0],
                    ['p' => '¿LocalPro presenta la declaración en la DIAN?', 'o' => ['No, la revisión y presentación son del contador', 'Sí, sola', 'Solo en diciembre'], 'r' => 0],
                    ['p' => '¿Cómo deja de recibir recordatorios de un vencimiento?', 'o' => ['Marcándolo como "Presentado"', 'Borrando el cliente', 'No se puede'], 'r' => 0],
                ],
            ],
        ];
    }

    public static function curso(string $slug): ?array
    {
        return self::cursos()[$slug] ?? null;
    }

    public static function esJefe(): bool
    {
        $u = auth()->user();
        return (bool) ($u && ($u->es_superadmin || $u->hasAnyRole(['dueno', 'administrador'])));
    }

    // A quién va cada curso: 'todos' (negocio: dueño y vendedores), 'dueno' (dueño y administrador), 'asesor' (red comercial)
    public static function grupos(): array
    {
        $u = auth()->user();
        if (!$u) return [];
        if ($u->es_superadmin) return ['todos', 'dueno', 'asesor'];
        $g = [];
        if ($u->tienda_id) {
            $g[] = 'todos';
            if (self::esJefe()) $g[] = 'dueno';
        }
        // El asesor debe ser el más preparado: además de sus cursos ve, como opcionales, todos los del negocio
        // (caja, inventario, contabilidad…) para poder explicarle LocalPro al dueño y a su contador.
        if ($u->asesor) $g = array_merge($g, ['asesor', 'todos', 'dueno']);
        return array_values(array_unique($g));
    }

    // Para un asesor, los cursos del negocio son opcionales (los obligatorios son los suyos)
    public static function esOpcional(array $c): bool
    {
        $u = auth()->user();
        return (bool) ($u?->asesor && !$u->tienda_id && !$u->es_superadmin && !in_array('asesor', (array) $c['para'], true));
    }

    public static function paraMi(): array
    {
        $g = self::grupos();
        $u = auth()->user();
        $tienda = TiendaActual::tienda();
        return array_filter(self::cursos(), function ($c) use ($g, $u, $tienda) {
            if (!array_intersect((array) $c['para'], $g)) return false;
            // Cursos que no aplican a ese tipo de negocio (ej. caja e inventario para un organizador de eventos)
            if (!empty($c['no_tipos']) && in_array($tienda?->tipo_negocio, (array) $c['no_tipos'], true) && !$u?->es_superadmin && !$u?->asesor) return false;
            // Cursos de un tipo de negocio o de un módulo: solo si el negocio es de ese tipo o tiene el módulo (asesores y LocalPro ven todos)
            if ((!empty($c['modulo']) || !empty($c['tipos'])) && !$u?->es_superadmin && !$u?->asesor) {
                $porTipo = !empty($c['tipos']) && in_array($tienda?->tipo_negocio, (array) $c['tipos'], true);
                $porModulo = !empty($c['modulo']) && $tienda?->{$c['modulo']};
                if (!$porTipo && !$porModulo) return false;
            }
            return true;
        });
    }

    // El curso "Cómo manejar su sistema" del tipo de negocio actual (ej. restaurante, funeraria, eventos)
    public static function suCurso(): ?string
    {
        $tipo = TiendaActual::tienda()?->tipo_negocio;
        if (!$tipo) return null;
        foreach (self::cursosNegocio() as $slug => $c) {
            if (in_array($tipo, (array) ($c['tipos'] ?? []), true)) return $slug;
        }
        return null;
    }
}

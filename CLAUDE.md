# LocalPro (LocalProo) — sistema

Software de gestión para negocios de Jhoset Mejía (DiCreWeb): POS/caja, inventario, ventas, compras, facturación,
contabilidad para contadores (DIAN, IVA, retenciones, formulario 350), nómina, alquiler, obituarios (funerarias),
LocalProo Eventos (venta de entradas: landing, registro con clave, pago Nequi + comprobante por WhatsApp, aprobación manual, QR único y puerta),
catálogo/tienda, red comercial de asesores con curso, blog SEO, prospectos por correo.
Sitio en vivo: https://localproo.com

## Cómo trabajar con Jhoset
- Responder SIEMPRE en español, informal, corto y directo.
- No hacer cosas que le pidan aprobar a cada rato: preferir un solo comando/script.
- NUNCA dar comandos con placeholders; siempre valores reales completos.
- No tocar lo que no pidió. Al terminar: commit + push y avisar en 2-3 líneas.
- **Calidad antes de avisar "listo"**: cada push a `staging`/`master` corre la revisión de GitHub (`.github/workflows/revision.yml`: PHP válido + todas las plantillas Blade compiladas a PHP válido + rutas). Revisarla con `gh run list -R jhosetmejia/localpro.produccion -b <rama> -L 1` y, si falla, leer el error con `gh api repos/jhosetmejia/localpro.produccion/check-runs/<job>/annotations`. No pasar a `master` con la revisión en rojo.
- Blade: nunca pegar una directiva a una letra (`acceso@if` no compila y deja un `@endif` suelto → error 500 en todo el panel) ni usar `@json(...)` con paréntesis adentro (`(float)`, `parse(...)`): usar `{{ json_encode(...) }}`.
- En el servidor, `actualizar.sh` corre `php artisan localpro:prueba-humo` (plantillas compiladas + páginas públicas, del panel y de administración); si alguna da 500, se devuelve sola a la versión anterior. `localpro:vigilar-errores` (cada 5 min) manda correo al súper administrador cuando aparece un error nuevo en el log.
- **Consultorio odontológico** (tipo `odontologia`, enlace `localproo.com/odontologos`): usa el módulo Consultorio + `odontologiaController` (rutas `odonto.*`): odontograma por versiones (`public/js/odontograma.js`, `App\Support\Odontologia`), planes de tratamiento con abonos que entran a la caja (`tratamiento_abonos` en `Caja::abonosPorMetodo/movimientos`), consentimientos firmados en pantalla y radiografías (disco privado `storage/app/consentimientos|pacientes`, van en el respaldo). Tema visual "Sonrisa" en `odontologia/_tema`. `Tienda::es_consultorio` / `es_odontologia`. Fase 2: citas en línea (`/citas/{slug}`, `App\Support\AgendaEnLinea`, ajustes `t{id}_agenda_*`), confirmación `/cita/{token}`, portal `/paciente/{token}` (`citasPublicasController`), recordatorio diario `consultorio:recordatorios` 09:05, ortodoncia (`tratamiento_planes.tipo/cuotas`, `ortodoncia_controles`), periodontograma, laboratorio, insumos (`procedimiento_insumos`, descuenta con `Odontologia::moverInsumos`), comisiones (ajuste `t{id}_comisiones`) e indicadores.
- **Fallas de la gente** (Admin → Opiniones y fallas): los errores del navegador llegan solos (`lp-opinion.js` → `ErrorCliente`, agrupados por firma). El reporte de estado trae los 20 más recientes con página, equipo, datos y pila. Al arreglar uno, agregar una línea a `deploy/fallas-resueltas.txt` (`E12 AAAA-MM-DD HH:MM qué se arregló`, hora de Colombia; `#34 ...` para opiniones): el piloto lo marca resuelto; si vuelve a pasar después, se reabre solo.
- **Centro de control** (`/admin/centro`, `App\Support\CentroControl`, LocalPro + PFN + NES por `/api/lp/panel`): botón "Copiar fallas" → Jhoset las pega en el chat. Errores del servidor `S-<sistema>-<firma>`: al arreglarlos, línea en `deploy/errores-resueltos.txt` (`S-nes-1a2b3c4d5e AAAA-MM-DD HH:MM qué se arregló`, hora de Colombia) y se ocultan; los `E##` van en `deploy/fallas-resueltas.txt`. Si el error está en PFN/NES, el arreglo va en `pfn-sistema`/`nes-sistema`; si está en ECO (carismatrade.com, `/api/lp/panel` con `LPCHAT_SECRETO_ECO` = `CENTRO_LP_SECRETO` de ECO), en `jhosetmejia/eco` rama `front`.
- **Asistente IA** (kit DiCreWeb, igual que PFN/NES): `AsistenteController` + Groq gratis (`GROQ_API_KEY` en `.env`, `config/services.groq`). Burbuja `partials/asistente-widget` en landing, blog, login/registro y panel (no en `admin*` ni en las páginas públicas de las tiendas). Planes y WhatsApp de soporte salen de la BD (Admin → Planes). Panel `admin.asistente`: pendientes sin respuesta, calificar y enseñar (tabla `asistente_conocimiento`, entra a la IA al instante).
- LocalPro es referencia: a veces pide replicar sus herramientas (p. ej. "Mis enlaces" tipo Linktree) en NES o PFN.

## Stack y despliegue
- Laravel 12, PHP 8.2, Blade, Spatie Permission, Sanctum. BD MySQL en el VPS.
- Repo `jhosetmejia/localpro.produccion`, rama **`master`**.
- VPS Hostinger (CloudPanel, 2.25.153.240): producción atiende `localproo.com` y `www.localproo.com` (DNS en Cloudflare). Carpeta: `/home/localproo/htdocs/localproo.com` (usuario `localproo`, BD `localproo`) tras correr `deploy/migrar-a-localproo.sh`; antes de eso, la carpeta vieja del sitio con BD `localpro`.
  La carpeta del sitio se detecta sola (la que tiene `APP_URL=https://localproo.com` en su `.env`); en el VPS: `localproo ruta`.
  NUNCA borrar esa carpeta, su sitio de CloudPanel ni la BD. No escribir la ruta de la carpeta en instrucciones ni scripts: usar el comando `localproo`.
- Comando corto en el VPS (lo instala `actualizar.sh`): `localproo actualizar` · `localproo artisan <comando>` · `localproo ruta` · `localproo logs`.
- Actualizar producción (como root en la consola web de hPanel), hace respaldo de BD + código y vuelve atrás si falla:
  `curl -fsSL https://raw.githubusercontent.com/jhosetmejia/localpro.produccion/master/deploy/actualizar.sh | bash`
- **Piloto automático** (se activa una vez con `curl -fsSL https://raw.githubusercontent.com/jhosetmejia/localpro.produccion/master/deploy/activar-piloto.sh | bash`):
  cron cada 2 min (`deploy/piloto-automatico.sh`) que, si hay commit nuevo en `master`, corre `actualizar.sh` (con respaldo y vuelta atrás);
  si una versión falla no la reintenta hasta que llegue otra. O sea: **push a master = despliegue en ≤ 2-5 min**.
  - Mantenimiento sin consola: editar la última línea de `deploy/orden.txt` (`ID|accion`, ID nuevo cada vez) y hacer push.
    Acciones: reiniciar, reiniciar-php, reiniciar-nginx, limpiar-cache, quitar-mantenimiento, liberar-disco, reintentar-actualizacion, migrar, colas, diagnostico.
  - Reporte de estado (sitio, versión, último despliegue, última orden, disco, servicios, vigilante, errores Laravel) en
    `https://localproo.com/estado-<token>.txt` (token en `/etc/localpro-estado-token`; Jhoset pasa la URL en el chat). Leerlo con WebFetch.
  - Desde la nube de Claude NO hay SSH al VPS (bloqueado): todo va por GitHub + este piloto. El vigilante (cada 5 min) reinicia servicios solo si el sitio se cae.
- **Sitio de pruebas (staging): https://pruebas.localproo.com** — rama **`staging`**, carpeta `/home/localpro-pruebas/htdocs/pruebas.localproo.com`,
  BD `localpro_pruebas` (copia de producción), pide usuario `localpro` + clave del navegador (`CLAVE_PRUEBAS`), sin correos (MAIL_MAILER=log),
  sin Wompi ni Meta, DIAN en modo práctica. Lo crea `deploy/activar-pruebas.sh`; `deploy/piloto-pruebas.sh` (cron cada 2 min) lo actualiza con `staging`.
  **Flujo de trabajo: los cambios van primero a `staging`; cuando Jhoset los aprueba, se pasan a `master` (fast-forward) y se despliegan solos a producción.**
  Arreglos urgentes de producción pueden ir directo a `master` (y luego `master` → `staging`). Orden `refrescar-pruebas` recopia los datos de producción.
- **Respaldo externo**: `deploy/activar-respaldo-externo.sh` (rclone → Backblaze B2, remoto `respaldo`, destino en `/etc/localpro-respaldo.destino`).
  Cada noche `respaldo-diario.sh` (base + storage/app/public + firmas) llama a `respaldo-externo.sh`: cifra con AES-256 (llave `/etc/localpro-respaldo.key`,
  Jhoset la guarda aparte) y conserva 30 días. Restaurar: `deploy/restaurar-respaldo-externo.sh AAAA-MM-DD` (solo baja y descifra, no toca producción).
  El estado de ambos respaldos y del sitio de pruebas sale en el reporte del servidor.
  - Copias: completa 3:15 a. m. (base + `storage/app/public` + firmas + `config-*.tar.gz` con el `.env`, solo root), base cada 4 h (`respaldo-diario.sh --rapido`, nombre `base-AAAAMMDD-HHMM`), simulacro los domingos (`probar-respaldo.sh`: baja, descifra y revisa; resultado "Simulacro" en el reporte). Crons en `/etc/cron.d/localpro-respaldo` (los reescribe `actualizar.sh`).
  - Restaurar en el mismo servidor: `localproo restaurar [AAAA-MM-DD]` (copia del estado actual antes, pide escribir RESTAURAR, base completa + fotos que falten, no toca `.env`).
  - Servidor perdido: en un VPS nuevo con CloudPanel, `deploy/montar-desde-respaldo.sh` (pide llaves de Backblaze y la llave de cifrado; instala, restaura base, fotos y `.env`, crons y piloto; al final cambiar el A de Cloudflare a la IP nueva).
  - Órdenes del piloto: `respaldo-ya`, `probar-respaldo`. Ver la llave: `localproo llave`.
  - **PFN y NES** (2026-11-25): `deploy/respaldo-sistemas.sh` (3:40 a. m. completo, `--rapido` cada 6 h solo bases): busca las carpetas de pastofightnight.com y narinoexposhow.com en este VPS, base (mysqldump o pg_dump 17 para Neon) + `storage/app` + `.env`, cifrado con la misma llave a Backblaze `respaldo:<bucket>/pfn|nes/AAAA-MM-DD` y a Google Drive. Fotos de su Backblaze (S3, llaves del `.env` de cada uno) se copian solo las nuevas (nunca se borran) a `gdrive:Respaldos LocalPro/fotos-pfn|nes` (o al Backblaze de respaldo si no hay Drive). Estado `/var/lib/localpro/respaldo-sistemas`. Orden `respaldo-sistemas`. Simulacro los domingos 5:50 (`deploy/probar-sistemas.sh`, orden `probar-sistemas`): baja de Drive/Backblaze, descifra, cuenta tablas (pg_restore -l / CREATE TABLE) y fotos copiadas.
  - **Google Drive** (segunda copia, 15 GB gratis): remoto rclone `gdrive`, se conecta una vez con `deploy/activar-google-drive.sh` (token de `rclone authorize "drive"` en el PC). `respaldo-externo.sh` también sube ahí la copia de LocalPro (`Respaldos LocalPro/localpro`).
- Otros scripts en `deploy/` (instalar VPS, correo, respaldo diario, dominio nuevo, reset admin).
- Pagos con Wompi (`wompiController`); integración Meta con webhook (`metaWebhookController`).

## Reglas del producto
- Todo en español (incluidos mensajes de validación).
- Nunca ventanas nativas del navegador (`alert/confirm/prompt`): usar el aviso propio con el diseño del sitio.
- **Venezuela: precios en dólares, cobro en dólares o bolívares** (`app/Support/Moneda.php`): tiendas, contadores y asesores de VE trabajan en USD (precios, reportes, plan `planes.precio_usd`, comisiones `red_usd_*`). Los bolívares son forma de cobro a la tasa del día: tasa general en Admin → Planes y cobros (`tasa_ves_usd`, `tasa_ves_usd_at`) o propia de la tienda desde la caja (`tiendas.tasa_bs`, botón Tasa del POS → `pos.tasa`). `$tienda->usa_bolivares` / `tasa_bs_vigente`. Métodos con `metodos_pago.moneda = 'VES'` reciben Bs; el servidor los pasa a USD con la tasa de la tienda (nunca la del navegador) y guarda `pos_venta_pagos.moneda/monto_moneda/tasa` y `pos_ventas.tasa_bs`. La caja cuenta aparte el efectivo en Bs (`Caja::efectivoBsEsperado`, `cajas.efectivo_bs_*`). Catálogo, tiquete, factura y plan muestran el equivalente en Bs (`precio_bs()`). Wompi cobra en pesos (`tasa_usd_cop`, `pagos_suscripcion.cobro_cop`). Nunca formatear plata con `'$' . number_format(...)`: usar `dinero()` (tienda), `Moneda::formato($v, $moneda)` (planes/red) o `$asesor->plata($v)`; sumas de varias monedas con `Moneda::sumar` / `Moneda::sqlACop`.
- Cuidar datos tributarios (UVT, tablas de retención con vigencias): citar la norma/fuente en guías y blog.
- **Usuario único (@)** (2026-11-25): `lpchat_usuarios.usuario` es el @ de cada persona en LP Chat, PFN y NES (LocalPro manda). `localproo.com/chat/{usuario}` abre el chat directo con esa persona (y la dirección queda así); `localproo.com/@{usuario}` lleva ahí si no es un negocio. PFN/NES lo piden por `POST /chat/api/usuarios/{origen}` (firma HMAC, "quiere" para escoger otro). El @ de un negocio (tiendas.slug) y el de una persona nunca chocan.

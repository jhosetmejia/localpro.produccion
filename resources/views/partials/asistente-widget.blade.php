{{-- KIT ASISTENTE IA (Jhoset Mejia - DiCreWeb): burbuja de ayuda con botones + IA gratis (Groq) que aprende.
     LocalProo: responde con botones y por palabras clave (precios, prueba gratis, cuenta, clave, funciones, asesor).
     Si no entiende, manda al WhatsApp de soporte (Admin → Planes y cobros). --}}
{{-- 👉 PERSONALIZAR: nombre, color, WhatsApp, links de los botones --}}
@php
  // 2026-12-21: $miaTema = 'trabajo' en la página de la vacante (Mía saluda y responde sobre eso)
  $asDatos = [
      'tema' => $miaTema ?? '',
      'uid' => auth()->id(),
      'wa' => preg_replace('/\D/', '', (string) \App\Models\Ajuste::valor('soporte_whatsapp')),
      'u' => [
          'inicio' => url('/'),
          'login' => route('login'),
          'registro' => route('registro'),
          'trabajo' => route('trabajo'),
          'unete' => url('/unete/' . \App\Models\Asesor::CODIGO_LOCALPRO) . '?desde=' . \App\Http\Controllers\AsistenteController::origenTrabajo(),
          'clave' => route('password.request'),
          'funciones' => route('funciones'),
          'blog' => route('blog.index'),
          'plan' => auth()->check() ? route('plan.index') : route('registro'),
          'aprende' => auth()->check() ? route('aprende.index') : route('blog.index'),
      ],
      'sesion' => auth()->check(),
      'asesor' => (bool) (auth()->user()?->asesor),
  ];
@endphp
@if (!empty($miaSinBoton))
<style>#pfn-as-btn{display:none!important}</style>
@endif
<style>
#pfn-as-btn{position:fixed;right:18px;bottom:18px;z-index:9000;border:1px solid rgba(255,255,255,.25);border-radius:100px;background:linear-gradient(135deg,#a6f34a,#2fd15a 45%,#16b34a);color:#0b0d0c;font-weight:800;padding:.75rem 1.1rem;font-size:.95rem;box-shadow:0 8px 24px rgba(0,0,0,.45);cursor:pointer;margin:0;display:flex;align-items:center;gap:.4rem;text-transform:none;letter-spacing:0}
#pfn-as{position:fixed;right:18px;bottom:78px;z-index:9001;width:min(370px,calc(100vw - 24px));height:min(540px,calc(100vh - 110px));background:#121614;border:1px solid #26302a;border-radius:16px;box-shadow:0 18px 50px rgba(0,0,0,.6);display:none;flex-direction:column;overflow:hidden;font-family:inherit}
#pfn-as.abierto{display:flex}
#pfn-as .as-top{background:#0b0d0c;color:#fff;padding:.75rem 1rem;display:flex;justify-content:space-between;align-items:center;font-weight:700}
#pfn-as .as-top button{background:none;border:none;color:#fff;font-size:1.3rem;margin:0;padding:0 .2rem;cursor:pointer;box-shadow:none}
#pfn-as .as-msgs{flex:1;overflow-y:auto;padding:.8rem;display:flex;flex-direction:column;gap:.5rem}
#pfn-as .as-b{max-width:88%;padding:.55rem .8rem;border-radius:12px;font-size:.9rem;line-height:1.45;white-space:pre-line}
#pfn-as .as-bot{background:#1c2420;color:#eee;align-self:flex-start;border-top-left-radius:4px}
#pfn-as .as-yo{background:#2fd15a;color:#0b0d0c;align-self:flex-end;border-top-right-radius:4px}
#pfn-as .as-b a{color:#a6f34a;font-weight:700}
#pfn-as .as-chips{display:flex;flex-wrap:wrap;gap:.35rem;padding:0 .8rem .6rem}
#pfn-as .as-chips button{margin:0;padding:.35rem .65rem;font-size:.78rem;border-radius:100px;background:#1f1f23;color:#eee;border:1px solid #3a3a40;cursor:pointer;font-weight:600;text-transform:none;letter-spacing:0;box-shadow:none}
#pfn-as form{display:flex;border-top:1px solid #2a2a2e;margin:0}
#pfn-as input{flex:1;margin:0;border:none;background:#18181b;color:#fff;padding:.75rem .9rem;font-size:.9rem;border-radius:0}
#pfn-as form button{margin:0;border:none;border-radius:0;background:#2fd15a;color:#0b0d0c;padding:0 1rem;font-weight:700;cursor:pointer;box-shadow:none}
/* LocalProo: si sale el botón "Instalar LocalPro" (abajo a la derecha), la burbuja sube */
body:has(#lpInstalar) #pfn-as-btn{bottom:76px}
body:has(#lpInstalar) #pfn-as{bottom:136px}
#pfn-as .as-esc{font-size:.8rem;color:#9fb3a6;font-style:italic;padding:.2rem .3rem}
#pfn-as .as-esc i{display:inline-block;width:5px;height:5px;margin-left:2px;border-radius:50%;background:#9fb3a6;animation:asPunto 1s infinite}
#pfn-as .as-esc i:nth-child(2){animation-delay:.15s}#pfn-as .as-esc i:nth-child(3){animation-delay:.3s}
@keyframes asPunto{0%,60%,100%{opacity:.25;transform:translateY(0)}30%{opacity:1;transform:translateY(-3px)}}
@keyframes asGraba{0%,100%{opacity:1}50%{opacity:.55}}
#pfn-as form[data-form]{position:relative;align-items:center;gap:.45rem;padding:.5rem .55rem;background:#121614}
#pfn-as form[data-form] input{border-radius:100px;padding:.7rem 1rem;min-width:0}
#pfn-as form[data-form] > button,#pfn-as .as-rec button[data-enviar]{width:44px;height:44px;min-width:44px;border-radius:50%;padding:0;display:flex;align-items:center;justify-content:center;background:#2fd15a;color:#0b0d0c;font-size:1.05rem;border:none;cursor:pointer;margin:0;box-shadow:none}
#pfn-as .as-rec{display:none;position:absolute;inset:0;align-items:center;gap:.5rem;padding:.5rem .55rem;background:#121614}
#pfn-as form.grabando .as-rec{display:flex}
#pfn-as .as-rec button[data-borrar]{width:40px;height:40px;border:none;border-radius:50%;background:transparent;color:#bbb;font-size:1.15rem;cursor:pointer;margin:0;padding:0;box-shadow:none}
#pfn-as .as-rec-t{flex:1;color:#eee;font-size:.9rem}
#pfn-as .as-rec-t i{display:inline-block;width:10px;height:10px;border-radius:50%;background:#e31b23;margin-right:.35rem;animation:asGraba 1s infinite}
#pfn-as .as-reint{display:block;margin-top:.55rem;padding:.45rem .8rem;border-radius:100px;border:none;background:#2fd15a;color:#0b0d0c;font-weight:700;font-size:.85rem;cursor:pointer;text-decoration:none;text-align:center}
#pfn-as .as-audio{min-width:220px}
#pfn-as .as-aud{display:flex;align-items:center;gap:.55rem}
#pfn-as .as-aud button{width:34px;height:34px;min-width:34px;border-radius:50%;border:none;background:rgba(255,255,255,.25);color:inherit;display:flex;align-items:center;justify-content:center;cursor:pointer;margin:0;padding:0;font-size:.85rem;box-shadow:none}
#pfn-as .as-aud .onda{flex:1;display:flex;align-items:center;gap:2px;height:26px;cursor:pointer}
#pfn-as .as-aud .onda span{flex:1;background:currentColor;opacity:.35;border-radius:2px}
#pfn-as .as-aud .onda span.on{opacity:1}
#pfn-as .as-aud small{font-size:.75rem;opacity:.85;min-width:30px;text-align:right}
#pfn-as .as-audio .trans{display:block;margin-top:.35rem;font-size:.78rem;opacity:.85;font-style:italic;white-space:normal}
@media print{#pfn-as-btn,#pfn-as{display:none!important}}
@media (max-width:640px){#pfn-as-btn{bottom:14px;right:12px;padding:.65rem .95rem}#pfn-as{right:12px;bottom:68px}}
</style>
@if (($miaTema ?? '') === 'trabajo')
{{-- 2026-12-21 (Jhoset): en la vacante el chat ocupa toda la pantalla, como una app de mensajes, sin iniciar sesión. La X deja ver la información. --}}
<style>
#pfn-as{inset:0 auto auto 50%;transform:translateX(-50%);width:100%;max-width:560px;height:100vh;height:100dvh;border:0;border-radius:0;background:#eef5ef;box-shadow:0 0 0 100vmax rgba(11,13,12,.55)}
#pfn-as .as-top{padding:.7rem .9rem;padding-top:calc(.7rem + env(safe-area-inset-top))}
#pfn-as .as-top button{font-size:.82rem;font-weight:800;color:#0b0d0c;background:#a6f34a;border-radius:100px;padding:.5rem .85rem}
#pfn-as .as-msgs{padding:1rem .8rem;background:radial-gradient(circle at 20% 10%,rgba(166,243,74,.22),transparent 45%),radial-gradient(circle at 90% 80%,rgba(47,209,90,.18),transparent 45%),#eef5ef}
#pfn-as .as-b{font-size:1rem;max-width:84%;box-shadow:0 1px 2px rgba(11,13,12,.12);overflow-wrap:anywhere}
#pfn-as .as-bot{background:#fff;color:#151a17}
#pfn-as .as-yo{background:#c9f7d3;color:#0b2a15}
#pfn-as .as-b a{color:#0f7a33;text-decoration:underline}
#pfn-as .as-yo .as-aud button{background:rgba(11,42,21,.14)}
#pfn-as .as-esc{color:#4c5c52}
#pfn-as .as-chips{background:#eef5ef;padding:.2rem .8rem .7rem}
#pfn-as .as-chips button{background:#fff;color:#0f7a33;border:1.5px solid #2fd15a;font-size:.9rem;padding:.5rem .85rem}
#pfn-as form[data-form]{background:#eef5ef;border-top:0;padding-bottom:calc(.55rem + env(safe-area-inset-bottom))}
#pfn-as form[data-form] input{background:#fff;color:#151a17;font-size:16px;border:1px solid #d5e2d8}
#pfn-as .as-rec{background:#eef5ef}#pfn-as .as-rec-t{color:#151a17}
#pfn-as .as-h{display:block;font-size:.68rem;opacity:.6;text-align:right;margin-top:.15rem}
body:has(#pfn-as.abierto) #lpInstalar{display:none!important}
body:has(#pfn-as.abierto){overflow:hidden}
</style>
@endif
<button type="button" id="pfn-as-btn" aria-label="Hablar con Mía">💬 Habla con Mía</button>
<div id="pfn-as" role="dialog" aria-label="Asistente">
<div class="as-top"><span style="display:flex;align-items:center;gap:.55rem"><span style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#a6f34a,#16b34a);color:#0b0d0c;display:flex;align-items:center;justify-content:center;font-weight:900">M</span><span style="line-height:1.15">Mía<small style="display:block;font-weight:500;font-size:.72rem;color:#9fb3a6"><span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#2fd15a;margin-right:4px"></span>Asistente virtual de LocalProo</small></span></span><button type="button" data-cerrar aria-label="{{ ($miaTema ?? '') === 'trabajo' ? 'Ver la información de la vacante' : 'Cerrar' }}">{{ ($miaTema ?? '') === 'trabajo' ? 'Ver información' : '×' }}</button></div>
<div class="as-msgs" data-msgs></div>
<div class="as-chips" data-chips></div>
<form data-form><input type="text" data-in placeholder="Escribe tu pregunta…" maxlength="200" autocomplete="off"><button type="button" data-mic aria-label="Mandar nota de voz" title="Mandar nota de voz"><svg viewBox="0 0 24 24" width="21" height="21" fill="currentColor" aria-hidden="true"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V21h2v-3.08A7 7 0 0 0 19 11h-2z"/></svg></button><button type="submit">➤</button></form>
</div>
<script>
(function () {
  var D = {!! json_encode($asDatos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}, U = D.u;
  var box = document.getElementById('pfn-as'), msgs = box.querySelector('[data-msgs]'), chips = box.querySelector('[data-chips]');
  function wa(t) { return 'https://wa.me/' + D.wa + '?text=' + encodeURIComponent(t || 'Hola, necesito ayuda'); }
  // Respuestas: texto con [texto](url) para los links (se arman con DOM, nunca con HTML del usuario).
  // 👉 Respuestas fijas de los botones ([texto](url) se vuelve link). Lo escrito lo responde la IA.
  var R = {
    cuenta: '👤 Crea tu cuenta gratis y prueba LocalProo 1 mes con todo:\n\n[Crear cuenta](' + U.registro + ') · [Iniciar sesión](' + U.login + ')',
    clave: '🔑 ¿Olvidaste tu clave?\n\n[Recuperar mi clave](' + U.clave + ')\n\nSi no te llega el correo, revisa Spam.',
    precios: D.sesion ? '💳 Mira tu plan, cuándo vence y paga en línea aquí:\n\n[Mi plan](' + U.plan + ')' : '💳 Empiezas con 1 mes gratis con todo. Después eliges el plan mensual o anual.\n\n[Crear cuenta gratis](' + U.registro + ')',
    funciones: '🧰 Caja POS, inventario, facturación DIAN, nómina, tienda en línea, redes y módulos para restaurantes, consultorios, funerarias, eventos y más.\n\n[Ver todas las funciones](' + U.funciones + ')',
    aprende: D.sesion ? '🎓 Aprende a manejar tu sistema paso a paso:\n\n[Ir a los cursos](' + U.aprende + ')' : '📚 Guías y artículos para tu negocio:\n\n[Ir al blog](' + U.blog + ')',
    humano: D.wa ? '🙋 Te atiende una persona del equipo:\n\n[Escribir por WhatsApp](' + wa('Hola, necesito ayuda con LocalProo') + ')' : '🙋 Cuéntame aquí lo que necesitas y el equipo de LocalProo lo revisa. Mientras tanto, ¿qué tipo de negocio tienes?',
    saludo: D.sesion ? '¡Hola! 😊 ¿Qué quieres hacer hoy en tu sistema? Por ejemplo: crear productos, vender en la caja o facturar con la DIAN. También puedes preguntarme por tu negocio: qué es lo que más vendes, qué talla sale más o cuánto ganaste este mes.' : '¡Hola! 😊 Qué gusto saludarte. ¿Qué tipo de negocio tienes? Tienda, restaurante, consultorio, funeraria, eventos... y te cuento cómo LocalProo te ayuda.',
    inscribir: '✍️ Llena tus datos (2 minutos), mira 4 lecciones cortas (unos 10 minutos) y presenta una prueba fácil. Si apruebas, quedas activo de una vez:\n\n[Inscribirme como asesor](' + U.unete + ')\n\nNo se paga nada por entrar.',
    pago: '💸 Es por comisión: ganas por cada negocio que inscribas y pague su plan anual, y otra vez cada año que renueve. Sin jefes y con tu propio horario: es trabajo independiente, por eso no hay sueldo fijo ni contrato laboral.\n\nPor cada negocio nuevo ganas {{ \App\Support\Moneda::formato(\App\Support\Comisiones::valores('COP')['nueva']['venta'], 'COP') }} en Colombia.\n\n¿Qué más quieres saber?',
    hacer: '📱 Le muestras LocalProo a los negocios de tu ciudad (tiendas, restaurantes, consultorios...) y los inscribes con tu enlace desde el celular. A tu ritmo y con capacitación gratis.\n\n¿De qué ciudad eres?',
    gracias: '¡Con mucho gusto! 😊 ¿Hay algo más en lo que te pueda ayudar?'
  };
  var CHIPS = D.tema === 'trabajo'
    ? [['📱 ¿Qué hay que hacer?', 'hacer'], ['💸 ¿Cómo se gana?', 'pago'], ['✍️ Quiero inscribirme', 'inscribir']]
    : D.sesion
    ? [['🔓 ¿Cómo abro la caja?', '?'], ['🧾 ¿Cómo creo un egreso?', '?'], ['🖼️ ¿Cómo cambio una foto?', '?'], ['📈 ¿Qué es lo que más vendo?', '?'], ['🎓 Cursos', 'aprende'], ['💳 Mi plan', 'precios'], ['🙋 Hablar con alguien', 'humano']]
    : [['👤 Crear cuenta gratis', 'cuenta'], ['💳 Precios', 'precios'], ['🧰 ¿Qué hace?', 'funciones'], ['🔑 Olvidé mi clave', 'clave'], ['🙋 Hablar con alguien', 'humano']];
  var CLAVES = [
    ['inscribir', ['trabajo', 'vacante', 'empleo', 'hoja de vida', 'asesor']],
    ['clave', ['clave', 'contrasena', 'password', 'olvide']],
    ['precios', ['precio', 'cuesta', 'vale', 'plan', 'pagar', 'cobran', 'tarifa']],
    ['funciones', ['funcion', 'que hace', 'sirve', 'modulo']],
    ['aprende', ['como hago', 'como se', 'tutorial', 'curso', 'aprend']],
    ['humano', ['persona', 'humano', 'whatsapp', 'soporte']],
    ['cuenta', ['cuenta', 'registr', 'login', 'prueba', 'gratis']],
    ['gracias', ['gracias', 'muy amable', 'listo', 'ok gracias']],
    ['saludo', ['hola', 'buenas', 'buenos dias', 'buen dia', 'saludos', 'hey', 'que tal', 'ola']]
  ];
  function norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function burbuja(texto, quien, restaurando) {
    var b = document.createElement('div'); b.className = 'as-b ' + (quien === 'yo' ? 'as-yo' : 'as-bot');
    // [texto](url) o una URL suelta (las que escribe la IA) -> link
    var re = /\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)|(https?:\/\/[^\s)]+[^\s).,;!?])|\*\*([^*\n]+)\*\*/g, ult = 0, m;
    while ((m = re.exec(texto))) {
      b.appendChild(document.createTextNode(texto.slice(ult, m.index)));
      if (m[4]) { var bb = document.createElement('b'); bb.textContent = m[4]; b.appendChild(bb); ult = re.lastIndex; continue; }
      var url = m[2] || m[3], a = document.createElement('a'); a.href = url; a.textContent = m[1] || url.replace(/^https?:\/\//, '');
      if (url.indexOf('wa.me') >= 0) a.target = '_blank';
      b.appendChild(a); ult = re.lastIndex;
    }
    b.appendChild(document.createTextNode(texto.slice(ult)));
    if (D.tema === 'trabajo' && !restaurando) { var hh = document.createElement('small'); hh.className = 'as-h'; hh.textContent = new Date().toLocaleTimeString('es-CO', {hour: 'numeric', minute: '2-digit'}); b.appendChild(hh); }
    msgs.appendChild(b); msgs.scrollTop = msgs.scrollHeight;
    HIST.push({rol: quien === 'yo' ? 'yo' : 'bot', texto: texto.slice(0, 800)}); if (HIST.length > HMAX) HIST.shift();
    if (!restaurando) guardarChat(quien === 'yo' ? 'yo' : 'bot', texto);
  }
  // 2026-11-18 (Jhoset): el chat se guarda en este equipo 7 días (por cuenta); al recargar sigue ahí y lo más viejo se va borrando solo.
  var CHAT_KEY = 'mia_chat_' + (D.uid || 'visitante'), CHAT_DIAS = 7 * 864e5;
  function leerChat() {
    try { var c = JSON.parse(localStorage.getItem(CHAT_KEY) || 'null'); } catch (x) { c = null; }
    if (!c || !Array.isArray(c.m)) c = {s: '', m: []};
    var lim = Date.now() - CHAT_DIAS; c.m = c.m.filter(function (x) { return x && x.t > lim && typeof x.x === 'string'; }).slice(-200);
    return c;
  }
  var CHAT = leerChat();
  function guardarChat(rol, texto) {
    try {
      var ult = CHAT.m[CHAT.m.length - 1]; texto = String(texto).slice(0, 2000);
      if (ult && ult.r === rol && ult.x === texto && rol === 'bot') return; // saludos repetidos no se duplican
      CHAT.m.push({r: rol, x: texto, t: Date.now()}); CHAT.m = CHAT.m.slice(-200); CHAT.s = SESION; localStorage.setItem(CHAT_KEY, JSON.stringify(CHAT));
    } catch (x) {}
  }
  var HMAX = D.tema === 'trabajo' ? 16 : 8, HIST = [], IA = {!! json_encode(route('asistente.ia'), JSON_UNESCAPED_SLASHES) !!}, CSRF = {!! json_encode(csrf_token()) !!}, SESION = (CHAT.m.length && CHAT.s) || (Math.random().toString(36).slice(2, 14) + Date.now().toString(36));
  // 2026-11-13: lo que no reconocen las palabras clave lo contesta la IA gratis (Groq); si no hay, WhatsApp.
  function preguntarIA(t, k) {
    var pens = escribiendo(); msgs.scrollTop = msgs.scrollHeight;
    var hist = HIST.slice(0, -1);
    fetch(IA, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'}, body: JSON.stringify({mensaje: t, historial: hist, sesion: SESION, tema: D.tema})})
      .then(function (r) { return r.ok ? r.json() : {ok: false}; })
      .then(function (j) {
        if (j && j.ok && j.texto) { setTimeout(function () { pens.remove(); burbuja(j.texto, 'bot'); }, Math.min(1800, 300 + j.texto.length * 8)); return; }
        pens.remove();
        k ? burbuja(R[k], 'bot') : noEntendi(t);
      }).catch(function () { pens.remove(); k ? burbuja(R[k], 'bot') : noEntendi(t); });
  }
  // 2026-11-13 (Jhoset): "Mía está escribiendo…" para que la charla se sienta natural
  function escribiendo() {
    var e = document.createElement('div'); e.className = 'as-esc'; e.innerHTML = 'Mía está escribiendo<i></i><i></i><i></i>';
    msgs.appendChild(e); msgs.scrollTop = msgs.scrollHeight; return e;
  }
  // 2026-11-13 (Jhoset): no mandar de una a WhatsApp; primero seguir la charla, y solo a la tercera ofrecer una persona
  var FALLOS = 0;
  function noEntendi(t) {
    FALLOS++;
    if (FALLOS < 3 || !D.wa) {
      burbuja(FALLOS === 1
        ? 'Cuéntame un poquito más 😊. ¿Qué tipo de negocio tienes o qué quieres lograr? Por ejemplo: vender con caja, llevar el inventario, facturar con la DIAN o vender por internet.'
        : 'Te entiendo 🙌. Toca una de las opciones de abajo o escríbeme con otras palabras y te ayudo.', 'bot');
      return;
    }
    burbuja('Para no dejarte sin respuesta, una persona del equipo te ayuda con eso 🙋\n\n[Escribir por WhatsApp](' + wa('Hola, tengo una pregunta: ' + t) + ')', 'bot');
  }
  function responder(clave) { var e = escribiendo(); setTimeout(function () { e.remove(); burbuja(R[clave], 'bot'); }, 900); }
  function entender(t) {
    var n = norm(t);
    for (var i = 0; i < CLAVES.length; i++) {
      for (var j = 0; j < CLAVES[i][1].length; j++) { if (n.indexOf(CLAVES[i][1][j]) >= 0) return CLAVES[i][0]; }
    }
    return null;
  }
  CHIPS.forEach(function (c) {
    var b = document.createElement('button'); b.type = 'button'; b.textContent = c[0];
    b.onclick = function () {
      chips.style.display = 'none';
      if (c[1] === '?') { // pregunta de ejemplo: la contesta Mía con los pasos o los datos de su negocio
        box.querySelector('[data-in]').value = c[0].replace(/^[^¿]+/, '');
        var f = box.querySelector('[data-form]'); f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { cancelable: true }));
        return;
      }
      burbuja(c[0], 'yo'); responder(c[1]);
    };
    chips.appendChild(b);
  });
  var iniciado = false;
  if (CHAT.m.length) {
    iniciado = true; chips.style.display = 'none';
    CHAT.m.forEach(function (x) { burbuja(x.x, x.r, true); });
  }
  function abrir() {
    box.classList.add('abierto');
    msgs.scrollTop = msgs.scrollHeight;
    if (!iniciado) { iniciado = true; var e = escribiendo(); setTimeout(function () { e.remove(); burbuja(D.tema === 'trabajo' ? '¡Hola! 👋 Soy Mía, la asistente virtual de LocalProo. ¡Qué bueno que escribiste! Aquí te cuento cómo trabajar desde casa, sin jefes y con tu propio horario. ¿Cómo te llamas y de qué ciudad nos escribes?' : D.asesor ? '¡Hola! 👋 Soy Mía, tu compañera de ventas en LocalProo 💪. ¿Cerramos un negocio hoy? Te armo el mensaje para mandar, te ayudo con una objeción o repasamos tus comisiones.' : D.sesion ? '¡Hola! 👋 Soy Mía, la asistente virtual de LocalProo. ¿Qué quieres hacer hoy en tu sistema? Escríbeme o toca una opción.' : '¡Hola! 👋 Soy Mía, la asistente virtual de LocalProo. ¿Qué tipo de negocio tienes? Te cuento cómo LocalProo te ayuda.', 'bot'); }, 700); }
    // En el celular no se abre el teclado solo: taparía la conversación
    if (D.tema !== 'trabajo' || !(window.matchMedia && matchMedia('(pointer: coarse)').matches)) setTimeout(function () { box.querySelector('[data-in]').focus(); }, 50);
  }
  // Chat a pantalla completa: en iPhone el teclado tapa lo de abajo, así que el alto sigue a la parte visible
  if (D.tema === 'trabajo' && window.visualViewport) {
    var vv = window.visualViewport, ajusta = function () { box.style.height = vv.height + 'px'; box.style.top = vv.offsetTop + 'px'; msgs.scrollTop = msgs.scrollHeight; };
    vv.addEventListener('resize', ajusta); vv.addEventListener('scroll', function () { box.style.top = vv.offsetTop + 'px'; });
  }
  // 2026-11-13 (Jhoset): link que abre el chat solo: ?mia, ?chat o #mia / #chat
  if (D.tema === 'trabajo' || /[?&](mia|chat)\b/i.test(location.search) || /^#(mia|chat)$/i.test(location.hash)) { setTimeout(abrir, 600); }
  // 2026-11-20 (Jhoset): ?mia=certificado (o ?mia=cualquier pregunta) abre el chat y le hace esa pregunta a Mía sola
  (function () {
    var q = new URLSearchParams(location.search).get('mia');
    if (!q) return;
    var PRE = { certificado: 'Hola Mía, quiero solicitar mi certificado de experiencia como asesor de LocalPro. ¿Cómo lo descargo y qué me falta?' };
    var t = PRE[q.toLowerCase()] || q;
    setTimeout(function () {
      var inp = box.querySelector('[data-in]'), f = box.querySelector('[data-form]');
      if (!inp || !f) return;
      inp.value = t.slice(0, 300); f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit', { cancelable: true }));
    }, 2200);
  })();
  document.getElementById('pfn-as-btn').onclick = function () { box.classList.contains('abierto') ? box.classList.remove('abierto') : abrir(); };
  box.querySelector('[data-cerrar]').onclick = function () { box.classList.remove('abierto'); };
  box.querySelector('[data-form]').addEventListener('submit', function (e) {
    e.preventDefault();
    var inp = box.querySelector('[data-in]'), t = inp.value.trim(); if (!t) return;
    inp.value = ''; burbuja(t, 'yo');
    // 2026-11-13 (Jhoset): si ya está conversando escribiendo, se esconden los botones para no estorbar
    chips.style.display = 'none';
    // 2026-11-13 (Jhoset): lo escrito lo contesta la IA (natural); si la IA no responde, la respuesta fija o WhatsApp.
    preguntarIA(t, entender(t));
  });
  // 2026-11-13 (Jhoset): notas de voz estilo WhatsApp: sin texto sale el micrófono; toca, habla (máx. 60 s) y envía o borra
  (function () {
    var form = box.querySelector('[data-form]'), inp = box.querySelector('[data-in]'), mic = box.querySelector('[data-mic]'), env = form.querySelector('button[type=submit]');
    var VOZ = {!! json_encode(route('asistente.voz'), JSON_UNESCAPED_SLASHES) !!};
    var puede = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
    function botones() { var hay = inp.value.trim() !== ''; mic.style.display = (!hay && puede) ? '' : 'none'; env.style.display = (hay || !puede) ? '' : 'none'; }
    inp.addEventListener('input', botones); form.addEventListener('submit', function () { setTimeout(botones, 0); }); botones();
    if (!puede) return;
    var bar = document.createElement('div'); bar.className = 'as-rec';
    bar.innerHTML = '<button type="button" data-borrar aria-label="Borrar audio" title="Borrar">🗑</button><span class="as-rec-t"><i></i><b>0:00</b> Grabando… </span><button type="button" data-enviar aria-label="Enviar audio" title="Enviar">➤</button>';
    form.appendChild(bar);
    var rec = null, partes = [], corte = null, reloj = null, t0 = 0, cancelado = false, st = null;
    function fin() { clearTimeout(corte); clearInterval(reloj); form.classList.remove('grabando'); if (st) st.getTracks().forEach(function (t) { t.stop(); }); st = null; }
    function fallo() { burbuja('No pude escuchar bien tu audio 🙈. ¿Me lo repites o me lo escribes, porfa?', 'bot'); }
    // 2026-11-13 (Jhoset): el audio queda en el chat como en WhatsApp (▶, onda, duración) y debajo lo que entendió Mía
    function fmt(x) { x = Math.max(0, Math.round(x)); return Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); }
    function burbujaAudio(blob, dur) {
      var w = document.createElement('div'); w.className = 'as-b as-yo as-audio';
      var fila = document.createElement('div'); fila.className = 'as-aud';
      var bt = document.createElement('button'); bt.type = 'button'; bt.textContent = '▶'; bt.setAttribute('aria-label', 'Reproducir');
      var onda = document.createElement('div'); onda.className = 'onda';
      for (var k = 0; k < 28; k++) { var sp = document.createElement('span'); sp.style.height = (25 + Math.round(Math.random() * 75)) + '%'; onda.appendChild(sp); }
      var tm = document.createElement('small'); tm.textContent = fmt(dur);
      var tr = document.createElement('span'); tr.className = 'trans'; tr.textContent = 'Transcribiendo…';
      fila.appendChild(bt); fila.appendChild(onda); fila.appendChild(tm); w.appendChild(fila); w.appendChild(tr);
      msgs.appendChild(w); msgs.scrollTop = msgs.scrollHeight;
      var au = new Audio(URL.createObjectURL(blob)), bars = onda.children;
      function pinta(p) { for (var k = 0; k < bars.length; k++) bars[k].className = (k + 0.5) / bars.length <= p ? 'on' : ''; }
      au.ontimeupdate = function () { pinta(au.currentTime / dur); tm.textContent = fmt(au.currentTime); };
      au.onended = function () { bt.textContent = '▶'; pinta(0); tm.textContent = fmt(dur); };
      bt.onclick = function () { if (au.paused) { au.play(); bt.textContent = '❚❚'; } else { au.pause(); bt.textContent = '▶'; } };
      onda.onclick = function (ev) { var r = onda.getBoundingClientRect(), p = (ev.clientX - r.left) / r.width; try { au.currentTime = p * dur; } catch (x) {} pinta(p); };
      return tr;
    }
    function enviarAudio(blob, tipo, dur) {
      var ext = tipo.indexOf('mp4') >= 0 ? 'm4a' : (tipo.indexOf('ogg') >= 0 ? 'ogg' : 'webm');
      var fd = new FormData(); fd.append('audio', blob, 'nota.' + ext);
      chips.style.display = 'none';
      var tr = burbujaAudio(blob, dur);
      var e = escribiendo(); e.firstChild.nodeValue = 'Mía está escuchando tu audio';
      fetch(VOZ, {method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json'}, body: fd})
        .then(function (r) { return r.ok ? r.json() : {ok: false}; })
        .then(function (j) {
          e.remove();
          if (j && j.ok && j.texto) {
            tr.textContent = '“' + j.texto + '”';
            HIST.push({rol: 'yo', texto: j.texto.slice(0, 800)}); if (HIST.length > HMAX) HIST.shift();
            guardarChat('yo', '🎤 ' + j.texto);
            preguntarIA(j.texto, entender(j.texto));
          } else { tr.textContent = 'No se pudo escuchar'; fallo(); }
        }).catch(function () { e.remove(); tr.textContent = 'No se pudo escuchar'; fallo(); });
    }
    // No hay forma de abrir los ajustes del navegador desde la página: se explica paso a paso según el celular y se deja "Intentar de nuevo"
    function permisoNegado(err) {
      var ua = navigator.userAgent || '', n = (err && err.name) || '';
      var ios = /iPhone|iPad|iPod/i.test(ua), enApp = /FBAN|FBAV|Instagram|TikTok|musical_ly|Bytedance|WhatsApp|Line\/|; wv\)/i.test(ua);
      var txt, boton = 'Intentar de nuevo', accion = grabar;
      if (n === 'NotFoundError') { burbuja('No encontré un micrófono en este equipo 🎤. Escríbeme y con gusto te ayudo.', 'bot'); return; }
      if (enApp && !ios) {
        txt = 'Estás viendo la página dentro de otra app y ahí no deja usar el micrófono 🙈. Ábrela en Chrome con este botón y me mandas tu audio:';
        boton = 'Abrir en Chrome';
        accion = function () { location.href = 'intent://' + location.host + location.pathname + location.search + '#Intent;scheme=https;package=com.android.chrome;end'; };
      } else if (enApp) {
        txt = 'Estás viendo la página dentro de otra app y ahí no deja usar el micrófono 🙈.\n1. Toca los tres puntos (⋯) de arriba.\n2. Elige "Abrir en Safari" o "Abrir en el navegador".\n3. Ahí me mandas tu audio.';
        boton = '';
      } else if (ios) {
        txt = 'Para mandarme audio, dale permiso al micrófono 🎤:\n1. Toca "aA" en la barra de la dirección.\n2. Configuración del sitio web → Micrófono → Permitir.\n3. Toca "Intentar de nuevo".';
      } else {
        txt = 'Para mandarme audio, dale permiso al micrófono 🎤:\n1. Toca el ícono que está al lado de la dirección, arriba (🔒 o ⚙️).\n2. Permisos → Micrófono → Permitir.\n3. Toca "Intentar de nuevo".';
      }
      burbuja(txt, 'bot');
      if (boton) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'as-reint'; b.textContent = '🎤 ' + boton;
        b.onclick = function () { b.remove(); accion(); };
        msgs.lastChild.appendChild(b); msgs.scrollTop = msgs.scrollHeight;
      }
    }
    function grabar() {
      navigator.mediaDevices.getUserMedia({audio: true}).then(function (s) {
        st = s; partes = []; cancelado = false;
        rec = new MediaRecorder(s);
        rec.ondataavailable = function (e) { if (e.data && e.data.size) partes.push(e.data); };
        rec.onstop = function () {
          var tipo = rec.mimeType || 'audio/webm', dur = (Date.now() - t0) / 1000; fin();
          if (cancelado) return;
          var blob = new Blob(partes, {type: tipo});
          if (blob.size < 1500) return;
          enviarAudio(blob, tipo, dur);
        };
        rec.start(); t0 = Date.now(); form.classList.add('grabando'); bar.querySelector('b').textContent = '0:00';
        reloj = setInterval(function () { var x = Math.floor((Date.now() - t0) / 1000); bar.querySelector('b').textContent = Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); }, 250);
        corte = setTimeout(function () { if (rec && rec.state === 'recording') rec.stop(); }, 60000);
      }).catch(permisoNegado);
    }
    mic.onclick = grabar;
    bar.querySelector('[data-enviar]').onclick = function () { if (rec && rec.state === 'recording') rec.stop(); };
    bar.querySelector('[data-borrar]').onclick = function () { cancelado = true; if (rec && rec.state === 'recording') rec.stop(); else fin(); };
  })();
  // 2026-11-13 (Jhoset): que la burbuja no estorbe: se esconde mientras la persona escribe en otra parte de la página
  // (teclado del celular) o cuando otro chat de la página lo pide con window.miaVisible(false, 'chat').
  var miaBtn = document.getElementById('pfn-as-btn'), ocultaPor = {};
  function miaPinta() { var o = Object.keys(ocultaPor).some(function (k) { return ocultaPor[k]; }); miaBtn.style.display = o ? 'none' : ''; }
  window.miaAbrir = function () { abrir(); }; // 2026-11-13: para abrir a Mía desde otro lado (p. ej. la lista del chat)
  window.miaVisible = function (v, quien) { ocultaPor[quien || 'otro'] = !v; if (!v) box.classList.remove('abierto'); miaPinta(); };
  document.addEventListener('focusin', function (e) { var t = e.target; if (t && !box.contains(t) && /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) && window.innerWidth < 768) { ocultaPor.teclado = true; miaPinta(); } });
  document.addEventListener('focusout', function (e) { if (e.target && !box.contains(e.target)) { ocultaPor.teclado = false; setTimeout(miaPinta, 200); } });
})();
</script>

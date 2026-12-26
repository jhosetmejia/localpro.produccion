<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#000000">
<title>Giro 360 · LocalProo</title>
<meta name="description" content="Escanee, grabe su giro en la máquina 360 y llévese el video editado con música.">
<meta property="og:title" content="Giro 360 · LocalProo">
<meta property="og:description" content="Grabe su video 360 y llévelo editado al instante.">
<link rel="icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@600;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
@include('giro360._estilos')
<style>
/* Flujo del invitado: cámara a pantalla completa → una pantalla → descargar */
html,body{height:100%}
body.cam{padding:0;overflow:hidden;background:#000}
.pant{min-height:100%}
#s-cam{position:fixed;inset:0;background:#000;display:flex;flex-direction:column}
#s-cam video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.cam-top{position:relative;z-index:2;display:flex;justify-content:space-between;align-items:center;padding:calc(env(safe-area-inset-top,0px) + 14px) max(16px,env(safe-area-inset-right,0px)) 14px max(16px,env(safe-area-inset-left,0px));background:linear-gradient(rgba(0,0,0,.55),transparent)}
.cam-top .brand{color:#fff;font-size:1.05rem}
.cam-top .brand i{width:28px;height:28px;font-size:.62rem}
.redondo{appearance:none;border:0;width:46px;height:46px;border-radius:50%;background:rgba(0,0,0,.45);color:#fff;display:grid;place-items:center;cursor:pointer}
.redondo svg{width:24px;height:24px}
.cam-der{display:flex;gap:10px;flex:none}
.redondo:focus-visible{outline:2px solid var(--accent2);outline-offset:2px}
.cam-tools{position:absolute;z-index:2;right:max(14px,env(safe-area-inset-right,0px));top:calc(env(safe-area-inset-top,0px) + 84px);display:flex;flex-direction:column;gap:10px;align-items:flex-end}
.redondo.on{background:#ffd60a;color:#111}
.redondo .tx{font:800 .85rem var(--body)}
.zooms{display:flex;gap:6px;background:rgba(0,0,0,.45);border-radius:99px;padding:5px}
.zooms button{appearance:none;border:0;min-width:40px;height:36px;border-radius:99px;background:transparent;color:#fff;font:800 .85rem var(--body);cursor:pointer;padding:0 8px}
.zooms button.on{background:#fff;color:#111}
.cam-abajo{position:absolute;left:0;right:0;bottom:0;z-index:2;display:flex;flex-direction:column;align-items:center;gap:12px;padding:30px 16px calc(env(safe-area-inset-bottom,0px) + 26px);background:linear-gradient(transparent,rgba(0,0,0,.65))}
.cam-abajo p{margin:0;color:#fff;font-weight:600;text-align:center;text-shadow:0 1px 4px rgba(0,0,0,.6);max-width:30ch}
.rec{appearance:none;width:86px;height:86px;border-radius:50%;border:5px solid #fff;background:transparent;display:grid;place-items:center;cursor:pointer;padding:0}
.rec i{width:66px;height:66px;border-radius:50%;background:var(--accent);transition:all .2s}
.rec.on i{width:34px;height:34px;border-radius:9px;background:#ff3b30}
.rec:focus-visible{outline:3px solid var(--accent2);outline-offset:4px}
.tiempo{font:800 1rem var(--display);color:#fff;background:#ff3b30;border-radius:99px;padding:4px 12px;font-variant-numeric:tabular-nums}
.cuenta{position:absolute;inset:0;z-index:3;display:grid;place-items:center;font:800 min(40vw,220px) var(--display);color:#fff;text-shadow:0 6px 30px rgba(0,0,0,.6);pointer-events:none}
.sincam{position:absolute;inset:0;z-index:1;display:flex;flex-direction:column;justify-content:center;gap:14px;padding:0 max(24px,env(safe-area-inset-left,0px));background:var(--bg)}
.sincam p{color:var(--muted);margin:0;text-align:center}
.prev{position:relative;border-radius:22px;overflow:hidden;background:#000;display:grid;place-items:center}
.prev video{width:100%;max-height:56vh;object-fit:contain;display:block}
.prev img{position:absolute;left:50%;bottom:5%;transform:translateX(-50%);width:42%;max-height:24%;object-fit:contain;pointer-events:none}
.ajustes{position:absolute;top:10px;right:10px;display:flex;flex-direction:column;gap:8px;align-items:flex-end;max-width:calc(100% - 20px)}
.aj{appearance:none;cursor:pointer;background:rgba(0,0,0,.62);color:#fff;border:1px solid rgba(255,255,255,.28);border-radius:999px;padding:8px 13px;font:600 .82rem var(--body);display:flex;gap:6px;align-items:center;max-width:100%;backdrop-filter:blur(4px)}
.aj b{color:var(--accent2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:42vw}
.aj:focus-visible{outline:2px solid var(--accent2);outline-offset:2px}
.hoja{position:fixed;inset:0;z-index:20;background:rgba(0,0,0,.55);display:flex;align-items:flex-end;justify-content:center}
.hoja-c{background:var(--surface);border-radius:24px 24px 0 0;width:min(520px,100%);max-height:78vh;overflow:auto;padding:18px 16px calc(env(safe-area-inset-bottom,0px) + 10px);display:flex;flex-direction:column;gap:8px}
.hoja-t{font:800 1.05rem var(--display);margin:0 0 4px}
.hoja-l{display:flex;flex-direction:column;gap:8px}
.hoja-g{font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin:8px 2px 0}
.op{appearance:none;cursor:pointer;text-align:left;background:var(--surface2);color:var(--fg);border:1.5px solid transparent;border-radius:16px;padding:12px 14px;font:600 1rem var(--body);display:flex;gap:12px;align-items:center}
.op small{display:block;color:var(--muted);font-weight:500;font-size:.82rem;margin-top:2px}
.op.on{border-color:var(--accent);background:#1f3a27}
.op-fila{display:flex;gap:8px;align-items:stretch}
.op-fila .op{flex:1;min-width:0}
.oir{appearance:none;cursor:pointer;flex:none;width:58px;border-radius:16px;border:1.5px solid var(--line);background:var(--bg);color:var(--accent2);font:800 1.2rem var(--body)}
.oir.on{background:var(--accent);color:#0b0d0c;border-color:var(--accent)}
.oir:focus-visible{outline:2px solid var(--accent2);outline-offset:2px}
.op img{width:48px;height:48px;object-fit:contain;border-radius:10px;background:#0b0f0c;flex:none}
.op .ic{width:48px;height:48px;border-radius:10px;background:#0b0f0c;display:grid;place-items:center;font-size:1.4rem;flex:none}
.reg-c{gap:12px}
.reg-c .field{display:flex;flex-direction:column;gap:6px}
.reg-c .lbl{font-weight:700;font-size:.9rem}
.reg-c .note{margin:0;color:var(--muted);font-size:.88rem}
.ubic{font-size:.82rem;color:var(--muted)}
.otro{appearance:none;background:none;border:0;color:var(--muted);font:600 .95rem var(--body);text-decoration:underline;cursor:pointer;padding:8px;align-self:center}
</style>
</head>
<body class="cam">

<!-- 1. Cámara -->
<section id="s-cam">
  <video id="cam" playsinline muted autoplay></video>
  <div class="cam-top">
    <div class="brand"><i>360</i>{{ !empty($evento360) ? \Illuminate\Support\Str::limit($evento360['nombre'], 28) : 'Giro 360' }}</div>
    <div class="cam-der">
      <!-- 2026-12-26 (Jhoset): tuerca de configuración (logo, música y edición antes de grabar) -->
      <button class="redondo" id="tuerca" type="button" aria-label="Configuración"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-2.8 1.17V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-2.9-1.08l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 3.09 14H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.28-2.9l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 2.8 1.18l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.91 10H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></button>
      <button class="redondo" id="voltear" type="button" aria-label="Cambiar de cámara"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7h-3l-2-3H9L7 7H4a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1z"/><path d="M9 13.5a3 3 0 0 1 5.2-2M15 12.5a3 3 0 0 1-5.2 2"/><path d="M14 9.8l.3 1.8-1.8.2M10 16.2l-.3-1.8 1.8-.2"/></svg></button>
    </div>
  </div>
  <!-- 2026-12-11: linterna, lente (gran angular) y zoom. Solo salen si el celular lo permite -->
  <div class="cam-tools">
    <button class="redondo" id="linterna" type="button" aria-label="Linterna" hidden><span aria-hidden="true">🔦</span></button>
    <button class="redondo" id="lente" type="button" aria-label="Cambiar de lente (gran angular)" hidden><span class="tx" id="lente-t">L1</span></button>
    <div class="zooms" id="zooms" hidden></div>
  </div>
  <div class="cuenta" id="cuenta" hidden></div>
  <div class="cam-abajo">
    <span class="tiempo" id="tiempo" hidden>0:00</span>
    <button class="rec" id="rec" type="button" aria-label="Grabar"><i></i></button>
    <p id="cam-ayuda">Ponga el celular en la máquina y toque el botón. Tiene 3 segundos.</p>
  </div>
  <div class="sincam" id="sincam" hidden>
    <div class="brand" style="justify-content:center"><i>360</i>Giro 360</div>
    <p id="sincam-txt">Toque para abrir la cámara y grabar su giro.</p>
    <button class="btn big" id="abrir-nativa" type="button">● Abrir cámara</button>
    <button class="btn ghost" id="elegir-video" type="button">Elegir un video ya grabado</button>
  </div>
  <input type="file" id="in-cam" accept="video/*" capture="environment" class="sr" tabindex="-1">
  <input type="file" id="in-gal" accept="video/*" class="sr" tabindex="-1">
</section>

<!-- 2. Una sola pantalla: logo, música y producir -->
<section id="s-listo" class="pant" hidden>
  <div class="app">
    <div class="prev">
      <video id="crudo" playsinline muted loop autoplay></video>
      <img id="logo-prev" alt="">
      <div class="ajustes">
        <button class="aj" id="b-logo" type="button"><span aria-hidden="true">🖼️</span>Logo: <b id="t-logo">…</b></button>
        <button class="aj" id="b-musica" type="button"><span aria-hidden="true">🎵</span>Música: <b id="t-musica">…</b></button>
        <button class="aj" id="b-edicion" type="button"><span aria-hidden="true">✨</span>Edición: <b id="t-edicion">Sí</b></button>
      </div>
    </div>
    <button class="btn big" id="producir" type="button">Producir video</button>
    <button class="otro" id="repetir" type="button">Grabar de nuevo</button>
  </div>
</section>

<!-- Opciones de logo, música y edición -->
<div class="hoja" id="hoja" hidden>
  <div class="hoja-c" role="dialog" aria-modal="true" aria-labelledby="hoja-t">
    <div class="hoja-t" id="hoja-t"></div>
    <div class="hoja-l" id="hoja-l"></div>
    <button class="otro" id="hoja-x" type="button">Cerrar</button>
  </div>
</div>
<!-- Código del operador: del tercer video en adelante (cada video se paga) -->
<div class="hoja" id="codigo" hidden>
  <form class="hoja-c reg-c" id="cod-form" role="dialog" aria-modal="true" aria-labelledby="cod-t" novalidate>
    <div class="hoja-t" id="cod-t">🔒 Video <span id="cod-n">3</span></div>
    <p class="note">Ya usó su video gratis. Pague el video al operador de la máquina y escriba aquí el código que le da.</p>
    <div class="field"><label class="lbl" for="cod-in">Código</label><input type="text" id="cod-in" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Código del operador" maxlength="40"></div>
    <div class="msg" id="cod-msg" hidden></div>
    <button class="btn big" type="submit" id="cod-ok">Desbloquear video</button>
  </form>
</div>
<input type="file" id="in-logo" accept="image/*" class="sr" tabindex="-1">

<!-- 3. Produciendo -->
<section id="s-proceso" class="pant" hidden>
  <div class="app">
    <h2>Produciendo su video…</h2>
    <div class="stage"><canvas id="cv"></canvas></div>
    <div class="bar"><i id="prog"></i></div>
    <p class="note">No cierre esta pantalla. Tarda lo mismo que dura el video.</p>
  </div>
</section>

<!-- 4. Descargar -->
<section id="s-final" class="pant" hidden>
  <div class="app">
    <div class="stage"><video id="vid-final" controls playsinline loop></video></div>
    <button class="btn big" id="descargar" type="button">Descargar video</button>
    <div class="msg" id="dl-msg" hidden></div>
    <button class="otro" id="otro" type="button">Grabar otro</button>
    <footer>Hecho con <a href="https://localproo.com" target="_blank" rel="noopener">LocalProo</a></footer>
  </div>
</section>

<script>window.LOGOS_360 = {!! json_encode(array_map(fn ($x) => ['id' => $x['id'], 'nombre' => $x['nombre'], 'url' => '/storage/' . $x['archivo']], \App\Http\Controllers\giro360Controller::logosLista()), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
window.CANCIONES_360 = {!! json_encode(\App\Http\Controllers\giro360Controller::cancionesJs(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
window.EVENTO_360 = {!! json_encode($evento360 ?? null, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};</script>
@verbatim
<script src="/js/giro360-mp4.js?v=20261204"></script>
<script src="/js/fix-webm-duration.js?v=1.0.6"></script>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var SEG_MAX = 20, CUENTA = 3;
  function ver(n) {
    ['cam', 'listo', 'proceso', 'final'].forEach(function (v) { $('s-' + v).hidden = v !== n; });
    document.body.classList.toggle('cam', n === 'cam'); window.scrollTo(0, 0);
  }
  function aviso(t) { var m = $('dl-msg'); m.className = 'msg err'; m.textContent = t; m.hidden = false; }

  // ===== Música: catálogo (originales de LocalProo, sin derechos) + Mis audios del celular =====
  var CATALOGO = {
    halloween: [
      { id: 'hw-lp', nombre: 'Halloween · LocalProo', url: '/audio/giro360/halloween.mp3' },
      { id: 'hw-bach', nombre: 'Tocata de terror (Bach)', url: '/audio/giro360/tocata-bach.mp3' }
    ],
    fiesta: [
      { id: 'electro', nombre: 'Electrónica · LocalProo', url: '/audio/giro360/electronica.mp3' }
    ],
    // 2026-12-04: piano para 15 años, bodas y cumpleaños (Canon de Pachelbel, dominio público, interpretación propia)
    piano: [
      { id: 'piano-canon', nombre: 'Piano · Canon de Pachelbel', url: '/audio/giro360/piano-canon.mp3' }
    ],
    sistema: window.CANCIONES_360 || []
  };
  var TEMAS = [['sistema', 'LocalProo'], ['halloween', 'Halloween'], ['fiesta', 'Fiesta'], ['piano', 'Piano'], ['mis', 'Mis audios']];
  var temporadaHalloween = new Date() < new Date(2026, 10, 3);
  var DEF_MUSICA = temporadaHalloween ? { tema: 'halloween', id: 'hw-lp' } : { tema: 'fiesta', id: 'electro' };
  // Entró por el QR de un evento: la canción del evento va de primera y queda puesta
  var EV = window.EVENTO_360 || null;
  if (EV && EV.cancion) { CATALOGO.evento = [EV.cancion]; TEMAS.unshift(['evento', 'Del evento']); DEF_MUSICA = { tema: 'evento', id: EV.cancion.id }; }
  var misAudios = [], sel = null, musicaBlob = null, musicaNom = '', musicaBuf = null, ritmo = null;

  function idb() { return new Promise(function (ok, mal) { try { var r = indexedDB.open('giro360', 1); r.onupgradeneeded = function () { r.result.createObjectStore('k'); }; r.onsuccess = function () { ok(r.result); }; r.onerror = mal; } catch (e) { mal(e); } }); }
  function leer(k) { return idb().then(function (d) { return new Promise(function (ok) { var r = d.transaction('k').objectStore('k').get(k); r.onsuccess = function () { ok(r.result); }; r.onerror = function () { ok(null); }; }); }).catch(function () { return null; }); }
  function listaDe(t) { return t === 'mis' ? misAudios : (CATALOGO[t] || []); }

  var actx = null;
  function audioCtx() { try { if (!actx) actx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {} return actx; }
  function despertar() { var a = audioCtx(); try { if (a && a.state !== 'running') a.resume(); } catch (e) {} }
  ['touchend', 'click'].forEach(function (ev) { document.addEventListener(ev, despertar, { passive: true }); });

  var pendiente = null;
  function elegir(tema, id) {
    if (tema === 'ninguna') { sel = { tema: 'ninguna' }; musicaBlob = null; musicaNom = ''; musicaBuf = null; ritmo = null; etiqueta(); return (pendiente = Promise.resolve()); }
    var l = listaDe(tema), c = l.filter(function (x) { return x.id === id; })[0] || l[0];
    if (!c) return elegir(DEF_MUSICA.tema, DEF_MUSICA.id);
    sel = { tema: tema, id: c.id }; musicaNom = c.nombre; ritmo = null; etiqueta();
    var p = (c.blob ? Promise.resolve(c.blob) : fetch(c.url).then(function (r) { if (!r.ok) throw 0; return r.blob(); }))
      .then(function (bl) {
        if (!sel || sel.id !== c.id) return;
        musicaBlob = bl;
        var a = audioCtx(); if (!a) return;
        return bl.arrayBuffer().then(function (ab) { return new Promise(function (ok) { a.decodeAudioData(ab, ok, function () { ok(null); }); }); })
          .then(function (buf) { if (sel && sel.id === c.id) { musicaBuf = buf; ritmo = buf ? analizarRitmo(buf) : null; } });
      }).catch(function () { musicaBlob = null; musicaBuf = null; });
    pendiente = p; return p;
  }

  // ===== Efecto: lo pone la canción (el video va rápido donde la música es fuerte y lento donde es suave) =====
  var PASO = 0.05;
  // 2026-12-04 (Jhoset): la parte rápida iba muy rápida (3x): ahora máximo 2x. La lenta queda igual (0,35x).
  var RAPIDO = 2, TOPE = 2.6;
  function analizarRitmo(buf) {
    var sr = buf.sampleRate, fin = Math.min(buf.length, Math.floor(90 * sr)), hop = Math.floor(PASO * sr), chs = [], e = [];
    for (var c = 0; c < Math.min(2, buf.numberOfChannels); c++) chs.push(buf.getChannelData(c));
    for (var i = 0; i + hop <= fin; i += hop) { var s2 = 0; for (var j = i; j < i + hop; j += 4) { var v = 0; for (var k = 0; k < chs.length; k++) v += chs[k][j]; s2 += v * v; } e.push(Math.sqrt(s2 / (hop / 4))); }
    if (e.length < 20) return null;
    function suav(a, k) { var o = []; for (var i = 0; i < a.length; i++) { var s = 0, n = 0; for (var j = Math.max(0, i - k); j <= Math.min(a.length - 1, i + k); j++) { s += a[j]; n++; } o.push(s / n); } return o; }
    e = suav(suav(e, 5), 5);
    var ord = e.slice().sort(function (a, b) { return a - b; }), lo = ord[Math.floor(ord.length * .15)], hi = ord[Math.floor(ord.length * .92)], r = new Float32Array(e.length);
    for (var q = 0; q < e.length; q++) { var x = Math.max(0, Math.min(1, (e[q] - lo) / ((hi - lo) || 1))); r[q] = 0.35 * Math.pow(RAPIDO / 0.35, Math.pow(x, 1.2)); }
    return r;
  }
  // 2026-12-04: el video editado dura al menos lo grabado (+15 %) y mínimo 8 s. Antes, con canciones fuertes
  // (p. ej. el piano) el video iba casi todo rápido y salía de 3 s. La forma rápido/lento la sigue poniendo la canción.
  var MIN_FINAL = 8;
  function planRitmo(D) {
    var r = ritmo, cum = new Float32Array(r.length + 1), total = 0;
    for (var i = 0; i < r.length; i++) { cum[i] = total; total += r[i] * PASO; }
    cum[r.length] = total;
    var n = Math.min(r.length, Math.max(1, Math.round(Math.max(D * 1.15, MIN_FINAL) / PASO)));
    var esc = cum[n] > 0 ? D / cum[n] : 1;
    return { r: r, cum: cum, esc: esc, n: n, T: n * PASO };
  }
  // Sin música: rápido y luego lento
  var CLASICO = [[0, 1.1], [0.12, 2], [0.48, 2], [0.62, 0.35], [0.94, 0.35], [1, 0.6]];
  function velClasico(x) { var p = CLASICO; for (var i = 1; i < p.length; i++) if (x <= p[i][0]) { var a = p[i - 1], b = p[i], t = (x - a[0]) / (b[0] - a[0]); t = (1 - Math.cos(Math.PI * t)) / 2; return a[1] + (b[1] - a[1]) * t; } return p[p.length - 1][1]; }
  function factorClasico() { var s = 0; for (var i = 0; i < 400; i++) s += 1 / velClasico((i + .5) / 400); return s / 400; }

  // ===== Buscador de música =====
  function sinTilde(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function etiqueta() {
    var t = TEMAS.filter(function (x) { return sel && x[0] === sel.tema; })[0];
    $('t-musica').textContent = sel && sel.tema === 'ninguna' ? 'Sin música' : (musicaNom ? musicaNom.replace(/ · LocalProo$/, '') : '…');
  }

  // ===== Hoja de opciones (logo, música y edición) =====
  function hoja(titulo, opciones) {
    $('hoja-t').textContent = titulo; var l = $('hoja-l'); l.innerHTML = '';
    opciones.forEach(function (o) {
      if (o.grupo) { var g = document.createElement('div'); g.className = 'hoja-g'; g.textContent = o.grupo; l.appendChild(g); return; }
      var b = document.createElement('button'); b.type = 'button'; b.className = 'op' + (o.on ? ' on' : '');
      if (o.img) { var im = document.createElement('img'); im.src = o.img; im.alt = ''; b.appendChild(im); }
      else { var ic = document.createElement('span'); ic.className = 'ic'; ic.textContent = o.ic || '•'; b.appendChild(ic); }
      var tx = document.createElement('span'); tx.textContent = o.txt;
      if (o.sub) { var sm = document.createElement('small'); sm.textContent = o.sub; tx.appendChild(sm); }
      b.appendChild(tx);
      b.onclick = function () { var v = volverCfg; cerrarHoja(); o.accion(); if (v) configuracion(); };
      if (o.oir) {
        // Fila con botón para escuchar la canción antes de elegirla
        var fila = document.createElement('div'); fila.className = 'op-fila';
        var p = document.createElement('button'); p.type = 'button'; p.className = 'oir'; p.setAttribute('aria-label', 'Escuchar ' + o.txt); p.textContent = '▶';
        p.onclick = function () { escuchar(o.oir, p); };
        fila.appendChild(b); fila.appendChild(p); l.appendChild(fila);
      } else l.appendChild(b);
    });
    $('hoja').hidden = false;
  }
  // Escuchar una canción (una a la vez); se para al cerrar o elegir
  var sonando = null, botonSonando = null;
  function pararCancion() {
    if (sonando) { try { sonando.pause(); } catch (e) {} sonando = null; }
    if (botonSonando) { botonSonando.textContent = '▶'; botonSonando.classList.remove('on'); botonSonando = null; }
  }
  function escuchar(fuente, boton) {
    var mismo = botonSonando === boton; pararCancion(); if (mismo) return;
    var src = typeof fuente === 'string' ? fuente : URL.createObjectURL(fuente);
    sonando = new Audio(src); botonSonando = boton; boton.textContent = '■'; boton.classList.add('on');
    sonando.onended = pararCancion;
    sonando.play().catch(function () { pararCancion(); });
  }
  var volverCfg = false, enCfg = false;
  function cerrarHoja() { pararCancion(); volverCfg = enCfg = false; $('hoja').hidden = true; }
  $('hoja-x').onclick = cerrarHoja;
  $('hoja').addEventListener('click', function (e) { if (e.target === $('hoja')) cerrarHoja(); });

  $('b-musica').onclick = function () {
    var ops = [{ txt: 'Sin música', sub: 'El video sale sin sonido', ic: '🔇', on: !!(sel && sel.tema === 'ninguna'), accion: function () { elegir('ninguna'); } }];
    TEMAS.forEach(function (t) {
      var l = listaDe(t[0]); if (!l.length) return;
      ops.push({ grupo: t[1] });
      l.forEach(function (c) { ops.push({ txt: c.nombre.replace(/ · LocalProo$/, ''), ic: '🎵', oir: c.blob || c.url, on: !!(sel && sel.tema === t[0] && sel.id === c.id), accion: function () { elegir(t[0], c.id); } }); });
    });
    hoja('Cambiar música', ops);
  };

  var conEdicion = true;
  $('b-edicion').onclick = function () {
    hoja('Edición del video', [
      { txt: 'Con edición', sub: 'Velocidad curva: rápido y lento siguiendo la música', ic: '✨', on: conEdicion, accion: function () { conEdicion = true; $('t-edicion').textContent = 'Sí'; } },
      { txt: 'Sin edición', sub: 'El video tal cual, a velocidad normal', ic: '🎬', on: !conEdicion, accion: function () { conEdicion = false; $('t-edicion').textContent = 'No'; } }
    ]);
  };

  // ===== Logo: sin logo, uno de los logos de LocalProo o uno propio =====
  var LOGOS = (EV && EV.logos ? EV.logos : []).concat(temporadaHalloween ? [{ id: 'hw2026', nombre: 'Halloween 2026', url: '/img/giro360/halloween-2026.png' }] : []).concat(window.LOGOS_360 || []);
  var logoImg = null, logoNom = '', logoId = null, logoPend = null;
  function ponerLogo(src, nombre, id) {
    logoId = id || null; logoNom = nombre || '';
    if (!src) { logoImg = null; logoPend = null; $('logo-prev').hidden = true; $('t-logo').textContent = 'Sin logo'; return; }
    // 2026-12-11: con datos malos el logo no alcanzaba a cargar y el video salía sin logo: producir() lo espera
    logoImg = null;
    var im = new Image();
    logoPend = new Promise(function (ok) { im.onload = function () { if (logoId === (id || null)) logoImg = im; ok(); }; im.onerror = function () { ok(); }; });
    im.src = src;
    $('logo-prev').src = src; $('logo-prev').hidden = false; $('t-logo').textContent = nombre || 'Mi logo';
  }
  ponerLogo(temporadaHalloween ? LOGOS[0].url : null, temporadaHalloween ? LOGOS[0].nombre : '', temporadaHalloween ? LOGOS[0].id : null);
  $('b-logo').onclick = function () {
    var ops = [{ txt: 'Sin logo', sub: 'El video sale limpio', ic: '🚫', on: !logoImg && !logoId, accion: function () { ponerLogo(null); } }, { grupo: EV && EV.logos.length ? 'Logos del evento y de LocalProo' : 'Logos de LocalProo' }];
    LOGOS.forEach(function (L) { ops.push({ txt: L.nombre, img: L.url, on: logoId === L.id, accion: function () { ponerLogo(L.url, L.nombre, L.id); } }); });
    ops.push({ grupo: 'Su logo' });
    ops.push({ txt: logoId === 'propio' ? 'Cambiar mi logo' : 'Cargar un logo', sub: 'Una imagen del celular (PNG sin fondo queda mejor)', ic: '📤', on: logoId === 'propio', accion: function () { $('in-logo').click(); } });
    hoja('Logo del video', ops);
  };
  $('in-logo').onchange = function () { var f = this.files[0]; this.value = ''; if (f) { ponerLogo(URL.createObjectURL(f), 'Mi logo', 'propio'); if (enCfg) configuracion(); } };

  // ===== Tuerca: lo mismo de la pantalla siguiente (logo, música y edición), desde la cámara =====
  function configuracion() {
    function ir(id) { return function () { $(id).onclick(); volverCfg = true; }; }
    var L = LOGOS.filter(function (x) { return x.id === logoId; })[0], ops = [
      { txt: 'Logo', sub: $('t-logo').textContent, img: L ? L.url : (logoId === 'propio' ? $('logo-prev').src : ''), ic: '🖼️', accion: ir('b-logo') },
      { txt: 'Música', sub: $('t-musica').textContent, ic: '🎵', accion: ir('b-musica') },
      { txt: 'Edición', sub: conEdicion ? 'Con edición: rápido y lento' : 'Sin edición: velocidad normal', ic: '✨', accion: ir('b-edicion') }
    ];
    hoja('Configuración', ops); enCfg = true;
  }
  $('tuerca').onclick = function () { if (!grabando && !tCuenta) configuracion(); };

  // Arranque: Mis audios del celular (si los hay) y la canción por defecto
  // Lo que subió una persona (audios, logo, texto) queda solo en su celular y se borra a las 24 horas
  Promise.all([leer('cfg'), leer('misAudios')]).then(function (r) {
    var c = r[0] || {};
    if (c.propioT && Date.now() - c.propioT > 864e5) {
      idb().then(function (d) {
        var t = d.transaction('k', 'readwrite'), st = t.objectStore('k');
        st.delete('misAudios'); st.delete('musica'); st.delete('logo');
        delete c.propioT; c.texto = ''; if (c.musicaSel && c.musicaSel.tema === 'mis') delete c.musicaSel; st.put(c, 'cfg');
      }).catch(function () {});
      misAudios = [];
    } else misAudios = Array.isArray(r[1]) ? r[1] : [];
  });
  elegir(DEF_MUSICA.tema, DEF_MUSICA.id);
  // Logo del evento puesto desde el principio
  if (EV && EV.logos && EV.logos[0]) ponerLogo(EV.logos[0].url, EV.logos[0].nombre, EV.logos[0].id);

  // ===== 1. Cámara directa =====
  var stream = null, facing = 'environment', grabadora = null, trozos = [], grabando = false, crudo = null, durCrudo = 0, wake = null;
  // 2026-12-11: en algunos Android la grabación MP4 de la cámara salía dañada (franja verde rayada y parte negra).
  // En Android se graba en WebM VP8 (estable) y a 1280x720; el iPhone sigue en MP4 (es lo único que tiene).
  var IOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  function tipoCam() {
    var l = IOS ? ['video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp8', 'video/webm']
               : ['video/webm;codecs=vp8', 'video/webm;codecs=vp9', 'video/webm', 'video/mp4;codecs=avc1', 'video/mp4'];
    if (!window.MediaRecorder) return null;
    for (var i = 0; i < l.length; i++) if (MediaRecorder.isTypeSupported(l[i])) return l[i];
    return '';
  }
  function sinCamara(txt) { $('sincam').hidden = false; if (txt) $('sincam-txt').textContent = txt; }
  // ===== Linterna, lentes (gran angular) y zoom =====
  var traseras = [], lenteI = -1, linternaOn = false, zoomVal = null;
  function pista() { return stream ? stream.getVideoTracks()[0] : null; }
  function caps() { try { var t = pista(); return t && t.getCapabilities ? t.getCapabilities() : {}; } catch (e) { return {}; } }
  function listarTraseras() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return Promise.resolve();
    return navigator.mediaDevices.enumerateDevices().then(function (ds) {
      var v = ds.filter(function (d) { return d.kind === 'videoinput'; });
      var tr = v.filter(function (d) { return !/front|frontal|user|delantera|facetime/i.test(d.label || ''); });
      traseras = tr.length ? tr : v;
    }).catch(function () {});
  }
  function herramientas() {
    var c = caps(), t = pista();
    // Linterna
    var hayLinterna = facing === 'environment' && !!c.torch;
    $('linterna').hidden = !hayLinterna;
    if (hayLinterna && linternaOn) { try { t.applyConstraints({ advanced: [{ torch: true }] }).catch(function () {}); } catch (e) {} }
    $('linterna').classList.toggle('on', hayLinterna && linternaOn);
    // Lentes traseros (en muchos Android el gran angular es otro lente)
    $('lente').hidden = !(facing === 'environment' && traseras.length > 1);
    $('lente-t').textContent = 'L' + (Math.max(0, lenteI) + 1);
    // Zoom
    var z = $('zooms'); z.innerHTML = '';
    if (c.zoom && c.zoom.max > c.zoom.min) {
      var mn = c.zoom.min, mx = c.zoom.max, ops = [];
      [0.5, 0.6, 1, 2, 3].forEach(function (x) { if (x >= mn - 0.001 && x <= mx + 0.001 && ops.indexOf(x) < 0) ops.push(x); });
      if (ops.indexOf(mn) < 0 && mn < 1) ops.unshift(Math.round(mn * 10) / 10);
      if (ops.length < 2) ops = [mn, Math.min(mx, mn * 2)];
      var actual = zoomVal != null ? zoomVal : (t.getSettings ? t.getSettings().zoom : 1);
      ops.forEach(function (x) {
        var b = document.createElement('button'); b.type = 'button'; b.textContent = (x < 1 ? String(x).replace(/^0/, '') : x) + 'x';
        if (Math.abs(x - actual) < 0.05) b.className = 'on';
        b.onclick = function () { zoomVal = Math.max(mn, Math.min(mx, x)); try { t.applyConstraints({ advanced: [{ zoom: zoomVal }] }).then(herramientas, function () {}); } catch (e) {} };
        z.appendChild(b);
      });
      z.hidden = false;
      if (zoomVal != null) { try { t.applyConstraints({ advanced: [{ zoom: Math.max(mn, Math.min(mx, zoomVal)) }] }).catch(function () {}); } catch (e) {} }
    } else z.hidden = true;
  }
  $('linterna').onclick = function () {
    var t = pista(); if (!t) return; linternaOn = !linternaOn;
    try { t.applyConstraints({ advanced: [{ torch: linternaOn }] }).catch(function () { linternaOn = false; herramientas(); }); } catch (e) { linternaOn = false; }
    $('linterna').classList.toggle('on', linternaOn);
  };
  $('lente').onclick = function () { if (grabando || traseras.length < 2) return; lenteI = (lenteI + 1) % traseras.length; zoomVal = null; abrirCamara(); };

  function abrirCamara() {
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    stream = null;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || tipoCam() === null) return sinCamara();
    var vc = { width: { ideal: IOS ? 1920 : 1280 }, height: { ideal: IOS ? 1080 : 720 }, frameRate: { ideal: IOS ? 60 : 30 } };
    if (facing === 'environment' && lenteI >= 0 && traseras[lenteI] && traseras[lenteI].deviceId) vc.deviceId = { exact: traseras[lenteI].deviceId };
    else vc.facingMode = facing;
    navigator.mediaDevices.getUserMedia({ audio: false, video: vc })
      .then(function (s) {
        stream = s; $('cam').srcObject = s; $('cam').play().catch(function () {}); $('sincam').hidden = true;
        // Lente actual en la lista (los nombres de los lentes solo se ven después de dar permiso)
        listarTraseras().then(function () {
          if (lenteI < 0) { var id = (s.getVideoTracks()[0].getSettings() || {}).deviceId; traseras.forEach(function (d, k) { if (d.deviceId === id) lenteI = k; }); }
          herramientas();
        });
        setTimeout(herramientas, 600);
      })
      .catch(function () {
        if (vc.deviceId) { lenteI = -1; return abrirCamara(); }
        sinCamara('No se pudo abrir la cámara aquí. Toque para abrir la cámara del celular.');
      });
  }
  $('voltear').onclick = function () { if (grabando) return; facing = facing === 'environment' ? 'user' : 'environment'; lenteI = -1; zoomVal = null; linternaOn = false; abrirCamara(); };

  var tCuenta = null, tReloj = null;
  $('rec').onclick = function () {
    despertar();
    if (grabando) return parar();
    if (tCuenta) { clearInterval(tCuenta); tCuenta = null; $('cuenta').hidden = true; return; }
    // Primero el registro/código (antes ni siquiera abría la cámara y el botón no hacía nada)
    if (bloqueado()) return puedeGrabar(function () { if (stream) $('rec').click(); else abrirCamara(); });
    if (!stream) return abrirCamara();
    var n = CUENTA; $('cuenta').textContent = n; $('cuenta').hidden = false; $('cam-ayuda').textContent = 'Prepárese…';
    tCuenta = setInterval(function () { n--; if (n > 0) $('cuenta').textContent = n; else { clearInterval(tCuenta); tCuenta = null; $('cuenta').hidden = true; empezar(); } }, 1000);
  };
  function empezar() {
    var tipo = tipoCam(); trozos = [];
    try { grabadora = tipo ? new MediaRecorder(stream, { mimeType: tipo, videoBitsPerSecond: IOS ? 12000000 : 8000000 }) : new MediaRecorder(stream); }
    catch (e) { return sinCamara('Este celular no deja grabar aquí. Toque para abrir la cámara del celular.'); }
    grabadora.ondataavailable = function (e) { if (e.data && e.data.size) trozos.push(e.data); };
    grabadora.onstop = function () {
      crudo = new Blob(trozos, { type: (grabadora.mimeType || tipo || 'video/webm').split(';')[0] });
      if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); stream = null;
      mostrarListo();
    };
    var t0 = Date.now(); grabando = true; $('rec').classList.add('on'); $('rec').setAttribute('aria-label', 'Detener'); $('tiempo').hidden = false; $('cam-ayuda').textContent = 'Grabando… toque para terminar';
    try { navigator.wakeLock && navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {}); } catch (e) {}
    grabadora.start(250);
    tReloj = setInterval(function () {
      var s = (Date.now() - t0) / 1000; durCrudo = s;
      $('tiempo').textContent = '0:' + String(Math.floor(s)).padStart(2, '0') + ' / 0:' + SEG_MAX;
      if (s >= SEG_MAX) parar();
    }, 200);
  }
  function parar() {
    if (!grabando) return; grabando = false; clearInterval(tReloj);
    $('rec').classList.remove('on'); $('rec').setAttribute('aria-label', 'Grabar'); $('tiempo').hidden = true; $('cam-ayuda').textContent = 'Ponga el celular en la máquina y toque el botón. Tiene 3 segundos.';
    try { wake && wake.release(); } catch (e) {}
    try { grabadora.stop(); } catch (e) {}
  }
  // Respaldo: cámara del celular o video de la galería
  $('abrir-nativa').onclick = function () { despertar(); puedeGrabar(function () { $('in-cam').click(); }); };
  $('elegir-video').onclick = function () { despertar(); puedeGrabar(function () { $('in-gal').click(); }); };
  $('in-cam').onchange = $('in-gal').onchange = function () { var f = this.files[0]; this.value = ''; if (f) { crudo = f; durCrudo = 0; mostrarListo(); } };

  // ===== 2. Una sola pantalla =====
  function mostrarListo() {
    var v = $('crudo'); v.src = URL.createObjectURL(crudo); v.play().catch(function () {});
    ver('listo'); etiqueta();
  }
  $('repetir').onclick = function () { $('crudo').pause(); ver('cam'); abrirCamara(); };
  $('producir').onclick = function () { despertar(); $('crudo').pause(); producir(); };

  // ===== 3. Producir (en el celular: velocidad según la canción, logo y música) =====
  function tipoSalida() {
    var l = ['video/mp4;codecs=avc1.42E01F,mp4a.40.2', 'video/mp4;codecs=avc1,mp4a.40.2', 'video/mp4', 'video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm'];
    if (!window.MediaRecorder) return null;
    for (var i = 0; i < l.length; i++) if (MediaRecorder.isTypeSupported(l[i])) return l[i];
    return null;
  }
  var editado = null, extEditado = 'mp4';
  // MP4 fragmentado -> MP4 normal con duración (giro360-mp4.js); WebM -> se le escribe la duración (fix-webm-duration)
  function arreglarArchivo(b, ms) {
    return new Promise(function (ok) {
      var listo = false, fin = function (x) { if (!listo) { listo = true; ok(x && x.size ? x : b); } };
      setTimeout(function () { fin(b); }, 8000);
      try {
        if (/mp4/.test(b.type) && window.giro360Mp4 && b.arrayBuffer) {
          b.arrayBuffer().then(function (ab) { var o = window.giro360Mp4.arreglar(ab); fin(o ? new Blob([o], { type: 'video/mp4' }) : b); }).catch(function () { fin(b); });
        } else if (/webm/.test(b.type) && window.ysFixWebmDuration) {
          window.ysFixWebmDuration(b, Math.round(ms), { logger: false }).then(fin, function () { fin(b); });
        } else fin(b);
      } catch (e) { fin(b); }
    });
  }
  function duracionDe(v) {
    // Los videos grabados en el navegador a veces no traen la duración: se busca al final
    return new Promise(function (ok) {
      if (isFinite(v.duration) && v.duration > 0) return ok(v.duration);
      // iPhone: saltar al final y volver deja el video en negro en Safari: se usa lo que duró la grabación
      if (IOS && durCrudo > 0) return ok(durCrudo);
      var listo = false;
      v.ondurationchange = function () { if (!listo && isFinite(v.duration) && v.duration > 0) { listo = true; v.ondurationchange = null; v.currentTime = 0; setTimeout(function () { ok(v.duration); }, 120); } };
      v.currentTime = 1e6;
      setTimeout(function () { if (!listo) { listo = true; v.currentTime = 0; ok(durCrudo || 10); } }, 2500);
    });
  }
  function producir() {
    var mime = tipoSalida(), cv = $('cv');
    if (!mime || !cv.captureStream) { ver('final'); aviso('Este navegador no puede editar video. Abra el link en Chrome (Android) o Safari actualizado (iPhone).'); return; }
    ver('proceso'); $('prog').style.width = '0';
    var v = document.createElement('video'); v.muted = true; v.playsInline = true; v.setAttribute('playsinline', ''); v.setAttribute('muted', ''); v.preload = 'auto';
    // 2026-12-11: en iPhone (Safari) un video que no está en la página se dibuja NEGRO (salía solo el logo).
    // Se pone dentro de la página, diminuto y casi transparente, y se quita al terminar.
    // Segunda vez (iPhone seguía negro): el video se ve de verdad encima del lienzo, en el cuadro de "Produciendo".
    var stg = cv.parentNode; stg.style.position = 'relative';
    v.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#000;pointer-events:none;z-index:1';
    stg.appendChild(v);
    var quitarV = function () { try { v.pause(); v.remove(); } catch (e) {} };
    v.src = URL.createObjectURL(crudo);
    v.onerror = function () { quitarV(); ver('listo'); };
    v.onloadedmetadata = function () {
      v.onloadedmetadata = null;
      Promise.all([duracionDe(v), Promise.race([Promise.all([pendiente || Promise.resolve(), logoPend || Promise.resolve()]), new Promise(function (ok) { setTimeout(ok, 8000); })])]).then(function (r) {
        var dur = r[0];
        var W = v.videoWidth || 720, H = v.videoHeight || 1280, k = Math.min(1, (IOS ? 1920 : 1280) / Math.max(W, H));
        W = Math.max(16, Math.round(W * k / 16) * 16); H = Math.max(16, Math.round(H * k / 16) * 16); cv.width = W; cv.height = H;
        var ctx = cv.getContext('2d'), out = cv.captureStream(30);
        var plan = (conEdicion && ritmo && musicaBuf) ? planRitmo(dur) : null;
        var durFinal = plan ? plan.T : (conEdicion ? dur * factorClasico() : dur);
        var fuente = null, gan = null, a = audioCtx();
        if (musicaBuf && a) {
          var dest = a.createMediaStreamDestination(); gan = a.createGain(); gan.connect(dest);
          fuente = a.createBufferSource(); fuente.buffer = musicaBuf; fuente.connect(gan);
          dest.stream.getAudioTracks().forEach(function (t) { out.addTrack(t); });
        }
        var partes = [], rec;
        try { rec = new MediaRecorder(out, { mimeType: mime, videoBitsPerSecond: 10000000 }); } catch (e) { ver('listo'); return; }
        extEditado = mime.indexOf('mp4') > -1 ? 'mp4' : 'webm';
        rec.ondataavailable = function (e) { if (e.data && e.data.size) partes.push(e.data); };
        // 2026-12-04: el archivo del navegador no trae la duración (la galería y WhatsApp lo ven de 1 s): se arregla aquí mismo
        var tRec = 0;
        rec.onstop = function () {
          try { fuente && fuente.stop(); } catch (e) {}
          quitarV();
          var crudoEd = new Blob(partes, { type: mime.split(';')[0] }), ms = tRec ? performance.now() - tRec : durFinal * 1000;
          arreglarArchivo(crudoEd, ms).then(function (b) { editado = b; mostrarFinal(); });
        };
        var fin = false, rateAnt = 0, tIni = 0, logo = logoImg, tUlt = -1, tQuieto = performance.now(), negros = 0, revisados = 0, mini = document.createElement('canvas'); mini.width = 8; mini.height = 8; var mctx = mini.getContext('2d');
        function dibujar() {
          ctx.drawImage(v, 0, 0, W, H);
          if (logo) {
            var lw = W * (W > H ? 0.22 : 0.42), lh = lw * logo.naturalHeight / logo.naturalWidth;
            if (lh > H * 0.24) { lh = H * 0.24; lw = lh * logo.naturalWidth / logo.naturalHeight; }
            ctx.drawImage(logo, (W - lw) / 2, H * 0.95 - lh, lw, lh);
          }
        }
        function cuadro() {
          if (fin) return;
          var x = dur ? v.currentTime / dur : 0, r;
          if (plan) {
            var tau = (performance.now() - tIni) / 1000, i = Math.min(plan.r.length - 1, Math.floor(tau / PASO));
            var esperado = Math.min(dur, plan.cum[i] * plan.esc), corr = Math.max(0.7, Math.min(1.3, 1 + (esperado - v.currentTime) * 1.2));
            r = plan.r[i] * plan.esc * corr;
          } else r = conEdicion ? velClasico(x) : 1;
          r = Math.max(0.25, Math.min(TOPE, r));
          if (Math.abs(r - rateAnt) > 0.02) { try { v.playbackRate = r; rateAnt = r; } catch (e) {} }
          dibujar(); $('prog').style.width = Math.min(100, x * 100).toFixed(1) + '%';
          // 2026-12-11: si el celular (iPhone) entrega el video NEGRO, se para y se le da el video original
          if (revisados < 40 && v.currentTime > 0.3) {
            revisados++;
            try {
              mctx.drawImage(v, 0, 0, 8, 8); var px = mctx.getImageData(0, 0, 8, 8).data, luz = 0;
              for (var q = 0; q < px.length; q += 4) luz += px[q] + px[q + 1] + px[q + 2];
              if (luz < 8 * 8 * 3 * 6) negros++; else negros = 0;
            } catch (e) {}
            if (negros >= 25) { fin = true; try { rec.onstop = null; rec.stop(); } catch (e) {} try { fuente && fuente.stop(); } catch (e) {} quitarV(); editado = crudo; extEditado = /webm/.test(crudo.type || '') ? 'webm' : (/quicktime|mov/.test(crudo.type || '') ? 'mov' : 'mp4'); mostrarFinal(); var m = $('dl-msg'); m.className = 'msg'; m.textContent = 'Este celular no dejó editar el video: aquí tiene su video original.'; m.hidden = false; return; }
          }
          // 2026-12-11: seguro por si el video se queda quieto al final (algunos WebM de Android no avisan que terminaron)
          var ahora = performance.now();
          if (v.currentTime !== tUlt) { tUlt = v.currentTime; tQuieto = ahora; }
          else if (ahora - tQuieto > (x > 0.85 ? 1500 : 5000)) { v.onended(); return; }
          requestAnimationFrame(cuadro);
        }
        v.onended = function () { if (fin) return; fin = true; dibujar(); $('prog').style.width = '100%'; setTimeout(function () { try { rec.stop(); } catch (e) {} }, 250); };
        v.currentTime = 0; dibujar(); rec.start(250); tRec = performance.now();
        v.playbackRate = Math.max(0.25, Math.min(TOPE, plan ? plan.r[0] * plan.esc : (conEdicion ? velClasico(0) : 1)));
        v.play().then(function () {
          tIni = performance.now();
          if (fuente) {
            var t0 = a.currentTime;
            gan.gain.setValueAtTime(1, t0); gan.gain.setValueAtTime(1, t0 + Math.max(0, durFinal - 1.2)); gan.gain.linearRampToValueAtTime(0, t0 + durFinal);
            fuente.start(t0, 0);
          }
          requestAnimationFrame(cuadro);
        }).catch(function () { fin = true; try { rec.stop(); } catch (e) {} ver('listo'); });
      });
    };
  }

  // ===== Cobro: sin registro de clientes (2026-12-11, Jhoset lo pidió quitar) =====
  function lsLeer(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function lsPoner(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function videosHechos() { return parseInt(lsLeer('giro360-videos') || '0', 10) || 0; }
  function conPase() { return lsLeer('giro360-pase') === '1'; }
  // Videos 1 y 2 gratis · del 3 en adelante pide el código del operador (uno por video)
  // En un evento (QR del evento) el alquiler ya está pago: no se pide nada
  function bloqueado() { return videosHechos() >= 2 && !conPase() && !EV; }
  var luegoRegistro = null;
  function pedirCodigo(seguir) {
    luegoRegistro = seguir;
    $('cod-n').textContent = videosHechos() + 1; $('cod-msg').hidden = true; $('cod-ok').disabled = false; $('cod-in').value = '';
    $('codigo').hidden = false; setTimeout(function () { $('cod-in').focus(); }, 50);
  }
  $('cod-form').onsubmit = function (e) {
    e.preventDefault();
    var c = $('cod-in').value.trim(), m = $('cod-msg');
    function error(t) { m.className = 'msg err'; m.textContent = t; m.hidden = false; $('cod-in').focus(); }
    if (!c) return error('Escriba el código.');
    $('cod-ok').disabled = true;
    var fd = new FormData(); fd.append('codigo', c);
    fetch('/360/codigo', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
        if (r.ok) { lsPoner('giro360-pase', '1'); $('codigo').hidden = true; var s = luegoRegistro; luegoRegistro = null; if (s) s(); return; }
        error(r.status === 429 ? 'Muchos intentos. Espere un minuto.' : (j.message || 'Código incorrecto.'));
      }); })
      .catch(function () { error('No hay señal. Revise el internet e intente otra vez.'); })
      .then(function () { $('cod-ok').disabled = false; });
  };
  function puedeGrabar(seguir) {
    if (!bloqueado()) return seguir();
    pedirCodigo(seguir);
  }

  // ===== 4. Descargar =====
  var esIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  function mostrarFinal() { lsPoner('giro360-videos', String(videosHechos() + 1)); lsPoner('giro360-pase', '0'); var f = $('vid-final'); f.src = URL.createObjectURL(editado); f.play().catch(function () {}); $('dl-msg').hidden = true; ver('final'); }
  $('descargar').onclick = function () {
    if (!editado) return;
    var d = new Date(), nombre = 'giro360-' + d.getFullYear() + String(d.getMonth() + 1).padStart(2, '0') + String(d.getDate()).padStart(2, '0') + '-' + String(d.getHours()).padStart(2, '0') + String(d.getMinutes()).padStart(2, '0') + String(d.getSeconds()).padStart(2, '0') + '.' + extEditado;
    var m = $('dl-msg');
    function directo() { var a = document.createElement('a'); a.href = URL.createObjectURL(editado); a.download = nombre; document.body.appendChild(a); a.click(); a.remove(); m.className = 'msg ok'; m.textContent = 'Descargando… queda en la galería o en Descargas.'; m.hidden = false; }
    var f = null; try { f = new File([editado], nombre, { type: editado.type || 'video/mp4' }); } catch (e) {}
    if (esIOS && f && navigator.canShare && navigator.canShare({ files: [f] })) navigator.share({ files: [f] }).then(function () { m.className = 'msg ok'; m.textContent = 'Listo.'; m.hidden = false; }).catch(function (e) { if (!e || e.name !== 'AbortError') directo(); });
    else directo();
  };
  $('otro').onclick = function () { puedeGrabar(function () { $('vid-final').pause(); editado = null; crudo = null; ver('cam'); abrirCamara(); }); };

  // Si este celular ya gastó los gratis, no abre nada hasta poner el código
  puedeGrabar(abrirCamara);
})();
</script>
@endverbatim
</body>
</html>

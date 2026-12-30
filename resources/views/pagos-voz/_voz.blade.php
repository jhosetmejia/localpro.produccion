{{-- "Pago recibido" en voz alta. El navegador solo deja sonar después de un toque: el botón (o el primer toque en la página) lo enciende. --}}
@include('pedidos._sonido')
<style>
.pv-btn{position:fixed;left:14px;bottom:calc(14px + env(safe-area-inset-bottom));z-index:60;border:0;border-radius:999px;background:#0b0d0c;color:#a6f34a;font:800 .82rem 'Plus Jakarta Sans',system-ui,sans-serif;padding:.6rem .95rem;box-shadow:0 8px 22px -8px rgba(0,0,0,.6);cursor:pointer}
.sb-nav-fixed .pv-btn{bottom:calc(72px + env(safe-area-inset-bottom))}
@media (min-width:992px){.sb-nav-fixed .pv-btn{left:260px}}
@media (max-width:900px){.app~.pv-btn{bottom:calc(88px + env(safe-area-inset-bottom))}}
.pv-btn.on{padding:.6rem .75rem;opacity:.85}
.pv-btn.mal{background:#ffcc33;color:#0b0d0c;opacity:1}
.pv-aviso{position:fixed;left:50%;top:calc(76px + env(safe-area-inset-top));transform:translate(-50%,-20px);z-index:3000;width:min(420px,calc(100vw - 28px));background:linear-gradient(135deg,#a6f34a,#2fd15a 45%,#16b34a);color:#0b0d0c;border-radius:22px;padding:1rem 1.2rem;font-family:'Plus Jakarta Sans',system-ui,sans-serif;box-shadow:0 18px 44px -14px rgba(0,0,0,.55);opacity:0;pointer-events:none;transition:.25s}
.pv-aviso.on{opacity:1;transform:translate(-50%,0)}
.pv-aviso small{display:block;font-weight:800}.pv-aviso b{display:block;font-size:2rem;line-height:1.15;font-weight:800}.pv-aviso span{font-weight:700;overflow-wrap:anywhere}
</style>
<button type="button" class="pv-btn" id="pvBtn">🔔 Activar voz de pagos</button>
<div class="pv-aviso" id="pvAviso" role="status" aria-live="polite"><small>✅ Pago recibido</small><b id="pvValor"></b><span id="pvDe"></span></div>
<script>
(function () {
    var URL_E = {{ Js::from(route('pagos-voz.estado', [], false)) }}, K = {{ Js::from('lpPagoVoz' . \App\Support\TiendaActual::id()) }};
    var btn = document.getElementById('pvBtn'), av = document.getElementById('pvAviso');
    var synth = window.speechSynthesis || null, desde = -1, listo = false, cola = [], sonando = false, bloqueo = null, fallos = 0, actual = null;

    function dichoYa(id) { try { if (+(localStorage.getItem(K) || 0) >= id) return true; localStorage.setItem(K, id); } catch (e) {} return false; } // dos pestañas abiertas: lo dice una sola
    function voz() {
        var l = synth ? synth.getVoices().filter(function (v) { return /^es/i.test(v.lang); }) : [];
        var orden = ['co', 'mx', 'us', '419'];
        for (var i = 0; i < orden.length; i++) { var v = l.find(function (x) { return x.lang.toLowerCase().replace('_', '-') === 'es-' + orden[i]; }); if (v) return v; }
        return l[0] || null;
    }
    function decir(t, fin) {
        var acabo = false, ya = function () { if (acabo) return; acabo = true; fin(); };
        if (!synth || !window.SpeechSynthesisUtterance) return setTimeout(ya, 1500);
        var u = actual = new SpeechSynthesisUtterance(t), v = voz();
        if (v) u.voice = v;
        u.lang = v ? v.lang : 'es-MX'; u.rate = .95; u.volume = 1; u.onend = u.onerror = ya;
        setTimeout(ya, 9000); // algunos celulares no avisan que terminó
        try { synth.resume(); synth.speak(u); } catch (e) { ya(); }
    }
    function siguiente() {
        if (sonando || !cola.length) return;
        sonando = true;
        var p = cola.shift();
        document.getElementById('pvValor').textContent = p.valor;
        document.getElementById('pvDe').textContent = [p.pagador, p.banco].filter(Boolean).join(' · ');
        av.classList.add('on');
        var fin = function () { setTimeout(function () { av.classList.remove('on'); sonando = false; setTimeout(siguiente, 300); }, 3500); };
        if (!listo) return fin();
        Pd.sonar(1);
        setTimeout(function () { decir(p.frase, fin); }, 550);
    }
    function pantalla() { // que el celular no se apague mientras cobra
        if (listo && navigator.wakeLock && document.visibilityState === 'visible' && !bloqueo) navigator.wakeLock.request('screen').then(function (b) { bloqueo = b; b.addEventListener('release', function () { bloqueo = null; }); }).catch(function () {});
    }
    function pintar(mal) {
        btn.className = 'pv-btn' + (mal ? ' mal' : (listo ? ' on' : ''));
        btn.textContent = mal ? '⚠️ Pagos en voz sin conexión' : (listo ? '🔊 Voz activa' : '🔔 Activar voz de pagos');
        btn.title = mal || '';
    }
    function encender() {
        if (listo) return;
        listo = true;
        if (synth && window.SpeechSynthesisUtterance) try { var u = new SpeechSynthesisUtterance(' '); u.volume = 0; synth.speak(u); } catch (e) {}
        pintar(); pantalla();
    }
    document.addEventListener('click', encender);
    document.addEventListener('visibilitychange', function () { pantalla(); if (document.visibilityState === 'visible') preguntar(); });
    btn.addEventListener('click', function () { encender(); cola.push({ valor: 'Prueba', frase: 'La voz de pagos está activa', banco: 'Así va a sonar en este equipo' }); siguiente(); });
    window.LPPagoVoz = { probar: function () { encender(); cola.push({ valor: '$ 50.000', frase: 'Pago recibido: 50000 pesos, de Ana Pérez', pagador: 'Ana Pérez', banco: 'Ejemplo' }); siguiente(); } };

    var pidiendo = false;
    function preguntar() {
        if (pidiendo) return; pidiendo = true;
        fetch(URL_E + '?desde=' + desde, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw r.status; return r.json(); }).then(function (d) {
            pidiendo = false; fallos = 0;
            if (!d.activo) { btn.style.display = 'none'; return; }
            btn.style.display = '';
            (d.pagos || []).forEach(function (p) { if (!dichoYa(p.id)) cola.push(p); });
            desde = Math.max(desde, d.ultimo);
            pintar(d.error); siguiente();
        }).catch(function () { pidiendo = false; if (++fallos >= 3) pintar('No hay conexión con LocalPro'); });
    }
    preguntar(); setInterval(preguntar, 5000);
})();
</script>

{{-- 2026-12-30 (Jhoset): botón Compartir fijo en la barra de arriba de todo el panel. Abre el menú de compartir del celular
     (WhatsApp, etc.) con el enlace de la página; si el navegador no lo tiene, copia el enlace.
     El enlace no da acceso: quien lo abre entra con su propia cuenta (compartido=1 lo lleva a esa página al iniciar sesión).
     Va sin los filtros de la dirección, que pueden traer datos de clientes. --}}
<li class="nav-item">
    <button type="button" class="lp-compartir" id="lpCompartir" aria-label="Compartir esta página" title="Compartir esta página">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="2.6"/><circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="19" r="2.6"/><path d="M8.3 10.8l7.4-4.4M8.3 13.2l7.4 4.4"/></svg>
    </button>
</li>
<style>
.lp-compartir{width:38px;height:38px;border:0;border-radius:50%;background:#dcfce7;color:#11702f;display:grid;place-items:center;padding:0;cursor:pointer;flex:none}
.lp-compartir svg{width:19px;height:19px}
.lp-compartir:active{transform:scale(.92)}
@media (max-width:420px){.lp-top .navbar-brand{width:auto;margin-right:0}.lp-compartir{width:36px;height:36px}}
@media (max-width:374px){.lp-top .navbar-brand{font-size:0;gap:0}}
@media (max-width:575px){.lp-top:has(.lp-vista) .navbar-brand{font-size:0;gap:0;width:auto;margin-right:.4rem}}
</style>
<script>
(function () {
    var b = document.getElementById('lpCompartir');
    if (!b) return;
    function aviso(t, tipo) { if (window.LP && LP.toast) LP.toast(t, tipo); }
    function copiarViejo(t) {
        var c = document.createElement('textarea'), ok = false;
        c.value = t; c.setAttribute('readonly', ''); c.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
        document.body.appendChild(c); c.select(); c.setSelectionRange(0, t.length);
        try { ok = document.execCommand('copy'); } catch (e) {}
        c.remove();
        return ok;
    }
    function copiar(t) {
        var fin = function (ok) { aviso(ok ? 'Enlace copiado ✓ Péguelo donde quiera compartirlo' : 'No se pudo copiar el enlace', ok ? 'ok' : 'error'); };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t).then(function () { fin(true); }, function () { fin(copiarViejo(t)); });
        else fin(copiarViejo(t));
    }
    b.addEventListener('click', function () {
        var titulo = document.title.replace(/\s*·\s*LocalPro\s*$/, '') + ' · LocalPro';
        var url = location.origin + location.pathname + '?compartido=1';
        if (!navigator.share) return copiar(url);
        navigator.share({ title: titulo, text: titulo, url: url }).catch(function (e) {
            if (!e || e.name !== 'AbortError') copiar(url); // AbortError: la persona cerró el menú
        });
    });
})();
</script>

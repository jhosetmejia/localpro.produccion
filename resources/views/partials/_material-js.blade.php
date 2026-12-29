<script>
(function () {
    var toast = document.getElementById('feToast'), tt;
    function aviso(t) { toast.textContent = t; toast.classList.add('on'); clearTimeout(tt); tt = setTimeout(function () { toast.classList.remove('on'); }, 2600); }
    function copiar(t, ok) {
        function viejo() { var a = document.createElement('textarea'); a.value = t; a.style.position = 'fixed'; a.style.opacity = 0; document.body.appendChild(a); a.select(); var si = false; try { si = document.execCommand('copy'); } catch (e) {} a.remove(); if (ok) aviso(si ? ok : 'No se pudo copiar en este navegador'); }
        if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { if (ok) aviso(ok); }, viejo); else viejo();
    }
    function bajar(d) { var a = document.createElement('a'); a.href = d.url; a.download = d.nombre; document.body.appendChild(a); a.click(); a.remove(); aviso('Descargado. El texto quedó copiado: péguelo al publicar.'); }
    var listos = {}; // archivo ya bajado: en iPhone compartir solo funciona justo después del toque
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-compartir],[data-copiar]'); if (!b) return;
        var d = b.closest('[data-url]').dataset;
        if (b.hasAttribute('data-copiar')) { copiar(d.texto, 'Texto copiado'); return; }
        copiar(d.texto);
        if (!navigator.canShare) { bajar(d); return; }
        function enviar(f) {
            if (!navigator.canShare({ files: [f] })) { bajar(d); return; }
            navigator.share({ files: [f], text: d.texto }).then(function () { aviso('¡Listo! El texto también quedó copiado.'); }, function (err) {
                if (err && err.name === 'NotAllowedError') { b.textContent = 'Toque otra vez para compartir'; }
            });
        }
        if (listos[d.url]) { b.textContent = 'Compartir'; enviar(listos[d.url]); return; }
        b.disabled = true; b.textContent = 'Preparando…';
        fetch(d.url).then(function (r) { if (!r.ok) throw 0; return r.blob(); }).then(function (bl) {
            var f = listos[d.url] = new File([bl], d.nombre, { type: d.mime });
            b.disabled = false; b.textContent = 'Compartir'; enviar(f);
        }).catch(function () { b.disabled = false; b.textContent = 'Compartir'; bajar(d); });
    });
})();
</script>

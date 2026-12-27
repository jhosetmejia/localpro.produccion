{{-- La carta que el negocio ya tiene hecha (PDF o fotos): el QR de las mesas la abre tal cual --}}
<div class="lp-box mb-3" id="carta-pdf">
    <h3><span><i class="fa-solid fa-file-pdf me-1"></i>¿Ya tiene su carta hecha? Súbala en PDF</span></h3>
    <p class="text-muted fw-semibold mb-3">Suba su carta en PDF o en fotos y el QR de las mesas la abre tal cual. Si después la cambia, sube la nueva y el QR sigue siendo el mismo.</p>

    @if ($cartaPdf)
    <div class="d-flex gap-3 flex-wrap mb-3">
        @if (count($cartaPdf->paginas))
        <img src="{{ $cartaPdf->paginas[0]['url'] }}" alt="Primera página de su carta" style="width:150px;max-height:220px;object-fit:cover;object-position:top;border:1.5px solid #e3ebe6;border-radius:14px;background:#fff">
        @endif
        <div class="d-flex flex-column gap-2" style="flex:1 1 240px">
            <div class="fw-bold fs-5">Su carta{{ count($cartaPdf->paginas) > 1 ? ' · ' . count($cartaPdf->paginas) . ' páginas' : '' }}</div>
            <small class="text-muted fw-semibold">Subida {{ $cartaPdf->fecha->diffForHumans() }}.</small>
            <form method="post" action="{{ route('carta.pdf.qr') }}" class="form-check form-switch m-0">
                @csrf
                <input type="hidden" name="en_qr" value="{{ $cartaPdf->en_qr ? 0 : 1 }}">
                <input class="form-check-input" type="checkbox" role="switch" id="mcPdfQr" @checked($cartaPdf->en_qr) onchange="this.form.submit()">
                <label class="form-check-label fw-bold" for="mcPdfQr">El QR de las mesas abre esta carta</label>
                <div class="small text-muted">Con esta carta sus clientes solo miran: no pueden pedir desde el QR.</div>
            </form>
            <div class="d-flex gap-2 flex-wrap">
                @if ($listo && $cartaPdf->en_qr)
                <a class="btn btn-dark fw-bold" target="_blank" rel="noopener" href="{{ $tienda->url_carta_navegador }}"><i class="fa-solid fa-eye me-1"></i>Ver como cliente</a>
                <a class="btn btn-warning fw-bold" target="_blank" rel="noopener" href="{{ route('carta.qr') }}"><i class="fa-solid fa-qrcode me-1"></i>Imprimir QR</a>
                @endif
                <form method="post" action="{{ route('carta.pdf.borrar') }}" data-confirm="¿Borrar la carta que subió? El QR volverá a su carta de LocalPro." data-confirm-ok="Sí, borrar" data-peligro>
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger fw-bold"><i class="fa-regular fa-trash-can me-1"></i>Borrar</button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <input type="file" id="mcPdfArchivo" class="d-none" accept="application/pdf,.pdf,image/jpeg,image/png,image/webp" multiple data-sin-optimizar>
    <button type="button" class="btn btn-success btn-lg fw-bold" id="mcPdfBoton"><i class="fa-solid fa-cloud-arrow-up me-1"></i>{{ $cartaPdf ? 'Cambiar mi carta' : 'Subir PDF' }}</button>
    <div class="small text-muted mt-2">Un PDF de hasta 20 MB y {{ \App\Support\CartaPdf::MAX_PAGINAS }} páginas, o las fotos de su carta en orden.</div>
    <div class="fw-bold mt-2" id="mcPdfEstado" role="status" aria-live="polite"></div>
</div>

@push('js')
<script>
(function () {
    var MAX = {{ \App\Support\CartaPdf::MAX_PAGINAS }}, MB = 1048576;
    var BASE = {{ Illuminate\Support\Js::from(asset('js/pdfjs')) }}, URL_SUBIR = {{ Illuminate\Support\Js::from(route('carta.pdf.guardar')) }}, TOKEN = {{ Illuminate\Support\Js::from(csrf_token()) }};
    var archivo = document.getElementById('mcPdfArchivo'), boton = document.getElementById('mcPdfBoton'), estado = document.getElementById('mcPdfEstado');
    var ocupado = false;
    function decir(t, malo) { estado.textContent = t; estado.style.color = malo ? '#c0392b' : '#16803a'; }
    function falla(t) { var e = new Error(t); e.claro = true; return e; }
    function cargarLector() {
        if (window.pdfjsLib) return Promise.resolve();
        return new Promise(function (ok, mal) {
            var s = document.createElement('script');
            s.src = BASE + '/pdf.min.js'; s.onload = ok; s.onerror = function () { mal(new Error('lector')); };
            document.head.appendChild(s);
        }).then(function () { window.pdfjsLib.GlobalWorkerOptions.workerSrc = BASE + '/pdf.worker.min.js'; });
    }
    // Canvas a JPG liviano (los celulares la abren rápido con datos móviles)
    function aJpg(c) {
        return new Promise(function (ok, mal) {
            var q = [0.86, 0.72, 0.55], i = 0;
            (function probar() {
                c.toBlob(function (b) {
                    if (!b) return mal(new Error('imagen'));
                    if (b.size > 1.2 * MB && ++i < q.length) return probar();
                    c.width = c.height = 1; // el iPhone necesita soltar la memoria de cada página
                    ok(b);
                }, 'image/jpeg', q[i]);
            })();
        });
    }
    function lienzo(w, h, dibujar) {
        var s = Math.min(1600 / w, Math.sqrt(8e6 / (w * h)));
        var c = document.createElement('canvas'); c.width = Math.max(1, Math.round(w * s)); c.height = Math.max(1, Math.round(h * s));
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
        return Promise.resolve(dibujar(x, c, s)).then(function () { return aJpg(c); });
    }
    function paginasPdf(f) {
        var doc;
        return cargarLector().then(function () { return f.arrayBuffer ? f.arrayBuffer() : new Response(f).arrayBuffer(); }).then(function (datos) {
            // isEvalSupported apagado: un PDF nunca puede correr código en la página
            return window.pdfjsLib.getDocument({ data: datos, isEvalSupported: false, standardFontDataUrl: BASE + '/fuentes/' }).promise;
        }).then(function (d) {
            doc = d;
            if (doc.numPages > MAX) throw falla('Su PDF tiene ' + doc.numPages + ' páginas y el máximo son ' + MAX + '. Suba uno solo con la carta.');
            var out = [], n = 0;
            function otra() {
                if (++n > doc.numPages) { doc.destroy(); return out; }
                decir('Preparando página ' + n + ' de ' + doc.numPages + '…');
                return doc.getPage(n).then(function (p) {
                    var v = p.getViewport({ scale: 1 });
                    return lienzo(v.width, v.height, function (x, c, s) { return p.render({ canvasContext: x, viewport: p.getViewport({ scale: s }) }).promise; });
                }).then(function (b) { out.push(b); return otra(); });
            }
            return otra();
        });
    }
    function foto(f) {
        return new Promise(function (ok, mal) {
            var u = URL.createObjectURL(f), im = new Image();
            im.onload = function () { lienzo(im.naturalWidth, im.naturalHeight, function (x, c) { x.drawImage(im, 0, 0, c.width, c.height); }).then(ok, mal).then(function () { URL.revokeObjectURL(u); }); };
            im.onerror = function () { URL.revokeObjectURL(u); mal(falla('No se pudo leer la foto "' + f.name + '". Pruebe con otra en JPG o PNG.')); };
            im.src = u;
        });
    }
    function subir(paginas, pdf) {
        var fd = new FormData();
        fd.append('_token', TOKEN);
        paginas.forEach(function (b, i) { fd.append('paginas[]', b, 'pagina-' + (i + 1) + '.jpg'); });
        if (pdf) fd.append('pdf', pdf, 'carta.pdf');
        return new Promise(function (ok, mal) {
            var r = new XMLHttpRequest();
            r.open('POST', URL_SUBIR); r.setRequestHeader('Accept', 'application/json'); r.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            r.upload.onprogress = function (e) { if (e.lengthComputable) decir(e.loaded < e.total ? 'Subiendo… ' + Math.round(e.loaded * 100 / e.total) + ' %' : 'Guardando…'); };
            r.onload = function () {
                var j = {}; try { j = JSON.parse(r.responseText); } catch (e) {}
                if (r.status >= 200 && r.status < 300 && j.ok) return ok();
                if (r.status === 419 || r.status === 401) return mal(falla('Su sesión se venció. Recargue la página e intente otra vez.'));
                if (r.status === 413) return mal(falla('El archivo pesa mucho. Suba uno más liviano.'));
                var e = j.errors ? j.errors[Object.keys(j.errors)[0]][0] : null;
                mal(falla(e || 'No se pudo guardar la carta. Intente otra vez.'));
            };
            r.onerror = function () { mal(falla('Se cortó la conexión. Revise su internet e intente otra vez.')); };
            r.send(fd);
        });
    }
    function esPdf(f) { return f.type === 'application/pdf' || /\.pdf$/i.test(f.name); }
    boton.addEventListener('click', function () { if (!ocupado) archivo.click(); });
    archivo.addEventListener('change', function () {
        var fs = Array.prototype.slice.call(archivo.files); archivo.value = '';
        if (!fs.length || ocupado) return;
        var pdf = fs.filter(esPdf)[0];
        if (pdf && fs.length > 1) return decir('Suba un solo PDF, o solo fotos.', true);
        if (pdf && pdf.size > 20 * MB) return decir('El PDF pesa más de 20 MB. Suba uno más liviano.', true);
        if (!pdf && fs.length > MAX) return decir('Suba máximo ' + MAX + ' fotos.', true);
        ocupado = true; boton.disabled = true; decir('Leyendo su carta…');
        var listo;
        if (pdf) {
            listo = paginasPdf(pdf).then(function (ps) { return subir(ps, pdf.size <= 8 * MB ? pdf : null); }, function (e) {
                if (e && e.claro) throw e;
                if (e && e.name === 'PasswordException') throw falla('Ese PDF tiene clave. Guárdelo sin clave y súbalo otra vez.');
                if (e && e.name === 'InvalidPDFException') throw falla('Ese archivo no es un PDF o está dañado.');
                // Plan B: este celular no pudo convertirlo; se sube el PDF y el cliente lo abre con un botón
                if (pdf.size > 8 * MB) throw falla('Este celular no pudo leer el PDF. Pruebe desde un computador o suba fotos de la carta.');
                return subir([], pdf);
            });
        } else {
            listo = fs.reduce(function (p, f) { return p.then(function (a) { return foto(f).then(function (b) { a.push(b); return a; }); }); }, Promise.resolve([])).then(function (ps) { return subir(ps, null); });
        }
        listo.then(function () { decir('¡Listo! Su carta quedó guardada.'); location.hash = 'carta-pdf'; location.reload(); }, function (e) {
            ocupado = false; boton.disabled = false;
            decir(e && e.claro ? e.message : 'No se pudo leer la carta. Intente otra vez.', true);
        });
    });
})();
</script>
@endpush

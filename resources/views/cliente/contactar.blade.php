@extends('layouts.app')

@section('title', 'Contactar clientes nuevos')

@push('css')
<style>
.cc-top{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.7rem;margin-bottom:1rem}
.cc-top div{background:#fff;border:1.5px solid #e3ebe6;border-radius:18px;padding:.8rem 1rem}
.cc-top div.v{background:#0b0d0c;color:#fff;border-color:#0b0d0c}
.cc-top b{display:block;font-size:1.6rem;font-weight:900;line-height:1}
.cc-top .v b{color:#a6f34a}
.cc-top small{font-weight:700;color:#6b7570}.cc-top .v small{color:#b8c4bc}
.cc-barra{height:10px;border-radius:99px;background:#e3ebe6;overflow:hidden;margin:.4rem 0 1rem}
.cc-barra i{display:block;height:100%;background:linear-gradient(90deg,#a3f04a,#16b84e);transition:width .3s}
.cc-wrap{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:1rem;align-items:start}
@media (max-width:950px){.cc-wrap{grid-template-columns:minmax(0,1fr)}}
.cc-card{background:#fff;border:1.5px solid #e3ebe6;border-radius:22px;padding:1rem 1.1rem}
.cc-card h3{font-size:1.05rem;font-weight:900;margin:0 0 .7rem;display:flex;justify-content:space-between;align-items:center;gap:.5rem}
.cc-item{display:flex;align-items:center;gap:.7rem;padding:.6rem .2rem;border-bottom:1px solid #eef2ef}
.cc-item:last-child{border-bottom:0}
.cc-av{width:40px;height:40px;border-radius:50%;background:#dcfce7;color:#11702f;display:grid;place-items:center;font-weight:900;flex:none}
.cc-item .t{flex:1;min-width:0}
.cc-item .t b{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cc-item .t small{color:#6b7570;font-weight:600}
.cc-wa{background:#25d366;color:#fff;border:0;border-radius:999px;padding:.55rem 1rem;font-weight:800;white-space:nowrap;display:flex;align-items:center;gap:.4rem}
.cc-wa:hover{background:#1ebe5b;color:#fff}
.cc-mini{border:0;background:#f1f5f2;border-radius:999px;width:34px;height:34px;display:grid;place-items:center;color:#55605a}
.cc-item{position:relative}
.cc-item:has(.dropdown-menu.show){z-index:20}
.cc-item.hecho .cc-av,.cc-item.hecho .t{opacity:.55}
.cc-item .dropdown-menu{z-index:1050;background:#fff;border:1.5px solid #e3ebe6;border-radius:16px;box-shadow:0 12px 30px rgba(0,0,0,.14);padding:.35rem;min-width:190px}
.cc-item .dropdown-item{border-radius:10px;font-weight:700;padding:.55rem .8rem}
.cc-item .dropdown{flex:none}
@media (max-width:480px){.cc-wa{padding:.5rem .8rem}.cc-item .t small{font-size:.8rem}}
.cc-item.hecho .cc-wa,.cc-wa:disabled{background:#dcfce7;color:#11702f;cursor:default}
.cc-estado{font-size:.75rem;font-weight:800;border-radius:999px;padding:.15rem .55rem;background:#dcfce7;color:#11702f}
.cc-estado.mal{background:#fde2e8;color:#b0173f}
.cc-item.hecho.malo .cc-wa,.cc-item.malo .cc-wa:disabled{background:#fde2e8;color:#b0173f}
.cc-item.malo .cc-av{background:#fde2e8;color:#b0173f}
.cc-msg{white-space:pre-wrap;background:#e7fbe9;border-radius:14px 14px 14px 4px;padding:.8rem 1rem;font-size:.92rem;line-height:1.45;border:1px solid #c9efcf}
.cc-compartir{display:flex;gap:.7rem;align-items:flex-start;background:#f4fcf6;border:1.5px solid #bfeccb;border-radius:16px;padding:.8rem 1rem}
.cc-compartir.on{background:#dcfce7;border-color:#16b84e}
.cc-compartir input{width:1.5rem;height:1.5rem;flex:none;margin-top:.1rem;cursor:pointer}
.cc-compartir label{cursor:pointer;flex:1}
.cc-compartir small{display:block;color:#56615b;font-weight:600;margin-top:.2rem;line-height:1.35}
.cc-elige{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin-bottom:.6rem}
.cc-op,.cc-nom{border:1.5px solid #d6dde8;background:#fff;border-radius:999px;padding:.35rem .9rem;font-weight:800;font-size:.85rem}
.cc-op.on,.cc-nom.on{background:#0b0d0c;border-color:#0b0d0c;color:#a6f34a}
.cc-vacio{text-align:center;padding:2rem 1rem;color:#6b7570}
.cc-vacio i{font-size:2.2rem;color:#16b84e;margin-bottom:.5rem}
</style>
@endpush

@section('content')
@php $hechos = $lista->whereNotNull('contactado_at')->count(); $total = $lista->count(); @endphp
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><a href="{{ route('vender.index') }}" class="text-decoration-none" style="color:inherit"><i class="fa-solid fa-arrow-left me-1"></i>Vender más</a> · <i class="fa-brands fa-whatsapp me-1"></i>WhatsApp marketing</small><h1>Contactar clientes <span>nuevos</span></h1>
            <span class="text-muted fw-semibold">Cada día le asignamos {{ $cuota }} contactos de su base de datos. Escríbales con un toque y llegue a más clientes. A cada persona se le escribe <b>una sola vez</b>: los que ya se contactaron no se le vuelven a dar a nadie del equipo.</span></div>
        <div class="lp-quick"><a href="{{ route('clientes.contactos') }}" class="btn btn-light btn-lg"><i class="fa-solid fa-mobile-screen me-1"></i>Subir más contactos</a></div>
    </div>
    @include('layouts.partials.lp-flash')
    @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if (!$catalogo)<div class="alert alert-warning fw-bold">Active su tienda en línea en "Mi catálogo en línea" para que el mensaje lleve el enlace de su catálogo.</div>@endif

    @if ($esJefe)
    <form method="post" action="{{ route('clientes.contactar.compartir') }}" class="cc-compartir mb-3 {{ $tienda->compartir_asesores ? 'on' : '' }}">
        @csrf
        <input type="checkbox" name="compartir_asesores" value="1" id="ccCompartir" class="form-check-input" @checked($tienda->compartir_asesores) onchange="this.form.submit()">
        <label for="ccCompartir"><b>👥 Compartir mi base de datos con mis asesores</b>
            <small>{{ $tienda->compartir_asesores ? '✅ Compartida: sus asesores (vendedores) también reciben contactos cada día.' : 'Márquela para que sus asesores (vendedores) también reciban contactos cada día y envíen mensajes.' }}
                Ellos eligen si mandan <b>su mensaje</b> o el mensaje normal del programa. A cada número se le escribe <b>una sola vez</b>: si usted ya le escribió a alguien, a ellos no les sale.</small>
        </label>
    </form>
    @elseif (!$puede)
    <div class="alert alert-warning fw-bold">👥 El dueño del negocio todavía no le comparte la base de datos. Cuando la comparta, aquí le salen sus contactos del día.</div>
    @endif

    <div class="cc-top">
        <div class="v"><b><span id="ccHechos">{{ $hechos }}</span> / {{ $total }}</b><small>sus contactos de hoy</small></div>
        <div><b>{{ number_format($pendientesBase, 0, ',', '.') }}</b><small>contactos por escribir en la base</small></div>
        <div><b>{{ number_format($contactadosTotal, 0, ',', '.') }}</b><small>ya contactados en total</small></div>
    </div>
    <div class="cc-barra"><i id="ccBarra" style="width:{{ $total ? round($hechos / $total * 100) : 0 }}%"></i></div>

    <div class="cc-wrap">
        <div class="cc-card">
            <h3>Sus contactos de hoy
                @if ($total && $hechos >= $total)
                <form method="post" action="{{ route('clientes.contactar.mas') }}">@csrf<button class="btn btn-sm btn-dark rounded-pill fw-bold"><i class="fa-solid fa-plus me-1"></i>Pedir {{ $cuota }} más</button></form>
                @endif
            </h3>
            @forelse ($lista as $c)
            @php
                $p = $c->persona;
                $nombre = trim((string) $p?->razon_social);
                $primer = preg_match('/^contacto\s/i', $nombre) ? '' : \Illuminate\Support\Str::of($nombre)->explode(' ')->first();
                $wa = numero_whatsapp($p?->telefono);
            @endphp
             @php $txtEst = ['enviado' => 'Ya contactado', 'numero_malo' => 'Número malo', 'no_interesa' => 'No le interesa'][$c->contacto_estado] ?? 'Ya contactado'; @endphp
            <div class="cc-item {{ $c->contactado_at ? 'hecho' : '' }} {{ in_array($c->contacto_estado, ['numero_malo', 'no_interesa'], true) ? 'malo' : '' }}" data-id="{{ $c->id }}" data-wa="{{ $wa }}" data-nombre="{{ $primer }}">
                <div class="cc-av">{{ mb_strtoupper(mb_substr($nombre ?: '?', 0, 1)) }}</div>
                <div class="t"><b>{{ $nombre ?: 'Sin nombre' }}</b><small>{{ $p?->telefono }}</small>
                    <span class="cc-estado-c">@if ($c->contacto_estado)<span class="cc-estado {{ $c->contacto_estado !== 'enviado' ? 'mal' : '' }}">{{ ['enviado' => 'Enviado ✓', 'numero_malo' => 'Número malo', 'no_interesa' => 'No le interesa'][$c->contacto_estado] ?? '' }}</span>@endif</span>
                    @if ($c->contactado_at && (int) $c->contactado_por !== (int) auth()->id())<small class="d-block text-danger fw-bold">Ya le escribió {{ $c->contactadoPor->name ?? 'otra persona' }}</small>@endif
                </div>
                @if ($wa)<button type="button" class="cc-wa" data-enviar {{ $c->contactado_at ? 'disabled' : '' }}><i class="fa-brands fa-whatsapp"></i> <span>{{ $c->contactado_at ? $txtEst : 'Enviar' }}</span></button>@endif
                <div class="dropdown">
                    <button class="cc-mini" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-label="Más"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button class="dropdown-item" type="button" data-marcar="numero_malo">📵 Número malo</button></li>
                        <li><button class="dropdown-item" type="button" data-marcar="no_interesa">🙅 No le interesa</button></li>
                        @if ($esJefe || !$c->contactado_at || ((int) $c->contactado_por === (int) auth()->id() && $c->contactado_at->gt(now()->subMinutes(30))))
                        <li><button class="dropdown-item" type="button" data-marcar="deshacer">↩ Quitar marca</button></li>
                        @endif
                    </ul>
                </div>
            </div>
            @empty
            @if (!$puede)
            <div class="cc-vacio"><i class="fa-solid fa-lock d-block"></i><b>Todavía no tiene contactos.</b><br>Cuando el dueño comparta la base de datos, aquí le salen los suyos.</div>
            @else
            <div class="cc-vacio"><i class="fa-solid fa-address-book d-block"></i><b>No hay contactos para escribir.</b><br>Suba los contactos de su celular para crear su base de datos.<br>
                <a href="{{ route('clientes.contactos') }}" class="btn btn-dark rounded-pill fw-bold mt-2">📱 Crear base de datos</a></div>
            @endif
            @endforelse
        </div>

        <div>
            <div class="cc-card">
                <h3>Mensaje que se envía</h3>
                @if (!$esJefe && $propio)
                <div class="cc-elige">
                    <span class="small fw-bold me-1">¿Qué mensaje envía?</span>
                    <button type="button" class="cc-op on" data-op="negocio">Mensaje del negocio</button>
                    <button type="button" class="cc-op" data-op="normal">Mensaje normal</button>
                </div>
                @endif
                <div class="cc-elige">
                    <span class="small fw-bold me-1">¿Saludo con el nombre?</span>
                    <button type="button" class="cc-nom on" data-nom="con">Con nombre</button>
                    <button type="button" class="cc-nom" data-nom="sin">Sin nombre</button>
                </div>
                <div class="cc-msg" id="ccVista"></div>
                <small class="text-muted d-block mt-2">Se cambia solo: <b>{nombre}</b> por el nombre de cada persona, <b>{tienda}</b> por su negocio y <b>{catalogo}</b> por el enlace de su tienda en línea.</small>
                @if ($esJefe)
                <form method="post" action="{{ route('clientes.contactar.ajustes') }}" class="mt-3">
                    @csrf
                    <label class="form-label small fw-bold">Cambiar el mensaje</label>
                    <textarea name="mensaje" id="ccMensaje" rows="8" class="form-control" maxlength="1000">{{ old('mensaje', $mensaje) }}</textarea>
                    <div class="d-flex gap-2 align-items-end mt-2 flex-wrap">
                        <div><label class="form-label small fw-bold mb-1">Contactos al día por persona</label>
                            <input type="number" name="contactos_diarios" min="1" max="200" class="form-control" style="width:120px" value="{{ old('contactos_diarios', $cuota) }}"></div>
                        <button class="btn btn-primary rounded-pill fw-bold">Guardar</button>
                        <button type="button" class="btn btn-light rounded-pill" id="ccOriginal">Volver al mensaje original</button>
                    </div>
                </form>
                @else
                <textarea id="ccMensaje" class="d-none">{{ $mensaje }}</textarea>
                @endif
            </div>

            @if ($esJefe && $equipo->isNotEmpty())
            <div class="cc-card mt-3">
                <h3>Avance del equipo hoy</h3>
                @foreach ($equipo as $e)
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                    <span class="fw-bold">{{ $e['nombre'] }}</span>
                    <span class="small"><b>{{ $e['hechos'] }}</b> / {{ $e['asignados'] }} hoy · {{ $e['total'] }} en total</span>
                </div>
                @endforeach
            </div>
            @endif
            <div class="cc-card mt-3 small" style="background:#fffbeb;border-color:#fde68a;color:#78501a">
                <b>Consejos:</b> escriba en horario de 9 a. m. a 7 p. m., no envíe el mismo mensaje dos veces seguidas y si alguien le pide no escribirle más, márquelo como "No le interesa" (Ley 1581 de datos personales).
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    var TIENDA = @json($tienda->nombre), CATALOGO = @json($catalogo ?: ''), TOKEN = @json(csrf_token());
    var URL_MARCAR = @json(url('/clientes/__ID__/contactado'));
    var original = @json(\App\Http\Controllers\contactarController::MENSAJE);
    var caja = document.getElementById('ccMensaje');
    // El asesor (vendedor) elige si manda el mensaje del negocio o el mensaje normal del programa
    var opcion = 'negocio', CLAVE = 'lp_contactar_msg_' + @json($tienda->id);
    try { opcion = localStorage.getItem(CLAVE) || 'negocio'; } catch (e) {}
    function pintarOp() { document.querySelectorAll('.cc-op').forEach(function (b) { b.classList.toggle('on', b.dataset.op === opcion); }); }
    document.querySelectorAll('.cc-op').forEach(function (b) {
        b.addEventListener('click', function () { opcion = b.dataset.op; try { localStorage.setItem(CLAVE, opcion); } catch (e) {} pintarOp(); vista(); });
    });
    if (!document.querySelector('.cc-op')) opcion = 'negocio';
    pintarOp();
    // Con nombre: "¡Hola María!" · Sin nombre: solo "¡Hola!"
    var conNombre = 'con', CLAVE_NOM = 'lp_contactar_nombre_' + @json($tienda->id);
    try { conNombre = localStorage.getItem(CLAVE_NOM) || 'con'; } catch (e) {}
    function pintarNom() { document.querySelectorAll('.cc-nom').forEach(function (b) { b.classList.toggle('on', b.dataset.nom === conNombre); }); }
    document.querySelectorAll('.cc-nom').forEach(function (b) {
        b.addEventListener('click', function () { conNombre = b.dataset.nom; try { localStorage.setItem(CLAVE_NOM, conNombre); } catch (e) {} pintarNom(); vista(); });
    });
    pintarNom();
    function armar(nombre) {
        if (conNombre === 'sin') nombre = '';
        return ((opcion === 'normal' ? original : caja.value) || original)
            .replace(/\{nombre\}/g, nombre || '').replace(/¡Hola\s+!/, '¡Hola!').replace(/Hola\s+,/, 'Hola,').replace(/Hola {2,}/g, 'Hola ')
            .replace(/\{tienda\}/g, TIENDA).replace(/\{catalogo\}/g, CATALOGO);
    }
    function vista() { document.getElementById('ccVista').textContent = armar('María'); }
    caja.addEventListener('input', vista); vista();
    var btnOrig = document.getElementById('ccOriginal');
    if (btnOrig) btnOrig.addEventListener('click', function () { caja.value = original; vista(); });

    function contar() {
        var items = document.querySelectorAll('.cc-item'), h = document.querySelectorAll('.cc-item.hecho').length;
        document.getElementById('ccHechos').textContent = h;
        document.getElementById('ccBarra').style.width = (items.length ? Math.round(h / items.length * 100) : 0) + '%';
        if (items.length && h === items.length && window.LP && LP.toast) LP.toast('¡Terminó sus contactos de hoy! 🎉 Puede pedir más.', 'ok');
    }
    function aviso(m, tipo) { if (window.LP && LP.toast) LP.toast(m, tipo || 'error'); }
    function pedir(item, metodo, cuerpo, senal) {
        return fetch(URL_MARCAR.replace('__ID__', item.dataset.id), {
            method: metodo, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN },
            body: cuerpo ? JSON.stringify(cuerpo) : undefined, signal: senal || undefined
        }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { d._ok = r.ok; d._estado = r.status; return d; }); });
    }
    function yaContactado(item, mensaje) {
        item.classList.add('hecho');
        var b = item.querySelector('[data-enviar]');
        if (b) { b.disabled = true; b.querySelector('span').textContent = 'Ya contactado'; }
        if (mensaje) aviso(mensaje);
        contar();
    }
    function marcar(item, estado) {
        return pedir(item, 'POST', { estado: estado }).then(function (d) {
            if (d._ok) return true;
            if (d.repetido) { yaContactado(item, d.mensaje); return false; }
            aviso(d.mensaje || 'No se pudo guardar. Revise la conexión.');
            return false;
        }).catch(function () { aviso('No se pudo guardar. Revise la conexión.'); });
    }
    document.addEventListener('click', function (e) {
        var env = e.target.closest('[data-enviar]'), mk = e.target.closest('[data-marcar]');
        if (env && !env.disabled) {
            var it = env.closest('.cc-item');
            var ventana = window.open('', '_blank'); // se abre ya para que el navegador no la bloquee
            var txt = env.querySelector('span');
            env.disabled = true; txt.textContent = 'Guardando…';
            // Primero se guarda y solo si el servidor confirma se abre WhatsApp (al abrirse, el celular puede cortar lo que
            // esté a medias). El servidor también revisa que nadie del equipo le haya escrito ya a ese número.
            var corte = window.AbortController ? new AbortController() : null;
            var reloj = setTimeout(function () { if (corte) corte.abort(); }, 15000);
            var noSeGuardo = function (m) {
                if (ventana) ventana.close();
                env.disabled = false; txt.textContent = 'Enviar';
                aviso(m || 'No se guardó y no se abrió WhatsApp. Revise la conexión y toque Enviar otra vez.');
            };
            pedir(it, 'POST', { estado: 'enviado' }, corte && corte.signal).then(function (d) {
                clearTimeout(reloj);
                if (d.repetido) { if (ventana) ventana.close(); yaContactado(it, d.mensaje); return; }
                if (!d._ok || d.ok !== true) {
                    noSeGuardo(d._estado === 401 || d._estado === 419 ? 'Su sesión se cerró. Recargue la página y vuelva a entrar.' : d.mensaje);
                    return;
                }
                yaContactado(it);
                var url = 'https://wa.me/' + it.dataset.wa + '?text=' + encodeURIComponent(armar(it.dataset.nombre));
                if (ventana) ventana.location.href = url; else location.href = url;
            }).catch(function () { clearTimeout(reloj); noSeGuardo(); });
        }
        if (mk) {
            var it2 = mk.closest('.cc-item'), est = mk.dataset.marcar;
            var NOM = { enviado: 'Ya contactado', numero_malo: 'Número malo', no_interesa: 'No le interesa' };
            var ETQ = { enviado: 'Enviado ✓', numero_malo: 'Número malo', no_interesa: 'No le interesa' };
            var antes = { hecho: it2.classList.contains('hecho'), malo: it2.classList.contains('malo'), html: it2.querySelector('.cc-estado-c') ? it2.querySelector('.cc-estado-c').innerHTML : '' };
            var b2 = it2.querySelector('[data-enviar]');
            var antesTxt = b2 ? b2.querySelector('span').textContent : '', antesDis = b2 ? b2.disabled : false;
            function pintarEstado(e) {
                it2.classList.toggle('hecho', e !== 'deshacer');
                it2.classList.toggle('malo', e === 'numero_malo' || e === 'no_interesa');
                var cont = it2.querySelector('.cc-estado-c');
                if (cont) cont.innerHTML = e === 'deshacer' ? '' : '<span class="cc-estado ' + (e !== 'enviado' ? 'mal' : '') + '">' + ETQ[e] + '</span>';
                if (b2) { b2.disabled = e !== 'deshacer'; b2.querySelector('span').textContent = e === 'deshacer' ? 'Enviar' : NOM[e]; }
            }
            pintarEstado(est);
            marcar(it2, est).then(function (ok) {
                if (ok) { if (est !== 'deshacer') aviso(est === 'numero_malo' ? '📵 Marcado como número malo' : est === 'no_interesa' ? '🙅 Marcado: no le interesa' : 'Guardado', 'ok'); }
                else {
                    // No se guardó: se deja como estaba
                    it2.classList.toggle('hecho', antes.hecho); it2.classList.toggle('malo', antes.malo);
                    var cont = it2.querySelector('.cc-estado-c'); if (cont) cont.innerHTML = antes.html;
                    if (b2) { b2.disabled = antesDis; b2.querySelector('span').textContent = antesTxt; }
                }
                contar();
            });
            contar();
        }
    });
})();
</script>
@endpush

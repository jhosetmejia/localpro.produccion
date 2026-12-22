{{-- La venta en realidad fue un separado: se pasa a separado con la misma fecha, vendedor y caja (correccionVentaController::pasarASeparado) --}}
@if ($bloqueoSeparado)
<div class="alert alert-warning fw-bold">{{ $bloqueoSeparado }}</div>
@else
@php
    $sepVence = $venta->created_at->copy()->addDays(30);
    if ($sepVence->lt(today())) $sepVence = today()->addDays(15);
    $sepOld = old('modo') === 'separado';
    $sepCli = $sepOld ? null : $venta->cliente;
@endphp
<div class="alert alert-info small fw-semibold mb-3">
    <b>¿No se la llevó, solo la separó?</b> La venta {{ $venta->numero }} se anula y queda como <b>separado con fecha {{ $venta->created_at->format('d/m/Y') }}</b>, a nombre de {{ $venta->user->name ?? 'su vendedor' }}. Lo que pagó queda como <b>abono</b> en la caja de ese día. No mueve plata de la caja de hoy.
</div>
<form method="post" action="{{ route('pos.a-separado', $venta) }}" id="fASep" data-confirm="¿Pasar la venta {{ $venta->numero }} a separado?" data-confirm-texto="La venta se anula y se crea el separado con la fecha {{ $venta->created_at->format('d/m/Y') }}." data-confirm-ok="Sí, es un separado">
    @csrf
    <input type="hidden" name="modo" value="separado">
    <div class="lp-box mb-3">
        <h3>1. ¿Qué separó?</h3>
        @foreach ($venta->items as $i)
        <div class="as-it" data-item>
            <div class="t"><b>{{ $i->descripcion }}</b><small class="text-muted">{{ trim(($i->talla ? 'Talla ' . $i->talla : '') . ($i->color ? ' · ' . $i->color : ''), ' ·') }}</small></div>
            <div class="c"><label class="form-label small fw-bold">Cantidad</label><input type="number" inputmode="decimal" class="form-control as-c" name="cantidades[{{ $i->id }}]" min="0" step="any" max="{{ (float) $i->cantidad }}" value="{{ $sepOld ? old('cantidades.' . $i->id) : (float) $i->cantidad }}"></div>
            <div class="p"><label class="form-label small fw-bold">Precio</label><input type="number" step="any" min="0" data-dinero class="form-control as-p" name="precios[{{ $i->id }}]" value="{{ $sepOld ? old('precios.' . $i->id) : (float) $i->precio }}"></div>
        </div>
        @endforeach
        <div class="row g-2 mt-1">
            <div class="col-sm-6"><label class="form-label small fw-bold">Descuento</label><input type="number" step="any" min="0" data-dinero class="form-control" id="asDesc" name="descuento" value="{{ $sepOld ? old('descuento') : (float) $venta->descuento }}"></div>
        </div>
        <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mt-3"><span>Total del separado</span><span id="asTotal"></span></div>
    </div>

    <div class="lp-box mb-3">
        <h3>2. ¿Cuánto abonó ese día?</h3>
        @forelse ($venta->pagos as $p)
        <div class="row g-2 mb-2">
            <div class="col-sm-6"><label class="form-label small fw-bold">Abono real * <span class="text-muted">(se registró @pesos($p->monto))</span></label><input type="number" step="any" min="0" data-dinero required class="form-control as-ab" name="abonos[{{ $p->id }}]" value="{{ $sepOld ? old('abonos.' . $p->id) : '' }}"></div>
            <div class="col-sm-6"><label class="form-label small fw-bold">¿Cómo pagó?</label>
                <select name="metodos[{{ $p->id }}]" class="form-select" data-nativo>
                    @if (!$metodos->contains('id', $p->metodo_pago_id))<option value="">{{ $p->metodo->nombre ?? 'Pago' }}</option>@endif
                    @foreach ($metodos as $m)<option value="{{ $m->id }}" @selected((int) $m->id === (int) ($sepOld ? old('metodos.' . $p->id) : $p->metodo_pago_id))>{{ $m->nombre }}</option>@endforeach
                </select></div>
        </div>
        @empty
        <p class="text-muted small mb-2">La venta no tiene pagos: el separado queda sin abonos.</p>
        @endforelse
        <div class="as-falta"><span>Le queda debiendo</span><span id="asFalta"></span></div>
        <div class="text-danger small fw-bold mt-2" id="asMal" hidden>El abono no puede ser mayor que el total del separado.</div>
    </div>

    <div class="lp-box mb-3">
        <h3>3. Cliente y plazo</h3>
        <input type="hidden" name="cliente_id" id="asCliId" value="{{ $sepOld ? old('cliente_id') : $venta->cliente_id }}">
        <div class="row g-2">
            <div class="col-sm-6"><label class="form-label small fw-bold">Nombre *</label><input name="cliente_nombre" id="asNom" class="form-control" minlength="2" maxlength="80" required autocomplete="off" placeholder="Escriba para buscar o crear" value="{{ $sepOld ? old('cliente_nombre') : $venta->cliente_nombre }}"><div class="as-res" id="asRes" hidden></div></div>
            <div class="col-sm-6"><label class="form-label small fw-bold">WhatsApp</label><input name="cliente_telefono" id="asTel" class="form-control" maxlength="20" inputmode="tel" placeholder="Para enviarle sus recibos" value="{{ $sepOld ? old('cliente_telefono') : $venta->cliente_telefono }}"></div>
            <div class="col-sm-6"><label class="form-label small fw-bold">Correo <span class="text-muted">(opcional)</span></label><input name="cliente_correo" id="asCor" type="email" class="form-control" maxlength="120" placeholder="Le avisamos antes de que venza" value="{{ $sepOld ? old('cliente_correo') : $sepCli?->persona?->email }}"></div>
            <div class="col-sm-6"><label class="form-label small fw-bold">Plazo para pagar <span class="text-muted">(vacío = sin fecha)</span></label><input type="date" name="vence_en" class="form-control" min="{{ $venta->created_at->toDateString() }}" value="{{ $sepOld ? old('vence_en') : $sepVence->toDateString() }}"></div>
            <div class="col-12"><label class="form-label small fw-bold">Motivo <span class="text-muted">(opcional)</span></label><input name="motivo" class="form-control" maxlength="255" placeholder="Ej.: el vendedor lo pasó como venta y era un separado" value="{{ $sepOld ? old('motivo') : '' }}"></div>
        </div>
        <button class="btn btn-primary btn-lg rounded-pill fw-bold mt-3" id="asBtn"><i class="fa-solid fa-box-archive me-1"></i>Pasar a separado</button>
    </div>
</form>

@push('css')
<style>
.as-it{display:flex;flex-wrap:wrap;gap:.7rem;align-items:flex-end;border-bottom:1px solid #eef3ef;padding:.6rem 0}
.as-it .t{flex:1 1 220px;min-width:0;align-self:center}.as-it .t small{display:block}
.as-it .c{flex:0 0 96px}.as-it .p{flex:1 1 140px;max-width:220px}
.as-falta{display:flex;justify-content:space-between;background:#fff5d6;color:#8a6400;border-radius:14px;padding:.7rem .9rem;font-weight:800;margin-top:.6rem}
.as-res{border:1.5px solid #e3ebe6;border-radius:14px;margin-top:.4rem;overflow:hidden}
.as-res button{display:block;width:100%;text-align:left;border:0;background:#fff;color:#151a17;padding:.6rem .8rem;border-bottom:1px solid #eef3ef;font-weight:700}
.as-res button small{display:block;color:#6b7570}
#fASep input[type=date]{min-height:calc(1.5em + 1.2rem + 3px);-webkit-appearance:none;appearance:none}
</style>
@endpush
@push('js')
<script>
(function () {
    var f = document.getElementById('fASep'), $ = function (id) { return document.getElementById(id); }, tc;
    var dinero = function (n) { var M = window.LP_MONEDA || { miles: '.', decimal: ',', decimales: 0, simbolo: '$' }; var t = Math.abs(n || 0).toFixed(M.decimales).split('.'); t[0] = t[0].replace(/\B(?=(\d{3})+(?!\d))/g, M.miles); return M.simbolo + t.join(M.decimal); };
    var num = function (el) { return parseFloat(el.value) || 0; };
    function calc() {
        var sub = 0, ab = 0;
        f.querySelectorAll('[data-item]').forEach(function (r) { sub += num(r.querySelector('.as-c')) * num(r.querySelector('.as-p')); });
        f.querySelectorAll('.as-ab[name]').forEach(function (i) { ab += num(i); });
        var total = Math.max(sub - num($('asDesc')), 0), mal = ab > total + 0.004;
        $('asTotal').textContent = dinero(total);
        $('asFalta').textContent = dinero(Math.max(total - ab, 0));
        $('asMal').hidden = !mal; $('asBtn').disabled = mal;
    }
    f.addEventListener('input', function () { setTimeout(calc, 0); });
    f.querySelectorAll('input[data-dinero]').forEach(function (i) { i.addEventListener('input', calc); i.addEventListener('change', calc); });
    calc();

    $('asNom').addEventListener('input', function () {
        $('asCliId').value = ''; clearTimeout(tc); var v = this.value.trim(), caja = $('asRes');
        if (v.length < 2) { caja.hidden = true; return; }
        tc = setTimeout(function () {
            fetch('{{ route('pos.clientes') }}?q=' + encodeURIComponent(v), { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : []; }).then(function (l) {
                caja.textContent = '';
                l.forEach(function (c) {
                    var b = document.createElement('button'), s = document.createElement('small');
                    b.type = 'button'; b.textContent = c.nombre; s.textContent = c.telefono || 'Cliente registrado'; b.appendChild(s);
                    b.addEventListener('click', function () {
                        $('asCliId').value = c.id; $('asNom').value = c.nombre;
                        if (c.telefono) $('asTel').value = c.telefono;
                        if (c.email) $('asCor').value = c.email;
                        caja.hidden = true;
                    });
                    caja.appendChild(b);
                });
                caja.hidden = !l.length;
            }).catch(function () { caja.hidden = true; });
        }, 250);
    });
})();
</script>
@endpush
@endif

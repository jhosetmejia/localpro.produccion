@extends('layouts.app')

@section('title', 'Pagos en voz')

@section('content')
<div class="lp-dash">
    <div class="lp-hello"><div><small><i class="fa-solid fa-volume-high me-1"></i>Mi negocio</small><h1>Pagos en <span>voz</span></h1>
        <span class="text-muted fw-semibold">Cuando le paguen por llave o transferencia, la caja dice en voz alta: "Pago recibido: 50.000 pesos".</span></div></div>
    @include('layouts.partials.lp-flash')

    @unless ($pro)
    @include('layouts.partials.solo-pro', ['titulo' => 'Pagos en voz es una función Pro', 'texto' => 'La caja le dice en voz alta cada pago que entra a su Nequi o Bancolombia, para no depender del pantallazo del cliente.'])
    @endunless
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="lp-box">
                <h3>Mis correos de pagos</h3>
                <p class="fw-semibold" style="color:#4b5550">Agregue todas las cuentas donde le pagan, aunque estén a nombre de personas distintas: solo ponga el correo donde avisa cada una (hasta {{ $max }} correos). Si varios bancos avisan al mismo correo, agréguelo una sola vez.</p>
                <ul class="lp-list">
                    @foreach ($correos as $c)
                    <li>
                        <div class="av"><i class="fa-solid fa-envelope"></i></div>
                        <div class="t" style="min-width:0"><b style="overflow-wrap:anywhere">{{ $c->nombre ?: $c->email }}</b>
                            @if ($c->nombre)<small class="d-block" style="overflow-wrap:anywhere">{{ $c->email }}</small>@endif
                            @if ($c->error)<small class="d-block" style="color:#b0173f">{{ $c->error }} Agréguelo otra vez con una contraseña nueva.</small>
                            @else<small class="d-block" style="color:#11702f">Conectado</small>@endif
                        </div>
                        <form method="post" action="{{ route('pagos-voz.quitar', $c->id) }}" data-confirm="¿Quitar {{ $c->email }}?" data-confirm-texto="Se borra su contraseña de LocalPro y no se leen más avisos de ese correo." data-confirm-ok="Sí, quitar" data-peligro>@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Quitar</button></form>
                    </li>
                    @endforeach
                </ul>
                @if ($pro)
                <details class="mt-2" @if ($correos->isEmpty() || $errors->any()) open @endif>
                    <summary class="fw-bold" style="cursor:pointer">{{ $correos->isEmpty() ? 'Agregar mi correo' : 'Agregar otro correo o cambiar una contraseña' }}</summary>
                    <form method="post" action="{{ route('pagos-voz.agregar') }}" autocomplete="off" class="mt-2">
                        @csrf
                        <label class="form-label fw-bold" for="pvNombre">Nombre de la cuenta <small class="text-muted fw-normal">(opcional, para reconocerla)</small></label>
                        <input name="nombre" id="pvNombre" class="form-control mb-2" value="{{ old('nombre') }}" maxlength="60" placeholder="Ej: Nequi de María">
                        <label class="form-label fw-bold" for="pvProv">El correo es de</label>
                        <select name="proveedor" id="pvProv" class="form-select mb-2" data-nativo>
                            @foreach ($proveedores as $k => $p)<option value="{{ $k }}" @selected(old('proveedor') === $k)>{{ $p[0] }}</option>@endforeach
                        </select>
                        <label class="form-label fw-bold" for="pvMail">Correo</label>
                        <input type="email" name="email" id="pvMail" class="form-control mb-2" value="{{ old('email') }}" placeholder="sunegocio@gmail.com" required>
                        <label class="form-label fw-bold" for="pvClave">Contraseña de aplicación</label>
                        <input type="password" name="clave" id="pvClave" class="form-control mb-1" autocomplete="new-password" required>
                        <small class="d-block mb-3" style="color:#5b665e">No es la clave del banco. Hotmail y Outlook no sirven aquí.</small>
                        <button class="btn btn-primary w-100">Probar y agregar</button>
                    </form>
                </details>
                @endif
            </div>
            @if ($pro && $correos->isNotEmpty())
            <div class="lp-box mt-3">
                <h3>Voz</h3>
                <form method="post" action="{{ route('pagos-voz.guardar') }}">
                    @csrf
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="activo" value="1" id="pvAct" @checked($cfg['activo'])><label class="form-check-label fw-bold" for="pvAct">Anunciar los pagos en voz alta</label></div>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="nombre" value="1" id="pvNom" @checked($cfg['nombre'])><label class="form-check-label" for="pvNom">Decir también el nombre de quien pagó</label></div>
                    <button class="btn btn-primary w-100">Guardar</button>
                </form>
                @if ($activo)<button type="button" class="btn btn-dark w-100 mt-2" id="pvProbar"><i class="fa-solid fa-volume-high me-1"></i>Probar sonido</button>@endif
            </div>
            @endif
            <div class="lp-box mt-3">
                <h3>Cómo conectarlo, paso a paso</h3>
                <p class="mb-2"><a class="fw-bold" href="{{ route('pagos-voz.manual') }}#manual" target="_blank" rel="noopener">Ver el manual completo con video</a></p>
                <ol class="mb-0 ps-3 fw-semibold" style="color:#4b5550;line-height:1.55">
                    <li class="mb-2"><b>Que el banco le avise por correo.</b>
                        <div><b>Nequi:</b> tenga confirmado su correo en la app y pida que le paguen <b>con su llave Bre-B o su QR</b>. Si le envían directo al número de celular, puede que Nequi no mande correo, y sin correo no suena.</div>
                        <div><b>Bancolombia:</b> entre a la Sucursal Virtual → Ajustes → Seguridad → Alertas y Notificaciones (pide la clave dinámica). Escoja el correo y un valor mínimo bajito, para que avise también las ventas pequeñas. Con cuentas de empresa compruebe primero que el correo sí llega.</div></li>
                    <li class="mb-2"><b>Compruebe que sí llega.</b> Pida que le pasen $1.000 a su llave y busque el correo del banco en su bandeja de entrada.</li>
                    <li class="mb-2"><b>Cree la contraseña de aplicación.</b> En Gmail: active la verificación en dos pasos y créela en <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a> con el nombre "LocalPro". Son 16 letras.</li>
                    <li class="mb-2"><b>Agréguelo arriba</b> con "Probar y agregar". Repita con cada cuenta. Si el correo es de otra persona, que ella misma cree y escriba su contraseña.</li>
                    <li><b>Toque "Probar sonido"</b> en cada celular o computador de la caja. Listo.</li>
                </ol>
                <p class="small mt-3 mb-0" style="color:#7a5600"><i class="fa-solid fa-shield-halved me-1"></i>LocalPro solo abre los correos de Nequi y Bancolombia, guarda la contraseña cifrada y nunca pide claves del banco. Aun así, esa contraseña permite entrar a todo el buzón: use un correo aparte para el negocio. La puede borrar cuando quiera aquí y en su cuenta de Google.</p>
            </div>
            <div class="lp-box mt-3">
                <h3>Para tener en cuenta</h3>
                <ul class="mb-0 ps-3 fw-semibold" style="color:#4b5550;line-height:1.55">
                    <li>Por ahora lee los avisos por correo de <b>Nequi</b> y <b>Bancolombia</b>. Active en su banco los avisos por correo.</li>
                    <li>Suena con la caja (POS) o esta página abierta. Con el celular bloqueado no suena.</li>
                    <li>Depende de lo que tarde el banco en mandar el correo.</li>
                    <li>Un pantallazo no lo hace sonar: solo cuenta el correo firmado por el banco y dirigido a usted.</li>
                    <li>Es una ayuda. En ventas grandes revise su cuenta antes de entregar.</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="lp-box">
                <h3>Últimos pagos avisados</h3>
                <ul class="lp-list">
                    @forelse ($pagos as $p)
                    <li>
                        <div class="av"><i class="fa-solid {{ $p->anunciar ? 'fa-check' : 'fa-circle-question' }}"></i></div>
                        <div class="t"><b>{{ $p->monto === null ? 'Valor sin leer' : dinero($p->monto) }}</b><small>{{ $p->pagador ? $p->pagador . ' · ' : '' }}{{ $p->banco }}{{ $p->cuenta ? ' · ' . $p->cuenta : '' }} · {{ $p->avisado_en?->format('d/m h:i a') }}</small>
                            @if ($p->nota)<small class="d-block" style="color:#a86b00">{{ $p->nota }}</small>@endif
                            @if ($p->texto)<details><summary class="small fw-bold">Ver el aviso</summary><small style="white-space:pre-line;overflow-wrap:anywhere">{{ $p->texto }}</small></details>@endif
                        </div>
                        <span class="badge {{ $p->anunciar ? 'bg-success' : 'bg-secondary' }}">{{ $p->anunciar ? 'Confirmado por el banco' : 'No anunciado' }}</span>
                    </li>
                    @empty
                    <li class="lp-empty">Todavía no hay pagos. Haga uno pequeño a su llave para probar.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@if ($activo)
@include('pagos-voz._voz')
<script>document.getElementById('pvProbar')?.addEventListener('click', function (e) { e.stopPropagation(); LPPagoVoz.probar(); });</script>
@endif
@endsection

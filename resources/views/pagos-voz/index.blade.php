@extends('layouts.app')

@section('title', 'Pagos en voz')

@section('content')
<div class="lp-dash">
    <div class="lp-hello"><div><small><i class="fa-solid fa-volume-high me-1"></i>Mi negocio</small><h1>Pagos en <span>voz</span></h1>
        <span class="text-muted fw-semibold">Cuando le paguen por llave o transferencia, la caja dice en voz alta: "Pago recibido: 50.000 pesos".</span></div></div>
    @include('layouts.partials.lp-flash')
    @if ($activo && $error)
    <div class="alert border-0 fw-semibold" style="background:#fff4d6;color:#7a5600"><i class="fa-solid fa-triangle-exclamation me-1"></i>No se está pudiendo leer el correo: {{ $error }} <a href="{{ route('redes.cuentas') }}#correo" style="color:inherit">Volver a conectarlo</a></div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="lp-box">
                <h3>Configurar</h3>
                @if ($correos->isEmpty())
                <p class="fw-semibold">Primero conecte el correo donde su banco le avisa los pagos.</p>
                <a href="{{ route('redes.cuentas') }}#correo" class="btn btn-primary w-100"><i class="fa-solid fa-envelope me-1"></i>Conectar mi correo</a>
                @else
                <form method="post" action="{{ route('pagos-voz.guardar') }}">
                    @csrf
                    <label class="form-label fw-bold" for="pvCuenta">Correo donde le avisa el banco</label>
                    <select name="cuenta" id="pvCuenta" class="form-select mb-3">
                        @foreach ($correos as $c)
                        <option value="{{ $c->id }}" @selected((int) old('cuenta', $cfg['cuenta']) === $c->id)>{{ $c->page_nombre }}</option>
                        @endforeach
                    </select>
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="activo" value="1" id="pvAct" @checked($cfg['activo'])><label class="form-check-label fw-bold" for="pvAct">Anunciar los pagos en voz alta</label></div>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="nombre" value="1" id="pvNom" @checked($cfg['nombre'])><label class="form-check-label" for="pvNom">Decir también el nombre de quien pagó</label></div>
                    <button class="btn btn-primary w-100">Guardar</button>
                </form>
                @if ($activo)
                <button type="button" class="btn btn-dark w-100 mt-2" id="pvProbar"><i class="fa-solid fa-volume-high me-1"></i>Probar sonido</button>
                @endif
                @endif
            </div>
            <div class="lp-box mt-3">
                <h3>Cómo conectarlo, paso a paso</h3>
                <ol class="mb-0 ps-3 fw-semibold" style="color:#4b5550;line-height:1.55">
                    <li class="mb-2"><b>Que el banco le avise por correo.</b>
                        <div><b>Nequi:</b> tenga confirmado su correo en la app. A ese correo le llegan los avisos.</div>
                        <div><b>Bancolombia:</b> entre a la Sucursal Virtual → Ajustes → Seguridad → Alertas y Notificaciones (pide la clave dinámica). Escoja el correo y un valor mínimo bajito, para que avise también las ventas pequeñas.</div></li>
                    <li class="mb-2"><b>Compruebe que sí llega.</b> Pida que le pasen $1.000 a su llave y busque el correo del banco en su bandeja de entrada.</li>
                    <li class="mb-2"><b>Conecte ese correo</b> en <a href="{{ route('redes.cuentas') }}#correo">Mis redes → Correo</a>. En Gmail necesita la verificación en dos pasos y una <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">contraseña de aplicación</a> de 16 letras. Nunca la clave del banco.</li>
                    <li class="mb-2"><b>Vuelva aquí</b>, escoja el correo, encienda "Anunciar los pagos en voz alta" y toque "Guardar".</li>
                    <li><b>Toque "Probar sonido"</b> en cada celular o computador de la caja. Listo.</li>
                </ol>
                <p class="small mt-3 mb-0" style="color:#7a5600"><i class="fa-solid fa-triangle-exclamation me-1"></i>Los correos nuevos de esa cuenta también aparecen en Mensajes de Mis redes, y los ve el personal con permiso para responder. Use un correo del negocio, no el personal.</p>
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
                        <div class="t"><b>{{ $p->monto === null ? 'Valor sin leer' : dinero($p->monto) }}</b><small>{{ $p->pagador ? $p->pagador . ' · ' : '' }}{{ $p->banco }} · {{ $p->avisado_en?->format('d/m h:i a') }}</small>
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

@extends('layouts.app')

@section('title', 'Planes y cobros')

@section('content')
<div class="lp-dash">
    <div class="lp-hello">
        <div><small><i class="fa-solid fa-crown me-1"></i>Administrador LocalPro</small><h1>Planes y <span>cobros</span></h1></div>
        <div class="lp-kpi" style="padding:.8rem 1.2rem"><div class="lbl">Ingresos este mes</div><div class="val" style="font-size:1.8rem">${{ number_format($ingresosMes, 0, ',', '.') }}</div></div>
    </div>
    @include('layouts.partials.lp-flash')

    <div class="lp-box mb-3" style="{{ $wompi ? '' : 'background:#fff5d6;border-color:#f3e0a6' }}">
        <h3><span><i class="fa-solid fa-credit-card me-1"></i> Cobro en línea con Wompi: {{ $wompi ? 'activo ✅' : 'sin configurar' }}</span></h3>
        @unless ($wompi)
        <p class="mb-0 small">Mientras tanto, el botón "Pagar" de las tiendas les abre un WhatsApp con usted y usted registra el pago en la ficha de cada tienda. Para activar Wompi agregue en el archivo <code>.env</code> del servidor: <code>WOMPI_PUBLIC_KEY</code>, <code>WOMPI_INTEGRITY_SECRET</code>, <code>WOMPI_PRIVATE_KEY</code> y <code>WOMPI_EVENTS_SECRET</code>.</p>
        @else
        <p class="mb-0 small">{{ \App\Support\Wompi::esPruebas() ? '⚠️ Llaves de PRUEBAS (sandbox): no entra dinero real.' : 'Recibiendo pagos reales.' }} El dueño paga desde "Mi plan" y el asesor o usted pueden enviar el enlace de pago de cada negocio por WhatsApp. El plan se activa al volver de Wompi; los pendientes se revisan solos cada 10 minutos{{ config('services.wompi.private_key') ? '' : ' (falta WOMPI_PRIVATE_KEY para esto)' }}.</p>
        @endunless
    </div>

    <form method="post" action="{{ route('admin.planes.guardar') }}">
        @csrf
        <div class="lp-box mb-3">
            <h3>Planes (precios en COP · y en US$ para Venezuela; si Venezuela está en bolívares se pasan con la tasa)</h3>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Nombre</th><th style="width:150px">Precio COP</th><th style="width:130px" title="Precio anterior que sale tachado (déjelo vacío para no mostrarlo)">Antes COP</th><th style="width:120px" title="Lo que paga un negocio de Venezuela">Precio US$</th><th style="width:120px">Días</th><th style="width:110px">Productos máx.</th><th style="width:110px">Personas máx.</th><th>Descripción</th><th>Activo</th><th class="text-end">Tiendas</th></tr></thead>
                    <tbody>
                    @foreach ($planes as $p)
                    <tr>
                        <td><input name="planes[{{ $p->id }}][nombre]" class="form-control" value="{{ $p->nombre }}" required></td>
                        <td><input data-dinero type="number" min="0" name="planes[{{ $p->id }}][precio]" class="form-control" value="{{ (int) $p->precio }}"></td>
                        <td><input data-dinero type="number" min="0" name="planes[{{ $p->id }}][precio_antes]" class="form-control" value="{{ $p->precio_antes ? (int) $p->precio_antes : '' }}" placeholder="—"></td>
                        <td><input type="number" step="0.01" min="0" name="planes[{{ $p->id }}][precio_usd]" class="form-control" value="{{ $p->precio_usd }}" placeholder="{{ round($p->precio / \App\Support\Moneda::tasa(), 2) }}"></td>
                        <td><input type="number" min="1" name="planes[{{ $p->id }}][dias]" class="form-control" value="{{ $p->dias }}" placeholder="No vence"></td>
                        <td><input type="number" min="1" name="planes[{{ $p->id }}][max_productos]" class="form-control" value="{{ $p->max_productos }}" placeholder="Sin límite"></td>
                        <td><input type="number" min="1" name="planes[{{ $p->id }}][max_usuarios]" class="form-control" value="{{ $p->max_usuarios }}" placeholder="Sin límite"></td>
                        <td><input name="planes[{{ $p->id }}][descripcion]" class="form-control" value="{{ $p->descripcion }}"></td>
                        <td><input type="checkbox" class="form-check-input" name="planes[{{ $p->id }}][activo]" value="1" @checked($p->activo)></td>
                        <td class="text-end">{{ $p->tiendas_count }}</td>
                    </tr>
                    @endforeach
                    <tr>
                        <td><input name="nuevo[nombre]" class="form-control" placeholder="+ Nuevo plan"></td>
                        <td><input data-dinero type="number" min="0" name="nuevo[precio]" class="form-control" placeholder="0"></td>
                        <td></td>
                        <td><input type="number" step="0.01" min="0" name="nuevo[precio_usd]" class="form-control" placeholder="US$"></td>
                        <td><input type="number" min="1" name="nuevo[dias]" class="form-control" placeholder="30"></td>
                        <td colspan="5"></td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div class="row g-3 align-items-end">
                <div class="col-md-5"><label class="form-label">Su WhatsApp de soporte (con indicativo)</label><input name="soporte_whatsapp" class="form-control" value="{{ $soporte }}" placeholder="573001234567"></div>
                <div class="col-md-2"><label class="form-label" title="Lo que paga el negocio por cada paquete de productos extra">Precio paquete extra</label><input data-dinero type="number" min="0" name="productos_paquete_precio" class="form-control" value="{{ $paqPrecio }}"></div>
                <div class="col-md-2"><label class="form-label" title="Paquete extra para negocios de Venezuela">Paquete extra US$</label><input type="number" step="0.01" min="0" name="productos_paquete_precio_usd" class="form-control" value="{{ $paqPrecioUsd }}"></div>
                <div class="col-md-2"><label class="form-label" title="Wompi solo cobra en pesos: un pago de US$55 se cobra a esta tasa">Tasa: pesos por US$1</label><input type="number" min="1" step="1" name="tasa_usd_cop" class="form-control" value="{{ (int) $tasa }}"></div>
                <div class="col-md-2"><label class="form-label">Productos por paquete</label><input type="number" min="1" name="productos_paquete_cantidad" class="form-control" value="{{ $paqCantidad }}"></div>
                <div class="col-md-3 text-end"><button class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk me-1"></i>Guardar</button></div>
                <div class="col-12">
            @php $op = \App\Support\OnePay::class; @endphp
            <div class="mt-3" id="onepay" style="border:1.5px solid #dcd5ff;background:#f7f5ff;border-radius:18px;padding:1rem 1.1rem">
                <b><i class="fa-solid fa-bolt me-1" style="color:#5b3fd6"></i>Bre-B con OnePay · comisión fija para pagos grandes</b>
                <small class="text-muted d-block mb-2">Los planes desde el valor de abajo se ofrecen por <b>Bre-B</b> (QR desde cualquier banco, se activa solo). Lo demás sigue con Wompi.
                    Estado: @if ($op::activo())<b style="color:#11702f">{{ $op::esPruebas() ? 'MODO DE PRUEBA (sk_test, no mueve plata): solo lo ve usted con su sesión de súper admin' : 'activo con llave real' }}</b>@else<b>apagado (sin llave)</b>@endif
                    · Aviso de pagos (webhook): {{ $op::tiene('onepay_webhook_secreto') && $op::tiene('onepay_webhook_token') ? 'configurado ✅' : 'falta' }}.
                    En OnePay → Desarrolladores → Webhooks registre: <code>{{ route('webhooks.onepay') }}</code></small>
                <div class="row g-2 align-items-end">
                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Llave privada (sk_…)</label><input name="onepay_llave" type="password" class="form-control" value="" autocomplete="new-password" placeholder="{{ $op::activo() ? 'Guardada (vacío = no cambiar)' : 'sk_test_…' }}"></div>
                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Secreto del webhook (whsec_…)</label><input name="onepay_webhook_secreto" type="password" class="form-control" value="" autocomplete="new-password" placeholder="{{ $op::tiene('onepay_webhook_secreto') ? 'Guardado (vacío = no cambiar)' : 'whsec_…' }}"></div>
                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Token del webhook</label><input name="onepay_webhook_token" type="password" class="form-control" value="" autocomplete="new-password" placeholder="{{ $op::tiene('onepay_webhook_token') ? 'Guardado (vacío = no cambiar)' : 'Token de autenticación' }}"></div>
                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Desde (pesos)</label><input name="onepay_umbral" type="number" min="1000" step="1000" class="form-control" value="{{ $op::umbral() }}"></div>
                    <div class="col-md-1 small"><label><input type="checkbox" name="onepay_quitar" value="1"> Quitar</label></div>
                </div>
            </div>
            <div class="mt-3" style="border:1.5px solid #cfeedd;background:#f3faf5;border-radius:18px;padding:1rem 1.1rem">
                <b><i class="fa-solid fa-coins me-1" style="color:#16b34a"></i>Venezuela · dólares y bolívares</b>
                <small class="text-muted d-block mb-2">Las tiendas, contadores y asesores de Venezuela trabajan en <b>dólares</b> (precios, reportes, plan y comisiones) y <b>cobran en dólares o en bolívares</b> a la tasa del día: la caja muestra el total en $ y en Bs, y los pagos en Bs (Pago Móvil, punto de venta, efectivo en Bs) se pasan solos a dólares. Los precios nunca hay que convertirlos.</small>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4"><label class="form-label">Tasa del día: bolívares por US$1</label><input type="number" min="0" step="0.0001" name="tasa_ves_usd" class="form-control fw-bold" value="{{ $tasaVes ?: '' }}" placeholder="Ej. tasa BCV de hoy"></div>
                    <div class="col-md-8 small text-muted">@if ($tasaVes > 0)Hoy: US$1 = <b>Bs {{ number_format($tasaVes, 2, ',', '.') }}</b>{{ $tasaVesFecha ? ' · actualizada ' . $tasaVesFecha->locale('es')->diffForHumans() : '' }}.@else <b style="color:#b0206a">Sin tasa:</b> las tiendas de Venezuela cobran solo en dólares hasta que la ponga.@endif Cada tienda puede usar su propia tasa desde la caja.</div>
                </div>
            </div>
            </div>
                </div>
                <div class="col-12"><div style="border:1.5px solid #cfeedd;background:#f3faf5;border-radius:18px;padding:1rem 1.1rem">
                    <b><i class="fa-solid fa-eye me-1" style="color:#16b34a"></i>Tiendas de ejemplo para los asesores</b>
                    <label class="form-label small fw-bold mt-2 mb-1">Códigos LCT separados por coma (ej. una de ropa, un restaurante…)</label>
                    <input name="ejemplos_tiendas" class="form-control" value="{{ $ejemplos }}" placeholder="LCT-00003, LCT-00010">
                    <small class="text-muted d-block mt-1">Los asesores ven su tienda en línea y su página de enlaces en "Ejemplos para mostrar" (la factura es de ejemplo, con datos inventados). Use tiendas con fotos bonitas y enlaces publicados. <a href="{{ route('asesor.ejemplos') }}" target="_blank">Ver cómo queda</a></small>
                </div></div>
                <div class="col-12"><div style="border:1.5px solid #cfe0ff;background:#f5f9ff;border-radius:18px;padding:1rem 1.1rem">
                    <b><i class="fa-brands fa-facebook me-1" style="color:#1877f2"></i>Conexión con Facebook e Instagram (Mis redes)</b>
                    <div class="form-check form-switch mt-2"><input type="hidden" name="meta_en_vivo" value="0"><input class="form-check-input" type="checkbox" name="meta_en_vivo" value="1" id="metaVivo" @checked($metaEnVivo)><label class="form-check-label fw-semibold" for="metaVivo">Meta ya aprobó la app y está <b>en vivo</b> (todos los negocios pueden conectar)</label></div>
                    <div class="form-check form-switch mt-1"><input type="hidden" name="meta_agente_humano" value="0"><input class="form-check-input" type="checkbox" name="meta_agente_humano" value="1" id="metaAgente" @checked($metaAgente)><label class="form-check-label fw-semibold" for="metaAgente">Meta aprobó el permiso <b>"Agente humano"</b>: los negocios pueden responder hasta <b>7 días</b> (si no, 24 horas)</label></div>
                    <label class="form-label small fw-bold mt-2 mb-1">Mientras tanto, negocios con acceso de prueba (códigos LCT separados por coma)</label>
                    <input name="meta_tiendas_prueba" class="form-control" value="{{ $metaPrueba }}" placeholder="LCT-00003, LCT-00007">
                    <small class="text-muted d-block mt-1">Antes de poner el código aquí, agregue el perfil de Facebook del dueño en developers.facebook.com → su app LocalProo → Roles de la app → Evaluadores, y que acepte la invitación. Los demás negocios también ven el botón Conectar (ya no pasan por un asesor).</small>
                    <div class="row g-2 mt-1">
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Configuración de inicio de sesión (config_id)</label><input name="meta_config_id" class="form-control" value="{{ $metaConfigId }}" placeholder="{{ config('services.meta.config_id') ?: 'Ej. 3027406647434289' }}" inputmode="numeric"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold mb-1">Versión de la API</label><input name="meta_graph_version" class="form-control" value="{{ $metaVersion }}" placeholder="{{ \App\Support\Meta::v() }}"></div>
                        <div class="col-md-3 d-grid align-items-end"><a href="{{ route('admin.planes.index', ['revisar_meta' => 1]) }}#metaDiag" class="btn btn-outline-primary mt-auto"><i class="fa-solid fa-stethoscope me-1"></i>Revisar conexión</a></div>
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1"><i class="fa-brands fa-whatsapp me-1" style="color:#25d366"></i>Configuración de WhatsApp (registro integrado)</label><input name="meta_wa_config_id" class="form-control" value="{{ \App\Models\Ajuste::valor('meta_wa_config_id') }}" placeholder="config_id de WhatsApp" inputmode="numeric"><small class="text-muted">Con esto y la app en vivo, cada negocio conecta su número solo en Mis redes → WhatsApp masivo.</small></div>
                    </div>
                    @if ($metaDiag)
                    <ul class="list-unstyled mt-3 mb-0" id="metaDiag">
                        @foreach ($metaDiag as [$ok, $titulo, $detalle])
                        <li class="d-flex gap-2 py-1" style="border-bottom:1px solid #e3ecff"><span style="width:22px;flex:none">{{ $ok === true ? '✅' : ($ok === false ? '❌' : 'ℹ️') }}</span><span><b>{{ $titulo }}</b><small class="d-block text-muted" style="word-break:break-all">{{ $detalle }}</small></span></li>
                        @endforeach
                    </ul>
                    @endif
                </div></div>
                <div class="col-12"><div style="border:1.5px solid #ffd4d4;background:#fff7f7;border-radius:18px;padding:1rem 1.1rem" id="youtubeCfg">
                    <b><i class="fa-brands fa-youtube me-1" style="color:#ff0000"></i>Conexión con YouTube (Mis redes → Publicar video)</b>
                    <small class="text-muted d-block mt-1">Credencial "ID de cliente de OAuth" tipo <b>Aplicación web</b> del proyecto de Google Cloud de LocalPro, con la <b>YouTube Data API v3</b> activada.
                        En "URI de redireccionamiento autorizados" agregue exactamente: <code style="user-select:all">{{ route('redes.youtube.retorno') }}</code></small>
                    <div class="row g-2 mt-1">
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">ID de cliente</label><input name="youtube_client_id" class="form-control" value="{{ $ytClientId }}" placeholder="{{ config('services.youtube.client_id') ?: '1234-abc.apps.googleusercontent.com' }}" autocomplete="off"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold mb-1">Secreto del cliente</label><input name="youtube_client_secret" type="password" class="form-control" value="" placeholder="{{ $ytSecretoGuardado ? 'Guardado (déjelo vacío para no cambiarlo)' : (config('services.youtube.client_secret') ? 'Usando el del .env' : 'GOCSPX-…') }}" autocomplete="new-password"></div>
                        <div class="col-md-2 d-grid align-items-end"><button name="revisar_youtube" value="1" class="btn btn-outline-danger mt-auto" title="Guarda y revisa"><i class="fa-solid fa-stethoscope me-1"></i>Guardar y revisar</button></div>
                    </div>
                    <small class="text-muted d-block mt-2"><b>Ojo:</b> mientras Google no verifique la app (pantalla de consentimiento) y no apruebe la auditoría de la API de YouTube, los videos que suban los negocios quedan <b>privados</b> y el cupo es de unas 6 subidas al día para todo LocalPro. Pida la verificación y el aumento de cupo en Google Cloud.</small>
                    @if ($ytDiag)
                    <ul class="list-unstyled mt-3 mb-0" id="ytDiag">
                        @foreach ($ytDiag as [$ok, $titulo, $detalle])
                        <li class="d-flex gap-2 py-1" style="border-bottom:1px solid #ffe3e3"><span style="width:22px;flex:none">{{ $ok === true ? '✅' : ($ok === false ? '❌' : 'ℹ️') }}</span><span><b>{{ $titulo }}</b><small class="d-block text-muted" style="word-break:break-all">{{ $detalle }}</small></span></li>
                        @endforeach
                    </ul>
                    @endif
                </div></div>
            </div>
        </div>
    </form>

    <div class="lp-box">
        <h3>Últimos pagos</h3>
        <ul class="lp-list">
            @forelse ($pagos as $pg)
            <li><div class="av"><i class="fa-solid fa-file-invoice-dollar"></i></div><div class="t"><b>{{ $pg->tienda->nombre ?? '—' }} · {{ $pg->plan->nombre ?? '' }}</b><small>{{ $pg->created_at->format('d/m/Y H:i') }} · {{ ucfirst($pg->metodo) }} · {{ $pg->referencia }}</small></div>
                <span class="badge {{ $pg->estado === 'aprobado' ? 'bg-success' : ($pg->estado === 'pendiente' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ ucfirst($pg->estado) }}</span><span class="m">{{ $pg->monto_texto }}</span></li>
            @empty
            <li class="lp-empty">Aún no hay pagos.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

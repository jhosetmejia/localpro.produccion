@extends('layouts.app')

@section('title', 'WhatsApp masivo')

@section('content')
<div class="lp-dash">
    @component('whatsapp._cab', ['titulo' => 'Mensajes a <span>sus clientes</span>', 'cuenta' => $cuenta, 'tab' => $tab])
        @if ($cuenta)
        @slot('accion')<div class="lp-quick"><a href="{{ route('whatsapp.campana.nueva') }}" class="btn btn-lg btn-dark"><i class="fa-solid fa-plus me-1"></i>Nueva campaña</a></div>@endslot
        @endif
    @endcomponent

    @if (!$cuenta)
    <div class="lp-box">
        <h3><span>Conecte el WhatsApp de su negocio</span></h3>
        <p class="mb-2">Envíe promociones y avisos a todos sus clientes de una vez, por la vía oficial de WhatsApp. Ve quién lo recibió, quién lo leyó y quién contestó.</p>
        <ul class="mb-3">
            <li>Puede seguir usando el mismo número en <b>WhatsApp Business</b> de su celular.</li>
            <li>Meta le cobra directamente a usted cada mensaje entregado: en Colombia, cerca de <b>$46 por promoción</b> y <b>$3 por aviso</b>. LocalPro no cobra comisión por mensaje.</li>
            <li>Solo se le escribe a quien lo autorizó. Escribir sin permiso hace que WhatsApp bloquee el número.</li>
        </ul>
        @if ($puede)
        <button type="button" class="btn btn-lg" id="waCon" style="background:#25d366;color:#08331a;font-weight:800"><i class="fa-brands fa-whatsapp me-1"></i>Conectar mi WhatsApp</button>
        <small class="text-muted d-block mt-2" id="waEst">Se abre una ventana de Facebook. Tenga a la mano el celular del negocio.</small>
        @else
        <div class="alert alert-warning mb-0"><b>Muy pronto.</b> Estamos activando la conexión de WhatsApp para todos los negocios.</div>
        @endif
    </div>
    @if ($esAdmin)
    <details class="lp-box mt-3" @if ($errors->any()) open @endif>
        <summary class="fw-bold" style="cursor:pointer">Conectar con los datos de Meta (solo administrador de LocalPro)</summary>
        <p class="small text-muted mt-2">Sirve para un número que esté en su propia cuenta de Meta, sin esperar la revisión de la app. Los datos están en developers.facebook.com → su app → WhatsApp → Configuración de la API. Use el token de un <b>usuario del sistema</b> (no vence); el temporal dura 24 horas.</p>
        <form method="post" action="{{ route('whatsapp.conectar.manual') }}" class="row g-2" autocomplete="off">@csrf
            <div class="col-md-6"><label class="form-label small fw-bold mb-1" for="mPh">ID del número de teléfono</label><input id="mPh" name="phone_number_id" class="form-control" inputmode="numeric" value="{{ old('phone_number_id') }}" required></div>
            <div class="col-md-6"><label class="form-label small fw-bold mb-1" for="mWa">ID de la cuenta de WhatsApp Business</label><input id="mWa" name="waba_id" class="form-control" inputmode="numeric" value="{{ old('waba_id') }}" required></div>
            <div class="col-12"><label class="form-label small fw-bold mb-1" for="mTk">Token de acceso</label><input id="mTk" name="token" type="password" class="form-control" autocomplete="new-password" required></div>
            <div class="col-12"><button class="btn btn-dark">Probar y conectar</button></div>
        </form>
    </details>
    @endif
    @else
        @if (!$campanas->count())
        <div class="lp-box mb-3">
            <h3><span>Para enviar su primera campaña</span></h3>
            <ol class="mb-0">
                <li class="mb-1">Agregue el <b>medio de pago</b> en el <a href="https://business.facebook.com/wa/manage/home/" target="_blank" rel="noopener">Administrador de WhatsApp</a>. Meta le cobra ahí los mensajes.</li>
                <li class="mb-1"><a href="{{ route('whatsapp.plantillas') }}">Cree una plantilla</a> y espere que Meta la apruebe. {{ $aprobadas ? '✅ Tiene ' . $aprobadas . '.' : '' }}</li>
                <li class="mb-1"><a href="{{ route('whatsapp.personas') }}">Agregue a las personas</a> que le autorizaron escribirles. {{ $autorizados ? '✅ Tiene ' . number_format($autorizados, 0, ',', '.') . '.' : '' }}</li>
                <li><a href="{{ route('whatsapp.campana.nueva') }}">Arme la campaña</a>, hágase una prueba y envíela.</li>
            </ol>
        </div>
        @else
        <div class="lp-box">
            <ul class="lp-list">
                @foreach ($campanas as $k)
                @php $r = $k->resumen(); @endphp
                <li>
                    <div class="av" style="background:#e6f9ee;color:#128c4b"><i class="fa-solid fa-bullhorn"></i></div>
                    <div class="t"><b><a href="{{ route('whatsapp.campana', $k) }}" class="text-reset text-decoration-none">{{ $k->nombre }}</a></b>
                        <small>{{ $k->created_at->format('d/m/Y') }} · {{ $r['total'] }} personas @if ($k->estado !== 'borrador')· {{ $r['entregados'] }} entregados · {{ $r['leidos'] }} leídos · {{ $r['respondieron'] }} contestaron @endif</small>
                        @if ($k->error)<small class="d-block" style="color:#b0173f">{{ $k->error }}</small>@endif</div>
                    <span class="wa-et" style="background:{{ $k->estado_color }}">{{ $k->estado_texto }}</span>
                    <a href="{{ route('whatsapp.campana', $k) }}" class="btn btn-sm btn-light">Abrir</a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif
    @endif
</div>
@if (!$cuenta && $puede)
<script>
(function () {
    // Registro integrado de Meta: abre la ventana de Facebook y al terminar manda el código al servidor
    var b = document.getElementById('waCon'), est = document.getElementById('waEst'), datos = null, code = null, enviado = false;
    var decir = function (t) { est.textContent = t; };
    window.addEventListener('message', function (e) {
        var h = ''; try { h = new URL(e.origin).hostname; } catch (x) { return; }
        if (h !== 'facebook.com' && !h.endsWith('.facebook.com')) return;
        var d; try { d = JSON.parse(e.data); } catch (x) { return; }
        if (!d || d.type !== 'WA_EMBEDDED_SIGNUP') return;
        if (d.data && d.data.waba_id) { datos = d.data; mandar(); }
        else if (d.event === 'CANCEL' || d.event === 'ERROR') decir((d.data && d.data.error_message) || 'No terminó la conexión. Puede intentarlo otra vez.');
    });
    function mandar() {
        if (enviado || !code || !datos) return;
        enviado = true; b.disabled = true; decir('Conectando su número…');
        fetch({{ Js::from(route('whatsapp.conectar')) }}, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': {{ Js::from(csrf_token()) }} },
            body: JSON.stringify({ code: code, waba_id: String(datos.waba_id), phone_number_id: datos.phone_number_id ? String(datos.phone_number_id) : null }) })
            .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; location.reload(); }); })
            .catch(function (j) { enviado = false; code = null; datos = null; b.disabled = false; decir((j && j.message) || 'No se pudo conectar. Intente de nuevo.'); });
    }
    window.fbAsyncInit = function () { FB.init({ appId: {{ Js::from((string) config('services.meta.app_id')) }}, autoLogAppEvents: true, xfbml: false, version: {{ Js::from(\App\Support\Meta::v()) }} }); };
    var s = document.createElement('script'); s.async = true; s.crossOrigin = 'anonymous'; s.src = 'https://connect.facebook.net/es_LA/sdk.js'; document.head.appendChild(s);
    b.addEventListener('click', function () {
        if (!window.FB) { decir('Facebook todavía está cargando. Si tiene un bloqueador de anuncios, desactívelo en esta página y vuelva a tocar.'); return; }
        FB.login(function (r) {
            if (r.authResponse && r.authResponse.code) { code = r.authResponse.code; mandar(); }
            else decir('No terminó la conexión. Puede intentarlo otra vez.');
        }, { config_id: {{ Js::from(\App\Support\WhatsApp::configId()) }}, response_type: 'code', override_default_response_type: true,
            extras: { setup: {}, featureType: 'whatsapp_business_app_onboarding', sessionInfoVersion: '3' } });
    });
})();
</script>
@endif
@endsection

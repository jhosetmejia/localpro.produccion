<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.landing-head')
    <meta name="description" content="Cree su cuenta en LocalPRO" />
    <title>Crear cuenta — LocalPRO</title>
</head>
<body>
<div class="auth">
    <aside class="auth-side">
        <a href="{{ url('/') }}" class="brand"><span class="brand-mark">L</span>LocalPro</a>
        <div>
            <h2 class="serif">Ordene su negocio <em>desde hoy.</em></h2>
            <p>Cree su cuenta, configure su tienda en 4 pasos y empiece a vender hoy mismo.</p>
            <ul class="auth-list">
                <li><span><i class="fa-solid fa-check"></i></span> Registro en menos de un minuto</li>
                <li><span><i class="fa-solid fa-check"></i></span> Sin instalar programas</li>
                <li><span><i class="fa-solid fa-check"></i></span> Funciona en cualquier país y moneda</li>
            </ul>
        </div>
        <small>© {{ date('Y') }} LocalProo · Todos los derechos reservados</small>
    </aside>

    <main class="auth-main">
        <div class="auth-card rise">
            <a href="{{ url('/') }}" class="back"><i class="fa-solid fa-arrow-left"></i> Volver al inicio</a>
            @php $comoContador = $errors->any() ? (bool) old('como_contador') : ($tipoRegistro ?? null) === 'contable'; @endphp
            @php $esCreador = ($tipoRegistro ?? null) === 'creador'; @endphp
            @if ($esCreador)
            <h1 class="serif">Cree su cuenta de creador 🎬</h1>
            <p class="sub">El primer mes gratis, sin tarjeta; luego solo <b>$10.000 al mes</b> o <b>$80.000 al año</b>. Al terminar conecta Facebook, Instagram o YouTube y <b>publica o programa</b> su video. Incluye LocalProCut y su página <b>Mis enlaces</b>.</p>
            @elseif (($tipoRegistro ?? null) && $tipoRegistro !== 'contable' && isset(\App\Models\Tienda::TIPOS[$tipoRegistro]))
            <h1 class="serif">Crear cuenta de empresa</h1>
            <p class="sub">Paso 1 de 4 · Su cuenta queda lista para <b>{{ \App\Models\Tienda::TIPOS[$tipoRegistro][0] }}</b>. Prueba gratis, sin tarjeta.</p>
            @elseif ($soloAlquiler ?? false)
            <h1 class="serif">Crear cuenta de empresa</h1>
            <p class="sub">Paso 1 de 4 · Su cuenta queda lista para <b>negocios de alquiler</b>: fechas, abonos, entrega y devolución. Prueba gratis, sin tarjeta.</p>
            @else
            <h1 class="serif">Crear cuenta de empresa</h1>
            <p class="sub"><b>1 mes gratis, sin tarjeta.</b> Paso 1 de 4 · Sus datos como dueño del negocio.</p>
            @endif

            @if ($errors->any())
                <div class="alert">{{ $errors->first() }}</div>
            @endif
            @if (! empty($nes))
                {{-- 2026-11-17: llega desde Nariño ExpoShow --}}
                <div style="margin:0 0 1rem;padding:.85rem 1rem;border-radius:14px;background:#f5f3ff;border:1px solid #ddd6fe;color:#4c1d95;font-size:.92rem;line-height:1.5">
                    🤝 <strong>Vienes de Nariño ExpoShow.</strong> Ya llenamos tus datos: elige tu contraseña, crea tu cuenta y sube tus productos a tu tienda. Saldrán en el marketplace de LocalProo.
                </div>
            @endif

            <form action="{{ route('registro') }}" method="post" novalidate>
                @csrf
                @include('partials.anti-bot')
                <div class="field">
                    <label for="name">Nombre completo</label>
                    <div class="input">
                        <i class="fa-regular fa-user"></i>
                        <input id="name" name="name" type="text" value="{{ old('name', $nes['nombre'] ?? '') }}" placeholder="Su nombre" autocomplete="name" required />
                    </div>
                </div>
                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input">
                        <i class="fa-regular fa-envelope"></i>
                        <input id="email" name="email" type="email" value="{{ old('email', $nes['email'] ?? '') }}" placeholder="usted@negocio.com" autocomplete="email" required />
                    </div>
                </div>
                <div class="field">
                    <label for="pais">País</label>
                    <div class="input">
                        <i class="fa-solid fa-earth-americas"></i>
                        <select id="pais" name="pais" required data-buscar style="width:100%;padding:.95rem 1rem .95rem 2.8rem;border-radius:16px;border:2px solid var(--line);background:#fafdfb;font:inherit;font-weight:600;color:var(--ink);appearance:auto">
                            @foreach ($paises as $codigo => $p)
                            <option value="{{ $codigo }}" data-ind="{{ $p[6] }}" data-mon="{{ $p[1] }}" @selected(old('pais', 'CO') === $codigo)>{{ $p[0] }} · {{ $p[1] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <small style="color:var(--muted);font-size:.8rem">Los precios y las facturas saldrán en la moneda de su país.</small>
                </div>
                {{-- Departamento y ciudad del negocio (obligatorios: así toda tienda queda ubicada) --}}
                @include('layouts.partials.ubicacion', ['paisSelect' => 'pais', 'pais' => old('pais', 'CO'), 'clase' => '', 'claseSel' => '', 'envoltura' => 'field', 'etiqueta' => '',
                    'estilo' => 'width:100%;padding:.95rem 1rem;border-radius:16px;border:2px solid var(--line);background:#fafdfb;font:inherit;font-weight:600;color:var(--ink);appearance:auto'])
                <div class="field">
                    <label for="telefono">Celular / WhatsApp</label>
                    <div class="input">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span id="ind" style="position:absolute;left:2.6rem;top:50%;transform:translateY(-50%);font-weight:700;color:var(--muted);z-index:1;line-height:1">+57</span>
                        <input id="telefono" name="telefono" type="tel" value="{{ old('telefono', $nes['celular'] ?? '') }}" placeholder="300 123 4567" autocomplete="tel-national" data-sin-indicativo required style="padding-left:5rem" />
                    </div>
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input">
                        <i class="fa-solid fa-lock"></i>
                        <input id="password" name="password" type="password" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required />
                        <button type="button" class="toggle-pass" aria-label="Mostrar contraseña" onclick="var p=document.getElementById('password');p.type=p.type==='password'?'text':'password'"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                {{-- 2026-12-24: el código (opcional) va recogido para que el formulario sea corto; abre solo si ya trae código --}}
                <details class="opcionales" @if (old('codigo_asesor', $codigoAsesor ?? '') || $errors->has('codigo_asesor')) open @endif style="margin:.2rem 0 .9rem">
                    <summary style="cursor:pointer;font-weight:800;padding:.7rem 0">¿Tiene código de asesor o de un amigo? (opcional)</summary>
                <div class="field">
                    <label for="codigo_asesor">Código de asesor o de un negocio amigo <span style="font-weight:500;opacity:.7">(opcional)</span></label>
                    <div class="input">
                        <i class="fa-solid fa-user-tie"></i>
                        <input id="codigo_asesor" name="codigo_asesor" type="text" maxlength="20" placeholder="Código de su asesor (LCP-00012) o del negocio que lo invitó (LCT-00012)" value="{{ old('codigo_asesor', $codigoAsesor ?? '') }}" style="text-transform:uppercase" autocomplete="off" />
                    </div>
                </div>
                </details>
                <div class="field">
                    <label for="conocio">¿Cómo nos conoció? <span style="font-weight:500;opacity:.7">(opcional)</span></label>
                    <div class="input">
                        <i class="fa-solid fa-bullhorn"></i>
                        <select id="conocio" name="conocio" style="width:100%;padding:.95rem 1rem .95rem 2.8rem;border-radius:16px;border:2px solid var(--line);background:#fafdfb;font:inherit;font-weight:600;color:var(--ink);appearance:auto">
                            <option value="">Elija una opción</option>
                            @foreach (\App\Support\Canales::PREGUNTA as $k => $v)
                            <option value="{{ $k }}" @selected(old('conocio') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                {{-- Sección para contadores: crean su cuenta como contador (herramienta de Contabilidad) --}}
                <div id="caja-contador" @if ($esCreador) hidden @endif style="border:2px solid {{ $comoContador ? '#16b34a' : 'var(--line)' }};background:{{ $comoContador ? '#f2fbf4' : '#fafdfb' }};border-radius:16px;padding:14px 16px;margin:.4rem 0 .9rem">
                    <div style="font-weight:800;margin-bottom:4px"><i class="fa-solid fa-calculator" style="color:#16b34a"></i> ¿Eres contador o analista contable?</div>
                    <div style="font-size:.88rem;color:var(--muted);line-height:1.45;margin-bottom:8px">Crea tu cuenta como contador: cruce de facturas de la DIAN con la contabilidad de tus clientes, IVA, retenciones, borrador del 350 y calendario tributario.</div>
                    <label style="display:flex;gap:.6rem;align-items:center;font-weight:800;cursor:pointer;margin:0">
                        <input type="checkbox" id="como_contador" name="como_contador" value="1" @checked($comoContador) style="width:20px;height:20px;flex:none;accent-color:#16b34a" />
                        Crear mi cuenta como contador
                    </label>
                </div>
                <label class="terminos" style="display:flex;gap:.6rem;align-items:flex-start;margin:.4rem 0 .2rem;font-size:.9rem;line-height:1.45;cursor:pointer">
                    <input type="checkbox" name="acepto" value="1" {{ old('acepto') ? 'checked' : '' }} required style="width:20px;height:20px;flex:none;margin-top:2px;accent-color:#16b34a" />
                    <span>Acepto las <a href="{{ route('legal.terminos') }}" target="_blank" rel="noopener" style="font-weight:800">condiciones de uso</a> y la <a href="{{ route('legal.privacidad') }}" target="_blank" rel="noopener" style="font-weight:800">política de privacidad</a>. Acepto participar en la dinámica de LocalProo: tengo una prueba gratis; al terminar, para seguir usando el panel pago el plan (mensual o anual) o invito empresarios para ganar meses gratis. Mi tienda se muestra en el Marketplace y en Google, y si mi plan vence, su WhatsApp queda "en mantenimiento" hasta que lo active.</span>
                </label>
                <button class="btn btn-amber btn-block" type="submit" style="margin-top:.6rem"><span id="txt-continuar">{{ $esCreador ? 'Crear mi cuenta y conectar mis redes' : ($comoContador ? 'Continuar como contador' : 'Continuar · Datos del negocio') }}</span> <i class="fa-solid fa-arrow-right"></i></button>
            </form>

            <script>
                (function () {
                    var s = document.getElementById('pais'), i = document.getElementById('ind');
                    var f = function () { i.textContent = '+' + s.options[s.selectedIndex].dataset.ind; };
                    s.addEventListener('change', f); f();
                    var c = document.getElementById('como_contador'), caja = document.getElementById('caja-contador'), t = document.getElementById('txt-continuar');
                    c.addEventListener('change', function () {
                        caja.style.borderColor = c.checked ? '#16b34a' : 'var(--line)';
                        caja.style.background = c.checked ? '#f2fbf4' : '#fafdfb';
                        t.textContent = c.checked ? 'Continuar como contador' : 'Continuar · Datos del negocio';
                    });
                })();
            </script>
            <p class="alt">¿Ya tiene cuenta? <a href="{{ route('login') }}">Ingresar</a></p>
        </div>
    </main>
</div>
@include('layouts.partials.lp-ui')
</body>
</html>

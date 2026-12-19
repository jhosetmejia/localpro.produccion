<!DOCTYPE html>
<html lang="es">
<head>
@include('lpchat._head')
<title>Asistentes · LP Chat</title>
<style>
.doc{max-width:900px;margin:0 auto;padding:22px 16px 40px}
h1{font-family:Montserrat,Figtree,sans-serif;font-weight:900;margin:.2rem 0 1rem}
h1 b{color:var(--verde)}
.f{background:var(--panel2);border:1px solid var(--borde);border-radius:16px;padding:14px;margin-bottom:12px}
.f .l{color:var(--txt2);font-size:.85rem;margin-top:10px}
.f code{display:block;word-break:break-all;background:rgba(0,0,0,.25);border-radius:10px;padding:8px 10px;margin-top:4px;font-size:.85rem}
.bt{border:0;border-radius:12px;padding:8px 14px;font-weight:800;background:var(--verde);color:#0b0d0c;cursor:pointer;margin-top:8px;text-decoration:none;display:inline-block}
.listo{color:var(--verde);font-weight:800;margin-left:8px;display:none}
</style>
</head>
<body>
<div class="doc">
    <a href="{{ route('lpchat.index') }}" style="text-decoration:none">← LP Chat</a>
    <h1>Asistentes <b>de otros sistemas</b></h1>
    <p style="color:var(--txt2)">Cada asistente es una cuenta de LP Chat. Lo que le escriben se le pasa a su sistema y sus respuestas salen en el chat. El secreto tiene que ser el mismo en los dos lados.</p>
    @foreach ($bots as $b)
        <div class="f">
            <div style="font-weight:800;font-size:1.05rem">{{ $b['nombre'] }}</div>
            <div class="l">Enlace para escribirle (compártelo o ábrelo desde el celular)</div>
            <code>{{ $b['enlace'] }}</code>
            <a class="bt" href="{{ $b['enlace'] }}">Abrir chat</a>
            <div class="l">Sistema que responde</div>
            <code>{{ $b['url'] }}</code>
            <div class="l">Secreto {{ $b['desde_env'] ? '(del .env)' : '(creado solo, guardado en el servidor)' }} · en ECO va en GitHub → Settings → Secrets → Actions → <b>CHATBOT_LPCHAT_SECRETO</b></div>
            <code id="s-{{ $b['clave'] }}">{{ $b['secreto'] }}</code>
            <button class="bt" type="button" onclick="navigator.clipboard.writeText(document.getElementById('s-{{ $b['clave'] }}').textContent.trim()).then(() => { const e = document.getElementById('ok-{{ $b['clave'] }}'); e.style.display = 'inline'; setTimeout(() => e.style.display = 'none', 2500); })">Copiar secreto</button><span class="listo" id="ok-{{ $b['clave'] }}">Copiado ✓</span>
            <div class="l">Personas que le han escrito: {{ $b['chats'] }}</div>
        </div>
    @endforeach
</div>
</body>
</html>

"""Vender desde el celular tocando los botones de verdad: iPhone (Safari/WebKit) y Android (Chrome).
Sin cliente no deja cobrar; con el cliente creado sí; y si el dueño lo permite, se puede seguir sin cliente."""
import json, subprocess, sys, traceback
from playwright.sync_api import sync_playwright

BASE = sys.argv[1]
php = lambda *a: subprocess.run(['php', 'tests/ensayos/negocio-navegador.php', *a], check=True, capture_output=True, text=True).stdout
fallas = 0


def armar(p):
    p.fill('#q', 'Gorra')
    p.locator('#grid > *').first.wait_for()
    p.wait_for_timeout(700)
    p.locator('#grid > *').first.click()
    p.wait_for_timeout(500)
    if p.locator('#ovVar.on').count():
        p.click('#vAdd')
    p.wait_for_function("!document.getElementById('payBtn').disabled")


def cobrar(p):  # el botón está en el panel de la venta (en el celular se despliega)
    p.evaluate("document.getElementById('cart').classList.add('open')")
    p.click('#payBtn')
    p.wait_for_timeout(400)


def pagar(p):
    p.wait_for_selector('#ovPay.on')
    p.locator('#prows input:visible').first.fill('20000')
    p.wait_for_function("!document.getElementById('pOk').disabled")
    p.click('#pOk')
    p.wait_for_selector('#ovOk.on')


with sync_playwright() as pw:
    for motor, equipo, nombre in ((pw.webkit, 'iPhone 13', 'iphone'), (pw.chromium, 'Pixel 5', 'android')):
        nav = motor.launch()
        p = nav.new_context(**pw.devices[equipo]).new_page()
        p.add_init_script("try{localStorage.setItem('lp_guia_ios', String(Date.now()))}catch(e){}")  # la guía de instalar ya se vio
        errores = []
        p.on('pageerror', lambda e: errores.append(str(e)[:200]))
        x = 'cel' + nombre
        try:
            php(x)
            p.goto(BASE + '/login')
            p.fill('[name=email]', f'v@{x}.co'); p.fill('[name=password]', 'secreto123'); p.press('[name=password]', 'Enter')
            p.wait_for_url(lambda u: '/login' not in u)
            p.goto(BASE + '/pos'); armar(p)
            # 1. Sin cliente: avisa y no hay forma de seguir
            cobrar(p)
            assert p.locator('#ovSinCli.on').is_visible() and p.inner_text('#scTit') == 'Falta el cliente', 'no pidió el cliente'
            assert not p.locator('#scSeguir').is_visible(), 'dejó seguir sin cliente'
            assert not p.locator('#ovPay.on').count(), 'abrió el cobro sin cliente'
            p.screenshot(path=f'/tmp/{nombre}-falta.png')
            # 2. Nuevo cliente: el nombre solo no basta
            p.click('#scAgregar'); p.fill('#ncNom', 'Maria Ruiz'); p.click('#ncOk')
            assert 'cédula o el WhatsApp' in p.inner_text('#ncErr'), 'aceptó un cliente solo con el nombre'
            p.fill('#ncTel', '3205556677'); p.click('#ncOk')
            p.wait_for_selector('#cliSel', state='visible')
            cobrar(p); pagar(p); p.click('#okNew')
            # 3. "Buscar cliente" y elegirlo de la lista
            p.goto(BASE + '/pos'); armar(p); cobrar(p); p.click('#scBuscar'); p.fill('#cn', 'Maria')
            p.click('#cliRes button[data-i]'); p.wait_for_timeout(300)
            if p.locator('#ovAct.on').count(): p.click('#actLuego')
            cobrar(p); pagar(p)
            # 4. El dueño lo permite: vuelve "Seguir sin cliente"
            php(x, 'permitir')
            p.goto(BASE + '/pos'); armar(p); cobrar(p); p.click('#scSeguir'); pagar(p)
            quedo = json.loads(php(x, 'ver'))
            assert quedo == [[20000, 'Maria Ruiz', '3205556677']] * 2 + [[20000, None, None]], f'quedó guardado: {quedo}'
            assert not errores, f'errores en la página: {errores}'
            print(f'  ok    {equipo}: {len(quedo)} ventas')
        except Exception as e:
            fallas += 1
            print(f'  FALLA {equipo}: {str(e)[:700]} {errores}'); traceback.print_exc()
        nav.close()
sys.exit(1 if fallas else 0)

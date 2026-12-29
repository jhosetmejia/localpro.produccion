// Fiar, abonar y pasar una cotización a venta como lo haría una persona, en Android (Chrome) y iPhone (Safari)
const { chromium, webkit, devices } = require('playwright'); const { execSync } = require('child_process');
const B = 'http://localhost:8000', T = c => execSync(`php artisan tinker --execute="${c.replace(/"/g, '\\"').replace(/\$/g, '\\$')}"`, { cwd: process.env.GITHUB_WORKSPACE }).toString().trim();
const ok = (c, m) => { if (!c) { console.log('FALLA ' + m); process.exitCode = 1; } else console.log('bien ' + m); };
(async () => {
    { // MEDIR: cuadros por segundo en varias páginas, para saber si la lentitud es de la caja o del simulador
        const b = await webkit.launch(), cx = await b.newContext({ ...devices['iPhone 14'] }), p = await cx.newPage();
        const fps = async u => { await p.goto(B + u); await p.waitForTimeout(1500); console.log('dato iPhone ' + u + ' cuadros/s ' + await p.evaluate(() => new Promise(r => { let k = 0; (function f() { k++; requestAnimationFrame(f); })(); setTimeout(() => r(k), 2000); })) / 2); };
        await p.goto('data:text/html,hola'); console.log('dato iPhone página vacía ' + await p.evaluate(() => new Promise(r => { let k = 0; (function f() { k++; requestAnimationFrame(f); })(); setTimeout(() => r(k / 2), 2000); })));
        await fps('/login'); await p.fill('[name=email]', 'duena@x.co'); await p.fill('[name=password]', 'secreto123'); await p.locator('[name=password]').press('Enter'); await p.waitForURL(u => !/login/.test(u.pathname));
        for (const u of ['/pos', '/creditos', '/clientes', '/pos/ventas', '/pos']) await fps(u);
        await p.goto(B + '/pos'); await p.waitForTimeout(1500); console.log('dato iPhone animaciones en la caja ' + await p.evaluate(() => JSON.stringify(document.getAnimations().map(a => (a.animationName || a.transitionProperty) + ':' + (a.effect.target && (a.effect.target.id || a.effect.target.className)) + ':' + a.playState).slice(0, 12))));
        await b.close();
    }
    if (!process.env.SOLO)
    for (const [n, motor, d] of [['Android', chromium, devices['Pixel 7']], ['iPhone', webkit, devices['iPhone 14']]]) {
        const b = await motor.launch(), cx = await b.newContext({ ...d, locale: 'es-CO' }), p = await cx.newPage(), err = [];
        if (n === 'iPhone') { const toca = async l => { await l.waitFor({ state: 'visible' }); await l.evaluate(e => e.click()); }; p.click = q => toca(p.locator(q)); const L = p.locator.bind(p); p.locator = (...a) => { const l = L(...a), f = l.first.bind(l); l.first = () => { const k = f(); k.click = () => toca(k); return k; }; l.click = () => toca(l); return l; }; }
        p.on('pageerror', e => err.push(e.message));
        await p.goto(B + '/ferreterias'); ok(await p.locator('.fe-c').count() === 7, n + ' /ferreterias: 7 piezas');
        const anchos = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]); ok(anchos[0] <= anchos[1] + 1, n + ' /ferreterias sin desborde ' + anchos);
        await p.goto(B + '/login'); await p.fill('[name=email]', 'duena@x.co'); await p.fill('[name=password]', 'secreto123'); await p.locator('[name=password]').press('Enter'); await p.waitForURL(u => !/login/.test(u.pathname), { timeout: 20000 });
        // Fiar con parte en efectivo
        await p.goto(B + '/pos'); console.log('dato ' + n + ' cuadros en 1 s: caja ' + await p.evaluate(() => new Promise(r => { let k = 0; (function f() { k++; requestAnimationFrame(f); })(); setTimeout(() => r(k), 1000); }))); await p.locator('.card', { hasText: 'Cemento' }).first().click();
        await p.fill('#cn', 'Maestro'); await p.locator('#cliRes button[data-i]').first().click();
        await p.waitForTimeout(900); if (await p.locator('#ovAct.on').count()) {
            await p.click('#actLuego');
            await p.waitForTimeout(400); ok(!(await p.locator('#ovAct.on').count()), n + ' cierra el aviso Actualizar datos');
        }
        await p.click('#payBtn');
        const vis = p.locator('#prows input[data-dinero-vista]');
        await vis.first().fill('10000'); await p.click('#fiarBtn');
        const total = await p.evaluate(() => +document.getElementById('tot').textContent.replace(/\D/g, ''));
        const vals = () => p.evaluate(() => [...document.querySelectorAll('#prows input[data-id]')].map(i => +i.value));
        ok((await vals()).reduce((a, x) => a + x, 0) === total && (await vals()).includes(total - 10000), n + ' fía lo que falta ' + await vals());
        await vis.first().fill('12000'); ok((await vals()).includes(total - 12000), n + ' al cambiar el efectivo se ajusta lo fiado ' + await vals());
        ok(await p.isVisible('#fiarDias'), n + ' pide la fecha de pago'); await p.selectOption('#fiarDias', '15');
        await p.screenshot({ path: `/tmp/pos-${n}.png` });
        await p.click('#pOk'); await p.waitForSelector('#ovOk.on', { timeout: 15000 }).catch(async () => ok(false, n + ' no cobró: ' + await p.textContent('#pErr')));
        // Abono desde la cuenta
        await p.goto(B + '/creditos'); await p.locator('.cr-card').first().click(); await p.locator('.cu-abonar input[data-dinero-vista]').fill('5000'); await p.locator('.cu-abonar button.btn-primary').click();
        await p.waitForSelector('text=Entréguele su recibo'); ok(true, n + ' abono con recibo'); await p.screenshot({ path: `/tmp/cuenta-${n}.png` });
        // Cotización → venta
        const id = T(`$t=App\\Models\\Tienda::where('slug','ferre-1')->first();App\\Support\\TiendaActual::set($t->id);$v=App\\Models\\ProductoVariante::first();$c=App\\Models\\Cotizacion::create(['numero'=>App\\Models\\Cotizacion::siguienteNumero(),'cliente_nombre'=>'Obra Centro','fecha'=>today(),'estado'=>'pendiente','subtotal'=>54000,'total'=>52000,'descuento'=>2000]);$c->items()->create(['producto_id'=>$v->producto_id,'descripcion'=>'Cemento','cantidad'=>2,'precio'=>27000,'subtotal'=>54000,'orden'=>0]);echo $c->id;`).split('\n').pop();
        await p.goto(B + '/cotizaciones/' + id); await p.click('text=Pasar a venta'); await p.waitForURL(/pos/);
        ok(/52[.,]000/.test(await p.textContent('#tot')), n + ' cotización con su precio y descuento: ' + await p.textContent('#tot'));
        await p.locator('.card', { hasText: 'Cemento' }).first().click(); ok(/79[.,]000/.test(await p.textContent('#tot')), n + ' agregar otro respeta el precio cotizado: ' + await p.textContent('#tot'));
        await p.click('#payBtn'); if (await p.locator('#ovSinCli.on').count()) await p.click('#scSeguir');
        await p.click('#pOk'); await p.waitForSelector('#ovOk.on', { timeout: 15000 }).catch(async () => ok(false, n + ' no vendió la cotización: ' + await p.textContent('#pErr')));
        await p.click('#okNew'); await p.waitForURL(/cotizaciones/); ok(await p.locator('text=Ver la venta').count() > 0, n + ' la cotización quedó unida a la venta');
        ok(!err.length, n + ' sin errores de JavaScript ' + err.slice(0, 3)); await b.close();
    }
    const b = await chromium.launch(), fs = require('fs'), im = [];
    for (const [w, h] of [[390, 844], [1280, 800]]) { const p = await b.newPage({ viewport: { width: w, height: h } }); await p.goto(B + '/ferreterias', { waitUntil: 'networkidle' }); await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo(0, y); await new Promise(r => setTimeout(r, 80)); } scrollTo(0, 0); }); await p.waitForTimeout(500); im.push((await p.screenshot({ fullPage: true, type: 'jpeg', quality: 60 })).toString('base64')); }
    const p = await b.newPage({ viewport: { width: 1000, height: 1900 } });
    await p.setContent(`<body style="margin:0;display:flex;gap:10px;background:#888;align-items:start"><img style="width:200px" src="data:image/jpeg;base64,${im[0]}"><img style="width:760px" src="data:image/jpeg;base64,${im[1]}">`); await p.waitForTimeout(400);
    const j = (await p.screenshot({ type: 'jpeg', quality: 45 })).toString('base64'); for (let k = 0; k < j.length; k += 4000) { console.log('CAPTURA:' + j.slice(k, k + 4000)); await new Promise(r => setTimeout(r, 5)); } await b.close();
})().catch(e => { console.log('FALLA ' + e.message.split('\n').slice(0, 6).join(' | ')); process.exit(1); });

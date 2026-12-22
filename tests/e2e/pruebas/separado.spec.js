const path = require('path');
const { test, expect } = require('../ayuda');
test.use({ storageState: path.join(__dirname, '..', '.sesion-dueno.json') });
test.beforeEach(async ({ page }) => { await page.addInitScript(() => document.addEventListener('DOMContentLoaded', () => { const c = document.createElement('style'); c.textContent = '#lpGuia{display:none!important}'; document.head.appendChild(c); })); });
const vista = (page, sel) => page.locator(`${sel} + [data-dinero-vista]`).first();
const foto = (page, info, n) => page.screenshot({ path: `informe-fotos/${info.project.name}-${n}.png`, fullPage: true });

test('venta que era un separado', async ({ page }, info) => {
  const n = info.project.name;
  await page.goto('/pos/ventas?q=' + encodeURIComponent('Cliente ' + n));
  await page.locator('a[title^="Corregir venta"]').first().click();
  await expect(page.locator('#modoVenta')).toBeVisible();
  await expect(page.locator('#modoSeparado')).toBeHidden();
  await page.getByRole('button', { name: 'Fue un separado' }).click();
  await expect(page.locator('#modoVenta')).toBeHidden();
  await expect(page.locator('#asTotal')).toHaveText(/100\.000/);
  await vista(page, '.as-ab').fill('150000');
  await expect(page.locator('#asMal')).toBeVisible();
  await expect(page.locator('#asBtn')).toBeDisabled();
  await vista(page, '.as-ab').fill('20000');
  await expect(page.locator('#asFalta')).toHaveText(/80\.000/);
  await page.fill('#asTel', '300 123 4567');
  const ancho = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(ancho).toBeLessThanOrEqual(1);
  await foto(page, info, '1-formulario');
  await page.locator('#asBtn').click();
  await page.locator('.lpx-ov.on .lpx-si').click();
  await page.waitForURL(/\/separados\/\d+/);
  await expect(page.locator('body')).toContainText('quedó cuadrada');
  await foto(page, info, '2-separado');
  await page.goto('/pos/ventas?q=' + encodeURIComponent('Cliente ' + n));
  await expect(page.locator('body')).toContainText('Pasó a separado SEP-');
  await foto(page, info, '3-ventas');
});

test('corregir precio sigue funcionando', async ({ page }, info) => {
  test.skip(info.project.name !== 'Android');
  await page.goto('/pos/ventas?q=' + encodeURIComponent('Cliente Precio'));
  await page.locator('a[title^="Corregir venta"]').first().click();
  await page.locator('.cp').first().fill('130000');
  await page.locator('#modoVenta input[name=motivo]').fill('precio mal digitado');
  await page.locator('#modoVenta button.btn-primary').click();
  await page.locator('.lpx-ov.on .lpx-si').click();
  await page.waitForURL(/\/pos\/ventas/);
  await expect(page.locator('body')).toContainText('110.000');
});

test('anular abono de un separado cancelado', async ({ page }, info) => {
  await page.goto('/separados?ver=todos&q=' + encodeURIComponent('Anular ' + info.project.name));
  await page.locator('a[href*="/separados/"]', { hasText: 'Anular ' + info.project.name }).first().click();
  await page.locator('button[title^="Anular abono"]').click();
  await page.locator('.lpx-ov.on .lpx-si').click();
  await expect(page.locator('body')).toContainText('quedó cuadrada');
  await expect(page.locator('button[title^="Anular abono"]')).toHaveCount(0);
  await foto(page, info, '4-abono-anulado');
});

test('anular devolución hecha por error', async ({ page }, info) => {
  const casos = info.project.name === 'Android' ? ['Dev Android', 'Reem Android'] : ['Dev ' + info.project.name];
  for (const n of casos) {
    await page.goto('/pos/ventas?q=' + encodeURIComponent(n));
    await page.locator('a[title^="Corregir venta"]').first().click();
    await expect(page.locator('body')).toContainText('ya tiene devoluciones');
    await page.getByRole('button', { name: 'Anular devolución' }).click();
    await page.locator('.lpx-ov.on .lpx-si').click();
    await page.waitForURL(/\/pos\/ventas(\?|$)/);
    await expect(page.locator('body')).toContainText('anulada: la venta queda como estaba');
    if (n.startsWith('Reem')) await expect(page.locator('body')).toContainText('quedó cuadrada');
    await page.goto('/pos/ventas?q=' + encodeURIComponent(n));
    await page.locator('a[title^="Corregir venta"]').first().click();
    await expect(page.locator('#modoVenta')).toBeVisible();
  }
  await page.goto('/pos/ventas?q=Usada');
  await page.locator('a[title^="Corregir venta"]').first().click();
  await expect(page.locator('body')).toContainText('ya usó el saldo a favor');
  await expect(page.getByRole('button', { name: 'Anular devolución' })).toHaveCount(0);
});

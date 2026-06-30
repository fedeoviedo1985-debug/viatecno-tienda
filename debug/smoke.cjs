// Smoke headless de la UI en un navegador real (Chrome del sistema vía puppeteer-core).
// Recorre editar → buscador → preview Tango y verifica que TODO funcione, con screenshot.
// Es la "herramienta de debug" del proyecto: usar SIEMPRE junto con `php artisan test`
// para auto-verificar antes de dar algo por hecho (no hacer probar a mano).
//
// Uso:
//   1) php artisan db:seed --class=DebugDataSeeder   (crea datos + debug/ids.json)
//   2) php artisan serve --port=8093                 (en otra consola)
//   3) node debug/smoke.cjs
//
// Requiere: DEBUG_LOGIN_KEY seteada en .env (el seeder la copia a debug/ids.json).

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ids = JSON.parse(fs.readFileSync(path.join(__dirname, 'ids.json'), 'utf8'));
const { base, key, userId, pedidoId } = ids;

let fallos = 0;
const ok = (cond, msg) => { if (!cond) fallos++; console.log((cond ? '✅' : '❌') + ' ' + msg); };
const loginTo = (to) => `${base}/__debug-login?k=${encodeURIComponent(key)}&u=${userId}&to=${encodeURIComponent(to)}`;

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();
  const errores = [];
  page.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });

  // 1) Editar / armar + buscador en vivo
  await page.goto(loginTo(`/gestion/pedido/${pedidoId}/editar`), { waitUntil: 'networkidle2' });
  ok(page.url().includes(`/pedido/${pedidoId}/editar`), 'entra a Editar/armar');
  const input = await page.$('input[type="text"][autocomplete="off"]');
  ok(!!input, 'input del buscador presente');
  if (input) {
    await input.click();
    await page.keyboard.type('A06', { delay: 80 });
    await new Promise((r) => setTimeout(r, 2000));
    const n = await page.evaluate(() => [...document.querySelectorAll('button')].filter(b => (b.getAttribute('wire:click') || '').startsWith('agregar')).length);
    ok(n > 0, `buscador en vivo muestra ${n} resultados (preview flotante)`);
  }

  // 2) Preview de subida a Tango
  await page.goto(`${base}/gestion/pedido/${pedidoId}/tango`, { waitUntil: 'networkidle2' });
  await page.evaluate(() => document.querySelectorAll('details').forEach(d => (d.open = true)));
  const t = await page.evaluate(() => document.body.innerText);
  ok(t.includes('MARCAS_TECNOLOGIA_SRL.dbo.GVA21'), 'preview: GVA21 en MARCAS');
  ok(t.includes('TECNOCEL.dbo.GVA21'), 'preview: GVA21 en TECNOCEL (split → 2 bases)');
  ok(t.includes('GVA03'), 'preview: renglones GVA03');
  ok(t.includes('asigna Tango'), 'preview: número como placeholder');
  ok(!t.includes('0000000000000'), 'preview: sin ceros crudos del placeholder');

  await page.screenshot({ path: path.join(__dirname, 'last-smoke.png'), fullPage: true });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ SMOKE OK' : `\n❌ SMOKE con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

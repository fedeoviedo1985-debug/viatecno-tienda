// Smoke headless de la BIBLIOTECA DE FOTOS POR COLOR en Pedido Rápido.
// Verifica en Chrome real que una foto de la biblioteca (sin foto propia del
// artículo) se muestra en el modelo y ROTA al elegir un color (hover/click).
//
// Uso:
//   1) php artisan db:seed --class=DebugDataSeeder         (deja debug/ids.json)
//   2) php artisan db:seed --class=DebugBibliotecaSeeder   (modelo + fotos de biblioteca)
//   3) php artisan serve --port=8093                       (otra consola)
//   4) node debug/biblioteca-fotos.cjs

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ids = JSON.parse(fs.readFileSync(path.join(__dirname, 'ids.json'), 'utf8'));
const { base, key, cliente } = ids;

let fallos = 0;
const ok = (cond, msg) => { if (!cond) fallos++; console.log((cond ? '✅' : '❌') + ' ' + msg); };

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();
  const errores = [];
  page.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });

  // Login como CLIENTE web (Pedido Rápido muestra colores solo logueado) y voy a la familia.
  const to = '/pedido-rapido/silicon-case';
  const url = `${base}/__debug-login?k=${encodeURIComponent(key)}&guard=web&u=${cliente}&to=${encodeURIComponent(to)}`;
  await page.goto(url, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 800)); // Alpine init

  ok(page.url().includes('/pedido-rapido/'), 'entra a Pedido Rápido logueado');

  const r = await page.evaluate(async () => {
    const sleep = (ms) => new Promise((res) => setTimeout(res, ms));
    const img = [...document.querySelectorAll('img')].find((i) => /dbgfoto/i.test(i.src));
    if (!img) return { error: 'no se encontró el modelo de prueba con foto de biblioteca' };
    const card = img.closest('[x-data]');
    const swatch = (titulo) => [...card.querySelectorAll('[title]')].find((e) => e.getAttribute('title') === titulo);

    const srcInicial = img.src;
    swatch('Negro')?.dispatchEvent(new MouseEvent('mouseenter', { bubbles: true }));
    await sleep(250);
    const srcHoverNegro = img.src;
    swatch('Blanco')?.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await sleep(250);
    const srcClickBlanco = img.src;

    return {
      srcInicial, srcHoverNegro, srcClickBlanco,
      tieneNegro: !!swatch('Negro'), tieneBlanco: !!swatch('Blanco'),
    };
  });

  if (r.error) {
    ok(false, r.error);
  } else {
    ok(r.tieneNegro && r.tieneBlanco, 'swatches Negro y Blanco presentes');
    ok(/dbgfoto-(negro|blanco)/i.test(r.srcInicial), `imagen inicial sale de la biblioteca (${r.srcInicial.split('/').pop()})`);
    ok(/dbgfoto-negro/i.test(r.srcHoverNegro), `hover Negro → foto de biblioteca del negro (${r.srcHoverNegro.split('/').pop()})`);
    ok(/dbgfoto-blanco/i.test(r.srcClickBlanco), `click Blanco → foto de biblioteca del blanco (${r.srcClickBlanco.split('/').pop()})`);
  }

  await page.screenshot({ path: path.join(__dirname, 'last-biblioteca.png'), fullPage: false });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ BIBLIOTECA OK' : `\n❌ BIBLIOTECA con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

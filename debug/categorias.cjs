// Smoke de las PREVISUALIZACIONES DE CATEGORÍA del home: cada tile muestra una foto
// real de un producto de esa categoría (si hay) o un tile diseñado (degradado + ícono).
// Corre contra el sitio EN VIVO (no necesita login).
//   node debug/categorias.cjs   (usa http://127.0.0.1:8080)

const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = process.env.BASE || 'http://127.0.0.1:8080';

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

  await page.goto(`${BASE}/`, { waitUntil: 'networkidle2' });

  const r = await page.evaluate(() => {
    const h = [...document.querySelectorAll('h2')].find((e) => /Explor[áa] por categor/i.test(e.textContent));
    if (!h) return { error: 'no se encontró la sección de categorías' };
    const sec = h.closest('section');
    const tiles = [...sec.querySelectorAll('a[href*="categoria="]')];
    const conFoto = tiles.filter((t) => t.querySelector('img')).length;
    const labels = tiles.map((t) => t.textContent.trim().split('\n')[0].trim()).filter(Boolean);
    return { total: tiles.length, conFoto, labels };
  });

  if (r.error) {
    ok(false, r.error);
  } else {
    ok(r.total >= 6, `hay ${r.total} tiles de categoría (${r.labels.join(', ')})`);
    ok(r.conFoto >= 1, `al menos una categoría muestra foto real de producto (${r.conFoto}/${r.total} con foto)`);
  }

  // Captura de la sección para revisión visual.
  await page.evaluate(() => {
    const h = [...document.querySelectorAll('h2')].find((e) => /Explor[áa] por categor/i.test(e.textContent));
    h?.scrollIntoView({ block: 'start' });
  });
  await new Promise((res) => setTimeout(res, 400));
  await page.screenshot({ path: path.join(__dirname, 'last-categorias.png') });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ CATEGORÍAS OK' : `\n❌ CATEGORÍAS con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

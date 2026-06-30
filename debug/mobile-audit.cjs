// Auditoría MOBILE de las pantallas internas (logueado como cliente). Para cada
// página: status, DESBORDE horizontal (scrollWidth > ancho), errores de consola y
// captura. El desborde horizontal es el síntoma #1 de algo roto en celular.
//   node debug/mobile-audit.cjs

const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const W = 390;

const PAGINAS = [
  ['home', '/'],
  ['catalogo', '/productos'],
  ['carrito', '/carrito'],
  ['cuenta', '/mi-cuenta'],
  ['mis-pedidos', '/mis-pedidos'],
  ['mis-comprobantes', '/mis-comprobantes'],
];

let fallos = 0;
const ok = (c, m) => { if (!c) fallos++; console.log((c ? '✅' : '❌') + ' ' + m); };

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: W, height: 844, isMobile: true, hasTouch: true },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();

  // Login
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle2' });
  await page.type('#codigo', '99999');
  await page.type('#password', 'prueba1234');
  await new Promise((r) => setTimeout(r, 300));
  await Promise.all([page.click('button[type=submit]'), page.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {})]);
  ok(!/\/login$/.test(page.url()), 'login del cliente OK');

  for (const [nombre, ruta] of PAGINAS) {
    const errores = [];
    const onErr = (m) => { if (m.type() === 'error') errores.push(m.text()); };
    page.on('console', onErr);
    let status = 0;
    try {
      const resp = await page.goto(`${BASE}${ruta}`, { waitUntil: 'networkidle2', timeout: 20000 });
      status = resp ? resp.status() : 0;
    } catch (e) { /* timeout */ }
    await new Promise((r) => setTimeout(r, 500));

    const m = await page.evaluate(() => ({
      sw: document.documentElement.scrollWidth,
      iw: window.innerWidth,
      // el elemento más ancho que desborda (para diagnosticar)
      culpable: (() => {
        const w = window.innerWidth;
        let peor = null, max = w;
        document.querySelectorAll('*').forEach((el) => {
          const r = el.getBoundingClientRect();
          if (r.right > max + 1) { max = r.right; peor = el; }
        });
        if (!peor) return null;
        return (peor.tagName + '.' + [...peor.classList].slice(0, 3).join('.')).slice(0, 70) + ` (right=${Math.round(max)})`;
      })(),
    }));
    const desborda = m.sw > m.iw + 2;
    page.off('console', onErr);

    ok(status === 200, `${nombre}: HTTP ${status}`);
    ok(!desborda, `${nombre}: sin desborde horizontal (${m.sw} vs ${m.iw}px)` + (desborda ? ` → culpable: ${m.culpable}` : ''));
    if (errores.length) ok(false, `${nombre}: errores consola → ${JSON.stringify(errores.slice(0, 2))}`);

    await page.screenshot({ path: path.join(__dirname, `m-${nombre}.png`) });
  }

  await browser.close();
  console.log(fallos === 0 ? '\n✅ AUDIT MOBILE OK' : `\n⚠️ AUDIT con ${fallos} observación(es)`);
  process.exit(0);
})();

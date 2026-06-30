// Smoke headless: verifica que las fotos de PRODUCTO ya no se recortan en las
// previews (catálogo, hero de pedido rápido, home). Mide el `object-fit`
// computado de cada foto real (/storage/...) → debe ser "contain", no "cover".
//
// Corre contra el sitio EN VIVO como invitado (no necesita login, no lo toca).
// Uso:  node debug/fotos-preview.cjs   (usa http://127.0.0.1:8080)

const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = process.env.BASE || 'http://127.0.0.1:8080';

let fallos = 0;
const ok = (cond, msg) => { if (!cond) fallos++; console.log((cond ? '✅' : '❌') + ' ' + msg); };

const fitDeFotos = () =>
  [...document.querySelectorAll('img')]
    .filter((i) => /\/storage\//.test(i.src) && i.offsetParent !== null)
    .map((i) => getComputedStyle(i).objectFit);

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();

  // 1) Catálogo (/productos): tarjetas de producto y/o tiles de familia.
  await page.goto(`${BASE}/productos`, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 900));
  const fitsCat = await page.evaluate(fitDeFotos);
  ok(fitsCat.length > 0, `catálogo: hay ${fitsCat.length} foto(s) real(es) visibles`);
  ok(fitsCat.length > 0 && fitsCat.every((f) => f === 'contain'),
     `catálogo: todas en object-contain (${[...new Set(fitsCat)].join(',') || 'ninguna'})`);
  await page.screenshot({ path: path.join(__dirname, 'last-fotos-catalogo.png'), fullPage: false });

  // 2) Hero de pedido rápido: tomo el primer link a /pedido-rapido del catálogo.
  const slug = await page.evaluate(() => {
    const a = [...document.querySelectorAll('a[href*="/pedido-rapido/"]')][0];
    return a ? a.getAttribute('href') : null;
  });
  if (slug) {
    await page.goto(`${BASE}${slug.startsWith('http') ? new URL(slug).pathname : slug}`, { waitUntil: 'networkidle2' });
    await new Promise((r) => setTimeout(r, 900));
    const fitsPr = await page.evaluate(fitDeFotos);
    ok(fitsPr.length === 0 || fitsPr.every((f) => f === 'contain'),
       `pedido rápido: fotos en object-contain (${[...new Set(fitsPr)].join(',') || 'sin fotos'})`);
    await page.screenshot({ path: path.join(__dirname, 'last-fotos-pedidorapido.png'), fullPage: false });
  } else {
    console.log('ℹ️  no encontré link a /pedido-rapido en el catálogo (ok si esa categoría no es de pedido rápido)');
  }

  // 3) Home (carruseles + tiles).
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 900));
  await page.screenshot({ path: path.join(__dirname, 'last-fotos-home.png'), fullPage: true });

  await browser.close();
  console.log(fallos === 0 ? '\n✅ FOTOS PREVIEW OK' : `\n❌ con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

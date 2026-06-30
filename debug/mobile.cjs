// Smoke MOBILE de la tienda: loguea un cliente de prueba en viewport de celular y
// verifica que el menú de cuenta (icono) abra y muestre el nombre + accesos
// (Mi cuenta corriente, Mis pedidos...). Corre contra el sitio en vivo.
//   node debug/mobile.cjs

const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = process.env.BASE || 'http://127.0.0.1:8080';

let fallos = 0;
const ok = (c, m) => { if (!c) fallos++; console.log((c ? '✅' : '❌') + ' ' + m); };

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 390, height: 844, isMobile: true, hasTouch: true },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();
  const errores = [];
  page.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });

  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle2' });
  await page.type('#codigo', '99999');
  await page.type('#password', 'prueba1234');
  await new Promise((r) => setTimeout(r, 400));
  await Promise.all([
    page.click('button[type=submit]'),
    page.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {}),
  ]);
  await new Promise((r) => setTimeout(r, 800));

  const url = page.url();
  ok(!/\/login$/.test(url), `logueó (quedó en ${url.replace(BASE, '')})`);

  // El botón de cuenta mobile (icono) tiene aria-label="Mi cuenta".
  const btn = await page.$('[aria-label="Mi cuenta"]');
  ok(!!btn, 'aparece el botón de cuenta en mobile');

  const r = await page.evaluate(async () => {
    const sleep = (ms) => new Promise((res) => setTimeout(res, ms));
    const visible = (txt) => [...document.querySelectorAll('a,p,span')]
      .some((e) => e.offsetParent !== null && e.textContent.trim() === txt);

    const antes = visible('Mi cuenta corriente');
    document.querySelector('[aria-label="Mi cuenta"]')?.click();
    await sleep(350);
    const despues = visible('Mi cuenta corriente');
    const verPedidos = visible('Mis pedidos');
    // ¿se ve algún nombre de cliente? (el header del menú)
    const hayNombre = [...document.querySelectorAll('p.font-semibold')]
      .some((e) => e.offsetParent !== null && e.textContent.trim().length > 0);
    return { antes, despues, verPedidos, hayNombre };
  });

  ok(!r.antes, 'el menú está cerrado al inicio');
  ok(r.despues, 'al tocar el icono se abre y se ve "Mi cuenta corriente"');
  ok(r.verPedidos, 'se ve "Mis pedidos"');
  ok(r.hayNombre, 'se ve quién sos (nombre del cliente)');

  await page.screenshot({ path: path.join(__dirname, 'last-mobile.png') });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores.slice(0, 3)) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ MOBILE OK' : `\n❌ MOBILE con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

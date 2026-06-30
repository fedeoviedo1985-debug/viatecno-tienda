// Smoke headless del ZOOM estilo Mercado Libre en la foto del catálogo.
// Verifica en Chrome real que al clickear una foto de producto se abre el visor
// global y que al acercar (+) la imagen escala de verdad.
//
// Corre contra el sitio EN VIVO (no necesita login: el invitado ya ve las fotos).
// Uso:
//   node debug/zoom.cjs            (usa http://127.0.0.1:8080)
//   BASE=http://otro:puerto node debug/zoom.cjs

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

  await page.goto(`${BASE}/productos`, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 900)); // Alpine init

  const r = await page.evaluate(async () => {
    const sleep = (ms) => new Promise((res) => setTimeout(res, ms));
    const escala = (el) => {
      const t = getComputedStyle(el).transform;
      if (!t || t === 'none') return 1;
      const m = t.match(/matrix\(([^)]+)\)/);
      return m ? parseFloat(m[1].split(',')[0]) : 1;
    };

    // Una foto real de producto dentro de una tarjeta del catálogo (.group).
    const img = [...document.querySelectorAll('.group img')].find((i) => /\/storage\//.test(i.src));
    if (!img) return { error: 'no se encontró ninguna tarjeta con foto real en /productos' };
    const srcCard = img.src;

    img.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await sleep(350);

    const visor = document.querySelector('[x-data="zoomViewer"]');
    const abierto = visor && getComputedStyle(visor).display !== 'none';
    const visorImg = visor ? visor.querySelector('img') : null;
    const srcVisor = visorImg ? visorImg.src : '';
    const escalaInicial = visorImg ? escala(visorImg) : 0;

    // Acercar con el botón "+".
    const masBtn = visor ? [...visor.querySelectorAll('[aria-label="Acercar"]')][0] : null;
    if (masBtn) { masBtn.click(); masBtn.click(); }
    await sleep(300);
    const escalaZoom = visorImg ? escala(visorImg) : 0;

    return { srcCard, abierto, srcVisor, escalaInicial, escalaZoom };
  });

  if (r.error) {
    ok(false, r.error);
  } else {
    ok(r.abierto, 'el visor de zoom se abre al clickear la foto');
    ok(r.srcVisor === r.srcCard, `el visor muestra la misma foto de la tarjeta (${r.srcVisor.split('/').pop()})`);
    ok(Math.abs(r.escalaInicial - 1) < 0.05, `arranca ajustado a pantalla (escala ${r.escalaInicial.toFixed(2)})`);
    ok(r.escalaZoom > r.escalaInicial + 0.3, `el botón + acerca de verdad (escala ${r.escalaInicial.toFixed(2)} → ${r.escalaZoom.toFixed(2)})`);
  }

  await page.screenshot({ path: path.join(__dirname, 'last-zoom.png'), fullPage: false });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ ZOOM OK' : `\n❌ ZOOM con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

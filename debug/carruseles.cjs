// Smoke headless del AUTO-SCROLL de los carruseles de la home.
// Verifica en Chrome real que un carrusel que desborda se desliza solo cada pocos
// segundos, y que al pasar el mouse por encima SE PAUSA (no pisa al usuario).
//
// Corre contra el sitio EN VIVO como invitado (no necesita login).
// Uso:  node debug/carruseles.cjs   (usa http://127.0.0.1:8080)

const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE = process.env.BASE || 'http://127.0.0.1:8080';

let fallos = 0;
const ok = (cond, msg) => { if (!cond) fallos++; console.log((cond ? '✅' : '❌') + ' ' + msg); };
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();
  // NO forzamos prefers-reduced-motion: el auto-scroll ya NO se gatea por accesibilidad
  // (Lucas lo pidió siempre activo). Chrome headless reporta 'reduce' por defecto, así
  // que esto además prueba que se mueve aun con "reducir movimiento" activo (caso de Lucas).
  const errores = [];
  page.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });

  await page.goto(`${BASE}/`, { waitUntil: 'networkidle2' });
  await sleep(1000); // Alpine init

  // Primer carrusel que realmente desborda (tiene scroll horizontal disponible).
  const sel = 'div[data-carrusel]';
  const idx = await page.evaluate((sel) => {
    const tracks = [...document.querySelectorAll(sel)];
    return tracks.findIndex((t) => t.scrollWidth - t.clientWidth > 20);
  }, sel);

  ok(idx >= 0, `hay al menos un carrusel que desborda (índice ${idx})`);
  if (idx < 0) { await browser.close(); process.exit(fallos ? 1 : 0); }

  const track = (await page.$$(sel))[idx];
  const left = () => page.evaluate((el) => el.scrollLeft, track);

  // 1) Se desliza solo y de forma CONTINUA: muestreo cada 200ms y verifico que los
  //    pasos sean chicos (no saltos de una tarjeta entera = lo que se veía "por fotogramas").
  const muestras = [];
  for (let i = 0; i < 12; i++) { muestras.push(await left()); await sleep(200); }
  const total = muestras[muestras.length - 1] - muestras[0];
  let maxPaso = 0;
  for (let i = 1; i < muestras.length; i++) maxPaso = Math.max(maxPaso, Math.abs(muestras[i] - muestras[i - 1]));
  ok(total > 10, `se deslizó solo: +${total}px en ~2,4s`);
  ok(maxPaso < 30, `desplazamiento continuo: paso máx ${maxPaso}px entre muestras (sin saltos de tarjeta)`);

  // 2) Se pausa al pasar el mouse: hover() lo trae a la vista y posiciona el cursor
  //    encima; esperamos otro tick → no debe moverse.
  await track.hover();
  await sleep(300);
  const y0 = await left();
  await sleep(4500);
  const y1 = await left();
  ok(Math.abs(y1 - y0) <= 4, `pausado bajo el mouse: scrollLeft ${y0} → ${y1}`);

  ok(errores.length === 0, `sin errores de consola${errores.length ? ': ' + errores.join(' | ') : ''}`);

  console.log(fallos ? `\n❌ ${fallos} fallo(s)` : '\n✅ carrusel auto-scroll OK');
  await browser.close();
  process.exit(fallos ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });

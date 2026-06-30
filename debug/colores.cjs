// Smoke headless de la ROTACIÓN DE FOTO POR COLOR en la tarjeta del catálogo.
// Verifica en Chrome real que al pasar el mouse (hover) o clickear un swatch de
// color, la imagen del producto cambia a la foto de ese color.
//
// Uso:
//   1) php artisan db:seed --class=DebugColoresSeeder   (grupo con 2 colores + fotos)
//   2) php artisan serve --port=8093                    (en otra consola)
//   3) node debug/colores.cjs
//
// Requiere debug/ids.json (lo deja DebugDataSeeder) para tomar la base.

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ids = JSON.parse(fs.readFileSync(path.join(__dirname, 'ids.json'), 'utf8'));
const base = ids.base;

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

  // Catálogo filtrado por el texto del producto de prueba (queda solo en pág 1).
  await page.goto(`${base}/productos?q=${encodeURIComponent('AURICULAR DEBUG COLOR')}`, { waitUntil: 'networkidle2' });
  await new Promise((r) => setTimeout(r, 800)); // Alpine init

  const r = await page.evaluate(async () => {
    const sleep = (ms) => new Promise((res) => setTimeout(res, ms));
    // La foto aparece también en el autocompletado del header (sin ancestro .group);
    // se toma la de la TARJETA del catálogo (dentro de .group).
    const img = [...document.querySelectorAll('img')].find((i) => /DBGCOL/i.test(i.src) && i.closest('.group'));
    if (!img) return { error: 'no se encontró la tarjeta de prueba' };
    const card = img.closest('.group');
    const swatch = (titulo) => [...card.querySelectorAll('[title]')].find((e) => e.getAttribute('title') === titulo);

    const srcInicial = img.src;
    // Hover en Blanco → debe mostrar la foto de DBGCOL2.
    swatch('Blanco')?.dispatchEvent(new MouseEvent('mouseenter', { bubbles: true }));
    await sleep(250);
    const srcHoverBlanco = img.src;
    // Click en Negro → debe volver a la foto de DBGCOL1.
    swatch('Negro')?.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    await sleep(250);
    const srcClickNegro = img.src;

    return {
      srcInicial, srcHoverBlanco, srcClickNegro,
      tieneNegro: !!swatch('Negro'), tieneBlanco: !!swatch('Blanco'),
    };
  });

  if (r.error) {
    ok(false, r.error);
  } else {
    ok(r.tieneNegro && r.tieneBlanco, 'swatches Negro y Blanco presentes en la tarjeta');
    ok(/DBGCOL[12]/i.test(r.srcInicial), `imagen inicial es una foto de color (${r.srcInicial.split('/').pop()})`);
    ok(/DBGCOL2/i.test(r.srcHoverBlanco), `hover Blanco → rota a la foto del blanco (${r.srcHoverBlanco.split('/').pop()})`);
    ok(/DBGCOL1/i.test(r.srcClickNegro), `click Negro → rota a la foto del negro (${r.srcClickNegro.split('/').pop()})`);
  }

  await page.screenshot({ path: path.join(__dirname, 'last-colores.png'), fullPage: false });
  ok(errores.length === 0, 'sin errores de consola' + (errores.length ? ': ' + JSON.stringify(errores) : ''));

  await browser.close();
  console.log(fallos === 0 ? '\n✅ COLORES OK' : `\n❌ COLORES con ${fallos} fallo(s)`);
  process.exit(fallos === 0 ? 0 : 1);
})();

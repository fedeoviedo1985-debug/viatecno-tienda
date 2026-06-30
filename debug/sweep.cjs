// Sweep headless EXHAUSTIVO: recorre todas las páginas por cada rol y verifica
// carga (200), aislamiento por rol (403/redirect donde no corresponde) y errores
// de servidor/consola. Complementa a `php artisan test`.
//
// Uso:
//   php artisan db:seed --class=DebugDataSeeder
//   php artisan serve --port=8093     (otra consola)
//   node debug/sweep.cjs
//
// Las descargas (excel/plantilla/pdf) NO se barren acá (son archivos, van por tests).

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ids = JSON.parse(fs.readFileSync(path.join(__dirname, 'ids.json'), 'utf8'));
const { base, key } = ids;
const P = ids.pedidoId, COD = ids.codClient;

const ERROR_MARKERS = ['Whoops', 'Internal Server Error', 'SQLSTATE', 'Class \\"', 'Symfony\\Component', 'syntax error', 'Undefined ', 'Call to '];

// expect: 'ok' (debe cargar 200) | 'block' (403 o redirigido fuera).
const ROLES = {
  'PUBLICO': { guard: null, rutas: [
    ['/', 'ok'], ['/productos', 'ok'], ['/productos?q=samsung%20a06', 'ok'],
    ['/login', 'ok'], ['/gestion/login', 'ok'], ['/pedido-rapido/vidrios', 'ok'],
    ['/gestion/dashboard', 'block'], ['/mis-pedidos', 'block'],
  ] },
  'CLIENTE': { guard: 'web', u: ids.cliente, rutas: [
    ['/', 'ok'], ['/productos', 'ok'], ['/carrito', 'ok'], ['/mis-pedidos', 'ok'],
    ['/mis-comprobantes', 'ok'], ['/mi-cuenta', 'ok'], ['/datos-de-pago', 'ok'],
    ['/devoluciones', 'ok'], ['/sugerir', 'ok'],
    ['/gestion/dashboard', 'block'], ['/gestion/pedidos', 'block'],
  ] },
  'DEV': { guard: 'staff', u: ids.dev, rutas: [
    ['/gestion', 'ok'], ['/gestion/dashboard', 'ok'], ['/gestion/informes', 'ok'],
    ['/gestion/analisis', 'ok'], ['/gestion/comisiones', 'ok'], ['/gestion/cupones', 'ok'],
    ['/gestion/changelog', 'ok'], ['/gestion/clientes', 'ok'], ['/gestion/pedidos', 'ok'],
    ['/gestion/mis-ventas', 'ok'], ['/gestion/transferencias', 'ok'], ['/gestion/sugerencias', 'ok'],
    ['/gestion/rmas', 'ok'], ['/gestion/productos', 'ok'], ['/gestion/costos', 'ok'],
    ['/gestion/contenido', 'ok'], ['/gestion/banners', 'ok'], ['/gestion/personal', 'ok'],
    [`/gestion/cuenta/${COD}`, 'ok'], [`/gestion/pedido/${P}/editar`, 'ok'], [`/gestion/pedido/${P}/tango`, 'ok'],
    ['/gestion/ganancias', 'block'],   // ganancias es solo CEO
  ] },
  'CEO': { guard: 'staff', u: ids.ceo, rutas: [
    ['/gestion/dashboard', 'ok'], ['/gestion/informes', 'ok'], ['/gestion/analisis', 'ok'],
    ['/gestion/comisiones', 'ok'], ['/gestion/cupones', 'ok'], ['/gestion/changelog', 'ok'],
    ['/gestion/clientes', 'ok'], ['/gestion/pedidos', 'ok'], ['/gestion/ganancias', 'ok'],
    ['/gestion/productos', 'block'], ['/gestion/costos', 'block'], ['/gestion/contenido', 'block'],
    ['/gestion/banners', 'block'], ['/gestion/personal', 'block'],
  ] },
  'VENDEDOR': { guard: 'staff', u: ids.vendedor, rutas: [
    ['/gestion/mis-ventas', 'ok'], ['/gestion/pedidos', 'ok'], ['/gestion/clientes', 'ok'],
    ['/gestion/transferencias', 'ok'], ['/gestion/sugerencias', 'ok'], ['/gestion/rmas', 'ok'],
    ['/gestion/dashboard', 'block'], ['/gestion/informes', 'block'], ['/gestion/comisiones', 'block'],
    ['/gestion/ganancias', 'block'], ['/gestion/productos', 'block'], ['/gestion/personal', 'block'],
  ] },
};

(async () => {
  const browser = await puppeteer.launch({
    executablePath: CHROME, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });

  let total = 0, fallos = 0;
  for (const [rol, cfg] of Object.entries(ROLES)) {
    const page = await browser.newPage();
    if (cfg.guard) {
      await page.goto(`${base}/__debug-login?k=${encodeURIComponent(key)}&guard=${cfg.guard}&u=${cfg.u}&to=/`, { waitUntil: 'networkidle2' });
    } else {
      await page.deleteCookie(...(await page.cookies()));   // público: sin sesión
    }
    console.log(`\n=== ${rol} ===`);
    for (const [ruta, expect] of cfg.rutas) {
      total++;
      const errs = [];
      const onErr = (m) => { if (m.type() === 'error') errs.push(m.text()); };
      page.on('console', onErr);
      let status = 0, finalPath = '', bodyBad = false;
      try {
        const resp = await page.goto(base + ruta, { waitUntil: 'networkidle2', timeout: 20000 });
        status = resp ? resp.status() : 0;
        finalPath = new URL(page.url()).pathname + new URL(page.url()).search;
        const body = await page.evaluate(() => document.body ? document.body.innerText : '');
        bodyBad = ERROR_MARKERS.some((m) => body.includes(m.replace('\\"', '"')));
      } catch (e) { status = -1; finalPath = 'ERROR:' + e.message.slice(0, 40); }
      page.off('console', onErr);

      const reqPath = ruta;
      let pass;
      if (bodyBad || status >= 500 || status === -1) pass = false;
      else if (expect === 'ok') pass = status === 200;
      else pass = status === 403 || finalPath !== reqPath;   // block: 403 o redirigido fuera

      if (!pass) fallos++;
      const tag = expect === 'block' ? '[bloqueo]' : '';
      console.log(`  ${pass ? '✅' : '❌'} ${ruta} ${tag} → ${status}${finalPath !== reqPath ? ' →' + finalPath : ''}${errs.length ? ' | JSerr:' + errs.length : ''}${bodyBad ? ' | ERROR EN BODY' : ''}`);
    }
    await page.close();
  }

  console.log(`\n${fallos === 0 ? '✅ SWEEP OK' : '❌ SWEEP: ' + fallos + ' fallo(s)'} (${total - fallos}/${total})`);
  await browser.close();
  process.exit(fallos === 0 ? 0 : 1);
})();

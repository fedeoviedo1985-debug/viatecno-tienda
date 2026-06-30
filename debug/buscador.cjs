// Diagnóstico de la BARRA DE BÚSQUEDA principal del catálogo, en Chrome y Brave.
// Tipea en el buscador del header (/productos) y observa el request de Livewire
// y si la grilla filtra. Objetivo: aislar si el problema es del código o de Brave.

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');

const ids = JSON.parse(fs.readFileSync(path.join(__dirname, 'ids.json'), 'utf8'));
const BASE = ids.base;

const BROWSERS = {
  Chrome: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  Brave: 'C:\\Users\\Tecno\\AppData\\Local\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
};

async function probar(label, exe) {
  if (!fs.existsSync(exe)) { console.log(`\n=== ${label}: no instalado, salteo ===`); return; }
  const browser = await puppeteer.launch({
    executablePath: exe, headless: 'new',
    defaultViewport: { width: 1280, height: 900 },
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  const page = await browser.newPage();
  const lw = [];
  const errs = [];
  page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text().slice(0, 120)); });
  page.on('response', async (r) => {
    if (r.url().includes('/livewire/update')) { try { lw.push({ s: r.status(), len: (await r.text()).length }); } catch { lw.push({ s: r.status() }); } }
  });
  page.on('requestfailed', (r) => { if (r.url().includes('/livewire')) lw.push({ FAILED: r.failure()?.errorText }); });

  console.log(`\n=== ${label} ===`);
  // Probamos en la HOME (no en el catálogo): ahí antes "no hacía nada".
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle2' });

  const sel = 'input[type="search"]';
  const input = await page.$(sel);
  if (!input) { console.log('  ❌ no encontró la barra de búsqueda (input[type=search])'); await browser.close(); return; }

  await input.click();
  await page.keyboard.type('a06', { delay: 100 });
  await new Promise((r) => setTimeout(r, 2500));
  const info = await page.evaluate(() => {
    const sug = [...document.querySelectorAll('button')].filter((b) => (b.getAttribute('wire:click') || '').startsWith('seleccionar'));
    const visibles = sug.filter((b) => b.offsetParent !== null);
    return { enDom: sug.length, visibles: visibles.length, primero: visibles[0]?.innerText.replace(/\s+/g, ' ').trim().slice(0, 50) || null };
  });

  console.log(`  Livewire POSTs al tipear: ${JSON.stringify(lw)}`);
  console.log(`  sugerencias en DOM: ${info.enDom} | VISIBLES: ${info.visibles} | primera: ${info.primero}`);
  console.log(`  errores consola: ${errs.length ? JSON.stringify(errs) : 'ninguno'}`);
  console.log(`  ${info.visibles > 0 ? '✅ el autocompletado aparece en la HOME' : '❌ no aparecen sugerencias visibles'}`);

  await browser.close();
}

(async () => {
  for (const [label, exe] of Object.entries(BROWSERS)) await probar(label, exe);
})();

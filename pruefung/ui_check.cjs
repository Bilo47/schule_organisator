// Klickt die Oberfläche durch, macht Bildschirmfotos und prüft Barrierefreiheit mit axe-core.
const { chromium } = require('playwright');
const fs = require('fs');
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js', { paths: ['/tmp/lt'] }), 'utf8');
(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const logs = [];
  page.on('console', m => { if (m.type() === 'error') logs.push(m.text()); });
  page.on('pageerror', e => logs.push('pageerror ' + e.message));
  await page.goto('http://127.0.0.1:5173/');
  await page.waitForTimeout(2500);
  const ergebnis = {};
  for (const seite of ['Stundenplan', 'Vertretung', 'Klassenbuch', 'Abrechnung', 'Stammdaten']) {
    await page.getByRole('button', { name: seite, exact: true }).first().click();
    await page.waitForTimeout(1500);
    await page.screenshot({ path: `/tmp/shots/${seite}.png`, fullPage: true });
    await page.addScriptTag({ content: axeSrc });
    const r = await page.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'best-practice'] })).violations.map(v => ({ id: v.id, impact: v.impact, n: v.nodes.length, help: v.help, bsp: v.nodes[0].html.slice(0, 120) })));
    ergebnis[seite] = r;
    ergebnis[seite + '_text'] = (await page.locator('main').innerText()).slice(0, 600);
  }
  // Tastatur: erreicht Tab die Navigation, ist der Fokus sichtbar?
  await page.keyboard.press('Tab'); await page.keyboard.press('Tab');
  ergebnis.fokus = await page.evaluate(() => { const e = document.activeElement; const s = getComputedStyle(e); return { tag: e.tagName, text: e.innerText, outline: s.outlineStyle + ' ' + s.outlineWidth, boxShadow: s.boxShadow }; });
  // Mobil
  const mobil = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await mobil.goto('http://127.0.0.1:5173/'); await mobil.waitForTimeout(2500);
  await mobil.screenshot({ path: '/tmp/shots/mobil_stundenplan.png', fullPage: true });
  ergebnis.mobil_scrollbreite = await mobil.evaluate(() => document.documentElement.scrollWidth);
  ergebnis.konsole = logs;
  ergebnis.lang = await page.evaluate(() => document.documentElement.lang);
  ergebnis.title = await page.title();
  console.log(JSON.stringify(ergebnis, null, 1));
  await browser.close();
})();

// Ablauf: Vertretungsplan für einen Montag öffnen, Vorschlag übernehmen; Lehrkraft löschen ohne Rückfrage?
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1280, height: 900 }, locale: 'de-DE' });
  let dialog = false; p.on('dialog', d => { dialog = true; d.dismiss(); });
  await p.goto('http://127.0.0.1:5173/'); await p.waitForTimeout(2000);
  await p.getByRole('button', { name: 'Vertretung', exact: true }).click(); await p.waitForTimeout(800);
  await p.locator('input[type=date]').first().fill('2026-12-21'); await p.waitForTimeout(1500);
  await p.screenshot({ path: '/tmp/shots/vertretung_montag.png', fullPage: true });
  console.log((await p.locator('main').innerText()).slice(0, 900));
  await p.getByRole('button', { name: 'Stammdaten', exact: true }).click(); await p.waitForTimeout(800);
  await p.getByRole('button', { name: 'Räume', exact: true }).click(); await p.waitForTimeout(800);
  const vorher = await p.locator('tbody tr').count();
  await p.getByRole('button', { name: 'Löschen' }).last().click(); await p.waitForTimeout(1200);
  const nachher = await p.locator('tbody tr').count();
  console.log('Raum löschen: Rückfrage angezeigt =', dialog, ' Zeilen', vorher, '->', nachher);
  await b.close();
})();

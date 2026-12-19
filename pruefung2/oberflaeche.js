// Oberflächenprüfung mit echtem Keycloak-Login: jede Rolle, jede Seite, PC und Handy.
// Sammelt Konsolenfehler, fehlgeschlagene API-Aufrufe, horizontales Scrollen und Bilder.
const { chromium, devices } = require('playwright')
const ROLLEN = ['schuladmin', 'schulleitung', 'planer', 'sekretariat', 'lehrkraft', 'betreiber', 'schueler']
const ziel = process.argv[2] || 'http://localhost:5173'
const nur = process.argv[3]
;(async () => {
  const browser = await chromium.launch()
  const ergebnis = []
  for (const geraet of ['pc', 'handy']) {
    for (const rolle of ROLLEN.filter((r) => !nur || r === nur)) {
      const ctx = await browser.newContext(geraet === 'pc' ? { viewport: { width: 1440, height: 900 }, locale: 'de-DE' } : { ...devices['iPhone 13'], locale: 'de-DE' })
      const page = await ctx.newPage()
      const probleme = []
      page.on('console', (m) => m.type() === 'error' && probleme.push('Konsole: ' + m.text().slice(0, 160)))
      page.on('pageerror', (e) => probleme.push('JS-Fehler: ' + e.message.slice(0, 160)))
      page.on('response', (r) => { if (r.url().includes('/api/') && r.status() >= 400) probleme.push(`API ${r.status()} ${r.url().replace(/.*\/api/, '')}`) })
      await page.goto(ziel)
      await page.fill('#username', rolle)
      await page.fill('#password', 'test')
      await page.click('#kc-login')
      await page.waitForLoadState('networkidle')
      await page.waitForTimeout(800)
      const nav = await page.locator('nav.hauptnavigation button, nav.hauptnavigation a').allTextContents().catch(() => [])
      const seiten = nav.length ? nav : ['(eine Seite)']
      const ueberlauf = []
      for (let i = 0; i < seiten.length; i++) {
        if (nav.length) {
          // auf dem Handy ist die Navigation evtl. versteckt
          const knopf = page.locator('nav.hauptnavigation button, nav.hauptnavigation a').nth(i)
          if (await knopf.isVisible()) await knopf.click()
          else probleme.push(`Navigation "${seiten[i]}" nicht sichtbar`)
          await page.waitForLoadState('networkidle')
          await page.waitForTimeout(400)
        }
        const breite = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
        if (breite > 2) ueberlauf.push(`${seiten[i].trim()} (+${breite}px)`)
        await page.screenshot({ path: `bilder/${geraet}-${rolle}-${i}-${seiten[i].trim().replace(/[^\wäöüÄÖÜß]+/g, '_')}.png`, fullPage: geraet === 'pc' })
      }
      // Schüler-App: Reiter durchklicken
      if (rolle === 'schueler') {
        const reiter = page.locator('nav button, [role=tab]')
        const n = await reiter.count()
        for (let i = 0; i < n; i++) {
          const t = (await reiter.nth(i).textContent()) || String(i)
          if (await reiter.nth(i).isVisible()) { await reiter.nth(i).click(); await page.waitForTimeout(500) }
          const breite = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
          if (breite > 2) ueberlauf.push(`${t.trim()} (+${breite}px)`)
          await page.screenshot({ path: `bilder/${geraet}-schueler-reiter-${i}-${t.trim().replace(/[^\wäöüÄÖÜß]+/g, '_')}.png`, fullPage: true })
        }
      }
      const text = await page.locator('body').innerText()
      ergebnis.push({ geraet, rolle, seiten: seiten.map((s) => s.trim()), ueberlauf, probleme: [...new Set(probleme)], verwaltungSichtbar: rolle === 'schueler' ? /Stammdaten|Zugänge|Abrechnung|Vertretungsplan/.test(text) : undefined })
      await ctx.close()
    }
  }
  console.log(JSON.stringify(ergebnis, null, 1))
  await browser.close()
})()

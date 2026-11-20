// Builds art/cover.jpg (2560x1440) for the Filament plugin directory and the
// product page: a hi-res screenshot of the sandbox (Pro tab with a drawn area)
// placed into a simple composition. Dev tool only.
//
//   FM_BASE_URL=http://127.0.0.1:8930 FM_EMAIL=... FM_PASSWORD=... node bin/make-cover.mjs
import { chromium } from 'playwright'
import { execFileSync } from 'node:child_process'
import { mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { join, resolve } from 'node:path'

const BASE = process.env.FM_BASE_URL ?? 'http://127.0.0.1:8930'
const OUT = process.env.FM_ART_DIR ?? 'art'
const TMP = join(OUT, '.cover-tmp')

mkdirSync(TMP, { recursive: true })

const browser = await chromium.launch()
const context = await browser.newContext({ viewport: { width: 1180, height: 760 }, deviceScaleFactor: 2 })
const page = await context.newPage()

await page.goto(`${BASE}/admin/login`)
await page.locator('input[type=email]').fill(process.env.FM_EMAIL)
await page.locator('input[type=password]').first().fill(process.env.FM_PASSWORD)
await page.getByRole('button', { name: 'Sign in' }).click()
await page.waitForURL(/\/admin(\/)?$/)

// The drawn area in Kraków from the "drawing" demo, saved for the cover.
await page.goto(`${BASE}/admin/places`)
await page.getByRole('row', { name: /Kraków/ }).getByRole('link', { name: 'Edit' }).click()
await page.waitForURL(/edit$/)
await page.getByRole('tab', { name: 'Pro' }).click()
await page.locator('.fi-maps-geojson').scrollIntoViewIfNeeded()

const hasShapes = await page.locator('.fi-maps-geojson path.fi-maps-shape').count()

if (!hasShapes) {
    const search = page.locator('.fi-maps-geojson').getByRole('combobox')
    await search.fill('krak')
    await page.locator('.fi-maps-geojson').getByRole('option').first().waitFor()
    await search.press('Enter')
    await page.waitForTimeout(800)
    const box = await page.locator('.fi-maps-geojson .fi-maps-map').boundingBox()
    const cx = box.x + box.width / 2
    const cy = box.y + box.height / 2
    await page.locator('.fi-maps-geojson .leaflet-pm-icon-polygon').click()
    const points = [[-160, -90], [60, -120], [190, -10], [90, 110], [-130, 90], [-160, -90]]

    for (const [dx, dy] of points) {
        await page.mouse.click(cx + dx, cy + dy)
        await page.waitForTimeout(150)
    }
}

await page.waitForFunction(() => document.querySelectorAll('.fi-maps-geojson .leaflet-tile-loaded').length >= 6, null, { timeout: 15000 }).catch(() => {})
await page.waitForTimeout(800)
await page.locator('.fi-maps-geojson').screenshot({ path: join(TMP, 'drawing.png') })

// Location picker with a point and its address.
await page.locator('.fi-maps-location').scrollIntoViewIfNeeded()
const search = page.locator('.fi-maps-location').getByRole('combobox')
await search.fill('krak')
await page.locator('.fi-maps-location').getByRole('option').first().waitFor()
await search.press('Enter')
await page.waitForFunction(() => document.querySelectorAll('.fi-maps-location .leaflet-tile-loaded').length >= 6, null, { timeout: 15000 }).catch(() => {})
await page.waitForTimeout(800)
await page.locator('.fi-maps-location').screenshot({ path: join(TMP, 'picker.png') })

const html = `<!doctype html><html><head><meta charset="utf-8"><style>
*{box-sizing:border-box}body{margin:0;width:1280px;height:720px;font-family:Inter,-apple-system,"Segoe UI",sans-serif;background:linear-gradient(135deg,#fffbeb 0%,#fef3c7 45%,#fde68a 100%);overflow:hidden;position:relative;color:#1c1917}
.text{position:absolute;left:72px;top:92px;width:470px}
h1{font-size:68px;line-height:1;margin:0 0 22px;letter-spacing:-2px}
p{font-size:25px;line-height:1.35;margin:0 0 30px;color:#44403c}
ul{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:12px}
li{font-size:20px;display:flex;gap:12px;align-items:center}
li:before{content:"";width:12px;height:12px;border-radius:50%;background:#d97706;flex:none}
.badge{display:inline-block;margin-top:34px;padding:9px 16px;border-radius:999px;background:#1c1917;color:#fff;font-size:17px}
.shot{position:absolute;border-radius:14px;box-shadow:0 25px 50px -12px rgba(0,0,0,.35);background:#fff;padding:10px}
.shot img{display:block;border-radius:8px}
.a{right:56px;top:64px;width:640px}.a img{width:620px}
.b{right:300px;top:378px;width:470px}.b img{width:450px}
</style></head><body>
<div class="text"><h1>Filament Maps</h1>
<p>Map fields for Filament that keep working in tabs, modals, repeaters and SPA mode.</p>
<ul><li>Location picker, table column, infolist entry</li><li>Address search and reverse geocoding <b>(Pro)</b></li><li>Draw polygons, lines and markers <b>(Pro)</b></li><li>OpenStreetMap, no API key</li></ul>
<span class="badge">Filament 4 &amp; 5</span></div>
<div class="shot a"><img src="file://${resolve(TMP, 'drawing.png')}"></div>
<div class="shot b"><img src="file://${resolve(TMP, 'picker.png')}"></div>
</body></html>`

writeFileSync(join(TMP, 'cover.html'), html)

const coverPage = await (await browser.newContext({ viewport: { width: 1280, height: 720 }, deviceScaleFactor: 2 })).newPage()
await coverPage.goto(`file://${resolve(TMP, 'cover.html')}`)
await coverPage.waitForTimeout(500)
await coverPage.screenshot({ path: join(TMP, 'cover.png') })
await browser.close()

execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', join(TMP, 'cover.png'), '-q:v', '3', join(OUT, 'cover.jpg')])
rmSync(TMP, { recursive: true, force: true })
console.log(join(OUT, 'cover.jpg'))

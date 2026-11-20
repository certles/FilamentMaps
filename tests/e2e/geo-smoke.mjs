// End-to-end check of address search, reverse geocoding and drawing against a
// running sandbox app (Places resource with a "Search & draw" tab, FakeGeocoder
// bound in the local environment).
//
//   FM_BASE_URL=http://127.0.0.1:8930 FM_EMAIL=... FM_PASSWORD=... node tests/e2e/geo-smoke.mjs
//
// Tiles are answered locally with a blank PNG (no OpenStreetMap traffic).
import { chromium } from 'playwright'

const BASE = process.env.FM_BASE_URL ?? 'http://127.0.0.1:8930'
const EMAIL = process.env.FM_EMAIL
const PASSWORD = process.env.FM_PASSWORD
const SCREENSHOTS = process.env.FM_SCREENSHOTS ?? null

if (!EMAIL || !PASSWORD) {
    console.error('Set FM_EMAIL and FM_PASSWORD (see the sandbox seeder).')
    process.exit(2)
}

const BLANK_PNG = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
    'base64',
)

const results = []
const consoleErrors = []

function check(name, condition, detail = '') {
    results.push({ name, ok: Boolean(condition) })
    console.log(`${condition ? 'PASS' : 'FAIL'}  ${name}${detail ? `  (${detail})` : ''}`)
}

async function shot(page, name) {
    if (SCREENSHOTS) {
        await page.screenshot({ path: `${SCREENSHOTS}/${name}.png`, fullPage: true })
    }
}

const location = (page) => page.locator('.fi-maps-location').first()
const drawing = (page) => page.locator('.fi-maps-geojson').first()

async function openSearchTab(page, url) {
    await page.goto(url)
    await page.getByRole('tab', { name: 'Search & draw' }).click()
    await page.waitForFunction(() => document.querySelectorAll('.fi-maps-location .leaflet-container, .fi-maps-geojson .leaflet-container').length === 2, null, { timeout: 10000 })
    await page.waitForTimeout(400)
}

async function shapeCount(scope) {
    return scope.locator('.leaflet-overlay-pane path.fi-maps-shape, .leaflet-marker-pane .fi-maps-marker').count()
}

async function mapCenter(page, selector) {
    return page.evaluate((s) => {
        const element = document.querySelector(s)
        const center = window.Alpine.$data(element).leafletMap().getCenter()

        return { lat: Number(center.lat.toFixed(4)), lng: Number(center.lng.toFixed(4)) }
    }, selector)
}

async function clickMap(page, scope, dx, dy) {
    const box = await scope.locator('.fi-maps-map').boundingBox()
    await page.mouse.click(box.x + box.width / 2 + dx, box.y + box.height / 2 + dy)
    await page.waitForTimeout(250)
}

const browser = await chromium.launch()
const context = await browser.newContext({ viewport: { width: 1280, height: 1000 } })
await context.route(/tile\.openstreetmap\.org/, (route) => route.fulfill({ status: 200, contentType: 'image/png', body: BLANK_PNG }))

const page = await context.newPage()
page.on('console', (message) => message.type() === 'error' && consoleErrors.push(message.text()))
page.on('pageerror', (error) => consoleErrors.push(String(error)))

try {
    await page.goto(`${BASE}/admin/login`)
    await page.locator('input[type=email]').fill(EMAIL)
    await page.locator('input[type=password]').first().fill(PASSWORD)
    await page.getByRole('button', { name: 'Sign in' }).click()
    await page.waitForURL(/\/admin(\/)?$/)

    await page.goto(`${BASE}/admin/places`)
    await page.getByRole('row', { name: /Warsaw/ }).getByRole('link', { name: 'Edit' }).click()
    await page.waitForURL(/\/places\/\d+\/edit/)
    const editUrl = page.url()

    await openSearchTab(page, editUrl)
    check('both maps render in a hidden tab', true)

    // --- Address search (keyboard) --------------------------------------------
    const search = location(page).getByRole('combobox')
    await search.fill('krak')
    await location(page).getByRole('option').first().waitFor({ timeout: 10000 })
    const firstOption = await location(page).getByRole('option').first().textContent()
    check('search: results list shows the match', firstOption.includes('Main Square'), firstOption.trim())
    await shot(page, 'p01-search')
    await search.press('Enter')
    await page.waitForTimeout(400)

    const lat = await location(page).locator('.fi-maps-coordinates input').nth(0).inputValue()
    check('search: picking a result moves the point', lat === '50.0617', lat)
    check('search: address field filled from the result', (await page.getByLabel('Address', { exact: true }).inputValue()) === 'Rynek Główny, 31-042 Kraków, Poland', await page.getByLabel('Address', { exact: true }).inputValue())
    const center = await mapCenter(page, '.fi-maps-location')
    check('search: map centred on the result', Math.abs(center.lat - 50.0617) < 0.01 && Math.abs(center.lng - 19.9373) < 0.01, JSON.stringify(center))
    check('search: Enter did not submit the form', page.url() === editUrl)

    // --- Reverse geocoding after a click ---------------------------------------
    await page.getByLabel('Address', { exact: true }).fill('')
    await clickMap(page, location(page), 40, 20)
    await page.waitForTimeout(1200)
    const reversed = await page.getByLabel('Address', { exact: true }).inputValue()
    check('reverse: clicking the map fills the address', reversed === 'Rynek Główny, 31-042 Kraków, Poland', reversed)

    // --- Drawing (geoman) --------------------------------------------------------
    await drawing(page).scrollIntoViewIfNeeded()
    await drawing(page).locator('.leaflet-pm-icon-rectangle').click()
    await clickMap(page, drawing(page), -120, -60)
    await clickMap(page, drawing(page), -40, 20)
    check('draw: rectangle created', (await shapeCount(drawing(page))) === 1, `${await shapeCount(drawing(page))} shapes`)

    for (const [dx, dy] of [[60, -40], [100, 30], [150, -10]]) {
        await drawing(page).locator('.leaflet-pm-icon-marker').click()
        await clickMap(page, drawing(page), dx, dy)
    }

    const afterMarkers = await shapeCount(drawing(page))
    const rectangles = await drawing(page).locator('.leaflet-overlay-pane path.fi-maps-shape').count()
    check('draw: limit of 3 shapes keeps the newest', afterMarkers === 3 && rectangles === 0, `${afterMarkers} shapes, ${rectangles} rectangles`)
    await shot(page, 'p02-drawing')

    // --- Search inside the drawing field ----------------------------------------
    const drawSearch = drawing(page).getByRole('combobox')
    await drawSearch.fill('wroc')
    await drawing(page).getByRole('option').first().waitFor({ timeout: 10000 })
    await drawing(page).getByRole('option').first().click()
    await page.waitForTimeout(300)
    const drawCenter = await mapCenter(page, '.fi-maps-geojson')
    check('draw search: map moves to the result', Math.abs(drawCenter.lat - 51.1101) < 0.01, JSON.stringify(drawCenter))
    check('draw search: shapes are kept', (await shapeCount(drawing(page))) === 3)

    // --- Save and reload ---------------------------------------------------------
    await page.getByRole('button', { name: 'Save changes' }).click()
    await page.waitForTimeout(1500)
    await openSearchTab(page, editUrl)
    check('save: address persisted', (await page.getByLabel('Address', { exact: true }).inputValue()) === 'Rynek Główny, 31-042 Kraków, Poland')
    check('save: location persisted', (await location(page).locator('.fi-maps-coordinates input').nth(0).inputValue()) !== '')
    check('save: shapes persisted', (await shapeCount(drawing(page))) === 3, `${await shapeCount(drawing(page))} shapes`)

    // --- Infolist ----------------------------------------------------------------
    await page.goto(editUrl.replace(/\/edit$/, ''))
    await page.waitForFunction(() => document.querySelector('.fi-maps-entry.fi-maps-geojson .leaflet-container'), null, { timeout: 10000 })
    await page.waitForTimeout(400)
    const entry = page.locator('.fi-maps-entry.fi-maps-geojson')
    check('infolist: shapes shown read-only', (await shapeCount(entry)) === 3 && (await entry.locator('.leaflet-pm-toolbar').count()) === 0)
    await shot(page, 'p03-infolist')

    // --- Remove all shapes -------------------------------------------------------
    await openSearchTab(page, editUrl)
    await drawing(page).getByRole('button', { name: 'Remove all shapes' }).click()
    await page.waitForTimeout(200)
    check('clear: shapes removed', (await shapeCount(drawing(page))) === 0)
    await page.getByRole('button', { name: 'Save changes' }).click()
    await page.waitForTimeout(1500)
    await page.goto(editUrl.replace(/\/edit$/, ''))
    await page.waitForTimeout(800)
    check('clear: infolist shows "No shapes"', (await page.getByText('No shapes').count()) === 1)

    check('console: no JavaScript errors', consoleErrors.length === 0, consoleErrors.slice(0, 3).join(' | '))
} catch (error) {
    check('unexpected error', false, String(error).split('\n')[0])
    await shot(page, 'p99-error')
} finally {
    await browser.close()
}

const failed = results.filter((result) => !result.ok)
console.log(`\n${results.length - failed.length}/${results.length} passed`)
process.exit(failed.length ? 1 : 0)

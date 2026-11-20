// End-to-end smoke test against a running sandbox app (Laravel + Filament with
// the demo "Places" resource). Not part of the package distribution.
//
//   FM_BASE_URL=http://127.0.0.1:8930 FM_EMAIL=... FM_PASSWORD=... node tests/e2e/smoke.mjs
//
// Tile requests are answered locally with a blank PNG, so test runs never load
// the OpenStreetMap tile servers.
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
    results.push({ name, ok: Boolean(condition), detail })
    console.log(`${condition ? 'PASS' : 'FAIL'}  ${name}${detail ? `  (${detail})` : ''}`)
}

async function shot(page, name) {
    if (SCREENSHOTS) {
        await page.screenshot({ path: `${SCREENSHOTS}/${name}.png`, fullPage: true })
    }
}

/** Visible map containers on the page with their size and marker offset from the centre. */
async function maps(page, scope = 'body') {
    return page.evaluate((scopeSelector) => {
        // A missing scope (e.g. a modal that is not open yet) has no maps.
        const root = document.querySelector(scopeSelector)

        if (!root) {
            return []
        }

        return [...root.querySelectorAll('.fi-maps-map')]
            .filter((element) => element.offsetParent !== null)
            .map((element) => {
                const box = element.getBoundingClientRect()
                const marker = element.querySelector('.fi-maps-marker')
                let offset = null

                if (marker) {
                    const m = marker.getBoundingClientRect()
                    // Icon anchor = bottom centre of the 28x40 pin.
                    offset = {
                        dx: Math.round(m.left + 14 - (box.left + box.width / 2)),
                        dy: Math.round(m.top + 40 - (box.top + box.height / 2)),
                    }
                }

                return {
                    width: Math.round(box.width),
                    height: Math.round(box.height),
                    leaflet: element.classList.contains('leaflet-container'),
                    tiles: element.querySelectorAll('.leaflet-tile').length,
                    offset,
                }
            })
    }, scope)
}

function centred(map) {
    return map?.offset && Math.abs(map.offset.dx) <= 3 && Math.abs(map.offset.dy) <= 3
}

async function waitForMaps(page, count, scope = 'body') {
    await page.waitForFunction(
        ({ count: expected, scopeSelector }) => {
            const root = document.querySelector(scopeSelector)

            if (!root) {
                return false
            }

            return [...root.querySelectorAll('.fi-maps-map.leaflet-container')].filter((element) => element.offsetParent !== null).length >= expected
        },
        { count, scopeSelector: scope },
        { timeout: 10000 },
    )
    // Let ResizeObserver and modal/tab transitions settle.
    await page.waitForTimeout(400)
}

/** Scrolls every visible map into view once, as a user reading the form would. */
async function scrollThroughMaps(page) {
    const count = await page.locator('.fi-maps-map:visible').count()

    for (let index = 0; index < count; index++) {
        await page.locator('.fi-maps-map:visible').nth(index).scrollIntoViewIfNeeded()
        await page.waitForTimeout(150)
    }
}

async function inputValue(page, label) {
    return page.locator('.fi-maps-coordinates:visible').first().locator(`input`).nth(label === 'lat' ? 0 : 1).inputValue()
}

const browser = await chromium.launch()
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } })
await context.route(/tile\.openstreetmap\.org/, (route) => route.fulfill({ status: 200, contentType: 'image/png', body: BLANK_PNG }))

const page = await context.newPage()
page.on('console', (message) => {
    if (message.type() === 'error') {
        consoleErrors.push(message.text())
    }
})
page.on('pageerror', (error) => consoleErrors.push(String(error)))

try {
    // --- Login --------------------------------------------------------------
    await page.goto(`${BASE}/admin/login`)
    await page.locator('input[type=email]').fill(EMAIL)
    await page.locator('input[type=password]').first().fill(PASSWORD)
    await page.getByRole('button', { name: 'Sign in' }).click()
    await page.waitForURL(/\/admin(\/)?$/)
    check('login', true)

    // --- Table column -------------------------------------------------------
    await page.goto(`${BASE}/admin/places`)
    await waitForMaps(page, 2, '.fi-ta')
    let list = await maps(page, '.fi-ta')
    check('table: one preview per located row', list.length === 2, `${list.length} maps`)
    check('table: previews have size', list.every((m) => m.width > 50 && m.height > 50), JSON.stringify(list.map((m) => [m.width, m.height])))
    check('table: markers centred', list.every(centred), JSON.stringify(list.map((m) => m.offset)))
    check('table: empty row shows placeholder', (await page.locator('.fi-ta .fi-maps-empty').count()) === 1)
    await shot(page, '01-table')

    // --- Edit: map inside a hidden tab ---------------------------------------
    await page.getByRole('row', { name: /Warsaw/ }).getByRole('link', { name: 'Edit' }).click()
    await page.waitForURL(/\/places\/\d+\/edit/)
    const editUrl = page.url()
    check('edit: no visible map before opening the tab', (await maps(page)).length === 0)
    await page.getByRole('tab', { name: 'Location (JSON column)' }).click()
    await waitForMaps(page, 1)
    let [tabMap] = await maps(page)
    check('hidden tab: map has full size after opening', tabMap.width > 300 && tabMap.height > 200, `${tabMap.width}x${tabMap.height}`)
    check('hidden tab: marker centred on the saved point', centred(tabMap), JSON.stringify(tabMap.offset))
    check('hidden tab: inputs show saved point', (await inputValue(page, 'lat')) === '52.2318' && (await inputValue(page, 'lng')) === '21.006', `${await inputValue(page, 'lat')}, ${await inputValue(page, 'lng')}`)
    await shot(page, '02-tab')

    // Click on the map to move the marker, then save.
    const mapBox = await page.locator('.fi-maps-map:visible').first().boundingBox()
    await page.mouse.click(mapBox.x + mapBox.width / 2 + 80, mapBox.y + mapBox.height / 2 + 40)
    await page.waitForTimeout(200)
    const latAfterClick = await inputValue(page, 'lat')
    check('click: inputs follow the new point', latAfterClick !== '52.2318' && latAfterClick !== '', latAfterClick)
    await page.getByRole('button', { name: 'Save changes' }).click()
    await page.waitForTimeout(1200)
    await page.goto(editUrl)
    await page.getByRole('tab', { name: 'Location (JSON column)' }).click()
    await waitForMaps(page, 1)
    check('save: new point persisted', (await inputValue(page, 'lat')) === latAfterClick, `${await inputValue(page, 'lat')} vs ${latAfterClick}`)

    // Typing coordinates moves the marker.
    const coords = page.locator('.fi-maps-coordinates:visible').first()
    await coords.locator('input').nth(0).fill('52.2318')
    await coords.locator('input').nth(1).fill('21.006')
    await coords.locator('input').nth(1).dispatchEvent('change')
    await page.waitForTimeout(400)
    ;[tabMap] = await maps(page)
    check('inputs: typed point moves the marker into view', tabMap.offset !== null, JSON.stringify(tabMap.offset))

    // --- Separate latitude/longitude columns ---------------------------------
    await page.getByRole('tab', { name: 'Separate columns' }).click()
    await waitForMaps(page, 1)
    let [columnsMap] = await maps(page)
    check('separate columns: marker from latitude/longitude', centred(columnsMap), JSON.stringify(columnsMap.offset))
    const colBox = await page.locator('.fi-maps-map:visible').first().boundingBox()
    await page.mouse.click(colBox.x + colBox.width / 2 - 60, colBox.y + colBox.height / 2 - 30)
    await page.waitForTimeout(200)
    const pickedLat = await inputValue(page, 'lat')
    await page.getByRole('button', { name: 'Save changes' }).click()
    await page.waitForTimeout(1200)
    await page.goto(editUrl)
    await page.getByRole('tab', { name: 'Separate columns' }).click()
    await waitForMaps(page, 1)
    const savedLatitude = await page.getByLabel('Latitude', { exact: true }).inputValue()
    check('separate columns: latitude column saved', Number(savedLatitude) === Number(pickedLat), `${savedLatitude} vs ${pickedLat}`)
    await shot(page, '03-separate-columns')

    // --- Repeater inside a collapsed section ---------------------------------
    await page.getByText('Stops (repeater, collapsed section)').click()
    await scrollThroughMaps(page)
    await waitForMaps(page, 3)
    let repeaterMaps = (await maps(page)).filter((m) => m.height < 260)
    check('repeater: both items render maps with size', repeaterMaps.length === 2 && repeaterMaps.every((m) => m.width > 300), JSON.stringify(repeaterMaps.map((m) => [m.width, m.height])))
    check('repeater: markers centred', repeaterMaps.every(centred), JSON.stringify(repeaterMaps.map((m) => m.offset)))
    await page.getByRole('button', { name: 'Add to stops' }).click()
    await page.waitForTimeout(1200)
    await scrollThroughMaps(page)
    repeaterMaps = (await maps(page)).filter((m) => m.height < 260)
    check('repeater: added item gets a map', repeaterMaps.length === 3, `${repeaterMaps.length} maps`)
    await shot(page, '04-repeater')

    // --- Modal action from the table -----------------------------------------
    await page.goto(`${BASE}/admin/places`)
    await waitForMaps(page, 2, '.fi-ta')
    await page.getByRole('row', { name: /Kraków/ }).getByRole('button', { name: 'Move (modal)' }).click()
    await waitForMaps(page, 1, '.fi-modal-window')
    const [modalMap] = await maps(page, '.fi-modal-window')
    check('modal: map has size', modalMap && modalMap.width > 300 && modalMap.height > 200, modalMap ? `${modalMap.width}x${modalMap.height}` : 'none')
    check('modal: marker centred', centred(modalMap), JSON.stringify(modalMap?.offset))
    await shot(page, '05-modal')

    const before = await page.getByRole('row', { name: /Kraków/ }).locator('.fi-maps-map').getAttribute('class')
    const keyBefore = await page.getByRole('row', { name: /Kraków/ }).locator('[wire\\:key^="fi-maps-column-"]').getAttribute('wire:key')
    const modalBox = await page.locator('.fi-modal-window .fi-maps-map').boundingBox()
    await page.mouse.click(modalBox.x + modalBox.width / 2 + 50, modalBox.y + modalBox.height / 2)
    await page.waitForTimeout(200)
    await page.locator('.fi-modal-window').getByRole('button', { name: 'Submit' }).click()
    await page.locator('.fi-modal-window').waitFor({ state: 'hidden' })
    await page.waitForTimeout(800)
    const keyAfter = await page.getByRole('row', { name: /Kraków/ }).locator('[wire\\:key^="fi-maps-column-"]').getAttribute('wire:key')
    check('modal: saved point refreshes the table preview', before !== null && keyAfter !== keyBefore, `${keyBefore} -> ${keyAfter}`)
    await waitForMaps(page, 2, '.fi-ta')
    list = await maps(page, '.fi-ta')
    check('modal: refreshed preview is centred', list.length === 2 && list.every(centred), JSON.stringify(list.map((m) => m.offset)))

    // --- Infolist ------------------------------------------------------------
    await page.getByRole('row', { name: /Kraków/ }).getByRole('link', { name: 'View' }).click()
    await page.waitForURL(/\/places\/\d+$/)
    await waitForMaps(page, 2)
    const entryMaps = await maps(page)
    check('infolist: both entries render', entryMaps.length === 2 && entryMaps.every(centred), JSON.stringify(entryMaps.map((m) => m.offset)))
    await shot(page, '06-infolist')

    // --- SPA navigation (wire:navigate) does not leak map instances ----------
    for (let round = 0; round < 3; round++) {
        await page.getByRole('link', { name: 'Places' }).first().click()
        await waitForMaps(page, 2, '.fi-ta')
        await page.getByRole('row', { name: /Kraków/ }).getByRole('link', { name: 'View' }).click()
        await waitForMaps(page, 2)
    }
    const leaflets = await page.evaluate(() => document.querySelectorAll('.leaflet-container').length)
    check('SPA: no leaked map containers after navigation', leaflets === 2, `${leaflets} containers`)

    check('console: no JavaScript errors', consoleErrors.length === 0, consoleErrors.slice(0, 3).join(' | '))
} catch (error) {
    check('unexpected error', false, String(error).split('\n')[0])
    await shot(page, '99-error')
} finally {
    await browser.close()
}

const failed = results.filter((result) => !result.ok)
console.log(`\n${results.length - failed.length}/${results.length} passed`)
process.exit(failed.length ? 1 : 0)

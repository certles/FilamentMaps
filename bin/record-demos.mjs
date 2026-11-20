// Records the README / product page demos from the sandbox app into art/.
// Dev tool only (not shipped). Needs ffmpeg and a running sandbox with the
// "Search & draw" tab and FakeGeocoder (local environment).
//
//   FM_BASE_URL=http://127.0.0.1:8930 FM_EMAIL=... FM_PASSWORD=... node bin/record-demos.mjs [name ...]
//
// Real OpenStreetMap tiles are loaded (a few dozen tiles per run).
import { chromium } from 'playwright'
import { execFileSync } from 'node:child_process'
import { mkdirSync, rmSync, readdirSync, renameSync, statSync } from 'node:fs'
import { join } from 'node:path'

const BASE = process.env.FM_BASE_URL ?? 'http://127.0.0.1:8930'
const EMAIL = process.env.FM_EMAIL
const PASSWORD = process.env.FM_PASSWORD
const OUT = process.env.FM_ART_DIR ?? 'art'
const TMP = process.env.FM_VIDEO_TMP ?? join(OUT, '.video-tmp')
const VIEWPORT = { width: 1180, height: 760 }

if (!EMAIL || !PASSWORD) {
    console.error('Set FM_EMAIL and FM_PASSWORD (see the sandbox seeder).')
    process.exit(2)
}

// A visible cursor with a click pulse (headless video has no cursor).
const CURSOR_SCRIPT = `
window.addEventListener('DOMContentLoaded', () => {
    const style = document.createElement('style')
    style.textContent = '#demo-cursor{position:fixed;z-index:2147483647;left:0;top:0;width:22px;height:22px;margin:-3px 0 0 -3px;pointer-events:none;transition:transform .08s}' +
        '#demo-cursor svg{filter:drop-shadow(0 1px 2px rgba(0,0,0,.45))}' +
        '#demo-cursor.down{transform:scale(.85)}' +
        '.demo-pulse{position:fixed;z-index:2147483646;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;border:3px solid rgba(217,119,6,.85);pointer-events:none;animation:demo-pulse .45s ease-out forwards}' +
        '@keyframes demo-pulse{from{transform:scale(.3);opacity:1}to{transform:scale(1.2);opacity:0}}'
    document.head.appendChild(style)
    const cursor = document.createElement('div')
    cursor.id = 'demo-cursor'
    cursor.innerHTML = '<svg width="22" height="22" viewBox="0 0 24 24"><path d="M4 2l15 11-6.5 1.2L16 21l-3 1.3-3.4-7L4 19z" fill="#111" stroke="#fff" stroke-width="1.5"/></svg>'
    document.body.appendChild(cursor)
    document.addEventListener('mousemove', (e) => { cursor.style.left = e.clientX + 'px'; cursor.style.top = e.clientY + 'px' }, true)
    document.addEventListener('mousedown', (e) => {
        cursor.classList.add('down')
        const pulse = document.createElement('div')
        pulse.className = 'demo-pulse'
        pulse.style.left = e.clientX + 'px'
        pulse.style.top = e.clientY + 'px'
        document.body.appendChild(pulse)
        setTimeout(() => pulse.remove(), 500)
    }, true)
    document.addEventListener('mouseup', () => cursor.classList.remove('down'), true)
})
`

let mouse = { x: VIEWPORT.width / 2, y: VIEWPORT.height / 2 }

async function moveTo(page, x, y, steps = 18) {
    await page.mouse.move(x, y, { steps })
    mouse = { x, y }
}

async function clickAt(page, x, y) {
    await moveTo(page, x, y)
    await page.waitForTimeout(120)
    await page.mouse.down()
    await page.waitForTimeout(60)
    await page.mouse.up()
}

async function clickLocator(page, locator) {
    const box = await locator.boundingBox()
    await clickAt(page, box.x + box.width / 2, box.y + box.height / 2)
}

async function waitForTiles(page, scope, minimum = 4) {
    await page
        .waitForFunction(
            ({ s, m }) => (document.querySelector(s)?.querySelectorAll('.leaflet-tile-loaded').length ?? 0) >= m,
            { s: scope, m: minimum },
            { timeout: 15000 },
        )
        .catch(() => {})
    await page.waitForTimeout(500)
}

async function mapBox(page, scope) {
    return page.locator(`${scope} .fi-maps-map`).first().boundingBox()
}

const demos = {
    // Free: map in a hidden tab, click and drag the marker.
    async 'map-picker'(page) {
        await page.goto(`${BASE}/admin/places`)
        await page.getByRole('row', { name: /Warsaw/ }).getByRole('link', { name: 'Edit' }).click()
        await page.waitForURL(/edit$/)
        await page.waitForTimeout(700)
        await clickLocator(page, page.getByRole('tab', { name: 'Location (JSON column)' }))
        await waitForTiles(page, '.fi-maps-picker')
        await page.waitForTimeout(600)
        const box = await mapBox(page, '.fi-maps-picker')
        const cx = box.x + box.width / 2
        const cy = box.y + box.height / 2
        await clickAt(page, cx + 170, cy + 60)
        await page.waitForTimeout(900)
        // Drag the marker back towards the centre.
        await moveTo(page, cx + 170, cy + 60 - 22)
        await page.mouse.down()
        await moveTo(page, cx - 60, cy - 30 - 22, 30)
        await page.mouse.up()
        await page.waitForTimeout(1400)
    },

    // Free: modal action and table preview.
    async 'modal-and-table'(page) {
        await page.goto(`${BASE}/admin/places`)
        await waitForTiles(page, '.fi-ta', 2)
        await page.waitForTimeout(800)
        await clickLocator(page, page.getByRole('row', { name: /Kraków/ }).getByRole('button', { name: 'Move (modal)' }))
        await waitForTiles(page, '.fi-modal-window')
        await page.waitForTimeout(500)
        const box = await mapBox(page, '.fi-modal-window')
        await clickAt(page, box.x + box.width / 2 - 150, box.y + box.height / 2 - 50)
        await page.waitForTimeout(800)
        await clickLocator(page, page.locator('.fi-modal-window').getByRole('button', { name: 'Submit' }))
        await page.waitForTimeout(600)
        await waitForTiles(page, '.fi-ta', 2)
        await page.waitForTimeout(1500)
    },

    // Address search fills the point and the address field.
    async 'address-search'(page) {
        await page.goto(`${BASE}/admin/places`)
        await page.getByRole('row', { name: /Warsaw/ }).getByRole('link', { name: 'Edit' }).click()
        await page.waitForURL(/edit$/)
        await page.waitForTimeout(500)
        await clickLocator(page, page.getByRole('tab', { name: 'Search & draw' }))
        await page.evaluate(() => window.scrollBy(0, 170))
        await waitForTiles(page, '.fi-maps-location')
        const search = page.locator('.fi-maps-location').getByRole('combobox')
        await clickLocator(page, search)
        await search.pressSequentially('krak', { delay: 140 })
        await page.locator('.fi-maps-location').getByRole('option').first().waitFor()
        await page.waitForTimeout(700)
        await clickLocator(page, page.locator('.fi-maps-location').getByRole('option').first())
        await waitForTiles(page, '.fi-maps-location')
        await page.waitForTimeout(1200)
        const box = await mapBox(page, '.fi-maps-location')
        await clickAt(page, box.x + box.width / 2 + 140, box.y + box.height / 2 + 40)
        await page.waitForTimeout(1800)
    },

    // Draw a polygon and a marker.
    async 'drawing'(page) {
        await page.goto(`${BASE}/admin/places`)
        await page.getByRole('row', { name: /Kraków/ }).getByRole('link', { name: 'Edit' }).click()
        await page.waitForURL(/edit$/)
        await clickLocator(page, page.getByRole('tab', { name: 'Search & draw' }))
        await page.locator('.fi-maps-geojson').scrollIntoViewIfNeeded()
        await page.evaluate(() => window.scrollBy(0, 220))
        await waitForTiles(page, '.fi-maps-geojson')
        // Find Kraków first with the search box.
        const search = page.locator('.fi-maps-geojson').getByRole('combobox')
        await clickLocator(page, search)
        await search.pressSequentially('krak', { delay: 120 })
        await page.locator('.fi-maps-geojson').getByRole('option').first().waitFor()
        await page.waitForTimeout(500)
        await search.press('Enter')
        await waitForTiles(page, '.fi-maps-geojson')
        await page.waitForTimeout(700)

        const box = await mapBox(page, '.fi-maps-geojson')
        const cx = box.x + box.width / 2
        const cy = box.y + box.height / 2
        await clickLocator(page, page.locator('.fi-maps-geojson .leaflet-pm-icon-polygon'))
        const points = [[-160, -90], [60, -120], [190, -10], [90, 110], [-130, 90]]

        for (const [dx, dy] of points) {
            await clickAt(page, cx + dx, cy + dy)
            await page.waitForTimeout(250)
        }

        await clickAt(page, cx + points[0][0], cy + points[0][1])
        await page.waitForTimeout(700)
        await clickLocator(page, page.locator('.fi-maps-geojson .leaflet-pm-icon-marker'))
        await clickAt(page, cx + 10, cy + 10)
        await page.waitForTimeout(1800)
    },
}

// Content area without the sidebar, 720 px wide; the modal demo keeps the
// full frame. `start` skips the initial page load (seconds).
const GIF = {
    'map-picker': { crop: '820:760:345:0', width: 720, start: 0.8 },
    'address-search': { crop: '820:760:345:0', width: 720, start: 0.8 },
    'drawing': { crop: '820:760:345:0', width: 720, start: 2.0 },
    'modal-and-table': { crop: null, width: 760, start: 0.8 },
}

export function toGif(name, video, gif) {
    const { crop, width, start } = GIF[name] ?? { crop: null, width: 720, start: 0 }
    const geometry = [crop ? `crop=${crop}` : null, `scale=${width}:-1:flags=lanczos`].filter(Boolean).join(',')

    execFileSync('ffmpeg', [
        '-y', '-loglevel', 'error', '-ss', String(start), '-i', video,
        '-vf', `fps=10,${geometry},split[a][b];[a]palettegen=max_colors=96:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=5:diff_mode=rectangle`,
        gif,
    ])
}

const selected = process.argv.slice(2).length ? process.argv.slice(2) : Object.keys(demos)

mkdirSync(OUT, { recursive: true })
rmSync(TMP, { recursive: true, force: true })

const browser = await chromium.launch()

// Log in once and reuse the session.
const loginContext = await browser.newContext({ viewport: VIEWPORT })
const loginPage = await loginContext.newPage()
await loginPage.goto(`${BASE}/admin/login`)
await loginPage.locator('input[type=email]').fill(EMAIL)
await loginPage.locator('input[type=password]').first().fill(PASSWORD)
await loginPage.getByRole('button', { name: 'Sign in' }).click()
await loginPage.waitForURL(/\/admin(\/)?$/)
const storageState = await loginContext.storageState()
await loginContext.close()

for (const name of selected) {
    const dir = join(TMP, name)
    const context = await browser.newContext({ viewport: VIEWPORT, storageState, recordVideo: { dir, size: VIEWPORT } })
    await context.addInitScript(CURSOR_SCRIPT)
    const page = await context.newPage()
    mouse = { x: VIEWPORT.width / 2, y: VIEWPORT.height / 2 }

    await demos[name](page)
    await context.close()

    const video = join(dir, readdirSync(dir).find((file) => file.endsWith('.webm')))
    const gif = join(OUT, `${name}.gif`)
    toGif(name, video, gif)
    renameSync(video, join(OUT, `${name}.webm`))
    console.log(`${gif}  ${(statSync(gif).size / 1024 / 1024).toFixed(2)} MB`)
}

await browser.close()
rmSync(TMP, { recursive: true, force: true })

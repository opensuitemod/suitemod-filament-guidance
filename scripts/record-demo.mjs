// With composer demo running, capture only the fictional loopback panel.
import { chromium, expect } from '@playwright/test'
import { execFileSync } from 'node:child_process'
import { mkdir, mkdtemp, rm } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'

const port = Number(process.env.DEMO_PORT ?? 8000)
const baseURL = `http://127.0.0.1:${port}/inventory`
const dir = 'docs/images'
const temp = await mkdtemp(join(tmpdir(), 'stockroom-'))
const browser = await chromium.launch()
const viewport = { width: 1200, height: 812 }
const context = await browser.newContext({
    viewport, deviceScaleFactor: 2, colorScheme: 'light', locale: 'en',
    recordVideo: { dir: temp, size: viewport },
})
const page = await context.newPage()
page.setDefaultTimeout(8000)
const pause = ms => page.waitForTimeout(ms)
const button = name => page.getByRole('button', { name, exact: true })
const quantity = page.getByRole('spinbutton', { name: 'Units counted' })
const note = page.getByRole('textbox', { name: 'Count note' })
async function point(target) {
    await target.hover()
    const box = await target.boundingBox()
    await page.evaluate(({ x, y, width, height }) => {
        document.getElementById('demo-pointer').style.transform =
            `translate(${x + width * .52}px,${y + height * .55}px)`
    }, box)
    await pause(460)
    await target.click()
}
async function captureTour() {
    await page.screenshot({
        path: dir + '/count-tour.png',
        style: '#demo-pointer { display: none !important }',
    })
}
try {
    await mkdir(dir, { recursive: true })
    await page.goto(baseURL, { waitUntil: 'networkidle' })
    await expect(button('Help: Count stock')).toBeVisible()
    await page.evaluate(() => document.fonts.ready)
    // Headless video has no OS pointer. Show the position of each real click.
    await page.evaluate(() => {
        const pointer = document.createElement('div')
        pointer.id = 'demo-pointer'
        pointer.style.cssText = 'position:fixed;inset:0 auto auto 0;z-index:2147483647;pointer-events:none;transform:translate(610px,372px);transition:transform .38s ease-in-out'
        pointer.innerHTML = '<svg width="25" height="29" viewBox="0 0 25 29"><path d="M2 2L3 23L9 17L14 27L19 24L14 15L23 14Z" fill="#15223a" stroke="white" stroke-width="2"/></svg>'
        document.body.append(pointer)
    })
    await pause(600)
    await point(button('Help: Count stock'))
    await pause(1900)
    await point(button('Start guided tour'))
    await pause(1800)
    await point(button('Next'))
    await pause(1750)
    await point(quantity)
    await quantity.pressSequentially('27', { delay: 280 })
    await pause(850)
    await captureTour()
    await point(button('Next'))
    await pause(1300)
    await point(note)
    await note.pressSequentially('Three loose rolls', { delay: 85 })
    await pause(550)
    await point(button('Next'))
    await pause(1800)
    await point(button('Done'))
    await pause(400)
    await point(button('Review count'))
    await expect(page.getByText('Difference from 24 units: +3')).toBeVisible()
    await pause(2300)
    const video = page.video()
    await page.close()
    const file = await video.path()
    const still = await browser.newPage({ viewport, deviceScaleFactor: 2, colorScheme: 'light' })
    await still.goto(baseURL, { waitUntil: 'networkidle' })
    await still.getByRole('spinbutton').fill('27')
    await still.getByRole('textbox', { name: 'Count note' }).fill('Three loose rolls')
    await still.getByRole('button', { name: 'Help: Count stock' }).click()
    await still.waitForTimeout(550)
    await still.screenshot({ path: dir + '/guide-drawer.png' })
    await still.goto(baseURL + '/help?guide=count', { waitUntil: 'networkidle' })
    await still.getByRole('checkbox', { name: 'Check the shelf label' }).check()
    await expect(still.getByText('1/3', { exact: true })).toBeVisible()
    // Checking the task scrolls the sticky navigation down the full-page capture.
    await still.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }))
    await still.screenshot({ path: dir + '/help-center.png', fullPage: true })
    const encode = (input, ...args) => execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', input, ...args])
    encode(file, '-ss', '0.56', '-c:v', 'libx264', '-crf', '16', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', dir + '/stockroom.mp4')
    encode(dir + '/stockroom.mp4', '-filter_complex', 'fps=8,scale=920:-2:flags=lanczos,split[x][y];[x]palettegen[p];[y][p]paletteuse=dither=none:diff_mode=rectangle',
        '-loop', '0', dir + '/stockroom.gif')
} finally {
    await browser.close()
    await rm(temp, { recursive: true, force: true })
}

#!/usr/bin/env node
// Opens the static preview in headless Chromium and looks for what a text check
// cannot see: horizontal overflow at four widths, console errors, failed
// requests, links without a name, an underline that is not painted, text whose
// colour has too little contrast against what is behind it (at rest, hovered,
// focused), and a missing or weak focus ring when the keyboard moves the focus.
// Writes a full-page screenshot (WebP, under 150 KB each) of every page at the
// smallest and at the largest width into website/preview/screenshots/.
//
//   PLAYWRIGHT_MODULE=file:///path/to/node_modules/playwright/index.mjs \
//   node website/tools/preview-check.mjs
//
// Playwright is not part of this package; the variable names where it is
// installed, and nothing is downloaded. Optional:
//   FONTS=<directory with Vazirmatn-*.woff2>   the pages are captured with the
//                                             font of the site, read from disk
//   WIDTHS=360,768,1024,1440                  the widths that are checked
//   SHOT_WIDTHS=360,1440                      the widths that are captured
// Without FONTS the system font is shown, as by a file that is opened directly.
// The preview is served from this machine on a port of its own; nothing leaves it.

import { createServer } from 'node:http';
import { mkdirSync, readFileSync, statSync } from 'node:fs'
import { writeFile } from 'node:fs/promises';
import { dirname, extname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

if (!process.env.PLAYWRIGHT_MODULE) {
    console.error('PLAYWRIGHT_MODULE is not set; see the head of this file.')
    process.exit(2)
}
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE)

const here = dirname(fileURLToPath(import.meta.url))
const preview = resolve(process.env.PREVIEW || join(here, '..', 'preview'))
const shots = resolve(process.env.SHOTS || join(preview, 'screenshots'))
const fonts = process.env.FONTS ? resolve(process.env.FONTS) : ''
const widths = (process.env.WIDTHS || '360,768,1024,1440').split(',').map(Number)
const shotWidths = (process.env.SHOT_WIDTHS || '360,1440').split(',').map(Number)
const limit = 150 * 1024

const pages = [
    ['overview', 'fa', 'index.html'],
    ['download', 'fa', 'download/index.html'],
    ['help', 'fa', 'help/index.html'],
    ['security', 'fa', 'security/index.html'],
    ['overview', 'en', 'en/index.html'],
    ['download', 'en', 'en/download/index.html'],
    ['help', 'en', 'en/help/index.html'],
    ['security', 'en', 'en/security/index.html'],
]

const types = { '.html': 'text/html; charset=utf-8', '.css': 'text/css; charset=utf-8', '.svg': 'image/svg+xml', '.webp': 'image/webp', '.woff2': 'font/woff2' }

// A static server for the preview, plus the font files under /__fonts/.
const server = createServer((request, response) => {
    const path = decodeURIComponent(new URL(request.url, 'http://localhost').pathname)
    let file = ''
    if (fonts && /^\/__fonts\/Vazirmatn-[A-Za-z]+\.woff2$/.test(path)) {
        file = join(fonts, path.slice('/__fonts/'.length))
    } else if (!path.includes('..') && !path.includes('\\') && path !== '/__fonts/') {
        const candidate = join(preview, path)
        try {
            file = statSync(candidate).isDirectory() ? join(candidate, 'index.html') : candidate
        } catch {
            file = ''
        }
    }
    try {
        const body = readFileSync(file)
        response.writeHead(200, { 'content-type': types[extname(file)] || 'application/octet-stream' }).end(body)
    } catch {
        response.writeHead(404).end()
    }
})
await new Promise((done) => server.listen(0, '127.0.0.1', done))
const origin = `http://127.0.0.1:${server.address().port}`

const fontFaces = fonts
    ? [
          ['Regular', 400],
          ['Medium', 500],
          ['SemiBold', 600],
          ['Bold', 700],
      ]
          .map(
              ([name, weight]) =>
                  `@font-face{font-family:"Vazirmatn";font-style:normal;font-weight:${weight};font-display:swap;src:url(/__fonts/Vazirmatn-${name}.woff2) format("woff2")}`
          )
          .join('')
    : ''

const browser = await chromium.launch()
mkdirSync(shots, { recursive: true })
let failed = 0
let written = 0

async function open(width, path, scale = 1) {
    const context = await browser.newContext({ viewport: { width, height: 800 }, deviceScaleFactor: scale, reducedMotion: 'reduce' })
    const page = await context.newPage()
    const problems = []
    page.on('console', (message) => {
        if (message.type() === 'error' || message.type() === 'warning') problems.push(`console ${message.type()}: ${message.text().slice(0, 160)}`)
    })
    page.on('pageerror', (error) => problems.push(`page error: ${String(error.message).slice(0, 160)}`))
    page.on('requestfailed', (request) => problems.push(`request failed: ${request.url().slice(0, 120)}`))
    page.on('response', (response) => {
        if (response.status() >= 400) problems.push(`HTTP ${response.status()}: ${response.url().slice(0, 120)}`)
    })
    await page.goto(origin + '/' + path, { waitUntil: 'load' })
    if (fontFaces) await page.addStyleTag({ content: fontFaces })
    // EXTRA_CSS is for showing that the checks can fail; it is not used on the pages themselves.
    if (process.env.EXTRA_CSS) await page.addStyleTag({ content: process.env.EXTRA_CSS })
    await page.evaluate(() => document.fonts.ready)
    return { context, page, problems }
}

const facts = () => {
    const root = document.documentElement
    const edge = root.clientWidth
    const outside = []
    for (const element of document.querySelectorAll('body *')) {
        const box = element.getBoundingClientRect()
        if (box.width === 0 && box.height === 0) continue
        if (box.right > edge + 1 || box.left < -1) {
            const name = typeof element.className === 'string' && element.className.trim() ? element.className.trim().split(/\s+/).join('.') : ''
            outside.push(`${element.tagName.toLowerCase()}${name ? '.' + name : ''} [${Math.round(box.left)} to ${Math.round(box.right)}]`)
        }
    }
    const links = [...document.querySelectorAll('a')]
    const unnamed = links.filter((a) => !(a.innerText || '').trim() && !a.getAttribute('aria-label') && !a.querySelector('[aria-label]')).length
    const levels = [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].map((h) => Number(h.tagName[1]))
    let skipped = 0
    for (let i = 1; i < levels.length; i++) if (levels[i] > levels[i - 1] + 1) skipped++
    // Nothing inside a link may be transformed: a rule of the stylesheet, so that the painting of a
    // link never depends on a stacking context. What does not count: the link itself (the skip link
    // slides away), identity matrices, and the shapes inside a brand mark, whose transform
    // attributes are drawing instructions, not CSS boxes.
    const transformed = [...document.querySelectorAll('a *')].filter((element) => {
        const matrix = getComputedStyle(element).transform
        return !element.ownerSVGElement && matrix !== 'none' && matrix !== 'matrix(1, 0, 0, 1, 0, 0)'
    }).length
    return {
        lang: root.lang,
        dir: root.dir,
        title: document.title,
        h1: document.querySelectorAll('h1').length,
        scrolled: root.scrollWidth > edge,
        scrolledWidth: root.scrollWidth,
        outside,
        unnamed,
        skipped,
        transformed,
        links: links.length,
        height: root.scrollHeight,
        font: getComputedStyle(document.body).fontFamily.split(',')[0],
    }
}

// Every link the stylesheet underlines must really show its line; a link can
// look right in the document and still come out without its line in a capture.
// The page is captured as it is and again with the lines switched off, the way
// the screenshots of the preview are made: inside the box of every link the two
// captures must differ. (Shown to fail on a line made transparent with EXTRA_CSS.)
async function linksWithoutLine(page) {
    const links = await page.evaluate(() =>
        [...document.querySelectorAll('a')]
            .filter((link) => getComputedStyle(link).textDecorationLine.includes('underline') && (link.innerText || '').trim())
            .map((link) => {
                const rect = link.getBoundingClientRect()
                return { text: link.innerText.trim().slice(0, 30), x: rect.left + window.scrollX, y: rect.top + window.scrollY, width: rect.width, height: rect.height }
            })
    )
    const withLine = (await page.screenshot({ fullPage: true })).toString('base64')
    const style = await page.addStyleTag({ content: '.mr-noline a{text-decoration-line:none!important}' })
    await page.evaluate(() => document.documentElement.classList.add('mr-noline'))
    const withoutLine = (await page.screenshot({ fullPage: true })).toString('base64')
    await page.evaluate((element) => element.remove(), style)
    const painted = await page.evaluate(
        async ({ first, second, links }) => {
            const pixels = async (source) => {
                const image = new Image()
                await new Promise((done, fail) => {
                    image.onload = done
                    image.onerror = fail
                    image.src = 'data:image/png;base64,' + source
                })
                const canvas = document.createElement('canvas')
                canvas.width = image.width
                canvas.height = image.height
                const context = canvas.getContext('2d')
                context.drawImage(image, 0, 0)
                return context.getImageData(0, 0, image.width, image.height)
            }
            const a = await pixels(first)
            const b = await pixels(second)
            const differs = (x, y) => {
                const at = (y * a.width + x) * 4
                return Math.abs(a.data[at] - b.data[at]) + Math.abs(a.data[at + 1] - b.data[at + 1]) + Math.abs(a.data[at + 2] - b.data[at + 2]) > 60
            }
            return links.map((link) => {
                const from = Math.max(0, Math.round(link.y) + 2)
                const to = Math.min(a.height, Math.round(link.y + link.height))
                const left = Math.max(0, Math.round(link.x))
                const right = Math.min(a.width, Math.round(link.x + link.width))
                for (let y = from; y < to; y++) {
                    let count = 0
                    for (let x = left; x < right; x++) if (differs(x, y)) count++
                    if (count >= 6) return true
                }
                return false
            })
        },
        { first: withLine, second: withoutLine, links }
    )
    return links.filter((link, index) => !painted[index]).map((link) => link.text)
}

// Colours as the page computes them, and the ratio of WCAG 2.2. Installed on
// the page once; the three checks below use it. A translucent surface is
// composed over what it lies on, a gradient counts with both of its ends.
const colourTools = () => {
    const parse = (text) => {
        const parts = (text.match(/[\d.]+/g) || []).map(Number)
        return parts.length >= 3 ? [parts[0], parts[1], parts[2], parts.length > 3 ? parts[3] : 1] : [0, 0, 0, 0]
    }
    const over = (top, bottom) => {
        const alpha = top[3] + bottom[3] * (1 - top[3])
        return alpha ? [...[0, 1, 2].map((i) => (top[i] * top[3] + bottom[i] * bottom[3] * (1 - top[3])) / alpha), alpha] : [0, 0, 0, 0]
    }
    const luminance = (rgb) => {
        const [r, g, b] = rgb.slice(0, 3).map((v) => {
            v /= 255
            return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4
        })
        return 0.2126 * r + 0.7152 * g + 0.0722 * b
    }
    const ratio = (a, b) => {
        const x = luminance(a)
        const y = luminance(b)
        return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05)
    }
    const behind = (element) => {
        const layers = []
        for (let node = element; node; node = node.parentElement) {
            const layer = parse(getComputedStyle(node).backgroundColor)
            if (layer[3] > 0) {
                layers.push(layer)
                if (layer[3] === 1) break
            }
        }
        let base = [255, 255, 255, 1]
        for (const layer of layers.reverse()) base = over(layer, base)
        return base
    }
    const fills = (element) => {
        const base = behind(element)
        const ends = (getComputedStyle(element).backgroundImage.match(/rgba?\([^)]*\)/g) || []).map(parse)
        return ends.length ? ends.map((end) => over(end, base)) : [base]
    }
    const against = (ink, surfaces) => Math.min(...surfaces.map((surface) => ratio(ink[3] < 1 ? over(ink, surface) : ink, surface)))
    const label = (element) => {
        const name = typeof element.className === 'string' && element.className.trim() ? element.className.trim().split(/\s+/).join('.') : ''
        const text = (element.innerText || element.getAttribute('aria-label') || element.querySelector('[aria-label]')?.getAttribute('aria-label') || '').trim().slice(0, 20)
        return `${element.tagName.toLowerCase()}${name ? '.' + name : ''} "${text}"`
    }
    window.__mr = { parse, ratio, behind, fills, against, label }
}

// Every piece of text against the colour behind it, as the page paints it at
// rest: 4.5:1, or 3:1 for large text.
async function lowContrast(page) {
    return page.evaluate(() => {
        const low = []
        let measured = 0
        for (const element of document.querySelectorAll('body *')) {
            if (element.closest('script, style, noscript, template, svg')) continue
            if (![...element.childNodes].some((node) => node.nodeType === 3 && /\S/.test(node.nodeValue))) continue
            const style = getComputedStyle(element)
            const box = element.getBoundingClientRect()
            if ((box.width === 0 && box.height === 0) || style.visibility === 'hidden') continue
            const size = parseFloat(style.fontSize)
            const large = size >= 24 || (size >= 18.66 && parseInt(style.fontWeight, 10) >= 700)
            const worst = window.__mr.against(window.__mr.parse(style.color), window.__mr.fills(element))
            measured++
            if (worst < (large ? 3 : 4.5)) low.push(`${window.__mr.label(element)} ${worst.toFixed(2)}:1`)
        }
        return { low, measured }
    })
}

// Hover and keyboard focus, driven for real: the pointer over every link,
// then Tab through everything that can be focused. Hovered text keeps its
// 4.5:1 (3:1 large); a focused element shows a ring of 2 px or more with 3:1
// against what it lies on, and keyboard focus always matches :focus-visible.
async function stateProblems(page) {
    const problems = []
    const links = page.locator('a:not(.mr-skip)')
    for (let index = 0; index < (await links.count()); index++) {
        const link = links.nth(index)
        try {
            await link.hover({ timeout: 5000 })
        } catch (error) {
            problems.push(`cannot be hovered: ${await link.evaluate((element) => window.__mr.label(element))}`)
            continue
        }
        const result = await link.evaluate((element) => {
            const style = getComputedStyle(element)
            const size = parseFloat(style.fontSize)
            const large = size >= 24 || (size >= 18.66 && parseInt(style.fontWeight, 10) >= 700)
            return { worst: window.__mr.against(window.__mr.parse(style.color), window.__mr.fills(element)), large }
        })
        if (result.worst < (result.large ? 3 : 4.5)) problems.push(`hovered, ${result.worst.toFixed(2)}:1: ${await link.evaluate((element) => window.__mr.label(element))}`)
    }
    await page.mouse.move(0, 0)
    const count = await page.evaluate(() => document.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])').length)
    for (let index = 0; index < count; index++) {
        await page.keyboard.press('Tab')
        const result = await page.evaluate(() => {
            const element = document.activeElement
            const label = window.__mr.label(element)
            const ink = window.__mr.parse(getComputedStyle(element).color)
            const text = window.__mr.against(ink, window.__mr.fills(element))
            const owner = [element, ...element.querySelectorAll('*')].find((node) => {
                const style = getComputedStyle(node)
                return style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2 && window.__mr.parse(style.outlineColor)[3] > 0
            })
            if (!owner) return { label, problems: ['no focus ring of 2 px or more'], text }
            const style = getComputedStyle(owner)
            const ring = window.__mr.parse(style.outlineColor)
            const surfaces = parseFloat(style.outlineOffset) < 0 ? window.__mr.fills(owner) : [window.__mr.behind(owner.parentElement)]
            return {
                label,
                problems: element.matches(':focus-visible') ? [] : ['keyboard focus, but no :focus-visible'],
                ring: window.__mr.against(ring, surfaces),
                text,
            }
        })
        for (const problem of result.problems) problems.push(`${result.label}: ${problem}`)
        if (result.ring !== undefined && result.ring < 3) problems.push(`${result.label}: focus ring ${result.ring.toFixed(2)}:1`)
        if (result.text < 3) problems.push(`${result.label}: focused, text ${result.text.toFixed(2)}:1`)
    }
    return problems
}

// A full-page WebP under the limit: the quality goes down first, then the scale.
// The page is opened again for a smaller scale; the checks above do not depend on it.
async function screenshotUnder(width, path) {
    for (const scale of [1, 0.75, 0.6]) {
        const { context, page } = await open(width, path, scale)
        for (const quality of [78, 62, 48, 38]) {
            const image = await page.screenshot({ fullPage: true, type: 'webp', quality })
            if (image.length <= limit) {
                await context.close()
                return { image, note: `quality ${quality}${scale === 1 ? '' : `, scale ${scale}`}` }
            }
        }
        await context.close()
    }
    return { image: null, note: 'too large at quality 38 and scale 0.6' }
}

for (const width of widths) {
    for (const [name, language, path] of pages) {
        const { context, page, problems } = await open(width, path)
        const state = await page.evaluate(facts)
        const withoutLine = await linksWithoutLine(page)
        await page.evaluate(colourTools)
        const contrast = await lowContrast(page)
        const states = await stateProblems(page)
        const bad = []
        if (withoutLine.length) bad.push(`link(s) whose underline is not painted: ${withoutLine.join(' | ')}`)
        if (contrast.low.length) bad.push(`text below 4.5:1 (3:1 for large text): ${contrast.low.slice(0, 6).join(' | ')}${contrast.low.length > 6 ? `, +${contrast.low.length - 6}` : ''}`)
        if (states.length) bad.push(`hover and focus: ${states.slice(0, 6).join(' | ')}${states.length > 6 ? `, +${states.length - 6}` : ''}`)
        if (state.scrolled) bad.push(`the page scrolls sideways (${state.scrolledWidth} > ${width})`)
        if (state.outside.length) bad.push(`outside the viewport: ${state.outside.slice(0, 4).join(', ')}${state.outside.length > 4 ? `, +${state.outside.length - 4}` : ''}`)
        if (state.h1 !== 1) bad.push(`${state.h1} h1`)
        if (state.unnamed) bad.push(`${state.unnamed} link(s) without a name`)
        if (state.skipped) bad.push(`${state.skipped} heading level(s) skipped`)
        if (state.transformed) bad.push(`${state.transformed} transformed box(es) inside links`)
        if (!state.title) bad.push('no title')
        if (state.lang !== (language === 'fa' ? 'fa-IR' : 'en-US') || state.dir !== (language === 'fa' ? 'rtl' : 'ltr')) bad.push(`lang/dir ${state.lang}/${state.dir}`)
        if (problems.length) bad.push(...problems)
        await context.close()

        let shot = ''
        if (shotWidths.includes(width)) {
            const result = await screenshotUnder(width, path)
            if (result.image) {
                const file = join(shots, `${name}-${language}-${width}.webp`)
                await writeFile(file, result.image)
                written++
                shot = ` screenshot ${(result.image.length / 1024).toFixed(0)} KB (${result.note})`
            } else {
                bad.push('no screenshot under 150 KB')
            }
        }
        const label = `${name}-${language} @${width}`
        if (bad.length) {
            failed++
            console.log(`FAIL ${label}: ${bad.join('; ')}`)
        } else {
            console.log(`ok   ${label}: ${state.links} links, ${contrast.measured} texts measured, hovered and focused by keyboard, ${state.height} px high, ${state.font}${shot}`)
        }
    }
}

await browser.close()
server.close()
console.log(`${written} screenshots in ${shots}`)
console.log(failed ? `${failed} failure(s)` : 'no horizontal overflow, no console error, no failed request, every link painted with its line, every text at 4.5:1 or more at rest and hovered, a visible focus ring everywhere')
process.exit(failed ? 1 : 0)

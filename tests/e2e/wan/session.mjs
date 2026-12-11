// Open a real remote-desktop session from this computer's browser to a device that is
// registered at a MyTel Remote server, control the remote computer and take screenshots.
// Run it from a network outside the server's own network to test the public path.
//
//   E2E_CONSOLE_URL=<console base url> E2E_CONSOLE_USERNAME=<user> E2E_CONSOLE_PASSWORD=<password> \
//   E2E_DEVICE_ID=<device id> E2E_DEVICE_PASSWORD=<device password> \
//   E2E_TEXT=<text typed on the remote computer> node tests/e2e/wan/session.mjs [screenshots-dir]
//
// E2E_TEXT must contain only unshifted characters (small letters, digits, space,
// slash, dash, dot): automation sends a capital letter or a symbol like ">" without
// the Shift key, and the remote computer then receives the unshifted key. The
// default creates a file on the device; check it there afterwards, because only
// the device can prove that the keystrokes arrived.
//
// Needs the playwright package and a Chromium browser. Exits non-zero when the session
// does not show the remote screen. The result is printed as one JSON line.
import { mkdirSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const need = (name) => {
    const value = process.env[name];
    if (!value) throw new Error(`${name} is required`);
    return value;
};

const url = need('E2E_CONSOLE_URL').replace(/\/$/, '');
const username = need('E2E_CONSOLE_USERNAME');
const password = need('E2E_CONSOLE_PASSWORD');
const deviceId = need('E2E_DEVICE_ID');
const devicePassword = need('E2E_DEVICE_PASSWORD');
const typed = process.env.E2E_TEXT ?? 'touch /tmp/e2e-wan-ok';
const shots = process.argv[2] ?? 'e2e-shots';
mkdirSync(shots, { recursive: true });

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const browser = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
const result = { console: url, device: deviceId, steps: [], errors: [] };
try {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    page.on('pageerror', (error) => result.errors.push(String(error)));
    page.on('console', (message) => {
        if (message.type() === 'error') result.errors.push(message.text());
    });

    await page.goto(`${url}/login`, { waitUntil: 'networkidle' });
    await page.screenshot({ path: `${shots}/01-login.png` });
    await page.fill('#username', username);
    await page.fill('#password', password);
    // Enter in the password field submits the sign-in form, whichever visible or
    // hidden button the page places before it.
    await Promise.all([
        page.waitForURL((target) => !target.pathname.endsWith('/login'), { timeout: 30000 }),
        page.press('#password', 'Enter'),
    ]);
    if (page.url().includes('/login')) throw new Error('sign-in did not leave the sign-in page');
    result.steps.push('signed in');
    await page.screenshot({ path: `${shots}/02-after-sign-in.png` });

    const started = Date.now();
    await page.goto(`${url}/webclient?id=${encodeURIComponent(deviceId)}`, { waitUntil: 'domcontentloaded' });
    await page.waitForSelector('#rd-password', { timeout: 30000 });
    await page.fill('#rd-password', devicePassword);
    await page.click('#rd-connect');
    // The page title carries the device id as soon as the remote computer answers.
    let sessionMs = null;
    for (let i = 0; i < 90; i += 1) {
        await sleep(1000);
        if ((await page.title()).includes(deviceId)) {
            sessionMs = Date.now() - started;
            break;
        }
    }
    if (sessionMs === null) {
        result.status = await page.textContent('#rd-overlay-status-text').catch(() => null);
        result.error = await page.textContent('#rd-overlay-error').catch(() => null);
        await page.screenshot({ path: `${shots}/03-no-session.png` });
        throw new Error(`the session did not open: ${result.status ?? ''} ${result.error ?? ''}`);
    }
    result.steps.push('session opened');
    result.sessionMs = sessionMs;
    await sleep(3000);

    // The remote screen is being drawn when the canvas has the size of the remote
    // picture: a canvas that received no frame keeps its default 300 x 150. (It is
    // painted from a worker, so its pixels cannot be read here; the screenshots show
    // the picture.) The frames per second are written down as information only: a
    // picture that does not change delivers no new frame, so the figure may stay
    // empty on a session that works (seen on 2026-12-11 with a still desktop).
    const defaultCanvas = (size) => size.width === 300 && size.height === 150;
    const sizeNow = () => page.evaluate(() => ({
        width: document.querySelector('#rd-canvas')?.width ?? 0,
        height: document.querySelector('#rd-canvas')?.height ?? 0,
        resolution: document.querySelector('#rd-stat-res')?.textContent?.trim() ?? null,
    }));
    result.screen = await sizeNow();
    for (let i = 0; i < 30 && (result.screen.width === 0 || defaultCanvas(result.screen)); i += 1) {
        await sleep(1000);
        result.screen = await sizeNow();
    }
    result.framesPerSecond = null;
    for (let i = 0; i < 10 && result.framesPerSecond === null; i += 1) {
        const text = (await page.textContent('#rd-stat-fps').catch(() => null)) ?? '';
        const fps = Number.parseFloat(text);
        if (Number.isFinite(fps) && fps > 0) result.framesPerSecond = fps;
        else await sleep(1000);
    }
    result.screenDrawn = result.screen.width > 0 && result.screen.height > 0 && !defaultCanvas(result.screen);
    result.transport = (await page.textContent('#rd-stat-transport').catch(() => null)) ?? null;
    await page.screenshot({ path: `${shots}/04-session.png` });

    // Control: click the remote screen to focus it, then type and press Enter.
    const box = await page.locator('#rd-canvas').boundingBox();
    await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2);
    await sleep(500);
    await page.keyboard.type(typed, { delay: 40 });
    await page.keyboard.press('Enter');
    await sleep(1500);
    const before = box.x + box.width / 3;
    await page.mouse.move(before, box.y + box.height / 3);
    await sleep(300);
    await page.mouse.move(box.x + (box.width * 2) / 3, box.y + (box.height * 2) / 3, { steps: 8 });
    await sleep(1200);
    await page.screenshot({ path: `${shots}/05-after-typing.png` });
    result.steps.push('typed and moved the pointer on the remote computer');

    await page.click('#rd-btn-disconnect').catch(() => {});
    await sleep(1500);
    await page.screenshot({ path: `${shots}/06-after-disconnect.png` });
    result.steps.push('disconnected');
    result.ok = result.screenDrawn === true;
} catch (error) {
    result.ok = false;
    result.failure = String(error);
}
await browser.close();

writeFileSync(`${shots}/result.json`, `${JSON.stringify(result, null, 2)}\n`);
console.log(JSON.stringify(result));
process.exit(result.ok ? 0 : 1);

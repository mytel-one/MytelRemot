// Open a real remote-desktop session from this computer's browser to a device that is
// registered at a MyTel Remote server, control the remote computer and take screenshots.
// Run it from a network outside the server's own network to test the public path.
//
//   E2E_CONSOLE_URL=<console base url> E2E_CONSOLE_USERNAME=<user> E2E_CONSOLE_PASSWORD=<password> \
//   E2E_DEVICE_ID=<device id> E2E_DEVICE_PASSWORD=<device password> \
//   E2E_TEXT=<text typed on the remote computer> node tests/e2e/wan/session.mjs [screenshots-dir]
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
const typed = process.env.E2E_TEXT ?? 'echo MyTel Remote session ok';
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
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.click('button[type=submit]'),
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

    // The remote screen is being drawn when the canvas holds more than one colour.
    result.screenDrawn = await page.evaluate(() => {
        const canvas = document.querySelector('#rd-canvas');
        if (!canvas || canvas.width === 0 || canvas.height === 0) return false;
        const data = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
        const colours = new Set();
        for (let i = 0; i < data.length; i += 4 * 997) colours.add(`${data[i]},${data[i + 1]},${data[i + 2]}`);
        return colours.size > 1;
    });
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

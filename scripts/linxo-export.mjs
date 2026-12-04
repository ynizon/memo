/**
 * Log in on linxo.com and download the history of the transactions (CSV button of the "Historique" page).
 *
 * Usage: LINXO_LOGIN=... LINXO_PASSWORD=... node scripts/linxo-export.mjs <download dir> <profile dir> [--headed]
 * Prints the path of the downloaded file on the last line of stdout, errors on stderr (exit code 1).
 *
 * The Chrome profile is kept between runs, so Linxo sees the same device every day.
 * Called by "php artisan linxo:import".
 */
import { chromium } from 'playwright-core';
import fs from 'node:fs';
import path from 'node:path';

const [downloadDir, profileDir] = process.argv.slice(2).filter((arg) => !arg.startsWith('--'));
const headed = process.argv.includes('--headed');
const login = process.env.LINXO_LOGIN;
const password = process.env.LINXO_PASSWORD;

if (!downloadDir || !profileDir || !login || !password) {
    console.error('Usage: LINXO_LOGIN=... LINXO_PASSWORD=... node linxo-export.mjs <download dir> <profile dir> [--headed]');
    process.exit(1);
}

const LOGIN_URL = 'https://wwws.linxo.com/auth.page#Login';
const HISTORY_URL = 'https://wwws.linxo.com/secured/history.page';
const TIMEOUT = 60000;

fs.mkdirSync(downloadDir, { recursive: true });
fs.mkdirSync(profileDir, { recursive: true });

const context = await chromium.launchPersistentContext(profileDir, {
    // The Chrome installed on the computer (no browser download), or CHROME_PATH
    ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : { channel: 'chrome' }),
    headless: !headed,
    // In Docker: CHROME_ARGS="--no-sandbox --disable-dev-shm-usage"
    args: (process.env.CHROME_ARGS || '').split(' ').filter(Boolean),
    acceptDownloads: true,
    locale: 'fr-FR',
    viewport: { width: 1600, height: 900 },
});
context.setDefaultTimeout(TIMEOUT);
const page = context.pages()[0] ?? await context.newPage();

try {
    // Already logged in (session kept in the profile)?
    await page.goto(HISTORY_URL);
    await page.waitForLoadState('networkidle').catch(() => {});

    if (!page.url().includes('/secured/')) {
        await page.goto(LOGIN_URL);
        const username = page.locator('input[name="username"]');
        await username.waitFor();
        await username.fill(login);
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Je me connecte' }).click();

        try {
            await page.waitForURL(/\/secured\//, { timeout: TIMEOUT });
        } catch (e) {
            // Error message displayed next to the fields (bad password, email confirmation...)
            const message = (await page.locator('body').innerText()).split('\n')
                .map((line) => line.trim())
                .filter((line) => /invalide|incorrect|erron|bloqu|code|vérif|verif|confirm/i.test(line))
                .slice(0, 3)
                .join(' / ');
            throw new Error('Linxo login failed' + (message ? ': ' + message : ' (still on ' + page.url() + ')'));
        }

        await page.goto(HISTORY_URL);
    }

    // The history shows all the transactions by default, the CSV button downloads them
    const csvButton = page.getByRole('button', { name: 'CSV', exact: true });
    await csvButton.waitFor({ state: 'visible' });
    await page.waitForLoadState('networkidle').catch(() => {});

    const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: TIMEOUT * 2 }),
        csvButton.click(),
    ]);

    const filename = path.join(downloadDir, 'linxo-' + Date.now() + '.csv');
    await download.saveAs(filename);
    console.log(filename);
} catch (e) {
    // Screenshot of the page to understand a change of the Linxo website
    const screenshot = path.resolve('storage/logs/linxo-error.png');
    await page.screenshot({ path: screenshot, fullPage: true }).catch(() => {});
    console.error(e.message.split('\n')[0] + ' (screenshot: ' + screenshot + ')');
    process.exitCode = 1;
} finally {
    await context.close();
}

// Crops for the laravel-commission-plans cover, at 1:1 for a 568 px frame (VW=600), from the back office with the
// demo downline (php artisan commissions:demo-seed --month=2026-11). Demo data only.
//   crop-dryrun.png    the admin "Dry run: binary 2026-11" card (the README's dryRun('2026-11', 'binary'))
//   crop-downline.png  the demo distributor Amelia Hart's "My Downline" card
// Usage: PLAYWRIGHT_CORE=... APP_URL=... node crops.mjs ../shots/dark dark
// The scratch app signs in through a scratch-only /dev-login/{email} route and defines the admin gate.
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_CORE || 'playwright-core');
const [out, scheme = 'dark'] = process.argv.slice(2);
const base = process.env.APP_URL || 'http://127.0.0.1:8852';
const b = await chromium.launch({ channel: 'chrome', headless: true });
const p = await (await b.newContext({ viewport: { width: Number(process.env.VW || 600), height: 900 }, deviceScaleFactor: 2, colorScheme: scheme })).newPage();
await p.goto(base + '/dev-login/amelia.hart@example.test');
await p.locator('.card', { hasText: 'My Downline' }).first().screenshot({ path: `${out}/crop-downline.png` });
await p.goto(base + '/commission-plans/admin');
await p.selectOption('select[name=plan]', 'binary');
await p.getByRole('button', { name: 'Run Dry Run' }).click(); await p.waitForLoadState('networkidle');
await p.locator('.card', { hasText: 'Dry run:' }).first().screenshot({ path: `${out}/crop-dryrun.png` });
await b.close();

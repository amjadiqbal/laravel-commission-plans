// Demo frames for laravel-commission-plans, as real screenshots of the back office on the demo downline
// (commissions:demo-seed --month=2026-11; demo data): the demo distributor's downline, the Payout Runs form with
// binary selected, then the dry-run ledger. demo.sh turns them into demo.gif / demo.mp4.
// Usage: PLAYWRIGHT_CORE=... APP_URL=... node demo.mjs <frames dir>
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_CORE || 'playwright-core');
const out = process.argv[2]; const base = process.env.APP_URL || 'http://127.0.0.1:8852';
const b = await chromium.launch({ channel: 'chrome', headless: true });
const p = await (await b.newContext({ viewport: { width: 1000, height: 760 }, colorScheme: 'dark' })).newPage();
await p.goto(base + '/dev-login/amelia.hart@example.test');
await p.screenshot({ path: `${out}/f000.png` });                       // the downline
await p.getByRole('link', { name: 'Payout Runs' }).click(); await p.waitForLoadState('networkidle');
await p.selectOption('select[name=plan]', 'binary');
await p.getByRole('button', { name: 'Run Dry Run' }).hover();
await p.screenshot({ path: `${out}/f001.png` });                       // the form, binary selected
await p.getByRole('button', { name: 'Run Dry Run' }).click(); await p.waitForLoadState('networkidle');
await p.screenshot({ path: `${out}/f002.png` });                       // the dry-run ledger
await b.close();
console.log('frames: 3');

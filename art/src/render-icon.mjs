// Renders art/icon.svg to art/icon.png (512x512, transparent corners) with the installed Chrome.
// Usage, from the repo root: PLAYWRIGHT_CORE=/path/to/playwright-core node art/src/render-icon.mjs
import { createRequire } from 'node:module';
import { readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_CORE || 'playwright-core');
const art = fileURLToPath(new URL('..', import.meta.url));
const svg = await readFile(art + 'icon.svg', 'utf8');
const b = await chromium.launch({ channel: 'chrome', headless: true });
const p = await b.newPage({ viewport: { width: 512, height: 512 } });
await p.setContent(`<html><body style="margin:0;background:transparent">${svg}</body></html>`);
await p.locator('svg').screenshot({ path: art + 'icon.png', omitBackground: true });
await b.close();
console.log('art/icon.png 512x512');

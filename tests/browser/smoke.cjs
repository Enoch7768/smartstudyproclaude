'use strict';

const { chromium, firefox, webkit } = require('playwright');
const AxeBuilder = require('@axe-core/playwright').default;

const baseURL = process.env.SSP_BASE_URL || 'http://127.0.0.1:8080';
const engines = [['chromium', chromium], ['firefox', firefox], ['webkit', webkit]];
const viewports = [
  { name: 'mobile', width: 390, height: 844 },
  { name: 'desktop', width: 1440, height: 900 },
];

(async () => {
  let failures = 0;
  for (const [engineName, engine] of engines) {
    const browser = await engine.launch({ headless: true });
    try {
      for (const viewport of viewports) {
        const context = await browser.newContext({ viewport: { width: viewport.width, height: viewport.height } });
        const page = await context.newPage();
        page.on('pageerror', error => {
          failures++;
          process.stderr.write(`FAIL ${engineName}/${viewport.name}: uncaught page error: ${error.message}\n`);
        });

        if (engineName === 'chromium' && viewport.name === 'desktop') {
          await page.goto(baseURL + '/', { waitUntil: 'domcontentloaded', timeout: 30000 });
          await page.waitForFunction(() => {
            const font = document.getElementById('ssp-web-fonts');
            const styles = Array.from(document.querySelectorAll('link[data-deferred-stylesheet]'));
            return font && font.media === 'all' && styles.length > 0 && styles.every(link => link.media === 'all');
          }, { timeout: 5000 });
          const publicScripts = await page.evaluate(() => performance.getEntriesByType('resource').map(entry => new URL(entry.name).pathname));
          if (!publicScripts.some(path => path.endsWith('/assets/js/public.js')) || publicScripts.some(path => path.endsWith('/assets/js/app.js'))) {
            failures++;
            process.stderr.write('FAIL chromium/desktop: public page loaded the full application bundle instead of the lightweight public bundle\\n');
          } else {
            process.stdout.write('PASS chromium/desktop: public pages use the lightweight public JavaScript bundle\\n');
          }
          const deferredStyles = await page.locator('link[data-deferred-stylesheet]').evaluateAll(links => links.map(link => link.media));
          if (!deferredStyles.length || deferredStyles.some(media => media !== 'all')) {
            failures++;
            process.stderr.write('FAIL chromium/desktop: secondary stylesheets were not promoted after HTML parsing\\n');
          } else {
            process.stdout.write('PASS chromium/desktop: secondary stylesheets do not block initial HTML parsing\\n');
          }
          const fontDelivery = await page.locator('#ssp-web-fonts').evaluate(link => ({
            media: link.media,
            rel: link.rel,
          }));
          if (fontDelivery.media !== 'all' || fontDelivery.rel !== 'stylesheet') {
            failures++;
            process.stderr.write(`FAIL chromium/desktop: web fonts were not promoted after initial HTML parsing (media=${fontDelivery.media})\n`);
          } else {
            process.stdout.write('PASS chromium/desktop: Google Fonts stylesheet is deferred off the initial render-blocking path\n');
          }
        }

        for (const path of ['/', '/courses', '/products']) {
          const response = await page.goto(baseURL + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
          if (!response || response.status() !== 200) {
            failures++;
            process.stderr.write(`FAIL ${engineName}/${viewport.name}: ${path} returned ${response ? response.status() : 'no response'}\n`);
          } else if (!(response.headers()['server-timing'] || '').includes('app;dur=')) {
            failures++;
            process.stderr.write(`FAIL ${engineName}/${viewport.name}: ${path} did not expose application Server-Timing\n`);
          }
          if (!(await page.locator('body').count())) {
            failures++;
            process.stderr.write(`FAIL ${engineName}/${viewport.name}: ${path} has no body\n`);
          }
        }


        if (engineName === 'chromium' && viewport.name === 'desktop') {
          for (const path of ['/', '/courses', '/products']) {
            await page.goto(baseURL + path, { waitUntil: 'domcontentloaded', timeout: 30000 });
            await page.waitForFunction(() => Array.from(document.querySelectorAll('link[rel="stylesheet"]')).every(link => link.sheet !== null), { timeout: 15000 });
            if (!(await page.locator('#ssp-public-contrast').count())) {
              failures++;
              process.stderr.write(`FAIL chromium/desktop: public contrast safeguards are missing on ${path}\\n`);
            }
            const results = await new AxeBuilder({ page })
              .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
              .analyze();
            const blocking = results.violations.filter(item => ['critical', 'serious'].includes(item.impact));
            for (const item of results.violations) {
              process.stdout.write(`A11Y ${path}: ${item.impact} ${item.id} - ${item.help} (${item.nodes.length} node(s))\\n`);
              for (const node of item.nodes) {
                process.stdout.write(`  TARGET ${node.target.join(', ')}\\n  ${(node.failureSummary || '').replace(/\\n/g, ' | ')}\\n`);
              }
            }
            if (blocking.length) {
              failures += blocking.length;
              process.stderr.write(`FAIL chromium/desktop: ${blocking.length} serious/critical accessibility violation(s) on ${path}\\n`);
            } else {
              process.stdout.write(`PASS chromium/desktop accessibility: ${path} has no serious/critical axe violations\\n`);
            }
          }
        }

        if (viewport.name === 'mobile') {
          const menuButton = page.locator('[data-nav-toggle]');
          if (await menuButton.count()) {
            await menuButton.click();
            if (await menuButton.getAttribute('aria-expanded') !== 'true' || !(await page.locator('#primary-nav').evaluate(node => node.classList.contains('open')))) {
              failures++;
              process.stderr.write(`FAIL ${engineName}/mobile: public navigation did not open\\n`);
            }
            await page.keyboard.press('Escape');
            if (await menuButton.getAttribute('aria-expanded') !== 'false') {
              failures++;
              process.stderr.write(`FAIL ${engineName}/mobile: Escape did not close public navigation\\n`);
            }
          }
        }

        const themeButton = page.locator('[data-theme-toggle]');
        if (await themeButton.count()) {
          const beforeTheme = await page.locator('html').getAttribute('data-theme');
          await themeButton.click();
          const afterTheme = await page.locator('html').getAttribute('data-theme');
          if (beforeTheme === afterTheme) {
            failures++;
            process.stderr.write(`FAIL ${engineName}/${viewport.name}: public theme toggle did not change theme\\n`);
          }
          await themeButton.click();
        }

        const dashboard = await page.goto(baseURL + '/dashboard', { waitUntil: 'domcontentloaded' });
        if (!dashboard || !page.url().includes('/login')) {
          failures++;
          process.stderr.write(`FAIL ${engineName}/${viewport.name}: private dashboard did not redirect to login\n`);
        }

        const missing = await page.goto(baseURL + '/browser-test-route-that-does-not-exist', { waitUntil: 'domcontentloaded' });
        if (!missing || missing.status() !== 404) {
          failures++;
          process.stderr.write(`FAIL ${engineName}/${viewport.name}: missing route did not return 404\n`);
        }

        const dimensions = await page.evaluate(() => ({
          viewport: document.documentElement.clientWidth,
          document: document.documentElement.scrollWidth,
        }));
        process.stdout.write(`PASS ${engineName}/${viewport.name}: viewport ${dimensions.viewport}px, document ${dimensions.document}px\n`);
        await context.close();
      }

      if (engineName === 'chromium') {
        const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const page = await context.newPage();
        const client = await context.newCDPSession(page);
        await client.send('Network.enable');
        await client.send('Network.emulateNetworkConditions', {
          offline: false,
          latency: 1500,
          downloadThroughput: 150 * 1024 / 8,
          uploadThroughput: 75 * 1024 / 8,
          connectionType: 'cellular3g',
        });
        const response = await page.goto(baseURL + '/courses', { waitUntil: 'domcontentloaded', timeout: 60000 });
        if (response) {
          await page.waitForFunction(() => Array.from(document.querySelectorAll('link[rel="stylesheet"]')).every(link => link.sheet !== null), { timeout: 45000 });
        }
        if (!response || response.status() !== 200) {
          failures++;
          process.stderr.write('FAIL chromium/slow-3g: courses did not load successfully\n');
        } else {
          const serverTiming = response.headers()['server-timing'] || '';
          const appDuration = serverTiming.match(/app;dur=([0-9.]+)/);
          const metrics = await page.evaluate(() => {
            const navigation = performance.getEntriesByType('navigation')[0];
            const paints = performance.getEntriesByType('paint');
            const firstContentfulPaint = paints.find(entry => entry.name === 'first-contentful-paint');
            const resources = performance.getEntriesByType('resource');
            return {
              ttfbMs: Math.round(navigation ? navigation.responseStart : 0),
              domContentLoadedMs: Math.round(navigation ? navigation.domContentLoadedEventEnd : 0),
              firstContentfulPaintMs: firstContentfulPaint ? Math.round(firstContentfulPaint.startTime) : null,
              resourceCount: resources.length,
              transferredBytes: resources.reduce((total, entry) => total + (entry.transferSize || 0), 0),
            };
          });
          metrics.serverAppMs = appDuration ? Number(appDuration[1]) : null;
          process.stdout.write('PASS chromium/slow-3g: courses loaded under throttled network conditions\n');
          process.stdout.write('PERF chromium/slow-3g: ' + JSON.stringify(metrics) + '\n');
        }
        await context.close();
      }
    } finally {
      await browser.close();
    }
  }

  if (failures > 0) {
    process.stderr.write(`Browser smoke suite failed: ${failures} failure(s).\n`);
    process.exit(1);
  }
  process.stdout.write('Browser smoke suite passed.\n');
})().catch(error => {
  process.stderr.write((error && error.stack) || String(error));
  process.exit(1);
});

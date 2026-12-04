import { chromium } from 'playwright';

const baseUrl = process.env.BASE_URL ?? 'http://127.0.0.1:8096';
const consumerUrl = process.env.CONSUMER_URL ?? '';
const errors = [];

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function signIn(page) {
    await page.goto(`${baseUrl}/`);
    await page.locator('label:has(input[name=user][value=alice])').click();
    await Promise.all([page.waitForURL('**/admin'), page.click('button[type=submit]')]);
}

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await context.newPage();
page.on('console', (message) => {
    if (message.type() === 'error') {
        errors.push(message.text());
    }
});
page.on('pageerror', (error) => errors.push(`pageerror: ${error.message}`));

const dataRequests = [];
page.on('request', (request) => {
    if (request.url().includes('/admin/products/data')) {
        dataRequests.push(request.url());
    }
});

await signIn(page);
await page.goto(`${baseUrl}/admin/products`);
await page.waitForSelector('data-grid.dg-initialized');
await page.waitForTimeout(250);
assert((await page.locator('data-grid tbody tr').filter({ has: page.locator('td') }).count()) >= 3, 'Products grid has rows');
assert(dataRequests.length === 0, 'The initial state must not refetch the data endpoint');
assert((await page.locator('data-grid tbody tr').first().locator('[data-action]').count()) >= 2, 'Row actions render');

const sortRequests = dataRequests.length;
await page.locator('data-grid thead th[data-column-id=price]:not(.dg-filter-cell)').click();
await page.waitForTimeout(500);
assert(dataRequests.length === sortRequests + 1, 'Sorting issues one data request');

const statusSelect = page.locator('data-grid thead tr.dg-head-filters select').first();
await statusSelect.selectOption('inactive');
await page.waitForTimeout(500);
assert(
    (await page.locator('data-grid tbody tr').filter({ has: page.locator('td') }).count()) >= 1,
    'Status filter returns rows',
);

const firstRow = page.locator('data-grid tbody tr.dg-data-row').first();
const viewHref = await firstRow.locator('a[data-action="view"]').getAttribute('href');
assert(viewHref !== null, 'A row exposes its default view action');
await firstRow.locator('td').first().click();
await page.waitForURL(`**${viewHref}`);
assert(new URL(page.url()).pathname === viewHref, 'Row click follows the default view action');

await page.goto(`${baseUrl}/admin/tasks`);
await page.waitForSelector('data-grid.dg-initialized');
await page.waitForTimeout(250);
assert((await page.locator('data-grid tbody tr').filter({ has: page.locator('td') }).count()) >= 1, 'Tasks grid has rows');
assert((await page.locator('data-grid tbody tr').first().locator('[data-action]').count()) === 1, 'Tasks retry action renders');

// Shell: command palette, theme choice, flash toast.
await page.goto(`${baseUrl}/admin`);
await page.keyboard.press('Control+k');
await page.waitForSelector('#admin-palette[open]');
assert(
    await page.evaluate(() => document.activeElement?.closest('#admin-palette') !== null),
    'The palette focuses its search field',
);
await page.keyboard.type('prod');
assert(
    (await page.locator('#admin-palette [role=option][aria-selected=true]').textContent()).includes('Products'),
    'Typing ranks the matching destination first',
);
await Promise.all([page.waitForURL('**/admin/products'), page.keyboard.press('Enter')]);
await page.keyboard.press('Control+k');
await page.waitForSelector('#admin-palette[open]');
await page.keyboard.type('new');
assert(
    (await page.locator('#admin-palette [role=option][aria-selected=true]').textContent()).includes('New product'),
    'The palette offers the current page actions',
);
await page.keyboard.press('Escape');
assert(!(await page.locator('#admin-palette').evaluate((dialog) => dialog.open)), 'Escape closes the palette');

await page.click('#admin-account-trigger');
await page.click('[data-admin-theme=dark]');
assert((await page.evaluate(() => document.documentElement.dataset.theme)) === 'dark', 'Dark theme applies');
await page.reload();
assert((await page.evaluate(() => document.documentElement.dataset.theme)) === 'dark', 'Theme choice persists');
await page.click('#admin-account-trigger');
await page.click('[data-admin-theme=system]');
assert((await page.evaluate(() => document.documentElement.dataset.theme)) === undefined, 'System theme clears the override');

await page.goto(`${baseUrl}/admin/customers/edit/c-1001`);
await Promise.all([page.waitForURL('**/admin/customers/show/c-1001'), page.click('main form button[type=submit]')]);
await page.waitForSelector('#admin-status.is-open');
assert((await page.locator('#admin-status').textContent()).includes('saved'), 'A success flash shows in the status bar');

await page.setViewportSize({ width: 390, height: 844 });
await page.goto(`${baseUrl}/admin`);
await page.click('.admin-drawer-trigger');
await page.waitForSelector('#admin-drawer[open]');
assert(await page.locator('#admin-drawer .nav-link[href$="/admin/customers"]').isVisible(), 'The drawer lists the navigation');
await page.keyboard.press('Escape');
await page.setViewportSize({ width: 390, height: 844 });
await page.goto(`${baseUrl}/admin/customers`);
const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
assert(overflow <= 1, `No horizontal overflow at narrow width (${overflow}px)`);
await page.keyboard.press('Tab');
assert(await page.evaluate(() => document.activeElement !== document.body), 'Keyboard focus reaches an element');

if (consumerUrl !== '') {
    const consumer = await context.newPage();
    const consumerRequests = [];
    consumer.on('request', (request) => {
        if (request.url().includes('/admin/items/data')) {
            consumerRequests.push(request.url());
        }
    });
    await consumer.goto(`${consumerUrl}/admin/items`);
    await consumer.waitForSelector('data-grid.dg-initialized');
    await consumer.waitForTimeout(500);
    assert(consumerRequests.length === 1, 'AJAX-only consumer fetches data once on load');
    assert((await consumer.locator('data-grid tbody tr').filter({ has: consumer.locator('td') }).count()) >= 1, 'Consumer rows render');
}

assert(errors.length === 0, `Browser console errors: ${errors.join(' | ')}`);
console.log('Browser checks passed');
await browser.close();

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
    await page.selectOption('select[name=user]', 'alice');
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

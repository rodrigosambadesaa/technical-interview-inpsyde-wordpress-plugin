const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage();
        const base = process.env.ASSESSMENT_BASE_URL || 'http://127.0.0.1:8080';
        const ajax = base + '/wp-admin/admin-ajax.php?action=assessment_directory_user';
        const response = await page.goto(base + '/assessment-users/');
        assert.equal(response.status(), 200);
        assert.match(response.headers()['content-security-policy'], /default-src 'none'/);
        assert.equal(response.headers()['x-content-type-options'], 'nosniff');
        assert.equal(await page.locator('tbody tr').count(), 3);
        assert.equal(await page.locator('tbody a').count(), 9);
        assert.equal(await page.locator('tbody img').count(), 0);
        if (process.env.ASSESSMENT_TEST_HARDENING !== '0') {
        for (const path of ['src/Directory.php', 'vendor/autoload.php', 'templates/directory.php', 'user-directory.php']) {
            const direct = await page.request.get(base + '/wp-content/plugins/assessment-directory/' + path);
            assert.ok([403, 404].includes(direct.status()), 'Private plugin path: ' + path);
        }
        assert.equal(response.headers()['x-powered-by'], undefined);
        }
        assert.equal(response.headers()['x-frame-options'], 'DENY');
        assert.equal(response.headers()['referrer-policy'], 'no-referrer');
        assert.match(response.headers()['cache-control'], /no-cache|no-store/);
        const initialUrl = page.url();
        await page.locator('a[data-user-id="1"]').first().click();
        await page.getByText('User details loaded.').waitFor();
        assert.match(await page.locator('#fields').textContent(), /alice@example.test/);
        assert.equal(await page.locator('#fields img').count(), 0);
        assert.equal(page.url(), initialUrl);
        await page.locator('a[data-user-id="2"]').nth(1).click();
        await page.getByText('User details loaded.').waitFor();
        assert.match(await page.locator('#fields').textContent(), /Bob/);
        assert.doesNotMatch(await page.locator('#fields').textContent(), /alice@example.test/);
        await page.locator('a[data-user-id="3"]').nth(2).click();
        await page.getByText('Unable to load user details. Please try again.').waitFor();
        assert.equal(await page.locator('#details').isVisible(), false);
        for (const id of ['0', '11', '-1', '1e0', '1%20', 'https%3A%2F%2Fexample.test']) {
            const invalid = await page.request.get(ajax + '&id=' + id);
            assert.equal(invalid.status(), 400, id);
        }
        assert.equal((await page.request.get(ajax + '&id[]=1')).status(), 400);
        assert.equal((await page.request.post(ajax + '&id=1')).status(), 405);
        assert.equal((await page.request.get(ajax + '&id=3')).status(), 503);
        assert.equal((await page.request.post(base + '/assessment-users/')).status(), 405);
        for (const id of ['4','5','6','7','8','9']) {
            const unavailable = await page.request.get(ajax + '&id=' + id);
            assert.equal(unavailable.status(), 503, 'Invalid upstream response ' + id);
            assert.deepEqual(await unavailable.json(), {success: false, data: {message: 'Directory temporarily unavailable.'}});
        }
        for (const id of ['', '01', '1.0', '1%00', '%3Cscript%3E', '1%3B', '%2E%2E%2F', '99999999999999999999']) {
            assert.equal((await page.request.get(ajax + '&id=' + id)).status(), 400, id);
        }
        assert.equal((await page.request.get(ajax)).status(), 400);
        assert.equal((await page.request.put(ajax + '&id=1')).status(), 405);
        const healthy = await page.request.get(base + '/');
        assert.equal(healthy.status(), 200);
        const mobile = await browser.newPage({viewport: {width: 320, height: 640}});
        await mobile.goto(base + '/assessment-users/');
        assert.equal(await mobile.locator('tbody a').count(), 9);
        assert.ok(await mobile.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
        await mobile.locator('a[data-user-id="2"]').last().focus();
        await mobile.keyboard.press('Enter');
        await mobile.getByText('User details loaded.').waitFor();
        assert.equal(await mobile.locator('#fields dd').first().textContent(), '2');
        await mobile.close();
        // Simulate overlapping responses and ensure the last click wins.
        await page.route('**/admin-ajax.php?*', async route => {
            const id = new URL(route.request().url()).searchParams.get('id');
            if (id === '1') await new Promise(resolve => setTimeout(resolve, 600));
            try {
                await route.fulfill({status: 200, contentType: 'application/json', body: JSON.stringify({success: true, data: {id: Number(id), name: 'User ' + id}})});
            } catch (_) { /* A cancelled request is expected. */ }
        });
        await page.locator('a[data-user-id="1"]').first().click();
        await page.locator('a[data-user-id="2"]').first().click();
        await page.getByText('User details loaded.').waitFor();
        assert.equal(await page.locator('#fields dd').first().textContent(), '2');
        await page.waitForTimeout(800);
        assert.equal(await page.locator('#fields dd').first().textContent(), '2');
        console.log('Browser and HTTP security regression checks passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });

const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage();
        const base = 'http://127.0.0.1:8080';
        const ajax = base + '/wp-admin/admin-ajax.php?action=assessment_directory_user';
        const response = await page.goto(base + '/assessment-users/');
        assert.equal(response.status(), 200);
        assert.match(response.headers()['content-security-policy'], /default-src 'none'/);
        assert.equal(response.headers()['x-content-type-options'], 'nosniff');
        assert.equal(await page.locator('tbody tr').count(), 3);
        assert.equal(await page.locator('tbody a').count(), 9);
        assert.equal(await page.locator('tbody img').count(), 0);
        for (const path of ['src/Directory.php', 'vendor/autoload.php', 'templates/directory.php', 'user-directory.php']) {
            const direct = await page.request.get(base + '/wp-content/plugins/assessment-directory/' + path);
            assert.ok([403, 404].includes(direct.status()), 'Private plugin path: ' + path);
        }
        assert.equal(response.headers()['x-powered-by'], undefined);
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
        console.log('Browser and HTTP security regression checks passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });

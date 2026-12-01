const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        const page = await browser.newPage();
        const response = await page.goto('http://127.0.0.1:8080/assessment-users/');
        assert.equal(response.status(), 200, 'Live JSONPlaceholder list must be available');
        assert.equal(await page.locator('tbody tr').count(), 10);
        assert.equal(await page.locator('tbody a').count(), 30);
        const initialUrl = page.url();
        for (const id of ['1', '10']) {
            await page.locator('a[data-user-id="' + id + '"]').first().click();
            await page.getByText('User details loaded.').waitFor();
            assert.equal(await page.locator('#fields dd').first().textContent(), id);
            assert.equal(page.url(), initialUrl);
        }
        console.log('Live JSONPlaceholder browser smoke test passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });

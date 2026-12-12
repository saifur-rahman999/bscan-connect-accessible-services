const assert = require('node:assert/strict');
const { mkdir, readFile } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');
const axe = require('axe-core');

const origin = process.env.BSCAN_TEST_URL || 'http://127.0.0.1:8000';
const email = 'account-preview@example.test';
const password = 'fixture-only-account-passphrase';

async function capture(page, group, name, path) {
    if (path) await page.goto(origin + path);
    await page.locator('main h1').waitFor();
    await page.evaluate(() => document.fonts.ready);
    if (!process.env.BSCAN_SCREENSHOTS) return;
    const dir = join(process.env.BSCAN_SCREENSHOTS, 'accounts', group);
    await mkdir(dir, { recursive: true });
    await page.screenshot({ path: join(dir, name + '.png'), animations: 'disabled' });
}

async function mailLink(expression) {
    const text = (await readFile('storage/logs/laravel.log', 'utf8')).replaceAll('&amp;', '&');
    const matches = [...text.matchAll(expression)];
    assert(matches.length, 'Expected a fixture email in the mail log');
    return matches.at(-1)[0];
}

async function scan(page) {
    await page.evaluate(axe.source);
    const checks = await page.evaluate(async () => {
        const { violations } = await axe.run({
            runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }
        });
        return violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)]);
    });
    assert.deepEqual(checks, [], page.url());
    const overflow = await page.evaluate(() => {
        if (document.documentElement.scrollWidth <= innerWidth) return [];
        return [...document.querySelectorAll('body *')].filter(el => {
            const rect = el.getBoundingClientRect();
            return rect.width && rect.right > innerWidth + 1;
        }).slice(0, 10).map(el => el.tagName + '.' + (typeof el.className === 'string' ? el.className : 'icon'));
    });
    assert.deepEqual(overflow, [], 'Horizontal scroll detected on ' + page.url());
}

async function captureRoutes(page, group, routes) {
    for (const [name, path] of routes) await capture(page, group, name, path);
}

async function run() {
    const browser = await chromium.launch();
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 950 } });
        const guest = await browser.newPage({ viewport: { width: 1440, height: 950 } });
        await captureRoutes(guest, 'english', [
            ['01-registration', '/en/sign-up'], ['02-sign-in', '/en/sign-in'], ['03-forgot-password', '/en/forgot-password']
        ]);
        await captureRoutes(guest, 'bangla', [['22-registration', '/bn/sign-up'], ['23-sign-in', '/bn/sign-in']]);
        await captureRoutes(guest, 'public-regression', [
            ['47-signed-out-home', '/en'], ['49-service-directory', '/en#services'],
            ['50-service-details', '/en/services/131'], ['51-guided-search', '/en/guided-search']
        ]);
        await page.goto(origin + '/en/sign-up');
        await scan(page);
        await page.locator('#account-name').fill('Account preview visitor');
        await page.locator('#account-email').fill(email);
        const field = page.locator('#account-password');
        await field.fill(password);
        const show = page.getByRole('button', { name: 'Show password', exact: true });
        await show.focus();
        await page.keyboard.press('Space');
        assert.equal(await field.getAttribute('type'), 'text');
        assert.equal(await field.inputValue(), password);
        await page.getByRole('button', { name: 'Hide password', exact: true }).press('Enter');
        assert.equal(await field.getAttribute('type'), 'password');
        await page.locator('#account-confirm').fill(password);
        await page.getByRole('button', { name: 'Show confirmation password' }).click();
        assert.equal(await page.locator('#account-confirm').getAttribute('type'), 'text');
        await page.getByRole('button', { name: 'Hide confirmation password' }).click();
        await page.getByRole('button', { name: 'Sign Up', exact: true }).click();
        await page.waitForURL('**/en/account');
        await scan(page);
        await capture(page, 'english', '05-verification-notice');
        await capture(page, 'english', '06-new-account');
        await capture(page, 'english', '10-empty-saved-services', '/en/account/saved-services');
        const verify = await mailLink(/\/en\/account\/verify\/\d+\/[a-f0-9]{40}\?expires=\d+&signature=[a-f0-9]{64}/g);
        await page.goto(origin + verify);
        await page.waitForURL('**/en/account');
        const accountMenu = page.locator('.account-disclosure summary');
        await accountMenu.press('Enter');
        await capture(page, 'english', '08-account-menu');
        await page.locator('.account-disclosure a').first().focus();
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('.account-disclosure').getAttribute('open'), null);
        assert.equal(await accountMenu.evaluate(node => node === document.activeElement), true);
        await capture(page, 'english', '11-preferences', '/en/account/preferences');
        await page.getByLabel('Step-free route to the service', { exact: true }).check();
        await page.getByLabel('Text communication', { exact: true }).check();
        await page.getByRole('button', { name: 'Save preferences' }).click();
        await page.getByText('Your accessibility preferences were updated.').waitFor();
        await capture(page, 'english', '12-preferences-selected');
        await page.goto(origin + '/en/services/1');
        await page.getByRole('button', { name: 'Save to account', exact: true }).click();
        await page.getByText('Service saved to your account.').waitFor();
        await page.getByText('Report a change', { exact: true }).click();
        await page.locator('#report').fill('The building entrance description could be clearer.');
        await page.getByRole('button', { name: 'Send report' }).click();
        await page.getByText('Your report was received.').waitFor();
        await page.locator('#community-reviews summary').click();
        await page.locator('#community-rating-4').check();
        await page.locator('#community-body').fill('The entrance was easy to find and the team answered by text.');
        await page.locator('input[name=experience]').check();
        await page.locator('#community-reviews').scrollIntoViewIfNeeded();
        await capture(page, 'english', '15-review-submission');
        await page.getByRole('button', { name: 'Submit for moderation' }).click();
        await page.getByText('Your review was submitted for moderation.').waitFor();

        const staff = await browser.newPage();
        await staff.goto(origin + '/staff/login');
        await staff.locator('#email').fill('reviewer@example.test');
        await staff.locator('#password').fill('local-test-only-passphrase');
        await staff.getByRole('button', { name: 'Sign in' }).click();
        await staff.waitForURL('**/staff');
        await staff.goto(origin + '/staff/reviews');
        await staff.getByRole('button', { name: 'Publish review' }).click();
        await staff.getByText('Review status updated.').waitFor();
        await guest.goto(origin + '/en/services/1#community-reviews');
        await guest.getByText('4.0 out of 5', { exact: false }).waitFor();
        await capture(guest, 'english', '16-published-review');
        await guest.goto(origin + '/en/forgot-password');
        await guest.locator('#account-email').fill(email);
        await guest.getByRole('button', { name: 'Send a reset link' }).click();
        const reset = await mailLink(/\/en\/reset-password\/[a-f0-9]{64}\?email=account-preview(?:%40|@)example.test/g);
        await capture(guest, 'english', '04-password-reset', reset);

        await captureRoutes(page, 'english', [
            ['07-populated-dashboard', '/en/account'], ['09-saved-services', '/en/account/saved-services'],
            ['13-recommendations', '/en/account/recommendations'], ['14-my-reviews', '/en/account/reviews'],
            ['17-my-reports', '/en/account/reports'], ['18-report-details', '/en/account/reports/1'],
            ['19-settings', '/en/account/settings'], ['21-deletion-confirmation', '/en/account/delete']
        ]);
        await page.goto(origin + '/en/account/settings');
        await page.locator('#change-password summary').click();
        await page.locator('#change-password').scrollIntoViewIfNeeded();
        await capture(page, 'english', '20-change-password');
        await captureRoutes(page, 'bangla', [
            ['24-dashboard', '/bn/account'], ['25-saved-services', '/bn/account/saved-services'],
            ['26-preferences', '/bn/account/preferences'], ['27-recommendations', '/bn/account/recommendations'],
            ['28-reviews', '/bn/account/reviews'], ['29-reports', '/bn/account/reports'], ['30-settings', '/bn/account/settings']
        ]);
        await capture(page, 'public-regression', '48-signed-in-home', '/en');
        await guest.setViewportSize({ width: 390, height: 850 });
        await page.setViewportSize({ width: 390, height: 850 });
        await captureRoutes(guest, 'mobile', [['31-registration', '/en/sign-up'], ['32-sign-in', '/en/sign-in']]);
        await capture(page, 'mobile', '33-dashboard', '/en/account');
        await page.locator('.account-disclosure summary').click();
        await capture(page, 'mobile', '34-navigation');
        await captureRoutes(page, 'mobile', [
            ['35-saved-services', '/en/account/saved-services'], ['36-preferences', '/en/account/preferences'],
            ['37-recommendations', '/en/account/recommendations'], ['39-report-tracking', '/en/account/reports'],
            ['40-settings', '/en/account/settings']
        ]);
        await page.goto(origin + '/en/services/1#community-reviews');
        await page.locator('#community-reviews summary').click();
        await page.locator('#community-rating-1').scrollIntoViewIfNeeded();
        await capture(page, 'mobile', '38-review-form');
        await page.setViewportSize({ width: 320, height: 850 });
        await capture(page, 'accessibility', '41-english-320', '/en/account');
        await scan(page);
        await capture(page, 'accessibility', '42-bangla-320', '/bn/account');
        await scan(page);
        await page.evaluate(() => localStorage.setItem('bscan-display', JSON.stringify({ size: 5 })));
        await capture(page, 'accessibility', '43-bangla-200-percent', '/bn/account/preferences');
        await scan(page);
        await page.evaluate(() => localStorage.setItem('bscan-display', JSON.stringify({ contrast: true })));
        await capture(page, 'accessibility', '44-high-contrast', '/en/account');
        await scan(page);
        await page.locator('.account-disclosure summary').focus();
        await page.keyboard.press('Enter');
        await page.keyboard.press('Tab');
        await capture(page, 'accessibility', '45-keyboard-focus');
        await page.goto(origin + '/bn/account');
        for (const width of [320, 360, 375, 390, 414, 480, 600, 768, 820, 1024, 1280, 1366, 1440, 1536, 1920]) {
            await page.setViewportSize({ width, height: 850 });
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, 'Bangla account at ' + width + 'px');
        }
        await guest.goto(origin + '/en/sign-in');
        await guest.locator('#account-email').fill(email);
        await guest.locator('#account-password').fill('invalid-fixture-password');
        await guest.getByRole('button', { name: 'Sign In', exact: true }).click();
        await guest.getByRole('alert').waitFor();
        await capture(guest, 'accessibility', '46-validation-errors');
    } finally {
        await browser.close();
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; });

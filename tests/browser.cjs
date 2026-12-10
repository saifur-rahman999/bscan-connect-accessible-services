const assert = require('node:assert/strict');
const { chromium } = require(process.env.BSCAN_PLAYWRIGHT || 'playwright');
const axe = require(process.env.BSCAN_AXE || 'axe-core');
const origin = process.env.BSCAN_TEST_URL || 'http://127.0.0.1:8000';

async function scan(page, label) {
    await page.evaluate(axe.source);
    const violations = await page.evaluate(async () => {
        const result = await axe.run({ runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } });
        return result.violations.map((issue) => ({ id: issue.id, targets: issue.nodes.map((node) => node.target) }));
    });
    assert.deepEqual(violations, [], label);
}

async function signIn(page, role) {
    await page.goto(origin + '/staff/login');
    await page.getByLabel('Email', { exact: true }).fill(role + '@example.test');
    await page.getByLabel('Password', { exact: true }).fill('local-test-only-passphrase');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL('**/staff');
}

async function run() {
    const browser = await chromium.launch({
        executablePath: process.env.BSCAN_CHROMIUM || undefined,
        args: ['--no-sandbox'],
    });
    try {
        const visitor = await browser.newPage({ viewport: { width: 320, height: 880 } });
        const home = await visitor.goto(origin + '/');
        assert.equal(home.status(), 200);
        assert.equal(await visitor.locator('html').getAttribute('lang'), 'bn');
        await visitor.keyboard.press('Tab');
        assert.equal(await visitor.locator(':focus').getAttribute('href'), '#main');
        await scan(visitor, 'Bangla mobile directory');
        assert(await visitor.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
        await visitor.getByRole('link', { name: 'English', exact: true }).click();
        assert.equal(await visitor.locator('.category-card').count(), 8);
        const eastCard = visitor.getByRole('article').filter({ hasText: 'East Branch' }).filter({ hasText: 'Computer skills course' });
        const westCard = visitor.getByRole('article').filter({ hasText: 'West Branch' }).filter({ hasText: 'Computer skills course' });
        assert.match(await eastCard.innerText(), /Accessible toilet/);
        assert.doesNotMatch(await westCard.innerText(), /Accessible toilet/);
        await visitor.getByRole('button', { name: 'Training', exact: true }).click();
        await visitor.waitForURL('**/en#services');
        const filtersToggle = visitor.getByText('Filter services', { exact: true });
        await filtersToggle.focus();
        await visitor.keyboard.press('Enter');
        await scan(visitor, 'English mobile filters expanded');
        assert.equal(await visitor.getByLabel('Service category', { exact: true }).inputValue(), 'training');
        const required = visitor.getByRole('group', { name: 'Required access features' });
        await required.getByLabel('Step-free route to the service').check();
        await required.getByLabel('Accessible toilet', { exact: true }).check();
        await visitor.getByRole('button', { name: 'Find services' }).click();
        await visitor.getByText('Confirmed required features', { exact: true }).waitFor();
        assert.equal(await visitor.getByRole('article').count(), 1);
        assert.match(await visitor.getByRole('article').innerText(), /East Branch/);
        assert(!visitor.url().includes('toilet'));
        await scan(visitor, 'English results');
        await visitor.getByRole('link', { name: 'Computer skills course (demo)' }).click();
        await visitor.getByText('Verified by B-SCAN', { exact: true }).waitFor();
        assert.match(await visitor.getByRole('main').innerText(), /4.5 \/ 5/);
        assert.match(await visitor.getByRole('link', { name: 'Find this address on Google Maps' }).getAttribute('href'), /^https:\/\/www.google.com\/maps\/search/);
        await visitor.getByText('Report a change', { exact: true }).click();
        await visitor.getByLabel('What changed?').fill('Fixture report about the entrance.');
        await visitor.getByLabel('Reply contact (optional)').fill('tester@example.test');
        await visitor.getByRole('button', { name: 'Send report' }).click();
        await visitor.getByText('Your report was received.', { exact: true }).waitFor();
        await scan(visitor, 'service detail');
        assert.equal(await visitor.getByRole('heading', { name: 'Plan your visit', exact: true }).count(), 1);
        assert.equal(await visitor.locator('title').textContent(), 'Computer skills course (demo) · B-SCAN connect');
        await visitor.getByRole('link', { name: 'East Branch (demo)', exact: true }).click();
        await visitor.getByRole('heading', {name: 'East Branch (demo)', exact: true}).waitFor();
        await scan(visitor, 'branch profile');
        assert.equal((await visitor.goto(origin + '/staff/evidence')).url(), origin + '/staff/login');
        await scan(visitor, 'staff sign-in');

        const reviewer = await browser.newPage({ viewport: { width: 1150, height: 900 } });
        await signIn(reviewer, 'reviewer');
        await scan(reviewer, 'staff dashboard');
        await reviewer.getByText('Fixture report about the entrance.', { exact: true }).waitFor();
        await reviewer.getByRole('button', { name: 'Close correction 1' }).click();
        await reviewer.getByText('Correction closed.', { exact: true }).waitFor();
        await reviewer.getByRole('link', { name: 'Provider form intake' }).click();
        await scan(reviewer, 'staff form upload');
        for (const count of [1, 0]) {
            await reviewer.locator('#csv').setInputFiles({
                name: 'fictional-form.csv', mimeType: 'text/csv',
                buffer: Buffer.from('স্থান,প্রকাশের অনুমতি,ব্যক্তিগত যোগাযোগ\nনমুনা,হ্যাঁ,private@example.test\n'),
            });
            await reviewer.getByRole('button', { name: 'Stage responses' }).click();
            await reviewer.getByText(new RegExp(count + ' new private responses staged')).waitFor();
        }
        await reviewer.getByRole('link', { name: 'Response 1' }).click();
        await reviewer.getByText('View private response and all answered questions', { exact: true }).click();
        await reviewer.getByText('private@example.test', { exact: true }).waitFor();
        await scan(reviewer, 'staff form evidence and consent review');
        await reviewer.getByLabel('Place', { exact: true }).selectOption('1');
        await reviewer.getByLabel('Publication permission').selectOption('allowed');
        await reviewer.getByRole('button', { name: 'Save review' }).click();
        await reviewer.getByText('Evidence review saved.', { exact: true }).waitFor();

        await reviewer.goto(origin + '/staff/audit?place=1');
        await scan(reviewer, 'staff assessment form');
        const today = new Date().toISOString().slice(0, 10);
        await reviewer.getByLabel('Assessment date').fill(today);
        await reviewer.getByLabel('Valid through').fill(today);
        await reviewer.getByLabel('Rating', { exact: true }).selectOption('7');
        await reviewer.getByLabel('B-SCAN rubric version').fill('demo');
        await reviewer.getByLabel('Private evidence and rating rationale').fill('Fictional reassessment');
        const course = reviewer.getByRole('group', { name: 'Computer skills course (demo)' });
        await course.getByLabel('Step-free route to the service', { exact: true }).selectOption('available');
        await course.getByLabel('Accessible toilet', { exact: true }).selectOption('conditional');
        await course.getByLabel('Public note for Accessible toilet', { exact: true }).fill('Request a key in advance.');
        await reviewer.getByRole('button', { name: 'Approve and publish' }).click();
        await reviewer.getByText('Assessment approved.', { exact: true }).waitFor();
        await visitor.goto(origin + '/en/services/1');
        assert.match(await visitor.getByRole('main').innerText(), /3.5 \/ 5/);
        await visitor.getByText('Initial rating from form review', { exact: false }).waitFor();
        assert(!(await visitor.getByRole('main').innerText()).includes('private@example.test'));
        await visitor.goto(origin + '/en');
        await visitor.getByText('No published services match these choices.', { exact: true }).waitFor();
        await reviewer.getByRole('button', { name: 'Suspend current assessment' }).click();
        await reviewer.getByText('Current assessment suspended.', { exact: true }).waitFor();
        await visitor.goto(origin + '/en/services/1');
        await visitor.getByText('No current rating', { exact: true }).waitFor();

        const editor = await browser.newPage();
        await signIn(editor, 'editor');
        const restricted = await editor.goto(origin + '/staff/audit?place=1');
        assert.equal(restricted.status(), 403);
        await editor.goto(origin + '/staff/catalogue/places?edit=1');
        await editor.getByLabel('Consent', { exact: true }).selectOption('0');
        await editor.getByRole('button', { name: 'Save record' }).click();
        await editor.getByText('Record saved.', { exact: true }).waitFor();
        assert.equal((await visitor.goto(origin + '/en/services/1')).status(), 404);
        console.log('Browser checks passed: guest search, keyboard, bilingual pages, 10 axe scans, maps link, corrections, CSV deduplication, role restrictions, rating revisions, suspension and withdrawn consent.');
    } finally {
        await browser.close();
    }
}
run().catch((error) => { console.error(error); process.exitCode = 1; });

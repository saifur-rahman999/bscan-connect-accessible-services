const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require(process.env.BSCAN_PLAYWRIGHT || 'playwright');
const axe = require(process.env.BSCAN_AXE || 'axe-core');
const catalogue = require('../database/catalogue.json');
const origin = process.env.BSCAN_TEST_URL || 'http://127.0.0.1:8000';

async function screenshot(page, name) {
    const destination = process.env.BSCAN_SCREENSHOTS;
    if (!destination) return;
    await mkdir(destination, { recursive: true });
    await page.screenshot({ path: join(destination, name + '.png'), animations: 'disabled' });
}

async function checkReflow(page, label) {
    const overflow = await page.evaluate(() => {
        const width = document.documentElement.scrollWidth;
        const offenders = width <= innerWidth ? [] : [...document.querySelectorAll('body *')].filter((element) => {
            const bounds = element.getBoundingClientRect();
            return bounds.width > 0 && (bounds.right > innerWidth + 1 || bounds.left < -1);
        }).slice(0, 12).map(element => element.tagName + ' ' + element.className);
        return { width, viewport: innerWidth, offenders };
    });
    assert(overflow.width <= overflow.viewport, label + ' ' + JSON.stringify(overflow));
}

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

async function checkGuidedSearch(browser) {
    const page = await browser.newPage({ viewport: { width: 320, height: 880 } });
    await page.addInitScript(() => {
        window.SpeechRecognition = class {
            start() {
                window.recognitionLanguage = this.lang;
                this.onstartTimer = setTimeout(() => this.onstart(), 0);
                if (sessionStorage.getItem('denySpeech')) {
                    setTimeout(() => {
                        this.onerror({ error: 'not-allowed' });
                        this.onend();
                    }, 10);
                }
            }
            stop() {
                setTimeout(() => {
                    this.onresult({ resultIndex: 0, results: [[{ transcript: 'আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই' }]] });
                    this.onend();
                }, 0);
            }
            abort() { clearTimeout(this.onstartTimer); }
        };
    });
    await page.goto(origin + '/bn');
    assert.equal(await page.getByRole('searchbox', { name: 'কী সেবা চান, নিজের ভাষায় বলুন' }).count(), 1);
    await scan(page, 'Bangla homepage guided search with voice controls');
    await page.getByRole('button', { name: 'কথা বলুন', exact: true }).click();
    await page.getByText('শোনা হচ্ছে…', { exact: true }).waitFor();
    assert.equal(await page.evaluate(() => window.recognitionLanguage), 'bn-BD');
    await page.getByRole('button', { name: 'মাইক্রোফোন বন্ধ করুন' }).click();
    await page.getByText('লেখাটি দেখে প্রয়োজনে সম্পাদনা করুন।').waitFor();
    assert.equal(await page.locator('#description').inputValue(), 'আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই');
    await page.locator('.hero-search').getByRole('button', { name: 'খুঁজুন', exact: true }).click();
    assert.equal(await page.locator('[name="area"]').inputValue(), '');
    assert.equal(await page.getByRole('combobox', { name: 'সেবার ধরন', exact: true }).inputValue(), 'education');
    assert.equal(await page.locator('#guided-age').inputValue(), '6');
    await screenshot(page, 'bangla-guided-mobile');
    await scan(page, 'Bangla guided follow-up form');
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
    const areaSearch = page.getByRole('searchbox', { name: 'এলাকা খুঁজুন' });
    assert(!(await areaSearch.isVisible()));
    await page.locator('.area-dropdown > summary').click();
    await page.waitForFunction(() => document.activeElement.id === 'guided-area-search');
    assert(await page.locator('#guided-area option').count() > 200);
    await areaSearch.fill('ব');
    assert.equal(await page.locator('#guided-area option[value="বাড্ডা"]').count(), 1);
    assert.equal(await page.locator('#guided-area option[value="মিরপুর"]').count(), 0);
    await areaSearch.fill('বন');
    assert.equal(await page.locator('#guided-area option[value="বনানী"]').count(), 1);
    assert.equal(await page.locator('#guided-area option[value="বনশ্রী"]').count(), 1);
    assert.equal(await page.locator('#guided-area option[value="বাড্ডা"]').count(), 0);
    await areaSearch.fill('মিরপুর');
    await areaSearch.press('Enter');
    assert.equal(await page.locator('[name="area"]').inputValue(), 'মিরপুর');
    assert(!(await areaSearch.isVisible()));
    await page.getByRole('checkbox', { name: 'ব্রেইল শেখার সুবিধা', exact: true }).check();
    await page.getByRole('button', { name: 'মিল আছে এমন সেবা দেখুন' }).click();
    assert.equal(await page.getByRole('article').count(), 2);
    for (const result of await page.getByRole('article').all()) {
        assert.match(await result.innerText(), /ব্রেইল শেখার সুবিধা/);
    }

    await page.evaluate(() => sessionStorage.setItem('denySpeech', '1'));
    await page.goto(origin + '/en/guided-search');
    await page.getByRole('button', { name: 'Speak' }).click();
    await page.getByText('Microphone access was denied. You can continue by typing.').waitFor();
    await page.getByLabel('What do you need?').fill('I need a clinic in Mirpur');
    await page.getByRole('button', { name: 'Continue' }).click();
    assert.equal(await page.getByRole('combobox', { name: 'Service category' }).inputValue(), 'health');
    assert.equal(await page.locator('[name="area"]').inputValue(), 'মিরপুর');

    await page.setViewportSize({ width: 1080, height: 900 });
    await page.goto(origin + '/en/guided-search?start=1');
    await page.getByLabel('What do you need?').fill('আমি রেস্টুরেন্টে যেতে চাই বনশ্রীতে র‍্যাম্প থাকতে হবে');
    await page.getByRole('button', { name: 'Continue' }).click();
    const access = page.locator('#guided-step-free');
    assert.equal(await access.isChecked(), true);
    assert.equal(await page.locator('input[name="access_mode"][value="required"]').isChecked(), true);
    assert.equal(await page.getByRole('checkbox', { name: 'Accessible lift', exact: true }).count(), 1);
    await access.scrollIntoViewIfNeeded();
    await screenshot(page, 'guided-bangla-ramp-required');
    await access.uncheck();
    assert.equal(await access.isChecked(), false);
    await access.check();
    await page.getByRole('button', { name: 'View matching services' }).click();
    await page.locator('.result-card').first().waitFor();
    for (const card of await page.locator('.result-card').all()) {
        assert.match(await card.innerText(), /Step-free route to the service/);
    }

    await page.close();

    const noSpeech = await browser.newPage();
    await noSpeech.addInitScript(() => {
        window.SpeechRecognition = undefined;
        window.webkitSpeechRecognition = undefined;
    });
    await noSpeech.goto(origin + '/en/guided-search');
    assert.equal(await noSpeech.getByRole('button', { name: 'Speak' }).count(), 0);
    await noSpeech.getByLabel('What do you need?').fill('I need a job');
    await noSpeech.getByRole('button', { name: 'Continue' }).click();
    assert.equal(await noSpeech.getByRole('combobox', { name: 'Service category' }).inputValue(), 'employment');
    await noSpeech.getByRole('button', { name: 'View matching services' }).click();
    await noSpeech.getByRole('region', { name: 'Applied filters' }).waitFor();
    await noSpeech.getByRole('link', { name: 'B-SCAN Connect', exact: true }).click();
    await noSpeech.getByRole('heading', { name: 'Find services that meet your needs' }).waitFor();
    assert.equal(await noSpeech.getByRole('region', { name: 'Applied filters' }).count(), 0);
    await noSpeech.close();
}

async function run() {
    const browser = await chromium.launch({
        executablePath: process.env.BSCAN_CHROMIUM || undefined,
        args: ['--no-sandbox'],
    });
    try {
        await checkGuidedSearch(browser);
        const preferencesPage = await browser.newPage({ viewport: { width: 1280, height: 900 } });
        await preferencesPage.goto(origin + '/en');
        await screenshot(preferencesPage, 'english-home-desktop');
        await scan(preferencesPage, 'English desktop homepage');
        await preferencesPage.locator('.preferences > summary').click();
        await preferencesPage.locator('.site-header .brand').hover();
        await preferencesPage.locator('.site-header').click({ position: { x: 8, y: 8 } });
        assert.equal(await preferencesPage.locator('.preferences').getAttribute('open'), null);
        await preferencesPage.locator('.preferences > summary').click();
        const increase = preferencesPage.getByRole('button', { name: 'Increase text size' });
        for (let index = 0; index < 5; index++) await increase.click();
        await preferencesPage.getByLabel('High contrast').check();
        await preferencesPage.getByLabel('Reduce motion').check();
        await preferencesPage.getByLabel('Underline links').check();
        assert.equal(await preferencesPage.locator('#text-size-value').innerText(), '200%');
        await screenshot(preferencesPage, 'english-large-text-desktop');
        await checkReflow(preferencesPage, 'English 200% text on desktop');
        await preferencesPage.keyboard.press('Escape');
        await preferencesPage.getByRole('link', { name: 'বাংলা', exact: true }).click();
        assert.equal(await preferencesPage.locator('html').getAttribute('data-contrast'), '');
        await preferencesPage.setViewportSize({ width: 320, height: 900 });
        await screenshot(preferencesPage, 'bangla-large-text-mobile');
        await checkReflow(preferencesPage, 'Bangla 200% text at 320 pixels');
        await preferencesPage.goto(origin + '/bn/sign-up');
        await checkReflow(preferencesPage, 'Bangla registration at 200% on mobile');
        await scan(preferencesPage, 'Bangla registration');
        await screenshot(preferencesPage, 'bangla-registration-mobile');
        await preferencesPage.context().grantPermissions(['clipboard-read', 'clipboard-write']);
        await preferencesPage.addInitScript(() => Object.defineProperty(navigator, 'share', { value: undefined }));
        await preferencesPage.goto(origin + '/en/services/1?map=1#visit');
        await preferencesPage.getByRole('button', { name: 'Share service', exact: true }).click();
        await preferencesPage.getByText('Service link copied.', { exact: true }).waitFor();
        assert.equal(await preferencesPage.evaluate(() => navigator.clipboard.readText()), origin + '/en/services/1');
        await preferencesPage.getByRole('button', { name: 'Copy address', exact: true }).click();
        await preferencesPage.getByText('Address copied.', { exact: true }).waitFor();
        assert.match(await preferencesPage.evaluate(() => navigator.clipboard.readText()), /MP-E12/);
        await preferencesPage.getByRole('button', { name: 'Save service', exact: true }).click();
        assert.equal(await preferencesPage.getByRole('button', { name: 'Save service', exact: true }).getAttribute('aria-pressed'), 'true');
        await preferencesPage.getByRole('link', { name: 'Saved services', exact: true }).click();
        await preferencesPage.getByRole('link', { name: 'Computer skills course', exact: true }).waitFor();
        await preferencesPage.getByRole('button', { name: /^Remove saved service/ }).click();
        await preferencesPage.getByText('You have no saved services in this browser.').waitFor();
        await preferencesPage.evaluate(() => localStorage.removeItem('bscan-display'));
        await preferencesPage.setViewportSize({ width: 1440, height: 900 });
        await preferencesPage.goto(origin + '/en?page=2#services');
        const pagination = preferencesPage.getByRole('navigation', { name: 'Results pages' });
        const pageCount = pagination.getByText('Page 2 of 7', { exact: true });
        await pageCount.scrollIntoViewIfNeeded();
        const [pagerBox, countBox, nextBox] = await Promise.all([
            pagination.boundingBox(), pageCount.boundingBox(), pagination.getByRole('link', { name: 'Next page' }).boundingBox()
        ]);
        assert(Math.abs(countBox.x + countBox.width / 2 - (pagerBox.x + pagerBox.width / 2)) < 2, 'Page count is centered in results');
        assert(Math.abs(countBox.y + countBox.height / 2 - (nextBox.y + nextBox.height / 2)) < 2, 'Page count is vertically aligned with controls');
        await screenshot(preferencesPage, 'directory-pagination-desktop');
        await preferencesPage.goto(origin + '/en/sign-in');
        await scan(preferencesPage, 'English shared sign-in');
        await screenshot(preferencesPage, 'english-shared-sign-in');
        const accountPage = await browser.newPage({ viewport: { width: 1280, height: 900 } });
        await accountPage.goto(origin + '/en/sign-up');
        await accountPage.getByLabel('Name', { exact: true }).fill('Directory browser fixture');
        await accountPage.getByLabel('Email address', { exact: true }).fill('directory-browser@example.test');
        await accountPage.getByLabel('Password', { exact: true }).fill('local-browser-test-passphrase');
        await accountPage.getByLabel('Confirm password', { exact: true }).fill('local-browser-test-passphrase');
        await accountPage.getByRole('button', { name: 'Sign Up' }).click();
        await accountPage.waitForURL('**/en/account');
        await scan(accountPage, 'Directory account dashboard');
        await screenshot(accountPage, 'english-account-dashboard');
        await accountPage.close();
        await preferencesPage.close();

        const noScript = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 768, height: 900 } });
        await noScript.goto(origin + '/bn/guided-search');
        await noScript.locator('#description').fill('আমি রেস্টুরেন্টে যেতে চাই বনশ্রীতে।');
        await noScript.getByRole('button', { name: 'এগিয়ে যান' }).click();
        assert.equal(await noScript.locator('#guided-subcategory').inputValue(), 'cafe');
        assert.equal(await noScript.locator('[name="area"]').inputValue(), 'বনশ্রী');
        await noScript.getByRole('button', { name: 'মিল আছে এমন সেবা দেখুন' }).click();
        assert(await noScript.locator('.result-card').count() > 0);
        await screenshot(noScript, 'bangla-results-tablet');
        await noScript.close();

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
        assert.equal(await visitor.locator('.category-card').first().evaluate((card) => getComputedStyle(card).backgroundColor), 'rgb(255, 255, 255)');
        assert.equal(await visitor.locator('.result-card').first().evaluate((card) => getComputedStyle(card).backgroundColor), 'rgb(255, 255, 255)');
        assert.equal(await visitor.locator('.result-card-body').first().evaluate((card) => getComputedStyle(card).backgroundImage), 'none');
        const eastCard = visitor.getByRole('article').filter({ hasText: 'East Branch' }).filter({ hasText: 'Computer skills course' });
        const westCard = visitor.getByRole('article').filter({ hasText: 'West Branch' }).filter({ hasText: 'Computer skills course' });
        assert.match(await eastCard.innerText(), /Accessible toilet/);
        assert.doesNotMatch(await westCard.innerText(), /Accessible toilet/);
        await visitor.getByRole('button', { name: 'Training', exact: true }).click();
        await visitor.waitForURL('**/en#services');
        const filtersToggle = visitor.getByRole('button', { name: /^Filters/ });
        await filtersToggle.focus();
        await visitor.keyboard.press('Enter');
        await visitor.getByRole('dialog', { name: 'Filters' }).waitFor();
        await visitor.keyboard.press('Escape');
        await visitor.waitForFunction(() => document.activeElement.id === 'open-filters');
        await visitor.keyboard.press('Enter');
        await screenshot(visitor, 'english-filters-mobile');
        await scan(visitor, 'English mobile filters expanded');
        assert.equal(await visitor.getByLabel('Service category', { exact: true }).inputValue(), 'training');
        await visitor.getByLabel('Service or organization name').fill('Computer skills course');
        const features = visitor.getByRole('group', { name: 'Accessibility features' });
        await features.getByLabel('Step-free route to the service').check();
        await features.getByLabel('Accessible toilet', { exact: true }).check();
        assert(await visitor.getByRole('radio', { name: /^Require all selected features/ }).isChecked());
        const areaPicker = visitor.locator('.area-dropdown > summary');
        const areaSearch = visitor.getByRole('searchbox', { name: 'Search areas' });
        await areaPicker.click();
        await visitor.waitForFunction(() => document.activeElement.id === 'service-area-search');
        await areaSearch.fill('B');
        assert.equal(await visitor.locator('#service-area option[value="বাড্ডা"]').count(), 1);
        assert.equal(await visitor.locator('#service-area option[value="মতিঝিল"]').count(), 0);
        await areaSearch.fill('Dhaka South Ward 75');
        await areaSearch.press('Enter');
        assert.equal(await visitor.locator('[name="area"]').inputValue(), 'ঢাকা দক্ষিণ ওয়ার্ড ৭৫');
        await areaPicker.click();
        await visitor.waitForFunction(() => document.activeElement.id === 'service-area-search');
        await areaSearch.fill('Mirpur');
        await visitor.getByRole('button', { name: 'Choose area', exact: true }).click();
        assert.equal(await visitor.locator('[name="area"]').inputValue(), 'মিরপুর');
        await visitor.getByRole('button', { name: 'Find services' }).click();
        await visitor.getByText('Confirmed required features', { exact: true }).waitFor();
        assert.equal(await visitor.getByRole('article').count(), 1);
        assert.match(await visitor.getByRole('article').innerText(), /East Branch/);
        assert.match(await visitor.getByRole('article').innerText(), /Accessibility Rating/);
        const applied = visitor.getByRole('region', { name: 'Applied filters' });
        assert.match(await applied.innerText(), /Training/);
        assert.match(await applied.innerText(), /Required · Accessible toilet/);
        assert.equal(await applied.getByRole('button', { name: 'Clear all' }).count(), 1);
        assert(!visitor.url().includes('toilet'));
        await scan(visitor, 'English results');
        await visitor.getByRole('link', { name: 'Computer skills course' }).click();
        await visitor.locator('.service-assessment').getByText('Example listing', { exact: true }).waitFor();
        assert.match(await visitor.getByRole('main').innerText(), /4.5 \/ 5/);
        assert.equal(await visitor.locator('#access-features li').count(), Object.keys(catalogue.features).length);
        assert.match(await visitor.locator('#access-features li').filter({ hasText: 'Accessible lift' }).innerText(), /Available/);
        assert(await visitor.getByRole('heading', { name: 'What the service includes' }).isVisible());
        assert(await visitor.getByRole('heading', { name: 'How to prepare' }).isVisible());
        assert.match(await visitor.locator('#service-activities + p').innerText(), /browser/);
        assert(await visitor.locator('#service-overview').evaluate((overview) =>
            Boolean(overview.compareDocumentPosition(document.getElementById('access-features')) & Node.DOCUMENT_POSITION_FOLLOWING)));
        await visitor.getByRole('navigation', { name: 'On this page' }).getByRole('link', { name: 'Plan your visit' }).click();
        await visitor.waitForURL('**/services/1#visit');
        assert.equal(await visitor.locator(':focus').getAttribute('id'), 'visit');
        assert.match(await visitor.locator('#visit address').innerText(), /Plot MP-E12.*Mirpur Section 10/);
        assert.match(await visitor.getByRole('link', { name: 'Find this area on Google Maps' }).getAttribute('href'), /^https:\/\/www.google.com\/maps\/search/);
        assert.equal(await visitor.getByRole('link', { name: 'Get directions in Google Maps' }).count(), 0);
        await visitor.getByText('Report a change', { exact: true }).click();
        await visitor.getByLabel('What changed?').fill('Fixture report about the entrance.');
        await visitor.getByLabel('Reply contact (optional)').fill('tester@example.test');
        await visitor.getByRole('button', { name: 'Send report' }).click();
        await visitor.getByText('Your report was received.', { exact: true }).waitFor();
        await screenshot(visitor, 'english-service-mobile');
        await scan(visitor, 'service detail');
        assert.equal(await visitor.getByRole('heading', { name: 'Plan your visit', exact: true }).count(), 1);
        assert.equal(await visitor.locator('title').textContent(), 'Computer skills course · B-SCAN Connect');
        await visitor.getByRole('link', { name: 'East Branch', exact: true }).click();
        await visitor.getByRole('heading', {name: 'East Branch', exact: true}).waitFor();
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
        const course = reviewer.getByRole('group', { name: 'Computer skills course' });
        await course.getByLabel('Step-free route to the service', { exact: true }).selectOption('available');
        await course.getByLabel('Accessible toilet', { exact: true }).selectOption('conditional');
        await course.getByLabel('Public note for Accessible toilet', { exact: true }).fill('Request a key in advance.');
        await reviewer.getByRole('button', { name: 'Approve and publish' }).click();
        await reviewer.getByText('Assessment approved.', { exact: true }).waitFor();
        await visitor.goto(origin + '/en/services/1');
        assert.match(await visitor.getByRole('main').innerText(), /3.5 \/ 5/);
        await visitor.locator('.service-assessment').getByText('Example form review', { exact: false }).waitFor();
        assert(!(await visitor.getByRole('main').innerText()).includes('private@example.test'));
        await visitor.goto(origin + '/en');
        await visitor.getByText('No published services match these choices.', { exact: true }).waitFor();
        await reviewer.getByRole('button', { name: 'Suspend current assessment' }).click();
        await reviewer.getByText('Current assessment suspended.', { exact: true }).waitFor();
        await visitor.goto(origin + '/en/services/1');
        await visitor.locator('.service-assessment').getByText('No current rating', { exact: true }).waitFor();

        const editor = await browser.newPage();
        await signIn(editor, 'editor');
        const restricted = await editor.goto(origin + '/staff/audit?place=1');
        assert.equal(restricted.status(), 403);
        await editor.goto(origin + '/staff/catalogue/places?edit=1');
        await editor.getByLabel('Consent', { exact: true }).selectOption('0');
        await editor.getByRole('button', { name: 'Save record' }).click();
        await editor.getByText('Record saved.', { exact: true }).waitFor();
        assert.equal((await visitor.goto(origin + '/en/services/1')).status(), 404);
        console.log('Browser checks passed: guided search, simulated voice input and fallback, 12 axe scans, regular search, keyboard, bilingual pages, maps, corrections, CSV intake, and staff workflows.');
    } finally {
        await browser.close();
    }
}
run().catch((error) => { console.error(error); process.exitCode = 1; });

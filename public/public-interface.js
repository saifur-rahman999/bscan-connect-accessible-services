const page = document.documentElement;
const preferenceKey = 'bscan-display';
const preferencePanel = document.getElementById('access-preferences');
const mobileNavigation = document.getElementById('navigation-toggle');
const navigation = document.getElementById('public-navigation');
const narrowNavigation = window.matchMedia('(max-width: 48em)');
const languageLink = document.querySelector('[data-language-link]');

function readPresentation(key) {
    try {
        return JSON.parse(localStorage.getItem(key));
    } catch {
        return null;
    }
}

function savePresentation(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // The current page still works when the browser disables local storage.
    }
}

if (preferencePanel) {
    const sizes = [100, 112, 125, 150, 175, 200];
    const defaults = { size: 0, contrast: false, motion: false, underline: false };
    let preferences = { ...defaults, ...readPresentation(preferenceKey) };
    const displayControls = preferencePanel.querySelector('form');
    const sizeControls = [...displayControls.querySelectorAll('[data-text-size]')];
    const toggleNames = ['contrast', 'motion', 'underline'];
    if (!Number.isInteger(preferences.size) || !sizes[preferences.size]) preferences.size = 0;

    function showPreferences() {
        page.style.fontSize = preferences.size === 0 ? '' : sizes[preferences.size] + '%';
        page.toggleAttribute('data-large-text', sizes[preferences.size] >= 150);
        displayControls.querySelector('output').value = sizes[preferences.size] + '%';
        for (const name of toggleNames) {
            const enabled = preferences[name] === true;
            page.toggleAttribute('data-' + name, enabled);
            displayControls.elements.namedItem(name).checked = enabled;
        }
        sizeControls[0].disabled = preferences.size === 0;
        sizeControls[1].disabled = preferences.size === sizes.length - 1;
    }

    function applyPreferences() {
        showPreferences();
        savePresentation(preferenceKey, preferences);
    }

    for (const button of sizeControls) {
        button.addEventListener('click', () => {
            preferences.size += Number(button.dataset.textSize);
            applyPreferences();
            if (button.disabled) displayControls.querySelector('[data-reset-size]').focus();
        });
    }
    displayControls.querySelector('[data-reset-size]').addEventListener('click', () => {
        preferences.size = 0;
        applyPreferences();
    });
    displayControls.addEventListener('change', (event) => {
        if (!toggleNames.includes(event.target.name)) return;
        preferences[event.target.name] = event.target.checked;
        applyPreferences();
    });
    displayControls.addEventListener('reset', (event) => {
        event.preventDefault();
        preferences = { ...defaults };
        applyPreferences();
    });
    preferencePanel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && preferencePanel.open) {
            event.preventDefault();
            preferencePanel.open = false;
            preferencePanel.querySelector('summary').focus();
        }
    });
    function dismissPreferences(event) {
        if (preferencePanel.open && !preferencePanel.contains(event.target)) {
            preferencePanel.open = false;
        }
    }
    document.addEventListener('click', dismissPreferences);
    document.addEventListener('focusin', dismissPreferences);
    showPreferences();
    preferencePanel.hidden = false;
}

if (mobileNavigation && navigation) {
    function showNavigation(open) {
        mobileNavigation.hidden = !narrowNavigation.matches;
        navigation.hidden = narrowNavigation.matches && !open;
        mobileNavigation.setAttribute('aria-expanded', String(narrowNavigation.matches && open));
    }
    mobileNavigation.addEventListener('click', () => showNavigation(navigation.hidden));
    mobileNavigation.closest('header').addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && narrowNavigation.matches && !navigation.hidden && !event.defaultPrevented) {
            showNavigation(false);
            mobileNavigation.focus();
        }
    });
    navigation.addEventListener('click', (event) => {
        if (narrowNavigation.matches && event.target.closest('a')) {
            showNavigation(false);
            mobileNavigation.focus();
        }
    });
    narrowNavigation.addEventListener('change', () => showNavigation(false));
    showNavigation(false);
}

if (languageLink) {
    const alternate = languageLink.href;
    const syncLanguageLink = () => { languageLink.href = alternate + location.hash; };
    window.addEventListener('hashchange', syncLanguageLink);
    syncLanguageLink();
}

for (const checklist of document.querySelectorAll('[data-feature-list]')) {
    const form = checklist.closest('form');
    const category = form.elements.namedItem('category');
    const needs = [...form.querySelectorAll('[name="needs[]"]')];
    const suggestions = [...checklist.querySelectorAll('[data-suggest-needs]')];
    const status = checklist.querySelector('[data-suggestion-status]');
    function updateSuggestions(announce) {
        const selected = needs.filter(input => input.checked).map(input => input.value);
        let changed = false;
        for (const hint of suggestions) {
            const fromNeeds = hint.dataset.suggestNeeds.split(' ').some(need => selected.includes(need));
            const forEducation = category?.value === 'education' && selected.includes('vision') && hint.dataset.educationVision === 'true';
            const hidden = !fromNeeds && !forEducation;
            changed ||= hint.hidden !== hidden;
            hint.hidden = hidden;
            const feature = hint.closest('.access-option').querySelector('input');
            if (hidden) {
                feature.removeAttribute('aria-describedby');
            } else {
                feature.setAttribute('aria-describedby', hint.id);
            }
        }
        if (announce && changed) status.textContent = checklist.dataset.suggestionsMessage;
    }
    form.addEventListener('change', (event) => {
        if (event.target === category || needs.includes(event.target)) updateSuggestions(true);
    });
    updateSuggestions(false);
}

const share = document.querySelector('[data-share-service]');
const copyAddress = document.querySelector('[data-copy-address]');
if (share && (navigator.share || navigator.clipboard)) {
    const status = document.querySelector('[data-share-status]');
    share.hidden = false;
    share.addEventListener('click', async () => {
        const url = new URL(share.dataset.shareService, location.origin).href;
        try {
            if (navigator.share) {
                await navigator.share({ url });
            } else {
                await navigator.clipboard.writeText(url);
                status.textContent = share.dataset.copied;
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            const link = document.createElement('a');
            link.href = url;
            link.textContent = url;
            status.replaceChildren(share.dataset.copyFailed + ' ', link);
        }
    });
}
if (copyAddress && navigator.clipboard) {
    copyAddress.hidden = false;
    copyAddress.addEventListener('click', async () => {
        const status = document.querySelector('[data-address-status]');
        try {
            await navigator.clipboard.writeText(document.querySelector('#visit address').textContent.trim());
            status.textContent = copyAddress.dataset.copied;
        } catch {
            status.textContent = copyAddress.dataset.copyFailed;
        }
    });
}

const serviceNavigation = document.querySelector('.service-nav');
if (serviceNavigation) {
    function selectSection() {
        for (const link of serviceNavigation.querySelectorAll('a')) {
            if (link.hash === location.hash) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        }
        if (location.hash === '#report-change') document.querySelector('.correction-panel').open = true;
    }
    window.addEventListener('hashchange', selectSection);
    selectSection();
}

const invalidField = document.querySelector('.guided-form [aria-invalid="true"], .correction [aria-invalid="true"]');
invalidField?.focus();

const report = document.querySelector('[data-report-form]');
if (report) {
    const submit = report.querySelector('button');
    report.addEventListener('submit', () => { submit.disabled = true; });
    window.addEventListener('pageshow', () => { submit.disabled = false; });
}

const savedKey = 'bscan-saved-services';
function savedServiceIds() {
    const stored = readPresentation(savedKey);
    return Array.isArray(stored) ? [...new Set(stored.filter(id => Number.isSafeInteger(id) && id > 0))].slice(0, 50) : [];
}

function writeSavedIds(ids) {
    try {
        localStorage.setItem(savedKey, JSON.stringify(ids));
        return true;
    } catch {
        return false;
    }
}

const saveButton = document.querySelector('[data-save-service]');
if (saveButton) {
    const id = Number(saveButton.dataset.saveService);
    const messages = saveButton.dataset;
    const status = document.querySelector('[data-save-message]');
    function showSavedStatus() {
        const saved = savedServiceIds().includes(id);
        saveButton.setAttribute('aria-pressed', String(saved));
    }
    saveButton.addEventListener('click', () => {
        const ids = savedServiceIds();
        if (!ids.includes(id) && ids.length >= 50) {
            status.textContent = messages.saveFull;
            return;
        }
        const removing = ids.includes(id);
        const next = removing ? ids.filter(saved => saved !== id) : [id, ...ids];
        status.textContent = writeSavedIds(next) ? (removing ? messages.removedLabel : messages.savedLabel) : messages.saveError;
        showSavedStatus();
    });
    window.addEventListener('pageshow', showSavedStatus);
    window.addEventListener('storage', showSavedStatus);
    showSavedStatus();
    saveButton.hidden = false;
}

const savedPage = document.querySelector('[data-saved-page]');
if (savedPage) {
    const messages = savedPage.dataset;
    const status = savedPage.querySelector('[data-saved-status]');
    const entries = savedPage.querySelector('[data-saved-entries]');
    const clear = savedPage.querySelector('[data-clear-saved]');
    const retry = savedPage.querySelector('[data-retry-saved]');
    let requestVersion = 0;
    async function refreshSaved() {
        const version = ++requestVersion;
        const ids = savedServiceIds();
        entries.replaceChildren();
        clear.hidden = ids.length === 0;
        retry.hidden = true;
        status.textContent = ids.length ? messages.loading : messages.empty;
        if (!ids.length) return;
        try {
            const response = await fetch(messages.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': messages.token },
                body: JSON.stringify({ ids }),
                signal: AbortSignal.timeout(8000),
            });
            if (!response.ok) throw new Error();
            const services = await response.json();
            if (version !== requestVersion) return;
            for (const service of services) {
                const item = document.createElement('li');
                const title = document.createElement('a');
                title.href = messages.endpoint.replace(/\/saved$/, '/services/') + service.id;
                title.textContent = service.title;
                const provider = document.createElement('span');
                provider.textContent = service.provider;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'secondary';
                remove.textContent = messages.remove;
                remove.setAttribute('aria-label', messages.remove + ' · ' + service.title);
                remove.addEventListener('click', () => {
                    if (!writeSavedIds(savedServiceIds().filter(id => id !== service.id))) {
                        status.textContent = messages.storageError;
                        return;
                    }
                    item.remove();
                    const next = entries.querySelector('a');
                    (next || savedPage.querySelector('h1')).focus();
                    clear.hidden = savedServiceIds().length === 0;
                    if (clear.hidden) status.textContent = messages.empty;
                });
                item.append(title, provider, remove);
                entries.append(item);
            }
            status.textContent = services.length < ids.length ? messages.unavailable : '';
        } catch {
            if (version !== requestVersion) return;
            status.textContent = messages.failed;
            retry.hidden = false;
        }
    }

    savedPage.querySelector('h1').tabIndex = -1;
    clear.addEventListener('click', () => {
        if (writeSavedIds([])) {
            refreshSaved();
            savedPage.querySelector('h1').focus();
        } else {
            status.textContent = messages.storageError;
        }
    });
    retry.addEventListener('click', refreshSaved);
    refreshSaved();
}

for (const form of document.querySelectorAll('[data-search-progress]')) {
    const indicator = form.querySelector('[data-search-status]');
    form.addEventListener('submit', () => { indicator.textContent = indicator.dataset.searchStatus; });
    window.addEventListener('pageshow', () => { indicator.textContent = ''; });
}

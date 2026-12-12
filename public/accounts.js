'use strict';

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(button.getAttribute('aria-controls'));
    if (!field) continue;
    function reveal(visible) {
        field.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? button.dataset.hide : button.dataset.show);
        button.querySelector('[data-eye]').hidden = visible;
        button.querySelector('[data-eye-off]').hidden = !visible;
    }
    button.hidden = false;
    button.addEventListener('click', () => reveal(field.type === 'password'));
    field.form.addEventListener('submit', () => reveal(false));
    window.addEventListener('pageshow', () => reveal(false));
}

const disclosures = [...document.querySelectorAll('[data-account-disclosure]')];
if (disclosures.length) {
    function dismissOutside(event) {
        for (const disclosure of disclosures) {
            if (disclosure.open && !disclosure.contains(event.target)) disclosure.open = false;
        }
    }
    document.addEventListener('click', dismissOutside);
    document.addEventListener('focusin', dismissOutside);
    for (const disclosure of disclosures) {
        disclosure.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !disclosure.open) return;
            event.preventDefault();
            disclosure.open = false;
            disclosure.querySelector('summary').focus();
        });
    }
}

for (const form of document.querySelectorAll('[data-account-submit]')) {
    let submitting = false;
    const status = form.querySelector('[data-submit-status]');
    form.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        if (status) status.textContent = status.dataset.submitStatus;
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        if (status) status.textContent = '';
    });
}

if (location.hash) {
    const legacy = {
        '#saved-services': 'saved-services',
        '#access-preferences-account': 'preferences',
        '#my-reviews': 'reviews',
        '#my-reports': 'reports',
        '#settings': 'settings',
        '#recommendations': 'recommendations'
    };
    const section = legacy[location.hash];
    if (section && /^\/(en|bn)\/account$/.test(location.pathname)) {
        location.replace(location.pathname + '/' + section);
    }
}

if (document.body.hasAttribute('data-private-account')) {
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
}

const errors = document.querySelector('[data-account-errors]');
if (errors) errors.focus();

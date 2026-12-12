const panel = document.getElementById('filters');
const trigger = document.getElementById('open-filters');
const dialog = document.getElementById('mobile-filters');
if (panel && trigger && dialog?.showModal) {
    const narrow = window.matchMedia('(max-width: 48em)');
    const sidebar = panel.parentElement;
    const fields = panel.querySelector('.filters-body');
    const closeButton = document.getElementById('close-filters');

    function updateFilterLayout() {
        if (!narrow.matches && dialog.open) dialog.close();
        trigger.hidden = !narrow.matches;
        sidebar.hidden = narrow.matches;
    }

    trigger.addEventListener('click', () => {
        dialog.append(fields);
        dialog.showModal();
        closeButton.focus();
    });
    closeButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        panel.append(fields);
        if (!trigger.hidden) trigger.focus();
    });
    narrow.addEventListener('change', updateFilterLayout);
    updateFilterLayout();
    if (narrow.matches && document.querySelector('.main-content > .errors')) {
        trigger.click();
    }
}

const viewToggle = document.querySelector('[data-result-view]');
if (viewToggle) {
    const results = document.getElementById('directory-results');
    const key = 'bscan-directory-layout';
    function setListMode(enabled) {
        results.classList.toggle('results-single', enabled);
        viewToggle.textContent = enabled ? viewToggle.dataset.gridLabel : viewToggle.dataset.listLabel;
    }
    setListMode(readPresentation(key) === 'list');
    viewToggle.hidden = false;
    viewToggle.addEventListener('click', () => {
        const listMode = !results.classList.contains('results-single');
        setListMode(listMode);
        savePresentation(key, listMode ? 'list' : 'grid');
    });
}


const directoryCategory = document.getElementById('service-category');
const directoryTopic = document.querySelector('.training-topic');
if (directoryCategory && directoryTopic) {
    const topicInput = directoryTopic.querySelector('select');
    function updateTopicVisibility() {
        directoryTopic.hidden = directoryCategory.value !== 'training';
        topicInput.disabled = directoryTopic.hidden;
    }
    directoryCategory.addEventListener('change', updateTopicVisibility);
    updateTopicVisibility();
}

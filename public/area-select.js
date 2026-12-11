const banglaDigits = '০১২৩৪৫৬৭৮৯';
const areaKey = (value) => value.toLowerCase().normalize('NFC')
    .replace(/\p{Cf}/gu, '')
    .replace(/[০-৯]/g, (digit) => String(banglaDigits.indexOf(digit)))
    .replace(/[^\p{L}\p{M}\p{N}]+/gu, ' ').trim();

for (const picker of document.querySelectorAll('[data-area-picker]')) {
    const dropdown = picker.querySelector('.area-dropdown');
    const trigger = dropdown.querySelector('summary');
    const displayedValue = trigger.querySelector('[data-area-value]');
    const input = dropdown.querySelector('input');
    const status = dropdown.querySelector('[role=status]');
    const button = dropdown.querySelector('.area-confirm');
    const list = picker.querySelector('select');
    const allAreas = list.options[0];
    const groups = [...list.querySelectorAll('optgroup')].map((group) => ({
        label: group.label,
        options: [...group.querySelectorAll('option')].map((option) => ({
            option,
            names: option.dataset.names.split(' | ').map(areaKey),
        })),
    }));

    const committed = document.createElement('input');
    committed.type = 'hidden';
    committed.name = list.name;
    committed.value = list.value;
    displayedValue.textContent = list.selectedOptions[0].textContent;
    list.removeAttribute('name');
    list.size = 8;
    picker.append(committed);
    dropdown.querySelector('.area-list').append(list);
    dropdown.hidden = false;

    function showOptions() {
        const query = areaKey(input.value);
        const exact = [];
        const options = query ? [] : [allAreas];
        let count = 0;
        for (const group of groups) {
            const filtered = document.createElement('optgroup');
            filtered.label = group.label;
            for (const { option, names } of group.options) {
                if (names.some((name) => name.startsWith(query))) {
                    filtered.append(option);
                    count++;
                    if (query && names.includes(query)) exact.push(option.value);
                }
            }
            if (filtered.children.length) options.push(filtered);
        }
        list.replaceChildren(...options);
        if (exact.length === 1) list.value = exact[0];
        else if (!query) list.value = committed.value;
        else list.selectedIndex = count === 1 ? 0 : -1;
        button.disabled = list.selectedIndex < 0;
        status.textContent = !query ? '' : count === 0 ? picker.dataset.empty
            : picker.dataset.results.replace(':count', count);
    }

    function chooseArea() {
        if (list.selectedIndex < 0) return;
        committed.value = list.value;
        displayedValue.textContent = list.selectedOptions[0].textContent;
        dropdown.open = false;
        trigger.focus();
    }

    dropdown.addEventListener('toggle', () => {
        if (!dropdown.open) return;
        input.value = '';
        showOptions();
        input.focus();
    });
    button.addEventListener('click', chooseArea);
    list.addEventListener('change', () => { button.disabled = list.selectedIndex < 0; });
    list.addEventListener('click', (event) => {
        if (event.target.tagName === 'OPTION') chooseArea();
    });
    input.addEventListener('input', showOptions);
    dropdown.addEventListener('keydown', (event) => {
        if (event.isComposing) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            dropdown.open = false;
            trigger.focus();
        } else if (event.target === input && (event.key === 'ArrowDown' || event.key === 'Enter')) {
            event.preventDefault();
            if (event.key === 'Enter' && list.selectedIndex >= 0) chooseArea();
            else if (list.options.length) list.focus();
        } else if (event.target === list && event.key === 'Enter') {
            event.preventDefault();
            chooseArea();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (dropdown.open && !picker.contains(event.target)) dropdown.open = false;
    });
    picker.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) dropdown.open = false;
    });
}

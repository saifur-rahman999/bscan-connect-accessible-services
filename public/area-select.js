const banglaDigits = '০১২৩৪৫৬৭৮৯';
const areaKey = (value) => value.toLowerCase().normalize('NFC')
    .replace(/\p{Cf}/gu, '')
    .replace(/[০-৯]/g, (digit) => String(banglaDigits.indexOf(digit)))
    .replace(/[^\p{L}\p{M}\p{N}]+/gu, ' ').trim();

for (const picker of document.querySelectorAll('[data-area-picker]')) {
    const lookup = picker.querySelector('.area-lookup');
    const input = lookup.querySelector('input');
    const status = lookup.querySelector('[role=status]');
    const select = picker.querySelector('select');
    const allAreas = select.options[0];
    const groups = [...select.querySelectorAll('optgroup')].map((group) => ({
        label: group.label,
        options: [...group.querySelectorAll('option')].map((option) => ({
            option,
            names: option.dataset.names.split(' | ').map(areaKey),
        })),
    }));
    lookup.hidden = false;

    input.addEventListener('input', () => {
        const query = areaKey(input.value);
        const selection = select.value;
        let count = 0;
        const exact = [];
        const visibleGroups = [allAreas];
        for (const group of groups) {
            const filtered = document.createElement('optgroup');
            filtered.label = group.label;
            for (const { option, names } of group.options) {
                const matches = names.some((name) => name.includes(query));
                if (matches) count++;
                if (query && names.includes(query)) exact.push(option.value);
                if (matches || option.value === selection) filtered.append(option);
            }
            if (filtered.children.length) visibleGroups.push(filtered);
        }
        select.replaceChildren(...visibleGroups);
        select.value = exact.length === 1 ? exact[0] : selection;
        status.textContent = !query ? '' : count === 0 ? picker.dataset.empty
            : count === 1 ? picker.dataset.single : picker.dataset.multiple.replace(':count', count);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            select.focus();
        }
    });
}

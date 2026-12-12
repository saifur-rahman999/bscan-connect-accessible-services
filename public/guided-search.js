const category = document.getElementById('guided-category');
const subcategories = document.getElementById('guided-subcategories');
const topicField = document.getElementById('guided-topic-field');
if (category && subcategories) {
    const updateCategoryFields = () => {
        subcategories.hidden = category.value !== 'entertainment';
        subcategories.querySelector('select').disabled = subcategories.hidden;
        subcategories.open = !subcategories.hidden;
        if (topicField) {
            topicField.hidden = category.value !== 'training';
            topicField.querySelector('select').disabled = topicField.hidden;
        }
    };
    category.addEventListener('change', updateCategoryFields);
    updateCategoryFields();
}

const description = document.getElementById('description');
const clearText = document.querySelector('[data-clear-query]');
if (description && clearText) {
    const updateClear = () => { clearText.hidden = description.value.length === 0; };
    clearText.addEventListener('click', () => {
        description.value = '';
        updateClear();
        description.focus();
    });
    description.addEventListener('input', updateClear);
    updateClear();
}

const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
const speak = document.getElementById('speak');
const status = document.getElementById('speech-status');
if (speak && !SpeechRecognition) {
    status.textContent = status.dataset.unsupported;
}
if (SpeechRecognition && speak) {
    const cancel = document.getElementById('cancel-speech');
    cancel.addEventListener('click', () => {
        if (!active) return;
        const recognition = active;
        active = null;
        recognition.onstart = recognition.onerror = recognition.onresult = recognition.onend = null;
        recognition.abort();
        speak.disabled = false;
        label.textContent = messages.start;
        cancel.hidden = true;
        status.textContent = cancel.dataset.cancelled;
        speak.focus();
    });
    const label = speak.querySelector('span');
    const messages = speak.dataset;
    let active = null;

    speak.hidden = false;
    document.getElementById('speech-privacy').hidden = false;

    speak.addEventListener('click', () => {
        if (active) {
            status.textContent = messages.processing;
            speak.disabled = true;
            try {
                active.stop();
            } catch {
                speak.disabled = false;
                status.textContent = messages.failed;
            }
            return;
        }

        try {
            const recognition = new SpeechRecognition();
            recognition.lang = messages.language;
            recognition.continuous = false;
            recognition.interimResults = false;
            let finished = false;

            recognition.onstart = () => {
                if (!speak.disabled) status.textContent = messages.listening;
            };
            recognition.onresult = (event) => {
                const transcript = event.results[event.resultIndex][0].transcript.trim();
                if (!transcript) return;
                const previous = description.value.trimEnd();
                description.value = [previous, transcript].filter(Boolean).join(' ').slice(0, description.maxLength);
                description.dispatchEvent(new Event('input', { bubbles: true }));
                status.textContent = messages.complete;
                finished = true;
                description.focus();
                description.setSelectionRange(description.value.length, description.value.length);
            };
            recognition.onerror = (event) => {
                status.textContent = ['not-allowed', 'service-not-allowed'].includes(event.error) ? messages.denied : messages.failed;
                finished = true;
            };
            recognition.onend = () => {
                active = null;
                cancel.hidden = true;
                label.textContent = messages.start;
                speak.disabled = false;
                if (!finished) status.textContent = messages.failed;
            };

            recognition.start();
            active = recognition;
            cancel.hidden = false;
            label.textContent = messages.stop;
            status.textContent = messages.wait;
        } catch {
            status.textContent = messages.failed;
        }
    });

    window.addEventListener('pagehide', () => active?.abort());
}

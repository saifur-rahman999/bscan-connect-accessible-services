const category = document.getElementById('guided-category');
const subcategories = document.getElementById('guided-subcategories');
if (category && subcategories) {
    const updateSubcategories = () => {
        subcategories.hidden = category.value !== 'entertainment';
        subcategories.querySelector('select').disabled = subcategories.hidden;
        subcategories.open = !subcategories.hidden;
    };
    category.addEventListener('change', updateSubcategories);
    updateSubcategories();
}

const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
const speak = document.getElementById('speak');
if (SpeechRecognition && speak) {
    const description = document.getElementById('description');
    const status = document.getElementById('speech-status');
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
                label.textContent = messages.start;
                speak.disabled = false;
                if (!finished) status.textContent = messages.failed;
            };

            recognition.start();
            active = recognition;
            label.textContent = messages.stop;
            status.textContent = messages.wait;
        } catch {
            status.textContent = messages.failed;
        }
    });

    window.addEventListener('pagehide', () => active?.abort());
}

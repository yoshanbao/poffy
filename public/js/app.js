// Show the extra player names only when party mode is selected.
const partyFields = document.querySelector('#party-fields');
if (partyFields) {
    function updateMode() {
        const party = document.querySelector('input[name="mode"]:checked').value === 'party';
        partyFields.hidden = !party;
        partyFields.querySelectorAll('input').forEach((input) => {
            input.disabled = !party;
            input.required = party && input.name === 'player2';
        });
    }
    document.querySelectorAll('input[name="mode"]').forEach((input) => {
        input.addEventListener('change', updateMode);
    });
    updateMode();
}

document.querySelectorAll('[data-busy-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = button.dataset.busyLabel || 'Just a moment…';
    });
});

const timer = document.querySelector('#timer');
const answerForm = document.querySelector('#answer-form');
if (answerForm) {
    // Start at navigation, including the time spent receiving and rendering this page.
    const navigation = performance.getEntriesByType('navigation')[0];
    const started = navigation?.requestStart || 0;
    // Leave room for the last selection to reach the server before its deadline.
    const sendAhead = Math.min(1000, Math.max(250, (navigation?.responseStart || started) - started));
    const remaining = Number(timer?.dataset.remaining || 0);
    const duration = Number(timer?.dataset.duration || 0);
    const timerValue = document.querySelector('#timer-value');
    const timerLabel = document.querySelector('#timer-label');
    const timerFill = document.querySelector('#timer-fill');
    const submitButton = document.querySelector('#answer-submit');
    const answerStatus = document.querySelector('#answer-status');
    const choices = answerForm.querySelectorAll('input[name="choice"]');
    let submitted = false;

    submitButton.disabled = true;
    choices.forEach((input) => {
        input.addEventListener('change', () => {
            submitButton.disabled = false;
            answerStatus.textContent = timer ? 'Lock it in now, or your selection submits when time runs out.' : 'Ready? Lock in your choice.';
        });
    });

    function updateTimer() {
        if (!timer) return;
        const milliseconds = Math.max(0, remaining - (performance.now() - started) - sendAhead);
        const previewMs = Math.max(0, milliseconds - duration);
        timerValue.textContent = Math.ceil((previewMs || milliseconds) / 1000);
        timerLabel.textContent = previewMs > 0 ? 'Starts in' : 'Time left';
        timer.classList.toggle('timer-preview', previewMs > 0);
        timer.classList.toggle('timer-low', milliseconds <= 5000);
        timerFill.style.transform = `scaleX(${Math.min(1, milliseconds / duration)})`;

        if (milliseconds === 0 && !submitted) {
            answerStatus.textContent = 'Time is up. Saving your turn…';
            submitButton.disabled = false;
            answerForm.requestSubmit();
        }
    }

    const interval = timer ? window.setInterval(updateTimer, 100) : null;
    answerForm.addEventListener('submit', (event) => {
        if (submitted) {
            event.preventDefault();
            return;
        }
        submitted = true;
        window.clearInterval(interval);
        submitButton.disabled = true;
        submitButton.textContent = 'Saving your answer…';
    });
    updateTimer();
}

// Back/forward navigation can restore disabled buttons from the browser cache.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) window.location.reload();
});

document.querySelectorAll('[data-retry]').forEach((form) => {
    form.hidden = false;
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const correct = new FormData(form).get('practice-choice') === form.dataset.retry;
        const explanation = form.parentElement.querySelector('details');
        form.querySelector('[data-practice-feedback]').textContent = correct
            ? 'Correct. Your original score stays the same.'
            : 'Try again, or open the explanation below.';
        if (correct) explanation.open = true;
    });
});

// Sound is opt-in and quiet. Browser storage is optional, never required to play.
const soundButton = document.querySelector('[data-sound-toggle]');
let soundOn = false;
let audioContext;
try { soundOn = localStorage.getItem('poffy-sound') === 'on'; } catch (_) {}
function playChime(success = false) {
    if (!soundOn) return;
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    try {
        audioContext ||= new AudioContext();
        if (audioContext.state !== 'running') audioContext.resume().catch(() => {});
        [440, success ? 660 : 520].forEach((frequency, index) => {
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();
            const at = audioContext.currentTime + index * 0.09;
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0, at);
            gain.gain.linearRampToValueAtTime(0.045, at + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.001, at + 0.16);
            oscillator.connect(gain);
            gain.connect(audioContext.destination);
            oscillator.start(at);
            oscillator.stop(at + 0.18);
        });
    } catch (_) { /* Audio is decorative; the game always works without it. */ }
}
if (soundButton) {
    soundButton.hidden = false;
    function updateSound() {
        soundButton.textContent = soundOn ? 'Sound on' : 'Sound off';
        soundButton.setAttribute('aria-pressed', String(soundOn));
    }
    updateSound();
    soundButton.addEventListener('click', () => {
        soundOn = !soundOn;
        try { localStorage.setItem('poffy-sound', soundOn ? 'on' : 'off'); } catch (_) {}
        updateSound();
        playChime();
    });
}
document.querySelectorAll('#answer-form input[name="choice"]').forEach((input) => {
    input.addEventListener('change', () => playChime());
});

// Revealing is presentation only: the server already awarded this buddy once.
document.querySelectorAll('[data-buddy-reveal]').forEach((reveal) => {
    const button = reveal.querySelector('[data-reveal-button]');
    const content = reveal.querySelector('[data-reveal-content]');
    const key = 'poffy-revealed-' + reveal.dataset.revealKey;
    let opened = false;
    try { opened = sessionStorage.getItem(key) === 'yes'; } catch (_) {}
    if (opened) return;
    content.hidden = true;
    button.hidden = false;
    button.addEventListener('click', (event) => {
        button.setAttribute('aria-expanded', 'true');
        button.hidden = true;
        content.hidden = false;
        if (event.detail !== 0) content.classList.add('buddy-arrived');
        content.focus({ preventScroll: true });
        try { sessionStorage.setItem(key, 'yes'); } catch (_) {}
        playChime(true);
    });
});

// After a turn submission, put keyboard focus on the new round heading.
const questionPanel = document.querySelector('.adventure-game .question-panel');
if (questionPanel) {
    const turnFocusKey = 'poffy-next-heading';
    questionPanel.addEventListener('submit', () => {
        try { sessionStorage.setItem(turnFocusKey, location.pathname); } catch (_) {}
    });
    window.addEventListener('pageshow', () => {
        let fromTurn = false;
        try {
            fromTurn = sessionStorage.getItem(turnFocusKey) === location.pathname;
            sessionStorage.removeItem(turnFocusKey);
        } catch (_) {}
        if (fromTurn) {
            const heading = questionPanel.querySelector('h2');
            heading.tabIndex = -1;
            heading.focus({ preventScroll: true });
            if (heading.getBoundingClientRect().bottom > window.innerHeight) {
                questionPanel.scrollIntoView({ block: 'start' });
            }
        }
    });
}

function openMissedStop(hash) {
    if (!/^#recap-prompt-\d+$/.test(hash)) return;
    const prompt = document.getElementById(hash.slice(1));
    if (!prompt) return;
    prompt.closest('.recap-stop').open = true;
    prompt.focus({ preventScroll: true });
}

document.querySelectorAll('a[href^="#recap-prompt-"]').forEach((link) => {
    link.addEventListener('click', () => openMissedStop(link.hash));
});
if (document.querySelector('.trail-recap')) {
    window.addEventListener('hashchange', () => openMissedStop(location.hash));
    openMissedStop(location.hash);
}

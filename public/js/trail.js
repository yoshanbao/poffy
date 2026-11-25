const scene = document.querySelector('.trail-hero');

if (scene) {
    const cat = scene.querySelector('[data-pet-cat]');
    const speech = scene.querySelector('#cat-speech');
    const preview = scene.querySelector('[data-weather-preview]');
    const skyButtons = preview.querySelectorAll('[data-sky]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const catReplies = ['Purr! Where shall we go?', 'Got my scarf. Ready to go!', 'I’ll watch the clouds.'];
    const skyReplies = {
        clear: 'The stars are out!',
        rain: 'Rain! Let’s find some cover.',
        storm: 'I’ll stay inside until it passes.',
    };
    let replyIndex = 0;
    let hop;

    cat.hidden = false;
    preview.hidden = false;

    cat.addEventListener('click', () => {
        speech.textContent = catReplies[replyIndex];
        replyIndex = (replyIndex + 1) % catReplies.length;

        if (!reducedMotion.matches && !hop && typeof cat.animate === 'function') {
            hop = cat.animate([
                { transform: 'translateY(0)', offset: 0 },
                { transform: 'translateY(-15px)', offset: 0.45 },
                { transform: 'translateY(0)', offset: 1 },
            ], { duration: 250, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' });
            hop.onfinish = () => { hop = undefined; };
        }
    });

    skyButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const sky = button.dataset.sky;
            scene.dataset.weather = sky;
            speech.textContent = skyReplies[sky];
            skyButtons.forEach((option) => {
                option.setAttribute('aria-pressed', String(option === button));
            });
        });
    });
}

const setupWithErrors = document.querySelector('[data-setup-errors]');
if (setupWithErrors) {
    const invalidField = setupWithErrors.querySelector('[aria-invalid="true"]');
    (invalidField || setupWithErrors).focus();
}

const liveBoard = document.querySelector('#live-board');
if (liveBoard) {
    const status = document.querySelector('#refresh-status');
    const start = document.querySelector('[data-live-start]');
    const resume = document.querySelector('[data-live-resume]');
    const limit = document.querySelector('[data-live-limit]');
    const wait = document.querySelector('[data-live-wait]');
    const previous = document.querySelector('[data-previous-trail]');
    let tag = liveBoard.dataset.tag;
    let delay = Number(liveBoard.dataset.refresh) * 1000;
    let scheduled;
    let checking = false;
    let pendingBoard = null;
    let plannerDirty = false;
    let lastCheck = Date.now();

    function updateModeSummary() {
        const party = start.elements.mode.value === 'party';
        const timed = start.elements.pace.value === 'timed';
        start.querySelector('[data-mode-summary]').textContent =
            (party ? 'Pass & play' : 'Solo') + ' · ' + (timed ? 'Timed' : 'No timer');
    }
    start.addEventListener('change', updateModeSummary);
    start.addEventListener('invalid', (event) => {
        const options = event.target.closest('details');
        if (options) options.open = true;
    }, true);
    const invalid = start.querySelector('[aria-invalid="true"]');
    if (invalid && !start.hidden) invalid.focus();

    function showPendingBoard(manualRetry = false) {
        if (pendingBoard === null || plannerDirty || (!manualRetry && liveBoard.contains(document.activeElement))) return;
        const open = new Set(Array.from(liveBoard.querySelectorAll('details[open]'), el => el.dataset.forecastDetail));
        liveBoard.innerHTML = pendingBoard;
        liveBoard.querySelectorAll('details').forEach(el => { el.open = open.has(el.dataset.forecastDetail); });
        pendingBoard = null;
        if (manualRetry) liveBoard.querySelector('h2')?.focus({ preventScroll: true });
        status.textContent = '';
    }
    liveBoard.addEventListener('focusout', () => setTimeout(showPendingBoard, 0));
    liveBoard.addEventListener('change', (event) => {
        const planner = event.target.closest('[data-planner-form]');
        if (!planner) return;
        plannerDirty = true;
        liveBoard.querySelector('[data-planner-output]').hidden = true;
        planner.querySelector('[data-planner-change]').hidden = false;
        const activity = planner.querySelector('input[name="activity"]:checked');
        planner.querySelector('[data-activity-label]').textContent = activity.dataset.label;
        planner.querySelector('[data-activity-focus]').textContent = activity.dataset.focus;
        planner.querySelector('.activity-selected-icon').replaceChildren(activity.closest('label').querySelector('svg').cloneNode(true));
    });
    liveBoard.addEventListener('submit', (event) => {
        if (!event.target.matches('[data-planner-form]')) return;
        const button = event.target.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Comparing the forecast…';
    });

    function updateChallenge(data) {
        const previousState = [resume, limit, wait, start].find(el => !el.hidden);
        const focusedControl = previousState?.contains(document.activeElement);
        start.hidden = !!data.resume || !data.remaining || !data.available;
        wait.hidden = !!data.resume || !data.remaining || data.available;
        limit.hidden = !!data.resume || data.remaining > 0;
        resume.hidden = !data.resume;
        previous.hidden = !!data.resume || !data.saved;

        if (data.resume) {
            resume.querySelector('a').href = data.resume;
            resume.querySelector('[data-resume-summary]').textContent = data.saved.summary;
        } else if (data.saved) {
            previous.querySelector('a').href = data.saved.url;
            previous.querySelector('[data-previous-date]').textContent = data.saved.date;
            previous.querySelector('[data-previous-summary]').textContent = data.saved.summary;
        }
        start.querySelector('[data-remaining]').textContent = data.remaining;
        const nextState = [resume, limit, wait, start].find(el => !el.hidden);
        if (previousState === nextState) return '';
        if (focusedControl) {
            const nextControl = nextState.querySelector('a, input:not([type="hidden"]), button');
            (nextControl || document.querySelector('#weather-challenge')).focus({ preventScroll: true });
        }
        return nextState === start ? 'Your town forecast is ready for a new challenge.' : nextState.querySelector('h3').textContent;
    }

    function schedule() {
        clearTimeout(scheduled);
        if (!document.hidden) scheduled = setTimeout(refresh, delay);
    }

    async function refresh(manualRetry = false) {
        if (checking || document.hidden) return;
        checking = true;
        lastCheck = Date.now();
        if (manualRetry) status.textContent = 'Checking town weather…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 22000);
        try {
            const response = await fetch(liveBoard.dataset.url, {
                headers: { Accept: 'application/json', 'If-None-Match': tag },
                cache: 'no-store', signal: controller.signal,
            });
            delay = (Number(response.headers.get('X-Refresh-After')) || 50) * 1000;
            if (response.status === 304) {
                showPendingBoard(manualRetry);
                if (pendingBoard === null) status.textContent = manualRetry ? 'The forecast is still unavailable. We’ll check again shortly.' : '';
                return;
            }
            if (!response.ok) throw new Error('Refresh failed');
            const data = await response.json();
            if (data.viewer !== liveBoard.dataset.viewer) {
                window.location.reload();
                return;
            }
            const changeMessage = updateChallenge(data);
            tag = response.headers.get('ETag');
            pendingBoard = data.board;
            if (plannerDirty) {
                status.textContent = 'New readings are ready. Compare your options to use the latest forecast.';
            } else if (!manualRetry && liveBoard.contains(document.activeElement)) {
                status.textContent = 'Forecast status changed. This panel will update when you leave it.';
            }
            showPendingBoard(manualRetry);
            if (manualRetry) status.textContent = data.available ? 'Town forecast ready.' : 'Still waiting for a current reading.';
            else if (pendingBoard === null && changeMessage) status.textContent = changeMessage;
        } catch {
            delay = 50000;
            status.textContent = 'Couldn’t refresh the town forecast. We’ll try again shortly.';
        } finally {
            clearTimeout(timeout);
            checking = false;
            schedule();
        }
    }

    liveBoard.addEventListener('click', (event) => {
        if (!event.target.closest('[data-retry-weather]') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        refresh(true);
    });
    function onReturn() {
        if (!document.hidden && Date.now() - lastCheck > 3000) refresh();
        else schedule();
    }
    document.addEventListener('visibilitychange', onReturn);
    window.addEventListener('focus', onReturn);
    window.addEventListener('online', () => refresh());
    schedule();
}

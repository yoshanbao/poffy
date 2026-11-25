// The device position stays in the browser. The form submits only a PSGC code.
function pointInRing(longitude, latitude, ring) {
    let inside = false;
    for (let index = 0, previous = ring.length - 1; index < ring.length; previous = index++) {
        const [x, y] = ring[index];
        const [previousX, previousY] = ring[previous];
        const crossesLatitude = (y > latitude) !== (previousY > latitude);
        if (crossesLatitude && longitude < (previousX - x) * (latitude - y) / (previousY - y) + x) {
            inside = !inside;
        }
    }
    return inside;
}

function findTown(boundaries, { longitude, latitude }) {
    return Object.keys(boundaries).find((code) => boundaries[code].some(([outer, ...holes]) =>
        pointInRing(longitude, latitude, outer) && !holes.some((ring) => pointInRing(longitude, latitude, ring))
    ));
}

const locationPicker = document.querySelector('[data-location-picker]');
if (locationPicker) {
    const select = locationPicker.querySelector('#location');
    const search = locationPicker.querySelector('#town-search');
    const locate = locationPicker.querySelector('[data-locate]');
    const status = locationPicker.querySelector('#location-status');
    const summary = locationPicker.querySelector('#location-summary');
    const searchField = locationPicker.querySelector('[data-location-search]');
    const searchToggle = locationPicker.querySelector('[data-search-toggle]');
    const options = Array.from(select.options);
    let searchVersion = 0;
    let boundaries;
    let lastSelection = select.value;

    function filterTowns(query, selectedCode) {
        const words = query.trim().toLowerCase().split(/\s+/);
        const matches = options.slice(1).filter(option =>
            words.every(word => option.textContent.toLowerCase().includes(word))
        );
        select.replaceChildren(options[0], ...matches);
        select.value = matches.some(option => option.value === selectedCode)
            ? selectedCode : (matches.length === 1 ? matches[0].value : '');
        updateSummary();
        return matches.length;
    }

    function updateSummary() {
        if (summary) summary.textContent = select.value
            ? select.selectedOptions[0].textContent + ' · Cagayan'
            : 'Choose a town in Cagayan';
    }

    locate.hidden = false;
    searchToggle.hidden = false;
    searchToggle.addEventListener('click', () => {
        searchVersion++;
        searchField.hidden = !searchField.hidden;
        searchToggle.setAttribute('aria-expanded', String(!searchField.hidden));
        if (searchField.hidden) {
            search.value = '';
            filterTowns('', select.value || lastSelection);
            status.textContent = '';
        } else {
            search.focus();
        }
    });

    search.addEventListener('input', () => {
        searchVersion++;
        const count = filterTowns(search.value, select.value || lastSelection);
        if (!search.value.trim()) status.textContent = '';
        else if (count === 0) status.textContent = 'No matching towns. Try a shorter name.';
        else if (count === 1) status.textContent = select.selectedOptions[0].textContent + ' selected.';
        else status.textContent = count + ' matching towns. Choose one from the list.';
    });

    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            if (select.value && select.options.length === 2) select.form.requestSubmit();
            else select.focus();
        }
    });

    select.addEventListener('invalid', () => {
        if (locationPicker.matches('details')) locationPicker.open = true;
    });

    select.addEventListener('change', () => {
        searchVersion++;
        lastSelection = select.value;
        status.textContent = '';
        updateSummary();
    });

    locate.addEventListener('click', async () => {
        if (!navigator.geolocation) {
            status.textContent = 'Location detection is unavailable. Choose a town below.';
            return;
        }

        const version = ++searchVersion;
        locate.disabled = true;
        status.textContent = 'Finding your town on this device. Only the town name is saved.';

        try {
            const { coords } = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, { maximumAge: 120000, timeout: 8000 });
            });
            if (version !== searchVersion) return;

            if (!boundaries) {
                const response = await fetch(locationPicker.dataset.boundaries);
                if (!response.ok) throw new Error('Boundary data unavailable');
                boundaries = await response.json();
            }
            if (version !== searchVersion) return;

            const code = findTown(boundaries, coords);
            if (!code) {
                status.textContent = 'We couldn’t match your position to a city or town in Cagayan province. Choose one below.';
                return;
            }
            search.value = '';
            lastSelection = code;
            filterTowns('', code);
            updateSummary();
            status.textContent = 'Suggested from your location. You can change it below.';
        } catch (error) {
            if (version !== searchVersion) return;
            status.textContent = error.code === 1
                ? 'Location access was declined. Choose a town below.'
                : 'We couldn’t detect your location. Choose a town below.';
        } finally {
            locate.disabled = false;
        }
    });
}

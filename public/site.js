(() => {
    const config = window.furmeetsPage;
    const input = document.getElementById('organisation-search');
    const selectedLogo = document.getElementById('selected-organisation-logo');
    const results = document.getElementById('organisation-results');
    const searchStatus = document.getElementById('search-status');
    const clearFilter = document.getElementById('clear-filter');
    const emptyEvents = document.getElementById('empty-events');
    const eventRows = [...document.querySelectorAll('#event-list li')];
    const mapStatus = document.getElementById('map-status');
    const markers = [];
    const logoIcons = new Map();
    let selectedOrganisation = null;
    let activeOption = -1;
    let searchTimer;
    let searchSequence = 0;
    let searchRequest;
    let map;
    let infoWindow;
    let mapAuthenticationFailed = false;

    function hideResults() {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeOption = -1;
    }

    function visibleEventsFor(item) {
        return item.events.filter((event) => selectedOrganisation === null || String(event.organisationId) === selectedOrganisation);
    }

    function updateMarkerIcon(item) {
        const visibleEvents = visibleEventsFor(item);
        const logos = [...new Set(visibleEvents.map((event) => event.logoUrl))];
        if (logos.length !== 1 || logos[0] === config.logoUrl) {
            item.marker.setIcon(null);
            return;
        }

        const url = logos[0];
        if (!logoIcons.has(url)) {
            logoIcons.set(url, null);
            const image = new Image();
            image.onload = () => {
                const scale = 40 / Math.max(image.naturalWidth, image.naturalHeight);
                logoIcons.set(url, {
                    url,
                    scaledSize: new google.maps.Size(image.naturalWidth * scale, image.naturalHeight * scale),
                });
                markers.forEach(updateMarkerIcon);
            };
            image.onerror = () => console.warn('An organisation logo could not be loaded for the map.');
            image.src = url;
        }
        item.marker.setIcon(logoIcons.get(url));
    }

    function updateMap() {
        if (!map) return;
        const bounds = new google.maps.LatLngBounds();
        let visible = 0;
        markers.forEach((item) => {
            const visibleEvents = visibleEventsFor(item);
            const show = visibleEvents.length > 0;
            item.marker.setVisible(show);
            updateMarkerIcon(item);
            if (show) {
                bounds.extend(item.marker.getPosition());
                visible++;
            }
        });
        if (infoWindow) infoWindow.close();
        if (visible === 1) {
            map.setCenter(bounds.getCenter());
            map.setZoom(13);
        } else if (visible > 1) {
            map.fitBounds(bounds);
        }
    }

    function filterEvents() {
        let visible = 0;
        eventRows.forEach((row) => {
            row.hidden = selectedOrganisation !== null && row.dataset.organisationId !== selectedOrganisation;
            if (!row.hidden) visible++;
        });
        emptyEvents.hidden = visible !== 0;
        clearFilter.hidden = selectedOrganisation === null;
        updateMap();
    }

    function selectOrganisation(organisation) {
        selectedOrganisation = String(organisation.id);
        input.value = organisation.name;
        selectedLogo.src = organisation.logo_url;
        selectedLogo.hidden = false;
        input.classList.add('has-logo');
        searchStatus.textContent = `Showing events for ${organisation.name}.`;
        hideResults();
        filterEvents();
        input.focus();
    }

    function renderResults(organisations) {
        results.replaceChildren();
        organisations.forEach((organisation, index) => {
            const item = document.createElement('li');
            item.setAttribute('role', 'presentation');
            const button = document.createElement('button');
            button.type = 'button';
            button.id = `organisation-option-${index}`;
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', 'false');
            const image = document.createElement('img');
            image.src = organisation.logo_url;
            image.alt = '';
            const text = document.createElement('span');
            text.textContent = organisation.name;
            const city = document.createElement('small');
            city.textContent = organisation.town_city;
            text.append(city);
            button.append(image, text);
            button.addEventListener('click', () => selectOrganisation(organisation));
            item.append(button);
            results.append(item);
        });
        results.hidden = organisations.length === 0;
        input.setAttribute('aria-expanded', String(organisations.length > 0));
        searchStatus.textContent = organisations.length ? `${organisations.length} organisations found.` : 'No organisations found.';
    }

    input.addEventListener('input', () => {
        clearTimeout(searchTimer);
        if (searchRequest) searchRequest.abort();
        const sequence = ++searchSequence;
        selectedOrganisation = null;
        selectedLogo.hidden = true;
        input.classList.remove('has-logo');
        filterEvents();
        hideResults();
        const query = input.value.trim();
        if (query.length < 2) {
            searchStatus.textContent = query ? 'Enter at least 2 characters.' : '';
            return;
        }
        searchStatus.textContent = 'Searching...';
        searchTimer = setTimeout(async () => {
            searchRequest = new AbortController();
            try {
                const url = new URL(config.searchUrl, location.href);
                url.searchParams.set('q', query);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: searchRequest.signal });
                if (!response.ok) throw new Error(`Search failed (${response.status}).`);
                const organisations = await response.json();
                if (sequence === searchSequence) renderResults(organisations);
            } catch (error) {
                if (error.name !== 'AbortError' && sequence === searchSequence) {
                    searchStatus.textContent = 'Organisation search is unavailable. Please try again.';
                }
            }
        }, 250);
    });

    input.addEventListener('keydown', (event) => {
        const options = [...results.querySelectorAll('[role="option"]')];
        if (event.key === 'Escape') {
            hideResults();
        } else if (options.length && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
            event.preventDefault();
            activeOption = event.key === 'ArrowDown'
                ? (activeOption + 1) % options.length
                : (activeOption <= 0 ? options.length - 1 : activeOption - 1);
            options.forEach((option, index) => option.setAttribute('aria-selected', String(index === activeOption)));
            input.setAttribute('aria-activedescendant', options[activeOption].id);
            options[activeOption].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && activeOption >= 0) {
            event.preventDefault();
            options[activeOption].click();
        }
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.search-section')) hideResults();
    });
    clearFilter.addEventListener('click', () => {
        selectedOrganisation = null;
        selectedLogo.hidden = true;
        input.classList.remove('has-logo');
        input.value = '';
        searchStatus.textContent = '';
        filterEvents();
        input.focus();
    });

    const loginLink = document.getElementById('login-link');
    const dialog = document.getElementById('login-dialog');
    if (loginLink && dialog && typeof dialog.showModal === 'function') {
        loginLink.addEventListener('click', (event) => {
            event.preventDefault();
            dialog.showModal();
        });
        document.getElementById('close-login').addEventListener('click', () => dialog.close());
        if (config.openLogin) dialog.showModal();
    }

    function showMapError(message) {
        mapStatus.textContent = message;
        mapStatus.hidden = false;
    }

    window.gm_authFailure = () => {
        mapAuthenticationFailed = true;
        showMapError('Google Maps could not authenticate. Please check the Maps configuration.');
    };
    window.initFurmeetsMap = async () => {
        map = new google.maps.Map(document.getElementById('event-map'), {
            center: { lat: 52.4862, lng: -1.8904 },
            zoom: 10,
            mapTypeControl: false,
        });
        infoWindow = new google.maps.InfoWindow();
        const geocoder = new google.maps.Geocoder();
        const addresses = new Map();
        config.events.forEach((event) => {
            if (!addresses.has(event.address)) addresses.set(event.address, []);
            addresses.get(event.address).push(event);
        });
        let failed = 0;
        for (const [address, events] of addresses) {
            if (!address) {
                failed++;
                continue;
            }
            try {
                const response = await geocoder.geocode({ address });
                const marker = new google.maps.Marker({ map, position: response.results[0].geometry.location });
                markers.push({ marker, events });
                marker.addListener('click', () => {
                    const content = document.createElement('div');
                    events.filter((event) => selectedOrganisation === null || String(event.organisationId) === selectedOrganisation)
                        .forEach((event) => {
                            const image = document.createElement('img');
                            image.src = event.logoUrl;
                            image.alt = '';
                            image.className = 'map-event-logo';
                            const heading = document.createElement('strong');
                            heading.textContent = event.organisation;
                            const description = document.createElement('p');
                            description.textContent = event.description;
                            const time = document.createElement('p');
                            time.textContent = `${event.start} - ${event.end} (${config.timezone})`;
                            content.append(image, heading, description, time);
                        });
                    infoWindow.setContent(content);
                    infoWindow.open({ map, anchor: marker });
                });
            } catch (error) {
                failed++;
            }
            updateMap();
        }
        if (mapAuthenticationFailed) {
            return;
        } else if (failed) {
            showMapError(`Some event locations could not be mapped (${failed}). Event details are listed below.`);
        } else {
            mapStatus.hidden = true;
        }
    };

    if (config.mapsKey) {
        const script = document.createElement('script');
        const params = new URLSearchParams({ key: config.mapsKey, loading: 'async', callback: 'initFurmeetsMap' });
        script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
        script.async = true;
        script.onerror = () => showMapError('Google Maps could not load. Event details are listed below.');
        document.head.append(script);
    } else {
        showMapError('Google Maps is not configured. Event details are listed below.');
    }
})();

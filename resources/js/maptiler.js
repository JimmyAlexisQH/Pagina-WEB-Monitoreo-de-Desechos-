import {
    Map as MapTilerMap,
    Marker,
    NavigationControl,
    Popup,
    config,
} from '@maptiler/sdk';
import '@maptiler/sdk/dist/maptiler-sdk.css';

config.telemetry = false;

const statusLabels = {
    received: 'Recibido',
    assigned: 'Asignado',
    in_progress: 'En atención',
    resolved: 'Resuelto',
    not_procedent: 'No procedente',
};

const allowedStyles = new Set([
    'streets-v4',
    'streets-v4-dark',
    'streets-v4-pastel',
    'hybrid-v4',
    'satellite-v4',
    'outdoor-v4',
    'outdoor-v4-dark',
    'base-v4',
    'base-v4-dark',
    'base-v4-light',
]);

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function moveTo(map, center, zoom) {
    const options = { center, zoom };
    if (reducedMotion) map.jumpTo(options);
    else map.flyTo({ ...options, duration: 700, essential: false });
}

function makeAccuracyFeature(latitude, longitude, radiusMeters, steps = 64) {
    const earthRadius = 6_371_008.8;
    const angularRadius = radiusMeters / earthRadius;
    const latitudeRadians = latitude * Math.PI / 180;
    const longitudeRadians = longitude * Math.PI / 180;
    const coordinates = [];

    for (let index = 0; index <= steps; index += 1) {
        const bearing = index * 2 * Math.PI / steps;
        const pointLatitude = Math.asin(
            Math.sin(latitudeRadians) * Math.cos(angularRadius)
                + Math.cos(latitudeRadians) * Math.sin(angularRadius) * Math.cos(bearing),
        );
        const pointLongitude = longitudeRadians + Math.atan2(
            Math.sin(bearing) * Math.sin(angularRadius) * Math.cos(latitudeRadians),
            Math.cos(angularRadius) - Math.sin(latitudeRadians) * Math.sin(pointLatitude),
        );
        coordinates.push([pointLongitude * 180 / Math.PI, pointLatitude * 180 / Math.PI]);
    }

    return {
        type: 'Feature',
        properties: {},
        geometry: { type: 'Polygon', coordinates: [coordinates] },
    };
}

function addText(parent, tagName, className, text) {
    const element = document.createElement(tagName);
    if (className) element.className = className;
    element.textContent = text;
    parent.append(element);
    return element;
}

document.querySelectorAll('[data-eco-map][data-maptiler-key]').forEach((mapElement) => {
    const container = mapElement.closest('[data-map-container]');
    if (!container) return;

    const apiKey = mapElement.dataset.maptilerKey;
    if (!apiKey) return;

    const latitude = Number(mapElement.dataset.mapCenterLat);
    const longitude = Number(mapElement.dataset.mapCenterLng);
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;

    const center = [longitude, latitude];
    const initialZoom = Number(mapElement.dataset.mapZoom) || 15;
    const styleSwitch = container.querySelector('[data-map-style-switch]');
    const configuredStyle = mapElement.dataset.mapStyle;
    const initialStyle = allowedStyles.has(configuredStyle) ? configuredStyle : 'streets-v4';
    const message = container.querySelector('[data-map-message]');
    const pickerMode = container.dataset.mapMode === 'picker';
    const publicMode = container.dataset.mapScope === 'public';
    const adminOverview = container.dataset.mapScope === 'admin';

    const map = new MapTilerMap({
        container: mapElement,
        apiKey,
        style: initialStyle,
        center,
        zoom: initialZoom,
        minZoom: 3,
        maxZoom: 20,
        scrollZoom: false,
        navigationControl: false,
        geolocateControl: false,
        attributionControl: { compact: true },
        maptilerLogo: true,
    });
    map.addControl(new NavigationControl({ showCompass: false }), 'top-right');

    let mapLoaded = false;
    let selectedMarker = null;
    let currentLocationMarker = null;
    let accuracyFeature = null;
    let geolocationRequestId = 0;
    const reportMarkers = [];
    const locationStatus = container.querySelector('[data-location-status]');
    const reportForm = container.closest('form');
    const locationLabelInput = pickerMode ? reportForm?.querySelector('[name="location_label"]') : null;
    const reverseGeocodeStatus = pickerMode ? reportForm?.querySelector('[data-reverse-geocode-status]') : null;
    const reverseGeocodeSuggestion = pickerMode ? reportForm?.querySelector('[data-reverse-geocode-suggestion]') : null;
    const reverseGeocodeComponents = pickerMode ? reportForm?.querySelector('[data-reverse-geocode-components]') : null;
    const applyReverseGeocodeButton = pickerMode ? reportForm?.querySelector('[data-reverse-geocode-apply]') : null;
    const locationConfirmation = pickerMode ? reportForm?.querySelector('[data-location-confirmation]') : null;
    const confirmLocationButton = pickerMode ? reportForm?.querySelector('[data-location-confirm]') : null;
    let reverseGeocodeTimer = null;
    let reverseGeocodeController = null;
    let reverseGeocodeRequestId = 0;
    let lastAutomaticAddress = '';
    let pendingReverseGeocodeAddress = '';
    let lastReverseGeocodeKey = '';
    let resolvedReverseGeocodeKey = '';
    let addressWasManuallyEdited = Boolean(locationLabelInput?.value.trim());

    const setReverseGeocodeStatus = (text) => {
        if (reverseGeocodeStatus) reverseGeocodeStatus.textContent = text;
    };

    const addressFromFeature = (feature) => {
        if (typeof feature?.place_name === 'string' && feature.place_name.trim()) return feature.place_name.trim();

        const parts = [feature?.address, feature?.text];
        if (Array.isArray(feature?.context)) parts.push(...feature.context.map((item) => item?.text));
        const seen = new Set();
        return parts
            .filter((part) => typeof part === 'string' && part.trim())
            .map((part) => part.trim())
            .filter((part) => {
                const normalized = part.toLocaleLowerCase('es');
                if (seen.has(normalized)) return false;
                seen.add(normalized);
                return true;
            })
            .join(', ');
    };

    const componentsFromFeature = (feature) => {
        if (!feature) return [];
        const labels = {
            address: 'Dirección', street: 'Calle', neighborhood: 'Barrio', locality: 'Localidad',
            place: 'Lugar', district: 'Distrito', municipality: 'Municipio', county: 'Condado',
            province: 'Provincia', department: 'Departamento', region: 'Región', country: 'País',
        };
        const components = [];
        const addComponent = (type, value) => {
            const label = labels[type];
            if (!label || typeof value !== 'string' || !value.trim()) return;
            if (!components.some((component) => component.label === label && component.value === value.trim())) {
                components.push({ label, value: value.trim() });
            }
        };
        const ownTypes = Array.isArray(feature.place_type) ? feature.place_type : [];
        if (feature.address && feature.text && ownTypes.includes('address')) {
            addComponent('address', `${feature.address} ${feature.text}`);
        } else if (ownTypes.includes('address') && feature.text) {
            addComponent('address', feature.text);
        }
        const context = Array.isArray(feature.context) ? feature.context : [];
        context.forEach((item) => {
            const type = String(item?.id || '').split('.')[0].toLowerCase();
            addComponent(type, item?.text || item?.name);
        });
        return components;
    };

    const renderReverseGeocodeComponents = (components) => {
        if (!reverseGeocodeComponents) return;
        reverseGeocodeComponents.replaceChildren();
        components.forEach(({ label, value }) => {
            const item = document.createElement('span');
            item.className = 'mr-2 inline-block';
            item.textContent = `${label}: ${value}`;
            reverseGeocodeComponents.append(item);
        });
        reverseGeocodeComponents.hidden = components.length === 0;
    };

    const scheduleReverseGeocode = (selectedLatitude, selectedLongitude) => {
        if (!locationLabelInput || !reverseGeocodeStatus || !apiKey) return;
        const nextLatitude = Number(selectedLatitude);
        const nextLongitude = Number(selectedLongitude);
        const coordinateKey = `${nextLatitude.toFixed(6)},${nextLongitude.toFixed(6)}`;
        if (coordinateKey === lastReverseGeocodeKey || coordinateKey === resolvedReverseGeocodeKey) return;
        const requestId = ++reverseGeocodeRequestId;
        lastReverseGeocodeKey = coordinateKey;
        window.clearTimeout(reverseGeocodeTimer);
        reverseGeocodeController?.abort();
        reverseGeocodeController = null;
        pendingReverseGeocodeAddress = '';
        if (reverseGeocodeSuggestion) {
            reverseGeocodeSuggestion.hidden = true;
            reverseGeocodeSuggestion.textContent = '';
        }
        if (applyReverseGeocodeButton) applyReverseGeocodeButton.hidden = true;
        renderReverseGeocodeComponents([]);

        if (!Number.isFinite(nextLatitude) || nextLatitude < -90 || nextLatitude > 90
            || !Number.isFinite(nextLongitude) || nextLongitude < -180 || nextLongitude > 180) {
            lastReverseGeocodeKey = '';
            setReverseGeocodeStatus('No se buscó la dirección porque las coordenadas no son válidas. Puedes escribirla manualmente.');
            return;
        }

        if (!addressWasManuallyEdited && lastAutomaticAddress && locationLabelInput.value.trim() === lastAutomaticAddress) {
            locationLabelInput.value = '';
            lastAutomaticAddress = '';
        }
        setReverseGeocodeStatus('Buscando dirección...');

        reverseGeocodeTimer = window.setTimeout(async () => {
            if (requestId !== reverseGeocodeRequestId) return;
            const controller = new AbortController();
            reverseGeocodeController = controller;
            const query = new URLSearchParams({ key: apiKey, language: 'es' });
            const url = `https://api.maptiler.com/geocoding/${nextLongitude},${nextLatitude}.json?${query.toString()}`;

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: { Accept: 'application/geo+json, application/json' },
                    signal: controller.signal,
                    referrerPolicy: 'strict-origin-when-cross-origin',
                });
                if (requestId !== reverseGeocodeRequestId) return;

                if (!response.ok) {
                    lastReverseGeocodeKey = '';
                    const status = response.status;
                    if (status === 401 || status === 403) {
                        setReverseGeocodeStatus(`MapTiler rechazó Geocoding (HTTP ${status}). Revisa el origen permitido para esta aplicación; las coordenadas se conservan y puedes escribir la dirección manualmente.`);
                    } else if (status === 429) {
                        setReverseGeocodeStatus('MapTiler alcanzó el límite de consultas. Puedes escribir la referencia manualmente.');
                    } else if (status === 400) {
                        setReverseGeocodeStatus('MapTiler rechazó las coordenadas. Revísalas o escribe la referencia manualmente.');
                    } else {
                        setReverseGeocodeStatus('No se pudo consultar la referencia en MapTiler. Puedes escribirla manualmente.');
                    }
                    return;
                }

                const result = await response.json();
                if (requestId !== reverseGeocodeRequestId) return;
                const features = result?.type === 'FeatureCollection' && Array.isArray(result.features)
                    ? result.features.filter((item) => item && item.type === 'Feature')
                    : [];
                const feature = features.find((item) => item.place_type?.includes('address')) || features[0] || null;
                const suggestion = addressFromFeature(feature).slice(0, 160);
                const components = [...new Map(
                    features.flatMap(componentsFromFeature).map((component) => [`${component.label}:${component.value}`, component]),
                ).values()];
                renderReverseGeocodeComponents(components);

                if (!suggestion) {
                    lastReverseGeocodeKey = '';
                    setReverseGeocodeStatus('MapTiler no encontró una dirección. Las coordenadas se conservaron; puedes escribir la dirección manualmente.');
                    return;
                }
                resolvedReverseGeocodeKey = coordinateKey;

                if (addressWasManuallyEdited && locationLabelInput.value.trim()) {
                    pendingReverseGeocodeAddress = suggestion;
                    if (reverseGeocodeSuggestion) {
                        reverseGeocodeSuggestion.textContent = `Nueva sugerencia cercana: ${suggestion}`;
                        reverseGeocodeSuggestion.hidden = false;
                    }
                    if (applyReverseGeocodeButton) applyReverseGeocodeButton.hidden = false;
                    setReverseGeocodeStatus('Dirección encontrada. Se conservó el texto manual; puedes aplicar la sugerencia si lo deseas.');
                    return;
                }

                locationLabelInput.value = suggestion;
                addressWasManuallyEdited = false;
                lastAutomaticAddress = suggestion;
                setReverseGeocodeStatus('Dirección encontrada. Puedes editarla manualmente.');
            } catch (error) {
                if (error?.name === 'AbortError' || requestId !== reverseGeocodeRequestId) return;
                lastReverseGeocodeKey = '';
                setReverseGeocodeStatus('Error al consultar MapTiler. Las coordenadas se conservaron; puedes escribir la dirección manualmente.');
            } finally {
                if (requestId === reverseGeocodeRequestId) reverseGeocodeController = null;
            }
        }, 550);
    };

    locationLabelInput?.addEventListener('input', () => {
        addressWasManuallyEdited = true;
        lastAutomaticAddress = '';
        pendingReverseGeocodeAddress = '';
        window.clearTimeout(reverseGeocodeTimer);
        reverseGeocodeRequestId += 1;
        lastReverseGeocodeKey = '';
        resolvedReverseGeocodeKey = '';
        reverseGeocodeController?.abort();
        reverseGeocodeController = null;
        if (reverseGeocodeSuggestion) {
            reverseGeocodeSuggestion.hidden = true;
            reverseGeocodeSuggestion.textContent = '';
        }
        if (applyReverseGeocodeButton) applyReverseGeocodeButton.hidden = true;
        renderReverseGeocodeComponents([]);
        setReverseGeocodeStatus('Se conservará la referencia que escribiste manualmente.');
    });

    applyReverseGeocodeButton?.addEventListener('click', () => {
        if (!pendingReverseGeocodeAddress || !locationLabelInput) return;
        locationLabelInput.value = pendingReverseGeocodeAddress;
        lastAutomaticAddress = pendingReverseGeocodeAddress;
        addressWasManuallyEdited = false;
        pendingReverseGeocodeAddress = '';
        if (reverseGeocodeSuggestion) {
            reverseGeocodeSuggestion.hidden = true;
            reverseGeocodeSuggestion.textContent = '';
        }
        applyReverseGeocodeButton.hidden = true;
        setReverseGeocodeStatus('Dirección encontrada y aplicada. Puedes editarla manualmente.');
    });

    const setLocationStatus = (text) => {
        if (locationStatus) locationStatus.textContent = text;
        else if (message) {
            message.hidden = false;
            message.textContent = text;
        }
    };

    const clearAccuracy = () => {
        accuracyFeature = null;
        ['location-accuracy-fill', 'location-accuracy-line'].forEach((layerId) => {
            if (map.getLayer(layerId)) map.removeLayer(layerId);
        });
        if (map.getSource('location-accuracy')) map.removeSource('location-accuracy');
    };

    const addAccuracy = () => {
        if (!accuracyFeature || !map.isStyleLoaded()) return;
        if (!map.getSource('location-accuracy')) {
            map.addSource('location-accuracy', { type: 'geojson', data: accuracyFeature });
        } else {
            map.getSource('location-accuracy').setData(accuracyFeature);
        }
        if (!map.getLayer('location-accuracy-fill')) {
            map.addLayer({
                id: 'location-accuracy-fill',
                type: 'fill',
                source: 'location-accuracy',
                paint: { 'fill-color': '#1DB954', 'fill-opacity': 0.12 },
            });
            map.addLayer({
                id: 'location-accuracy-line',
                type: 'line',
                source: 'location-accuracy',
                paint: { 'line-color': '#1DB954', 'line-width': 2 },
            });
        }
    };

    const renderPoints = () => {
        if (pickerMode || !mapLoaded || !map.isStyleLoaded()) return;
        reportMarkers.splice(0).forEach((marker) => marker.remove());

        const categoryFilter = container.querySelector('[data-filter-category]');
        const statusFilter = container.querySelector('[data-filter-status]');
        const fromFilter = container.querySelector('[data-filter-from]');
        const toFilter = container.querySelector('[data-filter-to]');
        const countOutput = container.querySelector('[data-map-result-count]');
        const listItems = [...container.querySelectorAll('[data-map-list-item]')];
        const matchesFilters = (point) => {
            if (categoryFilter?.value && String(point.categoryId) !== categoryFilter.value) return false;
            if (statusFilter?.value && point.status !== statusFilter.value) return false;
            if (fromFilter?.value && point.date < fromFilter.value) return false;
            if (toFilter?.value && point.date > toFilter.value) return false;
            return true;
        };
        const visiblePoints = allPoints.filter(matchesFilters);
        const visibleRecords = adminOverview ? allFilterRecords.filter(matchesFilters) : visiblePoints;

        const buckets = new Map();
        visiblePoints.forEach((point) => {
            const screenPoint = map.project([point.longitude, point.latitude]);
            const key = `${Math.floor(screenPoint.x / 54)}:${Math.floor(screenPoint.y / 54)}`;
            if (!buckets.has(key)) buckets.set(key, []);
            buckets.get(key).push(point);
        });

        buckets.forEach((group) => {
            const position = [group[0].longitude, group[0].latitude];
            const markerElement = document.createElement('button');
            markerElement.type = 'button';
            const commonStatus = group.every((point) => point.status === group[0].status) ? group[0].status : 'mixed';
            markerElement.className = `eco-map-report-marker eco-map-report-marker--${commonStatus}${group.length > 1 ? ' eco-map-report-marker--cluster' : ''}`;
            markerElement.setAttribute('aria-label', group.length > 1 ? `${group.length} reportes en esta área` : 'Abrir información del reporte');
            markerElement.title = group.length > 1 ? `${group.length} reportes en esta área` : 'Abrir información del reporte';
            if (group.length > 1) markerElement.textContent = String(group.length);

            const marker = new Marker({ element: markerElement, anchor: 'center' }).setLngLat(position).addTo(map);
            const popup = document.createElement('div');
            popup.className = 'eco-map-popup';

            if (group.length === 1) {
                const point = group[0];
                addText(popup, 'strong', 'eco-map-popup__title', publicMode ? 'Reporte ambiental' : (adminOverview ? point.code : point.title));
                addText(popup, 'p', '', `${point.category} · ${point.statusLabel || statusLabels[point.status] || point.status}`);
                if (point.date) addText(popup, 'p', '', point.date);
                if (!publicMode && !adminOverview && point.location) addText(popup, 'p', '', point.location);
                if (!publicMode && point.url) {
                    const link = addText(popup, 'a', 'eco-map-popup__link', 'Ver detalle y fotografías autorizadas →');
                    link.href = point.url;
                }
            } else {
                addText(popup, 'strong', 'eco-map-popup__title', `${group.length} reportes en esta área`);
                group.slice(0, 20).forEach((point) => {
                    const summary = `${publicMode ? 'Reporte ambiental' : point.code} · ${point.category} · ${point.statusLabel || statusLabels[point.status] || point.status}${point.date ? ` · ${point.date}` : ''}`;
                    addText(popup, 'p', '', summary);
                    if (!publicMode && point.url) {
                        const link = addText(popup, 'a', 'eco-map-popup__link', 'Ver reporte →');
                        link.href = point.url;
                        popup.append(document.createElement('br'));
                    }
                });
                if (group.length > 20) addText(popup, 'p', '', `y ${group.length - 20} reportes más; utiliza el listado para consultarlos.`);
            }

            marker.setPopup(new Popup({ offset: 14, className: 'maptiler-popup', maxWidth: '20rem' }).setDOMContent(popup));
            reportMarkers.push(marker);
        });

        listItems.forEach((item) => {
            const point = allPoints[Number(item.dataset.mapIndex)];
            item.hidden = !visiblePoints.includes(point);
        });
        if (countOutput) {
            if (adminOverview) {
                const withoutCoordinates = visibleRecords.filter((record) => !record.hasCoordinates).length;
                countOutput.textContent = `${visibleRecords.length} reportes en filtros · ${visiblePoints.length} con ubicación · ${withoutCoordinates} sin coordenadas válidas`;
            } else {
                countOutput.textContent = `${visiblePoints.length} ${visiblePoints.length === 1 ? 'reporte con ubicación' : 'reportes con ubicación'}`;
            }
        }
    };

    let allPoints = [];
    let allFilterRecords = [];
    try {
        const mapPointsNode = container.querySelector('[data-map-points]');
        allPoints = mapPointsNode ? JSON.parse(mapPointsNode.textContent) : [];
        const filterRecordsNode = container.querySelector('[data-map-filter-records]');
        allFilterRecords = filterRecordsNode ? JSON.parse(filterRecordsNode.textContent) : [];
    } catch {
        if (message) {
            message.hidden = false;
            message.textContent = 'No se pudieron leer los puntos del mapa. Usa el listado alternativo.';
        }
    }

    const latitudeInput = pickerMode ? reportForm?.querySelector('[data-picker-latitude]') : null;
    const longitudeInput = pickerMode ? reportForm?.querySelector('[data-picker-longitude]') : null;
    let locationConfirmed = Boolean(latitudeInput?.value && longitudeInput?.value);

    const updatePickerSelection = (selectedLatitude, selectedLongitude, { pan = false, accuracy = null, source = 'manual' } = {}) => {
        if (!latitudeInput || !longitudeInput || !Number.isFinite(Number(selectedLatitude)) || !Number.isFinite(Number(selectedLongitude)) || !mapLoaded) return;
        locationConfirmed = false;
        if (locationConfirmation) locationConfirmation.textContent = 'Punto en ajuste. Confirma la ubicación para guardar estas coordenadas.';
        latitudeInput.value = Number(selectedLatitude).toFixed(7);
        longitudeInput.value = Number(selectedLongitude).toFixed(7);
        const selected = [Number(selectedLongitude), Number(selectedLatitude)];
        scheduleReverseGeocode(Number(selectedLatitude), Number(selectedLongitude));

        if (!selectedMarker) {
            const markerElement = document.createElement('button');
            markerElement.type = 'button';
            markerElement.className = 'eco-map-picker-marker eco-map-picker-marker--pending';
            markerElement.setAttribute('aria-label', 'Ubicación seleccionada. Usa las flechas para mover el marcador.');
            markerElement.title = 'Ubicación seleccionada. Arrastra para ajustar.';
            const markerShape = document.createElement('span');
            markerShape.setAttribute('aria-hidden', 'true');
            markerElement.append(markerShape);
            selectedMarker = new Marker({ element: markerElement, anchor: 'bottom', draggable: true })
                .setLngLat(selected)
                .addTo(map);
            selectedMarker.on('dragend', () => {
                const point = selectedMarker.getLngLat();
                clearAccuracy();
                updatePickerSelection(point.lat, point.lng, { source: 'manual' });
            });
            markerElement.addEventListener('keydown', (event) => {
                const point = selectedMarker.getLngLat();
                const step = 0.0001 * (15 / Math.max(map.getZoom(), 1));
                let nextLatitude = point.lat;
                let nextLongitude = point.lng;
                if (event.key === 'ArrowUp') nextLatitude += step;
                else if (event.key === 'ArrowDown') nextLatitude -= step;
                else if (event.key === 'ArrowRight') nextLongitude += step;
                else if (event.key === 'ArrowLeft') nextLongitude -= step;
                else return;
                event.preventDefault();
                updatePickerSelection(
                    Math.max(-90, Math.min(90, nextLatitude)),
                    Math.max(-180, Math.min(180, nextLongitude)),
                    { source: 'manual' },
                );
            });
        } else {
            selectedMarker.setLngLat(selected);
            selectedMarker.getElement().classList.remove('eco-map-picker-marker--confirmed');
            selectedMarker.getElement().classList.add('eco-map-picker-marker--pending');
        }

        if (accuracy !== null && Number.isFinite(accuracy) && accuracy > 0) {
            accuracyFeature = makeAccuracyFeature(Number(selectedLatitude), Number(selectedLongitude), accuracy);
            addAccuracy();
            if (locationStatus) locationStatus.textContent = `Ubicación obtenida. Precisión aproximada: ±${Math.round(accuracy)} m. Puedes mover el marcador para corregirla.`;
        } else if (source === 'manual') {
            clearAccuracy();
            if (locationStatus) locationStatus.textContent = 'Punto seleccionado manualmente. Arrastra el marcador o toca otro lugar para ajustarlo.';
        } else if (source === 'map-center' && locationStatus) {
            locationStatus.textContent = 'Punto actualizado desde el centro del mapa. Confirma la ubicación cuando esté correcta.';
        }

        if (pan) moveTo(map, selected, Math.max(map.getZoom(), 15));
    };

    const cancelReverseGeocode = () => {
        window.clearTimeout(reverseGeocodeTimer);
        reverseGeocodeRequestId += 1;
        reverseGeocodeController?.abort();
        reverseGeocodeController = null;
        pendingReverseGeocodeAddress = '';
        if (!addressWasManuallyEdited && lastAutomaticAddress && locationLabelInput?.value.trim() === lastAutomaticAddress) {
            locationLabelInput.value = '';
        }
        lastAutomaticAddress = '';
        if (reverseGeocodeSuggestion) {
            reverseGeocodeSuggestion.hidden = true;
            reverseGeocodeSuggestion.textContent = '';
        }
        if (applyReverseGeocodeButton) applyReverseGeocodeButton.hidden = true;
        if (locationLabelInput?.value.trim()) {
            setReverseGeocodeStatus('No hay un punto seleccionado. Se conserva la referencia escrita; puedes editarla manualmente.');
        } else {
            setReverseGeocodeStatus('Selecciona un punto en el mapa para buscar una referencia o escríbela manualmente.');
        }
    };

    const clearSelectedMarker = () => {
        selectedMarker?.remove();
        selectedMarker = null;
        clearAccuracy();
        cancelReverseGeocode();
    };

    const syncManualInputs = () => {
        const selectedLatitude = Number(latitudeInput?.value);
        const selectedLongitude = Number(longitudeInput?.value);
        if (!latitudeInput?.value && !longitudeInput?.value) {
            clearSelectedMarker();
            if (locationStatus) locationStatus.textContent = 'No hay un punto seleccionado. Toca el mapa o ingresa ambas coordenadas.';
            return;
        }
        if (!latitudeInput?.value || !longitudeInput?.value) {
            clearSelectedMarker();
            if (locationStatus) locationStatus.textContent = 'Para ubicar el marcador manualmente, completa latitud y longitud.';
            return;
        }
        if (Number.isFinite(selectedLatitude) && selectedLatitude >= -90 && selectedLatitude <= 90
            && Number.isFinite(selectedLongitude) && selectedLongitude >= -180 && selectedLongitude <= 180) {
            updatePickerSelection(selectedLatitude, selectedLongitude, { source: 'manual' });
        } else {
            clearSelectedMarker();
            if (locationStatus) locationStatus.textContent = 'Revisa los rangos: latitud de -90 a 90 y longitud de -180 a 180.';
        }
    };

    if (pickerMode) {
        latitudeInput?.addEventListener('input', syncManualInputs);
        longitudeInput?.addEventListener('input', syncManualInputs);
        container.closest('form')?.addEventListener('submit', (event) => {
            const hasLatitude = Boolean(latitudeInput?.value.trim());
            const hasLongitude = Boolean(longitudeInput?.value.trim());
            if (hasLatitude !== hasLongitude) {
                event.preventDefault();
                if (locationStatus) locationStatus.textContent = 'Completa latitud y longitud, o borra ambas coordenadas antes de enviar.';
                (hasLatitude ? longitudeInput : latitudeInput)?.focus();
                return;
            }
            if (hasLatitude && hasLongitude && !locationConfirmed) {
                event.preventDefault();
                if (locationConfirmation) locationConfirmation.textContent = 'Confirma el punto seleccionado antes de guardar el reporte.';
                confirmLocationButton?.focus();
            }
        });
        confirmLocationButton?.addEventListener('click', () => {
            const selectedLatitude = Number(latitudeInput?.value);
            const selectedLongitude = Number(longitudeInput?.value);
            if (!latitudeInput?.value || !longitudeInput?.value
                || !Number.isFinite(selectedLatitude) || selectedLatitude < -90 || selectedLatitude > 90
                || !Number.isFinite(selectedLongitude) || selectedLongitude < -180 || selectedLongitude > 180) {
                if (locationConfirmation) locationConfirmation.textContent = 'Selecciona un punto válido en el mapa o completa ambas coordenadas.';
                (latitudeInput?.value ? longitudeInput : latitudeInput)?.focus();
                return;
            }
            latitudeInput.value = selectedLatitude.toFixed(7);
            longitudeInput.value = selectedLongitude.toFixed(7);
            locationConfirmed = true;
            if (locationConfirmation) locationConfirmation.textContent = `Ubicación confirmada: ${selectedLatitude.toFixed(5)}, ${selectedLongitude.toFixed(5)}.`;
            if (locationStatus) locationStatus.textContent = 'Ubicación y coordenadas listas para el reporte. Puedes mover el mapa para modificarlas.';
            if (selectedMarker?.getElement()) {
                selectedMarker.getElement().classList.remove('eco-map-picker-marker--pending');
                selectedMarker.getElement().classList.add('eco-map-picker-marker--confirmed');
            }
        });
    }

    const listPanel = container.querySelector('[data-map-list]');
    const mapFrame = container.querySelector('[data-map-frame]');
    if (!pickerMode && listPanel) listPanel.hidden = true;

    container.querySelectorAll('[data-map-view]').forEach((button) => {
        button.addEventListener('click', () => {
            const showMap = button.dataset.mapView === 'map';
            if (mapFrame) mapFrame.hidden = !showMap;
            if (listPanel) listPanel.hidden = showMap;
            container.querySelectorAll('[data-map-view]').forEach((control) => {
                const selected = control === button;
                control.setAttribute('aria-pressed', String(selected));
                control.classList.toggle('map-control--selected', selected);
            });
            if (showMap) map.resize();
        });
    });

    const filterPoints = () => {
        const categoryFilter = container.querySelector('[data-filter-category]');
        const statusFilter = container.querySelector('[data-filter-status]');
        const fromFilter = container.querySelector('[data-filter-from]');
        const toFilter = container.querySelector('[data-filter-to]');
        const countOutput = container.querySelector('[data-map-result-count]');
        const visiblePoints = allPoints.filter((point) => {
            if (categoryFilter?.value && String(point.categoryId) !== categoryFilter.value) return false;
            if (statusFilter?.value && point.status !== statusFilter.value) return false;
            if (fromFilter?.value && point.date < fromFilter.value) return false;
            if (toFilter?.value && point.date > toFilter.value) return false;
            return true;
        });
        if (countOutput) countOutput.textContent = `${visiblePoints.length} ${visiblePoints.length === 1 ? 'reporte con ubicación' : 'reportes con ubicación'}`;
        return visiblePoints;
    };

    if (!pickerMode) {
        const redraw = () => {
            if (mapLoaded) renderPoints();
            else filterPoints();
        };
        ['[data-filter-category]', '[data-filter-status]', '[data-filter-from]', '[data-filter-to]'].forEach((selector) => {
            container.querySelector(selector)?.addEventListener('change', redraw);
        });
        map.on('moveend', renderPoints);
        map.on('zoomend', renderPoints);
    }

    map.on('click', (event) => {
        if (pickerMode) updatePickerSelection(event.lngLat.lat, event.lngLat.lng, { source: 'manual' });
    });
    map.on('moveend', () => {
        if (pickerMode && mapLoaded) {
            const mapCenter = map.getCenter();
            updatePickerSelection(mapCenter.lat, mapCenter.lng, { source: 'map-center' });
        }
    });

    map.on('load', () => {
        mapLoaded = true;
        if (message) message.hidden = true;
        if (pickerMode && latitudeInput?.value && longitudeInput?.value) {
            syncManualInputs();
            locationConfirmed = true;
            if (locationConfirmation) locationConfirmation.textContent = 'Ubicación seleccionada previamente.';
            selectedMarker?.getElement().classList.remove('eco-map-picker-marker--pending');
            selectedMarker?.getElement().classList.add('eco-map-picker-marker--confirmed');
        }
        addAccuracy();
        renderPoints();
    });
    map.on('style.load', () => {
        if (message) message.hidden = true;
        addAccuracy();
        renderPoints();
    });
    map.on('error', (event) => {
        if (message) {
            message.hidden = false;
            const error = event?.error;
            const status = Number(error?.status ?? error?.statusCode ?? error?.response?.status);
            if (status === 401 || status === 403) {
                message.textContent = 'MapTiler no autorizó la API key o el origen de esta página. Revisa la clave activa y los Allowed HTTP origins en MapTiler Cloud.';
            } else if (status === 404) {
                message.textContent = 'No se encontró el estilo o recurso cartográfico solicitado. Verifica que el estilo configurado exista.';
            } else if (status === 429) {
                message.textContent = 'MapTiler alcanzó un límite de solicitudes. Revisa la cuota y el plan de la cuenta.';
            } else {
                message.textContent = pickerMode
                    ? 'No se pudo cargar el estilo o las teselas del mapa (posible conexión o CORS). Puedes ingresar las coordenadas manualmente.'
                    : 'No se pudo cargar el mapa (posible conexión o CORS). Cambia a la vista de listado para consultar los reportes.';
            }
        }
    });

    if (styleSwitch) {
        styleSwitch.value = initialStyle;
        styleSwitch.addEventListener('change', () => {
            const requestedStyle = allowedStyles.has(styleSwitch.value) ? styleSwitch.value : 'streets-v4';
            map.setStyle(requestedStyle);
        });
    }

    container.querySelectorAll('[data-map-home]').forEach((button) => button.addEventListener('click', () => moveTo(map, center, initialZoom)));
    container.querySelectorAll('[data-map-fit-points]').forEach((button) => button.addEventListener('click', () => {
        const fitStatus = container.querySelector('[data-map-fit-status]');
        const coordinates = filterPoints()
            .filter((point) => Number.isFinite(Number(point.latitude)) && Number.isFinite(Number(point.longitude)))
            .map((point) => [Number(point.longitude), Number(point.latitude)]);
        if (coordinates.length === 0) {
            if (fitStatus) fitStatus.textContent = 'No hay reportes con coordenadas válidas para centrar el mapa.';
            return;
        }
        if (fitStatus) fitStatus.textContent = '';
        if (coordinates.length === 1) {
            moveTo(map, coordinates[0], Math.min(15, map.getMaxZoom()));
            return;
        }
        const longitudes = coordinates.map(([lng]) => lng);
        const latitudes = coordinates.map(([, lat]) => lat);
        map.fitBounds([
            [Math.min(...longitudes), Math.min(...latitudes)],
            [Math.max(...longitudes), Math.max(...latitudes)],
        ], { padding: 56, maxZoom: 15, duration: 700 });
    }));
    container.querySelectorAll('[data-map-locate]').forEach((button) => button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            setLocationStatus('Este navegador no ofrece geolocalización. Toca el mapa o ingresa las coordenadas manualmente.');
            return;
        }
        const requestId = ++geolocationRequestId;
        setLocationStatus('Solicitando permiso de ubicación al navegador… El mapa sigue disponible mientras respondes.');
        const pendingStatusTimer = window.setTimeout(() => {
            if (requestId !== geolocationRequestId) return;
            setLocationStatus('La solicitud de ubicación sigue pendiente. Puedes seguir usando el mapa y seleccionar el punto manualmente.');
        }, 12000);
        navigator.geolocation.getCurrentPosition((position) => {
            if (requestId !== geolocationRequestId) return;
            window.clearTimeout(pendingStatusTimer);
            const { latitude: currentLatitude, longitude: currentLongitude, accuracy } = position.coords;
            if (pickerMode) {
                updatePickerSelection(currentLatitude, currentLongitude, { pan: true, accuracy, source: 'geolocation' });
            } else {
                currentLocationMarker?.remove();
                const currentMarker = document.createElement('span');
                currentMarker.className = 'eco-map-current-location';
                currentMarker.setAttribute('role', 'img');
                currentMarker.setAttribute('aria-label', 'Tu ubicación actual, solo visible en este navegador');
                currentLocationMarker = new Marker({ element: currentMarker, anchor: 'center' })
                    .setLngLat([currentLongitude, currentLatitude])
                    .setPopup(new Popup({ className: 'maptiler-popup' }).setText('Tu ubicación actual, solo visible en este navegador.'))
                    .addTo(map);
                moveTo(map, [currentLongitude, currentLatitude], Math.min(15, map.getMaxZoom()));
            }
            if (message) message.hidden = true;
        }, (error) => {
            if (requestId !== geolocationRequestId) return;
            window.clearTimeout(pendingStatusTimer);
            if (pickerMode && locationStatus) {
                if (error.code === error.PERMISSION_DENIED) locationStatus.textContent = 'Permiso denegado. Puedes elegir el punto tocando o arrastrando el marcador en el mapa.';
                else if (error.code === error.POSITION_UNAVAILABLE) locationStatus.textContent = 'No se pudo determinar la ubicación. Toca el mapa o ingresa las coordenadas manualmente.';
                else locationStatus.textContent = 'La solicitud de ubicación agotó el tiempo de espera. Puedes seleccionar el punto manualmente.';
            } else if (message) {
                message.hidden = false;
                message.textContent = error.code === error.PERMISSION_DENIED
                    ? 'No se concedió el permiso de ubicación.'
                    : 'No se pudo obtener la ubicación actual.';
            }
        }, { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 });
    }));
});

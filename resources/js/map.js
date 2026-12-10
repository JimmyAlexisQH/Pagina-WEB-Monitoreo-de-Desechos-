import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const statusLabels = {
    received: 'Recibido',
    assigned: 'Asignado',
    in_progress: 'En atención',
    resolved: 'Resuelto',
    not_procedent: 'No procedente',
};

function addText(parent, tagName, className, text) {
    const element = document.createElement(tagName);
    if (className) element.className = className;
    element.textContent = text;
    parent.append(element);
    return element;
}

document.querySelectorAll('[data-eco-map]').forEach((mapElement) => {
    const container = mapElement.closest('[data-map-container]');
    if (!container) return;

    const center = [Number(mapElement.dataset.mapCenterLat), Number(mapElement.dataset.mapCenterLng)];
    const initialZoom = Number(mapElement.dataset.mapZoom) || 12;
    const map = L.map(mapElement, { zoomControl: true, maxZoom: 15, scrollWheelZoom: false }).setView(center, initialZoom);
    const message = container.querySelector('[data-map-message]');

    const tileUrl = mapElement.dataset.mapTileUrl;
    if (tileUrl) {
        L.tileLayer(tileUrl, {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" rel="noopener noreferrer">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions" rel="noopener noreferrer">CARTO</a>',
            maxZoom: 15,
            referrerPolicy: 'strict-origin-when-cross-origin',
        }).addTo(map);
    } else if (message) {
        message.hidden = false;
        message.textContent = 'El mapa no está configurado. Puedes utilizar el listado o ingresar la ubicación manualmente.';
    }

    const reportLayer = L.layerGroup().addTo(map);
    const pickerMode = container.dataset.mapMode === 'picker';
    const publicMode = container.dataset.mapScope === 'public';
    const adminOverview = container.dataset.mapScope === 'admin';
    let locationMarker = null;
    let currentLocationMarker = null;
    let updatePickerSelection = null;

    map.on('tileerror', () => {
        if (message) {
            message.hidden = false;
            message.textContent = pickerMode
                ? 'No se pudo cargar el mapa. Puedes ingresar las coordenadas manualmente.'
                : 'No se pudo cargar el mapa. Cambia a la vista de listado para consultar los reportes.';
        }
    });
    map.on('load', () => { if (message) message.hidden = true; });
    map.on('click', (event) => {
        if (pickerMode) updatePickerSelection?.(event.latlng.lat, event.latlng.lng, { pan: true, source: 'manual' });
    });

    const mapPointsNode = container.querySelector('[data-map-points]');
    let allPoints = [];
    let allFilterRecords = [];
    try {
        allPoints = mapPointsNode ? JSON.parse(mapPointsNode.textContent) : [];
        const filterRecordsNode = container.querySelector('[data-map-filter-records]');
        allFilterRecords = filterRecordsNode ? JSON.parse(filterRecordsNode.textContent) : [];
    } catch {
        if (message) {
            message.hidden = false;
            message.textContent = 'No se pudieron leer los puntos del mapa. Usa el listado alternativo.';
        }
    }

    const makePopup = (point) => {
        const popup = document.createElement('div');
        popup.className = 'eco-map-popup';
        addText(popup, 'strong', 'eco-map-popup__title', publicMode ? 'Reporte ambiental' : (adminOverview ? point.code : point.title));
        addText(popup, 'p', '', `${point.category} · ${point.statusLabel || statusLabels[point.status] || point.status}`);
        if (point.date) addText(popup, 'p', '', point.date);
        if (!publicMode && !adminOverview && point.location) addText(popup, 'p', '', point.location);
        if (!publicMode && point.url) {
            const link = addText(popup, 'a', 'eco-map-popup__link', 'Ver detalle y fotografías autorizadas →');
            link.href = point.url;
        }
        return popup;
    };

    if (pickerMode) {
        const reportForm = container.closest('form');
        const latitudeInput = reportForm?.querySelector('[data-picker-latitude]');
        const longitudeInput = reportForm?.querySelector('[data-picker-longitude]');
        const locationStatus = container.querySelector('[data-location-status]');
        const locationConfirmation = container.querySelector('[data-location-confirmation]');
        const confirmLocationButton = container.querySelector('[data-location-confirm]');
        let locationConfirmed = Boolean(latitudeInput?.value && longitudeInput?.value);
        let accuracyCircle = null;
        const clearAccuracy = () => {
            accuracyCircle?.remove();
            accuracyCircle = null;
        };
        const clearSelectedMarker = () => {
            locationMarker?.remove();
            locationMarker = null;
            clearAccuracy();
        };
        updatePickerSelection = (latitude, longitude, { pan = false, accuracy = null, source = 'manual' } = {}) => {
            if (!latitudeInput || !longitudeInput || !Number.isFinite(Number(latitude)) || !Number.isFinite(Number(longitude))) return;
            locationConfirmed = false;
            if (locationConfirmation) locationConfirmation.textContent = 'Punto en ajuste. Confirma la ubicación para guardar estas coordenadas.';
            latitudeInput.value = Number(latitude).toFixed(7);
            longitudeInput.value = Number(longitude).toFixed(7);
            const selected = [Number(latitude), Number(longitude)];
            if (!locationMarker) {
                locationMarker = L.marker(selected, {
                    draggable: true,
                    icon: L.divIcon({ className: 'eco-map-picker-marker', html: '<span aria-hidden="true"></span>', iconSize: [28, 36], iconAnchor: [14, 34] }),
                    title: 'Ubicación seleccionada. Arrastra para ajustar.',
                    alt: 'Marcador verde de ubicación seleccionada',
                }).addTo(map);
                locationMarker.on('dragend', () => {
                    const point = locationMarker.getLatLng();
                    clearAccuracy();
                    updatePickerSelection(point.lat, point.lng, { source: 'manual' });
                });
            } else {
                locationMarker.setLatLng(selected);
            }
            if (accuracy !== null && Number.isFinite(accuracy) && accuracy > 0) {
                clearAccuracy();
                accuracyCircle = L.circle(selected, {
                    radius: accuracy,
                    color: '#1DB954',
                    weight: 2,
                    fillColor: '#1DB954',
                    fillOpacity: 0.12,
                    interactive: false,
                }).addTo(map);
                if (locationStatus) locationStatus.textContent = `Ubicación obtenida. Precisión aproximada: ±${Math.round(accuracy)} m. Puedes mover el marcador para corregirla.`;
            } else if (source === 'manual') {
                clearAccuracy();
                if (locationStatus) locationStatus.textContent = 'Punto seleccionado manualmente. Arrastra el marcador o toca otro lugar para ajustarlo.';
            }
            if (pan) map.setView(selected, Math.max(map.getZoom(), 14));
        };

        confirmLocationButton?.addEventListener('click', () => {
            const latitude = Number(latitudeInput?.value);
            const longitude = Number(longitudeInput?.value);
            if (!latitudeInput?.value || !longitudeInput?.value || !Number.isFinite(latitude) || latitude < -90 || latitude > 90
                || !Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
                if (locationConfirmation) locationConfirmation.textContent = 'Selecciona un punto válido en el mapa o completa ambas coordenadas.';
                (latitudeInput?.value ? longitudeInput : latitudeInput)?.focus();
                return;
            }
            locationConfirmed = true;
            if (locationConfirmation) locationConfirmation.textContent = `Ubicación seleccionada: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}.`;
        });

        const syncManualInputs = () => {
            const latitude = Number(latitudeInput?.value);
            const longitude = Number(longitudeInput?.value);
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
            if (latitudeInput?.value && longitudeInput?.value
                && Number.isFinite(latitude) && latitude >= -90 && latitude <= 90
                && Number.isFinite(longitude) && longitude >= -180 && longitude <= 180) {
                updatePickerSelection(latitude, longitude, { source: 'manual' });
            } else {
                clearSelectedMarker();
                if (locationStatus) locationStatus.textContent = 'Revisa los rangos: latitud de -90 a 90 y longitud de -180 a 180.';
            }
        };

        latitudeInput?.addEventListener('input', syncManualInputs);
        longitudeInput?.addEventListener('input', syncManualInputs);
        if (latitudeInput?.value && longitudeInput?.value) {
            syncManualInputs();
            locationConfirmed = true;
            if (locationConfirmation) locationConfirmation.textContent = 'Ubicación seleccionada previamente.';
        }

        reportForm?.addEventListener('submit', (event) => {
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
        map.on('moveend', () => {
            const mapCenter = map.getCenter();
            updatePickerSelection?.(mapCenter.lat, mapCenter.lng, { source: 'map-center' });
        });
    }

    const categoryFilter = container.querySelector('[data-filter-category]');
    const statusFilter = container.querySelector('[data-filter-status]');
    const fromFilter = container.querySelector('[data-filter-from]');
    const toFilter = container.querySelector('[data-filter-to]');
    const countOutput = container.querySelector('[data-map-result-count]');
    const listPanel = container.querySelector('[data-map-list]');
    const listItems = [...container.querySelectorAll('[data-map-list-item]')];
    if (!pickerMode && listPanel) listPanel.hidden = true;

    const matchesFilters = (point) => {
        if (categoryFilter?.value && String(point.categoryId) !== categoryFilter.value) return false;
        if (statusFilter?.value && point.status !== statusFilter.value) return false;
        if (fromFilter?.value && point.date < fromFilter.value) return false;
        if (toFilter?.value && point.date > toFilter.value) return false;
        return true;
    };
    const filterPoints = () => allPoints.filter(matchesFilters);

    const renderPoints = () => {
        const visiblePoints = filterPoints();
        const visibleRecords = adminOverview ? allFilterRecords.filter(matchesFilters) : visiblePoints;
        reportLayer.clearLayers();

        const buckets = new Map();
        visiblePoints.forEach((point) => {
            const screenPoint = map.latLngToContainerPoint([point.latitude, point.longitude]);
            const key = `${Math.floor(screenPoint.x / 54)}:${Math.floor(screenPoint.y / 54)}`;
            if (!buckets.has(key)) buckets.set(key, []);
            buckets.get(key).push(point);
        });

        buckets.forEach((group) => {
            const position = [group[0].latitude, group[0].longitude];
            const commonStatus = group.every((point) => point.status === group[0].status) ? group[0].status : 'mixed';
            const statusColors = { received: '#B3B3B3', assigned: '#535353', in_progress: '#1DB954', resolved: '#0A7A3F', not_procedent: '#FFFFFF' };
            if (group.length === 1) {
                L.circleMarker(position, { radius: 8, color: '#121212', weight: 2, fillColor: statusColors[group[0].status] || '#1DB954', fillOpacity: 0.9, dashArray: group[0].status === 'not_procedent' ? '3 2' : null })
                    .bindPopup(makePopup(group[0]))
                    .addTo(reportLayer);
                return;
            }

            const cluster = L.marker(position, {
                icon: L.divIcon({
                    className: `eco-map-cluster eco-map-cluster--${commonStatus}`,
                    html: `<span aria-label="${group.length} reportes">${group.length}</span>`,
                    iconSize: [38, 38],
                }),
            }).addTo(reportLayer);
            const popup = document.createElement('div');
            addText(popup, 'strong', 'eco-map-popup__title', `${group.length} reportes en esta área`);
            group.slice(0, 20).forEach((point) => {
                const line = document.createElement('p');
                line.textContent = `${publicMode ? 'Reporte ambiental' : point.code} · ${point.category} · ${point.statusLabel || statusLabels[point.status] || point.status}${point.date ? ` · ${point.date}` : ''}`;
                popup.append(line);
                if (!publicMode && point.url) {
                    const link = addText(popup, 'a', 'eco-map-popup__link', 'Ver reporte →');
                    link.href = point.url;
                    popup.append(document.createElement('br'));
                }
            });
            if (group.length > 20) addText(popup, 'p', '', `y ${group.length - 20} reportes más; utiliza el listado para consultarlos.`);
            cluster.bindPopup(popup);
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

    [categoryFilter, statusFilter, fromFilter, toFilter].forEach((filter) => filter?.addEventListener('change', renderPoints));
    map.on('zoomend moveend', renderPoints);
    renderPoints();

    container.querySelectorAll('[data-map-view]').forEach((button) => {
        button.addEventListener('click', () => {
            const showMap = button.dataset.mapView === 'map';
            const mapFrame = container.querySelector('[data-map-frame]');
            const list = container.querySelector('[data-map-list]');
            if (mapFrame) mapFrame.hidden = !showMap;
            if (list) list.hidden = showMap;
            container.querySelectorAll('[data-map-view]').forEach((control) => {
                const selected = control === button;
                control.setAttribute('aria-pressed', String(selected));
                control.classList.toggle('map-control--selected', selected);
            });
            if (showMap) map.invalidateSize();
        });
    });

    container.querySelectorAll('[data-map-home]').forEach((button) => button.addEventListener('click', () => map.setView(center, initialZoom)));
    container.querySelectorAll('[data-map-fit-points]').forEach((button) => button.addEventListener('click', () => {
        const fitStatus = container.querySelector('[data-map-fit-status]');
        const located = filterPoints().filter((point) => Number.isFinite(Number(point.latitude)) && Number.isFinite(Number(point.longitude)));
        if (located.length === 0) {
            if (fitStatus) fitStatus.textContent = 'No hay reportes con coordenadas válidas para centrar el mapa.';
            return;
        }
        if (fitStatus) fitStatus.textContent = '';
        if (located.length === 1) {
            map.setView([located[0].latitude, located[0].longitude], Math.min(14, map.getMaxZoom()));
            return;
        }
        map.fitBounds(located.map((point) => [point.latitude, point.longitude]), { padding: [40, 40], maxZoom: 14 });
    }));
    container.querySelectorAll('[data-map-locate]').forEach((button) => button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            const status = container.querySelector('[data-location-status]');
            if (status) status.textContent = 'Este navegador no ofrece geolocalización. Toca el mapa o ingresa las coordenadas manualmente.';
            else if (message) { message.hidden = false; message.textContent = 'Este navegador no ofrece geolocalización.'; }
            return;
        }
        const locationStatus = container.querySelector('[data-location-status]');
        if (locationStatus) locationStatus.textContent = 'Solicitando permiso de ubicación al navegador…';
        else if (message) { message.hidden = false; message.textContent = 'Esperando permiso de ubicación del navegador…'; }
        navigator.geolocation.getCurrentPosition((position) => {
            const { latitude, longitude, accuracy } = position.coords;
            if (pickerMode) {
                updatePickerSelection?.(latitude, longitude, { pan: true, accuracy, source: 'geolocation' });
            } else {
                if (currentLocationMarker) currentLocationMarker.remove();
                currentLocationMarker = L.circleMarker([latitude, longitude], { radius: 7, color: '#121212', weight: 2, fillColor: '#B3B3B3', fillOpacity: 1 })
                    .bindPopup('Tu ubicación actual, solo visible en este navegador.')
                    .addTo(map);
                map.setView([latitude, longitude], Math.min(14, map.getMaxZoom()));
            }
            if (message) message.hidden = true;
        }, (error) => {
            if (pickerMode && locationStatus) {
                if (error.code === error.PERMISSION_DENIED) {
                    locationStatus.textContent = 'Permiso denegado. Puedes elegir el punto tocando o arrastrando el marcador en el mapa.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    locationStatus.textContent = 'No se pudo determinar la ubicación. Toca el mapa o ingresa las coordenadas manualmente.';
                } else {
                    locationStatus.textContent = 'La solicitud de ubicación agotó el tiempo de espera. Puedes seleccionar el punto manualmente.';
                }
            } else if (message) {
                message.hidden = false;
                message.textContent = error.code === error.PERMISSION_DENIED
                    ? 'No se concedió el permiso de ubicación.'
                    : 'No se pudo obtener la ubicación actual.';
            }
        }, { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 });
    }));
});

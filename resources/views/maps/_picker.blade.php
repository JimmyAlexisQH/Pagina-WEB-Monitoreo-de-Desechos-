<section class="map-panel mt-5" data-map-container data-map-mode="picker">
    <div class="map-panel__heading"><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Ubicación del reporte</p><h2 class="mt-1 text-lg font-bold">Selecciona el punto en el mapa</h2><p class="mt-1 text-sm text-stone-600">Mueve el mapa para colocar la cruz sobre el lugar. También puedes tocar el mapa o ingresar coordenadas.</p></div></div>
    <div class="map-toolbar mt-3">
        <button type="button" class="map-control" data-map-locate>Usar mi ubicación</button>
        <button type="button" class="map-control" data-map-home>Centrar en Urubamba</button>
        <label class="map-style-field">Estilo<select data-map-style-switch aria-label="Estilo del mapa">
            <option value="streets-v4" @selected($maptilerMapStyle === 'streets-v4')>Calles</option>
            <option value="streets-v4-dark" @selected($maptilerMapStyle === 'streets-v4-dark')>Calles oscuro</option>
            <option value="hybrid-v4" @selected($maptilerMapStyle === 'hybrid-v4')>Satélite con etiquetas</option>
            <option value="satellite-v4" @selected($maptilerMapStyle === 'satellite-v4')>Satélite</option>
            <option value="outdoor-v4" @selected($maptilerMapStyle === 'outdoor-v4')>Exterior</option>
        </select></label>
        <span class="map-legend"><span class="map-legend__dot" aria-hidden="true"></span>Ubicación confirmada</span>
    </div>
    <div class="map-frame mt-3" data-map-frame>
        <div id="report-location-map" class="eco-map" data-eco-map data-map-tile-url="{{ $tileUrl }}" data-maptiler-key="{{ $maptilerApiKey }}" data-map-style="{{ $maptilerMapStyle }}" data-map-center-lat="{{ $mapCenter['lat'] }}" data-map-center-lng="{{ $mapCenter['lng'] }}" data-map-zoom="15" role="application" aria-label="Mapa para seleccionar la ubicación del reporte" tabindex="0"></div>
        <div class="map-picker-crosshair" aria-hidden="true"><span></span></div>
        <p class="map-message" data-map-message role="status">El mapa requiere conexión. Si no está disponible, ingresa latitud y longitud abajo.</p>
    </div>
    <p class="mt-2 text-sm text-stone-600" data-location-status role="status" aria-live="polite">La ubicación del navegador solo se consulta cuando pulsas «Usar mi ubicación».</p>
    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm font-semibold text-stone-700" data-location-confirmation role="status" aria-live="polite">Ubicación aún no confirmada.</p><button type="button" class="map-control map-control--confirm" data-location-confirm>Confirmar ubicación</button></div>
    <p class="mt-1 text-xs text-stone-500">Al elegir una ubicación, se enviarán únicamente sus coordenadas a MapTiler para buscar una referencia geográfica. No se envían nombre, correo, teléfono ni descripción del reporte. El proveedor del mapa también recibe solicitudes de teselas del área visible y la IP.</p>
</section>

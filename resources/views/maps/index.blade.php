@extends('layouts.app')
@section('title', 'Mapa ambiental')
@section('content')
@php($isPublic = $scope === 'public')
@php($isAdminOverview = $scope === 'admin')
<section class="mx-auto max-w-7xl">
    <a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ $isPublic ? (auth()->check() ? route('dashboard') : route('login')) : route('dashboard') }}">← Volver al panel</a>
    <header class="mt-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-800">{{ $isPublic ? 'Vista pública segura' : ($isAdminOverview ? 'Administración' : (auth()->user()->hasRole('admin') ? 'Administración' : 'Personal ambiental')) }}</p><h1 class="mt-1 text-3xl font-bold tracking-tight">{{ $isAdminOverview ? 'Mapa general de reportes' : 'Mapa de reportes ambientales' }}</h1><p class="mt-2 max-w-2xl text-sm text-stone-600">{{ $isPublic ? 'Puntos generalizados en celdas de aproximadamente 1 km; no se muestra información personal.' : ($isAdminOverview ? 'Vista administrativa de todos los reportes vigentes; solo los que tienen coordenadas válidas aparecen como puntos.' : (auth()->user()->hasRole('admin') ? 'Distribución de reportes con filtros por categoría, estado y fecha.' : 'Solo tus reportes asignados; se muestra la ubicación necesaria para atenderlos.')) }}</p></div><a class="inline-flex min-h-10 items-center justify-center rounded-xl border border-stone-200 px-4 text-sm font-semibold" href="{{ route('public.reports') }}">Ver listado seguro</a></header>

    <section class="map-panel mt-5" data-map-container data-map-scope="{{ $scope }}" aria-label="Filtros y mapa de reportes">
        <div class="map-filter-grid" data-map-filters>
            <label class="map-field">Categoría<select data-filter-category><option value="">Todas las categorías</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
            <label class="map-field">Estado<select data-filter-status><option value="">Todos los estados</option>@foreach($statuses as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            @if($isAdminOverview || ($scope === 'internal' && auth()->user()->hasRole('admin')))
                <label class="map-field">Desde<input type="date" data-filter-from></label>
                <label class="map-field">Hasta<input type="date" data-filter-to></label>
            @endif
            <p class="map-result-count" data-map-result-count role="status">@if($isAdminOverview){{ $reportCount }} reportes totales · {{ $points->count() }} con ubicación · {{ $reportsWithoutCoordinates }} sin coordenadas válidas@else{{ $points->count() }} {{ $points->count() === 1 ? 'reporte con ubicación' : 'reportes con ubicación' }}@endif</p>
        </div>
        <div class="map-toolbar mt-4">
            <button type="button" class="map-control map-control--selected" data-map-view="map" aria-pressed="true">Mapa</button>
            <button type="button" class="map-control" data-map-view="list" aria-pressed="false">Listado</button>
            <button type="button" class="map-control" data-map-home>Centrar en Urubamba</button>
            @if($isAdminOverview)<button type="button" class="map-control" data-map-fit-points>Centrar en reportes</button>@endif
            <button type="button" class="map-control" data-map-locate>Mi ubicación</button>
            <label class="map-style-field">Estilo<select data-map-style-switch aria-label="Estilo del mapa">
                <option value="streets-v4" @selected($maptilerMapStyle === 'streets-v4')>Calles</option>
                <option value="streets-v4-dark" @selected($maptilerMapStyle === 'streets-v4-dark')>Calles oscuro</option>
                <option value="hybrid-v4" @selected($maptilerMapStyle === 'hybrid-v4')>Satélite con etiquetas</option>
                <option value="satellite-v4" @selected($maptilerMapStyle === 'satellite-v4')>Satélite</option>
                <option value="outdoor-v4" @selected($maptilerMapStyle === 'outdoor-v4')>Exterior</option>
            </select></label>
            @if($isAdminOverview)
                <div class="map-status-legend" aria-label="Leyenda de estados">@foreach($statuses as $key => $label)<span class="map-status-legend__item"><span class="map-status-legend__dot map-status-legend__dot--{{ $key }}" aria-hidden="true"></span>{{ $label }}</span>@endforeach</div>
            @else
                <span class="map-legend"><span class="map-legend__dot" aria-hidden="true"></span>Reporte ambiental</span>
            @endif
        </div>
        <div class="map-frame mt-3" data-map-frame>
            <div id="environmental-reports-map" class="eco-map" data-eco-map data-map-tile-url="{{ $tileUrl }}" data-maptiler-key="{{ $maptilerApiKey }}" data-map-style="{{ $maptilerMapStyle }}" data-map-center-lat="{{ $mapCenter['lat'] }}" data-map-center-lng="{{ $mapCenter['lng'] }}" data-map-zoom="15" role="application" aria-label="Mapa interactivo de reportes ambientales" tabindex="0"></div>
            <p class="map-message" data-map-message role="status">El mapa requiere conexión. Utiliza el listado alternativo.</p>
        </div>
        <p class="mt-2 text-xs text-stone-500">MapTiler Cloud y sus proveedores de datos reciben solicitudes de mapa para el área visible y la IP del navegador. La aplicación no envía títulos, descripciones, fotografías ni coordenadas como consultas cartográficas.</p>
        @if($isAdminOverview)<p class="mt-1 text-xs text-stone-500" data-map-fit-status role="status" aria-live="polite"></p>@endif

        <script type="application/json" data-map-points>{!! json_encode($points->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        @if($isAdminOverview)<script type="application/json" data-map-filter-records>{!! json_encode($filterRecords->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>@endif
        <div class="map-list" data-map-list aria-label="Listado alternativo de reportes"><h2 class="mb-3 text-lg font-bold">Reportes en esta vista</h2>
            @if($points->isEmpty())<div class="empty-state"><span aria-hidden="true">⌖</span><h3 class="mt-2 font-semibold">No hay reportes con ubicación</h3><p class="mt-1 text-sm text-stone-600">Cuando existan ubicaciones registradas y visibles, aparecerán aquí.</p></div>
            @else
                <ul class="divide-y divide-stone-200">@foreach($points as $index => $point)<li class="map-list-item" data-map-list-item data-map-index="{{ $index }}" data-map-category-id="{{ $point['categoryId'] }}" data-map-status="{{ $point['status'] }}" data-map-date="{{ $point['date'] }}"><div class="flex flex-col justify-between gap-2 py-4 sm:flex-row sm:items-center"><div><p class="text-xs font-semibold text-stone-500">@if(!$isPublic){{ $point['code'] }} · @endif{{ $point['category'] }}</p><h3 class="mt-1 font-semibold">{{ $isPublic ? 'Reporte ambiental' : ($isAdminOverview ? $point['code'] : $point['title']) }}</h3><p class="mt-1 text-sm text-stone-600">{{ $point['statusLabel'] }} · {{ \Carbon\CarbonImmutable::parse($point['date'])->format('d/m/Y') }}@if(!$isPublic && !$isAdminOverview) · {{ $point['location'] }}@endif</p></div>@unless($isPublic)<a class="inline-flex min-h-10 items-center font-semibold text-emerald-800 hover:underline" href="{{ $point['url'] }}">Ver detalle y fotos autorizadas →</a>@endunless</div></li>@endforeach</ul>
            @endif
        </div>
    </section>
</section>
@endsection

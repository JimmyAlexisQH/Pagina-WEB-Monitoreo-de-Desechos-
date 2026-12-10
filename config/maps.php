<?php

$cartoApiKey = env('CARTO_API_KEY');
$maptilerMapStyle = env('MAPTILER_MAP_STYLE', 'streets-v4');
$allowedMaptilerStyles = [
    'streets-v4', 'streets-v4-dark', 'streets-v4-pastel',
    'hybrid-v4', 'satellite-v4', 'outdoor-v4', 'outdoor-v4-dark', 'base-v4', 'base-v4-dark', 'base-v4-light',
];

return [
    // Centro aproximado de la zona de demostración de Urubamba; no es una ubicación ciudadana.
    'urubamba_center' => ['lat' => -13.3050, 'lng' => -72.1160],
    'public_grid_meters' => 1000,
    'carto_api_key' => $cartoApiKey,
    'carto_tile_url' => $cartoApiKey
        ? 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key='.rawurlencode($cartoApiKey)
        : null,
    'maptiler_api_key' => env('MAPTILER_API_KEY'),
    'maptiler_map_style' => in_array($maptilerMapStyle, $allowedMaptilerStyles, true) ? $maptilerMapStyle : 'streets-v4',
];

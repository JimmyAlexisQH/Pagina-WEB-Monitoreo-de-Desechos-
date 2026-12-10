<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\View\View;

class PublicReportController extends Controller
{
    private const STATUSES = [
        'received' => 'Recibido',
        'assigned' => 'Asignado',
        'in_progress' => 'En atención',
        'resolved' => 'Resuelto',
        'not_procedent' => 'No procedente',
    ];

    public function index(): View
    {
        $reports = Report::query()
            ->where('is_hidden', false)
            ->with('category:id,name')
            ->latest()
            ->limit(50)
            ->get(['id', 'category_id', 'status', 'created_at']);

        return view('public-reports.index', compact('reports'));
    }

    public function map(): View
    {
        $reports = Report::query()
            ->where('is_hidden', false)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with('category:id,name')
            ->latest()
            ->get(['id', 'category_id', 'status', 'created_at', 'latitude', 'longitude']);

        $points = $reports->map(function (Report $report) {
            [$latitude, $longitude] = $this->generalizeToGrid(
                (float) $report->latitude,
                (float) $report->longitude,
            );

            return [
                'category' => $report->category->name,
                'categoryId' => $report->category_id,
                'status' => $report->status,
                'statusLabel' => self::STATUSES[$report->status] ?? $report->status,
                'date' => $report->created_at?->toDateString(),
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];
        });

        return view('maps.index', [
            'scope' => 'public',
            'points' => $points,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'mapCenter' => config('maps.urubamba_center'),
            'tileUrl' => config('maps.carto_tile_url'),
            'maptilerApiKey' => config('maps.maptiler_api_key'),
            'maptilerMapStyle' => config('maps.maptiler_map_style'),
        ]);
    }

    /** Return only the center of the approved 1 km public grid cell. */
    private function generalizeToGrid(float $latitude, float $longitude): array
    {
        $cellMeters = (float) config('maps.public_grid_meters', 1000);
        $latitudeStep = $cellMeters / 111_320;
        $referenceLatitude = (float) config('maps.urubamba_center.lat');
        $longitudeStep = $cellMeters / (111_320 * cos(deg2rad($referenceLatitude)));

        $latitudeCell = floor($latitude / $latitudeStep);
        $longitudeCell = floor($longitude / $longitudeStep);

        return [
            round(($latitudeCell + 0.5) * $latitudeStep, 6),
            round(($longitudeCell + 0.5) * $longitudeStep, 6),
        ];
    }
}

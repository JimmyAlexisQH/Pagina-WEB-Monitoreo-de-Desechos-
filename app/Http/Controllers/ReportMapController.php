<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportMapController extends Controller
{
    private const STATUSES = [
        'received' => 'Recibido',
        'assigned' => 'Asignado',
        'in_progress' => 'En atención',
        'resolved' => 'Resuelto',
        'not_procedent' => 'No procedente',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->hasRole('environmental_staff'), 403);

        $query = Report::query()->with('category:id,name')->whereNotNull('latitude')->whereNotNull('longitude');
        if ($user->hasRole('environmental_staff')) {
            $query->where('assigned_to', $user->id)->where('is_hidden', false);
        }

        $reports = $query->latest()->get([
            'id', 'category_id', 'title', 'status', 'created_at', 'location_label',
            'latitude', 'longitude', 'assigned_to', 'is_hidden',
        ]);

        $points = $reports->map(fn (Report $report) => [
            'id' => $report->id,
            'code' => 'EA-'.str_pad((string) $report->id, 6, '0', STR_PAD_LEFT),
            'title' => $report->title,
            'category' => $report->category->name,
            'categoryId' => $report->category_id,
            'status' => $report->status,
            'statusLabel' => ReportController::statusLabel($report->status),
            'date' => $report->created_at?->toDateString(),
            'location' => $report->location_label ?: 'Ubicación aproximada no indicada',
            'latitude' => (float) $report->latitude,
            'longitude' => (float) $report->longitude,
            'url' => route('reports.show', $report),
            'hidden' => (bool) $report->is_hidden,
        ]);

        return view('maps.index', [
            'scope' => 'internal',
            'points' => $points,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'mapCenter' => config('maps.urubamba_center'),
            'tileUrl' => config('maps.carto_tile_url'),
            'maptilerApiKey' => config('maps.maptiler_api_key'),
            'maptilerMapStyle' => config('maps.maptiler_map_style'),
        ]);
    }

    public function adminOverview(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('admin'), 403);

        // Report::query() applies SoftDeletes' global scope; hidden reports remain visible to admins.
        $reports = Report::query()
            ->with('category:id,name')
            ->latest()
            ->get(['id', 'category_id', 'status', 'created_at', 'latitude', 'longitude']);

        $hasValidCoordinates = static function (Report $report): bool {
            return is_numeric($report->latitude)
                && is_numeric($report->longitude)
                && $report->latitude >= -90
                && $report->latitude <= 90
                && $report->longitude >= -180
                && $report->longitude <= 180;
        };

        $locatedReports = $reports->filter($hasValidCoordinates)->values();
        $points = $locatedReports->map(fn (Report $report) => [
            'code' => 'EA-'.str_pad((string) $report->id, 6, '0', STR_PAD_LEFT),
            'category' => $report->category->name,
            'categoryId' => $report->category_id,
            'status' => $report->status,
            'statusLabel' => ReportController::statusLabel($report->status),
            'date' => $report->created_at?->toDateString(),
            'latitude' => (float) $report->latitude,
            'longitude' => (float) $report->longitude,
            'url' => route('reports.show', $report),
        ]);

        $filterRecords = $reports->map(fn (Report $report) => [
            'categoryId' => $report->category_id,
            'status' => $report->status,
            'date' => $report->created_at?->toDateString(),
            'hasCoordinates' => $hasValidCoordinates($report),
        ]);

        return view('maps.index', [
            'scope' => 'admin',
            'points' => $points,
            'filterRecords' => $filterRecords,
            'reportCount' => $reports->count(),
            'reportsWithoutCoordinates' => $reports->count() - $locatedReports->count(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'mapCenter' => config('maps.urubamba_center'),
            'tileUrl' => config('maps.carto_tile_url'),
            'maptilerApiKey' => config('maps.maptiler_api_key'),
            'maptilerMapStyle' => config('maps.maptiler_map_style'),
        ]);
    }
}

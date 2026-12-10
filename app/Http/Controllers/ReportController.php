<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const STATUSES = [
        'received' => 'Recibido',
        'assigned' => 'Asignado',
        'in_progress' => 'En atención',
        'resolved' => 'Resuelto',
        'not_procedent' => 'No procedente',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public function create(): View
    {
        return view('reports.create', [
            'categories' => Category::orderBy('name')->get(),
            'mapCenter' => config('maps.urubamba_center'),
            'tileUrl' => config('maps.carto_tile_url'),
            'maptilerApiKey' => config('maps.maptiler_api_key'),
            'maptilerMapStyle' => config('maps.maptiler_map_style'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'location_label' => ['required', 'string', 'max:160'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'photos' => ['nullable', 'array', 'max:'.config('reports.max_photos', 3)],
            'photos.*' => ['image', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'max:'.config('reports.max_photo_kilobytes', 5120)],
        ]);

        $hasLatitude = isset($data['latitude']) && $data['latitude'] !== '';
        $hasLongitude = isset($data['longitude']) && $data['longitude'] !== '';
        abort_if($hasLatitude !== $hasLongitude, 422, 'La ubicación debe incluir latitud y longitud.');

        $report = DB::transaction(function () use ($request, $data) {
            $report = Report::create([
                'citizen_id' => $request->user()->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location_label' => $data['location_label'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'status' => 'received',
            ]);

            $report->history()->create([
                'user_id' => $request->user()->id,
                'status' => 'received',
                'note' => 'Reporte registrado.',
                'created_at' => now(),
            ]);

            foreach ($request->file('photos', []) as $photo) {
                $path = $photo->store('report-photos', 'local');
                $report->photos()->create([
                    'path' => $path,
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'report.created',
                'subject_type' => 'Report',
                'subject_id' => $report->id,
                'details' => ['status' => 'received'],
                'created_at' => now(),
            ]);

            return $report;
        });

        return redirect()->route('reports.show', $report)->with('status', 'Reporte registrado. Queda en el espacio privado del prototipo.');
    }

    public function show(Request $request, Report $report): View
    {
        $this->authorizeReport($request, $report);
        $report->load(['category', 'citizen', 'assignee', 'photos', 'history.user']);

        return view('reports.show', ['report' => $report, 'statuses' => self::STATUSES]);
    }

    public function photo(Request $request, Report $report, ReportPhoto $photo): StreamedResponse
    {
        abort_unless($photo->report_id === $report->id, 404);
        $this->authorizeReport($request, $report);

        return Storage::disk('local')->response($photo->path, 'evidencia', [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function assign(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate(['assigned_to' => ['required', 'integer', 'exists:users,id']]);
        $staff = User::findOrFail($data['assigned_to']);
        abort_unless($staff->role === 'environmental_staff', 422);

        DB::transaction(function () use ($request, $report, $staff) {
            $report->update(['assigned_to' => $staff->id, 'status' => 'assigned']);
            $report->history()->create([
                'user_id' => $request->user()->id,
                'status' => 'assigned',
                'note' => 'Asignación administrativa registrada.',
                'created_at' => now(),
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'report.assigned',
                'subject_type' => 'Report',
                'subject_id' => $report->id,
                'details' => ['assignee_id' => $staff->id],
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Reporte asignado.');
    }

    public function updateStatus(Request $request, Report $report): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin') || $report->assigned_to === $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(self::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $report, $data) {
            $report->update(['status' => $data['status']]);
            $report->history()->create([
                'user_id' => $request->user()->id,
                'status' => $data['status'],
                'note' => $data['note'] ?: 'Estado actualizado.',
                'created_at' => now(),
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'report.status_updated',
                'subject_type' => 'Report',
                'subject_id' => $report->id,
                'details' => ['status' => $data['status']],
                'created_at' => now(),
            ]);
        });

        return back()->with('status', 'Estado actualizado.');
    }

    public function toggleHidden(Report $report): RedirectResponse
    {
        $this->authorize('moderate', $report);
        $data = request()->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $hidden = ! $report->is_hidden;
        $report->update([
            'is_hidden' => $hidden,
            'hidden_by' => $hidden ? request()->user()->id : null,
            'hidden_reason' => $hidden ? $data['reason'] : null,
        ]);
        ActivityLog::create([
            'user_id' => request()->user()->id,
            'action' => $hidden ? 'report.hidden' : 'report.unhidden',
            'subject_type' => 'Report',
            'subject_id' => $report->id,
            'details' => ['hidden' => $hidden, 'reason' => $data['reason']],
            'created_at' => now(),
        ]);

        return back()->with('status', $hidden ? 'Reporte ocultado.' : 'Reporte restaurado a las vistas públicas.');
    }

    public function citizenDelete(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('delete', $report);

        DB::transaction(function () use ($request, $report) {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $this->authorize('delete', $locked);
            $locked->deleted_by = $request->user()->id;
            $locked->deletion_reason = 'Eliminado por el ciudadano titular.';
            $locked->save();
            $locked->delete();
            $this->logReportAction($request, $locked, 'report.citizen_deleted');
        });

        return redirect()->route('dashboard')->with('status', 'El reporte dejó de aparecer en Mis reportes.');
    }

    public function requestCancellation(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('requestCancellation', $report);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->logReportAction($request, $report, 'report.cancellation_requested', ['reason' => $data['reason']]);

        return back()->with('status', 'Tu solicitud de cancelación fue registrada para revisión.');
    }

    public function adminDelete(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('moderate', $report);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $report, $data) {
            $report->deleted_by = $request->user()->id;
            $report->deletion_reason = $data['reason'];
            $report->save();
            $report->delete();
            $this->logReportAction($request, $report, 'report.admin_deleted', ['reason' => $data['reason']]);
        });

        return back()->with('status', 'Publicación enviada a la papelera administrativa.');
    }

    public function restore(Request $request, int $report): RedirectResponse
    {
        $record = Report::withTrashed()->findOrFail($report);
        $this->authorize('moderate', $record);
        abort_unless($record->trashed(), 404);

        DB::transaction(function () use ($request, $record) {
            $record->restore();
            $record->forceFill(['deleted_by' => null, 'deletion_reason' => null])->save();
            $this->logReportAction($request, $record, 'report.restored');
        });

        return back()->with('status', 'Reporte restaurado.');
    }

    private function logReportAction(Request $request, Report $report, string $action, array $details = []): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'Report',
            'subject_id' => $report->id,
            'details' => $details,
            'created_at' => now(),
        ]);
    }

    private function authorizeReport(Request $request, Report $report): void
    {
        $user = $request->user();
        $allowed = $user->hasRole('admin')
            || ($user->hasRole('citizen') && $report->citizen_id === $user->id)
            || ($user->hasRole('environmental_staff') && $report->assigned_to === $user->id);

        abort_unless($allowed, 404);
        abort_if($report->is_hidden && ! $user->hasRole('admin'), 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $query = Report::with(['category', 'citizen', 'assignee', 'photos']);

        if ($user->hasRole('citizen')) {
            $query->where('citizen_id', $user->id)->where('is_hidden', false);
        } elseif ($user->hasRole('environmental_staff')) {
            $query->where('assigned_to', $user->id)->where('is_hidden', false);
        }

        $reports = $query->latest()->get();

        $isCitizen = $user->hasRole('citizen');
        $isStaff = $user->hasRole('environmental_staff');
        $pending = $reports->whereIn('status', ['received', 'assigned'])->count();
        $advice = $isStaff ? [
            'Registra cada intervención con fecha y una nota clara, objetiva y breve.',
            'Toma fotografías solo cuando sean necesarias y evita incluir rostros o datos identificables.',
            'Antes de inspeccionar, evalúa el entorno y sigue las medidas de seguridad de tu equipo.',
            'Protege los datos ciudadanos: comparte únicamente la información necesaria para atender el caso.',
            'Documenta los hallazgos con responsabilidad; no supongas causas que no hayas verificado.',
        ] : [
            'Separa los residuos aprovechables y mantenlos limpios y secos antes de reciclarlos.',
            'Cierra el caño mientras te cepillas; pequeños hábitos ayudan a cuidar el agua.',
            'Evita quemar residuos: el humo afecta la calidad del aire y la salud comunitaria.',
            'Cuida las áreas verdes: no arrojes basura y respeta las plantas y fauna local.',
            'Reduce los plásticos de un solo uso llevando una bolsa o recipiente reutilizable.',
            'La biodiversidad se protege respetando los hábitats y evitando extraer especies silvestres.',
        ];

        $recentActivity = collect();
        if ($isStaff) {
            $assignedReportIds = $reports->modelKeys();
            $recentActivity = ActivityLog::query()
                ->where('user_id', $user->id)
                ->where('subject_type', 'Report')
                ->whereIn('subject_id', $assignedReportIds)
                ->latest('created_at')
                ->limit(5)
                ->get();
        }

        return view('dashboard', [
            'reports' => $reports,
            'stats' => [
                'total' => $reports->count(),
                'pending' => $pending,
                'received' => $reports->where('status', 'received')->count(),
                'assigned' => $reports->where('status', 'assigned')->count(),
                'in_progress' => $reports->where('status', 'in_progress')->count(),
                'resolved' => $reports->where('status', 'resolved')->count(),
            ],
            'categories' => $isCitizen ? Category::query()->orderBy('name')->get() : collect(),
            'adviceOfDay' => $advice[CarbonImmutable::today()->dayOfYear % count($advice)],
            'recentActivity' => $recentActivity,
            'staff' => $user->hasRole('admin') ? User::where('role', 'environmental_staff')->orderBy('name')->get() : collect(),
        ]);
    }
}

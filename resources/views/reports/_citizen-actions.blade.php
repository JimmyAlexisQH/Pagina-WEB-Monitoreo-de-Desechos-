<div class="flex flex-wrap gap-2 px-1 pb-2">
    @if($report->status === 'received' && $report->assigned_to === null)
        <form method="POST" action="{{ route('reports.destroy', $report) }}" data-report-title="{{ $report->title }}" onsubmit="return confirm('¿Eliminar el reporte «' + this.dataset.reportTitle + '»? Dejará de aparecer en Mis reportes, pero el historial y las fotografías se conservarán.');">
            @csrf @method('DELETE')
            <button class="action-button--destructive min-h-9 rounded-xl border border-stone-300 px-3 text-sm font-medium">Eliminar reporte</button>
        </form>
    @elseif(in_array($report->status, ['assigned', 'in_progress'], true))
        <form method="POST" action="{{ route('reports.cancellation-request', $report) }}" data-report-title="{{ $report->title }}" onsubmit="const reason = prompt('Indica el motivo de la solicitud de cancelación:'); if (!reason) return false; this.reason.value = reason; return confirm('¿Enviar solicitud de cancelación para «' + this.dataset.reportTitle + '»?');">
            @csrf
            <input type="hidden" name="reason">
            <button class="min-h-9 rounded-xl border border-stone-300 px-3 text-sm font-medium">Solicitar cancelación</button>
        </form>
    @endif
</div>

@props(['label', 'value', 'icon'])
<article class="dashboard-panel dashboard-stat">
    <div class="flex items-center justify-between gap-3"><p class="text-sm font-semibold text-stone-600">{{ $label }}</p><span class="dashboard-icon" aria-hidden="true">{{ $icon }}</span></div>
    <p class="mt-3 text-3xl font-bold tracking-tight text-stone-900">{{ $value }}</p>
    <p class="mt-1 text-xs text-stone-500">{{ $value === 1 ? 'reporte' : 'reportes' }}</p>
</article>

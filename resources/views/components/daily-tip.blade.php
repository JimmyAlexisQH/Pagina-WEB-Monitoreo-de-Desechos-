@props(['tip', 'audience' => 'Comunidad'])
<article class="dashboard-panel flex h-full flex-col">
    <div class="flex items-center gap-3"><span class="dashboard-icon" aria-hidden="true">✳</span><div><p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-800">Consejo ambiental</p><h2 class="font-bold">Una idea para hoy</h2></div></div>
    <p class="mt-4 flex-1 text-sm leading-relaxed text-stone-700">{{ $tip }}</p>
    <p class="mt-4 border-t border-stone-200 pt-3 text-xs text-stone-500">{{ $audience }} · Consejo del día</p>
</article>

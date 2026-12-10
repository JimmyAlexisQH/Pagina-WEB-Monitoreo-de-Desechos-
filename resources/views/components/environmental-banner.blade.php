@props(['audience', 'ctaUrl' => null])
<section class="environment-banner" data-environment-banner aria-label="Mensajes ambientales">
    <div class="environment-banner__copy">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">TuAlerta · {{ $audience }}</p>
        <h2 class="environment-banner__message mt-3 max-w-xl text-2xl font-bold leading-tight tracking-tight sm:text-3xl" data-banner-message aria-live="polite">Tu comunidad, un lugar mejor. Cada reporte cuenta.</h2>
        <div class="mt-5 flex flex-wrap items-center gap-3">
            @if($ctaUrl)<a class="inline-flex min-h-11 items-center rounded-xl bg-emerald-800 px-5 font-bold text-white hover:bg-emerald-900" href="{{ $ctaUrl }}">Crear reporte <span class="ml-2" aria-hidden="true">→</span></a>@endif
            <button type="button" class="environment-banner__next" data-banner-next aria-label="Mostrar el siguiente mensaje ambiental">Siguiente mensaje <span aria-hidden="true">↻</span></button>
        </div>
        <p class="mt-3 text-xs text-stone-500">Mensajes educativos ilustrativos · TuAlerta</p>
    </div>
    <div class="environment-banner__art" aria-hidden="true">
        <svg viewBox="0 0 280 190" class="h-36 w-full max-w-xs sm:h-44" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="208" cy="51" r="25" fill="#1DB954" fill-opacity=".18"/>
            <path d="M17 151c31-44 66-54 105-29 35-32 80-33 141 4v46H17v-21Z" fill="#1DB954" fill-opacity=".2"/>
            <path d="M20 163c35-35 69-42 104-20 34-23 75-23 132 5" stroke="#1DB954" stroke-width="4" stroke-linecap="round"/>
            <path d="M128 144c-5-28 7-53 36-74 0 29-10 53-36 74Z" fill="#1DB954"/>
            <path d="M131 140c-20-17-24-37-10-61 17 17 21 37 10 61Z" fill="#1DB954" fill-opacity=".72"/>
            <path d="M130 151c7-23 18-39 34-49" stroke="#181818" stroke-width="3" stroke-linecap="round"/>
            <path d="M42 126c9-14 20-20 34-17-5 15-16 22-34 17Z" fill="#1DB954" fill-opacity=".62"/>
            <path d="M231 113c7-10 16-14 27-12-4 11-13 16-27 12Z" fill="#1DB954" fill-opacity=".62"/>
            <path d="M39 165h203" stroke="#B3B3B3" stroke-opacity=".4" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </div>
</section>

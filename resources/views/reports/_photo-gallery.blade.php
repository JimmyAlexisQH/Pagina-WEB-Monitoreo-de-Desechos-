@if($photos->isNotEmpty())
    <div class="report-gallery" data-photo-gallery aria-label="Fotografías del reporte">
        <button type="button" class="report-gallery__cover" data-gallery-open="0" aria-label="Ampliar fotografía 1 de {{ $photos->count() }}">
            <img src="{{ route('reports.photos.show', [$report, $photos->first()]) }}" alt="Fotografía adjunta al reporte" class="report-gallery__thumbnail" loading="lazy">
            @if($photos->count() > 1)<span class="report-gallery__count">+{{ $photos->count() - 1 }} <span class="sr-only">fotografías adicionales</span></span>@endif
        </button>
        <span class="sr-only">{{ $photos->count() }} {{ $photos->count() === 1 ? 'fotografía' : 'fotografías' }} adjuntas</span>
        @foreach($photos as $photo)
            <button type="button" class="sr-only" data-gallery-open="{{ $loop->index }}" aria-label="Ampliar fotografía {{ $loop->iteration }} de {{ $photos->count() }}"></button>
            <span class="hidden" data-gallery-source="{{ $loop->index }}" data-gallery-src="{{ route('reports.photos.show', [$report, $photo]) }}"></span>
        @endforeach
    </div>
@else
    <div class="report-gallery__empty" aria-label="Sin fotografía adjunta"><span aria-hidden="true">▧</span><span>Sin fotografía adjunta</span></div>
@endif

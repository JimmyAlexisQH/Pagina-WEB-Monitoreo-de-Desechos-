@extends('layouts.app')
@section('title', 'Nuevo reporte')
@section('content')
<section class="mx-auto max-w-3xl overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
    <div class="border-b border-stone-200 bg-stone-50 px-6 py-6 sm:px-9"><a class="text-sm font-semibold text-emerald-800 hover:underline" href="{{ route('dashboard') }}">← Volver al panel</a><p class="mt-6 text-sm font-bold uppercase tracking-[.14em] text-emerald-700">Nuevo reporte</p><h1 class="mt-1 text-3xl font-bold tracking-tight">Cuéntanos qué ocurre</h1><p class="mt-2 max-w-2xl text-sm text-stone-600">Completa la información para registrar una incidencia ambiental.</p></div>
    <form class="space-y-6 p-6 sm:p-9" method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data">@csrf
        <p class="text-xs text-stone-600"><span class="font-bold text-emerald-800" aria-hidden="true">*</span> Campos obligatorios</p>
        <label class="block text-sm font-semibold text-stone-700">Categoría <span class="text-emerald-800" aria-hidden="true">*</span><select required name="category_id" class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3"><option value="">Selecciona una categoría</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select><span class="mt-1 block text-xs font-normal text-stone-500">Categorías ilustrativas para la demostración.</span></label>
        <label class="block text-sm font-semibold text-stone-700">Título <span class="text-emerald-800" aria-hidden="true">*</span><input required maxlength="120" name="title" value="{{ old('title') }}" class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3"></label>
        <label class="block text-sm font-semibold text-stone-700">Descripción <span class="text-emerald-800" aria-hidden="true">*</span><textarea required maxlength="3000" rows="5" name="description" class="mt-2 w-full rounded-xl border-stone-300 px-3 py-3">{{ old('description') }}</textarea><span class="mt-1 block text-xs font-normal text-stone-500">Describe la situación sin incluir datos personales.</span></label>
        <label class="block text-sm font-semibold text-stone-700">Dirección o referencia del lugar <span class="text-emerald-800" aria-hidden="true">*</span><input id="location-label" required maxlength="160" name="location_label" value="{{ old('location_label') }}" placeholder="Ej.: sector o zona aproximada" aria-describedby="location-label-hint reverse-geocode-status" class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3"><span id="location-label-hint" class="mt-1 block text-xs font-normal text-stone-500">Puedes editar la sugerencia o escribir una referencia. No ingreses domicilios ni datos personales reales.</span></label>
        <div class="mt-2" aria-live="polite">
            <p id="reverse-geocode-status" data-reverse-geocode-status role="status" class="text-xs text-stone-600">Al seleccionar el punto se buscará una referencia cercana; también puedes escribirla manualmente.</p>
            <p data-reverse-geocode-components class="mt-1 text-xs text-stone-600" aria-live="polite" hidden></p>
            <p data-reverse-geocode-suggestion class="mt-1 text-xs font-medium text-stone-700" hidden></p>
            <button type="button" class="map-control mt-2" data-reverse-geocode-apply hidden>Usar esta nueva sugerencia</button>
        </div>
        @include('maps._picker')
        <fieldset data-location-fields class="rounded-2xl border border-stone-200 bg-stone-50 p-4 sm:p-5"><legend class="px-2 text-sm font-bold">Coordenadas del reporte <span class="font-normal text-stone-500">(opcionales)</span></legend><p class="mb-4 text-sm text-stone-600">El personal asignado y administración podrán consultar la ubicación exacta. Si no tienes permiso de geolocalización, selecciona el punto manualmente o ingresa coordenadas.</p><div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold text-stone-700">Latitud<input type="number" step="any" min="-90" max="90" name="latitude" value="{{ old('latitude') }}" data-picker-latitude class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3"></label><label class="text-sm font-semibold text-stone-700">Longitud<input type="number" step="any" min="-180" max="180" name="longitude" value="{{ old('longitude') }}" data-picker-longitude class="mt-2 min-h-12 w-full rounded-xl border-stone-300 px-3"></label></div></fieldset>
        <section class="photo-composer" data-photo-composer data-max-photos="{{ config('reports.max_photos', 3) }}" data-max-bytes="{{ config('reports.max_photo_kilobytes', 5120) * 1024 }}" aria-labelledby="photos-heading">
            <div><p id="photos-heading" class="text-sm font-bold">Fotografías <span class="font-normal text-stone-500">(opcional)</span></p><p id="photo-hint" class="mt-1 text-xs text-stone-500">Hasta {{ config('reports.max_photos', 3) }} imágenes JPEG, PNG o WebP de {{ number_format(config('reports.max_photo_kilobytes', 5120) / 1024, 0) }} MB máx. por imagen. Quedan privadas.</p></div>
            <div class="mt-3 flex flex-wrap gap-2"><button type="button" class="photo-action" data-camera-open>Tomar fotografía</button><button type="button" class="photo-action photo-action--secondary" data-gallery-open>Seleccionar de galería</button></div>
            <input class="sr-only" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="photo-hint" data-photo-input>
            <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" multiple data-gallery-picker tabindex="-1" aria-hidden="true">
            <p class="photo-feedback mt-2 text-sm" data-photo-feedback role="status" aria-live="polite"></p>
            <ul class="photo-preview-grid mt-3" data-photo-previews aria-label="Fotografías seleccionadas"></ul>
            <section class="camera-panel mt-4" data-camera-panel hidden aria-label="Captura de fotografía">
                <p class="font-semibold" data-camera-title>Vista de cámara</p>
                <video class="camera-video mt-2" data-camera-video autoplay muted playsinline aria-label="Vista previa en vivo de la cámara"></video>
                <img class="camera-captured mt-2" data-camera-captured alt="Vista previa de la fotografía capturada" hidden>
                <div class="mt-3 flex flex-wrap gap-2"><button type="button" class="photo-action" data-camera-capture>Capturar</button><button type="button" class="photo-action" data-camera-retake hidden>Repetir</button><button type="button" class="photo-action" data-camera-accept hidden>Aceptar fotografía</button><button type="button" class="photo-action photo-action--secondary" data-camera-close>Cerrar cámara</button></div>
            </section>
        </section>
        <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('dashboard') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-stone-200 px-5 font-semibold text-stone-700 hover:bg-stone-50">Cancelar</a><button class="min-h-12 rounded-xl bg-emerald-800 px-6 py-3 font-bold text-white shadow-sm hover:bg-emerald-900">Guardar reporte</button></div>
    </form>
</section>
@endsection

<section class="eco-carousel" data-environmental-carousel aria-roledescription="carrusel" aria-label="Historias para cuidar el ambiente">
    <div class="eco-carousel__intro">
        <div><p class="eco-carousel__eyebrow">TuAlerta · CUIDADO AMBIENTAL</p><h2 class="eco-carousel__heading">Pequeñas acciones, grandes cambios</h2><p class="eco-carousel__description">Inspírate para proteger los bosques, el agua y la biodiversidad de nuestra comunidad.</p></div>
        <div class="eco-carousel__controls" aria-label="Controles del carrusel">
            <button class="eco-carousel__button" type="button" data-carousel-previous aria-label="Imagen anterior">‹</button>
            <button class="eco-carousel__button" type="button" data-carousel-next aria-label="Imagen siguiente">›</button>
        </div>
    </div>

    <div class="eco-carousel__stage" data-carousel-stage>
        <figure class="eco-carousel__slide is-active" data-carousel-slide aria-hidden="false">
            <img src="{{ asset('images/environmental-carousel/bosque.jpg') }}" alt="Bosque verde y diverso en una zona natural protegida" width="1400" height="931" fetchpriority="high" decoding="async">
            <figcaption><span class="eco-carousel__tag">Bosques</span><h3>Conservar los bosques es cuidar la vida</h3><p>Proteger cada árbol ayuda a mantener ecosistemas saludables.</p><a href="https://commons.wikimedia.org/wiki/File:Black_Forest_landscape_national_Parc.jpg" target="_blank" rel="noopener noreferrer">Foto: Smilla Heckel · CC BY-SA 4.0 ↗</a></figcaption>
        </figure>
        <figure class="eco-carousel__slide" data-carousel-slide aria-hidden="true">
            <img src="{{ asset('images/environmental-carousel/rio-limpio.jpg') }}" alt="Personas recorren en canoas un río rodeado de vegetación durante una jornada de conservación" width="1400" height="1050" loading="lazy" decoding="async">
            <figcaption><span class="eco-carousel__tag">Agua</span><h3>Ríos limpios, comunidades más saludables</h3><p>Evitar residuos en el agua protege a las personas y a la vida silvestre.</p><a href="https://commons.wikimedia.org/wiki/File:River_cleanup_(53625668820).jpg" target="_blank" rel="noopener noreferrer">Foto: Kimberly Emerson / USFWS · Dominio público ↗</a></figcaption>
        </figure>
        <figure class="eco-carousel__slide" data-carousel-slide aria-hidden="true">
            <img src="{{ asset('images/environmental-carousel/reciclaje.jpg') }}" alt="Contenedores diferenciados para separar y reciclar residuos" width="1400" height="788" loading="lazy" decoding="async">
            <figcaption><span class="eco-carousel__tag">Reciclaje</span><h3>Separar los residuos permite darles otra vida</h3><p>Clasificar materiales facilita su recuperación y reduce lo que llega al ambiente.</p><a href="https://commons.wikimedia.org/wiki/File:Sorted_waste_containers_in_Derendingen.jpg" target="_blank" rel="noopener noreferrer">Foto: Gestumblindi · CC BY-SA 4.0 ↗</a></figcaption>
        </figure>
        <figure class="eco-carousel__slide" data-carousel-slide aria-hidden="true">
            <img src="{{ asset('images/environmental-carousel/reforestacion.jpg') }}" alt="Persona planta un árbol joven en un terreno de reforestación" width="800" height="1200" loading="lazy" decoding="async">
            <figcaption><span class="eco-carousel__tag">Reforestación</span><h3>Sembrar hoy es cuidar los paisajes del futuro</h3><p>La restauración de áreas verdes comienza con acciones sostenidas en comunidad.</p><a href="https://commons.wikimedia.org/wiki/File:Tree_planter_planting_trees_in_British_Columbia,_Canada.jpg" target="_blank" rel="noopener noreferrer">Foto: Ben Hemmings / One Tree Planted · CC BY-SA 4.0 ↗</a></figcaption>
        </figure>
        <figure class="eco-carousel__slide" data-carousel-slide aria-hidden="true">
            <img src="{{ asset('images/environmental-carousel/biodiversidad.jpg') }}" alt="Mariposa silvestre fotografiada en un área natural de conservación" width="1400" height="1122" loading="lazy" decoding="async">
            <figcaption><span class="eco-carousel__tag">Biodiversidad</span><h3>Cada especie cumple un papel en la naturaleza</h3><p>Cuidar hábitats y áreas verdes ayuda a proteger la biodiversidad.</p><a href="https://commons.wikimedia.org/wiki/File:-conservationlands15_Social_Media_Takeover,_November,_Top_15_Places_to_View_Wildlife_on_National_Conservation_Lands_(22963120816).jpg" target="_blank" rel="noopener noreferrer">Foto: Hans Stroo / BLM · Dominio público ↗</a></figcaption>
        </figure>
    </div>

    <div class="eco-carousel__footer">
        <div class="eco-carousel__indicators" role="group" aria-label="Elegir imagen del carrusel">
            <button class="eco-carousel__indicator is-active" type="button" data-carousel-indicator="0" aria-label="Mostrar imagen 1: Bosques" aria-current="true"></button>
            <button class="eco-carousel__indicator" type="button" data-carousel-indicator="1" aria-label="Mostrar imagen 2: Agua" aria-current="false"></button>
            <button class="eco-carousel__indicator" type="button" data-carousel-indicator="2" aria-label="Mostrar imagen 3: Reciclaje" aria-current="false"></button>
            <button class="eco-carousel__indicator" type="button" data-carousel-indicator="3" aria-label="Mostrar imagen 4: Reforestación" aria-current="false"></button>
            <button class="eco-carousel__indicator" type="button" data-carousel-indicator="4" aria-label="Mostrar imagen 5: Biodiversidad" aria-current="false"></button>
        </div>
        <button class="eco-carousel__autoplay" type="button" data-carousel-toggle aria-pressed="false">Pausar reproducción automática</button>
    </div>
    <p class="sr-only" data-carousel-status aria-live="polite" aria-atomic="true"></p>
</section>

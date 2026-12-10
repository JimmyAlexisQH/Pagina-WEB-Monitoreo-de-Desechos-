@extends('layouts.app')
@section('title', 'Inicio institucional')
@section('content')
<div class="institutional-landing" data-landing-page>
    <section id="inicio" class="landing-hero" aria-labelledby="landing-title">
        <img class="landing-hero__image" src="{{ asset('images/auth-login-landscape.jpg') }}" alt="Paisaje del río Urubamba entre montañas en el Valle Sagrado" fetchpriority="high" width="1920" height="1111">
        <div class="landing-hero__shade" aria-hidden="true"></div>
        <div class="landing-hero__content">
            <p class="landing-eyebrow"><span aria-hidden="true">●</span> Participación ciudadana · Urubamba</p>
            <h1 id="landing-title">Cuidemos nuestro entorno, <span>juntos.</span></h1>
            <p class="landing-hero__lead">TuAlerta facilita comunicar incidencias ambientales y consultar cómo avanza su atención, desde un espacio de participación ciudadana.</p>
            <div class="landing-hero__actions">
                @auth
                    @if(auth()->user()->hasRole('citizen'))
                        <a class="landing-button landing-button--primary" href="{{ route('reports.create') }}">Reportar un problema ambiental <span aria-hidden="true">→</span></a>
                    @else
                        <a class="landing-button landing-button--primary" href="{{ route('dashboard') }}">Ir a mi panel <span aria-hidden="true">→</span></a>
                    @endif
                @else
                    <a class="landing-button landing-button--primary" href="{{ route('login') }}">Iniciar sesión para reportar <span aria-hidden="true">→</span></a>
                @endauth
                <a class="landing-button landing-button--secondary" href="#como-funciona">Conoce cómo funciona</a>
            </div>
            <p class="landing-hero__caption">Una iniciativa académica y prototipo web de participación ambiental.<br>Fotografía de Pierre André Leclercq · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a> · imagen redimensionada desde <a href="https://commons.wikimedia.org/wiki/File:Urubamba_River_P%C3%A9rou_2011.jpg" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>.</p>
        </div>
        <a class="landing-hero__scroll" href="#nosotros" aria-label="Desplazarse a la sección Nosotros"><span aria-hidden="true">⌄</span></a>
    </section>

    <section id="nosotros" class="landing-section landing-about" aria-labelledby="about-title">
        <div class="landing-section__intro">
            <p class="landing-eyebrow landing-eyebrow--green">Sobre la plataforma</p>
            <h2 id="about-title">Una forma clara de hacer visible lo que importa.</h2>
        </div>
        <div class="landing-about__body landing-glass-panel">
            <span class="landing-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20 4c-8 0-14 3.2-14 9a6 6 0 0 0 6 6c5.8 0 8-7 8-15Z"/><path stroke-linecap="round" d="M4 21c2-5 6-8 12-11"/></svg></span>
            <div><h3>¿Qué es TuAlerta?</h3><p>Es una plataforma web para que la ciudadanía registre reportes ambientales con información y evidencia, y consulte su seguimiento. El personal autorizado puede gestionar reportes asignados y actualizar su atención. La información pública se presenta con medidas de privacidad propias del prototipo.</p><p class="landing-note">El alcance y las políticas institucionales continúan sujetos a validación; esta página no representa una entidad pública ni atribuye compromisos oficiales.</p></div>
        </div>
    </section>

    <section id="mision-vision" class="landing-section landing-section--muted" aria-labelledby="mission-title">
        <div class="landing-section__intro landing-section__intro--center">
            <p class="landing-eyebrow landing-eyebrow--green">Propósito y horizonte</p>
            <h2 id="mission-title">Misión y visión</h2>
            <p>Textos propuestos para revisión institucional; aún no son declaraciones oficiales aprobadas.</p>
        </div>
        <div class="landing-mission-grid">
            <article class="landing-glass-panel landing-mission-card"><span class="landing-icon" aria-hidden="true">◎</span><p class="landing-card-label">Propuesta</p><h3>Misión</h3><p>Promover la participación ciudadana para identificar problemas ambientales y facilitar una gestión organizada y consultable de los reportes.</p></article>
            <article class="landing-glass-panel landing-mission-card landing-mission-card--vision"><span class="landing-icon" aria-hidden="true">↗</span><p class="landing-card-label">Propuesta</p><h3>Visión</h3><p>Contribuir a una comunidad más consciente, sostenible y comprometida con la protección de su entorno, fortaleciendo la colaboración y el seguimiento responsable.</p></article>
        </div>
    </section>

    <section id="como-funciona" class="landing-section" aria-labelledby="steps-title">
        <div class="landing-section__intro">
            <p class="landing-eyebrow landing-eyebrow--green">Del reporte al seguimiento</p>
            <h2 id="steps-title">¿Cómo funciona TuAlerta?</h2>
            <p>El flujo general del prototipo conecta a la ciudadanía con el personal que atiende reportes.</p>
        </div>
        <ol class="landing-steps">
            <li class="landing-glass-panel"><span class="landing-step-number">01</span><span class="landing-icon" aria-hidden="true">＋</span><h3>Reportar</h3><p>La persona registra una incidencia y puede añadir fotografías y una ubicación.</p></li>
            <li class="landing-glass-panel"><span class="landing-step-number">02</span><span class="landing-icon" aria-hidden="true">⇢</span><h3>Asignar</h3><p>La administración revisa la información y asigna el reporte al personal correspondiente.</p></li>
            <li class="landing-glass-panel"><span class="landing-step-number">03</span><span class="landing-icon" aria-hidden="true">⌖</span><h3>Atender</h3><p>El personal ambiental trabaja sobre reportes asignados y registra actualizaciones.</p></li>
            <li class="landing-glass-panel"><span class="landing-step-number">04</span><span class="landing-icon" aria-hidden="true">✓</span><h3>Consultar</h3><p>La ciudadanía revisa el seguimiento y las actualizaciones disponibles de sus reportes.</p></li>
        </ol>
        <p class="landing-note landing-note--center">Este es el flujo general descrito para el prototipo. Las transiciones y reglas operativas detalladas siguen pendientes de definición.</p>
    </section>

    <section id="categorias" class="landing-section landing-section--muted" aria-labelledby="categories-title">
        <div class="landing-section__intro">
            <p class="landing-eyebrow landing-eyebrow--green">Temas ambientales</p>
            <h2 id="categories-title">Reportes según el catálogo disponible</h2>
            <p>Las opciones pueden variar según la configuración de cada instalación.</p>
        </div>
        @if($categories->isNotEmpty())
            <div class="landing-categories-grid">
                @foreach($categories as $category)
                    <article class="landing-glass-panel landing-category-card"><span class="landing-category-card__icon" aria-hidden="true">{{ ['Agua' => '≈', 'Aire' => '◌', 'Residuos sólidos' => '▤', 'Flora y fauna' => '❋'][$category->name] ?? '⌁' }}</span><h3>{{ $category->name }}</h3></article>
                @endforeach
            </div>
        @else
            <p class="landing-glass-panel landing-empty">El catálogo de categorías todavía no tiene opciones configuradas.</p>
        @endif
        <p class="landing-note">Ejemplos como residuos acumulados, contaminación de ríos, botaderos informales, quema o deterioro de áreas verdes son ilustrativos y no garantizan una opción equivalente en el formulario.</p>
    </section>

    <section id="educacion" class="landing-section" aria-labelledby="education-title">
        <div class="landing-section__intro">
            <p class="landing-eyebrow landing-eyebrow--green">Aprendizaje y acción</p>
            <h2 id="education-title">Aprendamos a cuidar nuestro planeta</h2>
            <p>Recursos educativos públicos. YouTube solo se conecta cuando eliges reproducir un video.</p>
        </div>
        <div class="landing-videos-grid">
            <article class="landing-glass-panel landing-video-card">
                <div class="landing-video-card__frame" data-video-player data-video-id="bR2X6sqsAiY" data-video-title="Contaminación del mundo animado">
                    <div class="landing-video-card__placeholder"><img class="landing-video-card__thumbnail" src="https://i.ytimg.com/vi/bR2X6sqsAiY/hqdefault.jpg" alt="" loading="lazy"><span aria-hidden="true">▶</span><button type="button" class="landing-video-play" data-video-play>Reproducir video</button></div>
                </div>
                <a class="landing-video-open" href="https://www.youtube.com/watch?v=bR2X6sqsAiY" target="_blank" rel="noopener noreferrer">Abrir en YouTube <span aria-hidden="true">↗</span></a>
                <p class="landing-card-label">Contaminación ambiental</p><h3>Contaminación del mundo animado</h3><p>Recurso audiovisual educativo.</p>
            </article>
            <article class="landing-glass-panel landing-video-card">
                <div class="landing-video-card__frame" data-video-player data-video-id="RQKkLoHFWtk" data-video-title="Responsabilidad ambiental | Yokoi Kenji">
                    <div class="landing-video-card__placeholder"><img class="landing-video-card__thumbnail" src="https://i.ytimg.com/vi/RQKkLoHFWtk/hqdefault.jpg" alt="" loading="lazy"><span aria-hidden="true">▶</span><button type="button" class="landing-video-play" data-video-play>Reproducir video</button></div>
                </div>
                <a class="landing-video-open" href="https://www.youtube.com/watch?v=RQKkLoHFWtk" target="_blank" rel="noopener noreferrer">Abrir en YouTube <span aria-hidden="true">↗</span></a>
                <p class="landing-card-label">Responsabilidad ambiental</p><h3>Responsabilidad ambiental | Yokoi Kenji</h3><p>Recurso audiovisual educativo.</p>
            </article>
            <article class="landing-glass-panel landing-video-card">
                <div class="landing-video-card__frame" data-video-player data-video-id="6auQt24b1zo" data-video-title="¿Cómo podemos AYUDAR al MEDIO AMBIENTE? 7 Consejos para Cuidar el Planeta.">
                    <div class="landing-video-card__placeholder"><img class="landing-video-card__thumbnail" src="https://i.ytimg.com/vi/6auQt24b1zo/hqdefault.jpg" alt="" loading="lazy"><span aria-hidden="true">▶</span><button type="button" class="landing-video-play" data-video-play>Reproducir video</button></div>
                </div>
                <a class="landing-video-open" href="https://www.youtube.com/watch?v=6auQt24b1zo" target="_blank" rel="noopener noreferrer">Abrir en YouTube <span aria-hidden="true">↗</span></a>
                <p class="landing-card-label">Consejos ambientales</p><h3>¿Cómo podemos AYUDAR al MEDIO AMBIENTE? 7 Consejos para Cuidar el Planeta.</h3><p>Recurso audiovisual educativo.</p>
            </article>
        </div>
        <p class="landing-note">Las miniaturas se cargan desde YouTube. Al reproducir se solicitará contenido desde youtube-nocookie.com; si un reproductor no está disponible, puedes abrir el video directamente en YouTube.</p>
    </section>

    <section class="landing-cta-band" aria-labelledby="cta-title">
        <div><p class="landing-eyebrow">Tu comunidad, un lugar mejor</p><h2 id="cta-title">Cada reporte puede ayudar a iniciar una atención.</h2></div>
        @auth
            @if(auth()->user()->hasRole('citizen'))<a class="landing-button landing-button--light" href="{{ route('reports.create') }}">Registrar un reporte <span aria-hidden="true">→</span></a>@else<a class="landing-button landing-button--light" href="{{ route('dashboard') }}">Ir a mi panel <span aria-hidden="true">→</span></a>@endif
        @else
            <a class="landing-button landing-button--light" href="{{ route('login') }}">Iniciar sesión para reportar <span aria-hidden="true">→</span></a>
        @endauth
    </section>

    <aside class="landing-tip landing-glass-panel" data-eco-tip aria-label="Consejo ambiental">
        <button type="button" class="landing-tip__close" data-eco-tip-close aria-label="Cerrar consejo ambiental">×</button>
        <p class="landing-card-label">Un consejo para hoy</p><p>Separar los residuos en casa facilita su manejo y aprovechamiento.</p>
    </aside>
</div>
@endsection

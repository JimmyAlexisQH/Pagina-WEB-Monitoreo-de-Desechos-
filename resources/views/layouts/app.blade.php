<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <title>@yield('title', 'TuAlerta') · TuAlerta</title>
    <script>
        (() => {
            let savedTheme = null;
            try { savedTheme = localStorage.getItem('ecoalerta-theme'); } catch {}
            const theme = savedTheme === 'light' || savedTheme === 'dark'
                ? savedTheme
                : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.dataset.theme = theme;
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-900 antialiased">
    @php($isHome = request()->routeIs('home'))
    <header class="site-header sticky top-0 z-30 border-b border-stone-200 bg-white backdrop-blur">
        <div class="site-header__inner mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="site-header__brand flex shrink-0 items-center gap-2 font-bold tracking-tight text-stone-900" aria-label="TuAlerta, volver al inicio">
                <span class="site-header__mark flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-800 text-white" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 4c-8 0-14 3.2-14 9a6 6 0 0 0 6 6c5.8 0 8-7 8-15Z"/><path stroke-linecap="round" d="M4 21c2-5 6-8 12-11"/></svg>
                </span>
                <span>TuAlerta<span class="site-header__tagline">Participación y cuidado ambiental</span></span>
            </a>
            <details class="site-header__navigation{{ $isHome ? ' site-header__navigation--institutional' : '' }}">
                <summary class="site-header__menu-toggle" aria-label="Abrir menú de navegación">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Menú</span>
                </summary>
                <nav class="site-header__navigation-panel" aria-label="Navegación principal">
                    @if($isHome)
                        <a href="#inicio">Inicio</a><a href="#nosotros">Nosotros</a><a href="#mision-vision">Misión y Visión</a><a href="#como-funciona">¿Cómo funciona?</a><a href="#educacion">Educación Ambiental</a><a href="#contacto">Contacto</a>
                        @guest<a class="site-header__mobile-only" href="{{ route('public.reports') }}">Reportes públicos</a><a class="site-header__mobile-only" href="{{ route('public.map') }}">Mapa ambiental</a><a class="site-header__mobile-only" href="{{ route('login') }}">Iniciar sesión</a><a class="site-header__mobile-only" href="{{ route('register') }}">Crear cuenta</a><a class="site-header__mobile-only site-header__mobile-action" href="{{ route('login') }}">Reportar un problema</a>
                        @else @if(auth()->user()->hasRole('citizen'))<a class="site-header__mobile-only site-header__mobile-action" href="{{ route('reports.create') }}">Reportar un problema</a>@else<a class="site-header__mobile-only site-header__mobile-action" href="{{ route('dashboard') }}">Ir a mi panel</a>@endif @endguest
                    @else
                        @auth
                            @php($navItem = 'site-header__nav-link')
                            <a class="{{ $navItem }} {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7M5 9v11h14V9m-9 11v-6h4v6"/></svg>Panel de trabajo</a>
                            @if(auth()->user()->hasRole('citizen'))
                                <a class="{{ $navItem }} {{ request()->routeIs('reports.create') ? 'is-active' : '' }}" href="{{ route('reports.create') }}" @if(request()->routeIs('reports.create')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>Crear reporte</a>
                                <a class="{{ $navItem }} {{ request()->routeIs('public.map') ? 'is-active' : '' }}" href="{{ route('public.map') }}" @if(request()->routeIs('public.map')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>Mapa ambiental</a>
                            @elseif(auth()->user()->hasRole('admin'))
                                <a class="{{ $navItem }} {{ request()->routeIs('admin.reports.map') ? 'is-active' : '' }}" href="{{ route('admin.reports.map') }}" @if(request()->routeIs('admin.reports.map')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>Mapa general</a>
                                <a class="{{ $navItem }} {{ request()->routeIs('admin.users*') ? 'is-active' : '' }}" href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users*')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 20c.4-3.3 2.7-5 6.5-5s6.1 1.7 6.5 5M16 5.5a3.5 3.5 0 0 1 0 6.8m1 2.8c2.5.5 3.9 2.1 4.3 4.9"/></svg>Usuarios</a>
                                <a class="{{ $navItem }} {{ request()->routeIs('admin.activity') ? 'is-active' : '' }}" href="{{ route('admin.activity') }}" @if(request()->routeIs('admin.activity')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h13"/></svg>Actividad</a>
                            @elseif(auth()->user()->hasRole('environmental_staff'))
                                <a class="{{ $navItem }} {{ request()->routeIs('reports.map') ? 'is-active' : '' }}" href="{{ route('reports.map') }}" @if(request()->routeIs('reports.map')) aria-current="page" @endif><svg class="site-header__nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>Mis asignaciones</a>
                            @endif
                            <a class="site-header__nav-link site-header__public-link {{ request()->routeIs('public.reports') ? 'is-active' : '' }}" href="{{ route('public.reports') }}" @if(request()->routeIs('public.reports')) aria-current="page" @endif>Vista pública segura</a>
                        @else
                            <a class="site-header__nav-link" href="{{ route('public.reports') }}">Reportes públicos</a>
                            <a class="site-header__nav-link" href="{{ route('public.map') }}">Mapa ambiental</a>
                            @unless(request()->routeIs('login', 'register'))<a class="site-header__nav-link site-header__mobile-only" href="{{ route('login') }}">Iniciar sesión</a><a class="site-header__nav-link site-header__mobile-only" href="{{ route('register') }}">Crear cuenta</a>@endunless
                        @endauth
                    @endif
                </nav>
            </details>

            <div class="site-header__actions">
            @if($isHome)
                @guest
                    <a class="landing-header-login hidden min-h-10 items-center justify-center rounded-xl px-3 text-sm font-semibold xl:inline-flex" href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="site-header__register hidden min-h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-bold text-white xl:inline-flex" href="{{ route('register') }}">Registrarse</a>
                    <a class="landing-header-report hidden min-h-10 items-center justify-center rounded-xl px-4 text-sm font-bold xl:inline-flex" href="{{ route('login') }}">Reportar un problema</a>
                @else
                    @if(auth()->user()->hasRole('citizen'))
                        <a class="landing-header-report hidden min-h-10 items-center justify-center rounded-xl px-4 text-sm font-bold xl:inline-flex" href="{{ route('reports.create') }}">Reportar un problema</a>
                    @else
                        <a class="landing-header-report hidden min-h-10 items-center justify-center rounded-xl px-4 text-sm font-bold xl:inline-flex" href="{{ route('dashboard') }}">Ir a mi panel</a>
                    @endif
                @endguest
            @else
                @guest
                    @unless(request()->routeIs('login', 'register'))
                        <a class="landing-header-login hidden min-h-10 items-center justify-center rounded-xl px-3 text-sm font-semibold xl:inline-flex" href="{{ route('login') }}">Iniciar sesión</a>
                        <a class="site-header__register hidden min-h-10 items-center justify-center rounded-xl bg-emerald-800 px-4 text-sm font-bold text-white xl:inline-flex" href="{{ route('register') }}">Crear cuenta</a>
                    @endunless
                @endguest
            @endif
            @auth
                <details class="site-header__notifications">
                    <summary aria-label="Notificaciones" title="Notificaciones">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                    </summary>
                    <div class="site-header__notification-panel" role="status"><p class="font-semibold">Notificaciones</p><p class="mt-1 text-sm">Las notificaciones aún no están disponibles.</p></div>
                </details>
            @endauth
                <button type="button" data-theme-toggle aria-pressed="false" class="site-header__theme-toggle inline-flex min-h-10 items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 text-sm font-semibold text-stone-700 hover:bg-stone-50" title="Cambiar tema" aria-label="Cambiar tema">
                    <svg data-icon-sun viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <svg data-icon-moon viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" hidden><path stroke-linecap="round" stroke-linejoin="round" d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                    <span class="site-header__theme-label" data-theme-name>Claro</span>
                </button>
            @auth
                <details class="site-header__profile">
                    <summary aria-label="Menú de perfil de {{ auth()->user()->name }}" title="Menú de perfil">
                        <span class="site-header__profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="site-header__profile-name hidden sm:inline">{{ auth()->user()->name }}</span>
                        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    </summary>
                    <div class="site-header__profile-panel">
                        <p class="site-header__profile-label">{{ ['citizen' => 'Ciudadano', 'environmental_staff' => 'Personal ambiental', 'admin' => 'Administración'][auth()->user()->role] ?? 'Cuenta' }}</p>
                        <p class="site-header__profile-email">{{ auth()->user()->email }}</p>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Cerrar sesión</button></form>
                    </div>
                </details>
            @endauth
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-7 sm:px-6 sm:py-10">
        @if(session('status'))
            <section class="system-alert system-alert--status mb-5" role="status" aria-live="polite" data-system-alert data-auto-dismiss="8000">
                <span class="system-alert__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16 9"/></svg></span>
                <div class="system-alert__content"><p class="system-alert__title">Mensaje del sistema</p><p>{{ session('status') }}</p></div>
                <button type="button" class="system-alert__close" data-alert-dismiss aria-label="Cerrar mensaje">×</button>
            </section>
        @endif
        @if($errors->any())
            <section class="system-alert system-alert--error mb-5" role="alert" aria-live="assertive" data-system-alert>
                <span class="system-alert__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v6m0 4h.01"/></svg></span>
                <div class="system-alert__content"><p class="system-alert__title">Revisa estos datos</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                <button type="button" class="system-alert__close" data-alert-dismiss aria-label="Cerrar errores">×</button>
            </section>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        @if(request()->routeIs('home'))
        <div class="institutional-footer__inner">
            <div class="institutional-footer__brand">
                <a href="#inicio" class="site-footer__logo">TuAlerta</a>
                <p>Plataforma para comunicar incidencias ambientales y consultar su seguimiento.</p>
                <p class="site-footer__place">Urubamba, Cusco, Perú</p>
            </div>
            <nav class="institutional-footer__nav" aria-label="Enlaces institucionales">
                <h2>Explora</h2><a href="#inicio">Inicio</a><a href="#nosotros">Nosotros</a><a href="#mision-vision">Misión y Visión</a><a href="#educacion">Educación Ambiental</a><a href="#contacto">Contacto</a>
            </nav>
            <div class="institutional-footer__nav">
                <h2>Acceso</h2><a href="{{ route('login') }}">Iniciar sesión</a><a href="{{ route('register') }}">Registrarse</a><a href="{{ route('public.reports') }}">Reportes públicos seguros</a><a href="{{ route('public.map') }}">Mapa ambiental</a>
            </div>
            <div class="institutional-footer__nav" id="contacto">
                <h2>Información institucional</h2>
                <p>Canal de contacto pendiente de confirmación.</p>
                <p>Política de privacidad, tratamiento de datos y términos: pendientes de definición y aprobación institucional.</p>
                <p>Espacio reservado para futuras instituciones colaboradoras; no se anuncian alianzas actualmente.</p>
            </div>
        </div>
        <div class="site-footer__bottom"><span>© {{ now()->year }} TuAlerta · Derechos reservados</span><span>Información ambiental para una comunidad más sostenible</span></div>
        @else
        <div class="site-footer__inner">
            <div class="site-footer__brand"><a href="{{ auth()->check() ? route('dashboard') : route('public.reports') }}" class="site-footer__logo">TuAlerta</a><p>Plataforma de participación ciudadana para reportar y dar seguimiento a incidencias ambientales.</p><p class="site-footer__place">Provincia de Urubamba, Cusco, Perú</p></div>
            <nav class="site-footer__nav" aria-label="Enlaces del pie de página">
                <h2>Explora</h2>
                <a href="{{ route('public.reports') }}">Reportes públicos</a>
                <a href="{{ route('public.map') }}">Mapa ambiental</a>
                @auth
                    <a href="{{ route('dashboard') }}">Panel de trabajo</a>
                    @if(auth()->user()->hasRole('citizen'))<a href="{{ route('reports.create') }}">Crear reporte</a>@endif
                    @if(auth()->user()->hasRole('admin'))<a href="{{ route('admin.reports.map') }}">Mapa general de reportes</a>@elseif(auth()->user()->hasRole('environmental_staff'))<a href="{{ route('reports.map') }}">Mapa de mis asignaciones</a>@endif
                @else
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                    <a href="{{ route('register') }}">Crear cuenta</a>
                @endauth
            </nav>
        </div>
        <div class="site-footer__bottom"><span>© {{ now()->year }} TuAlerta · Derechos reservados</span><span>Información ambiental para una comunidad más sostenible</span></div>
        @endif
    </footer>
    <div class="photo-viewer" data-photo-viewer hidden role="dialog" aria-modal="true" aria-label="Visor de fotografías">
        <div class="photo-viewer__panel">
            <div class="photo-viewer__toolbar"><span data-viewer-counter></span><button type="button" data-viewer-close class="photo-viewer__control" aria-label="Cerrar visor">Cerrar ✕</button></div>
            <div class="photo-viewer__stage"><button type="button" data-viewer-prev class="photo-viewer__control" aria-label="Fotografía anterior">‹</button><img data-viewer-image alt="Fotografía ampliada"><button type="button" data-viewer-next class="photo-viewer__control" aria-label="Fotografía siguiente">›</button></div>
        </div>
    </div>
</body>
</html>

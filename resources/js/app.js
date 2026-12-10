import './bootstrap';

const mapContainer = document.querySelector('[data-eco-map]');
if (mapContainer) {
    if (mapContainer.dataset.maptilerKey) import('./maptiler');
    else import('./map');
}
if (document.querySelector('[data-photo-composer]')) import('./report-photos');
if (document.querySelector('[data-environmental-carousel]')) import('./environmental-carousel');
if (document.querySelector('[data-landing-page]')) import('./landing');

const themeToggle = document.querySelector('[data-theme-toggle]');

function applyTheme(theme, persist = false) {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.dataset.theme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', isDark ? '#121212' : '#FFFFFF');

    if (persist) {
        try {
            localStorage.setItem('ecoalerta-theme', theme);
        } catch {
            // El tema sigue funcionando durante esta página aunque storage esté bloqueado.
        }
    }

    if (themeToggle) {
        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.setAttribute('aria-label', `Tema ${isDark ? 'oscuro' : 'claro'} activo. Cambiar a modo ${isDark ? 'claro' : 'oscuro'}`);
        themeToggle.title = `Tema ${isDark ? 'oscuro' : 'claro'} · cambiar`;
        themeToggle.querySelector('[data-theme-name]').textContent = isDark ? 'Oscuro' : 'Claro';
        themeToggle.querySelector('[data-icon-sun]').hidden = isDark;
        themeToggle.querySelector('[data-icon-moon]').hidden = !isDark;
    }
}

if (themeToggle) {
    applyTheme(document.documentElement.dataset.theme || 'light');
    themeToggle.addEventListener('click', () => {
        applyTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark', true);
    });
}

document.querySelectorAll('[data-system-alert]').forEach((alert) => {
    const closeButton = alert.querySelector('[data-alert-dismiss]');
    let timer = null;
    const autoDismiss = Number(alert.dataset.autoDismiss);

    const dismiss = () => {
        window.clearTimeout(timer);
        alert.hidden = true;
    };
    const scheduleDismiss = () => {
        window.clearTimeout(timer);
        if (autoDismiss > 0 && !alert.matches(':hover') && !alert.contains(document.activeElement)) {
            timer = window.setTimeout(dismiss, autoDismiss);
        }
    };

    closeButton?.addEventListener('click', dismiss);
    alert.addEventListener('mouseenter', () => window.clearTimeout(timer));
    alert.addEventListener('mouseleave', scheduleDismiss);
    alert.addEventListener('focusin', () => window.clearTimeout(timer));
    alert.addEventListener('focusout', (event) => {
        if (!alert.contains(event.relatedTarget)) scheduleDismiss();
    });
    scheduleDismiss();
});

const viewer = document.querySelector('[data-photo-viewer]');
if (viewer) {
    const image = viewer.querySelector('[data-viewer-image]');
    const counter = viewer.querySelector('[data-viewer-counter]');
    const closeButton = viewer.querySelector('[data-viewer-close]');
    const previousButton = viewer.querySelector('[data-viewer-prev]');
    const nextButton = viewer.querySelector('[data-viewer-next]');
    let gallery = [];
    let currentIndex = 0;
    let lastTrigger = null;

    const renderPhoto = () => {
        image.src = gallery[currentIndex];
        counter.textContent = `${currentIndex + 1} / ${gallery.length}`;
    };
    const closeViewer = () => {
        viewer.hidden = true;
        image.removeAttribute('src');
        document.body.style.overflow = '';
        lastTrigger?.focus();
    };
    const changePhoto = (step) => {
        currentIndex = (currentIndex + step + gallery.length) % gallery.length;
        renderPhoto();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-gallery-open]');
        if (trigger) {
            const root = trigger.closest('[data-photo-gallery]');
            gallery = [...root.querySelectorAll('[data-gallery-src]')].map((item) => item.dataset.gallerySrc);
            if (!gallery.length) return;
            currentIndex = Number(trigger.dataset.galleryOpen) || 0;
            lastTrigger = trigger;
            renderPhoto();
            previousButton.hidden = gallery.length < 2;
            nextButton.hidden = gallery.length < 2;
            viewer.hidden = false;
            document.body.style.overflow = 'hidden';
            closeButton.focus();
            return;
        }
        if (event.target === viewer) closeViewer();
    });

    closeButton.addEventListener('click', closeViewer);
    viewer.querySelector('[data-viewer-prev]').addEventListener('click', () => changePhoto(-1));
    viewer.querySelector('[data-viewer-next]').addEventListener('click', () => changePhoto(1));
    document.addEventListener('keydown', (event) => {
        if (viewer.hidden) return;
        if (event.key === 'Escape') closeViewer();
        if (event.key === 'ArrowLeft' && gallery.length > 1) changePhoto(-1);
        if (event.key === 'ArrowRight' && gallery.length > 1) changePhoto(1);
    });
}

document.querySelectorAll('[data-environment-banner]').forEach((banner) => {
    const messages = [
        'Tu comunidad, un lugar mejor. Cada reporte cuenta.',
        'Cuidar el agua es proteger nuestro futuro.',
        'Una comunidad limpia comienza con pequeñas acciones.',
        'Reporta, participa y protege nuestro entorno.',
    ];
    const message = banner.querySelector('[data-banner-message]');
    const nextButton = banner.querySelector('[data-banner-next]');
    let index = 0;
    let interval;

    const showNext = () => {
        index = (index + 1) % messages.length;
        message.classList.add('is-changing');
        window.setTimeout(() => {
            message.textContent = messages[index];
            message.classList.remove('is-changing');
        }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150);
    };
    const start = () => {
        if (!interval && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) interval = window.setInterval(showNext, 9000);
    };
    const stop = () => {
        window.clearInterval(interval);
        interval = null;
    };

    nextButton.addEventListener('click', showNext);
    banner.addEventListener('mouseenter', stop);
    banner.addEventListener('mouseleave', start);
    banner.addEventListener('focusin', stop);
    banner.addEventListener('focusout', (event) => {
        if (!banner.contains(event.relatedTarget)) start();
    });
    document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
    start();
});

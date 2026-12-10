document.querySelectorAll('[data-environmental-carousel]').forEach((carousel) => {
    const slides = [...carousel.querySelectorAll('[data-carousel-slide]')];
    const indicators = [...carousel.querySelectorAll('[data-carousel-indicator]')];
    const status = carousel.querySelector('[data-carousel-status]');
    const toggle = carousel.querySelector('[data-carousel-toggle]');
    const delay = 7000;
    let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
    let timer = null;
    let userPaused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const stopTimer = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const updateToggle = () => {
        toggle.setAttribute('aria-pressed', String(userPaused));
        toggle.textContent = userPaused ? 'Reanudar reproducción automática' : 'Pausar reproducción automática';
    };

    const showSlide = (index, announce = false) => {
        activeIndex = (index + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => {
            const active = slideIndex === activeIndex;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', String(!active));
            const image = slide.querySelector('img');
            if (active) image.loading = 'eager';
        });
        indicators.forEach((indicator, indicatorIndex) => {
            const active = indicatorIndex === activeIndex;
            indicator.classList.toggle('is-active', active);
            indicator.setAttribute('aria-current', String(active));
        });
        if (announce && status) status.textContent = `Imagen ${activeIndex + 1} de ${slides.length}`;
    };

    const startTimer = () => {
        if (timer || userPaused || slides.length < 2 || document.hidden) return;
        timer = window.setInterval(() => showSlide(activeIndex + 1), delay);
    };

    const pauseForInteraction = () => {
        userPaused = true;
        stopTimer();
        updateToggle();
    };

    carousel.querySelector('[data-carousel-previous]').addEventListener('click', () => {
        pauseForInteraction();
        showSlide(activeIndex - 1, true);
    });
    carousel.querySelector('[data-carousel-next]').addEventListener('click', () => {
        pauseForInteraction();
        showSlide(activeIndex + 1, true);
    });
    indicators.forEach((indicator) => indicator.addEventListener('click', () => {
        pauseForInteraction();
        showSlide(Number(indicator.dataset.carouselIndicator), true);
    }));

    toggle.addEventListener('click', () => {
        userPaused = !userPaused;
        updateToggle();
        if (userPaused) stopTimer();
        else startTimer();
    });

    carousel.addEventListener('pointerenter', stopTimer);
    carousel.addEventListener('pointerleave', startTimer);
    carousel.addEventListener('focusin', stopTimer);
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) startTimer();
    });
    carousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            pauseForInteraction();
            showSlide(activeIndex - 1, true);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            pauseForInteraction();
            showSlide(activeIndex + 1, true);
        }
    });
    document.addEventListener('visibilitychange', () => document.hidden ? stopTimer() : startTimer());

    showSlide(activeIndex);
    updateToggle();
    startTimer();
});

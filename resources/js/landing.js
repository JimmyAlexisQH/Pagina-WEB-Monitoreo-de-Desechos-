const tip = document.querySelector('[data-eco-tip]');

if (tip) {
    let dismissed = false;
    try {
        dismissed = localStorage.getItem('ecoalerta-landing-tip-dismissed') === 'true';
    } catch {
        // El consejo sigue siendo descartable durante esta visita.
    }

    if (dismissed) tip.hidden = true;
    tip.querySelector('[data-eco-tip-close]')?.addEventListener('click', () => {
        tip.hidden = true;
        try {
            localStorage.setItem('ecoalerta-landing-tip-dismissed', 'true');
        } catch {
            // El cierre actual no depende de que storage esté disponible.
        }
    });
}

document.querySelectorAll('[data-video-player]').forEach((player) => {
    const playButton = player.querySelector('[data-video-play]');
    const videoId = player.dataset.videoId;
    if (!playButton || !/^[a-zA-Z0-9_-]{11}$/.test(videoId || '')) return;

    playButton.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.src = `https://www.youtube-nocookie.com/embed/${videoId}?rel=0`;
        frame.title = player.dataset.videoTitle || 'Video educativo ambiental';
        frame.loading = 'lazy';
        frame.referrerPolicy = 'no-referrer';
        frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        frame.allowFullscreen = true;
        frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
        player.replaceChildren(frame);
    }, { once: true });
});

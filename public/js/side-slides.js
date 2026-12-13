const menu = document.querySelector('[data-storefront-menu]');
if (menu) {
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}

const filters = document.querySelector('[data-catalogue-filters]');
if (filters) {
    const narrow = window.matchMedia('(max-width: 640px)');
    const sizeFilters = () => { filters.open = !narrow.matches || filters.hasAttribute('data-filter-errors'); };
    sizeFilters();
    narrow.addEventListener('change', sizeFilters);
}

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
document.querySelectorAll('[data-side-slideshow]').forEach(shelf => {
    const highlight = shelf.hasAttribute('data-product-highlight');
    const controls = shelf.querySelector('[data-slide-controls]');
    const slides = Array.from(shelf.querySelectorAll('[data-slide-item]'));
    if (slides.length < 2 || (!highlight && !controls)) return;

    const pause = controls?.querySelector('[data-slide-pause]');
    const pauseIcon = pause?.querySelector('[data-pause-icon]');
    const playIcon = pause?.querySelector('[data-play-icon]');
    let index = 0;
    let onScreen = false;
    let paused = reducedMotion.matches;
    let fade;
    let fadeOut;

    function prepare(slide) {
        const image = slide.querySelector('img[data-src]');
        if (image) {
            image.loading = 'eager';
            image.src = image.dataset.src;
            image.removeAttribute('data-src');
        }
    }

    function show(step) {
        fade?.cancel();
        const outgoing = slides[index];
        outgoing.hidden = true;
        index = (index + step + slides.length) % slides.length;
        const slide = slides[index];
        prepare(slide);
        slide.hidden = false;
        if (highlight) prepare(slides[(index + 1) % slides.length]);
        if (reducedMotion.matches) return;

        const timing = { duration: 240, easing: 'ease-out' };
        fade = slide.animate([{ opacity: 0 }, { opacity: 1 }], timing);
        if (highlight) {
            outgoing.inert = true;
            outgoing.hidden = false;
            fadeOut = outgoing.animate([{ opacity: 1 }, { opacity: 0 }], timing);
            fadeOut.onfinish = () => {
                outgoing.hidden = true;
                outgoing.inert = false;
            };
        }
    }

    function setPaused(value) {
        paused = value;
        pause?.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        pauseIcon?.toggleAttribute('hidden', paused);
        playIcon?.toggleAttribute('hidden', !paused);
    }

    if (controls) {
        controls.hidden = false;
        setPaused(paused);
        pause.addEventListener('click', () => setPaused(!paused));
        controls.querySelectorAll('[data-slide-step]').forEach(button => {
            button.addEventListener('click', () => {
                setPaused(true);
                show(Number(button.dataset.slideStep));
            });
        });
    }
    reducedMotion.addEventListener('change', event => {
        if (event.matches) {
            fade?.cancel();
            fadeOut?.finish();
        }
        setPaused(event.matches);
    });
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(([entry]) => {
            onScreen = entry.isIntersecting;
            if (highlight && onScreen && !paused) prepare(slides[(index + 1) % slides.length]);
        });
        observer.observe(shelf);
    }
    window.setInterval(() => {
        if (onScreen && !paused && !document.hidden && !shelf.matches(':hover, :focus-within')) show(1);
    }, 5000);
});

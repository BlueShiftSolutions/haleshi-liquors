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

const catalogueSort = document.querySelector('[data-catalogue-sort]');
catalogueSort?.addEventListener('change', () => catalogueSort.form.requestSubmit());

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
document.querySelectorAll('[data-side-slideshow]').forEach(shelf => {
    const slides = Array.from(shelf.querySelectorAll('[data-slide-item]'));
    if (slides.length < 2) return;

    let index = 0;
    let onScreen = false;
    let fadeIn;
    let fadeOut;

    function prepare(slide) {
        const image = slide.querySelector('img[data-src]');
        if (image) {
            image.loading = 'eager';
            image.src = image.dataset.src;
            image.removeAttribute('data-src');
        }
    }

    function advance() {
        const outgoing = slides[index];
        index = (index + 1) % slides.length;
        const incoming = slides[index];
        prepare(incoming);
        prepare(slides[(index + 1) % slides.length]);

        outgoing.inert = true;
        incoming.hidden = false;
        const timing = { duration: 240, easing: 'ease-out' };
        fadeIn = incoming.animate([{ opacity: 0 }, { opacity: 1 }], timing);
        fadeOut = outgoing.animate([{ opacity: 1 }, { opacity: 0 }], timing);
        fadeOut.onfinish = () => {
            outgoing.hidden = true;
            outgoing.inert = false;
        };
    }

    reducedMotion.addEventListener('change', event => {
        if (event.matches) {
            fadeIn?.cancel();
            fadeOut?.finish();
        }
    });

    const observer = new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        if (onScreen && !reducedMotion.matches) prepare(slides[(index + 1) % slides.length]);
    });
    observer.observe(shelf);

    window.setInterval(() => {
        if (onScreen && !reducedMotion.matches && !document.hidden && !shelf.matches(':hover, :focus-within')) advance();
    }, 5000);
});

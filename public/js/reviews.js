(() => {
    const section = document.querySelector('[data-reviews]');
    const button = section.querySelector('[data-load]');
    const output = section.querySelector('#google-reviews');
    const source = section.querySelector('.review-source');
    const marker = 'reviews:' + source.href;

    function element(tag, text) {
        const node = document.createElement(tag);
        if (text != null) node.textContent = text;
        return node;
    }

    function link(label, url) {
        if (!url?.startsWith('https://')) return element('span', label);
        const node = element('a', label);
        node.href = url;
        node.rel = 'noopener noreferrer';
        return node;
    }

    function render(data) {
        const fragment = document.createDocumentFragment();
        const summary = element('h3');
        if (typeof data.rating === 'number' && typeof data.count === 'number') {
            summary.textContent = data.rating + ' / 5 · ' + data.count.toLocaleString() +
                (data.count === 1 ? ' review' : ' reviews');
        } else {
            summary.textContent = 'No rating available.';
        }
        fragment.append(summary);
        const list = element('div');
        list.className = 'review-list';
        for (const review of data.reviews) {
            const author = review.authorAttribution;
            if (!author?.displayName || !review.googleMapsUri?.startsWith('https://')) continue;
            const card = element('article');
            const byline = element('header');
            if (author.photoUri?.startsWith('https://')) {
                const photo = element('img');
                photo.alt = '';
                photo.referrerPolicy = 'no-referrer';
                photo.src = author.photoUri;
                byline.append(photo);
            }
            byline.append(link(author.displayName, author.uri));
            card.append(byline, element('p', [review.rating + ' / 5', review.relativePublishTimeDescription].filter(Boolean).join(' · ')));
            const text = review.originalText?.text || review.text?.text;
            if (text) card.append(element('blockquote', text));
            card.append(link('View on Google Maps ↗', review.googleMapsUri));
            if (review.flagContentUri) card.append(link('Report review', review.flagContentUri));
            list.append(card);
        }
        if (list.childElementCount) fragment.append(element('p', 'Sorted by relevance'), list);
        else fragment.append(element('p', 'No written reviews available here.'));
        fragment.append(element('strong', 'Google Maps'));
        for (const provider of data.providers) {
            fragment.append(' · ', link(provider.provider, provider.providerUri));
        }
        if (data.url?.startsWith('https://')) source.href = data.url;
        output.replaceChildren(fragment);
    }

    let attempted = false;
    try { attempted = sessionStorage.getItem(marker) === '1'; } catch {}
    button.hidden = attempted;
    button.addEventListener('click', async () => {
        if (attempted) return;
        attempted = true;
        button.disabled = true;
        try { sessionStorage.setItem(marker, '1'); } catch {}
        output.textContent = 'Loading reviews…';
        try {
            const response = await fetch(button.dataset.load, {
                method: 'POST',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': button.dataset.token,
                },
            });
            if (!response.ok) throw new Error();
            render(await response.json());
        } catch {
            output.textContent = 'Reviews are unavailable here right now. You can still read them on Google Maps.';
        } finally {
            button.hidden = true;
        }
    });
})();

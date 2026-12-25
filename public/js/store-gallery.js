const viewer = document.querySelector('.shop-viewer');
if (viewer?.showModal) {
    document.querySelectorAll('.shop-photo a').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const image = viewer.querySelector('img');
            image.alt = link.querySelector('img').alt;
            image.src = link.href;
            viewer.querySelector('p').textContent = link.nextElementSibling?.textContent || '';
            viewer.showModal();
        });
    });
    viewer.addEventListener('click', event => {
        if (event.target === viewer || event.target.closest('button')) viewer.close();
    });
}

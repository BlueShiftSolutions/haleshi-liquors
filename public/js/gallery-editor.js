const gallery = document.querySelector('[data-gallery]');
gallery.addEventListener('click', event => {
    const button = event.target.closest('[data-move]');
    if (!button) return;
    const row = button.closest('fieldset');
    if (button.dataset.move === 'up') row.previousElementSibling?.before(row);
    else row.nextElementSibling?.after(row);
    Array.from(gallery.children).forEach((item, index) => {
        item.querySelector('legend').textContent = index ? 'Gallery photograph ' + index : 'Featured photograph';
        item.querySelector('[data-move="up"]').disabled = index === 0;
        item.querySelector('[data-move="down"]').disabled = index === 3;
    });
    (button.disabled ? row.querySelector('[data-move]:enabled') : button).focus();
});

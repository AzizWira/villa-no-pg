(() => {
    const dialog = document.querySelector('#villa-gallery');
    if (!dialog) return;
    const toggle = document.querySelector('[data-gallery-toggle]');
    const extra = document.querySelector('#gallery-extra');
    if (toggle && extra) {
        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            extra.setAttribute('aria-hidden', String(expanded));
            extra.inert = expanded;
            extra.classList.toggle('is-expanded', !expanded);
            toggle.querySelector('[data-gallery-toggle-label]').textContent = expanded ? toggle.dataset.moreLabel : 'Tampilkan lebih sedikit';
        });
    }
    const previews = [...dialog.querySelectorAll('[data-gallery-preview]')];
    const triggers = [...document.querySelectorAll('[data-gallery-open]')];
    const image = dialog.querySelector('[data-gallery-image]');
    const caption = dialog.querySelector('[data-gallery-caption]');
    const count = dialog.querySelector('[data-gallery-count]');
    const source = dialog.querySelector('[data-gallery-source]');
    const previous = dialog.querySelector('[data-gallery-prev]');
    const next = dialog.querySelector('[data-gallery-next]');
    let index = 0;
    let opener = null;

    function show(position) {
        index = (position + previews.length) % previews.length;
        const selected = previews[index];
        const photo = selected.querySelector('img');
        image.src = photo.src;
        image.alt = photo.alt;
        caption.textContent = photo.alt;
        source.hidden = !selected.dataset.source;
        if (selected.dataset.source) source.href = selected.dataset.source;
        else source.removeAttribute('href');
        count.textContent = (index + 1) + ' / ' + previews.length;
        for (const preview of previews) {
            preview.setAttribute('aria-pressed', String(preview === selected));
        }
        selected.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    triggers.forEach((button, position) => button.addEventListener('click', () => {
        opener = button;
        dialog.showModal();
        show(position);
    }));
    previews.forEach((button, position) => button.addEventListener('click', () => show(position)));
    previous.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => show(index + 1));
    previous.hidden = next.hidden = previews.length < 2;
    dialog.querySelector('[data-gallery-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => opener?.focus());
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            show(index + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
})();

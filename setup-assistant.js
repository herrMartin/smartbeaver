{
    const picker = document.querySelector('[data-wizard-photos]');
    if (picker && window.wp?.media) {
        const button = picker.querySelector('[data-wizard-pick]');
        const input = picker.querySelector('[name="photos"]');
        const thumbs = picker.querySelector('[data-wizard-thumbs]');
        const count = picker.querySelector('[data-wizard-count]');
        const german = picker.closest('[lang]').lang === 'de';
        const frame = wp.media({
            title: german ? 'Fotos für die Startseite' : 'Homepage photos',
            library: { type: 'image' },
            multiple: true,
        });
        frame.on('open', () => {
            const ids = input.value.split(',').filter(Boolean).map(Number);
            frame.state().get('selection').reset(ids.map(id => wp.media.attachment(id)));
        });
        frame.on('select', () => {
            const photos = frame.state().get('selection').toJSON();
            input.value = photos.map(photo => photo.id).join(',');
            const previous = new Map(Array.from(thumbs.children, item => [Number(item.dataset.id), item.firstElementChild.src]));
            thumbs.replaceChildren();
            for (const photo of photos) {
                const url = photo.sizes?.thumbnail?.url || photo.url || previous.get(photo.id);
                if (!url) continue;
                const item = document.createElement('li');
                const image = document.createElement('img');
                item.dataset.id = photo.id;
                image.src = url;
                image.alt = '';
                image.loading = 'lazy';
                item.append(image);
                thumbs.append(item);
            }
            count.textContent = german ? photos.length + ' Fotos ausgewählt' : photos.length + ' photos selected';
        });
        button.addEventListener('click', () => frame.open());
        button.hidden = false;
    }
}

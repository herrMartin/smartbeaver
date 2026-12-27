(function () {
    'use strict';
    const tools = document.querySelector('.sb-media-tools');
    if (tools) {
        const frame = tools.querySelector('iframe');
        const loadFrame = () => {
            if (tools.open && !frame.hasAttribute('src')) frame.src = frame.dataset.mediaToolsSrc;
        };
        tools.addEventListener('toggle', loadFrame);
        loadFrame();
    }

    const studio = document.querySelector('[data-media-embed]');
    if (!studio) return;
    studio.addEventListener('submit', event => {
        const form = event.target;
        if (form.target || !form.elements.namedItem('action')?.value.startsWith('smartbeaver_ps_')
            || form.elements.namedItem('smartbeaver_sb_media_embed')) return;
        const field = document.createElement('input');
        field.type = 'hidden';
        field.name = 'smartbeaver_sb_media_embed';
        field.value = '1';
        form.append(field);
    }, true);
})();

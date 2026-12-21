(() => {
    const root = document.getElementById('sb-attachment-tools');
    if (!root) return;
    const t = (de, en) => root.lang === 'en' ? en : de;
    const alt = document.getElementById('attachment_alt');
    if (alt) {
        alt.closest('.attachment-alt-text')?.before(root);
        alt.setAttribute('aria-describedby', [alt.getAttribute('aria-describedby'), 'sb-attachment-alt-help'].filter(Boolean).join(' '));
        const fields = root.querySelector('.sb-attachment-fields');
        const model = fields.querySelector('[data-label="model"]');
        const series = fields.querySelector('[data-label="series"]');
        const preview = () => {
            alt.placeholder = [fields.dataset.hideModel === '1' ? '' : model.value.trim(), series.value.trim()].filter(Boolean).join(' – ');
        };
        fields.addEventListener('input', preview);
        preview();
    }

    const button = root.querySelector('[data-optimize-photo]');
    if (!button) return;
    const status = root.querySelector('[data-photo-status]');
    button.addEventListener('click', async () => {
        button.disabled = true;
        status.textContent = t('Fehlende Größen werden ergänzt …', 'Generating missing sizes …');
        try {
            const body = new URLSearchParams({ action: 'ps_image_check', scope: 'attachment', id: button.dataset.optimizePhoto, nonce: button.dataset.nonce });
            const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error();
            const count = Number(result.data);
            status.textContent = count ? `${count} ${t('Bildgrößen ergänzt.', 'image sizes generated.')}` :
                t('Alle passenden Bildgrößen sind bereits vorhanden.', 'All applicable sizes already exist.');
        } catch {
            status.textContent = t('Bildgrößen konnten nicht ergänzt werden. Prüfe, ob das Original lokal verfügbar ist.', 'Sizes could not be generated. Check that the original file is available locally.');
        } finally {
            button.disabled = false;
        }
    });
})();

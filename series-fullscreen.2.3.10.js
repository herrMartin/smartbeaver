(() => {
    'use strict';
    const root = document.getElementById('smartbeaver-studio');
    if (!root) return;
    const t = (de, en) => root.lang === 'en' ? en : de;
    const groups = new Map();
    for (const box of root.querySelectorAll('[data-series-view]')) {
        const id = box.dataset.seriesView;
        if (!groups.has(id)) groups.set(id, []);
        groups.get(id).push(box);
    }
    let pending = 0;
    window.addEventListener('beforeunload', event => {
        if (!pending) return;
        event.preventDefault();
        event.returnValue = true;
    });

    for (const [id, boxes] of groups) {
        const first = boxes[0];
        let saved = {
            enabled: first.querySelector('[role=switch]').getAttribute('aria-checked') === 'true',
            primary: first.querySelector('[data-slot=primary]').value,
            secondary: first.querySelector('[data-slot=secondary]').value
        };
        let next = saved, revision = first.dataset.revision, saving = false, timer;
        const previews = boxes.map(box => box.parentElement.querySelector('[data-preview-page]')).filter(Boolean);

        function display(message = '', failed = false) {
            clearTimeout(timer);
            for (const box of boxes) {
                box.querySelector('[role=switch]').setAttribute('aria-checked', String(next.enabled));
                box.querySelector('.sb-view-options').hidden = !next.enabled;
                const single = next.secondary === 'none';
                box.querySelector('.sb-view-swap').hidden = single;
                box.querySelector('[data-view-single-hint]').hidden = !single;
                for (const field of box.querySelectorAll('select')) {
                    field.value = next[field.dataset.slot];
                    const icon = field.previousElementSibling;
                    if (icon.dataset.layout !== field.value) {
                        icon.dataset.layout = field.value;
                        icon.innerHTML = window.smartBeaverLayoutIcons[field.value] || '';
                        icon.toggleAttribute('hidden', field.value === 'none');
                    }
                }
                const hint = box.querySelector('[data-view-pair-hint]');
                if (hint) hint.hidden = next.primary !== 'pairs' && next.secondary !== 'pairs';
                const status = box.querySelector('[role=status]');
                status.textContent = message;
                status.classList.toggle('is-error', failed);
            }
            previews.forEach(button => { button.disabled = saving; });
        }
        // A fast sequence (switch on, choose a view, swap) must settle on the last choice.
        async function save(change) {
            next = {...next, ...change};
            display(t('Speichere …', 'Saving …'));
            if (saving) return;
            saving = true;
            pending++;
            let problem = '';
            previews.forEach(button => { button.disabled = true; });
            try {
                while (next !== saved) {
                    const snapshot = next;
                    const body = new URLSearchParams({
                        action: 'smartbeaver_ps_series_display', id, nonce: first.dataset.nonce, revision,
                        ...snapshot, enabled: snapshot.enabled ? '1' : '0'
                    });
                    const response = await fetch(window.ajaxurl, { method: 'POST', body });
                    const result = await response.json();
                    if (!response.ok || !result?.success || !result.data?.revision) {
                        if (typeof result?.data === 'string') problem = result.data;
                        throw Error();
                    }
                    revision = result.data.revision;
                    saved = snapshot;
                }
            } catch {
                next = saved;
                problem ||= t('Speichern fehlgeschlagen. Bitte neu laden.', 'Could not save. Please reload.');
            } finally {
                saving = false;
                pending--;
                display(problem || t('Gespeichert', 'Saved'), !!problem);
                if (!problem) timer = setTimeout(() => display(), 2400);
            }
        }
        function swap() {
            if (next.secondary === 'none') return;
            save({primary: next.secondary, secondary: next.primary});
        }
        for (const box of boxes) {
            box.querySelector('[role=switch]').onclick = () => save({enabled: !next.enabled});
            box.querySelector('.sb-view-swap').onclick = swap;
            for (const select of box.querySelectorAll('select')) {
                select.onchange = () => {
                    const slot = select.dataset.slot;
                    const other = slot === 'primary' ? 'secondary' : 'primary';
                    if (next[other] === select.value) swap();
                    else save({[slot]: select.value});
                };
            }
        }
        display();
    }
})();

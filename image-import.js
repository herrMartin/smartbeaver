(function () {
    'use strict';
    const root = document.getElementById('sb-image-import');
    if (!root) return;

    const find = (selector) => root.querySelector(selector);
    const drop = find('[data-drop-zone]');
    const input = find('input[type="file"]');
    const library = find('[data-library]');
    const controls = find('[data-sort-controls]');
    const list = find('[data-images]');
    const selectAll = find('[data-select-all]');
    const search = find('[data-search]');
    const target = find('[data-target]');
    const assign = find('[data-assign]');
    const status = find('[data-result]');
    const t = (de, en) => root.closest('[lang]').lang === 'en' ? en : de;
    const items = new Map();
    const queue = [];
    let uploading = false;
    let saving = false;
    let resultsLoaded = false;
    let lookup = 0;
    let timer;

    async function request(mode, addFields) {
        const form = new FormData();
        form.set('action', 'ps_image_import');
        form.set('nonce', root.dataset.nonce);
        form.set('mode', mode);
        if (addFields) addFields(form);
        const response = await fetch(root.dataset.action, { method: 'POST', body: form, credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(typeof result.data === 'string' ? result.data : '');
        return result.data;
    }

    function syncSelection() {
        const selected = [...items.values()].filter((item) => item.checked);
        selectAll.checked = items.size > 0 && selected.length === items.size;
        selectAll.indeterminate = selected.length > 0 && selected.length < items.size;
        assign.disabled = saving || !target.value || selected.length === 0;
    }

    async function destinations() {
        const current = ++lookup;
        try {
            const options = await request('destinations', (form) => form.set('query', search.value));
            if (current !== lookup) return;
            const previous = target.value;
            target.replaceChildren(new Option(t('Bitte auswählen', 'Select a destination'), ''));
            options.forEach((option) => target.add(new Option(option.label, option.id, false, option.id === previous)));
            resultsLoaded = true;
            syncSelection();
        } catch {
            if (current === lookup) status.textContent = t('Die Ziele konnten nicht geladen werden.', 'Destinations could not be loaded.');
        }
    }

    function addImage(item) {
        if (items.has(item.id)) {
            items.get(item.id).checked = true;
            syncSelection();
            return;
        }
        const row = document.createElement('li');
        const label = document.createElement('label');
        const check = document.createElement('input');
        check.type = 'checkbox';
        check.value = item.id;
        check.checked = true;
        check.addEventListener('change', syncSelection);
        label.append(check);
        if (item.thumb && /^https?:\/\//i.test(item.thumb)) {
            const thumb = document.createElement('img');
            thumb.src = item.thumb;
            thumb.alt = '';
            thumb.width = 48;
            thumb.height = 48;
            thumb.loading = 'lazy';
            label.append(thumb);
        }
        const text = document.createElement('span');
        text.textContent = item.title;
        if (item.note) {
            const note = document.createElement('small');
            note.textContent = item.note;
            text.append(note);
        }
        label.append(text);
        row.append(label);
        list.append(row);
        items.set(item.id, check);
        controls.hidden = false;
        syncSelection();
        if (!resultsLoaded && !lookup) void destinations();
    }

    async function uploadFiles(files) {
        queue.push(...files);
        if (uploading) return;
        uploading = true;
        let imported = 0;
        const failed = [];
        while (queue.length) {
            const file = queue.shift();
            status.textContent = t('Verarbeite ', 'Processing ') + file.name + ' · ' + (queue.length + 1);
            try {
                addImage(await request('upload', (form) => form.append('image', file)));
                imported++;
            } catch {
                failed.push(file.name);
            }
        }
        uploading = false;
        status.textContent = imported + t(' importiert.', ' imported.') +
            (failed.length ? ' ' + t('Fehlgeschlagen: ', 'Failed: ') + failed.join(', ') : '');
    }

    input.addEventListener('change', () => {
        void uploadFiles(Array.from(input.files));
        input.value = '';
    });
    drop.addEventListener('dragover', (event) => {
        event.preventDefault();
        drop.classList.add('is-dragging');
    });
    drop.addEventListener('dragleave', (event) => {
        if (!drop.contains(event.relatedTarget)) drop.classList.remove('is-dragging');
    });
    drop.addEventListener('drop', (event) => {
        event.preventDefault();
        drop.classList.remove('is-dragging');
        void uploadFiles(Array.from(event.dataTransfer.files));
    });
    library.addEventListener('click', () => {
        const frame = wp.media({
            title: t('Bilder aus der Mediathek wählen', 'Choose images from the Media Library'),
            library: { type: 'image' },
            multiple: true
        });
        frame.on('select', () => frame.state().get('selection').toJSON().forEach((item) => addImage({
            id: item.id,
            title: item.title || item.filename || '#' + item.id,
            thumb: item.sizes?.thumbnail?.url || item.icon
        })));
        frame.open();
    });

    target.addEventListener('change', syncSelection);
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(destinations, 250);
    });
    selectAll.addEventListener('change', () => {
        items.forEach((item) => { item.checked = selectAll.checked; });
        syncSelection();
    });
    assign.addEventListener('click', async () => {
        const selected = [...items.values()].filter((item) => item.checked);
        const destination = target.value;
        if (!destination || !selected.length || saving) return;
        saving = true;
        syncSelection();
        let added = 0;
        try {
            for (let offset = 0; offset < selected.length; offset += 100) {
                const batch = selected.slice(offset, offset + 100);
                await request('assign', (form) => {
                    form.set('target', destination);
                    batch.forEach((item) => form.append('ids[]', item.value));
                });
                batch.forEach((item) => { item.checked = false; });
                added += batch.length;
            }
            status.textContent = added + t(' Bilder zugeordnet.', ' images assigned.');
        } catch (error) {
            status.textContent = (added ? added + t(' Bilder zugeordnet. ', ' images assigned. ') : '') +
                (error.message || t('Die Zuordnung konnte nicht gespeichert werden.', 'Could not save the assignment.'));
        } finally {
            saving = false;
            syncSelection();
        }
    });
})();

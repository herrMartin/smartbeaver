(function () {
    'use strict';
    for (const publisher of document.querySelectorAll('[data-image-publisher]')) {
        const scope = publisher.closest('#sb-image-import, [data-unassigned-photos]');
        const title = publisher.querySelector('[data-publish-title]');
        const button = publisher.querySelector('[data-publish-images]');
        const result = publisher.querySelector('[data-publish-result]');
        const english = publisher.closest('[lang]').lang === 'en';
        const t = (de, en) => english ? en : de;
        const selected = () => Array.from(scope.querySelectorAll('[data-publish-image]:checked'), item => item.value);
        let publishing = false;
        let attempt = null;
        function syncPublisher() {
            const count = selected().length;
            publisher.hidden = count === 0 && !publishing && !result.textContent;
            button.disabled = publishing || count === 0 || !title.value.trim();
        }
        title.addEventListener('input', syncPublisher);
        title.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault();
                if (!button.disabled) button.click();
            }
        });
        scope.addEventListener('sb-image-selection', syncPublisher);
        button.addEventListener('click', async () => {
            const ids = selected().join(',');
            const name = title.value.trim();
            if (publishing || !ids || !name) return;
            if (!attempt || attempt.ids !== ids || attempt.name !== name) {
                const request = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
                attempt = { ids, name, request };
            }
            publishing = true;
            result.textContent = t('Wird veröffentlicht …', 'Publishing …');
            syncPublisher();
            try {
                const body = new URLSearchParams({
                    action: 'ps_image_import', mode: 'publish', nonce: button.dataset.nonce,
                    type: button.dataset.publishImages, title: name, ids, request: attempt.request
                });
                const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(typeof data.data === 'string' ? data.data : '');
                const view = document.createElement('a');
                view.href = data.data.url;
                view.textContent = t('Ansehen', 'View');
                const edit = document.createElement('a');
                edit.href = data.data.studio;
                edit.textContent = t('Galerie in SmartBeaver bearbeiten', 'Edit gallery in SmartBeaver');
                for (const link of [view, edit]) {
                    link.target = '_blank';
                    link.rel = 'noopener';
                }
                result.replaceChildren(t('Veröffentlicht. ', 'Published. '), edit, ' · ', view);
            } catch (error) {
                result.textContent = error.message || t('Die Veröffentlichung konnte nicht bestätigt werden. Versuche es erneut.', 'Publication could not be confirmed. Try again.');
            } finally {
                publishing = false;
                syncPublisher();
            }
        });
    }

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
    const uploadDetails = find('[data-upload-details]');
    const uploadBar = find('[data-upload-progress]');
    const uploadStage = find('[data-upload-stage]');
    const t = (de, en) => root.closest('[lang]').lang === 'en' ? en : de;
    const items = new Map();
    const queue = [];
    let uploading = false;
    let saving = false;
    let resultsLoaded = false;
    let lookup = 0;
    let timer;

    function requestForm(mode) {
        const form = new FormData();
        form.set('action', 'ps_image_import');
        form.set('nonce', root.dataset.nonce);
        form.set('mode', mode);
        return form;
    }

    async function request(mode, addFields) {
        const form = requestForm(mode);
        if (addFields) addFields(form);
        const response = await fetch(root.dataset.action, { method: 'POST', body: form, credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(typeof result.data === 'string' ? result.data : '');
        return result.data;
    }

    function uploadImage(file) {
        const form = requestForm('upload');
        form.append('image', file);
        const uploadingLabel = t('Upload läuft', 'Uploading');
        const processingLabel = t('Server verarbeitet', 'Server processing');
        uploadBar.value = 0;
        uploadBar.setAttribute('aria-label', file.name + ' · ' + uploadingLabel);
        uploadStage.textContent = uploadingLabel;
        uploadDetails.hidden = false;
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            let processingTimer;
            xhr.upload.addEventListener('progress', (event) => {
                if (!event.lengthComputable || !event.total) {
                    uploadBar.removeAttribute('value');
                    return;
                }
                const percent = Math.floor(event.loaded / event.total * 100);
                uploadBar.value = percent;
                uploadStage.textContent = uploadingLabel + ' · ' + percent + ' %';
            });
            xhr.upload.addEventListener('load', () => {
                uploadBar.removeAttribute('value');
                uploadBar.setAttribute('aria-label', file.name + ' · ' + processingLabel);
                const started = performance.now();
                const updateTime = () => {
                    const seconds = Math.floor((performance.now() - started) / 1000);
                    const duration = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
                    uploadStage.textContent = processingLabel + ' · ' + duration;
                };
                updateTime();
                processingTimer = setInterval(updateTime, 1000);
            });
            xhr.addEventListener('loadend', () => clearInterval(processingTimer));
            xhr.addEventListener('load', () => {
                const result = xhr.response;
                if (xhr.status >= 200 && xhr.status < 300 && result?.success) resolve(result.data);
                else reject(new Error(typeof result?.data === 'string' ? result.data : ''));
            });
            for (const event of ['error', 'abort', 'timeout']) {
                xhr.addEventListener(event, () => reject(new Error()));
            }
            xhr.open('POST', root.dataset.action);
            xhr.responseType = 'json';
            xhr.send(form);
        });
    }

    function syncSelection() {
        const selected = [...items.values()].filter((item) => item.checked);
        selectAll.checked = items.size > 0 && selected.length === items.size;
        selectAll.indeterminate = selected.length > 0 && selected.length < items.size;
        assign.disabled = saving || !target.value || selected.length === 0;
        root.dispatchEvent(new Event('sb-image-selection'));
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
        check.dataset.publishImage = '';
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
            status.textContent = file.name + ' · ' + (queue.length + 1) + t(' verbleibend', ' remaining');
            try {
                addImage(await uploadImage(file));
                imported++;
            } catch {
                failed.push(file.name);
            }
        }
        uploadDetails.hidden = true;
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

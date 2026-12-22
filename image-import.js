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
    const uploadSummary = find('[data-upload-summary]');
    const uploadDetails = find('[data-upload-details]');
    const uploadSettings = find('[data-upload-settings]');
    const t = (de, en) => root.closest('[lang]').lang === 'en' ? en : de;
    const items = new Map();
    let batch = null;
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

    function uploadImage(job, settings) {
        const { file, bar, stage } = job;
        const form = requestForm('upload');
        form.append('image', file);
        for (const [field, value] of Object.entries(settings)) form.set(field, value);
        const uploadingLabel = t('Upload läuft', 'Uploading');
        const processingLabel = t('Server verarbeitet', 'Server processing');
        bar.value = 0;
        bar.setAttribute('aria-label', file.name + ' · ' + uploadingLabel);
        stage.textContent = uploadingLabel;
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            let processingTimer;
            xhr.upload.addEventListener('progress', (event) => {
                if (!event.lengthComputable || !event.total) {
                    bar.removeAttribute('value');
                    return;
                }
                const percent = Math.floor(event.loaded / event.total * 100);
                bar.value = percent;
                stage.textContent = uploadingLabel + ' · ' + percent + ' %';
            });
            xhr.upload.addEventListener('load', () => {
                bar.removeAttribute('value');
                bar.setAttribute('aria-label', file.name + ' · ' + processingLabel);
                const started = performance.now();
                const updateTime = () => {
                    const seconds = Math.floor((performance.now() - started) / 1000);
                    const duration = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
                    stage.textContent = processingLabel + ' · ' + duration;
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
        for (const detail of [item.note, item.sizes]) {
            if (!detail) continue;
            const line = document.createElement('small');
            line.textContent = detail;
            text.append(line);
        }
        label.append(text);
        row.append(label);
        list.append(row);
        items.set(item.id, check);
        controls.hidden = false;
        syncSelection();
        if (!resultsLoaded && !lookup) void destinations();
    }

    function presetValue(input) {
        return JSON.parse(input.dataset.presets)[input.value];
    }

    for (const slider of uploadSettings.querySelectorAll('input[type="range"]')) {
        slider.addEventListener('input', () => {
            const label = presetValue(slider) + slider.dataset.unit;
            slider.parentElement.querySelector('[data-preset-output]').textContent = label;
            slider.setAttribute('aria-valuetext', label);
        });
    }

    async function processUpload(job) {
        const row = document.createElement('li');
        const name = document.createElement('strong');
        const bar = document.createElement('progress');
        const stage = document.createElement('span');
        name.textContent = job.file.name;
        bar.max = 100;
        row.append(name, bar, stage);
        uploadDetails.append(row);
        batch.active.add(job.name);
        try {
            job.result = await uploadImage({ file: job.file, bar, stage }, batch.settings);
            if (batch.auto && !batch.failed.length) batch.parallel = job.result.parallel === 2 ? 2 : 1;
            batch.imported++;
        } catch {
            batch.failed.push(job.file.name);
            if (batch.auto) batch.parallel = 1;
        } finally {
            batch.active.delete(job.name);
            row.remove();
            job.done = true;
            // Add attachments to the selection in file order, even when requests finish out of order.
            while (batch.jobs[batch.displayed]?.done) {
                const finished = batch.jobs[batch.displayed++];
                if (finished.result) addImage(finished.result);
            }
            pumpUploads();
        }
    }

    function showUploadSummary() {
        let before = 0;
        let after = 0;
        let counted = 0;
        for (const { result } of batch.jobs) {
            if (!result) continue;
            const { input_bytes: input, output_bytes: output } = result;
            if (!Number.isSafeInteger(input) || input <= 0 || !Number.isSafeInteger(output) || output <= 0) continue;
            before += input;
            after += output;
            counted++;
        }
        if (!batch.imported) return;
        uploadSummary.hidden = false;
        if (!counted) {
            uploadSummary.textContent = t('Gesamtgröße nicht verfügbar.', 'Total file size unavailable.');
            return;
        }
        const locale = t('de', 'en');
        const number = new Intl.NumberFormat(locale, { maximumFractionDigits: 2 });
        const formatBytes = (bytes) => {
            const units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            let unit = 0;
            while (bytes >= 1024 && unit < units.length - 1) {
                bytes /= 1024;
                unit++;
            }
            return number.format(bytes) + ' ' + units[unit];
        };
        const percent = Math.abs(before - after) / before * 100;
        const percentFormat = new Intl.NumberFormat(locale, {maximumFractionDigits: 1});
        const percentText = percent > 0 && percent < 0.1
            ? '< ' + percentFormat.format(0.1) : percentFormat.format(percent);
        const change = before === after ? t('0 % Änderung', '0% change')
            : formatBytes(Math.abs(before - after))
                + (after < before ? t(' gespart', ' saved') : t(' größer', ' larger'))
                + ' (' + percentText + t(' %)', '%)');
        const label = counted === batch.imported ? t('Gesamt', 'Total')
            : t('Gesamt für ', 'Total for ') + counted + t(' von ', ' of ') + batch.imported;
        uploadSummary.textContent = label + ' · ' + t('Vorher: ', 'Before: ') + formatBytes(before)
            + ' · ' + t('Nachher: ', 'After: ') + formatBytes(after) + ' · ' + change;
    }

    function pumpUploads() {
        while (batch.active.size < batch.parallel) {
            const next = batch.queue.findIndex((job) => !batch.active.has(job.name));
            if (next === -1) break;
            const [job] = batch.queue.splice(next, 1);
            void processUpload(job);
        }
        if (batch.active.size > 0) {
            const done = batch.imported + batch.failed.length;
            status.textContent = done + ' / ' + batch.jobs.length + t(' verarbeitet', ' processed');
            return;
        }
        status.textContent = batch.imported + t(' importiert.', ' imported.') +
            (batch.failed.length ? ' ' + t('Fehlgeschlagen: ', 'Failed: ') + batch.failed.join(', ') : '');
        showUploadSummary();
        uploadDetails.hidden = true;
        uploadSettings.disabled = false;
        batch = null;
    }

    function uploadFiles(files) {
        if (!files.length) return;
        if (!batch) {
            const mode = uploadSettings.querySelector('[name="parallel"]').value;
            const effort = uploadSettings.querySelector('[name="effort"]');
            const settings = {
                height: presetValue(uploadSettings.querySelector('[name="height"]')),
                quality: presetValue(uploadSettings.querySelector('[name="quality"]'))
            };
            if (!effort.disabled) settings.effort = effort.value;
            if (mode === 'auto') settings.auto_parallel = '1';
            batch = { auto: mode === 'auto', parallel: mode === 'auto' ? 1 : Number(mode), active: new Set(),
                settings, jobs: [], queue: [], displayed: 0, imported: 0, failed: [] };
            uploadSummary.hidden = true;
            uploadSummary.textContent = '';
            uploadSettings.disabled = true;
            uploadDetails.hidden = false;
        }
        for (const file of files) {
            const job = { file, name: file.name.normalize().toLowerCase() };
            batch.jobs.push(job);
            batch.queue.push(job);
        }
        pumpUploads();
    }

    input.addEventListener('change', () => {
        uploadFiles(Array.from(input.files));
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
        uploadFiles(Array.from(event.dataTransfer.files));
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

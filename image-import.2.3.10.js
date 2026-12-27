(function () {
    'use strict';
    for (const publisher of document.querySelectorAll('[data-image-publisher]')) {
        const scope = publisher.closest('#sb-image-import, [data-unassigned-photos]');
        const title = publisher.querySelector('[data-publish-title]');
        const button = publisher.querySelector('[data-publish-images]');
        const result = publisher.querySelector('[data-publish-result]');
        const english = publisher.closest('[lang]').lang === 'en';
        const t = (de, en) => english ? en : de;
        const selected = () => scope.id === 'sb-image-import' ? scope.selectedMedia() : Array.from(scope.querySelectorAll('[data-publish-image]:checked'), item => item.value);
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
            scope.dataset.publishing = '1';
            title.disabled = true;
            result.textContent = t('Wird veröffentlicht …', 'Publishing …');
            syncPublisher();
            try {
                const body = new URLSearchParams({
                    action: 'smartbeaver_ps_image_import', mode: 'publish', nonce: button.dataset.nonce,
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
                scope.dataset.reload = '1';
                result.replaceChildren(t('Veröffentlicht. ', 'Published. '), edit, ' · ', view);
            } catch (error) {
                result.textContent = error.message || t('Die Veröffentlichung konnte nicht bestätigt werden. Versuche es erneut.', 'Publication could not be confirmed. Try again.');
            } finally {
                publishing = false;
                title.disabled = false;
                delete scope.dataset.publishing;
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
    const status = find('[data-result]');
    const uploadSummary = find('[data-upload-summary]');
    const uploadDetails = find('[data-upload-details]');
    const uploadSettings = find('[data-upload-settings]');
    const t = (de, en) => root.closest('[lang]').lang === 'en' ? en : de;
    const items = new Map();
    let batch = null;
    let saving = false;
    let lookup = 0;
    let timer;

    function requestForm(mode) {
        const form = new FormData();
        form.set('action', 'smartbeaver_ps_image_import');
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

    // Each media item appears once, regardless of how many destinations are planned.
    const create = (tag, css, text) => {
        const node = document.createElement(tag);
        if (css) node.className = css;
        if (text !== undefined) node.textContent = text;
        return node;
    };
    const btn = (label, css = 'button') => {
        const el = create('button', css, label);
        el.type = 'button';
        return el;
    };
    const searchBox = label => {
        const el = create('input');
        el.type = 'search';
        el.placeholder = label;
        el.setAttribute('aria-label', label);
        return el;
    };
    const picker = label => {
        const el = create('select');
        el.setAttribute('aria-label', label);
        return el;
    };
    const photo = (item) => {
        const img = create('img');
        img.alt = '';
        img.loading = 'lazy';
        img.decoding = 'async';
        if (item.thumb && /^https?:\/\//i.test(item.thumb)) img.src = item.thumb;
        else img.hidden = true;
        return img;
    };
    const norm = str => str.trim().toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const photosText = n => n + (n === 1 ? t(' Foto', ' photo') : t(' Fotos', ' photos'));
    const destinationsById = new Map(), selected = new Set(), history = [];
    let galleries = [], posts = [], galleryState = 'idle', contentState = 'idle';
    let page = 0, last = null, visible = [], rendered = new Map(), updateFrame = 0;
    const size = 48;
    const planned = () => [...destinationsById.values()].filter(target => target.pending.size);
    root.selectedMedia = () => [...items.keys()].filter(id => selected.has(id));
    const publish = find('.sbi-publish');
    const board = create('div', 'sbi-board'), main = create('div', 'sbi-main');
    const rail = create('aside', 'sbi-rail');
    const filters = create('div', 'sbi-filters'), tools = create('div', 'sbi-tools');
    const heading = create('h3'), search = searchBox(t('Dateiname oder Titel', 'File name or title'));
    const filter = picker(t('Fotos filtern', 'Filter photos'));
    const folder = picker(t('Ordner filtern', 'Filter folders'));
    folder.add(new Option(t('Alle Ordner', 'All folders'), ''));
    const dirs = new Set();
    folder.hidden = true;
    const mark = btn('', 'button-link'), clear = btn(t('Auswahl aufheben', 'Clear selection'), 'button-link');
    const counter = create('span', 'sbi-count');
    const pages = create('div', 'sbi-pages'), prev = btn('‹'), next = btn('›');
    prev.setAttribute('aria-label', t('Vorherige Fotos', 'Previous photos'));
    next.setAttribute('aria-label', t('Weitere Fotos', 'Next photos'));
    const range = picker(t('Angezeigte Fotos', 'Visible photos'));
    pages.append(prev, range, next);
    const list = create('ul', 'sbi-grid'), empty = create('p', 'sbi-empty');
    const matchFolders = btn(t('Passende Ordner zuordnen', 'Match folders to series'));
    matchFolders.hidden = true;
    filters.append(heading, search, folder, filter, matchFolders);
    tools.append(mark, clear, counter, pages);
    const hint = create('small', 'sbi-hint', t('Mit Umschalt + Klick markierst du eine ganze Reihe.', 'Shift-click to select a range.'));
    main.append(filters, tools, hint, list, empty);
    board.append(main, rail);
    const railHeading = create('h3', '', t('Ziel wählen', 'Choose destination'));
    const kind = picker(t('Art des Ziels', 'Destination type'));
    kind.add(new Option(t('Serien & Startseite', 'Series & homepage'), 'galleries'));
    kind.add(new Option(t('Seiten & Beiträge', 'Pages & posts'), 'content'));
    const searchTarget = searchBox(t('Serie suchen', 'Find series'));
    const destList = create('div', 'sbi-destinations');
    const keep = create('input');
    keep.type = 'checkbox';
    const keepLabel = create('label', 'sbi-keep');
    keepLabel.append(keep, t(' Auswahl für weitere Ziele behalten', ' Keep selection for more destinations'));
    const railInfo = create('small'), notice = create('div','sbi-notice');
    notice.setAttribute('role','status');
    const draftBox = create('details', 'sbi-draft');
    const draftTitle = create('input');
    draftTitle.type = 'text';
    draftTitle.maxLength = 160;
    draftTitle.placeholder = t('Titel der neuen Serie', 'New series title');
    draftTitle.setAttribute('aria-label', draftTitle.placeholder);
    const newDraft = btn(t('Als Entwurf vormerken', 'Plan a new draft'));
    draftBox.append(create('summary', '', t('Neue Serie', 'New series')), draftTitle, newDraft);
    rail.append(railHeading, kind, searchTarget, railInfo, destList, draftBox, keepLabel, notice);
    const footer = create('div', 'sbi-footer'), summary = create('span', 'sbi-summary');
    summary.setAttribute('role', 'status');
    const undo = btn(t('Rückgängig', 'Undo'), 'button-link');
    const review = btn(t('Zuordnungen prüfen', 'Review assignments'), 'button button-primary');
    const targetButton = btn(t('Ziel wählen', 'Choose destination'), 'button sbi-open');
    const results = create('div','sbi-results');
    results.setAttribute('role','status');
    const abandon = btn(t('Neu starten', 'Start over'), 'button-link');
    const mobile = create('dialog', 'sbi-dialog'), done = btn(t('Fertig', 'Done'));
    mobile.setAttribute('aria-label',railHeading.textContent);
    mobile.append(done);
    const confirm = create('dialog', 'sbi-dialog sbi-review');
    const dialogTitle = create('h2','',t('Zuordnungen prüfen', 'Review assignments'));
    confirm.setAttribute('aria-label', dialogTitle.textContent);
    const reviewIntro = create('p'), groups = create('div','sbi-groups'), reviewActions = create('div','sbi-tools');
    const back = btn(t('Weiter verteilen', 'Keep sorting'));
    const save = btn(t('Zuordnungen speichern', 'Save assignments'), 'button button-primary');
    const progress = create('p','sbi-status');
    progress.setAttribute('role','status');
    reviewActions.append(back,save);
    confirm.append(dialogTitle,reviewIntro,groups,progress,reviewActions);
    footer.append(summary, undo, abandon, targetButton, review);
    controls.append(results,board,footer,mobile,confirm);
    targetButton.onclick = () => {
        mobile.prepend(rail);
        mobile.showModal();
        searchTarget.focus();
    };
    done.onclick = () => mobile.close();
    mobile.onclose = () => board.append(rail);
    confirm.oncancel = e => { if (saving) e.preventDefault(); };
    back.onclick = () => confirm.close();
    function label(target) {
        if (target.fresh) return t('Neuer Entwurf', 'New draft');
        return ({publish:t('Veröffentlicht','Published'),draft:t('Entwurf','Draft'),future:t('Geplant','Scheduled'),
            private:t('Privat','Private'),pending:t('Ausstehend','Pending')})[target.status] || target.status;
    }
    function remember(option) {
        const old = destinationsById.get(option.id);
        if (old) return old;
        const target = {...option, name: option.name || option.label, pending: new Set(), existing: new Set((option.photos || []).map(Number))};
        destinationsById.set(option.id,target);
        return target;
    }
    async function loadTargets(scope) {
        const isGallery = scope === 'galleries';
        const current = isGallery ? 0 : ++lookup;
        if (isGallery) galleryState = 'loading';
        else contentState = 'loading';
        drawTargets();
        try {
            const options = await request('destinations', form => {
                form.set('scope', scope);
                if (!isGallery) form.set('query', searchTarget.value);
            });
            if (isGallery) {
                galleries = options.map(remember);
                galleryState = 'ready';
                for (const item of items.values()) markExisting(item);
                redraw();
            } else if (current === lookup) {
                posts = options.map(remember);
                contentState = 'ready';
            }
        } catch {
            if (isGallery) galleryState = 'error';
            else if (current === lookup) contentState = 'error';
        }
        drawTargets();
    }
    function drawTargets() {
        const series = kind.value === 'galleries';
        const state = series ? galleryState : contentState;
        const pos = destList.scrollTop;
        const focusId = destList.contains(document.activeElement) ? document.activeElement.dataset.target : null;
        const nodes = [];
        draftBox.hidden = !series || root.dataset.drafts !== '1' || galleryState !== 'ready';
        newDraft.disabled = !selected.size || !draftTitle.value.trim();
        railInfo.textContent = series ? (selected.size ? t('Ein Klick merkt die Auswahl vor.', 'Click a destination to add it to your plan.') :
            t('Markiere zuerst die gewünschten Fotos.', 'Select photos first.')) :
            t('Hängt Fotos als Bildblöcke an den Inhalt an.', 'Appends image blocks to the content.');
        const matching = series ? galleries.filter(d => norm(d.name).includes(norm(searchTarget.value))) : posts;
        if (state === 'error') {
            const retry = btn(t('Ziele erneut laden','Reload destinations'));
            retry.onclick = () => loadTargets(kind.value);
            nodes.push(retry);
        } else if (state !== 'ready') nodes.push(create('small','',t('Ziele werden geladen …','Loading destinations …')));
        else if (!matching.length) nodes.push(create('small','',t('Keine passenden Ziele.','No matching destinations.')));
        else {
            for (const target of matching) {
                const b = btn('', 'sbi-target');
                b.dataset.target = target.id;
                const text = create('span','sbi-name',target.name);
                const info = [label(target)];
                if (series) info.push(photosText(target.existing.size));
                let present = 0;
                for (const id of selected) if (target.existing.has(id) || target.pending.has(id)) present++;
                if (present) info.push(present + t(' schon dabei',' already included'));
                text.append(create('small','',info.join(' · ')));
                if (target.thumb) b.append(photo(target));
                else {
                    const icon = create('span','dashicons dashicons-' + (series ? 'format-gallery' : 'media-document'));
                    icon.setAttribute('aria-hidden','true');
                    b.append(icon);
                }
                const num = create('span','sbi-amount',target.pending.size ? '+' + target.pending.size : '+');
                num.setAttribute('aria-hidden','true');
                b.append(text,num);
                b.classList.toggle('has-plan',target.pending.size > 0);
                b.disabled = saving || selected.size === present;
                b.onclick = () => plan([[target,selected]]);
                nodes.push(b);
            }
            if (!series && posts.length === 30) nodes.push(create('small','',t('Weitere Inhalte findest du über die Suche.', 'Search to find more content.')));
        }
        destList.replaceChildren(...nodes);
        destList.scrollTop = pos;
        if (focusId) {
            const focus = nodes.find(b => b.dataset.target === focusId);
            if (focus && !focus.disabled) focus.focus({preventScroll:true});
        }
    }
    kind.onchange = () => {
        searchTarget.value = '';
        searchTarget.placeholder = kind.value === 'galleries' ? t('Serie suchen','Find series') : t('Seite oder Beitrag suchen','Find page or post');
        searchTarget.setAttribute('aria-label', searchTarget.placeholder);
        destList.scrollTop = 0;
        clearTimeout(timer);
        if (kind.value === 'content') void loadTargets('content');
        else drawTargets();
    };
    searchTarget.oninput = () => {
        destList.scrollTop = 0;
        if (kind.value === 'galleries') return drawTargets();
        ++lookup;
        contentState = 'loading';
        clearTimeout(timer);
        drawTargets();
        timer = setTimeout(() => loadTargets('content'),250);
    };
    draftBox.ontoggle = () => {
        if (draftBox.open && !draftTitle.value) {
            draftTitle.value = (folder.value.split('/').pop() || searchTarget.value).slice(0,160);
            draftTitle.focus();
            drawTargets();
        }
    };
    draftTitle.oninput = () => { newDraft.disabled = !selected.size || !draftTitle.value.trim(); };
    draftTitle.onkeydown = e => {
        if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); newDraft.click(); }
    };
    newDraft.onclick = () => {
        const name = draftTitle.value.trim();
        if (!selected.size || !name) return;
        const existing = galleries.find(d => norm(d.name) === norm(name));
        if (existing) {
            searchTarget.value = name;
            notice.textContent = t('Diesen Titel gibt es bereits. Wähle die Serie oben oder ändere den Titel.', 'This title already exists. Choose the series above or change the title.');
            drawTargets();
            return;
        }
        const token = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
        const draft = remember({id:'draft:' + token, token, name, status:'draft', fresh:true});
        galleries.unshift(draft);
        draftBox.open = false;
        searchTarget.value = draftTitle.value = '';
        destList.scrollTop = 0;
        plan([[draft,selected]]);
    };
    function markExisting(item) {
        item.existing = galleries.filter(d => d.existing.has(item.id) && !item.saved.has(d));
    }
    function addImage(item) {
        const id = Number(item.id);
        if (!id || items.has(id)) return false;
        const folderName = item.folder || '';
        if (folderName && !dirs.has(folderName)) {
            dirs.add(folderName);
            folder.add(new Option(folderName,folderName));
            folder.hidden = false;
        }
        const stored = {...item, id, index:items.size+1, folder:folderName, pending:new Set(), saved:new Set(),
            keywords:norm([item.title,item.fileName,folderName].filter(Boolean).join(' '))};
        items.set(id,stored);
        markExisting(stored);
        controls.hidden = false;
        find('.sbi-intro').hidden = true;
        if (galleryState === 'idle') void loadTargets('galleries');
        return true;
    }
    function change(target,id,add) {
        const item = items.get(id);
        if (add) {
            item.pending.add(target);
            target.pending.add(id);
        } else {
            item.pending.delete(target);
            target.pending.delete(id);
        }
    }
    function plan(pairs) {
        const changes = [];
        for (const [target,ids] of pairs) for (const id of ids) {
            if (target.existing.has(id) || target.pending.has(id)) continue;
            change(target,id,true);
            changes.push([target,id]);
        }
        if (!changes.length) return;
        history.push({changes,add:true});
        notice.textContent = changes.length + t(' vorgemerkt',' planned') + (pairs.length === 1 ? ' · ' + pairs[0][0].name : '');
        if (!keep.checked || pairs.length > 1) {
            selected.clear();
            last = null;
            if (mobile.open) mobile.close();
        }
        redraw();
    }
    function unplan(target,ids) {
        const changes = Array.from(ids, id => [target,id]);
        for (const [,id] of changes) change(target,id,false);
        history.push({changes,add:false});
        notice.textContent = t('Aus der Planung entfernt.','Removed from plan.');
        redraw();
    }
    undo.onclick = () => {
        const step = history.pop();
        if (!step || saving) return;
        selected.clear();
        last = null;
        for (const [target,id] of step.changes) {
            change(target,id,!step.add);
            if (step.add) selected.add(id);
        }
        resetFilters();
        notice.textContent = t('Letzter Schritt zurückgenommen.','Last step undone.');
        redraw();
    };
    function byFolder() {
        const matches = new Map();
        for (const path of dirs) {
            const name = norm(path.split('/').pop());
            const targets = galleries.filter(d => d.id !== 'gallery:home' && !d.fresh && norm(d.name) === name);
            if (targets.length === 1) matches.set(path,targets[0]);
        }
        const pairs = new Map();
        for (const item of visible) {
            const target = matches.get(item.folder);
            if (!target || item.pending.size || item.saved.size || target.existing.has(item.id)) continue;
            if (!pairs.has(target)) pairs.set(target,[]);
            pairs.get(target).push(item.id);
        }
        return [...pairs];
    }
    matchFolders.onclick = () => plan(byFolder());
    function makeTile(item) {
        const card = create('li','sbi-card');
        const b = btn('', 'sbi-photo');
        const title = item.fileName || item.title;
        b.title = [title,item.folder,item.note,item.sizes].filter(Boolean).join('\n');
        b.setAttribute('aria-label',item.index + ' · ' + title);
        const frame = create('span','sbi-frame');
        const tick = create('span','sbi-mark','✓');
        tick.setAttribute('aria-hidden','true');
        frame.append(photo(item),tick,create('span','sbi-index',item.index));
        b.append(frame,create('span','sbi-caption',title));
        b.onclick = e => {
            const on = !selected.has(item.id);
            let start = visible.indexOf(item), end = start;
            if (e.shiftKey && last && visible.includes(last)) start = visible.indexOf(last);
            for (const row of visible.slice(Math.min(start,end),Math.max(start,end)+1)) {
                if (on) selected.add(row.id);
                else selected.delete(row.id);
            }
            last = item;
            notice.textContent = '';
            syncSelection();
        };
        card.append(b);
        rendered.set(item.id,b);
        if (item.existing.length) {
            const names = item.existing.map(d => d.name).join(', ');
            const already = create('small','sbi-existing',t('Bereits in ','Already in ') + names);
            already.title = names;
            card.append(already);
        }
        for (const d of item.saved) card.append(create('small','sbi-saved','✓ ' + d.name));
        for (const d of item.pending) {
            const chip = btn(d.name + ' ×','sbi-chip');
            chip.setAttribute('aria-label',t('Zuordnung entfernen','Remove assignment') + ' · ' + title + ' · ' + d.name);
            chip.onclick = () => unplan(d,[item.id]);
            card.append(chip);
        }
        return card;
    }
    function syncSelection() {
        let marked = 0;
        for (const item of visible) if (selected.has(item.id)) marked++;
        for (const [id,b] of rendered) b.setAttribute('aria-pressed',String(selected.has(id)));
        const all = marked > 0 && marked === visible.length;
        mark.textContent = all ? t('Markierung aufheben','Deselect all') :
            (visible.length === items.size ? t('Alle markieren','Select all') : t('Treffer markieren','Select results')) + ' (' + visible.length + ')';
        mark.disabled = visible.length === 0;
        clear.hidden = !selected.size || all && marked === selected.size;
        counter.textContent = selected.size + t(' markiert',' selected');
        railHeading.textContent = selected.size ? counter.textContent : t('Ziel wählen','Choose destination');
        targetButton.disabled = !selected.size;
        summary.textContent = counter.textContent + ' · ' + planned().reduce((n,d) => n + d.pending.size,0) + t(' vorgemerkt',' planned');
        if (publish) {
            publish.hidden = !selected.size && !publish.querySelector('[data-publish-result]').textContent;
            root.dispatchEvent(new Event('sb-image-selection'));
        }
        drawTargets();
    }
    function redraw() {
        if (updateFrame) cancelAnimationFrame(updateFrame);
        updateFrame = 0;
        const rows = [...items.values()];
        const test = {
            all: () => true,
            open: i => !i.pending.size && !i.saved.size,
            pending: i => i.pending.size > 0,
            saved: i => i.saved.size > 0
        };
        const before = filter.value;
        filter.replaceChildren();
        const filters = {all:t('Alle','All'), open:t('Noch offen','Unassigned'), pending:t('Vorgemerkt','Planned'), saved:t('Gespeichert','Saved')};
        for (const [id,text] of Object.entries(filters)) {
            const n = rows.filter(test[id]).length;
            if (n || id !== 'saved' || id === before) filter.add(new Option(text + ' (' + n + ')',id,false,id === before));
        }
        const q = norm(search.value);
        visible = rows.filter(item => test[filter.value](item) && (!folder.value || item.folder === folder.value) &&
            (!q || item.keywords.includes(q) || String(item.index) === q));
        const count = Math.ceil(visible.length/size);
        page = Math.min(page, Math.max(0,count-1));
        pages.hidden = count < 2;
        prev.disabled = page === 0;
        next.disabled = page+1 >= count;
        range.replaceChildren();
        for (let n=0; n<count; n++) range.add(new Option((n*size+1) + '–' + Math.min(visible.length,(n+1)*size) + ' / ' + visible.length,n,false,n===page));
        heading.textContent = photosText(items.size);
        rendered.clear();
        list.replaceChildren(...visible.slice(page*size,(page+1)*size).map(makeTile));
        empty.hidden = visible.length > 0;
        empty.textContent = filter.value === 'open' && !folder.value && !q ? t('Alle Fotos sind verteilt.','All photos have destinations.') :
            t('Keine Treffer. Prüfe deine Suche und Filter.','No matches. Check your search and filters.');
        matchFolders.hidden = !dirs.size || !byFolder().length || !!batch;
        matchFolders.title = t('Noch offene Fotos passenden Serien mit demselben Namen wie der Ordner zuordnen.', 'Match unassigned photos to series with the same name as their folder.');
        undo.hidden = !history.length;
        review.disabled = !planned().length || saving || !!batch;
        abandon.disabled = !!batch || saving;
        syncSelection();
    }
    function resetFilters() {
        filter.value = 'all';
        folder.value = search.value = '';
        page = 0;
        last = null;
    }
    function changeFilter() {
        page = 0;
        last = null;
        selected.clear();
        notice.textContent = '';
        redraw();
    }
    search.oninput = folder.onchange = filter.onchange = changeFilter;
    function turn(n) {
        page = n;
        redraw();
        if (main.getBoundingClientRect().top < 36) main.scrollIntoView({block:'start'});
    }
    range.onchange = () => turn(Number(range.value));
    prev.onclick = () => turn(page-1);
    next.onclick = () => turn(page+1);
    mark.onclick = () => {
        const all = visible.every(row => selected.has(row.id));
        for (const item of visible) {
            if (all) selected.delete(item.id);
            else selected.add(item.id);
        }
        last = null;
        syncSelection();
    };
    clear.onclick = () => { selected.clear(); last = null; syncSelection(); };
    function reviewPlan() {
        const plan = planned();
        if (!plan.length) {
            if (confirm.open) confirm.close();
            return;
        }
        const ids = new Set(plan.flatMap(d => [...d.pending]));
        reviewIntro.textContent = photosText(ids.size) + ' · ' + plan.length + (plan.length === 1 ? t(' Ziel',' destination') : t(' Ziele',' destinations')) +
            '.' + (plan.some(d => d.status === 'publish') ? t(' Bei veröffentlichten Zielen werden die Fotos sofort sichtbar.', ' Photos in published content will be visible after saving.') : '') +
            (plan.some(d => d.fresh) ? t(' Neue Serien bleiben Entwürfe.',' New series stay in draft.') : '');
        groups.replaceChildren();
        for (const target of plan) {
            const group = create('div','sbi-group'), details = create('details');
            const title = create('summary','',target.name + ' · ' + photosText(target.pending.size));
            title.append(create('small','',label(target)));
            details.append(title);
            const remove = btn(t('Entfernen','Remove'),'button-link');
            remove.setAttribute('aria-label',t('Alle Zuordnungen entfernen für ','Remove assignments for ') + target.name);
            remove.onclick = () => { unplan(target,target.pending); reviewPlan(); };
            details.ontoggle = () => {
                if (!details.open || details.childElementCount > 1) return;
                const thumbs = create('div','sbi-thumbs');
                for (const item of items.values()) if (target.pending.has(item.id)) {
                    const image = photo(item);
                    image.title = image.alt = item.fileName || item.title;
                    thumbs.append(image);
                }
                details.append(thumbs);
            };
            group.append(details,remove);
            groups.append(group);
        }
    }
    review.onclick = () => {
        if (saving || batch || !planned().length) return;
        progress.textContent = '';
        reviewPlan();
        confirm.showModal();
    };
    function changed() {
        root.dataset.reload = '1';
    }
    save.onclick = async () => {
        if (saving || batch || !planned().length) return;
        saving = true;
        groups.inert = true;
        save.disabled = back.disabled = true;
        const plan = planned();
        const total = plan.reduce((n,d) => n + d.pending.size,0);
        const errors = [];
        let completed = 0;
        history.length = 0;
        selected.clear();
        last = null;
        try {
            for (const target of plan) {
                // Commit in import order, including across page boundaries. Only remove confirmed chunks.
                const ids = [...items.keys()].filter(id => target.pending.has(id));
                for (let offset=0; offset<ids.length; offset+=100) {
                    const chunk = ids.slice(offset,offset+100);
                    progress.textContent = target.name + ' · ' + completed + ' / ' + total;
                    try {
                        const result = await request(target.fresh ? 'draft' : 'distribute', form => {
                            form.set('target', target.id);
                            form.set('status', target.status);
                            if (target.fresh) {
                                form.set('title',target.name);
                                form.set('request',target.token);
                            }
                            for (const id of chunk) form.append('ids[]',id);
                        });
                        if (target.fresh) {
                            if (!result?.target) throw new Error();
                            destinationsById.delete(target.id);
                            target.id = result.target;
                            target.fresh = false;
                            destinationsById.set(target.id,target);
                        }
                        for (const id of chunk) {
                            change(target,id,false);
                            target.existing.add(id);
                            items.get(id).saved.add(target);
                        }
                        changed();
                        completed += chunk.length;
                    } catch (error) {
                        errors.push(target.name + ' – ' + (error.message || t('Bitte erneut versuchen.', 'Please try again.')));
                        break;
                    }
                }
            }
        } finally {
            saving = false;
            groups.inert = false;
            save.disabled = back.disabled = false;
            resetFilters();
            notice.textContent = '';
            redraw();
            const msg = completed + t(' von ', ' of ') + total + t(' Zuordnungen gespeichert.', ' assignments saved.');
            results.replaceChildren(create('strong','',msg));
            if (errors.length) {
                reviewPlan();
                progress.textContent = msg + ' ' + errors.join(' · ');
                results.append(create('span','',t('Offene Zuordnungen erneut prüfen.','Review remaining assignments.')));
            } else {
                confirm.close();
                const link = create('a','',t('Galerien öffnen','Open galleries'));
                link.href = '#photos';
                results.append(link);
                results.scrollIntoView({block:'nearest'});
            }
        }
    };
    abandon.onclick = () => {
        if (batch || saving || (planned().length && !window.confirm(t('Offene Zuordnungen verwerfen? Alle Fotos bleiben in der Mediathek.', 'Discard pending assignments? All photos stay in the Media Library.')))) return;
        if (root.dataset.reload) {
            for (const target of planned()) target.pending.clear();
            location.reload();
            return;
        }
        for (const d of planned()) d.pending.clear();
        for (const d of galleries) if (d.fresh) destinationsById.delete(d.id);
        galleries = galleries.filter(d => !d.fresh);
        items.clear();
        dirs.clear();
        history.length = 0;
        selected.clear();
        resetFilters();
        folder.length = 1;
        folder.hidden = controls.hidden = uploadSummary.hidden = errorsBox.hidden = true;
        find('.sbi-intro').hidden = false;
        list.replaceChildren();
        rendered.clear();
        results.replaceChildren();
        draftBox.open = keep.checked = false;
        draftTitle.value = searchTarget.value = status.textContent = notice.textContent = '';
        kind.value = 'galleries';
        kind.onchange();
        if (publish) publish.hidden = true;
        resetUploads();
    };
    function unfinished() { return batch || saving || planned().length || root.dataset.publishing === '1'; }
    window.addEventListener('beforeunload', e => {
        if (!unfinished()) return;
        e.preventDefault();
        e.returnValue = true;
    });
    root.addEventListener('sb-leave-import', e => {
        if (!unfinished()) return;
        e.preventDefault();
        if (batch || saving || root.dataset.publishing === '1') {
            status.textContent = t('Bitte warte, bis der Vorgang abgeschlossen ist.', 'Please wait until this finishes.');
            status.scrollIntoView({block:'nearest'});
        } else review.click();
    });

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
        } catch (reason) {
            failures.set(job.key,{file:job.file,error:reason.message || t('Upload nicht bestätigt. Bitte zuerst die Mediathek prüfen.', 'Upload not confirmed. Check the Media Library first.')});
            seen.delete(job.key);
            batch.failed.push(job.file.name);
            if (batch.auto) batch.parallel = 1;
        } finally {
            batch.active.delete(job.name);
            row.remove();
            job.done = true;
            // Add attachments to the selection in file order, even when requests finish out of order.
            while (batch.jobs[batch.displayed]?.done) {
                const finished = batch.jobs[batch.displayed++];
                if (finished.result) {
                    const path = finished.file.webkitRelativePath || '';
                    addImage({...finished.result,fileName:finished.file.name,folder:path.slice(0,Math.max(0,path.lastIndexOf('/')))});
                    if (!updateFrame) updateFrame = requestAnimationFrame(redraw);
                }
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
        status.textContent = photosText(batch.imported) + t(' hochgeladen.', ' uploaded.');
        showUploadSummary();
        uploadDetails.hidden = true;
        uploadSettings.disabled = false;
        batch = null;
        showIssues();
        redraw();
    }

    function uploadFiles(files) {
        if (!files.length || saving) return;
        const jobs = [];
        for (const file of files) {
            if (!file.size || !/\.(jpe?g|jpe|webp|png|gif|avif)$/i.test(file.name)) { skipped++; continue; }
            if (+root.dataset.limit && file.size > +root.dataset.limit) { tooLarge++; continue; }
            const key = JSON.stringify([file.webkitRelativePath || file.name,file.size,file.lastModified]);
            if (seen.has(key)) { duplicates++; continue; }
            seen.add(key);
            jobs.push({file,key,name:file.name.normalize().toLowerCase()});
        }
        showIssues();
        if (!jobs.length) return;
        resetFilters();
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
        for (const job of jobs) {
            batch.jobs.push(job);
            batch.queue.push(job);
        }
        showIssues();
        redraw();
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
        frame.on('select', () => {
            const files = frame.state().get('selection').toJSON();
            let added = 0;
            for (const item of files) {
                if (addImage({
                    id:item.id, title:item.title || item.filename || '#' + item.id,
                    fileName:item.filename, thumb:item.sizes?.thumbnail?.url || item.sizes?.medium?.url || item.url
                })) added++;
            }
            if (!batch) status.textContent = photosText(added) + t(' aus der Mediathek hinzugefügt.', ' added from the Media Library.') +
                (files.length > added ? ' ' + (files.length-added) + t(' bereits im Import.', ' already in this import.') : '');
            resetFilters();
            redraw();
        });
        frame.open();
    });

    const folderInput = find('[data-folder]'), directory = find('[data-directory]');
    find('[data-files]').onclick = () => input.click();
    directory.hidden = !('webkitdirectory' in folderInput);
    directory.onclick = () => folderInput.click();
    folderInput.onchange = () => {
        uploadFiles(Array.from(folderInput.files));
        folderInput.value = '';
    };
    const seen = new Set(), failures = new Map(), errorsBox = find('[data-upload-errors]');
    let skipped = 0, duplicates = 0, tooLarge = 0;
    function resetUploads() {
        seen.clear();
        failures.clear();
        skipped = duplicates = tooLarge = 0;
        errorsBox.replaceChildren();
    }
    function showIssues() {
        errorsBox.replaceChildren();
        errorsBox.hidden = !failures.size && !skipped && !duplicates && !tooLarge;
        if (duplicates) errorsBox.append(create('p','',duplicates + t(' in diesem Import bereits ausgewählt.', ' already selected in this import.')));
        if (skipped) errorsBox.append(create('p','',skipped + t(' übersprungen. Unterstützt werden JPEG, PNG, GIF, WebP und AVIF.', ' skipped. Supported files are JPEG, PNG, GIF, WebP and AVIF.')));
        if (tooLarge) errorsBox.append(create('p','',tooLarge + t(' über dem Upload-Limit von ', ' above the upload limit of ') + Math.round(Number(root.dataset.limit)/1048576) + ' MB.'));
        if (!failures.size) return;
        const details = create('details');
        details.append(create('summary','',failures.size + t(' Uploads fehlgeschlagen',' uploads failed')));
        for (const {file,error} of failures.values()) details.append(create('p','',file.name + ' · ' + error));
        const retry = btn(t('Fehlgeschlagene erneut hochladen','Retry failed uploads'));
        retry.disabled = !!batch;
        retry.onclick = () => {
            const files = Array.from(failures.values(),f => f.file);
            failures.clear();
            uploadFiles(files);
        };
        errorsBox.append(details,retry);
    }
    function settingsInfo() {
        const height = presetValue(find('[name="height"]')), quality = presetValue(find('[name="quality"]'));
        find('[data-settings-info]').textContent = 'WebP · ' + height + ' px · ' + t('Qualität ','Quality ') + quality;
    }
    uploadSettings.addEventListener('input',settingsInfo);
    settingsInfo();
})();

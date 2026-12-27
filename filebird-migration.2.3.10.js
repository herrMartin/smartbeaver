(() => {
    'use strict';
    const panel = document.getElementById('sb-fb');
    if (!panel) return;
    const t = window.smartbeaverFolderMigration;
    const check = panel.querySelector('[data-fb-scan]');
    const apply = panel.querySelector('[data-fb-apply]');
    const list = panel.querySelector('[data-fb-list]');
    const status = panel.querySelector('[role=status]');
    const note = panel.querySelector('[data-fb-extra]');
    const rows = new Map();
    let running = false;

    async function request(mode, id = 0, token = '') {
        const body = new URLSearchParams({action:'smartbeaver_sb_fb_gallery', nonce:panel.dataset.nonce, mode, id, token});
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(window.ajaxurl, {method:'POST', body, signal:controller.signal});
            const json = await response.json();
            if (!response.ok || !json.success || !json.data) throw new Error(t.error);
            return json.data;
        } finally {
            clearTimeout(timer);
        }
    }

    function show(row) {
        const item = document.createElement('article');
        const title = document.createElement('strong');
        title.textContent = '#' + row.id + ' · ' + (row.title || '') + ' · ' + t[row.state];
        item.append(title);
        const description = document.createElement('p');
        description.textContent = row.message || (row.count + ' ' + t.galleries + ' · ' + row.images + ' ' + t.images);
        item.append(description);
        for (const key of ['view','edit','download']) {
            if (!row[key] || !/^https?:\/\//i.test(row[key])) continue;
            const a = document.createElement('a');
            a.href = row[key];
            a.textContent = t[key];
            a.target = '_blank';
            a.rel = 'noopener';
            item.append(a);
        }
        if (row.state === 'ready' || row.state === 'converted') {
            const button = document.createElement('button');
            const undo = row.state === 'converted';
            button.className = 'button';
            button.type = 'button';
            button.disabled = true;
            button.textContent = undo ? t.restore : t.apply;
            button.addEventListener('click', () => migrate([row], undo));
            item.append(button);
        }
        list.append(item);
    }

    const ready = () => [...rows.values()].filter(r => r.state === 'ready');
    function lock() {
        running = check.disabled = true;
        apply.hidden = true;
        note.textContent = '';
        list.replaceChildren();
    }
    // A failed post does not stop the rest. Never infer clearance from a partial response.
    async function scan(failures = new Map()) {
        lock();
        rows.clear();
        let cursor = 0;
        status.textContent = t.busy;
        try {
            let more;
            do {
                const page = await request('scan', cursor);
                if (!Array.isArray(page.ids) || typeof page.more !== 'boolean' || (page.more && !page.ids.length)) throw new Error();
                more = page.more;
                for (const id of page.ids) {
                    if (!Number.isSafeInteger(id) || id <= cursor) throw new Error();
                    cursor = id;
                    status.textContent = t.busy + ' #' + id;
                    let row;
                    try {
                        row = await request('preview', id);
                        if (row.id !== id || !['ignore','ready','review','converted'].includes(row.state)) throw new Error();
                    } catch {
                        row = {id, state:'review', message:t.error};
                    }
                    if (failures.has(id)) {
                        row.state = 'review';
                        row.message = failures.get(id);
                    }
                    if (row.state !== 'ignore') rows.set(id, row);
                }
            } while (more);
            const extras = await request('external');
            if (typeof extras.found !== 'boolean') throw new Error();
            if (extras.found) note.textContent = t.external;
            const review = [...rows.values()].filter(r => r.state === 'review').length;
            const count = ready().length;
            const open = extras.found || review || count || failures.size;
            status.textContent = (open ? t.keep : t.clear) + ' ' + t.ready + ' ' + count + ' · ' +
                t.converted + ' ' + (rows.size - count - review) + ' · ' + t.review + ' ' + review;
            for (const row of rows.values()) show(row);
            apply.hidden = !count;
            list.querySelectorAll('button').forEach(button => button.disabled = false);
        } catch {
            status.textContent = t.error;
        } finally {
            running = check.disabled = false;
        }
    }

    async function migrate(selected, undo = false) {
        if (running || !selected.length || !window.confirm((undo ? t.undo : t.confirm) + ' (' + selected.length + ')')) return;
        lock();
        const failures = new Map();
        for (const [i, row] of selected.entries()) {
            status.textContent = t.saving + ' ' + (i + 1) + ' / ' + selected.length + ' · #' + row.id;
            try {
                const result = await request(undo ? 'restore' : 'apply', row.id, row.token);
                if (result.id !== row.id || (undo ? !result.restored : result.state !== 'converted')) {
                    failures.set(row.id, result.message || t.error);
                }
            } catch {
                failures.set(row.id, t.error);
            }
        }
        await scan(failures);
    }
    check.addEventListener('click', () => { if (!running) scan(); });
    apply.addEventListener('click', () => migrate(ready()));
})();

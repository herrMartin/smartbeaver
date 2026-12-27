(() => {
    'use strict';
    const root = document.getElementById('sb-dimensions-repair');
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const check = find('[data-check]'), stop = find('[data-stop]'), save = find('[data-save]');
    const results = find('[data-results]'), list = find('ul'), all = find('[data-all]');
    const status = find('[role=status]'), alert = find('[role=alert]');
    let rows = [], stopped = false, checked = 0, total = 0;
    const sum = (items, field) => items.reduce((n, item) => n + item[field], 0);
    const available = () => rows.filter(row => row.token);
    const selected = () => available().filter(row => row.checked);
    async function request(args) {
        const body = new URLSearchParams({action:'smartbeaver_sb_dimensions_repair',nonce:root.dataset.nonce,...args});
        const response = await fetch(root.dataset.url, {method:'POST',body});
        const reply = await response.json();
        if (!reply?.success) throw Error(typeof reply?.data === 'string' ? reply.data : 'Bitte neu laden und erneut prüfen.');
        return reply.data;
    }
    function busy(value) {
        check.disabled = value;
        stop.hidden = !value;
        stop.disabled = stopped = false;
        if (value) {
            alert.textContent = '';
            results.hidden = true;
        }
    }
    function selection() {
        const picked = selected(), count = available().length;
        all.checked = count > 0 && picked.length === count;
        all.indeterminate = picked.length > 0 && picked.length < count;
        all.disabled = count === 0;
        save.disabled = !picked.length;
        save.textContent = 'Bildmaße speichern (' + sum(picked,'fixed') + ')';
    }
    function preview(prefix = '') {
        const pending = sum(available(),'fixed');
        status.textContent = prefix + checked + ' Inhalte geprüft · ' + total + ' Bilder · ' +
            pending + ' ergänzbar · ' + (sum(rows,'fixed') - pending) + ' bereits hinterlegt · ' +
            sum(rows,'unresolved') + ' ohne sichere Maße';
        list.replaceChildren();
        for (const row of rows) {
            const item = document.createElement('li'), link = document.createElement('a');
            link.textContent = row.title || '#' + row.id;
            if (row.edit) { link.href = row.edit; link.target = '_blank'; link.rel = 'noopener'; }
            if (row.token) {
                const box = document.createElement('input');
                box.type = 'checkbox';
                box.checked = row.checked;
                box.setAttribute('aria-label', link.textContent + ' auswählen');
                box.onchange = () => { row.checked = box.checked; selection(); };
                item.append(box, ' ');
            }
            item.append(link);
            if (row.fixed) item.append(' · ' + row.fixed + (row.token ? ' ergänzbar' : ' hinterlegt'));
            if (row.unresolved) item.append(' · ' + row.unresolved + ' ohne sichere Maße');
            list.append(item);
        }
        selection();
        results.hidden = !rows.length;
    }
    all.onchange = () => { available().forEach(row => row.checked = all.checked); preview(); };
    stop.onclick = () => { stopped = stop.disabled = true; };
    check.onclick = async () => {
        busy(true);
        checked = total = 0;
        const found = new Map();
        try {
            for (let page = 1; ; page++) {
                status.textContent = 'Prüfe Seiten und Beiträge … ' + checked + ' geprüft';
                const data = await request({mode:'scan',page});
                checked += data.checked;
                total += data.total;
                data.rows.forEach(row => found.set(row.id, {...row,checked:true}));
                if (stopped) { status.textContent = 'Prüfung angehalten. Nichts gespeichert.'; return; }
                if (!data.more) break;
            }
            rows = [...found.values()];
            preview();
        } catch (e) {
            status.textContent = 'Prüfung unvollständig. Nichts gespeichert.';
            alert.textContent = e.message;
        } finally { busy(false); }
    };
    save.onclick = async () => {
        const batch = selected();
        if (!batch.length || !window.confirm('Bildmaße für ' + sum(batch,'fixed') +
            ' Bilder in ' + batch.length + ' ausgewählten Inhalten hinterlegen? Die gespeicherten Blöcke bleiben unverändert.')) return;
        busy(true);
        let done = 0;
        for (const row of batch) {
            if (stopped) break;
            const name = row.title || '#' + row.id;
            status.textContent = 'Speichere ' + (done+1) + ' von ' + batch.length + ' · ' + name;
            try {
                await request({mode:'save',confirm:1,id:row.id,token:row.token});
                row.token = '';
                done++;
            } catch (e) {
                alert.textContent = name + ' – ' + e.message;
                break;
            }
        }
        busy(false);
        preview(done + ' von ' + batch.length + ' Inhalten gespeichert. ');
    };
})();

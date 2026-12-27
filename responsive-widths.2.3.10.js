(() => {
    'use strict';
    document.querySelectorAll('[data-width-audit]').forEach(init);
    function init(root) {
    const t=(de,en)=>root.closest('[lang]')?.lang==='en'?en:de;
    const get = selector => root.querySelector(selector);
    const width=get('[data-width-choice]');
    const scope = get('[data-scope]'), search = get('[data-search]'), list = get('ul');
    const check = get('[data-scan]'), stop = get('[data-cancel]'), create = get('[data-create-widths]');
    const all = get('[data-select]'), status = get('[role=status]'), alert = get('[role=alert]');
    let cancelled = false, running = false, rows = [];
    async function request(values) {
        const response = await fetch(root.dataset.endpoint, {method:'POST', credentials:'same-origin',
            body:new URLSearchParams({action:'smartbeaver_sb_responsive', nonce:root.dataset.nonce, width:width?.value||'', ...values})});
        const result = await response.json();
        if (!result.success) throw new Error(result.data || 'Bitte die Seite neu laden.');
        return result.data;
    }
    function refresh() {
        const available = rows.filter(r=>!r.done);
        const selected = available.filter(r=>r.box.checked);
        all.checked = selected.length > 0 && selected.length === available.length;
        all.indeterminate = selected.length > 0 && !all.checked;
        create.disabled = running || !selected.length;
        create.textContent = t('Fehlende Größen erstellen (','Generate missing sizes (') + selected.reduce((n,r)=>n+r.widths.length,0) + ')';
        const counts=new Map();
        for(const row of available)for(const w of row.widths)counts.set(w,(counts.get(w)||0)+1);
        get('[data-gaps]').textContent=counts.size?t('Fehlende Kopien je Breite · ','Missing copies by width · ')+[...counts].sort((a,b)=>a[0]-b[0]).map(([w,n])=>w+' px × '+n).join('   ·   '):'';
        get('[data-list]').hidden = !rows.length;
    }
    function busy(value) {
        running = value;
        cancelled = false;
        check.disabled = all.disabled = scope.disabled = search.disabled = value;
        if(width)width.disabled=value;
        stop.hidden = !value;
        rows.forEach(r=>r.box.disabled = value || !!r.done);
        refresh();
    }
    function reset() {
        list.replaceChildren(); rows = [];
        status.textContent = alert.textContent = '';
        search.hidden = scope.value !== 'search';
        refresh();
    }
    stop.onclick = () => {cancelled = true; status.textContent = t('Hält nach diesem Schritt an …','Stopping after this step …');};
    if(width)width.onchange=reset;
    scope.onchange = search.oninput = reset;
    all.onchange = () => {rows.forEach(r=>r.box.checked = !r.done && all.checked);refresh();};
    list.onchange = refresh;
    check.onclick = async () => {
        reset(); busy(true);
        let checked = 0, page = 1, skipped=0;
        const problems=[];
        try {
            do {
                status.textContent = checked + t(' Medien geprüft …',' items checked …');
                const data = await request({mode:'scan',scope:scope.value,search:search.value,page:page++});
                skipped+=data.skipped||0;
                problems.push(...(data.problem_ids||[]).slice(0,10-problems.length));
                for(const row of data.rows){
                    const item = document.createElement('li'), label = document.createElement('label');
                    row.box = document.createElement('input'); row.box.type = 'checkbox'; row.box.disabled = true;
                    label.append(row.box,' ' + row.name + ' · ' + row.widths.join(', ') + ' px');
                    item.append(label);list.append(item);rows.push(row);
                }
                checked += data.checked;
                if (!data.more) break;
            } while(!cancelled);
            status.textContent = (cancelled?t('Angehalten. ','Stopped. '):'') + checked + t(' Medien geprüft. Mit fehlenden Größen · ',' items checked. Missing widths on · ') + rows.length + t('. Keine Dateien geändert.','. No files changed.');
            if(!checked&&scope.value==='home')status.textContent+=t(' Keine lokalen Startseitenbilder erkannt. Probiere die Mediathek.',' No local homepage images detected. Try the media library.');
            if(skipped)status.textContent+=t(' Übersprungen wegen Quelldatei oder Metadaten · ',' Skipped due to file or metadata issues · ')+skipped+
                ' ('+problems.map(id=>'#'+id).join(', ')+(skipped>10?' …':'')+t('). Unter „Cache & Mediathek“ prüfen.','). Check Cache & media library.');
        } catch(e) {alert.textContent = e.message;status.textContent = t('Prüfung unterbrochen.','Check interrupted.');}
        finally {busy(false);}
    };
    create.onclick = async () => {
        const selected = rows.filter(r=>!r.done && r.box.checked);
        if (!selected.length || !confirm(t('Fehlende Bilddateien für ','Generate missing copies for ') + selected.length + t(' ausgewählte Medien erstellen? Originale bleiben erhalten.',' selected items? Originals will be preserved.')))return;
        busy(true);alert.textContent = '';
        let count = 0, made = 0;
        try {
            for(const row of selected) {
                if(cancelled)break;
                status.textContent = (count+1) + t(' von ',' of ') + selected.length + ' · ' + row.name;
                try {
                    const data = await request({mode:'create',confirm:1,id:row.id,token:row.token});
                    made += data.made;row.done = true;row.box.checked = false;row.box.parentNode.append(' ✓');
                } catch(e) {alert.append(row.name + ' – ' + e.message + ' ');}
                count++;
            }
            status.textContent = (cancelled?t('Angehalten. ','Stopped. '):'') + made + t(' Bildgrößen erstellt. Nach Bedarf den Seiten- und CDN-Cache leeren.',' sizes generated. Clear the page and CDN cache if needed.');
        } finally {busy(false);}
    };
    reset();
    }
})();

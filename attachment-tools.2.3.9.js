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

// This editor operates on the last saved attachment. Keep WordPress's own edit form intact.
(() => {
    const root = document.getElementById('sb-attachment-tools');
    const launch = root?.querySelector('[data-edit-photo]');
    if (!launch || !window.HTMLDialogElement) return;
    const d = launch.dataset, id = d.editPhoto;
    let W = +d.width, H = +d.height;
    const lang = root.lang;
    const t = (de, en) => lang === 'en' ? en : de;
    const fmt = value => value === 'webp' ? 'WebP' : value.toUpperCase();
    const types = d.types.split(',');
    const entry = launch.cloneNode(true);
    entry.classList.add('sb-photo-launch');
    entry.textContent = 'SmartBeaver · ' + launch.textContent;
    const native = document.getElementById('imgedit-open-btn-' + id);
    if (native) native.before(entry);
    const wpEditor = document.getElementById('image-editor-' + id);
    if (native && wpEditor) {
        const position = () => {
            if (wpEditor.getClientRects().length) wpEditor.before(entry);
            else native.before(entry);
        };
        new MutationObserver(position).observe(wpEditor,{attributes:true,attributeFilter:['style','hidden','class']});
        position();
    }
    const dialog = document.createElement('dialog');
    dialog.id = 'sb-photo-editor';
    dialog.lang = lang;
    dialog.setAttribute('aria-labelledby', 'sb-photo-title');
    dialog.innerHTML = `
      <header><div><h2 id="sb-photo-title">${t('Zuschneiden & umwandeln','Crop & convert')}</h2>
        <span data-original></span></div>
        <div class="sb-crop-actions">
          <button type="button" data-undo title="${t('Rückgängig','Undo')}"><span class="dashicons dashicons-undo"></span></button>
          <button type="button" data-redo title="${t('Wiederholen','Redo')}"><span class="dashicons dashicons-redo"></span></button>
          <button type="button" data-reset>${t('Zurücksetzen','Reset')}</button>
          <button type="button" data-close title="${t('Schließen','Close')}"><span class="dashicons dashicons-no-alt"></span></button>
        </div>
      </header>
      <div class="sb-edit-layout">
        <div class="sb-crop-work">
          <div class="sb-crop-surface">
            <div class="sb-crop-photo">
              <img draggable="false" alt="${t('Gespeichertes Bild','Saved image')}">
              <div class="sb-crop-area" tabindex="0" role="group" aria-describedby="sb-move-help" aria-label="${t('Bildausschnitt','Crop selection')}"></div>
            </div>
          </div>
          <p id="sb-move-help">${t('Zum Verschieben ziehen oder Pfeiltasten nutzen. An den Ecken die Größe ändern.','Drag or use arrow keys to move. Resize from the corners.')}</p>
        </div>
        <aside>
          <div class="sb-crop-summary"><canvas width="144" height="108" role="img" aria-label="${t('Vorschau','Preview')}"></canvas>
            <div>${t('Ausschnitt','Selection')}<strong data-result></strong></div></div>
          <h3>${t('Seitenverhältnis','Aspect ratio')}</h3>
          <div class="sb-ratios"></div>
          <div class="sb-numrow">
            <label>${t('Breite','Width')}<input type="number" min="1" data-key="2"></label>
            <label>${t('Höhe','Height')}<input type="number" min="1" data-key="3"></label>
          </div>
          <details><summary>${t('Position in Pixeln','Position in pixels')}</summary>
          <div class="sb-numrow">
            <label>${t('Von links','From left')}<input type="number" min="0" data-key="0"></label>
            <label>${t('Von oben','From top')}<input type="number" min="0" data-key="1"></label>
          </div></details>
          <h3>${t('Dateiformat','File format')}</h3><div class="sb-formats"></div>
          <p data-support></p>
          <label data-quality>${t('Qualität','Quality')} <output></output><input type="range" min="1" max="100"></label>
          <p data-note></p>
        </aside>
      </div>
      <footer>
        <div role="status" data-message></div>
        <div class="sb-crop-actions"><button type="button" data-dismiss>${t('Abbrechen','Cancel')}</button>
          <button type="button" data-apply></button></div>
      </footer>`;
    document.body.append(dialog);
    const find = sel => dialog.querySelector(sel);
    const img = find('img'), surface = find('.sb-crop-surface'), photo = find('.sb-crop-photo');
    const box = find('.sb-crop-area'), preview = find('canvas'), message = find('[data-message]');
    const quality = find('input[type=range]'), submit = find('[data-apply]');
    const keys = [...dialog.querySelectorAll('[data-key]')];
    const clamp = (n, min, max) => Math.min(max, Math.max(min, Math.round(n)));
    const full = [0,0,W,H];
    const undo = [], redo = [];
    let rect = full, aspect = 0, format = d.format, drag = null, ready = false, busy = false, done = false;
    const dirty = () => rect.some((n,i) => n !== full[i]);
    const snapshot = () => [aspect, ...rect];
    function remember(old) {
        if (String(old) === String(snapshot())) return;
        undo.push(old);
        if (undo.length > 60) undo.shift();
        redo.length = 0;
    }
    function step(from, to) {
        if (!from.length) return;
        to.push(snapshot());
        [aspect,...rect] = from.pop();
        render();
    }
    function sizeFrom(width,height,maxW,maxH,byHeight=false) {
        if (!aspect) return [clamp(width,1,maxW),clamp(height,1,maxH)];
        const w = Math.min(maxW,maxH*aspect,Math.max(1,byHeight ? height*aspect : width));
        return [clamp(w,1,maxW),clamp(w/aspect,1,maxH)];
    }
    function place(x,y,w,h) {
        rect = [clamp(x,0,W-w),clamp(y,0,H-h),w,h];
    }
    function change(fn) {
        const old = snapshot();
        fn();
        remember(old);
        render();
    }
    function buttons(sel,items,onClick) {
        return items.map(([name,value]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = name;
            b.addEventListener('click', () => onClick(value));
            find(sel).append(b);
            return [b,value];
        });
    }
    const ratios = buttons('.sb-ratios', [[t('Frei','Free'),0],['1:1',1],['4:3',4/3],['3:2',1.5],['16:9',16/9],['4:5',.8],['2:3',2/3],['9:16',9/16]], value => change(() => {
        aspect = value;
        if (!aspect) return;
        const [w,h] = sizeFrom(W,H,W,H);
        place(rect[0]+(rect[2]-w)/2,rect[1]+(rect[3]-h)/2,w,h);
    }));
    const formatButtons = values => buttons('.sb-formats', values.map(v=>[fmt(v),v]), value => {
        format = value;
        render();
    });
    let formats = formatButtons(types);
    quality.value = d.quality;
    quality.addEventListener('input', () => {find('output').value = quality.value});
    function render() {
        const [x,y,w,h] = rect;
        const convert = format !== d.format;
        const label = w+' × '+h+' px';
        find('[data-result]').textContent = label;
        box.setAttribute('aria-label', label+' · X '+x+' · Y '+y);
        Object.assign(box.style,{left:100*x/W+'%',top:100*y/H+'%',width:100*w/W+'%',height:100*h/H+'%'});
        for (const field of keys) {
            const i = +field.dataset.key;
            field.max = [W-w,H-h,W,H][i];
            field.value = rect[i];
        }
        for (const [b,v] of ratios) b.setAttribute('aria-pressed',String(v===aspect));
        for (const [b,v] of formats) b.setAttribute('aria-pressed',String(v===format));
        find('[data-undo]').disabled = !undo.length;
        find('[data-redo]').disabled = !redo.length;
        find('[data-reset]').disabled = !dirty() && !aspect;
        find('[data-quality]').hidden = format === 'png';
        find('output').value = quality.value;
        find('[data-note]').textContent = convert ?
            t('Die bisherigen Dateien werden nach der Prüfung gelöscht. Die Medien-ID bleibt erhalten.','Previous files are deleted after verification. The media ID stays the same.') :
            t('Beim reinen Zuschnitt bleibt das bisherige Bild zur Wiederherstellung erhalten.','Cropping alone keeps the previous image for recovery.');
        submit.textContent = convert ? t('Durch ','Replace with ')+fmt(format)+t(' ersetzen','') : t('Zuschnitt speichern','Save crop');
        submit.disabled = !ready || busy || (!convert && !dirty());
        if (!ready) return;
        const scale = Math.min(164/w,114/h);
        preview.width = Math.max(1,Math.round(w*scale));
        preview.height = Math.max(1,Math.round(h*scale));
        preview.getContext('2d').drawImage(img,x,y,w,h,0,0,preview.width,preview.height);
    }
    function fit() {
        const scale = Math.min((surface.clientWidth-34)/W,(surface.clientHeight-34)/H);
        photo.style.width = W*scale+'px';
        photo.style.height = H*scale+'px';
    }
    new ResizeObserver(fit).observe(surface);
    for (const field of keys) {
        field.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();field.blur()}});
        field.addEventListener('change',()=>change(()=>{
            const i = +field.dataset.key, n = field.valueAsNumber;
            if (!Number.isFinite(n)) return;
            let [x,y,w,h] = rect;
            if (i===0) x=n;
            if (i===1) y=n;
            if (i>1) [w,h]=sizeFrom(i===2?n:w,i===3?n:h,W,H,i===3);
            place(x,y,w,h);
        }));
    }
    for (const direction of ['nw','n','ne','e','se','s','sw','w']) {
        const handle = document.createElement('i');
        handle.dataset.edge = direction;
        box.append(handle);
    }
    box.addEventListener('pointerdown', e => {
        if (!ready||drag||e.button!==0) return;
        e.preventDefault();
        box.focus({preventScroll:true});
        box.setPointerCapture(e.pointerId);
        drag={id:e.pointerId,x:e.clientX,y:e.clientY,old:snapshot(),edge:e.target.dataset.edge || '',bounds:img.getBoundingClientRect()};
    });
    box.addEventListener('pointermove',e=>{
        if (!drag||drag.id!==e.pointerId) return;
        const {old:[,x,y,w,h],edge,bounds}=drag;
        const dx=(e.clientX-drag.x)*W/bounds.width, dy=(e.clientY-drag.y)*H/bounds.height;
        if (!edge) place(x+dx,y+dy,w,h);
        else {
            const left=edge.includes('w'),top=edge.includes('n');
            const horizontal=left||edge.includes('e'),vertical=top||edge.includes('s');
            const dw=horizontal?(left?-dx:dx):0,dh=vertical?(top?-dy:dy):0;
            const [nw,nh]=sizeFrom(w+dw,h+dh,left?x+w:W-x,top?y+h:H-y,!horizontal||(vertical&&Math.abs(dh)>Math.abs(dw)/aspect));
            place(left?x+w-nw:x,top?y+h-nh:y,nw,nh);
        }
        render();
    });
    box.addEventListener('lostpointercapture',()=>{
        if (!drag) return;
        remember(drag.old);
        drag=null;
        render();
    });
    box.addEventListener('keydown',e=>{
        const arrows = {ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]};
        if (!Object.hasOwn(arrows,e.key)) return;
        e.preventDefault();
        const [dx,dy]=arrows[e.key], n=e.shiftKey?10:1;
        change(()=>place(rect[0]+dx*n,rect[1]+dy*n,rect[2],rect[3]));
    });
    find('[data-reset]').onclick=()=>change(()=>{aspect=0;rect=full});
    find('[data-undo]').onclick=()=>step(undo,redo);
    find('[data-redo]').onclick=()=>step(redo,undo);
    find('[data-close]').onclick=find('[data-dismiss]').onclick=()=>{if(!busy)dialog.close()};
    dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault()});
    const loadError=()=>{message.textContent=t('Das Original konnte nicht in der erwarteten Größe geladen werden. Bitte die Seite neu laden.','The original could not be loaded at its expected dimensions. Reload this page.')};
    img.onerror=loadError;
    img.onload=()=>{
        if (img.naturalWidth!==W||img.naturalHeight!==H) return loadError();
        ready=true;
        message.textContent='';
        fit();render();
    };
    function refreshFields(data) {
        const thumb=document.querySelector('#thumbnail-head-'+id+' img');
        if (thumb && thumb.src!==data.url) {
            thumb.removeAttribute('srcset');
            thumb.src=data.url;
        }
        const url=document.getElementById('attachment_url');
        if (url) url.value=data.url;
        const download=document.querySelector('.misc-pub-download a');
        if (download) download.href=data.url;
        const row=document.querySelector('.misc-pub-original-image');
        if (row && !data.original) row.remove();
        if (row && data.original) {
            const link=row.querySelector('a');
            if (link) {
                link.href=data.original.url;
                (link.querySelector('strong')||link).textContent=data.original.name;
            }
        }
        for (const [sel,value] of [['.misc-pub-filename strong',data.filename],['.misc-pub-filetype strong',fmt(data.mime.slice(6))],
            ['.misc-pub-filesize strong',data.filesize],['#media-dims-'+id,data.width+' × '+data.height+' px']]) {
            const field=document.querySelector(sel);
            if (field && value) field.textContent=value;
        }
    }
    function sync(data) {
        refreshFields(data);
        format=data.mime.slice(6);
        Object.assign(d,{url:data.url,stamp:data.stamp,format,filesize:data.filesize});
        W=data.width;H=data.height;
        full.splice(2,2,W,H);
        find('.sb-formats').replaceChildren();
        formats=formatButtons(data.types);
    }
    async function send(body) {
        for (let attempt=0;attempt<4;attempt++) {
            const response=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body});
            const result=await response.json();
            if (response.ok && result.success && result.data?.mime && result.data.url) return result.data;
            // Only retry an explicit pre-commit conflict. Never replay a timeout or unknown response.
            if (response.status===409 && (result.data?.retry || result.data==='busy')) {
                if (result.data.retry) body.set('stable',result.data.retry);
                if (attempt===3) break;
                message.textContent=t('Bild wird noch bearbeitet. SmartBeaver prüft es erneut …','Image processing in progress. Checking again …');
                await new Promise(resolve=>setTimeout(resolve,700*(attempt+1)));
                continue;
            }
            message.textContent=Object.hasOwn(errors,result.data)?errors[result.data]:t('Bild konnte nicht verarbeitet werden. Bitte die Mediathek prüfen.','Could not process this image. Check the media library.');
            return null;
        }
        message.textContent=t('Bilddaten noch unvollständig oder in Bearbeitung. Bitte den Gesundheitscheck starten.','Image data is incomplete or still changing. Run the health check.');
        return null;
    }
    async function open() {
        if (done || busy) return;
        if (wpEditor?.getClientRects().length) {
            const cancel=wpEditor.querySelector('.imgedit-cancel-btn');
            if (!cancel || wpEditor.querySelector('.imgedit-submit-btn:enabled') || !window.confirm(t(
                'WordPress-Editor schließen und das zuletzt gespeicherte Bild in SmartBeaver öffnen? Eine noch nicht angewendete Auswahl geht verloren.',
                'Close the WordPress editor and open the last saved image in SmartBeaver? An unapplied selection will be lost.'
            ))) {
                if (!cancel || wpEditor.querySelector('.imgedit-submit-btn:enabled')) window.alert(t(
                    'Bitte zuerst die WordPress-Bearbeitung speichern oder abbrechen.',
                    'Save or cancel the WordPress edits first.'
                ));
                return;
            }
            cancel.click();
        }
        busy=true;
        ready=false;
        img.removeAttribute('src');
        find('.sb-edit-layout').inert=true;
        submit.disabled=true;
        message.textContent=t('Bild und Dateityp werden geprüft …','Checking the image and file type …');
        dialog.showModal();
        try {
            const data=await send(new URLSearchParams({action:'sb_prepare_photo',id,nonce:d.nonce}));
            if (!data) return;
            sync(data);
            aspect=0;rect=full;
            undo.length=redo.length=0;
            quality.value=d.quality;
            const missing=['webp','avif'].filter(v=>!formats.some(([,type])=>v===type)).map(fmt);
            const hints=[];
            if (data.corrected) hints.push(t('Dateityp berichtigt.','File type corrected.'));
            if (data.optimizers?.direct?.length) hints.push(t('Vorübergehende Ausnahme für dieses Bild','Temporary exclusion for this image')+' · '+data.optimizers.direct.join(', '));
            if (missing.length) hints.push(missing.join(', ')+t(' auf diesem Server nicht verfügbar.',' unavailable on this server.'));
            find('[data-support]').textContent=hints.join(' ');
            find('[data-original]').textContent=[fmt(d.format), W+' × '+H+' px', d.filesize].join('  ·  ');
            message.textContent=t('Bild wird geladen …','Loading image …');
            fit();
            img.src=d.url;
        } catch {
            message.textContent=t('Die Bilddaten konnten nicht geprüft werden. Bitte erneut öffnen.','Could not verify the image. Please reopen it.');
        } finally {
            busy=false;
            find('.sb-edit-layout').inert=false;
            render();
        }
    }
    entry.onclick=launch.onclick=open;
    const errors={
        alpha:t('Der Server konnte die Transparenz nicht erhalten. Das Original bleibt erhalten.','The server could not preserve transparency. The original is unchanged.'),
        shared:t('Eine weitere Medien-ID benutzt dieselbe Datei. Bitte zuerst die Zuordnung prüfen.','Another attachment uses this file. Check its assignment first.'),
        changed:t('Das Bild hat sich geändert. SmartBeaver konnte das ursprüngliche Motiv nicht sicher bestätigen. Bitte den Editor erneut öffnen.','The image changed and SmartBeaver could not verify the original. Reopen the editor to review it.'),
        sizeDecode:t('Der Server konnte die Bildversionen nicht sicher vergleichen. Bitte den Editor erneut öffnen.','The server could not compare the two versions safely. Reopen the editor to review the image.'),
        busy:t('Das Bild wird gerade bearbeitet. Bitte später erneut versuchen.','This image is busy. Please retry later.'),
        animated:t('Animierte Bilder bleiben im Originalformat.','Animated images keep their original format.'),
        memory:t('Der Arbeitsspeicher reicht für dieses Bild nicht aus.','This image needs more server memory.'),
        color_profile:t('Das Farbprofil lässt sich nicht sicher übernehmen.','The color profile cannot be preserved safely.'),
        rotation:t('Bitte die Bildausrichtung zuerst in WordPress speichern.','Save the image orientation in WordPress first.'),
        metadata:t('Bitte die Zuordnung und fehlende Größen im Gesundheitscheck prüfen.','Check file assignments and missing sizes in the health check.'),
        resize:t('Eine benötigte Bildgröße konnte nicht erstellt werden.','A required size could not be generated.'),
        write:t('Speicherplatz und Schreibrechte des Upload-Ordners prüfen.','Check free space and upload folder permissions.')
    };
    submit.onclick=async()=>{
        if (submit.disabled || busy) return;
        const convert=format!==d.format;
        if (convert && !window.confirm(fmt(d.format)+' → '+fmt(format)+' · '+rect[2]+' × '+rect[3]+' px\n\n'+
            t('Gespeichertes Bild ersetzen und bisherige Dateien einschließlich aller Größen dauerhaft löschen? Zurücksetzen ist danach nicht möglich. Direkte Dateilinks außerhalb von WordPress können sich ändern.',
              'Replace the saved image and permanently delete the previous files including all sizes? This cannot be undone. Direct links outside WordPress may change.'))) return;
        busy=true;
        const controls=[...dialog.querySelectorAll('input,button')];
        controls.forEach(b=>b.disabled=true);
        find('.sb-edit-layout').inert=true;
        message.textContent=t('Bildgrößen werden erstellt und geprüft …','Generating and checking sizes …');
        try {
            const body=new URLSearchParams({action:'sb_replace_photo',id,nonce:d.nonce,stamp:d.stamp,format,
                quality:quality.value,crop:JSON.stringify(dirty()?rect:null),confirm:convert?'replace':'crop'});
            const data=await send(body);
            if (!data) return;
            done=true;
            const previous=d.filesize;
            sync(data);
            const status=root.querySelector('[data-photo-status]');
            status.textContent=fmt(format)+' · '+data.width+' × '+data.height+' px · '+previous+' → '+data.filesize+
                (data.reused?t(' · Zielformat bereits vorhanden. Keine erneute Komprimierung.',' · Target format already available. No further compression.'):
                ' · '+data.sizes+t(' Bildgrößen erstellt. ',' sizes created. '))+
                (data.resumed&&!data.reused?t('Nach externer Optimierung fortgesetzt. Vorherige Dateien behalten. ','Resumed after external optimization. Previous files kept. '):'')+
                (data.left?data.left+t(' alte Dateien konnten nicht gelöscht werden.',' old files could not be removed.'):'');
            dialog.close();
            if (data.stamp && data.types?.length) {
                d.quality=quality.value;
                ready=false;
                done=false;
            } else {
                launch.disabled=entry.disabled=true;
            }
            status.tabIndex=-1;
            status.focus();
        } catch {
            message.textContent=t('Keine eindeutige Antwort. Vor einem neuen Versuch den Medieneintrag neu laden.','Unclear response. Reload this attachment before retrying.');
            ready=false;
        } finally {
            busy=false;
            controls.forEach(b=>b.disabled=false);
            find('.sb-edit-layout').inert=false;
            if (!done) render();
        }
    };
})();

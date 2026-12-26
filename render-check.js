(()=>{
'use strict';
const root=document.querySelector('#sb-rendering');
if(!root)return;
const tr=(de,en)=>root.closest('[lang]')?.lang==='en'?en:de;
const get=q=>root.querySelector(q),fields=[...root.querySelectorAll('[data-config] input,[data-config] select')];
const report=get('[data-report]'),frame=get('[data-frame]'),status=get('[role=status]'),error=get('[role=alert]');
const el=(tag,text='')=>{const node=document.createElement(tag);node.textContent=text;return node;};
const ms=n=>n>0?Math.round(n)+' ms':'–';
const file=url=>{try{return new URL(url).pathname.split('/').pop()||'/';}catch{return tr('Unbekannt','Unknown');}};
// Probe the unmodified preview only. Unknown rules and expensive sheets are
// inconclusive. A negative match is a test candidate, never proof of non-use.
function firstScreen(win,node){
    if(!node.sheet)return 'unknown';
    const doc=win.document;
    let remaining=240,checks=800,matched=false;
    function inspect(rules){
        for(const rule of rules){
            if(--remaining<0)return 'unknown';
            if(rule.type===4){
                if(win.matchMedia(rule.conditionText).matches){
                    const result=inspect(rule.cssRules);
                    if(result)return result;
                }
                continue;
            }
            if(rule.type!==1||rule.cssRules?.length||/::|:(?:before|after|hover|focus|active|visited|target)\b/i.test(rule.selectorText))return 'unknown';
            for(const elem of doc.querySelectorAll(rule.selectorText)){
                if(--checks<0)return 'unknown';
                const r=elem.getBoundingClientRect();
                if(r.width<=0||r.height<=0)continue;
                matched=true;
                if(r.bottom>0&&r.top<win.innerHeight&&r.right>0&&r.left<win.innerWidth)return 'visible';
            }
        }
    }
    try{return inspect(node.sheet.cssRules)||(matched?'later':'unused');}catch{return 'unknown';}
}
function methodHint(win,d,node,mode){
    if(!node||![tr('Blockierend','Blocking'),tr('Unbekannt','Unknown')].includes(mode))return {};
    const url=node.href||node.src;
    if(!url||['integrity','nonce','crossorigin','onload','disabled','title'].some(k=>node.hasAttribute(k)))return {};
    try{if(new URL(url,win.location.href).origin!==win.location.origin)return {};}
    catch{return {};}
    if(d.type==='js'){
        if(!d.can_defer||node.tagName!=='SCRIPT'||node.async||node.defer||node.type==='module'||!win.document.head.contains(node))return {};
        return {methods:['defer'],note:tr('Eigenständiges Skript im Seitenkopf. Funktion nach dem Laden prüfen.','Independent head script. Test its behavior after loading.')};
    }
    if(node.tagName!=='LINK'||node.rel!=='stylesheet'||!['','all'].includes(node.media)||(!d.can_inline&&!d.can_async))return {};
    const screen=d.can_async?firstScreen(win,node):'unknown';
    const methods=[];
    if(d.can_async&&['later','unused'].includes(screen))methods.push('async');
    if(d.can_inline)methods.push('inline');
    const note={visible:tr('Trifft sichtbare Elemente. Sofort laden.','Matches visible content. Load immediately.'),later:tr('Treffer erst unterhalb des sichtbaren Bereichs. Beim Scrollen prüfen.','Only matches below the fold. Check scrolling.'),
        unused:tr('Kein sichtbarer Treffer. Auch nach Interaktion prüfen.','No visible match. Test interactions as well.'),unknown:tr('Sichtbarkeit oder Abhängigkeiten unklar. Sofort laden.','Visibility or dependencies unclear. Load immediately.')}[screen];
    return {methods,note};
}
function table(labels,rows){
    const container=el('div'),table=el('table');container.style.overflowX='auto';
    table.className='widefat striped';table.style.cssText='width:100%;table-layout:auto;overflow-wrap:anywhere';
    const head=table.createTHead().insertRow();
    labels.forEach(label=>head.append(el('th',label)));
    const body=table.createTBody();
    for(const row of rows){const tr=body.insertRow();row.forEach(text=>tr.insertCell().textContent=text);}
    container.append(table);return container;
}
function read(win){
    const doc=win.document,trace=doc.querySelector('#sb-render-trace');
    if(!trace)throw Error(tr('Keine Vorschau-Daten. Anmeldung, Seitencache oder Einbettung prüfen.','No preview data. Check your sign-in, caching and embedded page settings.'));
    const deps=JSON.parse(trace.textContent);
    const entries=win.performance.getEntriesByType('resource');
    const timings=new Map(entries.map(r=>[r.name,r]));
    const nav=win.performance.getEntriesByType('navigation')[0];
    const assets=new Map(),edges=new Map();
    const add=(parent,child)=>{
        if(parent===child)return;
        if(!edges.has(parent))edges.set(parent,new Set());
        edges.get(parent).add(child);
    };
    for(const d of deps){
        const id=d.name+'-'+d.type,node=doc.getElementById(id);
        const url=node?.href||node?.src||'';
        const timing=timings.get(url);
        const mode=node?.hasAttribute('data-sb-async')?tr('Asynchron','Asynchronous'):node?.hasAttribute('data-sb-inline')?tr('Eingebettet','Inline'):
            node?.defer?'Defer':node?.async?'Async':timing?.renderBlockingStatus==='blocking'?tr('Blockierend','Blocking'):
            d.alias?tr('Gruppe','Group'):!url?'–':timing?.renderBlockingStatus==='non-blocking'?tr('Nicht blockierend','Non-blocking'):tr('Unbekannt','Unknown');
        assets.set(id,{...d,id,url,mode,end:timing?.responseEnd||0,bytes:timing?.transferSize||0,...methodHint(win,d,node,mode)});
        for(const parent of d.deps)add(parent+'-'+d.type,id);
    }
    const parents=new Map();
    for(const sheet of doc.styleSheets){
        try{
            for(const rule of sheet.cssRules){
                if(rule.type!==5&&rule.type!==3)continue;
                for(const match of rule.cssText.matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)){
                    const href=new URL(match[1],sheet.href||doc.baseURI).href;
                    parents.set(href,sheet.ownerNode?.id||'');
                }
            }
        }catch{/* External stylesheets may not permit CSSOM access. */}
    }
    const known=new Set([...assets.values()].map(a=>a.url));
    for(const r of entries){
        if(known.has(r.name)||!/^https?:/.test(r.name))continue;
        if(!/\.(woff2?|ttf|css|js)(\?|$)/i.test(r.name)&&!['fetch','xmlhttprequest','script','css','link'].includes(r.initiatorType))continue;
        const id='resource-'+assets.size;
        const parent=parents.get(r.name);
        assets.set(id,{id,name:file(r.name),url:r.name,type:r.initiatorType,mode:r.renderBlockingStatus==='blocking'?tr('Blockierend','Blocking'):r.renderBlockingStatus==='non-blocking'?tr('Nicht blockierend','Non-blocking'):tr('Unbekannt','Unknown'),
            end:r.responseEnd,bytes:r.transferSize,external:true});
        if(parent&&assets.has(parent))add(parent,id);
    }
    return {assets,edges,load:nav?.loadEventEnd,ttfb:nav?.responseStart,
        fcp:win.performance.getEntriesByName('first-contentful-paint')[0]?.startTime,
        blocks:entries.filter(e=>e.renderBlockingStatus==='blocking').length,
        total:entries.length,hasTiming:entries.some(e=>'renderBlockingStatus' in e),
        nonceRefresh:[...doc.scripts].some(s=>!s.src&&s.textContent.includes('forminator_get_nonce'))};
}
function preview(url,container=frame,screenWidth=null){
    return new Promise((resolve,reject)=>{
        if(new URL(url).origin!==location.origin)return reject(Error(tr('Vorschau benötigt dieselbe Domain wie WordPress.','The preview must use the WordPress domain.')));
        const f=el('iframe');f.title=tr('SmartBeaver Seitenvorschau','SmartBeaver page preview');
        const width=screenWidth||Number(get('[data-width]').value);
        f.style.cssText='display:block;border:0;max-width:none;width:'+width+'px;height:'+(width===390?844:900)+'px';
        const timeout=setTimeout(()=>{f.remove();reject(Error(tr('Zeitüberschreitung der Vorschau.','Preview timed out.')));},30000);
        f.onload=()=>{
            f.onload=null;
            let lcp=0,shift=0,obs;
            try{
                const win=f.contentWindow;
                if(win.PerformanceObserver){
                    obs=new win.PerformanceObserver(list=>{
                        for(const e of list.getEntries()){
                            if(e.entryType==='largest-contentful-paint')lcp=e.startTime;
                            if(e.entryType==='layout-shift'&&!e.hadRecentInput)shift+=e.value;
                        }
                    });
                    for(const type of ['largest-contentful-paint','layout-shift']){
                        if(win.PerformanceObserver.supportedEntryTypes.includes(type))obs.observe({type,buffered:true});
                    }
                }
                setTimeout(()=>{
                    clearTimeout(timeout);obs?.disconnect();
                    try{resolve({...read(win),lcp,shift});}catch(e){reject(e);}
                },1200);
            }catch(e){clearTimeout(timeout);reject(e);}
        };
        f.src=url;container.replaceChildren(f);
    });
}
function tree(run){
    const box=el('div'),seen=new Set(),children=new Set();
    box.style.cssText='border-left:2px solid #ccd0d4;padding-left:12px;overflow-wrap:anywhere';
    for(const ids of run.edges.values())for(const id of ids)children.add(id);
    function branch(parent,id,level){
        const a=run.assets.get(id);
        if(!a||seen.has(id)||level>15)return;
        seen.add(id);
        const next=run.edges.get(id);
        const row=el('div');
        row.style.cssText='padding:4px 0 2px 12px;border-left:1px solid #ccd0d4';
        const title=a.name+' · '+a.type+' · '+ms(a.end)+(a.bytes?' · '+(a.bytes/1024).toFixed(1)+' KiB':'');
        if(next?.size){
            const details=el('details');details.open=level<2;details.append(el('summary',title));
            for(const child of next)branch(details,child,level+1);
            row.append(details);
        }else row.textContent=title;
        parent.append(row);
    }
    const ordered=[...run.assets.values()].sort((a,b)=>b.end-a.end);
    for(const a of ordered)if(!children.has(a.id))branch(box,a.id,0);
    for(const a of ordered)branch(box,a.id,0);
    return box;
}
function suggestions(before){
    const panel=el('section');panel.className='sb-opportunities';
    const byName=key=>get('[name="'+key+'"]');
    const values=key=>new Set(byName(key).value.split(/[\s,]+/).filter(Boolean));
    const labels={async:tr('CSS asynchron','Async CSS'),inline:tr('CSS einbetten','Inline CSS'),defer:tr('JS mit defer','Defer JS')};
    const list=el('div'),choices=[];
    for(const a of [...before.assets.values()].sort((a,b)=>b.end-a.end)){
        if(!a.methods?.length||values('except').has(a.name))continue;
        const row=el('div');row.className='sb-audit-line';
        const description=el('div');
        description.append(el('strong',a.name),el('small',a.mode+' · '+ms(a.end)+' · '+a.note));
        row.append(description);
        const buttons=el('div');buttons.className='sb-tools';
        for(const key of a.methods){
            const button=el('button',labels[key]);button.type='button';button.className='button';
            button.dataset.suggest=key;button.dataset.handle=a.name;
            button.onclick=()=>{
                const set=values(key);
                if(set.has(a.name))set.delete(a.name);
                else{
                    if(set.size>=80){error.textContent=tr('Pro Liste sind maximal 80 Kennungen möglich.','Each list supports up to 80 handles.');return;}
                    if(key!=='defer'){
                        const other=key==='async'?'inline':'async',rest=values(other);
                        rest.delete(a.name);byName(other).value=[...rest].join(', ');
                    }
                    set.add(a.name);
                }
                byName(key).value=[...set].join(', ');
                refresh();
                error.textContent='';
                status.textContent=tr('Auswahl geändert. Die Messwerte stammen noch vom letzten Check.','Selection changed. Metrics still reflect the previous check.');
                changed.hidden=false;
            };
            buttons.append(button);choices.push(button);
        }
        row.append(buttons);list.append(row);
    }
    function refresh(){
        for(const b of choices){
            const {suggest,handle}=b.dataset,active=values(suggest).has(handle);
            b.setAttribute('aria-pressed',String(active));b.textContent=(active?'✓ ':'')+labels[suggest];
            b.setAttribute('aria-label',labels[suggest]+' · '+handle);
        }
    }
    const changed=el('p',tr('Auswahl geändert. Erneut prüfen, um den Vergleich zu aktualisieren.','Selection changed. Run again to update the comparison.'));changed.hidden=true;
    changed.setAttribute('role','status');
    const again=el('button',tr('Auswahl erneut prüfen','Check selection again'));again.type='button';again.className='button';
    again.onclick=()=>run('preview');
    panel.append(el('h3',tr('Vorschläge zum Testen · ','Suggestions to test · ')+list.childElementCount));
    if(choices.length){
        panel.append(el('p',tr('Ein Klick übernimmt die Kennung in die Dateiliste. Ein zweiter Klick entfernt sie. Einbetten spart eine Anfrage für kleines CSS bis 8 KiB. Die Zeit zeigt das Ende des Abrufs, keine garantierte Ersparnis.','Click a handle to add it, then click again to remove it. Inlining CSS up to 8 KiB saves a request. Timing measures request completion. Actual savings vary.')),
            list,el('p',tr('Die Regeln gelten im gesamten gewählten Bereich. Prüfe auch andere Seiten, Mobil- und Desktopansicht. Forminator bleibt separat.','These rules apply across the selected scope. Test other pages on mobile and desktop. Forminator is controlled separately.')),changed,again);
        refresh();
    }else panel.append(el('p',tr('Für diese Ansicht gibt es keine weiteren geeigneten Dateien. Prüfe auch Seiten mit Kommentaren, Widgets oder zusätzlichen Inhalten. Forminator bleibt separat.','No further candidates for this view. Try pages with comments, widgets or other content. Forminator is controlled separately.')));
    report.append(panel);
}
function show(before,after){
    const count=x=>x.hasTiming?String(x.blocks):'–';
    const summary=x=>[ms(x.ttfb),ms(x.fcp),ms(x.lcp),ms(x.load),count(x),String(x.total)];
    report.replaceChildren(el('h3',tr('Vorher und Vorschau','Before and preview')),table(['Test',tr('Erstes Byte','First byte'),'FCP','LCP',tr('Ladezeit','Load time'),tr('Blockierend','Blocking'),tr('Ressourcen','Resources')],[
        [tr('Ohne Regeln','No rules'),...summary(before)],[tr('Vorschau','Preview'),...summary(after)]]));
    report.append(el('p',tr('Ein Durchlauf je Ansicht im angemeldeten Browser. Der zweite Aufruf kann vom Browsercache profitieren. „–“ bedeutet, dass der Browser keinen Messwert geliefert hat. Für einen belastbaren Vergleich mehrfach mit leerem Cache messen.','One run per view while signed in. Browser caching can speed up the second run. A dash indicates missing data. Repeat with an empty cache to compare.')));
    suggestions(before);
    const rows=[];
    for(const a of before.assets.values()){
        if(a.alias||(!a.url&&!a.external))continue;
        const b=after.assets.get(a.id);
        const target=a.external?null:b;
        const advice=a.protected?tr('Geschützt','Protected'):a.form?tr('Separat bei spätem Formular','Separate setting for forms below the fold'):a.external?tr('Quelle prüfen','Review source'):
            get('[name=except]').value.split(/[\s,]+/).includes(a.name)?tr('Ausgenommen','Excluded'):a.note||
            (a.deps.length||before.edges.has(a.id)?tr('Abhängigkeiten','Dependencies'):a.mode===tr('Blockierend','Blocking')?tr('Unverändert lassen','Leave unchanged'):tr('Keine Empfehlung','No recommendation'));
        rows.push([a.name,a.type,a.mode,target?.mode||'–',advice]);
    }
    report.append(el('h3',tr('Dateien und Regeln','Files and rules')),table([tr('Kennung / Datei','Handle / file'),tr('Typ','Type'),tr('Vorher','Before'),tr('Vorschau','Preview'),tr('Einschätzung','Assessment')],rows));
    if(after.shift>0.001)report.append(el('p',tr('In der Vorschau wurden Layoutverschiebungen erkannt. Vor dem Speichern visuell prüfen.','Layout shifts detected. Check the preview before saving.')));
    report.append(el('h3',tr('Netzwerkabhängigkeitsbaum','Network dependency tree')),el('p',tr('WordPress-Abhängigkeiten und erkennbare CSS-Verweise. Die Zeiten zeigen das Ende des Abrufs ab Navigation und sind nicht addierbar. Bei mehreren Abhängigkeiten wird der erste Pfad gezeigt. Anfragen ohne bekannte Zuordnung erscheinen einzeln.','WordPress dependencies and identifiable CSS references. Timings show when requests ended after navigation. They cannot be added up. The first dependency path is shown. Unmatched requests appear individually.')));
    const slow=[...after.assets.values()].filter(a=>a.mode===tr('Blockierend','Blocking')&&a.end).sort((a,b)=>b.end-a.end)[0];
    if(slow)report.append(el('p',tr('Zuletzt beendete blockierende Datei in der Vorschau: ','Last blocking file to finish in the preview · ')+slow.name+' · '+ms(slow.end)));
    if(after.nonceRefresh)report.append(el('p',tr('Forminator aktualisiert den Sicherheitswert des Formulars über AJAX. Diesen Aufruf beibehalten.','Forminator refreshes its form token through AJAX. Keep this request.')));
    for(const [label,run] of [[tr('Vorschau','Preview'),after],[tr('Ohne Regeln','No rules'),before]]){
        const details=el('details');details.append(el('summary',label+tr(' · Dokument und Abhängigkeiten',' · Document and dependencies')),tree(run));report.append(details);
    }
    report.append(el('h3',tr('Seitenvorschau','Page preview')));
}
root.sbMeasure=async(url,host)=>{
    try{
        const r=await preview(url,host,390);
        const sheets=[...r.assets.values()].filter(a=>a.type==='css'||a.type==='link');
        return {load:Math.round(r.load||0),fcp:Math.round(r.fcp||0),requests:r.total,
            blocking:r.hasTiming?sheets.filter(a=>a.mode===tr('Blockierend','Blocking')).length:null,
            suggestions:sheets.filter(a=>a.methods?.includes('async')).map(a=>a.name)};
    }finally{host.replaceChildren()}
};
async function run(mode){
    const body=new URLSearchParams({action:'sb_rendering',nonce:root.dataset.nonce,revision:root.dataset.revision,mode,target:get('[data-page]').value});
    for(const field of fields)body.set(field.name,field.type==='checkbox'?Number(field.checked):field.value);
    const controls=[...root.querySelectorAll('button,input,select')];
    const prior=get('[data-mode=undo]').disabled;
    controls.forEach(c=>c.disabled=true);
    let undo=!prior;
    status.textContent=mode==='preview'?tr('Prüfe ohne Optimierung …','Checking without optimization …'):tr('Speichere …','Saving …');error.textContent='';
    report.replaceChildren();frame.replaceChildren();
    try{
        const r=await fetch(window.ajaxurl,{method:'POST',body,credentials:'same-origin'});
        const {success,data}=await r.json();
        if(!success)throw Error(typeof data==='string'?data:tr('Bitte Seite neu laden.','Please reload this page.'));
        if(mode==='preview'){
            const before=await preview(data.off);
            status.textContent=tr('Prüfe mit den ausgewählten Regeln …','Testing selected rules …');
            const after=await preview(data.on);
            show(before,after);
            status.textContent=tr('Prüfung abgeschlossen. Keine Einstellungen gespeichert.','Check complete. No settings saved.');
        }else{
            for(const field of fields){
                if(field.type==='checkbox')field.checked=data.options[field.name];
                else field.value=data.options[field.name];
            }
            undo=data.undo;root.dataset.revision=data.revision;
            status.textContent=(mode==='undo'?tr('Wiederhergestellt.','Restored.'):tr('Rendering gespeichert.','Rendering settings saved.'))+tr(' Bei Bedarf den Seiten- und CDN-Cache leeren.',' Clear page and CDN caches if needed.');
        }
    }catch(e){error.textContent=e.message;status.textContent='';}
    finally{controls.forEach(c=>c.disabled=false);get('[data-mode=undo]').disabled=!undo;}
}
root.querySelectorAll('[data-mode]').forEach(button=>button.addEventListener('click',()=>run(button.dataset.mode)));
root.addEventListener('change',()=>{report.replaceChildren();frame.replaceChildren();status.textContent='';});
})();

(()=>{
'use strict';
const root=document.querySelector('#sb-health');
if(!root)return;
const get=q=>root.querySelector(q),en=root.closest('[lang]')?.lang==='en',t=(de,eng)=>en?eng:de;
const scope=get('[data-h-scope]'),start=get('[data-h-start]'),resume=get('[data-h-resume]'),pause=get('[data-h-pause]');
const status=get('[data-h-status]'),meter=get('[data-h-meter]'),results=get('[data-h-results]'),report=get('[data-h-report]'),measure=get('[data-measure]');
const storeKey='smartbeaver-health-'+root.dataset.store;
let db,job,running=false,stop=false,expert=false,loading=true,history=[];
const rows=new Map();
const el=(tag,text='',cls='')=>{const node=document.createElement(tag);node.textContent=text;if(cls)node.className=cls;return node};
const button=(text,handler,primary=false)=>{const b=el('button',text,'button'+(primary?' button-primary':''));b.type='button';b.onclick=handler;return b};
const fmt=n=>new Intl.NumberFormat(en?'en-US':'de-DE',{maximumFractionDigits:2}).format(n);
const size=n=>Math.abs(n)>=1048576?fmt(n/1048576)+' MiB':fmt(n/1024)+' KiB';
const labels={
 missing:t('Lokale Datei fehlt oder ist leer. Aus Sicherung oder Cloud zurückholen.','Missing or empty local file. Restore from backup or cloud.'),
 metadata:t('Pfad und Bilddaten mit dem Original abgleichen.','Compare the path and image data with the original.'),
 shared:t('Gemeinsame Datei. Die zweite Zuordnung prüfen.','Shared file. Check the other attachment.'),
 ambiguous:t('Zuordnung unklar. Doppelte Medieneinträge prüfen.','Unclear ownership. Check for duplicate entries.'),
 variant:t('Original, Vorschau oder Sicherung fehlt. Dateipfad prüfen.','Original, preview or backup missing. Check the path.'),
 dimensions:t('Gespeicherte Maße und Bildinhalt vergleichen.','Compare the stored dimensions with the image.'),
 animated:t('Animierte PNGs bleiben unverändert.','Animated PNGs are kept unchanged.'),
  invalid_jpeg:t('Bildinhalt und Dateiendung prüfen.','Check image data and file extension.'),
 changed:t('Seit der Prüfung geändert. Erneut prüfen.','Changed since the check. Scan again.'),
 protected:t('Zugriff oder veraltete Medien-ID prüfen.','Check permissions or a stale attachment ID.'),
 conflict:t('Dateiname belegt. Vorhandene Datei prüfen.','File name occupied. Review the existing file.'),
 busy:t('Datei in Benutzung. Später erneut prüfen.','File in use. Check again later.'),
 backup:t('Private Sicherung fehlt oder ist nicht beschreibbar.','Private backup is missing or not writable.'),
 color_profile:t('Farbprofil prüfen. Eine sRGB-Kopie testen.','Check the color profile. Try an sRGB copy.'),
 preview:t('Vorschau nicht bestätigt. Bildgrößen prüfen.','Preview could not be verified. Check image sizes.'),
 unknown:t('Status unklar. Vor einem neuen Versuch den Medieneintrag prüfen.','Status unclear. Check the media entry before retrying.'),
 scope:t('Seitenauswahl und Berechtigung prüfen.','Check page selection and permissions.'),
 write:t('Speicherplatz und Schreibrechte prüfen.','Check available space and write permissions.'),
 error:t('Eintrag und Serverprotokoll prüfen.','Review the entry and server log.')
};
const why=code=>Object.hasOwn(labels,code)?labels[code]:labels.error;
function storageFailure(){
 db=null;
 get('[data-h-recovery]').textContent=t('Browser-Speicher nicht verfügbar. Dieser Lauf kann nach einem Neuladen nicht fortgesetzt werden.','Browser storage unavailable. This session cannot resume after a reload.');
}
// Store each attachment once and checkpoint the cursor and modified row together.
// No pending operation is started automatically on opening the studio.
function checkpoint(changes=[],reset=false){
 if(!db)return Promise.resolve();
 return new Promise((ok,fail)=>{
  const tx=db.transaction('job','readwrite'),s=tx.objectStore('job');
  if(reset)s.clear();
  s.put(job,'current');
  for(const row of changes)s.put(row,row.id);
  tx.oncomplete=ok;tx.onabort=tx.onerror=fail;
 }).catch(storageFailure);
}
async function load(){
 try{
  expert=(root.dataset.profile||localStorage.getItem(storeKey+'-view'))==='expert';
  db=await new Promise((resolve,reject)=>{
   const q=indexedDB.open(storeKey,1);q.onupgradeneeded=()=>q.result.createObjectStore('job');
   q.onsuccess=()=>resolve(q.result);q.onerror=q.onblocked=reject;
  });
  const all=await new Promise((resolve,reject)=>{
   const q=db.transaction('job').objectStore('job').getAll();
   q.onsuccess=()=>resolve(q.result);q.onerror=reject;
  });
  const state=all.find(r=>r?.version===1);
  if(state&&Array.isArray(state.ids)&&/^[a-zA-Z0-9]{20}$/.test(state.batch)){
   job=state;
   for(const r of all)if(Number.isSafeInteger(r?.id))rows.set(r.id,r);
   scope.value=job.scope;measure.checked=job.measure;
   if(!scope.value)scope.value='library';
   status.textContent=t('Gespeicherter Stand','Saved progress')+' · '+job.label+' · '+new Date(job.at).toLocaleString();
  }
 }catch{storageFailure()}
 loading=false;render();
 try{history=(await api('recent')).batches||[];renderHistory()}catch{}
}
async function api(mode,values={},timeout=90000){
 const ctrl=new AbortController(),timer=setTimeout(()=>ctrl.abort(),timeout);
 try{
  const res=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',signal:ctrl.signal,body:new URLSearchParams({action:'smartbeaver_sb_health',nonce:root.dataset.nonce,mode,...values})});
  if(res.status===401||res.status===403)throw Object.assign(Error('protected'),{stop:true});
  if(res.status>=500)throw Error('unknown');
  const data=await res.json();
  if(!data?.success){
   if(res.status!==409)throw Error('unknown');
   throw Object.assign(Error(data.data),{known:true});
  }
  return data.data;
 }finally{clearTimeout(timer)}
}
function line(parent,title,help='',target='',label=''){
 const row=el('div','','sb-h-line'),body=el('div');
 body.append(el('strong',title));
 if(help)body.append(el('small',help));
 row.append(body);
 if(target){const link=el('a',label);link.href=target;row.append(link)}
 parent.append(row);return row;
}
function metrics(parent,entries){
 const list=el('div','','sb-h-metrics');
 for(const [key,value,warn] of entries){const card=el('div',key,warn?'sb-h-attention':'');card.append(el('strong',String(value)));list.append(card)}
 parent.append(list);
}
function details(parent,label,open=false){
 const d=el('details');d.open=open;d.append(el('summary',label));parent.append(d);return d;
}
function describe(row){
 const parts=[];
 if(row.webp==='repair')for(const a of row.actions||[]){
  parts.push(a.kind==='rename'?t('Freier WebP-Name','Free WebP name'):t(a.kind==='rebuild'?'Vorschau ergänzen':'Maße korrigieren',a.kind==='rebuild'?'Rebuild preview':'Correct dimensions')+' '+a.width+' × '+a.height);
 }
 if(row.webp)parts.push('WebP');
 if(row.width)parts.push(t('Mobile Vorschau','Mobile preview')+' '+row.width+' px');
 return parts.join(' · ');
}
function list(parent,entries,select=false){
 const box=el('div','','sb-h-list');parent.append(box);
 for(const r of entries){
  const reason=r.result?.problem||r.problem;
  const desc=reason?why(reason)+(r.file?' · '+r.file:''):describe(r);
  const a=new URL('post.php?post='+Number(r.id)+'&action=edit',new URL(window.ajaxurl,location.href));
  const child=line(box,r.name,desc,a.href,'#'+r.id);
  child.lastChild.target='_blank';child.lastChild.rel='noopener';
  if(select&&!reason&&r.ticket){
   const check=el('input');check.type='checkbox';check.checked=!r.excluded;check.setAttribute('aria-label',r.name);
   check.onchange=()=>{r.excluded=!check.checked;checkpoint([r]);updatePlan()};
   child.prepend(check);
  }
 }
}
function toggle(parent,text,checked,callback){
 const label=el('label','','sb-h-toggle'),input=el('input');input.type='checkbox';input.checked=checked;
 input.onchange=()=>{callback(input.checked);updatePlan();checkpoint()};
 label.append(input,el('span',text));parent.append(label);
}
const tasks=()=>[...rows.values()].filter(r=>r.ticket&&!r.excluded&&((job.webp&&r.webp)||(job.preview&&r.width)||(job.fix&&r.fix)));
function updatePlan(){
 const b=get('[data-h-apply]');if(!b)return;
 const count=tasks().length;
 b.disabled=running||!count;b.textContent=t('Empfohlene Optimierungen durchführen','Run recommended optimizations')+' ('+count+')';
}
function renderPlan(){
 const entries=[...rows.values()],blocked=entries.filter(a=>a.problem),repairs=entries.filter(a=>a.webp==='repair'),jpg=entries.filter(a=>a.webp),mobile=entries.filter(a=>a.width);
 metrics(results,[[t('Bilder geprüft','Images checked'),entries.length],[t('Ohne Befund','No file issues'),entries.length-blocked.length-repairs.length],[t('Reparierbar','Repairable'),repairs.length],[t('Manuell prüfen','Manual review'),blocked.length,blocked.length]]);
 const plan=el('section','','sb-h-plan');results.append(plan);
 plan.append(el('h3',t('Empfohlene Optimierungen','Recommended optimizations')));
 const fixes=entries.filter(a=>a.fix);
 if(fixes.length)toggle(plan,t('Falsche Pixelmaße auch bei beibehaltenen Bildern korrigieren','Correct invalid dimensions even when keeping images')+' ('+fixes.length+')',job.fix,v=>job.fix=v);
 if(mobile.length)toggle(plan,t('Fehlende mobile Vorschauen ergänzen','Add missing mobile previews')+' ('+mobile.length+') · '+t('höchstens eine je Bild, 480 oder 768 px','one per image at most, 480 or 768 px'),job.preview,v=>job.preview=v);
 if(jpg.length&&job.private&&job.encoder){
  toggle(plan,t('JPEG und PNG sichern und nur bei kleinerem WebP ersetzen','Back up JPEG and PNG files and replace only with smaller WebP files')+' ('+jpg.length+') · '+t('Qualität ','Quality ')+job.quality,job.webp,v=>job.webp=v);
  if(repairs.length)list(details(plan,t('Enthaltene Reparaturen','Included repairs')+' ('+repairs.length+')',repairs.length<4),repairs);
 }else if(jpg.length)line(plan,t('JPEG und PNG bleiben erhalten','JPEG and PNG files will be kept'),!job.private?why('backup'):t('WebP-Unterstützung fehlt.','WebP support is missing.'),'#optimize',t('Prüfen','Review'));
 if(!jpg.length&&!mobile.length)plan.append(el('p',t('Keine automatischen Änderungen empfohlen.','No automatic changes recommended.')));
 if(mobile.length||jpg.length){
  plan.append(el('p',t('Vorschauen und private Sicherungen belegen zusätzlichen Platz. Die Auswahl verändert keine CSS-Regeln und entfernt keine alten Bildgrößen.','Previews and private backups use additional space. CSS rules and old image sizes stay in place.'),'sb-h-note'));
  const b=button('',apply,true);b.dataset.hApply='';plan.append(b);updatePlan();
 }
 if(blocked.length)list(details(results,t('Diese Bilder brauchen deine Prüfung','These images need review')+' ('+blocked.length+')',blocked.length<=5),blocked);
 if(job.site?.empty)line(results,t('Veröffentlichte Serien ohne Galeriefotos','Published series without gallery photos'),String(job.site.empty),'#series',t('Serien prüfen','Review series'));
 if(job.site?.pairs)line(results,t('Unvollständige Bilderpaare','Incomplete pairs'),String(job.site.pairs),'#pairs',t('Paare prüfen','Review pairs'));
 if(expert)list(details(results,t('Einzelne Bilder ein- oder ausschließen','Include or exclude individual images')),entries.filter(r=>r.ticket),true);
 results.append(el('h3',t('Bildgrößen-Assistent','Image size assistant')));
 const byWidth=new Map();
 for(const r of mobile)byWidth.set(r.width,(byWidth.get(r.width)||0)+1);
 line(results,t('Mobile Vorschauen','Mobile previews'),[...byWidth].map(([w,n])=>n+' × '+w+' px').join(' · ')||t('Keine deutliche Lücke erkannt.','No significant gaps found.'),'#mobile',t('Alle Breiten prüfen','Review all widths'));
 if(job.pairs.length)line(results,t('Ähnliche Höhen für neue Uploads','Similar heights for new uploads'),job.pairs.map(v=>v.join(' / ')+' px').join(' · ')+t(' · Verwendung vor dem Deaktivieren prüfen.',' · Check usage before disabling.'),'#images',t('Größen vergleichen','Compare sizes'));
 const legacy=entries.filter(r=>r.legacy);
 if(legacy.length)line(results,t('Frühere oder deaktivierte Größen','Historical or disabled sizes')+' ('+legacy.length+')',t('Mögliche Altlasten. Nutzung in Beiträgen und Themes prüfen.','Check usage in posts and themes.'),'#optimize',t('Speicher prüfen','Review storage'));
 if(legacy.length){
  const grouped=new Map();
  for(const r of legacy)for(const [key,bytes] of Object.entries(r.legacySizes||{}))grouped.set(key,(grouped.get(key)||0)+bytes);
  const d=details(results,t('Betroffene Größen nach Datenmenge','Affected sizes by file volume'),expert);
  for(const [key,bytes] of [...grouped].sort((a,b)=>b[1]-a[1]))line(d,key,size(bytes)+' · '+t('Summe je Medieneintrag, keine garantierte Ersparnis.','Sum by attachment. Actual savings can differ.'));
 }
 const alt=entries.filter(r=>r.alt);
 if(alt.length)list(details(results,t('Alternativtext prüfen. Dekorative Bilder dürfen leer bleiben.','Review alternative text. Decorative images can stay empty.')+' ('+alt.length+')'),alt.map(r=>({...r,webp:'',width:0})));
 if(job.site)line(results,t('Seiten-Cache','Page cache'),job.site.cache?t('Lokale Cache-Integration erkannt. Funktion als Gast prüfen.','Local cache integration detected. Verify as a visitor.'):t('Kein lokaler Cache erkannt. Vor einer Installation den Hosting- oder CDN-Cache prüfen.','No local cache detected. Check host or CDN caching before installing a plugin.'),'#optimize',t('Cache prüfen','Review cache'));
 if(job.measure){
  const m=job.before;
  line(results,t('Seitenaufbau auf dem Smartphone','Mobile rendering'),m?('CSS · '+(m.blocking??'–')+t(' blockierend',' blocking')+' · '+m.suggestions.length+t(' Kandidaten für späteres Laden',' candidates for delayed loading')+(expert&&m.suggestions.length?' · '+m.suggestions.join(', '):'')):t('Keine Messdaten. Öffentliche Seite und Cache prüfen.','No measurement available. Check the published page and cache.'),'#rendering',t('In Vorschau testen','Test in preview'));
 }
}
function renderReport(){
 if(job.restoring){
  const entries=[...rows.values()].filter(r=>r.undo),blocked=entries.filter(r=>!r.undo.restored);
  const kept=entries.reduce((n,r)=>n+(r.undo.left||0),0);
  report.append(el('h3',t('Wiederherstellung','Restoration')));
  line(report,(entries.length-blocked.length)+t(' wiederhergestellt',' restored'),
   t('Private Sicherungen bleiben erhalten.','Private backups remain available.')+(kept?' · '+kept+t(' erzeugte Dateien behalten. Verlinkungen und Schreibrechte prüfen.',' generated files kept. Review links and write permissions.'):''));
  if(blocked.length){
   list(details(report,t('Nicht wiederhergestellt','Not restored')+' ('+blocked.length+')',true),blocked.map(r=>({...r,result:r.undo})));
   report.append(button(t('Wiederherstellung erneut prüfen','Retry restoration'),()=>beginUndo(job.batch)));
  }
  return;
 }
 const completed=[...rows.values()].filter(r=>r.result),out=completed.map(r=>r.result);
 const count=k=>out.filter(r=>r[k]).length;
 const sum=k=>out.reduce((s,r)=>s+(Number(r[k])||0),0);
 const issues=completed.filter(r=>r.result.problem);
 report.append(el('h3',t('Ergebnis des Laufs','Run results')));
 metrics(report,[['WebP',count('converted')],[t('Repariert','Repaired'),count('repair')],[t('Vorschauen erstellt','Previews added'),count('preview')],[t('Original behalten','Original kept'),count('kept')]]);
 const change=sum('before')-sum('after');
 line(report,t('Dateien der bearbeiteten Bilder','Processed image files'),size(sum('before'))+' → '+size(sum('after'))+' · '+(change>=0?t('Ersparnis ','Saved '):t('Mehrbedarf ','Increase '))+size(Math.abs(change)));
 line(report,t('Private Sicherungen','Private backups'),size(sum('backup'))+' · '+t('Platzänderung inklusive Sicherungen','Disk change including backups')+' '+(sum('backup')-change>0?'+':'')+size(sum('backup')-change),'#optimize',t('Sicherungen','Backups'));
 if(job.measure){
  const a=job.before,b=job.after;
  const timing=n=>n?fmt(n)+' ms':'–';
  line(report,t('Mobile Ladezeit im Browser','Mobile load time in browser'),timing(a?.load)+' → '+timing(b?.load)+' · '+t('Erste Darstellung','First contentful paint')+' '+timing(a?.fcp)+' → '+timing(b?.fcp));
  report.append(el('small',t('Einzelmessungen im angemeldeten Browser bei 390 px Breite. Cache und Verbindung beeinflussen die Werte.','Single measurements in the signed-in browser at 390 px. Cache and connection affect the result.')));
 }
 if(issues.length)list(details(report,t('Nicht vollständig verarbeitet','Incomplete')+' ('+issues.length+')',true),issues);
 const manual=[...rows.values()].filter(r=>r.problem);
 if(manual.length)list(details(report,t('Manuell prüfen','Manual review')+' ('+manual.length+')'),manual);
 if(expert){
  const d=details(report,t('Vorher und nachher pro Bild','Before and after per image'));
  const box=el('div','','sb-h-list');d.append(box);
  for(const r of completed)line(box,r.name,r.result.problem?why(r.result.problem):size(r.result.before)+' → '+size(r.result.after));
 }
 if(job.stage==='done'&&out.some(r=>r.preview||r.converted||r.repair||r.problem==='unknown')){
  const undo=button(t('Änderungen rückgängig machen','Undo changes'),()=>beginUndo(job.batch));undo.dataset.hUndo='';report.append(undo);
 }
}
function renderHistory(){
 const box=get('[data-h-history]');box.replaceChildren();
 const available=history.filter(h=>h.batch!==job?.batch);
 if(!available.length||running)return;
 const d=details(box,t('Frühere Änderungen zurücknehmen','Undo previous changes'));
 for(const h of available)line(d,h.date+' · '+h.count+t(' Bilder',' images'),t('Lauf · ','Run · ')+h.batch.slice(-6)).append(button(t('Wiederherstellen','Restore'),()=>beginUndo(h.batch)));
}
function render(){
 renderHistory();
 start.disabled=loading||running;scope.disabled=measure.disabled=running;
 const pending=job&&['scan','apply','undo'].includes(job.stage);
 resume.hidden=running||!pending;pause.hidden=!running;
 meter.hidden=!running&&!pending;
 for(const v of root.querySelectorAll('[data-view]'))v.setAttribute('aria-pressed',String((v.dataset.view==='expert')===expert));
 results.replaceChildren();report.replaceChildren();
 if(!job)return;
 if(pending){
  meter.max=Math.max(1,job.ids.length);meter.value=job.index;
  if(!running)status.textContent=job.label+' · '+job.index+' / '+job.ids.length+' · '+t('Gespeichert. Mit „Fortsetzen“ weiterarbeiten.','Saved. Select Resume to continue.');
  return;
 }
 if(running)return;
 if(job.stage==='ready'){
  if(scope.value!==job.scope||measure.checked!==job.measure){
   results.append(el('p',t('Auswahl geändert. Starte die Prüfung für den neuen Bereich oder wähle den bisherigen Stand.','Selection changed. Run a new check or return to the saved scope.')+' · '+job.label));
  }else renderPlan();
 }
 if(job.stage==='done'||job.stage==='undone')renderReport();
}
async function probe(){
 try{
  const {url}=await api('probe',{id:job.page});
  return await document.querySelector('#sb-rendering').sbMeasure(url,get('[data-h-frame]'));
 }catch{return null}
}
function processed(r){return r&&Number.isInteger(r.id)&&(typeof r.restored==='boolean'||Number.isFinite(r.after))}
async function processOne(id){
 const reverting=job.stage==='undo';
 const data={id,batch:job.batch};
 const row=rows.get(id)||{id,name:'#'+id};
 if(job.inflight!==id){
  job.inflight=id;await checkpoint();
  try{
   const r=reverting?await api('undo',{...data,confirm:'restore'}):await api('apply',{...data,confirm:'apply',ticket:row.ticket,webp:Number(job.webp&&!!row.webp),fix:Number(!!job.fix&&!!row.fix),preview:Number(job.preview&&!!row.width),quality:job.quality});
   if(processed(r)&&r.id===id)return r;
  }catch(e){
   if(e.stop){job.inflight=null;throw e}
   if(e.known)return {id,problem:e.message};
  }
 }
 // The server might have committed the write. Query its receipt once, never replay it.
 try{
  const {result}=await api('receipt',data,15000);
  if(processed(result)&&result.id===id&&!!result.restored===reverting)return result;
 }catch{}
 return {id,problem:'unknown'};
}
async function work(){
 if(running||!job)return;
 running=true;stop=false;pause.disabled=false;render();
 let failures=0,limit=12;
 try{
  while(job.index<job.ids.length&&!stop){
   const id=job.ids[job.index];
   status.textContent=(job.stage==='scan'?t('Prüfe','Checking'):job.stage==='undo'?t('Stelle wieder her','Restoring'):t('Optimiere','Optimizing'))+' · '+job.index+' / '+job.ids.length+' · '+(rows.get(id)?.name||'#'+id);
   let updated=[];
   if(job.stage==='scan'){
    const ids=job.ids.slice(job.index,job.index+limit);
    try{
     const data=await api('scan',{ids:ids.join(',')});
     if(data.rows?.length!==ids.length||data.rows.some((r,i)=>r.id!==ids[i]))throw Error('unknown');
     updated=data.rows;failures=0;limit=12;
    }catch(error){
     if(error.stop)throw error;
     if(ids.length>1){limit=1;continue}
     updated=[{id,name:'#'+id,problem:'unknown'}];failures++;
    }
   }else{
    const r=await processOne(id);
    const row=rows.get(id)||{id,name:'#'+id};
    if(job.stage==='undo')row.undo=r;else row.result=r;
    updated=[row];job.inflight=null;
    failures=r.problem==='unknown'?failures+1:0;
   }
   for(const row of updated)rows.set(row.id,row);
   job.index+=updated.length;meter.value=job.index;
   await checkpoint(updated);
   if(failures>=3)stop=true;
  }
  if(job.index<job.ids.length)return;
  if(job.stage==='scan'){
   if(job.measure){status.textContent=t('Messe die mobile Seite …','Measuring the mobile page…');job.before=await probe()}
   job.stage='ready';
   status.textContent=job.label+' · '+rows.size+t(' Bilder geprüft. Noch keine Änderungen.',' images checked. Nothing changed.');
  }else{
   const {backup,batches}=await api('finish',{batch:job.batch});
   if(batches)history=batches;
   const downloads=document.querySelector('#sb-webp [data-downloads]');
   if(backup&&downloads&&!downloads.querySelector('[data-batch="'+job.batch+'"]'))downloads.insertAdjacentHTML('afterbegin',backup);
   if(job.stage==='apply'){
    if(job.measure){status.textContent=t('Messe die Seite nach dem Lauf …','Measuring the page after the run…');job.after=await probe()}
    job.stage='done';status.textContent=job.label+' · '+t('Lauf abgeschlossen.','Run complete.');
   }else{
    const ok=job.ids.filter(id=>rows.get(id)?.undo?.restored).length;
    const bad=job.ids.length-ok;
    status.textContent=ok+t(' wiederhergestellt',' restored')+' · '+bad+t(' übersprungen',' skipped');
    job.restoring=true;job.stage=bad?'done':'undone';
   }
  }
  await checkpoint();
 }catch(e){get('[data-h-recovery]').textContent=t('Unterbrochen. Verbindung und Anmeldung prüfen.','Interrupted. Check your connection and sign-in.')}
 finally{running=false;render()}
}
async function begin(){
 if(running||loading)return;
 if(job&&['apply','scan','undo'].includes(job.stage)&&!confirm(t('Bisherigen Fortschritt durch eine neue Prüfung ersetzen?','Replace saved progress with a new scan?')))return;
 running=true;render();status.textContent=t('Ermittle die Bildauswahl …','Finding images…');
 try{
  const data=await api('start',{scope:scope.value});
  job={...data,version:1,scope:scope.value,label:scope.selectedOptions[0].textContent,measure:measure.checked,webp:data.private&&data.encoder,preview:true,fix:true,index:0,stage:'scan',at:Date.now()};
  rows.clear();await checkpoint([],true);
 }catch(e){status.textContent=why(e.message);running=false;render();return}
 running=false;await work();
}
async function apply(){
 if(running||job.stage!=='ready')return;
 const subset=tasks();if(!subset.length)return;
 const n=subset.filter(r=>r.webp&&job.webp).length,m=subset.filter(r=>r.width&&job.preview).length;
 const message=[job.label+' · '+subset.length+t(' Bilder',' images')];
 const fixes=subset.filter(r=>r.fix&&job.fix).length;
 if(fixes)message.push(fixes+t(' Einträge mit falschen Pixelmaßen korrigieren.',' entries with incorrect dimensions to correct.'));
 if(n)message.push(n+t(' Bilder samt Varianten sichern. Kleinere WebP-Kopien erhalten neue URLs. Bisherige Dateien bleiben öffentlich erreichbar.',' images including sizes will be backed up. Smaller WebP copies get new URLs. Earlier files stay public.'));
 if(m)message.push(m+t(' mobile Vorschauen ergänzen.',' mobile previews will be added.'));
 message.push(t('Änderungen gelten auf der gesamten Website. Jetzt starten?','Changes affect the entire site. Start now?'));
 if(!confirm(message.join('\n')))return;
 job.ids=subset.map(r=>r.id);job.index=0;job.stage='apply';
 await checkpoint();await work();
}
async function beginUndo(batch){
 if(running||loading||!batch)return;
 const h=job?.batch===batch;
 try{
  const data=await api('history',{batch});
  if(!data.ids.length){alert(t('Keine passenden Wiederherstellungsdaten mehr vorhanden.','No matching restore records remain.'));return}
  if(!confirm(data.ids.length+t(' Bilder auf den vorherigen Stand zurücksetzen? Unveränderte neue Dateien werden entfernt. Zwischenzeitlich bearbeitete Einträge werden übersprungen.',' images to restore? Unchanged generated files will be removed. Later edits will be skipped.')))return;
  if(!h){rows.clear();job={version:1,scope:'library',batch,label:t('Wiederherstellung','Restore'),at:Date.now()}}
  job.stage='undo';job.index=0;job.inflight=null;job.ids=data.ids;job.restoring=true;
  await checkpoint([],!h);location.hash='health';await work();
 }catch(e){status.textContent=why(e.message)}
}
document.addEventListener('click',e=>{
 const b=e.target.closest('[data-restore-batch]');
 if(b)beginUndo(b.dataset.restoreBatch);
});
const views=[...root.querySelectorAll('[data-view]')];
for(const v of views)v.onclick=()=>{
 expert=v.dataset.view==='expert';
 root.dataset.profile=v.dataset.view;
 root.dispatchEvent(new CustomEvent('sb-view',{detail:v.dataset.view}));
 try{localStorage.setItem(storeKey+'-view',expert?'expert':'simple')}catch{}
 render();
};
scope.onchange=measure.onchange=render;
root.addEventListener('click',e=>{
 if(!e.target.closest('a[href="#rendering"]'))return;
 const page=document.querySelector('#sb-rendering [data-page]'),width=document.querySelector('#sb-rendering [data-width]');
 if(page&&[...page.options].some(o=>o.value===String(job?.page)))page.value=String(job.page);
 if(width)width.value='390';
});
start.onclick=begin;resume.onclick=work;
pause.onclick=()=>{stop=true;pause.disabled=true;status.textContent=t('Halte nach diesem Schritt an …','Pausing after this step…')};
load();
})();

(()=>{
'use strict';
const root=document.querySelector('#sb-health'),studio=root?.closest('#smartbeaver-studio');
if(!studio||!root.querySelector('[data-care]'))return;
const get=q=>root.querySelector(q),en=studio.lang==='en',t=(de,eng)=>en?eng:de;
const el=(tag,text='',cls='')=>{const a=document.createElement(tag);a.textContent=text;a.className=cls;return a};
const add=(box,tag,text='',cls='')=>{const a=el(tag,text,cls);box.append(a);return a};
const link=(box,title,url)=>{const a=add(box,'a',title);a.href=url;return a};
const btn=(box,text,fn,primary=false)=>{const b=add(box,'button',text,'button'+(primary?' button-primary':''));b.type='button';b.onclick=fn;return b};
const fold=(box,title)=>{const d=add(box,'details');add(d,'summary',title);return d};
const fmt=n=>new Intl.NumberFormat(en?'en-US':'de-DE',{maximumFractionDigits:1}).format(n);
const size=n=>!Number.isFinite(n)?'–':n>=1048576?fmt(n/1048576)+' MiB':fmt(n/1024)+' KiB';
const sum=(list,field)=>list.reduce((s,r)=>s+(Number(r[field])||0),0);
const edit=(box,id)=>{if(!id)return;const a=link(box,'#'+id,root.dataset.edit+'?post='+id+'&action=edit');a.target='_blank';a.rel='noopener'};
const panel=get('[data-care]'),focused=get('[data-focused]'),plan=get('[data-care-plan]'),history=get('[data-care-history]'),status=get('[data-care-status]');
const fileIndex=new Map();
const namesPanel=get('[data-care-labels]'),namesSummary=namesPanel.querySelector('summary'),namesTitle=namesSummary.textContent;
const nameReport=add(namesPanel,'div');
const start=get('[data-care-start]'),pause=get('[data-care-pause]'),stop=get('[data-care-stop]'),meter=get('[data-care-meter]');
const guide=studio.querySelector('[data-guide]'),views=[...root.querySelectorAll('[data-view]')];
const kinds={
 duplicate:t('Gemeinsame Bildadresse','Shared image URL'),
 sizes:t('Bildgrößen zuordnen und fehlende Vorschauen ergänzen','Reconnect image sizes and fill missing previews'),
 metadata:t('Bilddaten aus der Datei ergänzen oder korrigieren','Rebuild or correct image details from the file'),
 rebuild:t('Beschädigte oder fehlende Vorschauen neu anlegen','Rebuild damaged or missing previews'),
 preview:t('Fehlende mobile Vorschauen ergänzen','Add missing mobile previews'),
 webp:t('JPEG und PNG sichern und nur durch kleinere WebP-Sätze ersetzen','Back up JPEG and PNG files and replace only with smaller WebP sets'),
 links:t('Bildadressen bei der Anzeige ersetzen','Replace image addresses when displayed'),
 path:t('Dateipfad berichtigen','Correct file path'),mime:t('Dateityp berichtigen','Correct media type'),
 quarantine:t('Alte Größen in Quarantäne verschieben','Quarantine old sizes')
};
const reasons={
 changed:t('Der Stand hat sich geändert. Bitte erneut prüfen.','Data changed. Run a fresh check.'),
 review:t('Ergebnis unklar. Eintrag vor einem weiteren Versuch prüfen.','Unclear outcome. Inspect before retrying.'),
 missing:t('Datei fehlt vor Ort. Cloud und Sicherungen prüfen.','File missing locally. Check cloud storage and backups.'),
 zero:t('Leere Datei. Original aus Sicherung holen.','Empty file. Restore a backup.'),
 damaged:t('Bild nicht lesbar. Sicherung prüfen.','Unreadable image. Check backups.'),
 metadataConflict:t('Widersprüchliche Bilddaten. Original und Zuordnung prüfen.','Conflicting image data. Check original and ownership.'),
 sizes:kinds.sizes,
 sizeConflict:t('Bildinhalt, Zuschnitt oder Dateizuordnung ist nicht eindeutig. Vorhandene Dateien bleiben erhalten.','Photo, crop or file ownership is uncertain. Existing files are kept.'),
 sizeDecode:t('Für den Bildvergleich werden eine lesbare, statische Datei, GD mit Formatunterstützung und genügend Speicher benötigt.','Image comparison requires a readable still image, GD format support and enough memory.'),
 metadata:kinds.metadata,broken:kinds.rebuild,path:kinds.path,
 protected:t('Berechtigung oder Verknüpfung prüfen.','Check access or assignment.'),
 shared:t('Mehrere Medieneinträge nutzen dieselbe Datei. Zuordnung prüfen.','Multiple attachments share this file. Check ownership.'),
 ambiguous:t('Zuordnung nicht eindeutig.','Ownership unclear.'),
 partial:t('Nur teilweise prüfbar. Diesen Eintrag einzeln kontrollieren.','Incomplete check. Inspect this item separately.'),
 missingCopy:t('Original, Zuschnitt oder Sicherung fehlt.','Missing original, crop or backup.'),
 memory:t('Sehr großes Bild. Vor der Verarbeitung Speicher prüfen.','Large image. Check memory before processing.'),
 rotate:t('EXIF-Drehung erkannt. Ausrichtung in der Vorschau prüfen.','EXIF rotation found. Check orientation in the preview.'),
 domain:t('Andere Domain','Different domain'),http:'HTTP → HTTPS',format:t('Dateityp und Inhalt weichen ab.','File type and content disagree.'),
 unlisted:t('Kein eindeutiger Mediathek-Eintrag.','No matching library entry.'),
 temporary:t('Mögliche Arbeitskopie.','Possible working copy.'),straySize:t('Mögliche frühere Bildgröße.','Possible old size.'),
 backup:t('Privater Sicherungsordner nicht verfügbar.','Private backup unavailable.'),
 busy:t('Ein anderer Vorgang läuft. Kurz warten.','Another operation is running. Please wait.'),
 space:t('Zu wenig freier Speicher.','Insufficient disk space.'),write:t('Speicher und Schreibrechte prüfen.','Check disk space and permissions.'),
 editor:t('Bildbibliothek und Format prüfen.','Check image editor and format.'),
 conflict:t('Zieldatei bereits vorhanden.','Destination already exists.'),
 variant:t('Abweichende Bildvariante prüfen.','Inspect this image variant.'),
 animated:t('Animierte PNGs bleiben unverändert.','Animated PNGs are kept unchanged.'),
  invalid_jpeg:t('Bildinhalt und Dateiendung prüfen.','Check image data and file extension.'),
 read:t('Gespeicherten Stand erneut abrufen.','Reload saved progress.')
};
const why=k=>Object.hasOwn(reasons,k)?reasons[k]:reasons.review;
let job=null,items=[],log=[],busy=false,timer,expert=false,ready=false,partial=false;
const active=()=>['scan','disk','apply'].includes(job?.stage);
async function api(mode,values={}){
 const ctl=new AbortController(),timeout=setTimeout(()=>ctl.abort(),90000);
 try{
  const res=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',signal:ctl.signal,body:new URLSearchParams({action:'smartbeaver_sb_care',nonce:root.dataset.nonce,mode,...values})});
  if([401,403].includes(res.status))throw Error('protected');
  const data=await res.json();
  if(!data.success)throw Error(data.data||'review');
  return data.data;
 }finally{clearTimeout(timeout)}
}
function profile(value){
 expert=value==='expert';
 studio.dataset.guided=String(!expert&&!!guide);
 for(const b of views)b.setAttribute('aria-pressed',String((b.dataset.view==='expert')===expert));
 if(guide){
  guide.hidden=false;
  guide.querySelector('[data-mode-slot]').append(get('.sb-h-switch')||guide.querySelector('.sb-h-switch'));
  views[0].textContent=t('Einfach','Simple');views[1].textContent=t('Alle Einstellungen','All settings');
  guide.querySelector('strong').textContent=expert?t('Studioansicht','Studio view'):t('Was möchtest du tun?','What would you like to do?');
  guide.querySelector('.sb-goals').hidden=expert;
 }
}
function mark(){
 if(!guide)return;
 const page=location.hash||'#'+studio.dataset.start;
 for(const a of guide.querySelectorAll('a'))a.hash===page?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current');
}
profile(root.dataset.profile);mark();window.addEventListener('hashchange',mark);
root.addEventListener('sb-view',e=>{
 profile(e.detail);mark();
 api('view',{view:e.detail}).catch(()=>{status.textContent=t('Ansicht nur für diese Sitzung geändert.','View changed for this session only.')});
});
const select=el('div','','sb-care-tabs');
panel.before(select);
function show(full){
 panel.hidden=!full;focused.hidden=full;
 for(const b of select.children)b.setAttribute('aria-pressed',String(b===select.children[full?0:1]));
}
btn(select,t('Ganze Website','Entire site'),()=>show(true));
btn(select,t('Nur Bilder oder einzelne Seiten','Images or individual pages'),()=>show(false));
show(true);
root.addEventListener('click',e=>{if(e.target.closest('[data-restore-batch]'))show(false)});
const group=(arr,key)=>{
 const map=new Map();
 for(const r of arr){const k=r[key];if(!k)continue;if(!map.has(k))map.set(k,[]);map.get(k).push(r)}
 return [...map.values()].filter(g=>g.length>1);
};
function paged(box,title,list,render){
 if(!list.length)return;
 const d=fold(box,title+' · '+fmt(list.length));let i=0;
 const host=add(d,'div');
 const next=btn(d,t('Mehr anzeigen','Show more'),append);
 function append(){for(const r of list.slice(i,i+25))render(host,r);i+=25;next.hidden=i>=list.length}
 if(list.length<30)append();else d.ontoggle=()=>{if(d.open&&!i)append()};
}
function line(box,name,detail=''){
 const section=add(box,'div','','sb-h-line'),body=add(section,'div');
 add(body,'strong',name);if(detail)add(body,'small',detail);
 return section;
}
function sizeDetails(repair){
 const n=repair.linked.length,m=repair.created.length;
 return t(n+' vorhandene Dateien · '+m+' neu zu erstellen',n+' existing files · '+m+' to create');
}
function entry(box,row){
 const note=[...(row.findings||[]).map(why),row.format, row.target, row.sizes?.join(', '),row.archive?size(row.archive):'',row.used?t('Verweis gefunden','Reference found'):''].filter(Boolean).join(' · ');
 const section=line(box,row.name,note);edit(section,row.id);
 if(row.sizeRepair){
  add(section.firstChild,'small',sizeDetails(row.sizeRepair));
  if(row.sizeRepair.linked.length)add(section.firstChild,'small',t('Zuordnen · ','Reconnect · ')+row.sizeRepair.linked.join(', '));
  for(const name of row.sizeRepair.files||[])add(section.firstChild,'small',name).style.overflowWrap='anywhere';
  if(row.sizeRepair.created.length)add(section.firstChild,'small',t('Erstellen · ','Create · ')+row.sizeRepair.created.join(', '));
 }
 if(row.missingToken){
  for(const candidate of fileIndex.get(row.name)||[]){
   if(candidate.pixels.join('x')!==row.pixels.join('x'))continue;
   add(section.firstChild,'small',t('Gleiche Maße und gleicher Dateiname. Motiv prüfen.','Same name and dimensions. Verify the photo.')+' '+candidate.name);
   btn(section,t('Verknüpfen · ','Relink · ')+candidate.name,e=>one(e.currentTarget,'relink',{id:row.id,ticket:row.missingToken,rel:candidate.name,fileToken:candidate.import},
    t('Dateiname und Maße beweisen keine Übereinstimmung. Hast du das Bild geprüft und möchtest du die Datei mit dieser Medien-ID verknüpfen?','Name and dimensions do not prove identity. Have you checked the photo and want to link the file to this ID?')+'\n'+candidate.name,row));
  }
 }
 for(const l of row.links||[])add(section.firstChild,'small',l.field+' · '+why(l.reason)+' · '+l.url+(l.target?' → '+l.target:''));
 if(row.result?.problem)add(section.firstChild,'small',why(row.result.problem));
 for(const [kind,ticket] of Object.entries(row.actions||{})){
  if(row.result?.fixed===kind)continue;
  const message=kind==='quarantine'?t('Verwendung in externen Seiten und Themes ist nicht vollständig prüfbar. Gezeigte Größen privat sichern und aus dem Upload-Ordner entfernen? Endgültiges Löschen ist frühestens nach 30 Tagen mit deiner Bestätigung möglich.','External and theme use cannot be fully detected. Back up the listed sizes privately and remove them from uploads? Permanent deletion requires your approval after at least 30 days.'):
   kind==='links'?t('Alle angezeigten Zieladressen beim Anzeigen dieses Beitrags in Bild-Tags einsetzen? Der gespeicherte Text bleibt erhalten.','Apply the shown targets to image tags when displaying this post? Stored text stays intact.'):t('Vorherigen Stand sichern und Änderung durchführen?','Save the current state and apply this change?');
  btn(section,kinds[kind],e=>one(e.currentTarget,'one',{kind,ticket,id:row.id},message,row));
 }
 const copy=t('Als eigenständige Kopie in die Mediathek aufnehmen? Die Quelle bleibt erhalten. Die Kopie kann öffentlich erreichbar sein.','Add a separate library copy? The source stays intact. The copy may be publicly accessible.');
 if(row.import)btn(section,t('Kopie aufnehmen','Import copy'),e=>one(e.currentTarget,'import',{rel:row.name,ticket:row.import},copy,row));
 for(const c of row.recover||[]){
  const name=c.rel.split('/').pop();
  btn(section,t('Kopie retten · ','Recover copy · ')+name+' '+(row.candidates?.[name]||''),e=>one(e.currentTarget,'recover',{id:row.id,ticket:c.token},copy,row));
 }
}
function historyView(){
 history.replaceChildren();
 if(!log.length||active())return;
 const d=fold(history,t('Reparaturen und Quarantäne rückgängig machen','Undo repairs and restore quarantined sizes'));
 for(const r of log){
  const box=line(d,r.name+' · #'+r.id,(kinds[r.kind]||r.kind)+' · '+r.date);
  if(r.kind==='sizes')add(box.firstChild,'small',t('Stellt die bisherigen Zuordnungen wieder her. Alle Bilddateien bleiben erhalten.','Restores the previous size map. All image files are kept.'));
  btn(box,t('Wiederherstellen','Restore'),e=>one(e.currentTarget,'undo',{ticket:r.key},t('Früheren Stand übernehmen? Spätere Änderungen verhindern die Wiederherstellung.','Restore the earlier state? Subsequent edits block restoration.'),r)).dataset.careUndo='';
  if(expert&&r.canPurge)btn(box,t('Sicherung löschen','Delete backup'),e=>one(e.currentTarget,'purge',{ticket:r.key},t('Die gesicherten alten Größen endgültig löschen? Die Wiederherstellung entfällt.','Permanently delete these quarantined sizes? Restoration will be unavailable.'),r));
 }
 if(log.length%50===0)btn(d,t('Ältere Änderungen','Older changes'),async e=>{
  try{const data=await api('history',{offset:log.length});if(!data.history.length){e.target.disabled=true;return}log.push(...data.history);historyView();history.firstChild.open=true}catch{status.textContent=why('read')}
 });
}
const autoLabel=el('label','','sb-h-toggle'),autoField=add(autoLabel,'input');
autoField.type='checkbox';autoField.dataset.lightboxAuto='';
add(autoLabel,'span',t('Bei jeder meiner Website-Prüfungen fehlende Cache-Ausnahmen für die Lightbox speichern','Save missing lightbox cache exclusions on each website check I run'));
autoLabel.hidden=true;
get('[data-care-note]').after(autoLabel);
autoField.onchange=async()=>{
 const on=autoField.checked;
 if(busy||active()||(on&&!confirm(t('Bei künftigen Prüfungen fehlende Ausnahmen für beide Lightbox-Skripte in unterstützten Plugins speichern? SmartBeaver sichert die zuletzt geänderten Listen und kann betroffene Seiten in Powered Cache leeren.','Save missing exclusions for both lightbox scripts in supported plugins on future checks? SmartBeaver backs up the last changed lists and may clear affected pages in Powered Cache.')))){
  autoField.checked=!on;return;
 }
 busy=true;controls();
 try{
  const res=await api('lightbox_auto',{enabled:on?'1':'0',confirm:'lightbox_auto'});
  autoField.checked=res.enabled;
  status.textContent=res.enabled?t('Ab der nächsten Prüfung aktiv.','Enabled from the next check.'):t('Automatisches Speichern ausgeschaltet. Bestehende Regeln bleiben erhalten.','Automatic saving disabled. Existing rules stay in place.');
 }catch{
  autoField.checked=!on;
  status.textContent=t('Speicherstatus unklar. Seite neu laden und Einstellung prüfen.','Save status unclear. Reload and verify this setting.');
 }finally{busy=false;controls()}
};
// Public-page checks stay in this tab. Never fall back to a logged-in frame.
const guestSupported=window.isSecureContext&&'credentialless' in HTMLIFrameElement.prototype;
const guestLabel=el('label','','sb-h-toggle'),guestAuto=add(guestLabel,'input');
guestAuto.type='checkbox';guestAuto.dataset.guestAuto='';guestAuto.checked=guestSupported;guestAuto.disabled=!guestSupported;
add(guestLabel,'span',guestSupported?
 t('Lightboxen als Gast prüfen. Öffnet öffentliche Seiten mit eingebetteten Diensten in diesem Tab.','Test lightboxes as a guest. Loads public pages and embedded services in this tab.'):
 t('Gasttest hier nicht verfügbar. Verwende einen Browser mit Unterstützung für anmeldefreie Frames über HTTPS.','Guest testing is unavailable. Use a browser that supports credentialless frames over HTTPS.'));
autoLabel.after(guestLabel);
const sizesLabel=el('label','','sb-h-toggle'),sizesAuto=add(sizesLabel,'input');
sizesAuto.type='checkbox';sizesAuto.dataset.restoreSizes='';sizesAuto.checked=false;
add(sizesLabel,'span',t('Bei dieser Prüfung veraltete Dateitypen nach WebP- oder AVIF-Umwandlungen berichtigen, Bildgrößen zuordnen und fehlende Vorschauen ergänzen. Alle Dateien bleiben erhalten. Die Änderungen lassen sich zurücknehmen.','On this check, correct outdated file types after WebP or AVIF conversion, reconnect verified sizes and add missing previews. All files are kept and changes can be undone.'));
guestLabel.after(sizesLabel);
let guestRequest=false,guestRun=null,releaseState={};
const guestMessages={
 ok:t('Bestanden','Passed'),
 unsafe:t('Keine sichere lokale Adresse. Permalink prüfen.','No safe local address. Check the permalink.'),
 blocked:t('Seite nicht erreichbar oder Einbettung gesperrt. Im privaten Fenster prüfen.','Page unavailable or embedding blocked. Check in a private window.'),
 login:t('Angemeldete Ansicht erkannt. Gasttest abgebrochen.','Signed-in page detected. Guest test stopped.'),
 stale:t('Ältere Skriptversion. Nur diese Seite im Cache erneuern.','Old script version. Refresh this page in the cache.'),
 missing:t('Galerie fehlt oder Anzahl weicht ab. Inhalt und Seitencache prüfen.','Gallery missing or count changed. Check content and page cache.'),
 scripts:t('Skriptversion unklar. Zusammenfassung und Ausnahmen prüfen.','Cannot verify script versions. Check combination and exclusions.'),
 open:t('Lightbox öffnet nicht sofort. Verzögerung und Ausnahmen prüfen.','Lightbox did not open immediately. Check script delays and exclusions.'),
 keys:t('Tastatur oder Fokus gestört. Weitere Lightbox-Plugins prüfen.','Keyboard or focus problem. Check other lightbox plugins.'),
 image:t('Bild nicht angezeigt. Bildadresse und Datei prüfen.','Image did not appear. Check its address and file.')
};
function guestUrl(row){
 try{
  const url=new URL(row.guest.url);
  if(url.origin!==location.origin||url.username||url.password||url.hash||!/^(http|https):$/.test(url.protocol)
     ||/\/wp-(admin|login|json|content|includes)\b|\.php(?:\/|$)/i.test(decodeURIComponent(url.pathname))
     ||(url.search&&!['?p='+row.id,'?page_id='+row.id].includes(url.search)))return '';
  return url.href;
 }catch{return ''}
}
function guestWait(test,signal,code,limit=3500){
 const deadline=Date.now()+limit;
 return new Promise((resolve,reject)=>{
  function poll(){
   if(signal.aborted)return reject(Error('stop'));
   try{if(test())return resolve()}catch{return reject(Error('blocked'))}
   if(Date.now()>=deadline)return reject(Error(code));
   setTimeout(poll,45);
  }
  poll();
 });
}
async function guestVisit(url,count,index,keyboard,signal){
 const frame=el('iframe'),prior=document.activeElement;
 frame.credentialless=true;
 if(!frame.credentialless||!guestSupported)throw Error('blocked');
 frame.tabIndex=-1;frame.title=t('Gasttest','Guest test');
 frame.referrerPolicy='no-referrer';
 frame.setAttribute('sandbox','allow-scripts allow-same-origin');
 frame.style.cssText='position:fixed;left:0;top:0;width:100vw;height:100vh;opacity:0;pointer-events:none;z-index:-1;border:0';
 let loaded=false;
 frame.onload=()=>{loaded=true};
 frame.src=url;
 document.body.append(frame);
 try{
  await guestWait(()=>loaded,signal,'blocked',15000);
  const win=frame.contentWindow,doc=frame.contentDocument;
  if(!doc?.body||doc.URL!==url)throw Error('blocked');
  if(doc.body.classList.contains('logged-in')||doc.getElementById('wpadminbar'))throw Error('login');
  const groups=doc.querySelectorAll('ul.sb-folder-gallery.sb-folder-lightbox');
  if(groups.length!==count)throw Error('missing');
  const files=Array.from(doc.scripts,s=>s.src?.split('?')[0].split('/').pop()||'');
  for(const name of ['folder-photoswipe','folder-lightbox']){
   if(files.some(f=>f.startsWith(name+'.')&&f!==name+'.'+root.dataset.version+'.js'))throw Error('stale');
  }
  const anchors=Array.from(groups[index].querySelectorAll(':scope > li > figure > a[href]'));
  const link=anchors[0];
  if(!link||!link.querySelector('img')||!/^https?:$/.test(link.protocol)||!link.getClientRects().length)throw Error('missing');
  // Dispatching a synthetic mouse event does not focus the browsing context.
  frame.focus({preventScroll:true});
  // Stop the default navigation only after the actual viewer has handled the click.
  win.addEventListener('click',e=>e.preventDefault(),{once:true});
  const press=key=>{
   const target=doc.activeElement;
   target.dispatchEvent(new win.KeyboardEvent('keydown',{key,bubbles:true,cancelable:true}));
   target.dispatchEvent(new win.KeyboardEvent('keyup',{key,bubbles:true,cancelable:true}));
  };
  if(keyboard){
   link.focus({preventScroll:true});
   if(doc.activeElement!==link)throw Error('keys');
   // Synthetic Enter has no native activation. Send its zero-detail click explicitly.
   const activate=link.dispatchEvent(new win.KeyboardEvent('keydown',{key:'Enter',bubbles:true,cancelable:true}));
   if(!doc.querySelector('.sb-swipe')){
    if(!activate)throw Error('keys');
    link.click();
   }
  }else link.dispatchEvent(new win.MouseEvent('click',{button:0,detail:1,bubbles:true,cancelable:true,view:win}));
  const viewer=doc.querySelector('.sb-swipe.pswp--open');
  if(!viewer)throw Error('open');
  if(!viewer.contains(doc.activeElement))throw Error('keys');
  const photo=async i=>{
   if(anchors.length>1)await guestWait(()=>viewer.querySelector('.pswp__counter')?.textContent.trim()===(i+1)+' / '+anchors.length,signal,'keys');
   await guestWait(()=>Array.from(viewer.querySelectorAll('img.pswp__img:not(.pswp__img--placeholder)')).some(img=>{
    const r=img.getBoundingClientRect();
    return img.src===anchors[i].href&&img.complete&&img.naturalWidth>0&&r.height>0&&r.left<=win.innerWidth/2&&r.right>=win.innerWidth/2;
   }),signal,'image',5500);
  };
  if(anchors.length>1){
   press('ArrowRight');await photo(1);
   press('ArrowLeft');
  }
  await photo(0);
  press('Tab');
  if(!viewer.contains(doc.activeElement)||doc.activeElement===viewer)throw Error('keys');
  press('Escape');
  await guestWait(()=>!viewer.isConnected&&doc.activeElement===link,signal,'keys');
  if(!['folder-photoswipe','folder-lightbox'].every(n=>files.includes(n+'.'+root.dataset.version+'.js')))throw Error('scripts');
 }finally{
  const focused=document.activeElement===frame;
  frame.remove();
  if(focused&&prior?.isConnected)prior.focus({preventScroll:true});
 }
}
function guestView(){
 const targets=items.filter(row=>row.type==='post'&&row.guest?.count>0);
 const state=releaseState;
 if(state?.version&&Array.isArray(state.services)&&state.services.length){
  const summary=fold(plan,t('Seiten-Cache nach dem Update','Page cache after update')+' · '+state.version);
  add(summary,'p',state.services.join(', '));
  add(summary,'p',t('Seiten an den Cache gemeldet','Pages sent to cache providers')+' · '+fmt(state.pages)+
   (state.done?'':t(' · läuft noch',' · in progress')));
  add(summary,'small',t('Übersprungen','Skipped')+' · '+fmt(state.skipped)+t(' · Fehler',' · Errors')+' · '+fmt(state.failed)+
   t(' · Ohne Bestätigung oder kein Cache-Eintrag',' · Unconfirmed or no cached entry')+' · '+fmt(state.unconfirmed));
 }
 if(!targets.length)return;
 const box=add(plan,'section','','sb-h-plan');box.dataset.guestPanel='';
 add(box,'h3',t('Lightboxen als Gast','Lightboxes as a guest')+' · '+fmt(targets.length)+' '+t('Seiten','pages'));
 add(box,'p',t('Pro Galerie zwei Aufrufe ohne Anmeldung. Simuliert Klick und Tastatur, prüft Bildwechsel, Fokus und Esc. Lass den Tab geöffnet.','Two signed-out loads per gallery. Simulates click and keyboard activation and checks photo changes, focus and Escape. Keep this tab open.'));
 if(!guestSupported){add(box,'p',guestLabel.textContent);return}
 const note=add(box,'p');note.setAttribute('role','status');
 const list=add(box,'div');
 const run=btn(box,t('Als Gast prüfen','Check as guest'),begin);
 const stop=btn(box,t('Gasttest stoppen','Stop guest test'),()=>guestRun?.abort());
 run.dataset.guestRun='';stop.dataset.guestStop='';stop.hidden=true;
 async function begin(){
  if(guestRun||busy||active()||!box.isConnected)return;
  const controller=guestRun=new AbortController(),signal=controller.signal;
  run.hidden=true;stop.hidden=false;list.replaceChildren();
  let passed=0,total=0;
  try{
   for(const row of targets){
    if(signal.aborted||!box.isConnected)break;
    const url=guestUrl(row);
    let code='ok';
    note.textContent=fmt(total+1)+' / '+fmt(targets.length)+' · '+row.name;
    try{
     if(!url)throw Error('unsafe');
     for(let i=0;i<row.guest.count;i++){
      await guestVisit(url,row.guest.count,i,false,signal);
      await guestVisit(url,row.guest.count,i,true,signal);
     }
    }catch(error){code=Object.hasOwn(guestMessages,error.message)?error.message:'blocked'}
    if(signal.aborted||!box.isConnected)break;
    total++;
    if(code==='ok')passed++;
    const line=add(list,'p','',code==='ok'?'':'sb-h-attention');
    line.dataset.guestResult=code;line.style.overflowWrap='anywhere';
    if(url){const a=link(line,row.name,url);a.target='_blank';a.rel='noopener noreferrer'}
    else add(line,'strong',row.name);
    line.append(' · '+guestMessages[code]);
   }
   note.textContent=(signal.aborted?t('Gestoppt','Stopped'):t('Gasttest abgeschlossen','Guest test complete'))+
    ' · '+fmt(passed)+' / '+fmt(total)+' '+t('Seiten bestanden','pages passed')+' · '+root.dataset.version;
  }finally{run.hidden=false;stop.hidden=true;guestRun=null}
 }
 if(guestRequest===job.run&&job.stage==='done'){
  guestRequest=false;
  setTimeout(begin,0);
 }
}
function lightboxView(report){
 guestView();
 if(!report||(!report.error&&!report.plugins?.length&&!report.undo))return;
 const box=add(plan,'section','','sb-h-plan');box.dataset.lightboxCache='';
 add(box,'h3',t('Lightbox und Cache','Lightbox and cache'));
 if(report.error){
  add(box,'p',t('Die Cache-Regeln konnten nicht geprüft werden. Der übrige Bericht ist verfügbar.','Cache rules could not be checked. The rest of the report is available.'));
  return;
 }
 add(box,'p',t('Veröffentlichte Seiten mit Lightbox','Published pages with a lightbox')+' · '+fmt(report.pages)+(report.more?'+':''));
 const states={
  covered:t('Ausnahmen vorhanden','Exclusions saved'),
  off:t('Keine relevante Optimierung aktiv','No relevant optimization enabled'),
  filter:t('SmartBeaver ergänzt die Ausnahmen beim Laden','SmartBeaver supplies exclusions at runtime'),
  review:t('Einstellungen von Hand prüfen','Review settings manually'),
  missing:t('Fehlende Einträge','Missing entries')
 };
 for(const row of report.plugins){
  const methods=row.methods.map(m=>m==='delay'?t('Verzögerung','Delay'):t('Zusammenfassen','Combine'));
  add(box,'p',[row.name,...new Set(methods),states[row.state]+(row.missing?' · '+row.missing:'')].join(' · '));
 }
 if(report.more)add(box,'small',t('Die Regelprüfung umfasst die ersten 50 Treffer. Der Gasttest nutzt alle im Bericht gefundenen Lightboxen.','The rule check covers the first 50 matches. Guest testing uses all lightboxes in this report.'));
 if(report.saved?.length){
  add(box,'p',(report.operation==='undo'?t('Zurückgenommen','Undone'):t('Gespeichert','Saved'))+' · '+report.saved.join(', '));
  if(report.saved.includes('Powered Cache'))add(box,'small',t('Einzelne Cache-Seiten entfernt','Individual cached pages cleared')+' · '+fmt(report.refreshed));
  add(box,'p',t('Starte den Gasttest, um die Änderungen zu prüfen.','Run the guest test to check the changes.'));
 }
 if(report.failed?.length)add(box,'p',t('Nicht bestätigt. Bitte prüfen','Unconfirmed. Please review')+' · '+report.failed.join(', '),'sb-h-attention');
 if(report.autoError)add(box,'p',t('Automatische Änderung nicht bestätigt. Bitte erneut prüfen.','Automatic change unconfirmed. Run a fresh check.'),'sb-h-attention');
 if(report.backupError)add(box,'p',t('Letzte Sicherung nicht überprüfbar. Automatik und Rücknahme pausieren. Manuelles Speichern ersetzt diese Sicherung.','The last backup could not be verified. Automatic saving and rollback are paused. Saving manually replaces that backup.'),'sb-h-attention');
 if(report.ticket||report.plugins.some(p=>p.state==='review')){
  add(box,'p',t('Wartet der Bildbetrachter auf eine Eingabe, kann sich beim ersten Klick die Bilddatei öffnen. SmartBeaver ergänzt nur fehlende Regeln für die beiden Skripte.','If the viewer waits for interaction, the first click may open the image file. SmartBeaver adds only missing rules for the two scripts.'));
 }
 const act=(kind,ticket)=>{
  const undo=kind==='undo';
  const msg=undo?t('Letzte Einträge entfernen? Später bearbeitete Listen bleiben erhalten.','Remove the last additions? Lists edited since then will be left alone.'):
    t('Fehlende Ausnahmen in den angezeigten Cache-Plugins speichern? Die letzte Sicherung der Listen wird ersetzt.','Save missing exclusions in the listed cache plugins? This replaces the last backup of these lists.');
  const refresh=report.plugins.some(p=>p.name==='Powered Cache')?t(' Powered Cache kann dafür einzelne Galerieseiten neu aufbauen.',' Powered Cache may rebuild individual gallery pages.'):'';
  const again=undo&&autoField.checked?t(' Bei der nächsten Prüfung werden fehlende Regeln erneut ergänzt.',' Missing rules will be added again during the next check.'):'';
  if(!busy&&!active()&&confirm(msg+refresh+again))control('lightbox',{kind,ticket,confirm:'lightbox'});
 };
 if(report.ticket)btn(box,t('Ausnahmen automatisch eintragen','Add missing exclusions'),()=>act('fix',report.ticket),true);
 if(report.undo)btn(box,t('Letzte Einträge zurücknehmen','Undo last additions'),()=>act('undo',report.undo));
 const d=fold(box,t('Welche Skripte betrifft das?','Which scripts are affected?'));
 for(const path of report.paths)add(d,'code',path).style.cssText='display:block;overflow-wrap:anywhere;white-space:normal';
 add(d,'small',t('Die Pfade gelten auch nach einem Update. Powered Cache, LiteSpeed Cache, SiteGround und WP Rocket erhalten zusätzlich Ausnahmen zur Laufzeit. Diese gelten, solange SmartBeaver aktiv ist.','The paths also cover updates. Powered Cache, LiteSpeed Cache, SiteGround and WP Rocket also receive runtime exclusions while SmartBeaver is active.'));
}
function systemView(s){
 const d=fold(plan,t('Server, Cache und WordPress-Daten','Server, cache and WordPress data'));
 line(d,t('Freier Speicher','Free disk space'),size(s.free)+' · PHP '+s.memory+' · '+s.seconds+' s');
 line(d,t('Bildverarbeitung','Image processing'),s.engines.join(' / ')+' · '+s.formats.join(', '));
 if(!s.writable)add(d,'p',why('write'));
 if(!s.private)add(d,'p',why('backup'));
 if(s.cacheSteps?.length||s.cacheReview){
  if(s.cacheSteps?.length)line(d,t('Cache-Reihenfolge','Cache order'),s.cacheSteps.join(' → '));
  link(d,s.cacheReview?t('Cache-Einrichtung prüfen','Review cache configuration'):t('Cache leeren','Clear cache'),'#optimize');
 }else line(d,t('Seiten-Cache','Page cache'),s.cache?t('Lokale Integration erkannt. Als Gast testen.','Local integration found. Test as a guest.'):t('Keine lokale Integration erkannt. Hosting oder CDN prüfen.','No local integration found. Check hosting or CDN.'));
 for(const [k,list] of Object.entries(s.plugins))if(list.length>1&&!(k==='images'&&s.optimizers))line(d,t('Mögliche Überschneidung','Possible overlap')+' · '+k,list.join(', '));
 if(s.optimizers?.direct?.length)line(d,t('Temporäre Ausnahmen für bearbeitete Bilder','Temporary exclusions for images being edited'),s.optimizers.direct.join(', '));
 if(s.optimizers?.other?.length)line(d,t('Datei wird geprüft, keine direkte Warteschlangensteuerung','File checks only, no direct queue control'),s.optimizers.other.join(', '));
 for(const name of s.links)line(d,t('Widget oder Websitebild prüfen','Review widget or site image'),name);
 const names={revisions:t('Revisionen','Revisions'),expired:t('Abgelaufene Zwischenspeicher','Expired transients'),orphanMeta:t('Metadaten ohne Beitrag','Metadata without a post'),autoload:t('Automatisch geladene Optionen','Autoloaded options'),late:t('Überfällige Aufgaben','Overdue tasks'),unbound:t('Aufgaben ohne aktuell geladenen Handler','Tasks without a currently loaded callback')};
 for(const [key,n] of Object.entries(s.counts))line(d,names[key],key==='autoload'?size(n):fmt(n));
 for(const r of s.large||[])line(d,r.option_name,size(Number(r.bytes)));
 add(d,'p',t('Diese Hinweise ändern keine fremden Plugin-Daten. Vor einer Bereinigung Zuständigkeit und Sicherung prüfen.','These checks leave other plugins’ data untouched. Check ownership and backups before cleanup.'));
}
function dashboard(){
 guestRun?.abort();
 plan.replaceChildren();historyView();
 nameReport.replaceChildren();namesSummary.textContent=namesTitle;
 if(!job?.stage||active())return;
 const s=job.system,done=job.stage==='finished',media=items.filter(r=>r.type==='media');
 const proposed=new Set(media.flatMap(r=>r.sizeRepair?.files||[]));
 const posts=items.filter(r=>r.type==='post'&&r.links?.length),disk=items.filter(r=>r.type==='disk'&&!proposed.has(r.name));
 const labels=items.filter(r=>r.names),nameStats=labels.map(r=>r.names);
 fileIndex.clear();
 for(const r of disk.filter(v=>v.import)){
  const name=r.name.split('/').pop();if(!fileIndex.has(name))fileIndex.set(name,[]);
  fileIndex.get(name).push(r);
 }
 const failed=items.filter(r=>r.type==='failed');
 partial=items.some(r=>r.findings?.includes('partial'));
 const shared=group(media,'path'),identical=group(media,'hash').map(g=>[...new Map(g.map(r=>[r.path,r])).values()]).filter(g=>g.length>1);
 const similar=group(media,'visual').filter(g=>new Set(g.map(r=>r.hash)).size>1);
 const problems=media.filter(r=>r.findings?.length),canRepair=r=>r.optimizerType||r.actions?.metadata||r.actions?.rebuild||r.actions?.sizes;
 const manual=problems.filter(r=>!canRepair(r)),repair=problems.filter(canRepair);
 const corrected=media.filter(r=>r.correctedType);
 if(corrected.length)paged(plan,t('Dateityp automatisch berichtigt','File type corrected automatically'),corrected,(box,row)=>edit(line(box,row.name,row.correctedType),row.id));
 const restored=media.filter(r=>r.restoredSizes);
 if(restored.length){
  const summary=add(plan,'section','','sb-h-plan');summary.dataset.sizesSaved='';
  add(summary,'h3',t('Bildgrößen automatisch repariert','Image sizes repaired automatically')+' · '+fmt(restored.length));
  const n=restored.reduce((a,r)=>a+r.restoredSizes.linked.length,0),m=restored.reduce((a,r)=>a+r.restoredSizes.created.length,0);
  add(summary,'p',t(n+' zugeordnet · '+m+' neu erstellt. Rücknahme unter „Reparaturen und Quarantäne“.',n+' reconnected · '+m+' created. You can undo these changes under “Undo repairs”.'));
  paged(summary,t('Reparierte Bilder','Repaired images'),restored,(box,row)=>{
   const lineBox=line(box,row.name,[...row.restoredSizes.linked,...row.restoredSizes.created].join(', '));
   edit(lineBox,row.id);
  });
 }
 const extra=media.filter(r=>r.legacy),backup=media.filter(r=>r.archive);
 const sizes=media.filter(r=>r.widths?.length);
 const webp=media.filter(r=>r.webp),mobile=media.filter(r=>r.width);
 const metrics=add(plan,'div','','sb-h-metrics');
 const metric=(label,v,warn=false)=>{const a=add(metrics,'div',label,warn?'sb-h-attention':'');add(a,'strong',fmt(v))};
 if(done){
  metric(t('Abgeschlossen','Completed'),job.ok);
  metric(t('Nachprüfen','Recheck'),job.skipped,job.skipped>0);
  metric(t('Umgewandelt','Converted'),media.filter(r=>r.result?.converted).length);
  metric(t('Original behalten','Original kept'),media.filter(r=>r.result?.kept).length);
  const end=add(plan,'section','','sb-h-plan');end.dataset.careFinished='';
  add(end,'h3',t('Ergebnis des Laufs','Run results'));
  const worked=media.filter(r=>r.result),results=worked.map(r=>r.result);
  add(end,'p',t('Bilddaten korrigiert oder Vorschauen neu erstellt','Image details fixed or previews rebuilt')+' · '+results.filter(r=>r.fixed).length+'   /   '+t('Mobile Vorschauen','Mobile previews')+' · '+results.filter(r=>r.preview).length);
  if(results.some(r=>Number.isFinite(r.before)))add(end,'p',t('Bearbeitete Bilddateien','Processed image files')+' · '+size(sum(results,'before'))+' → '+size(sum(results,'after'))+' · '+t('Zusätzliche Sicherungen','Additional backups')+' '+size(sum(results,'backup')));
  if(results.some(r=>r.converted||r.preview)){
   const undo=btn(end,t('WebP und mobile Vorschauen zurücknehmen','Undo WebP and mobile previews'),()=>{});undo.dataset.restoreBatch=job.batch;
  }
  paged(end,t('Offene Fälle nach dem Lauf','Remaining issues'),worked.filter(r=>r.result?.problem||r.result?.review),entry);
  if(results.some(r=>r.fixed))add(end,'p',t('Unter „Reparaturen und Quarantäne“ kannst du einzelne Korrekturen zurücknehmen. Falls du Bilder umgewandelt hast, nimm zuerst die Umwandlung zurück.','Restore individual corrections under “Undo repairs”. If you converted images, undo those conversions first.'));
  add(end,'p',t('Prüfe erneut, um die verbleibenden Aufgaben zu sehen.','Check again to see the remaining tasks.'));
  lightboxView(s.lightbox);
  return;
 }else{
  metric(t('Bilder geprüft','Images checked'),media.length);
  metric(t('Reparierbar','Repairable'),repair.length);
  metric(t('Selbst prüfen','Review'),manual.length+failed.length,!!(manual.length+failed.length));
  const affected=new Set([...posts,...labels.filter(r=>r.names.manual)].map(r=>r.id));
  metric(t('Inhalte mit Hinweisen','Content to review'),affected.size,!!affected.size);
  if(media.length){
   const rate=(media.length-problems.length)*100/media.length;
   const bar=add(plan,'div','','sb-care-rate');
   add(bar,'span',fmt(media.length-problems.length)+t(' von ',' of ')+fmt(media.length)+t(' Bildern ohne erkennbare Dateifehler',' images without detected file issues')+' · '+fmt(rate)+' %');
   const progress=add(bar,'progress');progress.max=100;progress.value=rate;progress.setAttribute('aria-label',bar.textContent);
  }
  lightboxView(s.lightbox);
  const actions=add(plan,'section','','sb-h-plan');add(actions,'h3',t('Empfohlene Schritte für Bilder','Recommended image actions'));
  const options=[];
  function choice(key,n,checked){
   if(!n)return;
   const label=add(actions,'label','','sb-h-toggle'),input=add(label,'input');input.type='checkbox';input.checked=checked;input.value=key;
   add(label,'span',kinds[key]+' · '+fmt(n));options.push(input);
  }
  choice('mime',media.filter(r=>r.optimizerType).length,true);
  choice('sizes',media.filter(r=>r.actions?.sizes).length,true);
  choice('metadata',media.filter(r=>r.actions?.metadata).length,true);
  choice('rebuild',media.filter(r=>r.actions?.rebuild).length,true);
  choice('preview',mobile.length,true);
  if(s.private&&s.webp)choice('webp',webp.length+repair.filter(r=>r.convertible&&!r.actions?.sizes).length,false);
  else if(webp.length)add(actions,'p',s.private?t('WebP wird vom Server nicht unterstützt.','The server does not support WebP.'):why('backup'));
  if(options.length){
   add(actions,'p',t('Änderungen gelten überall, wo du die Bilder verwendest. SmartBeaver prüft die Auswahl erneut und sichert den bisherigen Stand.','Changes apply wherever you use the images. SmartBeaver rechecks the selection and saves the previous state.'));
   if(options.some(o=>o.value==='webp'))add(actions,'small',t('WebP ändert Bildadressen. Reparierte Bilder werden ebenfalls auf Eignung geprüft. Qualität ','WebP changes image addresses. Repaired images are also checked for eligibility. Quality ')+s.quality+'.');
   const b=btn(actions,t('Auswahl durchführen','Apply selection'),()=>{
    const choices=options.filter(i=>i.checked).map(i=>i.value);
    const msg=choices.map(k=>kinds[k]).join('\n')+'\n\n'+t('Hast du eine aktuelle Sicherung von Datenbank und Uploads? Auswahl jetzt starten?','Do you have a current backup of the database and uploads? Start now?');
    if(choices.length&&confirm(msg))control('apply',{confirm:'apply',kinds:choices.join(',')});
   },true);
   b.dataset.careApply='';
   const changed=()=>{
    const web=options.find(o=>o.value==='webp');
    if(web){
     const count=webp.length+repair.filter(r=>r.convertible&&!r.actions?.sizes&&options.some(o=>o.checked&&r.actions?.[o.value])).length;
     web.disabled=!count;
     if(!count)web.checked=false;
     web.nextElementSibling.textContent=kinds.webp+' · '+fmt(count);
    }
    b.disabled=!options.some(i=>i.checked);
   };
   options.forEach(i=>i.onchange=changed);changed();
  }else add(actions,'p',t('Keine automatischen Bildkorrekturen empfohlen.','No automatic image changes recommended.'));
 }
 const gallery=s.gallery||{};
 if(failed.length||partial||gallery.partial)add(plan,'p',t('Einige Einträge ließen sich nur teilweise prüfen. Öffne die Hinweise zu diesen Einträgen.','Some items could only be partially checked. Open their details below.'),'sb-care-warning');
 if(gallery.missing||gallery.empty||gallery.pairs){
  const hint=line(plan,t('Galerien prüfen','Review galleries'),[gallery.missing?t('Ungültige Bildverweise','Invalid photo references')+' · '+gallery.missing:'',
   gallery.empty?t('Leere Serien','Empty series')+' · '+gallery.empty:'',gallery.pairs?t('Unvollständige Paare','Incomplete pairs')+' · '+gallery.pairs:''].filter(Boolean).join(' / '));
  link(hint,t('Auswahl öffnen','Review selection'),'#check');
 }
 paged(plan,t('Manuell zu prüfende Bilder','Images to review'),manual,entry);
 paged(plan,t('Vorgeschlagene Reparaturen','Suggested repairs'),repair,entry);
 paged(plan,t('Bildverweise in Inhalten','Image links in content'),posts,entry);
 if(labels.length){
  const d=nameReport;
  namesSummary.textContent=namesTitle+' · '+sum(nameStats,'fixed')+t(' automatisch beschriftet · ',' automatically named · ')+sum(nameStats,'manual')+t(' prüfen',' to review');
  add(d,'p',t('Die Prüfung liest den gespeicherten Inhalt. Für dynamische Elemente zusätzlich die Vorschau testen. Bei Buttons ohne Seitenziel die Aktion beschreiben, zum Beispiel „Menü öffnen“.','This check reads saved content. Use the preview to check dynamic elements too. Describe the action of buttons without a destination, such as “Open menu”.'));
  paged(d,t('Betroffene Inhalte','Affected content'),labels,(box,r)=>{
   const section=line(box,r.name,r.names.fixed+t(' ergänzt · ',' added · ')+r.names.manual+t(' offen',' unresolved'));edit(section,r.id);
   for(const a of r.names.examples)add(section.firstChild,'small',a.tag+' '+a.path+' · '+(a.title||t('Beschriftung prüfen','Review label')));
  });
 }
 paged(plan,t('Nicht vollständig geprüft','Incomplete checks'),failed,entry);
 const storage=fold(plan,t('Doppelte Bilder und belegter Speicher','Duplicate photos and disk space'));
 storage.className='sb-care-space';storage.open=expert;
 const dupeBytes=identical.reduce((n,g)=>n+(g.length-1)*g[0].bytes,0);
 add(storage,'p',t('Bytegleiche Kopien','Identical copies')+' · '+size(dupeBytes)+'   /   '+t('Frühere Größen','Legacy sizes')+' · '+size(sum(extra,'legacy'))+'   /   '+t('Ohne Mediathek-Zuordnung','No library match')+' · '+size(sum(disk,'bytes')));
 add(storage,'small',t('Die Mengen können sich überschneiden. Sie zeigen belegten Platz. Auch externe Seiten können Dateien verwenden. Quarantäne verlagert Daten und spart zunächst keinen Speicher.','These volumes may overlap. They show occupied space. Other sites may link to files. Quarantine moves data and does not immediately free space.'));
 const renderGroup=(a,g)=>{
  const section=add(a,'section','','sb-care-group'),first=g[0];
  for(const r of g){
   const row=line(section,r.name,size(r.bytes));edit(row,r.id);
   if(r!==first&&first.duplicateToken&&r.duplicateToken&&first.folder===r.folder&&first.hash===r.hash&&first.path!==r.path){
    const message=t('Für das Vollbild auf der Website dieselbe WordPress-Bildadresse verwenden wie für ','Use the same WordPress full-size image URL on the website as ')+first.name+
     t('? Beide Originale und Medien-IDs bleiben bestehen. Das spart keinen Speicherplatz.','? Both originals and IDs stay in place. This saves no disk space.');
    const b=btn(row,t('Adresse teilen mit #','Share URL with #')+first.id,e=>one(e.currentTarget,'duplicate',{ticket:r.duplicateToken,id:r.id,target:first.id,targetToken:first.duplicateToken},message,r));
    b.classList.add('sb-care-advanced');
   }
  }
 };
 paged(storage,t('Mehrere Einträge für eine Datei','Entries sharing one file'),shared,renderGroup);
 paged(storage,t('Identische Dateien','Identical files'),identical,renderGroup);
 paged(storage,t('Optisch ähnliche Bilder zum Vergleichen','Visually similar photos to compare'),similar,renderGroup);
 paged(storage,t('Alte Größen ohne erkannten Direktverweis','Old sizes without detected direct links'),backup,entry);
 paged(storage,t('Upload-Dateien ohne sichere Zuordnung','Uploads without a clear match'),disk,entry);
 const more=fold(plan,t('Bildgrößen und Alternativtexte','Image sizes and alternative text'));
 if(gallery.heights?.length)line(more,t('Fast identische Bildhöhen','Nearly identical image heights'),gallery.heights.join(' · '));
 paged(more,t('Mobile Vorschauen nach Breite','Mobile previews by width'),sizes,(box,r)=>{edit(line(box,r.name,r.widths.join(' / ')+' px'),r.id)});
 paged(more,t('Leerer Alternativtext (bei Dekoration zulässig)','Empty alternative text (valid for decorative images)'),media.filter(r=>r.alt),(box,r)=>edit(line(box,r.name),r.id));
 paged(more,t('Frühere Bildgrößen','Legacy sizes'),extra,(box,r)=>edit(line(box,r.name,size(r.legacy)),r.id));
 link(more,t('Bildgrößen verwalten','Manage sizes'),'#images');
 systemView(s);
 add(plan,'small',t('Geprüft wurden zugängliche WordPress-Inhalte und Bilddateien im Upload-Stamm und in Jahres- und Monatsordnern. Dynamische Einbettungen, externe Speicher und individuelle Plugin-Tabellen können fehlen.','Checked accessible WordPress content and images in the uploads root and date folders. Dynamic embeds, external storage and custom plugin tables may be missing.'));
}
function controls(){
 const live=active(),paused=job?.paused;
 start.hidden=live;start.disabled=!ready||busy;
 start.textContent=job?.stage?t('Erneut prüfen','Check again'):t('Website prüfen','Check website');
 pause.hidden=!live;stop.hidden=job?.stage!=='apply';
 pause.textContent=paused?t('Fortsetzen','Resume'):t('Anhalten','Pause');
 meter.hidden=!live;
 autoField.disabled=busy||live||!ready;
 sizesAuto.disabled=busy||live||!ready;
 if(live)sizesAuto.checked=!!job.restoreSizes;
 guestAuto.disabled=!guestSupported||busy||live||!ready;
 autoLabel.hidden=!autoField.checked&&(!job?.system?.lightbox?.canAuto||live);
 get('[data-care-note]').hidden=!!job?.stage||autoField.checked||sizesAuto.checked;
 if(!live)return;
 const counts=job.stage==='disk'?fmt(job.files)+t(' Dateien geprüft',' files checked'):job.stage==='scan'?fmt(job.count)+t(' Einträge geprüft',' records checked'):fmt(job.worked)+t(' Einträge verarbeitet',' records processed');
 status.textContent=(paused?t('Pausiert','Paused')+' · ':'')+counts+' · '+(job.system.cron?t('Fortschritt auf dem Server gespeichert.','Progress saved on server.'):t('WordPress-Cron ist deaktiviert. Zum Weiterarbeiten geöffnet lassen.','WordPress cron is disabled. Keep this page open to continue.'));
 if(job.stage==='disk')meter.removeAttribute('value');
 else {meter.max=Math.max(1,job.stage==='apply'?job.chunks:job.max);meter.value=job.stage==='apply'?job.index:job.cursor}
}
let requested='',delay=400;
async function sync(){
 const data=await api('status');job=data.job?.stage?data.job:null;log=data.history;items=[];partial=false;
 autoField.checked=!!data.lightboxAuto;
 releaseState=data.release||{};
 if(active()){plan.replaceChildren();history.replaceChildren();return}
 sizesAuto.checked=false;
 if(job?.chunks){
  for(let i=0;i<job.chunks;){
   const data=await api('rows',{run:job.run,index:i});
   if(data.end<=i)throw Error('read');
   items.push(...data.rows);i=data.end;
  }
 }
 dashboard();
}
async function control(mode,values={}){
 if(busy){if(['pause','stop'].includes(mode))requested=mode;return}
 guestRun?.abort();
 busy=true;clearTimeout(timer);controls();plan.inert=true;history.inert=true;
 try{
  status.textContent=mode==='tick'?status.textContent:t('Wird geladen …','Loading…');
  if(mode==='status')await sync();
  else{
   job=await api(mode,{run:job?.run||'',...values});
   if(mode==='start')guestRequest=guestAuto.checked&&guestSupported?job.run:false;
   if(active()){plan.replaceChildren();history.replaceChildren();nameReport.replaceChildren();namesSummary.textContent=namesTitle}
   else await sync();
  }
  ready=true;delay=400;
  if(!active())status.textContent=Number.isFinite(job?.at)?t('Stand · ','Last updated · ')+new Date(job.at*1000).toLocaleString():'';
 }catch(e){
  ready=true;delay=Math.min(30000,delay*2);
  status.textContent=why(e.message);
  if(e.message==='protected')requested='blocked';
  if(!active()){
   const retry=btn(status,t('Stand abrufen','Reload status'),()=>control('status'));retry.style.marginLeft='10px';
  }
 }finally{
  busy=false;plan.inert=false;history.inert=false;
  const error=status.textContent;controls();
  if(delay>400)status.textContent=error;
  if(requested==='blocked'){requested='';return}
  if(requested&&active()){
   const next=requested;requested='';control(next,{confirm:next});return;
  }
  requested='';
  if(active()&&!job.paused)timer=setTimeout(()=>control(delay>400?'status':'tick'),delay);
 }
}
async function one(b,mode,values,prompt,row){
 if(busy||active()||!confirm(row.name+'\n\n'+prompt))return;
 busy=true;controls();b.disabled=true;const box=b.parentNode;
 try{
  const result=await api(mode,{...values,confirm:mode});
  const msg=t('Erledigt. Für einen aktuellen Bericht erneut prüfen.','Done. Check again to update the report.');
  status.textContent=msg;add(box,'small',msg);
  if(result.id)edit(box,result.id);
  if(mode!=='undo')b.remove();
  if(mode!=='purge'&&plan.querySelector('[data-care-apply]')){
   const a=plan.querySelector('[data-care-apply]');
   a.parentNode.inert=true;
   a.parentNode.before(el('p',t('Einzelne Bilder wurden geändert. Prüfe erneut, bevor du weitere Empfehlungen gesammelt anwendest.','Some images changed. Check again before applying more recommendations in bulk.'),'sb-care-warning'));
  }
  log=(await api('history')).history;historyView();
  if(['undo','purge'].includes(mode)&&history.firstChild)history.firstChild.open=true;
 }catch(e){status.textContent=why(e.message);add(box,'small',status.textContent)}
 finally{busy=false;controls()}
}
get('[data-care-names]').onchange=async e=>{
 const field=e.currentTarget,msg=get('[data-name-status]');
 field.disabled=true;
 try{
  const res=await api('naming',{enabled:field.checked?'1':'0',confirm:'naming'});
  field.checked=res.enabled;
  msg.textContent=t('Gespeichert. Prüfe die Website erneut und leere bei Bedarf externe Caches.','Saved. Run the website check again and clear external caches if necessary.');
 }catch{field.checked=!field.checked;msg.textContent=t('Speicherstatus unklar. Seite neu laden und Einstellung prüfen.','Save status unclear. Reload and verify this setting.')}
 finally{field.disabled=false}
};
sizesAuto.onchange=controls;
start.onclick=()=>control('start',sizesAuto.checked?{restore_sizes:'1',confirm:'restore_sizes',fix_types:'1',confirm_types:'fix_types'}:{});
pause.onclick=()=>control(job.paused?'resume':'pause');
stop.onclick=()=>{if(confirm(t('Nach dem aktuellen Schritt beenden? Abgeschlossene Änderungen bleiben erhalten.','End after the current step? Completed changes are kept.')))control('stop',{confirm:'stop'})};
get('[data-care-devices]').onclick=async e=>{
 const b=e.currentTarget,host=get('[data-care-timing]'),render=document.querySelector('#sb-rendering');
 b.disabled=true;host.replaceChildren();
 const widths=[320,390,430,768,1440,1920];
 for(const width of widths){
  const row=line(host,width+' px',t('Messung läuft …','Measuring…')),note=row.querySelector('small');
  try{
   const {url}=await api('probe',{id:0});
   const r=await render.sbMeasure(url,get('[data-care-frame]'),width);
   note.textContent=fmt(r.load)+' ms · '+r.requests+' '+t('Anfragen','requests')+' · LCP '+(r.lcp?fmt(r.lcp)+' ms':'–')+' · CLS '+(r.shift??0).toFixed(3);
   for(const issue of r.issues||[])add(row.firstChild,'small',issue);
   if(r.suggestions?.length)add(row.firstChild,'small','CSS · async · '+r.suggestions.join(', '));
   if(r.defer?.length)add(row.firstChild,'small','JS · defer · '+r.defer.join(', '));
  }catch{note.textContent=t('Keine Messdaten. Öffentliche Startseite und Vorschau prüfen.','No data. Check the public homepage and preview.')}
 }
 add(host,'small',t('Einzelmessungen im aktuellen Browser mit dessen Pixeldichte. Cache und Verbindung beeinflussen die Werte.','Single measurements at the current browser’s pixel density. Cache and connection affect results.'));
 link(host,t('Änderungen in der Rendering-Vorschau vergleichen','Compare changes in the rendering preview'),'#rendering');
 b.disabled=false;
};
control('status');
})();

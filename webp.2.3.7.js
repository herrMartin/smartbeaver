jQuery(function($){
 const root=document.querySelector('#sb-webp');
 if(!root)return;
 const find=s=>root.querySelector(s),t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const qty=find('[name=quality]'),photo=find('[data-photo]'),backup=find('[data-backup]'),msg=find('[data-progress]'),preview=find('[data-preview]');
 const scan=find('[data-scan]'),sample=find('[data-sample]'),one=find('[data-single]'),all=find('[data-run]'),stop=find('[data-stop]');
 const results=find('[data-results]'),conversion=find('[data-conversion]'),errors=find('[data-errors]');
 const issues=find('[data-scan-issues]'),repairAll=find('[data-repair-all]'),repairs=new Map(),rows=new Map();
 const resume=find('[data-webp-resume]');
 const resumeKey='sb-webp-v1-'+(resume?.dataset.webpResume||'');
 let saved=null,cursor=null;
 function forgetQueue(){
  saved=cursor=null;
  try{localStorage.removeItem(resumeKey);localStorage.removeItem(resumeKey+'-cursor')}catch{}
 }
 function checkpoint(next,uncertain=0){
  if(!saved)return;
  cursor={next,uncertain,token:saved.token};
  try{localStorage.setItem(resumeKey+'-cursor',JSON.stringify(cursor))}
  catch{forgetQueue()}
 }
 function saveQueue(subset,repair){
  saved={token:Date.now(),repair,quality:qty.value,backup:backup.checked,smaller:find('[data-smaller]').checked,
   entries:subset.map(item=>[item.id,item.name,repair?item.repair.ticket:''])};
  try{localStorage.setItem(resumeKey,JSON.stringify(saved));checkpoint(0)}
  catch{forgetQueue();msg.textContent=t('Browser-Speicher voll oder gesperrt. Bitte den Reiter offen lassen.','Browser storage unavailable. Keep this tab open.')}
 }
 let reviewFilter='all';
 const review=find('[data-review]');
 const filterLabels={all:t('Alle Hinweise','All issues'),repair:t('Reparierbar','Repairable'),manual:t('Manuell prüfen','Manual review')};
 function filterReview(open=false){
  const counts={all:rows.size,repair:repairs.size,manual:rows.size-repairs.size};
  if(!counts[reviewFilter])reviewFilter='all';
  review.hidden=!rows.size;
  for(const button of review.querySelectorAll('[data-filter]')){
   const key=button.dataset.filter;
   button.textContent=filterLabels[key]+' ('+counts[key]+')';
   button.setAttribute('aria-pressed',String(key===reviewFilter));
   button.disabled=working||!counts[key];
  }
  for(const [id,row] of rows){
   row.hidden=reviewFilter!=='all'&&(reviewFilter==='repair')!==repairs.has(id);
  }
  for(const box of [issues,errors]){
   const count=box.querySelectorAll('li:not([hidden])').length;
   box.hidden=!count;
   box.querySelector('summary').textContent=(box===issues?t('Bei der Prüfung','During scan'):t('Bei der Umwandlung','During conversion'))+' · '+count;
   if(open&&count)box.open=true;
  }
  find('[data-repair-offer]').hidden=!repairs.size||reviewFilter==='manual';
 }
 review?.addEventListener('click',event=>{
  const button=event.target.closest('[data-filter]');
  if(button&&!working){reviewFilter=button.dataset.filter;filterReview(true)}
 });
 const size=b=>new Intl.NumberFormat(t('de-DE','en-US'),{maximumFractionDigits:2}).format(b>=1048576?b/1048576:b/1024)+(b>=1048576?' MiB':' KiB');
 const colorError=()=>t('Das Farbprofil konnte auf diesem Server nicht sicher verarbeitet werden.','The color profile could not be processed safely on this server.');
 const reasons={
  alpha:t('Die Transparenz konnte nicht erhalten werden.','Transparency could not be preserved.'),
  converted:t('Der Eintrag ist bereits als WebP gespeichert.','This attachment is already stored as WebP.'),
  metadata:t('Dateipfad oder Bilddaten sind unvollständig oder widersprüchlich.','File path or metadata is incomplete or inconsistent.'),
  missing:t('Hauptdatei fehlt lokal, ist leer oder nicht lesbar.','Main file is missing locally, empty or unreadable.'),
  variant:t('Eine Bildgröße, das Original oder eine Sicherung fehlt lokal oder ist nicht lesbar.','A size, original or backup is missing locally or unreadable.'),
  dimensions:t('Pixelmaße stimmen nicht mit der Mediathek überein.','Pixel dimensions differ from the media library.'),
  animated:t('Animierte PNGs bleiben unverändert.','Animated PNGs are kept unchanged.'),
  invalid_jpeg:t('Bildinhalt und Dateiendung prüfen.','Check image data and file extension.'),
  conflict:t('WebP-Ziel existiert bereits oder wäre doppelt belegt.','WebP destination already exists or would be used twice.'),
  shared:t('Ein anderer Medieneintrag verweist auf dieselbe Datei.','Another attachment references the same file.'),
  ambiguous:t('Dateizuordnung nicht eindeutig. Bitte die Medieneinträge prüfen.','File ownership is unclear. Check attachment records.'),
  protected:t('Eintrag ist geschützt oder wurde bereits geändert.','Attachment is protected or already changed.'),
  changed:t('Datei oder Eintrag wurde während der Prüfung geändert.','File or record changed during processing.'),
  busy:t('Datei gesperrt oder Ordner nicht beschreibbar.','File is locked or folder is not writable.'),
  write:t('Schreiben fehlgeschlagen. Speicherplatz und Rechte prüfen.','Write failed. Check free space and permissions.'),
  backup:t('Private Sicherung fehlgeschlagen. Pfad, Speicherplatz und Rechte prüfen.','Private backup failed. Check path, space and permissions.'),
  links:t('Alte Bildlinks konnten nicht gespeichert werden.','Could not save legacy image links.'),
  color_profile:colorError(),
  unknown:t('Keine eindeutige Serverantwort. Vor erneutem Ersetzen Bilder neu suchen.','Server response unclear. Scan images again before retrying.')
 };
 const advice={
  converted:t('Prüfe das Bild in der Mediathek und die Verlinkung. Ein weiterer Versuch entfällt.','Check the image and its links in the library. No further attempt is needed.'),
  missing:t('Originaldatei aus der Sicherung oder dem Cloud-Speicher an den bisherigen Pfad zurückholen. Dann neu suchen.','Restore the original from a backup or cloud storage to its previous path, then rescan.'),
  variant:t('Die genannte Datei aus der Sicherung wiederherstellen. Bei einem individuellen Zuschnitt die passende Version prüfen.','Restore the named file from backup. Check the correct version for a custom crop.'),
  metadata:t('Im Medieneintrag Dateipfad, Original und zugehörige Größen mit der Sicherung abgleichen. Danach erneut suchen.','Compare the attachment path, original and sizes with a backup, then rescan.'),
  dimensions:t('Original und Vorschauen auf vertauschte Dateien prüfen. Die richtige Version wiederherstellen und neu suchen.','Check for mismatched originals and previews. Restore the correct version and rescan.'),
  shared:t('Den zweiten Medieneintrag ermitteln und die Verwendungen prüfen. Für getrennte Bilder eine eigene Kopie importieren.','Find the other attachment and check its uses. Import a separate copy if both entries are needed.'),
  ambiguous:t('Doppelte Einträge und abweichende Dateipfade zuerst anhand einer Sicherung klären.','Check duplicates and inconsistent file paths against a backup first.'),
  conflict:t('Beide Dateien in der Mediathek prüfen. Gleichnamige Dateien erhalten und bei Bedarf eine eigene Kopie importieren.','Check both files in the library. Keep existing files and import a separate copy if needed.'),
  invalid_jpeg:t('Die Datei lokal öffnen. Bei einem Fehler eine intakte Bilddatei aus der Sicherung einspielen.','Open the file locally. If it fails, restore a valid image from backup.'),
  color_profile:t('Eine Kopie mit eingebettetem sRGB-Profil exportieren oder Imagick mit Farbverwaltung verwenden.','Export a copy with an embedded sRGB profile or use color-managed Imagick.'),
  changed:t('Die Vorschläge sind möglicherweise veraltet. Bilder neu suchen und den aktuellen Stand prüfen.','Proposals may be outdated. Rescan images and review the current state.'),
  busy:t('Laufende Bildbearbeitung abwarten, dann die Schreibrechte des Upload-Ordners prüfen.','Wait for active edits to finish, then check upload folder permissions.'),
  backup:t('Einen beschreibbaren privaten Ordner außerhalb des Webroots prüfen lassen. Danach erneut versuchen.','Check that a writable private folder exists outside the web root, then retry.'),
  protected:t('Bearbeitungsrechte, Papierkorb und aktuellen Dateityp im Medieneintrag prüfen.','Check edit permissions, trash and the current file type.'),
  write:t('Speicher freigeben und dem Webserver Schreibzugriff auf den betroffenen Upload-Ordner geben.','Free disk space and check that the web server can write to the affected upload folder.'),
  unknown:t('Im Medieneintrag zuerst kontrollieren, ob bereits ein WebP gespeichert wurde.','Check the media entry first to see whether a WebP already exists.'),
  links:t('Die WordPress-Datenbank und den Eintrag für frühere Bildlinks prüfen lassen.','Have the WordPress database and legacy image link data checked.'),
  resize:t('Die gewünschte Vorschau aus einer Sicherung wiederherstellen und Bilder neu suchen.','Restore the required preview from backup and rescan images.')
 };
 function proposal(action){
  const dims=action.width+' × '+action.height+' px';
  if(action.kind==='dimensions')return t('Pixelmaße aus der Datei übernehmen','Read dimensions from the file')+' · '+dims;
  if(action.kind==='rebuild')return t('Vorschau aus dem Hauptbild erzeugen','Create preview from the main image')+' · '+dims;
  return t('Neuen WebP-Namen verwenden und vorhandene Datei behalten','Use a new WebP name and keep the existing file')+' · '+action.file;
 }
 function removeIssue(id){
  rows.get(id)?.remove();rows.delete(id);repairs.delete(id);
 }
 function issue(box,item,reason,plan=null){
  removeIssue(item.id);
  const message=Object.hasOwn(reasons,reason)?reasons[reason]:t('Umwandlung fehlgeschlagen. Bilddatei und Serverprotokoll prüfen.','Conversion failed. Check the image and server log.');
  const li=document.createElement('li');
  const link=document.createElement('a');
  link.href=new URL('post.php?post='+Number(item.id)+'&action=edit',new URL(window.ajaxurl,location.href)).href;
  link.textContent='#'+item.id+(item.name?' · '+item.name:'');
  link.target='_blank';link.rel='noopener';
  li.append(link,' — '+message);
  if(item.file&&item.file!==item.name)li.append(' ('+item.file+')');
  if(plan?.ticket&&plan.actions?.length){
   for(const action of plan.actions){
    const hint=document.createElement('small');hint.textContent=proposal(action);li.append(hint);
   }
   const button=document.createElement('button');
   button.type='button';button.className='button';button.dataset.repair=item.id;
   button.textContent=t('Reparieren und umwandeln','Repair and convert');
   button.disabled=true;
   button.onclick=()=>run(false,[repairs.get(item.id)]);
   li.append(button);repairs.set(item.id,{...item,repair:plan,button});
  }else{
   const hint=document.createElement('small');
   hint.textContent=Object.hasOwn(advice,reason)?advice[reason]:t('Bilddatei, WebP-Unterstützung und Serverprotokoll prüfen. Danach Bilder neu suchen.','Check the image, WebP support and server log. Then rescan images.');
   li.append(hint);
   if(reason!=='converted'){
    const check=document.createElement('button');
    check.type='button';check.className='button-link';check.dataset.recheck=item.id;
    check.textContent=t('Dieses Bild erneut prüfen','Recheck this image');
    check.onclick=()=>recheck(item.id);check.disabled=working;li.append(check);
   }
  }
  rows.set(item.id,li);box.querySelector('ul').append(li);box.hidden=false;
 }
 const diff=(a,b)=>size(a)+' → '+size(b)+' ('+(b>a?'+':'')+((b/a-1)*100).toFixed(1)+' %)';
 let items=[],batch='',privateDir=false,working=false,paused=false,timer,revision=0,showing=false;
 const downloads=find('[data-downloads]'),status=find('[data-backup-status]');
 function buttons(){
  for(const button of downloads.querySelectorAll('[data-delete-backup]'))button.disabled=working;
  if(!scan)return;
  resume.hidden=!saved||working;
  if(saved)resume.textContent=t('Unterbrochenen Lauf prüfen und fortsetzen','Check and resume interrupted run')+' ('+Math.max(0,saved.entries.length-cursor.next)+')';
  results.hidden=conversion.hidden=!items.length&&!repairs.size;
  one.hidden=all.hidden=find('[data-compare]').hidden=!items.length;
  filterReview();
  repairAll.textContent=t('Alle reparieren und umwandeln','Repair and convert all')+' ('+repairs.size+')';
  repairAll.disabled=working||!repairs.size||(backup.checked&&!privateDir);
  for(const entry of repairs.values())entry.button.disabled=repairAll.disabled;
  for(const button of root.querySelectorAll('[data-recheck]'))button.disabled=working;
  scan.disabled=qty.disabled=backup.disabled=find('[data-smaller]').disabled=working;
  sample.disabled=photo.disabled=working||!items.length;
  one.disabled=all.disabled=working||!items.length||(backup.checked&&!privateDir);
  all.textContent=t('JPEG und PNG ohne Reparatur umwandeln','Convert JPEG and PNG images without repairs')+' ('+items.length+')';
  find('form button[type=submit]').disabled=working;
 }
 async function request(mode,args={}){
  const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),120000);
  try{
   const res=await fetch(window.ajaxurl,{method:'POST',signal:controller.signal,body:new URLSearchParams({action:root.dataset.action,nonce:root.dataset.nonce,mode,quality:qty?.value||'',...args})});
   const result=await res.json().catch(()=>null);
   if(res.status>=500||!result&&res.ok)throw Error('response');
   if(!res.ok||!result?.success)throw Object.assign(Error(result?.data||'error'),{stop:true});
   return result.data;
  }finally{clearTimeout(timeout)}
 }
 downloads.addEventListener('click',async event=>{
  const button=event.target.closest('[data-delete-backup]');
  if(!button||working)return;
  const row=button.closest('[data-batch]');
  if(!confirm(button.getAttribute('aria-label')+'?\n'+t(
   'Die privaten Originaldateien dieser Sicherung werden dauerhaft vom Server gelöscht. Lade das ZIP vorher herunter, wenn du die Originale behalten möchtest. Deine WebP-Bilder bleiben erhalten.',
   'This permanently deletes the private original files in this backup from the server. Download the ZIP first if you want to keep the originals. Your WebP images stay in place.'
  )))return;
  working=true;buttons();status.textContent=t('Lösche Sicherung …','Deleting backup…');
  try{
   await request('delete_backup',{batch:row.dataset.batch,deleteNonce:button.dataset.deleteBackup,confirm:'delete'});
   row.remove();
   status.textContent=t('Bildsicherung gelöscht.','image backup deleted.');
  }catch(error){
   status.textContent=error.message==='busy'?t('Sicherung in Benutzung. Bitte später erneut versuchen.','Backup in use. Please try again later.'):
    t('Sicherung konnte nicht vollständig gelöscht werden. Bitte neu laden und prüfen.','Could not fully delete this backup. Reload and check it.');
  }finally{working=false;buttons()}
 });
 if(!scan)return;
 try{
  saved=JSON.parse(localStorage.getItem(resumeKey));cursor=JSON.parse(localStorage.getItem(resumeKey+'-cursor'));
  if(!saved||!Array.isArray(saved.entries)||!Number.isInteger(cursor?.next)||cursor.next<0||cursor.next>saved.entries.length||cursor.token!==saved.token)forgetQueue();
 }catch{forgetQueue()}
 const progress=find('[data-conversion-progress]'),meter=progress.querySelector('progress');
 const count=find('[data-conversion-count]'),conversionStatus=find('[data-conversion-status]');
 function updateProgress(processed,total){
  meter.max=total;meter.value=processed;
  count.textContent=t(processed+' von '+total+' Bildern verarbeitet',processed+' of '+total+' images processed')+
   ' · '+Math.floor(100*processed/total)+' %';
 }
 function selectItems(){
  const list=document.createDocumentFragment();
  for(const item of items)list.append(new Option(item.name+' · #'+item.id,item.id));
  photo.replaceChildren(list);
 }
 async function recheck(id){
  if(working)return;
  working=true;buttons();revision++;showing=false;preview.replaceChildren();
  msg.textContent=t('Prüfe Bild ','Checking image ')+'#'+id+' …';
  try{
   const {item}=await request('check',{id});
   if(item?.id!==id)throw Error('response');
   removeIssue(id);
   items=items.filter(entry=>entry.id!==id);
   reviewFilter='all';
   if(item.error==='converted'){
    msg.textContent='#'+id+' · '+reasons.converted;
   }else if(item.error){
    issue(issues,item,item.error,item.repair);issues.open=true;
    msg.textContent='#'+id+' · '+(item.repair?t('Reparatur vorgeschlagen.','Repair available.'):reasons[item.error]||reasons.metadata);
   }else{
    items.push(item);
    msg.textContent='#'+id+' · '+t('Prüfung bestanden. Das Bild ist für den Vergleich ausgewählt.','Check passed. This image is selected for comparison.');
   }
   selectItems();if(!item.error)photo.value=String(id);
  }catch{msg.textContent=t('Einzelprüfung fehlgeschlagen. Bitte die Seite neu laden.','Check failed. Please reload the page.')}
  finally{working=false;buttons()}
 }
 scan.onclick=async()=>{
  reviewFilter='all';rows.clear();repairs.clear();items=[];
  errors.querySelector('ul').replaceChildren();
  issues.hidden=true;issues.querySelector('ul').replaceChildren();
  working=true;buttons();revision++;showing=false;preview.replaceChildren();
  progress.hidden=true;errors.hidden=true;
  msg.textContent=t('Prüfung läuft …','Scanning …');
  try{
   items=[];
   let after=0,skipped=0;
   do{
    const result=await request('list',{after});
    if(result.after&&result.after<=after)throw Error('response');
    after=result.after||0;
    items.push(...result.items);batch=result.batch;privateDir=result.private;
    for(const entry of result.skipped||[]){issue(issues,entry,entry.error,entry.repair);skipped++}
    msg.textContent=(items.length+skipped)+t(' Bilder geprüft …',' images checked …');
   }while(after);
   selectItems();
   msg.textContent=items.length+t(' direkt umwandelbar',' ready to convert')+' · '+repairs.size+t(' reparierbar',' repairable')+' · '+(skipped-repairs.size)+t(' manuell prüfen',' to review manually');
   issues.open=skipped>0&&skipped<=5;
   return true;
  }catch{items=[];repairs.clear();rows.clear();issues.querySelector('ul').replaceChildren();selectItems();msg.textContent=t('Prüfung fehlgeschlagen.','Scan failed.')}
  finally{working=false;buttons()}
 };
 backup.onchange=buttons;
 resume.onclick=async()=>{
  if(working||!saved)return;
  const prior=saved,progress=cursor;
  if(!await scan.onclick())return;
  const previous=new Map(prior.entries.slice(progress.next).map(([id,name,ticket])=>[id,{name,ticket}]));
  if(progress.uncertain){
   const entry=prior.entries[progress.next-1];
   if(entry){
    issue(errors,{id:entry[0],name:entry[1]},'unknown');errors.open=true;
    items=items.filter(i=>i.id!==entry[0]);selectItems();
   }
  }
  const remaining=(prior.repair?[...repairs.values()]:items).filter(i=>{
   const prev=previous.get(i.id);
   return prev&&prev.name===i.name&&(!prior.repair||prev.ticket===i.repair.ticket);
  });
  if(!remaining.length){
   forgetQueue();msg.textContent=t('Keine unveränderten Aufträge mehr offen. Hinweise prüfen.','No unchanged tasks remain. Review the issues.');
   buttons();return;
  }
  qty.value=prior.quality;find('output').textContent=qty.value;
  backup.checked=prior.backup;find('[data-smaller]').checked=prior.smaller;buttons();
  if(backup.checked&&!privateDir){msg.textContent=reasons.backup;return}
  await run(true,prior.repair?remaining:null,remaining);
 };
 let split=50,large=false;
 function render(data){
  const box=$('<div class="sb-proof">'),stage=$('<div>').appendTo(box);
  $('<img alt="Original">').attr('src',data.original).appendTo(stage);
  const web=$('<img alt="WebP">').attr('src',data.webp).appendTo(stage);
  const line=$('<i aria-hidden="true">').appendTo(stage);
  const fitted='min(100%, '+(55*data.width/data.height)+'vh)';
  stage.css('width',fitted).attr({role:'slider',tabindex:0,'aria-label':t('Original links, WebP rechts. Mit Pfeiltasten vergleichen.','Original left, WebP right. Compare with arrow keys.'),'aria-valuemin':0,'aria-valuemax':100});
  function position(n){
   split=Math.min(100,Math.max(0,n));
   web.css('clip-path','inset(0 0 0 '+split+'%)');
   line.css('left',split+'%');
   stage.attr('aria-valuenow',Math.round(split));
  }
  position(split);
  stage.on('pointerdown pointermove',e=>{
   const event=e.originalEvent;
   if(event.pointerType==='touch'&&e.type==='pointerdown')stage[0].setPointerCapture(event.pointerId);
   const rect=stage[0].getBoundingClientRect();
   if(rect.width)position(100*(event.clientX-rect.left)/rect.width);
  }).on('keydown',e=>{
   const keys={ArrowLeft:split-2,ArrowRight:split+2,ArrowDown:split-2,ArrowUp:split+2,Home:0,End:100};
   if(Object.hasOwn(keys,e.key)){e.preventDefault();position(keys[e.key])}
  });
  const zoom=$('<button class="button" type="button">').on('click',()=>{large=!large;fit()});
  function fit(){
   stage.toggleClass('sb-full',large).css('width',large?data.width+'px':fitted);
   zoom.text(large?t('Einpassen','Fit'):'100 %');
  }
  fit();
  const stat=$('<p>').text(t('Hauptdatei','Main file')+' · '+data.width+' × '+data.height+' px · '+diff(data.before,data.after));
  const total=$('<strong>').text(t('Gesamt inkl. aller Bildgrößen','Total including all image sizes')+' ('+data.files+') · '+diff(data.sumBefore,data.sumAfter));
  const legend=$('<div class="sb-split">').append($('<b>').text(t('Links · Original','Left · Original')),zoom,$('<b>').text(t('Rechts · WebP ','Right · WebP ')+data.quality));
  const color={
   srgb:t('Farbprofil der Hauptdatei · Nach sRGB konvertiert','Main file color profile · Converted to sRGB'),
   preserved:t('Farbprofil der Hauptdatei · Originalprofil übernommen','Main file color profile · Source profile preserved')
  }[data.color];
  $(preview).empty().append(total,stat);
  if(color)$(preview).append($('<p>').text(color));
  $(preview).append(legend,box);
 }
 let rendering=false;
 async function proof(){
  if(working||!photo.value||rendering)return;
  showing=true;rendering=true;
  clearTimeout(timer);
  const token=++revision,quality=Number(qty.value),id=Number(photo.value);
  msg.textContent=t('Berechne Vorschau und alle Größen …','Calculating preview and sizes …');
  try{
   const result=await request('preview',{id,quality});
   if(result.quality!==quality||result.id!==id)throw Error('preview');
   if(token===revision){render(result);msg.textContent=t('Nur Vorschau · keine Dateien ersetzt','Preview only · no files replaced')}
  }catch(error){if(token===revision)msg.textContent=error.message==='color_profile'?colorError():t('Vorschau nicht möglich. Datei oder Serverlimit prüfen.','Preview unavailable. Check file or server limits.')}
  finally{rendering=false;if(token!==revision&&showing&&!working){clearTimeout(timer);timer=setTimeout(proof,350)}}
 }
 function change(){
  find('output').textContent=qty.value;
  revision++;clearTimeout(timer);
  if(showing){
   preview.replaceChildren();
   msg.textContent=t('Berechne Dateigrößen für Qualität ','Calculating file sizes at quality ')+qty.value+' …';
   timer=setTimeout(proof,280);
  }
 }
 qty.addEventListener('input',change);qty.addEventListener('change',()=>{if(find('output').textContent!==qty.value)change()});photo.onchange=()=>{split=50;large=false;change()};change();
 sample.onclick=proof;
 stop.onclick=()=>{
  paused=true;stop.disabled=true;
  conversionStatus.textContent=t('Wird nach dem laufenden Paket angehalten …','Stopping after the current batch…');
 };
 async function run(many,repairItems=null,resuming=null){
  if(working||(backup.checked&&!privateDir))return;
  const repairing=repairItems!==null;
  const subset=resuming||repairItems||(many?items:items.filter(i=>String(i.id)===photo.value));
  if(!subset.length)return;
  const warning=backup.checked?t('Private Bildsicherung anlegen.','Keep a private image backup.'):t('OHNE SICHERUNG · Die Originale werden unwiderruflich gelöscht.','NO BACKUP · Originals will be permanently deleted.');
  const action=repairing?t('Vorgeschlagene Reparaturen anwenden und die Bilder einschließlich ihrer Größen durch WebP ersetzen?','Apply proposed repairs and replace originals and their sizes with WebP?'):t('Originale und alle registrierten Bildgrößen ersetzen?','Replace originals and all registered image sizes?');
  const replacing=many&&saved&&!resuming?t('Der neue Lauf ersetzt den gespeicherten Fortschritt.\n','The new run replaces saved progress.\n'):'';
  if(!confirm(replacing+(many?subset.length+' '+t('Bilder','images'):subset[0].name)+' · WebP '+qty.value+'\n'+action+' '+t('URLs ändern sich.','URLs will change.')+'\n'+warning))return;
  working=true;paused=false;showing=false;revision++;buttons();stop.hidden=!many;stop.disabled=false;
  preview.replaceChildren();
  msg.textContent='';
  if(many)saveQueue(subset,repairing);
  updateProgress(0,subset.length);progress.hidden=false;
  let before=0,after=0,remaining=0,failed=0,consecutive=0,kept=0;
  const done=new Set(),uncertain=new Set();
  try{
   let needRow=backup.checked&&!downloads.querySelector('[data-batch="'+batch+'"]');
   for(let pos=0;pos<subset.length&&!paused;pos++){
    const item=subset[pos];
    conversionStatus.textContent=(repairing?t('Repariere und konvertiere · ','Repairing and converting · '):t('Wird verarbeitet · ','Processing · '))+item.name;
    let data;
    try{
     // Never replay an uncertain write. Isolate timeouts to a single attachment.
     if(many)checkpoint(pos+1,item.id);
     const args=repairing?{id:item.id,ticket:item.repair.ticket,confirm:'repair'}:{ids:item.id,confirm:'replace'};
     data=await request(repairing?'repair':'chunk',{...args,smaller:Number(find('[data-smaller]').checked),backup:backup.checked?'yes':'no',batch,needRow:needRow?'1':'0'});
     if(data.items?.length!==1||Number(item.id)!==data.items[0].id||
      (!data.items[0].error&&(!Number.isFinite(data.items[0].after)||!Number.isFinite(data.items[0].before)||(repairing&&!data.items[0].repaired&&!data.items[0].kept))))throw Error('response');
     consecutive=0;
    }catch(error){
     if(error.stop){if(many)checkpoint(pos);throw error}
     issue(errors,item,'unknown');uncertain.add(item.id);updateProgress(pos+1,subset.length);
     if(++consecutive>=3)paused=true;
     continue;
    }
    if(needRow&&data.row){
     $(data.row).prependTo(downloads);needRow=false;buttons();
    }
    const result=data.items[0];
    if(many)checkpoint(pos+1);
    if(result.kept){
     kept++;
    }else if(result.error){
     failed++;issue(errors,item,result.error,result.repair);
    }else{
     removeIssue(item.id);done.add(item.id);before+=result.before;after+=result.after;remaining+=result.left;
    }
    updateProgress(pos+1,subset.length);
   }
   items=items.filter(i=>!done.has(i.id)&&!rows.has(i.id));selectItems();
   if(done.size||uncertain.size){
    $('#sb-totals,#sb-opt-list,#sb-images .sb-results').empty();
    $('#sb-selection,#sb-images .sb-bulk').prop('hidden',true);
    batch=(await request('refresh',{batch:backup.checked?batch:''})).batch;
    $('#sb-opt [data-mode=storage]').trigger('click');
   }
   const stopped=paused&&done.size+failed+uncertain.size+kept<subset.length;
   if(many&&!stopped)forgetQueue();
   const completed=repairing?t(' repariert und umgewandelt · ',' repaired and converted · '):t(' ersetzt · ',' replaced · ');
   conversionStatus.textContent=t(stopped?'Angehalten · ':'Fertig · ',stopped?'Stopped · ':'Finished · ')+done.size+completed+failed+t(' übersprungen',' skipped')+(before?' · '+diff(before,after):'')+(remaining?' · '+remaining+t(' alte Dateien noch vorhanden',' old files still present'):'')+(backup.checked&&before?t(' · Sicherung zusätzlich auf dem Server',' · backups use additional disk space'):'');
   if(kept)conversionStatus.textContent+=' · '+kept+t(' Bilder behalten, da WebP nicht kleiner war.',' images kept because WebP was no smaller.');
   if(uncertain.size)conversionStatus.textContent+=' · '+uncertain.size+t(' unklar. Bilder neu suchen.',' uncertain. Scan images again.');
   if(failed||uncertain.size){reviewFilter='all';errors.open=true}
  }catch{
   items=[];selectItems();repairs.clear();for(const b of root.querySelectorAll('[data-repair]'))b.remove();
   conversionStatus.textContent=t('Vorgang unterbrochen. Bitte neu laden und Bilder erneut prüfen.','Conversion interrupted. Reload and scan images again.');
  }
  finally{working=false;buttons();stop.hidden=true}
 }
 one.onclick=()=>run(false);all.onclick=()=>run(true);
 repairAll.onclick=()=>run(true,[...repairs.values()]);
 buttons();
 if(root.dataset.autoscan==='1')scan.click();
});


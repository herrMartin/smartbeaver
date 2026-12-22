jQuery(function($){
 const root=document.querySelector('#sb-webp');
 if(!root)return;
 const find=s=>root.querySelector(s),t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const qty=find('[name=quality]'),photo=find('[data-photo]'),backup=find('[data-backup]'),msg=find('[data-progress]'),preview=find('[data-preview]');
 const scan=find('[data-scan]'),sample=find('[data-sample]'),one=find('[data-single]'),all=find('[data-run]'),stop=find('[data-stop]');
 const results=find('[data-results]'),conversion=find('[data-conversion]'),errors=find('[data-errors]');
 const size=b=>new Intl.NumberFormat(t('de-DE','en-US'),{maximumFractionDigits:2}).format(b>=1048576?b/1048576:b/1024)+(b>=1048576?' MiB':' KiB');
 const colorError=()=>t('Das Farbprofil konnte auf diesem Server nicht sicher verarbeitet werden.','The color profile could not be processed safely on this server.');
 const diff=(a,b)=>size(a)+' → '+size(b)+' ('+(b>a?'+':'')+((b/a-1)*100).toFixed(1)+' %)';
 let items=[],batch='',privateDir=false,working=false,paused=false,timer,revision=0,showing=false;
 const downloads=find('[data-downloads]'),status=find('[data-backup-status]');
 function buttons(){
  for(const button of downloads.querySelectorAll('[data-delete-backup]'))button.disabled=working;
  if(!scan)return;
  results.hidden=conversion.hidden=!items.length;
  scan.disabled=qty.disabled=backup.disabled=working;
  sample.disabled=photo.disabled=working||!items.length;
  one.disabled=all.disabled=working||!items.length||(backup.checked&&!privateDir);
  all.textContent=t('Alle gefundenen Bilder ersetzen','Replace all found images')+' ('+items.length+')';
  find('form button[type=submit]').disabled=working;
 }
 async function request(mode,args={}){
  const res=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({action:root.dataset.action,nonce:root.dataset.nonce,mode,quality:qty?.value||'',...args})});
  const result=await res.json();
  if(!res.ok||!result.success)throw Error(result.data||'error');
  return result.data;
 }
 downloads.addEventListener('click',async event=>{
  const button=event.target.closest('[data-delete-backup]');
  if(!button||working)return;
  const row=button.closest('[data-batch]');
  if(!confirm(button.getAttribute('aria-label')+'?\n'+t(
   'Die privaten JPEG-Kopien dieser Sicherung werden dauerhaft vom Server gelöscht. Lade das ZIP vorher herunter, wenn du die Originale behalten möchtest. Deine WebP-Bilder bleiben erhalten.',
   'This permanently deletes the private JPEG copies in this backup from the server. Download the ZIP first if you want to keep the originals. Your WebP images stay in place.'
  )))return;
  working=true;buttons();status.textContent=t('Lösche Sicherung …','Deleting backup…');
  try{
   await request('delete_backup',{batch:row.dataset.batch,deleteNonce:button.dataset.deleteBackup,confirm:'delete'});
   row.remove();
   status.textContent=t('JPEG-Sicherung gelöscht.','JPEG backup deleted.');
  }catch(error){
   status.textContent=error.message==='busy'?t('Sicherung in Benutzung. Bitte später erneut versuchen.','Backup in use. Please try again later.'):
    t('Sicherung konnte nicht vollständig gelöscht werden. Bitte neu laden und prüfen.','Could not fully delete this backup. Reload and check it.');
  }finally{working=false;buttons()}
 });
 if(!scan)return;
 const progress=find('[data-conversion-progress]'),meter=progress.querySelector('progress');
 const count=find('[data-conversion-count]'),conversionStatus=find('[data-conversion-status]');
 function updateProgress(processed,total){
  meter.max=total;meter.value=processed;
  count.textContent=t(processed+' von '+total+' Bildern verarbeitet',processed+' of '+total+' images processed')+
   ' · '+Math.floor(100*processed/total)+' %';
 }
 function selectItems(){
  photo.replaceChildren(...items.map(i=>new Option(i.name+' · #'+i.id,i.id)));
 }
 scan.onclick=async()=>{
  working=true;buttons();revision++;showing=false;preview.replaceChildren();
  progress.hidden=true;errors.hidden=true;
  msg.textContent=t('Prüfung läuft …','Scanning …');
  try{
   const result=await request('list');
   items=result.items;batch=result.batch;privateDir=result.private;
   selectItems();
   msg.textContent=items.length?items.length+t(' JPEG-Bilder gefunden. Wähle ein Bild für den Vergleich.',' JPEG images found. Pick one to compare.')
    :t('Keine umwandelbaren JPEG-Bilder gefunden.','No JPEG images available for conversion.');
  }catch{items=[];selectItems();msg.textContent=t('Prüfung fehlgeschlagen.','Scan failed.')}
  finally{working=false;buttons()}
 };
 backup.onchange=buttons;
 let split=50,large=false;
 function render(data){
  const box=$('<div class="sb-proof">'),stage=$('<div>').appendTo(box);
  $('<img alt="JPEG">').attr('src',data.original).appendTo(stage);
  const web=$('<img alt="WebP">').attr('src',data.webp).appendTo(stage);
  const line=$('<i aria-hidden="true">').appendTo(stage);
  const fitted='min(100%, '+(55*data.width/data.height)+'vh)';
  stage.css('width',fitted).attr({role:'slider',tabindex:0,'aria-label':t('JPEG links, WebP rechts. Mit Pfeiltasten vergleichen.','JPEG left, WebP right. Compare with arrow keys.'),'aria-valuemin':0,'aria-valuemax':100});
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
  const total=$('<strong>').text(t('Gesamt inkl. aller JPEG-Größen','Total including all JPEG sizes')+' ('+data.files+') · '+diff(data.sumBefore,data.sumAfter));
  const legend=$('<div class="sb-split">').append($('<b>').text(t('Links · JPEG','Left · JPEG')),zoom,$('<b>').text(t('Rechts · WebP ','Right · WebP ')+data.quality));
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
 async function run(many){
  if(working||!items.length)return;
  const subset=many?items:items.filter(i=>String(i.id)===photo.value);
  if(!subset.length)return;
  const warning=backup.checked?t('Private JPEG-Sicherung anlegen.','Keep a private JPEG backup.'):t('OHNE SICHERUNG · Die JPEGs werden unwiderruflich gelöscht.','NO BACKUP · JPEGs will be permanently deleted.');
  if(!confirm((many?subset.length+' '+t('Bilder','images'):subset[0].name)+' · WebP '+qty.value+'\n'+t('Originale und alle registrierten JPEG-Größen ersetzen? URLs ändern sich.','Replace originals and all registered JPEG sizes? URLs will change.')+'\n'+warning))return;
  working=true;paused=false;showing=false;revision++;buttons();stop.hidden=!many;stop.disabled=false;
  preview.replaceChildren();errors.querySelector('ul').replaceChildren();errors.hidden=true;
  msg.textContent='';
  updateProgress(0,subset.length);progress.hidden=false;
  let before=0,after=0,remaining=0,failed=0;
  const done=new Set();
  try{
   let needRow=backup.checked&&!downloads.querySelector('[data-batch="'+batch+'"]');
   for(let pos=0;pos<subset.length&&!paused;){
    const jobs=subset.slice(pos,pos+3);
    conversionStatus.textContent=t('Wird verarbeitet · ','Processing · ')+jobs[0].name;
    const data=await request('chunk',{ids:jobs.map(i=>i.id).join(','),confirm:'replace',backup:backup.checked?'yes':'no',batch,needRow:needRow?'1':'0'});
    if(!data.items?.length||data.items.length>jobs.length)throw Error('response');
    if(needRow&&data.row){
     $(data.row).prependTo(downloads);needRow=false;buttons();
    }
    for(const result of data.items){
     const item=subset[pos];
     if(Number(item.id)!==result.id)throw Error('response');
     pos++;
     if(result.error){
      failed++;errors.hidden=false;
      $('<li>').text(item.name+' · '+(result.error==='color_profile'?colorError():result.error)).appendTo(errors.querySelector('ul'));
     }else{
      done.add(item.id);before+=result.before;after+=result.after;remaining+=result.left;
     }
    }
    updateProgress(pos,subset.length);
   }
   if(done.size){
    items=items.filter(i=>!done.has(i.id));selectItems();
    $('#sb-totals,#sb-opt-list,#sb-images .sb-results').empty();
    $('#sb-selection,#sb-images .sb-bulk').prop('hidden',true);
    batch=(await request('refresh',{batch:backup.checked?batch:''})).batch;
    $('#sb-opt [data-mode=storage]').trigger('click');
   }
   const stopped=paused&&done.size+failed<subset.length;
   conversionStatus.textContent=t(stopped?'Angehalten · ':'Fertig · ',stopped?'Stopped · ':'Finished · ')+done.size+t(' ersetzt · ',' replaced · ')+failed+t(' übersprungen',' skipped')+(before?' · '+diff(before,after):'')+(remaining?' · '+remaining+t(' JPEGs noch vorhanden',' JPEGs still present'):'')+(backup.checked&&before?t(' · Sicherung zusätzlich auf dem Server',' · backups use additional disk space'):'');
  }catch{
   items=[];selectItems();
   conversionStatus.textContent=t('Vorgang unterbrochen. Bitte neu laden und JPEGs erneut prüfen.','Conversion interrupted. Reload and scan JPEGs again.');
  }
  finally{working=false;buttons();stop.hidden=true}
 }
 one.onclick=()=>run(false);all.onclick=()=>run(true);
 buttons();
 if(root.dataset.autoscan==='1')scan.click();
});


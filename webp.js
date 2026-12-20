jQuery(function($){
 const root=document.querySelector('#sb-webp');
 if(!root||!root.querySelector('form'))return;
 const find=s=>root.querySelector(s),t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const qty=find('[name=quality]'),photo=find('[data-photo]'),backup=find('[data-backup]'),msg=find('[data-progress]'),preview=find('[data-preview]');
 const scan=find('[data-scan]'),sample=find('[data-sample]'),one=find('[data-single]'),all=find('[data-run]'),stop=find('[data-stop]');
 const size=b=>new Intl.NumberFormat(t('de-DE','en-US'),{maximumFractionDigits:2}).format(b>=1048576?b/1048576:b/1024)+(b>=1048576?' MiB':' KiB');
 const diff=(a,b)=>size(a)+' → '+size(b)+' ('+(b>a?'+':'')+((b/a-1)*100).toFixed(1)+' %)';
 let items=[],batch='',privateDir=false,working=false,paused=false,timer,revision=0,showing=false,lastZip='';
 function buttons(){
  scan.disabled=qty.disabled=backup.disabled=working;
  sample.disabled=photo.disabled=working||!items.length;
  one.disabled=all.disabled=working||!items.length||(backup.checked&&!privateDir);
  all.textContent=t('Alle JPEGs ersetzen','Replace all JPEGs')+' ('+items.length+')';
  find('form button').disabled=working;
 }
 async function request(mode,args={}){
  const res=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({action:root.dataset.action,nonce:root.dataset.nonce,mode,quality:qty.value,...args})});
  const result=await res.json();
  if(!result.success)throw Error(result.data||'error');
  return result.data;
 }
 function selectItems(){
  photo.replaceChildren(...items.map(i=>new Option(i.name+' · #'+i.id,i.id)));
 }
 scan.onclick=async()=>{
  working=true;buttons();revision++;showing=false;preview.replaceChildren();
  msg.textContent=t('Prüfung läuft …','Scanning …');
  try{
   const result=await request('list');
   items=result.items;batch=result.batch;privateDir=result.private;
   selectItems();
   msg.textContent=items.length+t(' JPEG-Bilder gefunden.',' JPEG images found.');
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
  $(preview).empty().append(total,stat,legend,box);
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
  }catch{if(token===revision)msg.textContent=t('Vorschau nicht möglich. Datei oder Serverlimit prüfen.','Preview unavailable. Check file or server limits.')}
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
 stop.onclick=()=>paused=true;
 async function run(many){
  if(working||!items.length)return;
  const subset=many?items:items.filter(i=>String(i.id)===photo.value);
  const warning=backup.checked?t('Private JPEG-Sicherung anlegen.','Keep a private JPEG backup.'):t('OHNE SICHERUNG · Die JPEGs werden unwiderruflich gelöscht.','NO BACKUP · JPEGs will be permanently deleted.');
  if(!confirm((many?subset.length+' '+t('Bilder','images'):subset[0].name)+' · WebP '+qty.value+'\n'+t('Originale und alle registrierten JPEG-Größen ersetzen? URLs ändern sich.','Replace originals and all registered JPEG sizes? URLs will change.')+'\n'+warning))return;
  working=true;paused=false;showing=false;revision++;buttons();stop.hidden=!many;
  preview.replaceChildren();find('ul').replaceChildren();find('details').hidden=true;
  let before=0,after=0,remaining=0,failed=0;
  const done=new Set();
  try{
   for(const item of subset){
    if(paused)break;
    msg.textContent=(done.size+failed+1)+' / '+subset.length+' · '+item.name;
    try{
     const result=await request('convert',{id:item.id,confirm:'replace',backup:backup.checked?'yes':'no',batch});
     done.add(item.id);before+=result.before;after+=result.after;remaining+=result.left;
     if(result.zip&&result.zip!==lastZip){
      lastZip=result.zip;
      $('<p>').append($('<a>').attr('href',lastZip).text(t('JPEG-Sicherung herunterladen · ZIP','Download JPEG backup · ZIP'))).prependTo(find('[data-downloads]'));
     }
    }catch(error){
     failed++;find('details').hidden=false;
     $('<li>').text(item.name+' · '+error.message).appendTo(find('ul'));
    }
   }
   if(done.size){
    items=items.filter(i=>!done.has(i.id));selectItems();
    $('#sb-totals,#sb-opt-list,#sb-images .sb-results').empty();
    $('#sb-selection,#sb-images .sb-bulk').prop('hidden',true);
    await request('refresh');
    $('#sb-opt [data-mode=storage]').trigger('click');
   }
   msg.textContent=(paused?t('Angehalten · ','Stopped · '):'')+done.size+t(' ersetzt · ',' replaced · ')+failed+t(' übersprungen',' skipped')+(before?' · '+diff(before,after):'')+(remaining?' · '+remaining+t(' JPEGs noch vorhanden',' JPEGs still present'):'')+(backup.checked&&before?t(' · Sicherung zusätzlich auf dem Server',' · backups use additional disk space'):'');
  }catch{msg.textContent=t('Bitte neu prüfen.','Please scan again.')}
  finally{working=false;buttons();stop.hidden=true}
 }
 one.onclick=()=>run(false);all.onclick=()=>run(true);
 buttons();
});


jQuery(function($){
 const root=document.querySelector('#sb-images');
 if(!root)return;
 const t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const output=root.querySelector('.sb-results'),status=root.querySelector('p[role=status]:has(+ .sb-results)');
 const request=async params=>{
  const response=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({action:root.dataset.action,nonce:root.dataset.nonce,...params})});
  const result=await response.json();
  if(!result.success)throw Error();
  return result.data;
 };
 for(const form of root.closest('#ps-studio').querySelectorAll('[data-featured-image]')){
  const field=form.elements.image_id,preview=form.querySelector('[data-featured-preview]');
  const pick=form.querySelector('[data-featured-pick]'),clear=form.querySelector('[data-featured-clear]');
  const optimize=form.querySelector('[data-featured-optimize]'),result=form.querySelector('[role=status]');
  function selected(id,url){
   field.value=id;
   preview.hidden=!url;
   const image=preview.querySelector('img');
   if(url)image.src=url;else image.removeAttribute('src');
   clear.hidden=!id;
   optimize.disabled=!id||!form.dataset.sizes;
   result.textContent=t('Auswahl speichern, um das Beitragsbild festzulegen.','Save the selection to set the featured image.');
  }
  if(pick)pick.onclick=()=>{
   const frame=wp.media({title:t('Beitragsbild auswählen','Choose featured image'),library:{type:'image'},multiple:false});
   frame.on('select',()=>{
    const image=frame.state().get('selection').first().toJSON();
    selected(image.id,image.sizes?.thumbnail?.url||image.url);
   });
   frame.open();
  };
  clear.onclick=()=>selected(0,'');
  optimize.onclick=async()=>{
   const controls=[...form.querySelectorAll('button')].map(button=>[button,button.disabled]);
   controls.forEach(([button])=>button.disabled=true);
   result.textContent=t('Größen werden ergänzt …','Generating sizes …');
   try{
    const made=await request({scope:'rebuild',id:field.value,keys:form.dataset.sizes,mode:'missing'});
    if(made)await request({scope:'refresh'});
    result.textContent=made?made+t(' Größen ergänzt.',' sizes generated.'):
     t('Für dieses Bild wurden keine weiteren Größen benötigt.','No additional sizes were needed for this image.');
   }catch{result.textContent=t('Größen konnten nicht ergänzt werden. Prüfe das Bildformat und deine Berechtigungen.','Sizes could not be generated. Check the image format and your permissions.')}
   finally{controls.forEach(([button,disabled])=>button.disabled=disabled)}
  };
 }
 const heights=root.querySelector('#sb-heights'), build=root.querySelector('#sb-build'),stop=root.querySelector('#sb-stop'),progress=root.querySelector('#sb-progress');
 const dirty=()=>{build.disabled=true;progress.textContent=t('Bitte zuerst speichern.','Please save first.')};
 function heightSummary(){
  const active=new Set();
  for(const label of heights.querySelectorAll('.sb-height-list label')){
   const h=Number(label.querySelector('input[type=number]').value);
   const enabled=label.querySelector('input[type=checkbox]').checked;
   const duplicate=enabled&&active.has(h);
   if(enabled&&h>=64&&h<=8192)active.add(h);
   label.querySelector('small').textContent=!h?t('Entfernen','Remove'):!enabled?t('Aus','Off'):duplicate?t('Doppelt','Duplicate'):t('Aktiv','Active');
  }
  root.querySelector('[data-height-count]').textContent=t('Aktive Höhen · ','Active heights · ')+active.size;
  const sorted=[...active].sort((a,b)=>a-b),close=[];
  sorted.forEach((h,i)=>{
   if(i&&h<=sorted[i-1]*1.05)close.push(sorted[i-1]+' / '+h+' px');
  });
  const advice=root.querySelector('[data-height-advice]');
  advice.hidden=!close.length;
  advice.textContent=close.length?close.join(' · ')+t(' liegen höchstens 5 % auseinander. Prüfe unter „Neue Uploads“, ob du beide Höhen im Vollbild brauchst. Beim Deaktivieren bleiben vorhandene Dateien erhalten.',
   ' differ by at most 5%. Under New uploads, check whether you need both heights for full screen. Disabling a size keeps existing files.'):'';
 }
 heightSummary();
 root.addEventListener('invalid',e=>{const panel=e.target.closest('details');if(panel)panel.open=true},true);
 heights.oninput=e=>{
  dirty();
  heightSummary();
 };
 root.querySelector('#sb-new-height').onclick=()=>{
  const list=heights.querySelector('.sb-height-list'), i=list.children.length;
  if(i>=20){progress.textContent=t('Maximal 20 Größen.','Up to 20 sizes.');return;}
  const label=$('<label>').appendTo(list);
  $('<input type="checkbox" checked value="1">').attr('name','enabled['+i+']').appendTo(label);
  const input=$('<input type="number" min="64" max="8192">').attr('name','height['+i+']').appendTo(label);
  label.append(' px ');$('<small>').appendTo(label);
  input.attr('aria-label',t('Höhe','Height')+' '+(i+1));heightSummary();
  dirty();input.trigger('focus');
 };
 const rebuild=root.querySelector('#sb-rebuild');
 const targetScope=rebuild.querySelector('[data-scope-choice]'),pick=rebuild.querySelector('[data-pick-image]'),notice=rebuild.querySelector('p[aria-live]'),pauseGen=rebuild.querySelector('[data-break]');
 const checks=[...rebuild.querySelectorAll('input[type=checkbox]')];
 let currentId=0,halt=false,needsSave=false;
 targetScope.onchange=()=>pick.hidden=targetScope.value!=='single';
 pick.onclick=()=>{
  const frame=wp.media({title:t('Bild wählen','Select image'),library:{type:'image'},multiple:false});
  frame.on('select',()=>{
   const selected=frame.state().get('selection').first().toJSON();
   currentId=selected.id;pick.textContent=selected.filename;
  });frame.open();
 };
 rebuild.querySelector('[data-toggle-sizes]').onclick=function(){
  const active=checks.some(el=>!el.checked);
  checks.forEach(el=>el.checked=active);
  this.textContent=active?t('Auswahl aufheben','Clear selection'):t('Alle Größen auswählen','Select all sizes');
 };
 pauseGen.onclick=()=>halt=true;
 root.querySelectorAll('form').forEach(f=>f.addEventListener('input',()=>needsSave=true));
 rebuild.querySelectorAll('[data-create]').forEach(button=>button.onclick=async()=>{
  const keys=button.dataset.previewSizes?.split(',')||checks.filter(el=>el.checked).map(el=>el.value);
  if(needsSave){notice.textContent=t('Bitte zuerst die Bildgrößen speichern.','Save image size settings first.');return}
  if(!keys.length||(targetScope.value==='single'&&!currentId)){notice.textContent=t('Bitte Größen und Bildauswahl prüfen.','Choose sizes and images first.');return}
  const scope=targetScope.value,mode=button.dataset.create;
  const controls=[...rebuild.querySelectorAll('input,button,select')].filter(el=>el!==pauseGen);
  controls.forEach(el=>el.disabled=true);
  let made=0,errors=0,done=0;
  halt=false;
  try{
   const ids=scope==='single'?[currentId]:await request({scope:'rebuild-list',target:scope});
   if(!ids.length){notice.textContent=t('Keine Bilder gefunden.','No images found.');return}
   if(!confirm(button.textContent+' · '+ids.length+t(' Bilder',' images')+'\n'+keys.join(', ')+'\n'+(mode==='all'?t('Vorhandene Varianten können ersetzt werden. ','Existing variants may be replaced. '):'')+t('Originale bleiben erhalten. Fortfahren?','Originals are preserved. Continue?')))return;
   pauseGen.hidden=false;
   for(const id of ids){
    if(halt)break;
    notice.textContent=(done+1)+' / '+ids.length;
    try{made+=await request({scope:'rebuild',id,keys:keys.join(','),mode})}catch{errors++}
    done++;
   }
   if(done)await request({scope:'refresh'});
   notice.textContent=(halt?t('Angehalten · ','Stopped · '):'')+done+' / '+ids.length+' · '+made+t(' Varianten erstellt · ',' sizes created · ')+errors+t(' Fehler. Für aktuelle Verfügbarkeit neu laden.',' errors. Reload to update availability.');
  }catch{notice.textContent=t('Erstellung fehlgeschlagen.','Generation failed.')}
  finally{controls.forEach(el=>el.disabled=false);pauseGen.hidden=true}
 });


 let stopped=false;
 stop.onclick=()=>{stopped=true};
 build.onclick=async()=>{
  stopped=false;build.disabled=true;stop.hidden=false;
  $(heights).find('input,button').prop('disabled',true);
  let count=0,errors=0;
  try{
   const ids=await request({scope:'gallery-ids'});
   for(let i=0;i<ids.length&&!stopped;i++){
    progress.textContent=(i+1)+' / '+ids.length;
    try{count+=await request({scope:'generate',id:ids[i]})}catch{errors++}
   }
   if(ids.length)await request({scope:'refresh'});
   progress.textContent=(stopped?t('Angehalten · ','Stopped · '):'')+count+t(' erstellt · ',' created · ')+errors+t(' fehlgeschlagen',' failed');
  }catch{progress.textContent=t('Bitte neu laden.','Please reload.')}
  finally{build.disabled=false;stop.hidden=true;$(heights).find('input,button').prop('disabled',false)}
 };


 const actions=$('<div class="sb-tools sb-bulk" hidden>').insertBefore(output);
 function choice(parent,danger,title,info){
  const card=$('<section>').addClass('sb-choice '+(danger?'sb-permanent':'sb-copy')).appendTo(parent);
  const heading=$('<strong>').appendTo(card);
  $('<span aria-hidden="true">').addClass('dashicons dashicons-'+(danger?'warning':'admin-page')).appendTo(heading);
  heading.append(document.createTextNode(title));
  $('<small>').text(info).appendTo(card);
  return card;
 }
 const safe=choice(actions,false,t('Kopien erstellen','Create copies'),t('Die Originale bleiben erhalten. SmartBeaver zeigt 2.880-px-Kopien in Galerien und im Vollbild. Du kannst jederzeit zurückwechseln.','Keep originals and show 2,880 px copies in galleries and full screen. Switch back at any time.'));
 const warning=choice(actions,true,t('Originale dauerhaft ersetzen','Permanently replace originals'),t('Die größere Datei wird gelöscht. Die 2.880-px-Version übernimmt ihren Namen und ihre URL. Das Foto bleibt in der Mediathek. Vorher extern sichern.','The larger file is deleted. Its 2,880 px replacement keeps the same name and URL. The media entry stays. Back up first.'));
 const copyAll=$('<button class="button" type="button">').appendTo(safe);
 const removeAll=$('<button class="button sb-danger" type="button">').appendTo(warning);
 const cancel=$('<button type="button" class="button" hidden>').text(t('Anhalten','Stop')).insertBefore(output);
 let scanning=false,batch=false,pause=false;
 cancel.on('click',()=>pause=true);
 function candidates(destructive){
  return Array.from(output.children).filter(el=>{
   const item=$(el).data('photo');
   return item&&(destructive?item.largeTicket:item.height>2880&&item.can&&!item.active);
  });
 }
 function buttons(){
  actions.prop('hidden',scanning||batch||(!candidates(false).length&&!candidates(true).length));
  copyAll.text(t('Kopien erstellen','Create copies')+' ('+candidates(false).length+')');
  removeAll.text(t('Originale auf 2.880 px verkleinern','Resize originals to 2,880 px')+' ('+candidates(true).length+')');
  copyAll.prop('disabled',!candidates(false).length);
  removeAll.prop('disabled',!candidates(true).length);
 }
 async function run(rows,destructive){
  if(batch||scanning||!rows.length)return;
  const count=rows.reduce((n,el)=>n+$(el).data('photo').largeCount,0);
  const title=rows.length===1?$(rows[0]).data('photo').name:rows.length+t(' Fotos',' photos');
  const affected=destructive&&rows.length===1?$(rows[0]).data('photo').largeNames.join('\n')+'\n':'';
  if(!confirm(affected+title+'\n'+(destructive?
   count+t(' hochauflösende Dateien endgültig durch 2.880 px hohe Versionen ersetzen? Dateiname und URL bleiben erhalten. Die ursprüngliche Auflösung geht verloren. Vorher sichern.',' high-resolution files will be permanently replaced by 2,880 px versions. Filenames and URLs stay the same. Original resolution is lost. Back up first. Continue?'):
   t('Kopien für die Galerien erstellen und alle Originale behalten?','Create gallery copies and keep all originals?'))))return;
  const wasDisabled=build.disabled;batch=true;pause=false;buttons();cancel.prop('hidden',rows.length<2);
  $(root).find('[data-scope],.sb-result button,#sb-build').prop('disabled',true);
  let done=0,failed=0;
  try{
   for(const el of rows){
    if(pause)break;
    const item=$(el).data('photo');
    try{
     const updated=await request({scope:destructive?'replace':'resize',id:item.id,ticket:item.largeTicket||''});
     if(updated)describe(updated,$(el));else el.remove();
     done++;
    }catch{failed++}
    status.textContent=(done+failed)+' / '+rows.length;
   }
   if(done)await request({scope:'refresh'});
   status.textContent=done+t(' bearbeitet · ',' processed · ')+failed+t(' fehlgeschlagen · ',' failed · ')+output.children.length+t(' verbleibende Treffer',' remaining results');
  }catch{status.textContent=t('Bitte neu prüfen.','Please scan again.')}
  finally{batch=false;cancel.prop('hidden',true);$(root).find('[data-scope],.sb-result button').prop('disabled',false);build.disabled=wasDisabled;buttons();}
 }
 copyAll.on('click',()=>run(candidates(false),false));
 removeAll.on('click',()=>run(candidates(true),true));


 const describe=(item,row)=>{
  row.data('photo',item).empty().attr('data-large',String(Math.max(item.height,item.original)>2880));
  if(item.thumb)$('<img alt="" loading="lazy">').attr('src',item.thumb).appendTo(row);
  const label=$('<div>').appendTo(row);
  $('<a target="_blank" rel="noopener">').attr('href',item.edit).text(item.name).appendTo(label);
  const big=item.height>2880;
  let info=item.height+' px';
  if(item.original!==item.height)info+=' · Original '+item.original+' px';
  if(item.active)info+=' → 2880 px';
  else if(!big)info+=' · '+t('bereits verkleinert','already resized');
  else if(!item.can)info+=' · '+t('Format nicht unterstützt','Unsupported format');
  $('<small>').text((big&&!item.active?'⚠ ':'')+info).appendTo(label);
  if(item.largeNames?.length)$('<small>').css('display','block').text(item.largeNames.join(' · ')).appendTo(label);
  const choices=$('<section class="sb-decisions">').appendTo(row);
  if(item.largeTicket){
   const danger=choice(choices,true,t('Nicht rückgängig zu machen','Cannot be undone'),Math.max(item.height,item.original)+t(' px → 2.880 px · Dateiname bleibt gleich',' px → 2,880 px · same filename'));
   $('<button type="button" class="button sb-danger">').text(t('Original ersetzen','Replace original')).appendTo(danger).on('click',()=>run([row[0]],true));
  }
  if(big&&item.can){
   const safe=choice(choices,false,t('Original bleibt erhalten','Original preserved'),item.active?t('Kopie wird verwendet','Copy in use'):t('Zusätzliche Datei · 2.880 px','Additional file · 2,880 px'));
   safe.prependTo(choices);
   const button=$('<button type="button" class="button">').text(item.active?t('Original verwenden','Use original'):t('2.880-px-Kopie erstellen','Create 2,880 px copy')).appendTo(safe);
   button.on('click',async()=>{
    button.prop('disabled',true);
    try{
     describe(await request({scope:item.active?'restore':'resize',id:item.id}),row);
     buttons();const left=output.querySelectorAll('[data-large=true]').length;
     status.textContent=left+t(' über 2.880 px',' over 2,880 px');
    }
    catch{button.prop('disabled',false);label.find('small').text(t('Änderung fehlgeschlagen. Bitte Datei und Serverlimit prüfen.','Change failed. Check file and server limits.'))}
   });
  }
 };
 let started=false;
 async function scan(scope){
  if(batch||scanning)return;
  scanning=true;buttons();started=true;status.hidden=false;
  output.replaceChildren();
  status.textContent=t('Prüfung läuft …','Checking …');
  $(root).find('[data-scope]').prop('disabled',true);
  let page=1,found=0,skipped=0;
  try{
   while(true){
    const data=await request({scope,page});
    skipped+=data.skipped||0;
    for(const item of data.list){
     if(Math.max(item.height,item.original)>2880)found++;
     describe(item,$('<div class="sb-result">').appendTo(output));
    }
    status.textContent=data.done+' / '+data.total+t(' geprüft · ',' checked · ')+found+t(' über 2.880 px',' over 2,880 px');
    if(skipped)status.textContent+=t(' · Übersprungen wegen Bilddaten · ',' · Skipped due to metadata · ')+skipped;
    if(data.done>=data.total)break;
    page++;
   }
  }catch{status.textContent=t('Prüfung unterbrochen. Bitte neu laden.','Check interrupted. Please reload.');started=false;}
  finally{scanning=false;buttons();$(root).find('[data-scope]').prop('disabled',false);}
 }
 root.querySelectorAll('[data-scope]').forEach(button=>button.onclick=()=>scan(button.dataset.scope));
 const open=()=>{if(location.hash==='#images'&&!started)scan('gallery')};
 window.addEventListener('hashchange',open);open();
});

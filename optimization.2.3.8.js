jQuery(function($){
 const root=document.querySelector('#sb-opt');
 if(!root)return;
 const t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const purge=root.querySelector('[data-purge]'),purgeBtn=purge?.querySelector('[data-purge-button]');
 if(purgeBtn){
  const note=purge.querySelector('[data-purge-note]'),scope=purge.querySelector('[data-purge-scope]'),cdn=purge.dataset.cdn==='1';
  const errors={
   denied:t('Administratorrechte erforderlich.','Administrator access required.'),
   busy:t('Ein anderer Vorgang läuft. Bitte kurz warten.','Another request is running. Please wait.'),
   scope:t('Prüfe zuerst, ob Redis exklusiv genutzt wird.','Check whether this Redis database is dedicated first.'),
   expired:t('Konfiguration oder Freigabe geändert. Seite neu laden.','Configuration or permission changed. Reload this page.'),
   blocked:t('Verbindung und Cache-Einstellungen prüfen.','Check connection and cache settings.'),
   redis:t('Redis konnte das Leeren nicht bestätigen. Weitere Schritte gestoppt.','Redis did not confirm the flush. Further steps stopped.'),
   local:t('Cache-Aufruf fehlgeschlagen. Weitere Schritte gestoppt.','Cache request failed. Further steps stopped.'),
   zone:t('Die Bunny-Zone passt nicht zur Website. Kein CDN-Auftrag gesendet.','Bunny zone does not match this site. No CDN purge submitted.'),
   verify:t('Bunny-Zone nicht erreichbar oder Zugriff fehlt. Kein CDN-Auftrag gesendet.','Cannot verify Bunny zone or access. No CDN purge submitted.'),
   unknown:t('Ergebnis unklar. Prüfe den Cache vor einem neuen Versuch.','Result uncertain. Check the cache before trying again.')
  };
  if(scope){
   scope.checked=false;
   scope.addEventListener('change',()=>{purgeBtn.disabled=!scope.checked});
  }
  purgeBtn.addEventListener('click',async()=>{
   if(purgeBtn.disabled||!window.confirm(t('Diese Caches jetzt leeren?','Purge these caches now?')+'\n\n'+purge.dataset.targets+
      (cdn?'\n\n'+t('Das betrifft die gesamte Bunny-Zone.','This affects the entire Bunny zone.'):'')+
      (scope?'\n\n'+t('Die ganze ausgewählte Redis-Datenbank wird geleert.','The entire selected Redis database will be flushed.'):'')+
      '\n'+t('Die Website kann kurz langsamer laden.','The site may briefly load more slowly.')))return;
   purgeBtn.disabled=true;if(scope)scope.disabled=true;
   const call=async(stage,ticket='')=>{
    const ctrl=new AbortController(),timer=setTimeout(()=>ctrl.abort(),90000);
    try{
     const res=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',signal:ctrl.signal,
      body:new URLSearchParams({action:'sb_purge_caches',stage,nonce:purge.dataset.nonce,confirm:'purge',ticket,dedicated:scope?.checked?'yes':'no'})});
     const json=await res.json();
     if(!res.ok||json?.success!==true||!json.data?.code)throw Error(typeof json?.data==='string'?json.data:'unknown');
     return json.data;
    }finally{clearTimeout(timer)}
   };
   let prior='';
   try{
    note.textContent=t('Wird geleert … ','Purging … ')+purge.dataset.targets;
    let data=await call('start');
    if(data.completed?.length)prior=data.completed.join(', ')+t(' aufgerufen. ',' called. ');
    if(data.code==='next'&&cdn&&data.ticket){
     note.textContent=prior+t('Bunny-Zone wird geprüft …','Checking Bunny zone …');
     data=await call('cdn',data.ticket);
    }
    if(data.code!=='done')throw Error(data.code+(data.failed?'|'+data.failed:''));
    note.textContent=cdn?prior+t('BunnyCDN hat den Auftrag angenommen.','BunnyCDN accepted the purge.'):
     t('Cache-Aufrufe abgeschlossen. ','Cache requests completed. ')+purge.dataset.targets;
   }catch(e){
    const [code,failed]=String(e.message).split('|');
    note.textContent=prior+(failed?failed+' · ':'')+(errors[code]||errors.unknown);
   }finally{
    if(scope){scope.checked=false;scope.disabled=false}
    purgeBtn.disabled=!!scope;
   }
  });
 }
 const $r=$(root),info=$r.find('#sb-opt-info'),list=$r.find('#sb-opt-list'),bar=$r.find('#sb-selection'),all=bar.find('input'),del=bar.find('button'),stop=$r.find('#sb-halt');
 const format=n=>new Intl.NumberFormat(t('de-DE','en-US'),{maximumFractionDigits:2}).format(n>=1048576?n/1048576:n/1024)+(n>=1048576?' MiB':' KiB');
 const insights=$r.find('#sb-insights'),progress=$r.find('#sb-storage-progress');
 const calculate=$r.find('[data-mode=storage]'),stopStorage=$r.find('[data-storage-stop]'),initial=calculate.text();
 const percent=(n,total)=>new Intl.NumberFormat(t('de-DE','en-US'),{style:'percent',maximumFractionDigits:1}).format(total?n/total:0);
 const quantity=n=>n+(n===1?t(' Datei',' file'):t(' Dateien',' files'));
 function inventory(items,totals){
  // A file can be registered under several sizes or attachments, even across batches.
  const files=new Map(),formats=new Map(),groups=new Map();
  const order=['main','original','backup','variants'];
  for(const item of items){
   item.total=0;item.variants=0;
   for(const f of item.files){
    const prior=files.get(f.id);
    if(prior){
     for(const owner of [item,prior.owner]){
      owner.issues??=[];
      if(!owner.issues.includes('multiple'))owner.issues.push('multiple');
     }
     if(order.indexOf(prior.kind)<=order.indexOf(f.kind)){
      if(prior.kind==='variants')prior.state='shared';
      continue;
     }
    }
    files.set(f.id,{...f,owner:item});
   }
  }
  const add=(map,key,f)=>{
   if(!map.has(key))map.set(key,{key,count:0,bytes:0,state:f.state});
   const group=map.get(key);group.count++;group.bytes+=f.bytes;
  };
  for(const k of order)totals[k]=0;
  for(const f of files.values()){
   totals[f.kind]+=f.bytes;f.owner.total+=f.bytes;
   add(formats,f.format.toUpperCase()||'–',f);
   if(f.kind!=='variants')continue;
   f.owner.variants+=f.bytes;
   if(f.state==='disabled'&&f.owner.issues?.length)f.state='review';
   const groupID=f.state==='shared'?'':f.state+'/'+f.key;
   add(groups,groupID,f);
   groups.get(groupID).key=f.state==='shared'?'':f.key;
  }
  const desc=(a,b)=>b.bytes-a.bytes;
  const sizes=[...groups.values()].sort(desc);
  const states={active:t('Aktiv','Active'),disabled:t('Deaktiviert','Disabled'),legacy:t('Nicht mehr registriert','No longer registered'),
   shared:t('Mehrfach zugeordnet','Shared file'),review:t('Eintrag zuerst prüfen','Review media item first'),delivery:t('Zur Auslieferung gewählt','Selected for delivery')};
  const name=k=>k.startsWith('sb-height-')?k.slice(10)+t(' px Höhe',' px high'):k.startsWith('smartbeaver-preview-')?k.slice(20)+t(' px Vorschau',' px preview'):k||states.shared;
  const box=$('<section class="sb-opportunities">').appendTo(insights);
  $('<h3>').text(t('Wo lohnt sich ein Blick?','Where to start')).appendTo(box);
  const line=(parent,title,note,amount)=>{
   const block=$('<div class="sb-audit-line">').appendTo(parent),text=$('<div>').appendTo(block);
   if(typeof title==='string')$('<strong>').text(title).appendTo(text);else text.append(title);
   $('<small>').text(note).appendTo(text);
   if(amount)$('<strong>').text(amount).appendTo(block);
   return block;
  };
  const total=order.reduce((n,k)=>n+totals[k],0);
  const summary=(state,label,why)=>{
   const set=sizes.filter(s=>s.state===state);
   if(set.length)line(box,label,quantity(set.reduce((n,s)=>n+s.count,0))+' · '+why,format(set.reduce((n,s)=>n+s.bytes,0)));
  };
  summary('disabled',t('Deaktivierte Größen prüfen','Review disabled sizes'),t('Unten die Verwendung je Größe prüfen.','Check usage by size below.'));
  summary('legacy',t('Frühere Bildgrößen','Historical sizes'),t('Theme, Plugins und alte Beiträge können noch darauf zugreifen.','Themes, plugins and older posts may still use them.'));
  const heights=sizes.filter(s=>s.state==='active'&&/^sb-height-\d+$/.test(s.key)).sort((a,b)=>Number(a.key.slice(10))-Number(b.key.slice(10)));
  heights.forEach((s,i)=>{
   if(!i||Number(s.key.slice(10))>Number(heights[i-1].key.slice(10))*1.05)return;
   const both=name(heights[i-1].key)+' / '+name(s.key);
   line(box,$('<a href="#images">').text(both),t('Höchstens 5 % Unterschied. Beide Höhen für neue Uploads prüfen. Speicher beider Gruppen zusammen.',
    'At most 5% apart. Review both heights for new uploads. The figure includes both groups.'),format(s.bytes+heights[i-1].bytes));
  });
  if(sizes.length){
   const top=sizes[0];
   line(box,t('Größte Gruppe · ','Largest group · ')+name(top.key),percent(top.bytes,totals.variants)+t(' aller Varianten · ',' of variant storage · ')+states[top.state],format(top.bytes));
  }
  if(totals.original||totals.backup)line(box,t('Originale und Sicherungen behalten','Keep originals and backups'),
   t('Für Bearbeitung und Wiederherstellung.','Used for editing and recovery.'),format(totals.original+totals.backup));
  if(!total)$('<p>').text(t('Keine lokalen Dateien erfasst.','No local files found.')).appendTo(box);
   if(totals.missing)$('<p>').text(totals.missing+t(' leer oder lokal nicht lesbar. Pfade und Cloud-Speicher prüfen.',' empty or unavailable locally. Check paths and cloud storage.')).appendTo(box);
  if(box.children().length===1)box.remove();
  else $('<small>').text(t('Belegter Speicher ist keine garantierte Ersparnis. Auch automatisch ausgewählte Größen können in Beiträgen und Galerien verwendet werden.',
   'These figures show occupied space. Automatic delivery, posts and galleries can still use these files.')).appendTo(box);
  const section=(title,open=false)=>{
   const details=$('<details class="sb-size-task">').prop('open',open).appendTo(insights);
   $('<summary>').text(title).appendTo(details);return details;
  };
  const problems=items.filter(i=>i.issues?.length);
  if(problems.length){
   const labels={
    path:t('Dateipfad fehlt oder ist ungültig','Missing or invalid path'),main:t('Hauptdatei lokal nicht lesbar','Main file unavailable locally'),
    variants:t('Kopie lokal nicht lesbar','Copy unavailable locally'),backup:t('Sicherung lokal nicht lesbar','Backup unavailable locally'),
    original:t('Original lokal nicht lesbar','Original unavailable locally'),empty:t('Leere Datei','Empty file'),
    metadata:t('Unvollständige oder ungültige Bilddaten','Incomplete or invalid image metadata'),
    dimensions:t('Pixelmaße weichen ab oder der Bildkopf ist unlesbar','Pixel dimensions differ or the image header is unreadable'),
    mismatch:t('Dateipfad und Bilddaten stimmen nicht überein','File path and metadata differ'),
    overlap:t('Kopie verweist auf Original oder Hauptdatei','A copy points to the original or main file'),
    multiple:t('Datei gehört zu mehreren Einträgen','File shared by multiple media items'),
    error:t('Eintrag konnte nicht gelesen werden','Unable to read item')
   };
   const panel=section(t('Auffällige Mediathek-Einträge · ','Media items to review · ')+problems.length,true);
   $('<p>').text(t('Erst Pfade, Cloud-Auslagerung und Sicherungen prüfen. Die übrigen Einträge wurden weiter geprüft.',
    'Check paths, cloud storage and backups first. The scan continued with the other items.')).appendTo(panel);
   const list=$('<div class="sb-size-scroll">').appendTo(panel);
   let start=0;
   const more=$('<button type="button" class="button">').text(t('Weitere anzeigen','Show more')).appendTo(panel);
   function showProblems(){
    for(const item of problems.slice(start,start+25)){
     const title=item.edit?$('<a target="_blank" rel="noopener">').attr('href',item.edit).text(item.name):item.name;
     line(list,title,item.issues.map(key=>labels[key]||labels.error).join(' · '),'#'+item.id);
    }
    start+=25;more.prop('hidden',start>=problems.length);
   }
   more.on('click',showProblems);showProblems();
  }
  const chart=(parent,group,label,note,base)=>{
   const row=line(parent,label,note,format(group.bytes));
   $('<span class="sb-size-meter" aria-hidden="true">').append($('<i>').css('width',(base?100*group.bytes/base:0)+'%')).appendTo(row.children().first());
   return row;
  };
  if(sizes.length){
   const panel=section(t('Varianten nach Größe','Variants by size')+' · '+percent(totals.variants,total)+t(' des Speichers',' of storage'),true);
   const list=$('<div class="sb-size-scroll">').appendTo(panel);
   for(const s of sizes){
    const row=chart(list,s,name(s.key),(s.key?states[s.state]+' · ':'')+quantity(s.count)+' · '+percent(s.bytes,totals.variants),totals.variants);
    if(s.state==='disabled'&&[...root.querySelectorAll('#sb-disabled-size option')].some(o=>o.value===s.key)){
     $('<button type="button" class="button" data-review>').text(t('Verwendung prüfen','Review usage')).on('click',()=>{
      if(busy)return;
      $r.find('#sb-disabled-size').val(s.key);
      scan('size');info[0].scrollIntoView({block:'center'});
     }).appendTo(row);
    }
   }
  }
  if(!total)return;
  const byType=section(t('Speicher nach Dateiformat','Storage by format'));
  for(const s of [...formats.values()].sort(desc))chart(byType,s,s.key,quantity(s.count)+' · '+percent(s.bytes,total),total);
  const largest=section(t('Größte Mediathek-Einträge','Largest media items'));
  for(const item of items.filter(i=>i.total).sort((a,b)=>b.total-a.total).slice(0,10)){
   const title=item.edit?$('<a target="_blank" rel="noopener">').attr('href',item.edit).text(item.name):item.name;
   line(largest,title,t('Davon Varianten · ','Variants · ')+format(item.variants),format(item.total));
  }
 }
 let mode='',key='',stopped=false,busy=false;
 const request=async (args,retry=true)=>{
  const r=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({nonce:root.dataset.nonce,action:root.dataset.action,mode,key,...args})});
  if(mode==='storage'&&r.status>=500&&retry&&!stopped){
   await new Promise(resolve=>setTimeout(resolve,200));
   return request(args,false);
  }
  const j=await r.json();if(!j.success)throw Error();return j.data;
 };
 const selected=()=>list.find('input:checked').toArray().map(el=>$(el).data('item'));
 function update(){
  const items=selected(),total=list.find('input').length;
  bar.prop('hidden',!total||busy);
  del.prop('disabled',!items.length);
  all.prop('checked',!!total&&items.length===total).prop('indeterminate',!!items.length&&items.length<total);
  bar.find('strong').text(items.length+' / '+total+' · '+format(items.reduce((n,i)=>n+i.bytes,0)));
 }
 function lock(state){
  busy=state;stop.prop('hidden',!busy||mode==='storage');
  stopStorage.prop('hidden',!busy||mode!=='storage');
  $r.find('#sb-disabled-size,[data-mode],[data-review],#sb-opt-list input').prop('disabled',busy);
  update();
 }
 stop.add(stopStorage).on('click',()=>stopped=true);
 all.on('change',()=>{list.find('input').prop('checked',all.prop('checked'));update()});
 list.on('change','input',update);
 function row(item){
  const block=$('<div class="sb-result">').appendTo(list);
  if(item.ticket)$('<input type="checkbox">').attr('aria-label',item.file).data('item',item).appendTo(block);
  const title=$('<div>').appendTo(block);
  if(item.edit)$('<a target="_blank" rel="noopener">').attr('href',item.edit).text(item.label).appendTo(title);
  else $('<strong>').text(item.label).appendTo(title);
  $('<small>').text(item.file+' · '+format(item.bytes)).appendTo(title);
  $('<small>').text(item.ticket?t('Keine Nutzung erkannt','No usage detected'):t('Verwendet oder geschützt','In use or protected')).appendTo(block);
 }
 async function scan(next){
  if(busy)return;
  mode=next;key=mode==='size'?$r.find('#sb-disabled-size').val():'';
  stopped=false;list.empty();lock(true);
  info.prop('hidden',mode==='storage').text(t('Prüfung läuft …','Checking …'));
  const totals={},items=[];let page=1,bytes=0,num=0;
  if(mode==='storage'){insights.empty();$r.find('#sb-totals').empty();progress.text(info.text());calculate.text(initial);}
  try{
   do{
    const data=await request({page:page++});
    if(mode==='storage')items.push(...data.inventory);
    Object.entries(data.totals||{}).forEach(([k,v])=>totals[k]=(totals[k]||0)+v);
    data.list.forEach(item=>{row(item);if(item.ticket){bytes+=item.bytes;num++}});
    info.text(data.done+' / '+data.total+t(' geprüft',' checked')+(mode==='storage'?'':' · '+num+t(' auswählbar · ',' eligible · ')+format(bytes)));
    if(mode==='storage')progress.text(info.text());
    if(data.done>=data.total)break;
   }while(!stopped);
   if(stopped){list.empty();info.text(t('Prüfung angehalten.','Scan stopped.'));return;}
   if(mode==='storage'){
    inventory(items,totals);
    const checked=new Set(items.map(item=>item.id)).size;
    info.text(checked+(checked===1?t(' Mediathek-Eintrag geprüft',' media entry checked'):t(' Mediathek-Einträge geprüft',' media entries checked')));
    calculate.text(t('Neu berechnen','Recalculate'));
    const box=$r.find('#sb-totals').empty();
    const labels={total:t('Gesamt','Total'),main:t('Hauptdateien','Main files'),original:t('Zusätzliche Originale','Extra originals'),variants:t('Varianten','Variants'),backup:t('Sicherungen','Backups')};
    totals.total=totals.main+totals.original+totals.variants+totals.backup;
    for(const [k,v] of Object.entries(labels)){
     const part=$('<div>').appendTo(box);
     $('<small>').text(v).appendTo(part);$('<strong>').text(format(totals[k])).appendTo(part);
    }
    if(totals.missing)info.append(' · '+totals.missing+t(' leer oder lokal nicht lesbar',' empty or unavailable locally'));
   }
  }catch{list.empty();info.text(t('Prüfung abgebrochen. Bitte neu laden.','Check failed. Please reload.'))}
  finally{if(mode==='storage')progress.text(info.text());lock(false)}
 }
 $r.find('[data-mode]').on('click',function(){scan(this.dataset.mode)});
 $r.find('#sb-disabled-size').on('change',()=>{list.empty();info.prop('hidden',true);update()});
 del.on('click',async()=>{
  const items=selected();if(busy||!items.length)return;
  const what=mode==='size'?t('Nur Kopien der deaktivierten Größe löschen?','Delete copies of the disabled size only?'):mode==='font'?t('Schriftdateien und ihre Registrierung endgültig löschen?','Permanently remove font files and their registration?'):t('Ganze Mediathek-Einträge samt Originalen und allen Varianten löschen?','Delete complete media items including originals and all versions?');
  if(!confirm(what+'\n'+items.length+' · '+format(items.reduce((n,i)=>n+i.bytes,0))+'\n'+t('Das kann endgültig sein. Externe Links können brechen. Backup vorhanden?','This can be permanent. External links can break. Do you have a backup?')))return;
  stopped=false;lock(true);
  let done=0,skipped=0;
  for(const item of items){
   if(stopped)break;
   try{await request({remove:item.id,ticket:item.ticket,confirm:'delete',last:item===items[items.length-1]?'1':'0'});done++}catch{skipped++}
   info.text((done+skipped)+' / '+items.length);
  }
  list.empty();$r.find('#sb-totals').empty();insights.empty();progress.empty();calculate.text(initial);lock(false);
  info.text(done+t(' entfernt · ',' removed · ')+skipped+t(' übersprungen · Bitte neu prüfen.',' skipped · Please scan again.'));
 });
 const open=()=>{if(location.hash==='#optimize'&&!mode)scan('storage')};
 window.addEventListener('hashchange',open);open();
});

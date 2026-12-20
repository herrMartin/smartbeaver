jQuery(function($){
 const root=document.querySelector('#sb-opt');
 if(!root)return;
 const t=(de,en)=>root.closest('[lang]').lang==='en'?en:de;
 const $r=$(root),info=$r.find('#sb-opt-info'),list=$r.find('#sb-opt-list'),bar=$r.find('#sb-selection'),all=bar.find('input'),del=bar.find('button'),stop=$r.find('#sb-halt');
 const format=n=>new Intl.NumberFormat(t('de-DE','en-US'),{maximumFractionDigits:2}).format(n>=1048576?n/1048576:n/1024)+(n>=1048576?' MiB':' KiB');
 let mode='',key='',stopped=false,busy=false;
 const request=async args=>{
  const r=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({nonce:root.dataset.nonce,action:root.dataset.action,mode,key,...args})});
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
  busy=state;stop.prop('hidden',!busy);
  $r.find('select:not([data-photo]),[data-mode],#sb-opt-list input').prop('disabled',busy);
  update();
 }
 stop.on('click',()=>stopped=true);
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
  mode=next;key=mode==='size'?$r.find('select:not([data-photo])').val():'';
  stopped=false;list.empty();lock(true);
  info.prop('hidden',false).text(t('Prüfung läuft …','Checking …'));
  const totals={};let page=1,bytes=0,num=0;
  try{
   do{
    const data=await request({page:page++});
    Object.entries(data.totals||{}).forEach(([k,v])=>totals[k]=(totals[k]||0)+v);
    data.list.forEach(item=>{row(item);if(item.ticket){bytes+=item.bytes;num++}});
    info.text(data.done+' / '+data.total+t(' geprüft',' checked')+(mode==='storage'?'':' · '+num+t(' auswählbar · ',' eligible · ')+format(bytes)));
    if(data.done>=data.total)break;
   }while(!stopped);
   if(stopped){list.empty();info.text(t('Prüfung angehalten.','Scan stopped.'));return;}
   if(mode==='storage'){
    const box=$r.find('#sb-totals').empty();
    const labels={total:t('Gesamt','Total'),main:t('Hauptdateien','Main files'),original:t('Zusätzliche Originale','Extra originals'),variants:t('Varianten','Variants'),backup:t('Sicherungen','Backups')};
    totals.total=totals.main+totals.original+totals.variants+totals.backup;
    for(const [k,v] of Object.entries(labels)){
     const part=$('<div>').appendTo(box);
     $('<small>').text(v).appendTo(part);$('<strong>').text(format(totals[k])).appendTo(part);
    }
    if(totals.missing)info.append(' · '+totals.missing+t(' lokal nicht gefunden',' not found locally'));
   }
  }catch{list.empty();info.text(t('Prüfung abgebrochen. Bitte neu laden.','Check failed. Please reload.'))}
  finally{lock(false)}
 }
 $r.find('[data-mode]').on('click',function(){scan(this.dataset.mode)});
 $r.find('select:not([data-photo])').on('change',()=>{list.empty();info.prop('hidden',true);update()});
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
  list.empty();$r.find('#sb-totals').empty();lock(false);
  info.text(done+t(' entfernt · ',' removed · ')+skipped+t(' übersprungen · Bitte neu prüfen.',' skipped · Please scan again.'));
 });
 const open=()=>{if(location.hash==='#optimize'&&!mode)scan('storage')};
 window.addEventListener('hashchange',open);open();
});

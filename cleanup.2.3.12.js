(()=>{
'use strict';
const root=document.getElementById('sb-cleanup');
if(!root)return;
const de=root.closest('[lang]')?.lang.startsWith('de'),t=(a,b)=>de?a:b;
const locale=t('de-DE','en-US'),num=n=>Number(n).toLocaleString(locale);
const copies=n=>num(n)+(n===1?t(' Kopie',' copy'):t(' Kopien',' copies'));
function bytes(n){
 let i=0;
 while(n>=1024&&i<4){i++;n/=1024}
 return n.toLocaleString(locale,{maximumFractionDigits:2})+' '+['B','KB','MB','GB','TB'][i];
}
const find=q=>root.querySelector(q),output=find('[data-clean-result]'),status=find('[data-clean-status]');
const scan=find('[data-clean=scan]'),vault=find('[data-clean=vault]');
const labels={
 scan:t('Bildgrößen prüfen','Scan image sizes'),vault:t('Quarantäne öffnen','Open quarantine'),
 pause:t('Anhalten','Pause'),resume:t('Fortsetzen','Resume'),stop:t('Beenden','Stop'),
 quarantine:t('In Quarantäne verschieben','Move to quarantine'),delete:t('Jetzt löschen','Delete now'),
 purge:t('Sicherungen löschen','Delete backups'),restore:t('Wiederherstellen','Restore'),
 cancel:t('Abbrechen','Cancel'),retry:t('Stand abrufen','Check status')
};
const add=(parent,tag,text='',cls='')=>{
 const el=document.createElement(tag);el.className=cls;el.textContent=text;parent.append(el);return el;
};
function button(parent,key,fn,cls='',label=labels[key]){
 const el=add(parent,'button',label,'button '+cls);
 el.type='button';el.dataset.clean=key;el.onclick=fn;return el;
}
const isActive=()=>['scan','apply'].includes(state.stage);
let state={stage:'idle'},busy=false,timer,queued='',failures=0;
function start(key){return ()=>request(key)}
scan.onclick=start('scan');vault.onclick=start('vault');
async function request(mode,extra={}){
 if(busy){
  if(['stop','pause','resume'].includes(mode))queued=mode;
  return;
 }
 busy=true;clearTimeout(timer);
 scan.disabled=vault.disabled=true;
 if(mode!=='tick'&&mode!=='status'){
  for(const el of output.querySelectorAll('button,input,select'))el.disabled=true;
  status.textContent=labels[mode]+' …';
 }
 const abort=new AbortController(),timeout=setTimeout(()=>abort.abort(),45000);
 try{
  const body=new URLSearchParams({action:'smartbeaver_sb_cleanup',nonce:root.dataset.nonce,mode,run:state.run||'',...extra});
  const response=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body,signal:abort.signal});
  const result=await response.json();
  if(!result.success)throw Error(result.data||'failed');
  state=result.data;failures=0;
  render();
  if(queued&&isActive()){
   const next=queued;queued='';timer=setTimeout(()=>request(next),0);
  }else{
   queued='';
   if(isActive()&&!state.paused)timer=setTimeout(start('tick'),90);
  }
 }catch(err){
  if(err.message==='busy'&&mode==='tick'&&++failures<10){
   timer=setTimeout(start('tick'),800);
  }else{
   output.replaceChildren();
   status.textContent=err.message==='busy'?t('Eine andere Prüfung läuft. Bitte kurz warten.','Another check is running. Please wait.'):
    t('Der Stand konnte nicht bestätigt werden. Rufe ihn erneut ab oder lade die Seite neu.','Could not confirm the result. Check the status again or reload the page.');
   button(output,'retry',start('status'));queued='';
  }
 }finally{clearTimeout(timeout);busy=false}
}
function progress(){
 const checking=state.stage==='scan',n=state.checked,total=state.total;
 const title=state.paused?t('Angehalten','Paused'):checking?(state.source==='vault'?t('Quarantäne wird geprüft','Checking quarantine'):t('Bilder werden geprüft','Checking images')):labels[state.mode];
 status.textContent=title+' · '+num(n)+(total?' / '+num(Math.max(n,total)):'');
 let box=find('.sb-c-progress');
 if(!box||box.dataset.paused!==String(state.paused)){
  output.replaceChildren();box=add(output,'div','','sb-c-progress');box.dataset.paused=String(state.paused);
  add(box,'progress').setAttribute('aria-label',title);
  const controls=add(box,'div','','sb-c-actions'),key=state.paused?'resume':'pause';
  button(controls,key,start(key));
  button(controls,'stop',()=>{
   if(checking||window.confirm(t('Lauf beenden? Abgeschlossene Änderungen bleiben erhalten.','Stop now? Completed changes will remain.')))request('stop');
  });
  add(box,'small',t('Du kannst den Tab schließen. Mit aktivem WP-Cron läuft die Arbeit im Hintergrund weiter.','You can close this tab. With WP-Cron enabled the job continues in the background.'));
 }
 const meter=box.querySelector('progress');
 if(total){meter.max=Math.max(n,total);meter.value=n}
}
function confirmAction(mode,selected,count,size,days,trigger){
 const permanent=mode==='delete'||mode==='purge';
 const dialog=add(root,'dialog','','sb-c-dialog');
 dialog.setAttribute('aria-labelledby','sb-c-question');
 add(dialog,'h3',labels[mode]+'?').id='sb-c-question';
 add(dialog,'strong',copies(count)+' · '+bytes(size));
 add(dialog,'p',selected.map(k=>groupName(k)).join(', '),'sb-c-summary');
 if(mode==='quarantine'){
  add(dialog,'p',t('Die Kopien verschwinden aus den Uploads. Nach '+days+' Tagen kannst du die Sicherungen löschen. Bis dahin bleibt der Platz belegt.',
   'Copies leave uploads. You can delete their backups after '+days+' days. They still use disk space until then.'));
 }else if(mode==='restore'){
  add(dialog,'p',t('Die Kopien und ihre Zuordnungen werden wiederhergestellt. Geänderte Bilder werden übersprungen.','Restore the copies and their size records. Changed images are skipped.'));
 }
 let consent;
 if(permanent){
  add(dialog,'p',t('Dieser Schritt ist endgültig. Externe Links oder Aufrufe im Theme können übersehen werden.','This is permanent. External links and theme use can be missed.'));
  const label=add(dialog,'label','','sb-c-consent');
  consent=add(label,'input');consent.type='checkbox';
  add(label,'span',t('Ich habe eine Sicherung und möchte die Auswahl endgültig löschen.','I have a backup and want to permanently delete the selection.'));
 }
 const controls=add(dialog,'div','','sb-c-actions');
 const cancel=button(controls,'cancel',()=>dialog.close());
 const confirm=button(controls,'confirm',()=>{
  if(permanent&&!consent.checked)return;
  dialog.close();
  request(mode,{keys:JSON.stringify(selected),confirm:mode,days:String(days),permanent:permanent?'yes':'no'});
 },permanent?'sb-c-red':'button-primary',permanent?t('Endgültig löschen','Delete permanently'):labels[mode]);
 if(permanent){confirm.disabled=true;consent.onchange=()=>{confirm.disabled=!consent.checked}}
 dialog.onclose=()=>{dialog.remove();if(trigger.isConnected)trigger.focus()};
 dialog.showModal();cancel.focus();
}
function groupName(key){
 if(state.source==='vault')return key==='ready'?t('Zum Löschen freigegeben','Ready for deletion'):t('Noch geschützt','Still protected');
 const label=state.groups[key].label;
 return /^\d+x\d+$/.test(label)?label.replace('x',' × ')+' px':label;
}
function review(){
 const archived=state.source==='vault',groups=state.groups;
 const keys=Object.keys(groups).sort((a,b)=>groups[b].bytes-groups[a].bytes);
 if(!keys.length){
  status.textContent=archived?t('Deine Quarantäne ist leer.','Your quarantine is empty.'):
   t('Keine alten Bildkopien zum Bereinigen gefunden.','No eligible old copies found.');
  if(!archived)add(output,'p',t('Registrierte Größen wie 1536 oder 2048 px bleiben geschützt, solange sie aktiv sind.','Registered sizes such as 1536 or 2048 px are protected while active.'));
  return;
 }
 const sum=(list,field)=>list.reduce((v,k)=>v+groups[k][field],0);
 status.textContent=archived?t('Deine Sicherungen','Your backups'):num(state.checked)+(state.checked===1?t(' Bild geprüft',' image checked'):t(' Bilder geprüft',' images checked'))+
  (state.protected?' · '+num(state.protected)+(state.protected===1?t(' verlinkte Kopie geschützt',' linked copy protected'):t(' verlinkte Kopien geschützt',' linked copies protected')):'');
 const grid=add(output,'div','','sb-c-grid');
 const list=add(grid,'div','','sb-c-list');
 const header=add(list,'label','','sb-c-head'),all=add(header,'input');
 all.type='checkbox';all.dataset.cleanAll='';
 add(header,'span',t('Alle auswählen','Select all'));
 add(header,'span',copies(sum(keys,'count')));
 add(header,'span',bytes(sum(keys,'bytes')));
 const fields=[];
 for(const key of keys){
  const item=groups[key],row=add(list,'label','','sb-c-row');
  const input=add(row,'input');input.type='checkbox';input.dataset.size=key;fields.push(input);
  const title=add(row,'span');
  add(title,'strong',groupName(key));
  const example=archived&&key==='held'?t('Früheste Freigabe am ','First release on ')+state.date:(item.count>1?t('z. B. ','e.g. '):'')+item.example;
  add(title,'small',example);
  add(row,'span',copies(item.count));
  add(row,'strong',bytes(item.bytes));
 }
 const box=add(grid,'div','','sb-c-box');
 add(box,'strong',archived?t('Ausgewählte Sicherungen','Selected backups'):t('Freigebbar nach Löschung','Reclaimable after deletion'));
 const amount=add(box,'output'),count=add(box,'span');
 amount.setAttribute('aria-live','polite');
 let days;
 if(!archived){
  const label=add(box,'label',t('Schutzfrist','Retention period'),'sb-c-days');
  days=add(label,'select');
  for(const n of [7,30,90])days.add(new Option(n+t(' Tage',' days'),n,false,n===30));
 }
 const safe=archived?'restore':'quarantine',destructive=archived?'purge':'delete';
 function action(e){
  const selected=fields.filter(f=>f.checked).map(f=>f.dataset.size);
  if(!selected.length)return;
  confirmAction(e.currentTarget.dataset.clean,selected,sum(selected,'count'),sum(selected,'bytes'),days?.value||30,e.currentTarget);
 }
 const primary=button(box,safe,action,'button-primary'),danger=button(box,destructive,action,'sb-c-danger');
 const note=add(box,'small');
 function update(){
  const selected=fields.filter(f=>f.checked).map(f=>f.dataset.size);
  all.checked=selected.length===keys.length;
  all.indeterminate=selected.length>0&&!all.checked;
  amount.textContent=bytes(sum(selected,'bytes'));
  count.textContent=copies(sum(selected,'count'))+t(' ausgewählt',' selected');
  primary.disabled=!selected.length;
  danger.disabled=!selected.length||archived&&selected.includes('held');
  note.textContent=archived?t('Nur freigegebene Sicherungen können gelöscht werden.','Only released backups can be deleted.'):
   t('Quarantäne belegt weiter Speicher. Löschen gibt Platz frei und lässt sich nicht rückgängig machen.','Quarantine still takes up space. Deletion frees space and cannot be undone.');
 }
 all.onchange=()=>{for(const input of fields)input.checked=all.checked;update()};
 for(const field of fields)field.onchange=update;
 update();
 if(!archived)add(list,'small',t('Kein direkter Verweis gefunden. Prüfe vor dem Löschen auch externe Links und dein Theme.','No direct link detected. Check external links and your theme before deleting.'),'sb-c-hint');
}
function render(){
 scan.disabled=vault.disabled=isActive();
 if(isActive()){progress();return}
 output.replaceChildren();status.textContent='';
 if(state.stage==='ready')review();
 if(state.stage==='done'||state.stage==='stopped'){
  const text={
   delete:t('dauerhaft gelöscht','permanently deleted'),purge:t('aus der Quarantäne gelöscht','deleted from quarantine'),
   restore:t('wiederhergestellt','restored'),quarantine:t('in Quarantäne verschoben','moved to quarantine')
  };
  status.textContent=(state.stage==='stopped'?t('Beendet. ','Stopped. '):'')+
   (state.mode?copies(state.ok)+' '+text[state.mode]+'.':'');
  if(state.mode==='quarantine')add(output,'p',t('Der Speicher bleibt bis zum Löschen der Sicherungen belegt. Schutzfrist von ','Storage stays occupied until you delete the backups. Retention period of ')+state.days+t(' Tagen.',' days.'));
  if(['delete','purge'].includes(state.mode))add(output,'p',bytes(state.bytes)+t(' an Bilddateien entfernt.',' of image files removed.'));
 }
 if(state.skipped)add(output,'p',num(state.skipped)+t(' übersprungen. Prüfe den aktuellen Stand und die Quarantäne.',' skipped. Review the current state and quarantine.'));
}
function enter(){
 if(location.hash==='#cleanup'&&!busy&&!isActive())request('status');
}
window.addEventListener('hashchange',enter);enter();
})();

jQuery(function(){
 const box=document.getElementById('sb-release-history');
 if(!box)return;
 const t=(de,en)=>box.closest('#smartbeaver-studio').lang==='en'?en:de;
 const tab=box.closest('[data-tab]'),refresh=box.querySelector('[data-refresh]');
 const list=box.querySelector('ol'),status=box.querySelector('[role=status]');
 const dialog=box.querySelector('dialog'),form=dialog?.querySelector('form');
 let loaded=false,installing=false,selected;
 async function request(args){
  const response=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams(args),credentials:'same-origin'});
  const result=await response.json();
  if(!response.ok||!result.success)throw Error(typeof result.data==='string'?result.data:'');
  return result.data;
 }
 async function load(force=false){
  if(tab.hidden||refresh.disabled||(!force&&(loaded||box.dataset.github!=='1')))return;
  loaded=true;
  refresh.disabled=true;
  list.inert=true;
  status.textContent=t('Versionsliste wird geladen …','Loading releases …');
  const fallback=t('GitHub ist nicht erreichbar. Die gespeicherte Liste kann veraltet sein.','GitHub is unavailable. The saved list may be out of date.');
  try{
   const data=await request({action:'smartbeaver_sb_release_history',nonce:box.dataset.nonce,refresh:force?'1':'0'});
   list.innerHTML=data.html;
   status.textContent=data.offline?fallback:'';
  }catch{status.textContent=fallback}
  finally{refresh.disabled=false;list.inert=false}
 }
 refresh.addEventListener('click',()=>load(true));
 new MutationObserver(()=>load()).observe(tab,{attributes:true,attributeFilter:['hidden']});
 load();
 if(!dialog)return;
 const message=dialog.querySelector('[role=status]');
 list.addEventListener('click',event=>{
  const button=event.target.closest('button[data-version]');
  if(!button)return;
  selected=button.dataset;
  form.reset();
  message.textContent='';
  dialog.querySelector('[data-target]').textContent=selected.version;
  dialog.showModal();
 });
 dialog.querySelector('[data-cancel]').onclick=()=>dialog.close();
 dialog.addEventListener('cancel',e=>{if(installing)e.preventDefault()});
 form.addEventListener('submit',async e=>{
  e.preventDefault();
  if(installing||!selected||!form.elements.confirmed.checked)return;
  installing=true;
  form.querySelectorAll('button,input').forEach(el=>el.disabled=true);
  message.textContent=t('Signatur und Paket werden geprüft. Die Installation kann einen Moment dauern.','Verifying signature and package. Installation may take a moment.');
  try{
   await request({action:'smartbeaver_sb_install_release',nonce:selected.nonce,version:selected.version,confirmed:'1'});
   message.textContent=t('Installiert. Das Studio wird neu geladen.','Installed. Reloading Studio.');
   location.reload();
  }catch(error){
   installing=false;
   form.querySelectorAll('button,input').forEach(el=>el.disabled=false);
   form.reset();
   message.textContent=error instanceof SyntaxError||error instanceof TypeError||!error.message
    ?t('Bitte lade die Seite neu und prüfe die installierte Version.','Please reload and check the installed version.'):error.message;
  }
 });
});

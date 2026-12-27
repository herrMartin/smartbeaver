/* global smartbeaverMenuRefresh */
(()=>{
 'use strict';
 if(!window.BroadcastChannel)return;
 const channel=new BroadcastChannel('smartbeaver:'+location.pathname);
 const form=document.querySelector('#update-nav-menu,#menu-locations-wrap form');
 const locations=!!form?.closest('#menu-locations-wrap');
 const id=form?.querySelector('[name=menu]')?.value;
 let dirty=false;
 form?.addEventListener('input',()=>{dirty=true});
 form?.addEventListener('change',()=>{dirty=true});
 channel.onmessage=()=>{
  // Reload clean editors with GET. Never replay a previous save or deletion.
  if(!form||(!locations&&(!id||id==='0')))return;
  if(dirty||window.wpNavMenu?.menusChanged){
   if(document.getElementById('sb-menu-conflict'))return;
   const note=document.createElement('p');
   note.id='sb-menu-conflict';
   note.className='notice notice-warning';
   note.setAttribute('role','alert');
   note.textContent=smartbeaverMenuRefresh.warning;
   form.before(note);
   return;
  }
  const url=new URL(location.pathname,location.origin);
  if(locations)url.searchParams.set('action','locations');
  else url.searchParams.set('menu',id);
  location.replace(url);
 };
 if(smartbeaverMenuRefresh.saved==='1')channel.postMessage('saved');
})();

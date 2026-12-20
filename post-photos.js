(()=>{
 const en=()=>document.querySelector('.hs-picker')?.lang==='en';
 const fields=box=>Array.from(box.querySelectorAll('input[type=checkbox]'));
 const selected=box=>fields(box).filter(c=>c.checked).map(c=>c.value);
 function count(box){
  box.querySelector('[data-total]').textContent=selected(box).length+(en()?' of ':' von ')+fields(box).length+(en()?' selected':' ausgewählt');
 }
 document.addEventListener('change',e=>{
  const box=e.target.closest('.hs-picker');
  if(box){count(box);box.querySelector('[role=status]').textContent=(en()?'Unsaved changes.':'Noch nicht gespeichert.')}
 });
 document.addEventListener('click',async e=>{
  const button=e.target.closest('.hs-picker [data-choice]');
  if(!button)return;
  e.preventDefault();
  const box=button.closest('.hs-picker'),inputs=fields(box),msg=box.querySelector('[role=status]');
  if(button.dataset.choice!=='save'){
   inputs.forEach(c=>c.checked=button.dataset.choice==='all');
   count(box);msg.textContent=(en()?'Unsaved changes.':'Noch nicht gespeichert.');return
  }
  const body=new URLSearchParams({action:'ps_select_photos',post_id:box.dataset.id,token:box.dataset.token,
   before:inputs.filter(c=>c.defaultChecked).map(c=>c.value).join(','),after:selected(box).join(',')});
  const controls=box.querySelectorAll('button,input');
  controls.forEach(c=>c.disabled=true);
  msg.textContent=(en()?'Saving …':'Speichert …');
  try{
   const response=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body});
   const result=await response.json();
   if(!result.success||!Array.isArray(result.data))throw Error(typeof result.data==='string'?result.data:(en()?'Reload the editor.':'Bitte den Editor neu laden.'));
   inputs.forEach(c=>{c.checked=c.defaultChecked=result.data.includes(Number(c.value))});
   count(box);msg.textContent=(en()?'Homepage photos saved.':'Startseitenbilder gespeichert.')
  }catch(err){msg.textContent=(en()?'Error: ':'Fehler: ')+err.message}
  finally{controls.forEach(c=>c.disabled=false)}
 })
})();

(()=>{
 const en=()=>document.querySelector('.hs-labels')?.lang==='en';
 const original=el=>el.dataset.saved??(el.tagName==='SELECT'?[...el.options].find(o=>o.defaultSelected)?.value||'':el.defaultValue);
 const dirty=box=>[...box.querySelectorAll('[data-field]')].filter(el=>el.value!==original(el));
 function status(box){
  const n=dirty(box).length;
  box.querySelector('[role=status]').textContent=n?n+(en()?' unsaved changes.':' Änderungen noch nicht gespeichert.'):'';
 }
 document.addEventListener('input',e=>{
  const box=e.target.closest('.hs-labels');
  if(box)status(box);
 });
 document.addEventListener('click',async e=>{
  const b=e.target.closest('.hs-labels button');
  if(!b)return;
  const box=b.closest('.hs-labels'),msg=box.querySelector('[role=status]');
  if(b.dataset.copy){
   const row=b.closest('[data-photo]');
   for(const suffix of ['_label','_display']){
    const selector='[data-field="'+b.dataset.copy+suffix+'"]';
    const value=row.querySelector(selector).value;
    box.querySelectorAll(selector).forEach(el=>el.value=value);
   }
   status(box);return;
  }
  if(!b.hasAttribute('data-label-save'))return;
  const en=()=>document.querySelector('.hs-picker')?.lang==='en';
 const fields=dirty(box);
  if(!fields.length){msg.textContent=(en()?'No changes.':'Keine Änderungen.');return}
  const changes=fields.map(el=>[Number(el.closest('[data-photo]').dataset.photo),el.dataset.field,original(el),el.value]);
  const body=new URLSearchParams({action:'ps_save_labels',post_id:box.dataset.id,token:box.dataset.token,changes:JSON.stringify(changes)});
  const controls=box.querySelectorAll('input,button,select');
  controls.forEach(el=>el.disabled=true);
  msg.textContent=(en()?'Saving …':'Speichert …');
  try{
   const result=await (await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body})).json();
   if(!result.success||!Array.isArray(result.data)||result.data.length!==fields.length)throw Error(typeof result.data==='string'?result.data:(en()?'Reload the page.':'Bitte neu laden.'));
   fields.forEach((el,i)=>el.dataset.saved=el.value=result.data[i]);
   msg.textContent=(en()?'Captions saved.':'Vollbildangaben gespeichert.');
  }catch(err){msg.textContent=(en()?'Error: ':'Fehler: ')+err.message}
  finally{controls.forEach(el=>el.disabled=false)}
 });
})();

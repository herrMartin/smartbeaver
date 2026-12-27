jQuery(function(){
 const root=document.getElementById('smartbeaver-studio');
 if(!root)return;
 const t=(de,en)=>root.lang==='en'?en:de;
 const check=root.querySelector('[data-tab="check"]'),report=root.querySelector('#sb-report');
 const error=t('Bitte neu laden und erneut versuchen.','Please reload and try again.');
 async function request(box,args={}){
  const {action,nonce}=box.dataset;
  const response=await fetch(window.ajaxurl,{method:'POST',body:new URLSearchParams({action,nonce,...args})});
  if(!response.ok)throw Error();
  const result=await response.json();
  if(!result.success)throw Error();
  return result.data;
 }
 async function audit(){
  const button=check.querySelector('button');
  if(button.disabled)return;
  button.disabled=true;
  report.textContent=t('Galerien werden geprüft …','Checking galleries …');
  try{report.innerHTML=await request(check)}
  catch{report.textContent=error}
  finally{button.disabled=false}
 }
 check.querySelector('button').onclick=audit;
 new MutationObserver(()=>{if(!check.hidden)audit()}).observe(check,{attributes:true,attributeFilter:['hidden']});
 if(!check.hidden)audit();
 const historyPanel=root.querySelector('[data-tab="history"]');
 async function showHistory(){
  if(historyPanel.hidden)return;
  historyPanel.textContent=t('Verlauf wird geladen …','Loading history …');
  try{historyPanel.innerHTML=await request(historyPanel)}
  catch{historyPanel.textContent=error}
 }
 new MutationObserver(showHistory).observe(historyPanel,{attributes:true,attributeFilter:['hidden']});
 showHistory();
 const types=root.querySelector('[data-tab="types"]');
 if(types){
  const search=types.querySelector('[data-type-search]'),results=types.querySelector('[data-type-result]');
  let serial=0;
  async function loadTypes(extra={}){
   const current=++serial;
   results.textContent=t('Wird geladen …','Loading …');
   try{
    const html=await request(types,{...Object.fromEntries(new FormData(search)),...extra});
    if(current===serial)results.innerHTML=html;
   }catch{if(current===serial)results.textContent=error}
  }
  search.onsubmit=e=>{e.preventDefault();loadTypes()};
  search.elements.kind.onchange=()=>loadTypes();
  search.elements.query.oninput=()=>{serial++;results.replaceChildren()};
  results.addEventListener('click',e=>{
   const button=e.target.closest('button');
   if(button?.dataset.typeCheck)loadTypes({id:button.dataset.typeCheck});
   if(button?.dataset.typePage)loadTypes({list_page:button.dataset.typePage});
  });
  const refresh=()=>{if(!types.hidden)loadTypes()};
  new MutationObserver(refresh).observe(types,{attributes:true,attributeFilter:['hidden']});
  refresh();
 }
 root.addEventListener('submit',event=>{
  const message=event.submitter?.dataset.confirm;
  if(message&&!confirm(message))event.preventDefault();
 });
 function focusGallery(section){
  if(!section)return;
  section.dispatchEvent(new CustomEvent('sb-open-gallery',{bubbles:true}));
  requestAnimationFrame(()=>{
   section.scrollIntoView({block:'start'});
   section.querySelector('.hs-add').focus({preventScroll:true});
  });
 }
 if(location.hash==='#photos')focusGallery(root.querySelector('[data-open-gallery]'));
 root.addEventListener('click',event=>{
  const button=event.target.closest('button');
  if(!button)return;
  if(button.dataset.photos){
   const section=Array.from(root.querySelectorAll('[data-gallery]')).find(el=>el.dataset.gallery===button.dataset.photos);
   root.querySelector('a[href="#photos"]').click();
   focusGallery(section);
  }
  if(button.dataset.previewPage){
   const select=root.querySelector('#sb-live select');
   const option=Array.from(select.options).find(o=>o.dataset.id===button.dataset.previewPage);
   if(option){select.value=option.value;root.querySelector('.sb-access button').click()}
  }
 });
 const dialog=root.querySelector('#sb-focus'),photo=dialog.querySelector('.sb-original');
 const crops=dialog.querySelector('.sb-crops'),status=dialog.querySelector('[role=status]');
 const save=dialog.querySelector('[data-save-focus]'),[x,y]=dialog.querySelectorAll('input[type=range]');
 const labelPanel=dialog.querySelector('.sb-focus-labels');
 const labelInputs=Array.from(labelPanel.querySelectorAll('[data-photo-label]'));
 let id,sequence=0,savedLabels={};
 const sharePreview=root.querySelector('#sb-share-preview');
 const original=photo.querySelector('img'),samples=dialog.querySelector('.sb-crop-samples');
 const devices=dialog.querySelector('.sb-devices'),dimensions=dialog.querySelector('.sb-dimensions');
 const rotate=dialog.querySelector('[data-rotate]');
 const screens={desktop:[1600,1000],tablet:[820,1180],smartphone:[390,844]};
 const formats=[[1,1],[4,5],[5,4],[2,3],[3,2],[9,16],[16,9]];
 let views=[],device='desktop',landscape=false;
 function renderViews(){
  const compare=device==='image-crop'||!views.length;
  const [width,height]=compare?[]:landscape?[...screens[device]].reverse():screens[device];
  for(const button of devices.querySelectorAll('button')){
   button.hidden=!views.length&&button.dataset.device!=='image-crop';
   button.setAttribute('aria-pressed',String(button.dataset.device===(compare?'image-crop':device)));
  }
  rotate.hidden=compare||device==='desktop';
  dimensions.firstElementChild.textContent=!views.length?t('Keine aktive Galerie für dieses Foto · Formatvergleich','No active gallery for this photo · Format comparison'):
   compare?t('Nur zum Vergleich · Galerieformate bleiben erhalten','Comparison only · Gallery formats stay unchanged'):width+' × '+height+' px';
  samples.replaceChildren();
  samples.scrollTop=0;
  samples.classList.toggle('sb-formats',compare);
  function preview(view,title,clean=false){
   const natural=view.thumb?.ratio||original.naturalWidth/original.naturalHeight;
   const frame=view.ratio??dialog.frameRatio(view,width,height,clean,device!=='desktop');
   const ratio=frame||natural,cropped=Math.abs(ratio/natural-1)>.001;
   const figure=document.createElement('figure'),img=document.createElement('img');
   const caption=document.createElement('figcaption'),note=document.createElement('small');
   img.alt='';img.draggable=false;img.src=view.thumb?.url||original.src;
   img.style.aspectRatio=String(ratio);
   img.style.width='min(100%, '+(ratio*(compare?124:154))+'px)';
   caption.textContent=title;
   note.textContent=cropped?t('Zuschnitt','Cropped'):view.thumb?t('Vorgeschnitten','Pre-cropped'):t('Originalformat','Original ratio');
   caption.append(note);figure.append(img,caption);samples.append(figure);
  }
  if(compare){
   for(const [w,h] of formats)preview({ratio:w/h},w+':'+h);
   return;
  }
  for(const view of views){
   if(view.title!==undefined){
    preview(view,view.title+' · '+(view.style==='grid'?t('Raster','Grid'):'Masonry'));
    continue;
   }
   const home=t('Startseite · ','Homepage · ');
   const format=view.defaultFormat;
   const [w,h]=(format||'').split(':').map(Number);
   const galleryView=format==='original'?{...view,ratio:0,thumb:undefined}:format?{...view,ratio:w/h}:view;
   const vertical=device==='smartphone'?view.phone:device==='tablet'&&!landscape?view.tablet:null;
   if(['table','offset'].includes(vertical)){
    const name=vertical==='table'?t('Leuchttisch · frei','Light table · Free'):t('Leuchttisch · versetzt','Light table · Staggered');
    const verticalView={...galleryView,style:'phone'};
    preview(verticalView,home+name);
    const cleanView=view.cleanOriginal?{...view,style:'phone',thumb:undefined}:verticalView;
    preview(cleanView,home+'Clean up · '+t('Einzelbilder','Single column'),true);
    continue;
   }
   const labels={table:t('Leuchttisch','Light table'),offset:t('Versetzt','Staggered'),line:t('Wäscheleine','Clothesline'),exhibition:'Exhibition'};
   const shuffle=width>700&&['table','offset'].includes(view.style);
   const name=width<=700&&['table','offset'].includes(view.style)?t('Einzelbilder','Single column'):labels[view.style];
   preview(galleryView,home+(shuffle?'Shuffle'+(view.style==='offset'?' · '+labels.offset:''):name));
   if(width>700){
    if(view.cleanOriginal){
     preview({...view,thumb:undefined},home+'Clean up · '+t('Originalformat','Original proportions'),true);
    }else if(view.cleanFormats?.length){
     for(const format of view.cleanFormats){
      const [w,h]=format.split(':').map(Number);
      preview({...view,ratio:w/h},home+'Clean up · '+format,true);
     }
    }else preview(view,home+'Clean up',true);
   }
  }
 }
 devices.onclick=event=>{
  const button=event.target.closest('button');
  if(!button||device===button.dataset.device)return;
  device=button.dataset.device;landscape=false;renderViews();
 };
 rotate.onclick=()=>{landscape=!landscape;renderViews()};
 function draw(){
  for(const slider of [x,y]){
   dialog.style.setProperty('--'+slider.dataset.axis,slider.value+'%');
   slider.nextElementSibling.textContent=slider.value+'%';
  }
 }
 x.oninput=y.oninput=draw;
 function locate(event){
  const box=photo.getBoundingClientRect();
  x.value=Math.round((event.clientX-box.left)*100/box.width);
  y.value=Math.round((event.clientY-box.top)*100/box.height);
  draw();
 }
 photo.onpointerdown=event=>{
  if(busy||event.button!==0||!event.isPrimary)return;
  photo.setPointerCapture(event.pointerId);locate(event);
 };
 photo.onpointermove=event=>{if(!busy&&photo.hasPointerCapture(event.pointerId))locate(event)};
 dialog.querySelector('[data-center]').onclick=()=>{x.value=y.value=50;draw()};
 dialog.querySelector('[data-close-focus]').onclick=()=>dialog.close();
 const pager=dialog.querySelector('.sb-focus-pager'),addHome=dialog.querySelector('[data-focus-home]');
 const back=pager.querySelector('[data-step="-1"]'),forward=pager.querySelector('[data-step="1"]');
 const cancel=dialog.querySelector('[data-close-focus]');
 let queue=[],position=0,busy=false,point='';
 function controls(lock){
  busy=lock;
  dialog.setAttribute('aria-busy',String(lock));
  const inactive=lock||crops.hidden;
  for(const control of [x,y,save,dialog.querySelector('[data-center]'),...labelInputs])control.disabled=inactive;
  photo.inert=inactive;
  cancel.disabled=lock&&!crops.hidden;
  pager.hidden=queue.length<2;
  pager.querySelector('span').textContent=(position+1)+' / '+queue.length;
  back.disabled=inactive||position===0;
  forward.disabled=inactive||position===queue.length-1;
  if(!addHome||!home)return;
  const selected=fields(home).some(input=>input.checked&&input.value===id);
  const added=selected&&galleryForm.elements.namedItem('photos[home]').value.split(',').includes(id);
  addHome.disabled=inactive||added||resetting(home);
  addHome.textContent=added?t('✓ Auf der Startseite','✓ On homepage'):t('Zur Startseite hinzufügen','Add to homepage');
 }
 dialog.oncancel=event=>{if(cancel.disabled)event.preventDefault()};
 function previewArgs(value){
  const args={id:value};
  if(galleryForm){
   const formData=new FormData(galleryForm);
   for(const field of galleryForm.querySelectorAll('.hs-set input[type=hidden]')){
    const key=field.closest('.hs-set').dataset.gallery,reset='reset['+key+']';
    const ids=formData.get(field.name);
    if(ids===field.value&&!formData.has(reset))continue;
    args.gallery_revision=formData.get('gallery_revision');
    args[field.name]=ids;
    if(formData.has(reset))args[reset]='1';
   }
  }
  return args;
 }
 async function loadPhoto(index){
  const token=++sequence,value=queue[index].value;
  controls(true);
  status.textContent=t('Lade Bild …','Loading image …');
  try{
   const args=previewArgs(value),data=await request(dialog,args);
   if(token!==sequence||!dialog.open)return;
   if(!data.url)throw Error();
   const image=new Image();
   image.src=data.url;
   await image.decode();
   if(token!==sequence||!dialog.open)return;
   id=value;position=index;
   original.src=image.src;
   [x.value,y.value]=data.point;
   point=x.value+','+y.value;
   savedLabels=data.labels;
   for(const input of labelInputs)input.value=savedLabels[input.dataset.photoLabel];
   labelPanel.hidden=false;
   views=data.views;
   draw();renderViews();crops.hidden=false;
   status.textContent=args.gallery_revision?t('Die Vorschau enthält ungespeicherte Galerieänderungen.','Preview includes unsaved gallery changes.'):t('Der Fokuspunkt gilt für alle Zuschnitte. Original und Vollbild bleiben unverändert.','The focal point applies to all crops. The original and full-screen view stay unchanged.');
  }catch{
   if(token===sequence)status.textContent=t('Das Foto konnte nicht geladen werden. Bitte erneut versuchen.','Could not load photo. Please try again.');
  }finally{if(token===sequence)controls(false)}
 }
 function openFocus(field){
  queue=fields(field.closest('.hs-set')).filter(item=>item===field||(item.checked&&item.closest('label').querySelector('img')));
  position=queue.indexOf(field);id=field.value;
  crops.hidden=labelPanel.hidden=true;
  controls(true);
  dialog.showModal();
  dialog.scrollTop=0;
  loadPhoto(position);
 }
 async function commit(step){
  if(busy||crops.hidden||!queue[position+step])return;
  controls(true);
  try{
   const changes={};
   const pointChanged=point!==x.value+','+y.value;
   if(pointChanged){changes.x=x.value;changes.y=y.value}
   for(const input of labelInputs){
    const field=input.dataset.photoLabel;
    if(input.value!==savedLabels[field])changes['labels['+field+']']=input.value;
   }
   if(Object.keys(changes).length){
    status.textContent=t('Speichere Änderungen …','Saving changes …');
    const data=await request(dialog,{mode:'save',id,...changes});
    savedLabels=data.labels;
    for(const input of labelInputs)input.value=savedLabels[input.dataset.photoLabel];
   }
   if(pointChanged){
    point=x.value+','+y.value;
    for(const input of root.querySelectorAll('.hs-sort label input')){
     if(input.value!==id)continue;
     input.closest('label').dataset.focused='1';
     const button=input.closest('.sb-tile')?.querySelector('.sb-focus-btn');
     if(button)button.title=t('Fokuspunkt bearbeiten','Edit focal point');
    }
   }
  }catch{
   status.textContent=t('Änderungen konnten nicht vollständig gespeichert werden. Bitte erneut versuchen.','Could not save all changes. Please try again.');
   status.scrollIntoView({block:'nearest'});
   controls(false);return;
  }
  if(!step){controls(false);dialog.close();return}
  await loadPhoto(position+step);
  const next=step>0?forward:back;
  (next.disabled?(step>0?back:forward):next).focus({preventScroll:true});
 }
 save.onclick=()=>commit(0);
 back.onclick=()=>commit(-1);
 forward.onclick=()=>commit(1);
 dialog.addEventListener('keydown',event=>{
  if(event.target.matches('input,textarea,select')||event.altKey||event.metaKey||event.ctrlKey||event.shiftKey)return;
  if(!['ArrowLeft','ArrowRight'].includes(event.key))return;
  event.preventDefault();
  if(!event.repeat)commit(event.key==='ArrowRight'?1:-1);
 });
 if(addHome)addHome.onclick=async()=>{
  if(busy||!home||addHome.disabled)return;
  controls(true);
  const revision=galleryForm.elements.gallery_revision;
  status.textContent=t('Speichere Startseite …','Saving homepage …');
  try{
   const added=await request(dialog,{mode:'add_home',id,gallery_revision:revision.value});
   setHome([queue[position]],true);
   revision.value=added.revision;
   galleryForm.elements.namedItem('photos[home]').value=added.home.join(',');
   galleryForm.dispatchEvent(new Event('sb-home-added'));
   status.textContent=t('Foto zur Startseite hinzugefügt.','Photo added to the homepage.');
   try{
    const data=await request(dialog,previewArgs(id));
    views=data.views;
    renderViews();
   }catch{status.textContent=t('Foto hinzugefügt. Vorschau konnte nicht aktualisiert werden.','Photo added. Could not refresh the preview.')}
  }catch{status.textContent=t('Startseite nicht gespeichert. Prüfe den Galeriestand und versuche es erneut.','Homepage not saved. Check the current galleries and try again.')}
  finally{controls(false)}
 };
 const home=root.querySelector('.hs-set[data-gallery="home"]');
 const galleryForm=home?.closest('form');
 const homeList=home?.querySelector('.hs-sort');
 const fields=section=>Array.from(section.querySelectorAll('.hs-sort input[type=checkbox]'));
 const resetting=section=>!!section.querySelector('input[name^="reset["]')?.checked;
 const rows=[];
 const total=document.createElement('div');
 const grid=root.querySelector('#sb-grid');
 let homeSizes=[];
 function readSizes(){
  const value=grid?.elements.grid_home_files?.value;
  homeSizes=value&&value!=='auto'?value.split(','):[];
 }
 function unavailable(input){
  const label=input.closest('label');
  if(!label.querySelector('img'))return true;
  if(!homeSizes.length||label.dataset.variants===undefined)return false;
  const variants=label.dataset.variants.split(',');
  return !homeSizes.some(key=>variants.includes(key));
 }
 function refreshHome(){
  const selected=new Set(),members=new Set(),missing=new Set();
  const homeInputs=fields(home),pending=resetting(home);
  for(const input of homeInputs){
   if(!input.checked)continue;
   selected.add(input.value);
   if(unavailable(input))missing.add(input.value);
  }
  let resetSeries=false;
  for(const {section,add,remove,status} of rows){
   const ids=new Set(),blocked=pending||resetting(section);
   resetSeries||=blocked;
   for(const input of fields(section)){
    const key=input.value;
    if(input.checked){ids.add(key);members.add(key)}
    if(section.hidden)continue;
    const button=input.closest('.sb-tile')?.querySelector('.sb-home-photo');
    if(!button)continue;
    const active=selected.has(key);
    button.disabled=blocked;
    button.setAttribute('aria-pressed',String(active));
    button.title=active?t('Von der Startseite nehmen','Remove from homepage'):t('Zur Startseite hinzufügen','Add to homepage');
    button.classList.toggle('sb-size-missing',missing.has(key));
   }
   let count=0,hidden=0;
   for(const key of ids){
    if(selected.has(key))count++;
    if(missing.has(key))hidden++;
   }
   const absent=ids.size-count;
   status.textContent=blocked?t('Zurücksetzen zuerst speichern','Save the reset first'):
    count+t(' von ',' of ')+ids.size+t(' für die Startseite ausgewählt',' selected for the homepage')+
    (hidden?' · '+hidden+t(' ohne passende Größe',' without a matching size'):'');
   add.hidden=blocked||!absent;remove.hidden=blocked||!count;
   add.textContent=t('Zur Startseite','Add to homepage')+' (+'+absent+')';
   remove.textContent=t('Von Startseite nehmen','Remove from homepage')+' ('+count+')';
  }
  const alone=new Set();
  for(const input of homeInputs){
   const tile=input.closest('.sb-tile');
   const only=input.checked&&!members.has(input.value);
   if(only)alone.add(input.value);
   const tag=tile?.querySelector('.sb-photo-tag');
   if(!tag)continue;
   const hidden=input.checked&&missing.has(input.value);
   tag.hidden=pending||(!hidden&&(!only||resetSeries));
   tag.classList.toggle('sb-size-missing',hidden);
   tag.textContent=hidden?t('Größe fehlt','Size missing'):t('Nur hier','Only here');
  }
  total.textContent=pending?t('Zurücksetzen zuerst speichern','Save the reset first'):
   selected.size+t(' ausgewählt',' selected')+
   (resetSeries?'':' · '+(selected.size-alone.size)+t(' aus Serien · ',' from series · ')+alone.size+t(' nur auf der Startseite',' only on the homepage'))+
   (missing.size?' · '+missing.size+t(' ohne passende Größe ausgeblendet',' hidden without a matching size'):'');
 }
 function setHome(inputs,on){
  home.dispatchEvent(new CustomEvent('sb-before-photos',{bubbles:true}));
  const byId=new Map(fields(home).map(input=>[input.value,input]));
  for(const source of inputs){
   let target=byId.get(source.value);
   if(!target&&on){
    const label=source.closest('label').cloneNode(true);
    target=label.querySelector('input');
    byId.set(source.value,target);homeList.append(label);
   }
   if(target)target.checked=on;
  }
  if(!home.hidden)attach(homeList);
  refreshHome();
  home.dispatchEvent(new CustomEvent('sb-gallery-updated',{bubbles:true}));
 }
 function setupSeries(section){
  const bar=document.createElement('div'),status=document.createElement('strong');
  const add=document.createElement('button'),remove=document.createElement('button');
  const heading=section.querySelector('h2');
  bar.className='sb-tools sb-home-series';status.setAttribute('aria-live','polite');
  for(const button of [add,remove]){
   button.type='button';button.className='button';
   const action=button===add?t('Fehlende zur Startseite hinzufügen','Add missing photos to homepage'):t('Ausgewählte von der Startseite nehmen','Remove selected photos from homepage');
   button.setAttribute('aria-label',action+' · '+heading.textContent);
   button.onclick=()=>setHome(fields(section).filter(input=>input.checked),button===add);
  }
  bar.append(status,add,remove);heading.after(bar);
  rows.push({section,add,remove,status});
 }
 function attach(list){
  const section=list.closest('.hs-set');
  const title=section.querySelector('h2').textContent;
  for(const label of list.querySelectorAll(':scope > label')){
   const field=label.querySelector('input');
   if(!field)continue;
   const tile=document.createElement('div'),button=document.createElement('button');
   tile.className='sb-tile';
   label.before(tile);tile.append(label);
   const img=label.querySelector('img');
   const name=img?.alt||'#'+field.value;
   label.title=(section===home?t('Auf der Startseite','On homepage'):t('In der Serie','In series')+' „'+title+'“');
   field.setAttribute('aria-label',label.title+' · '+name);
   if(section===home){
    const tag=document.createElement('span');
    tag.className='sb-photo-tag';tag.hidden=true;tile.append(tag);
   }else if(home){
    const toggle=document.createElement('button');
    toggle.type='button';toggle.className='sb-home-photo';
    toggle.textContent=t('Startseite','Homepage');
    toggle.setAttribute('aria-label',toggle.textContent+' · '+title+' · '+name);
    toggle.onclick=()=>setHome([field],toggle.getAttribute('aria-pressed')!=='true');
    tile.append(toggle);
   }
   if(!img)continue;
   img.draggable=false;
   const menu=document.createElement('details'),summary=document.createElement('summary'),actions=document.createElement('div');
   menu.className='sb-photo-actions';
   menu.name='sb-photo-actions';
   summary.textContent=t('Mehr','More');
   summary.setAttribute('aria-label',summary.textContent+' · '+name);
   actions.append(button);
   menu.append(summary,actions);
   tile.append(menu);
   button.type='button';button.className='button-link sb-focus-btn';
   const caption=t('Ausschnitt','Crop');
   const icon=document.createElement('span');
   icon.className='dashicons dashicons-image-crop';icon.setAttribute('aria-hidden','true');
   button.append(icon,caption);
   button.title=label.dataset.focused==='1'?t('Fokuspunkt bearbeiten','Edit focal point'):t('Motiv markieren und Zuschnitte prüfen','Mark the subject and preview crops');
   button.setAttribute('aria-label',caption+' · '+name);
   button.onclick=()=>{menu.open=false;summary.focus();openFocus(field)};
   if(sharePreview){
    const share=document.createElement('button');
    share.type='button';
    share.className='button-link';
    share.textContent=t('Teilen …','Share …');
    share.setAttribute('aria-haspopup','dialog');
    share.dataset.sbSharePhoto=field.value;
    actions.append(share);
   }
  }
 }
 const initial=root.querySelector('.hs-set[data-open-gallery]')||home;
 for(const list of root.querySelectorAll('.hs-sort')){
  if(window.smartbeaverGalleryBrowser&&home&&list.closest('.hs-set')!==initial){list.closest('.hs-set').hidden=true;continue}
  attach(list);
  // Bind after wrapping so jQuery UI never caches the inner label as a separate item.
  jQuery(list).sortable({items:'> .sb-tile',cancel:'input,button,button *,summary',distance:5});
  new MutationObserver(()=>{
   if(!list.querySelector(':scope > label'))return;
   attach(list);if(home)refreshHome();
  }).observe(list,{childList:true});
 }
 if(home){
  total.className='sb-home-total';total.setAttribute('aria-live','polite');
  homeList.before(total);
  for(const section of root.querySelectorAll('.hs-set[data-gallery^="series-"]'))setupSeries(section);
  if(window.smartbeaverGalleryBrowser)window.smartbeaverGalleryBrowser({root,form:galleryForm,home,fields,attach,refreshHome,t});
  galleryForm.addEventListener('change',event=>{if(event.target.closest('.hs-set'))refreshHome()});
  jQuery(root).on('sb-selection',()=>{for(const list of galleryForm.querySelectorAll('.hs-set:not([hidden]) .hs-sort'))attach(list);refreshHome()});
  grid?.addEventListener('sb-grid-saved',()=>{readSizes();refreshHome()});
  readSizes();refreshHome();
 }
 const photoLink=new URLSearchParams(location.search);
 const photoId=photoLink.get('smartbeaver_sb_photo'),photoGallery=photoLink.get('smartbeaver_sb_gallery');
 if(photoId&&photoGallery&&location.hash==='#photos'){
  const section=Array.from(root.querySelectorAll('.hs-set')).find(el=>el.dataset.gallery===photoGallery);
  const field=section&&fields(section).find(input=>input.value===photoId&&input.closest('.sb-tile')?.querySelector('img'));
  if(field)requestAnimationFrame(()=>{
   const summary=field.closest('.sb-tile').querySelector('.sb-photo-actions summary');
   summary.focus();
   openFocus(field);
  });
 }
});

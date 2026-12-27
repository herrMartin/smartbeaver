jQuery(function($){
 const grid=document.querySelector('#sb-grid');
 const sliders=[...document.querySelectorAll('.sb-slider')];
 function sync(){
  for(const box of sliders){
   const range=box.querySelector('input[type=range]'),own=box.querySelector('[data-field]');
   const base=own&&grid?grid.elements[box.dataset.key].value:box.dataset.base;
   if(own)range.value=own.value||base;
   box.querySelector('output').textContent=range.value+box.dataset.unit;
   box.querySelector('span').textContent=base+box.dataset.unit;
   box.querySelector('button').disabled=own?!own.value:range.value===base;
   range.style.accentColor=own?.value?'var(--wp-admin-theme-color)':'';
  }
 }
 for(const box of sliders){
  const range=box.querySelector('input[type=range]'),own=box.querySelector('[data-field]');
  $(range).on('input change',()=>{if(own)own.value=range.value;sync()});
  box.querySelector('button').onclick=()=>{
   (own||range).value=own?'':box.dataset.base;
   sync();if(grid)refresh();
  };
 }
 sync();
 if(!grid)return;
 const choices=[...document.querySelectorAll('.sb-layout-choice button')];
 function selectPanel(id){
  for(const btn of choices){
   const panel=document.getElementById(btn.getAttribute('aria-controls'));
   const entering=panel.hidden&&panel.id===id;
   panel.hidden=panel.id!==id;
   btn.setAttribute('aria-pressed',String(!panel.hidden));
   if(entering)panel.dispatchEvent(new Event('sb-panel-change',{bubbles:true}));
  }
 }
 for(const btn of choices)btn.onclick=()=>selectPanel(btn.getAttribute('aria-controls'));
 grid.addEventListener('invalid',e=>{
  const panel=e.target.closest('.sb-area-body');
  if(panel?.hidden)selectPanel(panel.id);
  const section=e.target.closest('details');
  if(section)section.open=true;
 },true);
 for(const box of grid.querySelectorAll('fieldset')){
  const unit=box.querySelector('select');
  const inputs=box.querySelectorAll('input[type=number]');
  const mobile=unit.name.includes('phone');
  const bounds=()=>inputs.forEach(el=>el.max=unit.value==='vw'?30:300);
  $(unit).on('change',bounds);bounds();
  box.querySelectorAll('[data-space]').forEach(button=>button.onclick=()=>{
   const reset=button.dataset.space==='reset';
   if(reset)unit.value=mobile?'px':'vw';
   bounds();
   for(const el of inputs){
    if(reset)el.value=mobile?(/_(top|bottom)$/.test(el.name)?20:0):(/_[xy]$/.test(el.name)?1.35:3);
    else if(!/_[xy]$/.test(el.name))el.value=0;
   }
   refresh();
  });
 }
 const english=grid.closest('[lang]').lang==='en';
 // Keep the native selects for form data, the compact live preview and no-script fallback.
 const diagrams=window.smartBeaverLayoutIcons;
 const phone=grid.elements.grid_home_phone,tablet=grid.elements.grid_home_tablet;
 const desktop=grid.elements.grid_home_style,start=grid.elements.grid_home_start;
 const otherStart=document.querySelector('[name="switch[start]"]');
 const pair=grid.querySelector('.sb-desktop-pair'),mode=grid.elements.grid_home_mode;
 const slots=[grid.elements.grid_home_primary,grid.elements.grid_home_secondary];
 const swap=pair.querySelector('.sb-view-swap');
 const initialAuto=phone.options[0].textContent;
 let lastViews=slots.map(field=>field.value);
 for(const link of document.querySelectorAll('[data-home-settings],.sb-active-pair a[href="#grid"]')){
  link.addEventListener('click',()=>selectPanel('sb-home-panel'));
 }
 const desktopOptions=[{value:'clean',textContent:'Clean Up'},...desktop.options];
 const jump=grid.querySelector('.sb-pairs-jump');
 function pairStatus(){
  const field=document.querySelector('#sb-pairs [name="pairs"]');
  let saved=[];
  try{saved=JSON.parse(field?.value||'[]').filter(p=>p.left&&p.right)}catch{}
  const count=saved.length,first=saved[0];
  const sample=jump.querySelector('.sb-pair-sample');
  const thumbs=JSON.parse(document.querySelector('[data-pair-editor]')?.dataset.previews||'{}');
  sample.hidden=!first||!thumbs[first.left]||!thumbs[first.right];
  if(!sample.hidden){
   for(const [i,id] of [first.left,first.right].entries())if(sample.children[i].getAttribute('src')!==thumbs[id])sample.children[i].src=thumbs[id];
   sample.style.width=(grid.elements.grid_home_pairwidth.value*1.6)+'px';
   sample.style.gap=(grid.elements.grid_home_pairgap.value*.22)+'px';
   const share=Number(grid.elements.grid_home_pairsplit.value);
   sample.style.gridTemplateColumns=share+'fr '+(100-share)+'fr';
  }
  jump.querySelector('strong').textContent=first?.title||(english?'Picture pairs':'Bilderpaare');
  jump.querySelector('[data-pair-status]').textContent=count
   ?(english?(count===1?'1 pair':count+' pairs')+' · Side by side on desktop, stacked on narrow screens.':(count===1?'1 Paar':count+' Paare')+' · Am Bildschirm nebeneinander, auf schmalen Geräten untereinander.')
   :(english?'Select two photos for your first pair. Until then, your existing gallery stays visible.':'Wähle zwei Fotos für dein erstes Paar. Bis dahin bleibt deine bisherige Galerie sichtbar.');
 }
 document.querySelector('#sb-pairs')?.addEventListener('change',pairStatus);
 document.querySelector('#smartbeaver-studio')?.addEventListener('sb-settings-saved',pairStatus);
 function pickDesktop(value,index){
  const next=slots.map(field=>field.value);
  next[index]=value;
  if(next[0]===next[1]){
   // Choosing the other slot exchanges their positions. Never put "none" first.
   next[1-index]=lastViews[index]==='none'?(value==='clean'?'table':'clean'):lastViews[index];
  }
  slots.forEach((field,i)=>field.value=next[i]);
  mode.value='custom';
  desktop.value=next[0]!=='clean'?next[0]:next[1]!=='none'?next[1]:desktop.value;
  start.value=next[0]==='clean'?'clean':'shuffle';
  if(otherStart)otherStart.value=start.value;
  desktop.dispatchEvent(new Event('change',{bubbles:true}));
 }
 slots.forEach((field,i)=>field.addEventListener('change',()=>pickDesktop(field.value,i)));
 swap.onclick=()=>pickDesktop(slots[1].value,0);
 const formatField=grid.elements.grid_home_clean_formats;
 const defaultFormat=grid.elements.grid_home_default_format;
 const formats=[...grid.querySelectorAll('[data-clean-format]')];
 for(const format of formats)$(format).on('input change',()=>{
  formatField.value=formats.filter(option=>option.checked).map(option=>option.value).join(',');
 });
 if(otherStart){
  $(otherStart).on('change',()=>{start.value=otherStart.value;refresh()});
  $(start).on('change',()=>{otherStart.value=start.value;refresh()});
 }
 start.closest('label').hidden=true;
 const phoneDiagrams={
  auto:'<path d="M37 5h22v16H37z"/><path opacity=".48" d="M37 23h22v20H37z"/>',
  table:'<path transform="rotate(-5 42 13)" d="M34 4h16v20H34z"/><path opacity=".55" transform="rotate(5 54 22)" d="M46 15h15v14H46z"/><path transform="rotate(-3 45 34)" d="M37 27h16v17H37z"/>',
  offset:'<path d="M35 4h11v15H35zM49 28h12v14H49z"/><path opacity=".5" d="M49 10h12v15H49zM35 22h11v14H35z"/>'
 };
 const layoutButtons=[];
 for(const select of [desktop,grid.elements.grid_layout,phone,tablet]){
  const group=document.createElement('div'),label=select.closest('label');
  group.className='sb-diagrams';
  group.setAttribute('role','group');group.setAttribute('aria-label',label.firstChild.textContent.trim()||label.querySelector('strong').textContent);
  const options=select===desktop?desktopOptions:select.options;
  for(const option of options){
   const button=document.createElement('button');
   button.type='button';
   if(select===phone)button.dataset.phone=option.value;
   else if(select===tablet)button.dataset.tablet=option.value;
   else button.dataset.layout=option.value;
   const icons=select===phone||select===tablet?phoneDiagrams:diagrams;
   const icon=select===tablet&&option.value==='auto'?diagrams.table:icons[option.value];
   button.innerHTML='<svg aria-hidden="true" viewBox="0 0 96 48" fill="currentColor">'+icon+'</svg>';
   button.append(document.createTextNode(option.textContent));
   button.onclick=()=>{
    if(select===desktop){pickDesktop(option.value,0);return}
    select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));
   };
   group.append(button);layoutButtons.push({select,button,option});
  }
  select.hidden=true;
  label.parentElement.after(group);

 }
 const linePanel=grid.querySelector('[data-line-settings]');
 const clip=grid.elements.grid_home_clip,cord=grid.elements.grid_home_cord;
 const samples=document.createElement('div');
 samples.className='sb-clips';
 samples.setAttribute('role','group');
 samples.setAttribute('aria-label','Clip');
 for(const option of clip.options){
  const btn=document.createElement('button');
  btn.type='button';btn.dataset.clip=option.value;
  btn.innerHTML='<i aria-hidden="true"></i>';
  btn.append(option.textContent);
  btn.onclick=()=>{clip.value=option.value;clip.dispatchEvent(new Event('change',{bubbles:true}))};
  samples.append(btn);
 }
 clip.hidden=true;clip.closest('label').after(samples);
 const swatches=linePanel.querySelectorAll('[data-cord]');
 for(const btn of swatches)btn.onclick=()=>{cord.value=btn.dataset.cord;cord.dispatchEvent(new Event('change',{bubbles:true}))};
 const unify=grid.querySelector('[data-unify]'),undo=grid.querySelector('[data-undo-unify]');
 const note=grid.querySelector('[data-unify-note]');
 let previous=[];
 function clearUndo(){
  previous=[];undo.hidden=true;note.textContent='';
 }
 unify.onclick=()=>{
  const entries=[...grid.querySelectorAll('.sb-page-grid [data-field]')].filter(el=>el.value!=='');
  if(!entries.length){
   if(!previous.length)note.textContent=english?'All series already use the defaults.':'Alle Serien verwenden bereits den Standard.';
   return;
  }
  previous=entries.map(el=>[el,el.value]);
  for(const el of entries)el.value='';
  undo.hidden=false;
  note.textContent=english?'All overrides including file sizes cleared. Save or switch tabs to apply.':'Alle Abweichungen einschließlich Bildgrößen entfernt. Speichern oder Reiter wechseln zum Übernehmen.';
  refresh();
 };
 undo.onclick=()=>{
  for(const [el,value] of previous)el.value=value;
  clearUndo();refresh();unify.focus();
 };
 grid.addEventListener('sb-grid-saved',clearUndo);
 grid.addEventListener('sb-series-edited',clearUndo);
 for(const name of ['input','change','click'])grid.addEventListener(name,e=>{
  if(e.target.closest('.sb-page-grid')&&(name!=='click'||e.target.closest('[data-standard],[data-inherit],[data-choice]')))clearUndo();
 },true);
 const sources=[...grid.querySelectorAll('.sb-sources')];
 const delivery=document.querySelector('#sb-delivery'),panes=new Map();
 function warning(){
  const details=document.createElement('details'),summary=document.createElement('summary'),list=document.createElement('div');
  details.className='sb-warning-list';details.append(summary,list);
  return {details,summary,list};
 }
 for(const box of sources){
  const field=box.querySelector('input[type=hidden]'),section=box.closest('.sb-page-grid');
  const title=section?.querySelector('summary').firstChild.textContent.trim()||
   (field.name==='grid_files'?(english?'Series defaults':'Serienstandard'):(english?'Fullscreen':'Vollbild'));
  const line=document.createElement('div'),text=document.createElement('span'),edit=document.createElement('button');
  line.className='sb-size-line';edit.type='button';edit.className='button-link';
  edit.textContent=english?'Change':'Ändern';
  edit.setAttribute('aria-label',edit.textContent+' · '+title);
  const local=warning(),remote=warning(),panel=document.createElement('details'),summary=document.createElement('summary');
  box.before(field,line);line.append(text,edit,local.details);
  panel.className='sb-delivery-section';panel.append(summary,box);
  box.append(remote.details);
  const list=delivery.querySelector('[data-delivery-list]');
  if(field.name==='grid_home_files')list.prepend(panel);else list.append(panel);
  edit.onclick=()=>grid.closest('[lang]').dispatchEvent(new CustomEvent('sb-delivery',{detail:panel,bubbles:true}));
  panes.set(box,{field,title,section,text,summary,local,remote,pictures:JSON.parse(box.dataset.pictures)});
 }
 delivery.hidden=false;
 function updateSummary(box,covered,selection){
  const {field,title,text,summary,local,remote,pictures}=panes.get(box);
  const missing=selection==='auto'?[]:pictures.filter((photo,i)=>!covered.has(String(i)));
  const label=selection==='auto'?(english?'Automatic':'Automatisch'):selection.split(',').map(key=>{
   const option=Array.from(box.querySelectorAll('[data-hits]')).find(el=>el.value===key);
   return option?.dataset.label||key;
  }).join(', ');
  const count=pictures.length?(pictures.length-missing.length)+(english?' of ':' von ')+pictures.length+(english?' photos available':' Fotos verfügbar'):
   (english?'No photos assigned':'Keine Fotos zugeordnet');
  const message=(field.value?'':(english?'Inherited · ':'Geerbt · '))+label+' · '+count;
  text.textContent=message;summary.textContent=title+' · '+message;
  summary.classList.toggle('sb-missing',!!missing.length);
  for(const entry of [local,remote]){
   entry.details.hidden=!missing.length;
   if(!missing.length){entry.details.open=false;entry.list.replaceChildren();continue}
   entry.summary.textContent=missing.length+(english?' hidden · Show photos':' ausgeblendet · Fotos anzeigen');
   const show=()=>{
    if(!entry.details.open)return;
    const items=missing.map(([id,url,name])=>{
     const item=document.createElement('span');
     if(url){
      const img=document.createElement('img');img.alt='';img.loading='lazy';img.src=url;
      item.append(img);
     }
     item.append(document.createTextNode(name||'#'+id));return item;
    });
    entry.list.replaceChildren(...items);
   };
   entry.details.ontoggle=show;show();
  }
 }
 function deviceHints(box){
  const {field,section}=panes.get(box);
  const own=key=>section?.querySelector('[data-field="'+key+'"]')?.value;
  const setting=key=>Number(own(key)||grid.elements[key].value);
  const home=field.name==='grid_home_files',style=grid.elements.grid_home_style.value;
  for(const card of box.querySelectorAll('[data-device]')){
   const device=card.dataset.device,viewport={desktop:1440,tablet:820,mobile:390}[device];
   let fraction=1/setting('grid_cols_'+device);
   if(home){
    fraction=device==='mobile'?setting('grid_home_mobile')/100:
     ({exhibition:.76,line:.62,offset:.43}[style]??(device==='tablet'?.47:.38)*setting('grid_home_scale')/100);
    const active=device==='mobile'?phone:device==='tablet'?tablet:null;
    if(active&&active.value!=='auto'){
     const columns=Math.max(1,Math.min(Number(box.dataset.total),setting(active===phone?'grid_home_density':'grid_home_tabletdensity')));
     fraction=setting(active===phone?'grid_home_mobile':'grid_home_tabletwidth')/100*Math.min(1,(active.value==='table'?1.3:1)/columns);
    }
   }
   card.querySelector('small').textContent=viewport+' px · 2×';
   card.querySelector('output').textContent='≈ '+Math.round(viewport*fraction*2)+' px';
  }
 }
 function refreshFiles(){
  for(const box of sources){
   const {field}=panes.get(box);
   const selection=field.value||grid.elements.grid_files.value;
   const keys=selection.split(','),covered=new Set();
   const total=Number(box.dataset.total);
   for(const option of box.querySelectorAll('[data-hits]')){
    option.checked=keys.includes(option.value);
    if(option.checked&&option.dataset.hits)option.dataset.hits.split(',').forEach(id=>covered.add(id));
   }
   for(const btn of box.querySelectorAll('[data-choice]'))btn.setAttribute('aria-pressed',String(field.value===btn.dataset.choice));
   box.dataset.missing=selection==='auto'?0:total-covered.size;
   deviceHints(box);
   updateSummary(box,covered,selection);
   const note=box.querySelector('[role=status]');
   const missing=selection==='auto'?0:total-covered.size;
   note.classList.toggle('sb-missing',!!missing);
   note.textContent=(field.value?'':(english?'Inherited · ':'Geerbt · '))+(selection==='auto'?(english?'Automatic':'Automatisch'):
    covered.size+' / '+total+(english?' photos available':' Fotos verfügbar')+(missing?(english?' · Hidden without matching size: ':' · Ohne passende Größe ausgeblendet: ')+missing:''));
   if(!total)note.textContent=english?'No photos assigned. Availability will appear after you add photos.':'Keine Fotos zugeordnet. Die Verfügbarkeit erscheint, sobald du Fotos hinzufügst.';
  }
 }
 for(const box of sources){
  const {field,section}=panes.get(box);
  const responsive=box.querySelector('[data-responsive]');
  const options=Array.from(box.querySelectorAll('[data-hits]')).filter(o=>o.dataset.hits&&['medium_large','large','1536x1536','2048x2048'].includes(o.value));
  const coverage=new Set(options.flatMap(o=>o.dataset.hits.split(',')));
  responsive.hidden=options.length<2||coverage.size!==Number(box.dataset.total);
  responsive.onclick=()=>{
   if(section)clearUndo();
   field.value=options.map(o=>o.value).join(',');
   refresh();
  };
  box.addEventListener('change',event=>{
   const target=event.target;
   if(!target.matches('[data-hits]'))return;
   if(section)clearUndo();
   if(target.checked)for(const option of box.querySelectorAll('[data-hits]')){
    if((option.value==='thumbnail')!==(target.value==='thumbnail'))option.checked=false;
   }
   field.value=[...box.querySelectorAll('[data-hits]:checked')].map(e=>e.value).join(',')||'auto';
   refresh();
  });
  box.querySelectorAll('[data-choice]').forEach(btn=>btn.onclick=()=>{if(section)clearUndo();field.value=btn.dataset.choice;refresh()});
 }


 function approveSizes(event){
  const messages=[];
  for(const box of sources){
   const {title,field}=panes.get(box),key=field.name;
   if(key==='grid_files'||!Number(box.dataset.missing))continue;
   messages.push(title+' · '+box.dataset.missing);
  }
  if(messages.length&&!confirm((english?'No matching file. These photos will be hidden. Save anyway?':'Für folgende Fotos fehlt eine passende Größe. Sie werden ausgeblendet. Trotzdem speichern?')+'\n\n'+messages.join('\n')))event.preventDefault();
 }
 grid.addEventListener('submit',approveSizes);
 grid.addEventListener('sb-before-save',approveSizes);
 document.querySelector('#sb-apply')?.addEventListener('submit',approveSizes);
 function refresh(){
  lastViews=slots.map(field=>field.value);
  const [first,second]=lastViews,activeViews=lastViews.filter(value=>value!=='none');
  const custom=mode.value==='custom',single=second==='none';
  const clean=activeViews.includes('clean'),hasTable=activeViews.some(name=>['table','offset'].includes(name));
  const twoTables=activeViews.includes('table')&&activeViews.includes('offset');
  const names=document.querySelector('[data-active-layouts]');
  const activeNames=slots.filter(el=>el.value!=='none').map(el=>el.selectedOptions[0]?.textContent);
  if(names)names.textContent=activeNames.join(' ⇄ ')+(single?(english?' · No switch':' · Ohne Schalter'):'');
  swap.hidden=single;
  slots[1].querySelectorAll('option').forEach(opt=>opt.disabled=single&&opt.value===first);
  pair.querySelector('p').textContent=single
   ?(english?'The homepage shows one layout without a switch.':'Die Startseite zeigt nur das erste Layout. Der Umschalter entfällt.')
   :(english?'Visitors see the primary layout first. Use the switch to change between both layouts.':'Besucher sehen zuerst das primäre Layout. Über den Schalter können sie zwischen beiden Ansichten wechseln.');
  for(const field of slots){
   const icon=field.previousElementSibling;
   if(icon.dataset.layout!==field.value){
    icon.dataset.layout=field.value;
    icon.innerHTML=diagrams[field.value]||'';
    icon.toggleAttribute('hidden',field.value==='none');
   }
  }
  for(const item of document.querySelectorAll('[data-switch-target]'))item.classList.toggle('is-current',!single&&activeViews.includes(item.dataset.switchTarget));
  phone.options[0].textContent=custom?(english?'As selected above':'Wie oben gewählt'):initialAuto;
  for(const {select,button,option} of layoutButtons){
   const active=select===desktop?first:select.value;
   button.setAttribute('aria-pressed',String(active===option.value));
   if(select===desktop)button.classList.toggle('sb-is-second',option.value===second);
   if(select===phone&&option.value==='auto'){
    button.lastChild.textContent=phone.options[0].textContent;
    const icon=custom?diagrams[first]:phoneDiagrams.auto;
    const key=custom?first:'auto';
    if(button.firstElementChild.dataset.icon!==key){
     button.firstElementChild.innerHTML=icon;
     button.firstElementChild.dataset.icon=key;
    }
   }
  }
  const enabledFormats=formatField.value.split(',').filter(Boolean);
  const defaultFormats=['original',...(enabledFormats.length?['auto',...enabledFormats]:[])];
  for(const option of formats)option.checked=enabledFormats.includes(option.value);
  for(const option of defaultFormat.options){
   option.hidden=option.disabled=!defaultFormats.includes(option.value);
  }
  if(!defaultFormats.includes(defaultFormat.value))defaultFormat.value='original';
  const art=activeViews.includes('exhibition'),pairs=activeViews.includes('pairs'),line=activeViews.includes('line');
  grid.querySelector('[data-clean-options]').hidden=!clean;
  grid.querySelector('[data-clean-settings]').hidden=pairs&&single;
  jump.hidden=!pairs;
  grid.querySelector('[data-pair-settings]').hidden=!pairs;
  if(pairs)pairStatus();
  for(const section of grid.querySelectorAll('.sb-vertical-layout')){
   section.hidden=custom?!hasTable:pairs;
   section.querySelector('.sb-diagrams').hidden=custom&&twoTables;
  }
  const axis=grid.elements.grid_home_clean_scroll.value;
  for(const field of grid.querySelectorAll('[data-clean-axis]'))field.hidden=field.dataset.cleanAxis!==axis;
  grid.querySelector('[data-key="grid_home_rows"]').hidden=!clean||axis==='right';
  grid.querySelector('[data-key="grid_home_clean_max_rows"]').hidden=!clean||axis==='down';
  for(const select of [phone,tablet]){
   const section=select.closest('section'),automatic=!custom&&select.value==='auto';
   section.querySelector('.sb-density').hidden=automatic;
   for(const slider of section.querySelectorAll('.sb-slider'))slider.hidden=automatic&&slider.dataset.key!=='grid_home_mobile';
   const note=section.querySelector('[data-layout-note]');
   const text=custom
    ?(twoTables?(english?'Both layouts use vertical columns on this device.':'Beide Ansichten laufen auf diesem Gerät von oben nach unten.')
      :(english?'Choose how the light table or staggered rows appear on this device. Other layouts keep their own style.':'Hier passt du den Leuchttisch oder die versetzten Reihen für dieses Gerät an. Andere Layouts bleiben unverändert.'))
    :automatic?(select===phone
    ?(english?'One photo per row. Clothesline and Exhibition keep their styling.':'Ein Foto pro Zeile. Wäscheleine und Exhibition behalten ihren Stil.')
    :(english?'Both orientations use the desktop layout. Choose a vertical light table for portrait only.':'Beide Ausrichtungen folgen dem Desktop. Wähle hier einen senkrechten Leuchttisch nur fürs Hochformat.'))
    :(select.value==='table'
      ?(english?'Mixed sizes, tilted and layered at the edges.':'Unterschiedlich große Fotos liegen schräg und leicht übereinander.')
      :(english?'Staggered columns keep every photo visible.':'In versetzten Spalten bleibt jedes Foto vollständig sichtbar.'))+
     (english?' Tap a photo for full screen. Use the bottom-right button to switch to a single column and back.':' Ein Tipp öffnet das Foto im Vollbild. Unten rechts wechselst du zu Einzelbildern und zurück.');
   if(note.textContent!==text)note.textContent=text;
  }
  grid.querySelector('[data-key=grid_home_mobile] strong').textContent=phone.value==='auto'?(english?'Width':'Breite'):(english?'Table width':'Leuchttischbreite');
  const panel=grid.querySelector('[data-exhibition]');
  panel.hidden=!art;
  grid.querySelector('[data-table-note]').hidden=!hasTable;
  linePanel.hidden=!line;
  samples.style.setProperty('--cord',cord.value);
  for(const btn of samples.children)btn.setAttribute('aria-pressed',String(clip.value===btn.dataset.clip));
  for(const btn of swatches)btn.setAttribute('aria-pressed',String(cord.value===btn.dataset.cord));
  const freeNames=slots.filter(el=>['table','offset','line'].includes(el.value)).map(el=>el.selectedOptions[0]?.textContent);
  grid.querySelector('[data-key="grid_home_scale"] strong').textContent=freeNames.join(' / ')+(english?' · Size':' · Bildgröße');
  for(const key of ['print','space','mat','scale','gap','tilt','sag']){
   grid.querySelector('[data-key="grid_home_'+key+'"]').hidden=key==='sag'?!line:['print','space','mat'].includes(key)?!art:!freeNames.length;
  }
  refreshFiles();
  sync();
  grid.querySelectorAll('.sb-page-grid').forEach(section=>{
   const layout=section.querySelector('[data-field=grid_layout]');
   const active=layout.value?layout:grid.elements.grid_layout;
   let count=0;
   const details=[];
   section.querySelectorAll('[data-field]').forEach(el=>{
    const ref=grid.elements[el.dataset.field];
    if(el.dataset.field==='grid_files'){
     if(el.value){count++;details.push((english?'Files · ':'Dateien · ')+el.value)}
     return;
    }
    if(el.type==='hidden'){
     if(el.value){
      count++;
      details.push(el.closest('.sb-slider').querySelector('strong').textContent+' '+el.value+(english?' columns':' Spalten'));
     }
     return;
    }
    el.classList.toggle('sb-override',!!el.value);
    if(el.value){
     count++;
     if(el!==layout)details.push((el.dataset.field.includes('_phone_')?(english?'Phone ':'Handy '):'Desktop ')+el.parentElement.firstChild.textContent.trim()+' '+el.value);
    }
    if(el.type==='number'){
     const key=el.dataset.field.replace(/_[^_]+$/,'_unit');
     const custom=section.querySelector('[data-field="'+key+'"]').value;
     el.placeholder=ref.value+' '+grid.elements[key].value;
     el.max=(custom||grid.elements[key].value)==='vw'?30:300;
    }else if(el!==layout)el.options[0].textContent=ref.value;
   });
   let note=section.querySelector('summary .sb-diff');
   if(!note){note=document.createElement('span');note.className='sb-diff';section.querySelector('summary').appendChild(note);}
   note.textContent=details.join(' · ');
   section.querySelector('summary small').textContent=active.selectedOptions[0].textContent+' · '+(count?count+(english?' overrides':' eigene Werte'):(english?'Default':'Standard'));
  });
 }
 $(grid).on('input change',event=>{if(!event.target.matches('[data-hits]')&&!pair.contains(event.target))refresh()}).on('click','[data-inherit]',function(){
  this.closest('details').querySelectorAll('[data-field]').forEach(el=>el.value='');refresh();
 });
 refresh();
});

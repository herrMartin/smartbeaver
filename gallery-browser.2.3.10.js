// The checkbox is still the authoritative membership flag used by saves, previews and crops.
// Temporary selections, filters and list position are deliberately kept out of the form data.
'use strict';
window.smartbeaverGalleryBrowser=function({root,form,home,fields,attach,refreshHome,t}){
 const sections=[...form.querySelectorAll('.hs-set')];
 const name=s=>s.querySelector('h2').textContent.trim();
 const list=s=>s.querySelector('.hs-sort');
 const included=s=>fields(s).filter(input=>input.checked);
 const byKey=new Map(sections.map(s=>[s.dataset.gallery,s]));
 const make=(tag,css,text)=>{
  const el=document.createElement(tag);
  if(css)el.className=css;
  if(text!==undefined)el.textContent=text;
  return el;
 };
 const button=(label,css='button')=>{
  const el=make('button',css,label);
  el.type='button';return el;
 };
 const search=label=>{
  const el=make('input','sb-g-search');
  el.type='search';el.placeholder=label;el.setAttribute('aria-label',label);
  el.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault()});
  return el;
 };
 const fold=value=>value.trim().toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
 const current=(s)=>s.querySelector('input[type=hidden]').value;
 let active=sections.find(s=>s.hasAttribute('data-open-gallery'))||home;
 let last=null,backup=null,shown=[],items=[],page=0;
 const perPage=48;
 const marked=new Set(),rows=new Map();
 const panel=form.closest('.hs-section');
 panel.classList.add('sb-gallery-panel');
 const heading=make('div','sb-g-heading');
 panel.querySelector('h2').before(heading);
 heading.append(panel.querySelector('h2'),panel.querySelector('.sb-gallery-links'));
 const shell=make('div','sb-g-layout'),rail=make('div','sb-g-rail');
 const work=make('div','sb-g-work'),gallerySearch=search(t('Galerie suchen','Find a gallery'));
 const galleryList=make('div','sb-g-list'),railEmpty=make('p','',t('Keine Galerie gefunden.','No galleries found.'));
 const picker=make('select','sb-g-picker');
 picker.setAttribute('aria-label',t('Galerie auswählen','Choose a gallery'));
 const railTitle=make('strong','',t('Galerien','Galleries')+' · '+sections.length);
 rail.append(railTitle,gallerySearch,galleryList,railEmpty,picker);
 const library=make('details','sb-g-library');
 const extra=form.querySelector('.sb-unassigned');
 if(extra){
  library.append(make('summary','',extra.querySelector('h2').textContent),extra);
  extra.querySelector('h2').hidden=true;
 }
 const settings=make('div','sb-g-extras');
 settings.append(form.querySelector('.sb-captions'),form.querySelector('.sb-gallery-help'));
 const save=form.querySelector('p.submit');
 form.prepend(shell);shell.append(rail,work);
 form.append(settings,save);
 const message=make('span','sb-g-status');
 message.setAttribute('aria-live','polite');
 const undo=button(t('Rückgängig','Undo'),'button-link');undo.hidden=true;
 const dirty=make('span','sb-g-dirty');
 save.classList.add('sb-g-save');save.prepend(message,undo,dirty);
 const searchBox=search(t('Foto suchen · Name oder Nummer','Find photo · name or number'));
 const toolbar=make('div','sb-g-bar'),filters=make('div','sb-g-filters');
 const all=button(t('Alle markieren','Select all'),'button-link');
 const dense=button(t('Kleine Vorschau','Small thumbnails'),'button');
 dense.setAttribute('aria-pressed','false');
 dense.onclick=()=>{
  const compact=shell.classList.toggle('is-compact');
  dense.setAttribute('aria-pressed',String(compact));
 };
 const count=make('span','sb-g-count');
 filters.append(searchBox,count,all,dense);
 const batch=make('div','sb-g-batch'),amount=make('strong');
 const cancel=button(t('Auswahl aufheben','Clear selection'),'button-link');
 const action=make('select');
 action.setAttribute('aria-label',t('Aktion für markierte Fotos','Action for selected photos'));
 const target=make('select');
 target.setAttribute('aria-label',t('Zielgalerie','Destination gallery'));
 const position=make('input');
 position.type='number';position.min=1;position.step=1;position.value=1;
 position.setAttribute('aria-label',t('Neue Position','New position'));
 const apply=button(t('Anwenden','Apply'),'button button-primary');
 const options={first:t('An den Anfang','Move to start'),last:t('Ans Ende','Move to end'),place:t('An Position …','Move to position …')};
 if(sections.length>1){
  options.copy=t('In Galerie kopieren','Copy to gallery');
  options.move=t('In Galerie verschieben','Move to gallery');
 }
 options.remove=t('Aus Galerie nehmen','Remove from gallery');
 for(const [key,label] of Object.entries(options))action.add(new Option(label,key));
 batch.append(amount,action,position,target,apply,cancel);
 const pages=make('div','sb-g-pages');
 const previous=button('←'),next=button('→'),range=make('select');
 previous.setAttribute('aria-label',t('Vorherige Fotos','Previous photos'));
 next.setAttribute('aria-label',t('Nächste Fotos','Next photos'));
 range.setAttribute('aria-label',t('Angezeigte Fotos','Visible photos'));
 pages.append(previous,range,next);
 filters.append(pages);
 toolbar.append(filters,batch);
 function goToPage(index){
  page=index;filter();
  if(active.getBoundingClientRect().top<0)active.scrollIntoView({block:'start'});
 }
 range.onchange=()=>goToPage(Number(range.value));
 previous.onclick=()=>goToPage(page-1);
 next.onclick=()=>goToPage(page+1);
 const empty=make('div','sb-g-empty'),hint=make('p','sb-g-hint');
 const emptyAdd=button(t('Fotos hinzufügen','Add photos'));
 emptyAdd.onclick=()=>active.querySelector('.hs-add').click();
 for(const s of sections){
  const key=s.dataset.gallery;
  const row=button('','sb-g-row');
  const cover=make('span','sb-g-cover'),number=make('span','sb-g-number');
  const title=name(s);
  row.append(cover,make('span','sb-g-name',title),number);
  row.onclick=()=>open(s,true);
  galleryList.append(row);
  const option=new Option(title,key);picker.add(option);
  rows.set(s,{row,number,cover,option,match:fold(title)});
  const head=make('div','sb-g-head'),add=s.querySelector('.hs-add');
  add.classList.add('button-primary');
  head.append(s.querySelector('h2'),add);s.prepend(head);
  const reset=s.querySelector('input[name^="reset["]');
  if(reset)reset.closest('label').hidden=true;
  const strip=s.querySelector('.sb-home-series');
  if(strip){
   const details=make('details','sb-g-home-tools');
   strip.before(details);
   const summary=make('summary');
   summary.append(strip.querySelector('strong'));
   details.append(summary,strip);
  }
  work.append(s);
 }
 if(extra)work.append(library);
 function filterGalleries(){
  const query=fold(gallerySearch.value);
  let num=0;
  for(const [s,r] of rows){
   r.row.hidden=!r.match.includes(query);
   r.option.hidden=r.row.hidden&&s!==active;
   if(!r.row.hidden)num++;
  }
  railEmpty.hidden=num>0;
  galleryList.classList.toggle('is-searching',!!query);
 }
 gallerySearch.oninput=filterGalleries;
 gallerySearch.onkeydown=e=>{
  if(e.key==='Enter'){
   e.preventDefault();
   const matches=[...rows].filter(([,r])=>!r.row.hidden);
   if(matches.length===1)open(matches[0][0],true);
  }
 };
 picker.onchange=()=>open(byKey.get(picker.value),true);
 function refreshCounts(){
  let changed=0;
  for(const [s,{row,cover,number,option}] of rows){
   const photos=included(s),first=photos[0]?.closest('label').querySelector('img');
   number.textContent=photos.length;
   option.textContent=name(s)+' ('+photos.length+')';
   row.setAttribute('aria-pressed',String(s===active));
   const modified=photos.map(i=>i.value).join(',')!==current(s);
   row.classList.toggle('is-edited',modified);
   if(modified)changed++;
   if(cover.dataset.id!==(photos[0]?.value||'-')){
    cover.dataset.id=photos[0]?.value||'-';
    cover.replaceChildren();
    if(first){
     const img=make('img');img.alt='';img.loading='lazy';img.src=first.src;cover.append(img);
    }else cover.append(make('span','dashicons dashicons-format-image'));
   }
  }
  dirty.textContent=changed?(changed===1?t('1 Galerie geändert','1 gallery changed'):changed+t(' Galerien geändert',' galleries changed')):'';
 }
 function renderSelection(){
  batch.hidden=!marked.size;
  amount.textContent=marked.size+t(' markiert',' selected');
  all.hidden=!shown.length;
  all.textContent=marked.size&&marked.size===shown.length?t('Markierung aufheben','Deselect all'):
   searchBox.value?t('Treffer markieren','Select results'):shown.length>perPage?t('Alle ','Select all ')+shown.length+t(' markieren',''):t('Alle markieren','Select all');
  position.max=Math.max(1,items.length-marked.size+1);
  position.hidden=action.value!=='place';
  position.disabled=position.hidden;
  target.hidden=!['copy','move'].includes(action.value);
  apply.textContent=action.value==='remove'?t('Entfernen','Remove'):t('Anwenden','Apply');
  hint.textContent=action.value==='remove'&&marked.size?t('Die Dateien bleiben in der Mediathek.','Files stay in the Media Library.'):searchBox.value?
   t('Zum Ziehen die Suche leeren.','Clear the search to drag photos.'):
   t('Zum Sortieren ziehen. Für mehrere Fotos antippen oder mit Umschalt markieren.','Drag to reorder. Tap photos or use Shift to select a range.');
 }
 function mark(input,on){
  if(on)marked.add(input);else marked.delete(input);
  const label=input.closest('label');
  label.setAttribute('aria-pressed',String(on));
 }
 function clearSelection(){
  for(const input of marked)mark(input,false);
  last=null;position.value=1;action.value='first';renderSelection();
 }
 action.onchange=renderSelection;
 cancel.onclick=clearSelection;
 all.onclick=()=>{
  const on=marked.size!==shown.length;
  for(const input of shown)mark(input,on);
  last=null;renderSelection();
 };
 function filter(){
  const query=fold(searchBox.value);
  shown=[];
  for(const i of items){
   const label=i.closest('label');
   if(!query||label.dataset.search.includes(query)||query===label.dataset.position)shown.push(i);
  }
  const total=Math.ceil(shown.length/perPage);
  if(total<2)page=0;
  else if(page>=total)page=total-1;
  pages.hidden=total<2;
  range.replaceChildren();
  if(total>1){
   for(let p=0;p<total;p++){
    range.add(new Option((p*perPage+1)+' – '+Math.min(shown.length,(p+1)*perPage),String(p)));
   }
   range.add(new Option(t('Alle','All'),'-1'));
   range.value=String(page);
   previous.disabled=page<=0;next.disabled=page<0||page>=total-1;
  }
  const visible=new Set(page<0?shown:shown.slice(page*perPage,(page+1)*perPage));
  for(const i of items)i.closest('.sb-tile').hidden=!visible.has(i);
  const $list=jQuery(list(active));
  $list.sortable('option','disabled',!!query);
  count.textContent=(query?shown.length+' / ':'')+items.length+(items.length===1?t(' Foto',' photo'):t(' Fotos',' photos'));
  empty.hidden=shown.length>0;
  if(!shown.length){
   empty.replaceChildren(make('p','',items.length?t('Keine passenden Fotos.','No matching photos.'):t('Diese Galerie ist noch leer.','This gallery is empty.')));
   if(!items.length)empty.append(emptyAdd);
  }
  renderSelection();
 }
 searchBox.oninput=()=>{clearSelection();page=0;filter()};
 function select(input,range){
  if(range&&last&&shown.includes(last)){
   const a=shown.indexOf(last),b=shown.indexOf(input);
   for(const i of shown.slice(Math.min(a,b),Math.max(a,b)+1))mark(i,true);
  }else mark(input,!marked.has(input));
  last=input;renderSelection();
 }
 function render(){
  const grid=list(active);
  attach(grid);
  const $grid=jQuery(grid);
  if(!$grid.hasClass('ui-sortable'))$grid.sortable({items:'> .sb-tile',cancel:'input,button,button *,summary',distance:5});
  if(!grid.dataset.galleryReady){
   grid.dataset.galleryReady='1';
   $grid.sortable('option','items','> .sb-tile:not([hidden])');
   $grid.on('sortstart',(_,ui)=>{
    remember([active]);grid.classList.add('is-sorting');
    ui.item[0].classList.add('sb-dragging');
   }).on('sortstop',(_,ui)=>{
    grid.classList.remove('is-sorting');ui.item[0].classList.remove('sb-dragging');
    message.textContent=t('Reihenfolge geändert.','Order changed.');
    render();
   });
  }
  items=[];
  for(const input of fields(active)){
   const label=input.closest('label'),tile=input.closest('.sb-tile');
   tile.hidden=!input.checked;
   if(!input.checked)continue;
   items.push(input);
   if(!label.dataset.search){
    const alt=label.querySelector('img')?.alt||'';
    label.dataset.search=fold([label.dataset.photoName,alt,'#'+input.value].join(' '));
   }
   label.dataset.position=items.length;
   const photo=label.querySelector('img')?.alt||label.dataset.photoName||'#'+input.value;
   label.title=photo;
   label.setAttribute('aria-label',items.length+' · '+photo);
   label.setAttribute('role','button');label.tabIndex=0;
   input.hidden=true;
   label.setAttribute('aria-pressed',String(marked.has(input)));
   label.onclick=e=>{
    e.preventDefault();
    if(!grid.classList.contains('is-sorting'))select(input,e.shiftKey);
   };
   label.onkeydown=e=>{
    if(e.key==='Enter'||e.key===' '){e.preventDefault();select(input,e.shiftKey)}
   };
  }
  filter();refreshCounts();
 }
 function open(section,scroll=false){
  if(!section)return;
  clearSelection();searchBox.value='';page=0;
  if(!scroll||!fold(name(section)).includes(fold(gallerySearch.value)))gallerySearch.value='';
  active=section;
  if(!scroll&&active.hasAttribute('data-open-gallery')){
   const photo=new URLSearchParams(location.search).get('smartbeaver_sb_photo');
   const index=photo?included(active).findIndex(i=>i.value===photo):-1;
   if(index>0)page=Math.floor(index/perPage);
  }picker.value=section.dataset.gallery;
  target.replaceChildren();
  for(const s of sections){
   s.hidden=s!==active;
   if(s!==active)target.add(new Option(name(s),s.dataset.gallery));
  }
  if(extra){
   const dest=extra.querySelector('[data-unassigned-target]');
   if(dest&&[...dest.options].some(o=>o.value===active.dataset.gallery))dest.value=active.dataset.gallery;
  }
  list(active).before(toolbar,hint);
  list(active).after(empty);
  render();refreshHome();filterGalleries();
  const selectedRow=rows.get(active).row;
  const outer=galleryList.getBoundingClientRect(),inner=selectedRow.getBoundingClientRect();
  if(inner.bottom>outer.bottom||inner.top<outer.top)galleryList.scrollTop+=inner.top-outer.top-8;
  if(scroll){
   const top=shell.getBoundingClientRect().top;
   if(top<0||top>innerHeight*.6)shell.scrollIntoView({block:'start'});
  }
 }
 function remember(touched){
  message.textContent='';
  backup=touched.map(s=>[s,fields(s).map(i=>[i,i.checked])]);
  undo.hidden=false;
 }
 undo.onclick=()=>{
  if(!backup)return;
  clearSelection();
  for(const [s,state] of backup){
   const kept=new Set(state.map(([i])=>i));
   for(const i of fields(s))if(!kept.has(i))i.closest('.sb-tile, .hs-sort > label')?.remove();
   for(const [i,on] of state){
    i.checked=on;
    list(s).append(i.closest('.sb-tile')||i.closest('label'));
   }
  }
  backup=null;undo.hidden=true;
  message.textContent=t('Letzte Änderung zurückgenommen.','Last change undone.');
  render();refreshHome();form.dispatchEvent(new Event('change',{bubbles:true}));
 };
 apply.onclick=()=>{
  if(!marked.size)return;
  const key=action.value,selected=items.filter(i=>marked.has(i));
  const other=['copy','move'].includes(key)?byKey.get(target.value):null;
  if(key==='place'&&(!position.value||!position.reportValidity())){position.focus();return}
  if((key==='move'||key==='copy')&&(!other||other===active))return;
  remember(other?[active,other]:[active]);
  if(other){
   const known=new Map(fields(other).map(i=>[i.value,i]));
   for(const i of selected){
    const dst=known.get(i.value);
    if(dst)dst.checked=true;
    else{
     const copy=i.closest('label').cloneNode(true);
     copy.querySelector('input').checked=true;
     list(other).append(copy);
    }
    if(key==='move')i.checked=false;
   }
   message.textContent=(key==='copy'?t('Kopiert nach ','Copied to '):t('Verschoben nach ','Moved to '))+name(other);
  }else if(key==='remove'){
   for(const i of selected)i.checked=false;
   message.textContent=t('Aus der Galerie genommen.','Removed from gallery.');
  }else{
   const rest=items.filter(i=>!marked.has(i));
   const at=key==='first'?0:key==='last'?rest.length:Number(position.value)-1;
   const anchor=rest[at]?.closest('.sb-tile')||null;
   for(const i of selected)list(active).insertBefore(i.closest('.sb-tile'),anchor);
   if(page!==-1)page=Math.floor(at/perPage);
   message.textContent=t('Reihenfolge geändert.','Order changed.');
  }
  clearSelection();searchBox.value='';render();refreshHome();
  if(['first','last','place'].includes(key)){
   const tile=selected[0]?.closest('.sb-tile');
   if(tile&&!tile.hidden){
    tile.scrollIntoView({block:'center',behavior:'instant'});
    tile.querySelector('label').focus({preventScroll:true});
   }
  }
  form.dispatchEvent(new Event('change',{bubbles:true}));
 };
 form.addEventListener('sb-open-gallery',e=>open(e.target));
 form.addEventListener('sb-before-photos',e=>remember([e.target]));
 form.addEventListener('sb-gallery-updated',()=>{
  message.textContent=t('Startauswahl geändert.','Homepage selection changed.');
  clearSelection();render();refreshHome();
 });
 form.addEventListener('sb-photos-added',e=>{open(e.target,true);message.textContent=t('Auswahl übernommen.','Selection added.')});
 form.addEventListener('sb-home-added',()=>{backup=null;undo.hidden=true;message.textContent=t('Startseite gespeichert.','Homepage saved.');refreshCounts()});
 form.addEventListener('keydown',e=>{if(e.key==='Escape'&&marked.size){clearSelection();all.focus()}});
 form.addEventListener('submit',()=>{
  let el=form.querySelector('[name=active_gallery]');
  if(!el){el=make('input');el.type='hidden';el.name='active_gallery';form.append(el)}
  el.value=active.dataset.gallery;
 });
 open(active);
 form.dispatchEvent(new Event('sb-gallery-ready'));
};

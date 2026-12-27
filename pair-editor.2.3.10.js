(function(window){
 'use strict';
 const paths={
  add:'M12 5v14M5 12h14', image:'M3 4h18v16H3zM3 16l5-5 4 4 3-3 6 6M16 8h.1',
  photos:'M7 3h14v14H7zM3 7v14h14M7 14l5-5 4 4 2-2 3 3',
  home:'M2 11l10-8 10 8M5 9v12h14V9M10 21v-7h4v7',
  examples:'M12 3l2.4 6.6L21 12l-6.6 2.4L12 21l-2.4-6.6L3 12l6.6-2.4z',
  up:'M5 11l7-7 7 7M12 4v16',down:'M5 13l7 7 7-7M12 20V4',
  swap:'M3 8h17l-4-4M21 16H4l4 4',remove:'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7M14 10v7',
  undo:'M9 4L3 10l6 6M4 10h10a7 7 0 0 1 7 7v2',
  grip:'M8 5h.2M8 12h.2M8 19h.2M16 5h.2M16 12h.2M16 19h.2'
 };
 const id=value=>Number.isSafeInteger(Number(value))&&Number(value)>0?Number(value):0;
 const copy=pairs=>Array.isArray(pairs)?pairs.map(pair=>({
  left:id(pair?.left),right:id(pair?.right),title:typeof pair?.title==='string'?pair.title:''
 })):[];
 const blank=()=>({left:0,right:0,title:''});
 const equal=(a,b)=>a.left===b.left&&a.right===b.right&&a.title===b.title;
 const thumb=photo=>photo?.sizes?.medium?.url||photo?.sizes?.thumbnail?.url||photo?.url;

 function mount(element,options={}){
  const doc=element.ownerDocument,view=doc.defaultView;
  const media=view.wp?.media||window.wp?.media;
  const t=(de,en)=>options.language==='en'?en:de;
  let pairs=copy(options.pairs),destroyed=false,frame,drag;
  const undo=[],previews=new Map(),examples=copy(options.examples);
  const home=(options.home||[]).map(id).filter(Boolean);
  for(const [key,url] of Object.entries(options.previews||{}))previews.set(id(key),url);

  function node(tag,cls='',text=''){
   const el=doc.createElement(tag);
   if(cls)el.className='sbpe-'+cls;
   if(text)el.textContent=text;
   return el;
  }
  function icon(name){
   const ns='http://www.w3.org/2000/svg',svg=doc.createElementNS(ns,'svg'),path=doc.createElementNS(ns,'path');
   svg.setAttribute('viewBox','0 0 24 24');
   svg.setAttribute('aria-hidden','true');
   path.setAttribute('d',paths[name]);
   if(name==='grip')path.setAttribute('stroke-width','4');
   svg.append(path);
   return svg;
  }
  function button(action,symbol,label,show=true){
   const el=node('button',action);
   el.type='button';
   el.dataset.sbp=action;
   if(symbol)el.append(icon(symbol));
   if(show)el.append(label);
   else{el.title=label;el.setAttribute('aria-label',label)}
   return el;
  }

  const root=node('div','editor'),bar=node('div','bar'),list=node('div','list'),status=node('div','status');
  root.setAttribute('contenteditable','false');
  root.lang=options.language==='en'?'en':'de';
  status.setAttribute('role','status');
  status.setAttribute('aria-atomic','true');
  const add=button('add','add',t('Paar hinzufügen','Add pair'));
  const bulk=button('bulk','photos',t('Mehrere Fotos wählen','Choose multiple photos'));
  const fromHome=button('home','home',t('Startseitenfotos übernehmen','Use homepage photos'));
  const demo=button('examples','examples',t('3 Beispielpaare übernehmen','Use 3 sample pairs'));
  const restore=button('undo','undo',t('Rückgängig','Undo'));
  const count=node('span','count');
  bar.append(add,bulk,fromHome,demo,restore,count);
  root.append(bar,status,list);
  element.replaceChildren(root);

  // The Studio provides thumbnail URLs. Blocks fetch only visible, uncached attachments.
  async function loadPreview(box){
   const photoId=Number(box.dataset.photo);
   let url=previews.get(photoId);
   if(!url&&media?.attachment){
    const attachment=media.attachment(photoId);
    url=thumb(attachment.toJSON());
    if(!url){
     url=Promise.resolve(attachment.fetch()).then(()=>thumb(attachment.toJSON())).catch(()=>null);
     previews.set(photoId,url);
    }
   }
   url=await url;
   if(destroyed||!root.contains(box))return;
   const missing=()=>box.replaceChildren(t('Foto fehlt','Missing photo')+' #'+photoId);
   if(!url){previews.delete(photoId);missing();return}
   const img=node('img');
   img.loading='lazy';
   img.alt='';
   img.draggable=false;
   img.onerror=missing;
   img.src=url;
   box.replaceChildren(img);
  }
  const observer=view.IntersectionObserver?new view.IntersectionObserver(entries=>{
   for(const entry of entries)if(entry.isIntersecting){
    observer.unobserve(entry.target);
    loadPreview(entry.target);
   }
  },{rootMargin:'320px'}):null;

  function photo(side,photoId){
   const position=side==='left'?t('Links','Left'):t('Rechts','Right');
   const label=position+' · '+(photoId?t('Ersetzen','Replace'):t('Wählen','Choose'));
   const el=button(side,null,label+(photoId?' (#'+photoId+')':''),false);
   const preview=node('span','preview');
   if(photoId){
    preview.dataset.photo=photoId;
    preview.textContent=t('Lädt …','Loading…');
    if(observer)observer.observe(preview);
    else loadPreview(preview);
   }else{
    el.classList.add('sbpe-empty');
    preview.append(icon('image'),icon('add'));
   }
   el.append(preview,node('span','label',label));
   return el;
  }

  function card(pair,index){
   const row=node('div','card'),name=t('Paar ','Pair ')+(index+1);
   row.dataset.index=index;
   row.setAttribute('role','group');
   row.setAttribute('aria-label',name);
   const pictures=node('div','photos');
   pictures.append(photo('left',pair.left),photo('right',pair.right));
   if(!pairs.length){
    row.classList.add('sbpe-first');
    row.append(node('strong','intro',t('Dein erstes Bilderpaar','Your first photo pair')),pictures);
    return row;
   }
   const head=node('div','head'),title=node('input','title');
   title.type='text';
   title.dataset.sbp='title';
   title.placeholder=t('Titel (optional)','Title (optional)');
   title.setAttribute('aria-label',name+' · '+title.placeholder);
   title.value=pair.title;
   head.append(node('span','number',String(index+1).padStart(2,'0')),title);
   const controls=node('div','controls');
   if(pairs.length>1){
    const handle=node('span','handle');
    handle.draggable=true;
    handle.title=t('Paar zum Sortieren ziehen','Drag to reorder');
    handle.append(icon('grip'));
    const up=button('up','up',t('Nach oben','Move up'),false);
    const down=button('down','down',t('Nach unten','Move down'),false);
    up.disabled=!index;
    down.disabled=index===pairs.length-1;
    controls.append(handle,up,down);
   }
   const swap=button('swap','swap',t('Tauschen','Swap'));
   swap.disabled=pair.left===pair.right;
   controls.append(swap,button('remove','remove',t('Paar entfernen','Remove pair'),false));
   row.append(head,pictures,controls);
   return row;
  }

  function render(){
   observer?.disconnect();
   list.replaceChildren(...(pairs.length?pairs:[blank()]).map(card));
   add.hidden=!pairs.length;
   demo.hidden=!!pairs.length||!examples.length;
   restore.hidden=!undo.length;
   const taken=new Set(pairs.flatMap(pair=>[pair.left,pair.right]));
   fromHome.hidden=!home.some(n=>!taken.has(n));
   const open=pairs.filter(pair=>!pair.left||!pair.right).length;
   count.textContent=!pairs.length?'':pairs.length+(pairs.length===1?t(' Paar',' pair'):t(' Paare',' pairs'))+
    (open?' · '+open+t(' offen',' incomplete'):'');
  }

  function focus(index,action,selection){
   let target=list.children[index]?.querySelector('[data-sbp="'+action+'"]');
   if(!target||target.disabled)target=list.children[index]?.querySelector('.sbpe-title')||bulk;
   target.focus();
   if(selection&&target.setSelectionRange)target.setSelectionRange(...selection);
  }
  function emit(){
   options.onChange?.(copy(pairs),previews);
  }
  function commit(message,index,action){
   render();
   status.textContent=message;
   if(action==='undo')restore.focus();
   else focus(index,action);
   emit();
  }
  function addPhotos(ids){
   if(!ids.length)return;
   const start=pairs.length;
   for(let i=0;i<ids.length;i+=2)pairs.push({left:ids[i],right:ids[i+1]||0,title:''});
   if(ids.length%2)commit(t('Im letzten Paar fehlt noch das rechte Foto.','Choose a right photo for the last pair.'),pairs.length-1,'right');
   else commit(t('Fotos in Auswahlreihenfolge hinzugefügt.','Photos added in selection order.'),start,'title');
  }

  function choose(action,index){
   if(!media){status.textContent=t('Die Mediathek ist nicht verfügbar.','The media library is unavailable.');return}
   const multiple=action==='bulk';
   const title=multiple?t('Erst links, dann rechts auswählen – für jedes Paar','Select left, then right for each pair'):
    action==='left'?t('Linkes Foto wählen','Choose left photo'):t('Rechtes Foto wählen','Choose right photo');
   // Plain clicks toggle images without requiring a modifier key.
   const picker=media({title,button:{text:t('Auswahl übernehmen','Use selection')},library:{type:'image'},multiple:multiple?'toggle':false});
   frame=picker;
   picker.on('select',()=>{
    if(destroyed||picker!==frame)return;
    const photos=picker.state().get('selection').toJSON().filter(p=>id(p.id)&&(!p.type||p.type==='image'));
    if(!photos.length)return;
    for(const p of photos)if(thumb(p))previews.set(id(p.id),thumb(p));
    if(multiple){addPhotos(photos.map(p=>id(p.id)));return}
    if(!pairs.length)pairs.push(blank());
    if(!pairs[index])return;
    pairs[index][action]=id(photos[0].id);
    const other=action==='left'?'right':'left';
    commit(t('Foto übernommen.','Photo selected.'),index,pairs[index][other]?action:other);
   });
   // The WP media frame emits close before select.
   picker.on('close',()=>view.setTimeout(()=>{
    picker.remove();
    if(frame===picker)frame=null;
   },0));
   picker.open();
  }
  function move(from,to,action){
   if(from===to||!pairs[from]||!pairs[to])return;
   pairs.splice(to,0,pairs.splice(from,1)[0]);
   commit(t('Neue Position ','New position ')+(to+1)+'.',to,action);
  }
  root.addEventListener('input',event=>{
   if(event.target.dataset.sbp!=='title')return;
   const index=Number(event.target.closest('[data-index]').dataset.index);
   pairs[index].title=event.target.value;
   emit();
  });
  root.addEventListener('keydown',event=>{
   if(event.target.dataset.sbp==='title'&&event.key==='Enter'&&!event.isComposing){
    event.preventDefault();
    event.stopPropagation();
    focus(Number(event.target.closest('[data-index]').dataset.index),'left');
   }
  });
  root.addEventListener('click',event=>{
   const target=event.target.closest('button[data-sbp]');
   if(!target||target.disabled)return;
   const index=Number(target.closest('[data-index]')?.dataset.index),action=target.dataset.sbp;
   const pair=pairs[index];
   switch(action){
    case 'bulk':case 'left':case 'right':choose(action,index);break;
    case 'home':{
     const taken=new Set(pairs.flatMap(p=>[p.left,p.right]));
     addPhotos(home.filter(n=>!taken.has(n)));
     break;
    }
    case 'examples':
     if(!pairs.length&&examples.length){
      pairs=copy(examples);
      commit(t('Beispielpaare hinzugefügt.','Sample pairs added.'),0,'left');
     }
     break;
    case 'add':
     pairs.push(blank());
     commit(t('Paar hinzugefügt.','Pair added.'),pairs.length-1,'left');
     break;
    case 'swap':
     [pair.left,pair.right]=[pair.right,pair.left];
     commit(t('Fotos getauscht.','Photos swapped.'),index,action);
     break;
    case 'up':case 'down':move(index,index+(action==='up'?-1:1),action);break;
    case 'remove':
     undo.push({index,pair:pairs.splice(index,1)[0]});
     commit(t('Paar entfernt. Die Dateien bleiben erhalten.','Pair removed. The files are unchanged.'),0,'undo');
     break;
    case 'undo':{
     if(!undo.length)return;
     const last=undo.pop(),at=Math.min(pairs.length,last.index);
     pairs.splice(at,0,last.pair);
     commit(t('Paar wiederhergestellt.','Pair restored.'),at,'title');
     break;
    }
   }
  });
  function dropTarget(row){
   list.querySelector('.sbpe-target')?.classList.remove('sbpe-target');
   if(row&&row!==drag)row.classList.add('sbpe-target');
  }
  function stopDrag(){
   dropTarget();
   drag?.classList.remove('sbpe-dragging');
   drag=null;
  }
  list.addEventListener('dragstart',event=>{
   const handle=event.target.closest('.sbpe-handle');
   if(!handle)return;
   event.stopPropagation();
   drag=handle.closest('[data-index]');
   event.dataTransfer.effectAllowed='move';
   event.dataTransfer.setData('text/plain',drag.dataset.index);
   event.dataTransfer.setDragImage?.(drag,20,20);
   drag.classList.add('sbpe-dragging');
  });
  list.addEventListener('dragover',event=>{
   if(!drag)return;
   event.preventDefault();
   event.stopPropagation();
   event.dataTransfer.dropEffect='move';
   dropTarget(event.target.closest('[data-index]'));
  });
  list.addEventListener('drop',event=>{
   if(!drag)return;
   event.preventDefault();
   event.stopPropagation();
   const from=Number(drag.dataset.index),to=Number(event.target.closest('[data-index]')?.dataset.index);
   stopDrag();
   move(from,to,'title');
  });
  list.addEventListener('dragend',stopDrag);
  render();
  return {
   setPairs(value){
    if(destroyed)return;
    const next=copy(value);
    // WordPress echoes block attributes after each keypress. Keep the actual input and caret.
    if(next.length===pairs.length&&next.every((p,i)=>equal(p,pairs[i])))return;
    const active=doc.activeElement,hasFocus=list.contains(active);
    const selection=hasFocus&&active.setSelectionRange?[active.selectionStart,active.selectionEnd]:null;
    const index=hasFocus?Number(active.closest('[data-index]')?.dataset.index):0;
    const removed=undo[undo.length-1];
    if(removed&&next.length===pairs.length+1&&next[removed.index]&&equal(next[removed.index],removed.pair))undo.pop();
    pairs=next;
    render();
    if(hasFocus)focus(Math.max(0,Math.min(index,pairs.length-1)),active.dataset.sbp,selection);
   },
   destroy(){
    destroyed=true;
    observer?.disconnect();
    frame?.remove();
    frame=null;
    root.remove();
   }
  };
 }
 window.SmartBeaverPairEditor={mount};

 const form=window.document.querySelector('#smartbeaver-studio form#sb-pairs');
 if(form){
  const host=form.querySelector('[data-pair-editor]'),field=form.elements.namedItem('pairs');
  mount(host,{
   pairs:JSON.parse(field.value),language:form.closest('#smartbeaver-studio').lang,
   previews:JSON.parse(host.dataset.previews),home:JSON.parse(host.dataset.home),examples:JSON.parse(host.dataset.examples),
   onChange(pairs,previews){
    host.dataset.previews=JSON.stringify(Object.fromEntries(previews));
    field.value=JSON.stringify(pairs);
    form.querySelector('[data-pairs-saved]')?.remove();
    field.dispatchEvent(new window.Event('change',{bubbles:true}));
   }
  });
 }
})(window);

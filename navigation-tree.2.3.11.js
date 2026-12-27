/* global ajaxurl, wp */
(()=>{
 'use strict';
 const root=document.getElementById('sb-tree');
 if(!root)return;
 const panel=root.parentElement,section=panel.closest('[data-tab]');
 const t=(de,en)=>root.closest('#smartbeaver-studio').lang==='en'?en:de;
 const menuIcons=window.smartBeaverMenuIcons||{};
 const q=selector=>root.querySelector(selector);
 const choose=q('[data-choose]'),save=q('[data-save]'),grid=q('.sbt-grid'),list=q('.sbt-list'),side=q('.sbt-side');
 const historyBox=q('.sbt-history'),notice=q('.sbt-notice'),intro=q('[data-intro]'),native=q('[data-native]');
 const small=()=>grid.clientWidth<760;
 const labels={
  add:t('Eintrag hinzufügen','Add item'),child:t('Unterpunkt hinzufügen','Add child'),
  group:t('Gruppe','Group'),page:t('Seite oder Beitrag','Page or post'),custom:t('Eigener Link','Custom link'),
  save:t('Menü speichern','Save menu'),name:t('Menüname','Menu name'),root:t('Oberste Ebene','Top level'),
  untitled:t('Ohne Titel','Untitled'),edit:t('Eintrag bearbeiten','Edit item'),
  up:t('Nach oben','Move up'), down:t('Nach unten','Move down'),out:t('Ausrücken','Outdent'),in:t('Einrücken','Indent'),
  preview:t('Vorschau','Preview'),reload:t('Neu laden','Reload'),cancel:t('Abbrechen','Cancel'),
  classic:t('WordPress-Menü','WordPress menu'),block:t('Blocknavigation','Block navigation'),
  main:t('Hauptmenü','Main menu'),extra:t('Zusatzmenü','Additional menu'),
  loading:t('Wird geladen …','Loading…'),blank:t('In neuem Tab öffnen','Open in a new tab'),
  failed:t('Die Antwort fehlt. Prüfe die Verbindung und lade den Stand neu.','No response. Check your connection and reload the current version.'),
  discard:t('Ungespeicherte Menüänderungen verwerfen?','Discard unsaved menu changes?')
 };
 const el=(tag,cls='',text='')=>{
  const node=document.createElement(tag);
  if(cls)node.className=cls;
  if(text!=='')node.textContent=text;
  return node;
 };
 const icon=name=>{
  const span=el('span','dashicons dashicons-'+name);
  span.setAttribute('aria-hidden','true');
  return span;
 };
 function visualParts(row){
  const [type='',key='',...options]=(row.visual||'').split(':');
  const only=options[0]==='only';
  return {type,key,only,size:Number(options[only?1:0])||0};
 }
 function visualValue({type,key,only,size}){
  return type?type+':'+key+(only?':only':'')+(size?':'+size:''):'';
 }
 const visualMode=({type,only})=>type?(type+(only?'-only':'')):'text';
 async function icoToPng(file){
  if(file.size<22||file.size>16*1024*1024)throw new Error('ICO size');
  const data=new DataView(await file.arrayBuffer());
  const count=data.getUint16(4,true),directoryEnd=6+count*16;
  if(data.getUint16(0,true)!==0||data.getUint16(2,true)!==1||!count||count>256||directoryEnd>file.size)throw new Error('ICO header');
  const entries=[];
  for(let entry=6;entry<directoryEnd;entry+=16){
   const width=data.getUint8(entry)||256,height=data.getUint8(entry+1)||256;
   const length=data.getUint32(entry+8,true),offset=data.getUint32(entry+12,true);
   if(length&&offset>=directoryEnd&&offset+length<=file.size){
    entries.push({entry,width,height,length,offset,depth:data.getUint16(entry+6,true)});
   }
  }
  entries.sort((a,b)=>b.width*b.height-a.width*a.height||b.depth-a.depth);
  // Give the browser a single ICO entry so it decodes the chosen resolution.
  for(const {entry,width,height,length,offset} of entries){
   const header=new Uint8Array(22);
   header.set([0,0,1,0,1,0]);
   header.set(new Uint8Array(data.buffer,entry,16),6);
   new DataView(header.buffer).setUint32(18,22,true);
   const iconFile=new Blob([header,file.slice(offset,offset+length)],{type:'image/x-icon'});
   const url=URL.createObjectURL(iconFile);
   try{
    const image=new Image();
    image.src=url;
    await image.decode();
    const canvas=el('canvas');
    canvas.width=Math.min(width,image.naturalWidth);
    canvas.height=Math.min(height,image.naturalHeight);
    canvas.getContext('2d').drawImage(image,0,0,canvas.width,canvas.height);
    const png=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
    if(png)return png;
   }catch{
    // Try the next entry if the browser cannot decode this one.
   }finally{
    URL.revokeObjectURL(url);
   }
  }
  throw new Error('ICO decode');
 }
 function appendVisual(node,row,scale=false){
  const {type,key,size}=visualParts(row);
  let mark;
  if(type==='icon'&&menuIcons[key]){
   const ns='http://www.w3.org/2000/svg';
   mark=document.createElementNS(ns,'svg');
   const path=document.createElementNS(ns,'path');
   path.setAttribute('d',menuIcons[key][2]);
   mark.append(path);
   for(const [name,value] of Object.entries({
    viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':'1.75',
    'stroke-linecap':'round','stroke-linejoin':'round',focusable:'false'
   }))mark.setAttribute(name,value);
  }else if(type==='image'&&row.visualSrc){
   mark=el('img');mark.alt='';mark.src=row.visualSrc;
  }
  if(!mark)return;
  mark.setAttribute('aria-hidden','true');
  mark.classList.add('sbt-visual');
  if(scale&&size)mark.style.setProperty('--sbt-visual-size',size+'px');
  node.prepend(mark);
  return mark;
 }
 function appendVisualLabel(node,row,label){
  const text=el('span','',label);
  node.append(text);
  const mark=appendVisual(node,row,true);
  if(!mark)return;
  if(visualParts(row).only){
   text.classList.add('sbt-visually-hidden');
   node.title=label;
   mark.classList.add('sbt-visual--only');
  }
  if(mark.tagName==='IMG')mark.onerror=()=>{
   mark.remove();
   text.classList.remove('sbt-visually-hidden');
   node.removeAttribute('title');
  };
 }
 function button(text,run,glyph='',compact=false){
  const b=el('button',compact?'sbt-icon':'sbt-action');
  b.type='button';
  if(glyph)b.append(icon(glyph));
  if(!compact)b.append(document.createTextNode(text));
  else{b.title=text;b.setAttribute('aria-label',text)}
  b.onclick=run;
  return b;
 }
 function input(text,value,change,type='text'){
  const wrap=el('label','sbt-field',text);
  const control=el('input');control.type=type;control.value=value;control.autocomplete='off';
  control.oninput=()=>change(control.value);
  wrap.append(control);return wrap;
 }
 function check(text,on,change){
  const wrap=el('label','sbt-check');
  const box=el('input');box.type='checkbox';box.checked=on;box.onchange=()=>change(box.checked);
  wrap.append(box,document.createTextNode(text));return wrap;
 }
 function say(text='',error=false){
  notice.classList.toggle('is-error',error);
  notice.textContent=text;
  if(error)notice.scrollIntoView({block:'nearest'});
 }
 async function request(op,fields={},signal){
  const body=new URLSearchParams({action:'smartbeaver_sb_tree',nonce:root.dataset.nonce,op,...fields});
  const response=await fetch(ajaxurl,{method:'POST',body,signal,credentials:'same-origin'});
  const data=await response.json().catch(()=>null);
  if(response.status===403)throw Error(t('Sitzung abgelaufen oder keine Berechtigung. Bitte neu laden.','Session expired or access denied. Please reload.'));
  if(!data?.success)throw Error(typeof data?.data==='string'?data.data:labels.failed);
  return data.data;
 }
 let source='',menu=null,initial='',selected='',mode='edit',target='',kind='post',serial=0;
 let started=false,busy=false,menus=[],overview=JSON.parse(panel.dataset.menus),query,changedElsewhere=false;
 let past=[],future=[],closed=new Set(),addingAfter='';
 const active=()=>!section.hidden;
 const state=()=>JSON.stringify([menu.name,menu.items]);
 const dirty=()=>!!menu&&state()!==initial;
 const current=()=>source+':'+menu.id;
 const get=key=>menu.items.find(row=>row.key===key);
 const children=key=>menu.items.filter(row=>row.parent===key);
 function ancestors(key){
  const path=[];
  while(key){const row=get(key);if(!row)break;path.unshift(row);key=row.parent}
  return path;
 }
 function pathName(key){return ancestors(key).map(row=>row.label||labels.untitled).join(' › ')||labels.root}
 function branch(key){
  const keys=new Set([key]);
  return menu.items.filter(row=>{
   if(keys.has(row.parent))keys.add(row.key);
   return keys.has(row.key);
  });
 }
 function focusRow(key){
  const node=list.querySelector('[data-key="'+key+'"] .sbt-select');
  node?.focus({preventScroll:true});node?.scrollIntoView({block:'nearest'});
 }
 function update(){
  if(!menu)return;
  save.disabled=busy||(!dirty()&&source!=='starter')||(!menu.id&&!menu.items.length);
  save.textContent=source==='starter'?t('Als Hauptmenü speichern','Save as main menu'):labels.save;
  undo.disabled=!past.length;redo.disabled=!future.length;
  root.classList.toggle('is-dirty',dirty());
  save.title=dirty()?t('Änderungen jetzt übernehmen','Apply changes now'):'';
 }
 function record(){
  past.push({snapshot:state(),selected});
  if(past.length>60)past.shift();
  future=[];say();
 }
 function restore(from,to){
  if(!from.length)return;
  to.push({snapshot:state(),selected});
  const item=from.pop();
  [menu.name,menu.items]=JSON.parse(item.snapshot);
  selected=item.selected;mode=selected?'edit':'add';target=addingAfter='';kind='post';
  closed.clear();say();renderIntro();render();if(selected)focusRow(selected);
 }
 const undo=button(t('Rückgängig','Undo'),()=>restore(past,future),'undo',true);
 const redo=button(t('Wiederholen','Redo'),()=>restore(future,past),'redo',true);
 const reload=button(labels.reload,()=>{if(canLeave())load(menu?current():'')},'update',true);
 historyBox.append(undo,redo,reload);
 function canLeave(){return !busy&&(!dirty()||confirm(labels.discard))}
 function options(){
  choose.replaceChildren();
  const option=(id,title,container=choose)=>container.add(new Option(title,id));
  if(!overview.primary)option('starter:0',labels.main+' · '+t('Standardliste','Default list'));
  const sorted=[...menus].sort((a,b)=>(b.main?2:b.extra?1:0)-(a.main?2:a.extra?1:0));
  for(const entry of sorted){
   const role=entry.main?labels.main:entry.extra?labels.extra:labels[entry.source];
   option(entry.source+':'+entry.id,role+' · '+entry.name);
  }
  if(menu&&!menu.id&&source!=='starter')option(current(),t('Neu','New')+' · '+labels[source]);
  if(menu)choose.value=current();
 }
 function renderIntro(){
  intro.replaceChildren();
  const block=source==='block';
  const entry=menus.find(item=>item.source===source&&item.id===menu.id);
  if(!menu.id){
   const name=input(labels.name,menu.name,v=>{menu.name=v;update()});
   name.querySelector('input').maxLength=150;
   intro.append(name);
  }
  let info='';
  if(source==='starter')info=t('Du bearbeitest eine Kopie. Beim Speichern wird sie dein Hauptmenü. Die Standardliste bleibt erhalten.','You are editing a copy. Saving makes it your main menu and keeps the original list.');
  else if(block)info=menu.id?t('Änderungen gelten überall, wo WordPress diese Blocknavigation verwendet.','Changes apply wherever WordPress uses this navigation.'):
   t('WordPress veröffentlicht dieses Blockmenü. Ohne feste Zuweisung kann es automatisch auf der Website erscheinen.','WordPress will publish this menu. It may appear automatically where no menu has been assigned.');
  else if(entry?.main&&overview.extra&&overview.extra!==menu.id)info=t('Nach dem Hauptmenü erscheint das Zusatzmenü „','Followed by the additional menu “')+overview.names[overview.extra]+t('“.','”.');
  else if(entry?.extra)info=t('Diese Einträge folgen dem Hauptmenü.','These entries follow the main menu.');
  else if(!entry?.main)info=t('Wähle unter „Menüpositionen“, wo dieses Menü erscheint.','Use Menu locations to choose where this menu appears.');
  if(info)intro.append(el('span','',info));
  const address=new URL(block&&root.dataset.site?root.dataset.site:root.dataset.classic);
  if(block&&root.dataset.site)address.searchParams.set('p',menu.id?'/wp_navigation/'+menu.id:'/navigation');
  if(!block&&menu.id)address.searchParams.set('menu',menu.id);
  native.href=address;
  native.textContent=(block?t('Blockmenü in WordPress','Open block menu'):t('In WordPress bearbeiten','Edit in WordPress'))+' ↗';
  native.hidden=block&&!root.dataset.site;
 }
 function receive(data,src,index=0){
  menus=data.menus;overview=data.overview;source=src;menu=data.menu;
  initial=state();past=[];future=[];closed.clear();changedElsewhere=false;
  serial=menu.items.reduce((max,row)=>row.key[0]==='n'?Math.max(max,+row.key.slice(1)):max,0);
  selected=(menu.items[index]||menu.items[0])?.key||'';
  mode=selected?'edit':'add';kind='post';target='';addingAfter='';
  panel.dispatchEvent(new CustomEvent('sb-menu-saved',{detail:overview}));
  options();renderIntro();grid.hidden=false;render();
 }
 function processing(on){busy=on;root.inert=on;root.setAttribute('aria-busy',String(on));update()}
 async function load(value){
  if(busy)return;
  processing(true);say(labels.loading);
  try{
   if(!value){
    const data=await request('catalog');
    menus=data.menus;overview=data.overview;
    value=overview.primary?'classic:'+overview.primary:'starter:0';
   }
   const [src,id]=value.split(':');
   const data=await request('load',{source:src,id});
   receive(data,src);say();
  }catch(error){options();say(error.message,true)}
  finally{processing(false)}
 }
 choose.onchange=()=>{if(canLeave())load(choose.value);else choose.value=current()};
 q('[data-new]').onclick=()=>{
  if(!canLeave())return;
  const dialog=el('dialog','sbt-dialog');
  dialog.setAttribute('aria-label',t('Menü erstellen','Create menu'));
  dialog.append(el('h3','',t('Wo soll das Menü erscheinen?','Where will this menu appear?')));
  for(const src of ['classic','block']){
   const b=button(labels[src],()=>{dialog.close();load(src+':0')},src==='classic'?'menu':'block-default');
   b.append(el('small','',src==='classic'?t('Für SmartBeaver oder eine Menüposition deines Themes.','For SmartBeaver or a menu location in your theme.'):t('Für den Navigationsblock im Website-Editor.','For a Navigation block in the Site Editor.')));
   dialog.append(b);
  }
  dialog.append(button(labels.cancel,()=>dialog.close()));
  dialog.onclose=()=>dialog.remove();root.append(dialog);dialog.showModal();
 };
 const channel=window.BroadcastChannel?new BroadcastChannel('smartbeaver:'+new URL(root.dataset.classic).pathname):null;
 if(channel)channel.onmessage=()=>{
  if(!started||busy)return;
  if(dirty()){changedElsewhere=true;say(t('Ein anderes Fenster hat gespeichert. Prüfe deinen Entwurf vor dem Neuladen.','Another window saved a menu. Review your edits before reloading.'),true)}
  else load('');
 };
 save.onclick=async()=>{
  if(!menu||busy)return;
  if(!panel.dispatchEvent(new Event('sb-menu-preflight',{cancelable:true}))){
   say(t('Speichere zuerst die offenen Einstellungen unter dem Menü.','Save the pending settings below the menu first.'),true);return;
  }
  if(!menu.id&&!menu.name.trim()){say(t('Bitte gib einen Menünamen ein.','Please enter a menu name.'),true);intro.querySelector('input').focus();return}
  const original=JSON.parse(initial)[1],previous=new Map(original.map(row=>[row.key,row]));
  const groups=new Set(original.map(row=>row.parent)),parents=new Set(menu.items.map(row=>row.parent));
  for(const row of menu.items){
   if(row.locked)continue;
   const {type,key}=visualParts(row);
   if(type&&!key){
    selected=row.key;mode='edit';render();
    say(t('Wähle für den Eintrag ein Symbol oder Bild.','Choose an icon or image for this item.'),true);
    return;
   }
   const prior=previous.get(row.key);
   const emptyGroup=row.kind==='group'&&!parents.has(row.key)&&(row.key[0]==='n'||groups.has(row.key));
   const missingLabel=!row.label.trim()&&(!menu.id||prior?.label!==row.label);
   const missingLink=row.kind==='custom'&&!row.url.trim()&&(!menu.id||prior?.url!==row.url);
   if(missingLabel||missingLink||emptyGroup){
    selected=row.key;mode='edit';render();
    say(t('Prüfe den Namen und das Linkziel. Neue Gruppen brauchen einen Unterpunkt.','Check the label and destination. New groups need a child item.'),true);
    return;
   }
  }
  const retained=new Set(menu.items.map(row=>row.key));
  const remove=original.filter(row=>!retained.has(row.key)&&row.key[0]!=='n').map(row=>row.key);
  if(!menu.items.length&&!confirm(t('Das Menü leeren? WordPress kann dann eine Ersatznavigation anzeigen.','Empty this menu? WordPress may display fallback links.')))return;
  if(changedElsewhere&&!confirm(t('Trotz Änderung in einem anderen Fenster den Stand prüfen und speichern?','Check the current version and save despite another window’s changes?')))return;
  processing(true);say(t('Menü wird gespeichert …','Saving menu…'));
  try{
   const index=menu.items.findIndex(row=>row.key===selected);
   const items=menu.items.map(({visualSrc,...row})=>row);
   const payload={items,name:menu.name.trim(),revision:menu.revision,seedRevision:menu.seedRevision,remove};
   const data=await request('save',{source,id:menu.id,tree:JSON.stringify(payload)});
   receive(data,source==='starter'?'classic':source,index);
   if(source==='classic')channel?.postMessage('saved');
   say(t('Menü gespeichert.','Menu saved.'));
  }catch(error){say(error.message,true)}
  finally{processing(false);choose.focus({preventScroll:true})}
 };
 // A move always takes the whole subtree. Use keys, never display labels or
 // visible row numbers, so collapsed groups cannot lose or absorb entries.
 function move(key,parent,before='',focus=false){
  const row=get(key),part=branch(key),keys=new Set(part.map(item=>item.key));
  if(!row||row.fixed||keys.has(parent)||keys.has(before)||get(parent)?.locked)return;
  const depth=ancestors(parent).length;
  if(depth+Math.max(...part.map(r=>ancestors(r.key).length))-ancestors(key).length>=32){
   say(t('Maximal 32 Ebenen möglich.','Use up to 32 levels.'),true);return;
  }
  record();
  menu.items=menu.items.filter(item=>!keys.has(item.key));
  const next=before?menu.items.indexOf(get(before)):parent?menu.items.indexOf(get(parent))+branch(parent).length:menu.items.length;
  row.parent=parent;menu.items.splice(next,0,...part);
  for(const a of ancestors(parent))closed.delete(a.key);
  selected=key;mode='edit';render();if(focus)focusRow(key);
 }
 function directions(row){
  const peers=children(row.parent),at=peers.indexOf(row),parent=get(row.parent),above=peers[at-1];
  const cousins=parent?children(parent.parent):[];
  return {
   up:above&&[row.parent,above.key],
   down:peers[at+1]&&[row.parent,peers[at+2]?.key],
   out:parent&&[parent.parent,cousins[cousins.indexOf(parent)+1]?.key],
   in:above&&!above.locked&&[above.key,'']
  };
 }
 function step(row,dir){
  const args=directions(row)[dir];
  if(args&&!row.fixed)move(row.key,...args,true);
 }
 function showSide(){
  if(small())side.scrollIntoView({block:'start'});
  side.querySelector('input:not([type=checkbox]),button')?.focus({preventScroll:true});
 }
 function pick(row){
  selected=row.key;mode='edit';render();showSide();
 }
 function adding(parent='',after=''){
  target=parent;addingAfter=after;mode='add';kind='post';render();showSide();
 }
 function insert(fields){
  record();
  const key='n'+(++serial),row={key,parent:target,objectId:0,url:'',label:'',blank:false,hidden:false,...fields};
  const anchor=addingAfter||target;
  const index=anchor?menu.items.indexOf(get(anchor))+branch(anchor).length:menu.items.length;
  menu.items.splice(index,0,row);
  for(const a of ancestors(target))closed.delete(a.key);
  selected=key;mode='edit';render();focusRow(key);
 }
 function remove(row){
  const kids=children(row.key);
  if(kids.some(r=>r.fixed))return;
  record();
  const at=menu.items.indexOf(row);
  for(const child of kids)child.parent=row.parent;
  menu.items.splice(at,1);
  selected=(menu.items[at]||menu.items[at-1])?.key||'';
  mode=selected?'edit':'add';target='';kind='post';addingAfter='';render();
  if(selected)focusRow(selected);
  say(t('Eintrag entfernt. Der Inhalt bleibt erhalten.','Item removed. The linked content is unchanged.'));
 }
 function displayList(){
  const nodes=el('ul','sbt-nodes');
  nodes.setAttribute('aria-label',t('Menüstruktur','Menu structure'));
  const byParent=new Map(),layers=new Map([['',nodes]]),muted=new Set();
  for(const row of menu.items)byParent.set(row.parent,(byParent.get(row.parent)||0)+1);
  for(const row of menu.items){
   if(!layers.has(row.parent))continue;
   const node=el('li'),line=el('div','sbt-row'),count=byParent.get(row.key);
   line.dataset.key=row.key;
   line.classList.toggle('is-current',selected===row.key&&mode==='edit');
   if(row.hidden||muted.has(row.parent)){
    muted.add(row.key);line.classList.add('is-muted');
   }
   const grip=el('span','sbt-grip');
   grip.append(icon(row.fixed?'lock':'move'));
   grip.title=t('Ziehen zum Verschieben. Alternativ die Pfeile unter Position verwenden.','Drag to move, or use the Position buttons.');
   if(!row.fixed)grip.onpointerdown=e=>drag(e,row);
   const name=row.label||labels.untitled;
   const select=button(name,()=>pick(row));select.className='sbt-select';
   select.setAttribute('aria-pressed',String(selected===row.key&&mode==='edit'));
   select.setAttribute('aria-label',name+' · '+row.typeLabel+(muted.has(row.key)?t(' · In SmartBeaver ausgeblendet',' · Hidden in SmartBeaver'):''));
   select.replaceChildren(el('span','sbt-title',name));
   appendVisual(select,row);
   if(row.blank)select.append(icon('external'));
   if(muted.has(row.key))select.append(icon('hidden'));
   select.append(el('small','',row.typeLabel));
   if(count)select.append(el('span','sbt-count',String(count)));
   line.append(grip);
   if(count){
    const toggle=button((closed.has(row.key)?t('Aufklappen','Expand'):t('Zuklappen','Collapse'))+' · '+name,()=>{
     if(closed.has(row.key))closed.delete(row.key);else closed.add(row.key);
     displayList();list.querySelector('[data-key="'+row.key+'"] .sbt-toggle')?.focus({preventScroll:true});
    },closed.has(row.key)?'arrow-right-alt2':'arrow-down-alt2',true);
    toggle.classList.add('sbt-toggle');toggle.setAttribute('aria-expanded',String(!closed.has(row.key)));
    line.append(toggle);
   }else line.append(icon(row.kind==='post'?'media-document':row.kind==='group'?'category':row.locked?'lock':'admin-links'));
   line.append(select);
   if(!row.locked)line.append(button(labels.child+' · '+name,()=>adding(row.key),'plus-alt2',true));
   node.append(line);layers.get(row.parent).append(node);
   if(count&&!closed.has(row.key)){
    const group=el('ul');group.setAttribute('aria-label',name);node.append(group);layers.set(row.key,group);
   }
  }
  list.replaceChildren(nodes);
  if(!menu.items.length)list.append(el('p','sbt-empty',t('Wähle die erste Seite oder erstelle eine Gruppe.','Choose the first page or create a group.')));
  const tools=q('[data-tools]');
  const total=menu.items.length;
  tools.replaceChildren(el('strong','',t('Menüstruktur','Structure')),el('span','sbt-count',String(total)),el('div','sbt-grow'));
  const keys=[...byParent.keys()].filter(Boolean);
  if(keys.length)tools.append(button(closed.size?t('Alle öffnen','Expand all'):t('Alle schließen','Collapse all'),()=>{
   closed=closed.size?new Set():new Set(keys);displayList();tools.querySelector('button').focus();
  }));
  const preview=button(labels.preview,()=>{mode='preview';render();showSide()},'visibility');
  preview.setAttribute('aria-pressed',String(mode==='preview'));tools.append(preview);
  q('[data-append]').replaceChildren(button(labels.add,()=>adding(),'plus-alt2'));
 }
 function visualFields(row){
  const field=el('label','sbt-field',t('Darstellung','Appearance'));
  const mode=el('select');
  const details=el('div','sbt-visual-fields');
  const sizeRow=el('div','sbt-line sbt-visual-size');
  const sizeLabel=el('label','sbt-field',t('Größe','Size'));
  const slider=el('input');slider.type='range';slider.min='12';slider.max='64';slider.step='1';
  const sizeValue=el('output');
  sizeLabel.append(slider,sizeValue);
  const sample=el('div','sbt-visual-sample');
  const reset=button(t('Größe zurücksetzen','Reset size'),()=>{
   const before=visualParts(row);
   if(!before.size)return;
   apply({...before,size:0},row.visualSrc||'');
   slider.focus();
  });
  sizeRow.append(sizeLabel,reset);
  for(const [value,name] of Object.entries({
   text:t('Nur Text','Text only'),icon:t('Symbol + Text','Icon + text'),'icon-only':t('Nur Symbol','Icon only'),
   image:t('Bild + Text','Image + text'),'image-only':t('Nur Bild','Image only')
  }))mode.add(new Option(name,value));
  mode.value=visualMode(visualParts(row));
  field.append(mode);
  function showSample(){
   sample.replaceChildren();
   if(!sample.hidden)appendVisualLabel(sample,row,row.label||labels.untitled);
  }
  function showSize(){
   const {type,key,size}=visualParts(row);
   sizeRow.hidden=sample.hidden=!type;
   slider.value=size||20;
   slider.disabled=!key;
   sizeValue.textContent=size?size+' px':t('Standard','Default');
   slider.setAttribute('aria-valuetext',sizeValue.textContent);
   reset.disabled=!size||!key;
   showSample();
  }
  function apply(parts,src='',keepHistory=false){
   const value=visualValue(parts);
   if(row.visual===value&&(row.visualSrc||'')===src)return;
   if(!keepHistory)record();
   else{future=[];say()}
   row.visual=value;
   if(src)row.visualSrc=src;else delete row.visualSrc;
   displayList();update();showSize();
  }
  let resizing=false;
  slider.oninput=()=>{
   apply({...visualParts(row),size:Number(slider.value)},row.visualSrc||'',resizing);
   resizing=true;
  };
  slider.onchange=slider.onblur=()=>{resizing=false};
  function picker(){
   if(!window.wp?.media)return;
   const origin=visualParts(row).type;
   const frame=wp.media({
    title:t('Menübild auswählen','Choose menu image'),library:{type:'image'},multiple:false,
    button:{text:t('Bild übernehmen','Use image')}
   });
   frame.on('select',()=>{
    const picture=frame.state().get('selection').first()?.toJSON();
    if(!picture||picture.type!=='image'||!Number.isSafeInteger(picture.id)||picture.id<1)return;
    const before=visualParts(row);
    if(get(row.key)!==row||before.type!==origin)return;
    const parts={...before,type:'image',key:String(picture.id)};
    apply(parts,picture.sizes?.thumbnail?.url||picture.url||'',origin==='image'&&!before.key);
    mode.value=visualMode(parts);
    redraw();
    details.querySelector('button')?.focus({preventScroll:true});
   });
   frame.once('close',()=>setTimeout(()=>frame.remove(),0));
   frame.open();
  }
  function icoControls(actions,container){
   const nonce=window.smartBeaverMedia?.nonce;
   const input=el('input');
   input.type='file';input.accept='.ico,image/x-icon,image/vnd.microsoft.icon';input.hidden=true;
   const importButton=button(t('ICO importieren','Import ICO'),()=>input.click(),'upload');
   importButton.disabled=!nonce;
   const hint=el('small','',t('ICO-Dateien werden als PNG in der Mediathek gespeichert.','ICO files are saved as PNGs in the Media Library.'));
   const status=el('small');status.setAttribute('role','status');status.hidden=true;
   input.onchange=async()=>{
    const file=input.files[0];
    input.value='';
    if(!file||!nonce)return;
    const originalVisual=row.visual,originalSrc=row.visualSrc;
    const isCurrent=()=>importButton.isConnected&&get(row.key)===row&&row.visual===originalVisual&&row.visualSrc===originalSrc;
    importButton.disabled=true;
    status.hidden=false;
    status.textContent=t('ICO wird importiert …','Importing ICO…');
    try{
     const png=await icoToPng(file);
     if(!isCurrent())return;
     const body=new FormData();
     body.append('action','upload-attachment');
     body.append('_wpnonce',nonce);
     body.append('async-upload',png,file.name.replace(/\.ico$/i,'')+'.png');
     const response=await fetch(ajaxurl,{method:'POST',body,credentials:'same-origin'});
     const result=await response.json();
     const picture=result?.data;
     if(!response.ok||!result?.success||picture?.type!=='image'||!Number.isSafeInteger(picture.id)||picture.id<1)throw new Error('PNG upload');
     if(!isCurrent())return;
     const parts={...visualParts(row),type:'image',key:String(picture.id)};
     apply(parts,picture.sizes?.thumbnail?.url||picture.url||'');
     mode.value=visualMode(parts);
     redraw();
     details.querySelector('button')?.focus({preventScroll:true});
    }catch{
     if(isCurrent())status.textContent=t('ICO-Import fehlgeschlagen. Prüfe die Datei und versuche es erneut.','ICO import failed. Check the file and try again.');
    }finally{
     importButton.disabled=false;
     if(importButton.isConnected&&!isCurrent())status.hidden=true;
    }
   };
   actions.append(importButton,input);
   container.append(hint,status);
  }
  function redraw(){
   details.replaceChildren();
   const {type,key:selectedKey}=visualParts(row);
   details.hidden=false;
   if(type==='icon'){
    const choice=el('div','sbt-field'),icons=el('div','sbt-icon-grid');
    const caption=el('small','',t('Symbol wählen','Choose an icon'));
    icons.setAttribute('role','group');icons.setAttribute('aria-label',caption.textContent);
    for(const [key,[de,en]] of Object.entries(menuIcons)){
     const name=t(de,en);
     const pick=button(name,()=>{
      const before=visualParts(row);
      apply({...before,key},'',!before.key);
      for(const b of icons.children)b.setAttribute('aria-pressed',String(b===pick));
      caption.textContent=name;
     },'',true);
     appendVisual(pick,{visual:'icon:'+key});
     pick.setAttribute('aria-pressed',String(key===selectedKey));
     if(key===selectedKey)caption.textContent=name;
     icons.append(pick);
    }
    const upload=button(t('Eigenes Icon hochladen','Upload your own icon'),picker,'upload');
    upload.disabled=!window.wp?.media;
    const hint=el('small','',t('Am besten eignet sich ein PNG mit transparentem Hintergrund.','A PNG with a transparent background works best.'));
    const actions=el('div','sbt-media-actions');actions.append(upload);
    choice.append(icons,caption,actions,hint);
    icoControls(actions,choice);
    details.append(choice);
   }else{
    const isSet=Boolean(selectedKey);
    const chooseImage=type
     ?button(isSet?t('Bild ändern','Change image'):t('Bild wählen','Choose image'),picker,'format-image')
     :button(t('Eigenes Icon hochladen','Upload your own icon'),picker,'upload');
    chooseImage.disabled=!window.wp?.media;
    const choice=el('div','sbt-field'),actions=el('div','sbt-media-actions');
    actions.append(chooseImage);choice.append(actions);
    icoControls(actions,choice);
    details.append(choice);
    if(type)appendVisual(details,row);
    if(isSet&&!row.visualSrc)details.append(el('small','',t('Das Bild ist nicht verfügbar.','The image is unavailable.')));
   }
  }
  mode.onchange=()=>{
   const before=visualParts(row);
   const [kind,display]=mode.value.split('-');
   const type=kind==='text'?'':kind;
   const sameType=type===before.type;
   apply({type,key:sameType?before.key:'',only:display==='only',size:before.size},sameType?row.visualSrc||'':'');
   redraw();
  };
  redraw();showSize();
  side.append(field,details,sizeRow,sample);
  return showSample;
 }
 function editSide(row){
  if(row.locked){
   side.append(el('strong','',row.label),el('p','',t('Dieses Element bleibt unverändert. Bearbeite es direkt in WordPress.','This item is preserved. Edit it directly in WordPress.')));return;
  }
  const field=(title,key)=>{
   const wrap=input(title,row[key],value=>{
    if(!startedEdit){record();startedEdit=true}
    row[key]=value;displayList();update();
    if(key==='label')showVisualSample();
   });
   let startedEdit=false;
   const control=wrap.querySelector('input');control.onblur=()=>{startedEdit=false};
   control.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();focusRow(row.key)}};
   return wrap;
  };
  side.append(field(t('Beschriftung','Label'),'label'));
  const showVisualSample=visualFields(row);
  if(row.kind==='custom')side.append(field(t('Linkziel','Link URL'),'url'));
  else if(row.kind==='group')side.append(el('small','',t('Diese Gruppe öffnet ein Untermenü ohne eigenes Linkziel.','This group opens a submenu without a destination.')));
  else{
   const info=el('small','sbt-path',row.url||row.typeLabel);
   info.title=row.url;side.append(info);
  }
  const excluded=new Set(branch(row.key).map(item=>item.key));
  const select=el('select');
  select.add(new Option(labels.root,''));
  for(const item of menu.items)if(!excluded.has(item.key)&&(!item.locked||item.key===row.parent)){
   select.add(new Option('　'.repeat(Math.min(ancestors(item.key).length-1,8))+(item.label||labels.untitled),item.key));
  }
  select.value=row.parent;select.onchange=()=>move(row.key,select.value,'',true);
  const position=el('label','sbt-field',t('Übergeordnet','Parent'));position.append(select);
  const pad=el('div','sbt-pad');
  const dirs=directions(row);
  for(const [dir,arrow] of [['up','up'],['down','down'],['out','left'],['in','right']]){
   const b=button(labels[dir],()=>step(row,dir),'arrow-'+arrow+'-alt2',true);
   b.disabled=!dirs[dir];pad.append(b);
  }
  side.append(position,pad);
  if(row.kind!=='group')side.append(check(labels.blank,row.blank,value=>{record();row.blank=value;displayList();update()}));
  if(source!=='block')side.append(check(t('In SmartBeaver anzeigen','Show in SmartBeaver'),!row.hidden,value=>{
   record();row.hidden=!value;displayList();update();
  }));
  side.append(el('hr'),button(labels.child,()=>adding(row.key),'plus-alt2'),
    button(t('Darunter einfügen','Insert after'),()=>adding(row.parent,row.key),'insert-after'));
  const kids=children(row.key);
  const demos=window.smartBeaverDemos;
  if(demos?.items&&source!=='block'&&
     ((row.kind==='post'&&Number(row.objectId)===Number(demos.id))||row.url===demos.home)){
   const missing=Object.values(demos.items).filter(link=>!kids.some(item=>item.url===link.url));
   if(missing.length){
    const addLayouts=button(t('Layout-Demos ergänzen','Add layout demos'),()=>{
     record();
     const tail=menu.items.indexOf(row)+branch(row.key).length;
     const links=missing.map(link=>({key:'n'+(++serial),kind:'custom',parent:row.key,objectId:0,
      url:link.url,label:link.label,blank:false,hidden:false,typeLabel:labels.custom}));
     menu.items.splice(tail,0,...links);
     closed.delete(row.key);render();focusRow(row.key);
     say(t('Layout-Links hinzugefügt. Prüfe die Reihenfolge und speichere das Menü.','Layout links added. Check their order and save the menu.'));
    },'screenoptions');
    side.append(addLayouts,el('small','',t('Ergänzt fehlende Ansichten als Unterpunkte. Gespeicherte Bilderpaare sind über den Link öffentlich sichtbar.','Adds missing layouts as child links. Saved pairs will be public through their menu link.')));
   }
  }
  const del=button(t('Aus Menü entfernen','Remove from menu'),()=>remove(row),'trash');
  del.classList.add('sbt-danger');del.disabled=kids.some(r=>r.fixed);side.append(del);
  if(kids.length)side.append(el('small','',t('Beim Entfernen rücken die Unterpunkte eine Ebene nach oben.','Removing this item promotes its children one level.')));
 }
 function addSide(){
  side.append(el('small','sbt-path',(addingAfter?t('Nach ','After ')+get(addingAfter).label+' · ':'')+pathName(target)));
  const tabs=el('div','sbt-tabs');
  for(const [key,text] of [['post',t('Inhalt','Content')],['custom',t('Link','Link')],['group',labels.group]]){
   const b=button(text,()=>{kind=key;renderSide();side.querySelector('input')?.focus()});
   b.setAttribute('aria-pressed',String(kind===key));tabs.append(b);
  }
  side.append(tabs);
  if(kind==='post'){
   let timer;
   const box=input(t('Seiten und Beiträge suchen','Search pages and posts'),'',value=>{
    clearTimeout(timer);timer=setTimeout(()=>lookup(value),220);
   },'search');
   const results=el('div','sbt-results');
   async function lookup(value){
    if(!results.isConnected)return;
    query?.abort();query=new AbortController();const {signal}=query;
    results.replaceChildren(el('small','',labels.loading));
    try{
     const posts=await request('search',{q:value},signal);
     if(signal.aborted)return;
     results.replaceChildren();
     for(const post of posts){
      if(source==='block'&&post.status)continue;
      const b=button(post.label,()=>insert({...post,kind:'post'}));
      b.append(el('small','',post.typeLabel+' · #'+post.objectId+(post.status?' · '+post.status:'')),icon('plus-alt2'));
      b.title=post.url;results.append(b);
     }
     if(!results.childElementCount)results.append(el('small','',t('Keine passenden Inhalte.','No matching content.')));
    }catch(error){if(!signal.aborted)results.textContent=error.message}
   }
   side.append(box,results);lookup('');
   box.querySelector('input').onkeydown=event=>{
    if(event.key==='ArrowDown'){event.preventDefault();results.querySelector('button')?.focus()}
   };
  }else{
   const fields={kind,label:'',url:source==='block'?'':'#',typeLabel:labels[kind]};
   const add=button(t('Hinzufügen','Add'),()=>insert(fields),'plus-alt2');
   const validate=()=>{add.disabled=!fields.label||(kind==='custom'&&(!fields.url||fields.url==='#'))};
   add.className='button button-primary';
   side.append(input(kind==='group'?t('Gruppenname','Group name'):t('Beschriftung','Label'),'',v=>{fields.label=v.trim();validate()}));
   if(kind==='custom'){
    side.append(input(t('Linkziel','Link URL'),'',v=>{fields.url=v.trim();validate()}),
     check(labels.blank,false,v=>{fields.blank=v}));
   }else side.append(el('small','',t('Zum Beispiel „Portfolio“. Füge anschließend die zugehörigen Seiten als Unterpunkte hinzu.','For example “Portfolio”. Add the pages that belong in this group next.')));
   side.append(add);validate();
   for(const field of side.querySelectorAll('input[type=text]'))field.onkeydown=e=>{
    if(e.key==='Enter'&&!e.isComposing){e.preventDefault();if(!add.disabled)add.click()}
   };
  }
 }
 function previewSide(){
  const preview=el('div','sbt-preview');
  function append(parent,box){
   for(const row of children(parent)){
    if(row.hidden)continue;
    const label=row.label||labels.untitled;
    const line=(tag,text=label)=>{
     const node=el(tag,'sbt-preview-item');
     appendVisualLabel(node,row,text);
     return node;
    };
    if(children(row.key).length){
     const details=el('details');details.append(line('summary'));
     if(row.kind!=='group'&&row.url)details.append(line('span'));
     append(row.key,details);box.append(details);
    }else if(row.kind!=='group')box.append(line('span',label+(row.blank?' ↗':'')));
   }
  }
  append('',preview);
  side.append(el('small','',t('Struktur dieses Menüs. Das Design und dynamische Blöcke siehst du auf der Website.','This menu’s structure. View styling and dynamic blocks on the website.')),preview);
 }
 function renderSide(){
  query?.abort();side.replaceChildren();
  const title=mode==='add'?labels.add:mode==='preview'?labels.preview:labels.edit;
  const heading=el('div','sbt-line');
  heading.append(el('strong','',title),el('div','sbt-grow'));
  const back=button(t('Zurück zur Struktur','Back to menu'),()=>{
   mode=selected?'edit':'add';render();if(selected)focusRow(selected);else q('[data-append] button')?.focus();
  },mode==='edit'?'arrow-up-alt2':'no-alt',true);
  if(mode==='edit'||!selected)back.classList.add('sbt-mobile-back');
  heading.append(back);
  side.append(heading);
  if(mode==='preview')previewSide();
  else if(mode==='edit'&&get(selected))editSide(get(selected));
  else addSide();
 }
 function render(){displayList();renderSide();update()}
 function drag(event,row){
  if(event.button!==0||busy)return;
  event.preventDefault();
  const grip=event.currentTarget,original=grip.closest('.sbt-row'),key=row.key;
  const keys=new Set(branch(key).map(item=>item.key));
  let mark=null,drop=null,frame=0,last,ghost;
  function clear(){if(mark)delete mark.dataset.drop;mark=drop=null}
  function track(e){
   clear();last=e;
   if(!ghost&&Math.abs(e.clientY-event.clientY)+Math.abs(e.clientX-event.clientX)<5)return;
   if(!ghost){
    ghost=el('div','sbt-ghost');root.append(ghost);original.classList.add('is-moving');
   }
   ghost.style.top=(e.clientY+14)+'px';
   ghost.style.left=Math.max(8,Math.min(innerWidth-265,e.clientX+15))+'px';
   ghost.textContent=row.label;
   const hit=document.elementFromPoint(e.clientX,e.clientY)?.closest('.sbt-row');
   if(!hit||!list.contains(hit)||keys.has(hit.dataset.key))return;
   const dest=get(hit.dataset.key),rect=hit.getBoundingClientRect();
   const y=(e.clientY-rect.top)/rect.height;
   const spot=y<.27?'before':y>.73?'after':dest.locked?(y<.5?'before':'after'):'inside';
   const peers=children(dest.parent);
   const next=peers[peers.indexOf(dest)+1];
   const parent=spot==='inside'?dest.key:dest.parent;
   const before=spot==='before'?dest.key:spot==='after'?next?.key:'';
   if(keys.has(before)||get(parent)?.locked)return;
   drop=[key,parent,before,true];mark=hit;mark.dataset.drop=spot;
   ghost.textContent=({before:t('Vor ','Before '),after:t('Nach ','After '),inside:t('Unter ','Under ')})[spot]+dest.label;
  }
  function scroll(){
   if(last&&ghost){
    const y=last.clientY;
    const r=list.getBoundingClientRect();
    if(y>r.top&&y<r.bottom&&list.scrollHeight>list.clientHeight&&(y<r.top+34||y>r.bottom-34)){
     list.scrollBy(0,y<r.top+34?-8:8);track(last);
    }else if(y<90||y>innerHeight-62){window.scrollBy(0,y<90?-10:10);track(last)}
   }
   frame=requestAnimationFrame(scroll);
  }
  function end(e){
   const args=drop;cancelAnimationFrame(frame);clear();ghost?.remove();original.classList.remove('is-moving');
   grip.onpointermove=grip.onpointerup=grip.onpointercancel=grip.onlostpointercapture=null;
   document.removeEventListener('keydown',escape,true);
   if(grip.hasPointerCapture(event.pointerId))grip.releasePointerCapture(event.pointerId);
   if(e.type==='pointerup'&&args)move(...args);
  }
  function escape(e){if(e.key==='Escape'){e.preventDefault();end(e)}}
  document.addEventListener('keydown',escape,true);
  grip.setPointerCapture(event.pointerId);grip.onpointermove=track;
  grip.onpointerup=grip.onpointercancel=grip.onlostpointercapture=end;scroll();
 }
 list.onkeydown=e=>{
  const line=e.target.closest('.sbt-row');if(!line)return;
  const row=get(line.dataset.key);
  const direction={ArrowUp:'up',ArrowDown:'down',ArrowLeft:'out',ArrowRight:'in'}[e.key];
  if(!direction)return;
  e.preventDefault();
  if(e.altKey){step(row,direction);return}
  const keys=Array.from(list.querySelectorAll('.sbt-row'),node=>node.dataset.key);
  if(direction==='up'||direction==='down')focusRow(keys[keys.indexOf(row.key)+(direction==='up'?-1:1)]);
  else if(direction==='out'){
   if(!closed.has(row.key)&&children(row.key).length){closed.add(row.key);displayList();focusRow(row.key)}
   else if(row.parent)focusRow(row.parent);
  }else if(closed.has(row.key)){closed.delete(row.key);displayList();focusRow(row.key)}
  else if(children(row.key).length)focusRow(children(row.key)[0].key);
 };
 root.addEventListener('keydown',event=>{
  if(!menu||busy||event.isComposing)return;
  if(event.key==='Escape'&&mode!=='edit'&&selected&&!root.querySelector('dialog[open]')){
   mode='edit';render();focusRow(selected);
  }
  if(!(event.ctrlKey||event.metaKey)||event.target.closest('dialog'))return;
  const key=event.key.toLowerCase();
  if(key==='s'){event.preventDefault();save.click()}
  if(key==='z'&&!event.target.matches('input,select,textarea')){event.preventDefault();(event.shiftKey?redo:undo).click()}
 });
 window.addEventListener('beforeunload',event=>{
  if(dirty()||busy&&menu){event.preventDefault();event.returnValue=''}
 });
 panel.addEventListener('sb-leave-tree',event=>{
  if(busy){event.preventDefault();return}
  if(dirty())say(t('Der Menüentwurf bleibt beim Reiterwechsel erhalten.','Your menu draft stays here while you switch tabs.'));
 });
 const start=()=>{
  if(!active()||started)return;
  started=true;load('');
 };
 new MutationObserver(start).observe(section,{attributes:true,attributeFilter:['hidden']});
 start();
})();

jQuery(function($){
 const root=document.querySelector('#smartbeaver-studio');
 if(!root)return;
 const t=(de,en)=>root.lang==='en'?en:de;
 const live=document.querySelector('#sb-live'), page=live.querySelector('select'), frame=live.querySelector('iframe');
 const design=document.querySelector('#hs-blur-form'), type=document.querySelector('#hs-type'), nav=document.querySelector('#hs-navigation');
 const primary=['body','all-headings','primary-menu-items','buttons'];
 const fields=preview=>{
  const navFields=nav.querySelectorAll('#sb-links select,#sb-links input[name]');
  const list=[...design.querySelectorAll('input[type=range],input[type=color],[name^="switch["]'),nav.elements.sticky_nav,...navFields,...document.querySelectorAll('#sb-grid [name^="grid_"]')];
  for(const el of type?.querySelectorAll('select,input[type=range],input[type=checkbox]')||[]){
   const m=el.name.match(/^(font|weight|fluid|phone|desktop)\[([^\]]+)\]$/);
   if(m&&(preview||primary.includes(m[2])))list.push(el);
  }
  return list;
 };
 const snapshot=preview=>({format:'SmartBeaver/1',fields:Object.fromEntries(fields(preview).map(el=>[el.name,el.type==='checkbox'?el.checked:el.value]))});
 const tools=$('<div class="sb-access">').appendTo(root.querySelector('.sb-brand-actions'));
 const show=$('<button type="button" class="button button-primary">').text(t('Live-Vorschau','Live preview')).appendTo(tools);
 show.attr('title',t('Mit ungespeicherten Änderungen','Includes unsaved changes'));
 if(!page.options.length){tools.hide();}
 let width=1440;
 function resize(){
  if(!live.open)return;
  const box=frame.parentElement;
  const portrait=width===820?1180:width===390?844:0;
  const scale=Math.min(1,box.clientWidth/width,portrait?box.clientHeight/portrait:1)||1;
  Object.assign(frame.style,{width:width+'px',height:(portrait||Math.max(1,box.clientHeight/scale))+'px',transform:'scale('+scale+')'});
 }
 function render(){
  const target=new URL(page.value,location.href);
  if(target.origin!==location.origin)return;
  const scene={menu:{},photos:{},overrides:{},image:design.elements.backdrop_id.value};
  document.querySelectorAll('#sb-grid .sb-page-grid').forEach(section=>{
   const id=section.querySelector('[name]').name.split('[')[1].split(']')[0];
   scene.overrides[id]=Object.fromEntries(Array.from(section.querySelectorAll('[data-field]'),el=>[el.dataset.field,el.value]));
  });
  if(seriesTrial?.mode==='all')scene.overrides[page.selectedOptions[0].dataset.id]={};
  scene.menu_names={};
  nav.querySelectorAll('.hs-order').forEach(group=>{
   scene.menu_names[group.dataset.group]=Object.fromEntries(Array.from(group.querySelectorAll('.hs-row'),row=>[row.dataset.item,row.querySelector('.sb-menu-name').value]));
   scene.menu[group.dataset.group]=Array.from(group.querySelectorAll('.hs-row'),row=>[row.dataset.item,row.querySelector('input[type=checkbox]').checked]);
  });
  const galleries=root.querySelector('.hs-set')?.closest('form');
  const pairs=root.querySelector('#sb-pairs [name="pairs"]');
  if(pairs)scene.picturePairs=JSON.parse(pairs.value);
  if(galleries){
   const data=new FormData(galleries);
   for(const section of galleries.querySelectorAll('.hs-set')){
    const key=section.dataset.gallery,ids=data.get('photos['+key+']');
    scene.photos[key]=data.has('reset['+key+']')?null:ids?ids.split(','):[];
   }
  }
  const form=live.querySelector('form');
  form.action=target.href;
  const draft=snapshot(true);
  if(trying){
   // The trial toolbar previews one layout at a time, independently of the saved pair.
   draft.fields['switch[start]']=tryingCleanup()?'clean':'shuffle';
   if(draft.fields.grid_home_mode==='custom'){
    draft.fields.grid_home_primary=previewLayout.value;
    draft.fields.grid_home_secondary='none';
   }else{
    delete draft.fields.grid_home_primary;
    delete draft.fields.grid_home_secondary;
   }
  }
  form.elements.design.value=JSON.stringify(draft);
  form.elements.scene.value=JSON.stringify(scene);
  resize();
  form.submit();
 }
 let trying=false,seriesTrial=null,previewLayout;
 const tryButton=root.querySelector('#sb-shuffle-preview');
 const phoneButton=root.querySelector('#sb-phone-preview');
 const tabletButton=root.querySelector('#sb-tablet-preview');
 const home=Array.from(page.options).find(o=>o.dataset.home==='1');
 const grid=root.querySelector('#sb-grid');
 const tryingCleanup=()=>width>820&&previewLayout?.value==='clean';
 if(tryButton)tryButton.hidden=!home;
 if(phoneButton)phoneButton.hidden=!home;
 if(tabletButton)tabletButton.hidden=!home;
 let drawHome;
 if(tryButton&&home){
  const bar=document.createElement('div'),controls=new Map();
  bar.className='sb-shuffle-bar';
  bar.hidden=true;
  live.querySelector('.sb-screen').before(bar);
  const artKeys=['print','space','mat','wall','edge','legend'];
  const lineKeys=['sag','clip','cord'];
  const pairKeys=['pairwidth','pairgap','pairsplit'];
  const phoneKeys=['phone','density','mobile','phonegap','phonetilt'];
  const tabletKeys=['tablet','tabletdensity','tabletwidth','tabletgap','tablettilt'];
  const cleanKeys={clean_scroll:'',clean_photo_format:'',clean_down_layout:'down',rows:'down',clean_right_layout:'right',clean_max_rows:'right'};
  for(const key of ['style',...Object.keys(cleanKeys),'scale','gap','tilt',...lineKeys,...artKeys,...pairKeys,...phoneKeys,...tabletKeys]){
   const original=grid.elements['grid_home_'+key],copy=original.cloneNode(true);
   copy.hidden=false;
   copy.removeAttribute('name');
   if(key==='style'){
    copy.add(new Option('Clean up','clean'),0);
    previewLayout=copy;
   }
   const label=document.createElement('label'),title=original.closest('label').querySelector('strong');
   label.append(title.cloneNode(true));
   const output=document.createElement('output');
   if(copy.type==='range')label.append(output);
   copy.setAttribute('aria-label',title.textContent);
   label.append(copy);bar.append(label);
   controls.set(key,{original,copy,output,label});
  }
  function draw(){
   if(!trying)return;
   const scene=frame.contentDocument?.querySelector('#hs-site.is-home');
   const cleanup=tryingCleanup();
   const pairs=previewLayout.value==='pairs';
   const axis=controls.get('clean_scroll').copy.value;
   const style=previewLayout.value==='clean'?grid.elements.grid_home_style.value:previewLayout.value;
   const custom=grid.elements.grid_home_mode.value==='custom';
   const phone=controls.get('phone').copy.value;
   const tablet=controls.get('tablet').copy.value;
   for(const [key,{copy,output,label,original}] of controls){
    if(key==='style'){
     label.hidden=false;
    }else if(custom&&(key==='phone'||key==='tablet')){
     const source=grid.elements['grid_home_'+key];
     copy.options[0].textContent=source.options[0].textContent;
     label.hidden=!['table','offset'].includes(previewLayout.value)||(key==='phone'?width>700:width!==820);
    }else if(pairs||pairKeys.includes(key)){
     label.hidden=!pairs||!pairKeys.includes(key);
    }else if(phoneKeys.includes(key)){
     label.hidden=width>700||(custom?!['table','offset'].includes(previewLayout.value):phone==='auto'&&key!=='phone'&&key!=='mobile');
    }else if(tabletKeys.includes(key)){
     label.hidden=width!==820||(custom?!['table','offset'].includes(previewLayout.value):tablet==='auto'&&key!=='tablet');
    }else{
     if(Object.hasOwn(cleanKeys,key)){
      label.hidden=!cleanup||!!(cleanKeys[key]&&cleanKeys[key]!==axis);
     }else{
      label.hidden=width<=820||(key!=='style'&&(cleanup||(lineKeys.includes(key)?style!=='line':artKeys.includes(key)!==(style==='exhibition'))));
     }
    }
    if(key==='mobile'){
     const title=phone==='auto'?t('Breite','Width'):t('Leuchttischbreite','Table width');
     label.querySelector('strong').textContent=title;copy.setAttribute('aria-label',title);
    }
    if(key==='scale'){
     const title=(style==='line'?t('Wäscheleine','Clothesline'):'Shuffle')+t(' · Bildgröße',' · Size');
     label.querySelector('strong').textContent=title;copy.setAttribute('aria-label',title);
    }
    if(copy.type==='range')output.textContent=copy.value+original.closest('.sb-slider').dataset.unit;
    scene?.style.setProperty('--sb-'+key.replaceAll('_','-'),key==='style'?style:key==='scale'?String(Number(copy.value)/100):copy.value);
   }
   scene?.dispatchEvent(new CustomEvent('sb-shuffle-preview',{detail:{clean:cleanup,layout:previewLayout.value}}));
   resize();
  }
  drawHome=draw;
  bar.addEventListener('input',draw);
  frame.addEventListener('load',draw);
  const use=document.createElement('button');
  use.type='button';use.className='button button-primary';
  use.textContent=t('Ins Formular übernehmen','Copy to settings');
  bar.append(use);
  use.onclick=()=>{
   for(const [key,{original,copy}] of controls){
    if(key!=='style'||previewLayout.value!=='clean')original.value=copy.value;
   }
   const primary=grid.elements.grid_home_primary;
   if(width>820||previewLayout.value==='pairs'||grid.elements.grid_home_mode.value==='custom'){
    primary.value=previewLayout.value;
    primary.dispatchEvent(new Event('change',{bubbles:true}));
   }else $(grid.elements.grid_home_style).trigger('change');
   live.close();
  };
  function tryHome(size){
   setWidth(size);
   for(const {original,copy} of controls.values())copy.value=original.value;
   previewLayout.value=grid.elements.grid_home_primary.value;
   trying=true;page.value=home.value;page.disabled=true;bar.hidden=false;
   live.showModal();draw();render();
  }
  tryButton.onclick=()=>tryHome(1440);
  phoneButton.onclick=()=>tryHome(390);
  tabletButton.onclick=()=>tryHome(820);
  live.addEventListener('close',()=>{trying=false;page.disabled=false;bar.hidden=true});
 }
 const seriesOptions=Array.from(page.options).filter(o=>o.dataset.series==='1');
 const seriesBar=document.createElement('div'),knobs=new Map();
 seriesBar.className='sb-series-bar';seriesBar.hidden=true;
 live.querySelector('.sb-screen').before(seriesBar);
 const scope=document.createElement('strong');
 seriesBar.append(scope);
 for(const [key,title] of Object.entries({
  layout:t('Ansicht','Layout'),cols:t('Spalten','Columns'),x:t('Spaltenabstand','Column gap'),y:t('Bildabstand','Row gap'),
  top:t('Oben','Top'),right:t('Rechts','Right'),bottom:t('Unten','Bottom'),left:t('Links','Left')
 })){
  const label=document.createElement('label'),output=document.createElement('output');
  const input=key==='layout'?grid.elements.grid_layout.cloneNode(true):document.createElement('input');
  input.hidden=false;
  if(key!=='layout')input.type='range';
  input.removeAttribute('name');input.removeAttribute('id');
  input.dataset.knob=key;input.setAttribute('aria-label',title);
  label.append(title,output,input);seriesBar.append(label);
  knobs.set(key,{input,output});
  input.oninput=()=>{
   const name=fieldName(key);
   if(input.value===input.dataset.initial)seriesTrial.edits.delete(name);
   else seriesTrial.edits.set(name,input.value);
   drawSeries();
  };
 }
 const copySeries=document.createElement('button');
 copySeries.type='button';copySeries.className='button button-primary';
 copySeries.textContent=t('Ins Formular übernehmen','Copy to settings');
 seriesBar.append(copySeries);
 function fieldName(key){
  if(key==='layout')return 'grid_layout';
  if(key==='cols')return 'grid_cols_'+(width<=700?'mobile':width<=1024?'tablet':'desktop');
  return (width<=700?'grid_phone_':'grid_wide_')+key;
 }
 function ownField(name){return seriesTrial.section?.querySelector('[data-field="'+name+'"]')}
 function custom(name){return seriesTrial.edits.get(name)??ownField(name)?.value}
 function value(key){
  const name=fieldName(key);
  return custom(name)||grid.elements[name].value;
 }
 function unit(key){
  return custom(fieldName(key))?value('unit'):grid.elements[fieldName('unit')].value;
 }
 function syncSeries(){
  if(!seriesTrial)return;
  for(const [key,{input}] of knobs){
   const base=grid.elements[fieldName(key)];
   let current=value(key),initial=ownField(base.name)?.value||base.value;
   if(key==='cols'){input.min=base.min;input.max=base.max;input.step=1}
   else if(key!=='layout'){
    const vw=value('unit')==='vw';
    input.min=0;input.max=vw?30:300;input.step=0.01;
    if(!ownField(base.name)?.value&&value('unit')!==grid.elements[fieldName('unit')].value){
     initial=Number(initial)*(vw?100/width:width/100);
     if(!seriesTrial.edits.has(base.name))current=initial;
    }
   }
   input.value=initial;input.dataset.initial=input.value;input.value=current;
  }
  drawSeries();resize();
 }
 function drawSeries(){
  if(!seriesTrial)return;
  const length=k=>Number(value(k))+(unit(k)==='vw'?'vw':'px');
  for(const [key,{output}] of knobs){
   output.textContent=key==='layout'?'':key==='cols'?value(key):length(key);
  }
  copySeries.disabled=!seriesTrial.edits.size;
  const gallery=frame.contentDocument?.querySelector('#hs-site:not(.is-home) .hs-gallery');
  if(!gallery)return;
  const square=value('layout')==='grid',cols=Number(value('cols'));
  const side=k=>'calc(min(34vw,'+length(k)+') - var(--pad))';
  Object.assign(gallery.style,{
   display:square?'grid':'block',columnCount:square?'auto':String(cols),
   gridTemplateColumns:square?'repeat('+cols+',minmax(0,1fr))':'none',
   rowGap:square?length('y'):'normal',columnGap:'min(12vw,'+length('x')+')',
   margin:[length('top'),side('right'),length('bottom'),side('left')].join(' ')
  });
  for(const photo of gallery.querySelectorAll('.hs-shot')){
   Object.assign(photo.style,{aspectRatio:square?'1':'auto',overflow:square?'hidden':'visible',margin:square?'0':'0 0 '+length('y')});
   const image=photo.querySelector('img');
   if(image)Object.assign(image.style,{height:square?'100%':'auto',objectFit:square?'cover':'contain'});
  }
 }
 frame.addEventListener('load',drawSeries);
 copySeries.onclick=()=>{
  for(const [name,v] of seriesTrial.edits)(ownField(name)||grid.elements[name]).value=v;
  if(seriesTrial.section)grid.dispatchEvent(new Event('sb-series-edited'));
  $(grid.elements.grid_layout).trigger('change');
  live.close();
 };
 for(const btn of grid.querySelectorAll('[data-try-series]')){
  const mode=btn.dataset.trySeries,section=btn.closest('.sb-page-grid');
  const target=mode==='all'?seriesOptions[0]:seriesOptions.find(o=>o.dataset.id===mode);
  if(!target){btn.hidden=true;continue}
  btn.onclick=()=>{
   seriesTrial={section,mode,edits:new Map(),before:page.value};
   for(const option of page.options)option.hidden=!seriesOptions.includes(option);
   page.value=target.value;page.disabled=!!section;
   scope.textContent=section?t('Nur diese Serie','This series only'):t('Standard ohne Abweichungen','Defaults without overrides');
   seriesBar.hidden=false;
   live.showModal();syncSeries();render();
  };
 }
 live.addEventListener('close',()=>{
  if(!seriesTrial)return;
  page.value=seriesTrial.before;page.disabled=false;
  for(const option of page.options)option.hidden=false;
  seriesTrial=null;seriesBar.hidden=true;
 });
 show.on('click',()=>{
  if(location.hash==='#grid'){
   if(!grid.querySelector('#sb-home-panel').hidden&&home)page.value=home.value;
   else{
   const series=Array.from(page.options).find(o=>o.dataset.series==='1');
   if(series&&page.selectedOptions[0]?.dataset.series!=='1')page.value=series.value;
   }
  }
  live.showModal();render()
 });
 page.onchange=render;
 live.querySelector('#sb-end').onclick=()=>live.close();
 live.onclose=()=>{frame.src='about:blank'};
 window.addEventListener('resize',resize);
 function setWidth(value){
  width=value;
  syncSeries();
  live.querySelectorAll('[data-width]').forEach(btn=>btn.setAttribute('aria-pressed',String(Number(btn.dataset.width)===width)));
  if(trying)drawHome();else resize();
 }
 live.querySelectorAll('[data-width]').forEach(button=>button.onclick=()=>setWidth(Number(button.dataset.width)));
 const apply=document.querySelector('#sb-apply'), status=document.querySelector('#sb-file-status');
 document.querySelector('#sb-export').onclick=()=>{
  const link=document.createElement('a');
  link.href=URL.createObjectURL(new Blob([JSON.stringify(snapshot(false),null,2)],{type:'application/json'}));
  link.download='smartbeaver-design.json';link.click();setTimeout(()=>URL.revokeObjectURL(link.href),3000);
 };
 const localDesign=()=>({...snapshot(false),cover:Number(design.elements.backdrop_id.value)});
 let librarySelected=false;
 document.querySelector('#sb-store').form.addEventListener('submit',function(){
  this.elements.design.value=JSON.stringify(localDesign());
 });
 root.querySelectorAll('[data-library]').forEach(button=>button.onclick=()=>{
  loadPreset(new Blob([button.dataset.library]),button);
 });
 document.querySelector('#sb-file').onchange=function(){loadPreset(this.files[0])};
 async function loadPreset(file,button){
  apply.querySelector('button').disabled=true;
  if(!file)return;
  status.hidden=false;
  try{
   if(file.size>65536)throw Error();
   const data=JSON.parse(await file.text());
   if(data.format!=='SmartBeaver/1'||!data.fields)throw Error();
   if(button&&data.cover&&!button.dataset.cover)throw Error();
   const edits=[],missing=[];
   const f=data.fields;
   if(f.grid_home_style&&f.grid_home_primary===undefined&&f.grid_home_secondary===undefined){
    const first=(f.grid_home_start||f['switch[start]'])==='clean';
    f.grid_home_primary=first?'clean':f.grid_home_style;
    f.grid_home_secondary=first?f.grid_home_style:'clean';
    f.grid_home_mode='legacy';
   }
   if((f.grid_home_primary!==undefined||f.grid_home_secondary!==undefined)&&
      (!f.grid_home_primary||!f.grid_home_secondary||f.grid_home_primary===f.grid_home_secondary||!['legacy','custom'].includes(f.grid_home_mode)))throw Error();
   for(const el of fields(false)){
    const saved=data.fields[el.name];
    const value=el.name==='grid_home_default_format'&&saved===''?'original':saved;
    if(value===undefined&&el.name==='grid_home_default_format'&&Object.hasOwn(data.fields,'grid_home_clean_formats')){
     edits.push([el,'original']);
     continue;
    }
    if(value===undefined&&(el.name.startsWith('grid_')||el.name==='switch[start]'||el.closest('.sb-dock,.sb-fade,#sb-links,[data-desktop-switch-settings]')))continue;
    if(el.type==='checkbox'){if(typeof value!=='boolean')throw Error();}
    else {
     const inherited=(/^(font|weight)\[/.test(el.name)||['grid_home_clean_formats','grid_home_default_format'].includes(el.name))&&value==='';
     const max=['grid_files','grid_home_files'].includes(el.name)?2048:100;
     if(typeof value!=='string'||(!inherited&&value.trim()==='')||value.length>max)throw Error();
    }
    if(el.name==='menu_sub_radius'&&value!=='auto'&&(!/^\d+$/.test(value)||+value>32))throw Error();
    if(el.name==='menu_joined'&&!['0','1'].includes(value))throw Error();
    if(el.type==='range'||el.type==='number'){
     if(!/^\d+(?:\.\d{1,2})?$/.test(value)||+value<+el.min||+value>(el.type==='number'&&el.name.startsWith('grid_')?300:+el.max))throw Error();
    }
    if(el.type==='color'&&!/^#[a-f0-9]{6}$/i.test(value))throw Error();
    if(el.type==='text'&&el.maxLength>0&&value.length>el.maxLength)throw Error();
    if(el.options){
     const option=Array.from(el.options).find(o=>o.value===value);
     if(el.name.startsWith('font[')&&(!option||/Google/.test(option.text))){missing.push(value);continue;}
     if(!option)throw Error();
    }
    edits.push([el,value]);
   }
   root.dispatchEvent(new Event('sb-before-import'));
   librarySelected=!!button;
   if(button){
    design.elements.backdrop_id.value=data.cover||0;
    const image=$('#hs-cover-preview img');
    if(data.cover)image.attr('src',button.dataset.cover).show();
    else image.hide().removeAttr('src');
   }
   for(const [el,v] of edits){if(el.type==='checkbox')el.checked=v;else el.value=v;}
   for(const [el] of edits)$(el).trigger('change');
   root.dispatchEvent(new Event('sb-after-import'));
   status.textContent=t('Geladen. Noch nicht gespeichert.','Loaded. Not saved yet.')+(missing.length?t(' Nicht lokal verfügbar, übersprungen · ',' Not local, skipped · ')+[...new Set(missing)].join(', '):'');
   apply.querySelector('button').disabled=false;
   status.scrollIntoView({block:'nearest'});
  }catch{status.textContent=t('Ungültige SmartBeaver-Vorlage.','Invalid SmartBeaver preset.');}
 };
 apply.onsubmit=()=>{apply.elements.design.value=JSON.stringify(librarySelected?localDesign():snapshot(false))};
});


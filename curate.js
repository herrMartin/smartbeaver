jQuery(function($){
 const isEnglish=$('#ps-studio').attr('lang')==='en';
 const studio=document.getElementById('ps-studio');
 const menuPanel=document.getElementById('sb-wordpress-menus');
 let wpMenus=menuPanel?JSON.parse(menuPanel.dataset.menus):{items:[]};
 function setupMenus(){
  if(!menuPanel||!menuForm)return;
  menuPanel.addEventListener('sb-menu-saved',event=>{
   wpMenus=event.detail;
   menuForm.querySelector('[data-default-menu]').hidden=!!wpMenus.primary;
   menuPreview();
  });
  menuPanel.addEventListener('sb-menu-preflight',event=>{
   if(saved.get(menuForm)!==snapshot(menuForm))event.preventDefault();
  });
  menuPreview();
 }
 if(studio){
  // Read the native WordPress button outside our scoped styles.
  const probe=$('<button type="button" class="button button-primary" hidden>').appendTo(document.body);
  const color=getComputedStyle(probe[0]).backgroundColor;
  probe.remove();
  const channels=color.match(/^rgb\((\d+), (\d+), (\d+)\)$/);
  if(channels){
   const rgb=channels.slice(1).map(Number);
   const luminance=values=>values.reduce((sum,c,i)=>{
    const v=c/255;
    return sum+[.2126,.7152,.0722][i]*(v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
   },0);
   studio.style.setProperty('--accent',color);
   studio.style.setProperty('--on-accent',luminance(rgb)>.18?'#000':'#fff');
   let ink=rgb;
   while(luminance(ink)>.145)ink=ink.map(c=>Math.floor(c*.94));
   studio.style.setProperty('--pine','rgb('+ink.join(',')+')');
   studio.style.setProperty('--wash','rgb('+rgb.map(c=>Math.round(235+c*.08)).join(',')+')');
  }
 }
 // Offer recognizable layout icons first. The native select retains every custom choice.
 for(const row of document.querySelectorAll('#hs-blur-form .sb-switch')){
  const select=row.querySelector('select'),choices=row.querySelector('.sb-icon-choices');
  for(const option of select.options){
   if(!option.value.startsWith('layout-'))continue;
   const shape=studio.querySelector('template[data-switch-icon="'+option.value+'"]');
   if(!shape)continue;
   const button=document.createElement('button');
   button.type='button';button.title=option.textContent;
   button.setAttribute('aria-label',option.textContent);
   button.dataset.symbol=option.value;
   button.append(shape.content.cloneNode(true));
   button.onclick=()=>{$(select).val(option.value).trigger('change')};
   choices.append(button);
  }
 }
 const iconDefaults={clean:'layout-grid',table:'layout-free',offset:'layout-offset',line:'layout-line',exhibition:'layout-exhibition',pairs:'layout-pairs'};
 let beforeIcons;
 $('[data-layout-icons]').on('click',function(){
  beforeIcons??=new Map();
  for(const row of studio.querySelectorAll('[data-switch-target]')){
   const select=row.querySelector('select');
   if(!beforeIcons.has(select))beforeIcons.set(select,select.value);
   select.value=iconDefaults[row.dataset.switchTarget];
  }
  $('[data-undo-icons]').prop('hidden',false);
  updateSwitch();
 });
 $('[data-undo-icons]').on('click',function(){
  for(const [select,value] of beforeIcons)select.value=value;
  beforeIcons=null;this.hidden=true;updateSwitch();
 });
 function updateSwitch(){
  const layout=$('[name=grid_home_style] option:selected').text();
  if(layout)$('[data-start-layout]').text(layout);
  const site=$('.sb-language select[name=site]'),language=site.val()==='auto'?site.attr('data-auto-language'):site.val();
  $('.sb-switch').each(function(){
   const row=$(this);
   const icon=row.find('select option:selected');
   const id=icon.val(), size=row.find('.sb-size input'), custom=row.find('.sb-char input');
   custom.parent().prop('hidden',id!=='custom');
   size.prop('disabled',id==='none');
   const out=row.find('output').empty();
   if(id!=='none'){
    const mark=$('<span aria-hidden="true">').css('font-size',Math.min(48,Math.max(12,Number(size.val())))+'px').appendTo(out);
    const template=studio.querySelector('template[data-switch-icon="'+id+'"]');
    if(template)mark.append(template.content.cloneNode(true));
    else mark.text(id==='custom'?custom.val():icon.text());
   }
   const label=row.find('input[name$="_'+language+']"]').val();
   const face=this.closest('details')?.querySelector('[data-face-icon]');
   if(face)face.replaceChildren(...Array.from(out[0].childNodes,n=>n.cloneNode(true)));
   for(const button of this.querySelectorAll('[data-symbol]'))button.setAttribute('aria-pressed',String(button.dataset.symbol===id));
   out.append(document.createTextNode(label||''));
  });
 }
 $('.sb-switch input,.sb-switch select,.sb-language select,[name=grid_home_style],[name=grid_home_phone],[name=grid_home_tablet]').on('change input',updateSwitch);
 updateSwitch();
 const cover=$('#hs-cover-preview'),coverImage=cover.find('img');
 function coverState(){
  const hasImage=Number($('#hs-background-id').val())>0;
  $('#hs-cover-clear,[data-cover-options]').prop('hidden',!hasImage);
  $('#hs-cover-pick').text(hasImage?(isEnglish?'Replace image':'Bild wechseln'):(isEnglish?'Choose image':'Bild auswählen'));
  const color=$('#hs-color').val();
  cover.css('background',color);
  $('[data-swatch]').each(function(){this.setAttribute('aria-pressed',String(this.dataset.swatch===color))});
 }
 $('#hs-color').on('input change',coverState);
 $('[data-swatch]').on('click',function(){$('#hs-color').val(this.dataset.swatch).trigger('input')});
 coverState();
 $('#hs-cover-alpha').on('input change',function(){coverImage.css('opacity',this.value/100)});
 $('#hs-cover-blur').on('input change',function(){coverImage.css('filter','blur('+this.value+'px)')});
 $('#hs-cover-clear').on('click',()=>{$('#hs-background-id').val('0');coverImage.hide().removeAttr('src');coverState()});
 $('#hs-cover-pick').on('click',()=>{
  const frame=wp.media({title:(isEnglish?'Choose background image':'Hintergrundbild wählen'),multiple:false,library:{type:'image'}});
  frame.on('select',()=>{
   const picture=frame.state().get('selection').first().toJSON();
   $('#hs-background-id').val(picture.id);coverImage.attr('src',picture.sizes?.large?.url||picture.url).show();coverState();
  });
  frame.open();
 });
 const identity=document.getElementById('sb-identity');
 if(identity){
  const field=identity.querySelector('[name="site_icon"]');
  const preview=identity.querySelector('[data-site-icon-preview]');
  const clear=identity.querySelector('[data-site-icon-clear]');
  identity.querySelector('[data-site-icon-select]').onclick=()=>{
   const frame=wp.media({title:isEnglish?'Select site icon':'Website-Icon auswählen',multiple:false,library:{type:'image'}});
   frame.on('select',()=>{
    const image=frame.state().get('selection').first().toJSON();
    field.value=image.id;preview.src=image.sizes?.thumbnail?.url||image.url;
    clear.hidden=false;
   });
   frame.open();
  };
  clear.onclick=()=>{field.value='0';preview.src=preview.dataset.defaultIcon;clear.hidden=true};
 }
 const place=document.getElementById('sb-place-form');
 if(place){
  const picker=place.elements.form_id,edit=place.querySelector('[data-original]');
  const rows=Array.from(place.querySelectorAll('[data-kind]'));
  const search=place.querySelector('[data-find-post]'),kind=place.querySelector('[data-post-kind]');
  const submit=place.querySelector('[type=submit]'),message=place.querySelector('[role=status]');
  function refreshTargets(){
   const selected=picker.selectedOptions[0],ready=selected?.dataset.live==='1';
   edit.hidden=!selected?.dataset.edit;
   if(edit.hidden)edit.removeAttribute('href');else edit.href=selected.dataset.edit;
   let count=0,shown=0;
   for(const row of rows){
    const box=row.querySelector('input');
    box.disabled=!ready||row.dataset.used==='1'||(row.dataset.legacy!=='0'&&row.dataset.legacy!==picker.value);
    if(box.disabled)box.checked=false;
    if(box.checked)count++;
    row.hidden=place.querySelector('[data-picked-only]').checked?!box.checked:!!(kind.value&&kind.value!==row.dataset.kind)||!row.querySelector('label').textContent.toLowerCase().includes(search.value.trim().toLowerCase());
    if(!row.hidden)shown++;
   }
   submit.disabled=!count;
   message.textContent=ready?count+(isEnglish?' selected':' ausgewählt')+(shown?'':(isEnglish?' · No matches':' · Keine Treffer')):(isEnglish?'Select a published form.':'Bitte ein veröffentlichtes Formular wählen.');
  }
  place.addEventListener('change',e=>{
   if(e.target===picker)for(const row of rows)row.querySelector('input').checked=false;
   refreshTargets();
  });
  kind.addEventListener('change',()=>{place.querySelector('[data-picked-only]').checked=false});
  search.addEventListener('input',()=>{place.querySelector('[data-picked-only]').checked=false;refreshTargets()});
  search.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()};
  place.onsubmit=e=>{
   const titles=rows.filter(row=>row.querySelector('input').checked).map(row=>row.querySelector('label span').textContent);
   if(submit.disabled||!confirm((isEnglish?'Insert form at the end of these items?':'Formular am Ende dieser Inhalte einfügen?')+'\n\n'+titles.join('\n')))e.preventDefault();
  };
  refreshTargets();
 }
 $('#hs-form-id').on('change',function(){
  const item=$(this).find(':selected');
  $('#hs-form-edit').attr('href',item.attr('data-edit')||'').prop('hidden',!item.attr('data-edit')).toggle(!!item.attr('data-edit'));
  $('#hs-current-spam').text(item.attr('data-spam')||(isEnglish?'No form selected':'kein Formular ausgewählt'));
  $('#hs-bind select[name=spam]').val('keep');
 }).trigger('change');
 const logoPreview=$('#ps-logo-preview'),logoImage=logoPreview.find('img');
 const logoWidth=$('#ps-logo-width'),logoName=$('#ps-logo-show-name'),logoPresets=$('[data-logo-width]');
 function refreshLogo(){
  const width=Number(logoWidth.val());
  const hasLogo=!!logoImage.attr('src');
  logoImage.prop('hidden',!hasLogo).attr('width',width);
  logoPreview.find('span').prop('hidden',hasLogo&&!logoName.prop('checked'));
  $('#ps-logo-width-value').text(width+' px');
  logoPresets.each(function(){this.setAttribute('aria-pressed',String(Number(this.dataset.logoWidth)===width))});
 }
 logoWidth.on('input change',refreshLogo);
 logoName.on('change',refreshLogo);
 logoPresets.on('click',function(){logoWidth.val(this.dataset.logoWidth).trigger('input')});
 if(logoPreview.length)refreshLogo();
 $('#ps-pick-logo').on('click',()=>{
  const frame=wp.media({title:(isEnglish?'Choose logo':'Logo auswählen'),multiple:false,library:{type:'image'}});
  frame.on('select',()=>{
   const image=frame.state().get('selection').first().toJSON();
   $('#ps-logo-id').val(image.id);
   logoImage.attr('src',image.sizes?.medium?.url||image.url);
   refreshLogo();
  });
  frame.open();
 });
 $('#ps-clear-logo').on('click',()=>{
  $('#ps-logo-id').val('0');
  const source=logoPreview.attr('data-site-logo');
  if(source)logoImage.attr('src',source);else logoImage.removeAttr('src');
  refreshLogo();
 });
 const families=$('#hs-type .hs-type-row > select');
 const available=$('#hs-type').data('faces')||{};
 function previewType(){
  families.each(function(){
   const font=this.value||families[0].value;
   const weights=$(this).siblings('.sb-weight').find('select');
   const weight=weights.val()||'inherit';
   $(this).siblings('span').css({'font-family':font==='System Default'?'system-ui':font||'inherit','font-weight':weight});
   const controls=$(this).siblings('.sb-fluid');
   const enabled=controls.find(':checkbox').prop('checked');
   controls.find('.sb-limits').prop('hidden',!enabled);
   const sliders=controls.find('[type=range]');
   sliders.each(function(){$(this).siblings('output').text(this.value+' px');});
   const sample=controls.find('.sb-sample');
   const active=controls.data('current')||sliders[1];
   sample.css({'font-family':font==='System Default'?'system-ui':font||'inherit','font-weight':weight,'font-size':active.value+'px'});
   const list=available[font];
   $(this).siblings('.sb-import-tools').find('small').remove();
   const check=$('<small>').appendTo($(this).siblings('.sb-import-tools'));
   if(Array.isArray(list)){
    const requested=Number(weight)||({normal:400,bold:700})[weight];
    const missing=requested&&!list.map(Number).includes(requested);
    check.text((isEnglish?'Local weights · ':'Lokal · ')+list.join(', ')+(missing?' · '+requested+(isEnglish?' missing':' fehlt'):''));
    check.toggleClass('sb-warning',!!missing);
   }else if(/Google/.test((this.value?this:families[0]).selectedOptions[0]?.text||'')){
    check.text(isEnglish?'Google Fonts · not installed locally':'Google Fonts · noch nicht lokal installiert').addClass('sb-warning');
   }else check.text(isEnglish?'Theme or system font':'Theme- oder Systemschrift');
  });
 }
 $('#hs-type select,.sb-fluid :checkbox').on('change',previewType);
 $('.sb-fluid input[type=range]').on('input focus',function(){
  $(this).closest('.sb-fluid').data('current',this);
  previewType();
 });
 const picker=document.getElementById('sb-font-dialog');
 if(picker){
  let target;
  const status=picker.querySelector('[role=status]');
  const forms=picker.querySelectorAll('form');
  let familiesByName;
  function googleFamilies(list){
   if(!familiesByName){
    // Build the suggestions once, only when this picker is opened.
    const names=list.dataset.families;
    familiesByName=new Set(names?names.split('\n'):Array.from(list.options,o=>o.value));
    if(names){
     const fragment=document.createDocumentFragment();
     for(const name of familiesByName)fragment.append(new Option('',name));
     list.replaceChildren(fragment);
    }
   }
   return familiesByName;
  }
  $('#hs-type [data-import]').on('click',function(){
   target=this.closest('.hs-type-row').querySelector('select');
   status.hidden=true;
   forms.forEach(form=>{
    form.hidden=form.dataset.source!==this.dataset.import;
    form.reset();
    if(!form.hidden&&form.dataset.source==='google'&&googleFamilies(form.elements.family.list).has(target.value))form.elements.family.value=target.value;
   });
   picker.showModal();
   picker.querySelector('form:not([hidden]) input[name=family]').focus();
  });
  picker.querySelector('[data-close]').onclick=()=>picker.close();
  picker.oncancel=e=>{if(picker.getAttribute('aria-busy')==='true')e.preventDefault()};
  forms.forEach(form=>form.onsubmit=async e=>{
   e.preventDefault();
   const payload=new FormData(form);
   picker.setAttribute('aria-busy','true');
   $(picker).find('button').prop('disabled',true);
   status.hidden=false;
   status.textContent=isEnglish?'Installing locally…':'Wird lokal installiert …';
   try{
    const response=await fetch(window.ajaxurl,{method:'POST',body:payload});
    const text=await response.text();
    if(!text.trim().startsWith('{'))throw new Error(text.includes('<')?'':text.slice(0,200));
    const result=JSON.parse(text);
    if(!result.success)throw new Error();
    const {family,css}=result.data;
    available[family]=result.data.weights;
    document.getElementById('sb-font-css').textContent=css;
    families.each(function(){
     let option=Array.from(this.options).find(item=>item.value===family);
     if(!option){option=new Option(family,family);this.add(option);}
     option.text=family+(isEnglish?' · Local':' · Lokal');
    });
    target.value=family;
    previewType();
    picker.close();
    target.focus();
   }catch(error){
    status.textContent=error.message|| (isEnglish?'Import failed. Check the file or connection.':'Import fehlgeschlagen. Bitte Datei oder Verbindung prüfen.');
   }finally{
    picker.setAttribute('aria-busy','false');
    $(picker).find('button').prop('disabled',false);
   }
  });
 }
 previewType();
 const links=$('#ps-studio .nav-tab'),sections=$('#ps-studio .hs-section'),support=$('#ps-studio .sb-support-link');
 const toolbar=document.getElementById('wp-admin-bar-smartbeaver');
 const trigger=toolbar?.querySelector(':scope > a');
 const shortcuts=toolbar?.querySelectorAll('[id^="wp-admin-bar-smartbeaver-tab-"] > a')||[];
 const areas=document.querySelectorAll('#ps-studio .sb-area');
 const panels=document.querySelectorAll('#ps-studio .sb-sub');
 const remembered=new Map();
 const captions=document.querySelector('.sb-captions');
 function exampleCaption(){
  const parts=[];
  if(captions.querySelector('[name=series]').checked)parts.push(isEnglish?'Series':'Serie');
  if(captions.querySelector('[name=model]').checked)parts.push(isEnglish?'Model name':'Modelname');
  captions.querySelector('output').textContent=(parts.length?parts.join(' · ')+'　':'')+'01 / 03';
 }
 if(captions){captions.addEventListener('change',exampleCaption);exampleCaption()}
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 const studioTime=document.getElementById('hs-studiofade');
 let studioMotion;
 function fadePanel(panel){
  studioMotion?.cancel();
  const duration=Number(studioTime?.value);
  if(duration&&!reduced.matches&&panel?.animate){
   studioMotion=panel.animate([{opacity:0},{opacity:1}],{duration,easing:'ease-out'});
  }
 }
 reduced.addEventListener('change',()=>studioMotion?.cancel());
 const canonicalTab=hash=>hash==='#system-check'?'#check':hash;
 let lastTab;
 function tab(){
  const hash=canonicalTab(location.hash).slice(1);
  const showCaptions=hash==='hs-captions'||hash==='captions';
  const target=showCaptions||hash==='pairs'?'photos':hash;
  if(showCaptions&&captions)captions.open=true;
  const hasLink=links.toArray().some(link=>link.hash==='#'+target);
  const key=hasLink?target:$('#ps-studio').attr('data-start');
  const section=hash==='pairs'&&hasLink?'pairs':key;
  sections.each(function(){
   const hidden=this.dataset.tab!==section;
   if(this.hidden!==hidden)this.hidden=hidden;
  });
  if(lastTab&&lastTab!==section)fadePanel(sections.toArray().find(el=>!el.hidden));
  if(section==='project'&&lastTab!==section)requestAnimationFrame(()=>{
   const card=document.querySelector('.sb-project-gift');
   if(card&&card.querySelector('.sb-support-donate').getBoundingClientRect().bottom>innerHeight-12)
    card.scrollIntoView({block:'center',behavior:'instant'});
  });
  lastTab=section;
  support.attr('aria-current',key==='project'?'page':null);
  for(const a of shortcuts){
   if(a.hash==='#'+key)a.setAttribute('aria-current','page');
   else a.removeAttribute('aria-current');
  }
  links.each(function(){
   const active=this.hash==='#'+key;
   $(this).toggleClass('nav-tab-active',active).attr('aria-current',active?'page':null);
   if(active){
    const area=this.parentElement.dataset.group;
    remembered.set(area,this.hash);
    for(const button of areas)button.setAttribute('aria-pressed',String(button.dataset.area===area));
    for(const panel of panels)panel.hidden=panel.dataset.group!==area;
   }
  });
 }
 tab();
 const root=links.closest('#ps-studio')[0];
 root.dataset.tabsReady='1';
 root.addEventListener('sb-panel-change',event=>fadePanel(event.target));
 const fieldValue=(form,name)=>form.elements.namedItem(name)?.value;
 const seriesTitle=form=>fieldValue(form,'action')==='ps_manage'&&fieldValue(form,'op')==='series';
 const siteIdentity=form=>fieldValue(form,'action')==='ps_wordpress'&&fieldValue(form,'section')==='identity';
 const formsToSave=Array.from(root.querySelectorAll('.hs-section form')).filter(f=>f.id!=='hs-bind'&&!f.querySelector('button[name="preset"]')&&
  (seriesTitle(f)||siteIdentity(f)||/^ps_(blur|grid|pairs|navigation|social_profiles|captions|heights|core|binding|type|save|setup|webp_settings|mobile)$/.test(fieldValue(f,'action'))));
 // Announce action results separately so screen readers don't repeat the tab instructions.
 const saveLine=$('<div class="sb-save-line"></div>').insertAfter(root.querySelector('.sb-nav'));
 const status=$('<span role="status" aria-atomic="true" class="sb-save-status"></span>').appendTo(saveLine);
 const hint=$('<span class="sb-save-hint"></span>').appendTo(saveLine);
 const tabHints={
  pairs:['Beim Reiterwechsel speichert SmartBeaver deine Bildpaare. Nur vollständige Paare werden angezeigt.','Picture pairs save when you switch tabs. Only complete pairs appear on the site.'],
  photos:['Änderungen bleiben beim Galeriewechsel erhalten. Beim Reiterwechsel speichert SmartBeaver automatisch.','Changes stay with you as you browse galleries. Switching Studio tabs saves them automatically.'],
  series:['Geänderte Serientitel werden beim Reiterwechsel gespeichert.','Changes to existing series titles save when you switch tabs.'],
  wordpress:['Beim Reiterwechsel wird nur die Website-Identität gespeichert.','Only site identity settings save when you switch tabs.'],
  images:['Bildgrößen und Auslieferung werden beim Reiterwechsel gespeichert.','Image sizes and delivery settings save when you switch tabs.'],
  setup:['Seitenzuordnung und Logo werden beim Reiterwechsel gespeichert.','Page assignments and logo settings save when you switch tabs.'],
  fonts:['Die Schriftauswahl wird beim Reiterwechsel gespeichert.','Font choices save when you switch tabs.'],
  grid:['Layoutänderungen werden beim Reiterwechsel gespeichert.','Layout changes save when you switch tabs.'],
  background:['Die Gestaltung wird beim Reiterwechsel gespeichert.','Design settings save when you switch tabs.'],
  social:['Profiländerungen werden beim Reiterwechsel gespeichert.','Profile changes save when you switch tabs.'],
  mobile:['Mobile Einstellungen werden beim Reiterwechsel gespeichert.','Mobile settings save when you switch tabs.']
 };
 function updateHint(){
  const active=formsToSave.some(f=>f.closest('.hs-section')?.dataset.tab===lastTab);
  let text=active?tabHints[lastTab]?.[Number(isEnglish)]||'':'';
  if(active&&lastTab==='navigation'){
   const label=menuPanel?.querySelector('#sb-tree [data-save]')?.textContent.trim();
   const action=label?(isEnglish?'Select “'+label+'” to apply menu changes. ':'Mit „'+label+'“ übernimmst du Menüänderungen. '):'';
   text=action+tabHints.background[Number(isEnglish)];
  }
  hint.text(text);
 }
 menuPanel?.addEventListener('sb-menu-saved',()=>queueMicrotask(updateHint));
 function reportSave(state='',message=''){
  status.attr('data-state',state).text(message);
 }
 function reportSaved(source){
  // A menu draft may still be open after the separate appearance form was saved.
  const messages={
   '#navigation':['Navigationseinstellungen gespeichert.','Navigation settings saved.'],
   '#wordpress':['Website-Identität gespeichert.','Site identity saved.'],
   '#series':['Serientitel gespeichert.','Series titles saved.'],
   '#optimize':['WebP-Qualität gespeichert.','WebP quality saved.'],
   language:['Sprache gespeichert.','Language saved.']
  };
  const title=links.toArray().find(link=>link.hash===source)?.textContent.trim();
  const text=title?(isEnglish?'Saved changes in “'+title+'”.':'Änderungen unter „'+title+'“ gespeichert.'):(isEnglish?'Saved.':'Gespeichert.');
  reportSave('saved',messages[source]?.[Number(isEnglish)]||text);
 }
 updateHint();
 // Some saves require a reload. Show that result once, on the destination tab.
 if(history.state?.sbStudioSaved){
  const {sbStudioSaved,...rest}=history.state;
  history.replaceState(rest,'');
  reportSaved(sbStudioSaved);
 }
 $(root).on('input change sb-selection',()=>{
  if(status.attr('data-state')==='saved')reportSave();
 });
 // Manual save, tab change, live preview and crop preview all read the same ordered IDs.
 const photosForm=root.querySelector('.hs-set')?.closest('form');
 photosForm?.addEventListener('formdata',({formData})=>{
  for(const section of photosForm.querySelectorAll('.hs-set')){
   const ids=new Set(Array.from(section.querySelectorAll('.hs-sort input:checked'),el=>el.value));
   formData.set('photos['+section.dataset.gallery+']',[...ids].join(','));
  }
 });
 const payload=f=>{
  const data=new FormData(f);
  if(seriesTitle(f))data.set('mode','rename');
  return data;
 };
 const snapshot=f=>JSON.stringify([...payload(f)]);
 const saved=new Map();
 function capture(){for(const f of formsToSave)saved.set(f,snapshot(f))}
 capture();
 // The gallery browser groups existing controls without changing the saved values.
 photosForm?.addEventListener('sb-gallery-ready',()=>saved.set(photosForm,snapshot(photosForm)),{once:true});
 // The crop dialog commits only one homepage addition. Keep unrelated edits dirty.
 photosForm?.addEventListener('sb-home-added',()=>{
  if(!saved.has(photosForm))return;
  const entries=JSON.parse(saved.get(photosForm));
  for(const entry of entries){
   if(['photos[home]','gallery_revision'].includes(entry[0]))entry[1]=photosForm.elements.namedItem(entry[0]).value;
  }
  saved.set(photosForm,JSON.stringify(entries));
 });
 // Loaded design files remain previews until explicitly applied.
 let beforeImport;
 root.addEventListener('sb-before-import',()=>beforeImport=new Map(formsToSave.map(f=>[f,snapshot(f)])));
 root.addEventListener('sb-after-import',()=>{
  for(const f of formsToSave)if(snapshot(f)!==beforeImport.get(f))saved.set(f,snapshot(f));
 });
 let current='#'+lastTab,busy=false;
 async function switchTab(next){
  next=canonicalTab(next);
  if(busy||next===current)return;
  if(current==='#import'){
   const importer=root.querySelector('#sb-image-import');
   if(importer&&!importer.dispatchEvent(new Event('sb-leave-import',{cancelable:true})))return;
   // Gallery forms and series lists must pick up the freshly saved revision.
   if(importer?.dataset.reload){
    const url=new URL(location.href);
    url.hash=next;
    for(const key of [...url.searchParams.keys()])if(/saved$|^configured$/.test(key))url.searchParams.delete(key);
    history.replaceState(null,'',url);
    location.reload();
    return;
   }
  }
  if(current==='#navigation'&&menuPanel&&!menuPanel.dispatchEvent(new Event('sb-leave-tree',{cancelable:true})))return;
  const section=sections.toArray().find(el=>!el.hidden);
  const changes=formsToSave.filter(f=>(section?.contains(f)||(current==='#images'&&f.id==='sb-grid'))&&saved.get(f)!==snapshot(f));
  if(changes.some(f=>!f.reportValidity()||!f.dispatchEvent(new Event('sb-before-save',{cancelable:true}))))return;
  if(changes.length){
   let refresh=false;
   busy=true;
   reportSave('saving',isEnglish?'Saving…':'Wird gespeichert …');
   root.inert=true;
   try{
    for(const f of changes){
     const data=payload(f);
     const response=await fetch(f.getAttribute('action'),{method:'POST',body:data,credentials:'same-origin',headers:{'X-SmartBeaver-Save':'1'}});
     if(response.ok&&!response.redirected&&response.headers.get('content-type')?.includes('application/json')){
      const result=await response.json();
      if(!result.success||result.data?.saved!==true)throw Error();
      if(f.id==='hs-navigation'&&result.data.refresh)refresh=true;
      if(f.id==='sb-pairs'&&result.data.revision){
       f.elements.namedItem('revision').value=result.data.revision;
       data.set('revision',result.data.revision);
      }
      if(seriesTitle(f)&&result.data.revision){
       f.elements.namedItem('revision').value=result.data.revision;
       data.set('revision',result.data.revision);
       f.closest('.sb-entry').querySelector('.sb-tools > strong').textContent=result.data.title;
      }
      if(f.id==='sb-grid')f.dispatchEvent(new Event('sb-grid-saved'));
      saved.set(f,JSON.stringify([...data]));
      root.dispatchEvent(new Event('sb-settings-saved'));
      continue;
     }
     // Older handlers or proxies may still return the normal WordPress redirect.
     const url=new URL(response.url);
     if(!response.ok||!response.redirected||url.origin!==location.origin||url.searchParams.get('page')!=='ps-studio'||!Array.from(url.searchParams.keys()).some(k=>/^(?:saved|configured|[a-z]+_saved)$/.test(k))){
      const doc=new DOMParser().parseFromString(await response.text(),'text/html');
      throw Error(doc.querySelector('.wp-die-message')?.textContent?.trim().slice(0,200)||'');
     }
     if(f.id==='sb-grid')f.dispatchEvent(new Event('sb-grid-saved'));
     saved.set(f,JSON.stringify([...data]));
     root.dispatchEvent(new Event('sb-settings-saved'));
    }
    reportSaved(current);
   }catch(error){
    reportSave('error',(isEnglish?'Save failed. ':'Speichern fehlgeschlagen. ')+(error.message||(isEnglish?'Please try again.':'Bitte erneut versuchen.')));
    status[0].scrollIntoView({block:'nearest'});
    return;
   }finally{root.inert=false;busy=false}
   if(refresh||changes.some(f=>seriesTitle(f)||siteIdentity(f)||/_(type|core|heights|setup|binding|save)$/.test(fieldValue(f,'action')))){
    const dest=new URL(location.href);
    dest.hash=next;
    for(const key of [...dest.searchParams.keys()])if(/saved$|^configured$/.test(key))dest.searchParams.delete(key);
    history.replaceState({sbStudioSaved:current},'',dest);location.reload();return;
   }
  }else if(status.attr('data-state')!=='notice')reportSave();
  current=next;
  if(location.hash!==next)location.hash=next;
  tab();
  updateHint();
  if(next==='#pairs'||(next==='#photos'&&document.activeElement?.closest('[data-tab="pairs"]')))root.scrollIntoView({block:'start'});
 }
 root.addEventListener('sb-delivery',async event=>{
  await switchTab('#images');
  if(current!=='#images')return;
  const target=event.detail;
  target.open=true;target.querySelector('summary').focus();
  target.scrollIntoView({block:'start'});
 });
 for(const button of areas)button.addEventListener('click',()=>{
  const first=document.getElementById(button.getAttribute('aria-controls')).querySelector('a');
  switchTab(remembered.get(button.dataset.area)||first.hash);
 });
 links.add(support).add(root.querySelectorAll('[data-guide] a,a[href="#pairs"],.hs-section[data-tab="pairs"] a[href="#photos"]')).on('click',function(e){
  if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
  e.preventDefault();switchTab(this.hash);
 });
 // Leave the native hover timer in charge when a mouse re-enters immediately.
 const dropdown=toolbar?.querySelector(':scope > .ab-sub-wrapper');
 function restoreMenu(){
  if(!dropdown?.hidden)return;
  dropdown.hidden=false;
  trigger.setAttribute('aria-expanded',String(toolbar.classList.contains('hover')));
 }
 trigger?.addEventListener('pointerenter',restoreMenu);
 trigger?.addEventListener('focus',restoreMenu);
 // Use the normal save and validation flow even on Studio URLs with extra query parameters.
 for(const a of shortcuts)a.addEventListener('click',async e=>{
  if(e.defaultPrevented||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
  e.preventDefault();
  if(e.detail&&a.matches(':hover')&&matchMedia('(hover:hover)').matches)dropdown.hidden=true;
  else toolbar.classList.remove('hover');
  trigger?.setAttribute('aria-expanded','false');
  await switchTab(a.hash);
  if(current===a.hash){
   const active=links.filter('.nav-tab-active')[0];
   const group=active?.parentElement;
   const focus=group?.hasAttribute('data-direct')?[...areas].find(button=>button.dataset.area===group.dataset.group):active;
   focus?.focus({preventScroll:true});
   root.scrollIntoView({block:'start'});
  }
 });
 $(window).on('hashchange',()=>{
  if(location.hash===current)return;
  const target=location.hash||'#'+(root.dataset.start||'background');
  history.replaceState(null,'',current);
  switchTab(target);
 });
 const groups=$('#hs-navigation .hs-order');
 // Only change the chosen language, even if another tab changed the other one.
 const languageForm=root.querySelector('.sb-language');
 if(languageForm&&window.fetch){
  const fields=[...languageForm.querySelectorAll('select')];
  const button=languageForm.querySelector('button');
  button.hidden=true;
  button.style.display='none';
  const original=new Map(fields.map(field=>[field,field.value]));
  const manual=new Set();
  root.addEventListener('input',event=>{
   const field=event.target;
   if(event.isTrusted&&field.form&&field.form!==languageForm&&field.name&&!formsToSave.includes(field.form))manual.add(field);
  });
  languageForm.addEventListener('change',async event=>{
   const field=event.target;
   if(!original.has(field)||field.value===original.get(field))return;
   if(busy){field.value=original.get(field);updateSwitch();return}
   const data=new FormData(languageForm);
   data.set('language_field',field.name);
   data.delete(field.name==='admin'?'site':'admin');
   busy=true;
   for(const select of fields)select.disabled=true;
   reportSave('saving',isEnglish?'Saving language…':'Sprache wird gespeichert …');
   try{
    const response=await fetch(languageForm.getAttribute('action'),{method:'POST',body:data,credentials:'same-origin',headers:{'X-SmartBeaver-Save':'1'}});
    if(!response.ok||response.redirected)throw Error();
    const result=await response.json();
    if(!result.success||result.data?.saved!==true)throw Error();
    original.set(field,field.value);
    if(field.name==='admin'&&field.value!==root.lang){
     const pending=formsToSave.some(f=>saved.get(f)!==snapshot(f))||[...manual].some(f=>f.isConnected);
     if(pending){
      reportSave('notice',isEnglish?'Language saved. Save your edits and reload to see the new studio language.':'Sprache gespeichert. Speichere deine offenen Änderungen und lade das Studio neu.');
      return;
     }
     const url=new URL(location.href);
     for(const key of [...url.searchParams.keys()])if(/saved$|^configured$/.test(key))url.searchParams.delete(key);
     url.hash=current;
     history.replaceState({sbStudioSaved:'language'},'',url);
     location.reload();
     return;
    }
    reportSaved('language');
   }catch{
    field.value=original.get(field);
    updateSwitch();
    reportSave('error',isEnglish?'Could not save the language. Please try again.':'Sprache konnte nicht gespeichert werden. Bitte erneut versuchen.');
   }finally{
    busy=false;
    for(const select of fields)select.disabled=false;
   }
  });
 }
 const menuForm=document.getElementById('hs-navigation'),looks={
  glass:['#ffffff','#191919','#d6d5d1',78,14,1,2,14,24],
  paper:['#fbfaf7','#242420','#dbd9d3',100,0,1,0,16,24],
  ink:['#171717','#ffffff','#5b5b5b',94,6,0,0,16,22]
 };
 const lookFields=['paper','text','rule','alpha','blur','border','radius','pad','gap'];
 const menuField=key=>menuForm.elements['menu_'+key];
 const labelOf=row=>{const el=row.querySelector('.sb-menu-name');return el.value.trim()||el.placeholder};
 function positionSample(){
  const width=menuField('limit').value,stage=menuForm.querySelector('.sb-menu-stage');
  stage.dataset.align=menuField('align').value;
  stage.style.setProperty('--sb-inset',((1920-Number(width))/38.4)+'%');
  menuField('limit').nextElementSibling.textContent=width+' px';
  for(const btn of menuForm.querySelectorAll('[data-limit]'))btn.setAttribute('aria-pressed',String(btn.dataset.limit===width));
 }
 function surface(){
  const custom=menuField('style').value==='custom',sample=menuForm.querySelector('.hs-menu-preview');
  const preview=menuForm.querySelector('.sb-sub-preview'),slider=menuForm.querySelector('#sb-menu-sub-radius');
  const radius=menuField('sub_radius').value,joined=menuField('joined').value==='1';
  slider.value=radius==='auto'?(custom?menuField('radius').value:10):radius;
  slider.nextElementSibling.textContent=slider.value+' px';
  menuForm.querySelector('[data-sub-reset]').disabled=radius==='auto';
  menuForm.querySelector('#sb-menu-joined').checked=joined;
  preview.classList.toggle('is-joined',joined);
  preview.classList.toggle('is-custom',custom);
  preview.style.setProperty('--sb-sub-radius',slider.value+'px');
  positionSample();
  menuForm.querySelector('[data-nav-auto]').hidden=custom;
  menuForm.querySelector('[data-nav-custom]').hidden=!custom;
  sample.classList.toggle('is-custom',custom);
  for(const name of lookFields){
   const el=menuField(name),unit=el.dataset.menuUnit;
   const val=el.value+(unit||'');
   if(unit)el.previousElementSibling.textContent=val;
   sample.style.setProperty('--sb-'+name,val);
   preview.style.setProperty('--sb-'+name,val);
  }
  for(const button of menuForm.querySelectorAll('[data-look]')){
   const key=button.dataset.look;
   button.setAttribute('aria-pressed',String(key==='auto'?!custom:custom&&lookFields.every((name,i)=>menuField(name).value===String(looks[key][i]))));
  }
 }
 $('#sb-links').on('click','[data-limit]',function(){
  menuField('limit').value=this.dataset.limit;
  positionSample();
 }).on('click','[data-look]',function(){
  const preset=looks[this.dataset.look];
  menuField('style').value=preset?'custom':'auto';
  if(preset)lookFields.forEach((name,i)=>menuField(name).value=preset[i]);
  menuPreview();
 }).on('input change','#sb-menu-sub-radius',function(){
  menuField('sub_radius').value=this.value;
  surface();
 }).on('click','[data-sub-reset]',function(){
  $(menuField('sub_radius')).val('auto').trigger('change');
 }).on('change','#sb-menu-joined',function(){
  menuField('joined').value=this.checked?'1':'0';
  surface();
 }).on('input change','[name^=menu_]',function(){
  if(this.name==='menu_limit'||this.name==='menu_align')positionSample();
  else if(this.name==='menu_wrap')menuPreview();
  else surface();
 });
 const review=menuForm?.querySelector('.sb-menu-review');
 if(review){
  const changes=new Map(),rows=review.querySelector('[data-renames]');
  const postOptions=menuForm.querySelector('#sb-rename-options');
  const fields=Array.from(groups.find('.sb-menu-name'));
  function stage(field,force=false){
   const row=field.closest('[data-item]'),key=row.dataset.item;
   const group=row.closest('.hs-order').dataset.group;
   const name=field.value.trim(),changed=force||name!==field.defaultValue.trim();
   const pending=changes.get(key);
   for(const other of fields){
    if(other!==field&&other.closest('[data-item]').dataset.item===key){
     other.value=changed&&name?field.value:other.defaultValue;
    }
   }
   if(!changed){
    pending?.item.remove();changes.delete(key);
   }else{
    const item=pending?.item||document.createElement('div');
    const title=document.createElement('strong'),info=document.createElement('span');
    const target=row.querySelector('.sb-menu-target');
    const previous=(name&&target.dataset.pageTitle)||field.defaultValue||field.placeholder;
    title.textContent=previous+' → '+(name||field.placeholder);
    info.textContent=name?target.textContent:
     (isEnglish?'Remove menu override only':'Nur den eigenen Menünamen entfernen');
    const choice=item.querySelector('select');
    item.replaceChildren(title,info);
    if(name&&key!=='series'&&postOptions.content.childElementCount>1){
     const label=document.createElement('label');
     label.textContent=isEnglish?'Also rename a post from a WordPress menu':'Beitrag aus einem WordPress-Menü mit umbenennen';
     const select=choice||document.createElement('select');
     if(!choice)select.append(postOptions.content.cloneNode(true));
     select.name='rename_post['+key+']';
     const detail=document.createElement('span');
     select.onchange=()=>{detail.textContent=select.selectedOptions[0]?.dataset.summary||''};
     select.onchange();
     label.append(select);item.append(label,detail);
    }
    if(force){
     const apply=document.createElement('input');
     apply.type='hidden';apply.name='apply_name['+group+']['+key+']';apply.value='1';
     item.append(apply);
    }
    if(!pending)rows.append(item);
    changes.set(key,{item});
   }
   review.hidden=!changes.size;
   menuPreview();
  }
  groups.on('input','.sb-menu-name',function(){stage(this)});
  groups.on('click','[data-apply-name]',function(){
   stage(this.closest('.hs-row').querySelector('.sb-menu-name'),true);
   review.focus();
  });
  review.querySelector('[data-discard-names]').onclick=()=>{
   for(const field of fields)field.value=field.defaultValue;
   rows.replaceChildren();changes.clear();review.hidden=true;menuPreview();
  };
  menuForm.addEventListener('sb-before-save',event=>{
   if(!review.hidden){event.preventDefault();review.closest('details').open=true;review.focus();review.scrollIntoView({block:'center'})}
  });
 }
 groups.on('keydown','.sb-menu-name',function(e){
  if(e.key==='Enter'&&!e.isComposing){e.preventDefault();this.blur()}
 });
 groups.on('click','[data-clear-name]',function(){
  const field=this.closest('.hs-row').querySelector('.sb-menu-name');
  field.value='';field.dispatchEvent(new Event('input',{bubbles:true}));field.focus();
 });
 function menuPreview(){
  if(!menuForm)return;
  surface();
  const sub=wpMenus.primary?[]:groups.filter('[data-group=sub]').children().has('input:checked').toArray();
  const rows=wpMenus.primary?[]:groups.filter('[data-group=main]').children().has('input:checked').toArray();
  const heading=groups.find('[data-item=series]')[0];
  const parent=heading?labelOf(heading):'Series';
  menuForm.querySelector('[data-menu-heading]').textContent=parent;
  const sample=menuForm.querySelector('.hs-menu-preview');
  sample.replaceChildren();
  const appendLabel=label=>{
   const item=document.createElement('span');
   item.textContent=menuField('wrap').value==='plain'?label:'[ '+label+' ]';sample.append(item);
  };
  for(const row of rows){
   if(row===heading&&!sub.length)continue;
   appendLabel(labelOf(row));
  }
  for(const item of wpMenus.items)appendLabel(item.label);
  const note=menuForm.querySelector('.sb-sub-sample');
  note.textContent=!sub.length?'':rows.includes(heading)?'↳ '+sub.map(labelOf).join(' · '):
   (isEnglish?'Enable “'+parent+'” to show the submenu.':'„'+parent+'“ aktivieren, um das Untermenü anzuzeigen.');
  const branch=items=>items.map(item=>item.label+(item.children.length?' ('+branch(item.children)+')':'')).join(' · ');
  for(const item of wpMenus.items){
   if(item.children.length)note.textContent+=(note.textContent?'  |  ':'')+item.label+' ↳ '+branch(item.children);
  }
  for(const row of groups.find('.hs-row')){
   const empty=!row.querySelector('.sb-menu-name').value.trim();
   row.querySelector('[data-clear-name]').hidden=empty;
   row.querySelector('small').hidden=empty;
   const apply=row.querySelector('[data-apply-name]');
   if(apply)apply.hidden=empty||row.querySelector('.sb-menu-name').value!==row.querySelector('.sb-menu-name').defaultValue;
  }
  groups.each(function(){
   const rows=$(this).children();
   rows.find('[data-dir]').prop('disabled',false);
   rows.first().find('[data-dir=up]').prop('disabled',true);
   rows.last().find('[data-dir=down]').prop('disabled',true);
  });
 }
 groups.sortable({handle:'.dashicons',axis:'y',stop:menuPreview});
 groups.on('change','input[type=checkbox]',menuPreview);
 groups.on('click','[data-dir]',function(){
  const row=$(this).closest('.hs-row');
  if(this.dataset.dir==='up')row.prev().before(row);else row.next().after(row);
  menuPreview();
  (this.disabled?row.find('button:enabled')[0]:this)?.focus();
 });
 setupMenus();
 if(menuForm){
  const policy=menuForm.elements.menu_drafts;
  function checkDrafts(event){
   if(!policy.checked)return;
   const defaults=menuForm.querySelector('[data-default-menu]');
   const changed=!defaults.hidden&&[...defaults.querySelectorAll('input[type=checkbox]')].some(el=>el.defaultChecked!==el.checked);
   if(policy.defaultChecked&&!changed)return;
   if(event.type==='sb-before-save'||!confirm(isEnglish?'This may move published and scheduled content outside the menu to draft. Save these settings?':'Seiten und Beiträge außerhalb des Menüs können auf Entwurf wechseln. Einstellungen speichern?')){
    event.preventDefault();
    menuForm.querySelector('[data-policy]').open=true;policy.focus();
   }
  }
  menuForm.addEventListener('sb-before-save',checkDrafts);
  menuForm.addEventListener('submit',checkDrafts);
 }
 const form=$('#hs-blur-form'),demo=$('#hs-blur-demo')[0];
 const fog=['blur','spread','opacity'].map(name=>form[0].elements[name]);
 function syncFog(){
  for(const btn of form[0].querySelectorAll('[data-contrast]')){
   const [blur,space,opacity]=btn.dataset.contrast.split(',');
   const active=fog[0].value===blur&&fog[2].value===opacity&&(fog[1].value===space||(!Number(blur)&&!Number(opacity)));
   btn.setAttribute('aria-pressed',String(active));
  }
 }
 form.on('click','[data-contrast]',function(){
  this.dataset.contrast.split(',').forEach((value,i)=>$(fog[i]).val(value).trigger('input'));
 });
 $(fog).on('input change',syncFog);syncFog();
 form.find('.sb-fade').each(function(){
  const range=this.querySelector('input'),choices=this.querySelectorAll('[data-fade]');
  const play=this.querySelector('.sb-fade-demo'),photo=play.querySelector('img');
  let motion;
  const sync=()=>{
   motion?.cancel();
   for(const button of choices)button.setAttribute('aria-pressed',String(button.dataset.fade===range.value));
   this.querySelector('[data-time]').textContent=Number(range.value)?(Number(range.value)/1000).toLocaleString(isEnglish?'en':'de')+' s':(isEnglish?'Off':'Aus');
   play.disabled=reduced.matches||!Number(range.value)||!photo.animate;
  };
  for(const button of choices)button.onclick=()=>{
   range.value=button.dataset.fade;
   range.dispatchEvent(new Event('input',{bubbles:true}));
   range.dispatchEvent(new Event('change',{bubbles:true}));
  };
  play.onclick=()=>{
   motion?.cancel();
   motion=photo.animate([{opacity:0},{opacity:1}],{duration:Number(range.value),easing:'ease-out'});
  };
  $(range).on('input change',sync);
  reduced.addEventListener('change',sync);
  sync();
 });
 form.on('click','[data-dock-reset]',function(){
  $(this).closest('.sb-dock').find('[data-default]').each(function(){
   $(this).val(this.dataset.default).trigger('change');
  });
 });
 form.on('input change','input[type=range]',function(){
  if(this.closest('.sb-dock')){
   $(this).siblings('output').text(this.value+' '+this.dataset.suffix);
   return;
  }
  const unit=this.dataset.unit;
  $(this).siblings('output').text(this.value+' '+unit);
  demo.style.setProperty('--hs-'+this.name,this.value+unit);
  demo.style.setProperty('--hs-panel',Number($('#hs-blur').val())||Number($('#hs-opacity').val())?'block':'none');
 });
 form.on('click','[data-reset]',function(){
  $(this).siblings('input').val(this.dataset.reset).trigger('input');
 });
 function addGalleryPhotos(section,files){
  if(!files.length)return;
  const list=section.querySelector('.hs-sort');
  section.dispatchEvent(new CustomEvent('sb-before-photos',{bubbles:true}));
  const existing=new Map(Array.from(list.querySelectorAll('input[type=checkbox]'),field=>[field.value,field]));
  const batch=document.createDocumentFragment();
  for(const file of files){
   const id=String(file.id);
   if(existing.has(id)){existing.get(id).checked=true;continue}
   const label=$('<label>').css('cursor','move').attr('data-photo-name',[file.title,file.filename].filter(Boolean).join(' '));
   const variants=file.variants||(file.sizes&&Object.keys(file.sizes));
   if(variants)label.attr('data-variants',variants.join(','));
   const field=$('<input>',{type:'checkbox',checked:true,value:id}).appendTo(label);
   $('<img>',{width:75,height:75,alt:file.alt||'',src:file.sizes?.thumbnail?.url||file.url}).css('object-fit','cover').appendTo(label);
   existing.set(id,field[0]);
   batch.append(label[0]);
  }
  section.querySelector('input[name^="reset["]').checked=false;
  list.append(batch);
  $(root).trigger('sb-selection');
  section.dispatchEvent(new CustomEvent('sb-photos-added',{bubbles:true}));
 }
 let photoPicker,photoSection;
 $('.hs-set .hs-add').on('click',function(){
  photoSection=this.closest('.hs-set');
  if(!photoPicker){
   // WordPress replaces the selection on plain clicks when multiple is just true.
   photoPicker=wp.media({
    title:isEnglish?'Select one or more photos':'Ein oder mehrere Fotos auswählen',
    button:{text:isEnglish?'Add selection':'Auswahl hinzufügen'},
    multiple:'toggle',library:{type:'image'}
   });
   photoPicker.on('select',()=>{
    addGalleryPhotos(photoSection,photoPicker.state().get('selection').toJSON());
   });
  }else{
   photoPicker.state().get('selection').reset();
  }
  photoPicker.open();
 });
 const unassigned=root.querySelector('[data-unassigned-photos]');
 if(!unassigned)return;
 const list=unassigned.querySelector('[data-unassigned-list]'),target=unassigned.querySelector('[data-unassigned-target]');
 const add=unassigned.querySelector('[data-unassigned-add]'),more=unassigned.querySelector('[data-unassigned-more]');
 const photoStatus=unassigned.querySelector('[data-unassigned-status]');
 const candidates=new Map();
 let nextPage=1,hasMore=true,loading=false;
 const tell=message=>{photoStatus.hidden=false;photoStatus.textContent=message};
 function refreshUnassigned(){
  const selected=new Set([...photosForm.querySelectorAll('.hs-sort input:checked')].map(field=>Number(field.value)));
  for(const [id,item] of candidates){
   item.label.hidden=selected.has(id);
   if(item.label.hidden)item.field.checked=false;
  }
  if(add)add.disabled=![...candidates.values()].some(item=>item.field.checked);
  unassigned.dispatchEvent(new Event('sb-image-selection'));
 }
 async function loadUnassigned(){
  if(!hasMore||loading)return;
  loading=true;more.disabled=true;
  tell(isEnglish?'Loading photos …':'Fotos werden geladen …');
  try{
   const body=new URLSearchParams({action:'ps_unassigned_photos',nonce:unassigned.dataset.nonce,page:nextPage});
   const response=await fetch(window.ajaxurl,{method:'POST',credentials:'same-origin',body});
   const result=await response.json();
   if(!response.ok||!result.success)throw Error();
   for(const photo of result.data.photos){
    if(candidates.has(photo.id))continue;
    const label=document.createElement('label'),field=document.createElement('input');
    field.type='checkbox';field.value=photo.id;field.dataset.publishImage='';
    const image=document.createElement('img'),title=document.createElement('span');
    image.src=photo.url;image.alt='';image.loading='lazy';title.textContent=photo.title;
    label.append(field,image,title);list.append(label);
    candidates.set(photo.id,{photo,label,field});
   }
   nextPage++;hasMore=result.data.more;more.hidden=!hasMore;
   more.textContent=isEnglish?'Load more photos':'Weitere Fotos laden';
   if(candidates.size||hasMore)photoStatus.hidden=true;
   else tell(isEnglish?'All photos already belong to a gallery.':'Alle Fotos sind bereits einer Galerie zugeordnet.');
   refreshUnassigned();
  }catch{tell(isEnglish?'Photos could not be loaded. Try again.':'Fotos konnten nicht geladen werden. Bitte erneut versuchen.')}
  finally{loading=false;more.disabled=false}
 }
 more.addEventListener('click',loadUnassigned);
 list.addEventListener('change',refreshUnassigned);
 photosForm.addEventListener('change',refreshUnassigned);
 $(root).on('sb-selection',refreshUnassigned);
 add?.addEventListener('click',()=>{
  const section=[...photosForm.querySelectorAll('.hs-set')].find(item=>item.dataset.gallery===target.value);
  const files=[...candidates.values()].filter(item=>item.field.checked).map(item=>item.photo);
  if(!section||!files.length)return;
  addGalleryPhotos(section,files);
  tell(isEnglish?`${files.length} added to ${target.selectedOptions[0].text}. Save the gallery to apply your changes.`:`${files.length} zur Auswahl für „${target.selectedOptions[0].text}“ hinzugefügt. Speichere die Galerie, um die Änderungen zu übernehmen.`);
  target.focus();
 });
 if(window.IntersectionObserver){
  const observer=new IntersectionObserver(entries=>{
   if(!entries.some(entry=>entry.isIntersecting))return;
   observer.disconnect();loadUnassigned();
  });
  observer.observe(unassigned);
 }
});

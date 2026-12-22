(()=>{
'use strict';
// The focus dialog and the gallery use exactly the same photo frames.
const layout=[[0,-2,19,46,-2],[16,23,19,43,2],[25,61,19,34,-1.6],[38,9,24,61,1.6],[58,49,15,31,-2.4],[79,55,21,48,-2.4],[62,-5,38,47,2],[5,62,12,26,-2]];
function tabletTable(width,touch){
 return touch&&width<=1366;
}
function tableFrame(i,factor,gap=1,tilt=3){
 let [x,y,w,h,r]=layout[i%layout.length];
 const group=Math.floor(i/layout.length);
 x=(x+100*group)*gap+w*(1-factor)/2;
 y+=h*(1-factor)/2+(y+h/2-50)*(gap-1)*.32;
 return {x,y,w:w*factor,h:h*factor,r:r*tilt/3*(group%2?-1:1)};
}
function fitTableFrame(frame,ratio,width,height){
 const {x,y,w,h,r}=frame;
 const units=ratio*height/width;
 const span=Math.max(w,h);
 // Keep the print's area where possible, with a bound on very narrow or wide crops.
 const fittedHeight=Math.min(Math.sqrt(w*h/units),span,span/units);
 const fittedWidth=fittedHeight*units;
 const left=Math.max(Math.min(0,x),x+(w-fittedWidth)/2);
 const top=Math.max(Math.min(0,y),Math.min(Math.max(100,y+h)-fittedHeight,y+(h-fittedHeight)/2));
 return {x:left,y:top,w:fittedWidth,h:fittedHeight,r};
}
function fitTablePage(frames,page,width,height){
 // Fit the tilted prints, including their hover enlargement, inside one board.
 const hoverScale=1.045;
 const padding=8;
 let left=Infinity,top=Infinity,right=-Infinity,bottom=-Infinity;
 for(const {x,y,w,h,r} of frames){
  const radians=r*Math.PI/180;
  const sin=Math.abs(Math.sin(radians)),cos=Math.abs(Math.cos(radians));
  const centerX=(x+w/2)*width/100,centerY=(y+h/2)*height/100;
  const halfWidth=hoverScale*(w*width*cos+h*height*sin)/200;
  const halfHeight=hoverScale*(h*height*cos+w*width*sin)/200;
  left=Math.min(left,centerX-halfWidth);right=Math.max(right,centerX+halfWidth);
  top=Math.min(top,centerY-halfHeight);bottom=Math.max(bottom,centerY+halfHeight);
 }
 const scale=Math.min(1,(width-2*padding)/(right-left),(height-2*padding)/(bottom-top));
 const centerX=(left+right)*50/width,centerY=(top+bottom)*50/height;
 return frames.map(({x,y,w,h,r})=>({
  x:page*100+50+(x-centerX)*scale,y:50+(y-centerY)*scale,w:w*scale,h:h*scale,r,
 }));
}
function formatRatio(format){
 const [w,h]=format.split(':').map(Number);
 return w/h||0;
}
const cleanMinWidth=320;
// Remove rounding seams without cropping images that need real letterboxing.
function withinCleanCropLimit(width,height,ratio){
 return width>0&&height>0&&ratio>0&&Math.max(height*ratio-width,width/ratio-height)<=2;
}
function cleanGridEdgeHeights(row){
 const bottom=Math.max(...row.map(frame=>frame.bottom));
 return row.map(frame=>{
  const gap=bottom-frame.bottom,height=bottom-frame.top;
  return gap>0&&gap<=2&&withinCleanCropLimit(frame.width,height,frame.ratio)?height:0;
 });
}
// Balance the rows so a short last row still spans the full gallery width.
function cleanGridLayout(width,minHeight,maxColumns,proportions){
 const count=proportions.length;
 const limit=Math.max(1,Math.min(count,maxColumns,Math.floor(width/cleanMinWidth)));
 for(let columns=limit;columns>0;columns--){
  const rowCount=Math.ceil(count/columns),short=Math.floor(count/rowCount),wideCount=count%rowCount;
  const rows=[],heights=[];
  let first=0,total=0;
  for(let row=0;row<rowCount;row++){
   const length=short+(row<wideCount?1:0);
   let tallest=0;
   for(let i=first;i<first+length;i++)tallest=Math.max(tallest,proportions[i]);
   const height=width/length*tallest;
   rows.push(length);heights.push(height);total+=height;first+=length;
  }
  if(total>=minHeight||columns===1){
   const extra=Math.max(0,(minHeight-total)/rowCount);
   return {rows,extraHeights:extra?heights.map(h=>h+extra):[]};
  }
 }
}
// Stack prints in columns that each fill the viewport height. Start another
// column before adding a print would push its width below the desktop minimum.
function cleanHorizontalMasonry(height,maxRows,ratios){
 const frames=[];
 const capacity=Math.min(height,maxRows);
 let left=0,first=0;
 while(first<ratios.length){
  let end=Math.min(first+Math.min(2,capacity),ratios.length);
  let total=ratios.slice(first,end).reduce((sum,ratio)=>sum+1/ratio,0);
  while(end<ratios.length&&end-first<capacity){
   const next=total+1/ratios[end];
   if(height/next<cleanMinWidth)break;
   total=next;
   end++;
  }
  const width=Math.max(cleanMinWidth,Math.round(height/total));
  let top=0,weight=0;
  for(let i=first;i<end;i++){
   weight+=1/ratios[i];
   const bottom=Math.max(top+1,Math.min(height-(end-1-i),Math.round(height*weight/total)));
   frames.push({left,top,width,height:bottom-top});
   top=bottom;
  }
  left+=width;
  first=end;
 }
 return frames;
}
function cleanHorizontalGrid(height,maxRows,count,ratio){
 const rows=Math.min(height,maxRows,count);
 const width=Math.max(cleanMinWidth,Math.round(height/rows*(ratio||1)));
 return Array.from({length:count},(_,index)=>{
  const row=index%rows,top=Math.round(row*height/rows);
  return {left:Math.floor(index/rows)*width,top,width,height:Math.round((row+1)*height/rows)-top};
 });
}
function cleanVerticalMasonry(width,minHeight,maxColumns,ratios){
 const columns=Math.max(1,Math.min(maxColumns,ratios.length,Math.floor(width/cleanMinWidth)));
 const heights=Array(columns).fill(0),last=Array(columns);
 const frames=ratios.map(ratio=>{
  const column=heights.indexOf(Math.min(...heights));
  const left=Math.round(column*width/columns),right=Math.round((column+1)*width/columns);
  const frame={left,top:heights[column],width:right-left,height:Math.max(1,Math.round((right-left)/ratio))};
  heights[column]+=frame.height;
  last[column]=frame;
  return frame;
 });
 // Fill the viewport even when a short column runs out of photos.
 last.forEach((frame,column)=>{frame.height+=Math.max(0,minHeight-heights[column])});
 return {frames,height:Math.max(minHeight,...heights)};
}
const site=document.getElementById('hs-site');
if(!site){
 const focus=document.getElementById('sb-focus');
 if(focus)focus.frameRatio=(view,width,height,clean,coarse)=>{
  if(view.style==='grid')return 1;
  if(clean||width<=700||view.style!=='table'||tabletTable(width,coarse))return null;
  const {w,h}=tableFrame(view.index,view.scale||1);
  return (width*w/100+.6)/(height*h/100+.6);
 };
 return;
}
const q=s=>site.querySelector(s),all=s=>[...site.querySelectorAll(s)];
const small=matchMedia('(max-width:700px)'),less=matchMedia('(prefers-reduced-motion: reduce)');
const phoneLandscape=matchMedia('(max-width:960px) and (max-height:500px) and (pointer:coarse)');
// A narrow desktop window is still a desktop. The Studio iframe simulates touch devices.
const tabletInput=matchMedia(window.frameElement?.name==='sb-site-preview'?'all':'(pointer:coarse)');
const tabletPortrait=matchMedia('(min-width:701px) and (max-width:1100px) and (orientation:portrait)');
const menu=q('.hs-menu'),nav=q('#hs-nav');
// Measurements can change the observed element's size. Defer those writes
// until the next frame and coalesce repeated notifications during a resize.
function observeLayout(update){
 let frame=null;
 return new ResizeObserver(()=>{
  if(frame!==null)return;
  frame=requestAnimationFrame(()=>{
   frame=null;
   update();
  });
 });
}
if(!nav.querySelector('a'))menu.hidden=nav.hidden=true;
function setupDropdown(details){
 const box=details.querySelector('div');
 const summary=details.querySelector('summary');
 let dropdownMotion,closing=false,hoverTimer;
 function resetMotion(){
  if(dropdownMotion){dropdownMotion.onfinish=null;dropdownMotion.cancel();dropdownMotion=null}
  closing=false;
 }
 function toggle(open){
  resetMotion();
  if(!details.open&&!open)return;
  if(open)for(const dropdown of dropdowns)if(dropdown.details!==details)dropdown.reset();
  details.open=true;
  box.style.left='';
  if(!small.matches){
   const r=box.getBoundingClientRect();
   if(r.right>innerWidth-12)box.style.left=(-14+innerWidth-12-r.right)+'px';
  }
  const duration=less.matches?0:parseFloat(getComputedStyle(site).getPropertyValue('--hs-submenu'));
  if(!duration||!box.animate){details.open=open;return}
  closing=!open;
  const frames=[{opacity:0,clipPath:'inset(0 0 100% 0)'},{opacity:1,clipPath:'inset(0 0 0% 0)'}];
  if(small.matches){
   frames[0].height='0px';frames[0].paddingBlock='0px';
   frames[1].height=box.getBoundingClientRect().height+'px';frames[1].paddingBlock=getComputedStyle(box).paddingBlock;
  }
  dropdownMotion=box.animate(frames,{duration,easing:'ease-in-out',direction:open?'normal':'reverse'});
  dropdownMotion.onfinish=()=>{details.open=open;closing=false;dropdownMotion=null};
 }
 details.addEventListener('pointerenter',e=>{
  if(small.matches||e.pointerType!=='mouse')return;
  clearTimeout(hoverTimer);
  if(!details.open||closing)toggle(true);
 });
 details.addEventListener('pointerleave',e=>{
  if(small.matches||e.pointerType!=='mouse')return;
  clearTimeout(hoverTimer);
  hoverTimer=setTimeout(()=>{
   if(!small.matches&&details.open&&!closing&&!details.matches(':hover')&&!details.querySelector('a:focus-visible'))toggle(false);
  },180);
 });
 summary.addEventListener('click',e=>{
  e.preventDefault();
  clearTimeout(hoverTimer);
  toggle(!details.open||closing);
 });
 details.addEventListener('focusout',e=>{
  if(!small.matches&&!details.contains(e.relatedTarget)&&!details.matches(':hover')&&details.open&&!closing)toggle(false);
 });
 return {details,summary,box,close(){
  clearTimeout(hoverTimer);
  if(details.open&&!closing)toggle(false);
 },reset(){
  clearTimeout(hoverTimer);
  resetMotion();
  details.open=false;
 }};
}
const dropdowns=Array.from(nav.querySelectorAll(':scope>details'),setupDropdown);
let mainMotion,mainOpen=false;
function settleMenu(){
 mainMotion=null;
 if(!mainOpen){
  nav.classList.remove('open');
  for(const dropdown of dropdowns)dropdown.reset();
 }
}
function mobileMenu(open,instant=false){
 mainOpen=open;
 menu.setAttribute('aria-expanded',String(open));
 const caption=site.dataset.lang==='de'?(open?'Schließen':'Menü'):(open?'Close':'Menu');
 menu.textContent=menu.dataset.plain==='1'?caption:'[ '+caption+' ]';
 if(open)nav.classList.add('open');
 const duration=instant||less.matches?0:parseFloat(getComputedStyle(site).getPropertyValue('--hs-mobilemenu'));
 if(!duration||!nav.animate){
  if(mainMotion){mainMotion.onfinish=null;mainMotion.cancel()}
  settleMenu();return;
 }
 if(mainMotion){mainMotion.reverse();return}
 mainMotion=nav.animate([{opacity:0,clipPath:'inset(0 0 100% 0)'},{opacity:1,clipPath:'inset(0 0 0% 0)'}],
  {duration,easing:'ease-in-out',direction:open?'normal':'reverse'});
 mainMotion.onfinish=settleMenu;
}
function close(){
 if(mainOpen)mobileMenu(false);
 else if(!mainMotion)for(const dropdown of dropdowns)dropdown.close();
}
menu.onclick=()=>mobileMenu(!mainOpen);
document.addEventListener('click',e=>{if(!nav.contains(e.target)&&!menu.contains(e.target))close()});
const gallery=q('.hs-gallery'),shots=all('.hs-gallery .hs-shot'),dialog=q('.hs-viewer');
const photoLink=shot=>shot.querySelector('.sb-photo-link')||shot;
const seriesOrder=JSON.parse(dialog.dataset.seriesOrder||'[]');
const pageSeries=Number(dialog.dataset.seriesId);
const seriesCatalog=new Map();
let viewerSeries=pageSeries,viewerGallery=null,seriesLoad=null;
let img=dialog.querySelector('img'),previous,photoFade;
function stopPhotoFade(){
 photoFade?.cancel();
 photoFade=null;
 previous?.remove();
 previous=null;
}
dialog.addEventListener('close',()=>{
 if(dialog.open)return;
 seriesLoad?.abort();
 seriesLoad=null;
 stopPhotoFade();
});
less.addEventListener('change',()=>{if(less.matches)stopPhotoFade()});
all('.hs-main a:not(.hs-shot,.sb-photo-link,.sb-front-photo-link),footer a').forEach(a=>{
 if(a.origin===location.origin && a.pathname.replace(/\/$/,'')===location.pathname.replace(/\/$/,'') && !a.hash)a.setAttribute('aria-current','page');
});
// Desktop and vertical light tables have independent, per-visit views.
let index=0,clean=site.dataset.start==='clean',verticalClean=false,offset=0;
let swipe=null,wheelTime=-Infinity,wheelDelta=0,wheelMoved=false;
function show(i){
 swipe=null;
 const photos=viewerGallery?.photos||shots;
 index=(i+photos.length)%photos.length;
 const shot=photos[index];
 const thumb=viewerGallery?null:shot.querySelector('img'),opening=!dialog.open;
 const duration=less.matches||!dialog.animate?0:parseFloat(getComputedStyle(site).getPropertyValue('--hs-photofade'))||0;
 const variants=viewerGallery?shot.variants||{}:JSON.parse(shot.dataset.variants||'{}');
 const ratio=viewerGallery?shot.ratio:Number(shot.dataset.ratio);
 const need=Math.ceil(Math.min(innerHeight,innerWidth/(ratio||1))*(window.devicePixelRatio||1));
 const match=Object.keys(variants).map(Number).sort((a,b)=>a-b).find(h=>h>=need);
 stopPhotoFade();
 img.onload=img.onerror=null;
 const next=new Image(),timing={duration,easing:'ease-out'};
 next.alt=thumb?.alt||shot.alt||'';
 if(!opening&&duration&&img.naturalWidth){
  previous=img;
  previous.style.height=previous.getBoundingClientRect().height+'px';
  previous.className='hs-previous';
  previous.setAttribute('aria-hidden','true');
  previous.before(next);
 }else img.replaceWith(next);
 img=next;
 const original=viewerGallery?shot.source:shot.dataset.full||photoLink(shot).href,source=variants[match]||original;
 // Show a cached, uncropped gallery image while the full resolution loads.
 const preview=thumb?.naturalWidth&&Math.abs(thumb.naturalWidth/thumb.naturalHeight-ratio)<.01?thumb.currentSrc:'';
 const reveal=()=>{
  if(img!==next||!dialog.open)return;
  next.onload=null;
  if(!duration||less.matches)return;
  if(opening&&photoFade?.playState==='running')return;
  photoFade=next.animate([{opacity:0},{opacity:1}],timing);
  if(previous){
   const old=previous;
   old.animate([{opacity:1},{opacity:0}],timing).onfinish=()=>{
    old.remove();
    if(previous===old)previous=null;
   };
  }
 };
 next.onerror=()=>{
  if(img!==next||!dialog.open)return;
  if(next.src!==original){next.src=original;return}
  next.onerror=null;
  if(preview&&preview!==original){next.onload=reveal;next.src=preview}
  else reveal();
 };
 next.onload=()=>{
  if(img!==next||!dialog.open)return;
  reveal();
  if(preview&&next.src===preview&&preview!==source)next.src=source;
 };
 next.src=preview||source;
 const count=String(index+1).padStart(2,'0')+' / '+photos.length;
 const caption=viewerGallery?(shot.caption||viewerGallery.title):shot.dataset.caption;
 const output=dialog.querySelector('output');
 output.textContent=caption ? caption+'　'+count : count;
 const series=shot.dataset?.series;
 const story=!viewerGallery&&site.classList.contains('is-home')&&(series||shot.dataset.story);
 dialog.classList.toggle('has-caption',!!(caption||story));
 if(story){
  const link=document.createElement('a');
  link.className='hs-story';
  link.href=story;
  const de=site.dataset.lang==='de';
  link.textContent=series?(de?'Zur Serie ↗':'View series ↗'):(de?'Zum Beitrag ↗':'View post ↗');
  output.append('　',link);
  next.className='hs-linked';
  next.onclick=()=>{if(next===img&&dialog.open&&!zoomed())link.click()};
 }
 if(opening){
  wheelTime=-Infinity;
  dialog.showModal();
  if(duration)photoFade=dialog.animate([{opacity:0},{opacity:1}],timing);
 }
}
const canStepPhoto=()=>((viewerGallery?.photos||shots).length>1||seriesOrder.some(id=>id!==viewerSeries));
async function stepPhoto(direction){
 if(!dialog.open||seriesLoad)return;
 const photos=viewerGallery?.photos||shots;
 const target=index+direction;
 if((target>=0&&target<photos.length)||!seriesOrder.some(id=>id!==viewerSeries)){
  show(target);
  return;
 }
 const ids=seriesOrder.includes(viewerSeries)?seriesOrder:[...seriesOrder,viewerSeries];
 const start=ids.indexOf(viewerSeries);
 const pending=new AbortController();
 seriesLoad=pending;
 try{
  for(let n=1;n<ids.length;n++){
   const id=ids[(start+n*direction+ids.length)%ids.length];
   let group=null;
   if(id!==pageSeries){
    group=seriesCatalog.get(id);
    if(!group){
     const url=new URL(dialog.dataset.seriesEndpoint,location.href);
     if(url.origin!==location.origin)break;
     url.searchParams.set('series',id);
     const response=await fetch(url,{signal:pending.signal,credentials:'omit'});
     if(response.status===404)continue;
     if(!response.ok)break;
     group=await response.json();
     if(!Array.isArray(group.photos))break;
     seriesCatalog.set(id,group);
    }
   }
   if(pending.signal.aborted||!dialog.open)return;
   const next=group?.photos||shots;
   if(!next.length)continue;
   viewerSeries=id;
   viewerGallery=group;
   show(direction===1?0:next.length-1);
   return;
  }
 }catch{
  // Keep the viewer usable if a neighbouring series cannot be loaded.
 }finally{
  if(seriesLoad===pending)seriesLoad=null;
 }
 if(!pending.signal.aborted&&dialog.open)show(target);
}
shots.forEach((shot,i)=>{
 const a=photoLink(shot);
 a.onclick=e=>{
 if(e.defaultPrevented||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||!a.hasAttribute('href'))return;
 e.preventDefault();
 viewerSeries=pageSeries;
 viewerGallery=null;
 show(i);
 };
});
q('.hs-close').onclick=()=>dialog.close();
// One change per wheel gesture, including the inertial tail on trackpads.
const zoomed=()=>window.visualViewport?.scale>1.01;
dialog.addEventListener('wheel',e=>{
 if(!dialog.open||!canStepPhoto()||e.defaultPrevented||e.ctrlKey||e.metaKey||e.shiftKey||zoomed())return;
 const caption=e.target.closest('output');
 if(caption&&caption.scrollHeight>caption.clientHeight)return;
 const {deltaMode,deltaX,deltaY}=e;
 if(Math.abs(deltaY)<=Math.abs(deltaX))return;
 e.preventDefault();
 const now=performance.now();
 if(now-wheelTime>160||Math.sign(deltaY)!==Math.sign(wheelDelta)){
  wheelDelta=0;
  wheelMoved=false;
 }
 wheelTime=now;
 if(wheelMoved)return;
 wheelDelta+=deltaY;
 if(deltaMode===0&&Math.abs(wheelDelta)<24)return;
 wheelMoved=true;
 stepPhoto(Math.sign(wheelDelta));
},{passive:false});
// Keep native pinch zoom, vertical scrolling and the viewer controls available.
dialog.addEventListener('touchstart',e=>{
 swipe=dialog.open&&canStepPhoto()&&e.touches.length===1&&!zoomed()&&!e.target.closest('button,output')?e.touches[0]:null;
},{passive:true});
dialog.addEventListener('touchcancel',()=>{swipe=null},{passive:true});
dialog.addEventListener('touchend',e=>{
 const start=swipe;
 swipe=null;
 if(!start||!dialog.open||zoomed()||e.touches.length||e.changedTouches.length!==1)return;
 const end=e.changedTouches[0];
 if(end.identifier!==start.identifier)return;
 const dx=end.clientX-start.clientX,dy=end.clientY-start.clientY;
 const threshold=Math.min(72,Math.max(40,innerWidth*.1));
 if(Math.abs(dx)<threshold||Math.abs(dx)<=Math.abs(dy)*1.5)return;
 // A completed swipe must not become a tap on the next photo's post link.
 if(e.cancelable)e.preventDefault();
 stepPhoto(-Math.sign(dx));
},{passive:false});
all('[data-slide]').forEach(b=>b.onclick=()=>stepPhoto(Number(b.dataset.slide)));
document.addEventListener('keydown',e=>{
 if(e.key==='Escape'&&!dialog.open){
  if(mainOpen)menu.focus();
  else dropdowns.find(dropdown=>dropdown.details.open)?.summary.focus();
  close();
 }
 if(dialog.open && ['ArrowLeft','ArrowRight'].includes(e.key))stepPhoto(e.key==='ArrowLeft'?-1:1)
});
const actions=q('.hs-actions'),mode=q('.hs-mode');
const cleanControl=q('.hs-clean-format'),cleanSelect=cleanControl?.querySelector('select');
function homePhotoFormat(){
 return cleanSelect?.value??actions?.dataset.cleanFormat??'';
}
let cleanWidth=0;
function cleanPhotoRatio(shot){
 const img=shot.querySelector('img');
 const width=Number(img.getAttribute('width')),height=Number(img.getAttribute('height'));
 return width>0&&height>0?width/height:photoRatio(shot);
}
function cleanPaintRatio(shot){
 const img=shot.querySelector('img');
 return img.naturalHeight?img.naturalWidth/img.naturalHeight:photoRatio(shot);
}
const croppedSources=new Map();
let usingOriginalSources=false;
function syncOriginalSources(original){
 if(original===usingOriginalSources)return;
 usingOriginalSources=original;
 if(!original){
  for(const [image,{src,srcset}] of croppedSources){
   image.src=src;
   if(srcset!==null)image.srcset=srcset;
  }
  croppedSources.clear();
  return;
 }
 for(const shot of shots){
  const image=shot.querySelector('img');
  const ratio=Number(shot.dataset.ratio);
  const width=Number(image.getAttribute('width')),height=Number(image.getAttribute('height'));
  if(!ratio||!width||!height||Math.abs(width-height*ratio)<=Math.max(1,ratio))continue;
  croppedSources.set(image,{src:image.src,srcset:image.getAttribute('srcset')});
  image.removeAttribute('srcset');
  image.src=shot.dataset.full||photoLink(shot).href;
 }
}
function placeCleanGrid(columns,cropRatio,hasFormat,original){
 const bounds=gallery.getBoundingClientRect();
 cleanWidth=bounds.width;
 const minHeight=Math.max(0,innerHeight-Math.max(0,bounds.top+scrollY));
 const proportions=shots.map(shot=>1/(cropRatio(shot)||cleanPhotoRatio(shot)));
 const {rows,extraHeights}=cleanGridLayout(cleanWidth,minHeight,columns,proportions);
 const largest=rows[0],smallest=rows[rows.length-1];
 const tracks=largest===smallest?largest:largest*smallest;
 gallery.style.setProperty('--sb-clean-tracks',tracks);
 gallery.style.setProperty('--sb-clean-heights',extraHeights.map(height=>height+'px').join(' '));
 gallery.classList.toggle('hs-clean-crop',hasFormat);
 gallery.classList.toggle('hs-clean-stretch',!!extraHeights.length);
 let index=0;
 for(const length of rows){
  const span=tracks/length;
  for(let i=0;i<length;i++)shots[index++].style.setProperty('--sb-clean-span',span);
 }
 if(original){
  const frames=shots.map(shot=>{
   const {top,bottom,width}=shot.getBoundingClientRect();
   return {top,bottom,width,ratio:cleanPaintRatio(shot)};
  });
  let first=0;
  for(const length of rows){
   cleanGridEdgeHeights(frames.slice(first,first+length)).forEach((height,index)=>{
    if(height)shots[first+index].style.height=height+'px';
   });
   first+=length;
  }
 }
 syncOrderedImageSizes(Math.ceil(100/smallest)+'vw');
}
function placeCleanFrames(frames){
 frames.forEach(({left,top,width,height},index)=>{
  Object.assign(shots[index].style,{left:left+'px',top:top+'px',width:width+'px',height:height+'px'});
 });
 syncOrderedImageSizes(photo=>photo.closest('.hs-shot').style.width);
}
function syncCleanEdges(photos=shots){
 if(!site.matches('.hs-ready.hs-clean.hs-home-original'))return;
 const fits=photos.map(shot=>{
  const {width,height}=shot.getBoundingClientRect();
  return withinCleanCropLimit(width,height,cleanPaintRatio(shot));
 });
 photos.forEach((shot,index)=>shot.classList.toggle('hs-clean-edge',fits[index]));
}
const layoutAction=mode?.querySelector('.hs-action-shuffle');
const cleanAction=mode?.querySelector('.hs-action-clean');
const mobileLayout=layoutAction?[...layoutAction.childNodes]:[],mobileClean=cleanAction?[...cleanAction.childNodes]:[];
const faces=new Map(Array.from(mode?.querySelectorAll('template[data-switch-layout]')||[],template=>[template.dataset.switchLayout,template.content]));
let activeFaces='';
function labelLayout(style,vertical){
 const key=vertical?'vertical':style;
 if(key===activeFaces)return;
 activeFaces=key;
 const nextLayout=vertical?null:faces.get(style);
 const nextClean=vertical?null:faces.get('clean');
 layoutAction.replaceChildren(...(nextLayout?[nextLayout.cloneNode(true)]:mobileLayout));
 cleanAction.replaceChildren(...(nextClean?[nextClean.cloneNode(true)]:mobileClean));
}
// Read each photo once. ShortPixel can serve a cross-origin copy, so keep
// a same-origin WordPress thumbnail as a fallback for the light meter.
const maps=new WeakMap();
const targets=all('#hs-nav,.hs-logo,.hs-actions>div,.hs-mode');
const legalNav=document.querySelector('.sb-legal-links');
const legalTargets=site.classList.contains('is-home')&&legalNav?.dataset.surface==='auto'?[...legalNav.querySelectorAll('a')]:[];
const arrows=actions?.querySelector('div'),[prev,next]=all('.hs-actions [data-move]');
let frame=0,until=0,meterFrames=null;
function measureFor(ms=0){
 if(!legalTargets.length&&(!actions||actions.hidden||site.dataset.phone))return;
 until=Math.max(until,performance.now()+ms);
 if(!frame)frame=requestAnimationFrame(measure);
}
function lightMap(a){
 const src=a.querySelector('img'),url=src.currentSrc||src.src;
 const cached=maps.get(a);
 if(cached?.url===url)return cached.map;
 const entry={url,map:null};
 maps.set(a,entry);
 function read(photo){
  if(!photo.naturalWidth)return false;
  const c=document.createElement('canvas'),n=112;
  c.width=c.height=n;
  const ctx=c.getContext('2d',{willReadFrequently:true});
  try{
   ctx.fillStyle='#fff';ctx.fillRect(0,0,n,n);ctx.drawImage(photo,0,0,n,n);
   const data=ctx.getImageData(0,0,n,n).data;
   const values=new Uint8Array(n*n);
   for(let k=0;k<values.length;k++)values[k]=(54*data[k*4]+183*data[k*4+1]+19*data[k*4+2])/256;
   entry.map={values,n,ratio:photo.naturalWidth/photo.naturalHeight};
   return true
  }catch{return false}
 }
 if(!url.startsWith('data:image/svg')&&src.complete&&read(src))return entry.map;
 if(a.dataset.sample){
  const fallback=new Image();
  fallback.onload=()=>{if(read(fallback))measureFor()};
  fallback.src=a.dataset.sample
 }
 return null
}
const backdrop=q('.hs-backdrop');
const backdropPhoto=q('.hs-backdrop img');
if(backdropPhoto){
 backdrop.dataset.sample=backdropPhoto.dataset.sample;
 backdropPhoto.addEventListener('load',()=>{maps.delete(backdrop);measureFor()});
}
function measure(now){
 frame=0;
 const activeTargets=(!actions||actions.hidden||site.dataset.phone)?legalTargets:[...targets,...legalTargets];
 if(!activeTargets.length)return;
 if(site.classList.contains('hs-exhibition')){
  for(const el of activeTargets)if(el.dataset.ink!=='black')el.dataset.ink='black';
  return;
 }
 const controls=activeTargets.map(el=>({el,b:el.getBoundingClientRect()})).filter(t=>t.b.width);
 if(!controls.length)return;
 const layers=[];
 const contain=site.classList.contains('hs-home-original');
 // Only skip prints whose entire rotated frame is clear of every control.
 // During a transition their current position can differ from the target.
 const bounds=meterFrames&&!layoutAnimations.size?gallery.getBoundingClientRect():null;
 const origin=bounds?bounds.left-gallery.scrollLeft:0;
 const left=bounds?Math.min(...controls.map(t=>t.b.left)):0;
 const right=bounds?Math.max(...controls.map(t=>t.b.right)):0;
 for(let i=0;i<shots.length;i++){
  if(bounds){
   const {x,w,h}=meterFrames[i];
   const center=origin+(x+w/2)*bounds.width/100;
   // Half the sum of both sides covers any rotation. Allow for hover scale and rounding.
   const radius=.54*(w*bounds.width+h*bounds.height)/100+4;
   if(center+radius<left||center-radius>right)continue;
  }
  const a=shots[i],r=a.getBoundingClientRect();
  if(!controls.some(({b})=>r.right>b.left&&r.left<b.right&&r.bottom>b.top&&r.top<b.bottom))continue;
  const css=getComputedStyle(a),m=new DOMMatrixReadOnly(css.transform==='none'?undefined:css.transform).inverse();
  const edge=a.matches('.hs-ready.hs-clean.hs-home-original .hs-clean-edge');
  layers.push({x:r.left+r.width/2,y:r.top+r.height/2,w:a.offsetWidth,h:a.offsetHeight,m,scale:parseFloat(css.scale)||1,z:parseInt(css.zIndex)||0,
   contain:contain&&!edge,fx:contain?.5:(parseFloat(css.getPropertyValue('--sb-fx'))||0)/100,fy:contain?.5:(parseFloat(css.getPropertyValue('--sb-fy'))||0)/100,map:lightMap(a)})
 }
 const rgb=backdrop?getComputedStyle(backdrop).backgroundColor.match(/[0-9]+/g).map(Number):[255,255,255];
 const baseLight=(54*rgb[0]+183*rgb[1]+19*rgb[2])/256;
 const coverMap=backdropPhoto&&lightMap(backdrop);
 const alpha=coverMap?parseFloat(getComputedStyle(backdropPhoto).opacity):0;
 layers.reverse().sort((a,b)=>b.z-a.z);
 function sample(x,y){
  for(const l of layers){
   const {w,h,m,map,contain}=l,dx=(x-l.x)/l.scale,dy=(y-l.y)/l.scale;
   const u=m.a*dx+m.c*dy,v=m.b*dx+m.d*dy;
   if(Math.abs(u)>=w/2||Math.abs(v)>=h/2)continue;
   if(!map)return 128;
   const {n,values,ratio}=map;
   const dw=contain?Math.min(w,h*ratio):Math.max(w,h*ratio);
   const dh=contain?Math.min(h,w/ratio):Math.max(h,w/ratio);
   if(contain&&(Math.abs(u)>=dw/2||Math.abs(v)>=dh/2))continue;
   const ix=Math.floor(n*(u+w/2+(dw-w)*l.fx)/dw),iy=Math.floor(n*(v+h/2+(dh-h)*l.fy)/dh);
   return values[iy*n+ix]??128
  }
  if(coverMap){
   const {n,values,ratio}=coverMap;
   const ix=Math.floor(n*(.5+(x-innerWidth/2)/Math.max(innerWidth,innerHeight*ratio)));
   const iy=Math.floor(n*(.5+(y-innerHeight/2)/Math.max(innerHeight,innerWidth/ratio)));
   return baseLight*(1-alpha)+(values[iy*n+ix]??baseLight)*alpha;
  }
  return baseLight
 }
 for(const {el,b} of controls){
  let sum=0,count=0;
  const mid=b.top+b.height/2,zone=el.matches('.hs-logo')?b.height/2:Math.min(b.height/2,10);
  for(let y=mid-zone+1;y<mid+zone;y+=3)for(let x=b.left+2;x<b.right;x+=4){
   const value=sample(x,y);sum+=value;count++;

  }
  const level=sum/(255*count);
  const white=level<(el.dataset.ink==='white' ? .55 : .43);
  const ink=white?'white':'black';
  if(el.dataset.ink!==ink)el.dataset.ink=ink;
 }
 if(now<until||layoutAnimations.size)frame=requestAnimationFrame(measure)
}
// Place the switch first, then reserve space for both arrows.
function dockRect(w,h,corner,x,y,width,height,avoid){
 const right=corner.endsWith('r'),bottom=corner.startsWith('b');
 const left=right?width-w-x:x,top=bottom?height-h-y:y;
 const xs=[left,0,width-w],ys=[top,0,height-h],gap=10;
 for(const r of avoid){
  xs.push(r.right+gap,r.left-w-gap);
  ys.push(r.bottom+gap,r.top-h-gap);
 }
 let best=null,score=Infinity;
 for(const dx of xs)for(const dy of ys){
  const l=Math.max(0,Math.min(width-w,dx)),t=Math.max(0,Math.min(height-h,dy));
  if(avoid.some(r=>l<r.right+gap&&l+w>r.left-gap&&t<r.bottom+gap&&t+h>r.top-gap))continue;
  const cost=Math.abs(l-left)*3+Math.abs(t-top);
  if(cost<score){score=cost;best={left:l,top:t,right:l+w,bottom:t+h}}
 }
 return best;
}
function positionControls(){
 if(!actions||small.matches||site.dataset.phone||actions.hidden)return;
 const config=JSON.parse(actions.dataset.dock||'{}');
 if(!config.mode_corner)return;
 // Use local coordinates for placement, including the open submenu.
 const frame=actions.getBoundingClientRect(),width=frame.width,height=frame.height;
 const header=q('.hs-top').getBoundingClientRect();
 const inset=Math.max(0,(parseFloat(getComputedStyle(q('.hs-top')).paddingLeft)||0)-frame.left);
 const css=getComputedStyle(actions);
 const safe=side=>parseFloat(css.getPropertyValue('padding-'+side))||0;
 const avoid=[header,legalNav?.getBoundingClientRect(),...dropdowns.filter(dropdown=>dropdown.details.open).map(dropdown=>dropdown.box.getBoundingClientRect())]
  .filter(r=>r?.height&&r.width)
  .map(r=>({left:r.left-frame.left,right:r.right-frame.left,top:r.top-frame.top,bottom:r.bottom-frame.top}));
 for(const [key,element] of [['mode',mode],['arrows',arrows]]){
  if(element.hidden)continue;
  const corner=config[key+'_corner'];
  const x=Math.max(0,inset+width*(Number(config[key+'_x'])-3)/100,safe(corner.endsWith('r')?'right':'left')-frame.left);
  const vertical=Number(config[key+'_y']);
  const y=corner.startsWith('b')?Math.max(vertical,safe('bottom')):Math.max(safe('top'),header.bottom-frame.top+10)+vertical;
  const rect=dockRect(element.offsetWidth,element.offsetHeight,corner,x,y,width,height,avoid);
  element.style.visibility=rect?'':'hidden';
  if(rect){
   element.style.left=rect.left+'px';element.style.top=rect.top+'px';
   avoid.push(rect);
  }
 }
 measureFor();
}


// Layouts use the same anchors as the viewer. Keep the angles stable across resizes.
const inclinations=[-.78,.38,-.24,.88,-.54,.12,-.91,.56];
function photoRatio(a){
 const img=a.querySelector('img');
 const w=Number(img.getAttribute('width')),h=Number(img.getAttribute('height'));
 return Number(a.dataset.ratio)||(w>0&&h>0?w/h:img.naturalHeight?img.naturalWidth/img.naturalHeight:.72);
}
function drawString(width,period,top,sag){
 const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg');
 svg.classList.add('hs-string');
 svg.setAttribute('aria-hidden','true');
 svg.setAttribute('width',width);svg.setAttribute('height',Math.ceil(top+sag+3));
 // One quadratic per span. The attachment point uses this exact curve.
 let d='M0 '+top;
 for(let x=0;x<width;x+=period)d+=' q'+period/2+' '+(2*sag)+' '+period+' 0';
 const path=document.createElementNS(ns,'path');
 path.setAttribute('d',d);path.setAttribute('fill','none');
 path.style.stroke='var(--sb-cord,#817d75)';
 path.setAttribute('stroke-width','1.35');svg.append(path);
 gallery.prepend(svg);
}
function spread(style,scale,gap,tilt,sag,cropRatio){
 const W=gallery.clientWidth,H=gallery.clientHeight;
 if(!W||!H)return;
 const line=style==='line',period=Math.max(W,1.35*H);
 const pitch=Math.min(W,H)*.043*gap*gap;
 const margin=Math.max(16,W*.04);
 const top=Math.max(36,H*.175),drop=H*sag/100;
 const lanes=line||shots.length===1?1:2;
 const laneHeight=(H*.88-pitch*(lanes-1))/lanes;
 const cursors=[margin,margin+W*.085*gap];
 const boxes=shots.map((a,i)=>{
  const ratio=cropRatio(a)||photoRatio(a),angle=inclinations[i%8]*tilt,rad=angle*Math.PI/180;
  const c=Math.cos(rad),s=Math.abs(Math.sin(rad));
  const lane=i%lanes;
  const available=line?H*.92-top-drop:laneHeight;
  const target=(line ? .56:.35)*H*scale*(1+.09*Math.sin(i*4.2));
  // Project both corners so even a tilted wide print fits its lane.
  const h=Math.min(target,available/(c+s*ratio),(line ? .62:.43)*W/(ratio*c+s)),w=ratio*h;
  const bw=w*c+h*s,bh=h*c+w*s;
  const cx=cursors[lane]+bw/2;
  cursors[lane]+=bw+pitch;
  let x=cx-w/2,y;
  if(line){
   const pinX=cx+h*Math.sin(rad)/2,t=pinX%period/period;
   y=top+4*t*(1-t)*drop-h*(1-c)/2;
  }else{
   const laneTop=.06*H+lane*(laneHeight+pitch);
   y=laneTop+(laneHeight-h)/2+Math.sin(i*2.7)*(laneHeight-bh)*.39;
  }
  return {x,y,w,h,angle};
 });
 if(line)drawString(Math.ceil(Math.max(W,cursors[0]-pitch+margin)),period,top,drop);
 boxes.forEach(({x,y,w,h,angle},i)=>Object.assign(shots[i].style,{
  left:x+'px',top:y+'px',width:w+'px',height:h+'px',transform:'rotate('+angle+'deg)'
 }));
}
// Fit each print and mount inside the available wall.
let printStops=[];
function exhibit(css,number,mobile,cropRatio){
 const wall=css.getPropertyValue('--sb-wall').trim()||'ivory';
 const edge=css.getPropertyValue('--sb-edge').trim()||'paper';
 const legend=css.getPropertyValue('--sb-legend').trim()||'caption';
 site.dataset.wall=wall;
 site.dataset.edge=edge;
 site.classList.toggle('hs-unlabelled',legend==='off');
 const W=gallery.clientWidth,H=gallery.clientHeight;
 const top=Math.min(H*.20,Math.max(H*.12,q('.hs-top').offsetHeight+14));
 const bottom=Math.min(H*.20,Math.max(H*.13,legend==='off'?72:111));
 const room=Math.max(1,H-top-bottom),axis=top+room/2;
 const mat=Math.min(number('mat',32),W*.047,room*.09);
 const margin=Math.max(36,W*.075),gap=number('space',120);
 const target=number('print',66)*H/100;
 const boxes=shots.map(shot=>{
  const ratio=cropRatio(shot)||photoRatio(shot);
  const factor=Math.min(1,Math.pow(.78/ratio,.38));
  const h=Math.min(target*factor,room-2*mat,(W-2*margin-2*mat)/ratio);
  return {w:h*ratio+2*mat,h:h+2*mat};
 });
 const length=boxes.reduce((sum,b)=>sum+b.w,0)+gap*(boxes.length-1);
 let x=Math.max(margin,(W-length)/2);
 printStops=[];
 gallery.style.setProperty('--mount',mat+'px');
 shots.forEach((a,i)=>{
  const {w,h}=boxes[i];
  if(mobile)clearPosition(a);
  else{
   printStops.push(x-margin);
   Object.assign(a.style,{left:x+'px',top:(axis-h/2)+'px',width:w+'px',height:h+'px',transform:'none'});
   x+=w+gap;
  }
  let label=a.querySelector('.hs-plate');
  if(legend==='off'){label?.remove();return}
  if(!label){
   label=document.createElement('span');
   label.className='hs-plate';
   const n=document.createElement('span');
   n.textContent=String(i+1).padStart(2,'0');
   label.append(n,document.createElement('span'));
   a.append(label);
  }
  const caption=legend==='caption'?a.dataset.caption||'':'';
  if(label.lastChild.textContent!==caption)label.lastChild.textContent=caption;
 });
 // An actual trailing margin lets the final print come fully into view.
 if(!mobile&&length+2*margin>W){
  const end=document.createElement('span');
  end.className='hs-wall-end';
  end.setAttribute('aria-hidden','true');
  end.style.left=Math.floor(x-gap+margin-1)+'px';
  gallery.append(end);
 }
}
function advance(direction){
 const behavior=less.matches?'instant':'smooth';
 if(freeWidth&&!site.classList.contains('hs-full-table')){
  const page=direction>0?Math.floor((gallery.scrollLeft+2)/freeWidth)+1:
   Math.ceil((gallery.scrollLeft-2)/freeWidth)-1;
  gallery.scrollTo({left:page*freeWidth,behavior});
  return;
 }
 if(!site.classList.contains('hs-exhibition')){
  gallery.scrollBy({left:direction*gallery.clientWidth,behavior});return;
 }
 const pos=gallery.scrollLeft;
 const stop=direction>0?printStops.find(n=>n>pos+2):[...printStops].reverse().find(n=>n<pos-2);
 gallery.scrollTo({left:stop??(direction>0?gallery.scrollWidth:0),behavior});
}
// On tablets, arrange complete prints in offset pairs instead of squeezing
// the desktop collage into the shorter side of the screen.
function placePrints(scale,gap,tilt,cropRatio){
 const W=gallery.clientWidth,H=gallery.clientHeight;
 const cols=W/H>1.18?3:2;
 const header=Math.min(.19*H,Math.max(76,q('.hs-top').offsetHeight+6));
 const footer=Math.min(.14*H,Math.max(64,H*.072));
 const room=H-header-footer,step=W/cols;
 // Vary the size and position, keep the same composition after a rotation.
 const rhythm=[[.47,.27,.95],[.53,.22,.74],[.46,.75,.71],[.53,.70,.97],
               [.55,.25,.78],[.45,.30,.93],[.44,.72,.92],[.59,.78,.72]];
 const pitch=step*(.58+.42*gap);
 let end=0;
 shots.forEach((a,i)=>{
  const page=Math.floor(i/(cols*2)),within=i%(cols*2),col=within%cols;
  const row=within>=cols?1:0;
  const [dx,dy,size]=rhythm[(Math.floor((page*cols+col)/2)*4+(page*cols+col)%2+2*row)%8];
  const r=inclinations[i%8]*tilt*.82,rad=r*Math.PI/180;
  const ratio=cropRatio(a)||photoRatio(a),sin=Math.abs(Math.sin(rad)),cos=Math.cos(rad);
  const maxH=room*.51*size*scale,maxW=step*.93*size*scale;
  const h=Math.min(maxH,maxW/ratio,room*.68/(cos+ratio*sin),W*.76/(ratio*cos+sin));
  const w=h*ratio,bw=w*cos+h*sin,bh=h*cos+w*sin;
  const edge=W*.048+bw/2;
  const x=page*cols*pitch+Math.max(edge,Math.min(cols*pitch-edge,col*pitch+step*dx));
  const center=header+room*(dy+(row?1:-1)*.055*(gap-1));
  const y=Math.max(header+bh/2,Math.min(H-footer-bh/2,center));
  end=Math.max(end,x+bw/2);
  Object.assign(a.style,{left:(x-w/2)+'px',top:(y-h/2)+'px',width:w+'px',height:h+'px',transform:'rotate('+r+'deg)'});
 });
 if(end+W*.04>W){
  const tail=document.createElement('span');
  tail.className='hs-wall-end';tail.setAttribute('aria-hidden','true');
  tail.style.left=Math.floor(end+W*.04-1)+'px';
  gallery.append(tail);
 }
}
// Work in units of 1% of the board width. The page handles scrolling, and
// no layout reads or scroll listeners are needed when the browser bars move.
function verticalTable(style,gap,tilt,density,cropRatio){
 const free=style==='table',single=shots.length===1;
 const columns=Math.min(shots.length,Math.max(2,Math.min(5,Math.round(density))));
 const pad=2.8,pitch=(100-2*pad)/columns;
 const gutter=pitch*.078*gap;
 const cursors=Array.from({length:columns},(_,lane)=>pad+lane*pitch*(free?.17:.28));
 // Vary the prints without reshuffling when the phone turns or its toolbar hides.
 // Each entry gives the width, lateral offset, spacing below and angle.
 const composition=JSON.parse(site.dataset.verticalPrints);
 let bottom=0,previousTop=0;
 const frames=shots.map((shot,i)=>{
  const image=shot.querySelector('img');
  // A pre-cropped WordPress thumbnail may differ from the original file.
  const ratio=Number(image.getAttribute('width'))/Number(image.getAttribute('height'));
  const aspect=cropRatio(shot)||(Number.isFinite(ratio)&&ratio>0?ratio:photoRatio(shot));
  const [size,shift,space,turn]=composition[i%composition.length];
  const lane=i<columns?i:cursors.indexOf(Math.min(...cursors));
  const angle=single?0:turn*tilt*(free?1:.72);
  const rad=angle*Math.PI/180,c=Math.cos(rad),s=Math.abs(Math.sin(rad));
  // Use the rotated bounding box. Only free prints may enter the adjacent lane.
  const bleed=free&&!single?pitch*.18:0;
  const minX=Math.max(pad,pad+lane*pitch-bleed);
  const maxX=Math.min(100-pad,pad+(lane+1)*pitch+bleed);
  const target=single?pitch:free?pitch*(size+.16*(1-gap)):pitch-gutter;
  const w=Math.min(target/(c+s/aspect),(maxX-minX)/(c+s/aspect),aspect*pitch*2);
  const h=w/aspect,bw=w*c+h*s,bh=h*c+w*s;
  const mid=pad+pitch*(lane+.5+(free&&!single?shift:0));
  const left=Math.max(minX,Math.min(maxX-bw,mid-bw/2));
  const top=Math.max(cursors[lane],previousTop+pitch*.035);
  previousTop=top;
  bottom=Math.max(bottom,top+bh);
  const spacing=free?pitch*(space+.24*(gap-1)):gutter;
  cursors[lane]=top+bh+Math.max(-bh*.18,spacing);
  return {x:left+(bw-w)/2,y:top+(bh-h)/2,w,angle};
 });
 const height=bottom+pad+2;
 gallery.style.aspectRatio='100 / '+height;
 frames.forEach(({x,y,w,angle},i)=>{
  Object.assign(shots[i].style,{left:x+'%',top:y/height*100+'%',width:w+'%',height:'auto',transform:'rotate('+angle+'deg)'});
  photoLink(shots[i]).removeAttribute('tabindex');
 });
}
function clearPosition(a){
 // Preserve the focus point and other inline metadata on mobile.
 for(const prop of ['left','top','width','height','transform'])a.style.removeProperty(prop);
}
let currentStyle='table',layoutFrame=0,orderedGallerySize='';
const responsivePhotos=shots.map(shot=>shot.querySelector('img')).filter(photo=>photo.hasAttribute('srcset'));
function syncOrderedImageSizes(size){
 if(size===orderedGallerySize)return;
 orderedGallerySize=size;
 for(const photo of responsivePhotos){
  if(size){
   photo.dataset.sbInitialSizes??=photo.getAttribute('sizes')||'100vw';
   photo.sizes=typeof size==='function'?size(photo):size;
  }else if(photo.dataset.sbInitialSizes){
   photo.sizes=photo.dataset.sbInitialSizes;
   delete photo.dataset.sbInitialSizes;
  }
 }
}
// Free layout positions are percentages. Preserve the same horizontal section on resize.
let freeWidth=0,freePage=0;
const layoutAnimations=new Set();
function clearMotion(){
 site.classList.remove('hs-changing');
 gallery.style.removeProperty('--hs-motion-end');
}
function trackLayout(animation){
 layoutAnimations.add(animation);
 animation.onfinish=animation.oncancel=()=>{
  if(layoutAnimations.delete(animation)&&!layoutAnimations.size){
   clearMotion();
   syncCleanEdges();
   update();
  }
 };
}
function photoFrame(a){
 // The bounding box includes rotation. Only use it to locate the centre.
 const rect=a.getBoundingClientRect(),css=getComputedStyle(a);
 return {x:rect.left+rect.width/2,y:rect.top+rect.height/2,left:rect.left,right:rect.right,
         width:css.width,height:css.height,transform:css.transform};
}
function movePhotos(before){
 const after=shots.map(photoFrame),viewport=gallery.getBoundingClientRect();
 // Keep the destination scrollable while the outermost frame is still moving.
 if(gallery.scrollLeft)gallery.style.setProperty('--hs-motion-end',(gallery.scrollWidth-1)+'px');
 site.classList.add('hs-changing');
 shots.forEach((a,i)=>{
  const b=before[i],u=after[i];
  if(Math.max(b.right,u.right)<viewport.left||Math.min(b.left,u.left)>viewport.right)return;
  // Resize the frame so object-fit crops the image without stretching it.
  const matrix=new DOMMatrixReadOnly(b.transform==='none'?undefined:b.transform);
  const rotation=Math.atan2(matrix.b,matrix.a);
  trackLayout(a.animate([
   {width:b.width,height:b.height,transform:'translate('+(b.x-u.x)+'px,'+(b.y-u.y)+'px) rotate('+rotation+'rad)'},
   {width:u.width,height:u.height,transform:'translate(0px,0px) '+a.style.transform}
  ],{duration:720,delay:i%8*18,easing:'cubic-bezier(.68,0,.2,1)',fill:'backwards'}));
 });
 if(!layoutAnimations.size)clearMotion();
}
function reflow(){
 if(!layoutFrame)layoutFrame=requestAnimationFrame(()=>{layoutFrame=0;arrange(false,true)});
}
function toggleView(){
 if(!site.dataset.phone){clean=!clean;arrange(true);return}
 // Keep the print near the centre in view, even when the list is much taller.
 const header=Math.max(0,q('.hs-top').getBoundingClientRect().bottom);
 const middle=(header+innerHeight)/2;
 let anchor=null,distance=Infinity;
 if(window.scrollY>1){
  for(const shot of shots){
   const rect=shot.getBoundingClientRect();
   if(rect.bottom<header||rect.top>innerHeight)continue;
   const delta=Math.abs(rect.top+rect.height/2-middle);
   if(delta<distance){anchor=shot;distance=delta}
  }
 }
 verticalClean=!verticalClean;
 arrange();
 if(anchor){
  const rect=anchor.getBoundingClientRect();
  window.scrollBy({top:rect.top+rect.height/2-middle,behavior:'instant'});
 }
 if(!less.matches&&gallery.animate)gallery.animate([{opacity:.55},{opacity:1}],{duration:150,easing:'ease-out'});
}
function arrange(animate=false,keepScroll=false){
 if(!actions||!shots.length)return;
 const css=getComputedStyle(site);
 const tablet=tabletInput.matches&&tabletPortrait.matches;
 const device=tablet?'tablet':'phone';
 const choice=css.getPropertyValue('--sb-'+device).trim();
 const vertical=(tablet||small.matches||phoneLandscape.matches)&&(choice==='table'||choice==='offset');
 const mobile=small.matches||vertical;
 const motion=animate&&!mobile&&!less.matches&&!!gallery.animate;
 currentStyle=css.getPropertyValue('--sb-style').trim()||'table';
 const art=!vertical&&!clean&&currentStyle==='exhibition';
 const leaving=site.classList.contains('hs-exhibition')&&!art;
 const before=motion&&!art&&!leaving?shots.map(photoFrame):null;
 const scroll=gallery.scrollLeft;
 for(const animation of layoutAnimations)animation.cancel();
 layoutAnimations.clear();
 clearMotion();
 const wasPhone=!!site.dataset.phone;
 if(vertical){
  site.dataset.phone=choice;
  if(!wasPhone){
   // Desktop positioning is calculated in pixels. The touch dock uses CSS.
   for(const prop of ['left','top','visibility'])mode.style.removeProperty(prop);
  }
  arrows.hidden=true;
 }else if(wasPhone)delete site.dataset.phone;
 const ordered=vertical?verticalClean:!mobile&&clean;
 const cleanupGrid=ordered&&!mobile;
 const horizontal=cleanupGrid&&css.getPropertyValue('--sb-clean-scroll').trim()==='right';
 const wasHorizontal=site.classList.contains('hs-clean-horizontal');
 const masonry=cleanupGrid&&css.getPropertyValue(horizontal?'--sb-clean-right-layout':'--sb-clean-down-layout').trim()==='masonry';
 const verticalMasonry=masonry&&!horizontal;
 const cleanOriginal=ordered&&css.getPropertyValue('--sb-clean-photo-format').trim()!=='homepage';
 const format=cleanOriginal?'original':homePhotoFormat();
 const original=format==='original',ratio=formatRatio(format);
 const cropRatio=shot=>original?photoRatio(shot):ratio||(format==='auto'?formatRatio(shot.dataset.homeFormat||''):0);
 const columns=Number(css.getPropertyValue('--sb-rows'))||4,factor=Number(css.getPropertyValue('--sb-scale'))||1;
 if(cleanControl)cleanControl.hidden=cleanOriginal||cleanSelect.options.length<2;
 site.classList.toggle('hs-home-format',!!format);
 site.classList.toggle('hs-home-original',original);
 syncOriginalSources(original);
 for(const shot of shots)shot.style.setProperty('--sb-home-ratio',cropRatio(shot)||'auto');
 if(!cleanupGrid)syncOrderedImageSizes(vertical&&ordered?css.getPropertyValue(tablet?'--sb-tabletwidth':'--sb-mobile').trim()+'vw':'');
 if((wasPhone&&!vertical)||(vertical&&ordered))gallery.style.removeProperty('aspect-ratio');
 actions.hidden=mobile&&!vertical;
 site.classList.toggle('hs-ready',!mobile);
 site.classList.toggle('hs-clean',ordered);
 site.classList.toggle('hs-clean-horizontal',horizontal);
 site.classList.toggle('hs-clean-masonry',verticalMasonry);
 const number=(prop,base)=>parseFloat(css.getPropertyValue('--sb-'+prop).trim()||base);
 const gap=number('gap',100)/100,tilt=number('tilt',3);
 labelLayout(currentStyle,vertical);
 cleanAction.setAttribute('aria-hidden',String(ordered));
 layoutAction.setAttribute('aria-hidden',String(!ordered));
 const line=!vertical&&!clean&&currentStyle==='line';
 site.classList.toggle('hs-exhibition',art);
 gallery.querySelector('.hs-wall-end')?.remove();
 if(leaving){
  gallery.querySelectorAll('.hs-plate').forEach(el=>el.remove());
  site.classList.remove('hs-unlabelled');
  delete site.dataset.wall;delete site.dataset.edge;
  gallery.style.removeProperty('--mount');
 }
 const custom=!clean&&!mobile&&(currentStyle==='offset'||line);
 const freeTable=!mobile&&!clean&&currentStyle==='table';
 const prints=freeTable&&tabletTable(site.clientWidth,tabletInput.matches);
 const fullTable=freeTable&&!prints&&css.getPropertyValue('--sb-full-table').trim()==='1';
 site.classList.toggle('hs-full-table',fullTable);
 if(fullTable)gallery.style.setProperty('--sb-table-viewport',document.body.clientWidth+'px');
 else gallery.style.removeProperty('--sb-table-viewport');
 site.classList.toggle('hs-prints',prints);
 gallery.querySelector('.hs-string')?.remove();
 site.classList.toggle('hs-line',line);
 if(line)site.dataset.clip=css.getPropertyValue('--sb-clip').trim()||'graphite';
 else delete site.dataset.clip;
 site.classList.toggle('hs-offset',!mobile&&!clean&&currentStyle==='offset');
 if(clean&&animate)offset=scroll;
 meterFrames=!mobile&&!clean&&!art&&!prints&&!custom&&shots.length>16?[]:null;
 if(vertical&&!ordered)verticalTable(choice,number(device+'gap',100)/100,number(device+'tilt',7),tablet?number('tabletdensity',4):number('density',3),cropRatio);
 else if(art)exhibit(css,number,mobile,cropRatio);
 else if(prints)placePrints(factor,gap,tilt,cropRatio);
 else if(custom)spread(currentStyle,factor,gap,tilt,number('sag',8),cropRatio);
 else if(mobile||cleanupGrid)shots.forEach(a=>{clearPosition(a);photoLink(a).removeAttribute('tabindex')});
 else{
  const width=gallery.clientWidth,height=gallery.clientHeight;
  if(width>16&&height>16)placeTable(factor,gap,tilt,cropRatio,width,height,fullTable);
 }
 if(horizontal||verticalMasonry){
  cleanWidth=gallery.clientWidth;
  const height=Math.max(1,gallery.clientHeight);
  const ratios=shots.map(shot=>cropRatio(shot)||cleanPhotoRatio(shot));
  if(horizontal){
   const rows=number('clean-max-rows',4);
   placeCleanFrames(masonry?cleanHorizontalMasonry(height,rows,ratios):cleanHorizontalGrid(height,rows,shots.length,ratio));
  }else{
   const top=gallery.getBoundingClientRect().top+scrollY;
   const minHeight=Math.max(0,Math.ceil(innerHeight-Math.max(0,top)));
   const layout=cleanVerticalMasonry(cleanWidth,minHeight,columns,ratios);
   gallery.style.setProperty('--sb-clean-masonry-height',layout.height+'px');
   placeCleanFrames(layout.frames);
  }
 }
 else if(cleanupGrid)placeCleanGrid(columns,cropRatio,!!format,original);
 syncCleanEdges();
 freeWidth=freeTable&&!prints?gallery.clientWidth:0;
 if(mobile){measureFor();return}
 gallery.scrollLeft=freeWidth?(fullTable?freePage:Math.round(freePage))*freeWidth:keepScroll?scroll:(clean?0:offset);
 if(motion&&(art||leaving||horizontal||wasHorizontal)){
  trackLayout(gallery.animate([{opacity:.25},{opacity:1}],{duration:760,easing:'cubic-bezier(.2,.6,.35,1)'}));
 }else if(before)movePhotos(before);
 update();positionControls();
}
function placeTable(factor,gap,tilt,cropRatio,width,height,fullTable){
 function paint({x,y,w,h,r},index){
  if(meterFrames)meterFrames.push({x,y,w,h,r});
  Object.assign(shots[index].style,{
   left:x+'%',top:y+'%',width:w+'%',height:h+'%',transform:'rotate('+r+'deg)',
  });
 }
 function print(shot,index){
  const base=tableFrame(index,factor,gap,tilt);
  const ratio=cropRatio(shot);
  return ratio?fitTableFrame(base,ratio,width,height):base;
 }
 if(fullTable){
  shots.forEach((shot,index)=>paint(print(shot,index),index));
  return;
 }
 const pageSize=layout.length;
 const pages=Math.ceil(shots.length/pageSize);
 for(let page=0;page<pages;page++){
  const start=page*pageSize;
  const prints=shots.slice(start,start+pageSize).map((shot,index)=>{
   const frame=print(shot,index);
   return {...frame,r:page%2?-frame.r:frame.r};
  });
  fitTablePage(prints,page,width,height).forEach((frame,index)=>paint(frame,start+index));
 }
 // Keep the final board fully reachable even when it contains only one print.
 if(pages>1){
  const tail=document.createElement('span');
  tail.className='hs-wall-end';
  tail.setAttribute('aria-hidden','true');
  tail.style.left='calc('+pages*100+'% - 1px)';
  gallery.append(tail);
 }
}
function update(){
 if(site.dataset.phone||actions.hidden)return;
 measureFor();
 const d=gallery.scrollWidth-gallery.clientWidth;
 arrows.hidden=d<8;
 prev.disabled=gallery.scrollLeft<2;next.disabled=gallery.scrollLeft>=d-2
}
if(actions&&shots.length){
 gallery.addEventListener('load',e=>{
  if(e.target.tagName!=='IMG')return;
  const shot=e.target.closest('.hs-shot');
  if(!shot)return;
  maps.delete(shot);
  if(!layoutAnimations.size)syncCleanEdges([shot]);
  measureFor();
 },true);
 for(const evt of ['pointerover','pointerout','focusin','focusout'])gallery.addEventListener(evt,()=>measureFor(320));
 document.fonts.ready.then(()=>measureFor());
 window.addEventListener('scroll',()=>measureFor(),{passive:true});
 window.addEventListener('pageshow',()=>measureFor());
 mode.onclick=toggleView;
 if(cleanSelect)cleanSelect.onchange=()=>arrange(false,true);
 all('[data-move]').forEach(b=>b.onclick=()=>advance(Number(b.dataset.move)));
 gallery.addEventListener('keydown',e=>{
  if(!site.classList.contains('hs-exhibition')||small.matches||dialog.open||e.altKey||e.ctrlKey||e.metaKey)return;
  if(e.target.closest('.sb-front-photo-actions')||!['ArrowLeft','ArrowRight'].includes(e.key))return;
  const i=shots.indexOf(e.target.closest('.hs-shot'));
  if(i<0)return;
  e.preventDefault();
  const to=i+(e.key==='ArrowRight'?1:-1);
  if(!shots[to])return;
  photoLink(shots[to]).focus({preventScroll:true});
  gallery.scrollTo({left:printStops[to],behavior:less.matches?'instant':'smooth'});
 });
 let scrollFrame=0,settleTable=0;
 gallery.addEventListener('scroll',()=>{
  clearTimeout(settleTable);
  if(freeWidth&&gallery.clientWidth===freeWidth)freePage=gallery.scrollLeft/freeWidth;
  if(freeWidth&&!site.classList.contains('hs-full-table')&&Math.abs(gallery.scrollLeft-Math.round(freePage)*freeWidth)>2){
   settleTable=setTimeout(()=>{
    if(freeWidth)gallery.scrollTo({left:Math.round(freePage)*freeWidth,behavior:less.matches?'instant':'smooth'});
   },150);
  }
  if(!small.matches&&!scrollFrame)scrollFrame=requestAnimationFrame(()=>{scrollFrame=0;update()});
 },{passive:true});
 gallery.addEventListener('wheel',e=>{
  if((clean&&!site.classList.contains('hs-clean-horizontal'))||dialog.open||actions.hidden||site.dataset.phone||e.ctrlKey||Math.abs(e.deltaX)>=Math.abs(e.deltaY))return;
  const x=gallery.scrollLeft;
  gallery.scrollLeft+=e.deltaY*(e.deltaMode===1?20:1);
  if(x!==gallery.scrollLeft)e.preventDefault()
 },{passive:false});
 arrange();
 requestAnimationFrame(()=>{
  // The biggest visible print can follow several smaller ones on a vertical light table.
  if(!site.dataset.phone)return;
  const width=document.documentElement.clientWidth,height=document.documentElement.clientHeight;
  let largest=null,area=0;
  for(const shot of shots){
   const image=shot.querySelector('img');
   const rect=image.getBoundingClientRect();
   const visible=Math.max(0,Math.min(rect.right,width)-Math.max(rect.left,0))*
    Math.max(0,Math.min(rect.bottom,height)-Math.max(rect.top,0));
   if(visible>area){largest=image;area=visible}
  }
  if(largest){
   largest.setAttribute('fetchpriority','high');
   largest.loading='eager';
  }
 });
 const reposition=()=>{
  if(actions.hidden||site.dataset.phone)return;
  if(!small.matches)reflow();
  else{update();positionControls()}
 };
 site.addEventListener('sb-shuffle-preview',event=>{clean=!!event.detail?.clean;verticalClean=false;reflow()});
 gallery.addEventListener('load',e=>{
  if(e.target.tagName==='IMG'&&(!e.target.hasAttribute('width')||!e.target.hasAttribute('height'))&&!formatRatio(homePhotoFormat())&&(site.dataset.phone||!small.matches))reflow();
 },true);
 window.addEventListener('resize',reposition);
 for(const dropdown of dropdowns)dropdown.details.addEventListener('toggle',positionControls);
 if(window.ResizeObserver){
  observeLayout(()=>{if(!actions.hidden&&!site.dataset.phone&&(!clean||gallery.getBoundingClientRect().width!==cleanWidth))reflow()}).observe(gallery);
  const observer=observeLayout(positionControls);
  for(const el of [q('.hs-top'),nav,...dropdowns.map(dropdown=>dropdown.box),mode,actions.querySelector('div')])if(el)observer.observe(el);
 }
 document.fonts.ready.then(positionControls);
 positionControls();
}
small.addEventListener('change',()=>{
 mobileMenu(false,true);
 if(!(site.dataset.phone&&(small.matches||phoneLandscape.matches||(tabletInput.matches&&tabletPortrait.matches))))dialog.close();
 if(actions&&shots.length)arrange();
});
if(actions)for(const query of [phoneLandscape,tabletPortrait,tabletInput])query.addEventListener('change',()=>{
 if(!small.matches)reflow();
});
})();

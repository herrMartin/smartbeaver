(()=>{
 const sharePreview=document.getElementById('sb-share-preview');
 if(!sharePreview)return;
 const t=(de,en)=>sharePreview.lang==='en'?en:de;
 async function request(id){
  const {ajaxUrl,action,nonce}=sharePreview.dataset;
  const response=await fetch(ajaxUrl,{method:'POST',body:new URLSearchParams({action,nonce,id,mode:'share'})});
  if(!response.ok)throw Error();
  const result=await response.json();
  if(!result.success)throw Error();
  return result.data;
 }
 function initSharePreview(){
  const get=key=>sharePreview.querySelector('[data-share-'+key+']');
  const options=get('options'),state=get('state'),targetSelect=get('target'),networkSelect=get('network');
  const url=get('url'),caption=get('text'),feedback=get('feedback'),open=get('open');
  const photoPreview=get('image'),download=get('download'),shareFile=get('file');
  let targets=[],load=0,suggestion='';

  function updatePost(){
   const network=targets[targetSelect.selectedIndex].links[networkSelect.selectedIndex];
   const text=caption.value.trim();
   get('count').textContent=Array.from(caption.value).length+' '+t('Zeichen','characters');
   open.hidden=!network;
   const manual=get('manual');
   manual.hidden=!network?.manual;
   if(!network)return;
   const link=new URL(network.url);
   if(network.key==='twitter-x'){
    link.searchParams.set('text',text);
    if(text.includes(url.value))link.searchParams.delete('url');
   }
   if(['bluesky','mastodon'].includes(network.key)){
    link.searchParams.set('text',text.includes(url.value)?text:[text,url.value].filter(Boolean).join('\n\n'));
   }
   if(network.key==='reddit')link.searchParams.set('title',text.split('\n')[0]);
   open.href=link.href;
   open.textContent=t(network.name+' öffnen','Open '+network.name);
   manual.textContent=t('Kopiere den Beitragstext und füge das Bild beim Erstellen des Beitrags hinzu.','Copy the post text and add the image when creating the post.');
  }

  targetSelect.onchange=()=>{
   const target=targets[targetSelect.selectedIndex];
   const previousNetwork=networkSelect.value;
   const nextSuggestion=[target.title,target.url].filter(Boolean).join('\n\n');
   if(caption.value===suggestion)caption.value=nextSuggestion;
   else if(url.value)caption.value=caption.value.replace(url.value,target.url);
   url.value=target.url;
   suggestion=nextSuggestion;
   networkSelect.replaceChildren(...target.links.map(network=>new Option(network.name,network.key)));
   if(target.links.some(network=>network.key===previousNetwork))networkSelect.value=previousNetwork;
   get('network-field').hidden=!target.links.length;
   get('profiles').hidden=!!target.links.length;
   feedback.textContent='';
   updatePost();
  };
  networkSelect.onchange=caption.oninput=updatePost;
  get('close').onclick=()=>sharePreview.close();
  async function copy(field,copied){
   try{
    await navigator.clipboard.writeText(field.value);
    feedback.textContent=copied;
   }catch{
    field.focus();
    field.select();
    feedback.textContent=t('Der Inhalt ist markiert und kann kopiert werden.','The content is selected and ready to copy.');
   }
  }
  get('copy-link').onclick=()=>copy(url,t('Link kopiert.','Link copied.'));
  get('copy-text').onclick=()=>copy(caption,t('Text kopiert.','Text copied.'));

  async function prepareImageShare(photoUrl,token){
   if(!navigator.share||!navigator.canShare)return;
   try{
    const response=await fetch(photoUrl);
    if(!response.ok)return;
    const blob=await response.blob();
    if(!blob.type.startsWith('image/')||token!==load||!sharePreview.open)return;
    const name=decodeURIComponent(new URL(photoUrl).pathname.split('/').pop())||'photo';
    const file=new File([blob],name,{type:blob.type});
    if(!navigator.canShare({files:[file]}))return;
    shareFile.hidden=false;
    shareFile.onclick=async()=>{
     try{await navigator.share({files:[file],text:caption.value})}
     catch(error){if(error.name!=='AbortError')feedback.textContent=t('Das Bild konnte nicht geteilt werden.','Could not share the image.')}
    };
   }catch{/* The browser can still open or save the photo via its link. */}
  }

  return async id=>{
   const token=++load;
   options.hidden=shareFile.hidden=true;
   state.textContent=t('Lade Vorschau …','Loading preview …');
   sharePreview.showModal();
   try{
    const data=await request(id);
    if(token!==load||!sharePreview.open)return;
    if(!data.length){
     state.textContent=t('Dieses Foto ist keiner veröffentlichten Galerie zugeordnet.','This photo is not assigned to a published gallery.');
     return;
    }
    targets=data;
    state.textContent='';
    photoPreview.src=download.href=targets[0].url;
    caption.value=suggestion=url.value='';
    targetSelect.replaceChildren(...targets.map((target,index)=>new Option(target.name,index)));
    targetSelect.onchange();
    options.hidden=false;
    prepareImageShare(targets[0].url,token);
   }catch{
    if(token===load&&sharePreview.open)state.textContent=t('Die Vorschau konnte nicht geladen werden.','Could not load the preview.');
   }
  };
 }
 const openShare=initSharePreview();
 document.addEventListener('click',event=>{
  const button=event.target.closest('[data-sb-share-photo]');
  if(!button)return;
  const menu=button.closest('details');
  if(menu){
   menu.open=false;
   menu.querySelector('summary').focus();
  }
  openShare(button.dataset.sbSharePhoto);
 });
})();

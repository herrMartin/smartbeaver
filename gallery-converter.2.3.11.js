(function(c){
'use strict';
async function request(args){
    const res=await fetch(c.url,{method:'POST',body:new URLSearchParams({action:'smartbeaver_sb_gallery_convert',nonce:c.nonce,...args})});
    const result=await res.json();
    if(!result.success)throw Error(typeof result.data==='string'?result.data:'Bitte neu laden und erneut prüfen.');
    return result.data;
}
if(c.editor){
    const {createElement:el,Fragment,useState}=wp.element;
    const enhance=wp.compose.createHigherOrderComponent(Edit=>function Converter(props){
        const [busy,setBusy]=useState(false);
        const original=el(Edit,props);
        if(!['core/gallery','core/shortcode'].includes(props.name)||!props.isSelected||
            (props.name==='core/shortcode'&&!/^\s*\[gallery\b/i.test(props.attributes.text||'')))return original;
        const store=wp.data.select('core/block-editor'),key=props.clientId;
        async function convert(){
            setBusy(true);
            try{
                const block=wp.blocks.serialize([store.getBlock(key)]);
                const attrs=await request({mode:'editor',id:wp.data.select('core/editor').getCurrentPostId(),block});
                if(!store.getBlock(key)||wp.blocks.serialize([store.getBlock(key)])!==block)throw Error('Die Auswahl hat sich geändert. Bitte erneut versuchen.');
                if(!store.canRemoveBlock(key)||!store.canInsertBlockType('smartbeaver/portfolio-layout',store.getBlockRootClientId(key)))throw Error('Dieser Block ist gesperrt.');
                const note=attrs.source==='attached'?'Die Galerie bleibt dynamisch und folgt den zugeordneten Medien. ':'';
                if(window.confirm(attrs.ids.length+' Bilder in SmartBeaver Clean Up umwandeln? '+note+'Das Raster kann sich ändern. Die Änderung wird erst beim Speichern veröffentlicht.')){
                    wp.data.dispatch('core/block-editor').replaceBlock(key,wp.blocks.createBlock('smartbeaver/portfolio-layout',attrs));
                }
            }catch(e){wp.data.dispatch('core/notices').createErrorNotice(e.message)}
            finally{setBusy(false)}
        }
        return el(Fragment,null,original,el(wp.blockEditor.BlockControls,{group:'other'},
            el(wp.components.ToolbarButton,{onClick:convert,disabled:busy,label:'In SmartBeaver umwandeln',showTooltip:true},busy?'Prüfe …':'In SmartBeaver umwandeln')));
    },'withSmartBeaverConverter');
    wp.hooks.addFilter('editor.BlockEdit','smartbeaver/gallery-convert',enhance);
    return;
}
const root=document.getElementById('sb-convert');
if(!root)return;
const get=s=>root.querySelector(s),tools=get('[data-tools]'),scan=get('[data-scan]'),preview=get('[data-preview]'),list=get('[data-list]'),progress=get('[data-progress]'),errors=get('[data-errors]'),apply=get('[data-apply]'),cancel=get('[data-cancel]'),filter=get('input'),type=get('select');
const make=(tag,text)=>{const e=document.createElement(tag);e.textContent=text;return e};
let rows=[],links=new Set(),pending=[],undo=false,running=false,stop=false;
const eligible=r=>r.count&&!r.backup;
function shown(r){return (!type.value||type.value===r.type)&&(r.title+' '+r.url).toLowerCase().includes(filter.value.trim().toLowerCase())}
function group(k){return rows.filter(r=>eligible(r)&&(k==='all'||(k==='linked'?links.has(r.url):shown(r))))}
function prepare(batch,restore=false){
    if(running||!batch.length)return;
    pending=batch;undo=restore;
    const n=batch.reduce((s,r)=>s+r.count,0);
    get('h4').textContent=undo?'Gesicherten Beitrag wiederherstellen?':n+(n===1?' Galerie in ':' Galerien in ')+batch.length+(batch.length===1?' Inhalt':' Inhalten')+' veröffentlichen? Eigene Layouts werden ersetzt. Ausgeblendete Galerien können sichtbar werden.';
    get('ol').replaceChildren(...batch.map(r=>make('li',r.title+' (#'+r.id+')'+(undo?'':' · '+r.photos+' Bilder'))));
    apply.textContent=undo?'Sicherung wiederherstellen':'Jetzt umwandeln';
    preview.hidden=false;preview.scrollIntoView({block:'nearest'});cancel.focus();
}
function render(){
    preview.hidden=true;list.replaceChildren();
    const visible=rows.filter(shown);
    progress.textContent=visible.length+' von '+rows.length+' Treffern. '+(links.size?'':'Startseite nicht erreichbar. Verlinkte Inhalte bitte später neu prüfen.');
    for(const b of tools.querySelectorAll('[data-scope]')){
        const batch=group(b.dataset.scope);
        b.dataset.title=b.dataset.title||b.textContent;b.textContent=b.dataset.title+' ('+batch.length+')';
        b.disabled=!batch.length;b.onclick=()=>prepare(batch);
    }
    for(const r of visible){
        const line=make('p',''),a=make('a',r.title||'#'+r.id);
        a.href=r.edit;a.target='_blank';a.rel='noopener';line.append(a);
        line.append(' · '+(r.type==='post'?'Beitrag':'Seite')+(links.has(r.url)?' · verlinkt':'')+' · '+r.count+(r.count===1?' Galerie · ':' Galerien · ')+r.photos+' Bilder ');
        if(r.skip)line.append(' · '+r.skip+' übersprungen (Sonderformat, Links oder Bilddaten) ');
        if(r.backup&&!r.undo)line.append(' · Nachträglich bearbeitet. Bitte Revisionen prüfen.');
        if(eligible(r)||r.undo){
            const b=make('button',r.undo?'Rückgängig':'Vorschau');b.type='button';b.className='button button-small';
            b.onclick=()=>prepare([r],r.undo);line.append(b);
        }
        list.append(line);
    }
}
async function refresh(){
    if(running)return;
    scan.disabled=true;tools.hidden=preview.hidden=true;list.replaceChildren();rows=[];links.clear();
    try{
        let page=1,more=true;
        while(more){
            progress.textContent='Prüfe Seiten und Beiträge … '+rows.length+' Treffer';
            const data=await request({mode:'scan',page:page++});
            rows.push(...data.rows);data.links.forEach(u=>links.add(u));more=data.more;
        }
        tools.hidden=false;render();
    }catch(e){progress.textContent=e.message}finally{scan.disabled=false}
}
filter.oninput=type.onchange=render;
scan.onclick=()=>{errors.replaceChildren();refresh()};
cancel.onclick=()=>{if(running)stop=true;else preview.hidden=true};
apply.onclick=async()=>{
    if(running||!pending.length)return;
    running=true;stop=false;errors.replaceChildren();tools.hidden=list.hidden=true;scan.disabled=apply.disabled=true;
    cancel.textContent='Nach diesem Inhalt stoppen';let done=0;
    for(const r of pending){
        if(stop)break;
        progress.textContent='Bearbeite '+r.title+' …';
        try{await request({mode:undo?'undo':'convert',id:r.id,hash:r.hash});done++}
        catch(e){errors.append(make('p',r.title+' – '+e.message));break}
    }
    const result=done+' von '+pending.length+(undo?' wiederhergestellt.':' gespeichert.');
    running=false;apply.disabled=list.hidden=false;cancel.textContent='Abbrechen';pending=[];
    await refresh();progress.textContent=result+' '+progress.textContent;
};
})(window.smartbeaverGalleryConvert);

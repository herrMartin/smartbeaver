(function (wp, config, icons) {
    'use strict';
    const { createElement: el, useEffect, useMemo, useRef, useState } = wp.element;
    const { useBlockProps, MediaUpload, MediaUploadCheck } = wp.blockEditor;
    const { Button, Spinner } = wp.components;
    const { title, language, layouts, attributes, supports } = config;
    const t = (de, en) => language === 'en' ? en : de;
    const photoId = value => Number.isSafeInteger(value) && value > 0 ? value : 0;
    const photoIds = values => [...new Set(values.map(photoId).filter(Boolean))];
    const pairRows = rows => rows.map(row => ({
        left: photoId(row?.left), right: photoId(row?.right),
        title: typeof row?.title === 'string' ? row.title : '',
    }));
    function groupPhotos(ids) {
        const rows = [];
        for (let i = 0; i < ids.length; i += 2) {
            rows.push({ left: ids[i], right: ids[i + 1] || 0, title: '' });
        }
        return rows;
    }

    function symbol(layout) {
        // Only the plugin's static SVG paths are used here, never block content.
        return el('svg', {
            viewBox: '0 0 96 48', fill: 'currentColor', 'aria-hidden': true, focusable: false,
            dangerouslySetInnerHTML: { __html: icons[layout] },
        });
    }

    let request;
    function useHomepage(enabled) {
        const [home, setHome] = useState();
        useEffect(() => {
            if (!enabled) return;
            let active = true;
            request ||= wp.apiFetch({ path: '/smartbeaver/v1/layout-source' }).catch(() => {
                request = null;
                return null;
            });
            request.then(value => { if (active) setHome(value); });
            return () => { active = false; };
        }, [enabled]);
        return home;
    }

    // Load only the photos needed for the preview or the open ordering panel.
    function usePhotos(ids) {
        return wp.data.useSelect(select => {
            const photos = {};
            for (let i = 0; i < ids.length; i += 100) {
                const include = ids.slice(i, i + 100);
                const records = select('core').getEntityRecords('postType', 'attachment', {
                    include, per_page: include.length, context: 'view',
                    _fields: 'id,alt_text,caption,media_details,source_url',
                });
                for (const record of records || []) photos[record.id] = record;
            }
            return photos;
        }, [ids.join(',')]);
    }

    function Photo({ id, photos }) {
        const photo = photos[id];
        const sizes = photo?.media_details?.sizes;
        const src = sizes?.medium?.source_url || sizes?.medium_large?.source_url || photo?.source_url;
        return src && /^https?:\/\//i.test(src)
            ? el('img', { src, alt: photo.alt_text || '', loading: 'lazy', draggable: false })
            : el('span', { className: 'sb-lb-missing' }, '#' + id);
    }

    const formats=['1:1','3:2','5:4','16:9','2:3','4:5','9:16'];
    const allowed = settings => formats.filter(f => String(settings.clean_formats || '').split(',').includes(f));
    function currentFormat(layout, settings) {
        const list = allowed(settings), mode = settings.default_format;
        if ((layout === 'clean' && settings.clean_photo_format === 'original') ||
            !list.length || !mode || mode === 'original') return 'original';
        return mode === 'auto' || list.includes(mode) ? mode : list[0];
    }
    function ratioFor(layout, settings, original) {
        const mode = currentFormat(layout, settings);
        if (mode === 'original') return undefined;
        const ratio = f => { const [w,h]=f.split(':'); return w/h; };
        if (mode !== 'auto') return ratio(mode);
        const distance = r => Math.abs(Math.log(r / original));
        return allowed(settings).map(ratio).reduce((a,b) => distance(b)<distance(a)?b:a);
    }
    function Preview({ layout, items, settings, texts, device }) {
        const paired = layout === 'pairs', root = useRef(null);
        const [index, setIndex] = useState(0);
        const pairs = paired ? items.filter(row=>row.left && row.right) : [];
        const at = Math.min(index, pairs.length-1), pair = pairs[at];
        const ids = paired ? (pair ? [pair.left, pair.right] : []) : items;
        const photos = usePhotos(ids);
        const background = settings.background || undefined;
        const data = ids.map(id => {
            const photo = photos[id], meta = photo?.media_details, sizes = meta?.sizes || {};
            const choices = String(settings.files || 'auto').split(',');
            const size = choices.includes('auto') ? sizes.medium_large || sizes.large || sizes.medium :
                choices.map(s=>sizes[s]).filter(Boolean).sort((a,b)=>b.width-a.width)[0];
            const src = size?.source_url || photo?.source_url;
            if (!src || !/^https?:\/\//i.test(src)) return {id};
            const width = meta?.width || size?.width, height = meta?.height || size?.height;
            const label = String(texts?.[id]?.caption ?? photo.caption?.rendered ?? '').replace(/<[^>]*>/g,' ').trim();
            return {id, src, width, height, label, alt: texts?.[id]?.alt ?? photo.alt_text ?? '',
                ratio: settings.mode==='series'?undefined:ratioFor(layout, settings, width/height || 1)};
        });
        const options = {...settings};
        for (const key of ['scale','gap','tilt','sag','rows','print','space','mat','clean_max_rows']) options[key]=Number(settings[key]);
        const json = JSON.stringify(options);
        // Recreate only when the layout or photos change. Keep the viewport when dragging a slider.
        const key = JSON.stringify([layout,device,data,settings.mode,settings.legend,settings.clean_scroll]);
        wp.element.useLayoutEffect(()=>{
            if (!paired && root.current) return window.smartbeaverEditorMount(root.current);
        },[paired,key,json]);
        if (!ids.length) return el('p',null,t('Vervollständige ein Bildpaar.','Complete a pair first.'));
        const picture = ({src,width,height,alt,id})=>src ? el('img',{src,width,height,alt,draggable:false,loading:'lazy'}) :
            el('span',{className:'sb-lb-missing'},'#'+id);
        if (paired) return el('div',{className:'sb-lb-preview',style:{width:settings.pairwidth+'%',marginInline:'auto'}},
            el('div',{className:'sb-lb-pair',style:{background,gap:settings.pairgap+'px',gridTemplateColumns:settings.pairsplit+'fr '+(100-settings.pairsplit)+'fr'}},
                data.map((p,i)=>el('div',{key:i},picture(p)))),
            pair.title && el('div',{className:'sb-lb-caption'},pair.title),
            pairs.length>1&&el('div',{className:'sb-lb-row'},
                el(Button,{disabled:!at,onClick:()=>setIndex(at-1)},t('Zurück','Previous')), (at+1)+' / '+pairs.length,
                el(Button,{disabled:at===pairs.length-1,onClick:()=>setIndex(at+1)},t('Weiter','Next'))));
        const missing = data.filter(p=>!p.src);
        const pan = d=>el('button',{type:'button','data-pan':d,'aria-label':d===1?t('Weiter','Next'):t('Zurück','Previous')},d===1?'→':'←');
        return el('div',{className:'sb-lb-preview'},
            missing.length>0&&el('p',{role:'status'},t('Noch nicht verfügbar: ','Not yet available: ')+missing.map(p=>'#'+p.id).join(', ')),
            el('div',{className:'sb-photo-layout',key,ref:root,role:'group','aria-label':t('Vorschau','Preview'),
                'data-sbl-layout':layout,'data-sbl-device':device,'data-options':json,
                style:{'--sb-cord':settings.cord, maxWidth:device==='phone'?390:device==='tablet'?820:'100%'}},
                el('div',{className:'sbl-track',style:{background}},
                    data.filter(p=>p.src).map(p=>el('a',{className:'sbl-photo',key:p.id,'data-label':p.label,'data-ratio':p.ratio},picture(p)))),
                el('div',{className:'sbl-controls',hidden:true},pan(-1),pan(1))));
    }

    function PairEditor({ pairs, onChange }) {
        const node = useRef(null);
        const widget = useRef(null);
        const change = useRef(onChange);
        change.current = onChange;
        useEffect(() => {
            widget.current = window.SmartBeaverPairEditor.mount(node.current, {
                language, pairs, onChange: rows => change.current(pairRows(rows)),
            });
            return () => widget.current.destroy();
        }, []);
        // Also reflect block undo/redo and restored post revisions in the widget.
        useEffect(() => widget.current.setPairs(pairs), [pairs]);
        return el('div', { ref: node });
    }

    function OrderPhotos({ ids, onChange }) {
        const photos = usePhotos(ids);
        const [message, announce] = useState('');
        function move(index, to) {
            if (to < 0 || to >= ids.length) return;
            const next = ids.slice();
            next.splice(to, 0, next.splice(index, 1)[0]);
            onChange(next);
            announce(t('Neue Position ', 'New position ') + (to + 1) + ' / ' + ids.length);
        }
        function replace(index, image) {
            const id = photoId(image?.id);
            if (!id) return;
            // If already present, swap the photos instead of losing one.
            const next = ids.slice();
            const old = ids.indexOf(id);
            if (old >= 0) next[old] = ids[index];
            next[index] = id;
            onChange(next);
        }
        return el('div', null,
            el('span', { className: 'screen-reader-text', role: 'status' }, message),
            el('ol', { className: 'sb-lb-order' }, ids.map((id, index) => {
                const label = t('Foto ', 'Photo ') + (index + 1);
                return el('li', { key: id },
                    el('span', null, index + 1), el(Photo, { id, photos }),
                    el(Button, { label: label + t(' nach vorne', ' earlier'), disabled: !index,
                        onClick: () => move(index, index - 1) }, '↑'),
                    el(Button, { label: label + t(' nach hinten', ' later'), disabled: index === ids.length - 1,
                        onClick: () => move(index, index + 1) }, '↓'),
                    el(MediaUpload, { allowedTypes: ['image'], value: id, onSelect: image => replace(index, image),
                        render: ({ open }) => el(Button, { onClick: open }, t('Ersetzen', 'Replace')) }),
                    el(Button, { label: label + t(' entfernen', ' · Remove'), isDestructive: true,
                        onClick: () => onChange(ids.filter(value => value !== id)) }, '×'));
            })));
    }

    function PhotosEditor({ ids, onChange }) {
        const [sorting, setSorting] = useState(false);
        return el('div', null,
            el('div', { className: 'sb-lb-row' },
                el(MediaUpload, {
                    multiple: true, gallery: true, allowedTypes: ['image'], value: ids,
                    onSelect: images => onChange(photoIds(images.map(image => image.id))),
                    render: ({ open }) => el(Button, { variant: 'primary', onClick: open },
                        ids.length ? t('Auswahl bearbeiten', 'Edit selection') : t('Fotos auswählen', 'Choose photos')),
                }),
                !!ids.length && el(Button, {
                    variant: 'secondary', 'aria-expanded': sorting, onClick: () => setSorting(!sorting),
                }, sorting ? t('Fertig', 'Done') : t('Sortieren & ersetzen', 'Reorder & replace'))),
            sorting && !!ids.length && el(OrderPhotos, { ids, onChange }));
    }

    function Edit({ attributes: attrs, setAttributes, isSelected, context }) {
        const props = useBlockProps({ className: 'sb-layout-block' });

        const primary=attrs.photoLayout;
        const cfg=config.settings, custom=attrs.galleryOptions||{}, settings={...cfg.defaults,...custom};
        const [second,setSecond]=useState(false),[previewDevice,setPreviewDevice]=useState('desktop');
        const series=settings.mode==='series';
        if(series&&!custom.files)settings.files=settings.series_files||'auto';
        const secondary=!series&&primary&&primary!=='pairs'&&settings.secondary!==primary&&settings.secondary!=='pairs'&&layouts[settings.secondary]?settings.secondary:'none';
        const layout=series?'clean':second&&secondary!=='none'?secondary:primary;
        const paired = layout === 'pairs';
        const linked = attrs.source === 'home';
        const attached = attrs.source === 'attached' && !paired;
        const attachedIds = wp.data.useSelect(select => {
            if (!attached || !context?.postId) return null;
            const media = select('core').getEntityRecords('postType', 'attachment', {
                parent: context.postId, media_type: 'image', per_page: 100,
                orderby: attrs.attachedOrderBy || 'date', order: attrs.attachedOrder || 'desc',
                _fields: 'id', context: 'view',
            });
            return media?.map(item => item.id) || null;
        }, [attached, context?.postId, attrs.attachedOrderBy, attrs.attachedOrder]);
        const field = paired ? 'pairs' : 'ids';
        const local = useMemo(() => paired ? pairRows(attrs.pairs) : photoIds(attrs.ids), [paired, attrs.pairs, attrs.ids]);
        const home = useHomepage(!!layout && (linked || (isSelected && !local.length)));
        const shared = home?.[field] || [];
        const items = attached ? (attachedIds || local) : linked ? shared : local;

        const count = items.length === 1 ? (paired ? t('1 Bildpaar', '1 picture pair') : t('1 Foto', '1 photo')) :
            items.length + (paired ? t(' Bilderpaare', ' picture pairs') : t(' Fotos', ' photos'));
        const update = value => setAttributes({ [field]: value });
        const { PanelBody, SelectControl, RangeControl, CheckboxControl }=wp.components;
        const saveChanges=patch=>{
            const next={...custom,...patch};
            Object.keys(next).forEach(k=>{if(next[k]===undefined)delete next[k]});
            setAttributes({galleryOptions:Object.keys(next).length?next:undefined});
        };
        const set=(key,value)=>saveChanges({[key]:value});
        const opt=(key,label,child)=>el('div',{className:'sb-ins-field',key},child,
            Object.prototype.hasOwnProperty.call(custom,key)&&el(Button,{variant:'link',size:'small',
                label:t('Standard übernehmen · ','Use default · ')+label,onClick:()=>set(key,undefined)},t('Standard übernehmen','Use default')));
        const range=key=>{
            const [min,max,base,label,unit='']=cfg.ranges[key];
            return opt(key,label,el(RangeControl,{label:label+(unit?' ('+unit.trim()+')':''),value:Number(settings[key]??base),
                min,max,step:1,onChange:value=>{
                    if(key.startsWith('cols_'))setPreviewDevice(key==='cols_mobile'?'phone':key.slice(5));
                    else if(key.startsWith('tablet'))setPreviewDevice('tablet');
                    else if(key.startsWith('phone')||key==='mobile')setPreviewDevice('phone');
                    else if(['scale','gap','tilt'].includes(key))setPreviewDevice('desktop');
                    set(key,value);
                },__next40pxDefaultSize:true,__nextHasNoMarginBottom:true}));
        };
        const select=(label,value,choices,onChange)=>el(SelectControl,{label,value:String(value),options:Object.entries(choices).map(([value,label])=>({value,label})),onChange,__next40pxDefaultSize:true,__nextHasNoMarginBottom:true});
        const choice=(k,label,values)=>opt(k,label,select(label,settings[k],values,v=>set(k,v)));
        const panel=(name,open,...children)=>el(PanelBody,{title:name,initialOpen:open},el('div',{className:'sb-ins'},...children));
        const sourceList={local:t('Eigene Auswahl','Custom selection'),home:t('Von der Startseite','From homepage')};
        if(!paired&&context?.postId)sourceList.attached=t('Dynamisch · zugeordnete Medien','Dynamic · attached media');
        const pictures=panel(t('Bildquelle und Auswahl','Source and selection'),true,
            select(t('Bildquelle','Source'),attrs.source,sourceList,source=>setAttributes(attached&&source==='local'?{source,ids:items}:{source})),
            attached&&el('p',null,t('Die Auswahl folgt den Bildern dieses Inhalts.','Images attached to this content update automatically.')),
            attached&&select(t('Sortieren nach','Sort by'),attrs.attachedOrderBy,{date:t('Datum','Date'),title:t('Titel','Title')},attachedOrderBy=>setAttributes({attachedOrderBy})),
            attached&&select(t('Reihenfolge','Order'),attrs.attachedOrder,{desc:t('Absteigend','Descending'),asc:t('Aufsteigend','Ascending')},attachedOrder=>setAttributes({attachedOrder})),
            linked&&el('p',null,t('Die Auswahl folgt der Startseite.','This selection follows the homepage.')),
            !attached&&el(MediaUploadCheck,{fallback:el('p',null,t('Zugriff auf die Mediathek erforderlich.','Media access required.'))},
                el('div',null,
                    !!shared.length&&(!local.length||linked)&&el(Button,{variant:'secondary',onClick:()=>setAttributes({source:'local',[field]:paired?pairRows(shared):photoIds(shared)})},t('Auswahl der Startseite kopieren','Copy home selection')),
                    paired&&!local.length&&!!home?.ids?.length&&el(Button,{variant:'secondary',onClick:()=>setAttributes({source:'local',pairs:groupPhotos(photoIds(home.ids))})},t('Startseitenfotos paarweise übernehmen','Use homepage photos as pairs')),
                    !linked&&(paired?el(PairEditor,{pairs:local,onChange:update}):el(PhotosEditor,{ids:local,onChange:update})))));
        const reset=el(Button,{variant:'secondary',disabled:!Object.keys(custom).length,onClick:()=>setAttributes({galleryOptions:undefined})},t('Alle Layoutwerte zurücksetzen','Reset all layout settings'));
        const segments=(label,choices,value,onChange)=>el('div',{className:'sb-segments',role:'group','aria-label':label},
            ...Object.entries(choices).map(([id,name])=>el(Button,{key:id,'aria-pressed':id===value,onClick:()=>onChange(id)},name)));
        const modeControl=segments(t('Galerietyp','Gallery type'),{home:t('Vollbild','Fullscreen'),series:t('Serien','Series')},series?'series':'home',value=>{
            setSecond(false);
            if(value==='series' && !primary){
                setAttributes({photoLayout:'clean',galleryOptions:{...custom,mode:value}});
            }else if(value==='series' && paired){
                const ids=photoIds(items.flatMap(p=>[p.left,p.right]));
                setAttributes({photoLayout:'clean',...(linked?{}:{ids}),galleryOptions:{...custom,mode:value}});
            }else set('mode',value);
        });
        const primaryControl=select(t('Primär · beim Öffnen','Primary · on opening'),primary||'',primary?layouts:{'':t('Layout auswählen','Choose layout'),...layouts},value=>{
            const change={photoLayout:value};
            if(paired&&value!=='pairs'&&!linked&&!attrs.ids.length)change.ids=photoIds(items.flatMap(p=>[p.left,p.right]));
            if(value==='pairs'&&attached){
                if(!window.confirm(t('Für Bilderpaare die aktuelle Auswahl fixieren?','Use a fixed selection for pairs?')))return;
                Object.assign(change,{source:'local',pairs:groupPhotos(items)});
            }else if(value==='pairs'&&!linked&&!attrs.pairs.length)change.pairs=groupPhotos(items);
            if(value===secondary)change.galleryOptions={...custom,secondary:primary};
            setSecond(false);
            setAttributes(change);
        });
        const otherViews=Object.fromEntries(Object.entries(layouts).filter(([id])=>id!==primary&&id!=='pairs'));
        const layoutPanel=panel(t('SmartBeaver · Galerie','SmartBeaver · Gallery'),true,
            modeControl,!series&&primaryControl,
            !series&&!!primary&&!paired&&select(t('Sekundär · optional','Secondary · optional'),secondary,
                {none:t('Kein zweites Layout','No second layout'),...otherViews},v=>{set('secondary',v);setSecond(v!=='none');}),
            !series&&secondary!=='none'&&el('div',null,el('p',null,t('Vorschau und Einstellungen','Preview and settings')),
                segments(t('Ansicht bearbeiten','Edit view'),{first:layouts[primary],second:layouts[secondary]},second?'second':'first',v=>setSecond(v==='second'))),
            series&&el('div',null,el('p',null,t('Standardansicht','Default view')),
                segments(t('Standardansicht','Default view'),{masonry:'Masonry',grid:t('Raster','Grid')},settings.series_layout,v=>set('series_layout',v)),
                el('p',null,t('Masonry behält die Bildformate bei. Das Raster zeigt quadratische Ausschnitte.','Masonry keeps original ratios. Grid uses square crops.'))),
            series&&el(wp.components.ToggleControl,{label:t('Im Vollbild durch alle öffentlichen Menüserien blättern','Browse all public menu series in full screen'),
                checked:!!cfg.loopAvailable&&String(settings.series_loop)==='1',disabled:!cfg.loopAvailable,
                help:!cfg.loopAvailable?t('Zuerst in SmartBeaver unter Serien aktivieren.','Enable in SmartBeaver under Series first.'):undefined,
                onChange:v=>set('series_loop',v?'1':'0')}),
            !!layout&&select(t('Gerätevorschau','Device preview'),previewDevice,{desktop:'Desktop',tablet:'Tablet',phone:t('Mobil','Mobile')},setPreviewDevice),
            reset);
        const bgLabel=t('Hintergrundfarbe','Background color');
        const bg=settings.background;
        const backgroundPanel=panel(t('Hintergrund','Background'),true,
            opt('background',bgLabel,el('div',null,
                select(t('Untergrund','Backdrop'),bg==='transparent'?'transparent':bg?'color':'default',{
                    default:t('Layoutstandard','Layout default'),color:t('Eigene Farbe','Custom color'),transparent:'Transparent'
                },v=>set('background',v==='default'?undefined:v==='transparent'?v:'#eeeae2')),
                !!bg&&bg!=='transparent'&&el(wp.components.ColorPicker,{color:bg,enableAlpha:false,onChange:v=>{if(/^#[0-9a-f]{6}$/i.test(v))set('background',v)}}))));
        const columns=series&&panel(t('Spalten pro Gerät','Columns by device'),true,...['desktop','tablet','mobile'].map(d=>range('cols_'+d)));
        const margins=series&&panel(t('Ränder und Bildabstände','Margins and spacing'),false,...['wide','phone'].map(prefix=>{
            const stem=prefix+'_', unit=settings[stem+'unit'];
            const labels={top:t('Oben','Top'),right:t('Rechts','Right'),bottom:t('Unten','Bottom'),left:t('Links','Left'),x:t('Spaltenabstand','Column gap'),y:t('Bildabstand vertikal','Row gap')};
            const fill=value=>saveChanges(Object.fromEntries(Object.keys(labels).map(k=>[stem+k,value]).concat([[stem+'unit',value===undefined?undefined:unit]])));
            return el('div',{key:prefix,className:'sb-spacing'},
                el('strong',null,prefix==='wide'?t('Desktop und Tablet','Desktop and tablet'):t('Mobil','Mobile')),
                select(t('Einheit','Unit'),unit,{px:'px',vw:'vw'},v=>{
                    const patch={[stem+'unit']:v};
                    if(v==='vw')for(const k of Object.keys(labels))if(Number(settings[stem+k])>30)patch[stem+k]='30';
                    saveChanges(patch);
                }),
                ...Object.entries(labels).map(([key,label])=>el(wp.components.TextControl,{key,type:'number',label:label+' ('+unit+')',value:settings[stem+key],min:0,max:unit==='vw'?30:300,step:.01,
                    onChange:v=>set(stem+key,String(Math.max(0,Math.min(unit==='vw'?30:300,Number(v)||0)))),__next40pxDefaultSize:true,__nextHasNoMarginBottom:true})),
                el('div',{className:'sb-lb-row'},el(Button,{variant:'secondary',onClick:()=>fill('0')},t('Randlos','Edge to edge')),el(Button,{variant:'link',onClick:()=>fill(undefined)},t('Standard','Default'))));
        }));
        const clean=layout==='clean', table=['table','offset'].includes(layout), line=layout==='line';
        const axis=settings.clean_scroll==='right'?'right':'down';
        const fields=paired?['pairwidth','pairgap','pairsplit']:clean?[axis==='down'?'rows':'clean_max_rows']:layout==='exhibition'?['print','space','mat']:line?['scale','gap','tilt','sag']:['scale','gap','tilt'];
        const design=panel(layouts[layout]||t('Darstellung','Appearance'),true,
            clean&&choice('clean_scroll',t('Scrollrichtung','Scroll direction'),{down:t('Nach unten','Down'),right:t('Nach rechts','Right')}),
            clean&&choice('clean_'+axis+'_layout',t('Anordnung','Arrangement'),{grid:t('Raster','Grid'),masonry:t('Versetzt','Masonry')}),
            ...fields.map(range),
            line&&choice('clip',t('Klammer','Clip'),cfg.clips),
            line&&opt('cord',t('Leinenfarbe','Line color'),el('label',null,t('Leinenfarbe','Line color'),el('input',{type:'color',value:settings.cord,onChange:e=>set('cord',e.target.value)}))),
            layout==='exhibition'&&Object.entries(cfg.exhibition).filter(([k])=>k!=='wall'||!settings.background).map(([k,[label,values]])=>choice(k,label,values)));
        function device(d){
            const mobile=d==='phone',key=mobile?'density':'tabletdensity';
            return panel(mobile?t('Mobil','Mobile'):t('Tablet','Tablet'),false,
                choice(d,t('Darstellung','Appearance'),{auto:t('Wie Desktop','As desktop'),table:layouts.table,offset:layouts.offset}),
                settings[d]!=='auto'&&choice(key,t('Bilddichte','Density'),mobile?{2:'2',3:'3',4:'4'}:{3:'3',4:'4',5:'5'}),
                settings[d]!=='auto'&&range(mobile?'mobile':'tabletwidth'),settings[d]!=='auto'&&range(d+'gap'),settings[d]!=='auto'&&range(d+'tilt'));
        }
        const selected=allowed(settings);
        const mode=currentFormat(layout,settings);
        const changeFormat=value=>{
            const next=value==='auto'?(selected.length?selected:formats):value==='original'?selected:[...new Set([...selected,value])];
            saveChanges({clean_formats:next.join(','),default_format:value,...(clean?{clean_photo_format:value==='original'?'original':'homepage'}:{})});
        };
        const formatPanel=panel(t('Bildformat','Aspect ratio'),false,
            select(t('Standardformat','Default ratio'),mode,{original:t('Originalformat','Original'),auto:t('Nächstes zulässiges Format','Nearest allowed ratio'),...Object.fromEntries(formats.map(f=>[f,f]))},changeFormat),
            el('p',null,t('Zulässige Formate für die automatische Auswahl','Allowed ratios for automatic selection')),
            el('div',{className:'sb-format-list'},...formats.map(f=>el(CheckboxControl,{key:f,label:f,checked:selected.includes(f),onChange:on=>{
                const next=on?[...selected,f]:selected.filter(v=>v!==f);
                saveChanges({clean_formats:next.join(','),default_format:next.length?'auto':'original',...(clean?{clean_photo_format:next.length?'homepage':'original'}:{})});
            }}))),
            ['default_format','clean_formats','clean_photo_format'].some(k=>k in custom)&&el(Button,{variant:'link',onClick:()=>saveChanges({default_format:undefined,clean_formats:undefined,clean_photo_format:undefined})},t('Standard übernehmen','Use default')));
        const files=String(settings.files||'auto').split(',');
        const sizes=panel(t('Vorschaubilder','Preview images'),false,
            opt('files','Vorschaubilder',select(t('Bildgrößen','Image sizes'),files.includes('auto')?'auto':files.includes('thumbnail')?'thumbnail':'custom',
                {auto:t('Automatisch','Automatic'),thumbnail:t('Vorschaubild','Thumbnail'),custom:t('Größen auswählen','Choose sizes')},
                v=>set('files',v==='custom'?'large':v))),
            !files.includes('auto')&&!files.includes('thumbnail')&&Object.entries(cfg.sizes).filter(([k])=>k!=='thumbnail').map(([key,label])=>
                el(CheckboxControl,{key,label,checked:files.includes(key),onChange:on=>set('files',(on?[...files,key]:files.filter(f=>f!==key)).join(',')||'auto')})),
            el('p',null,t('Fehlende Größen werden durch verfügbare Varianten ersetzt.','Falls back to available sizes.')));
        const inspector=el(wp.blockEditor.InspectorControls,null,layoutPanel,!!layout&&pictures,!!layout&&backgroundPanel,columns,margins,!!layout&&!series&&design,
            !!layout&&!series&&!paired&&formatPanel,table&&device('tablet'),table&&device('phone'),!!layout&&sizes);
        return el(wp.element.Fragment,null,inspector,
            el('div',props,el('div',{className:'sb-lb-row sb-lb-head'},!!layout&&symbol(layout),el('strong',null,series?(settings.series_layout==='grid'?t('Raster','Grid'):'Masonry'):layouts[layout]||title),!!items.length&&el('span',null,count)),
                !layout&&el('p',null,t('Wähle rechts unter „Block“ ein Layout.','Choose a layout in the block settings.')),
                !!layout&&linked&&home===undefined&&el(Spinner),
                !!layout&&!items.length&&el('p',null,t('Wähle rechts unter „Block“ die Bildquelle und Fotos.','Choose a source and images in the block settings.')),
                !!layout&&!!items.length&&el(Preview,{layout,items,settings:{...settings,secondary:'none'},device:previewDevice,texts:!linked&&!attached?attrs.galleryText:null})));
    }

    wp.blocks.registerBlockType('smartbeaver/portfolio-layout', {
        apiVersion: 3, title, category: 'media', attributes, supports, usesContext: ['postId'],
        icon: symbol('table'),
        description: t('Zeige eigene Fotos oder die Startseitenauswahl in einem von sechs Layouts.',
            'Display your own photos or the homepage selection in one of six layouts.'),
        keywords: [t('Fotolayout', 'Photo layout'), t('Galerie', 'Gallery'), t('Startseitenlayout', 'Homepage layout'), ...Object.values(layouts)],
        edit: Edit, save: () => null,
    });
})(window.wp, window.smartBeaverLayoutBlock, window.smartBeaverLayoutIcons);

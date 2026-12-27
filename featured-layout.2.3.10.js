((wp)=>{
    'use strict';
    const el=wp.element.createElement, key='_smartbeaver_sb_featured_layout';
    const de=document.documentElement.lang.startsWith('de');
    function Visibility(){
        const {type,value}=wp.data.useSelect(select=>{
            const store=select('core/editor');
            return {type:store.getCurrentPostType(),value:store.getEditedPostAttribute('meta')?.[key]||'inherit'};
        },[]);
        const {editPost}=wp.data.useDispatch('core/editor');
        if(!['page','post'].includes(type))return null;
        const label=de?(type==='page'?'Seitenbild':'Beitragsbild'):'Featured image';
        const show=de?'Anzeigen':'Show',hide=de?'Ausblenden':'Hide';
        return el(wp.editor.PluginDocumentSettingPanel,{name:'visibility',title:'SmartBeaver · '+label},
            el(wp.components.SelectControl,{
                label:de?'Bild im Layout':'Image in layout',value,
                options:[{value:'inherit',label:(de?'Global · ':'Default · ')+(window.smartbeaverFeaturedDefaults[type]?show:hide)},
                    {value:'show',label:show},{value:'hide',label:hide}],
                help:de?'Gilt nur für die Einzelansicht. Galerie und Vorschaubilder bleiben erhalten.':'Only affects this single view. Galleries and thumbnails are preserved.',
                onChange:choice=>editPost({meta:{[key]:choice}})
            }));
    }
    wp.plugins.registerPlugin('smartbeaver-featured-layout',{render:Visibility,icon:'format-image'});
})(window.wp);

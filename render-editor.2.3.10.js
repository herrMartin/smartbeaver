(wp=>{
    const el=wp.element.createElement;
    function Rendering(){
        const meta=wp.data.useSelect(s=>s('core/editor').getEditedPostAttribute('meta'),[]);
        const {editPost}=wp.data.useDispatch('core/editor');
        if(!meta)return null;
        return el(wp.editor.PluginDocumentSettingPanel,{name:'rendering',title:'SmartBeaver · Rendering'},
            el(wp.components.SelectControl,{label:'Rendering-Optimierung',value:meta._smartbeaver_sb_render_mode||'inherit',__next40pxDefaultSize:true,
                options:[{value:'inherit',label:'Globale Einstellung'},{value:'on',label:'Für diesen Inhalt aktivieren'},{value:'off',label:'Für diesen Inhalt ausschalten'}],
                help:'Die globale Einstellung „Aus“ schaltet alle Regeln ab.',
                onChange:value=>editPost({meta:{_smartbeaver_sb_render_mode:value}})}));
    }
    wp.plugins.registerPlugin('smartbeaver-rendering',{render:Rendering,icon:'performance'});
})(window.wp);

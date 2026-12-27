((wp,config)=>{
    'use strict';
    const el=wp.element.createElement;
    function LazySettings(){
        const {type,meta}=wp.data.useSelect(select=>{
            const editor=select('core/editor');
            return {type:editor.getCurrentPostType(),meta:editor.getEditedPostAttribute('meta')};
        },[]);
        const {editPost}=wp.data.useDispatch('core/editor');
        if(!['page','post'].includes(type)||!meta)return null;
        return el(wp.editor.PluginDocumentSettingPanel,{name:'lazy',title:'SmartBeaver · Lazy Loading'},
            ...Object.entries(config.fields).map(([field,{label,options}])=>{
                const key='_smartbeaver_sb_lazy_'+field,selected=options.find(o=>o.value===config.defaults[field]);
                return el(wp.components.SelectControl,{key,label,value:meta[key]||'inherit',
                    options:[{value:'inherit',label:config.inherit+' · '+selected.label},...options],
                    __next40pxDefaultSize:true,onChange:value=>editPost({meta:{[key]:value}})});
            }),el('p',null,config.help));
    }
    wp.plugins.registerPlugin('smartbeaver-lazy-loading',{render:LazySettings,icon:'performance'});
})(window.wp,window.smartbeaverLazyEditor);

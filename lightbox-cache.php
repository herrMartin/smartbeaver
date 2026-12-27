<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// These filters run before some optimizers inspect the rendered page. Keep them
// independent of admin scans and return the original value on unexpected input.
function sb_lightbox_paths(): array {
    $paths=[];
    foreach(['folder-photoswipe','folder-lightbox'] as $name){
        $path=wp_parse_url(sb_asset_url($name.'.js'),PHP_URL_PATH);
        if(!is_string($path)||!str_ends_with($path,'/'.sb_asset_file($name.'.js')))return [];
        $dir=dirname($path);
        if(!preg_match('~^/[a-zA-Z0-9_./%-]+$~D',$dir)||str_contains($dir,'..'))return [];
        $paths[]=rtrim($dir,'/').'/'.$name;
    }
    return $paths;
}
function sb_lightbox_append($list,$entries){
    if(!is_array($list))return $list;
    foreach($entries as $entry)if(!in_array($entry,$list,true))$list[]=$entry;
    return $list;
}
foreach(['powered_cache_delay_exclusions','powered_cache_fo_excluded_js_files',
         'litespeed_optm_js_defer_exc','litespeed_optm_gm_js_exc','litespeed_optimize_js_excludes',
         'rocket_delay_js_exclusions','rocket_exclude_js'] as $smartbeaver_sb_hook){
    add_filter($smartbeaver_sb_hook,static function($list)use($smartbeaver_sb_hook){
        if(!is_array($list))return $list;
        try{
            if($smartbeaver_sb_hook==='litespeed_optm_js_defer_exc'&&!in_array(get_option('litespeed.conf.optm-js_defer'),[2,'2'],true))return $list;
            return sb_lightbox_append($list,sb_lightbox_paths());
        }catch(\Throwable $error){return $list;}
    },20);
}
unset($smartbeaver_sb_hook);
add_filter('sgo_javascript_combine_exclude',static function($list){
    return sb_lightbox_append($list,['sb-folder-photoswipe','sb-folder-lightbox','smartbeaver-sb-folder-photoswipe','smartbeaver-sb-folder-lightbox']);
},20);

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Load these adapters in front-end, REST and background requests as well as wp-admin.
// Plugin detection describes available integrations, not proof of an active queue.
function sb_image_optimizers(){
    $active=array_filter((array)get_option('active_plugins',[]),'is_string');
    if(is_multisite())$active=array_merge($active,array_keys((array)get_site_option('active_sitewide_plugins',[])));
    $known=['flying-press'=>'FlyingPress','flyingpress'=>'FlyingPress','imagify'=>'Imagify','ewww-image-optimizer'=>'EWWW Image Optimizer',
        'shortpixel-image-optimiser'=>'ShortPixel','wp-smushit'=>'Smush','wp-smush-pro'=>'Smush Pro','optimole-wp'=>'Optimole',
        'webp-converter-for-media'=>'Converter for Media','webp-express'=>'WebP Express','image-optimization'=>'Image Optimizer',
        'litespeed-cache'=>'LiteSpeed Cache','sg-cachepress'=>'Speed Optimizer'];
    $report=['direct'=>[],'other'=>[]];
    foreach($active as $plugin){
        if(!is_string($plugin))continue;
        $name=$known[explode('/',strtolower($plugin))[0]]??'';
        if($name==='')continue;
        $group=in_array($name,['FlyingPress','Imagify','EWWW Image Optimizer','Smush','Smush Pro','ShortPixel'],true)?'direct':'other';
        if(!in_array($name,$report[$group],true))$report[$group][]=$name;
    }
    return $report;
}
function sb_optimizer_file_key($file){
    return 'smartbeaver_sb_image_path_'.md5(wp_normalize_path($file));
}
// One lease per attachment. Simultaneous editors cannot replace one another's exclusions.
function sb_optimizer_hold($id){
    if($id<1)return;
    $ttl=15*MINUTE_IN_SECONDS;
    set_transient('smartbeaver_sb_image_hold_'.(int)$id,1,$ttl);
    if(!in_array('EWWW Image Optimizer',sb_image_optimizers()['direct'],true))return;
    foreach(sb_media_record($id)['files'] as $path=>$kind){
        if($kind!=='backup'&&sb_local_path($path))set_transient(sb_optimizer_file_key($path),1,$ttl);
    }
}
function sb_optimizer_held($id){
    return (is_int($id)||is_string($id))&&ctype_digit((string)$id)&&(int)$id>0&&get_transient('smartbeaver_sb_image_hold_'.(int)$id);
}
add_filter('flying_press_optimization_image_ids',static function($ids){
    if(!is_array($ids)||!$ids)return $ids;
    // Prime the option cache by chunk rather than querying once per library item.
    $out=[];
    foreach(array_chunk($ids,250) as $chunk){
        if(!wp_using_ext_object_cache()){
            $keys=[];
            foreach($chunk as $id)if(is_int($id)||is_string($id)){
                $keys[]='_transient_sb_image_hold_'.(int)$id;
                $keys[]='_transient_timeout_sb_image_hold_'.(int)$id;
            }
            if($keys)wp_prime_option_caches($keys);
        }
        foreach($chunk as $id)if(!sb_optimizer_held($id))$out[]=$id;
    }
    return count($out)===count($ids)?$ids:$out;
},PHP_INT_MAX);
add_filter('imagify_auto_optimize_attachment',static fn($allow,$id=0)=>sb_optimizer_held($id)?false:$allow,PHP_INT_MAX,2);
add_filter('wp_smush_should_skip_auto_smush',static fn($skip,$id=0)=>sb_optimizer_held($id)?true:$skip,PHP_INT_MAX,2);
add_filter('shortpixel/media/uploadhook',static fn($allow,$item=null,$meta=null,$id=0)=>sb_optimizer_held($id)?false:$allow,PHP_INT_MAX,4);
add_filter('imagify_bulk_optimize_media',static fn($allow,$id=0,$context='')=>$context==='wp'&&sb_optimizer_held($id)?false:$allow,PHP_INT_MAX,3);
add_filter('ewww_image_optimizer_bypass',static function($skip,$file=''){
    if($skip||!is_string($file)||$file==='')return $skip;
    return get_transient(sb_optimizer_file_key($file))?true:$skip;
},PHP_INT_MAX,2);

// WordPress also applies output mappings when an editor explicitly requests a format.
// Install only around our encoder calls, including make_subsize() with a null filename.
function sb_optimizer_keep_format($formats,$filename=null,$mime=''){
    if(is_array($formats)&&is_string($mime))unset($formats[$mime]);
    return $formats;
}

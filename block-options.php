<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
require_once __DIR__.'/series-inline.php';

// Only gallery fields may travel from the Studio settings into a block.
function sb_block_ranges(): array {
    $out=[];
    foreach(sb_ranges() as $key=>$spec){
        if(str_starts_with($key,'grid_home_'))$out[substr($key,10)]=$spec;
        elseif(str_starts_with($key,'grid_cols_'))$out[substr($key,5)]=$spec;
    }
    return $out;
}
// Empty means the layout keeps its own surface (including the exhibition wall).
function sb_block_background($value): string {
    return is_string($value)&&($value==='transparent'||preg_match('/^#[a-f0-9]{6}$/iD',$value))?$value:'';
}
function sb_block_options(array $attrs): array {
    $data=$attrs['galleryOptions']??[];
    if(!is_array($data))return [];
    $ranges=sb_block_ranges();
    $enums=[
        'mode'=>['home','series'],'secondary'=>['none','clean','table','offset','line','exhibition'],
        'series_loop'=>['0','1'],'series_layout'=>['masonry','grid'],'wide_unit'=>['vw','px'],'phone_unit'=>['vw','px'],
        'clean_scroll'=>['down','right'],'clean_down_layout'=>['grid','masonry'],'clean_right_layout'=>['grid','masonry'],
        'clean_photo_format'=>['original','homepage'],'default_format'=>['auto','original','1:1','3:2','5:4','16:9','2:3','4:5','9:16'],
        'clip'=>array_keys(sb_clips()),'phone'=>['auto','table','offset'],'tablet'=>['auto','table','offset'],
        'density'=>['2','3','4'],'tabletdensity'=>['3','4','5']
    ];
    foreach(sb_exhibition_fields() as $key=>$field)$enums[$key]=array_keys($field[1]);
    $out=[];
    foreach($data as $key=>$raw){
        if(!is_string($raw)&&!is_int($raw)&&!is_float($raw))continue;
        $value=(string)$raw;
        if(isset($ranges[$key])&&is_numeric($value)){
            [$lo,$hi]=$ranges[$key];$value=(string)max($lo,min($hi,(int)$value));
        }elseif(isset($enums[$key])&&in_array($value,$enums[$key],true)){
            // Validated above.
        }elseif(preg_match('/^(wide|phone)_(top|right|bottom|left|x|y)$/D',$key)){
            if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$value)||(float)$value>300)continue;
        }elseif($key==='background'){
            $value=sb_block_background($value);
            if($value==='')continue;
        }elseif($key==='cord'&&preg_match('/^#[a-f0-9]{6}$/iD',$value)){
            $value=sanitize_hex_color($value);
        }elseif($key==='clean_formats'){
            $value=implode(',',sb_clean_formats($value));
        }elseif($key==='files'){
            $choices=explode(',',$value);
            if(array_diff($choices,array_merge(['auto'],get_intermediate_image_sizes()))||
                (count($choices)>1&&array_intersect(['thumbnail','auto'],$choices)))continue;
        }else continue;
        $out['grid_home_'.$key]=$value;
    }
    return $out;
}
function sb_block_config(): array {
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $defaults=sb_inline_series_defaults($grid);
    foreach($grid as $key=>$value){
        if(!str_starts_with($key,'grid_home_')||!is_scalar($value))continue;
        $defaults[substr($key,10)]??=$value;
    }
    $sizes=[];
    foreach((wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes()) as $key=>$spec){
        if($key==='full')continue;
        $sizes[$key]=$key.' · '.$spec['width'].' × '.$spec['height'];
    }
    return ['defaults'=>$defaults,'ranges'=>sb_block_ranges(),'clips'=>sb_clips(),'exhibition'=>sb_exhibition_fields(),'sizes'=>$sizes,
        'loopAvailable'=>false];
}

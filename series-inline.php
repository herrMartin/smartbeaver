<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Inline blocks inherit the Studio grid, but never inherit navigation to other series.
function sb_inline_series_defaults(array $grid): array {
    $values=[
        'mode'=>'home','secondary'=>'none','series_loop'=>'0',
        'series_layout'=>$grid['grid_layout']==='grid'?'grid':'masonry',
        'series_files'=>(string)$grid['grid_files'],
    ];
    foreach(['cols_desktop','cols_tablet','cols_mobile'] as $key)$values[$key]=(string)$grid['grid_'.$key];
    foreach(['wide','phone'] as $device){
        foreach(['unit','top','right','bottom','left','x','y'] as $field){
            $key=$device.'_'.$field;
            $values[$key]=(string)$grid['grid_'.$key];
        }
    }
    return $values;
}

function sb_inline_series_options(array $grid,array $custom,int $post_id): array {
    $values=sb_inline_series_defaults($grid);
    foreach($values as $key=>$default)$values[$key]=$custom['grid_home_'.$key]??$default;
    unset($values['series_files']);
    $values['secondary']='none';
    foreach(['cols_desktop','cols_tablet','cols_mobile'] as $key)$values[$key]=(int)$values[$key];
    foreach(['wide','phone'] as $device){
        $max=$values[$device.'_unit']==='vw'?30:300;
        foreach(['top','right','bottom','left','x','y'] as $field){
            $key=$device.'_'.$field;
            $values[$key]=max(0,min($max,(float)$values[$key]));
        }
    }
    if($values['series_loop']==='1'&&$grid['grid_series_loop']==='1'){
        // Use the same published, password-free menu allowlist as the REST viewer.
        $order=array_keys(sb_public_viewer_series());
        $pos=array_search($post_id,$order,true);
        if($pos!==false)$order=array_merge(array_slice($order,$pos+1),array_slice($order,0,$pos));
        if($order){
            $values['viewer_series']=$order;
            $values['viewer_url']=rest_url('smartbeaver/v1/viewer-series');
            return $values;
        }
    }
    $values['series_loop']='0';
    return $values;
}

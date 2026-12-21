<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_gallery_snapshot(){
    $galleries=[];
    foreach(array_merge(['home'],series_keys()) as $key)$galleries[$key]=gallery_ids($key);
    return $galleries;
}
function sb_gallery_revision($galleries){
    return hash('sha256',serialize([$galleries,get_option('ps_photos',[]),caption_settings()]));
}
function sb_gallery_changes($photos,$reset,$revision){
    $current=sb_gallery_snapshot();
    if($revision!==sb_gallery_revision($current)){
        return new \WP_Error('stale',sb_i('Die Galerien haben sich geändert. Bitte neu laden.','The galleries changed. Please reload.'));
    }
    $selected=get_option('ps_photos',[]);
    if(!is_array($photos)||!is_array($reset))return new \WP_Error('invalid','Invalid galleries');
    foreach($current as $key=>$ids){
        if(!array_key_exists($key,$photos))continue;
        if(!empty($reset[$key])){
            unset($selected[$key]);
            continue;
        }
        $input=$photos[$key];
        if(!is_string($input)||($input!==''&&!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D',$input))){
            return new \WP_Error('invalid',sb_i('Ungültige Bildauswahl.','Invalid photo selection.'));
        }
        if($input===implode(',',$ids))continue;
        $list=$input===''?[]:array_values(wp_parse_id_list($input));
        sb_prime_photos($list);
        foreach($list as $id){
            if(!wp_attachment_is_image($id)||!current_user_can('read_post',$id)){
                return new \WP_Error('missing',sb_i('Bild nicht verfügbar. Bitte Auswahl prüfen.','Photo unavailable. Check your selection.'));
            }
        }
        $selected[$key]=$list;
    }
    return $selected;
}

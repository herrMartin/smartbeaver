<?php
// Loaded by edit-media.php in a disposable site.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function optimizer_request($id,$action='smartbeaver_sb_prepare_photo'){
    return ['id'=>$id,'nonce'=>wp_create_nonce('smartbeaver_sb_replace_photo_'.$id),'action'=>$action];
}
function optimizer_switch($id,$other=false){
    $old=get_attached_file($id,true);
    $file=substr($old,0,-3).'avif';
    $im=$other?imagecreatetruecolor(800,600):imagecreatefrompng($old);
    imageavif($im,$file,85);
    $meta=wp_get_attachment_metadata($id,true);
    $meta['file']=_wp_relative_upload_path($file);
    $meta['filesize']=filesize($file);
    update_post_meta($id,'_wp_attached_file',$meta['file']);
    update_post_meta($id,'_wp_attachment_metadata',$meta);
    return $file;
}
$plugins=['flying-press/flying-press.php','imagify/imagify.php','ewww-image-optimizer/ewww-image-optimizer.php','wp-smushit/wp-smush.php','shortpixel-image-optimiser/wp-shortpixel.php','optimole-wp/optimole-wp.php',42];
$fake=static fn()=>$plugins;
add_filter('option_active_plugins',$fake);
$report=S\sb_image_optimizers();
check_photo(count($report['direct'])===5&&in_array('FlyingPress',$report['direct'],true)&&in_array('Optimole',$report['other'],true),'recognize supported and monitored optimizers');
$a=photo_fixture('during');$b=photo_fixture('unrelated');
$request=optimizer_request($a);
check_photo(!photo_ajax(['nonce'=>'x']+$request)&&apply_filters('flying_press_optimization_image_ids',[$a,$b])===[$a,$b],'invalid nonce cannot reserve images');
$opened=photo_ajax($request);
check_photo($opened['success']&&$opened['data']['mime']==='image/png','open latest snapshot');
check_photo(apply_filters('flying_press_optimization_image_ids',[(string)$a,$b])===[$b],'FlyingPress excludes only edited attachment');
check_photo(apply_filters('wp_smush_should_skip_auto_smush',false,$a)&&!apply_filters('wp_smush_should_skip_auto_smush',false,$b)
    &&apply_filters('wp_smush_should_skip_auto_smush',true,$b),'Smush automatic optimization exclusions');
check_photo(!apply_filters('shortpixel/media/uploadhook',true,null,[],$a)&&apply_filters('shortpixel/media/uploadhook',true,null,[],$b)
    &&!apply_filters('shortpixel/media/uploadhook',false,null,[],$b),'ShortPixel automatic upload exclusions');
check_photo(!apply_filters('imagify_auto_optimize_attachment',true,$a,[])&&apply_filters('imagify_auto_optimize_attachment',true,$b,[])
    &&!apply_filters('imagify_bulk_optimize_media',true,$a,'wp')&&apply_filters('imagify_bulk_optimize_media',true,$a,'custom-folders'),'Imagify honors exact id and context');
check_photo(apply_filters('ewww_image_optimizer_bypass',false,get_attached_file($a,true))&&!apply_filters('ewww_image_optimizer_bypass',false,get_attached_file($b,true))
    &&apply_filters('ewww_image_optimizer_bypass',true,'unrelated'),'EWWW exact file and existing exclusions');
$old=get_attached_file($a,true);
$avif=optimizer_switch($a);
$save=optimizer_request($a,'smartbeaver_sb_replace_photo')+['stamp'=>$opened['data']['stamp'],'format'=>'webp','quality'=>'82','crop'=>'[5,5,630,420]','confirm'=>'replace'];
$retry=photo_ajax($save);
check_photo(!empty($retry['data']['retry'])&&file_exists($avif)&&get_post_mime_type($a)==='image/png','wait for a stable snapshot before continuing');
$done=photo_ajax($save+['stable'=>$retry['data']['retry']]);
check_photo($done['success']&&$done['data']['width']===630&&$done['data']['mime']==='image/webp'&&$done['data']['resumed']&&is_file($old)&&is_file($avif),'automatic retry keeps crop and both foreign sources');
check_photo(!photo_ajax($save+['stable'=>$retry['data']['retry']])['success'],'no stale replay after successful save');
$mid=photo_fixture('mid-encode');
$opened=photo_ajax(optimizer_request($mid))['data'];
$switch=static function($sizes,$meta,$id)use($mid){
    if((int)$id===$mid)optimizer_switch($id);
    return $sizes;
};
add_filter('intermediate_image_sizes_advanced',$switch,20,3);
$save=optimizer_request($mid,'smartbeaver_sb_replace_photo')+['stamp'=>$opened['stamp'],'format'=>'webp','quality'=>'82','crop'=>'null','confirm'=>'replace'];
try{$step=photo_ajax($save);}finally{remove_filter('intermediate_image_sizes_advanced',$switch,20);}
check_photo(($step['data']['retry']??'')==='recheck'&&is_file($folder.'mid-encode.png')&&is_file($folder.'mid-encode.avif'),'discard staging on a switch during resize');
$step=photo_ajax($save+['stable'=>'recheck']);
$step=photo_ajax($save+['stable'=>$step['data']['retry']]);
check_photo($step['success']&&$step['data']['resumed']&&get_post_mime_type($mid)==='image/webp','resume from untouched PNG after interruption during encoding');
foreach(['different','history','missing','same'] as $case){
    $id=photo_fixture('switch-'.$case);
    $op=photo_ajax(optimizer_request($id))['data'];
    $other=optimizer_switch($id,$case==='different');
    if($case==='missing')unlink($folder.'switch-missing.png');
    if($case==='history')update_post_meta($id,'_wp_attachment_backup_sizes',['full-orig'=>['file'=>'switch-history.png','width'=>800,'height'=>600]]);
    $save=optimizer_request($id,'smartbeaver_sb_replace_photo')+['stamp'=>$op['stamp'],'format'=>'avif','quality'=>'85','crop'=>'null','confirm'=>'replace'];
    $probe=photo_ajax($save);
    $out=photo_ajax($save+['stable'=>$probe['data']['retry']??'']);
    check_photo($case==='same'?($out['success']&&$out['data']['reused']&&get_post_mime_type($id)==='image/avif'&&get_attached_file($id,true)===$other)
        :(!$out['success']&&is_file($other)&&get_post_mime_type($id)==='image/png'),'external switch '.$case);
}
$id=photo_fixture('early');
$real=optimizer_switch($id);
$op=photo_ajax(optimizer_request($id));
$op=photo_ajax(optimizer_request($id)+['stable'=>$op['data']['retry']??'']);
check_photo($op['success']&&$op['data']['mime']==='image/avif'&&$op['data']['corrected']&&get_post_mime_type($id)==='image/avif'&&is_file($real),'repair stale type on open');
$id=photo_fixture('force');
$force=static fn()=>['image/webp'=>'image/avif','image/png'=>'image/avif'];
add_filter('image_editor_output_format',$force);
try{$result=photo_edit($id,'webp');}finally{remove_filter('image_editor_output_format',$force);}
check_photo($result['mime']==='image/webp'&&wp_getimagesize(get_attached_file($id,true))['mime']==='image/webp','format override isolated to SmartBeaver encoder');
check_photo(!has_filter('image_editor_output_format','PortfolioStudio\sb_optimizer_keep_format'),'output format guard removed after editing');
remove_filter('option_active_plugins',$fake);
delete_transient('smartbeaver_sb_image_hold_'.$a);
check_photo(apply_filters('flying_press_optimization_image_ids',[$a,$b])===[$a,$b],'expired lease no longer affects queues');
// An optimizer changed only the full-size original and the post's type.
// The scaled PNG remains the file WordPress actually displays.
function optimizer_mixed($name){
    global $folder;
    $id=photo_fixture($name.'-scaled','png',['original_image'=>$name.'.avif']);
    $image=imagecreatefrompng($folder.$name.'-scaled.png');
    imageavif($image,$folder.$name.'.avif',82);
    return $id;
}
$mixed=optimizer_mixed('reverse');
wp_update_post(['ID'=>$mixed,'post_mime_type'=>'image/avif']);
$row=S\sb_care_media($mixed);
check_photo(($row['optimizerType']??'')==='image/avif'&&$row['format']==='image/png','health detects stale AVIF type on scaled PNG');
$open=optimizer_request($mixed);
$wait=photo_ajax($open);
$info=photo_ajax($open+['stable'=>$wait['data']['retry']])['data'];
check_photo($info['corrected']&&$info['mime']==='image/png'&&$info['original']['name']==='reverse.avif'&&get_post_mime_type($mixed)==='image/png','restore type of scaled image when full-size original has a different format');
$next=photo_edit($mixed,'webp');
check_photo(str_ends_with($next['original']['name'],'.webp')&&is_file(wp_get_original_image_path($mixed)),'convert mixed source family and refresh original link');
$mixed=optimizer_mixed('type-only');
$opened=photo_ajax(optimizer_request($mixed))['data'];
wp_update_post(['ID'=>$mixed,'post_mime_type'=>'image/avif']);
$save=optimizer_request($mixed,'smartbeaver_sb_replace_photo')+['stamp'=>$opened['stamp'],'format'=>'webp','quality'=>'82','crop'=>'[5,5,630,420]','confirm'=>'replace'];
$wait=photo_ajax($save);
$result=photo_ajax($save+['stable'=>$wait['data']['retry']]);
check_photo($result['success']&&$result['data']['resumed']&&$result['data']['width']===630&&is_file($folder.'type-only-scaled.png')&&is_file($folder.'type-only.avif'),'resume exact image if only the post type changed');
$mixed=optimizer_mixed('reject-edit');
$opened=photo_ajax(optimizer_request($mixed))['data'];
wp_update_post(['ID'=>$mixed,'post_mime_type'=>'image/avif']);
imagepng(imagecreatetruecolor(800,600),$folder.'reject-edit-scaled.png');
$save=optimizer_request($mixed,'smartbeaver_sb_replace_photo')+['stamp'=>$opened['stamp'],'format'=>'webp','quality'=>'82','crop'=>'null','confirm'=>'replace'];
$wait=photo_ajax($save);
$result=photo_ajax($save+['stable'=>$wait['data']['retry']]);
check_photo(!$result['success']&&get_post_mime_type($mixed)==='image/avif','never treat changed pixels as a type-only change');
foreach(['same-source','other-source'] as $name){
    $mixed=photo_fixture($name.'-scaled','png',['original_image'=>$name.'.png']);
    copy($folder.$name.'-scaled.png',$folder.$name.'.png');
    $opened=photo_ajax(optimizer_request($mixed))['data'];
    $full=$name==='same-source'?imagecreatefrompng($folder.$name.'.png'):imagecreatetruecolor(800,600);
    imageavif($full,$folder.$name.'.avif',85);
    $meta=wp_get_attachment_metadata($mixed,true);
    $meta['original_image']=$name.'.avif';
    update_post_meta($mixed,'_wp_attachment_metadata',$meta);
    wp_update_post(['ID'=>$mixed,'post_mime_type'=>'image/avif']);
    $save=optimizer_request($mixed,'smartbeaver_sb_replace_photo')+['stamp'=>$opened['stamp'],'format'=>'webp','quality'=>'82','crop'=>'null','confirm'=>'replace'];
    $wait=photo_ajax($save);
    $result=photo_ajax($save+['stable'=>$wait['data']['retry']]);
    check_photo($result['success']===($name==='same-source')&&is_file($folder.$name.'.png')&&is_file($folder.$name.'.avif')&&is_file($folder.$name.'-scaled.png'),'verify changed full-size source before resuming '.$name);
}

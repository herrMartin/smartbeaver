<?php
// Run with GD on an isolated WP test site with an empty, disposable uploads directory.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function clean_check($ok,$label){
    if(!$ok)throw new RuntimeException("FAIL $label");
    echo "PASS $label\n";
}
function clean_denied($fn,$label){
    try{$fn();}catch(RuntimeException $e){clean_check(true,$label);return;}
    clean_check(false,$label);
}
function clean_finish($state){
    for($i=0;$i<1000&&in_array($state['stage'],['scan','apply'],true);$i++)
        $state=S\sb_cleanup_control('tick',['run'=>$state['run']]);
    return $state;
}
function clean_photo($stem,$variants){
    global $folder;
    $path=$folder.$stem.'.jpg';
    imagejpeg(imagecreatetruecolor(800,600),$path);
    $id=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>$stem,'post_status'=>'inherit'],$path);
    $m=['file'=>'2026/12/'.$stem.'.jpg','width'=>800,'height'=>600,'sizes'=>[],'credit'=>'Müller'];
    foreach($variants as $key=>$w){
        $h=(int)($w*.75);
        $file="$stem-{$w}x{$h}.jpg";
        imagejpeg(imagecreatetruecolor($w,$h),$folder.$file);
        $m['sizes'][$key]=['file'=>$file,'width'=>$w,'height'=>$h,'mime-type'=>'image/jpeg'];
    }
    wp_update_attachment_metadata($id,$m);
    return $id;
}
$folder=wp_get_upload_dir()['basedir'].'/2026/12/';
wp_mkdir_p($folder);
update_option('smartbeaver_ps_grid',['grid_home_files'=>'featured-thumb','grid_files'=>'featured-thumb']);
update_option('smartbeaver_ps_heights',[160=>false,200=>true]);
add_image_size('1536x1536',1536,1536);
add_image_size('2048x2048',2048,2048);
$first=clean_photo('beach',['old-hero'=>320,'smartbeaver-height-160'=>160,'featured-thumb'=>128,'1536x1536'=>512,'2048x2048'=>592]);
$second=clean_photo('lake',['old-hero'=>320,'duplicate'=>120,'same-file'=>120]);
$linked=clean_photo('path',['old-hero'=>320]);
$third=clean_photo('flowers',['tiny'=>112]);
$opt=clean_photo('logo',['tiny'=>112]);
update_option('custom_header_picture','logo-112x84.jpg');
wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Test','post_content'=>'<img src="/path-320x240.jpg">']);
$main=hash_file('sha256',$folder.'beach.jpg');
$before=wp_get_attachment_metadata($first,true);
$bytes=filesize($folder.'beach-320x240.jpg');
clean_check(isset(S\sb_studio_areas()['optimize'][1]['cleanup']),'Dedicated image cleanup is reachable without a health check');
$state=S\sb_cleanup_control('scan');
$run=$state['run'];
clean_check(wp_next_scheduled('smartbeaver_sb_cleanup_worker',[get_current_user_id(),$run]),'Background scan scheduled');
$paused=S\sb_cleanup_control('pause',compact('run'));
clean_check($paused['paused']&&S\sb_cleanup_control('tick',compact('run'))['checked']===0,'Pause stops the worker');
S\sb_cleanup_control('resume',compact('run'));
do_action('smartbeaver_sb_cleanup_worker',get_current_user_id(),$run);
$preview=clean_finish(S\sb_cleanup_control('status'));
$groups=$preview['groups'];
clean_check($preview['stage']==='ready'&&count($groups)===3&&$groups['old-hero']['count']===2&&$groups['tiny']['count']===1&&$groups['smartbeaver-height-160']['count']===1,'Only disabled or retired copies without links, aliases or grid use');
clean_check($groups['old-hero']['bytes']===$bytes*2&&is_file($folder.'beach-320x240.jpg')&&wp_get_attachment_metadata($first,true)===$before,'Preview reports actual bytes and does not change media');
if(getenv('CLEAN_FIXTURE')){
    ob_start();S\sb_cleanup_panel();$html=ob_get_clean();
    $prior=get_user_meta(get_current_user_id(),'smartbeaver_studio_language',true);
    update_user_meta(get_current_user_id(),'smartbeaver_studio_language','de');
    ob_start();S\sb_cleanup_panel();$german=ob_get_clean();
    update_user_meta(get_current_user_id(),'smartbeaver_studio_language',$prior);
    file_put_contents(getenv('CLEAN_FIXTURE'),wp_json_encode(compact('html','german','preview')));
}
$action=['run'=>$run,'keys'=>['old-hero'],'days'=>7,'confirm'=>'quarantine'];
clean_denied(fn()=>S\sb_cleanup_control('delete',$action),'No instant deletion via a quarantine confirmation');
clean_denied(fn()=>S\sb_cleanup_control('quarantine',['keys'=>['1536x1536']]+$action),'Reject unscanned sizes');
clean_denied(fn()=>S\sb_cleanup_control('quarantine',['days'=>0]+$action),'Cannot bypass retention');
clean_denied(fn()=>S\sb_cleanup_control('quarantine',['run'=>'stale']+$action),'Reject stale report');
wp_insert_post(['post_title'=>'New link','post_content'=>'/lake-320x240.jpg','post_status'=>'publish']);
$result=clean_finish(S\sb_cleanup_control('quarantine',$action));
clean_check($result['ok']===1&&$result['bytes']===$bytes&&$result['skipped']===1&&!is_file($folder.'beach-320x240.jpg')&&is_file($folder.'lake-320x240.jpg'),'Recheck links at execution and quarantine only selected files');
clean_check(hash_file('sha256',$folder.'beach.jpg')===$main&&is_file($folder.'beach-160x120.jpg')&&isset(wp_get_attachment_metadata($first,true)['sizes']['1536x1536']),'Original and active or unselected sizes retained');
$vault=clean_finish(S\sb_cleanup_control('vault'));
clean_check($vault['groups']['held']['bytes']===$bytes&&empty($vault['groups']['ready']),'Quarantine shows bytes, no premature deletion');
$log=S\sb_care_history()[0];
$private=S\sb_care_folder($log['key']);
clean_denied(fn()=>S\sb_care_purge($log['key']),'Enforce minimum age on server');
$restored=clean_finish(S\sb_cleanup_control('restore',['run'=>$vault['run'],'keys'=>['held'],'confirm'=>'restore']));
clean_check($restored['ok']===1&&is_file($folder.'beach-320x240.jpg')&&wp_get_attachment_metadata($first,true)===$before,'Restore files and metadata');
clean_check(!file_exists($private),'No leftover backup directory after restore');
$report=clean_finish(S\sb_cleanup_control('scan'));
$del=['run'=>$report['run'],'keys'=>['tiny'],'confirm'=>'delete'];
clean_denied(fn()=>S\sb_cleanup_control('delete',$del),'Permanent deletion requires explicit second confirmation');
$deleted=clean_finish(S\sb_cleanup_control('delete',$del+['permanent'=>'yes']));
clean_check($deleted['ok']===1&&!file_exists($folder.'flowers-112x84.jpg')&&!isset(wp_get_attachment_metadata($third,true)['sizes']['tiny'])&&is_file($folder.'flowers.jpg')&&is_file($folder.'logo-112x84.jpg'),'Confirmed deletion removes only reviewed copies');
$report=clean_finish(S\sb_cleanup_control('scan'));
add_image_size('old-hero',320,240);
$result=clean_finish(S\sb_cleanup_control('delete',['keys'=>['old-hero'],'run'=>$report['run'],'permanent'=>'yes','confirm'=>'delete']));
clean_check($result['ok']===0&&is_file($folder.'beach-320x240.jpg'),'Protect sizes reactivated after preview');
$report=clean_finish(S\sb_cleanup_control('scan'));
$result=clean_finish(S\sb_cleanup_control('quarantine',['run'=>$report['run'],'keys'=>['smartbeaver-height-160'],'days'=>30,'confirm'=>'quarantine']));
clean_check($result['ok']===1,'Quarantine a disabled image height');
$key=S\sb_care_history()[0]['key'];
$private=S\sb_care_folder($key);
$name=S\sb_care_key($key);
$data=get_option($name)['data'];$data['at']-=31*DAY_IN_SECONDS;
update_option($name,['data'=>$data,'proof'=>wp_hash($name.serialize($data))],false);
$vault=clean_finish(S\sb_cleanup_control('vault'));
clean_check($vault['groups']['ready']['count']===1,'Eligible expired backup is shown');
$result=clean_finish(S\sb_cleanup_control('purge',['run'=>$vault['run'],'keys'=>['ready'],'confirm'=>'purge','permanent'=>'yes']));
clean_check($result['ok']===1&&!get_option($name)&&!file_exists($private),'Explicit purge of an expired backup and its directory');
remove_image_size('old-hero');
$both=clean_photo('summer',['rect'=>240,'card'=>220]);
$report=clean_finish(S\sb_cleanup_control('scan'));
$result=clean_finish(S\sb_cleanup_control('delete',['keys'=>['rect','card'],'run'=>$report['run'],'permanent'=>'yes','confirm'=>'delete']));
clean_check($result['ok']===2&&!file_exists($folder.'summer-240x180.jpg')&&!file_exists($folder.'summer-220x165.jpg')&&is_file($folder.'summer.jpg'),'Process multiple selected sizes of one image together');
$report=clean_finish(S\sb_cleanup_control('scan'));
imagejpeg(imagecreatetruecolor(300,225),$folder.'beach-320x240.jpg');
$result=clean_finish(S\sb_cleanup_control('delete',['keys'=>['old-hero'],'run'=>$report['run'],'permanent'=>'yes','confirm'=>'delete']));
clean_check($result['ok']===0&&is_file($folder.'beach-320x240.jpg'),'Do not remove replaced or malformed copies');
wp_set_current_user(0);
clean_denied(fn()=>S\sb_cleanup_control('scan'),'No anonymous access');
wp_set_current_user(1);

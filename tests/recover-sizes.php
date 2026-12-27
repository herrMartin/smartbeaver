<?php
// Run only in a disposable WordPress install with a dedicated upload directory and GD.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function size_check($ok,$label){
    if(!$ok)throw new RuntimeException("FAIL $label");
    echo "PASS $label\n";
}
function size_reject($fn,$label){
    try{$fn();}catch(RuntimeException $e){size_check(true,$label);return;}
    size_check(false,$label);
}
foreach(['thumbnail_size_w'=>150,'thumbnail_size_h'=>150,'thumbnail_crop'=>1,'medium_size_w'=>300,'medium_size_h'=>300,
    'medium_large_size_w'=>768,'medium_large_size_h'=>0,'large_size_w'=>1080,'large_size_h'=>1620] as $k=>$v)update_option($k,$v);
add_image_size('1536x1536',1536,1536);
add_image_size('2048x2048',2048,2048);
$folder=wp_get_upload_dir()['basedir'].'/2026/12/';
wp_mkdir_p($folder);
function size_photo($file,$w,$h,$other=false){
    $im=imagecreatetruecolor($w,$h);
    for($y=0;$y<$h;$y+=8){
        $l=(int)($y/$h*200);
        imagefilledrectangle($im,0,$y,$w,$y+7,($l<<16)+((220-$l)<<8)+115);
    }
    imagefilledellipse($im,(int)($w*0.52),(int)($h*0.43),(int)($w*0.48),(int)($h*0.38),$other?0x00ff00:0x932538);
    imagefilledrectangle($im,0,(int)($h*0.68),(int)($w*.33),$h,0x263953);
    imagewebp($im,$file,89);
}
function size_copy($src,$file,$w,$h,$crop=false){
    $a=imagecreatefromwebp($src);$b=imagecreatetruecolor($w,$h);
    $height=$crop?imagesx($a):imagesy($a);
    imagecopyresampled($b,$a,0,0,0,(int)((imagesy($a)-$height)/2),$w,$h,imagesx($a),$height);
    imagewebp($b,$file,82);
}
function size_attach($file,$sizes=[],$original=''){
    $rel='2026/12/'.basename($file);
    $id=wp_insert_attachment(['post_mime_type'=>'image/webp','post_title'=>basename($file),'post_status'=>'inherit'],$file);
    [$w,$h]=wp_getimagesize($file);
    $m=['file'=>$rel,'width'=>$w,'height'=>$h,'sizes'=>$sizes,'custom'=>['nested'=>'keep ä / 丸']];
    if($original)$m['original_image']=$original;
    update_post_meta($id,'_wp_attachment_metadata',$m);
    return $id;
}
function size_small($stem,$bad=false){
    global $folder;
    $src=$folder.$stem.'.webp';
    size_photo($src,400,600);
    $preview=$folder.$stem.'-200x300.webp';
    if($bad)size_photo($preview,200,300,true);
    else size_copy($src,$preview,200,300);
    return size_attach($src);
}
function size_files($folder){
    $out=[];foreach(glob($folder.'*') as $f)if(is_file($f))$out[basename($f)]=hash_file('sha256',$f);
    return $out;
}
function size_run($auto){
    $job=S\sb_care_start($auto,$auto);
    for($i=0;$i<120&&$job['stage']!=='done';$i++)$job=S\sb_care_tick(get_current_user_id(),$job['run']);
    size_check($job['stage']==='done','Site check finishes despite conflicting records');
    $rows=[];
    for($i=0;$i<$job['chunks'];$i++)foreach(S\sb_care_chunk($job,$i) as $row)if($row['type']==='media')$rows[$row['id']]=$row;
    return [$job,$rows];
}
$stem='serie.Ä.1355';
$original=$folder.$stem.'.webp';$scaled=$folder.$stem.'-scaled.webp';
size_photo($original,1920,2880);size_copy($original,$scaled,1707,2560);
$known=['thumbnail'=>[150,150],'medium'=>[200,300],'medium_large'=>[768,1152],'large'=>[1080,1620],'1536x1536'=>[1024,1536],'2048x2048'=>[1365,2048]];
foreach($known as $alias=>[$w,$h])size_copy($original,$folder.$stem."-{$w}x{$h}.webp",$w,$h,$alias==='thumbnail');
$id=size_attach($scaled,false,basename($original));
$old=S\sb_care_snapshot($id);$hashes=size_files($folder);
$row=S\sb_care_media($id);
size_check(isset($row['actions']['sizes']),'Find six unregistered WebP files despite a malformed empty size map');
size_check(S\sb_care_snapshot($id)===$old&&size_files($folder)===$hashes,'Detection keeps originals, thumbnails and metadata unchanged');
$key=S\sb_care_apply($id,'sizes',$row['actions']['sizes']);
$fixed=S\sb_care_snapshot($id);$sizes=$fixed['meta']['sizes'];
foreach($known as $alias=>[$w,$h]){
    $s=$sizes[$alias];
    size_check($s['file']===$stem."-{$w}x{$h}.webp"&&[$s['width'],$s['height'],$s['mime-type'],$s['filesize']]===
        [$w,$h,'image/webp',filesize($folder.$s['file'])]&&str_contains(wp_get_attachment_image_url($id,$alias),$s['file']),"Register $alias using the existing file");
}
size_check(!array_diff_assoc($hashes,size_files($folder))&&$fixed['meta']['custom']===$old['meta']['custom'],'Originals, crops and plugin fields are preserved');
size_check(isset($sizes['smartbeaver-preview-640'])&&is_file($folder.$sizes['smartbeaver-preview-640']['file']),'Fill missing responsive preview');
size_check(!isset(S\sb_care_media($id)['actions']['sizes'])&&S\sb_media_complete($id),'Verified and idempotent on a second check');
size_check(S\sb_care_undo($key)&&S\sb_care_snapshot($id)===$old&&!array_diff_assoc($hashes,size_files($folder)),'Undo restores the exact original metadata and all original bytes');
$wrong=size_small('other',true);
size_check(empty(S\sb_care_media($wrong)['actions']['sizes']),'A different picture with the right name and dimensions is never adopted');
$clash=size_small('shared');
$owner=size_attach($folder.'shared-200x300.webp');
size_check(empty(S\sb_care_media($clash)['actions']['sizes']),'Another attachment owns the candidate');
$stale=size_small('stale');$prior=S\sb_care_snapshot($stale);$proof=S\sb_care_media($stale)['actions']['sizes'];
size_photo($folder.'stale-200x300.webp',200,300,true);
size_reject(fn()=>S\sb_care_apply($stale,'sizes',$proof),'Changed candidate invalidates the plan');
size_check(S\sb_care_snapshot($stale)===$prior,'Rejected plan changed nothing');
$ok=size_small('works');
$modern=$folder.'external.webp';
size_photo($modern,400,600);
$external=size_attach($modern);
wp_update_post(['ID'=>$external,'post_mime_type'=>'image/png']);
$beforeExternal=S\sb_care_snapshot($external);
$beforeHash=hash_file('sha256',$modern);
[$job,$report]=size_run(false);
size_check(!empty($report[$external]['optimizerType'])&&S\sb_care_snapshot($external)===$beforeExternal,'Detect type conflict without modifying it on ordinary checks');
$initial=['status'=>S\sb_care_status(),'rows'=>[$report[$id],$report[$wrong],$report[$external]]];
size_check(isset($report[$ok]['actions']['sizes'])&&S\sb_care_snapshot($ok)['meta']['sizes']===[],'Ordinary site checks only propose repairs');
[$job,$report]=size_run(true);
if(isset($fixture)){
    ob_start();S\sb_health_panel();$html=ob_get_clean();
    $auto=['status'=>S\sb_care_status(),'rows'=>[$report[$id],$report[$wrong],$report[$external]]];
    file_put_contents($fixture,wp_json_encode(compact('html','initial','auto')));
}
size_check(!empty($report[$external]['correctedType'])&&get_post_mime_type($external)==='image/webp'&&hash_file('sha256',$modern)===$beforeHash,'Correct externally converted type without rewriting bytes');
$externalEntry=array_values(array_filter(S\sb_care_history(),static fn($r)=>$r['id']===$external&&$r['kind']==='mime'))[0];
size_check(S\sb_care_undo($externalEntry['key'])&&S\sb_care_snapshot($external)===$beforeExternal,'Undo automatic type correction');
size_check(isset($report[$ok]['restoredSizes'])&&wp_get_attachment_metadata($ok)['sizes']['medium']['file']==='works-200x300.webp','Automatic check repairs a later valid image');
size_check(wp_get_attachment_metadata($wrong)['sizes']===[]&&wp_get_attachment_metadata($clash)['sizes']===[],'Unsafe matches remain untouched');
size_check(!array_diff_assoc($hashes,size_files($folder))&&isset(wp_get_attachment_metadata($id)['sizes']['2048x2048']),'Automatic repair also works after undo');
size_check(count($report[$id]['restoredSizes']['linked'])===7&&!$report[$id]['restoredSizes']['created'],'Reuse all seven files retained after undo without making duplicate copies');
$entry=array_values(array_filter(S\sb_care_history(),static fn($r)=>$r['id']===$ok))[0];
$later=wp_get_attachment_metadata($ok);$later['new']='keep';update_post_meta($ok,'_wp_attachment_metadata',$later);
size_reject(fn()=>S\sb_care_undo($entry['key']),'Undo refuses to overwrite a later edit');
size_check(wp_get_attachment_metadata($ok)===$later,'Later edits survive');
$withBackup=size_small('held');
update_post_meta($withBackup,'_wp_attachment_backup_sizes',['medium-orig'=>['file'=>'held-200x300.webp']]);
size_check(empty(S\sb_care_media($withBackup)['actions']['sizes']),'Do not reclaim WordPress editing backups');
$deleted=size_small('deleted');
$prior=wp_get_attachment_metadata($deleted,true);
$prior['sizes']['medium']=['file'=>'deleted-200x300.webp','width'=>200,'height'=>300,'mime-type'=>'image/webp','extra'=>'keep'];
update_post_meta($deleted,'_wp_attachment_metadata',$prior);
unlink($folder.'deleted-200x300.webp');
$lost=S\sb_care_media($deleted);
size_check(isset($lost['actions']['sizes']),'Missing, previously registered WebP preview is rebuildable');
$restore=S\sb_care_apply($deleted,'sizes',$lost['actions']['sizes']);
$new=wp_get_attachment_metadata($deleted,true)['sizes']['medium'];
size_check(is_file($folder.$new['file'])&&$new['extra']==='keep'&&$new['file']!=='deleted-200x300.webp','Rebuild under a new name, retain custom metadata');
size_check(S\sb_care_undo($restore)&&wp_get_attachment_metadata($deleted,true)===$prior,'Missing preview can be undone');
$broken=size_small('unrelated');$data=wp_get_attachment_metadata($broken,true);
$data['sizes']='nonempty vendor data';update_post_meta($broken,'_wp_attachment_metadata',$data);
size_check(empty(S\sb_care_media($broken)['actions']['sizes'])&&wp_get_attachment_metadata($broken,true)===$data,'Do not erase unknown metadata');
$late=size_small('claim');$raw=S\sb_care_snapshot($late);$ticket=S\sb_care_media($late)['actions']['sizes'];
size_attach($folder.'claim-200x300.webp');
size_reject(fn()=>S\sb_care_apply($late,'sizes',$ticket),'Refuse a second owner that appeared after the scan');
size_check(S\sb_care_snapshot($late)===$raw,'Ownership conflict leaves the attachment untouched');
$interrupted=size_small('interrupt');$originalState=S\sb_care_snapshot($interrupted);
$token=S\sb_care_media($interrupted)['actions']['sizes'];
$verifyAfterWrite=static function($metaId,$recordId,$key)use($interrupted,$folder){
    if((int)$recordId===$interrupted&&$key==='_wp_attachment_metadata')size_photo($folder.'interrupt-200x300.webp',200,300,true);
};
add_action('updated_post_meta',$verifyAfterWrite,10,3);
size_reject(fn()=>S\sb_care_apply($interrupted,'sizes',$token),'Detect a conflicting write after updating WordPress');
remove_action('updated_post_meta',$verifyAfterWrite,10);
size_check(S\sb_care_snapshot($interrupted)===$originalState,'Failed verification restores the previous size map');
$incomplete=size_small('invalid');$bad=wp_get_attachment_metadata($incomplete,true);
$bad['sizes']=['medium'=>['file'=>'invalid-200x300.webp','width'=>-100,'height'=>0]];
update_post_meta($incomplete,'_wp_attachment_metadata',$bad);
size_check(empty(S\sb_care_media($incomplete)['actions']['sizes']),'Do not replace unrelated broken size records');
$bare=size_small('unset');
delete_post_meta($bare,'_wp_attachment_metadata');
$bareRow=S\sb_care_media($bare);
size_check(isset($bareRow['actions']['sizes']),'A missing metadata row can be reconstructed when a preview matches the attached source');
$bareKey=S\sb_care_apply($bare,'sizes',$bareRow['actions']['sizes']);
size_check(wp_get_attachment_metadata($bare,true)['sizes']['medium']['file']==='unset-200x300.webp'&&S\sb_media_complete($bare),'Recover previews and main dimensions together');
size_check(S\sb_care_undo($bareKey)&&!metadata_exists('post',$bare,'_wp_attachment_metadata'),'Undo restores absence of the whole metadata row');
$rollback=size_small('stale-undo');
$rollbackKey=S\sb_care_apply($rollback,'sizes',S\sb_care_media($rollback)['actions']['sizes']);
size_photo($folder.'stale-undo-200x300.webp',200,300,true);
size_reject(fn()=>S\sb_care_undo($rollbackKey),'Modified reattached preview prevents stale undo');
$uncertain=size_small('doubt');
copy($folder.'doubt-200x300.webp',$folder.'doubt-150x150.webp');
size_check(empty(S\sb_care_media($uncertain)['actions']['sizes']),'An incorrect size in the same set blocks partial registration');
$good=size_small('bulk');
$bulkRow=S\sb_care_media($good);
$result=S\sb_care_do_row($bulkRow,['kinds'=>['sizes','preview','webp']]);
size_check(($result['fixed']??'')==='sizes'&&!isset($result['review'])&&S\sb_care_undo($result['undo']),'Bulk action is independently reversible');
$a=size_small('partial');
$initialMeta=wp_get_attachment_metadata($a,true);
$initialMeta['sizes']['vendor-small']=['width'=>200,'height'=>300,'file'=>'partial-200x300.webp','custom'=>'kept'];
update_post_meta($a,'_wp_attachment_metadata',$initialMeta);
size_check(!isset(S\sb_care_media($a)['actions']['sizes']),'Do not adopt a file already assigned to a custom size');
$blocked=size_small('with-owner');$prior=S\sb_care_snapshot($blocked);
update_post_meta($owner,'_wp_attachment_backup_sizes',['old'=>['file'=>'with-owner-200x300.webp']]);
size_check(empty(S\sb_care_media($blocked)['actions']['sizes'])&&S\sb_care_snapshot($blocked)===$prior,'Check other edit histories before adoption');
$dimConflict=size_small('changed-order');
$raw=wp_get_attachment_metadata($dimConflict,true);$raw['sizes']=['broken'=>['file'=>'fake.webp','width'=>1,'height'=>1]];
update_post_meta($dimConflict,'_wp_attachment_metadata',$raw);
size_check(!isset(S\sb_care_media($dimConflict)['actions']['sizes']),'Broken unrelated sizes stay available for manual review');
foreach(['jpg'=>'image/jpeg','png'=>'image/png'] as $ext=>$mime){
    $src=imagecreatefromwebp($folder.'works.webp');
    $derived=imagecreatefromwebp($folder.'works-200x300.webp');
    $save=$ext==='jpg'?'imagejpeg':'imagepng';
    $path=$folder.'upload-'.$ext.'.'.$ext;
    $save($src,$path);$save($derived,$folder.'upload-'.$ext.'-200x300.'.$ext);
    $id=size_attach($path);
    wp_update_post(['ID'=>$id,'post_mime_type'=>$mime]);
    $raw=S\sb_care_snapshot($id);$dig=size_files($folder);
    $proposed=S\sb_care_media($id);
    size_check(isset($proposed['actions']['sizes']),"Detect an unregistered $ext size");
    $key=S\sb_care_apply($id,'sizes',$proposed['actions']['sizes']);
    $done=wp_get_attachment_metadata($id,true);
    size_check($done['sizes']['medium']['mime-type']===$mime&&$done['sizes']['thumbnail']['mime-type']===$mime
        &&S\sb_care_undo($key)&&S\sb_care_snapshot($id)===$raw&&!array_diff_assoc($dig,size_files($folder)),"Preserve $ext files and format on create and restore");
}
$only=size_small('main-and-backup');
$fresh=S\sb_care_media($only);
size_check(!empty($fresh['sizeRepair']['files'])&&in_array('2026/12/main-and-backup-200x300.webp',$fresh['sizeRepair']['files'],true),'Report verified existing paths separately from unassigned uploads');
$prior=S\sb_care_snapshot($only);
$filter=static function($meta,$target)use($only){
    if((int)$target===$only&&is_array($meta))$meta['sizes']=[];
    return $meta;
};
add_filter('wp_get_attachment_metadata',$filter,100,2);
size_reject(fn()=>S\sb_care_apply($only,'sizes',$fresh['actions']['sizes']),'An invisible size mapping must not count as a working repair');
remove_filter('wp_get_attachment_metadata',$filter,100);
size_check(S\sb_care_snapshot($only)===$prior,'Revert changes if the newly assigned previews remain inaccessible');
if(!defined('DOING_AJAX'))define('DOING_AJAX',true);
add_filter('wp_die_ajax_handler',static fn()=>static function(){throw new Exception('AJAX');});
function size_ajax($values){
    $_REQUEST=$_POST=$values+['action'=>'smartbeaver_sb_care','mode'=>'start','nonce'=>wp_create_nonce('smartbeaver_sb_health')];
    ob_start();try{do_action('wp_ajax_smartbeaver_sb_care');}catch(Exception $e){if($e->getMessage()!=='AJAX'){ob_end_clean();throw $e;}}
    return json_decode(ob_get_clean(),true,512,JSON_THROW_ON_ERROR);
}
size_check(size_ajax(['restore_sizes'=>'1'])['data']==='confirm','Server requires opt-in for automatic image changes');
size_check(size_ajax(['fix_types'=>'1','restore_sizes'=>'1','confirm'=>'restore_sizes'])['data']==='confirm','Old clients cannot silently request type changes');
size_check(size_ajax(['restore_sizes'=>'1','confirm'=>'restore_sizes'])['data']['restoreSizes']===true,'The website job remembers confirmed automatic size repair');
size_check(size_ajax([])['data']['restoreSizes']===false,'Automatic repairs do not carry over to another scan');

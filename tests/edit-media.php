<?php
// Run only with GD in an isolated WordPress test site, never on a production library.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
require_once ABSPATH.'wp-admin/includes/image-edit.php';
function check_photo($ok,$label){
    if(!$ok)throw new RuntimeException("FAIL $label");
    echo "PASS $label\n";
}
function photo_error($fn,$reason){
    try{$fn();}catch(RuntimeException $e){check_photo($e->getMessage()===$reason,'blocked '.$reason.' ('.$e->getMessage().')');return;}
    check_photo(false,'expected '.$reason);
}
$folder=wp_get_upload_dir()['basedir'].'/2026/12/';
wp_mkdir_p($folder);
$_SERVER['DOCUMENT_ROOT']=wp_normalize_path(ABSPATH);
define('SMARTBEAVER_PRIVATE_DIR',wp_get_upload_dir()['basedir']);
update_option('thumbnail_size_w',150);update_option('thumbnail_size_h',150);update_option('thumbnail_crop',1);
update_option('smartbeaver_ps_heights',[195=>true,260=>false,1200=>true]);
function photo_fixture($name,$type='png',$meta=[]){
    global $folder;
    $path=$folder.$name.'.'.$type;
    $im=imagecreatetruecolor(800,600);
    imagealphablending($im,false);imagesavealpha($im,true);
    imagefill($im,0,0,0x7f000000);
    imagefilledrectangle($im,200,0,399,599,0x4000ff00);
    imagefilledrectangle($im,450,0,799,599,0xe14237);
    ('image'.$type)($im,$path);
    $id=wp_insert_attachment(['post_mime_type'=>'image/'.$type,'post_title'=>'Test','post_status'=>'inherit'],$path);
    update_post_meta($id,'_wp_attachment_image_alt','My alt');
    update_post_meta($id,'_wp_attachment_metadata',$meta+['width'=>800,'height'=>600,'file'=>'2026/12/'.basename($path),'sizes'=>[],'credit'=>'Test']);
    return $id;
}
function photo_edit($id,$format,$crop=null,$stamp=null){
    return S\sb_photo_replace($id,84,['format'=>$format,'crop'=>$crop,'stamp'=>$stamp??S\sb_photo_stamp($id)]);
}
function photo_alpha($path,$format){
    $im=('imagecreatefrom'.$format)($path);
    return (imagecolorat($im,5,5)>>24)>115&&((imagecolorat($im,imagesx($im)-5,5)>>16)&255)>170
        &&abs((imagecolorat($im,300,5)>>24)-64)<5;
}
$png=photo_fixture('Größe.1 (Serie)');
check_photo(empty(S\sb_webp_inspect($png)['error'])&&S\sb_health_row($png)['webp']==='convert','PNG offered by scan and health');
$backup=wp_generate_password(20,false);
$path=get_attached_file($png,true);$hash=hash_file('sha256',$path);
S\sb_webp_convert($png,80,$backup);
check_photo(file_exists($path)&&photo_alpha(get_attached_file($png,true),'webp'),'bulk PNG replacement retains alpha');
S\sb_restore_apply($backup,$png);
check_photo(is_file($path)&&hash_file('sha256',$path)===$hash&&get_post_mime_type($png)==='image/png','PNG backup restored exactly');
S\sb_webp_delete_backup($backup);
foreach(['webp','avif'] as $fmt){
    $name='hero.'.$fmt;
    $thumb=$name.'-200x150.png';
    imagepng(imagecreatetruecolor(200,150),$folder.$thumb);
    $id=photo_fixture($name,'png',['sizes'=>['medium'=>['file'=>$thumb,'width'=>200,'height'=>150,'mime-type'=>'image/png']]]);
    $url=wp_get_attachment_url($id);$original=get_attached_file($id,true);
    $result=photo_edit($id,$fmt);
    $next=get_attached_file($id,true);
    $data=wp_get_attachment_metadata($id,true);
    check_photo($result['left']===0&&file_exists($original)&&file_exists($folder.$thumb)&&get_post_mime_type($id)==='image/'.$fmt,'preserve main and derivatives '.$fmt);
    check_photo(photo_alpha($next,$fmt)&&$data['credit']==='Test'&&get_post_meta($id,'_wp_attachment_image_alt',true)==='My alt','preserve alpha + metadata '.$fmt);
    check_photo(isset($data['sizes']['thumbnail'],$data['sizes']['medium'],$data['sizes']['smartbeaver-height-195'],$data['sizes']['smartbeaver-preview-480'])&&!isset($data['sizes']['smartbeaver-height-260'],$data['sizes']['smartbeaver-height-1200']),'enabled sizes only '.$fmt);
    foreach($data['sizes'] as $key=>$entry){
        $dim=wp_getimagesize(dirname($next).'/'.$entry['file']);
        check_photo($dim[0]===$entry['width']&&$dim[1]===$entry['height']&&$dim['mime']==='image/'.$fmt&&$entry['mime-type']===$dim['mime'],'verified '.$key.' '.$fmt);
    }
    check_photo(wp_get_attachment_image_src($id,'thumbnail')[1]===150&&wp_get_attachment_image_srcset($id,'medium'),'WP thumbnail and srcset '.$fmt);
    check_photo(S\sb_webp_links($url.'?v=1')===wp_get_attachment_url($id).'?v=1'&&S\sb_webp_links(str_replace(basename($original),$thumb,$url))===wp_get_attachment_image_url($id,'medium'),'old URLs '.$fmt);
    $before=wp_get_attachment_url($id);
    photo_edit($id,$fmt,[430,25,350,400]);
    $meta=wp_get_attachment_metadata($id,true);
    check_photo($meta['width']===350&&$meta['height']===400&&is_file($next)&&get_post_meta($id,'_wp_attachment_backup_sizes',true)['full-orig']['file']===basename($next),'crop and WP history '.$fmt);
    check_photo(S\sb_webp_links($url)===wp_get_attachment_url($id)&&S\sb_webp_links($before)===wp_get_attachment_url($id),'chained legacy URLs '.$fmt);
    $restored=wp_restore_image($id);
    check_photo(empty($restored->error)&&wp_basename(wp_get_attachment_url($id))===wp_basename($before)&&hash_file('sha256',$next)===hash_file('sha256',get_attached_file($id,true))&&S\sb_webp_links($url)===$before,'native WP restore and legacy URLs '.$fmt);
}
$id=photo_fixture('withcrop');
$before=get_attached_file($id,true);
photo_edit($id,'webp',[500,15,250,375]);
$img=imagecreatefromwebp(get_attached_file($id,true));
check_photo(file_exists($before)&&imagesx($img)===250&&imagesy($img)===375&&((imagecolorat($img,10,10)>>16)&255)>170,'combined crop and conversion uses selected pixels');
$id=photo_fixture('guard');
$state=S\sb_restore_state($id);$original=get_attached_file($id,true);
photo_error(fn()=>photo_edit($id,'webp',[-1,0,300,200]),'crop');
photo_error(fn()=>photo_edit($id,'webp',[400,0,401,500]),'crop');
photo_error(fn()=>photo_edit($id,'gif'),'format');
photo_error(fn()=>photo_edit($id,'webp',null,'outdated'),'changed');
$block=static fn($check,$post,$key)=>$key==='_wp_attachment_metadata'?false:$check;
add_filter('update_post_metadata',$block,10,3);
photo_error(fn()=>photo_edit($id,'webp'),'metadata');
remove_filter('update_post_metadata',$block,10);
check_photo(is_file($original)&&S\sb_restore_state($id)===$state,'failed commit rolls back and keeps original');
$dupe=wp_insert_attachment(['post_mime_type'=>'image/png','post_status'=>'inherit'],$original);
photo_error(fn()=>photo_edit($id,'webp'),'shared');
check_photo(file_exists($original)&&S\sb_restore_state($id)===$state,'shared source preserved');
$bad=photo_fixture('motion');$p=get_attached_file($bad,true);
$raw=file_get_contents($p);file_put_contents($p,substr($raw,0,33).pack('N',8).'acTL'.str_repeat("\0",12).substr($raw,33));
$good=photo_fixture('still');
$r=S\sb_webp_chunk([$bad,$good],82,'');
check_photo($r[0]['error']==='animated'&&file_exists($p)&&get_post_mime_type($good)==='image/webp','animation skipped and batch continues');
$scaled=photo_fixture('scaled','png',['original_image'=>'unscaled.png']);
imagepng(imagecreatetruecolor(1000,750),$folder.'unscaled.png');
$scaledResult=photo_edit($scaled,'avif');
$newOriginal=wp_get_original_image_path($scaled);
check_photo(($scaledResult['original']['name']??'')===basename($newOriginal)&&$scaledResult['original']['url']===wp_get_original_image_url($scaled),'scaled original link refreshed immediately');
check_photo(wp_getimagesize($newOriginal)[0]===1000&&file_exists($folder.'unscaled.png')&&file_exists($folder.'scaled.png'),'scaled upload and original both replaced');
$id=photo_fixture('sample');
$flat=$folder.'flat.webp';
imagewebp(imagecreatetruecolor(800,600),$flat);
photo_error(fn()=>S\sb_check_transparency($folder.'sample.png',$flat,'image/png','image/webp'),'alpha');
if(isset($fixture)){
    ob_start();do_action('edit_form_after_title',get_post($id));$form=ob_get_clean();
    check_photo(str_contains($form,'data-edit-photo='),'attachment form');
    file_put_contents($fixture,json_encode(['form'=>$form,'id'=>$id,'png'=>base64_encode(file_get_contents($folder.'sample.png'))]));
}
if(!defined('DOING_AJAX'))define('DOING_AJAX',true);
add_filter('wp_die_ajax_handler',static fn()=>static function(){throw new Exception('AJAX');});
function photo_ajax($values){
    $_REQUEST=$_POST=$values;
    ob_start();try{do_action('wp_ajax_'.$values['action']);}catch(Exception $e){if($e->getMessage()!=='AJAX'){ob_end_clean();throw $e;}}
    $json=ob_get_clean();
    return $json===''?null:json_decode($json,true,512,JSON_THROW_ON_ERROR);
}
$params=['action'=>'smartbeaver_ps_webp','nonce'=>wp_create_nonce('smartbeaver_ps_webp')];
check_photo(in_array($id,array_column(photo_ajax($params+['mode'=>'list'])['data']['items'],'id')),'PNG in conversion list');
check_photo(str_starts_with(photo_ajax($params+['mode'=>'preview','id'=>$id,'quality'=>'80'])['data']['webp'],'data:image/webp;'),'PNG comparison');
$params=['action'=>'smartbeaver_sb_replace_photo','nonce'=>wp_create_nonce('smartbeaver_sb_replace_photo_'.$id),'id'=>$id,'stamp'=>S\sb_photo_stamp($id),'quality'=>'80','format'=>'webp','crop'=>'[5,5,450,350]'];
check_photo(!photo_ajax($params)['success']&&is_file($folder.'sample.png'),'require confirmation');
check_photo(!photo_ajax(['nonce'=>'x','confirm'=>'replace']+$params)&&is_file($folder.'sample.png'),'reject invalid nonce');
check_photo(photo_ajax($params+['confirm'=>'replace'])['data']['width']===450&&is_file($folder.'sample.png'),'confirmed AJAX crop and conversion');
$id=photo_fixture('logo');
$upload=['file'=>$folder.'logo.png','type'=>'image/png','url'=>wp_get_attachment_url($id)];
$import=S\sb_import_optimize_upload($upload,$original,$note,$profile,0,85,3);
check_photo($import['type']==='image/webp'&&photo_alpha($import['file'],'webp'),'PNG import with GD preserves transparent, translucent and opaque pixels');
$id=photo_fixture('large');
$path=get_attached_file($id,true);
$large=imagecreatetruecolor(3000,2000);
imagealphablending($large,false);imagesavealpha($large,true);
imagefilledrectangle($large,0,0,600,1999,0x7f000000);
imagefilledrectangle($large,601,0,2999,1999,0x4ab12d);
imagepng($large,$path,0);
unset($large);
$meta=wp_get_attachment_metadata($id,true);
$meta['width']=3000;$meta['height']=2000;
update_post_meta($id,'_wp_attachment_metadata',$meta);
$result=photo_edit($id,'webp');
check_photo($result['before']>15000000&&$result['after']<$result['before']&&is_file($path)&&$result['sizes']>8,'large 3000 × 2000 PNG replaced with responsive WebP family');
$id=photo_fixture('jpeg-test','jpeg');
photo_edit($id,'avif',[25,25,640,500]);
check_photo(get_post_mime_type($id)==='image/avif'&&wp_get_attachment_metadata($id,true)['width']===640,'JPEG to AVIF with crop');
$id=photo_fixture('missing-variant','png',['sizes'=>['medium'=>['file'=>'missing-variant-300x225.png','width'=>300,'height'=>225,'mime-type'=>'image/png']]]);
$offer=S\sb_webp_inspect($id);
check_photo(!empty($offer['repair']['ticket']),'PNG repair offered');
S\sb_webp_convert($id,86,'',$offer['repair']['ticket']);
check_photo(is_file(dirname(get_attached_file($id,true)).'/missing-variant-300x225.webp')&&is_file($folder.'missing-variant.png'),'PNG repair completes missing variant');
$id=photo_fixture('palette');
$palette=imagecreate(800,600);
$clear=imagecolorallocate($palette,0,0,0);
imagecolortransparent($palette,$clear);
imagefilledrectangle($palette,400,0,799,599,imagecolorallocate($palette,240,40,0));
imagepng($palette,$folder.'palette.png');
$temp=S\sb_webp_encode($folder.'palette.png',82,0,'image/png');
check_photo(imagecolorat(imagecreatefromwebp($temp['path']),1,1)>>24===127,'palette PNG transparency in bulk encoder');
photo_edit($id,'webp');
check_photo(imagecolorat(imagecreatefromwebp(get_attached_file($id,true)),1,1)>>24===127,'palette PNG transparency in WebP');
require __DIR__.'/optimizer-conflicts.php';

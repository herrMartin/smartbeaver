<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Bind the selection to the pixels and attachment the administrator actually opened.
function sb_photo_stamp($id){
    $path=sb_local_path(get_attached_file($id,true));
    if(!$path||!($hash=@hash_file('sha256',$path)))return '';
    return wp_hash(serialize(['edit-photo',get_current_user_id(),get_current_blog_id(),$id,sb_restore_state($id),$hash]));
}
function sb_photo_formats($mime){
    $formats=[];
    foreach(array_unique([$mime,'image/webp','image/avif']) as $type){
        if(wp_image_editor_supports(['mime_type'=>$type])&&wp_image_editor_supports(['mime_type'=>$mime,'output_mime_type'=>$type]))$formats[]=substr($type,6);
    }
    return $formats;
}
function sb_photo_static($path,$mime){
    $head=file_get_contents($path,false,null,0,64);
    if(($mime==='image/png'&&sb_png_animated($path))||
        ($mime==='image/webp'&&substr($head,12,4)==='VP8X'&&(ord($head[20])&2))||
        ($mime==='image/avif'&&str_contains($head,'avis')))throw new \RuntimeException('animated');
}
function sb_photo_checked($path,$mime,$w,$h){
    $info=sb_local_path($path)?wp_getimagesize($path):false;
    sb_care_guard($info&&$info['mime']===$mime&&$info[0]===$w&&$info[1]===$h&&filesize($path)>0,'encode');
    // Header-only reads can pass even for a truncated output.
    $reader=wp_get_image_editor($path,['mime_type'=>$mime]);
    sb_care_guard(!is_wp_error($reader)&&$reader->get_size()===['width'=>$w,'height'=>$h],'encode');
    return ['file'=>wp_basename($path),'width'=>$w,'height'=>$h,'mime-type'=>$mime,'filesize'=>filesize($path)];
}
function sb_photo_export($source,$out,$mime,$crop,$quality){
    $info=wp_getimagesize($source);
    sb_care_guard(sb_care_fits($info,9),'memory');
    $in=$info['mime'];
    $editor=wp_get_image_editor($source,['mime_type'=>$in,'output_mime_type'=>$mime]);
    sb_care_guard(!is_wp_error($editor),'editor');
    if($in==='image/jpeg'){
        sb_care_guard(($info['channels']??3)!==4,'color_profile');
        $exif=wp_read_image_metadata($source);
        sb_care_guard((int)($exif['orientation']??1)<=1,'rotation');
    }
    $profile=match($in){
        'image/jpeg'=>sb_jpeg_icc($source),'image/png'=>sb_png_profile($source),default=>''
    };
    if($profile!==''&&$editor instanceof \WP_Image_Editor_GD&&$mime!=='image/webp')throw new \RuntimeException('color_profile');
    [$x,$y,$w,$h]=$crop??[0,0,$info[0],$info[1]];
    if($crop)sb_care_guard(!is_wp_error($editor->crop($x,$y,$w,$h)),'crop');
    elseif($in==='image/png')sb_expand_palette($editor,$source);
    sb_care_guard(!is_wp_error($editor->set_quality($quality)),'quality');
    $result=$editor->save($out,$mime);
    unset($editor);
    sb_care_guard(!is_wp_error($result)&&is_file($out),'encode');
    $data=sb_photo_checked($out,$mime,$w,$h);
    if($in!=='image/jpeg')sb_check_transparency($source,$out,$in,$mime,$crop);
    return [$data,$profile];
}
function sb_photo_profile($path,$icc,$entry){
    if($icc==='')return $entry;
    if($entry['mime-type']==='image/webp'){
        if(file_get_contents($path,false,null,30,4)==='ICCP')return $entry;
        $tmp=sb_webp_rgb_copy($path,$icc,[$entry['width'],$entry['height']]);
        try{sb_care_guard(copy($tmp,$path)&&hash_file('sha256',$tmp)===hash_file('sha256',$path),'color_profile');}
        finally{wp_delete_file($tmp);}
        return sb_photo_checked($path,'image/webp',$entry['width'],$entry['height']);
    }
    $image=new \Imagick();
    try{
        $image->readImage($path);
        sb_care_guard((bool)$image->getImageProfiles('icc',false),'color_profile');
    }finally{$image->clear();}
    return $entry;
}
// Make sizes only in the isolated work directory. Core's normal upload routine writes
// partial metadata after each size, which would expose an incomplete replacement.
function sb_photo_sizes($id,$file,$meta,$mime,$icc){
    $specs=wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes();
    if(get_post_meta($id,'_ps_2880',true))$specs['smartbeaver-2880']=['width'=>0,'height'=>SB_HEIGHT,'crop'=>false];
    $specs=apply_filters('intermediate_image_sizes_advanced',$specs,$meta,$id);
    sb_care_guard(is_array($specs),'resize');
    $editor=wp_get_image_editor($file);
    sb_care_guard(!is_wp_error($editor)&&is_callable([$editor,'make_subsize']),'editor');
    $sizes=$made=[];
    foreach($specs as $key=>$spec){
        sb_care_guard(is_array($spec),'resize');
        $w=(int)($spec['width']??0);$h=(int)($spec['height']??0);
        if($w<=0&&$h<=0)continue;
        $dims=image_resize_dimensions($meta['width'],$meta['height'],$w,$h,$spec['crop']??false);
        if(!$dims)continue;
        $suffix=$dims[4].'x'.$dims[5];
        if(isset($made[$suffix])){
            sb_care_guard($made[$suffix][0]===$dims,'resize');
            $sizes[$key]=$made[$suffix][1];
            continue;
        }
        $result=$editor->make_subsize($spec);
        sb_care_guard(!is_wp_error($result)&&sb_media_filename($result['file']??''),'resize');
        $path=dirname($file).'/'.$result['file'];
        $entry=sb_photo_checked($path,$mime,$dims[4],$dims[5]);
        $sizes[$key]=sb_photo_profile($path,$icc,$entry);
        $made[$suffix]=[$dims,$sizes[$key]];
    }
    return $sizes;
}
function sb_photo_replace($id,$quality,$edit){
    sb_care_guard(current_user_can('manage_options')&&current_user_can('upload_files')&&current_user_can('edit_post',$id)
        &&current_user_can('delete_post',$id)&&get_post_type($id)==='attachment'&&get_post_field('post_status',$id,'raw')==='inherit','protected');
    $mime=get_post_mime_type($id);
    sb_care_guard(in_array($mime,['image/png','image/jpeg','image/webp','image/avif'],true)
        &&in_array($edit['format'],sb_photo_formats($mime),true),'format');
    $output='image/'.$edit['format'];
    $convert=$mime!==$output;
    $crop=$edit['crop'];
    $record=sb_media_record($id);
    $main=wp_normalize_path($record['main']);
    $meta=$record['meta'];
    $relative=get_post_meta($id,'_wp_attached_file',true);
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    sb_care_guard(sb_webp_unique_meta($id)&&sb_media_complete($id)&&$relative===$meta['file'],'metadata');
    if($crop!==null){
        sb_care_guard(is_array($crop)&&array_keys($crop)===[0,1,2,3]&&count(array_filter($crop,'is_int'))===4
            &&min($crop)>=0&&$crop[2]>0&&$crop[3]>0&&$crop[0]+$crop[2]<=$meta['width']&&$crop[1]+$crop[3]<=$meta['height'],'crop');
    }
    sb_care_guard($convert||($crop&&($crop[2]<$meta['width']||$crop[3]<$meta['height'])),'crop');
    $dir=dirname($main);
    $lock=$dir.'/.sb-'.md5($main).'.lock';
    $handle=@fopen($lock,'x');
    sb_care_guard($handle,'busy');
    $stage='';$created=[];$keep=false;
    $qualityFilter=static fn()=>$quality;
    add_filter('wp_editor_set_quality',$qualityFilter,999);
    try{
        sb_care_guard($edit['stamp']!==''&&hash_equals(sb_photo_stamp($id),$edit['stamp']));
        sb_webp_check_paths(array_keys($record['files']),$id);
        $renames=$pending=$map=[];
        $before=$after=0;
        foreach($record['files'] as $path=>$kind){
            $info=wp_getimagesize($path);
            sb_care_guard($info&&in_array($info['mime'],['image/png','image/jpeg','image/webp','image/avif'],true)
                &&($kind!=='main'||$info['mime']===$mime)&&wp_check_filetype($path)['type']===$info['mime'],'metadata');
            sb_photo_static($path,$info['mime']);
            foreach($record['aliases'][wp_basename($path)]??[] as $alias){
                $entry=$meta['sizes'][$alias];
                sb_care_guard((int)$entry['width']===$info[0]&&(int)$entry['height']===$info[1]
                    &&($entry['mime-type']??$info['mime'])===$info['mime'],'metadata');
            }
            $renames[$path]=[null,hash_file('sha256',$path)];
            $before+=filesize($path);
        }
        $token=strtolower(wp_generate_password(12,false));
        $tmp=$dir.'/.sb-photo-'.$token;
        sb_care_guard(@mkdir($tmp,0700),'write');
        $stage=$tmp;
        $stem=pathinfo(wp_basename($main),PATHINFO_FILENAME);
        if(strlen($stem)>105||!preg_match('/^[\p{L}\p{N}_.-]+$/uD',$stem)||str_starts_with($stem,'.'))$stem='photo-'.$id;
        $stem.='-sb-'.$token;
        $ext=$output==='image/jpeg'?'jpg':$edit['format'];
        $file=$stage.'/'.$stem.'.'.$ext;
        [$first,$icc]=sb_photo_export($main,$file,$output,$crop,$quality);
        $next=$meta;
        $next['file']=(dirname($relative)==='.'?'':dirname($relative).'/').$first['file'];
        foreach(['width','height','filesize'] as $key)$next[$key]=$first[$key];
        if(is_array($next['image_meta']??null))$next['image_meta']['orientation']=1;
        $next['sizes']=[];
        $next['sizes']=sb_photo_sizes($id,$file,$next,$output,$icc);
        $first=sb_photo_profile($file,$icc,$first);
        $next['filesize']=$first['filesize'];
        $oldSizes=$history;
        if(!$convert){
            // Preserve a crop-only edit in the native WordPress restore history.
            $oldSizes=$history?:[];
            $suffix=isset($oldSizes['full-orig'])?$token:'orig';
            $oldSizes['full-'.$suffix]=['file'=>wp_basename($main),'width'=>$meta['width'],'height'=>$meta['height'],'filesize'=>filesize($main)];
            foreach($meta['sizes']??[] as $key=>$entry)$oldSizes[$key.'-'.$suffix]=$entry;
        }elseif($crop)unset($next['original_image']);
        $outputs=[$first,...array_values($next['sizes'])];
        foreach($record['files'] as $path=>$kind){
            $name=wp_basename($path);
            $item=$first;
            if($kind==='variants'){
                foreach($record['aliases'][$name] as $alias){
                    if(isset($next['sizes'][$alias])){$item=$next['sizes'][$alias];break;}
                }
            }
            if($convert&&(($kind==='original'&&!$crop)||isset($record['backups'][$name]))){
                $extra=$stage.'/'.$stem.'-source-'.count($outputs).'.'.$ext;
                [$copy,$profile]=sb_photo_export($path,$extra,$output,null,$quality);
                $copy=sb_photo_profile($extra,$profile,$copy);
                $outputs[]=$copy;
                if($kind==='original')$next['original_image']=$copy['file'];
                foreach($history?:[] as $key=>$entry)if($entry['file']===$name)$oldSizes[$key]=$copy+$entry;
                if($kind!=='variants')$item=$copy;
            }
            if($convert||in_array($kind,['main','variants'],true))$map[$name]=$item;
            if($convert)$renames[$path][0]=$dir.'/'.$item['file'];
        }
        foreach($outputs as $entry)$pending[$dir.'/'.$entry['file']]=$stage.'/'.$entry['file'];
        foreach($pending as $path)$after+=filesize($path);
        sb_care_guard(hash_equals(sb_photo_stamp($id),$edit['stamp']));
        $result=sb_media_commit($id,$mime,$output,$relative,$meta,$history,$next,$oldSizes,$pending,$renames,[],$map,'',$created,$keep);
        return $result+['before'=>$before,'after'=>$after,'sizes'=>count($next['sizes']),'width'=>$next['width'],'height'=>$next['height'],
            'url'=>wp_get_attachment_url($id),'mime'=>$output,'filename'=>$first['file'],'filesize'=>size_format($first['filesize'],1),
            'stamp'=>sb_photo_stamp($id),'types'=>sb_photo_formats($output)];
    }finally{
        remove_filter('wp_editor_set_quality',$qualityFilter,999);
        if(!$keep)foreach($created as $path)wp_delete_file_from_directory($path,$dir);
        if($stage!==''&&!is_link($stage)&&is_dir($stage)){
            foreach(new \FilesystemIterator($stage) as $file){
                if(!$file->isLink()&&$file->isFile())wp_delete_file_from_directory($file->getPathname(),$stage);
            }
            @rmdir($stage);
        }
        sb_webp_close($handle);wp_delete_file($lock);
    }
}
add_action('wp_ajax_sb_replace_photo',static function(){
    $id=absint($_POST['id']??0);
    check_ajax_referer('sb_replace_photo_'.$id,'nonce');
    $format=sb_post_text('format');
    $confirm=sb_post_text('confirm');
    if(!$id||$confirm!==('image/'.$format===get_post_mime_type($id)?'crop':'replace'))wp_send_json_error('invalid',400);
    $params=['format'=>$format,'stamp'=>sb_post_text('stamp'),'crop'=>json_decode(sb_post_text('crop'),true)];
    if($params['crop']===null&&sb_post_text('crop')!=='null')wp_send_json_error('crop',400);
    $quality=filter_var(sb_post_text('quality'),FILTER_VALIDATE_INT);
    if(!$quality||$quality<1||$quality>100)wp_send_json_error('quality',400);
    try{$result=sb_photo_replace($id,$quality,$params);}
    catch(\Throwable $error){
        $code=$error->getMessage();
        wp_send_json_error(in_array($code,['format','invalid','protected','metadata','shared','ambiguous','changed','crop','animated','memory','busy','write','editor','resize','encode','color_profile','rotation','links','history','alpha'],true)?$code:'error',409);
    }
    sb_clear_cache();
    wp_send_json_success($result);
});

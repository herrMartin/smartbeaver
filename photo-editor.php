<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Bind the selection to the pixels and attachment the administrator actually opened.
function sb_photo_stamp($id,$expectedType=null){
    $snapshot=sb_restore_state($id);
    if($expectedType!==null)$snapshot['mime']=$expectedType;
    $path=sb_care_local($snapshot['path']);
    if(!$path||!($hash=@hash_file('sha256',$path)))return '';
    $original=$snapshot['meta']['original_image']??'';
    $extra='';
    if($original!==''){
        if(!sb_media_filename($original)||!($source=sb_local_path(dirname($path).'/'.$original))||!($extra=@hash_file('sha256',$source)))return '';
    }
    return wp_hash(serialize(['edit-photo',get_current_user_id(),get_current_blog_id(),$id,$snapshot,$hash,$extra]));
}
function sb_photo_type($id){
    $path=sb_care_local(get_post_meta($id,'_wp_attached_file',true));
    $type=sb_care_picture($path)['mime']??'';
    return in_array($type,['image/png','image/jpeg','image/webp','image/avif'],true)&&wp_check_filetype($path)['type']===$type?$type:'';
}
function sb_photo_permission($id){
    sb_care_guard($id&&current_user_can('manage_options')&&current_user_can('upload_files')&&current_user_can('edit_post',$id)
        &&current_user_can('delete_post',$id)&&get_post_type($id)==='attachment'&&get_post_field('post_status',$id,'raw')==='inherit'
        &&in_array(get_post_mime_type($id),['image/jpeg','image/png','image/avif','image/webp'],true),'protected');
}
function sb_photo_info($id){
    $m=wp_get_attachment_metadata($id,true);
    $file=get_attached_file($id,true);
    $mime=sb_photo_type($id);
    $original=!empty($m['original_image'])?['name'=>$m['original_image'],'url'=>wp_get_original_image_url($id)]:null;
    return ['url'=>wp_get_attachment_url($id),'mime'=>$mime,'filename'=>wp_basename($file),'filesize'=>size_format(wp_filesize($file),1),
        'width'=>(int)$m['width'],'height'=>(int)$m['height'],'sizes'=>count($m['sizes']??[]),'original'=>$original,
        'stamp'=>sb_photo_stamp($id),'types'=>sb_photo_formats($mime)];
}
// Only correct a stale label on an unambiguous, decodable main image.
// The health check supplies its normal compare-and-swap, journal and undo path.
function sb_photo_fix_type($id,$row,$stamp){
    sb_photo_permission($id);
    $mime=sb_photo_type($id);
    sb_care_guard(sb_care_type_conflict(get_post_mime_type($id),$mime)
        &&!empty($row['actions']['mime'])&&$stamp!==''&&sb_media_complete($id),'metadata');
    $m=wp_get_attachment_metadata($id,true);
    $path=sb_care_local($m['file']);
    sb_care_guard(sb_care_fits(wp_getimagesize($path)),'memory');
    sb_photo_static($path,$mime);
    sb_photo_checked($path,$mime,(int)$m['width'],(int)$m['height']);
    sb_care_guard(hash_equals($stamp,sb_photo_stamp($id)));
    sb_optimizer_hold($id);
    return sb_care_apply($id,'mime',$row['actions']['mime']);
}
function sb_photo_session_key($id,$stamp){
    return 'smartbeaver_sb_photo_'.wp_hash(serialize([get_current_blog_id(),get_current_user_id(),$id,$stamp]));
}
// Preserve the identity of the source independently of the optimizer's extension and sizes.
function sb_photo_identity($id){
    $snapshot=sb_restore_state($id);
    $m=$snapshot['meta'];
    $rel=$snapshot['path'];
    $source=empty($m['original_image'])?$rel:(dirname($rel)==='.'?'':dirname($rel).'/').$m['original_image'];
    if(!empty($m['original_image']))$m['original_image']=pathinfo($m['original_image'],PATHINFO_FILENAME);
    unset($m['sizes'],$m['file'],$m['filesize']);
    return ['source'=>$source,'shape'=>wp_hash(serialize([dirname($rel),pathinfo($rel,PATHINFO_FILENAME),$m,$snapshot['history']]))];
}
function sb_photo_remember($id,$info){
    if(!in_array($info['mime'],['image/png','image/jpeg'],true))return;
    $identity=sb_photo_identity($id);
    $file=sb_care_local($identity['source']);
    if(!$file||!($digest=@hash_file('sha256',$file)))return;
    $previous=get_post_meta($id,'_wp_attached_file',true);
    $main=sb_care_local($previous);
    if(!$main)return;
    $mainHash=$main===$file?$digest:sb_care_size_hash($main);
    sb_care_guard(hash_equals($info['stamp'],sb_photo_stamp($id)));
    set_transient(sb_photo_session_key($id,$info['stamp']),$identity+compact('digest','previous','mainHash')+['mime'=>$info['mime']],15*MINUTE_IN_SECONDS);
}
function sb_photo_resume($id,$prior,$current){
    // A worker can finish by updating only post_mime_type. Reconstruct the
    // original signed stamp using the verified on-disk MIME. All paths, metadata,
    // history and both source hashes must still match exactly.
    if(sb_care_type_conflict(get_post_mime_type($id),$current)&&hash_equals($prior,sb_photo_stamp($id,$current))){
        return ['mime'=>$current];
    }
    $saved=get_transient(sb_photo_session_key($id,$prior));
    $identity=sb_photo_identity($id);
    sb_care_guard(is_array($saved)&&isset($saved['source'],$saved['shape'],$saved['digest'],$saved['mime'],$saved['previous'],$saved['mainHash'])
        &&$identity['shape']===$saved['shape']);
    // A similar name or dimensions alone never authorize a retry. Require the exact
    // previous source on disk AND a matching visual sample including transparency.
    $source=sb_care_local($saved['source']);
    $target=sb_care_local(get_post_meta($id,'_wp_attached_file',true));
    sb_care_guard($source&&$target&&hash_equals($saved['digest'],sb_care_size_hash($source)));
    // Prefer the actual image shown by the editor. A scaled copy may have been
    // removed by the optimizer, in which case the unscaled original is still required.
    $previous=sb_care_local($saved['previous']);
    if($previous)sb_care_guard(hash_equals($saved['mainHash'],sb_care_size_hash($previous)));
    $newOriginal=$saved['source']!==$saved['previous']&&$saved['source']!==$identity['source'];
    if($newOriginal){
        // Full-size file changed underneath an unchanged scaled main. Verify both
        // full-size copies, including pixels and alpha, before reusing the crop.
        sb_care_guard($previous===$target&&$saved['mime']===$current);
        $target=sb_care_local($identity['source']);
        $current=sb_care_picture($target)['mime']??'';
    }elseif($previous)$source=$previous;
    sb_care_guard(in_array($current,['image/webp','image/avif'],true)&&in_array(get_post_mime_type($id),[$saved['mime'],$current],true));
    $info=sb_care_picture($source);
    $other=sb_care_picture($target);
    sb_care_guard($info&&$other&&$info['mime']===$saved['mime']&&sb_care_fits($info,16)&&sb_care_fits($other,16)
        &&(!$newOriginal||($info[0]===$other[0]&&$info[1]===$other[1]))
        &&abs($info[0]*$other[1]-$info[1]*$other[0])<=max($info[0],$info[1]));
    sb_photo_static($source,$info['mime']);
    sb_photo_static($target,$current);
    $decode='imagecreatefrom'.substr($info['mime'],6);
    sb_care_guard(function_exists($decode)&&($original=@$decode($source)));
    $optimized=sb_care_size_decode($target,$current);
    sb_care_guard(sb_care_size_compare($original,$optimized,[0,0,0,0,0,0,$info[0],$info[1]]));
    return $saved;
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
    if(get_post_meta($id,'_smartbeaver_ps_2880',true))$specs['smartbeaver-2880']=['width'=>0,'height'=>SB_HEIGHT,'crop'=>false];
    $specs=apply_filters(SmartBeaver_Integrations::IMAGE_SIZES,$specs,$meta,$id);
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
    sb_photo_permission($id);
    $stored=get_post_mime_type($id);
    $mime=sb_photo_type($id);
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
    $lock=sb_media_lock($id);
    $handle=sb_exclusive_file($lock);
    sb_care_guard($handle,'busy');
    $stage='';$created=[];$keep=false;
    $qualityFilter=static fn()=>$quality;
    add_filter('wp_editor_set_quality',$qualityFilter,999);
    try{
        sb_care_guard($edit['stamp']!==''&&hash_equals(sb_photo_stamp($id),$edit['stamp']));
        sb_optimizer_hold($id);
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
        $root=sb_webp_root();
        sb_care_guard($root,'write');
        $tmp=$root.'/edit-'.$token;
        sb_care_guard(!file_exists($tmp)&&sb_webp_private_dir($tmp),'write');
        $stage=$tmp;
        $stem=pathinfo(wp_basename($main),PATHINFO_FILENAME);
        if(strlen($stem)>105||!preg_match('/^[\p{L}\p{N}_.-]+$/uD',$stem)||str_starts_with($stem,'.'))$stem='photo-'.$id;
        $stem.='-sb-'.$token;
        $ext=$output==='image/jpeg'?'jpg':$edit['format'];
        $file=$stage.'/'.$stem.'.'.$ext;
        add_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX,3);
        $input=$main;
        if(isset($edit['resumed']['previous'])){
            $saved=$edit['resumed'];
            $previous=sb_care_local($saved['previous']);
            if($previous&&$convert&&wp_normalize_path($previous)!==$main){
                // Avoid a second lossy encode from the optimizer's compressed copy.
                sb_care_guard(hash_equals($saved['mainHash'],sb_care_size_hash($previous)));
                $input=$previous;
                $renames[$previous]=[null,$saved['mainHash']];
            }
        }
        [$first,$icc]=sb_photo_export($input,$file,$output,$crop,$quality);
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
            if($convert&&empty($edit['resumed']))$renames[$path][0]=$dir.'/'.$item['file'];
        }
        foreach($outputs as $entry)$pending[$dir.'/'.$entry['file']]=$stage.'/'.$entry['file'];
        foreach($pending as $path)$after+=filesize($path);
        if(isset($edit['resumed']['previous']))$map[wp_basename($edit['resumed']['previous'])]=$first;
        clean_post_cache($id);
        sb_care_guard(hash_equals(sb_photo_stamp($id),$edit['stamp']),'source_moved');
        remove_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX);
        $result=sb_media_commit($id,$stored,$output,$relative,$meta,$history,$next,$oldSizes,$pending,$renames,[],$map,'',$created,$keep);
        sb_optimizer_hold($id);
        return $result+['before'=>$before,'after'=>$after,'resumed'=>!empty($edit['resumed'])]+sb_photo_info($id);
    }finally{
        remove_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX);
        remove_filter('wp_editor_set_quality',$qualityFilter,999);
        if(!$keep)foreach($created as $path)wp_delete_file_from_directory($path,dirname($path));
        if($stage!==''&&!is_link($stage)&&is_dir($stage)){
            foreach(new \FilesystemIterator($stage) as $file){
                if(!$file->isLink()&&$file->isFile())wp_delete_file_from_directory($file->getPathname(),$stage);
            }
            sb_remove_empty_dir($stage);
        }
        sb_webp_close($handle);wp_delete_file($lock);
    }
}
function sb_photo_request(array $form,$id,$prepare){
    sb_photo_permission($id);
    sb_optimizer_hold($id);
    $stamp=sb_photo_stamp($id);
    $mime=sb_photo_type($id);
    $prior=sb_post_text($form,'stamp');
    $changed=!$prepare&&!hash_equals($stamp,$prior);
    $mismatch=$mime!==get_post_mime_type($id);
    if(!$prepare)sb_care_guard($prior!=='');
    // Wait for two matching snapshots. The retry token is not an edit authorization.
    $complete=$stamp&&$mime&&sb_media_complete($id);
    if($changed||$mismatch||!$complete){
        $token=wp_hash(serialize(['stable',$id,$stamp,$prior,$prepare]));
        if(!$complete||!hash_equals($token,sb_post_text($form,'stable')))return ['retry'=>$token];
    }
    sb_care_guard(sb_webp_unique_meta($id),'metadata');
    if($prepare){
        if($mismatch)sb_photo_fix_type($id,sb_care_media($id),$stamp);
        $info=sb_photo_info($id);
        sb_care_guard($info['stamp']!==''&&$info['mime']===$mime&&get_post_mime_type($id)===$mime);
        sb_photo_remember($id,$info);
        return $info+['corrected'=>$mismatch,'optimizers'=>sb_image_optimizers()];
    }
    $format=sb_post_text($form,'format');
    $confirm=sb_post_text($form,'confirm');
    $crop=json_decode(sb_post_text($form,'crop'),true);
    sb_care_guard(is_array($crop)||sb_post_text($form,'crop')==='null','crop');
    $quality=filter_var(sb_post_text($form,'quality'),FILTER_VALIDATE_INT);
    sb_care_guard($quality&&$quality>=1&&$quality<=100,'quality');
    $resumed=$changed?sb_photo_resume($id,$prior,$mime):null;
    $input=$resumed['mime']??$mime;
    sb_care_guard($confirm===('image/'.$format===$input?'crop':'replace'),'invalid');
    if($changed){
        sb_care_guard(hash_equals($stamp,sb_photo_stamp($id)));
        if($confirm==='crop')$format=substr($mime,6);
        if($crop===null&&$confirm==='replace'&&'image/'.$format===$mime){
            if($mismatch)sb_photo_fix_type($id,sb_care_media($id),$stamp);
            return sb_photo_info($id)+['reused'=>true,'resumed'=>true,'corrected'=>$mismatch];
        }
    }
    try{$result=sb_photo_replace($id,$quality,compact('format','stamp','crop','resumed'));}
    catch(\RuntimeException $error){
        if($error->getMessage()!=='source_moved')throw $error;
        // The staging directory was discarded before publishing a single file.
        return ['retry'=>'recheck'];
    }
    sb_clear_cache();
    return $result;
}
foreach(['smartbeaver_sb_prepare_photo','smartbeaver_sb_replace_photo'] as $smartbeaver_sb_photo_action){
    add_action('wp_ajax_'.$smartbeaver_sb_photo_action,static function()use($smartbeaver_sb_photo_action){
        $id=absint($_POST['id']??0);
        check_ajax_referer('smartbeaver_sb_replace_photo_'.$id,'nonce');
        try{$result=sb_photo_request($_POST,$id,$smartbeaver_sb_photo_action==='smartbeaver_sb_prepare_photo');}
        catch(\Throwable $error){
            $code=$error->getMessage();
            wp_send_json_error(in_array($code,['format','invalid','protected','metadata','shared','ambiguous','changed','crop','animated','memory','busy','write','editor','resize','encode','color_profile','rotation','links','history','alpha','quality','sizeDecode'],true)?$code:'error',409);
        }
        if(isset($result['retry']))wp_send_json_error($result,409);
        if($smartbeaver_sb_photo_action==='smartbeaver_sb_replace_photo')delete_transient(sb_photo_session_key($id,sb_post_text($_POST,'stamp')));
        wp_send_json_success($result);
    });
}
unset($smartbeaver_sb_photo_action);

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// An existing WebP can belong to a different upload. Choose a new basename
// for the entire family so WordPress can still infer the parent of a size.
function sb_webp_alternate_target($path,$id,$attempt){
    $name=wp_basename(sb_webp_target($path,$id));
    $base=preg_replace('/(?:-scaled)?(?:-\d{1,6}x\d{1,6})?\.webp$/D','',$name);
    return wp_normalize_path(dirname($path)).'/sb-'.$id.'-'.substr(hash('sha256',$base),0,16).'-v'.$attempt.substr($name,strlen($base));
}
function sb_webp_collision($record,$id,&$file){
    foreach($record['files'] as $path=>$kind){
        if(!preg_match('/\.(?:jpe?g|png)$/iD',$path))continue;
        $target=sb_webp_target($path,$id);
        if(file_exists($target)||is_link($target)){
            $file=wp_basename($target);
            return true;
        }
    }
    return false;
}
// Only recreate a missing proportional derivative with a matching WP suffix.
// Never invent a crop, an edit history entry, an original, or an unknown path.
function sb_webp_missing_size($record,$file,$mainSize){
    if(isset($record['backups'][$file])||empty($record['aliases'][$file]))return false;
    $name=preg_replace('/\.(?:jpe?g|png)$/iD','',wp_basename($record['main']));
    if(!preg_match('/^(.+)-([1-9]\d{0,5})x([1-9]\d{0,5})\.(?:jpe?g|png)$/iD',$file,$match)
        ||!in_array($match[1],[$name,preg_replace('/-scaled$/D','',$name)],true))return false;
    $w=(int)$match[2];$h=(int)$match[3];
    if($w>=$mainSize[0]||$h>=$mainSize[1]||(int)round($mainSize[0]*$h/$mainSize[1])!==$w)return false;
    $registered=wp_get_registered_image_subsizes();
    foreach($record['aliases'][$file] as $alias){
        $size=$record['meta']['sizes'][$alias];
        if(!is_numeric($size['width']??null)||!is_numeric($size['height']??null))return false;
        if(!empty($registered[$alias]['crop'])||!empty($size['crop'])||sb_conversion_mime($file)!==$mainSize['mime']||($size['mime-type']??$mainSize['mime'])!==$mainSize['mime']
            ||(string)($size['width']??'')!==$match[2]||(string)($size['height']??'')!==$match[3])return false;
    }
    return [$w,$h];
}
// Build only an in-memory plan. No JPEG, metadata or option is modified by
// this check. All paths and dimensions come from the server at execution.
function sb_webp_repair_plan($id,$record){
    $main=$record['main'];
    $meta=$record['meta'];
    $relative=get_post_meta($id,'_wp_attached_file',true);
    if(!$main||$record['unknownPaths']||isset($record['issues']['overlap'])||!sb_webp_unique_meta($id)
        ||!is_string($relative)||$relative!==($meta['file']??'')||!preg_match('/\.(?:jpe?g|png)$/iD',$main)
        ||!sb_local_path($main)||!sb_media_readable($main)||!@filesize($main))return null;
    $mainSize=wp_getimagesize($main);
    if(($mainSize['mime']??'')!==sb_conversion_mime($main)||get_post_mime_type($id)!==$mainSize['mime'])return null;
    $actions=$missing=$hashes=$sources=[];
    foreach($record['files'] as $path=>$kind){
        $file=wp_basename($path);
        $jpeg=preg_match('/\.(?:jpe?g|png)$/iD',$path);
        $local=sb_local_path($path);
        if(!$local){
            if(!$jpeg||$kind!=='variants'||file_exists($path)||is_link($path))return null;
            $dims=sb_webp_missing_size($record,$file,$mainSize);
            if(!$dims)return null;
            $missing[$path]=$dims;
            $actions[]=['kind'=>'rebuild','file'=>$file,'width'=>$dims[0],'height'=>$dims[1]];
        }else{
            if(!sb_media_readable($local)||!@filesize($local))return null;
            if(!$jpeg)continue;
            $actual=wp_getimagesize($local);
            if(($actual['mime']??'')!==sb_conversion_mime($path)||($actual['mime']==='image/png'&&sb_png_animated($local)))return null;
            $entries=$kind==='main'?[$meta]:[];
            foreach($record['aliases'][$file]??[] as $alias)$entries[]=$meta['sizes'][$alias];
            foreach($entries as $entry){
                if(!is_scalar($entry['width']??0)||!is_scalar($entry['height']??0))return null;
                if((string)($entry['width']??'')===(string)$actual[0]&&(string)($entry['height']??'')===(string)$actual[1])continue;
                $actions[]=['kind'=>'dimensions','file'=>$file,'width'=>$actual[0],'height'=>$actual[1]];
                break;
            }
        }
        $sources[]=$path;
    }
    $targets=[];
    for($attempt=0;$attempt<=10;$attempt++){
        $targets=[];
        foreach($sources as $path){
            $target=$attempt?sb_webp_alternate_target($path,$id,$attempt):sb_webp_target($path,$id);
            if(isset($targets[$target]))return null;
            if(file_exists($target)||is_link($target))continue 2;
            $targets[$target]=$path;
        }
        break;
    }
    if(count($targets)!==count($sources))return null;
    if($attempt)$actions[]=['kind'=>'rename','file'=>wp_basename(array_key_first($targets))];
    if(!$actions)return null;
    sb_webp_check_paths(array_merge($sources,array_keys($targets)),$id);
    foreach($sources as $path){
        if(isset($missing[$path]))continue;
        $hashes[$path]=hash_file('sha256',$path);
        if(!$hashes[$path])return null;
    }
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    $ticket=wp_hash(serialize(['webp-repair',get_current_blog_id(),get_current_user_id(),$id,$meta,$history,$hashes,$missing,$targets,$actions]));
    return compact('ticket','actions','targets','missing','hashes');
}
function sb_webp_repair_offer($id,$record,$error){
    if(!in_array($error,['dimensions','variant','metadata','conflict'],true))return [];
    try{
        $plan=sb_webp_repair_plan($id,$record);
        if($plan)return ['repair'=>['ticket'=>$plan['ticket'],'actions'=>$plan['actions']]];
    }catch(\RuntimeException $e){
        if(in_array($e->getMessage(),['shared','ambiguous'],true))return ['error'=>$e->getMessage()];
    }catch(\Throwable $error){return [];}
    return [];
}
function sb_webp_inspect($id,$recheck=false){
    $item=['id'=>(int)$id,'name'=>''];
    $file='';
    try{
        $record=sb_media_record($id);
        $item['name']=wp_basename($record['main']);
        if(get_post_mime_type($id)==='image/webp')return $item+['error'=>'converted'];
        if($recheck&&$record['main']&&sb_local_path($record['main'])){
            $lock=dirname($record['main']).'/.sb-'.md5($record['main']).'.lock';
            if(file_exists($lock)||is_link($lock))return $item+['error'=>'busy'];
        }
        $problem=sb_webp_problem($id,$record,$file);
        if(!$problem&&sb_webp_collision($record,$id,$file))$problem='conflict';
        // A single recheck can afford the cross-library reference search that
        // normally runs just before the write. A shared file stays on review.
        if($recheck&&!$problem){
            $paths=[];
            foreach($record['files'] as $path=>$kind){
                if(!preg_match('/\.(?:jpe?g|png)$/iD',$path))continue;
                $target=sb_webp_target($path,$id);
                if(isset($paths[$target]))return $item+['error'=>'conflict'];
                $paths[$target]=$path;
            }
            try{sb_webp_check_paths(array_merge(array_keys($paths),array_values($paths)),$id);}
            catch(\RuntimeException $error){return $item+['error'=>$error->getMessage()==='shared'?'shared':'ambiguous'];}
        }
        if(!$problem)return $item;
        $item+=sb_webp_repair_offer((int)$id,$record,$problem);
    }catch(\Throwable $error){$problem='metadata';}
    return $item+['error'=>$problem,'file'=>$file];
}

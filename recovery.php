<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Store the exact pre- and post-conversion records outside the public directory.
// Keep private backups independent of the retained source images.
function sb_change_media_mime($id,$expected,$next){
    return sb_storage()->updateMime($id,$expected,$next);
}
function sb_restore_key($batch,$id){
    if(!is_string($batch)||!preg_match('/^[A-Za-z0-9]{20}$/D',$batch)||$id<1)throw new \RuntimeException('invalid');
    return 'smartbeaver_sb_restore_'.$batch.'_'.(int)$id;
}
function sb_restore_state($id){
    return ['path'=>get_post_meta($id,'_wp_attached_file',true),'meta'=>wp_get_attachment_metadata($id,true),
        'history'=>get_post_meta($id,'_wp_attachment_backup_sizes',true),'mime'=>get_post_mime_type($id)];
}
function sb_restore_read($batch,$id){
    $key=sb_restore_key($batch,$id);
    $item=get_option($key,false);
    if(!$item)return null;
    if(!is_array($item)||!is_array($item['data']??null)||!is_string($item['proof']??null)
        ||!sb_restore_proof_valid($key,$item['data'],$item['proof']))throw new \RuntimeException('changed');
    return $item['data'];
}
function sb_restore_save($batch,$id,$data,$extend=false){
    $key=sb_restore_key($batch,$id);
    $item=['data'=>$data,'proof'=>wp_hash($key.serialize($data))];
    $ok=$extend?update_option($key,$item,false):add_option($key,$item,'',false);
    if(!$ok||get_option($key)!==$item)throw new \RuntimeException('backup');
}
function sb_restore_ids($batch){
    $prefix=substr(sb_restore_key($batch,1),0,-1);
    $keys=sb_journal_keys($prefix);
    $ids=[];
    foreach($keys as $key){
        if(!str_starts_with($key,$prefix))continue;
        $id=(int)substr($key,strlen($prefix));
        if($id&&current_user_can('edit_post',$id)&&current_user_can('delete_post',$id))$ids[]=$id;
    }
    return $ids;
}
function sb_restore_record($batch,$id,$old,$next,$renames,$created,$map,$urls){
    $originals=$generated=$links=[];
    $folder=dirname($old['path'])==='.'?'':dirname($old['path']).'/';
    foreach($renames as $path=>[$target,$hash])$originals[wp_basename($path)]=$hash;
    foreach($created as $path){
        $hash=hash_file('sha256',$path);
        if(!$hash)throw new \RuntimeException('write');
        $generated[wp_basename($path)]=$hash;
    }
    foreach($map as $file=>$entry){
        $key=$folder.$file;
        $links[$key]=[$urls[$key]??null,dirname($next['path']).'/'.$entry['file']];
    }
    sb_restore_save($batch,$id,compact('old','next','originals','generated','links'));
}
function sb_restore_preview($batch,$id,$prior,$width){
    $item=sb_restore_read($batch,$id);
    $next=sb_restore_state($id);
    $key='smartbeaver-preview-'.$width;
    $name=$next['meta']['sizes'][$key]['file']??'';
    $check=$next;
    unset($check['meta']['sizes'][$key]);
    if(!$item){
        $main=get_attached_file($id,true);
        $item=['old'=>$prior,'next'=>$prior,'originals'=>[],'generated'=>[],'links'=>[],'retained'=>[wp_basename($main)=>hash_file('sha256',$main)]];
    }
    if(!isset($prior['meta']['sizes'])&&empty($check['meta']['sizes']))unset($check['meta']['sizes']);
    if($item['next']!==$prior||isset($prior['meta']['sizes'][$key])||$check!==$prior||!sb_media_filename($name))throw new \RuntimeException('changed');
    $path=sb_local_path(dirname(get_attached_file($id,true)).'/'.$name);
    if(!$path||!($hash=hash_file('sha256',$path)))throw new \RuntimeException('write');
    $item['generated'][$name]=$hash;
    $item['next']=$next;
    sb_restore_save($batch,$id,$item,(bool)$item['originals']);
}
function sb_restore_compare_meta($id,$expected,$target){
    foreach(['path'=>'_wp_attached_file','meta'=>'_wp_attachment_metadata','history'=>'_wp_attachment_backup_sizes'] as $field=>$key){
        if($target[$field]===$expected[$field])continue;
        if(!update_post_meta($id,$key,wp_slash($target[$field]),$expected[$field]))throw new \RuntimeException('changed');
    }
}
// An editor may have linked a WebP directly after conversion. On a match
// or an unconfirmed database read, leave that copy available to the link.
function sb_restore_referenced($file,$id){
    return sb_storage()->referencesFile($file,$id);
}
function sb_restore_apply($batch,$id){
    if(!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id)||get_post_type($id)!=='attachment'
        ||get_post_field('post_status',$id,'raw')!=='inherit')throw new \RuntimeException('protected');
    $item=sb_restore_read($batch,$id);
    if(!$item||!sb_webp_unique_meta($id)||sb_restore_state($id)!==$item['next'])throw new \RuntimeException('changed');
    ['old'=>$old,'next'=>$next,'originals'=>$originals,'generated'=>$generated,'links'=>$links]=$item;
    $main=get_attached_file($id,true);
    $owned=sb_media_version($next['path'],$id);
    $sourcePath=$old['path'];
    if(!is_string($sourcePath)||$sourcePath!==($old['meta']['file']??null)||wp_normalize_path($sourcePath)!==$sourcePath||
        preg_match('~(^/|:|(?:^|/)\.\.?(?:/|$)|[\x00-\x1f])~',$sourcePath))throw new \RuntimeException('changed');
    $priorDir=dirname(trailingslashit(wp_normalize_path(wp_get_upload_dir()['basedir'])).$sourcePath);
    if(!sb_local_path($main)||(!$owned&&dirname($sourcePath)!==dirname($next['path'])))throw new \RuntimeException('changed');
    $dir=dirname($main);
    $lock=sb_media_lock($id);
    $handle=sb_exclusive_file($lock);
    if(!$handle)throw new \RuntimeException('busy');
    $guard=null;$created=[];$remove=[];$backups=[];
    try{
        foreach($item['retained']??[] as $name=>$hash){
            $path=$dir.'/'.$name;
            if(!$hash||!sb_media_filename($name)||!sb_local_path($path)||hash_file('sha256',$path)!==$hash)throw new \RuntimeException('changed');
        }
        if($originals){
            $root=sb_find_backup_root($batch);
            if(!$root||!is_dir($root)||!($guard=sb_webp_backup_lock($root,true)))throw new \RuntimeException('backup');
            $folder=$root.'/'.$batch.'/'.$id;
            if(is_link($root.'/'.$batch)||is_link($folder))throw new \RuntimeException('backup');
            foreach($originals as $name=>$hash){
                if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png)$/iD',$name))throw new \RuntimeException('invalid');
                $file=$priorDir.'/'.$name;
                $source=sb_local_path($folder.'/'.$name,$root);
                if(!$source||hash_file('sha256',$source)!==$hash)throw new \RuntimeException('backup');
                $backups[$file]=[$source,$hash];
            }
        }
        foreach($generated as $name=>$hash){
            if(!sb_media_filename($name))throw new \RuntimeException('invalid');
            $path=$dir.'/'.$name;
            if(!sb_local_path($path)||hash_file('sha256',$path)!==$hash)throw new \RuntimeException('changed');
            $remove[$path]=$hash;
        }
        sb_webp_check_paths(array_merge(array_keys($backups),array_keys($remove)),$id);
        $urls=get_option('smartbeaver_ps_webp_urls',[]);
        if(!is_array($urls))throw new \RuntimeException('links');
        foreach($links as $key=>[$previous,$expected]){
            if(($urls[$key]??null)!==$expected)throw new \RuntimeException('changed');
            if($previous===null)unset($urls[$key]);else $urls[$key]=$previous;
        }
        // An older version may have removed the source, or a later import
        // may have reused the old name. Never write into a shared directory.
        $relocate=false;
        foreach($backups as $file=>[$source,$hash]){
            if(!sb_local_path($file)||hash_file('sha256',$file)!==$hash)$relocate=true;
        }
        if($relocate){
            [$restoreDir,$restorePrefix]=sb_media_new_dir($id);
            $copies=[];
            $oldPrefix=dirname($old['path'])==='.'?'':dirname($old['path']).'/';
            foreach(sb_media_family($old['meta'],$old['history']) as $name){
                $file=$priorDir.'/'.$name;
                if(isset($backups[$file]))[$source,$hash]=$backups[$file];
                else{
                    $source=sb_local_path($dir.'/'.$name);
                    if(!$source)throw new \RuntimeException('changed');
                    $hash=hash_file('sha256',$source);
                }
                $copies[$restoreDir.'/'.$name]=[$source,$hash];
                if(!file_exists($file))$urls[$oldPrefix.$name]=$restorePrefix.$name;
            }
            $old['path']=$old['meta']['file']=$restorePrefix.wp_basename($old['path']);
            $backups=$copies;
        }else $backups=[];

        foreach($backups as $path=>[$source,$hash]){
            $out=sb_exclusive_file($path);
            if(!$out)throw new \RuntimeException('conflict');
            $created[$path]=$hash;
            try{if(!readfile_to_stream_sb($source,$out))throw new \RuntimeException('write');}finally{sb_webp_close($out);}
            if(hash_file('sha256',$path)!==$hash)throw new \RuntimeException('write');
        }
        $mime=false;
        try{
            sb_restore_compare_meta($id,$next,$old);
            if($next['mime']!==$old['mime']){
                if(!sb_change_media_mime($id,$next['mime'],$old['mime']))throw new \RuntimeException('changed');
                $mime=true;
            }
            if(($links||$relocate)&&!update_option('smartbeaver_ps_webp_urls',$urls,false)&&get_option('smartbeaver_ps_webp_urls')!==$urls)throw new \RuntimeException('links');
        }catch(\Throwable $error){
            if($mime)sb_change_media_mime($id,$old['mime'],$next['mime']);
            foreach(['path'=>'_wp_attached_file','meta'=>'_wp_attachment_metadata','history'=>'_wp_attachment_backup_sizes'] as $field=>$key){
                if($old[$field]!==$next[$field]&&get_post_meta($id,$key,true)===$old[$field])update_post_meta($id,$key,wp_slash($next[$field]),$old[$field]);
            }
            clean_post_cache($id);
            if(sb_restore_state($id)!==$next)$created=[];
            throw $error;
        }
        $created=[];
        clean_post_cache($id);
        if(sb_restore_state($id)!==$old)throw new \RuntimeException('changed');
        $left=0;
        foreach($remove as $path=>$hash){
            if($owned&&sb_local_path($path)&&hash_file('sha256',$path)===$hash&&!sb_restore_referenced($path,$id))wp_delete_file_from_directory($path,$dir);
            if(file_exists($path))$left++;
        }
        delete_option(sb_restore_key($batch,$id));
        return ['restored'=>true,'left'=>$left];
    }finally{
        foreach($created as $path=>$hash)if(sb_local_path($path)&&hash_file('sha256',$path)===$hash)wp_delete_file_from_directory($path,dirname($path));
        if($guard)sb_webp_close($guard);
        sb_webp_close($handle);wp_delete_file($lock);
    }
}

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Store the exact pre- and post-conversion records outside the public directory.
// The JPEG bytes themselves stay exclusively in the private backup folder.
function sb_restore_key($batch,$id){
    if(!is_string($batch)||!preg_match('/^[A-Za-z0-9]{20}$/D',$batch)||$id<1)throw new \RuntimeException('invalid');
    return 'sb_restore_'.$batch.'_'.(int)$id;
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
        ||!hash_equals(wp_hash($key.serialize($item['data'])),$item['proof']))throw new \RuntimeException('changed');
    return $item['data'];
}
function sb_restore_save($batch,$id,$data,$extend=false){
    $key=sb_restore_key($batch,$id);
    $item=['data'=>$data,'proof'=>wp_hash($key.serialize($data))];
    $ok=$extend?update_option($key,$item,false):add_option($key,$item,'',false);
    if(!$ok||get_option($key)!==$item)throw new \RuntimeException('backup');
}
function sb_restore_ids($batch){
    global $wpdb;
    $prefix=substr(sb_restore_key($batch,1),0,-1);
    $keys=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM %i WHERE option_name LIKE %s",$wpdb->options,$wpdb->esc_like($prefix).'%'));
    if($wpdb->last_error)throw new \RuntimeException('read');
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
        $links[$key]=[$urls[$key]??null,$folder.$entry['file']];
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
    global $wpdb;
    $name=wp_basename($file);
    foreach(array_unique([$name,rawurlencode($name)]) as $needle){
        $like='%'.$wpdb->esc_like($needle).'%';
        $post=$wpdb->get_var($wpdb->prepare("SELECT ID FROM %i WHERE post_type<>'revision' AND (post_content LIKE %s OR post_excerpt LIKE %s) LIMIT 1",$wpdb->posts,$like,$like));
        if($post!==null||$wpdb->last_error!=='')return true;
        $meta=$wpdb->get_var($wpdb->prepare("SELECT meta_id FROM %i WHERE (post_id<>%d OR meta_key NOT IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND meta_value LIKE %s LIMIT 1",$wpdb->postmeta,$id,$like));
        if($meta!==null||$wpdb->last_error!=='')return true;
    }
    return false;
}
function sb_restore_apply($batch,$id){
    global $wpdb;
    if(!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id)||get_post_type($id)!=='attachment'
        ||get_post_field('post_status',$id,'raw')!=='inherit')throw new \RuntimeException('protected');
    $item=sb_restore_read($batch,$id);
    if(!$item||!sb_webp_unique_meta($id)||sb_restore_state($id)!==$item['next'])throw new \RuntimeException('changed');
    ['old'=>$old,'next'=>$next,'originals'=>$originals,'generated'=>$generated,'links'=>$links]=$item;
    $main=get_attached_file($id,true);
    if(!sb_local_path($main)||dirname($old['path'])!==dirname($next['path']))throw new \RuntimeException('changed');
    $dir=dirname($main);
    $lock=$dir.'/.sb-'.md5($main).'.lock';
    $handle=@fopen($lock,'x');
    if(!$handle)throw new \RuntimeException('busy');
    $guard=null;$created=[];$remove=[];$backups=[];
    try{
        foreach($item['retained']??[] as $name=>$hash){
            $path=$dir.'/'.$name;
            if(!$hash||!sb_media_filename($name)||!sb_local_path($path)||hash_file('sha256',$path)!==$hash)throw new \RuntimeException('changed');
        }
        if($originals){
            $root=sb_webp_root();
            if(!$root||!is_dir($root)||!($guard=sb_webp_backup_lock($root,true)))throw new \RuntimeException('backup');
            $folder=$root.'/'.$batch.'/'.$id;
            if(is_link($root.'/'.$batch)||is_link($folder))throw new \RuntimeException('backup');
            foreach($originals as $name=>$hash){
                if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png)$/iD',$name))throw new \RuntimeException('invalid');
                $file=$dir.'/'.$name;
                $source=sb_local_path($folder.'/'.$name,$root);
                if(!$source||hash_file('sha256',$source)!==$hash)throw new \RuntimeException('backup');
                if(is_link($file)||(file_exists($file)&&(!sb_local_path($file)||hash_file('sha256',$file)!==$hash)))throw new \RuntimeException('conflict');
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
        $urls=get_option('ps_webp_urls',[]);
        if(!is_array($urls))throw new \RuntimeException('links');
        foreach($links as $key=>[$previous,$expected]){
            if(($urls[$key]??null)!==$expected)throw new \RuntimeException('changed');
            if($previous===null)unset($urls[$key]);else $urls[$key]=$previous;
        }
        foreach($backups as $path=>[$source,$hash]){
            if(file_exists($path))continue;
            $out=@fopen($path,'xb');
            if(!$out)throw new \RuntimeException('conflict');
            $created[$path]=$hash;
            try{if(!readfile_to_stream_sb($source,$out))throw new \RuntimeException('write');}finally{sb_webp_close($out);}
            if(hash_file('sha256',$path)!==$hash)throw new \RuntimeException('write');
        }
        $mime=false;
        try{
            sb_restore_compare_meta($id,$next,$old);
            if($next['mime']!==$old['mime']){
                if(1!==$wpdb->update($wpdb->posts,['post_mime_type'=>$old['mime']],['ID'=>$id,'post_mime_type'=>$next['mime']]))throw new \RuntimeException('changed');
                $mime=true;
            }
            if($links&&!update_option('ps_webp_urls',$urls,false)&&get_option('ps_webp_urls')!==$urls)throw new \RuntimeException('links');
        }catch(\Throwable $error){
            if($mime)$wpdb->update($wpdb->posts,['post_mime_type'=>$next['mime']],['ID'=>$id,'post_mime_type'=>$old['mime']]);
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
            if(sb_local_path($path)&&hash_file('sha256',$path)===$hash&&!sb_restore_referenced($path,$id))wp_delete_file_from_directory($path,$dir);
            if(file_exists($path))$left++;
        }
        delete_option(sb_restore_key($batch,$id));
        return ['restored'=>true,'left'=>$left];
    }finally{
        foreach($created as $path=>$hash)if(sb_local_path($path)&&hash_file('sha256',$path)===$hash)wp_delete_file_from_directory($path,$dir);
        if($guard)sb_webp_close($guard);
        sb_webp_close($handle);wp_delete_file($lock);
    }
}

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_care_snapshot($id){
    return ['rel'=>get_post_meta($id,'_wp_attached_file',true),'meta'=>get_post_meta($id,'_wp_attachment_metadata',true),
        'exists'=>metadata_exists('post',$id,'_wp_attachment_metadata'),'mime'=>get_post_mime_type($id),
        'history'=>get_post_meta($id,'_wp_attachment_backup_sizes',true)];
}
function sb_care_set($id,$old,$next){
    wp_cache_delete($id,'post_meta');
    sb_care_guard(sb_webp_unique_meta($id)&&sb_care_snapshot($id)===$old);
    if($old['mime']!==$next['mime']){
        sb_care_guard(sb_change_media_mime($id,$old['mime'],$next['mime']));
    }
    $m='_wp_attachment_metadata';$p='_wp_attached_file';
    if($old['rel']!==$next['rel'])sb_care_guard(update_post_meta($id,$p,wp_slash($next['rel']),$old['rel']));
    try{
        if(!$old['exists'])sb_care_guard(add_post_meta($id,$m,wp_slash($next['meta']),true));
        elseif(!$next['exists'])sb_care_guard(delete_post_meta($id,$m,wp_slash($old['meta'])));
        elseif($old['meta']!==$next['meta']){
            // WordPress treats an empty previous value as an unconditional update.
            if(empty($old['meta'])){
                sb_care_guard(sb_storage()->fillEmptyMetadata($id,$old['meta'],$next['meta']));
            }else sb_care_guard(update_post_meta($id,$m,wp_slash($next['meta']),$old['meta']));
        }
    }catch(\Throwable $error){
        if($old['rel']!==$next['rel'])update_post_meta($id,$p,wp_slash($old['rel']),$next['rel']);
        throw $error;
    }
    clean_post_cache($id);
    sb_care_guard(sb_care_snapshot($id)===$next);
}
function sb_care_key($key=''){
    sb_care_guard($key===''||preg_match('/^[a-zA-Z0-9]{24}$/D',$key),'invalid');
    return 'smartbeaver_sb_care_log_'.get_current_user_id().'_'.$key;
}
function sb_care_remember($key,$data){
    $name=sb_care_key($key);
    $item=['data'=>$data,'proof'=>wp_hash($name.serialize($data))];
    sb_care_guard(add_option($name,$item,'',false)&&get_option($name)===$item,'backup');
}
function sb_care_release_time($entry){
    // Historical records have a fixed 30-day minimum. Only freshly signed
    // cleanup records can opt into a different retention period.
    $days=$entry['days']??30;
    return $entry['at']+(in_array($days,[0,7,30,90],true)?$days:30)*DAY_IN_SECONDS;
}
function sb_care_history($offset=0){
    $prefix=sb_care_key();$out=[];
    $names=sb_journal_keys($prefix,$offset);
    wp_prime_option_caches($names);
    foreach($names as $name){
        $entry=get_option($name,[])['data']??[];
        if(!is_array($entry)||!is_int($entry['id']??null)||!is_int($entry['at']??null)||!is_string($entry['kind']??null)
            ||!is_string($entry['name']??null)||!current_user_can('edit_post',$entry['id']))continue;
        $out[]=['key'=>substr($name,strlen($prefix)),'id'=>$entry['id'],'kind'=>$entry['kind'],'date'=>wp_date('d.m.Y H:i',$entry['at']),'name'=>$entry['name'],
            'canPurge'=>$entry['kind']==='quarantine'&&sb_care_release_time($entry)<=time()];
    }
    return $out;
}
function sb_care_copy($source,$target,$hash){
    sb_care_guard($hash&&is_file($source)&&!is_link($source)&&!file_exists($target)&&!is_link($target),'conflict');
    $out=sb_exclusive_file($target);sb_care_guard($out,'write');
    try{sb_care_guard(readfile_to_stream_sb($source,$out),'write');}
    finally{sb_webp_close($out);}
    sb_care_guard(hash_file('sha256',$target)===$hash&&hash_file('sha256',$source)===$hash,'backup');
}
function sb_care_folder($key){
    $root=sb_webp_root();
    sb_care_guard($root&&sb_webp_private_dir($root)&&sb_webp_private_dir($root.'/quarantine'),'backup');
    $folder=$root.'/quarantine/'.$key;
    sb_care_guard(sb_webp_private_dir($folder),'backup');
    return $folder;
}
function sb_care_build($id,&$plan,$main){
    $next=$plan['old'];$made=[];
    foreach($plan['broken'] as $name=>[$width,$height]){
        $editor=wp_get_image_editor($main);
        sb_care_guard(!is_wp_error($editor)&&!is_wp_error($editor->resize($width,$height,false)),'editor');
        $mime=$plan['old']['mime'];
        $file='sb-'.$id.'-'.wp_generate_password(14,false).'-'.$width.'x'.$height.($mime==='image/png'?'.png':'.jpg');
        $dest=dirname($main).'/'.$file;
        sb_care_guard(!file_exists($dest)&&!is_link($dest),'conflict');
        $result=$editor->save($dest,$mime);
        unset($editor);
        $info=sb_care_picture(sb_local_path($dest));
        sb_care_guard(!is_wp_error($result)&&$info&&[$info[0],$info[1],$info['mime']]===[$width,$height,$mime],'write');
        foreach($plan['aliases'][$name] as $alias){
            $next['meta']['sizes'][$alias]['file']=$file;
            $next['meta']['sizes'][$alias]['filesize']=filesize($dest);
        }
        $made[$file]=hash_file('sha256',$dest);
    }
    $plan['next']=$next;$plan['generated']=$made;
}
function sb_care_duplicate($id,$token,$target,$targetToken){
    $a=sb_care_media($id);$b=sb_care_media($target);
    sb_care_guard($id!==$target&&isset($a['duplicateToken'],$b['duplicateToken'])&&hash_equals($a['duplicateToken'],$token)&&hash_equals($b['duplicateToken'],$targetToken));
    sb_care_guard($a['hash']===$b['hash']&&$a['path']!==$b['path']&&$a['folder']===$b['folder']&&get_post_mime_type($id)===get_post_mime_type($target));
    $from=get_post_meta($id,'_wp_attached_file',true);$to=get_post_meta($target,'_wp_attached_file',true);
    sb_care_guard(dirname($from)===dirname($to));
    sb_webp_check_paths([sb_care_local($from)],$id);sb_webp_check_paths([sb_care_local($to)],$target);
    $key=wp_generate_password(24,false);
    $alias=['to'=>$target,'from'=>$from,'target'=>$to,'size'=>$a['bytes'],'hash'=>$a['hash']];
    sb_care_remember($key,['id'=>$id,'kind'=>'duplicate','name'=>$a['name'],'at'=>time(),'plan'=>['map'=>$alias]]);
    sb_care_guard(add_post_meta($id,'_smartbeaver_sb_care_twin',$alias,true));sb_clear_cache();return $key;
}
function sb_care_relink($id,$token,$rel,$fileToken){
    $row=sb_care_media($id);
    sb_care_guard(isset($row['missingToken'])&&hash_equals($row['missingToken'],$token)&&is_string($rel)&&wp_basename($rel)===$row['name']);
    $disk=sb_care_disk($rel);
    sb_care_guard(isset($disk['import'])&&hash_equals($disk['import'],$fileToken)&&$disk['pixels']===$row['pixels']);
    $file=sb_care_local($rel);$old=sb_care_snapshot($id);
    sb_care_guard($file&&sb_care_picture($file)['mime']===$old['mime']&&hash_equals($token,sb_care_proof($id,'relink',$old)));
    sb_webp_check_paths([$file],$id);
    $next=$old;$next['meta']['file']=$next['rel']=$rel;
    $key=wp_generate_password(24,false);
    $plan=['old'=>$old,'next'=>$next,'source'=>$rel,'hash'=>$disk['hash']];
    sb_care_remember($key,['id'=>$id,'at'=>time(),'kind'=>'path','name'=>$row['name'],'plan'=>$plan]);
    sb_care_set($id,$old,$next);
    sb_clear_cache();return $key;
}
function sb_care_purge($key){
    sb_care_permission();
    $name=sb_care_key($key);$item=get_option($name);
    sb_care_guard(is_array($item)&&isset($item['data'],$item['proof'])&&sb_restore_proof_valid($name,$item['data'],$item['proof']));
    $entry=$item['data'];$id=$entry['id'];$plan=$entry['plan'];sb_care_permission($id);
    sb_care_guard(current_user_can('delete_post',$id)&&$entry['kind']==='quarantine'&&sb_care_release_time($entry)<=time(),'protected');
    $main=sb_care_local($plan['source']);
    sb_care_guard($main&&hash_file('sha256',$main)===$plan['hash']&&sb_care_snapshot($id)===$plan['next']&&sb_media_complete($id));
    $folder=sb_care_folder($key);$files=[];
    foreach($plan['copies'] as $copy){
        $file=$folder.'/'.wp_basename($copy['rel']);
        sb_care_guard(!is_link($file)&&is_file($file)&&hash_file('sha256',$file)===$copy['hash']&&!sb_restore_referenced($file,$id));
        sb_care_guard(!sb_storage()->cleanupLinks([[$id,wp_basename($file)]]),'protected');
        $files[]=$file;
    }
    foreach($files as $file){
        sb_care_guard(wp_delete_file_from_directory($file,$folder),'write');
        clearstatcache(true,$file);
        sb_care_guard(!file_exists($file),'write');
    }
    sb_remove_empty_dir($folder);
    return delete_option($name);
}
function sb_care_apply($id,$kind,$token){
    sb_care_permission($id);
    $plans=[];
    $row=$kind==='links'?sb_care_refs($id,$plans):sb_care_media($id,$plans);
    sb_care_guard(isset($row['actions'][$kind])&&hash_equals($row['actions'][$kind],$token));
    return sb_care_commit_plan($id,$kind,$row['name'],$plans[$kind]);
}
function sb_care_commit_plan($id,$kind,$name,$plan,$days=null){
    sb_care_permission($id);
    $key=wp_generate_password(24,false);
    $entry=['id'=>$id,'at'=>time(),'kind'=>$kind,'name'=>$name];
    if($days!==null){
        sb_care_guard($kind==='quarantine'&&in_array($days,[0,7,30,90],true));
        $entry['days']=$days;
    }
    if($kind==='links'){
        sb_care_remember($key,$entry+['plan'=>$plan]);
        sb_care_guard(add_post_meta($id,'_smartbeaver_sb_care_links',wp_slash($plan['map']),true));
        sb_care_guard(get_post_meta($id,'_smartbeaver_sb_care_links',true)===$plan['map']);
        sb_clear_cache();return $key;
    }
    $main=sb_care_local($plan['source']);
    sb_care_guard($main&&current_user_can('delete_post',$id),'protected');
    $lock=dirname($main).'/.sb-'.md5(wp_normalize_path($main)).'.lock';
    $handle=sb_exclusive_file($lock);sb_care_guard($handle,'busy');
    try{
        sb_webp_check_paths([$main],$id);
        sb_care_guard(hash_file('sha256',$main)===$plan['hash']);
        if($kind==='sizes'){
            sb_care_sizes_commit($key,$entry,$plan,$main);
            sb_clear_cache();
            return $key;
        }
        if($kind==='rebuild')sb_care_build($id,$plan,$main);
        if($kind==='quarantine'){
            $folder=sb_care_folder($key);
            $plan['next']=$plan['old'];
            foreach($plan['copies'] as $alias=>$copy){
                $source=sb_care_local($copy['rel']);
                sb_care_guard($source&&$source!==$main&&!sb_restore_referenced($source,$id));
                sb_webp_check_paths([$source],$id);
                sb_care_copy($source,$folder.'/'.wp_basename($source),$copy['hash']);
                unset($plan['next']['meta']['sizes'][$alias]);
            }
        }
        sb_care_remember($key,$entry+['plan'=>$plan]);
        sb_care_guard(hash_file('sha256',$main)===$plan['hash']);
        sb_care_set($id,$plan['old'],$plan['next']);
        if($kind==='quarantine'){
            foreach($plan['copies'] as $copy){
                $source=sb_care_local($copy['rel']);
                sb_care_guard($source&&hash_file('sha256',$source)===$copy['hash']&&hash_file('sha256',$folder.'/'.wp_basename($source))===$copy['hash']);
                sb_webp_check_paths([$source],$id);
                sb_care_guard(!sb_restore_referenced($source,$id)&&sb_care_snapshot($id)===$plan['next']);
                if($days!==null)sb_care_guard(!sb_storage()->cleanupLinks([[$id,wp_basename($source)]]),'protected');
                sb_care_guard(wp_delete_file_from_directory($source,dirname($main)),'write');
                clearstatcache(true,$source);
                sb_care_guard(!file_exists($source),'write');
            }
        }
    }finally{sb_webp_close($handle);wp_delete_file($lock);}
    if($days===null)sb_clear_cache();
    return $key;
}
function sb_care_undo($key,$deferCache=false){
    sb_care_permission();
    $name=sb_care_key($key);$item=get_option($name);
    sb_care_guard(is_array($item)&&isset($item['data'],$item['proof'])&&sb_restore_proof_valid($name,$item['data'],$item['proof']));
    $entry=$item['data'];$id=$entry['id'];$plan=$entry['plan'];sb_care_permission($id);
    if(in_array($entry['kind'],['links','duplicate'],true)){
        $field=$entry['kind']==='links'?'_smartbeaver_sb_care_links':'_smartbeaver_sb_care_twin';
        sb_care_guard(get_post_meta($id,$field,true)===$plan['map']&&delete_post_meta($id,$field,wp_slash($plan['map'])));
    }else{
        $main=sb_care_local($plan['source']);
        sb_care_guard($main&&get_post_type($id)==='attachment'&&current_user_can('delete_post',$id)&&hash_file('sha256',$main)===$plan['hash']);
        sb_care_guard(sb_care_snapshot($id)===$plan['next']);
        if($entry['kind']==='sizes')sb_care_sizes_verify($id,$plan);
        foreach($plan['generated']??[] as $file=>$hash){
            $made=sb_local_path(dirname($main).'/'.$file);
            sb_care_guard($made&&hash_file('sha256',$made)===$hash);
        }
        foreach($plan['copies']??[] as $copy){
            $target=dirname($main).'/'.wp_basename($copy['rel']);
            $old=sb_old_vault();
            $folder=$old&&!is_link($old.'/quarantine')&&!is_link($old.'/quarantine/'.$key)&&is_dir($old.'/quarantine/'.$key)?$old.'/quarantine/'.$key:sb_care_folder($key);
            $source=$folder.'/'.wp_basename($target);
            sb_webp_check_paths([$target],$id);
            if(!file_exists($target))sb_care_copy($source,$target,$copy['hash']);
            sb_care_guard(!is_link($target)&&hash_file('sha256',$target)===$copy['hash']);
        }
        sb_care_set($id,$plan['next'],$plan['old']);
    }
    if($entry['kind']==='quarantine'&&isset($entry['days'])){
        foreach($plan['copies'] as $copy){
            $file=$folder.'/'.wp_basename($copy['rel']);
            if(is_file($file)&&!is_link($file)&&hash_file('sha256',$file)===$copy['hash'])
                wp_delete_file_from_directory($file,$folder);
        }
        sb_remove_empty_dir($folder);
    }
    delete_option($name);
    if(!$deferCache)sb_clear_cache();
    return true;
}

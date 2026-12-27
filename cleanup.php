<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_cleanup_link(){
    echo '<a class="button" href="#cleanup">'.esc_html(sb_i('Alte Bildgrößen bereinigen','Clean up old image sizes',__('Clean up old image sizes','smartbeaver'))).'</a>';
}
function sb_cleanup_panel(){
    ?>
    <div class="hs-section" data-tab="cleanup" id="sb-cleanup" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_cleanup')); ?>">
        <h2><?php echo esc_html(sb_i('Alte Bildgrößen','Old image sizes',__('Old image sizes','smartbeaver'))); ?></h2>
        <p><?php echo esc_html(sb_i('Finde Kopien, die WordPress nicht mehr erzeugt. Originale und aktive Größen bleiben erhalten.','Find copies WordPress no longer generates. Originals and active sizes are kept.',__('Find copies WordPress no longer generates. Originals and active sizes are kept.','smartbeaver'))); ?></p>
        <div class="sb-c-actions">
            <button type="button" class="button button-primary" data-clean="scan" disabled><?php echo esc_html(sb_i('Bildgrößen prüfen','Scan image sizes',__('Scan image sizes','smartbeaver'))); ?></button>
            <button type="button" class="button" data-clean="vault" disabled><?php echo esc_html(sb_i('Quarantäne öffnen','Open quarantine',__('Open quarantine','smartbeaver'))); ?></button>
        </div>
        <p data-clean-status role="status" aria-atomic="true"></p>
        <div data-clean-result></div>
    </div>
    <?php
}

// The initial pass only touches the metadata cache for images without retired keys.
// Review actual local copies, never arbitrary file paths sent by the browser.
function sb_cleanup_candidates($id,$rules,$only=null){
    [$disabled,$known,$selected,$valid]=$rules;
    sb_care_guard($valid,'invalid');
    $meta=wp_get_attachment_metadata($id,true);
    if(!is_array($meta['sizes']??null)||!$meta['sizes'])return [];
    $keys=[];
    foreach($meta['sizes'] as $key=>$size){
        if(!is_string($key)||!preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,119}$/D',$key)
            ||in_array($key,['full','original','__proto__','constructor','prototype'],true)
            ||($only!==null&&!isset($only[$key]))||isset($known[$key])||isset($selected[$key]))continue;
        if(!isset($disabled[$key])&&preg_match('/^(?:smartbeaver-|sb-height-)/',$key))continue;
        $keys[]=$key;
    }
    if(!$keys||get_post_type($id)!=='attachment'||get_post_field('post_status',$id,'raw')!=='inherit'
        ||!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id))return [];
    $record=sb_media_record($id);
    if(!$record['image']||$record['issues']||!sb_webp_unique_meta($id)||!sb_media_complete($id))return [];
    $rel=$meta['file'];$main=sb_care_local($rel);
    if(!$main||$main!==sb_local_path($record['main']))return [];
    $dir=dirname($rel)==='.'?'':dirname($rel).'/';
    $stem=preg_replace('/-(?:scaled|rotated)$/D','',pathinfo($rel,PATHINFO_FILENAME));
    $old=sb_care_snapshot($id);
    $revision=sb_care_proof($id,'sizes-review',[$old,filesize($main),filemtime($main)]);
    $found=[];
    foreach($keys as $key){
        $size=$meta['sizes'][$key];$name=$size['file'];
        if(count($record['aliases'][$name]??[])!==1||isset($record['backups'][$name])
            ||!preg_match('/^'.preg_quote($stem,'/').'-(\d+)x(\d+)\.(?:jpe?g|png|gif|webp|avif)$/iD',$name,$dims))continue;
        $file=sb_care_local($dir.$name);$pic=sb_care_picture($file);
        if(!$pic||$file===$main||dirname($file)!==dirname($main)||$pic['mime']!==$old['mime']
            ||($size['mime-type']??$pic['mime'])!==$pic['mime']
            ||$pic[0]!== (int)$dims[1]||$pic[1]!== (int)$dims[2]
            ||$pic[0]!== (int)$size['width']||$pic[1]!== (int)$size['height']
            ||$pic[0]>=(int)$meta['width']||$pic[1]>=(int)$meta['height'])continue;
        $hash=hash_file('sha256',$file);
        if(!$hash)continue;
        $copy=['rel'=>$dir.$name,'hash'=>$hash,'bytes'=>filesize($file)];
        $found[$key]=['copy'=>$copy,'proof'=>sb_care_proof($id,'retired',[$revision,$key,$copy]),'label'=>$disabled[$key]??$key];
    }
    return $found;
}

function sb_cleanup_group(&$job,$key,$label,$count,$bytes,$example){
    $job['groups'][$key]??=['label'=>$label,'count'=>0,'bytes'=>0,'example'=>$example];
    $job['groups'][$key]['count']+=$count;
    $job['groups'][$key]['bytes']+=$bytes;
}

function sb_cleanup_scan(&$job,$until){
    $rules=sb_storage_rules();sb_care_guard($rules[3],'invalid');
    $ids=sb_storage()->cleanupImages($job['cursor'],$job['end'],200);
    if($ids)_prime_post_caches($ids,false,true);
    $rows=[];$files=[];$candidates=[];
    foreach($ids as $id){
        try{$found=sb_cleanup_candidates($id,$rules);}
        catch(\Throwable $error){$found=[];$job['skipped']++;}
        foreach($found as $key=>$item){
            $files[]=[$id,wp_basename($item['copy']['rel'])];
            $candidates[]=[$id,$key,$item];
        }
        $job['checked']++;$job['cursor']=$id;
        if(count($files)>=96||microtime(true)>=$until)break;
    }
    $blocked=sb_storage()->cleanupLinks($files);
    foreach($candidates as $index=>[$id,$key,$item]){
        if(isset($blocked[$index])){$job['protected']++;continue;}
        $copy=$item['copy'];
        sb_cleanup_group($job,$key,$item['label'],1,$copy['bytes'],wp_basename($copy['rel']));
        $rows[$id][$key]=['proof'=>$item['proof'],'bytes'=>$copy['bytes'],'count'=>1];
    }
    if(!$ids||($job['cursor']===end($ids)&&count($ids)<200))$job['stage']='ready';
    return $rows;
}

function sb_cleanup_vault(&$job){
    $prefix=sb_care_key();
    $names=sb_journal_keys($prefix,$job['cursor']);
    wp_prime_option_caches($names);
    $rows=[];
    foreach($names as $name){
        $job['cursor']++;
        $item=get_option($name);$entry=$item['data']??[];
        if(($entry['kind']??'')!=='quarantine')continue;
        $job['checked']++;
        if(!sb_restore_proof_valid($name,$entry,$item['proof']??'')||!current_user_can('edit_post',$entry['id'])
            ||!current_user_can('delete_post',$entry['id'])||empty($entry['plan']['copies'])){$job['skipped']++;continue;}
        $release=sb_care_release_time($entry);
        $group=$release<=$job['started']?'ready':'held';
        $copies=$entry['plan']['copies'];$bytes=array_sum(array_column($copies,'bytes'));
        $key=substr($name,strlen($prefix));
        $rows[$key]=[$group=>['count'=>count($copies),'bytes'=>$bytes,'proof'=>$item['proof']]];
        sb_cleanup_group($job,$group,$group,count($copies),$bytes,$entry['name']);
        if($group==='held'&&$release<($job['release']??PHP_INT_MAX)){
            $job['release']=$release;$job['date']=wp_date('d.m.Y H:i',$release);
        }
    }
    if(count($names)<50)$job['stage']='ready';
    return $rows;
}

function sb_cleanup_change($id,$selected,$job,$rules){
    if($job['source']==='vault'){
        $item=get_option(sb_care_key($id));
        sb_care_guard(($item['data']['kind']??'')==='quarantine'&&($item['proof']??'')===reset($selected)['proof']);
        if($job['mode']==='purge')sb_care_guard(sb_care_purge($id),'write');
        else sb_care_guard(sb_care_undo($id,true),'write');
        return;
    }
    $id=(int)$id;
    sb_care_permission($id);
    wp_cache_delete($id,'post_meta');
    $now=sb_cleanup_candidates($id,$rules,$selected);
    $copies=[];$checks=[];
    foreach($selected as $key=>$review){
        sb_care_guard(isset($now[$key])&&hash_equals($now[$key]['proof'],$review['proof']));
        $copies[$key]=$now[$key]['copy'];
        $checks[]=[$id,wp_basename($copies[$key]['rel'])];
    }
    sb_care_guard($checks&&!sb_storage()->cleanupLinks($checks),'protected');
    $old=sb_care_snapshot($id);$main=sb_care_local($old['rel']);
    sb_care_guard($main&&($hash=hash_file('sha256',$main)));
    $plan=['old'=>$old,'source'=>$old['rel'],'hash'=>$hash,'copies'=>$copies];
    // Even an immediate deletion goes through the verified backup path. A
    // failed last check leaves a journal that the user can restore.
    $key=sb_care_commit_plan($id,'quarantine',wp_basename($main),$plan,$job['days']);
    if($job['mode']==='delete')sb_care_guard(sb_care_purge($key),'write');
}

function sb_cleanup_prefix($job){
    return 'smartbeaver_sb_cleanup_page_'.get_current_user_id().'_'.$job['run'].'_';
}
function sb_cleanup_apply(&$job,$until){
    $rules=$job['source']==='scan'?sb_storage_rules():[];
    $done=0;
    while($job['index']<$job['pages']){
        $rows=get_option(sb_cleanup_prefix($job).$job['index']);
        sb_care_guard(is_array($rows),'read');
        foreach(array_slice($rows,$job['offset'],null,true) as $id=>$row){
            $selected=array_intersect_key($row,$job['selection']);
            if($selected){
                $count=array_sum(array_column($selected,'count'));
                try{
                    sb_cleanup_change($id,$selected,$job,$rules);
                    $job['ok']+=$count;
                    $job['bytes']+=array_sum(array_column($selected,'bytes'));
                }catch(\Throwable $e){
                    $job['skipped']+=$count;
                }
                $job['checked']+=$count;
            }
            $job['offset']++;
            if(++$done>=60||microtime(true)>=$until)return;
        }
        $job['index']++;$job['offset']=0;
    }
    $job['stage']='done';
    if($job['ok'])sb_clear_cache();
}

function sb_cleanup_active($job){
    return in_array($job['stage']??'',['scan','apply'],true);
}
function sb_cleanup_save($key,$job){
    if(!update_option($key,$job,false))sb_care_guard(get_option($key)===$job,'write');
    $args=[get_current_user_id(),$job['run']];
    if(sb_cleanup_active($job)&&!$job['paused']){
        if(!wp_next_scheduled('smartbeaver_sb_cleanup_worker',$args))
            wp_schedule_single_event(time()+30,'smartbeaver_sb_cleanup_worker',$args);
    }else wp_clear_scheduled_hook('smartbeaver_sb_cleanup_worker',$args);
    return $job;
}
function sb_cleanup_control($mode,$data=[]){
    sb_care_permission();
    $name='smartbeaver_sb_cleanup_job_'.get_current_user_id();
    if($mode==='status')return get_option($name,['stage'=>'idle']);
    return sb_care_locked(static function()use($mode,$data,$name){
        $job=get_option($name,[]);
        if($mode==='scan'||$mode==='vault'){
            sb_care_guard(!sb_cleanup_active($job),'busy');
            [$total,$end]=$mode==='scan'?sb_storage()->cleanupStats():[0,0];
            $next=['run'=>wp_generate_password(20,false),'source'=>$mode,'stage'=>'scan','started'=>time(),
                'end'=>$end,'total'=>$total,'cursor'=>0,'checked'=>0,'pages'=>0,'paused'=>false,
                'groups'=>[],'bytes'=>0,'ok'=>0,'skipped'=>0,'protected'=>0];
            sb_cleanup_save($name,$next);
            for($i=0;$i<($job['pages']??0);$i++)delete_option(sb_cleanup_prefix($job).$i);
            return $next;
        }
        sb_care_guard($job&&($data['run']??'')===$job['run']);
        if($mode==='tick'){
            if(!sb_cleanup_active($job)||$job['paused'])return $job;
            $until=microtime(true)+1.5;
            if($job['stage']==='apply')sb_cleanup_apply($job,$until);
            else{
                $rows=$job['source']==='vault'?sb_cleanup_vault($job):sb_cleanup_scan($job,$until);
                if($rows){
                    $page=sb_cleanup_prefix($job).$job['pages']++;
                    if(!update_option($page,$rows,false))sb_care_guard(get_option($page)===$rows,'write');
                }
            }
        }elseif(in_array($mode,['pause','resume','stop'],true)){
            sb_care_guard(sb_cleanup_active($job));
            $job['paused']=$mode==='pause';
            if($mode==='stop'){
                $job['stage']='stopped';
                if($job['ok'])sb_clear_cache();
            }
        }else{
            sb_care_guard($job['stage']==='ready'&&in_array($mode,$job['source']==='scan'?['delete','quarantine']:['purge','restore'],true));
            sb_care_guard(($data['confirm']??'')===$mode,'confirm');
            if($mode==='delete'||$mode==='purge')sb_care_guard(($data['permanent']??'')==='yes','confirm');
            $keys=$data['keys']??null;
            sb_care_guard(is_array($keys)&&$keys&&count($keys)<=count($job['groups']),'invalid');
            $job['selection']=[];$job['total']=0;
            foreach($keys as $k){
                sb_care_guard(is_string($k)&&isset($job['groups'][$k])&&!isset($job['selection'][$k]),'invalid');
                if($mode==='purge')sb_care_guard($k==='ready','protected');
                $job['selection'][$k]=true;
                $job['total']+=$job['groups'][$k]['count'];
            }
            $job['days']=$mode==='quarantine'?($data['days']??30):0;
            if($mode==='quarantine')sb_care_guard(in_array($job['days'],[7,30,90],true),'invalid');
            $job['mode']=$mode;$job['stage']='apply';$job['index']=$job['offset']=$job['checked']=$job['skipped']=0;
        }
        return sb_cleanup_save($name,$job);
    });
}

add_action('smartbeaver_sb_cleanup_worker',static function($user,$run){
    $previous=get_current_user_id();
    try{
        wp_set_current_user((int)$user);
        sb_cleanup_control('tick',['run'=>$run]);
    }catch(\Throwable $error){
        if($error->getMessage()==='busy')wp_schedule_single_event(time()+60,'smartbeaver_sb_cleanup_worker',[$user,$run]);
    }finally{wp_set_current_user($previous);}
},10,2);

add_action('wp_ajax_smartbeaver_sb_cleanup',static function(){
    check_ajax_referer('smartbeaver_sb_cleanup','nonce');
    try{
        $data=[];
        foreach(['run','confirm','permanent'] as $key)$data[$key]=sb_post_text($_POST,$key);
        $data['days']=(int)sb_post_text($_POST,'days','30');
        $data['keys']=json_decode(sb_post_text($_POST,'keys','[]'),true);
        wp_send_json_success(sb_cleanup_control(sb_post_text($_POST,'mode'),$data));
    }catch(\Throwable $e){
        $code=$e->getMessage();
        wp_send_json_error(in_array($code,['busy','changed','protected','confirm','invalid','read','write'],true)?$code:'error',409);
    }
});

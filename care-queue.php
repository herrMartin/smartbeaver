<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_care_state(){
    $job=get_option('sb_care_job_'.get_current_user_id(),[]);
    if(!is_array($job)||!is_string($job['run']??null)||!preg_match('/^[a-zA-Z0-9]{20}$/D',$job['run'])
        ||!in_array($job['stage']??'',['scan','disk','apply','done','finished'],true)
        ||!is_array($job['system']??null)||!is_array($job['folders']??null)||!is_array($job['pending']??[]))return [];
    foreach(['chunks','inflight','cursor','offset','count','limit','max'] as $field)if(!is_int($job[$field]??null)||$job[$field]<0)return [];
    if($job['stage']==='apply'&&(!is_string($job['batch']??null)||!is_array($job['kinds']??null)||!is_int($job['index']??null)||!is_int($job['position']??null)))return [];
    return $job;
}
function sb_care_save(&$job){
    $name='sb_care_job_'.get_current_user_id();
    $job['at']=time();
    if(!update_option($name,$job,false))sb_care_guard(get_option($name)===$job,'write');
}
function sb_care_prefix($job){
    return 'sb_care_rows_'.get_current_user_id().'_'.$job['run'].'_';
}
function sb_care_chunk($job,$index){
    sb_care_permission();
    sb_care_guard($index>=0&&$index<$job['chunks']);
    $rows=get_option(sb_care_prefix($job).$index);
    sb_care_guard(is_array($rows),'read');
    return $rows;
}
function sb_care_schedule($job,$seconds=60){
    $args=[get_current_user_id(),$job['run']];
    if(!$job['paused']&&in_array($job['stage'],['scan','disk','apply'],true)&&!wp_next_scheduled('sb_care_worker',$args))
        wp_schedule_single_event(time()+$seconds,'sb_care_worker',$args);
}
// The database lease serializes control operations with cron and polling across browsers.
function sb_care_locked($callback){
    global $wpdb;
    sb_care_permission();
    $key='sb_care_lease';$stamp=time().'-'.wp_generate_password(14,false);
    $prior=get_option($key);
    if($prior&&is_string($prior)&&(int)$prior<time()-max(300,(int)ini_get('max_execution_time')+60)){
        $wpdb->delete($wpdb->options,['option_name'=>$key,'option_value'=>$prior]);
        wp_cache_delete($key,'options');
    }
    sb_care_guard(add_option($key,$stamp,'',false),'busy');
    try{return $callback();}
    finally{
        $wpdb->delete($wpdb->options,['option_name'=>$key,'option_value'=>$stamp]);
        wp_cache_delete($key,'options');
    }
}
function sb_care_start($restoreSizes=false,$fixTypes=false){
    return sb_care_locked(static function()use($restoreSizes,$fixTypes){
        global $wpdb;
        $last=sb_care_state();
        sb_care_guard(($last['stage']??'')!=='apply','busy');
        $system=sb_care_system();
        $job=['run'=>wp_generate_password(20,false),'stage'=>'scan','chunks'=>0,'cursor'=>0,'count'=>0,'files'=>0,
            'limit'=>12,'offset'=>0,'folders'=>[''],'paused'=>false,'system'=>$system,'ok'=>0,'skipped'=>0,'worked'=>0,
            'restoreSizes'=>$restoreSizes===true,'fixTypes'=>$fixTypes===true,
            'max'=>(int)$wpdb->get_var("SELECT MAX(ID) FROM {$wpdb->posts}"),'inflight'=>0];
        sb_care_guard(!$wpdb->last_error,'read');
        sb_care_save($job);sb_care_schedule($job,15);
        $ticket=$system['lightbox']['ticket']??'';
        if($ticket!==''&&empty($system['lightbox']['backupError'])&&sb_care_lightbox_auto()){
            try{$job['system']['lightbox']=sb_care_lightbox_change('fix',$ticket);}
            catch(\Throwable $error){$job['system']['lightbox']=sb_care_lightbox()+['autoError'=>true];}
            sb_care_save($job);
        }
        if($last){
            wp_clear_scheduled_hook('sb_care_worker',[get_current_user_id(),$last['run']]);
            // Only temporary report pages. Separate rollback journals survive subsequent checks.
            $prefix=sb_care_prefix($last);
            $wpdb->query($wpdb->prepare("DELETE FROM %i WHERE option_name LIKE %s",$wpdb->options,$wpdb->esc_like($prefix).'%'));
        }
        return $job;
    });
}
function sb_care_control($mode,$run,$kinds=[]){
    return sb_care_locked(static function()use($mode,$run,$kinds){
        $job=sb_care_state();sb_care_guard($job&&$run===$job['run']);
        if($mode==='apply'){
            sb_care_guard($job['stage']==='done');
            $job['kinds']=array_values(array_intersect(['mime','sizes','metadata','rebuild','preview','webp'],$kinds));
            if(in_array('webp',$job['kinds'],true))sb_care_guard($job['system']['private']&&$job['system']['webp'],'backup');
            sb_care_guard($job['kinds']);
            $job['stage']='apply';$job['index']=$job['position']=0;
            $job['batch']=wp_generate_password(20,false);
        }elseif($mode==='stop'&&$job['stage']==='apply'){
            $job['stage']='finished';$job['paused']=false;sb_health_recent($job['batch']);sb_clear_cache();
        }else{
            sb_care_guard(in_array($mode,['pause','resume'],true)&&in_array($job['stage'],['scan','disk','apply'],true));
            $job['paused']=$mode==='pause';
        }
        sb_care_save($job);sb_care_schedule($job,15);
        return $job;
    });
}
function sb_care_do_row($row,$job){
    $id=$row['id'];$kinds=$job['kinds'];$result=[];
    if(!empty($row['optimizerType'])&&in_array('mime',$kinds,true)){
        return ['fixed'=>'mime','undo'=>sb_photo_fix_type($id,$row,sb_photo_stamp($id))];
    }
    foreach(['sizes','metadata','rebuild'] as $kind){
        if(!empty($row['actions'][$kind])&&in_array($kind,$kinds,true)){
            $result['undo']=sb_care_apply($id,$kind,$row['actions'][$kind]);
            $result['fixed']=$kind;
            $row=sb_care_media($id);
            if(!empty($row['findings']))$result['review']=true;
            if($kind==='sizes')return $result;
            break;
        }
    }
    $convert=in_array('webp',$kinds,true)&&!empty($row['webp']);
    $preview=in_array('preview',$kinds,true)&&!empty($row['width']);
    if(($convert||$preview)&&!empty($row['ticket'])){
        try{
            $quality=$job['system']['quality'];
            sb_care_guard(!$convert||$quality===(int)get_option('ps_webp_quality',82));
            $free=function_exists('disk_free_space')?@disk_free_space(wp_get_upload_dir()['basedir']):false;
            sb_care_guard($free===false||$free>33554432+3*$row['bytes'],'space');
            $out=sb_health_apply($id,$job['batch'],$row['ticket'],$convert,$preview,$quality);
            $result+=$out;
            if(($out['converted']||$out['preview'])&&!sb_media_complete($id))$result['review']=true;
        }catch(\Throwable $error){
            $result['problem']=in_array($error->getMessage(),['space','backup','changed','busy','shared','editor','write','ambiguous'],true)?$error->getMessage():'review';
        }
    }
    return $result;
}
function sb_care_apply_tick(&$job,$until){
    for($i=0;$i<30&&$job['index']<$job['chunks']&&microtime(true)<$until;$i++){
        $key=sb_care_prefix($job).$job['index'];$chunk=sb_care_chunk($job,$job['index']);
        if(!isset($chunk[$job['position']])){$job['index']++;$job['position']=0;continue;}
        $pos=$job['position'];$row=$chunk[$pos];
        if($row['type']==='media'&&empty($row['result'])&&(!empty($row['ticket'])||!empty($row['actions']))){
            if($job['inflight']){
                // A lost response is never permission to repeat a write.
                $result=['problem'=>'review'];
            }else{
                $job['inflight']=$row['id'];sb_care_save($job);
                try{$result=sb_care_do_row($row,$job);}
                catch(\Throwable $e){$result=['problem'=>'changed'];}
            }
            if($result){
                $chunk[$pos]['result']=$result;
                sb_care_guard(update_option($key,$chunk,false),'write');
                if(!empty($result['problem'])||!empty($result['review']))$job['skipped']++;
                else $job['ok']++;
            }
        }
        $job['position']++;$job['inflight']=0;$job['worked']++;
        sb_care_save($job);
    }
    if($job['index']>=$job['chunks']){
        $job['stage']='finished';delete_transient('ps_webp_active_'.$job['batch']);
        sb_health_recent($job['batch']);sb_clear_cache();
    }
}
function sb_care_tick($user,$run){
    sb_care_guard($user===get_current_user_id(),'protected');
    return sb_care_locked(static function()use($run){
        global $wpdb;
        $job=sb_care_state();sb_care_guard($job&&$run===$job['run']);
        if($job['paused']||in_array($job['stage'],['done','finished'],true))return $job;
        sb_care_schedule($job);
        $start=microtime(true);$until=$start+min(3,max(1,((int)ini_get('max_execution_time')?:30)/4));
        $rows=$job['pending']??[];
        unset($job['pending']);
        if($job['stage']==='apply'){
            sb_care_apply_tick($job,$until);
        }elseif($job['stage']==='scan'){
            if($job['inflight']){
                $rows[]=['id'=>$job['inflight'],'type'=>'failed','findings'=>['partial'],'name'=>'#'.$job['inflight']];
                $job['cursor']=$job['inflight'];$job['inflight']=0;$job['limit']=1;
            }
            $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM %i WHERE ID>%d AND ID<=%d AND post_type NOT IN ('revision','customize_changeset','oembed_cache') AND post_status NOT IN ('auto-draft','trash') ORDER BY ID LIMIT %d",
                $wpdb->posts,$job['cursor'],$job['max'],$job['limit']));
            sb_care_guard(!$wpdb->last_error,'read');
            $rules=sb_storage_rules();
            foreach($ids as $id){
                $id=(int)$id;
                if(microtime(true)>=$until)break;
                $job['inflight']=$id;$job['pending']=$rows;sb_care_save($job);unset($job['pending']);
                try{
                    if(current_user_can('edit_post',$id)){
                        if(get_post_type($id)==='attachment'){
                            $mime=(string)get_post_mime_type($id);
                            $rel=get_post_meta($id,'_wp_attached_file',true);
                            if(in_array($mime,['image/png','image/jpeg','image/webp','image/gif','image/avif'],true)||sb_care_relative($rel)){
                                $plans=[];$row=sb_care_media($id,$plans,$rules);
                                if(($job['fixTypes']??false)===true&&!empty($row['optimizerType'])){
                                    $from=$row['optimizerType'];
                                    try{
                                        sb_photo_fix_type($id,$row,sb_photo_stamp($id));
                                        $plans=[];$row=sb_care_media($id,$plans,$rules);
                                        $row['correctedType']=$from.' → '.get_post_mime_type($id);
                                    }catch(\Throwable $error){
                                        unset($row['optimizerType'],$row['actions']['mime']);
                                        $row['findings'][]=in_array($error->getMessage(),['changed','busy','shared','ambiguous','memory'],true)?$error->getMessage():'review';
                                    }
                                }
                                if(($job['restoreSizes']??false)===true&&!empty($row['actions']['sizes'])){
                                    $corrected=$row['correctedType']??'';
                                    $row=sb_care_sizes_auto($row,$rules);
                                    if($corrected)$row['correctedType']=$corrected;
                                }
                                $rows[]=$row;
                            }
                        }else{
                            $row=sb_care_refs($id);
                            if($row['links']||$row['findings']||isset($row['names'])||isset($row['guest']))$rows[]=$row;
                        }
                    }
                }catch(\Throwable $e){$rows[]=['type'=>'failed','id'=>$id,'name'=>'#'.$id,'findings'=>['partial']];}
                $job['cursor']=$id;$job['count']++;$job['inflight']=0;
            }
            if(!$ids)$job['stage']='disk';
            $job['limit']=microtime(true)-$start>1.5?max(1,(int)floor($job['limit']/2)):min(32,$job['limit']+2);
        }else $rows=sb_care_walk($job,$until);
        if($rows){
            $key=sb_care_prefix($job).$job['chunks'];
            sb_care_guard(update_option($key,$rows,false)||get_option($key)===$rows,'write');
            $job['chunks']++;
        }
        sb_care_save($job);return $job;
    });
}
add_action('sb_care_worker',static function($user,$run){
    $prior=get_current_user_id();
    try{
        wp_set_current_user((int)$user);
        if(!current_user_can('manage_options')||!current_user_can('upload_files'))return;
        $job=sb_care_state();
        if(!$job||$job['run']!==$run||$job['paused'])return;
        sb_care_tick((int)$user,$run);
    }catch(\Throwable $e){
        if($e->getMessage()==='busy')wp_schedule_single_event(time()+90,'sb_care_worker',[$user,$run]);
    }finally{wp_set_current_user($prior);}
},10,2);

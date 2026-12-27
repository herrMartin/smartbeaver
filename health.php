<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_health_page($id){
    if(!$id||!current_user_can('edit_post',$id)||!in_array(get_post_type($id),['page','post'],true)
        ||!in_array(get_post_status($id),['draft','publish','private','future','pending'],true))throw new \RuntimeException('scope');
    $html=sb_webp_links((string)get_post_field('post_content',$id,'raw'));
    $ids=[(int)get_post_thumbnail_id($id)];
    $role=role($id);
    if($role)$ids=array_merge($ids,gallery_ids($role));
    $paths=[];$tags=new \WP_HTML_Tag_Processor($html);
    while($tags->next_tag('IMG')){
        if(preg_match('/(?:^|\s)wp-image-(\d+)(?:\s|$)/',(string)$tags->get_attribute('class'),$m))$ids[]=(int)$m[1];
        $path=sb_resp_path($tags->get_attribute('src'));
        if($path)$paths[]=$path;
    }
    $lookup=sb_resp_lookup($paths);
    foreach($paths as $path)if(!empty($lookup[$path]))$ids[]=$lookup[$path];
    if(preg_match_all('/\[gallery\b[^\]]*\bids=["\']([\d, ]+)["\']/i',$html,$matches)){
        foreach($matches[1] as $list)$ids=array_merge($ids,array_map('intval',explode(',',$list)));
    }
    if(preg_match_all('/<!-- wp:(?:image|cover|media-text|gallery)\s+(\{.*?\})\s*\/?-->/s',$html,$blocks)){
        foreach($blocks[1] as $json){
            $a=json_decode($json,true);
            if(!is_array($a))continue;
            foreach(['id','mediaId'] as $field)if(is_numeric($a[$field]??null))$ids[]=(int)$a[$field];
            foreach((array)($a['ids']??[]) as $media)if(is_numeric($media))$ids[]=(int)$media;
        }
    }
    return array_values(array_unique(array_filter($ids,static fn($i)=>$i>0)));
}
function sb_health_start($scope){
    $page=0;
    $site=['cache'=>defined('WP_CACHE')&&WP_CACHE&&is_file(WP_CONTENT_DIR.'/advanced-cache.php'),'empty'=>0,'pairs'=>0];
    if($scope==='library'){
        $ids=get_posts(['post_type'=>'attachment','post_mime_type'=>'image','post_status'=>'inherit','numberposts'=>-1,'fields'=>'ids','orderby'=>'ID','order'=>'ASC','suppress_filters'=>false]);
        $groups=sb_gallery_snapshot();
        $ids=array_merge($ids,...array_values($groups));
        foreach(series_keys() as $key){
            $assigned=pages()[$key]??0;
            if($assigned&&current_user_can('edit_post',$assigned)&&get_post_status($assigned)==='publish'&&empty($groups[$key]))$site['empty']++;
        }
    }elseif($scope==='home'){
        $page=(int)(pages()['home']??get_option('page_on_front'));
        $ids=gallery_ids('home');
        if($page&&current_user_can('edit_post',$page))$ids=array_merge($ids,sb_health_page($page));
        if(!$page||$page===(int)get_option('page_on_front'))$ids=array_merge($ids,sb_resp_home_ids());
    }elseif(preg_match('/^page-(\d+)$/D',$scope,$match)){
        $page=(int)$match[1];$ids=sb_health_page($page);
    }else throw new \RuntimeException('scope');
    if(in_array($scope,['home','library'],true)){
        foreach(sb_picture_pairs() as $pair){
            if(empty($pair['left'])||empty($pair['right']))$site['pairs']++;
            foreach(['left','right'] as $side)if(!empty($pair[$side]))$ids[]=(int)$pair[$side];
        }
    }
    $heights=array_keys(array_filter(sb_heights()));sort($heights,SORT_NUMERIC);$pairs=[];
    for($i=1;$i<count($heights);$i++)if($heights[$i]<=$heights[$i-1]*1.05)$pairs[]=[$heights[$i-1],$heights[$i]];
    return ['ids'=>array_values(array_unique(array_filter(array_map('intval',$ids)))),'batch'=>wp_generate_password(20,false),
        'page'=>$page,'pairs'=>$pairs,'site'=>$site,'private'=>(bool)sb_webp_root(),'encoder'=>wp_image_editor_supports(['mime_type'=>'image/webp']),
        'quality'=>max(1,min(100,(int)get_option('smartbeaver_ps_webp_quality',82)))];
}
function sb_health_bytes($record){
    $bytes=0;
    foreach($record['files'] as $path=>$kind)if($local=sb_local_path($path))$bytes+=(int)@filesize($local);
    return $bytes;
}
function sb_health_width($id,$record){
    $meta=$record['meta'];
    $width=(int)($meta['width']??0);
    if($width<600)return 0;
    $want=$width>=960?768:480;
    foreach($meta['sizes']??[] as $size){
        $w=(int)($size['width']??0);$h=(int)($size['height']??0);
        if($w<$want*.82||$w>$want*1.22||!sb_ratio_ok($meta,$w,$h))continue;
        $real=sb_local_path(dirname($record['main']).'/'.$size['file']);
        if($real&&array_slice(wp_getimagesize($real)?:[],0,2)===[$w,$h])return 0;
    }
    if(isset($meta['sizes']['smartbeaver-preview-'.$want]))return 0;
    return sb_resp_plan($id,(string)$want)?$want:0;
}
function sb_health_row($id,$rules=null){
    $row=['id'=>$id,'name'=>'#'.$id,'problem'=>'protected','webp'=>'','width'=>0,'bytes'=>0,'legacy'=>0,'ticket'=>'','actions'=>[]];
    if(get_post_type($id)!=='attachment'||get_post_field('post_status',$id,'raw')!=='inherit'||!current_user_can('edit_post',$id))return $row;
    try{
        $record=sb_media_record($id);
        $mime=get_post_mime_type($id);
        $row['name']=wp_basename($record['main'])?:'#'.$id;
        $row['bytes']=sb_health_bytes($record);
        $row['problem']='';
        $alt=get_post_meta($id,'_wp_attachment_image_alt',true);
        $row['alt']=!is_string($alt)||trim($alt)==='';
        $rules??=sb_storage_rules();
        foreach($record['aliases'] as $file=>$keys){
            if(count($keys)!==1||isset($record['backups'][$file]))continue;
            $key=$keys[0];
            if(isset($rules[2][$key])||$key==='smartbeaver-2880')continue;
            if(isset($rules[0][$key])||!isset($rules[1][$key])){
                $file=sb_local_path(dirname($record['main']).'/'.$file);
                if($file){
                    $bytes=(int)@filesize($file);
                    $row['legacy']+=$bytes;
                    $row['legacySizes'][$key]=($row['legacySizes'][$key]??0)+$bytes;
                }
            }
        }
        if(!current_user_can('delete_post',$id)){$row['problem']='protected';return $row;}
        if(in_array($mime,['image/jpeg','image/png'],true)){
            $check=sb_webp_inspect($id);
            if(isset($check['repair'])){
                $row['webp']='repair';$row['actions']=$check['repair']['actions'];
                $row['fix']=array_unique(array_column($row['actions'],'kind'))===['dimensions'];
            }elseif(isset($check['error'])){
                $row['problem']=$check['error'];$row['file']=$check['file']??'';return $row;
            }else $row['webp']='convert';
        }elseif(!sb_media_complete($id)){
            $row['problem']=$record['issues']?'metadata':'missing';return $row;
        }
        if($row['webp']!=='repair')$row['width']=sb_health_width($id,$record);
        if($row['webp']||$row['width']){
            $hashes=[];
            foreach($record['files'] as $path=>$kind){
                $file=sb_local_path($path);
                if(!$file&&$kind==='variants'&&$row['webp']==='repair'){$hashes[$path]=null;continue;}
                if(!$file||!($hashes[$path]=hash_file('sha256',$file)))throw new \RuntimeException('read');
            }
            $row['ticket']=wp_hash(serialize(['health',get_current_user_id(),get_current_blog_id(),$id,sb_restore_state($id),$hashes,$row['width'],$row['webp'],$check['repair']['ticket']??'']));
        }
    }catch(\Throwable $error){$row['problem']='metadata';$row['webp']='';$row['fix']=false;$row['width']=0;$row['ticket']='';}
    return $row;
}
function sb_health_dimensions($id,$batch){
    $record=sb_media_record($id);
    $plan=sb_webp_repair_plan($id,$record);
    if(!$plan||array_unique(array_column($plan['actions'],'kind'))!==['dimensions'])throw new \RuntimeException('changed');
    $old=sb_restore_state($id);$next=$old;
    $hashes=[];
    foreach($plan['hashes'] as $path=>$hash)$hashes[wp_basename($path)]=$hash;
    foreach($plan['actions'] as $action){
        $file=$action['file'];
        foreach(['width','height'] as $axis){
            if($file===wp_basename($record['main']))$next['meta'][$axis]=$action[$axis];
            foreach($record['aliases'][$file]??[] as $alias)$next['meta']['sizes'][$alias][$axis]=$action[$axis];
        }
    }
    sb_restore_save($batch,$id,['old'=>$old,'next'=>$next,'originals'=>[],'generated'=>[],'links'=>[],'retained'=>$hashes]);
    if(!update_post_meta($id,'_wp_attachment_metadata',wp_slash($next['meta']),$old['meta'])){
        delete_option(sb_restore_key($batch,$id));
        throw new \RuntimeException('changed');
    }
}
function sb_health_apply($id,$batch,$ticket,$convert,$preview,$quality,$fix=false){
    $row=sb_health_row($id);
    if(!$row['ticket']||!hash_equals($row['ticket'],$ticket)||sb_restore_read($batch,$id))throw new \RuntimeException('changed');
    $out=['id'=>$id,'before'=>$row['bytes'],'converted'=>false,'preview'=>false,'kept'=>false,'backup'=>0,'repair'=>false];
    if($convert&&$row['webp']){
        if(!sb_webp_root())throw new \RuntimeException('backup');
        $plan=$row['webp']==='repair'?sb_webp_inspect($id)['repair']['ticket']??'':'';
        if($row['webp']==='repair'&&!$plan)throw new \RuntimeException('changed');
        set_transient('smartbeaver_ps_webp_active_'.$batch,1,2*MINUTE_IN_SECONDS);
        $result=sb_webp_convert($id,$quality,$batch,$plan,true);
        $out['kept']=!empty($result['kept']);
        $out['converted']=!$out['kept'];
        if($out['converted']){
            $out['backup']=$result['before'];$out['repair']=$row['webp']==='repair';
            if(!empty($result['left']))$out['left']=$result['left'];
        }
    }
    if($fix&&!empty($row['fix'])&&!$out['converted']){
        sb_health_dimensions($id,$batch);
        $out['repair']=true;
    }
    if($preview&&$row['width']){
        try{
            $width=(string)$row['width'];
            $prior=sb_restore_state($id);
            $plan=sb_resp_plan($id,$width);
            if(!$plan||isset($prior['meta']['sizes']['smartbeaver-preview-'.$width]))throw new \RuntimeException('changed');
            $made=sb_resp_make($id,$plan['token'],$width);
            if(is_wp_error($made)||!$made)throw new \RuntimeException('write');
            sb_restore_preview($batch,$id,$prior,$width);
            $out['preview']=true;
        }catch(\Throwable $error){$out['problem']='preview';}
    }
    clearstatcache();
    $out['after']=sb_health_bytes(sb_media_record($id));
    if(!empty($out['left']))$out['after']+=$result['leftBytes'];
    return $out;
}
function sb_health_probe($id){
    if($id&&(!current_user_can('edit_post',$id)||get_post_status($id)!=='publish'||!in_array(get_post_type($id),['post','page'],true)||get_post_field('post_password',$id)))throw new \RuntimeException('scope');
    $url=$id?get_permalink($id):home_url('/');
    if(!$url||!sb_render_local($url))throw new \RuntimeException('scope');
    $key=wp_generate_password(24,false,false);
    set_transient('smartbeaver_sb_rt_'.get_current_user_id().'_'.$key,['id'=>$id,'options'=>sb_render_options(),'key'=>$key,'live'=>true],5*MINUTE_IN_SECONDS);
    return ['url'=>add_query_arg('smartbeaver_sb_render_test',$key.'-on',$url)];
}
function sb_health_recent($batch=''){
    $user=get_current_user_id();
    $key='smartbeaver_sb_health_history_'.get_current_blog_id();
    $recent=get_user_meta($user,$key,true);
    if(!is_array($recent))$recent=[];
    if($batch!==''){
        $count=count(sb_restore_ids($batch));
        if($count)$recent=[$batch=>['batch'=>$batch,'count'=>$count,'date'=>wp_date('d.m.Y H:i')]]+$recent;
        else{
            unset($recent[$batch]);
            delete_option('smartbeaver_sb_restore_batch_'.$batch);
        }
        update_user_meta($user,$key,array_slice($recent,0,20,true));
    }
    return array_values(array_filter($recent,static fn($r)=>is_array($r)&&is_string($r['batch']??null)&&preg_match('/^[a-zA-Z0-9]{20}$/D',$r['batch'])&&is_numeric($r['count']??null)&&is_string($r['date']??null)));
}
add_action('wp_ajax_smartbeaver_sb_health',static function(){
    check_ajax_referer('smartbeaver_sb_health','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('protected',403);
    $mode=sb_post_text($_POST,'mode');$batch=sb_post_text($_POST,'batch');$id=absint($_POST['id']??0);
    try{
        if($mode==='start')$data=sb_health_start(sb_post_text($_POST,'scope'));
        elseif($mode==='probe')$data=sb_health_probe($id);
        elseif($mode==='recent')$data=['batches'=>sb_health_recent()];
        elseif($mode==='scan'){
            $raw=sb_post_text($_POST,'ids');
            if(!preg_match('/^[1-9]\d*(?:,[1-9]\d*){0,14}$/D',$raw))throw new \RuntimeException('invalid');
            $ids=array_map('intval',explode(',',$raw));$rows=[];
            _prime_post_caches($ids,false,true);
            $rules=sb_storage_rules();
            foreach($ids as $key)$rows[]=sb_health_row($key,$rules);
            $data=['rows'=>$rows];
        }else{
            sb_restore_key($batch,1);
            $receipt='smartbeaver_sb_receipt_'.get_current_user_id().'_'.$batch;
            if($mode==='history')$data=['ids'=>sb_restore_ids($batch)];
            elseif($mode==='receipt'){
                $saved=get_transient($receipt);
                $data=['result'=>is_array($saved)&&$saved['id']===$id?$saved:null];
            }elseif($mode==='finish'){
                delete_transient('smartbeaver_ps_webp_active_'.$batch);
                sb_clear_cache();$data=['batches'=>sb_health_recent($batch),'backup'=>sb_webp_backup_row($batch)];
            }elseif($mode==='apply'&&$id&&sb_post_text($_POST,'confirm')==='apply'){
                if(!empty($_POST['webp'])&&isset($_POST['quality'])&&(int)$_POST['quality']!==max(1,min(100,(int)get_option('smartbeaver_ps_webp_quality',82))))throw new \RuntimeException('changed');
                $data=sb_health_apply($id,$batch,sb_post_text($_POST,'ticket'),!empty($_POST['webp']),!empty($_POST['preview']),max(1,min(100,(int)get_option('smartbeaver_ps_webp_quality',82))),!empty($_POST['fix']));
                set_transient($receipt,$data,DAY_IN_SECONDS);
            }elseif($mode==='undo'&&$id&&sb_post_text($_POST,'confirm')==='restore'){
                $data=['id'=>$id]+sb_restore_apply($batch,$id);
                set_transient($receipt,$data,DAY_IN_SECONDS);
            }else throw new \RuntimeException('invalid');
        }
    }catch(\Throwable $e){
        $reason=$e instanceof \RuntimeException?$e->getMessage():'error';
        wp_send_json_error(in_array($reason,['invalid','scope','shared','protected','ambiguous','changed','links','busy','conflict','backup','color_profile','write','encode','editor'],true)?$reason:'error',409);
    }
    wp_send_json_success($data);
});
require_once __DIR__.'/health-panel.php';
require_once __DIR__.'/care-media.php';
require_once __DIR__.'/care-sizes.php';
require_once __DIR__.'/care-refs.php';
require_once __DIR__.'/care-repair.php';
require_once __DIR__.'/cleanup.php';
require_once __DIR__.'/care-system.php';
require_once __DIR__.'/care-lightbox.php';
require_once __DIR__.'/care-queue.php';
require_once __DIR__.'/care-admin.php';

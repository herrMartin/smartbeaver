<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Retry only the local encoder. Never replay a committed conversion or weaken colour checks.
function sb_care_encode($path,$quality,$maxHeight=0,$short=false){
    $mime=sb_conversion_mime($path);
    if(!$short){
        try{return sb_webp_encode($path,$quality,$maxHeight,$mime);}
        catch(\Throwable $error){
            if(!in_array($error->getMessage(),['editor','encode','write','resize','rotation'],true))throw $error;
        }
    }
    $source=sb_local_path($path);
    sb_care_guard($source&&sb_care_fits(sb_care_picture($source)),'memory');
    $temp=dirname($source).'/sb-retry-'.wp_generate_password(14,false).($mime==='image/png'?'.png':'.jpg');
    $digest=hash_file('sha256',$source);
    sb_care_copy($source,$temp,$digest);
    try{return sb_webp_encode($temp,$quality,$maxHeight,$mime);}
    finally{if(is_file($temp)&&!is_link($temp)&&hash_file('sha256',$temp)===$digest)wp_delete_file($temp);}
}
function sb_care_gallery_check(){
    $out=['missing'=>0,'empty'=>0,'pairs'=>0,'heights'=>[],'partial'=>false];
    try{
        $groups=sb_gallery_snapshot();$ids=[];$pages=pages();
        foreach(series_keys() as $key){
            $id=$pages[$key]??0;
            if(is_numeric($id)&&$id&&current_user_can('edit_post',(int)$id)&&get_post_status((int)$id)==='publish'&&empty($groups[$key]))$out['empty']++;
        }
        foreach($groups as $values)foreach((array)$values as $id)if(is_numeric($id)&&$id>0)$ids[(int)$id]=true;
        foreach(sb_picture_pairs() as $pair){
            if(!is_array($pair)||empty($pair['left'])||empty($pair['right']))$out['pairs']++;
            foreach(['left','right'] as $side)if(is_numeric($pair[$side]??null))$ids[(int)$pair[$side]]=true;
        }
        global $wpdb;
        foreach(array_chunk(array_keys($ids),250) as $chunk){
            $valid=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i WHERE post_type='attachment' AND post_status='inherit' AND ID IN (".implode(',',array_fill(0,count($chunk),'%d')).")",$wpdb->posts,...$chunk));
            if($wpdb->last_error)$out['partial']=true;else $out['missing']+=count($chunk)-(int)$valid;
        }
        $heights=array_keys(array_filter(sb_heights()));sort($heights,SORT_NUMERIC);
        for($i=1;$i<count($heights);$i++)if($heights[$i]<=$heights[$i-1]*1.05)$out['heights'][]=$heights[$i-1].' / '.$heights[$i].' px';
    }catch(\Throwable $error){$out['partial']=true;}
    return $out;
}
function sb_care_system(){
    global $wpdb;
    $dir=wp_get_upload_dir()['basedir'];
    $free=function_exists('disk_free_space')?@disk_free_space($dir):false;
    $plugins=['cache'=>[],'images'=>[],'lazy'=>[]];
    $chain=function_exists(__NAMESPACE__.'\\sb_cache_plan')?sb_cache_plan():null;
    foreach((array)get_option('active_plugins',[]) as $plugin){
        if(!is_string($plugin))continue;
        foreach(['cache'=>'cache|rocket|litespeed','images'=>'imagify|ewww|shortpixel|smush|optimole|webp|converter-for-media','lazy'=>'lazy[-_]?load|a3-lazy|autoptimize'] as $group=>$re)
            if(preg_match('~'.$re.'~i',$plugin))$plugins[$group][]=basename(dirname($plugin));
    }
    $steps=[];
    if($chain){
        $plugins['cache']=array_values($chain['local']);
        if(in_array($chain['redis'],['prefix','database'],true))$steps[]='Redis Object Cache';
        $steps=array_merge($steps,$plugins['cache']);
        if($chain['cdn'])$steps[]='BunnyCDN';
    }
    $cron=_get_cron_array();$late=0;$unbound=0;
    foreach((array)$cron as $at=>$events)if(is_array($events))foreach($events as $hook=>$jobs){
        if((int)$at<time()-DAY_IN_SECONDS)$late++;
        if(!has_action($hook))$unbound++;
    }
    $large=$wpdb->get_results("SELECT option_name,LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on') AND LENGTH(option_value)>100000 ORDER BY bytes DESC LIMIT 10",ARRAY_A);
    $counts=[
        'revisions'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='revision'"),
        'orphanMeta'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.ID IS NULL"),
        'expired'=>(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i WHERE option_name LIKE %s AND CAST(option_value AS SIGNED) BETWEEN 1 AND %d",$wpdb->options,$wpdb->esc_like('_transient_timeout_').'%',time())),
        'autoload'=>(int)$wpdb->get_var("SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on')"),
        'late'=>$late,'unbound'=>$unbound
    ];
    $siteLinks=[];
    foreach(['widget_media_image','widget_text','widget_custom_html','widget_block','theme_mods_'.get_stylesheet()] as $option){
        $value=wp_json_encode(get_option($option,[]));
        if(!is_string($value)||strlen($value)>2000000)continue;
        foreach(sb_care_urls($value) as $url){
            $path=wp_parse_url($url,PHP_URL_PATH);$loc=wp_parse_url(trailingslashit(wp_get_upload_dir()['baseurl']),PHP_URL_PATH);
            if(!$loc||!is_string($path)||!str_starts_with($path,$loc))continue;
            if(!sb_care_candidate(substr($path,strlen($loc)))||wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(wp_get_upload_dir()['baseurl'],PHP_URL_HOST))
                $siteLinks[]=$option.' · '.wp_basename($path);
        }
    }
    foreach(['Logo'=>get_theme_mod('custom_logo'),'Icon'=>get_option('site_icon')] as $name=>$id)if(is_numeric($id)&&$id&&!sb_media_displayable((int)$id))$siteLinks[]=$name.' #'.(int)$id;
    return ['gallery'=>sb_care_gallery_check(),'memory'=>ini_get('memory_limit'),'seconds'=>(int)ini_get('max_execution_time'),'free'=>$free,'writable'=>wp_is_writable($dir),
        'private'=>(bool)sb_webp_root(),'webp'=>wp_image_editor_supports(['mime_type'=>'image/webp']),
        'engines'=>array_values(array_filter([extension_loaded('gd')?'GD':'',class_exists('Imagick')?'Imagick':''])),
        'formats'=>array_values(array_filter(['jpeg','webp','avif','png'],static fn($ext)=>wp_image_editor_supports(['mime_type'=>'image/'.$ext]))),
        'plugins'=>$plugins,'optimizers'=>sb_image_optimizers(),'lightbox'=>sb_care_lightbox(),'counts'=>$counts,'large'=>$large,'links'=>array_slice($siteLinks,0,50),
        'cron'=>!defined('DISABLE_WP_CRON')||!DISABLE_WP_CRON,
        'quality'=>max(1,min(100,(int)get_option('ps_webp_quality',82))),
        'cacheSteps'=>$steps,'cacheReview'=>$chain&&($chain['manual']||in_array($chain['redis'],['cluster','disconnected'],true)||in_array($chain['bunny']['state'],['manual','setup'],true)),
        'cache'=>defined('WP_CACHE')&&WP_CACHE&&is_file(WP_CONTENT_DIR.'/advanced-cache.php')];
}
function sb_care_disk($rel){
    global $wpdb;
    if(!($path=sb_care_local($rel)))return [];
    $name=wp_basename($rel);
    $ids=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT post_id FROM %i WHERE meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes') AND meta_value LIKE %s LIMIT 51",$wpdb->postmeta,'%'.$wpdb->esc_like($name).'%'));
    if($wpdb->last_error||count($ids)>50)return ['type'=>'disk','name'=>$rel,'findings'=>['ambiguous']];
    foreach($ids as $id){
        $record=sb_media_record($id);
        if(isset($record['files'][wp_normalize_path($path)]))return [];
        if($record['unknownPaths'])return ['type'=>'disk','name'=>$rel,'findings'=>['ambiguous']];
    }
    $size=filesize($path);
    $info=sb_care_picture($path);
    $category=!$info?'damaged':(preg_match('/-\d+x\d+\.\w+$/D',$name)?'straySize':(str_starts_with($name,'sb-')?'temporary':'unlisted'));
    $row=['name'=>$rel,'type'=>'disk','orphan'=>true,'findings'=>[$category],'bytes'=>$size,'hash'=>$info?hash_file('sha256',$path):'',
        'used'=>sb_restore_referenced($path,0),'pixels'=>$info?[$info[0],$info[1]]:[]];
    if($info&&$category==='unlisted'&&wp_check_filetype($rel)['type']===$info['mime']&&sb_care_fits($info))
        $row['import']=sb_care_proof(0,'import',[$rel,$row['hash']]);
    return $row;
}
// Scan only the uploads root and standard date folders. Ignore hidden and arbitrary plugin directories.
function sb_care_walk(&$job,$until){
    $rows=[];$root=wp_get_upload_dir()['basedir'];
    $count=0;
    while($job['folders']&&$count<60&&microtime(true)<$until){
        $folder=$job['folders'][0];
        if(!is_string($folder)||($folder!==''&&!preg_match('~^(?:19|20)\d{2}/(?:(?:0[1-9]|1[0-2])/)?$~D',$folder))){
            array_shift($job['folders']);$job['offset']=0;continue;
        }
        $path=$root.'/'.$folder;
        if(!is_dir($path)||is_link(rtrim($path,'/'))||(PHP_OS_FAMILY!=='Windows'&&!is_readable($path))||!str_starts_with(trailingslashit(wp_normalize_path(realpath($path))),trailingslashit(wp_normalize_path(realpath($root))))){
            $rows[]=['type'=>'disk','name'=>$folder,'findings'=>['partial']];
            array_shift($job['folders']);$job['offset']=0;continue;
        }
        try{
            $it=new \DirectoryIterator($path);
            if($job['offset'])$it->seek($job['offset']);
            for(;$it->valid();$it->next()){
                if($count>=60||microtime(true)>=$until)break 2;
                $job['offset']++;$count++;
                if($it->isDot()||$it->isLink())continue;
                $name=$it->getFilename();$rel=$folder.$name;
                if($it->isDir()){
                    if(preg_match('~^(?:19|20)\d{2}(?:/(?:0[1-9]|1[0-2]))?$~D',$rel))$job['folders'][]=$rel.'/';
                    continue;
                }
                if(!sb_care_relative($rel))continue;
                $job['files']++;
                try{$r=sb_care_disk($rel);if($r)$rows[]=$r;}
                catch(\Throwable $e){$rows[]=['type'=>'disk','name'=>$rel,'findings'=>['partial']];}
            }
        }catch(\Throwable $e){$rows[]=['type'=>'disk','name'=>$folder,'findings'=>['partial']];}
        array_shift($job['folders']);$job['offset']=0;
    }
    if(!$job['folders'])$job['stage']='done';
    return $rows;
}

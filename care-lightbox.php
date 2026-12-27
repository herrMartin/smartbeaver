<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Only these fields can enter the repair journal. Never accept plugin options,
// paths or gallery URLs from the browser.
const SB_LIGHTBOX_FIELDS=[
    'powered_cache_settings'=>['excluded_js_files','js_delay_exclusions'],
    'wpo_minify_config'=>['exclude_js','exclude_delay_js'],
    'siteground_optimizer_combine_javascript_exclude'=>[''],
    'litespeed.conf.optm-js_exc'=>[''],
    'litespeed.conf.optm-js_defer_exc'=>[''],
    'litespeed.conf.optm-gm_js_exc'=>['']
];
const SB_LIGHTBOX_UNDO='smartbeaver_sb_lightbox_exclusions_undo';

function sb_care_lightbox_auto(): bool {
    return !is_multisite()&&get_user_meta(get_current_user_id(),'smartbeaver_sb_lightbox_auto_'.get_current_blog_id(),true)==='1';
}
function sb_care_lightbox_auto_set($enabled): array {
    sb_care_permission();
    sb_care_guard(!is_multisite()&&in_array($enabled,['0','1'],true),'confirm');
    update_user_meta(get_current_user_id(),'smartbeaver_sb_lightbox_auto_'.get_current_blog_id(),$enabled);
    sb_care_guard(sb_care_lightbox_auto()===($enabled==='1'),'write');
    return ['enabled'=>sb_care_lightbox_auto()];
}

function sb_lightbox_pages(): array {
    global $wpdb;
    // Ask WordPress for a cacheable, bounded ID list; check rights on every request.
    $types=array_values(array_diff(get_post_types(),['attachment','revision']));
    $ids=get_posts(['post_type'=>$types,'post_status'=>'publish','has_password'=>false,
        's'=>'sb-folder-lightbox','sentence'=>true,'search_columns'=>['post_content'],
        'orderby'=>'ID','order'=>'ASC','numberposts'=>51,'fields'=>'ids','no_found_rows'=>true,
        'update_post_meta_cache'=>false,'update_post_term_cache'=>false]);
    sb_care_guard(!$wpdb->last_error,'read');
    $pages=[];
    _prime_post_caches(array_slice($ids,0,50),false,false);
    foreach(array_slice($ids,0,50) as $id){
        $p=get_post((int)$id);
        if($p&&current_user_can('edit_post',$p->ID)&&sb_folder_gallery_count($p))$pages[]=$p->ID;
    }
    return [$pages,count($ids)>50];
}

function sb_lightbox_flag($value): bool {
    if(in_array($value,[1,'1',true,'on'],true))return true;
    if(in_array($value,[0,'0',false,'','off'],true))return false;
    throw new \RuntimeException('review');
}

// Add only missing entries. Preserve comments, order, original separators and JSON format.
function sb_lightbox_patch($old,$type,$paths,$powered=false): array {
    if($type==='lines'){
        sb_care_guard(is_string($old)&&strlen($old)<=65536&&!str_contains($old,"\0"),'review');
        $list=array_map('trim',preg_split('/\r\n|\r|\n/',$old));
    }else{
        $list=$old;
        if($type==='json'&&is_string($old)){
            sb_care_guard(strlen($old)<=65536&&str_starts_with(ltrim($old),'['),'review');
            $list=json_decode($old,true,3,JSON_THROW_ON_ERROR);
        }
        sb_care_guard(is_array($list)&&array_values($list)===$list&&count($list)<=2000,'review');
        foreach($list as $v)sb_care_guard(is_string($v),'review');
    }
    $missing=array_values(array_diff($paths,$list));
    if($powered){
        $missing=array_filter($missing,static function($path)use($list){
            if(in_array(basename($path),$list,true))return false;
            return !is_callable(['PoweredCache\Optimizer\Helper','matches_exclusion'])
                ||!\PoweredCache\Optimizer\Helper::matches_exclusion($list,$path);
        });
    }
    if(!$missing)return [$old,0];
    if($type==='lines'){
        $sep=str_contains($old,"\r\n")?"\r\n":"\n";
        $value=$old.($old!==''&&!preg_match('/[\r\n]$/D',$old)?$sep:'').implode($sep,$missing);
    }else{
        $value=array_merge($list,$missing);
        if(is_string($old))$value=json_encode($value,JSON_THROW_ON_ERROR);
    }
    return [$value,count($missing)];
}

function sb_lightbox_plan($id,$paths): array {
    $jobs=[];
    $add=static function($option,$key,$old,$format,$method)use(&$jobs,$paths){
        $entries=$format==='handles'?['sb-folder-photoswipe','sb-folder-lightbox','smartbeaver-sb-folder-photoswipe','smartbeaver-sb-folder-lightbox']:$paths;
        [$value,$n]=sb_lightbox_patch($old,$format,$entries,$option==='powered_cache_settings');
        $jobs[]=['option'=>$option,'field'=>$key,'value'=>$value,'count'=>$n,'method'=>$method,'prior'=>$old];
    };
    if($id==='powered'||$id==='wpo'){
        $pc=$id==='powered';
        $name=$pc?'powered_cache_settings':'wpo_minify_config';
        $o=get_option($name,[]);
        sb_care_guard(is_array($o),'review');
        if($pc){
            $legacy=$o['js_execution_method']??'';
            sb_care_guard(is_string($legacy),'review');
            $legacyDelay=in_array($legacy,['delay','delayed'],true);
            $delay=sb_lightbox_flag($o['js_delay']??false)||$legacyDelay;
            $combine=!$legacyDelay&&sb_lightbox_flag($o['combine_js']??false);
        }else{
            if(!sb_lightbox_flag($o['enabled']??false)||!sb_lightbox_flag($o['enable_js']??true))return [];
            $delay=sb_lightbox_flag($o['enable_delay_js']??false);
            $combine=sb_lightbox_flag($o['enable_merging_of_js']??false);
        }
        foreach([$combine,$delay] as $i=>$on)if($on){
            $key=SB_LIGHTBOX_FIELDS[$name][$i];
            $old=array_key_exists($key,$o)?$o[$key]:'';
            // WP-Optimize accepts arrays for delay, but calls trim() on its merge list.
            $add($name,$key,$old,$key==='exclude_delay_js'&&is_array($old)?'array':'lines',$i?'delay':'combine');
        }
    }elseif($id==='sg'&&sb_lightbox_flag(get_option('siteground_optimizer_combine_javascript',false))){
        $name='siteground_optimizer_combine_javascript_exclude';
        $add($name,'',get_option($name,[]),'handles','combine');
    }elseif($id==='ls'){
        $mode=get_option('litespeed.conf.optm-js_defer',0);
        sb_care_guard(in_array($mode,[false,'',0,'0',1,'1',2,'2'],true),'review');
        $guest=sb_lightbox_flag(get_option('litespeed.conf.guest',false))&&sb_lightbox_flag(get_option('litespeed.conf.guest_optm',false));
        foreach(['js_exc'=>sb_lightbox_flag(get_option('litespeed.conf.optm-js_comb',false)),
                 'js_defer_exc'=>(int)$mode===2,'gm_js_exc'=>$guest] as $key=>$enabled)if($enabled){
            $name='litespeed.conf.optm-'.$key;
            $add($name,'',get_option($name,'[]'),'json',$key==='js_exc'?'combine':'delay');
        }
    }
    return $jobs;
}

function sb_lightbox_digest($data): string {
    return hash_hmac('sha256',serialize($data),wp_salt('nonce'));
}

function sb_lightbox_inspect(): array {
    $sources=[
        'powered-cache/powered-cache.php'=>['powered','Powered Cache'],
        'litespeed-cache/litespeed-cache.php'=>['ls','LiteSpeed Cache'],
        'sg-cachepress/sg-cachepress.php'=>['sg','SiteGround Speed Optimizer'],
        'wp-optimize/wp-optimize.php'=>['wpo','WP-Optimize'],
        'wp-rocket/wp-rocket.php'=>['rocket','WP Rocket'],
        'autoptimize/autoptimize.php'=>['manual','Autoptimize'],
        'breeze/breeze.php'=>['manual','Breeze'],
        'w3-total-cache/w3-total-cache.php'=>['manual','W3 Total Cache'],
        'wp-fastest-cache/wpFastestCache.php'=>['manual','WP Fastest Cache']
    ];
    $active=array_filter((array)get_option('active_plugins',[]),'is_string');
    if(is_multisite())$active=array_merge($active,array_keys((array)get_site_option('active_sitewide_plugins',[])));
    $known=array_intersect_key($sources,array_flip($active));
    if(!$known)return [[],[],[]];
    $backup=get_option(SB_LIGHTBOX_UNDO,[]);
    $damaged=!is_array($backup);
    if(!$damaged)foreach($backup as $name=>$entry){
        if(!isset(SB_LIGHTBOX_FIELDS[$name])||!is_array($entry)||!is_string($entry['proof']??null)){
            $damaged=true;break;
        }
        $proof=$entry['proof'];
        unset($entry['proof']);
        if(!hash_equals(sb_lightbox_digest([get_current_blog_id(),$name,$entry]),$proof)){
            $damaged=true;break;
        }
    }
    $names=array_column($known,1);
    $undo=$damaged?[]:array_filter($backup,static fn($entry)=>in_array($entry['plugin'],$names,true));
    [$pages,$more]=sb_lightbox_pages();
    if(!$pages&&!$undo&&!$more)return [[],[],[]];
    $paths=sb_lightbox_paths();
    $report=['pages'=>count($pages),'more'=>$more,'plugins'=>[],'paths'=>$paths,
        'canAuto'=>!is_multisite()&&$paths&&$pages&&(bool)array_intersect(['powered','ls','sg','wpo'],array_column($known,0))];
    if($damaged)$report['backupError']=true;
    $writes=[];
    foreach($known as [$id,$label]){
        $row=['name'=>$label,'state'=>'review','missing'=>0,'methods'=>[]];
        try{
            if($id==='rocket')$row['state']=$paths?'filter':'review';
            elseif($id!=='manual'&&!is_multisite()&&$paths&&$pages){
                $jobs=sb_lightbox_plan($id,$paths);
                $row['state']=$jobs?'covered':'off';
                foreach($jobs as $job){
                    $row['methods'][]=$job['method'];
                    if(!$job['count'])continue;
                    $row['missing']+=$job['count'];
                    $row['state']='missing';
                    $name=$job['option'];
                    $writes[$name]['plugin']=$label;
                    $writes[$name]['fields'][$job['field']]=$job['value'];
                    $writes[$name]['prior'][$job['field']]=$job['prior'];
                }
            }
        }catch(\Throwable $error){$row['state']='review';}
        $report['plugins'][]=$row;
    }
    if($writes)$report['ticket']=sb_lightbox_digest([get_current_user_id(),$pages,$writes]);
    if(is_array($undo)&&$undo&&!is_multisite())$report['undo']=sb_lightbox_digest([get_current_user_id(),$undo]);
    return [$report,$writes,$pages,$undo,$backup];
}
function sb_care_lightbox(): array {
    try{return sb_lightbox_inspect()[0];}
    catch(\Throwable $error){return ['error'=>true];}
}

// Keep only the original exclusion lists, never a copy of the complete settings
// (which may contain credentials). Refuse rollback if a touched list changed.
function sb_lightbox_prepare($name,$patch,$undo=false): array {
    sb_care_guard(isset(SB_LIGHTBOX_FIELDS[$name])&&is_array($patch['fields']??null)&&$patch['fields']);
    $current=get_option($name,null);
    $next=$current;
    $journal=['plugin'=>$patch['plugin'],'fields'=>[]];
    foreach($patch['fields'] as $key=>$value){
        sb_care_guard(in_array($key,SB_LIGHTBOX_FIELDS[$name],true));
        if($key!=='')sb_care_guard(is_array($current));
        $has=$key===''?$current!==null:array_key_exists($key,$current);
        $old=$key===''?$current:($current[$key]??null);
        if($undo){
            sb_care_guard($has&&sb_lightbox_digest($old)===$patch['after'][$key]);
        }else{
            sb_care_guard(!$has||$old===$patch['prior'][$key]);
            $journal['fields'][$key]=$old;
            $journal['after'][$key]=sb_lightbox_digest($value);
        }
        if($key==='')$next=$value;
        elseif($value===null)unset($next[$key]);
        else $next[$key]=$value;
    }
    if(!$undo)$journal['proof']=sb_lightbox_digest([get_current_blog_id(),$name,$journal]);
    return [$current,$next,$journal];
}

function sb_lightbox_refresh($pages): int {
    $refreshed=0;
    if(!function_exists('\PoweredCache\Utils\delete_page_cache'))return 0;
    foreach($pages as $id){
        try{
            $url=get_permalink($id);
            if(!$url||wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST))continue;
            $path=wp_parse_url($url,PHP_URL_PATH);
            if(!$path||$path==='/'||wp_parse_url($url,PHP_URL_QUERY)!==null||wp_parse_url($url,PHP_URL_FRAGMENT)!==null)continue;
            if(str_contains(rawurldecode($path),'..')||str_contains(rawurldecode($path),'\\'))continue;
            if(\PoweredCache\Utils\delete_page_cache($url,false))$refreshed++;
        }catch(\Throwable $error){continue;}
    }
    return $refreshed;
}

function sb_care_lightbox_change($mode,$ticket): array {
    sb_care_permission();
    sb_care_guard(!is_multisite()&&in_array($mode,['fix','undo'],true),'protected');
    $inspection=sb_lightbox_inspect();
    [$report,$writes,$pages]=$inspection;
    $undo=$mode==='undo';
    $expected=$report[$undo?'undo':'ticket']??'';
    sb_care_guard($expected!==''&&is_string($ticket)&&hash_equals($expected,$ticket));
    if($undo)$writes=$inspection[3];
    $prepared=$journal=$failed=$saved=[];
    foreach($writes as $name=>$patch){
        try{
            [$old,$next,$entry]=sb_lightbox_prepare($name,$patch,$undo);
            $prepared[$name]=[$old,$next];
            $journal[$name]=$entry;
        }catch(\Throwable $e){$failed[]=$patch['plugin']??'WordPress';}
    }
    if(!$undo&&$journal){
        update_option(SB_LIGHTBOX_UNDO,$journal,false);
        sb_care_guard(get_option(SB_LIGHTBOX_UNDO)===$journal,'backup');
    }
    $remaining=$undo?$inspection[4]:$journal;
    foreach($prepared as $name=>[$old,$next]){
        try{
            sb_care_guard(get_option($name,null)===$old);
            if($next===null)delete_option($name);
            else update_option($name,$next);
            sb_care_guard(get_option($name,null)===$next,'write');
            $saved[]=$writes[$name]['plugin'];
            if($undo)unset($remaining[$name]);
        }catch(\Throwable $e){
            $failed[]=$writes[$name]['plugin'];
            try{
                if(!$undo&&get_option($name,null)===$old)unset($remaining[$name]);
            }catch(\Throwable $error){/* Keep the backup when a provider cannot confirm its state. */}
        }
    }
    if(!$undo&&!$remaining&&$journal)$remaining=$inspection[4];
    if($remaining)update_option(SB_LIGHTBOX_UNDO,$remaining,false);
    elseif($undo||$journal)delete_option(SB_LIGHTBOX_UNDO);
    $count=in_array('Powered Cache',$saved,true)?sb_lightbox_refresh($pages):0;
    return sb_care_lightbox()+['failed'=>array_values(array_unique($failed)),'saved'=>array_values(array_unique($saved)),
        'refreshed'=>$count,'operation'=>$mode];
}

function sb_care_lightbox_job($mode,$run,$ticket): array {
    return sb_care_locked(static function()use($mode,$run,$ticket){
        $job=sb_care_state();
        sb_care_guard($job&&$run===$job['run']);
        sb_care_guard(in_array($job['stage'],['done','finished'],true),'busy');
        $key=$mode==='undo'?'undo':'ticket';
        sb_care_guard($ticket!==''&&($job['system']['lightbox'][$key]??null)===$ticket);
        $job['system']['lightbox']=sb_care_lightbox_change($mode,$ticket);
        sb_care_save($job);
        return $job;
    });
}

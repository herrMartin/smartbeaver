<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Read the integration already loaded by WordPress. Never contact Bunny during detection.
function sb_cache_bunny($active){
    if(!in_array('bunnycdn/bunnycdn.php',$active,true)&&(!defined('BUNNYCDN_WP_VERSION')||!preg_grep('~(^|/)bunnycdn\.php$~',$active)))return ['state'=>'none'];
    if(!function_exists('bunnycdn_container')||!get_option('bunnycdn_wizard_finished'))return ['state'=>'setup'];
    try{
        $zone=get_option('bunnycdn_cdn_pullzone');
        if(!is_array($zone)||!is_string($zone['name']??null)||!is_string(get_option('bunnycdn_cdn_hostname'))
            ||!is_string(get_option('bunnycdn_cdn_url',''))||!in_array(get_option('bunnycdn_cdn_status'),[0,1,2,'0','1','2'],true))return ['state'=>'setup'];
        $container=\bunnycdn_container();
        $config=$container->getCdnConfig();
        if(!$config->isEnabled()&&!$config->isAccelerated())return ['state'=>'off'];
        $host=strtolower(trim($config->getHostname()));
        if(!$host||!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||trim($config->getPullzoneName())==='')return ['state'=>'setup'];
        $id=$config->getPullzoneId();
        $info=['host'=>$host,'name'=>$config->getPullzoneName(),'id'=>$id,'accelerated'=>$config->isAccelerated(),'site'=>sb_cache_origin($config->getUrl())];
        $key=get_option('bunnycdn_api_key');
        if($config->isAgencyMode()||!is_int($id)||$id<1||!is_string($key)||trim($key)==='')return ['state'=>'manual']+$info;
        if(!is_callable([$container,'getApiClient']))return ['state'=>'setup'];
        return ['state'=>'ready']+$info;
    }catch(\Throwable $error){return ['state'=>'setup'];}
}
function sb_cache_redis($active){
    global $wp_object_cache;
    $plugin=in_array('redis-cache/redis-cache.php',$active,true)||defined('WP_REDIS_FILE');
    $driver=wp_using_ext_object_cache()&&is_callable([$wp_object_cache,'redis_status'])&&is_callable([$wp_object_cache,'redis_instance']);
    if(!$driver)return $plugin?'off':'none';
    try{
        if(!$wp_object_cache->redis_status())return 'disconnected';
        // Never assume a prefix by itself limits a flush. The drop-in requires both settings.
        if(defined('WP_REDIS_SELECTIVE_FLUSH')&&WP_REDIS_SELECTIVE_FLUSH&&defined('WP_REDIS_PREFIX')
            &&is_string(WP_REDIS_PREFIX)&&trim(WP_REDIS_PREFIX)!==''&&strpbrk(WP_REDIS_PREFIX,"*?[]\\")===false)return 'prefix';
        if(defined('WP_REDIS_CLUSTER'))return 'cluster';
        return 'database';
    }catch(\Throwable $e){return 'disconnected';}
}
function sb_cache_plan(){
    $active=array_filter((array)get_option('active_plugins',[]),'is_string');
    if(is_multisite())$active=array_merge($active,array_keys((array)get_site_option('active_sitewide_plugins',[])));
    $active=array_unique($active);
    $local=$manual=[];
    $bunny=sb_cache_bunny($active);
    $redis=sb_cache_redis($active);
    $drivers=[
        'wp-optimize/wp-optimize.php'=>['wpo','WP-Optimize','wpo_cache_flush'],
        'wp-rocket/wp-rocket.php'=>['rocket','WP Rocket','rocket_clean_domain'],
        'wp-fastest-cache/wpFastestCache.php'=>['fastest','WP Fastest Cache','wpfc_clear_all_cache','wpfc_clear_all_cache'],
        'cache-enabler/cache-enabler.php'=>['enabler','Cache Enabler','',SmartBeaver_Integrations::PURGES['enabler'][0]],
        SB_CACHE_PLUGIN=>['super','WP Super Cache','wp_cache_clear_cache'],
        'w3-total-cache/w3-total-cache.php'=>['w3','W3 Total Cache','w3tc_flush_all'],
        'litespeed-cache/litespeed-cache.php'=>['litespeed','LiteSpeed Cache','',SmartBeaver_Integrations::PURGES['litespeed'][0]],
        'breeze/breeze.php'=>['breeze','Breeze','',SmartBeaver_Integrations::PURGES['breeze'][0]],
        'sg-cachepress/sg-cachepress.php'=>['sg','Speed Optimizer','sg_cachepress_purge_everything'],
        'wp-cloudflare-page-cache/wp-cloudflare-super-page-cache.php'=>['spc','Super Page Cache','',SmartBeaver_Integrations::PURGES['spc'][0]]
    ];
    foreach($drivers as $file=>$entry){
        if(!in_array($file,$active,true))continue;
        [$id,$label,$fn]=$entry;
        if($id==='wpo'){
            $wpo=is_multisite()?get_site_option('wpo_cache_config'):get_option('wpo_cache_config');
            if(!$wpo||(is_array($wpo)&&empty($wpo['enable_page_caching'])))continue;
            if(!is_array($wpo)){$manual[]=$label;continue;}
        }
        if($id==='sg'&&!get_option('siteground_optimizer_enable_cache')&&!get_option('siteground_optimizer_file_caching')&&!get_option('siteground_optimizer_enable_memcached'))continue;
        if($id==='super'&&isset($GLOBALS['cache_enabled'])&&!$GLOBALS['cache_enabled'])continue;
        $ready=(!$fn||function_exists($fn))&&(!isset($entry[3])||has_action($entry[3]));
        if($id==='breeze')$ready=SmartBeaver_Integrations::breezeReady();
        if($id==='fastest'&&defined('WPFC_DISABLE_HOOK_CLEAR_ALL_CACHE')&&WPFC_DISABLE_HOOK_CLEAR_ALL_CACHE)$ready=false;
        if($id==='w3'&&class_exists('\W3TC\Dispatcher')){
            try{
                $config=\W3TC\Dispatcher::config();
                foreach(['cdn','cdnfsd'] as $type){
                    if($config->get_boolean($type.'.enabled')&&$config->get_string($type.'.engine')==='bunnycdn'){
                        // A W3TC full purge can itself send a Bunny purge. Do not start a second chain.
                        $ready=false;$label.=' + BunnyCDN';break;
                    }
                }
            }catch(\Throwable $error){$ready=false;}
        }
        if($ready)$local[$id]=$label;
        else $manual[]=$label;
    }
    foreach(array_diff($active,array_keys($drivers),['redis-cache/redis-cache.php','bunnycdn/bunnycdn.php']) as $file){
        if(!is_string($file))continue;
        $slug=explode('/',$file)[0];
        if(preg_match('~(?:cache|caching|flying-press|flyingpress|nitropack|hummingbird|wp-rocket)~i',$slug)
            &&!preg_match('~(?:cache-control|avatar-cache|gravatar-cache)~i',$slug))$manual[]=sanitize_file_name($slug);
    }
    if(!$local&&!$manual&&defined('WP_CACHE')&&WP_CACHE&&is_file(WP_CONTENT_DIR.'/advanced-cache.php'))$manual[]='advanced-cache.php';
    $manual=array_values(array_unique($manual));
    $cdn=$bunny['state']==='ready'&&!$manual;
    $scope=hash('sha256',serialize([home_url(),site_url(),get_current_blog_id(),$redis==='prefix'?WP_REDIS_PREFIX:'',
        defined('WP_REDIS_DATABASE')?WP_REDIS_DATABASE:0,defined('WP_REDIS_HOST')?WP_REDIS_HOST:'',defined('WP_REDIS_PORT')?WP_REDIS_PORT:'']));
    return compact('local','bunny','redis','manual','cdn','scope');
}
function sb_cache_can_purge(){
    return current_user_can('manage_options')&&(!is_multisite()||is_super_admin());
}
function sb_cache_enabled($plan){
    return !in_array($plan['redis'],['cluster','disconnected'],true)&&($plan['local']||$plan['cdn']||in_array($plan['redis'],['prefix','database'],true));
}
function sb_cache_purge_local($id){
    switch($id){
        case 'super':return wp_cache_clear_cache(is_multisite()?get_current_blog_id():0);
        case 'wpo':return wpo_cache_flush();
        case 'rocket':return rocket_clean_domain();
        case 'w3':return w3tc_flush_all();
        case 'fastest':return wpfc_clear_all_cache(true);
        case 'sg':return sg_cachepress_purge_everything();
        case 'enabler':case 'litespeed':case 'spc':return sb_signal_cache($id);
        case 'breeze':
            $callback=__NAMESPACE__.'\\sb_purge_super_cache';
            $removed=remove_action(SmartBeaver_Integrations::PURGES['breeze'][0],$callback);
            try{sb_clear_cache();}
            finally{if($removed)add_action(SmartBeaver_Integrations::PURGES['breeze'][0],$callback);}
            break;
        default:return false;
    }
    return true;
}
function sb_cache_origin($url){
    $parts=wp_parse_url($url);
    if(empty($parts['host'])||!in_array($parts['scheme']??'',['https','http'],true))return '';
    $host=strtolower($parts['host']);
    if(isset($parts['port'])&&$parts['port']!==($parts['scheme']==='https'?443:80))$host.=':'.$parts['port'];
    return $host.rtrim($parts['path']??'','/');
}
function sb_cache_purge_bunny($zone){
    try{
        $api=\bunnycdn_container()->getApiClient();
        $remote=$api->getPullzoneById($zone['id']);
        $hosts=array_map('strtolower',$remote->getHostnames());
        $sites=array_filter([sb_cache_origin(home_url()),sb_cache_origin(site_url())]);
        $origin=sb_cache_origin($remote->getOriginUrl());
        // A copied staging database may still refer to production. Never guess a zone by name.
        if($remote->getId()!==$zone['id']||$remote->getName()!==$zone['name']||!in_array($zone['host'],$hosts,true)
            ||!in_array($zone['site'],$sites,true)
            ||($zone['accelerated']?$zone['host']!==strtolower((string)wp_parse_url('https://'.$zone['site'],PHP_URL_HOST)):!in_array($origin,$sites,true)))return 'zone';
    }catch(\Throwable $e){return 'verify';}
    try{$api->purgePullzoneCache($zone['id']);return 'done';}
    catch(\Throwable $e){return 'unknown';} // Do not retry an uncertain write.
}

// Keep the lease in SQL, independent of the object cache being flushed. Compare and
// swap so two tabs cannot consume the same successful origin step and purge twice.
function sb_cache_swap($from,$to){
    return sb_storage()->advancePurge($from,$to);
}
function sb_cache_run($plan,$stage,$ticket,$confirmed){
    if(!sb_cache_can_purge()||!sb_cache_enabled($plan)||!in_array($stage,['start','cdn'],true))return ['code'=>'blocked'];
    if($plan['redis']==='database'&&!$confirmed)return ['code'=>'scope'];
    $binding=hash('sha256',serialize([$plan,get_current_user_id(),wp_get_session_token()]));
    $name='smartbeaver_sb_manual_cache_lease';
    $old=get_option($name,false);
    if($old===false){
        // A concurrent first request must never overwrite a freshly acquired lease.
        if($stage==='cdn')return ['code'=>'expired'];
        if(!sb_claim_lease($name,'idle'))return ['code'=>'busy'];
        $old='idle';
    }
    if($stage==='cdn'){
        if(!$plan['cdn']||$ticket===''||(int)$old<time()||!hash_equals((int)$old.':'.hash('sha256',$binding.$ticket),$old))return ['code'=>'expired'];
    }elseif((int)$old>=time())return ['code'=>'busy'];
    $lease=(time()+max(180,(int)ini_get('max_execution_time')+30)).':busy:'.wp_generate_password(24,false,false);
    if(!sb_cache_swap($old,$lease))return ['code'=>'busy'];
    $completed=[];$release=true;
    try{
        if($stage==='start'){
            if(in_array($plan['redis'],['prefix','database'],true)){
                try{$ok=wp_cache_flush()===true;}
                catch(\Throwable $error){$ok=false;}
                if(!$ok)return ['code'=>'redis'];
                $completed[]='Redis Object Cache';
            }
            foreach($plan['local'] as $id=>$name){
                try{
                    $result=sb_cache_purge_local($id);
                    $ok=$result!==false&&!is_wp_error($result)&&(!is_array($result)||!array_key_exists('success',$result)||$result['success']);
                }catch(\Throwable $e){$ok=false;}
                if(!$ok)return ['code'=>'local','failed'=>$name,'completed'=>$completed];
                $completed[]=$name;
            }
            if(!$plan['cdn'])return ['code'=>'done','completed'=>$completed];
            if($completed){
                $next=wp_generate_password(40,false,false);
                if(!sb_cache_swap($lease,(time()+120).':'.hash('sha256',$binding.$next)))return ['code'=>'expired'];
                $release=false;
                return ['code'=>'next','ticket'=>$next,'completed'=>$completed];
            }
        }
        return ['code'=>sb_cache_purge_bunny($plan['bunny'])];
    }finally{if($release)sb_cache_swap($lease,'idle');}
}
function sb_cache_action($plan){
    return 'smartbeaver_sb_purge_'.hash('sha256',serialize($plan));
}
add_action('wp_ajax_smartbeaver_sb_purge_caches',static function(){
    if(!sb_cache_can_purge()||(isset($_SERVER['REQUEST_METHOD'])&&is_string($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'')!=='POST')wp_send_json_error('denied',403);
    $plan=sb_cache_plan();
    if(!wp_verify_nonce(sb_post_text($_POST,'nonce'),sb_cache_action($plan)))wp_send_json_error('expired',409);
    if(sb_post_text($_POST,'confirm')!=='purge')wp_send_json_error('denied',403);
    $out=sb_cache_run($plan,sb_post_text($_POST,'stage'),sb_post_text($_POST,'ticket'),sb_post_text($_POST,'dedicated')==='yes');
    if($out['code']==='next'){
        // W3TC and LiteSpeed can defer work to WordPress shutdown. Only return
        // the one-use receipt after these handlers have run, even with output buffering off.
        header('Content-Type: application/json; charset=UTF-8');
        add_action('shutdown',static function()use($out){echo wp_json_encode(['success'=>true,'data'=>$out]);},PHP_INT_MAX);
        exit;
    }
    wp_send_json_success($out);
});

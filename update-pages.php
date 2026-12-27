<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// The upgrader can still be running the previous plugin. Compare versions only
// once WordPress has loaded the installed code and all cache integrations.
const SB_PAGE_RELEASE='sb_page_cache_release';
const SB_PAGE_WORK='sb_refresh_update_pages';

function sb_public_gallery_post($post): bool {
    return $post instanceof \WP_Post&&$post->post_status==='publish'&&$post->post_password===''
        &&!in_array($post->post_type,['revision','attachment'],true)&&is_post_type_viewable($post->post_type);
}

function sb_folder_gallery_count($post,$lightbox=true): int {
    if(!sb_public_gallery_post($post)||!str_contains($post->post_content,'sb-folder-gallery'))return 0;
    $tags=new \WP_HTML_Tag_Processor($post->post_content);
    $count=0;
    while($tags->next_tag(['tag_name'=>'UL','class_name'=>'sb-folder-gallery'])){
        if(!$lightbox||$tags->has_class('sb-folder-lightbox'))$count++;
    }
    return $count;
}

// A cache API may interpret an empty URL as "purge everything". Reject ambiguous
// paths, other origins and non-public destinations before passing on a permalink.
function sb_public_page_url($post,$guest=false): string {
    if(!sb_public_gallery_post($post))return '';
    $url=get_permalink($post);
    $root=trailingslashit(home_url('/'));
    if(!is_string($url)||!str_starts_with($url,$root)||strlen($url)>2048)return '';
    $parts=wp_parse_url($url);
    if(!$parts||isset($parts['fragment'])||isset($parts['user'])||isset($parts['pass']))return '';
    if(isset($parts['query'])&&(!$guest||!in_array($parts['query'],['p='.$post->ID,'page_id='.$post->ID],true)))return '';
    $path=rawurldecode($parts['path']??'');
    if($path===''||str_contains($path,'..')||str_contains($path,'//')||str_contains($path,'\\')
        ||preg_match('~[\x00-\x1f\x7f?#%*]|/(?:wp-admin|wp-json|wp-content|wp-includes|\.)(?:/|$)|\.php(?:/|$)~i',$path))return '';
    if(!isset($parts['query'])&&untrailingslashit($url)===untrailingslashit($root)
        &&(get_option('show_on_front')!=='page'||(int)get_option('page_on_front')!==$post->ID))return '';
    return $url;
}

function sb_page_cache_services(): array {
    $active=array_filter((array)get_option('active_plugins',[]),'is_string');
    $services=[];
    $offers=[
        'powered-cache/powered-cache.php'=>['Powered Cache','PoweredCache\Utils\delete_page_cache'],
        'wp-super-cache/wp-cache.php'=>['WP Super Cache','wpsc_delete_url_cache'],
        'wp-optimize/wp-optimize.php'=>['WP-Optimize',['WPO_Page_Cache','delete_cache_by_url']],
        'wp-rocket/wp-rocket.php'=>['WP Rocket','rocket_clean_files'],
        'litespeed-cache/litespeed-cache.php'=>['LiteSpeed Cache',null,'litespeed_purge_url'],
        'cache-enabler/cache-enabler.php'=>['Cache Enabler',null,'cache_enabler_clear_page_cache_by_url']
    ];
    foreach($offers as $file=>[$name,$fn]){
        if(!in_array($file,$active,true))continue;
        if($fn&&is_callable($fn))$services[$name]=$fn;
        elseif(!$fn&&has_action($offers[$file][2])){
            $hook=$offers[$file][2];
            $services[$name]=static fn($url)=>do_action($hook,$url);
        }
    }
    return $services;
}

function sb_update_page_batch(&$state,$services){
    global $wpdb;
    $assigned=[];
    try{
        $assigned=array_values(pages());
        $assigned=array_merge($assigned,sb_linked_menu_ids(true,true));
    }catch(\Throwable $error){$state['skipped']++;}
    $ids=implode(',',array_unique(array_map('absint',$assigned)))?:'0';
    $rows=$wpdb->get_col($wpdb->prepare("SELECT ID FROM %i WHERE ID>%d AND post_status='publish'
        AND post_password='' AND post_type NOT IN ('attachment','revision')
        AND (post_content LIKE %s OR post_content LIKE %s OR ID IN ($ids)) ORDER BY ID LIMIT 21",
        $wpdb->posts,$state['cursor'],'%sb-folder-gallery%','%wp:smartbeaver/%'));
    if($wpdb->last_error||!is_array($rows))throw new \RuntimeException('read');
    $until=microtime(true)+2;
    foreach(array_slice($rows,0,20) as $id){
        $state['cursor']=(int)$id;
        try{
            $p=get_post((int)$id);
            if(!sb_public_gallery_post($p))continue;
            if(!sb_folder_gallery_count($p,false)&&!has_block(SB_LAYOUT_BLOCK,$p)&&!has_block(SB_HOME_BLOCK,$p)
                &&!has_block(SB_SERIES_BLOCK,$p)&&!has_block(SB_PICTRS_BLOCK,$p)
                &&(!in_array($p->post_type,['post','page'],true)||!sb_portfolio_role($p->ID)))continue;
            $url=sb_public_page_url($p);
            if(!$url){$state['skipped']++;continue;}
            $state['pages']++;
            foreach($services as $name=>$purge){
                try{
                    // Other providers may treat the front page as a whole-site purge.
                    if($url===trailingslashit(home_url('/'))&&$name!=='Powered Cache'){
                        $state['unconfirmed']++;continue;
                    }
                    $result=$purge($name==='WP Rocket'?[$url]:$url);
                    // Powered Cache also returns false when no page is cached.
                    if(is_wp_error($result)||$result===false)$state['unconfirmed']++;
                }catch(\Throwable $error){$state['failed']++;}
            }
        }catch(\Throwable $error){$state['skipped']++;}
        if(microtime(true)>=$until)return;
    }
    $state['done']=count($rows)<=20;
}

function sb_refresh_update_pages(){
    if(is_multisite()||wp_installing())return;
    $version=sb_version();
    $state=get_option(SB_PAGE_RELEASE,[]);
    if(($state['version']??'')===$version&&(!empty($state['done'])||
        (current_action()!==SB_PAGE_WORK&&($state['next']??0)>time())))return;
    $lock='sb_page_cache_refresh_lock';
    $lease=get_option($lock);
    if(is_numeric($lease)&&(int)$lease<time()-300)delete_option($lock);
    if(!add_option($lock,time(),'',false))return;
    try{
        $state=get_option(SB_PAGE_RELEASE,[]);
        if(($state['version']??'')===$version&&!empty($state['done']))return;
        if(($state['version']??'')!==$version||!is_int($state['cursor']??null)){
            $state=['version'=>$version,'cursor'=>0,'done'=>false,'pages'=>0,'skipped'=>0,
                'failed'=>0,'unconfirmed'=>0,'retries'=>0];
        }
        try{
            $services=sb_page_cache_services();
            $state['services']=array_keys($services);
            if($services)sb_update_page_batch($state,$services);
            else $state['done']=true;
        }catch(\Throwable $error){
            $state['failed']++;
            $state['done']=++$state['retries']>=3;
        }
        $state['next']=time()+20;
        update_option(SB_PAGE_RELEASE,$state,true);
        if(!$state['done']&&!wp_next_scheduled(SB_PAGE_WORK))wp_schedule_single_event($state['next'],SB_PAGE_WORK);
    }finally{delete_option($lock);}
}
add_action('wp_loaded',__NAMESPACE__.'\sb_refresh_update_pages',99);
add_action(SB_PAGE_WORK,__NAMESPACE__.'\sb_refresh_update_pages');

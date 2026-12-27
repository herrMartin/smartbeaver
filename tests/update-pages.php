<?php
// Run as a CLI administrator on a disposable WordPress site. Load Powered Cache's
// Utils and set $sandbox to a new, empty cache directory outside the web root.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function up_ok($ok,$label){
    if(!$ok)throw new RuntimeException($label);
    echo "PASS $label\n";
}
up_ok(!empty($sandbox)&&\PoweredCache\Utils\get_page_cache_dir()===$sandbox,'Dedicated cache fixture');
$pc='powered-cache/powered-cache.php';
update_option('active_plugins',[$pc]);
$markup='<ul class="sb-folder-gallery columns-3 sb-folder-lightbox"><li><figure><a href="/photo.jpg"><img src="/photo.jpg"></a></figure></li></ul>';
$make=static fn($html,$props=[])=>wp_insert_post($props+['post_status'=>'publish','post_title'=>'Gallery','post_content'=>$html]);
$ids=[];
foreach(['gallery','plain','draft','password','broken','other','external','traversal','block','portfolio','later','multigallery'] as $name){
    $props=match($name){'draft'=>['post_status'=>'draft'],'password'=>['post_password'=>'test'],'portfolio'=>['post_type'=>'page'],default=>[]};
    $ids[$name]=$make(match($name){
        'plain'=>str_replace(' sb-folder-lightbox','',$markup),
        'other'=>'<p>sb-folder-gallery sb-folder-lightbox</p>',
        'block'=>'<!-- wp:smartbeaver/series-gallery /-->',
        'portfolio'=>'My homepage',
        'multigallery'=>$markup.$markup,
        default=>$markup
    },$props);
}
update_option('smartbeaver_ps_configuration',['pages'=>['home'=>$ids['portfolio']]]);
$permalink=static function($url,$p)use($ids){
    if($p->ID===$ids['broken'])throw new RuntimeException('plugin error');
    if($p->ID===$ids['external'])return 'https://other.invalid/post/';
    if($p->ID===$ids['traversal'])return home_url('/unsafe/%2e%2e/example/');
    return home_url('/gallery-'.$p->ID.'/');
};
add_filter('post_link',$permalink,10,2);
add_filter('page_link',static fn($url,$id)=>home_url('/gallery-'.$id.'/'),10,2);
$cached=static function($id)use($sandbox){
    $folder=\PoweredCache\Utils\get_url_dir(home_url('/gallery-'.$id.'/'));
    up_ok(str_starts_with($folder,$sandbox)&&!str_contains($folder,'..'),'Scoped test path');
    wp_mkdir_p($folder.'child/');
    file_put_contents($folder.'index.html','old');
    file_put_contents($folder.'child/index.html','keep');
    return $folder.'index.html';
};
$files=array_map($cached,$ids);
$front=$make($markup,['post_type'=>'page']);
update_option('show_on_front','page');
update_option('page_on_front',$front);
add_filter('page_link',static fn($url,$id)=>$id===$front?home_url('/'):$url,11,2);
$home=\PoweredCache\Utils\get_url_dir(home_url('/'));
if(!str_starts_with($home,$sandbox))throw new RuntimeException('Cache outside test fixture');
file_put_contents($home.'index.html','stale home');
delete_option('smartbeaver_sb_page_cache_release');
$globalBefore=did_action('breeze_clear_all_cache');
wp_set_current_user(0);
do_action('wp_loaded');
up_ok(!is_file($files['gallery']),'First boot after a pre-marker update clears a published lightbox even without a logged-in user');
up_ok(!is_file($home.'index.html')&&is_file($files['other']),'Powered Cache refreshes the assigned front page without clearing its children');
foreach(['later','multigallery','block','portfolio','plain'] as $name)up_ok(!is_file($files[$name]),"Update refreshes $name");
foreach(['other','draft','password','broken','external','traversal'] as $name)up_ok(is_file($files[$name]),"Leaves $name alone");
up_ok(is_file(dirname($files['gallery']).'/child/index.html')&&did_action('breeze_clear_all_cache')===$globalBefore,'No recursive or global flush');
file_put_contents($files['gallery'],'warm');
do_action('wp_loaded');
up_ok(is_file($files['gallery']),'A normal visit leaves a warm cache intact');
$state=get_option('smartbeaver_sb_page_cache_release');
up_ok($state['done']&&$state['version']===S\sb_version()&&$state['skipped']>=3,'Unsafe and broken pages are counted, the update still completes');
$tail=0;
for($n=0;$n<53;$n++)$tail=$make($markup);
$file=$cached($tail);
update_option('smartbeaver_sb_page_cache_release',['version'=>'2.3.4','done'=>true],false);
do_action('wp_loaded');
up_ok(!is_file($files['gallery'])&&is_file($file)&&wp_next_scheduled('smartbeaver_sb_refresh_update_pages'),'Version change starts a bounded batch with continuation');
for($i=0;$i<10&&!get_option('smartbeaver_sb_page_cache_release')['done'];$i++)do_action('smartbeaver_sb_refresh_update_pages');
up_ok(!is_file($file)&&get_option('smartbeaver_sb_page_cache_release')['done'],'Cron reaches galleries beyond the first 50');
file_put_contents($file,'warm');
do_action('smartbeaver_sb_refresh_update_pages');
up_ok(is_file($file),'Duplicate worker does not purge a finished version again');
wp_set_current_user(1);
update_option('active_plugins',[]);
$guest=S\sb_care_refs($ids['multigallery'])['guest']??null;
up_ok(($guest['url']??null)===get_permalink($ids['multigallery'])&&$guest['count']===2,'Health check finds multiple lightboxes without a cache plugin');
foreach(['draft','password','other','plain'] as $name)up_ok(!isset(S\sb_care_refs($ids[$name])['guest']),"Skip $name for guest checks");
foreach(['broken','external','traversal'] as $name)up_ok(empty(S\sb_care_refs($ids[$name])['guest']['url']),"No unsafe visitor navigation for $name");
$single=S\sb_care_refs($ids['gallery']);
up_ok($single['guest']['count']===1,'Single gallery target');
ob_start();S\sb_health_panel();$html=ob_get_clean();
$job=S\sb_care_start();
$job['stage']='done';
$job['chunks']=1;
S\sb_care_save($job);
file_put_contents($fixture,wp_json_encode(['html'=>$html,'row'=>$single,'status'=>S\sb_care_status()]));

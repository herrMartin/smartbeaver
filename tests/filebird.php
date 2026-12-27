<?php
// CLI integration suite. Load a disposable WordPress site as administrator, SmartBeaver,
// wp-admin/includes/admin.php and the real FileBird 6.6.1 block before including this file.
use PortfolioStudio as S;
if (PHP_SAPI !== 'cli' || !defined('SB_DISPOSABLE_TEST') || SB_DISPOSABLE_TEST !== true) exit;
function fb_expect($ok, $case) {
    if (!$ok) throw new RuntimeException("FAIL $case");
    echo "PASS $case\n";
}
global $wpdb;
update_option('smartbeaver_ps_menu_drafts','0');
$prefix = $wpdb->prefix;
$wpdb->query("CREATE TABLE IF NOT EXISTS {$prefix}fbv (id INTEGER PRIMARY KEY, name TEXT, parent INTEGER, created_by INTEGER)");
$wpdb->query("CREATE TABLE IF NOT EXISTS {$prefix}fbv_attachment_folder (folder_id INTEGER, attachment_id INTEGER)");
$folder = wp_rand(1000, 99999999);
$wpdb->insert($prefix.'fbv',['id'=>$folder,'name'=>'Gallery','parent'=>0,'created_by'=>0]);
$ids = [];
foreach ([2024,2021] as $year) {
    $file = wp_upload_bits("Über.test.$year.webp",null,file_get_contents($base.'/sample-01.webp'));
    $id = wp_insert_attachment(['post_title'=>"Title $year",'post_status'=>'inherit','post_mime_type'=>'image/webp',
        'post_excerpt'=>'<em>Caption</em> '.$year,'post_date'=>"$year-06-02 12:00:00"],$file['file']);
    update_post_meta($id,'_wp_attachment_image_alt','A & B '.$year);
    [$w,$h] = getimagesize($file['file']);
    wp_update_attachment_metadata($id,['width'=>$w,'height'=>$h,'file'=>_wp_relative_upload_path($file['file']),'sizes'=>[]]);
    $wpdb->insert($prefix.'fbv_attachment_folder',['folder_id'=>$folder,'attachment_id'=>$id]);
    $ids[] = $id;
}
function fb_fixture($content, $type='post') {
    return wp_insert_post(wp_slash(['post_type'=>$type,'post_status'=>'publish','post_title'=>'Test gallery','post_content'=>$content]));
}
$name = 'filebird/block-filebird-gallery';
$attrs = ['selectedFolder'=>[$folder],'sortType'=>'ASC','linkTo'=>'media','hasCaption'=>true,'columns'=>2];
$source = '<!-- wp:'.$name.' '.wp_json_encode($attrs).' --><ul class="wp-block-filebird-block-filebird-gallery wp-block-gallery columns-2 is-cropped"></ul><!-- /wp:'.$name.' -->';
$prefixText = "<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:paragraph --><p>Ü \\x &amp; text</p><!-- /wp:paragraph -->\n";
$tail = "</div><!-- /wp:group -->\n<!-- wp:paragraph --><p>End</p><!-- /wp:paragraph -->";
$second = '<!-- wp:'.$name.' {"selectedFolder":['.$folder.'],"layout":"grid"} /-->';
$content = $prefixText.$source."\n".$second.$tail;
$pid = fb_fixture($content);
$raw = static fn($id)=>get_post_field('post_content',$id,'raw');
fb_expect($raw($pid)===$content && str_contains(do_blocks($source),"wp-image-$ids[1]"),'real FileBird gallery renders the fixture');
fb_expect(function_exists('PortfolioStudio\sb_fb_inspect'),'migration can inspect embedded FileBird blocks');
$preview = S\sb_fb_inspect($pid);
if ($preview['state']!=='ready') print_r($preview);
fb_expect($preview['state']==='ready' && $preview['count']===2 && $preview['images']===4 && $raw($pid)===$content,'read-only nested and multiple block preview');
$token = $preview['token'];
update_option('smartbeaver_ps_menu_drafts','1');
fb_expect(S\sb_fb_inspect($pid)['state']==='review' && get_post_status($pid)==='publish','menu draft policy cannot unpublish migrated posts');
update_option('smartbeaver_ps_menu_drafts','0');
$locked = fb_fixture($source);
$wpEditor = wp_create_user('editor_'.wp_rand(),wp_generate_password());
update_post_meta($locked,'_edit_lock',time().':'.$wpEditor);
fb_expect(S\sb_fb_inspect($locked)['state']==='review','another editor holds the post lock');
$scheduled = fb_fixture($source);
$stamp = S\sb_fb_inspect($scheduled)['token'];
wp_update_post(['ID'=>$scheduled,'post_status'=>'draft']);
fb_expect(S\sb_fb_apply($scheduled,$stamp,false)['state']==='review' && $raw($scheduled)===$source,'stale publication status invalidates preview');
$bad = fb_fixture(str_replace('selectedFolder','brokenFolder',$source));
$manual = fb_fixture('[filebird-gallery id="4"]','page');
$scan = S\sb_fb_scan($pid-1);
fb_expect(in_array($manual,$scan['ids'],true) && in_array($bad,$scan['ids'],true) && in_array($pid,$scan['ids'],true),'scan includes unsupported shortcodes and broken blocks');
fb_expect(S\sb_fb_inspect($bad)['state']==='review' && S\sb_fb_inspect($manual)['state']==='review','unresolved dependencies block clearance');
foreach ([
    'unclosed'=>str_replace('<!-- /wp:'.$name.' -->','',$source),
    'custom content'=>str_replace('</ul>','<li>KEEP</li></ul>',$source),
    'invalid folder'=>str_replace("[$folder]","[$folder,0]",$second),
    'unsupported options'=>str_replace('"layout"','"unexpected":1,"layout"',$second),
    'half safe'=>$source.str_replace('selectedFolder','brokenFolder',$second),
    'old shortcode'=>$source.'[filebird-gallery id="4"]',
    'lightbox without media links'=>str_replace('"layout"','"hasLightbox":true,"layout"',$second),
    'invalid lightbox flag'=>str_replace('"columns"','"hasLightbox":"false","columns"',$source),
    'hidden images'=>str_replace('"layout"','"imagesRemoved":[1],"layout"',$second),
] as $case=>$input) {
    $other = fb_fixture($input);
    fb_expect(S\sb_fb_inspect($other)['state']==='review' && $raw($other)===$input,$case.' kept intact');
}
$wpdb->insert($prefix.'fbv_attachment_folder',['folder_id'=>$folder,'attachment_id'=>2147483640]);
fb_expect(S\sb_fb_inspect($pid)['state']==='review','missing media prevents a partial copy');
$wpdb->delete($prefix.'fbv_attachment_folder',['folder_id'=>$folder,'attachment_id'=>2147483640]);
update_post_meta($ids[0],'_wp_attachment_image_alt','Changed');
fb_expect(S\sb_fb_apply($pid,$token,false)['state']==='review' && $raw($pid)===$content,'stale media preview refused');
update_post_meta($ids[0],'_wp_attachment_image_alt','A & B 2024');
$deny=static fn($value,$id,$key)=>$key==='_smartbeaver_sb_fb_snapshot'?false:$value;
add_filter('add_post_metadata',$deny,10,3);
fb_expect(S\sb_fb_apply($pid,$token,false)['state']==='review' && $raw($pid)===$content,'failed backup stops writes');
remove_filter('add_post_metadata',$deny,10);
$row=S\sb_fb_apply($pid,$token,false);
if ($row['state']!=='converted') print_r($row);
$new=$raw($pid);
fb_expect($row['state']==='converted' && !str_contains($new,'filebird') && str_starts_with($new,$prefixText) && str_ends_with($new,$tail),'only targeted byte ranges changed');
preg_match_all('/wp-image-(\d+)/',$new,$m);
fb_expect(array_map('intval',$m[1])===[$ids[1],$ids[0],$ids[0],$ids[1]],'independent date order for each gallery');
fb_expect(str_contains($new,'<em>Caption</em> 2021') && str_contains($new,'A &amp; B 2024') && str_contains($new,'columns-2') && str_contains($new,'layout-grid') && substr_count($new,'<a href=')===2,'captions, links, layout and alt text survive');
S\sb_fb_apply($pid,$token,false);
fb_expect($raw($pid)===$new && count(get_post_meta($pid,'_smartbeaver_sb_fb_snapshot'))===1,'retry is idempotent');
wp_update_post(wp_slash(['ID'=>$pid,'post_content'=>$new.'after']));
fb_expect(S\sb_fb_apply($pid,$row['token'],true)['state']==='review' && $raw($pid)===$new.'after','undo never overwrites later changes');
wp_update_post(wp_slash(['ID'=>$pid,'post_content'=>$new]));
fb_expect(S\sb_fb_apply($pid,$row['token'],true)['state']==='ready' && $raw($pid)===$content,'verified byte-exact restore');
$race=fb_fixture($source,'page');
$raceToken=S\sb_fb_inspect($race)['token'];
$edit=static function($mid,$id,$key)use($wpdb,$race){
    if($id===$race && $key==='_smartbeaver_sb_fb_snapshot')$wpdb->update($wpdb->posts,['post_content'=>'concurrent edit'],['ID'=>$id]);
};
add_action('added_post_meta',$edit,10,3);
S\sb_fb_apply($race,$raceToken,false);
remove_action('added_post_meta',$edit,10);
clean_post_cache($race);
fb_expect($raw($race)==='concurrent edit','concurrent database edit wins');
$last=fb_fixture($source,'page');
$lastRow=S\sb_fb_apply($last,S\sb_fb_inspect($last)['token'],false);
fb_expect(S\sb_fb_original($last) === $source,'a verified original remains available for manual recovery');
$lit = str_replace('"columns"','"hasLightbox":true,"columns"',$source);
$album = fb_fixture($lit.$second);
$check = S\sb_fb_inspect($album);
fb_expect($check['state']==='ready' && $check['images']===4,'mixed galleries with a media lightbox are supported');
$saved = S\sb_fb_apply($album,$check['token'],false);
$markup = $raw($album);
fb_expect($saved['state']==='converted' && S\sb_fb_original($album)===$lit.$second && substr_count($markup,'sb-folder-lightbox')===1
    && substr_count($markup,'data-full-width=')===2 && substr_count($markup,'data-full-height=')===2
    && substr_count($markup,'<a href=')===2 && !str_contains($markup,'filebird'),'full image geometry and links only on requested galleries');
fb_expect(S\sb_fb_apply($album,$saved['token'],true)['state']==='ready' && $raw($album)===$lit.$second,'exact lightbox restore');
unregister_block_type($name);
fb_expect($lastRow['state']==='converted' && substr_count(do_blocks($raw($last)),'<img ')===2,'page displays both images without FileBird');
fb_expect(wp_style_is('smartbeaver-sb-folder-gallery','enqueued'),'migrated galleries retain layout styles without FileBird');
fb_expect(!wp_script_is('smartbeaver-sb-folder-lightbox','enqueued'),'ordinary galleries avoid lightbox assets');
do_blocks($markup);
fb_expect(wp_script_is('smartbeaver-sb-folder-lightbox','enqueued') && wp_style_is('smartbeaver-sb-folder-lightbox','enqueued'),'lightbox loads independently of FileBird');
update_option('widget_block',[['content'=>$source]]);
fb_expect(S\sb_fb_external(),'FileBird widget prevents a clean final check');
update_option('widget_block',[]);
update_post_meta($bad,'_elementor_data','[filebird-gallery id="4"]');
fb_expect(S\sb_fb_external(),'builder content prevents a clean final check');
delete_post_meta($bad,'_elementor_data');
fb_expect(!S\sb_fb_external(),'saved post backups do not count as active dependencies');
ob_start();
S\sb_migration_panel();
$panel=ob_get_clean();
fb_expect(str_contains($panel,'data-fb-scan') && str_contains($panel,'data-fb-apply') && wp_script_is('smartbeaver-sb-fb-migration','enqueued'),'administrator can launch the wizard independently of folder import');
fb_expect(S\sb_fb_inspect($pid)['state']==='review','inactive source blocks new conversions');
fb_expect(S\sb_fb_apply($last,$lastRow['token'],true)['state']==='review' && !str_contains($raw($last),'filebird'),'inactive FileBird cannot restore a blank gallery');
wp_set_current_user(0);
fb_expect(S\sb_fb_original($last) === null,'private backups are inaccessible without permission');
S\sb_fb_apply($last,$lastRow['token'],true);
fb_expect(!str_contains($raw($last),'filebird'),'unauthorized restore refused');

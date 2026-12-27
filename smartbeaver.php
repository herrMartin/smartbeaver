<?php
/**
 * Plugin Name: SmartBeaver
 * Plugin URI: https://github.com/herrMartin/smartbeaver
 * Description: Build a photography portfolio with responsive galleries, light tables and full-screen viewing in classic and block themes.
 * Version: 2.3.12
 * Update URI: https://smartbeaver.invalid/smartbeaver/
 * Requires at least: 7.1
 * Requires PHP: 8.0
 * Text Domain: smartbeaver
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * @license GPL-2.0-or-later
 */
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/sb-services.php';
require_once __DIR__.'/sb-storage.php';
require_once __DIR__.'/sb-integration.php';
require_once __DIR__.'/compatibility.php';
if(!sb_upgrade_keys())return;
wp_prime_option_caches(['smartbeaver_ps_language','smartbeaver_ps_heights','smartbeaver_ps_discussion_closed','smartbeaver_ps_rendering','smartbeaver_ps_menu_locations_migrated','smartbeaver_ps_additional_menu','smartbeaver_ps_featured_layout','smartbeaver_ps_lazy_loading','smartbeaver_sb_auto_link_names','smartbeaver_ps_tracking','smartbeaver_ps_type','smartbeaver_ps_local_faces']);
require_once __DIR__.'/sb-files.php';
require_once __DIR__.'/sb-html.php';
require_once __DIR__.'/sb-input.php';
require_once __DIR__.'/setup.php';
require_once __DIR__.'/imprint-assistant.php';
require_once __DIR__.'/starter-contact.php';
const BASE = 'smartbeaver';
function sb_clear_cache(){
    sb_signal_cache('breeze');
}
// Read-only navigation hints come directly from the SAPI. These values
// have no WordPress-added slashes and are never proof of authorization.
function sb_admin_query_flag($key): bool {
    return filter_has_var(INPUT_GET,$key);
}
function sb_admin_query_text($key): string {
    $text=filter_input(INPUT_GET,$key,FILTER_CALLBACK,['options'=>'sanitize_text_field']);
    return is_string($text)?$text:'';
}

// Callers supply the form explicitly. Slashed WordPress data is unescaped
// once per requested field. Keep the missing-field default distinct from ''.
function sb_form_fields(array $form,array $keys,array $nested=[]): array {
    $out=[];
    foreach($keys as $key){
        if(!isset($form[$key]))continue;
        if(in_array($key,$nested,true)){
            $value=sb_post_array($form,$key,null);
            if(!is_array($value))wp_die('Invalid data','',['response'=>400]);
        }else{
            if(!is_string($form[$key]))wp_die('Invalid data','',['response'=>400]);
            $value=sb_transport_text(wp_unslash($form[$key]));
            if($value===false)wp_die('Invalid data','',['response'=>400]);
        }
        $out[$key]=$value;
    }
    return $out;
}
function sb_post_text(array $form,string $key,$default=''): string {
    if(!isset($form[$key])||!is_string($form[$key]))return (string)$default;
    return sanitize_text_field(wp_unslash($form[$key]));
}
function sb_post_array(array $form,string $key,?array $default=[]): ?array {
    if(!isset($form[$key])||!is_array($form[$key]))return $default;
    $values=wp_unslash($form[$key]);
    array_walk_recursive($values,static function(&$value){
        if(is_int($value))$value=(string)$value;
        if(sb_transport_text($value)===false)wp_die('Invalid data','',['response'=>400]);
    });
    return $values;
}


// Use the WordPress plugin header for the admin badge and all asset versions.
function sb_version(){
    static $version;
    return $version ??= get_file_data(__FILE__,['version'=>'Version'])['version'];
}
// A query string alone cannot separate releases on CDNs that cache by path.
// The package retains plain names for cached pages from before 2.3.1.
function sb_asset_file(string $file): string {
    $versioned=preg_replace('/(\.min)?\.(js|css)$/D','.'.sb_version().'$1.$2',$file);
    return is_file(__DIR__.'/'.$versioned)?$versioned:$file;
}
function sb_asset_url(string $file): string {
    return plugins_url(sb_asset_file($file),__FILE__);
}
function sb_portfolio_asset_version(){
    return sb_version().'-'.max(filemtime(__DIR__.'/'.sb_asset_file('studio.css')),filemtime(__DIR__.'/'.sb_asset_file('studio.min.js')));
}
function sb_logo_url(){
    return add_query_arg('ver',sb_version(),plugins_url('smartbeaver-logo.png',__FILE__));
}
function sb_frontend_script($name){
    $minified=$name.'.min.js';
    $file=(!defined('SCRIPT_DEBUG')||!SCRIPT_DEBUG)&&is_file(__DIR__.'/'.sb_asset_file($minified))?$minified:$name.'.js';
    return sb_asset_url($file);
}
function sb_saved($url,$data=[]){
    // Avoid rendering the complete admin screen on every background save.
    if(isset($_SERVER['HTTP_X_SMARTBEAVER_SAVE'])&&sanitize_text_field(wp_unslash($_SERVER['HTTP_X_SMARTBEAVER_SAVE']))==='1'){
        wp_send_json_success(['saved'=>true]+$data);
    }
    wp_safe_redirect($url);
    exit;
}
require_once __DIR__.'/language.php';
require_once __DIR__.'/template-lookup.php';
require_once __DIR__.'/legal-links.php';
require_once __DIR__.'/fonts.php';
require_once __DIR__.'/studio-options.php';
require_once __DIR__.'/additional-menu.php';
require_once __DIR__.'/menu-visibility.php';
require_once __DIR__.'/images.php';
require_once __DIR__.'/featured-image.php';
require_once __DIR__.'/lazy-loading.php';
require_once __DIR__.'/rendering.php';
require_once __DIR__.'/layout.php';
require_once __DIR__.'/pair-view.php';
require_once __DIR__.'/pair-editor.php';
require_once __DIR__.'/layout-view.php';
require_once __DIR__.'/layout-block.php';
require_once __DIR__.'/mobile-optimization.php';
require_once __DIR__.'/series-block.php';
require_once __DIR__.'/series-fullscreen.php';
require_once __DIR__.'/customizer.php';
require_once __DIR__.'/pictrs.php';
require_once __DIR__.'/public-endpoints.php';
require_once __DIR__.'/tracking.php';
require_once __DIR__.'/wordpress-settings.php';
require_once __DIR__.'/gallery-settings.php';
require_once __DIR__.'/mcp.php';
require_once __DIR__.'/mcp-tools.php';
require_once __DIR__.'/mcp-optimization.php';
require_once __DIR__.'/turnstile.php';
require_once __DIR__.'/page-cache.php';
require_once __DIR__.'/sharing.php';
require_once __DIR__.'/social-profiles.php';
require_once __DIR__.'/sources.php';
require_once __DIR__.'/media-integrity.php';
require_once __DIR__.'/image-optimizers.php';
require_once __DIR__.'/care-links.php';
require_once __DIR__.'/lightbox-cache.php';
require_once __DIR__.'/update-pages.php';
require_once __DIR__.'/link-names.php';
require_once __DIR__.'/svg-media.php';
require_once __DIR__.'/gallery-converter.php';
add_filter('render_block_core/html',static function($html){
    if(str_contains($html,'class="sb-folder-gallery ')){
        wp_enqueue_style('wp-block-gallery');
        wp_enqueue_style('smartbeaver-sb-folder-gallery',sb_asset_url('folder-gallery.css'),[],sb_version());
        if(str_contains($html,' sb-folder-lightbox"')){
            wp_enqueue_style('smartbeaver-sb-folder-lightbox',sb_asset_url('folder-lightbox.css'),[],sb_version().'-r6');
            wp_enqueue_script('smartbeaver-sb-folder-photoswipe',sb_asset_url('folder-photoswipe.js'),[],sb_version().'-r6',true);
            wp_enqueue_script('smartbeaver-sb-folder-lightbox',sb_asset_url('folder-lightbox.js'),['smartbeaver-sb-folder-photoswipe'],sb_version().'-r6',true);
        }
    }
    return $html;
});
require_once __DIR__.'/block-options.php';
require_once __DIR__.'/image-dimensions.php';
require_once __DIR__.'/dimensions-repair.php';
require_once __DIR__.'/responsive-widths.php';
require_once __DIR__.'/image-priority.php';
require_once __DIR__.'/photo-links.php';
require_once __DIR__.'/types.php';
// Public requests only need the shared media helpers and URL filters.
if(is_admin()||wp_doing_ajax()||wp_doing_cron()||(defined('WP_CLI')&&WP_CLI)){
    require_once __DIR__.'/tools.php';
    require_once __DIR__.'/optimization.php';
    require_once __DIR__.'/webp.php';
}
require_once __DIR__.'/updates.php';
function panel_controls() {
    return [
        'blur'=>['Unschärfe (Blur)',40,13,'px'],
        'spread'=>['Größe · Abstand zum Inhalt',32,8,'px'],
        'opacity'=>['Deckkraft',100,0,'%'],
        'contrast'=>['Farbwechsel',2000,300,'ms'],
        'submenu'=>['Untermenü öffnen / schließen',2000,300,'ms'],
        'mobilemenu'=>['Mobiles Hauptmenü öffnen / schließen',2000,300,'ms'],
        'pagefade'=>['Seitenwechsel',1200,320,'ms'],
        'photofade'=>['Vollbildfotos',1200,150,'ms'],
        'studiofade'=>['Reiterwechsel',1200,150,'ms']
    ];
}
function panel_values() {
    $values=get_option('smartbeaver_ps_background',[]);
    $values['blur']??=get_option('smartbeaver_ps_blur_px',13);
    foreach(panel_controls() as $key=>[$label,$max,$default]) {
        $values[$key]=max(0,min($max,(int)($values[$key]??$default)));
    }
    return $values;
}
function panel_page_css(){
    $v=panel_values();
    $css='#hs-site{'.panel_vars($v).'}';
    if(!$v['pagefade'])return $css;
    // Both documents must opt in. Direct visits and older browsers use a content fade.
    return $css.sb_page_transition($v['pagefade'],'#hs-site{--hs-enter:sb-page-in}');
}
function sb_page_transition($duration,$fallback){
    return '@media (prefers-reduced-motion:no-preference){'.$fallback.'@view-transition{navigation:auto}'.
        '::view-transition-group(root),::view-transition-old(root),::view-transition-new(root){animation-duration:'.(int)$duration.'ms;animation-timing-function:ease-in-out}}';
}
function panel_vars($v=null) {
    $v??=panel_values();
    $motion=sprintf('--hs-pagefade:%dms;--hs-photofade:%dms;',$v['pagefade'],$v['photofade']);
    return sprintf('--hs-contrast:%dms;--hs-submenu:%dms;--hs-mobilemenu:%dms;',$v['contrast'],$v['submenu'],$v['mobilemenu']).sprintf('--hs-blur:%dpx;--hs-spread:%dpx;--hs-opacity:%d%%;--hs-panel:%s;',
        $v['blur'],$v['spread'],$v['opacity'],($v['blur']||$v['opacity'])?'block':'none').$motion;
}
function url($key) {
    $id = pages()[$key] ?? 0;
    if (!$id || role($id)!==$key) return '';
    if (get_post_status($id)==='publish') return get_permalink($id);
    return current_user_can('edit_post',$id) ? get_preview_post_link($id) : '';
}
function link_to($key,$label='',$top=false,$menu_group='') {
    $href = url($key);
    if(!$href)return;
    echo '<a href="'.esc_url($href).'"';
    if($menu_group!==''){
        echo (get_option('smartbeaver_ps_menu_open_targets',[])[$menu_group][$key]??'_self')==='_blank'?' target="_blank" rel="noopener noreferrer"':' target="_self"';
    }
    if(get_queried_object_id()===pages()[$key])echo ' aria-current="page"';
    if($top||$label!=='')echo ' data-label="'.esc_attr($label).'"';
    echo '>'.esc_html($label!==''?$label:get_the_title(pages()[$key])).'</a>';
}
function gallery_ids($key) {
    $saved=get_option('smartbeaver_ps_photos',[]);
    $ids=is_array($saved)?($saved[$key]??[]):[];
    if(is_string($ids))$ids=explode(',',$ids);
    if(!is_array($ids))return [];
    return array_values(array_map('intval',array_filter($ids,static fn($id)=>
        (is_int($id)||is_string($id))&&ctype_digit((string)$id)&&(int)$id>0)));
}
function sb_remember($key,$data){
    $log=get_option('smartbeaver_ps_history',[]);
    $log[$key]??=[];
    if($log[$key]&&reset($log[$key])['data']===$data)return true;
    $entry=['time'=>time(),'user'=>get_current_user_id(),'data'=>$data];
    $log[$key]=array_slice([wp_generate_uuid4()=>$entry]+$log[$key],0,10,true);
    return update_option('smartbeaver_ps_history',$log,false);
}
function save_galleries($new){
    $old=get_option('smartbeaver_ps_photos',[]);
    if($old===$new)return true;
    foreach(array_merge(['home'],series_keys()) as $key){
        if(($old[$key]??null)!==($new[$key]??null)&&!sb_remember($key,$old[$key]??[]))return false;
    }
    if(!update_option('smartbeaver_ps_photos',$new,false))return get_option('smartbeaver_ps_photos',[])===$new;
    if(isset(pages()['home']))clean_post_cache(pages()['home']);
    sb_clear_cache();
    return true;
}
function series_keys() {
    return array_filter(array_keys(pages()),static fn($k)=>str_starts_with($k,'series-'));
}
function navigation_items() {
    $old=get_option('smartbeaver_ps_series',series_keys());
    $base=['series'=>'main'];
    foreach(['news','about','contact','shop'] as $slug)if(isset(pages()[$slug]))$base[$slug]='main';
    $series=array_fill_keys(series_keys(),true);
    $visible=array_fill_keys($old,true);
    foreach($visible+$series as $key=>$_){
        if(isset($series[$key])) $base[$key]=isset($visible[$key])?'sub':'off';
    }
    $saved=get_option('smartbeaver_ps_navigation',[]);
    $items=[];
    foreach($saved+$base as $key=>$place){
        if(!isset($base[$key])) continue;
        $items[$key]=str_starts_with($key,'series-') && in_array($place,['main','sub','off'],true)?$place:$base[$key];
    }
    return $items;
}
function navigation_label($key){
    return $key==='series'?'Series':get_the_title(pages()[$key]);
}
function menu_series() {
    $keys=[];
    if(!sb_primary_menu_id()){
        foreach(array_unique(array_merge(nav_active('main'),nav_active('sub'))) as $key){
            if(str_starts_with($key,'series-')&&url($key))$keys[]=$key;
        }
    }
    $roles=sb_series_roles_by_id(pages());
    foreach(sb_linked_menu_ids(false,true) as $id){
        if(isset($roles[$id]))$keys[]=$roles[$id];
    }
    return array_values(array_unique($keys));
}
function sb_public_viewer_series(){
    $series=[];
    foreach(menu_series() as $key){
        $id=pages()[$key]??0;
        $post=$id?get_post($id):null;
        if($post&&$post->post_status==='publish'&&$post->post_password===''&&is_post_publicly_viewable($post)){
            $series[$id]=$key;
        }
    }
    return $series;
}
add_action('rest_api_init',static function(){
    register_rest_route('smartbeaver/v1','/viewer-series',[
        'methods'=>\WP_REST_Server::READABLE,
        'permission_callback'=>'__return_true',
        'args'=>['series'=>['type'=>'integer','required'=>true,'minimum'=>1]],
        'callback'=>static function(\WP_REST_Request $request){
            $key=sb_public_viewer_series()[(int)$request['series']]??'';
            $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
            if(!$key||$grid['grid_series_loop']!=='1')return new \WP_Error('smartbeaver_sb_series_unavailable','Series unavailable.',['status'=>404]);
            $tags=new \WP_HTML_Tag_Processor(gallery($key,'',(int)$request['series']));
            $photos=[];
            while($tags->next_tag(['tag_name'=>'A','class_name'=>'hs-shot'])){
                $photo=[
                    'source'=>$tags->get_attribute('data-full')?:$tags->get_attribute('href'),
                    'ratio'=>(float)$tags->get_attribute('data-ratio'),
                    'variants'=>json_decode((string)$tags->get_attribute('data-variants'),true),
                    'caption'=>$tags->get_attribute('data-caption'),
                    'alt'=>'',
                ];
                if($tags->next_tag('IMG'))$photo['alt']=(string)$tags->get_attribute('alt');
                if(is_string($photo['source'])&&$photo['source']!=='')$photos[]=$photo;
            }
            return rest_ensure_response(['title'=>get_the_title((int)$request['series']),'photos'=>$photos]);
        },
    ]);
});
function caption_settings() {
    return get_option('smartbeaver_ps_caption_fields',['series'=>true,'model'=>false]);
}
function caption_series($key,&$seriesLinks=null) {
    $titles=[];
    foreach ($key==='home' ? menu_series() : [$key] as $k) {
        if (!in_array($k,series_keys(),true)) continue;
        $page=get_post(pages()[$k]);
        if (!$page || $page->post_status!=='publish' || $page->post_password!=='') continue;
        $href=is_array($seriesLinks)&&$key==='home'?get_permalink($page):'';
        foreach (gallery_ids($k) as $id){
            $titles[$id] ??= $page->post_title;
            if($href)$seriesLinks[$id] ??= $href;
        }
    }
    return $titles;
}
function photo_caption($id,$fields,$titles) {
    $parts=[];
    foreach (['series','model'] as $key) {
        $mode=get_post_meta($id,'_smartbeaver_ps_'.$key.'_display',true);
        if (in_array($mode,['show','hide'],true)) $fields[$key]=$mode==='show';
    }
    if (!empty($fields['series'])) {
        $series=get_post_meta($id,'_smartbeaver_ps_series_label',true);
        $parts[]=$series!=='' ? $series : ($titles[$id]??'');
    }
    if (!empty($fields['model'])) $parts[]=get_post_meta($id,'_smartbeaver_ps_model_label',true);
    return implode(' · ',array_unique(array_filter($parts,'strlen')));
}
function sb_prime_photos($ids){
    if($ids)_prime_post_caches(array_unique($ids),false,true);
}
function sb_gallery_alt_default($key){
    $page=pages()[$key]??0;
    $title=$page?trim(wp_strip_all_tags(get_post_field('post_title',$page,'raw'))):'';
    if($title!=='')return $title;
    if($key==='home')return sb_de()?'Startseite':'Homepage';
    return sb_de()?'Galerie':'Gallery';
}
function sb_gallery_saved_alt($id){
    return trim((string)get_post_meta($id,'_wp_attachment_image_alt',true));
}
function sb_gallery_photo_alt($id,$gallery_name){
    $alt=sb_gallery_saved_alt($id);
    if($alt!=='')return $alt;
    $model=trim((string)get_post_meta($id,'_smartbeaver_ps_model_label',true));
    $series=trim((string)get_post_meta($id,'_smartbeaver_ps_series_label',true));
    if(get_post_meta($id,'_smartbeaver_ps_model_display',true)==='hide')$model='';
    return implode(' – ',array_filter([$model,$series!==''?$series:$gallery_name],'strlen'));
}
function sb_gallery_image($id,$settings,$sizes,$alt,$shown,$eager,$table_scale=null){
    $loading=$shown<$eager?'eager':'lazy';
    if($table_scale!==null){
        // Desktop Table frame widths, in the order used by tableFrame().
        $widths=[19,19,19,24,15,21,38,12];
        $desktop=ceil($widths[$shown%count($widths)]*$table_scale).'vw';
        $sizes=substr($sizes,0,strrpos($sizes,', ')+2).$desktop;
    }
    if($loading==='lazy')$sizes='auto, '.$sizes;
    $attrs=['alt'=>$alt,'loading'=>$loading,'sizes'=>$sizes];
    if(!$shown&&$eager)$attrs['fetchpriority']='high';
    if($settings)$settings[1]=$sizes;
    $image=$settings?sb_source_image($id,$settings,$alt,$loading,!$shown&&$eager):sb_grid_image($id,$attrs);
    return $loading==='lazy'?sb_mobile_preview($image,(int)sb_mobile_settings()['preview_width']):$image;
}
function gallery($key,$fallback,$page=null) {
    $views=$key==='home'?sb_home_screens():sb_series_screens($key);
    $canvas=$key==='home'||$views;
    $pairs=$key==='home'?sb_home_pair_panel():sb_series_pair_panel($views,gallery_ids($key));
    // A pairs-only portfolio has no second set of prints to browse.
    if($pairs&&$views===['pairs']&&!sb_studio_preview())return $pairs.'<div class="hs-gallery" hidden></div>';
    $pairs_open=$pairs&&($views?$views[0]==='pairs':sb_home_pairs_open());
    $photo_actions=sb_front_photo_actions($key);
    $fields=caption_settings();
    $seriesLinks=[];
    $titles=caption_series($key,$seriesLinks);
    $images='';
    $ids=gallery_ids($key);
    $stories=$key==='home'?sb_story_links(array_diff($ids,array_keys($seriesLinks))):[];
    $link_to_story=$key==='home'&&sb_mobile_settings()['photo_link']==='story';
    $settings=sb_source_settings($key,$sizes,$page,count($ids));
    sb_prime_photos($ids);
    $default_alt=sb_gallery_alt_default($key);
    $variants=sb_variants();
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $opening=$views[0]??($canvas?sb_home_views($grid)[0]:'');
    if($opening==='pairs')$opening=$views[1]??'clean';
    $table_scale=$opening==='table'?(int)$grid['grid_home_scale']/100:null;
    $fixed_grid=$opening==='clean'&&$grid['grid_home_clean_scroll']==='down';
    $masonry_columns=$fixed_grid&&$grid['grid_home_clean_down_layout']==='masonry'
        ?min(8,count($ids),(int)$grid['grid_home_rows']):0;
    if($fixed_grid){
        $sizes=sb_clean_grid_sizes($grid,count($ids));
    }
    $home_formats=$canvas?sb_clean_formats($grid['grid_home_clean_formats']):[];
    $mobileTable=!$pairs_open&&$key==='home'&&in_array($grid['grid_home_phone'],['table','offset'],true)&&class_exists('WP_HTML_Tag_Processor');
    $eager=$key==='home'&&$grid['grid_home_tablet']!=='auto'?10:8;
    // Let the browser schedule later prints after layout instead of competing with the first photos.
    if($mobileTable)$eager=4;
    if($pairs_open)$eager=0;
    $cards=[];
    $shown=0;
    foreach ($ids as $id) {
        $src=sb_full($id);
        if (!$src || !wp_attachment_is_image($id)) continue;
        $alt=sb_gallery_photo_alt($id,$default_alt);
        $img=sb_gallery_image($id,$settings,$sizes,$alt,$shown,$eager,$table_scale);
        if(!$img)continue;
        if($masonry_columns&&$shown<$eager)$img=sb_masonry_preview($img,$masonry_columns,$sizes);
        if($fixed_grid&&$shown>=$eager&&str_contains($img,' sizes="auto, ')){
            $img=sb_clean_image_sizes(str_replace(' sizes="auto, ',' data-sb-grid sizes="auto, ',$img));
        }
        if($mobileTable&&$shown<36){
            $tag=new \WP_HTML_Tag_Processor($img);
            if($tag->next_tag('IMG')){
                $width=(int)$tag->get_attribute('width');
                $height=(int)$tag->get_attribute('height');
                $cards[]=['tag'=>$tag,'ratio'=>$width>0&&$height>0?$width/$height:1];
            }
        }
        $shown++;
        $sample = !$settings&&$canvas ? wp_get_attachment_image_url($id,'medium') : '';
        $hint = $sample ? ' data-sample="'.esc_url(wp_make_link_relative($sample)).'"' : '';
        $hint.=sb_candidates($id,$variants,$canvas);
        $auto_format=sb_nearest_home_format($id,$home_formats);
        if($auto_format!=='')$hint.=' data-home-format="'.esc_attr($auto_format).'"';
        if(!empty($seriesLinks[$id]))$hint.=' data-series="'.esc_url($seriesLinks[$id],['http','https']).'"';
        elseif(!empty($stories[$id]))$hint.=' data-story="'.esc_url($stories[$id],['http','https']).'"';
        $caption=photo_caption($id,$fields,$titles);
        if ($caption!=='') $hint.=' data-caption="'.esc_attr($caption).'"';
        $point=get_post_meta($id,'_smartbeaver_ps_focus',true);
        if(is_array($point)&&isset($point[0],$point[1])){
            $hint.=' style="--sb-fx:'.min(100,absint($point[0])).'%;--sb-fy:'.min(100,absint($point[1])).'%"';
        }
        $href=$link_to_story?($seriesLinks[$id]??$stories[$id]??$src):$src;
        if($href!==$src)$hint.=' data-full="'.esc_url($src).'"';
        if($photo_actions&&current_user_can('edit_post',$id)){
            ob_start();
            sb_front_photo_menu($id,$key,$alt);
            $actions=ob_get_clean();
            $images.='<div class="hs-shot sb-admin-shot"'.$hint.'><a class="sb-photo-link" href="'.esc_url($href).'">'.$img.'</a>'.$actions.'</div>';
        }else{
            $images.='<a class="hs-shot"'.$hint.' href="'.esc_url($href).'">'.$img.'</a>';
        }
    }
    if (!$pairs && !$settings && !$images && !isset(get_option('smartbeaver_ps_photos',[])[$key])) return $fallback;
    return $pairs.sb_mobile_priority_hint($cards,$grid).'<div class="hs-gallery"'.($pairs_open?' hidden':'').'>'.$images.'</div>';
}
function keys_ready() {
    return is_callable(['GenerateBlocks_Pro_Form_Turnstile','get_site_key'])
        && is_callable(['GenerateBlocks_Pro_Form_Turnstile','get_secret_key'])
        && \GenerateBlocks_Pro_Form_Turnstile::get_site_key() && \GenerateBlocks_Pro_Form_Turnstile::get_secret_key();
}
function contact_privacy_url(){
    foreach(array_filter([(int)get_option('wp_page_for_privacy_policy'),pages()['privacy']??0]) as $id){
        $page=get_post($id);
        if($page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''){
            return get_permalink($id);
        }
    }
    return '';
}
function render_part($html,$block) {
    $part=$block['attrs']['htmlAttributes']['data-hs']??'';
    $key=role(get_queried_object_id());
    if ($key==='contact' && $part==='form') {
        if(has_block('generateblocks-pro/form-render',get_queried_object_id()))return str_contains($html,'<form')?$html:'';
        if(form_binding()['page']!==get_queried_object_id())return '';
        $native=bound_form();
        if($native)return $native;
        $email=configuration()['email'];
        return $email?'<div class="hs-fallback"><a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a></div>':'';
    }
    return $html;
}
function sb_enqueue_portfolio_styles($home){
    $css=panel_page_css().site_type_css().sb_layout_css();
    $size=max(44,min(56,(int)sb_mobile_settings()['tap_size']));
    $css.='#hs-site{--sb-menu-touch-size:'.$size.'px}';
    if((int)sb_mobile_settings()['viewer_size']===56)$css.='@media(max-width:700px){#hs-site dialog.hs-viewer button,#hs-site[data-phone] .hs-viewer button{min-width:56px;min-height:56px}}';
    $home_css=$home?file_get_contents(__DIR__.'/'.sb_asset_file('studio.css')):'';
    // An inline-only handle must be registered before it is enqueued.
    wp_register_style(BASE,$home_css?false:sb_asset_url('studio.css'),[],sb_portfolio_asset_version());
    wp_enqueue_style(BASE);
    $rgb=sscanf(backdrop()['color'],'#%02x%02x%02x');
    if($rgb&&($rgb[0]*54+$rgb[1]*183+$rgb[2]*19)<32768)$css.='#hs-site{color:white}#hs-site .hs-top{color:black} @media(min-width:701px){#hs-site:not(.hs-ready) .hs-top{color:white}#hs-site:not(.hs-ready) .hs-logo img[data-logo-ink="black"]{filter:invert(1)}}#hs-site .hs-form :is(input,textarea){background:transparent;color:inherit;border-color:currentColor}';
    wp_add_inline_style(BASE,$home_css.$css);
    if(get_option('smartbeaver_ps_type',[])&&class_exists('WP_Font_Face_Resolver')&&remove_action('wp_head','wp_print_font_faces',50)){
        add_action('wp_head',__NAMESPACE__.'\\sb_print_theme_fonts_with_swap',50);
    }
}
function sb_studio_preview($active=false): bool {
    static $preview=false;
    return $preview=$preview||$active;
}
add_action('template_redirect',static function(){
    if(!is_singular(['page','post'])||!role(get_queried_object_id()))return;
    if(!isset($_POST['smartbeaver_sb_nonce']))return;
    $nonce=sanitize_text_field(wp_unslash($_POST['smartbeaver_sb_nonce']));
    if($nonce===''||!wp_verify_nonce($nonce,'smartbeaver_ps_preview'))return;
    require_once __DIR__.'/tools.php';
    sb_render_studio_preview($nonce);
},1);
add_filter('template_include',static function($file) {
    if (!is_singular(['page','post']) || post_password_required()) return $file;
    $key=sb_portfolio_role(get_queried_object_id());
    if(!$key)return $file;
    wp_prime_option_caches(['smartbeaver_ps_mobile','smartbeaver_ps_series','smartbeaver_ps_navigation','smartbeaver_ps_layout','smartbeaver_ps_background','smartbeaver_ps_blur_px','smartbeaver_ps_links','smartbeaver_ps_backdrop','smartbeaver_ps_sticky_nav','smartbeaver_ps_menu_names','smartbeaver_ps_menu_open_targets','smartbeaver_ps_caption_fields','smartbeaver_ps_buttons']);
    $views=sb_series_screens($key);
    sb_enqueue_portfolio_styles($key==='home'||$views);
    if(($key==='home'&&sb_home_uses_pairs())||in_array('pairs',$views,true))sb_enqueue_pair_view();
    wp_enqueue_script(BASE,sb_frontend_script('studio'),[],sb_portfolio_asset_version(),true);
    if(sb_front_photo_actions($key)){
        sb_skip_page_cache();
        sb_enqueue_share_preview();
    }
    return __DIR__.'/portfolio.php';
},99);
// The toolbar and Studio share the same order, translations and available tabs.
function sb_studio_areas(){
    $areas=[
        'portfolio'=>['Portfolio',[
            'photos'=>sb_i('Galerien & Reihenfolge','Galleries & order',__('Galleries & order','smartbeaver')),
            'import'=>sb_i('Bilder importieren','Import images',__('Import images','smartbeaver')),
            'series'=>sb_i('Serien','Series',__('Series','smartbeaver'))
        ]],
        'design'=>[sb_i('Gestaltung','Design',__('Design','smartbeaver')),[
            'grid'=>sb_i('Galerielayouts','Gallery layouts',__('Gallery layouts','smartbeaver')),
            'background'=>sb_i('Hintergrund & Übergänge','Background & transitions',__('Background & transitions','smartbeaver')),
            'fonts'=>sb_i('Schriften','Fonts',__('Fonts','smartbeaver')),
            'design'=>sb_i('Designbibliothek','Design library',__('Design library','smartbeaver'))
        ]],
        'website'=>['Website',[
            'navigation'=>'Navigation',
            'pages'=>sb_i('Seiten','Pages',__('Pages','smartbeaver')),
            'social'=>sb_i('Social-Media-Profile','Social media profiles',__('Social media profiles','smartbeaver')),
            'contact'=>sb_i('Kontaktformulare','Contact forms',__('Contact forms','smartbeaver'))
        ]],
        'wordpress'=>['WordPress',[
            'wordpress'=>sb_i('WordPress-Einstellungen','WordPress settings',__('WordPress settings','smartbeaver'))
        ]],
        'privacy-security'=>['Tracking & Anti-Spam',[
            'tracking'=>sb_i('Tracking','Analytics',__('Analytics','smartbeaver')),
            'turnstile'=>'Anti-Spam'
        ]],
        'optimize'=>[sb_i('Optimierung','Optimization',__('Optimization','smartbeaver')),[
            'health'=>sb_i('Gesundheitscheck','Health check',__('Health check','smartbeaver')),
            'cleanup'=>sb_i('Alte Bildgrößen','Old image sizes',__('Old image sizes','smartbeaver')),
            'optimize'=>sb_i('Cache & Mediathek','Cache & media library',__('Cache & media library','smartbeaver')),
            'lazy'=>'Lazy Loading',
            'rendering'=>'Rendering',
            'images'=>sb_i('Bildgrößen','Image sizes',__('Image sizes','smartbeaver')),
            'mobile'=>sb_i('Mobile Optimierung','Mobile optimization',__('Mobile optimization','smartbeaver'))
        ]],
        'system'=>['System',[
            'check'=>sb_i('Galerieauswahl prüfen','Review gallery selection',__('Review gallery selection','smartbeaver')),
            'types'=>sb_i('Umwandeln','Convert',__('Convert','smartbeaver')),
            'history'=>sb_i('Verlauf','History',__('History','smartbeaver')),
            'mcp'=>sb_i('MCP-Anbindung','MCP connection',__('MCP connection','smartbeaver')),
            'updates'=>'Updates',
            'project'=>sb_i('SmartBeaver unterstützen','Support SmartBeaver',__('Support SmartBeaver','smartbeaver'))
        ]]
    ];
    $setup=sb_i('Einrichtung','Setup',__('Setup','smartbeaver'));
    if(sb_setup_ready())$areas['system'][1]=['setup'=>$setup]+$areas['system'][1];
    else $areas=['setup'=>[$setup,['setup'=>$setup]]]+$areas;
    if(!forms_available())unset($areas['website'][1]['contact']);
    if(!sb_tracking_allowed()){
        unset($areas['privacy-security'][1]['tracking']);
        $areas['privacy-security'][0]='Anti-Spam';
    }
    return $areas;
}
// WordPress initializes the toolbar on both the dashboard and the public site.
add_action('admin_bar_init',static function(){
    if(is_network_admin() || is_user_admin() || !current_user_can('manage_options')) return;
    $areas=sb_studio_areas();
    $headings='';
    foreach($areas as $area=>[$title,$items]){
        if(count($items)===1&&isset($items[$area]))continue;
        $headings.='#wpadminbar #wp-admin-bar-smartbeaver-area-'.$area.'::before{content:'.wp_json_encode($title,JSON_HEX_TAG).'}';
    }
    wp_add_inline_style('admin-bar','
        #wpadminbar li#wp-admin-bar-smartbeaver{display:block;margin-inline:12px}
        #wpadminbar #wp-admin-bar-smartbeaver>.ab-item{padding-inline:12px}
        #wpadminbar #wp-toolbar #wp-admin-bar-smartbeaver .ab-icon{display:grid;place-items:center;height:100%;margin:0;padding:0}
        #wpadminbar #wp-admin-bar-smartbeaver img{width:28px;height:28px;object-fit:contain}
        #wpadminbar #wp-admin-bar-smartbeaver>.ab-sub-wrapper{
            grid-template-columns:repeat(2,1fr);column-gap:12px;padding:4px 8px 8px;box-sizing:border-box;
            max-height:calc(100vh - 48px);max-height:calc(100dvh - 48px);overflow:auto;overscroll-behavior:contain;inset-inline-start:0;inset-inline-end:auto
        }
        #wpadminbar #wp-admin-bar-smartbeaver>.ab-sub-wrapper[hidden]{display:none}
        #wpadminbar #wp-admin-bar-smartbeaver.hover>.ab-sub-wrapper:not([hidden]),
        #wpadminbar.nojs #wp-admin-bar-smartbeaver:hover>.ab-sub-wrapper{display:grid}
        #wpadminbar #wp-admin-bar-smartbeaver .ab-submenu::before{
            display:block;padding:4px 10px 2px;color:inherit;opacity:.85;
            font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;line-height:20px
        }
        #wpadminbar #wp-admin-bar-smartbeaver .ab-submenu a[aria-current]{font-weight:600;text-decoration:underline;text-underline-offset:3px}
        @media(max-width:782px){
            #wpadminbar li#wp-admin-bar-smartbeaver{position:static;margin-inline:6px}
            #wpadminbar #wp-admin-bar-smartbeaver>.ab-sub-wrapper{inset-inline-start:0;inset-inline-end:auto;width:min(100vw,520px);min-width:0}
            #wpadminbar #wp-admin-bar-smartbeaver .ab-submenu::before{padding-inline:16px}
        }
        @media(max-width:519px){
            #wpadminbar #wp-admin-bar-smartbeaver>.ab-sub-wrapper{grid-template-columns:1fr}
        }
    '.$headings);
    add_action('admin_bar_menu',static function($bar)use($areas){
        $settings_icon=add_query_arg('ver',sb_version(),plugins_url('smartbeaver-settings.png',__FILE__));
        $icon='<img src="'.esc_url($settings_icon).'" width="28" height="28" alt="">';
        $label=sb_i('SmartBeaver-Einstellungen','SmartBeaver settings',__('SmartBeaver settings','smartbeaver'));
        $url=admin_url('admin.php?page=smartbeaver-studio');
        $bar->add_node([
            'id'=>BASE,
            'href'=>$url,
            'title'=>'<span class="ab-icon" aria-hidden="true">'.$icon.'</span><span class="screen-reader-text">'.esc_html($label).'</span>',
            'meta'=>['title'=>$label,'menu_title'=>$label,'tabindex'=>0]
        ]);
        foreach($areas as $area=>[,$items]){
            $group=BASE.'-area-'.$area;
            $bar->add_group(['id'=>$group,'parent'=>BASE]);
            foreach($items as $slug=>$label){
                $bar->add_node([
                    'id'=>BASE.'-tab-'.$slug,'parent'=>$group,
                    'title'=>esc_html($label),'href'=>$url.'#'.$slug,'meta'=>['tabindex'=>0]
                ]);
            }
        }
    },32);
});
if (is_admin()) require __DIR__.'/admin.php';


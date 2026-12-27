<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_HIDE_FEATURED = '_smartbeaver_sb_featured_layout';
function sb_featured_defaults(){
    return (array)get_option('smartbeaver_ps_featured_layout',[])+['post'=>true,'page'=>true];
}
function sb_featured_choice($id){
    $value=get_post_meta($id,SB_HIDE_FEATURED,true);
    return in_array($value,['hide','show'],true)?$value:'inherit';
}
function sb_register_featured_visibility(){
    foreach(['post','page'] as $type){
        register_post_meta($type,SB_HIDE_FEATURED,[
            'type'=>'string','single'=>true,'default'=>'inherit','show_in_rest'=>['schema'=>['type'=>'string','enum'=>['inherit','show','hide']]],
            'auth_callback'=>static fn($allow,$key,$id)=>current_user_can('edit_post',$id),
        ]);
    }
}
add_action('init',__NAMESPACE__.'\\sb_register_featured_visibility');
add_action('enqueue_block_editor_assets',static function(){
    $screen=get_current_screen();
    if(!$screen||$screen->base!=='post'||!in_array($screen->post_type,['post','page'],true))return;
    wp_enqueue_script(BASE.'-featured-layout',sb_asset_url('featured-layout.js'),
        ['wp-plugins','wp-editor','wp-components','wp-element','wp-data'],sb_version(),true);
    wp_add_inline_script(BASE.'-featured-layout','window.smartbeaverFeaturedDefaults='.wp_json_encode(sb_featured_defaults()).';','before');
});

// Suppress the singular header only. Keep the attachment, social metadata and query cards.
function sb_featured_layout_hidden($id){
    if(is_admin()||is_feed()||wp_is_json_request()||!is_singular(['post','page'])||!$id||$id!==get_queried_object_id())return false;
    $choice=sb_featured_choice($id);
    return $choice==='inherit'?!sb_featured_defaults()[get_post_type($id)]:$choice==='hide';
}
add_filter('has_post_thumbnail',static function($has,$post){
    if(!$has||doing_filter('the_content'))return $has;
    foreach(['generate_after_header','generate_before_content','generate_before_entry_title','generate_after_entry_header','generate_before_main_content','generate_after_entry_title'] as $hook){
        if(doing_action($hook)&&sb_featured_layout_hidden((int)get_post_field('ID',$post)))return false;
    }
    return $has;
},99,2);
add_filter('generate_featured_image_output',static function($html){
    return !doing_filter('the_content')&&sb_featured_layout_hidden((int)get_the_ID())?'':$html;
});
add_filter('render_block_core/post-featured-image',static function($html,$block,$instance){
    if(doing_filter('the_content')||isset($instance->context['queryId']))return $html;
    return sb_featured_layout_hidden((int)($instance->context['postId']??0))?'':$html;
},10,3);
// GeneratePress Premium also emits resized images without using the thumbnail hooks.
// Match the theme's single-view wrapper, never the asset URL (also used in galleries).
function sb_strip_featured_header(string $html): string {
    if(!str_contains($html,'page-header-image'))return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    while($tags->next_tag(['tag_name'=>'DIV','class_name'=>'featured-image'])){
        if(!$tags->has_class('page-header-image')&&!$tags->has_class('page-header-image-single'))continue;
        // Mark an actual HTML element so identical text in scripts and comments is untouched.
        $marker='data-sb-header-'.bin2hex(random_bytes(8));
        $tags->set_attribute($marker,'1');
        $attr='(?:[^<>"\x27]++|"[^"]*"|\x27[^\x27]*\x27)*';
        $pattern='~<div\b(?=[^<>]*\b'.$marker.'="1")'.$attr.'>\s*(?:<a\b'.$attr.'>\s*)?(?:<picture\b'.$attr.'>\s*(?:<source\b'.$attr.'>\s*)*)?<img\b'.$attr.'>\s*(?:</picture>\s*)?(?:</a>\s*)?</div>~i';
        $result=preg_replace($pattern,'',$tags->get_updated_html(),1,$count);
        return $result!==null&&$count===1?$result:$html;
    }
    return $html;
}
add_action('wp_before_include_template',static function(){
    if(sb_featured_layout_hidden(get_queried_object_id())){
        add_filter('wp_template_enhancement_output_buffer',__NAMESPACE__.'\\sb_strip_featured_header',1);
    }
},20);

function sb_featured_image_form($id,$tab){
    if(!current_user_can('edit_post',$id)||!post_type_supports(get_post_type($id),'thumbnail'))return;
    $current=(int)get_post_thumbnail_id($id);
    $preview=$current?wp_get_attachment_image_url($current,'thumbnail'):'';
    $reported=absint(sb_admin_query_text('featured_saved'))===$id;
    $keys=array_intersect(array_merge(array_keys(sb_preview_sizes()),['medium_large','large']),array_keys((wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes())));
    ?>
    <details class="sb-featured-image" <?php if($reported)echo 'open'; ?>>
        <summary><?php echo $current?esc_html(sb_i('Beitragsbild bearbeiten','Edit featured image',__('Edit featured image','smartbeaver'))):esc_html(sb_i('Beitragsbild festlegen','Set featured image',__('Set featured image','smartbeaver'))); ?></summary>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-featured-image data-sizes="<?php echo esc_attr(implode(',',$keys)); ?>">
            <input type="hidden" name="action" value="smartbeaver_ps_featured_image">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($id); ?>">
            <input type="hidden" name="return_tab" value="<?php echo esc_attr($tab); ?>">
            <input type="hidden" name="previous" value="<?php echo esc_attr($current); ?>">
            <?php $hidden=sb_featured_choice($id); ?>
            <input type="hidden" name="previous_hidden" value="<?php echo esc_attr($hidden); ?>">
            <p><label><?php echo esc_html(sb_i('Bild im Layout','Image in layout',__('Image in layout','smartbeaver'))); ?>
                <select name="featured_visibility">
                <?php foreach(['inherit'=>sb_i('Globaler Standard','Global default',__('Global default','smartbeaver')),'show'=>sb_i('Anzeigen','Show',__('Show','smartbeaver')),'hide'=>sb_i('Ausblenden','Hide',__('Hide','smartbeaver'))] as $value=>$label): ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($hidden,$value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
                </select></label></p>
            <input type="hidden" name="image_id" value="<?php echo esc_attr($current); ?>">
            <?php wp_nonce_field('smartbeaver_ps_featured_image_'.$id); ?>
            <p data-featured-preview <?php if(!$preview)echo 'hidden'; ?>>
                <img alt="" width="80" height="80" <?php if($preview): ?>src="<?php echo esc_url($preview); ?>"<?php endif; ?>>
            </p>
            <p class="sb-tools">
                <?php if(current_user_can('upload_files')): ?>
                <button type="button" class="button" data-featured-pick><?php echo esc_html(sb_i('Bild auswählen','Choose image',__('Choose image','smartbeaver'))); ?></button>
                <?php endif; ?>
                <button type="button" class="button" data-featured-clear <?php if(!$current)echo 'hidden'; ?>><?php echo esc_html(sb_i('Entfernen','Remove',__('Remove','smartbeaver'))); ?></button>
                <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Beitragsbild speichern','Save featured image',__('Save featured image','smartbeaver'))); ?></button>
                <button type="button" class="button" data-featured-optimize <?php if(!$current||!$keys)echo 'disabled'; ?>><?php echo esc_html(sb_i('Fehlende Größen ergänzen','Generate missing sizes',__('Generate missing sizes','smartbeaver'))); ?></button>
            </p>
            <p role="status"><?php if($reported)echo esc_html(sb_i('Beitragsbild gespeichert.','Featured image saved.',__('Featured image saved.','smartbeaver'))); ?></p>
        </form>
    </details>
    <?php
}

add_action('admin_post_smartbeaver_ps_featured_image',static function(){
    $id=absint($_POST['post_id']??0);
    check_admin_referer('smartbeaver_ps_featured_image_'.$id);
    $type=get_post_type($id);
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!in_array($type,['post','page'],true)||!post_type_supports($type,'thumbnail')){
        wp_die('403','',['response'=>403]);
    }
    $current=(int)get_post_thumbnail_id($id);
    $visibility=isset($_POST['previous_hidden']);
    $before=sb_featured_choice($id);
    $hide=sb_post_text($_POST,'featured_visibility','inherit');
    if($visibility&&($_POST['previous_hidden']!==$before||!in_array($hide,['inherit','hide','show'],true))){
        wp_die(esc_html(sb_i('Layout wurde geändert. Bitte neu laden.','Layout changed. Reload the page.',__('Layout changed. Reload the page.','smartbeaver'))),['response'=>409,'back_link'=>true]);
    }
    $image=absint($_POST['image_id']??0);
    if($image&&(!wp_attachment_is_image($image)||!current_user_can('read_post',$image)||!wp_get_attachment_image($image,'thumbnail'))){
        wp_die(esc_html(sb_i('Das ausgewählte Bild ist nicht verfügbar.','The selected image is unavailable.',__('The selected image is unavailable.','smartbeaver'))),'',['response'=>400,'back_link'=>true]);
    }
    if($current!==$image){
        if($current!==absint($_POST['previous']??0))wp_die(esc_html(sb_i('Das Beitragsbild wurde inzwischen geändert. Bitte neu laden.','The featured image has changed. Reload the page.',__('The featured image has changed. Reload the page.','smartbeaver'))),'',['response'=>409,'back_link'=>true]);
        if($image)set_post_thumbnail($id,$image);
        else delete_post_thumbnail($id);
        if((int)get_post_thumbnail_id($id)!==$image)wp_die(esc_html(sb_i('Das Beitragsbild konnte nicht gespeichert werden.','The featured image could not be saved.',__('The featured image could not be saved.','smartbeaver'))),'',['response'=>500,'back_link'=>true]);
    }
    if($visibility&&$hide!==$before){
        update_post_meta($id,SB_HIDE_FEATURED,$hide);
        if(sb_featured_choice($id)!==$hide)wp_die('Layout',['response'=>500,'back_link'=>true]);
        clean_post_cache($id);
    }
    if($current!==$image||($visibility&&$hide!==$before))sb_clear_cache();
    $tab=sb_post_text($_POST,'return_tab')==='series'?'series':'pages';
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&featured_saved='.$id.'#'.$tab));
});

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_featured_image_form($id,$tab){
    if(!current_user_can('edit_post',$id)||!post_type_supports(get_post_type($id),'thumbnail'))return;
    $current=(int)get_post_thumbnail_id($id);
    $preview=$current?wp_get_attachment_image_url($current,'thumbnail'):'';
    $reported=absint(sb_admin_query_text('featured_saved'))===$id;
    $keys=array_intersect(array_merge(array_keys(sb_preview_sizes()),['medium_large','large']),array_keys(wp_get_registered_image_subsizes()));
    ?>
    <details class="sb-featured-image" <?php if($reported)echo 'open'; ?>>
        <summary><?php echo $current?esc_html(sb_i('Beitragsbild bearbeiten','Edit featured image')):esc_html(sb_i('Beitragsbild festlegen','Set featured image')); ?></summary>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-featured-image data-sizes="<?php echo esc_attr(implode(',',$keys)); ?>">
            <input type="hidden" name="action" value="ps_featured_image">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($id); ?>">
            <input type="hidden" name="return_tab" value="<?php echo esc_attr($tab); ?>">
            <input type="hidden" name="previous" value="<?php echo esc_attr($current); ?>">
            <input type="hidden" name="image_id" value="<?php echo esc_attr($current); ?>">
            <?php wp_nonce_field('ps_featured_image_'.$id); ?>
            <p data-featured-preview <?php if(!$preview)echo 'hidden'; ?>>
                <img alt="" width="80" height="80" <?php if($preview): ?>src="<?php echo esc_url($preview); ?>"<?php endif; ?>>
            </p>
            <p class="sb-tools">
                <?php if(current_user_can('upload_files')): ?>
                <button type="button" class="button" data-featured-pick><?php echo esc_html(sb_i('Bild auswählen','Choose image')); ?></button>
                <?php endif; ?>
                <button type="button" class="button" data-featured-clear <?php if(!$current)echo 'hidden'; ?>><?php echo esc_html(sb_i('Entfernen','Remove')); ?></button>
                <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Beitragsbild speichern','Save featured image')); ?></button>
                <button type="button" class="button" data-featured-optimize <?php if(!$current||!$keys)echo 'disabled'; ?>><?php echo esc_html(sb_i('Fehlende Größen ergänzen','Generate missing sizes')); ?></button>
            </p>
            <p role="status"><?php if($reported)echo esc_html(sb_i('Beitragsbild gespeichert.','Featured image saved.')); ?></p>
        </form>
    </details>
    <?php
}

add_action('admin_post_ps_featured_image',static function(){
    $id=absint($_POST['post_id']??0);
    check_admin_referer('ps_featured_image_'.$id);
    $type=get_post_type($id);
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!in_array($type,['post','page'],true)||!post_type_supports($type,'thumbnail')){
        wp_die('403','',['response'=>403]);
    }
    $current=(int)get_post_thumbnail_id($id);
    $image=absint($_POST['image_id']??0);
    if($image&&(!wp_attachment_is_image($image)||!current_user_can('read_post',$image)||!wp_get_attachment_image($image,'thumbnail'))){
        wp_die(esc_html(sb_i('Das ausgewählte Bild ist nicht verfügbar.','The selected image is unavailable.')),'',['response'=>400,'back_link'=>true]);
    }
    if($current!==$image){
        if($current!==absint($_POST['previous']??0))wp_die(esc_html(sb_i('Das Beitragsbild wurde inzwischen geändert. Bitte neu laden.','The featured image has changed. Reload the page.')),'',['response'=>409,'back_link'=>true]);
        if($image)set_post_thumbnail($id,$image);
        else delete_post_thumbnail($id);
        if((int)get_post_thumbnail_id($id)!==$image)wp_die(esc_html(sb_i('Das Beitragsbild konnte nicht gespeichert werden.','The featured image could not be saved.')),'',['response'=>500,'back_link'=>true]);
        sb_clear_cache();
    }
    $tab=sb_post_text('return_tab')==='series'?'series':'pages';
    sb_saved(admin_url('admin.php?page=ps-studio&featured_saved='.$id.'#'.$tab));
});

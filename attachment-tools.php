<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

add_action('admin_enqueue_scripts',static function($screen){
    global $post;
    if($screen!=='post.php'||!$post||$post->post_type!=='attachment'||!wp_attachment_is_image($post->ID)||!current_user_can('edit_post',$post->ID))return;
    wp_enqueue_script(BASE.'-attachment',sb_asset_url('attachment-tools.js'),[],sb_version().'-r6',true);
    wp_enqueue_style(BASE.'-attachment',sb_asset_url('attachment-tools.css'),[],sb_version());
});

add_action('edit_form_after_title',static function($post){
    $id=(int)$post->ID;
    if($post->post_type!=='attachment'||!wp_attachment_is_image($id)||!current_user_can('edit_post',$id))return;
    $can_optimize=current_user_can('manage_options')&&current_user_can('upload_files')&&in_array($post->post_mime_type,['image/jpeg','image/webp','image/avif','image/png'],true);
    $actual=$can_optimize&&current_user_can('delete_post',$id)?sb_photo_type($id):'';
    $formats=$actual?sb_photo_formats($actual):[];
    $stamp=$formats?sb_photo_stamp($id):'';
    $meta=$stamp?wp_get_attachment_metadata($id,true):[];
    ?>
    <section id="sb-attachment-tools" lang="<?php echo esc_attr(sb_languages()['admin']); ?>" aria-labelledby="sb-attachment-heading">
        <h2 id="sb-attachment-heading">SmartBeaver</h2>
        <?php if($stamp&&!empty($meta['width'])&&!empty($meta['height'])): ?>
        <p><button class="button button-primary" type="button" data-edit-photo="<?php echo (int)$id; ?>"
            data-url="<?php echo esc_url(wp_get_attachment_url($id)); ?>"
            data-width="<?php echo (int)$meta['width']; ?>" data-height="<?php echo (int)$meta['height']; ?>"
            data-format="<?php echo esc_attr(substr($actual,6)); ?>"
            data-types="<?php echo esc_attr(implode(',',$formats)); ?>"
            data-filesize="<?php echo esc_attr(size_format(wp_filesize(get_attached_file($id,true)),1)); ?>"
            data-quality="<?php echo (int)get_option('smartbeaver_ps_webp_quality',82); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_replace_photo_'.$id)); ?>"
            data-stamp="<?php echo esc_attr($stamp); ?>"><?php echo esc_html(sb_i('Zuschneiden & umwandeln','Crop & convert',__('Crop & convert','smartbeaver'))); ?></button></p>
        <?php endif; ?>
        <div class="sb-attachment-fields" data-hide-model="<?php echo get_post_meta($id,'_smartbeaver_ps_model_display',true)==='hide'?'1':'0'; ?>">
            <?php foreach(['model'=>sb_i('Modellname','Model name',__('Model name','smartbeaver')),'series'=>sb_i('Serienname','Series name',__('Series name','smartbeaver'))] as $name=>$label): ?>
                <label><?php echo esc_html($label); ?>
                    <input type="text" class="regular-text" data-label="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr('attachments['.$id.'][smartbeaver_ps_'.$name.'_label]'); ?>" value="<?php echo esc_attr(get_post_meta($id,'_smartbeaver_ps_'.$name.'_label',true)); ?>">
                </label>
            <?php endforeach; ?>
        </div>
        <p class="description" id="sb-attachment-alt-help"><?php echo esc_html(sb_i('Verwende nur zur Veröffentlichung freigegebene Namen. Bei leerem Alternativtext kombiniert SmartBeaver Modell- und Serienname für seine Galerien. Ohne eingetragenen Seriennamen verwendet es den Galerienamen.','Use only names approved for publication. When alt text is empty, SmartBeaver combines the model and series names for its galleries. If no series name is entered, it uses the gallery name.',__('Use only names approved for publication. When alt text is empty, SmartBeaver combines the model and series names for its galleries. If no series name is entered, it uses the gallery name.','smartbeaver'))); ?></p>
        <?php if($can_optimize): ?>
            <p><button class="button" type="button" data-optimize-photo="<?php echo esc_attr($id); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_image_check')); ?>"><?php echo esc_html(sb_i('Für SmartBeaver optimieren','Optimize for SmartBeaver',__('Optimize for SmartBeaver','smartbeaver'))); ?></button></p>
            <p class="description"><?php echo esc_html(sb_i('Ergänzt fehlende Bildgrößen. Das Original bleibt erhalten.','Generates missing image sizes and keeps the original.',__('Generates missing image sizes and keeps the original.','smartbeaver'))); ?></p>
            <p role="status" data-photo-status></p>
        <?php endif; ?>
    </section>
    <?php
});

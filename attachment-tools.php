<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

add_action('admin_enqueue_scripts',static function($screen){
    global $post;
    if($screen!=='post.php'||!$post||$post->post_type!=='attachment'||!wp_attachment_is_image($post->ID)||!current_user_can('edit_post',$post->ID))return;
    wp_enqueue_script(BASE.'-attachment',plugins_url('attachment-tools.js',__FILE__),[],sb_version(),true);
    wp_enqueue_style(BASE.'-attachment',plugins_url('attachment-tools.css',__FILE__),[],sb_version());
});

add_action('edit_form_after_title',static function($post){
    $id=(int)$post->ID;
    if($post->post_type!=='attachment'||!wp_attachment_is_image($id)||!current_user_can('edit_post',$id))return;
    $can_optimize=current_user_can('manage_options')&&current_user_can('upload_files')&&in_array($post->post_mime_type,['image/jpeg','image/webp','image/avif','image/png'],true);
    ?>
    <section id="sb-attachment-tools" lang="<?php echo esc_attr(sb_languages()['admin']); ?>" aria-labelledby="sb-attachment-heading">
        <h2 id="sb-attachment-heading">SmartBeaver</h2>
        <div class="sb-attachment-fields" data-hide-model="<?php echo get_post_meta($id,'_ps_model_display',true)==='hide'?'1':'0'; ?>">
            <?php foreach(['model'=>sb_i('Modellname','Model name'),'series'=>sb_i('Serienname','Series name')] as $name=>$label): ?>
                <label><?php echo esc_html($label); ?>
                    <input type="text" class="regular-text" data-label="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr('attachments['.$id.'][ps_'.$name.'_label]'); ?>" value="<?php echo esc_attr(get_post_meta($id,'_ps_'.$name.'_label',true)); ?>">
                </label>
            <?php endforeach; ?>
        </div>
        <p class="description" id="sb-attachment-alt-help"><?php echo esc_html(sb_i('Verwende nur zur Veröffentlichung freigegebene Namen. Bei leerem Alternativtext kombiniert SmartBeaver Modell- und Serienname für seine Galerien. Ohne eingetragenen Seriennamen verwendet es den Galerienamen.','Use only names approved for publication. When alt text is empty, SmartBeaver combines the model and series names for its galleries. If no series name is entered, it uses the gallery name.')); ?></p>
        <?php if($can_optimize): ?>
            <p><button class="button" type="button" data-optimize-photo="<?php echo esc_attr($id); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_image_check')); ?>"><?php echo esc_html(sb_i('Für SmartBeaver optimieren','Optimize for SmartBeaver')); ?></button></p>
            <p class="description"><?php echo esc_html(sb_i('Ergänzt fehlende Bildgrößen. Das Original bleibt erhalten.','Generates missing image sizes and keeps the original.')); ?></p>
            <p role="status" data-photo-status></p>
        <?php endif; ?>
    </section>
    <?php
});

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_filter('default_hidden_meta_boxes',static function($hidden,$screen){
    if($screen->id!=='dashboard')return $hidden;
    return array_values(array_unique(array_merge($hidden,['dashboard_primary','dashboard_quick_press'])));
},10,2);

add_action('wp_dashboard_setup',static function(){
    if(!current_user_can('manage_options'))return;
    wp_add_dashboard_widget(BASE.'_dashboard','SmartBeaver',__NAMESPACE__.'\\sb_dashboard_widget',null,null,'normal','high');
});
add_action('admin_enqueue_scripts',static function($screen){
    if($screen!=='index.php'||is_network_admin()||is_user_admin()||!current_user_can('manage_options'))return;
    wp_enqueue_style(BASE.'-dashboard',plugins_url('dashboard.css',__FILE__),[],sb_version());
});

function sb_dashboard_widget(){
    $assigned=pages();
    $home=(int)($assigned['home']??0);
    $jpeg_count=0;
    if(current_user_can('upload_files')){
        $attachments=wp_count_attachments('image/jpeg');
        $jpeg_count=(int)($attachments->{'image/jpeg'}??0);
    }
    $links=[
        'photos'=>sb_i('Fotos auswählen und sortieren','Choose and sort photos'),
        'series'=>sb_i('Serien verwalten','Manage series'),
        'check'=>sb_i('Galerie-Check','Gallery check'),
    ];
    $drafts=[];
    $published=0;
    foreach(series_keys() as $key){
        $id=(int)($assigned[$key]??0);
        $status=get_post_status($id);
        if($status==='publish')$published++;
        if($status==='draft'&&current_user_can('edit_post',$id))$drafts[]=$id;
    }
    ?>
    <div class="sb-dashboard">
    <div class="sb-dashboard-heading">
        <img src="<?php echo esc_url(sb_logo_url()); ?>" width="64" height="64" alt="">
        <div>
            <h3><?php echo esc_html(sb_i('Portfolio-Startseite','Portfolio homepage')); ?></h3>
            <p class="sb-dashboard-version"><?php echo esc_html(sprintf(sb_i('Installierte Version %s','Installed version %s'),sb_version())); ?></p>
            <?php if($home): sb_wizard_page_status($home); else: ?>
                <p><?php echo esc_html(sb_i('Wähle im Einrichtungsassistenten eine Startseite für dein Portfolio.','Choose a portfolio homepage in the setup assistant.')); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php if($home||$jpeg_count): ?>
        <dl class="sb-dashboard-metrics">
            <?php if($home): ?>
            <div><dt><?php echo esc_html(sb_i('Fotos auf der Startseite','Homepage photos')); ?></dt><dd><?php echo esc_html(number_format_i18n(count(gallery_ids('home')))); ?></dd></div>
            <div><dt><?php echo esc_html(sb_i('Veröffentlichte Serien','Published series')); ?></dt><dd><?php echo esc_html(number_format_i18n($published)); ?></dd></div>
            <?php endif; ?>
            <?php if($jpeg_count): ?>
            <div><dt><?php echo esc_html(sb_i('JPEGs zur WebP-Optimierung','JPEGs to review for WebP')); ?></dt><dd><?php echo esc_html(number_format_i18n($jpeg_count)); ?></dd></div>
            <?php endif; ?>
        </dl>
    <?php endif; ?>
    <?php if($drafts): ?>
        <h3><?php echo esc_html(sb_i('Serienentwürfe','Series drafts')); ?></h3>
        <ul class="ul-disc sb-dashboard-drafts">
            <?php foreach(array_slice($drafts,0,3) as $id): ?>
                <li><a href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>"><?php echo esc_html(get_the_title($id)?:sb_i('Unbenannt','Untitled')); ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if($home||$jpeg_count): ?>
        <div class="sb-dashboard-actions">
            <?php foreach($home?$links:[] as $tab=>$label): ?>
                <a class="button<?php echo $tab==='photos'?' button-primary':''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=ps-studio#'.$tab)); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
            <?php if($jpeg_count&&wp_image_editor_supports(['mime_type'=>'image/webp'])): ?>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ps-studio&jpeg_scan=1#optimize')); ?>"><?php echo esc_html(sb_i('Jetzt optimieren','Optimize now')); ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if(!sb_setup_ready()): ?>
        <p class="sb-dashboard-setup"><a class="<?php echo $home?'':'button button-primary'; ?>" href="<?php echo esc_url(sb_wizard_url()); ?>"><?php echo esc_html(sb_i('Einrichtungsassistent öffnen','Open setup assistant')); ?></a></p>
    <?php endif; ?>
    </div>
    <?php
}

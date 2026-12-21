<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_mobile_defaults(){
    return ['tap_size'=>44,'photo_link'=>'image'];
}

function sb_mobile_settings(){
    return get_option('ps_mobile',[])+sb_mobile_defaults();
}

function sb_mobile_panel(){
    $settings=sb_mobile_settings();
    ?>
    <h2><?php echo sb_i('Mobile Optimierung','Mobile optimization'); ?></h2>
    <?php if(isset($_GET['mobile_saved'])): ?><p role="status"><?php echo sb_i('Einstellungen gespeichert.','Settings saved.'); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ps_mobile">
        <?php wp_nonce_field('ps_mobile'); ?>
        <p><label><?php echo sb_i('Mindestgröße des mobilen Menüknopfs','Minimum mobile menu button size'); ?>
            <select name="tap_size">
                <?php foreach([44,48,56] as $px): ?>
                    <option value="<?php echo $px; ?>" <?php selected($settings['tap_size'],$px); ?>><?php echo $px; ?> × <?php echo $px; ?> px</option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label><?php echo sb_i('Linkziel der Startseitenfotos','Homepage photo link destination'); ?>
            <select name="photo_link">
                <option value="image" <?php selected($settings['photo_link'],'image'); ?>><?php echo sb_i('Bilddatei','Image file'); ?></option>
                <option value="story" <?php selected($settings['photo_link'],'story'); ?>><?php echo sb_i('Zugeordnete Serie oder Beitrag, sonst Bilddatei','Linked series or post, otherwise the image file'); ?></option>
            </select>
        </label></p>
        <p><?php echo sb_i('Das Linkziel ist für Suchmaschinen und das Öffnen im neuen Tab verfügbar. Ein normaler Klick in der interaktiven Galerie öffnet wie gewohnt das Vollbild.','The link destination is available to search engines and for opening in a new tab. A regular click in the interactive gallery still opens the full-screen viewer.'); ?></p>
        <p class="sb-tools">
            <button type="submit" class="button button-primary"><?php echo sb_i('Einstellungen speichern','Save settings'); ?></button>
            <button type="submit" class="button" name="recommended" value="1"><?php echo sb_i('Empfohlene Werte übernehmen','Apply recommended settings'); ?></button>
        </p>
    </form>
    <h3><?php echo sb_i('Responsive Vorschaubilder','Responsive preview images'); ?></h3>
    <p><?php echo sb_i('Ergänze bei vorhandenen Galeriefotos bei Bedarf die Vorschauen mit 320 und 480 Pixeln Breite.','Fill in missing 320- and 480-pixel previews for existing gallery photos when needed.'); ?></p>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ps-studio&sb_preview_sizes=1#images')); ?>"><?php echo sb_i('Vorschaubilder verwalten','Manage preview images'); ?></a>
    <?php
}

add_action('admin_post_ps_mobile',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('ps_mobile');
    $settings=sb_mobile_defaults();
    if(empty($_POST['recommended'])){
        $size=absint($_POST['tap_size']??0);
        $link=sanitize_key($_POST['photo_link']??'');
        if(!in_array($size,[44,48,56],true)||!in_array($link,['image','story'],true))wp_die('400','',['response'=>400]);
        $settings=['tap_size'=>$size,'photo_link'=>$link];
    }
    if(!update_option('ps_mobile',$settings,false)&&sb_mobile_settings()!==$settings)wp_die(sb_text('Speichern fehlgeschlagen.'));
    do_action('breeze_clear_all_cache');
    sb_saved(admin_url('admin.php?page=ps-studio&mobile_saved=1#mobile'));
});

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_mobile_defaults(){
    return ['tap_size'=>48,'photo_link'=>'image'];
}

function sb_mobile_settings(){
    return get_option('ps_mobile',[])+sb_mobile_defaults();
}

function sb_mobile_panel(){
    $settings=sb_mobile_settings();
    $current=(int)$settings['tap_size'];
    $larger=$current!==56;
    ?>
    <h2><?php echo esc_html(sb_i('Mobile Optimierung','Mobile optimization')); ?></h2>
    <?php if(sb_admin_query_flag('mobile_saved')): ?><p role="status"><?php echo esc_html(sb_i('Einstellungen gespeichert.','Settings saved.')); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ps_mobile">
        <?php wp_nonce_field('ps_mobile'); ?>
        <p><strong><?php echo esc_html(sb_i('Tippfläche der Menütaste','Menu button tap area')); ?></strong>
            <span><?php echo esc_html($current.' × '.$current.' px'); ?></span>
            <button type="submit" class="button" name="tap_size" value="<?php echo $larger?'56':'48'; ?>" aria-describedby="sb-mobile-tap-help">
                <?php echo esc_html($larger?sb_i('Größer','Larger'):sb_i('Standardgröße','Standard size')); ?>
            </button>
        </p>
        <p id="sb-mobile-tap-help" class="description"><?php echo esc_html(sb_i(
            '48 × 48 px sind Standard. Mit 56 × 56 px ist die Menütaste leichter zu treffen und braucht etwas mehr Platz.',
            'The standard is 48 × 48 px. At 56 × 56 px, the menu button is easier to tap and takes up a little more space.'
        )); ?></p>
        <p><label><?php echo esc_html(sb_i('Startseitenfoto im neuen Tab öffnen','Open homepage photo in a new tab')); ?>
            <select name="photo_link" aria-describedby="sb-mobile-link-help">
                <option value="image" <?php selected($settings['photo_link'],'image'); ?>><?php echo esc_html(sb_i('Bilddatei öffnen','Open image file')); ?></option>
                <option value="story" <?php selected($settings['photo_link'],'story'); ?>><?php echo esc_html(sb_i('Zur Serie oder zum Beitrag','Open series or post')); ?></option>
            </select>
        </label></p>
        <p id="sb-mobile-link-help" class="description"><?php echo esc_html(sb_i(
            'Beim Antippen öffnet sich das Foto immer im Vollbild. Diese Auswahl greift beim Öffnen im neuen Tab. Gibt es keine verknüpfte Serie oder keinen Beitrag, öffnet sich die Bilddatei.',
            'Tapping always opens the full-screen viewer. This choice applies when opening a new tab. If no series or post is linked, the image file opens.'
        )); ?></p>
        <p class="sb-tools">
            <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Einstellungen speichern','Save settings')); ?></button>
            <button type="submit" class="button" name="recommended" value="1"><?php echo esc_html(sb_i('Standardeinstellungen wiederherstellen','Restore defaults')); ?></button>
        </p>
    </form>
    <h3><?php echo esc_html(sb_i('Responsive Vorschaubilder','Responsive preview images')); ?></h3>
    <p><?php echo esc_html(sb_i('Ergänze bei vorhandenen Galeriefotos bei Bedarf die Vorschauen mit 320 und 480 Pixeln Breite.','Fill in missing 320- and 480-pixel previews for existing gallery photos when needed.')); ?></p>
    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ps-studio&sb_preview_sizes=1#images')); ?>"><?php echo esc_html(sb_i('Vorschaubilder verwalten','Manage preview images')); ?></a>
    <?php
}

add_action('admin_post_ps_mobile',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('ps_mobile');
    $settings=sb_mobile_defaults();
    if(empty($_POST['recommended'])){
        $size=absint($_POST['tap_size']??sb_mobile_settings()['tap_size']);
        $link=sanitize_key($_POST['photo_link']??'');
        if(!in_array($size,[44,48,56],true)||!in_array($link,['image','story'],true))wp_die('400','',['response'=>400]);
        $settings=['tap_size'=>$size,'photo_link'=>$link];
    }
    if(!update_option('ps_mobile',$settings,false)&&sb_mobile_settings()!==$settings)wp_die(esc_html(sb_text('Speichern fehlgeschlagen.')));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&mobile_saved=1#mobile'));
});

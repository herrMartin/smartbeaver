<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_in_media_settings(){
    return current_user_can('manage_options')&&sb_admin_query_text('sb_media_embed')==='1';
}

function sb_enqueue_media_settings(){
    wp_enqueue_script(BASE.'-media-settings',sb_asset_url('media-settings.js'),[],sb_version(),true);
    wp_enqueue_style(BASE.'-media-settings',sb_asset_url('media-settings.css'),[],sb_version());
}

add_action('load-options-media.php',static function(){
    if(!current_user_can('manage_options'))return;
    sb_enqueue_media_settings();
    add_settings_section('smartbeaver_media',sb_i('SmartBeaver-Medienwerkzeuge','SmartBeaver media tools'),
        __NAMESPACE__.'\\sb_media_settings_section','media');
});

function sb_media_settings_section(){
    $studio=admin_url('admin.php?page=ps-studio#images');
    $frame=add_query_arg('sb_media_embed','1',$studio);
    ?>
    <p><?php echo esc_html(sb_i(
        'Passe Bildhöhen und Galeriegrößen an, ergänze fehlende Kopien oder vergleiche JPEG oder PNG mit WebP. Die WordPress-Größen oben werden auch im Studio verwendet.',
        'Set image heights and gallery sizes, generate missing copies, or compare JPEG or PNG with WebP. The WordPress sizes above are shared with SmartBeaver Studio.'
    )); ?></p>
    <details class="sb-media-tools">
        <summary><?php echo esc_html(sb_i('Medienwerkzeuge anzeigen','Show media tools')); ?></summary>
        <iframe data-media-tools-src="<?php echo esc_url($frame); ?>" title="<?php echo esc_attr(sb_i('SmartBeaver-Medienwerkzeuge','SmartBeaver media tools')); ?>"></iframe>
    </details>
    <p><a href="<?php echo esc_url($studio); ?>"><?php echo esc_html(sb_i('Bildgrößen im SmartBeaver-Studio öffnen','Open image sizes in SmartBeaver Studio')); ?></a></p>
    <?php
}

add_filter('wp_redirect',static function($location){
    if(!current_user_can('manage_options')||sb_post_text('sb_media_embed')!=='1')return $location;
    $destination=wp_parse_url($location);
    $studio=wp_parse_url(admin_url('admin.php'));
    wp_parse_str($destination['query']??'',$query);
    if(($destination['host']??'')!==$studio['host']||($destination['path']??'')!==$studio['path']
        ||($query['page']??'')!=='ps-studio'
        ||!in_array($destination['fragment']??'',['images','optimize','mobile'],true))return $location;
    return add_query_arg('sb_media_embed','1',$location);
});

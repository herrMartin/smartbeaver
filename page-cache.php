<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_CACHE_PLUGIN='wp-super-cache/wp-cache.php';

function sb_page_cache_panel(){
    $active=is_plugin_active(SB_CACHE_PLUGIN);
    $installed=is_file(WP_PLUGIN_DIR.'/'.SB_CACHE_PLUGIN);
    $shares_dropin=!$active&&is_file(WP_CONTENT_DIR.'/advanced-cache.php');
    ?>
    <h3><?php echo esc_html(sb_i('Seiten-Cache','Page cache')); ?></h3>
    <p><?php echo esc_html(sb_i('WP Super Cache speichert fertige Seiten für Gäste. Änderungen in SmartBeaver leeren den Cache automatisch.','WP Super Cache stores rendered pages for visitors. SmartBeaver changes automatically clear the cache.')); ?></p>
    <?php if(sb_admin_query_flag('cache_cleared')): ?><p role="status"><?php echo esc_html(sb_i('Seiten-Cache geleert.','Page cache cleared.')); ?></p><?php endif; ?>
    <?php if($active): ?>
        <p><?php echo esc_html(sb_i(
            'Wähle in WP Super Cache den einfachen Modus und aktiviere den Cache nur für Gäste. SmartBeaver hält seine Kontaktseite frisch.',
            'In WP Super Cache, use Simple mode and cache pages only for visitors who are logged out. SmartBeaver keeps its Contact page fresh.'
        )); ?></p>
        <div class="sb-tools">
            <?php if(function_exists('wpsupercache_site_admin')&&wpsupercache_site_admin()): ?>
                <a class="button button-primary" href="<?php echo esc_url(admin_url('options-general.php?page=wpsupercache')); ?>"><?php echo esc_html(sb_i('Seiten-Cache konfigurieren','Configure page cache')); ?></a>
            <?php endif; ?>
            <?php if(function_exists('wp_cache_clear_cache')&&(!is_multisite()||is_super_admin())): ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="ps_clear_page_cache">
                    <?php wp_nonce_field('ps_clear_page_cache'); ?>
                    <button class="button"><?php echo esc_html(sb_i('Seiten-Cache leeren','Clear page cache')); ?></button>
                </form>
            <?php endif; ?>
            <a class="button" href="<?php echo esc_url(admin_url('site-health.php')); ?>"><?php echo esc_html(sb_i('Website-Zustand prüfen','Check Site Health')); ?></a>
        </div>
    <?php elseif($shares_dropin): ?>
        <p><?php echo esc_html(sb_i('WordPress hat bereits eine Cache-Komponente. Im Website-Zustand kannst du prüfen, ob sie Seiten ausliefert.','WordPress already has a page cache drop-in. Use Site Health to check whether it serves cached pages.')); ?></p>
        <a class="button" href="<?php echo esc_url(admin_url('site-health.php')); ?>"><?php echo esc_html(sb_i('Website-Zustand prüfen','Check Site Health')); ?></a>
    <?php elseif($installed&&current_user_can('activate_plugin',SB_CACHE_PLUGIN)): ?>
        <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'activate','plugin'=>SB_CACHE_PLUGIN],self_admin_url('plugins.php')),'activate-plugin_'.SB_CACHE_PLUGIN)); ?>"><?php echo esc_html(sb_i('WP Super Cache aktivieren','Activate WP Super Cache')); ?></a>
    <?php elseif(!$installed&&current_user_can('install_plugins')): ?>
        <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'install-plugin','plugin'=>'wp-super-cache'],self_admin_url('update.php')),'install-plugin_wp-super-cache')); ?>"><?php echo esc_html(sb_i('WP Super Cache installieren','Install WP Super Cache')); ?></a>
    <?php endif; ?>
    <?php
}

function sb_purge_super_cache(){
    if(function_exists('wp_cache_clear_cache'))wp_cache_clear_cache(is_multisite()?get_current_blog_id():0);
}

// SmartBeaver already signals cache invalidation for its settings and gallery edits here.
add_action('breeze_clear_all_cache',__NAMESPACE__.'\\sb_purge_super_cache');
add_action('customize_save_after',__NAMESPACE__.'\\sb_purge_super_cache');

add_action('admin_post_ps_clear_page_cache',static function(){
    if(!current_user_can('manage_options')||(is_multisite()&&!is_super_admin()))wp_die('403','',['response'=>403]);
    check_admin_referer('ps_clear_page_cache');
    if(!function_exists('wp_cache_clear_cache'))wp_die('503','',['response'=>503]);
    sb_purge_super_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&cache_cleared=1#optimize'));
});

function sb_skip_page_cache(){
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin signal to keep this response dynamic.
    if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
    if(!headers_sent())nocache_headers();
}

add_action('template_redirect',static function(){
    if(is_user_logged_in()||role(get_queried_object_id())==='contact'
        ||(is_singular()&&has_block('generateblocks-pro/form-render',get_queried_object_id()))){
        sb_skip_page_cache();
    }
},0);

add_filter('render_block_generateblocks-pro/form-render',static function($html){
    if($html!=='')sb_skip_page_cache();
    return $html;
});

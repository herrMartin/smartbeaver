<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_CACHE_PLUGIN='wp-super-cache/wp-cache.php';

function sb_cache_controls($plan){
    $b=$plan['bunny'];$r=$plan['redis'];
    $enabled=sb_cache_enabled($plan)&&sb_cache_can_purge();
    $targets=[];
    if(in_array($r,['prefix','database'],true))$targets[]=['Redis Object Cache',sb_i('Objekt-Cache','Object cache',__('Object cache','smartbeaver'))];
    foreach($plan['local'] as $label)$targets[]=[$label,sb_i('Cache-Plugin','Cache plugin',__('Cache plugin','smartbeaver'))];
    if($plan['cdn'])$targets[]=['BunnyCDN',sb_i('Aktiv','Enabled',__('Enabled','smartbeaver')).' · '.$b['host'].' · #'.$b['id']];
    $names=implode(' → ',array_column($targets,0));
    $button=count($targets)>1?sb_i('Alle Caches leeren','Purge all caches',__('Purge all caches','smartbeaver')):($plan['cdn']?sb_i('BunnyCDN-Cache leeren','Purge CDN cache',__('Purge CDN cache','smartbeaver')):($plan['local']?sb_i('Seiten-Cache leeren','Purge page cache',__('Purge page cache','smartbeaver')):sb_i('Redis-Cache leeren','Flush Redis cache',__('Flush Redis cache','smartbeaver'))));
    if($plan['manual']||in_array($b['state'],['setup','manual'],true))$button=sb_i('Verfügbare Caches leeren','Purge available caches',__('Purge available caches','smartbeaver'));
    ?>
    <div class="sb-purge" data-purge data-nonce="<?php echo esc_attr(wp_create_nonce(sb_cache_action($plan))); ?>" data-cdn="<?php echo $plan['cdn']?'1':'0'; ?>" data-targets="<?php echo esc_attr($names); ?>">
        <h3><?php echo esc_html(sb_i('Cache leeren','Clear cache',__('Clear cache','smartbeaver'))); ?></h3>
        <?php if($targets): ?>
            <ol>
                <?php foreach($targets as [$title,$detail]): ?>
                    <li><div><strong><?php echo esc_html($title); ?></strong><small><?php echo esc_html($detail); ?></small></div></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if(count($plan['local'])>1): ?>
            <p><?php echo esc_html(sb_i('Mehrere Cache-Plugins sind aktiv. Prüfe, ob sie dieselben Seiten speichern.','Several cache plugins are active. Check whether they cache the same pages.',__('Several cache plugins are active. Check whether they cache the same pages.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <?php if($r==='off'): ?>
            <p><?php echo esc_html(sb_i('Redis Object Cache ist installiert. WordPress verwendet den Redis-Objekt-Cache derzeit nicht.','Redis Object Cache is installed. WordPress is not currently using its Redis backend.',__('Redis Object Cache is installed. WordPress is not currently using its Redis backend.','smartbeaver'))); ?></p>
        <?php elseif($r==='cluster'): ?>
            <p><?php echo esc_html(sb_i('Richte für das Redis-Cluster ein eindeutiges Präfix mit selektivem Leeren ein. Das Leeren aller Knoten ist gesperrt.','Enable selective flushing with a unique prefix for this Redis cluster. Flushing all nodes is blocked.',__('Enable selective flushing with a unique prefix for this Redis cluster. Flushing all nodes is blocked.','smartbeaver'))); ?></p>
        <?php elseif($r==='disconnected'): ?>
            <p><?php echo esc_html(sb_i('Redis ist nicht erreichbar. Prüfe die Verbindung und lade die Seite neu. Die weiteren Schritte warten.','Redis is disconnected. Check the connection and reload. Further steps are on hold.',__('Redis is disconnected. Check the connection and reload. Further steps are on hold.','smartbeaver'))); ?></p>
        <?php elseif($r==='prefix'): ?>
            <p><?php echo esc_html(sb_i('Redis leert die Einträge mit dem eingerichteten Präfix. Es muss für diese Installation eindeutig sein.','Redis flushes entries with the configured prefix. It must be unique to this installation.',__('Redis flushes entries with the configured prefix. It must be unique to this installation.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <?php if($plan['manual']): ?>
            <p><?php echo esc_html(implode(', ',$plan['manual']).' · '.sb_i('Bitte separat prüfen und leeren.','Review and clear separately.',__('Review and clear separately.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <?php if($b['state']==='ready'&&!$plan['cdn']): ?>
            <p><?php echo esc_html('BunnyCDN · '.$b['host'].' · '.sb_i('Nach dem manuellen Schritt zuletzt bei Bunny leeren.','Purge in Bunny last, after the manual step.',__('Purge in Bunny last, after the manual step.','smartbeaver'))); ?></p>
        <?php elseif($b['state']==='manual'): ?>
            <p><?php echo esc_html('BunnyCDN · '.$b['host'].' · '.sb_i('Aktiv, aber ohne Zugriff auf die Zone. Leere sie zuletzt im Bunny-Dashboard.','Enabled without zone access. Purge last in your Bunny dashboard.',__('Enabled without zone access. Purge last in your Bunny dashboard.','smartbeaver'))); ?></p>
        <?php elseif($b['state']==='off'||$b['state']==='setup'): ?>
            <p><?php echo esc_html($b['state']==='off'?sb_i('BunnyCDN ist ausgeschaltet.','BunnyCDN is disabled.',__('BunnyCDN is disabled.','smartbeaver')):sb_i('Die BunnyCDN-Verbindung ist unvollständig. Prüfe die Einrichtung in bunny.net.','BunnyCDN setup is incomplete. Check your bunny.net settings.',__('BunnyCDN setup is incomplete. Check your bunny.net settings.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <?php if($enabled): ?>
            <p><?php echo esc_html(sb_i('Die Website kann beim nächsten Aufruf kurz langsamer sein.','Your site may briefly load more slowly on the next visit.',__('Your site may briefly load more slowly on the next visit.','smartbeaver'))); ?></p>
            <?php if(is_multisite()): ?><p><?php echo esc_html(sb_i('Gemeinsame Caches können das gesamte Netzwerk betreffen.','Shared caches can affect the entire network.',__('Shared caches can affect the entire network.','smartbeaver'))); ?></p><?php endif; ?>
            <?php if($r==='database'): ?>
                <p><?php echo esc_html(sb_i('Redis würde die ganze ausgewählte Datenbank leeren. Bei gemeinsam genutztem Redis zuerst eine eigene Datenbank oder ein eindeutiges Präfix mit selektivem Leeren einrichten.','Redis would flush the entire selected database. For shared Redis, first configure a dedicated database or a unique prefix with selective flushing.',__('Redis would flush the entire selected database. For shared Redis, first configure a dedicated database or a unique prefix with selective flushing.','smartbeaver'))); ?></p>
                <label><input type="checkbox" data-purge-scope autocomplete="off"><span><?php echo esc_html(sb_i('Diese Redis-Datenbank enthält ausschließlich Cache-Daten dieser WordPress-Installation.','This Redis database contains only cache data for this WordPress installation.',__('This Redis database contains only cache data for this WordPress installation.','smartbeaver'))); ?></span></label>
            <?php endif; ?>
            <div class="sb-tools">
                <button type="button" class="button button-primary" data-purge-button <?php disabled($r==='database'); ?>><?php echo esc_html($button); ?></button>
                <span data-purge-note role="status" aria-atomic="true"></span>
            </div>
        <?php elseif(!sb_cache_can_purge()): ?>
            <p><?php echo esc_html(sb_i('Zum Leeren sind Administratorrechte für die gesamte Installation erforderlich.','Clearing caches requires administrator access to the entire installation.',__('Clearing caches requires administrator access to the entire installation.','smartbeaver'))); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function sb_page_cache_panel(){
    $plan=sb_cache_plan();
    $active=is_plugin_active(SB_CACHE_PLUGIN);
    $installed=is_file(WP_PLUGIN_DIR.'/'.SB_CACHE_PLUGIN);
    $shares_dropin=!$active&&is_file(WP_CONTENT_DIR.'/advanced-cache.php');
    if($plan['local']||$plan['manual']||$plan['redis']!=='none'||$plan['bunny']['state']!=='none'){
        sb_cache_controls($plan);
        if($active&&function_exists('wpsupercache_site_admin')&&wpsupercache_site_admin()){
            echo '<a class="button" href="'.esc_url(admin_url('options-general.php?page=wpsupercache')).'">'.esc_html(sb_i('WP Super Cache einrichten','Configure WP Super Cache',__('Configure WP Super Cache','smartbeaver'))).'</a>';
        }
        if($active||$plan['local']||$plan['manual']||$plan['bunny']['state']==='ready')return;
    }
    ?>
    <h3><?php echo esc_html(sb_i('Seiten-Cache','Page cache',__('Page cache','smartbeaver'))); ?></h3>
    <?php if($active): ?>
        <p><?php echo esc_html(sb_i('WP Super Cache ist installiert. Aktiviere den Seiten-Cache für Gäste in seinen Einstellungen.','WP Super Cache is installed. Enable page caching for guests in its settings.',__('WP Super Cache is installed. Enable page caching for guests in its settings.','smartbeaver'))); ?></p>
        <a class="button" href="<?php echo esc_url(admin_url('options-general.php?page=wpsupercache')); ?>"><?php echo esc_html(sb_i('WP Super Cache einrichten','Configure WP Super Cache',__('Configure WP Super Cache','smartbeaver'))); ?></a>
    <?php elseif($shares_dropin): ?>
        <p><?php echo esc_html(sb_i('WordPress hat bereits eine Cache-Komponente. Im Website-Zustand kannst du prüfen, ob sie Seiten ausliefert.','WordPress already has a page cache drop-in. Use Site Health to check whether it serves cached pages.',__('WordPress already has a page cache drop-in. Use Site Health to check whether it serves cached pages.','smartbeaver'))); ?></p>
        <a class="button" href="<?php echo esc_url(admin_url('site-health.php')); ?>"><?php echo esc_html(sb_i('Website-Zustand prüfen','Check Site Health',__('Check Site Health','smartbeaver'))); ?></a>
    <?php elseif($installed&&current_user_can('activate_plugin',SB_CACHE_PLUGIN)): ?>
        <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'activate','plugin'=>SB_CACHE_PLUGIN],self_admin_url('plugins.php')),'activate-plugin_'.SB_CACHE_PLUGIN)); ?>"><?php echo esc_html(sb_i('WP Super Cache aktivieren','Activate WP Super Cache',__('Activate WP Super Cache','smartbeaver'))); ?></a>
    <?php elseif(!$installed&&current_user_can('install_plugins')): ?>
        <p><?php echo esc_html(sb_i('WP Super Cache speichert fertige Seiten für Gäste. Prüfe zuerst, ob dein Hoster das bereits übernimmt.','WP Super Cache stores rendered pages for visitors. First check whether your host already does this.',__('WP Super Cache stores rendered pages for visitors. First check whether your host already does this.','smartbeaver'))); ?></p>
        <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'install-plugin','plugin'=>'wp-super-cache'],self_admin_url('update.php')),'install-plugin_wp-super-cache')); ?>"><?php echo esc_html(sb_i('WP Super Cache installieren','Install WP Super Cache',__('Install WP Super Cache','smartbeaver'))); ?></a>
    <?php endif; ?>
    <?php
}

function sb_purge_super_cache(){
    if(function_exists('wp_cache_clear_cache'))wp_cache_clear_cache(is_multisite()?get_current_blog_id():0);
}

// SmartBeaver already signals cache invalidation for its settings and gallery edits here.
add_action(SmartBeaver_Integrations::PURGES['breeze'][0],__NAMESPACE__.'\\sb_purge_super_cache');
add_action('customize_save_after',__NAMESPACE__.'\\sb_purge_super_cache');


function sb_skip_page_cache(){
    // Respect cache controls already set by the host. Still send the HTTP headers.
    if (!defined(SmartBeaver_Integrations::PAGE_CACHE_BYPASS)) {
        define(SmartBeaver_Integrations::PAGE_CACHE_BYPASS, true);
    }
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

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_can_install_release(){
    return !is_multisite()&&current_user_can('manage_options')&&current_user_can('update_plugins')
        &&current_user_can('install_plugins')&&wp_is_file_mod_allowed('smartbeaver')&&function_exists('openssl_verify');
}

// Last ten public, stable releases at build time. This fallback contains no
// download URLs. The installer always fetches and verifies a fresh manifest.
function sb_release_notes(){
    return [
        '2.0.56'=>sb_i('Farbige Logos auf der Startseite','Color logos on the homepage',__('Color logos on the homepage','smartbeaver')),
        '2.0.55'=>sb_i('Galerien in Fensterbreite und WordPress-Menüeditor','Full-width galleries and the WordPress menu editor',__('Full-width galleries and the WordPress menu editor','smartbeaver')),
        '2.0.54'=>sb_i('Links im gleichen oder in einem neuen Tab öffnen','Open links in the same or a new tab',__('Open links in the same or a new tab','smartbeaver')),
        '2.0.53'=>sb_i('Breite des freien Leuchttischs auswählen','Choose the free light table width',__('Choose the free light table width','smartbeaver')),
        '2.0.52'=>sb_i('Passgenaue Seiten auf dem Leuchttisch','Light table images fit the page',__('Light table images fit the page','smartbeaver')),
        '2.0.51'=>sb_i('Sortierbare Menüpunkte und Untermenüs','Sortable menu items and submenus',__('Sortable menu items and submenus','smartbeaver')),
        '2.0.50'=>sb_i('Studiosprache und WebP-Übersicht','Studio language and WebP overview',__('Studio language and WebP overview','smartbeaver')),
        '2.0.49'=>sb_i('Seitenbreite und Anordnung der Social-Media-Icons','Site width and social icon layout',__('Site width and social icon layout','smartbeaver')),
        '2.0.48'=>sb_i('Dropdowns im Zusatzmenü','Additional menu dropdowns',__('Additional menu dropdowns','smartbeaver')),
        '2.0.47'=>sb_i('Zusätzliches WordPress-Menü','Additional WordPress menu',__('Additional WordPress menu','smartbeaver')),
    ];
}

function sb_release_list($refresh=false){
    $cache=get_transient('smartbeaver_sb_stable_releases');
    if(!$refresh&&!empty($cache['versions'])&&$cache['time']>time()-15*MINUTE_IN_SECONDS)return $cache;
    $response=wp_safe_remote_get('https://api.github.com/repos/herrMartin/smartbeaver/releases?per_page=20',[
        'user-agent'=>'SmartBeaver WordPress Updater','headers'=>['Accept'=>'application/vnd.github+json'],
        'timeout'=>8,'redirection'=>0,'limit_response_size'=>512*KB_IN_BYTES,
    ]);
    $versions=[];
    if(wp_remote_retrieve_response_code($response)===200){
        $entries=json_decode(wp_remote_retrieve_body($response),true);
        foreach(is_array($entries)?$entries:[] as $entry){
            if(($entry['draft']??true)!==false||($entry['prerelease']??true)!==false||
                !is_string($entry['tag_name']??null)||!preg_match('/^v(\d{1,5}\.\d{1,5}\.\d{1,5})$/D',$entry['tag_name'],$m))continue;
            $version=$m[1];
            $assets=[];
            foreach((array)($entry['assets']??[]) as $file){
                if(($file['state']??'')==='uploaded'&&is_string($file['name']??null))$assets[$file['name']]=true;
            }
            $versions[$version]=isset($assets['smartbeaver-manifest.json'],$assets['smartbeaver-'.$version.'.zip']);
        }
    }
    if(count($versions)<10){
        return ['versions'=>$cache['versions']??array_fill_keys(array_keys(sb_release_notes()),true),'offline'=>true];
    }
    uksort($versions,static fn($a,$b)=>version_compare($b,$a));
    $list=['versions'=>array_slice($versions,0,10,true),'time'=>time()];
    set_transient('smartbeaver_sb_stable_releases',$list,7*DAY_IN_SECONDS);
    return $list;
}

function sb_release_action($version){
    return 'smartbeaver_sb_install_release_'.sb_version().'_'.$version;
}

function sb_release_rows($versions,$can_install){
    $notes=sb_release_notes();
    foreach($versions as $version=>$available){
        $installed=$version===sb_version();
        $title=$notes[$version]??sb_i('Versionshinweise','Release notes',__('Release notes','smartbeaver'));
        ?>
        <li>
            <a href="<?php echo esc_url(SB_RELEASES.'tag/v'.$version); ?>" target="_blank" rel="noopener">
                <strong><?php echo esc_html($version); ?></strong>
                <span><?php echo esc_html($title); ?></span>
            </a>
            <?php if($installed): ?>
                <strong><?php echo esc_html(sb_i('Installiert','Installed',__('Installed','smartbeaver'))); ?></strong>
            <?php elseif(!$available): ?>
                <span><?php echo esc_html(sb_i('Paket fehlt','Missing package',__('Missing package','smartbeaver'))); ?></span>
            <?php elseif($can_install): ?>
                <button type="button" class="button" data-version="<?php echo esc_attr($version); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce(sb_release_action($version))); ?>"
                    aria-label="<?php echo esc_attr(sprintf(sb_i('Version %s installieren','Install version %s'),$version)); ?>">
                    <?php echo esc_html(sb_i('Installieren','Install',__('Install','smartbeaver'))); ?>
                </button>
            <?php endif; ?>
        </li>
        <?php
    }
}

add_action('wp_ajax_smartbeaver_sb_release_history',static function(){
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    check_ajax_referer('smartbeaver_sb_release_history','nonce');
    $list=sb_release_list(sb_post_text($_POST,'refresh')==='1');
    ob_start();
    sb_release_rows($list['versions'],sb_can_install_release());
    wp_send_json_success(['html'=>ob_get_clean(),'offline'=>!empty($list['offline'])]);
});

// Use the same one-plugin bulk path as WordPress's Plugins screen. Core checks
// compatibility, retains activation and makes a temporary backup for rollback.
function sb_apply_release($release,$path){
    $version=$release['version'];
    $upgrader=new \Plugin_Upgrader(new \WP_Ajax_Upgrader_Skin());
    $invalid=new \WP_Error('smartbeaver_sb_package',sb_i('Paket und Version stimmen nicht überein.','Package and version do not match.',__('Package and version do not match.','smartbeaver')));
    // Expose the exact package to this call only. Never persist an older
    // version as a pending update or replace the selected source.
    $offer=static function()use(&$offer,$release){
        remove_filter('pre_site_transient_update_plugins',$offer,PHP_INT_MAX);
        return (object)['response'=>[SB_PLUGIN=>(object)[
            'slug'=>BASE,'plugin'=>SB_PLUGIN,'new_version'=>$release['version'],'package'=>$release['package'],
        ]]];
    };
    $download=static function($reply,$package,$instance,$extra)use($release,$upgrader,$path,$invalid){
        if($instance!==$upgrader)return sb_download($reply,$package,$instance,$extra);
        if(is_wp_error($reply))return $reply;
        if(($extra['plugin']??'')!==SB_PLUGIN||$package!==$release['package']||
            !hash_equals($release['sha256'],hash_file('sha256',$path)))return $invalid;
        return $path;
    };
    $check=static function($source,$remote,$instance)use($version,$upgrader,$invalid){
        global $wp_filesystem;
        if(is_wp_error($source)||$instance!==$upgrader)return $source;
        $local=str_replace($wp_filesystem->wp_content_dir(),trailingslashit(WP_CONTENT_DIR),$source);
        $main=trailingslashit($local).BASE.'.php';
        if(basename(untrailingslashit($local))!==BASE||!is_file($main))return $invalid;
        $info=get_plugin_data($main,false,false);
        return $info['Version']===$version&&$info['Name']==='SmartBeaver'?$source:$invalid;
    };
    $verify=static function($status,$extra)use($version,$invalid){
        if(is_wp_error($status)||($extra['plugin']??'')!==SB_PLUGIN)return $status;
        $file=WP_PLUGIN_DIR.'/'.SB_PLUGIN;
        return is_file($file)&&get_plugin_data($file,false,false)['Version']===$version?$status:$invalid;
    };
    add_filter('pre_site_transient_update_plugins',$offer,PHP_INT_MAX);
    remove_filter('upgrader_pre_download',__NAMESPACE__.'\sb_download',99);
    add_filter('upgrader_pre_download',$download,PHP_INT_MAX,4);
    add_filter('upgrader_source_selection',$check,PHP_INT_MAX,3);
    add_filter('upgrader_post_install',$verify,PHP_INT_MAX,2);
    try{
        $results=$upgrader->bulk_upgrade([SB_PLUGIN]);
        $result=$results[SB_PLUGIN]??false;
        if(is_array($result)&&($result['destination_name']??'')===BASE)return true;
        if(has_action('shutdown',[$upgrader,'restore_temp_backup'])!==false){
            $restored=$upgrader->restore_temp_backup();
            if($restored!==true){
                remove_action('shutdown',[$upgrader,'delete_temp_backup'],100);
                return new \WP_Error('smartbeaver_sb_restore',sb_i('Die Wiederherstellung ist fehlgeschlagen. Prüfe die Plugin-Dateien und deine Sicherung.','Restoring the previous version failed. Check your plugin files and backup.',__('Restoring the previous version failed. Check your plugin files and backup.','smartbeaver')));
            }
            remove_action('shutdown',[$upgrader,'restore_temp_backup']);
        }
        return is_wp_error($result)?$result:new \WP_Error('smartbeaver_sb_install',sb_i('WordPress konnte die Version nicht installieren. Prüfe die Schreibrechte für Plugins.','WordPress could not install this version. Check plugin write permissions.',__('WordPress could not install this version. Check plugin write permissions.','smartbeaver')));
    }finally{
        remove_filter('pre_site_transient_update_plugins',$offer,PHP_INT_MAX);
        remove_filter('upgrader_pre_download',$download,PHP_INT_MAX);
        add_filter('upgrader_pre_download',__NAMESPACE__.'\sb_download',99,4);
        remove_filter('upgrader_source_selection',$check,PHP_INT_MAX);
        remove_filter('upgrader_post_install',$verify,PHP_INT_MAX);
        wp_clean_plugins_cache();
    }
}

function sb_install_release($version){
    if(!sb_can_install_release()||!preg_match('/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D',$version)||$version===sb_version()){
        return new \WP_Error('smartbeaver_sb_version',sb_i('Diese Version kann nicht installiert werden.','This version cannot be installed.',__('This version cannot be installed.','smartbeaver')));
    }
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/plugin.php';
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('auto_updater'))return new \WP_Error('smartbeaver_sb_busy',sb_i('Eine Aktualisierung läuft bereits. Versuche es später erneut.','An update is in progress. Try again later.',__('An update is in progress. Try again later.','smartbeaver')));
    $path=null;
    try{
        $url=SB_RELEASES.'download/v'.$version.'/smartbeaver-manifest.json';
        $release=sb_manifest(sb_github_get($url,SB_MANIFEST_LIMIT,10));
        if(!$release||$release['version']!==$version)return new \WP_Error('smartbeaver_sb_manifest',sb_i('Die signierte Versionsdatei ist nicht erreichbar oder ungültig.','The signed release manifest is unavailable or invalid.',__('The signed release manifest is unavailable or invalid.','smartbeaver')));
        $path=sb_release_file($release,'github');
        if(is_wp_error($path))return new \WP_Error('smartbeaver_sb_zip',sb_i('Das Paket konnte nicht geladen oder seine Prüfsumme nicht bestätigt werden.','The package download or checksum verification failed.',__('The package download or checksum verification failed.','smartbeaver')));
        if(get_plugin_data(WP_PLUGIN_DIR.'/'.SB_PLUGIN,false,false)['Version']!==sb_version()){
            return new \WP_Error('smartbeaver_sb_stale',sb_i('Die installierte Version hat sich geändert. Bitte neu laden.','The installed version changed. Please reload.',__('The installed version changed. Please reload.','smartbeaver')));
        }
        return sb_apply_release($release,$path);
    }finally{
        if(is_string($path)&&is_file($path))wp_delete_file($path);
        \WP_Upgrader::release_lock('auto_updater');
    }
}

add_action('wp_ajax_smartbeaver_sb_install_release',static function(){
    if(!sb_can_install_release())wp_send_json_error(null,403);
    // The target version is part of the nonce action. Accept only the
    // three numeric fields used by the signed release manifest.
    $version=filter_input(INPUT_POST,'version',FILTER_VALIDATE_REGEXP,[
        'options'=>['regexp'=>'/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D'],
    ]);
    if(!is_string($version)||!check_ajax_referer(sb_release_action($version),'nonce',false)){
        wp_send_json_error(null,403);
    }
    if(sb_post_text($_POST,'confirmed')!=='1')wp_send_json_error(null,403);
    $result=sb_install_release($version);
    if(is_wp_error($result))wp_send_json_error(wp_strip_all_tags($result->get_error_message()),409);
    sb_clear_cache();
    wp_send_json_success();
});

add_action('admin_enqueue_scripts',static function(){
    if(!wp_style_is(BASE.'-admin','enqueued'))return;
    wp_enqueue_style(BASE.'-releases',sb_asset_url('release-history.css'),[BASE.'-admin'],sb_version());
    wp_enqueue_script(BASE.'-releases',sb_asset_url('release-history.js'),['smartbeaver-ps-curate'],sb_version(),true);
});

function sb_release_panel($can_install){
    $github=sb_update_source()==='github';
    $auto=in_array(SB_PLUGIN,(array)get_site_option('auto_update_plugins',[]),true);
    ?>
    <section id="sb-release-history" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_release_history')); ?>"
        data-github="<?php echo $github?'1':'0'; ?>" aria-labelledby="sb-release-heading">
        <header>
            <h3 id="sb-release-heading"><?php echo esc_html(sb_i('Die letzten 10 stabilen Versionen','Last 10 stable releases',__('Last 10 stable releases','smartbeaver'))); ?></h3>
            <button type="button" class="button-link" data-refresh><?php echo esc_html(sb_i('Liste von GitHub abrufen','Refresh list from GitHub',__('Refresh list from GitHub','smartbeaver'))); ?></button>
        </header>
        <p class="description"><?php echo esc_html(sb_i('Die Versionslinks öffnen die Hinweise auf GitHub. Eine manuelle Installation über GitHub behält die gewählte Updatequelle und die Einstellung für automatische Updates bei.','Version links open the release notes on GitHub. Manual installation from GitHub keeps your selected update source and automatic update setting.',__('Version links open the release notes on GitHub. Manual installation from GitHub keeps your selected update source and automatic update setting.','smartbeaver'))); ?></p>
        <p role="status"><?php if(!$github)echo esc_html(sb_i('Lokale Liste. GitHub wird erst auf Anfrage kontaktiert.','Local list. GitHub is contacted only on request.',__('Local list. GitHub is contacted only on request.','smartbeaver'))); ?></p>
        <ol><?php sb_release_rows(array_fill_keys(array_keys(sb_release_notes()),true),$can_install); ?></ol>
        <?php if($can_install): ?>
        <dialog aria-labelledby="sb-release-confirm" aria-describedby="sb-release-warning">
            <form>
                <h3 id="sb-release-confirm"><?php echo esc_html(sb_i('SmartBeaver installieren','Install SmartBeaver',__('Install SmartBeaver','smartbeaver'))); ?></h3>
                <p><strong><?php echo esc_html(sb_version()); ?> → <span data-target></span></strong></p>
                <p id="sb-release-warning"><?php echo esc_html(sb_i('Die Installation ersetzt die Plugin-Dateien. In älteren Versionen können Funktionen wie diese Versionsliste fehlen. Sichere vorher deine Dateien und die Datenbank.','Installation replaces the plugin files. Older versions can lack newer features such as this release list. Back up your files and database first.',__('Installation replaces the plugin files. Older versions can lack newer features such as this release list. Back up your files and database first.','smartbeaver'))); ?></p>
                <?php if($auto): ?>
                    <p><?php echo esc_html(sb_i('Automatische Updates können die Version später wieder aktualisieren.','Automatic updates may upgrade this version again later.',__('Automatic updates may upgrade this version again later.','smartbeaver'))); ?></p>
                <?php endif; ?>
                <label><input type="checkbox" name="confirmed" value="1" required> <?php echo esc_html(sb_i('Ich habe eine aktuelle Sicherung.','I have a current backup.',__('I have a current backup.','smartbeaver'))); ?></label>
                <p role="status"></p>
                <footer>
                    <button type="button" class="button" data-cancel><?php echo esc_html(sb_i('Abbrechen','Cancel',__('Cancel','smartbeaver'))); ?></button>
                    <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Jetzt installieren','Install now',__('Install now','smartbeaver'))); ?></button>
                </footer>
            </form>
        </dialog>
        <?php endif; ?>
    </section>
    <?php
}

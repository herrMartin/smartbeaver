<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_MCP_ROLE='smartbeaver_mcp';
const SB_MCP_ADAPTER='mcp-adapter/mcp-adapter.php';
const SB_MCP_OAUTH='enable-abilities-for-mcp/enable-abilities-for-mcp.php';

function sb_mcp_mode(){
    return get_option('smartbeaver_ps_mcp_access','off');
}

function sb_mcp_supported(){
    return function_exists('wp_register_ability')&&version_compare(get_bloginfo('version'),'7.1','>=');
}

function sb_mcp_account_allowed($user){
    if(sb_mcp_admin_eligible($user)){
        $grant=get_user_meta($user->ID,sb_mcp_admin_key(),true);
        return is_string($grant)&&$grant!==''&&$grant===get_option('smartbeaver_ps_mcp_admin_generation','enabled');
    }
    return $user->roles===[SB_MCP_ROLE]&&user_can($user,'read')
        &&!user_can($user,'manage_options')&&!user_can($user,'edit_posts')&&!user_can($user,'unfiltered_html');
}
function sb_mcp_admin_key(){
    global $wpdb;
    return '_'.$wpdb->get_blog_prefix().'smartbeaver_sb_mcp_admin_access';
}
function sb_mcp_admin_eligible($user){
    return $user->ID>0&&in_array('administrator',$user->roles,true)
        &&!in_array(SB_MCP_ROLE,$user->roles,true)&&user_can($user,'manage_options');
}
function sb_mcp_save_access($mode,$admin){
    $user=wp_get_current_user();
    if($admin&&!sb_mcp_admin_eligible($user))return new \WP_Error('smartbeaver_ps_mcp_admin','Administrator required.');
    $result=sb_mcp_save_mode($mode);
    if(is_wp_error($result)||!sb_mcp_admin_eligible($user))return $result;
    if($admin&&$mode!=='off')update_user_meta($user->ID,sb_mcp_admin_key(),get_option('smartbeaver_ps_mcp_admin_generation','enabled'));
    else delete_user_meta($user->ID,sb_mcp_admin_key());
    if(sb_mcp_account_allowed($user)!==($admin&&$mode!=='off'))return new \WP_Error('smartbeaver_ps_mcp_admin_save','Check administrator access.');
    return true;
}

function sb_mcp_permission($write=false){
    $mode=sb_mcp_mode();
    return is_ssl()&&in_array($mode,['read','write'],true)&&(!$write||$mode==='write')
        &&sb_mcp_account_allowed(wp_get_current_user());
}

function sb_mcp_connection_status(){
    $status=['browser'=>false,'application_password'=>false];
    if(!current_user_can('manage_options')||!sb_mcp_supported()||!is_ssl()
        ||wp_parse_url(rest_url(),PHP_URL_SCHEME)!=='https'
        ||!in_array(sb_mcp_mode(),['read','write'],true)
        ||!(defined('WP_MCP_VERSION')||did_action('mcp_adapter_init'))){
        return $status;
    }

    $browser_ready=function_exists('ewpa_oauth_server_is_enabled')
        &&class_exists('\\WPMedia\\MCP\\OAuth\\Bootstrap')&&\ewpa_oauth_server_is_enabled();
    $application_passwords_available=wp_is_application_passwords_available();
    if(!$browser_ready&&!$application_passwords_available)return $status;

    foreach(array_merge([wp_get_current_user()],get_users(['role'=>SB_MCP_ROLE,'count_total'=>false])) as $user){
        if(!sb_mcp_account_allowed($user))continue;
        $status['browser']=$browser_ready;
        if($application_passwords_available&&wp_is_application_passwords_available_for_user($user)
            &&\WP_Application_Passwords::get_user_application_passwords($user->ID)){
            $status['application_password']=true;
            break;
        }
        if(!$application_passwords_available)break;
    }
    return $status;
}

function sb_mcp_status_badge($label){
    echo '<span class="sb-mcp-installed sb-mcp-status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>'.esc_html($label).'</span>';
}

function sb_mcp_copy_url($label,$route){
    ?>
    <div class="sb-mcp-copy">
        <label><?php echo esc_html($label); ?>
            <input type="url" class="regular-text" readonly value="<?php echo esc_url(rest_url($route)); ?>">
        </label>
        <button type="button" class="button" hidden data-copy-url
            data-copied="<?php echo esc_attr(sb_i('Adresse kopiert.','URL copied.',__('URL copied.','smartbeaver'))); ?>"
            data-manual="<?php echo esc_attr(sb_i('Adresse markiert. Du kannst sie jetzt kopieren.','URL selected. You can now copy it.',__('URL selected. You can now copy it.','smartbeaver'))); ?>"><?php echo esc_html(sb_i('Kopieren','Copy',__('Copy','smartbeaver'))); ?></button>
        <span role="status"></span>
    </div>
    <?php
}

function sb_mcp_choices(){
    return [
        'off'=>sb_i('Aus','Off',__('Off','smartbeaver')),
        'read'=>sb_i('Nur lesen','Read only',__('Read only','smartbeaver')),
        'write'=>sb_i('Lesen und ausgewählte Einstellungen ändern','Read and change selected settings',__('Read and change selected settings','smartbeaver')),
    ];
}

function sb_mcp_save_mode($mode){
    if(!current_user_can('manage_options')||!is_string($mode)||!isset(sb_mcp_choices()[$mode])){
        return new \WP_Error('smartbeaver_ps_mcp_invalid',sb_i('Wähle eine gültige MCP-Freigabe.','Choose a valid MCP access level.',__('Choose a valid MCP access level.','smartbeaver')));
    }
    if($mode!=='off'){
        if(!sb_mcp_supported()||wp_parse_url(home_url(),PHP_URL_SCHEME)!=='https'||!is_ssl()){
            return new \WP_Error('smartbeaver_ps_mcp_requirements',sb_i('Für die abgesicherte MCP-Verbindung brauchst du HTTPS und mindestens WordPress 7.1.','The restricted MCP connection requires HTTPS and WordPress 7.1 or later.',__('The restricted MCP connection requires HTTPS and WordPress 7.1 or later.','smartbeaver')));
        }
        add_role(SB_MCP_ROLE,'SmartBeaver MCP',['read'=>true]);
    }
    if($mode==='off')update_option('smartbeaver_ps_mcp_admin_generation',wp_generate_uuid4(),false);
    update_option('smartbeaver_ps_mcp_access',$mode,false);
    return sb_mcp_mode()===$mode?true:new \WP_Error('smartbeaver_ps_mcp_save',sb_i('Die MCP-Freigabe konnte nicht gespeichert werden.','Could not save MCP access.',__('Could not save MCP access.','smartbeaver')));
}

function sb_mcp_adapter_control(){
    if(!function_exists('is_plugin_active'))require_once ABSPATH.'wp-admin/includes/plugin.php';
    $active=is_plugin_active(SB_MCP_ADAPTER)||did_action('mcp_adapter_init');
    $installed=$active||is_file(WP_PLUGIN_DIR.'/'.SB_MCP_ADAPTER);
    if($installed){
        $status=$active?sb_i('MCP Adapter installiert und aktiv','MCP Adapter installed and active',__('MCP Adapter installed and active','smartbeaver')):
            sb_i('MCP Adapter installiert · Aktivierung erforderlich','MCP Adapter installed · activation required',__('MCP Adapter installed · activation required','smartbeaver'));
        echo '<p class="sb-mcp-installed"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> '.esc_html($status).'</p>';
        if($active)return;
    }
    sb_mcp_plugin_button(SB_MCP_ADAPTER,$installed,sb_i('Offiziellen MCP Adapter ansehen','View official MCP Adapter',__('View official MCP Adapter','smartbeaver')),
        sb_i('MCP Adapter installieren','Install MCP Adapter',__('Install MCP Adapter','smartbeaver')),sb_i('MCP Adapter aktivieren','Activate MCP Adapter',__('Activate MCP Adapter','smartbeaver')));
}

function sb_mcp_plugin_button($plugin,$installed,$label,$install_label,$activate_label){
    $slug=dirname($plugin);
    $url='https://wordpress.org/plugins/'.$slug.'/';
    if($installed&&current_user_can('activate_plugin',$plugin)){
        $url=wp_nonce_url(add_query_arg(['action'=>'activate','plugin'=>$plugin],self_admin_url('plugins.php')),'activate-plugin_'.$plugin);
        $label=$activate_label;
    }elseif(!$installed&&current_user_can('install_plugins')){
        $install_page=is_multisite()?network_admin_url('update.php'):admin_url('update.php');
        $url=wp_nonce_url(add_query_arg(['action'=>'install-plugin','plugin'=>$slug],$install_page),'install-plugin_'.$slug);
        $label=$install_label;
    }
    echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html($label).'</a></p>';
}

function sb_mcp_browser_control($ready){
    if(is_plugin_active(SB_MCP_OAUTH)){
        $url=admin_url('options-general.php?page=ewpa-settings#connection');
        $label=$ready?sb_i('Browser-Anmeldung verwalten','Manage browser sign-in',__('Manage browser sign-in','smartbeaver')):sb_i('Browser-Anmeldung einrichten','Set up browser sign-in',__('Set up browser sign-in','smartbeaver'));
        echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html($label).'</a></p>';
        return;
    }
    sb_mcp_plugin_button(SB_MCP_OAUTH,is_file(WP_PLUGIN_DIR.'/'.SB_MCP_OAUTH),
        sb_i('OAuth-Erweiterung ansehen','View OAuth add-on',__('View OAuth add-on','smartbeaver')),sb_i('OAuth-Erweiterung installieren','Install OAuth add-on',__('Install OAuth add-on','smartbeaver')),sb_i('OAuth-Erweiterung aktivieren','Activate OAuth add-on',__('Activate OAuth add-on','smartbeaver')));
}

function sb_mcp_enqueue_admin(){
    wp_enqueue_script(BASE.'-mcp-admin',sb_asset_url('mcp-admin.js'),[],sb_version(),true);
}

function sb_mcp_account_control(){
    if(!current_user_can('create_users'))return;
    if(sb_mcp_mode()==='off'||!get_role(SB_MCP_ROLE)){
        echo '<p class="description">'.esc_html(sb_i('Speichere zuerst eine Freigabe. Danach kannst du hier ein separates MCP-Konto anlegen.','Save an access level first. Then you can create a separate MCP account here.',__('Save an access level first. Then you can create a separate MCP account here.','smartbeaver'))).'</p>';
        return;
    }
    $url=wp_nonce_url(admin_url('user-new.php'),'smartbeaver_mcp_user','smartbeaver_mcp_nonce');
    echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html(sb_i('MCP-Konto anlegen','Create MCP account',__('Create MCP account','smartbeaver'))).'</a></p>';
}

add_action('load-user-new.php',static function(){
    if(!current_user_can('manage_options')||!current_user_can('create_users')||sb_mcp_mode()==='off'||!get_role(SB_MCP_ROLE))return;
    if(!isset($_SERVER['REQUEST_METHOD'])||sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))!=='GET')return;
    if(!wp_verify_nonce(sb_admin_query_text('smartbeaver_mcp_nonce'),'smartbeaver_mcp_user'))return;
    // Prefill the role on this instance of the native form. Do not change the stored site default.
    add_filter('pre_option_default_role',static fn()=>SB_MCP_ROLE);
});

function sb_mcp_fields(){
    $status=sb_mcp_connection_status();
    ?>
    <p><?php echo esc_html(sb_i('Über MCP können ChatGPT, Claude und andere Assistenten Galerien und Einstellungen aus SmartBeaver abrufen. Mit Schreibfreigabe können sie ausgewählte Einstellungen und die Fotoauswahl ändern.','With MCP, ChatGPT, Claude, and other assistants can read SmartBeaver galleries and settings. Write access lets them change selected settings and gallery photo selections.',__('With MCP, ChatGPT, Claude, and other assistants can read SmartBeaver galleries and settings. Write access lets them change selected settings and gallery photo selections.','smartbeaver'))); ?></p>
    <p><label><strong><?php echo esc_html(sb_i('Zugriff für Assistenten','Assistant access',__('Assistant access','smartbeaver'))); ?></strong>
        <select name="mcp_access">
            <?php foreach(sb_mcp_choices() as $mode=>$text): ?>
                <option value="<?php echo esc_attr($mode); ?>" <?php selected(sb_mcp_mode(),$mode); ?>><?php echo esc_html($text); ?></option>
            <?php endforeach; ?>
        </select>
    </label></p>
    <?php if(sb_mcp_admin_eligible(wp_get_current_user())): ?>
    <p><label><input type="checkbox" name="mcp_admin" value="1" <?php checked(sb_mcp_account_allowed(wp_get_current_user())); ?>>
    <strong><?php echo esc_html(sb_i('Mein Administratorkonto für SmartBeaver über MCP freigeben','Allow SmartBeaver MCP access for my administrator account',__('Allow SmartBeaver MCP access for my administrator account','smartbeaver'))); ?></strong></label></p>
    <p class="description"><?php echo esc_html(sb_i('Gilt auf dieser Website für alle MCP-Verbindungen deines Kontos. Die Auswahl oben begrenzt den Zugriff. Andere Administratoren müssen sich selbst freigeben. Entferne den Haken und speichere, um deine Freigabe zu widerrufen.','Applies to all MCP connections for your account on this site, subject to the access level above. Other administrators opt in separately. Clear the checkbox and save to revoke your access.',__('Applies to all MCP connections for your account on this site, subject to the access level above. Other administrators opt in separately. Clear the checkbox and save to revoke your access.','smartbeaver'))); ?></p>
    <?php endif; ?>
    <p class="description"><?php echo esc_html(sb_i('Optimierung über MCP unterstützt Lesen, Vorschau und bestätigte Änderungen. Eine neue Änderung benötigt den aktuellen Revisionswert.','MCP supports reading, previewing and confirming optimization changes. Each change requires the current revision.',__('MCP supports reading, previewing and confirming optimization changes. Each change requires the current revision.','smartbeaver'))); ?></p>
    <?php sb_mcp_adapter_control(); ?>
    <?php sb_mcp_account_control(); ?>
    <details class="sb-mcp-method">
        <summary>
            <?php echo esc_html(sb_i('ChatGPT oder Claude im Browser verbinden','Connect ChatGPT or Claude in a browser',__('Connect ChatGPT or Claude in a browser','smartbeaver'))); ?>
            <?php if($status['browser'])sb_mcp_status_badge(sb_i('WordPress-Anmeldung vorbereitet','WordPress sign-in ready',__('WordPress sign-in ready','smartbeaver'))); ?>
        </summary>
        <p><?php echo esc_html(sb_i('„Enable Abilities for MCP“ stellt das WordPress-Anmeldefenster bereit, in dem du ChatGPT oder Claude den Zugriff erlaubst.','Enable Abilities for MCP provides the WordPress sign-in window where you approve access for ChatGPT or Claude.',__('Enable Abilities for MCP provides the WordPress sign-in window where you approve access for ChatGPT or Claude.','smartbeaver'))); ?></p>
        <?php sb_mcp_browser_control($status['browser']); ?>
        <?php if($status['browser']): ?>
            <?php sb_mcp_copy_url(sb_i('Verbindungsadresse für ChatGPT und Claude','Connection URL for ChatGPT and Claude',__('Connection URL for ChatGPT and Claude','smartbeaver')),'mcp/mcp-oauth-server'); ?>
        <?php else: ?>
            <p><?php echo esc_html(sb_i('Aktiviere in der Erweiterung „claude.ai OAuth Custom Connector“. Speichere die SmartBeaver-Freigabe und lege ein separates MCP-Konto an. Danach kannst du die Verbindungsadresse hier kopieren.','In the add-on, enable claude.ai OAuth Custom Connector. Save the SmartBeaver access level and create a dedicated MCP account. You can then copy the connection URL here.',__('In the add-on, enable claude.ai OAuth Custom Connector. Save the SmartBeaver access level and create a dedicated MCP account. You can then copy the connection URL here.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <h3><?php echo esc_html(sb_i('In ChatGPT einstellen','Set up in ChatGPT',__('Set up in ChatGPT','smartbeaver'))); ?></h3>
        <p><?php echo esc_html(sb_i('Aktiviere für ChatGPT zusätzlich „ChatGPT & Other OAuth Connectors“ in der WordPress-Erweiterung. Falls ChatGPT beim Einrichten eine Rücksprungadresse anzeigt, übernimm diese exakt in die Liste der erlaubten Adressen der Erweiterung.','For ChatGPT, also enable ChatGPT & Other OAuth Connectors in the WordPress add-on. If ChatGPT shows a callback URL during setup, add that exact URL to the add-on’s allowlist.',__('For ChatGPT, also enable ChatGPT & Other OAuth Connectors in the WordPress add-on. If ChatGPT shows a callback URL during setup, add that exact URL to the add-on’s allowlist.','smartbeaver'))); ?></p>
        <ol>
            <li><?php echo esc_html(sb_i('Öffne in ChatGPT „Plugins“ und wähle über „+“ einen eigenen MCP-Server. Falls dein Arbeitsbereich noch „Apps“ verwendet, findest du den Einstieg unter „Apps → Erstellen“.','In ChatGPT, open Plugins and use the plus button to add a custom MCP server. If your workspace still uses Apps, go to Apps → Create.',__('In ChatGPT, open Plugins and use the plus button to add a custom MCP server. If your workspace still uses Apps, go to Apps → Create.','smartbeaver'))); ?></li>
            <li><?php echo esc_html(sb_i('Gib der Verbindung den Namen „SmartBeaver“. Füge die Verbindungsadresse von oben ein und wähle „OAuth“ als Anmeldung. Falls ChatGPT nach der Registrierungsmethode fragt, wähle „Dynamic Client Registration (DCR)“.','Name the connection SmartBeaver. Paste the connection URL from above and choose OAuth as the authentication method. If ChatGPT asks for a registration method, select Dynamic Client Registration (DCR).',__('Name the connection SmartBeaver. Paste the connection URL from above and choose OAuth as the authentication method. If ChatGPT asks for a registration method, select Dynamic Client Registration (DCR).','smartbeaver'))); ?></li>
            <li><?php echo esc_html(sb_i('Melde dich mit einem separaten SmartBeaver-MCP-Konto oder deinem freigegebenen Administratorkonto an. Bestätige den Zugriff in WordPress.','Sign in with a dedicated SmartBeaver MCP account or your opted-in administrator account and approve access in WordPress.',__('Sign in with a dedicated SmartBeaver MCP account or your opted-in administrator account and approve access in WordPress.','smartbeaver'))); ?></li>
        </ol>
        <p><a href="https://chatgpt.com/plugins" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Plugins in ChatGPT öffnen','Open Plugins in ChatGPT',__('Open Plugins in ChatGPT','smartbeaver'))); ?></a></p>
        <p><?php echo esc_html(sb_i('In Claude findest du die Einrichtung unter „Einstellungen → Konnektoren“. Verwende dieselbe Verbindungsadresse und melde dich mit dem MCP-Konto an.','In Claude, go to Settings → Connectors. Use the same connection URL and sign in with the MCP account.',__('In Claude, go to Settings → Connectors. Use the same connection URL and sign in with the MCP account.','smartbeaver'))); ?></p>
    </details>
    <details class="sb-mcp-method">
        <summary>
            <?php echo esc_html(sb_i('Mit einem Anwendungspasswort verbinden','Connect with an application password',__('Connect with an application password','smartbeaver'))); ?>
            <?php if($status['application_password'])sb_mcp_status_badge(sb_i('Anwendungspasswort eingerichtet','Application password set up',__('Application password set up','smartbeaver'))); ?>
        </summary>
        <p><?php echo esc_html(sb_i('Für MCP-Clients mit Anwendungspasswort genügt der offizielle MCP Adapter. Erstelle das Passwort im Profil des separaten MCP-Kontos und trage im Client den Benutzernamen, das Passwort und die folgende Adresse ein.','For MCP clients that support application passwords, the official MCP Adapter is sufficient. Create the password in the separate MCP account’s profile and enter the username, password, and following URL in your client.',__('For MCP clients that support application passwords, the official MCP Adapter is sufficient. Create the password in the separate MCP account’s profile and enter the username, password, and following URL in your client.','smartbeaver'))); ?></p>
        <?php sb_mcp_copy_url(sb_i('SmartBeaver-MCP-Adresse','SmartBeaver MCP URL',__('SmartBeaver MCP URL','smartbeaver')),'mcp/smartbeaver'); ?>
    </details>
    <p class="description"><?php echo esc_html(sb_i('Mit „Aus“ sperrst du den Zugriff auf SmartBeaver. Verbundene Apps und Anwendungspasswörter kannst du im Profil des MCP-Kontos widerrufen.','Choose Off to block access to SmartBeaver. You can revoke connected apps and application passwords from the MCP account profile.',__('Choose Off to block access to SmartBeaver. You can revoke connected apps and application passwords from the MCP account profile.','smartbeaver'))); ?></p>
    <?php
}

function sb_mcp_panel(){
    echo '<h2>'.esc_html(sb_i('MCP-Anbindung','MCP connection',__('MCP connection','smartbeaver'))).'</h2>';
    if(sb_admin_query_flag('mcp_saved'))echo '<p role="status">'.esc_html(sb_i('Freigabe gespeichert.','Access level saved.',__('Access level saved.','smartbeaver'))).'</p>';
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_mcp">
        <?php wp_nonce_field('smartbeaver_ps_mcp'); ?>
        <?php sb_mcp_fields(); ?>
        <?php submit_button(sb_i('Freigabe speichern','Save access level',__('Save access level','smartbeaver'))); ?>
    </form>
    <?php $entries=get_option('smartbeaver_ps_mcp_log',[]);
    if($entries): ?>
    <h3><?php echo esc_html(sb_i('Letzte Änderungen über MCP','Recent MCP changes',__('Recent MCP changes','smartbeaver'))); ?></h3>
    <ul class="ul-disc">
        <?php foreach(array_slice($entries,0,10) as $entry): ?>
            <li><?php echo esc_html(wp_date(get_option('date_format').' '.get_option('time_format'),$entry['time']).' · '.$entry['tool'].' · #'.$entry['user']); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif;
}

add_action('admin_post_smartbeaver_ps_mcp',static function(){
    check_admin_referer('smartbeaver_ps_mcp');
    $result=sb_mcp_save_access(sb_post_text($_POST,'mcp_access'),sb_post_text($_POST,'mcp_admin')==='1');
    if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&mcp_saved=1#mcp'));
});

add_action('wp_abilities_api_categories_init',static function(){
    if(sb_mcp_supported()&&sb_mcp_mode()!=='off')wp_register_ability_category('smartbeaver',[
        'label'=>'SmartBeaver',
        'description'=>'Portfolio galleries and settings managed by SmartBeaver.',
    ]);
});

add_action('wp_abilities_api_init',static function(){
    if(!sb_mcp_supported()||sb_mcp_mode()==='off')return;
    foreach(sb_mcp_tools() as $id=>[$label,$description,$input,$callback,$write]){
        wp_register_ability('smartbeaver/'.$id,[
            'label'=>$label,
            'description'=>$description,
            'category'=>'smartbeaver',
            'input_schema'=>$input,
            'permission_callback'=>static fn()=>sb_mcp_permission($write),
            'execute_callback'=>static fn($args)=>sb_mcp_execute($id,$callback,$write,$args??[]),
            'meta'=>[
                'show_in_rest'=>false,
                'mcp'=>['public'=>true],
                'annotations'=>['readonly'=>!$write,'destructive'=>$write,'idempotent'=>!$write,'open_world'=>false],
            ],
        ]);
    }
});

add_action('mcp_adapter_init',static function($adapter){
    if(sb_mcp_mode()==='off'||!sb_mcp_supported())return;
    $names=array_map(static fn($id)=>'smartbeaver/'.$id,array_keys(sb_mcp_tools()));
    $adapter->create_server(
        'smartbeaver','mcp','smartbeaver','SmartBeaver',
        'Access to your SmartBeaver portfolio and settings.',sb_version(),
        [\WP\MCP\Transport\HttpTransport::class],null,null,$names,[],[],
        static fn()=>sb_mcp_permission()
    );
});

function sb_mcp_restrict_abilities($result,$name){
    if(!in_array(SB_MCP_ROLE,wp_get_current_user()->roles,true))return $result;
    $connector_tools=['mcp-adapter/discover-abilities','mcp-adapter/get-ability-info','mcp-adapter/execute-ability'];
    if(sb_mcp_supported()&&sb_mcp_permission()&&(in_array($name,$connector_tools,true)||str_starts_with($name,'smartbeaver/')))return $result;
    return new \WP_Error('smartbeaver_ps_mcp_scope','This account only has access to SmartBeaver tools.', ['status'=>403]);
}
add_filter('wp_ability_permission_result',__NAMESPACE__.'\\sb_mcp_restrict_abilities',PHP_INT_MAX,2);
add_filter('wp_pre_execute_ability',__NAMESPACE__.'\\sb_mcp_restrict_abilities',PHP_INT_MAX,2);

function sb_mcp_execute($id,$callback,$write,$args){
    if(!sb_mcp_permission($write))return new \WP_Error('smartbeaver_ps_mcp_access','This SmartBeaver action is not enabled for this account.', ['status'=>403]);
    if(!$write)return $callback($args);
    if(($args['confirm']??null)!==true)return new \WP_Error('smartbeaver_ps_mcp_confirm','Confirm this change before applying it.', ['status'=>400]);
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('smartbeaver_ps_mcp_write',60))return new \WP_Error('smartbeaver_ps_mcp_busy','Another SmartBeaver change is in progress.', ['status'=>409]);
    try{
        if(!sb_mcp_permission(true))return new \WP_Error('smartbeaver_ps_mcp_access','SmartBeaver write access is disabled.', ['status'=>403]);
        $result=$callback($args);
        if(!is_wp_error($result)){
            $log=get_option('smartbeaver_ps_mcp_log',[]);
            array_unshift($log,['time'=>time(),'user'=>get_current_user_id(),'tool'=>$id]);
            update_option('smartbeaver_ps_mcp_log',array_slice($log,0,30),false);
        }
        return $result;
    }finally{
        \WP_Upgrader::release_lock('smartbeaver_ps_mcp_write');
    }
}

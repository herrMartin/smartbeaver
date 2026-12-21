<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_MCP_ROLE='smartbeaver_mcp';
const SB_MCP_ADAPTER='mcp-adapter/mcp-adapter.php';
const SB_MCP_OAUTH='enable-abilities-for-mcp/enable-abilities-for-mcp.php';

function sb_mcp_mode(){
    return get_option('ps_mcp_access','off');
}

function sb_mcp_supported(){
    return function_exists('wp_register_ability')&&version_compare(get_bloginfo('version'),'7.1','>=');
}

function sb_mcp_permission($write=false){
    $mode=sb_mcp_mode();
    return is_ssl()&&in_array($mode,['read','write'],true)&&(!$write||$mode==='write')
        &&wp_get_current_user()->roles===[SB_MCP_ROLE]&&current_user_can('read')
        &&!current_user_can('manage_options')&&!current_user_can('edit_posts')&&!current_user_can('unfiltered_html');
}

function sb_mcp_choices(){
    return [
        'off'=>sb_i('Aus','Off'),
        'read'=>sb_i('Nur lesen','Read only'),
        'write'=>sb_i('Lesen und ausgewählte Einstellungen ändern','Read and change selected settings'),
    ];
}

function sb_mcp_save_mode($mode){
    if(!current_user_can('manage_options')||!is_string($mode)||!isset(sb_mcp_choices()[$mode])){
        return new \WP_Error('ps_mcp_invalid',sb_i('Wähle eine gültige MCP-Freigabe.','Choose a valid MCP access level.'));
    }
    if($mode!=='off'){
        if(!sb_mcp_supported()||wp_parse_url(home_url(),PHP_URL_SCHEME)!=='https'||!is_ssl()){
            return new \WP_Error('ps_mcp_requirements',sb_i('Für die abgesicherte MCP-Verbindung brauchst du HTTPS und mindestens WordPress 7.1.','The restricted MCP connection requires HTTPS and WordPress 7.1 or later.'));
        }
        add_role(SB_MCP_ROLE,'SmartBeaver MCP',['read'=>true]);
    }
    update_option('ps_mcp_access',$mode,false);
    return sb_mcp_mode()===$mode?true:new \WP_Error('ps_mcp_save',sb_i('Die MCP-Freigabe konnte nicht gespeichert werden.','Could not save MCP access.'));
}

function sb_mcp_adapter_control(){
    if(!function_exists('is_plugin_active'))require_once ABSPATH.'wp-admin/includes/plugin.php';
    $active=is_plugin_active(SB_MCP_ADAPTER)||did_action('mcp_adapter_init');
    $installed=$active||is_file(WP_PLUGIN_DIR.'/'.SB_MCP_ADAPTER);
    if($installed){
        $status=$active?sb_i('MCP Adapter installiert und aktiv','MCP Adapter installed and active'):
            sb_i('MCP Adapter installiert · Aktivierung erforderlich','MCP Adapter installed · activation required');
        echo '<p class="sb-mcp-installed"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> '.esc_html($status).'</p>';
        if($active)return;
    }
    sb_mcp_plugin_button(SB_MCP_ADAPTER,$installed,sb_i('Offiziellen MCP Adapter ansehen','View official MCP Adapter'),
        sb_i('MCP Adapter installieren','Install MCP Adapter'),sb_i('MCP Adapter aktivieren','Activate MCP Adapter'));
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

function sb_mcp_browser_control(){
    if(is_plugin_active(SB_MCP_OAUTH)){
        $url=admin_url('options-general.php?page=ewpa-settings#connection');
        echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html(sb_i('Verbindung einrichten','Set up connection')).'</a></p>';
        return;
    }
    echo '<p>'.esc_html(sb_i('Installiere und aktiviere einmalig „Enable Abilities for MCP“, damit du dich beim Verbinden über WordPress anmelden kannst.','Install and activate Enable Abilities for MCP to sign in through WordPress when you connect.')).'</p>';
    sb_mcp_plugin_button(SB_MCP_OAUTH,is_file(WP_PLUGIN_DIR.'/'.SB_MCP_OAUTH),
        sb_i('OAuth-Erweiterung ansehen','View OAuth add-on'),sb_i('OAuth-Erweiterung installieren','Install OAuth add-on'),sb_i('OAuth-Erweiterung aktivieren','Activate OAuth add-on'));
}

function sb_mcp_enqueue_admin(){
    wp_enqueue_script(BASE.'-mcp-admin',plugins_url('mcp-admin.js',__FILE__),[],sb_version(),true);
}

function sb_mcp_account_control(){
    if(!current_user_can('create_users'))return;
    if(sb_mcp_mode()==='off'||!get_role(SB_MCP_ROLE)){
        echo '<p class="description">'.esc_html(sb_i('Speichere zuerst eine Freigabe. Danach kannst du hier ein separates MCP-Konto anlegen.','Save an access level first. Then you can create a separate MCP account here.')).'</p>';
        return;
    }
    $url=wp_nonce_url(admin_url('user-new.php'),'smartbeaver_mcp_user','smartbeaver_mcp_nonce');
    echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html(sb_i('MCP-Konto anlegen','Create MCP account')).'</a></p>';
}

add_action('load-user-new.php',static function(){
    if(!current_user_can('manage_options')||!current_user_can('create_users')||sb_mcp_mode()==='off'||!get_role(SB_MCP_ROLE))return;
    if(!isset($_SERVER['REQUEST_METHOD'])||sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))!=='GET')return;
    if(!wp_verify_nonce(sb_admin_query_text('smartbeaver_mcp_nonce'),'smartbeaver_mcp_user'))return;
    // Prefill the role on this instance of the native form. Do not change the stored site default.
    add_filter('pre_option_default_role',static fn()=>SB_MCP_ROLE);
});

function sb_mcp_fields(){
    ?>
    <p><?php echo esc_html(sb_i(
        'Über MCP können ChatGPT, Claude und andere Assistenten Galerien und Einstellungen aus SmartBeaver abrufen. Mit Schreibfreigabe können sie ausgewählte Einstellungen und die Fotoauswahl ändern.',
        'With MCP, ChatGPT, Claude, and other assistants can read SmartBeaver galleries and settings. Write access lets them change selected settings and gallery photo selections.'
    )); ?></p>
    <p><label><strong><?php echo esc_html(sb_i('Zugriff für Assistenten','Assistant access')); ?></strong>
        <select name="mcp_access">
            <?php foreach(sb_mcp_choices() as $mode=>$text): ?>
                <option value="<?php echo esc_attr($mode); ?>" <?php selected(sb_mcp_mode(),$mode); ?>><?php echo esc_html($text); ?></option>
            <?php endforeach; ?>
        </select>
    </label></p>
    <?php sb_mcp_adapter_control(); ?>
    <?php sb_mcp_account_control(); ?>
    <details class="sb-mcp-method">
        <summary><?php echo esc_html(sb_i('ChatGPT oder Claude im Browser verbinden','Connect ChatGPT or Claude in a browser')); ?></summary>
        <?php sb_mcp_browser_control(); ?>
        <ol>
            <li><?php echo esc_html(sb_i('Öffne „Verbindung einrichten“. Aktiviere dort die Anmeldung für deinen Assistenten und kopiere die angezeigte Adresse.','Open Set up connection. Enable sign-in for your assistant and copy the URL shown there.')); ?></li>
            <li><?php echo esc_html(sb_i('Füge die Adresse beim Anlegen eines eigenen Konnektors in ChatGPT oder Claude ein. Melde dich im WordPress-Fenster mit deinem separaten SmartBeaver-MCP-Konto an und bestätige den Zugriff.','Paste the URL when adding a custom connector in ChatGPT or Claude. In the WordPress window, sign in with your separate SmartBeaver MCP account and approve access.')); ?></li>
        </ol>
    </details>
    <details class="sb-mcp-method">
        <summary><?php echo esc_html(sb_i('Mit einem Anwendungspasswort verbinden','Connect with an application password')); ?></summary>
        <p><?php echo esc_html(sb_i('Erstelle im Profil des separaten MCP-Kontos ein Anwendungspasswort. Trage es zusammen mit dem Benutzernamen und dieser Adresse in deinen MCP-Client ein.','Create an application password in the separate MCP account’s profile. Enter it in your MCP client with the account name and this URL.')); ?></p>
        <div class="sb-mcp-copy">
            <label><?php echo esc_html(sb_i('SmartBeaver-MCP-Adresse','SmartBeaver MCP URL')); ?>
                <input type="url" class="regular-text" readonly value="<?php echo esc_url(rest_url('mcp/smartbeaver')); ?>">
            </label>
            <button type="button" class="button" hidden data-copy-url
                data-copied="<?php echo esc_attr(sb_i('Adresse kopiert.','URL copied.')); ?>"
                data-manual="<?php echo esc_attr(sb_i('Adresse markiert. Du kannst sie jetzt kopieren.','URL selected. You can now copy it.')); ?>"><?php echo esc_html(sb_i('Kopieren','Copy')); ?></button>
            <span role="status"></span>
        </div>
    </details>
    <p class="description"><?php echo esc_html(sb_i('Mit „Aus“ sperrst du den Zugriff auf SmartBeaver. Verbundene Apps und Anwendungspasswörter kannst du im Profil des MCP-Kontos widerrufen.','Choose Off to block access to SmartBeaver. You can revoke connected apps and application passwords from the MCP account profile.')); ?></p>
    <?php
}

function sb_mcp_panel(){
    echo '<h2>'.esc_html(sb_i('MCP-Anbindung','MCP connection')).'</h2>';
    if(sb_admin_query_flag('mcp_saved'))echo '<p role="status">'.esc_html(sb_i('Freigabe gespeichert.','Access level saved.')).'</p>';
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ps_mcp">
        <?php wp_nonce_field('ps_mcp'); ?>
        <?php sb_mcp_fields(); ?>
        <?php submit_button(sb_i('Freigabe speichern','Save access level')); ?>
    </form>
    <?php $entries=get_option('ps_mcp_log',[]);
    if($entries): ?>
    <h3><?php echo esc_html(sb_i('Letzte Änderungen über MCP','Recent MCP changes')); ?></h3>
    <ul class="ul-disc">
        <?php foreach(array_slice($entries,0,10) as $entry): ?>
            <li><?php echo esc_html(wp_date(get_option('date_format').' '.get_option('time_format'),$entry['time']).' · '.$entry['tool'].' · #'.$entry['user']); ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif;
}

add_action('admin_post_ps_mcp',static function(){
    check_admin_referer('ps_mcp');
    $result=sb_mcp_save_mode(sb_post_text('mcp_access'));
    if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=ps-studio&mcp_saved=1#mcp'));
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
    return new \WP_Error('ps_mcp_scope','This account only has access to SmartBeaver tools.', ['status'=>403]);
}
add_filter('wp_ability_permission_result',__NAMESPACE__.'\\sb_mcp_restrict_abilities',PHP_INT_MAX,2);
add_filter('wp_pre_execute_ability',__NAMESPACE__.'\\sb_mcp_restrict_abilities',PHP_INT_MAX,2);

function sb_mcp_execute($id,$callback,$write,$args){
    if(!sb_mcp_permission($write))return new \WP_Error('ps_mcp_access','This SmartBeaver action is not enabled for this account.', ['status'=>403]);
    if(!$write)return $callback($args);
    if(($args['confirm']??null)!==true)return new \WP_Error('ps_mcp_confirm','Confirm this change before applying it.', ['status'=>400]);
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('ps_mcp_write',60))return new \WP_Error('ps_mcp_busy','Another SmartBeaver change is in progress.', ['status'=>409]);
    try{
        if(!sb_mcp_permission(true))return new \WP_Error('ps_mcp_access','SmartBeaver write access is disabled.', ['status'=>403]);
        $result=$callback($args);
        if(!is_wp_error($result)){
            $log=get_option('ps_mcp_log',[]);
            array_unshift($log,['time'=>time(),'user'=>get_current_user_id(),'tool'=>$id]);
            update_option('ps_mcp_log',array_slice($log,0,30),false);
        }
        return $result;
    }finally{
        \WP_Upgrader::release_lock('ps_mcp_write');
    }
}

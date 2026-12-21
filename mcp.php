<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_MCP_ROLE='smartbeaver_mcp';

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
    <details>
        <summary><?php echo esc_html(sb_i('ChatGPT, Claude oder einen anderen Client verbinden','Connect ChatGPT, Claude, or another client')); ?></summary>
        <ol>
            <li><?php echo esc_html(sb_i('Installiere den offiziellen MCP Adapter. Er transportiert die SmartBeaver-Werkzeuge zum Assistenten.','Install the official MCP Adapter. It connects the SmartBeaver tools to your assistant.')); ?>
                <a href="<?php echo esc_url(admin_url('plugin-install.php?s=mcp-adapter&tab=search')); ?>"><?php echo esc_html(sb_i('MCP Adapter finden','Find MCP Adapter')); ?></a></li>
            <li><?php echo esc_html(sb_i('Speichere eine Freigabe und lege unter Benutzer ein separates Konto mit der Rolle „SmartBeaver MCP“ an. Melde dich für die Verbindung mit diesem Konto an.','Save an access level, then create a separate account with the SmartBeaver MCP role under Users. Use that account to connect.')); ?>
                <a href="<?php echo esc_url(admin_url('user-new.php')); ?>"><?php echo esc_html(sb_i('Benutzer anlegen','Add user')); ?></a></li>
            <li><?php echo esc_html(sb_i('Für ChatGPT und Claude im Browser: Richte OAuth in „Enable Abilities for MCP“ ein. Verwende die dort angezeigte MCP-Adresse und bestätige den Zugriff im WordPress-Anmeldefenster.','For ChatGPT and Claude in your browser, set up OAuth in Enable Abilities for MCP. Use the MCP URL it displays and approve access in the WordPress sign-in window.')); ?>
                <a href="<?php echo esc_url(admin_url('plugin-install.php?s=enable-abilities-for-mcp&tab=search')); ?>"><?php echo esc_html(sb_i('OAuth-Erweiterung finden','Find the OAuth add-on')); ?></a></li>
        </ol>
        <p><?php echo esc_html(sb_i('Für Clients mit WordPress-Anwendungspasswort gibt es diese separate SmartBeaver-Adresse.','Clients that support a WordPress application password can use this dedicated SmartBeaver URL.')); ?>
            <br><code><?php echo esc_html(rest_url('mcp/smartbeaver')); ?></code></p>
        <p><?php echo esc_html(sb_i('Mit „Aus“ sperrst du SmartBeaver-Werkzeuge sofort. Verbundene Apps und Anwendungspasswörter kannst du im separaten Benutzerkonto widerrufen.','Off immediately blocks SmartBeaver tools. Revoke connected apps and application passwords from the separate user account.')); ?></p>
    </details>
    <?php
}

function sb_mcp_panel(){
    echo '<h2>'.esc_html(sb_i('MCP-Anbindung','MCP connection')).'</h2>';
    if(isset($_GET['mcp_saved']))echo '<p role="status">'.esc_html(sb_i('Freigabe gespeichert.','Access level saved.')).'</p>';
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
    $result=sb_mcp_save_mode($_POST['mcp_access']??'');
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

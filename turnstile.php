<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_TURNSTILE_ACTION='smartbeaver_contact';

function sb_turnstile_ready(array $settings): bool {
    foreach(['site','secret'] as $name){
        if(!is_string($settings[$name]??null)||!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$settings[$name]))return false;
    }
    return !empty($settings['enabled'])&&sb_turnstile_descriptor()!==[];
}

function sb_turnstile_notice(): string {
    $host=wp_parse_url(sb_turnstile_descriptor()['verify']??'',PHP_URL_HOST)?:'Cloudflare';
    return sb_i(
        'Bei aktivem Spam-Schutz lädt das Kontaktformular ein Skript von '.$host.'. Cloudflare erhält beim Aufruf die IP-Adresse und Browserdaten. Beim Absenden prüft SmartBeaver dort das Token. Nachricht und E-Mail-Adresse werden dabei nicht mitgesendet.',
        'When spam protection is enabled, the contact form loads a script from '.$host.'. Cloudflare receives the visitor’s IP address and browser data. SmartBeaver verifies the token there on submission without sending the message or email address.'
    );
}

add_action('admin_init',static function(){
    if(function_exists('wp_add_privacy_policy_content')&&sb_turnstile_ready(sb_turnstile_settings())){
        wp_add_privacy_policy_content('SmartBeaver – Cloudflare Turnstile','<p>'.esc_html(sb_turnstile_notice()).'</p>');
    }
});


function sb_turnstile_settings(){
    return get_option('smartbeaver_ps_turnstile',[])+['enabled'=>false,'form'=>false,'site'=>'','secret'=>'','recipient'=>''];
}

function sb_turnstile_help(){
    return sb_i('Turnstile hilft, automatisierten Spam abzuwehren. Wir empfehlen es für öffentliche Kontaktformulare.','Turnstile helps block automated spam. We recommend enabling it on public contact forms.',__('Turnstile helps block automated spam. We recommend enabling it on public contact forms.','smartbeaver'));
}

function sb_save_turnstile_settings($settings){
    if(!update_option('smartbeaver_ps_turnstile',$settings,false)&&get_option('smartbeaver_ps_turnstile',[])!==$settings){
        return new \WP_Error('save',sb_i('Die Einstellungen konnten nicht gespeichert werden.','The settings could not be saved.',__('The settings could not be saved.','smartbeaver')));
    }
    sb_clear_cache();
    return true;
}

function sb_prepare_contact_page(){
    if(!current_user_can('manage_options'))return new \WP_Error('access',sb_i('Keine Berechtigung.','You cannot configure this page.',__('You cannot configure this page.','smartbeaver')));

    $assigned=(int)(configuration()['pages']['contact']??0);
    $page=$assigned?get_post($assigned):null;
    if($page){
        if($page->post_type!=='page'||!current_user_can('edit_post',$assigned)||in_array($page->post_status,['trash','auto-draft'],true)){
            return new \WP_Error('contact',sb_i('Wähle unter Einrichtung eine bearbeitbare Kontaktseite.','Select an editable Contact page in Setup.',__('Select an editable Contact page in Setup.','smartbeaver')));
        }
        if(sb_contact_has_other_form($page)){
            return new \WP_Error('form',sb_i('Auf dieser Kontaktseite ist bereits ein GenerateBlocks-Formular eingerichtet. Aktiviere Turnstile in diesem Formular.','This Contact page already uses a GenerateBlocks form. Enable Turnstile in that form’s settings.',__('This Contact page already uses a GenerateBlocks form. Enable Turnstile in that form’s settings.','smartbeaver')));
        }
        $id=$assigned;
    }else{
        $id=sb_create_example_page('contact');
        if(is_wp_error($id))return $id;
    }

    $settings=sb_turnstile_settings();
    $settings['form']=true;
    $saved=sb_save_turnstile_settings($settings);
    return is_wp_error($saved)?$saved:$id;
}

add_action('admin_post_smartbeaver_ps_prepare_contact',static function(){
    check_admin_referer('smartbeaver_ps_prepare_contact');
    $id=sb_prepare_contact_page();
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&contact_prepared='.$id.'#turnstile'));
});

function sb_turnstile_panel(){
    $settings=sb_turnstile_settings();
    $contact=(int)(pages()['contact']??0);
    $page=$contact?get_post($contact):null;
    $ready=$page&&sb_starter_form_enabled($contact);
    $prepared=absint(sb_admin_query_text('contact_prepared'));
    ?>
    <h2>Cloudflare Turnstile</h2>
    <p><?php echo esc_html(sb_turnstile_help()); ?></p>
    <?php if($page): ?>
        <p <?php if($prepared===$contact)echo 'role="status"'; ?>>
            <?php echo esc_html($ready?sb_i('Das SmartBeaver-Formular ist auf der Kontaktseite aktiv.','The SmartBeaver form is active on the Contact page.',__('The SmartBeaver form is active on the Contact page.','smartbeaver'))
                :($prepared===$contact?sb_i('Das Formular ist vorbereitet und erscheint nach der öffentlichen Veröffentlichung der Kontaktseite.','The form is ready and appears once the Contact page is published publicly.',__('The form is ready and appears once the Contact page is published publicly.','smartbeaver'))
                    :sb_i('Hier richtest du das SmartBeaver-Formular für deine Kontaktseite ein.','Set up the SmartBeaver form for your Contact page here.',__('Set up the SmartBeaver form for your Contact page here.','smartbeaver')))); ?>
            <?php if($ready): ?><a href="<?php echo esc_url(get_permalink($contact)); ?>"><?php echo esc_html(sb_i('Kontaktseite ansehen','View Contact page',__('View Contact page','smartbeaver'))); ?></a><?php endif; ?>
            <?php if(current_user_can('edit_post',$contact)): ?><a href="<?php echo esc_url(get_edit_post_link($contact)); ?>"><?php echo esc_html(sb_i('Kontaktseite bearbeiten','Edit Contact page',__('Edit Contact page','smartbeaver'))); ?></a><?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if(!$page||(!$ready&&current_user_can('edit_post',$contact)&&!sb_contact_has_other_form($page))): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="smartbeaver_ps_prepare_contact">
            <?php wp_nonce_field('smartbeaver_ps_prepare_contact'); ?>
            <button type="submit" class="button"><?php echo esc_html($page?sb_i('Kontaktformular vorbereiten','Prepare contact form',__('Prepare contact form','smartbeaver')):sb_i('Kontaktseite mit Formular erstellen','Create Contact page with form',__('Create Contact page with form','smartbeaver'))); ?></button>
        </form>
    <?php endif; ?>
    <p><?php echo esc_html(sb_i('Öffne im Cloudflare-Dashboard „Turnstile“ und erstelle ein Widget für den Hostnamen dieser Website. Trage Site Key und Secret Key hier ein und aktiviere den Spam-Schutz.','Open Turnstile in the Cloudflare dashboard and create a widget for this site’s hostname. Enter the site and secret keys below and enable spam protection.',__('Open Turnstile in the Cloudflare dashboard and create a widget for this site’s hostname. Enter the site and secret keys below and enable spam protection.','smartbeaver'))); ?></p>
    <p><?php sb_turnstile_links(); ?></p>
    <p class="description"><?php echo esc_html(sb_turnstile_notice()); ?></p>
    <?php if(sb_admin_query_flag('turnstile_saved')): ?><p role="status"><?php echo esc_html(sb_i('Turnstile-Einstellungen gespeichert.','Turnstile settings saved.',__('Turnstile settings saved.','smartbeaver'))); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_turnstile">
        <?php wp_nonce_field('smartbeaver_ps_turnstile'); ?>
        <p><label>Site Key <input class="regular-text" type="text" name="site_key" value="<?php echo esc_attr($settings['site']); ?>" maxlength="200" autocomplete="off"></label></p>
        <p><label>Secret Key <input class="regular-text" type="password" name="secret_key" maxlength="200" autocomplete="new-password" placeholder="<?php echo esc_attr($settings['secret']?sb_i('Gespeichert','Saved',__('Saved','smartbeaver')):''); ?>"></label></p>
        <p><label><input type="checkbox" name="enabled" <?php checked($settings['enabled']); ?>> <?php echo esc_html(sb_i('Turnstile für das SmartBeaver-Kontaktformular aktivieren','Enable Turnstile on the SmartBeaver contact form',__('Enable Turnstile on the SmartBeaver contact form','smartbeaver'))); ?></label></p>
        <p><label><input type="checkbox" name="show_form" <?php checked($settings['form']); ?>> <?php echo esc_html(sb_i('SmartBeaver-Kontaktformular auf der zugeordneten Kontaktseite anzeigen','Show the SmartBeaver contact form on the assigned Contact page',__('Show the SmartBeaver contact form on the assigned Contact page','smartbeaver'))); ?></label></p>
        <p><label><?php echo esc_html(sb_i('E-Mail-Empfänger für Kontaktanfragen','Email recipient for contact requests',__('Email recipient for contact requests','smartbeaver'))); ?> <input class="regular-text" type="email" name="recipient" value="<?php echo esc_attr($settings['recipient']); ?>" maxlength="254"></label></p>
        <p class="description"><?php echo esc_html(sb_i('Ist das Feld leer, erhält die WordPress-Administrationsadresse die Anfragen.','If this field is empty, the WordPress administration email receives the requests.',__('If this field is empty, the WordPress administration email receives the requests.','smartbeaver'))); ?></p>
        <p><?php echo esc_html(sb_i('SmartBeaver lädt Turnstile ausschließlich auf der zugeordneten Kontaktseite, wenn dort sein Formular angezeigt wird. GenerateBlocks-Pro-Formulare haben eigene Turnstile-Einstellungen.','SmartBeaver loads Turnstile only on the assigned Contact page when its form is displayed. GenerateBlocks Pro forms have their own Turnstile settings.',__('SmartBeaver loads Turnstile only on the assigned Contact page when its form is displayed. GenerateBlocks Pro forms have their own Turnstile settings.','smartbeaver'))); ?></p>
        <?php submit_button(sb_i('Turnstile speichern','Save Turnstile',__('Save Turnstile','smartbeaver'))); ?>
    </form>
    <?php
}

add_action('admin_post_smartbeaver_ps_turnstile',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('smartbeaver_ps_turnstile');
    $saved=sb_turnstile_settings();
    $site=sanitize_text_field(wp_unslash($_POST['site_key']??''));
    $secret=sanitize_text_field(wp_unslash($_POST['secret_key']??''))?:$saved['secret'];
    $input=sb_form_fields($_POST,['recipient']);
    $recipient=isset($input['recipient'])&&is_string($input['recipient'])?trim($input['recipient']):$saved['recipient'];
    $enabled=!empty($_POST['enabled']);
    if(($enabled&&(!$site||!$secret))||($site&&!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$site))||($secret&&!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$secret))){
        wp_die(esc_html(sb_i('Prüfe Site Key und Secret Key.','Check the site key and secret key.',__('Check the site key and secret key.','smartbeaver'))),'',['response'=>400,'back_link'=>true]);
    }
    if($recipient!==''&&(strlen($recipient)>254||!is_email($recipient))){
        wp_die(esc_html(sb_i('Prüfe die E-Mail-Adresse für Kontaktanfragen.','Check the contact email recipient.',__('Check the contact email recipient.','smartbeaver'))),'',['response'=>400,'back_link'=>true]);
    }
    $settings=['enabled'=>$enabled,'form'=>!empty($_POST['show_form']),'site'=>$site,'secret'=>$secret,'recipient'=>sanitize_email($recipient)];
    $saved=sb_save_turnstile_settings($settings);
    if(is_wp_error($saved))wp_die(esc_html($saved->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&turnstile_saved=1#turnstile'));
});

function sb_turnstile_render(){
    $settings=sb_turnstile_settings();
    if(!sb_turnstile_ready($settings)||!sb_starter_form_enabled((int)get_queried_object_id()))return;
    // Cloudflare requires its exact, unversioned script URL. Only enabled, assigned forms reach this call.
    // https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/
    $asset=sb_turnstile_descriptor()['widget'];
    wp_enqueue_script(BASE.'-turnstile',$asset['src'],[],$asset['version'],['in_footer'=>true,'strategy'=>'async']);
    echo '<div class="cf-turnstile" data-sitekey="'.esc_attr($settings['site']).'" data-action="'.esc_attr(SB_TURNSTILE_ACTION).'" data-size="flexible"></div>';
}

function sb_turnstile_verified($token){
    $settings=sb_turnstile_settings();
    if(!$settings['enabled'])return true;
    if(!is_string($token)||$token===''||strlen($token)>2048||!sb_turnstile_ready($settings))return false;
    $response=wp_safe_remote_post(sb_turnstile_descriptor()['verify'],[
        'timeout'=>8,'redirection'=>0,'limit_response_size'=>65536,
        'body'=>['secret'=>$settings['secret'],'response'=>$token],
    ]);
    if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return false;
    $result=json_decode(wp_remote_retrieve_body($response),true);
    if(!is_array($result))return false;
    $hostname=strtolower((string)wp_parse_url(home_url(),PHP_URL_HOST));
    return $hostname!==''&&($result['success']??false)===true&&($result['action']??'')===SB_TURNSTILE_ACTION
        &&is_string($result['hostname']??null)&&strtolower($result['hostname'])===$hostname;
}

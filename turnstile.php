<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_TURNSTILE_ACTION='smartbeaver_contact';

function sb_turnstile_settings(){
    return get_option('ps_turnstile',[])+['enabled'=>false,'form'=>false,'site'=>'','secret'=>'','recipient'=>''];
}

function sb_turnstile_help(){
    return sb_i(
        'Turnstile hilft, automatisierten Spam abzuwehren. Wir empfehlen es für öffentliche Kontaktformulare.',
        'Turnstile helps block automated spam. We recommend enabling it on public contact forms.'
    );
}

function sb_save_turnstile_settings($settings){
    if(!update_option('ps_turnstile',$settings,false)&&get_option('ps_turnstile',[])!==$settings){
        return new \WP_Error('save',sb_i('Die Einstellungen konnten nicht gespeichert werden.','The settings could not be saved.'));
    }
    sb_clear_cache();
    return true;
}

function sb_prepare_contact_page(){
    if(!current_user_can('manage_options'))return new \WP_Error('access',sb_i('Keine Berechtigung.','You cannot configure this page.'));

    $assigned=(int)(configuration()['pages']['contact']??0);
    $page=$assigned?get_post($assigned):null;
    if($page){
        if($page->post_type!=='page'||!current_user_can('edit_post',$assigned)||in_array($page->post_status,['trash','auto-draft'],true)){
            return new \WP_Error('contact',sb_i('Wähle unter Einrichtung eine bearbeitbare Kontaktseite.','Select an editable Contact page in Setup.'));
        }
        if(sb_contact_has_other_form($page)){
            return new \WP_Error('form',sb_i('Auf dieser Kontaktseite ist bereits ein GenerateBlocks-Formular eingerichtet. Aktiviere Turnstile in diesem Formular.','This Contact page already uses a GenerateBlocks form. Enable Turnstile in that form’s settings.'));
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

add_action('admin_post_ps_prepare_contact',static function(){
    check_admin_referer('ps_prepare_contact');
    $id=sb_prepare_contact_page();
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=ps-studio&contact_prepared='.$id.'#turnstile'));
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
            <?php echo esc_html($ready?sb_i('Das SmartBeaver-Formular ist auf der Kontaktseite aktiv.','The SmartBeaver form is active on the Contact page.')
                :($prepared===$contact?sb_i('Das Formular ist vorbereitet und erscheint nach der öffentlichen Veröffentlichung der Kontaktseite.','The form is ready and appears once the Contact page is published publicly.')
                    :sb_i('Hier richtest du das SmartBeaver-Formular für deine Kontaktseite ein.','Set up the SmartBeaver form for your Contact page here.'))); ?>
            <?php if($ready): ?><a href="<?php echo esc_url(get_permalink($contact)); ?>"><?php echo esc_html(sb_i('Kontaktseite ansehen','View Contact page')); ?></a><?php endif; ?>
            <?php if(current_user_can('edit_post',$contact)): ?><a href="<?php echo esc_url(get_edit_post_link($contact)); ?>"><?php echo esc_html(sb_i('Kontaktseite bearbeiten','Edit Contact page')); ?></a><?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if(!$page||(!$ready&&current_user_can('edit_post',$contact)&&!sb_contact_has_other_form($page))): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ps_prepare_contact">
            <?php wp_nonce_field('ps_prepare_contact'); ?>
            <button type="submit" class="button"><?php echo esc_html($page?sb_i('Kontaktformular vorbereiten','Prepare contact form'):sb_i('Kontaktseite mit Formular erstellen','Create Contact page with form')); ?></button>
        </form>
    <?php endif; ?>
    <p><?php echo esc_html(sb_i('Erstelle in Cloudflare ein Turnstile-Widget für deine Website. Trage hier den Site Key und den Secret Key ein und aktiviere den Spam-Schutz.','Create a Cloudflare Turnstile widget for your site, add its site and secret keys, and enable spam protection.')); ?>
        <?php // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- User-initiated dashboard link only. No asset is fetched. ?>
        <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Cloudflare öffnen','Open Cloudflare')); ?></a></p>
    <?php if(sb_admin_query_flag('turnstile_saved')): ?><p role="status"><?php echo esc_html(sb_i('Turnstile-Einstellungen gespeichert.','Turnstile settings saved.')); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="ps_turnstile">
        <?php wp_nonce_field('ps_turnstile'); ?>
        <p><label>Site Key <input class="regular-text" type="text" name="site_key" value="<?php echo esc_attr($settings['site']); ?>" maxlength="200" autocomplete="off"></label></p>
        <p><label>Secret Key <input class="regular-text" type="password" name="secret_key" maxlength="200" autocomplete="new-password" placeholder="<?php echo esc_attr($settings['secret']?sb_i('Gespeichert','Saved'):''); ?>"></label></p>
        <p><label><input type="checkbox" name="enabled" <?php checked($settings['enabled']); ?>> <?php echo esc_html(sb_i('Turnstile für das SmartBeaver-Kontaktformular aktivieren','Enable Turnstile on the SmartBeaver contact form')); ?></label></p>
        <p><label><input type="checkbox" name="show_form" <?php checked($settings['form']); ?>> <?php echo esc_html(sb_i('SmartBeaver-Kontaktformular auf der zugeordneten Kontaktseite anzeigen','Show the SmartBeaver contact form on the assigned Contact page')); ?></label></p>
        <p><label><?php echo esc_html(sb_i('E-Mail-Empfänger für Kontaktanfragen','Email recipient for contact requests')); ?> <input class="regular-text" type="email" name="recipient" value="<?php echo esc_attr($settings['recipient']); ?>" maxlength="254"></label></p>
        <p class="description"><?php echo esc_html(sb_i('Ist das Feld leer, erhält die WordPress-Administrationsadresse die Anfragen.','If this field is empty, the WordPress administration email receives the requests.')); ?></p>
        <p><?php echo esc_html(sb_i('SmartBeaver lädt Turnstile ausschließlich auf der zugeordneten Kontaktseite, wenn dort sein Formular angezeigt wird. GenerateBlocks-Pro-Formulare haben eigene Turnstile-Einstellungen.','SmartBeaver loads Turnstile only on the assigned Contact page when its form is displayed. GenerateBlocks Pro forms have their own Turnstile settings.')); ?></p>
        <?php submit_button(sb_i('Turnstile speichern','Save Turnstile')); ?>
    </form>
    <?php
}

add_action('admin_post_ps_turnstile',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('ps_turnstile');
    $saved=sb_turnstile_settings();
    $site=sanitize_text_field(wp_unslash($_POST['site_key']??''));
    $secret=sanitize_text_field(wp_unslash($_POST['secret_key']??''))?:$saved['secret'];
    $input=wp_unslash($_POST);
    $recipient=isset($input['recipient'])&&is_string($input['recipient'])?trim($input['recipient']):$saved['recipient'];
    $enabled=!empty($_POST['enabled']);
    if(($enabled&&(!$site||!$secret))||($site&&!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$site))||($secret&&!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$secret))){
        wp_die(esc_html(sb_i('Prüfe Site Key und Secret Key.','Check the site key and secret key.')),'',['response'=>400,'back_link'=>true]);
    }
    if($recipient!==''&&(strlen($recipient)>254||!is_email($recipient))){
        wp_die(esc_html(sb_i('Prüfe die E-Mail-Adresse für Kontaktanfragen.','Check the contact email recipient.')),'',['response'=>400,'back_link'=>true]);
    }
    $settings=['enabled'=>$enabled,'form'=>!empty($_POST['show_form']),'site'=>$site,'secret'=>$secret,'recipient'=>sanitize_email($recipient)];
    $saved=sb_save_turnstile_settings($settings);
    if(is_wp_error($saved))wp_die(esc_html($saved->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=ps-studio&turnstile_saved=1#turnstile'));
});

function sb_turnstile_render(){
    $settings=sb_turnstile_settings();
    if(!$settings['enabled']||!sb_starter_form_enabled((int)get_queried_object_id()))return;
    // Cloudflare requires its exact, unversioned script URL. Only enabled, assigned forms reach this call.
    // https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/
    // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Opt-in spam verification service. Proxying or caching the widget breaks token validation.
    wp_enqueue_script(BASE.'-turnstile','https://challenges.cloudflare.com/turnstile/v0/api.js',[],null,['in_footer'=>true,'strategy'=>'async']);
    echo '<div class="cf-turnstile" data-sitekey="'.esc_attr($settings['site']).'" data-action="'.esc_attr(SB_TURNSTILE_ACTION).'" data-size="flexible"></div>';
}

function sb_turnstile_verified($token){
    $settings=sb_turnstile_settings();
    if(!$settings['enabled'])return true;
    if(!is_string($token)||$token===''||strlen($token)>2048||!$settings['secret'])return false;
    // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Mandatory server-side token verification for the opt-in Turnstile service, not an asset.
    $response=wp_safe_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',[
        'timeout'=>8,'redirection'=>0,
        'body'=>['secret'=>$settings['secret'],'response'=>$token],
    ]);
    if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return false;
    $result=json_decode(wp_remote_retrieve_body($response),true);
    $hostname=strtolower((string)wp_parse_url(home_url(),PHP_URL_HOST));
    return ($result['success']??false)===true&&($result['action']??'')===SB_TURNSTILE_ACTION
        &&is_string($result['hostname']??null)&&strtolower($result['hostname'])===$hostname;
}

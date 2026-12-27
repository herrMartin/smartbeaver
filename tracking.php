<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_tracking_providers(){
    return [''=>sb_i('Deaktiviert','Disabled',__('Disabled','smartbeaver')),'umami'=>'Umami','matomo'=>'Matomo','ga4'=>'Google Analytics 4'];
}

function sb_tracking_input($input){
    $provider=sanitize_key($input['provider']??'');
    $id=trim(is_string($input['site_id']??null)?$input['site_id']:'');
    $url=$provider==='ga4'?'':sb_https_url(trim(is_string($input['script_url']??null)?$input['script_url']:''));
    $host_input=$provider==='umami'&&is_string($input['umami_host']??null)?trim($input['umami_host']):'';
    $host=$host_input!==''?sb_https_url($host_input):'';
    if($provider==='')return [];
    if($provider==='ga4')$id=strtoupper($id);
    $valid=match($provider){
        'umami'=>$url&&($host_input===''||($host&&!strpbrk($host,'?#')))&&preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD',$id),
        'matomo'=>$url&&preg_match('/^[1-9][0-9]{0,15}$/D',$id)&&!strpbrk($url,'?#'),
        'ga4'=>preg_match('/^G-[A-Z0-9]{4,24}$/D',$id),
        default=>false,
    };
    if(!$valid)return new \WP_Error('invalid',sb_i('Prüfe die Anbieter-Adresse und die Website-ID.','Check the provider URL and site ID.',__('Check the provider URL and site ID.','smartbeaver')));
    return ['provider'=>$provider,'id'=>$id,'url'=>$provider==='matomo'?trailingslashit($url):$url,'host'=>untrailingslashit($host),
        'sitewide'=>!empty($input['sitewide'])];
}

function sb_tracking_allowed(){
    return current_user_can('manage_options')&&current_user_can('unfiltered_html');
}

function sb_tracking_panel(){
    $tracking=get_option('smartbeaver_ps_tracking',[])+['provider'=>'','id'=>'','url'=>'','host'=>'','sitewide'=>false];
    ?>
    <p><?php echo esc_html(sb_i('Trage ausschließlich die HTTPS-Adresse deines vertrauenswürdigen Matomo- oder Umami-Dienstes ein. Nach Zustimmung wird dessen JavaScript auf deiner Website ausgeführt. Der Dienst erhält dabei unter anderem die IP-Adresse, Browserdaten und die besuchte URL.','Enter only the HTTPS URL of your trusted Matomo or Umami service. With visitor consent its JavaScript runs on your site. The service receives the IP address, browser information and page URL.',__('Enter only the HTTPS URL of your trusted Matomo or Umami service. With visitor consent its JavaScript runs on your site. The service receives the IP address, browser information and page URL.','smartbeaver'))); ?></p>
    <h2><?php echo esc_html(sb_i('Tracking','Analytics',__('Analytics','smartbeaver'))); ?></h2>
    <?php if(sb_admin_query_flag('tracking_saved')): ?><p role="status"><?php echo esc_html(sb_i('Tracking-Einstellungen gespeichert.','Analytics settings saved.',__('Analytics settings saved.','smartbeaver'))); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_tracking">
        <?php wp_nonce_field('smartbeaver_ps_tracking'); ?>
        <p><label><?php echo esc_html(sb_i('Anbieter','Provider',__('Provider','smartbeaver'))); ?> <select name="provider">
            <?php foreach(sb_tracking_providers() as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>" <?php selected($tracking['provider'],$key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
        </select></label></p>
        <p><label><?php echo esc_html(sb_i('Website-ID / Mess-ID','Website ID / Measurement ID',__('Website ID / Measurement ID','smartbeaver'))); ?>
            <input type="text" name="site_id" class="regular-text" value="<?php echo esc_attr($tracking['id']); ?>" maxlength="64">
        </label></p>
        <p><label><?php echo esc_html(sb_i('HTTPS-Adresse für Umami oder Matomo','HTTPS URL for Umami or Matomo',__('HTTPS URL for Umami or Matomo','smartbeaver'))); ?>
            <input type="url" name="script_url" class="regular-text" value="<?php echo esc_attr($tracking['url']); ?>" maxlength="2048">
        </label></p>
        <p><label><?php echo esc_html(sb_i('Umami-Serveradresse (optional)','Umami server URL (optional)',__('Umami server URL (optional)','smartbeaver'))); ?>
            <input type="url" name="umami_host" class="regular-text" value="<?php echo esc_attr($tracking['host']); ?>" maxlength="2048">
        </label></p>
        <p><?php echo esc_html(sb_i('Für selbst gehostetes Umami verwende die Skriptadresse deiner Instanz. Trage die Serveradresse zusätzlich ein, wenn das Skript über eine andere Domain ausgeliefert wird.','For self-hosted Umami, use your instance’s script URL. Add the server URL if the script is served from a different domain.',__('For self-hosted Umami, use your instance’s script URL. Add the server URL if the script is served from a different domain.','smartbeaver'))); ?></p>
        <p><?php echo esc_html(sb_i('Umami braucht die Skriptadresse und die Website-ID. Matomo braucht die Adresse deiner Installation und die numerische Site-ID. Für Google Analytics 4 reicht die Mess-ID mit G-.','Umami needs its script URL and website ID. Matomo needs your installation URL and numeric site ID. Google Analytics 4 only needs the Measurement ID beginning with G-.',__('Umami needs its script URL and website ID. Matomo needs your installation URL and numeric site ID. Google Analytics 4 only needs the Measurement ID beginning with G-.','smartbeaver'))); ?></p>
        <p><label><input type="checkbox" name="sitewide" <?php checked($tracking['sitewide']); ?>> <?php echo esc_html(sb_i('Auf der gesamten Website statt nur im Portfolio verwenden','Use on the entire website instead of the portfolio only',__('Use on the entire website instead of the portfolio only','smartbeaver'))); ?></label></p>
        <p><?php echo esc_html(sb_i('Besucher können Statistik in den Dateneinstellungen am Seitenende erlauben oder widerrufen.','Visitors can allow or withdraw analytics in the privacy settings at the end of the page.',__('Visitors can allow or withdraw analytics in the privacy settings at the end of the page.','smartbeaver'))); ?></p>
        <?php submit_button(sb_i('Tracking speichern','Save analytics',__('Save analytics','smartbeaver'))); ?>
    </form>
    <?php
}

add_action('admin_post_smartbeaver_ps_tracking',static function(){
    if(!sb_tracking_allowed())wp_die('403','',['response'=>403]);
    check_admin_referer('smartbeaver_ps_tracking');
    $value=sb_tracking_input(sb_form_fields($_POST,['provider','site_id','script_url','umami_host','sitewide']));
    if(is_wp_error($value))wp_die(esc_html($value->get_error_message()),'',['back_link'=>true,'response'=>400]);
    if(!update_option('smartbeaver_ps_tracking',$value,false)&&get_option('smartbeaver_ps_tracking',[])!==$value)wp_die(esc_html(sb_text('Speichern fehlgeschlagen.')));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&tracking_saved=1#tracking'));
});

add_action('wp_enqueue_scripts',static function(){
    if(is_user_logged_in()||is_preview()||is_customize_preview()||post_password_required())return;
    $tracking=get_option('smartbeaver_ps_tracking',[]);
    if(empty($tracking['provider'])||(empty($tracking['sitewide'])&&(!is_singular()||!role(get_queried_object_id()))))return;
    wp_enqueue_script(BASE.'-tracking',sb_frontend_script('tracking'),[],sb_version(),['in_footer'=>true,'strategy'=>'defer']);
    add_action('wp_footer',static function()use($tracking){
        $key=substr(hash('sha256',serialize([$tracking['provider'],$tracking['id'],$tracking['url'],$tracking['host']??''])),0,20);
        $de=sb_de();
        $name=sb_tracking_providers()[$tracking['provider']];
        ?>
        <div id="sb-analytics" hidden data-key="<?php echo esc_attr($key); ?>" data-provider="<?php echo esc_attr($tracking['provider']); ?>" data-id="<?php echo esc_attr($tracking['id']); ?>" data-url="<?php echo esc_url($tracking['url']); ?>" data-host="<?php echo esc_url($tracking['host']??''); ?>">
            <button type="button" class="wp-element-button" data-analytics-open><?php echo $de?'Dateneinstellungen':'Privacy settings'; ?></button>
            <dialog aria-labelledby="sb-analytics-title">
                <h2 id="sb-analytics-title"><?php echo $de?'Besuchsstatistik':'Visitor analytics'; ?></h2>
                <p><?php echo esc_html($de?"Wenn du zustimmst, wird $name geladen, um Besuche auf dieser Website zu messen.":"If you agree, $name will load to measure visits to this website."); ?></p>
                <form method="dialog">
                    <button class="wp-element-button" value="no"><?php echo $de?'Ablehnen / widerrufen':'Decline / withdraw'; ?></button>
                    <button class="wp-element-button" value="yes"><?php echo $de?'Statistik erlauben':'Allow analytics'; ?></button>
                    <button class="wp-element-button" value="close"><?php echo $de?'Schließen':'Close'; ?></button>
                </form>
            </dialog>
        </div>
        <?php
    },10);
});

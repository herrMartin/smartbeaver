<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_PROJECT_DONATE='https://www.paypal.biz/MPeterdamm';

function sb_project_support_panel(){
    $donate=get_option('ps_project_donate',SB_PROJECT_DONATE);
    ?>
    <h2><?php echo esc_html(sb_i('SmartBeaver unterstützen','Support SmartBeaver')); ?></h2>
    <p><?php echo esc_html(sb_i('Wenn dir SmartBeaver bei deiner Arbeit hilft, kannst du die Weiterentwicklung mit einer freiwilligen Spende unterstützen.','If SmartBeaver helps with your work, you can support its continued development with an optional donation.')); ?></p>
    <?php if($donate): ?>
        <p><?php echo esc_html(sb_i('10 €, 25 €, 100 € oder ein eigener Betrag. Wähle den Betrag bei PayPal.','€10, €25, €100, or a custom amount. Choose your amount on PayPal.')); ?></p>
        <p><a class="button button-primary" href="<?php echo esc_url($donate,['https']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Spenden','Donate')); ?></a></p>
    <?php endif; ?>
    <p><a href="https://github.com/herrMartin/smartbeaver" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('SmartBeaver auf GitHub','SmartBeaver on GitHub')); ?></a></p>
    <details>
        <summary><?php echo esc_html(sb_i('Spendenlink verwalten','Manage the donation link')); ?></summary>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ps_project_donate">
            <?php wp_nonce_field('ps_project_donate'); ?>
            <p><label><?php echo esc_html(sb_i('Öffentliche HTTPS-Adresse für Spenden','Public HTTPS donation URL')); ?>
                <input type="url" name="project_donate" class="regular-text" value="<?php echo esc_attr($donate); ?>">
            </label></p>
            <p class="description"><?php echo esc_html(sb_i('Der Button öffnet den gewählten Spendenanbieter in einem neuen Tab.','The button opens the selected donation service in a new tab.')); ?></p>
            <?php submit_button(sb_i('Spendenlink speichern','Save donation link')); ?>
        </form>
    </details>
    <?php
}

add_action('admin_post_ps_project_donate',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('ps_project_donate');
    $raw=$_POST['project_donate']??'';
    if(!is_string($raw))wp_die('400','',['response'=>400]);
    $raw=trim(wp_unslash($raw));
    $url=esc_url_raw($raw,['https']);
    $parts=wp_parse_url($url);
    if($raw!==''&&(($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass']))){
        wp_die(esc_html(sb_i('Trage eine vollständige HTTPS-Adresse ein.','Enter a complete HTTPS URL.')),'',['back_link'=>true]);
    }
    update_option('ps_project_donate',$url,false);
    sb_saved(admin_url('admin.php?page=ps-studio#project'));
});

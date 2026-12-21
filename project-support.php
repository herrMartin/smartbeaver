<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_PROJECT_DONATE='https://www.paypal.biz/MPeterdamm';

function sb_project_support_panel(){
    ?>
    <h2><?php echo esc_html(sb_i('SmartBeaver unterstützen','Support SmartBeaver')); ?></h2>
    <p><?php echo esc_html(sb_i('Wenn dir SmartBeaver bei deiner Arbeit hilft, kannst du die Weiterentwicklung mit einer freiwilligen Spende unterstützen.','If SmartBeaver helps with your work, you can support its continued development with an optional donation.')); ?></p>
    <p><?php echo esc_html(sb_i('10 €, 25 €, 100 € oder ein eigener Betrag. Wähle den Betrag bei PayPal.','€10, €25, €100, or a custom amount. Choose your amount on PayPal.')); ?></p>
    <p><a class="button button-primary" href="<?php echo esc_url(SB_PROJECT_DONATE); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Spenden','Donate')); ?></a></p>
    <p><a href="https://github.com/herrMartin/smartbeaver" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('SmartBeaver auf GitHub','SmartBeaver on GitHub')); ?></a></p>
    <?php
}

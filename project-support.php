<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_PROJECT_DONATE='https://www.paypal.biz/MPeterdamm';

add_action('admin_enqueue_scripts',static function(){
    if(!wp_script_is('smartbeaver-ps-curate','enqueued')||sb_in_media_settings())return;
    wp_enqueue_style(BASE.'-support-panel',sb_asset_url('support-panel.css'),[BASE.'-admin'],sb_version());
});

function sb_project_support_panel(){
    ?>
    <div class="sb-project">
        <div class="sb-project-header">
            <h2><?php echo esc_html(sb_i('SmartBeaver unterstützen','Support SmartBeaver',__('Support SmartBeaver','smartbeaver'))); ?></h2>
            <a href="https://github.com/herrMartin/smartbeaver" target="_blank" rel="noopener noreferrer">
                <?php echo esc_html(sb_i('SmartBeaver auf GitHub','SmartBeaver on GitHub',__('SmartBeaver on GitHub','smartbeaver'))); ?>
                <span class="dashicons dashicons-external" aria-hidden="true"></span>
                <span class="screen-reader-text"><?php echo esc_html(sb_i('Öffnet einen neuen Tab','Opens in a new tab',__('Opens in a new tab','smartbeaver'))); ?></span>
            </a>
        </div>
        <div class="sb-project-body">
            <div class="sb-project-note">
                <h3><?php echo esc_html(sb_i('Welches Foto eröffnet deine Serie?','Which photo opens your series?',__('Which photo opens your series?','smartbeaver'))); ?></h3>
                <p><?php echo esc_html(sb_i('Und welches Bild gehört direkt daneben? Wenn du eine Galerie zusammenstellst, möchte ich dir Zeit für genau diese Fragen lassen.','And which one belongs beside it? When you put a gallery together, I want you to have time for those decisions.',__('And which one belongs beside it? When you put a gallery together, I want you to have time for those decisions.','smartbeaver'))); ?></p>
                <p><?php echo esc_html(sb_i('Seit über zehn Jahren entwickle ich beruflich Websites mit WordPress. Mit deiner Unterstützung kann ich den Fotoimport vereinfachen, die Ladezeiten deiner Galerien verkürzen und Updates mit neuen WordPress-Versionen testen.','I’ve spent more than ten years building WordPress sites professionally. Your support helps me simplify photo imports, make galleries load faster and test updates with new versions of WordPress.',__('I’ve spent more than ten years building WordPress sites professionally. Your support helps me simplify photo imports, make galleries load faster and test updates with new versions of WordPress.','smartbeaver'))); ?></p>
                <p class="sb-project-signature">
                    <?php echo esc_html(sb_i('Danke, dass du SmartBeaver für deine Fotos nutzt!','Thanks for choosing SmartBeaver for your photos!',__('Thanks for choosing SmartBeaver for your photos!','smartbeaver'))); ?>
                    <strong>Martin</strong>
                </p>
            </div>
            <div class="sb-project-gift">
                <div class="sb-project-finder" aria-hidden="true">
                    <img src="<?php echo esc_url(sb_logo_url()); ?>" width="144" height="144" alt="">
                </div>
                <a class="button sb-support-donate" href="<?php echo esc_url(SB_PROJECT_DONATE); ?>" target="_blank" rel="noopener noreferrer" aria-describedby="sb-project-amount">
                    <span class="dashicons dashicons-heart" aria-hidden="true"></span>
                    <?php echo esc_html(sb_i('Mit PayPal spenden','Donate with PayPal',__('Donate with PayPal','smartbeaver'))); ?>
                    <span class="screen-reader-text"><?php echo esc_html(sb_i('Öffnet einen neuen Tab','Opens in a new tab',__('Opens in a new tab','smartbeaver'))); ?></span>
                </a>
                <p id="sb-project-amount"><?php echo esc_html(sb_i('Deine Spende ist freiwillig. Den Betrag wählst du selbst bei PayPal.','Donations are optional. You choose the amount on PayPal.',__('Donations are optional. You choose the amount on PayPal.','smartbeaver'))); ?></p>
            </div>
        </div>
    </div>
    <?php
}

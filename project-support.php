<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_PROJECT_DONATE='https://www.paypal.biz/MPeterdamm';

function sb_project_support_panel(){
    ?>
    <h2><?php echo esc_html(sb_i('SmartBeaver unterstützen','Support SmartBeaver')); ?></h2>
    <div class="sb-support-intro">
        <div>
            <h3><?php echo esc_html(sb_i('Mehr Zeit für deine Fotos.','More time for your photos.')); ?></h3>
            <p><?php echo esc_html(sb_i(
                'SmartBeaver soll dir beim Sortieren, Optimieren und Zeigen deiner Bilder Arbeit abnehmen. Wenn dir das Plugin dabei hilft, unterstützt du mit einer freiwilligen Spende genau die Arbeit dahinter. So bleibt mehr Zeit, um neue Fotowerkzeuge zu bauen und die kleinen Dinge zu verbessern, die dir jeden Tag auffallen.',
                'SmartBeaver is here to make it easier to organize, optimize, and show your photos. If the plugin makes a difference in your work, a voluntary donation supports the work behind it. It gives me time to build new photography tools and improve the little things you notice every day.'
            )); ?></p>
        </div>
        <img src="<?php echo esc_url(sb_logo_url()); ?>" width="96" height="96" alt="">
    </div>
    <ul class="sb-support-reasons">
        <li>
            <strong><?php echo esc_html(sb_i('Fotowerkzeuge ausbauen','Improve photography tools')); ?></strong>
            <span><?php echo esc_html(sb_i('Neue Funktionen für Import, Galerien und Bildoptimierung.','New features for imports, galleries, and image optimization.')); ?></span>
        </li>
        <li>
            <strong><?php echo esc_html(sb_i('Die Bedienung vereinfachen','Make everyday tasks easier')); ?></strong>
            <span><?php echo esc_html(sb_i('Kürzere Wege und verständliche Hilfen direkt im Plugin.','Fewer steps and clear help where you need it in the plugin.')); ?></span>
        </li>
        <li>
            <strong><?php echo esc_html(sb_i('Updates sorgfältig testen','Test updates carefully')); ?></strong>
            <span><?php echo esc_html(sb_i('Zeit für Fehlerbehebungen und Tests mit neuen WordPress-Versionen.','Time for bug fixes and testing with new WordPress versions.')); ?></span>
        </li>
    </ul>
    <div class="sb-support-actions">
        <p><?php echo esc_html(sb_i('10 €, 25 €, 100 € oder ein eigener Betrag. Den Betrag wählst du bei PayPal.','€10, €25, €100, or any amount you choose on PayPal.')); ?></p>
        <div>
            <a class="button sb-support-donate" href="<?php echo esc_url(SB_PROJECT_DONATE); ?>" target="_blank" rel="noopener noreferrer">
                <span class="dashicons dashicons-heart" aria-hidden="true"></span>
                <?php echo esc_html(sb_i('Mit PayPal spenden','Donate with PayPal')); ?>
            </a>
            <a href="https://github.com/herrMartin/smartbeaver" target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('SmartBeaver auf GitHub','SmartBeaver on GitHub')); ?></a>
        </div>
    </div>
    <p class="sb-support-thanks"><?php echo esc_html(sb_i('Unterstützer füttern fleißige Biber.','Supporters feed busy beavers.')); ?></p>
    <?php
}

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
                'Seit über zehn Jahren entwickle ich beruflich WordPress-Websites. Dabei sehe ich immer wieder, wo es im Alltag hakt, welche Arbeitsschritte sich vereinfachen lassen und was Bilder und Galerien schneller laden lässt. Diese Erfahrung steckt in SmartBeaver.',
                'I have been building WordPress websites professionally for over ten years. Along the way, I have learned where everyday workflows get stuck, which steps can be simplified, and what helps images and galleries load faster. That experience is built into SmartBeaver.'
            )); ?></p>
            <p><?php echo esc_html(sb_i(
                'Wenn dir SmartBeaver Zeit spart, hilft mir deine freiwillige Spende, das Plugin weiterzuentwickeln und den Alltag mit Fotos in WordPress noch einfacher zu machen.',
                'If SmartBeaver saves you time, a voluntary donation helps me keep improving it and make working with photos in WordPress even easier.'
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

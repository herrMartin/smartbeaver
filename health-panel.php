<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
function sb_health_panel(){
    if(!current_user_can('manage_options'))return;
    $series=sb_grid_pages();
    $pages=get_posts(['post_type'=>['page','post'],'post_status'=>['publish','draft','private','future','pending'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','fields'=>'ids']);
    $choices=[];
    foreach($pages as $id)if(current_user_can('edit_post',$id))$choices[$id]=get_the_title($id)?:'#'.$id;
    ?>
    <div class="hs-section" data-tab="health" id="sb-health" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_health')); ?>"
         data-version="<?php echo esc_attr(sb_version()); ?>"
         data-profile="<?php echo esc_attr(sb_care_view()); ?>" data-edit="<?php echo esc_url(admin_url('post.php')); ?>"
         data-store="<?php echo esc_attr(get_current_blog_id().'-'.get_current_user_id().'-'.substr(md5(home_url('/')),0,10)); ?>">
        <div class="sb-h-head">
            <h2><?php echo esc_html(sb_i('Gesundheitscheck','Health check',__('Health check','smartbeaver'))); ?></h2>
            <div class="sb-h-switch" role="group" aria-label="<?php echo esc_attr(sb_i('Ansicht','View',__('View','smartbeaver'))); ?>">
                <button type="button" aria-pressed="true" data-view="simple"><?php echo esc_html(sb_i('Einfach','Simple',__('Simple','smartbeaver'))); ?></button>
                <button type="button" aria-pressed="false" data-view="expert"><?php echo esc_html(sb_i('Erweitert','Advanced',__('Advanced','smartbeaver'))); ?></button>
            </div>
        </div>
        <?php sb_care_panel(); ?>
        <?php if(function_exists(__NAMESPACE__.'\\sb_migration_allowed') && sb_migration_allowed() && \WP_Block_Type_Registry::get_instance()->is_registered(SB_FB_BLOCK)): ?>
        <p><a class="button" href="<?php echo esc_url(admin_url('tools.php?page=smartbeaver-migration#sb-fb')); ?>"><?php echo esc_html(sb_i('FileBird-Galerien prüfen und übernehmen','Check and migrate FileBird galleries',__('Check and migrate FileBird galleries','smartbeaver'))); ?></a></p>
        <?php endif; ?>
        <div data-focused>
        <div class="sb-h-head">
            <label><?php echo esc_html(sb_i('Bereich','Scope',__('Scope','smartbeaver'))); ?>
                <select data-h-scope>
                    <option value="library"><?php echo esc_html(sb_i('Gesamte Mediathek','Entire media library',__('Entire media library','smartbeaver'))); ?></option>
                    <option value="home"><?php echo esc_html(sb_i('Startseite','Homepage',__('Homepage','smartbeaver'))); ?></option>
                    <?php foreach([sb_i('Serien','Series',__('Series','smartbeaver'))=>array_intersect_key($choices,$series),sb_i('Seiten und Beiträge','Pages and posts',__('Pages and posts','smartbeaver'))=>array_diff_key($choices,$series)] as $group=>$entries){
                        if(!$entries)continue;
                        echo '<optgroup label="'.esc_attr($group).'">';
                        foreach($entries as $id=>$title)echo '<option value="page-'.(int)$id.'">'.esc_html($title.' · #'.$id).'</option>';
                        echo '</optgroup>';
                    } ?>
                </select>
            </label>
            <button type="button" class="button button-primary" data-h-start><?php echo esc_html(sb_i('Auswahl prüfen','Check selection',__('Check selection','smartbeaver'))); ?></button>
        </div>
        <p class="sb-h-note"><?php echo esc_html(sb_i('Eine Seitenauswahl erfasst erkennbare Bilder im Inhalt, das Beitragsbild und zugeordnete Galeriefotos. Änderungen am Medium gelten überall, wo es eingebunden ist.','Page scope includes identifiable content images, the featured image and assigned gallery photos. Media changes apply wherever those images are used.',__('Page scope includes identifiable content images, the featured image and assigned gallery photos. Media changes apply wherever those images are used.','smartbeaver'))); ?></p>
        <label><input type="checkbox" checked data-measure> <?php echo esc_html(sb_i('Mobile Ladezeit im Browser messen. Für die gesamte Mediathek wird die Startseite geöffnet.','Measure mobile load time in this browser. The library check uses the homepage.',__('Measure mobile load time in this browser. The library check uses the homepage.','smartbeaver'))); ?></label>
        <div role="status" aria-live="polite" data-h-status></div>
        <div data-h-recovery role="alert"></div>
        <progress max="1" value="0" data-h-meter hidden aria-label="<?php echo esc_attr(sb_i('Fortschritt','Progress',__('Progress','smartbeaver'))); ?>"></progress>
        <div class="sb-h-head">
            <button type="button" class="button" hidden data-h-pause><?php echo esc_html(sb_i('Anhalten','Pause',__('Pause','smartbeaver'))); ?></button>
            <button type="button" class="button button-primary" hidden data-h-resume><?php echo esc_html(sb_i('Fortsetzen','Resume',__('Resume','smartbeaver'))); ?></button>
        </div>
        <div data-h-results></div>
        <div data-h-report></div>
        <div data-h-history></div>
        <div data-h-frame aria-hidden="true" inert></div>
        </div>
    </div>
    <?php
}

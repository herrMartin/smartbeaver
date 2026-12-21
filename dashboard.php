<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('wp_dashboard_setup',static function(){
    if(!current_user_can('manage_options'))return;
    wp_add_dashboard_widget(BASE.'_dashboard','SmartBeaver',__NAMESPACE__.'\\sb_dashboard_widget',null,null,'normal','high');
});

function sb_dashboard_widget(){
    $assigned=pages();
    $home=(int)($assigned['home']??0);
    $links=[
        'photos'=>sb_i('Fotos auswählen und sortieren','Choose and sort photos'),
        'series'=>sb_i('Serien verwalten','Manage series'),
        'check'=>sb_i('Galerie-Check','Gallery check'),
    ];
    $drafts=[];
    $published=0;
    foreach(series_keys() as $key){
        $id=(int)($assigned[$key]??0);
        $status=get_post_status($id);
        if($status==='publish')$published++;
        if($status==='draft'&&current_user_can('edit_post',$id))$drafts[]=$id;
    }
    ?>
    <?php if($home): ?>
        <p><strong><?php echo esc_html(sb_i('Portfolio-Startseite','Portfolio homepage')); ?></strong></p>
        <?php sb_wizard_page_status($home); ?>
        <p><?php echo esc_html(sprintf(sb_i('%1$d Fotos auf der Startseite · %2$d veröffentlichte Serien','%1$d homepage photos · %2$d published series'),count(gallery_ids('home')),$published)); ?></p>
    <?php else: ?>
        <p><?php echo esc_html(sb_i('Wähle im Einrichtungsassistenten eine Startseite für dein Portfolio.','Choose a portfolio homepage in the setup assistant.')); ?></p>
    <?php endif; ?>
    <?php if($drafts): ?>
        <p><strong><?php echo esc_html(sb_i('Serienentwürfe','Series drafts')); ?></strong></p>
        <ul class="ul-disc">
            <?php foreach(array_slice($drafts,0,3) as $id): ?>
                <li><a href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>"><?php echo esc_html(get_the_title($id)?:sb_i('Unbenannt','Untitled')); ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if($home): ?>
        <p>
            <?php foreach($links as $tab=>$label): ?>
                <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ps-studio#'.$tab)); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </p>
    <?php endif; ?>
    <p><a class="button <?php echo $home?'':'button-primary'; ?>" href="<?php echo esc_url(sb_wizard_url()); ?>"><?php echo esc_html(sb_i('Einrichtungsassistent öffnen','Open setup assistant')); ?></a></p>
    <?php
}

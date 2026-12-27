<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('wp_dashboard_setup',static function(){
    if(!current_user_can('manage_options'))return;
    wp_add_dashboard_widget(BASE.'_dashboard','SmartBeaver',__NAMESPACE__.'\\sb_dashboard_widget',null,null,'normal','high');
});
add_action('admin_enqueue_scripts',static function($screen){
    if($screen!=='index.php'||is_network_admin()||is_user_admin()||!current_user_can('manage_options'))return;
    wp_enqueue_style(BASE.'-dashboard',sb_asset_url('dashboard.css'),[],sb_version());
});

function sb_dashboard_widget(){
    if(!current_user_can('manage_options'))return;
    $assigned=pages();
    $home=(int)($assigned['home']??0);
    $photos=$home?gallery_ids('home'):[];
    $pairs=sb_picture_pairs();
    $complete=array_values(array_filter($pairs,static fn($pair)=>$pair['left']&&$pair['right']));
    $missing=count($pairs)-count($complete);
    $studio=static fn($tab,$key='')=>admin_url('admin.php?page=ps-studio'.($key?'&sb_gallery='.rawurlencode($key):'').'#'.$tab);
    $layouts=sb_home_layout_names(sb_languages()['admin']);
    [$first,$second]=sb_home_views();
    $start=$first==='pairs'&&!$complete?($second==='none'?'clean':$second):$first;
    if(!$photos&&$second==='pairs'&&$complete)$start='pairs';
    $ready=sb_setup_ready();
    $drafts=$recent=[];
    $published=0;
    $empty='';
    foreach(series_keys() as $key){
        $id=(int)($assigned[$key]??0);
        if(!$id||!current_user_can('edit_post',$id))continue;
        $post=get_post($id);
        if(!$post||!in_array($post->post_status,['draft','publish'],true))continue;
        $count=count(gallery_ids($key));
        if($post->post_status==='publish'){
            $published++;
            if(!$count&&!$empty)$empty=$key;
        }else $drafts[]=$key;
        $recent[$key]=[$post,$count];
    }
    uasort($recent,static fn($a,$b)=>strcmp($b[0]->post_modified_gmt,$a[0]->post_modified_gmt));
    $recent=array_replace(array_intersect_key($recent,array_flip($drafts)),$recent);
    $thumbs=$start==='pairs'&&$complete?[$complete[0]['left'],$complete[0]['right']]:array_slice($photos,0,4);
    $tip=null;
    if(!$home||get_post_status($home)!=='publish'||get_post_field('post_password',$home,'raw')!==''){
        $tip=[sb_i('Richte eine öffentliche Startseite für dein Portfolio ein.','Set up a public homepage for your portfolio.'),sb_i('Einrichtung öffnen','Open setup'),sb_wizard_url()];
    }elseif(in_array('pairs',[$first,$second],true)&&!$complete){
        $tip=[sb_i('Für das Layout fehlt noch ein vollständiges Bilderpaar.','This layout needs a complete pair of photos.'),sb_i('Erstes Paar zusammenstellen','Create first pair'),$studio('pairs')];
    }elseif(!$ready&&!($start==='pairs'&&$complete)){
        $tip=[sb_i('Deine Startgalerie braucht mindestens ein verfügbares Foto.','Your homepage gallery needs at least one available photo.'),sb_i('Fotos wählen','Choose photos'),$studio('photos','home')];
    }elseif($empty){
        $tip=[sprintf(sb_i('Die veröffentlichte Serie „%s“ hat noch keine Fotos.','The published series “%s” has no photos yet.'),get_the_title($assigned[$empty])),sb_i('Fotos ergänzen','Add photos'),$studio('photos',$empty)];
    }elseif($missing){
        $tip=[$missing===1?sb_i('Ein Bilderpaar ist unvollständig.','One picture pair is incomplete.'):sprintf(sb_i('%d Bilderpaare sind unvollständig.','%d picture pairs are incomplete.'),$missing),sb_i('Paare ergänzen','Complete pairs'),$studio('pairs')];
    }
    $metrics=[
        [$studio('photos','home'),count($photos),sb_i('Startfotos','Home photos')],
        [$studio('series'),$published,sb_i('Serien online','Published series')],
        [$studio('pairs'),count($complete),sb_i('Bilderpaare','Picture pairs')]
    ];
    $links=[
        'health'=>['heart',sb_i('Gesundheitscheck','Health check')],
        'import'=>['upload',sb_i('Bilder importieren','Import images')],
        'grid'=>['screenoptions',sb_i('Layouts','Layouts')],
        'navigation'=>['menu',sb_i('Navigation','Navigation')],
        'check'=>['yes-alt',sb_i('Galerieauswahl prüfen','Review gallery selection')]
    ];
    if(!current_user_can('upload_files'))unset($links['import']);
    $primary=$start==='pairs'?'pairs':'photos';
    $primary_text=$primary==='pairs'?sb_i('Paare bearbeiten','Edit pairs'):sb_i('Fotos sortieren','Arrange photos');
    if(!$home){$primary='setup';$primary_text=sb_i('Portfolio einrichten','Set up portfolio');}
    ?>
    <div class="sb-dashboard">
        <div class="sb-dash-intro">
            <img src="<?php echo esc_url(sb_logo_url()); ?>" width="54" height="54" alt="">
            <div>
                <h3><?php echo esc_html(sb_i('Dein Portfolio','Your portfolio')); ?></h3>
                <?php if($home): ?>
                <p><?php echo esc_html(sb_i('Startansicht','Opening view')); ?> · <a href="<?php echo esc_url($studio('grid')); ?>"><?php echo esc_html($layouts[$start]); ?></a></p>
                <?php endif; ?>
            </div>
            <a class="sb-dash-version" href="<?php echo esc_url($studio('updates')); ?>" aria-label="<?php echo esc_attr('SmartBeaver '.sb_version().' · Updates'); ?>"><?php echo esc_html(sb_version()); ?></a>
        </div>
        <?php if($thumbs): ?>
            <div class="sb-dash-photos" aria-hidden="true">
            <?php foreach($thumbs as $photo){
                if(current_user_can('read_post',$photo)&&get_post_status($photo)!=='trash')
                    if(sb_media_displayable($photo))echo wp_get_attachment_image($photo,'thumbnail',false,['loading'=>'lazy','alt'=>'','sizes'=>'140px']);
            } ?>
            </div>
        <?php endif; ?>
        <div class="sb-dash-main">
            <a class="button button-primary" href="<?php echo esc_url($studio($primary,$primary==='photos'?'home':'')); ?>"><?php echo esc_html($primary_text); ?></a>
            <?php if($home&&get_post_status($home)==='publish'): ?><a href="<?php echo esc_url(get_permalink($home)); ?>" target="_blank" rel="noopener"><?php echo esc_html(sb_i('Startseite ansehen','View homepage')); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a><?php endif; ?>
        </div>
        <?php if($tip): ?>
            <div class="sb-dash-tip"><strong><?php echo esc_html($tip[0]); ?></strong> <a href="<?php echo esc_url($tip[2]); ?>"><?php echo esc_html($tip[1]); ?> →</a></div>
        <?php endif; ?>
        <div class="sb-dash-metrics">
            <?php foreach($metrics as [$href,$number,$label]): ?>
                <a href="<?php echo esc_url($href); ?>"><strong><?php echo esc_html(number_format_i18n($number)); ?></strong><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
        <?php if($recent): ?>
            <div class="sb-dash-series">
                <div class="sb-dash-title"><h3><?php echo esc_html(sb_i('Serien','Series')); ?></h3><a href="<?php echo esc_url($studio('series')); ?>"><?php echo esc_html(sb_i('Alle verwalten','Manage all')); ?> →</a></div>
                <?php foreach(array_slice($recent,0,3,true) as $key=>[$post,$count]): ?>
                    <a class="sb-dash-row" href="<?php echo esc_url($studio('photos',$key)); ?>">
                        <span><?php echo esc_html($post->post_title?:sb_i('Ohne Titel','Untitled')); ?></span>
                        <?php if($post->post_status==='draft'): ?><small><?php echo esc_html(sb_i('Entwurf','Draft')); ?></small><?php endif; ?>
                        <span><?php echo esc_html($count===1?sb_i('1 Foto','1 photo'):sprintf(sb_i('%d Fotos','%d photos'),$count)); ?> →</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="sb-dash-tools">
            <?php foreach($links as $tab=>[$icon,$label]): ?>
                <a href="<?php echo esc_url($studio($tab)); ?>"><span class="dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
        <details><summary><?php echo esc_html(sb_i('Weitere Werkzeuge','More tools')); ?></summary>
            <?php if($home&&get_edit_post_link($home,'raw')): ?><a href="<?php echo esc_url(get_edit_post_link($home,'raw')); ?>"><?php echo esc_html(sb_i('Startseite in WordPress bearbeiten','Edit homepage in WordPress')); ?></a><?php endif; ?>
            <a href="<?php echo esc_url($studio('background')); ?>"><?php echo esc_html(sb_i('Hintergrund & Übergänge','Background & transitions')); ?></a>
            <a href="<?php echo esc_url($studio('history')); ?>"><?php echo esc_html(sb_i('Verlauf öffnen','View history')); ?></a>
            <?php if(current_user_can('upload_files')&&wp_image_editor_supports(['mime_type'=>'image/webp'])): ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ps-studio&jpeg_scan=1#optimize')); ?>"><?php echo esc_html(sb_i('JPEG und PNG auf WebP-Optimierung prüfen','Check JPEG and PNG images for WebP optimization')); ?></a>
            <?php endif; ?>
            <a href="<?php echo esc_url(sb_wizard_url()); ?>"><?php echo esc_html(sb_i('Einrichtung öffnen','Open setup')); ?></a>
        </details>
    </div>
    <?php
}

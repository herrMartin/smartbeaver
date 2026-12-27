<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_mobile_defaults(){
    return ['tap_size'=>48,'photo_link'=>'image','preview_width'=>0,'viewer_size'=>48];
}

function sb_mobile_settings(){
    $saved=get_option('smartbeaver_ps_mobile',[]);
    $settings=sb_mobile_defaults();
    if(!is_array($saved))return $settings;
    foreach(['tap_size'=>[44,48,56],'viewer_size'=>[48,56],'preview_width'=>[0,640,768,1024]] as $key=>$choices){
        $v=$saved[$key]??null;
        if((is_int($v)||is_string($v))&&in_array((string)$v,array_map('strval',$choices),true))$settings[$key]=(int)$v;
    }
    if(($saved['photo_link']??null)==='story')$settings['photo_link']='story';
    return $settings;
}

// Restrict only lazy gallery thumbnails with an adequate existing candidate.
// The original img remains the desktop fallback and the viewer link is untouched.
function sb_mobile_preview($image,$limit){
    if(!$image||!in_array($limit,[640,768,1024],true)||stripos($image,'<picture')!==false)return $image;
    $tag=new \WP_HTML_Tag_Processor($image);
    if(!$tag->next_tag('IMG')||$tag->get_attribute('loading')!=='lazy'||$tag->get_attribute('fetchpriority')==='high')return $image;
    $sizes=preg_replace('/^auto\s*,\s*/i','',(string)$tag->get_attribute('sizes'));
    $set=$tag->get_attribute('srcset');
    if(!$sizes||!is_string($set)||!$set||$tag->next_tag('IMG'))return $image;
    $mobile=[];$larger=false;
    foreach(explode(',',$set) as $candidate){
        if(!preg_match('/^(\S+)\s+([1-9]\d*)w$/D',trim($candidate),$m)||!sb_render_local($m[1]))return $image;
        $width=(int)$m[2];
        if($width>$limit)$larger=true;
        else $mobile[$width]=trim($candidate);
    }
    if(!$larger||!$mobile||max(array_keys($mobile))<$limit*.75)return $image;
    return '<picture style="display:contents"><source data-sb-phone media="(max-width: 700px)" sizes="'.esc_attr($sizes).
        '" srcset="'.esc_attr(implode(', ',$mobile)).'">'.$image.'</picture>';
}

function sb_mobile_panel(){
    $settings=sb_mobile_settings();
    $current=(int)$settings['tap_size'];
    $larger=$current!==56;
    ?>
    <h2><?php echo esc_html(sb_i('Mobile Optimierung','Mobile optimization',__('Mobile optimization','smartbeaver'))); ?></h2>
    <?php if(sb_admin_query_flag('mobile_saved')): ?><p role="status"><?php echo esc_html(sb_i('Einstellungen gespeichert.','Settings saved.',__('Settings saved.','smartbeaver'))); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_mobile">
        <?php wp_nonce_field('smartbeaver_ps_mobile'); ?>
        <h3><?php echo esc_html(sb_i('Datenverbrauch','Data usage',__('Data usage','smartbeaver'))); ?></h3>
        <p><label><strong><?php echo esc_html(sb_i('Breite nachgeladener Galerievorschauen','Lazy gallery preview width',__('Lazy gallery preview width','smartbeaver'))); ?></strong>
            <select name="preview_width" aria-describedby="sb-phone-help">
            <?php foreach([0=>sb_i('Automatisch','Automatic',__('Automatic','smartbeaver')),640=>'640 px',768=>'768 px',1024=>'1024 px'] as $w=>$label): ?>
                <option value="<?php echo (int)$w; ?>" <?php selected($settings['preview_width'],$w); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
            </select>
        </label></p>
        <p id="sb-phone-help"><?php echo esc_html(sb_i('Bis 700 px Bildschirmbreite begrenzt SmartBeaver nachgeladene Galerieansichten, wenn eine passende lokale Kopie verfügbar ist. 768 px eignen sich zum Testen. Bei hoher Pixeldichte kann das Bild weicher wirken. Sofort geladene Fotos und Vollbild bleiben unverändert.','On screens up to 700 px wide, SmartBeaver limits lazy gallery previews when a suitable local copy is available. Try 768 px first. Images may look softer on high-density screens. Eager images and full-screen viewing stay unchanged.',__('On screens up to 700 px wide, SmartBeaver limits lazy gallery previews when a suitable local copy is available. Try 768 px first. Images may look softer on high-density screens. Eager images and full-screen viewing stay unchanged.','smartbeaver'))); ?></p>
        <h3><?php echo esc_html(sb_i('Bedienung','Touch controls',__('Touch controls','smartbeaver'))); ?></h3>
        <p><strong><?php echo esc_html(sb_i('Tippfläche der Menütaste','Menu button tap area',__('Menu button tap area','smartbeaver'))); ?></strong>
            <span><?php echo esc_html($current.' × '.$current.' px'); ?></span>
            <button type="submit" class="button" name="tap_size" value="<?php echo $larger?'56':'48'; ?>" aria-describedby="sb-mobile-tap-help">
                <?php echo esc_html($larger?sb_i('Größer','Larger',__('Larger','smartbeaver')):sb_i('Standardgröße','Standard size',__('Standard size','smartbeaver'))); ?>
            </button>
        </p>
        <p id="sb-mobile-tap-help" class="description"><?php echo esc_html(sb_i('48 × 48 px sind Standard. Mit 56 × 56 px ist die Menütaste leichter zu treffen und braucht etwas mehr Platz.','The standard is 48 × 48 px. At 56 × 56 px, the menu button is easier to tap and takes up a little more space.',__('The standard is 48 × 48 px. At 56 × 56 px, the menu button is easier to tap and takes up a little more space.','smartbeaver'))); ?></p>
        <p><label><?php echo esc_html(sb_i('Tippfläche für Pfeile und Schließen im Portfolio-Vollbild','Portfolio viewer arrows and close button',__('Portfolio viewer arrows and close button','smartbeaver'))); ?>
            <select name="viewer_size">
                <?php foreach([48,56] as $n): ?>
                <option value="<?php echo (int)$n; ?>" <?php selected($settings['viewer_size'],$n); ?>><?php echo (int)$n; ?> × <?php echo (int)$n; ?> px</option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label><?php echo esc_html(sb_i('Startseitenfoto im neuen Tab öffnen','Open homepage photo in a new tab',__('Open homepage photo in a new tab','smartbeaver'))); ?>
            <select name="photo_link" aria-describedby="sb-mobile-link-help">
                <option value="image" <?php selected($settings['photo_link'],'image'); ?>><?php echo esc_html(sb_i('Bilddatei öffnen','Open image file',__('Open image file','smartbeaver'))); ?></option>
                <option value="story" <?php selected($settings['photo_link'],'story'); ?>><?php echo esc_html(sb_i('Zur Serie oder zum Beitrag','Open series or post',__('Open series or post','smartbeaver'))); ?></option>
            </select>
        </label></p>
        <p id="sb-mobile-link-help" class="description"><?php echo esc_html(sb_i('Beim Antippen öffnet sich das Foto immer im Vollbild. Diese Auswahl greift beim Öffnen im neuen Tab. Gibt es keine verknüpfte Serie oder keinen Beitrag, öffnet sich die Bilddatei.','Tapping always opens the full-screen viewer. This choice applies when opening a new tab. If no series or post is linked, the image file opens.',__('Tapping always opens the full-screen viewer. This choice applies when opening a new tab. If no series or post is linked, the image file opens.','smartbeaver'))); ?></p>
        <p class="sb-tools">
            <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Einstellungen speichern','Save settings',__('Save settings','smartbeaver'))); ?></button>
            <button type="submit" class="button" name="recommended" value="1"><?php echo esc_html(sb_i('Standardeinstellungen wiederherstellen','Restore defaults',__('Restore defaults','smartbeaver'))); ?></button>
        </p>
    </form>
    <?php sb_responsive_ui(true); ?>
    <a class="button" href="#images"><?php echo esc_html(sb_i('Bildgrößen und Auslieferung','Image sizes and delivery',__('Image sizes and delivery','smartbeaver'))); ?></a>
    <?php
}

add_action('admin_post_smartbeaver_ps_mobile',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('smartbeaver_ps_mobile');
    $settings=sb_mobile_defaults();
    if(empty($_POST['recommended'])){
        $size=absint($_POST['tap_size']??sb_mobile_settings()['tap_size']);
        $link=sanitize_key($_POST['photo_link']??'');
        if(!in_array($size,[44,48,56],true)||!in_array($link,['image','story'],true))wp_die('400','',['response'=>400]);
        $old=sb_mobile_settings();
        $width=sb_post_text($_POST,'preview_width',(string)$old['preview_width']);
        $viewer=sb_post_text($_POST,'viewer_size',(string)$old['viewer_size']);
        if(!in_array($width,['0','640','768','1024'],true)||!in_array($viewer,['48','56'],true))wp_die('400','',['response'=>400]);
        $settings=['tap_size'=>$size,'photo_link'=>$link,'preview_width'=>(int)$width,'viewer_size'=>(int)$viewer];
    }
    if(!update_option('smartbeaver_ps_mobile',$settings,false)&&sb_mobile_settings()!==$settings)wp_die(esc_html(sb_text('Speichern fehlgeschlagen.')));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&mobile_saved=1#mobile'));
});

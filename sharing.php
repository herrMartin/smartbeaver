<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_sharing_enabled(){
    return (bool)get_option('ps_sharing_enabled',true);
}

function sb_front_photo_actions($key){
    return ($key==='home'||str_starts_with($key,'series-'))&&is_singular(['page','post'])
        &&!is_admin()&&!(defined('REST_REQUEST')&&REST_REQUEST)&&!is_preview()&&!sb_studio_preview()
        &&is_user_logged_in()&&current_user_can('manage_options');
}

function sb_enqueue_share_preview(){
    wp_enqueue_script(BASE.'-share-preview',plugins_url('share-preview.js',__FILE__),[],sb_version(),true);
    wp_enqueue_style(BASE.'-share-preview',plugins_url('share-preview.css',__FILE__),[],sb_version());
}

function sb_front_photo_menu($id,$key,$alt){
    $crop=add_query_arg(['page'=>'ps-studio','sb_photo'=>$id,'sb_gallery'=>$key],admin_url('admin.php')).'#photos';
    ?>
    <details class="sb-front-photo-actions" name="sb-front-photo-actions">
        <summary aria-label="<?php echo esc_attr(sb_i('Mehr','More').($alt!==''?' · '.$alt:'')); ?>"><?php echo esc_html(sb_i('Mehr','More')); ?></summary>
        <div>
            <a class="sb-front-photo-link" href="<?php echo esc_url($crop); ?>"><?php echo esc_html(sb_i('Bildausschnitt','Crop')); ?></a>
            <button type="button" aria-haspopup="dialog" data-sb-share-photo="<?php echo absint($id); ?>"><?php echo esc_html(sb_i('Teilen …','Share …')); ?></button>
        </div>
    </details>
    <?php
}

function sb_studio_share_links($url,$profiles){
    $encoded=rawurlencode($url);
    $links=[];
    foreach(sb_social_platforms() as $key=>$name){
        $profile=esc_url_raw($profiles[$key]['url']??'',['https']);
        if($profile==='')continue;
        $host=wp_parse_url($profile,PHP_URL_HOST);
        $port=wp_parse_url($profile,PHP_URL_PORT);
        $link=match($key){
            'facebook'=>'https://www.facebook.com/sharer/sharer.php?u='.$encoded,
            'reddit'=>'https://www.reddit.com/submit?url='.$encoded,
            'twitter-x'=>'https://twitter.com/intent/tweet?url='.$encoded,
            'bluesky'=>'https://bsky.app/intent/compose?text='.$encoded,
            'mastodon'=>$host?'https://'.$host.($port?':'.$port:'').'/share?text='.$encoded:'',
            default=>'',
        };
        $links[]=['key'=>$key,'name'=>$name,'url'=>$link?:$profile,'manual'=>$link===''];
    }
    return $links;
}

function sb_focus_share_dialog(){
    $settings=get_option('ps_links',[])+sb_links_default();
    $paper=sanitize_hex_color(backdrop()['color'])?:'#ffffff';
    [$r,$g,$b]=sscanf(strlen($paper)===4?'#'.$paper[1].$paper[1].$paper[2].$paper[2].$paper[3].$paper[3]:$paper,'#%02x%02x%02x');
    $ink=($r*54+$g*183+$b*19)<32768?'#ffffff':'#191919';
    $style='--sb-share-paper:'.$paper.';--sb-share-ink:'.$ink.';';
    if($settings['menu_style']==='custom'){
        $style=sb_nav_surface_properties($settings).'--sb-share-paper:var(--sb-paper);--sb-share-ink:var(--sb-text);--sb-share-rule:var(--sb-rule);';
    }
    ?>
    <dialog id="sb-share-preview" lang="<?php echo esc_attr(sb_languages()['admin']); ?>" aria-labelledby="sb-share-title" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-action="ps_focus" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_focus')); ?>" style="<?php echo esc_attr($style); ?>">
        <header class="sb-share-head">
            <h2 id="sb-share-title"><?php echo esc_html(sb_i('Teilen · Vorschau','Share preview')); ?></h2>
            <button type="button" class="button" data-share-close aria-label="<?php echo esc_attr(sb_i('Vorschau schließen','Close preview')); ?>">×</button>
        </header>
        <p role="status" data-share-state></p>
        <div class="sb-share-body" data-share-options>
            <figure>
                <img data-share-image alt="<?php echo esc_attr(sb_i('Ausgewähltes Foto','Selected photo')); ?>">
                <figcaption class="sb-share-actions">
                    <a class="button" data-share-download download target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Bild speichern','Save image')); ?></a>
                    <button class="button" type="button" data-share-file hidden><?php echo esc_html(sb_i('Bild teilen …','Share image …')); ?></button>
                </figcaption>
            </figure>
            <div class="sb-share-editor">
                <div class="sb-share-selects">
                    <label><?php echo esc_html(sb_i('Teilen als','Share as')); ?><select data-share-target></select></label>
                    <label data-share-network-field><?php echo esc_html(sb_i('Netzwerk','Network')); ?><select data-share-network></select></label>
                </div>
                <label><?php echo esc_html(sb_i('Ziel-Link','Destination link')); ?><input type="url" readonly data-share-url></label>
                <label><?php echo esc_html(sb_i('Beitragstext · Vorschlag','Post text · suggestion')); ?><textarea data-share-text rows="5"></textarea></label>
                <output data-share-count></output>
                <div class="sb-share-actions">
                    <button class="button" type="button" data-share-copy-text><?php echo esc_html(sb_i('Text kopieren','Copy text')); ?></button>
                    <button class="button" type="button" data-share-copy-link><?php echo esc_html(sb_i('Link kopieren','Copy link')); ?></button>
                    <a class="button button-primary" data-share-open target="_blank" rel="noopener noreferrer" hidden></a>
                </div>
                <p class="description" data-share-manual hidden></p>
                <p class="description" data-share-profiles hidden><?php echo esc_html(sb_i('Füge unter „Social-Media-Profile“ ein Netzwerk hinzu.','Add a network under Social media profiles.')); ?></p>
                <p role="status" data-share-feedback></p>
            </div>
        </div>
    </dialog>
    <?php
}
function sb_share_menu($key){
    if(!sb_sharing_enabled()||($key!=='home'&&!str_starts_with($key,'series-')))return;
    $post=get_queried_object();
    if(!$post instanceof \WP_Post||$post->post_status!=='publish'||$post->post_password!==''||is_preview())return;

    $url=rawurlencode(get_permalink($post));
    $title=rawurlencode(get_the_title($post));
    $options=[
        'Facebook'=>'https://www.facebook.com/sharer/sharer.php?u='.$url,
        'WhatsApp'=>'https://wa.me/?text='.$url,
        sb_de()?'E-Mail':'Email'=>'mailto:?subject='.$title.'&body='.$url,
    ];
    ?>
    <details class="sb-sharing">
        <summary><?php echo sb_de()?'Teilen':'Share'; ?></summary>
        <div>
            <?php foreach($options as $label=>$link): ?>
                <a href="<?php echo esc_url($link); ?>" rel="noreferrer"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
    </details>
    <?php
}

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;


function sb_front_photo_actions($key){
    return ($key==='home'||str_starts_with($key,'series-'))&&is_singular(['page','post'])
        &&!is_admin()&&!(defined('REST_REQUEST')&&REST_REQUEST)&&!is_preview()&&!sb_studio_preview()
        &&is_user_logged_in()&&current_user_can('manage_options');
}

function sb_enqueue_share_preview(){
    wp_enqueue_script(BASE.'-share-preview',sb_asset_url('share-preview.js'),[],sb_version(),true);
    wp_enqueue_style(BASE.'-share-preview',sb_asset_url('share-preview.css'),[],sb_version());
}

function sb_front_photo_menu($id,$key,$alt){
    $crop=add_query_arg(['page'=>'smartbeaver-studio','smartbeaver_sb_photo'=>$id,'smartbeaver_sb_gallery'=>$key],admin_url('admin.php')).'#photos';
    ?>
    <details class="sb-front-photo-actions" name="sb-front-photo-actions">
        <summary aria-label="<?php echo esc_attr(sb_i('Mehr','More',__('More','smartbeaver')).($alt!==''?' · '.$alt:'')); ?>"><?php echo esc_html(sb_i('Mehr','More',__('More','smartbeaver'))); ?></summary>
        <div>
            <a class="sb-front-photo-link" href="<?php echo esc_url($crop); ?>"><?php echo esc_html(sb_i('Bildausschnitt','Crop',__('Crop','smartbeaver'))); ?></a>
            <button type="button" aria-haspopup="dialog" data-sb-share-photo="<?php echo absint($id); ?>"><?php echo esc_html(sb_i('Teilen …','Share …',__('Share …','smartbeaver'))); ?></button>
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
    $settings=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $paper=sanitize_hex_color(backdrop()['color'])?:'#ffffff';
    [$r,$g,$b]=sscanf(strlen($paper)===4?'#'.$paper[1].$paper[1].$paper[2].$paper[2].$paper[3].$paper[3]:$paper,'#%02x%02x%02x');
    $ink=($r*54+$g*183+$b*19)<32768?'#ffffff':'#191919';
    $style='--sb-share-paper:'.$paper.';--sb-share-ink:'.$ink.';';
    if($settings['menu_style']==='custom'){
        $style=sb_nav_surface_properties($settings).'--sb-share-paper:var(--sb-paper);--sb-share-ink:var(--sb-text);--sb-share-rule:var(--sb-rule);';
    }
    ?>
    <dialog id="sb-share-preview" lang="<?php echo esc_attr(sb_languages()['admin']); ?>" aria-labelledby="sb-share-title" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-action="smartbeaver_ps_focus" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_focus')); ?>" style="<?php echo esc_attr($style); ?>">
        <header class="sb-share-head">
            <h2 id="sb-share-title"><?php echo esc_html(sb_i('Teilen · Vorschau','Share preview',__('Share preview','smartbeaver'))); ?></h2>
            <button type="button" class="button" data-share-close aria-label="<?php echo esc_attr(sb_i('Vorschau schließen','Close preview',__('Close preview','smartbeaver'))); ?>">×</button>
        </header>
        <p role="status" data-share-state></p>
        <div class="sb-share-body" data-share-options>
            <figure>
                <img data-share-image alt="<?php echo esc_attr(sb_i('Ausgewähltes Foto','Selected photo',__('Selected photo','smartbeaver'))); ?>">
                <figcaption class="sb-share-actions">
                    <a class="button" data-share-download download target="_blank" rel="noopener noreferrer"><?php echo esc_html(sb_i('Bild speichern','Save image',__('Save image','smartbeaver'))); ?></a>
                    <button class="button" type="button" data-share-file hidden><?php echo esc_html(sb_i('Bild teilen …','Share image …',__('Share image …','smartbeaver'))); ?></button>
                </figcaption>
            </figure>
            <div class="sb-share-editor">
                <div class="sb-share-selects">
                    <label><?php echo esc_html(sb_i('Teilen als','Share as',__('Share as','smartbeaver'))); ?><select data-share-target></select></label>
                    <label data-share-network-field><?php echo esc_html(sb_i('Netzwerk','Network',__('Network','smartbeaver'))); ?><select data-share-network></select></label>
                </div>
                <label><?php echo esc_html(sb_i('Ziel-Link','Destination link',__('Destination link','smartbeaver'))); ?><input type="url" readonly data-share-url></label>
                <label><?php echo esc_html(sb_i('Beitragstext · Vorschlag','Post text · suggestion',__('Post text · suggestion','smartbeaver'))); ?><textarea data-share-text rows="5"></textarea></label>
                <output data-share-count></output>
                <div class="sb-share-actions">
                    <button class="button" type="button" data-share-copy-text><?php echo esc_html(sb_i('Text kopieren','Copy text',__('Copy text','smartbeaver'))); ?></button>
                    <button class="button" type="button" data-share-copy-link><?php echo esc_html(sb_i('Link kopieren','Copy link',__('Copy link','smartbeaver'))); ?></button>
                    <a class="button button-primary" data-share-open target="_blank" rel="noopener noreferrer" hidden></a>
                </div>
                <p class="description" data-share-manual hidden></p>
                <p class="description" data-share-profiles hidden><?php echo esc_html(sb_i('Füge unter „Social-Media-Profile“ ein Netzwerk hinzu.','Add a network under Social media profiles.',__('Add a network under Social media profiles.','smartbeaver'))); ?></p>
                <p role="status" data-share-feedback></p>
            </div>
        </div>
    </dialog>
    <?php
}

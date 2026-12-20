<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function can_select($id) {
    return !empty(pages()['home']) && get_post_type($id)==='post' && current_user_can('edit_post',$id)
        && current_user_can('edit_post',pages()['home']) && current_user_can('publish_pages');
}
function post_images($post) {
    $ids=[];
    $walk=static function($blocks) use (&$walk,&$ids) {
        foreach ($blocks as $block) {
            $attrs=$block['attrs']??[];
            switch($block['blockName']){
                case 'core/image': case 'core/cover': $ids[]=$attrs['id']??0; break;
                case 'core/media-text': case 'generateblocks/media': $ids[]=$attrs['mediaId']??0; break;
                case 'generateblocks/image': $ids[]=$attrs['mediaId']??$attrs['id']??0; break;
                case 'core/gallery': $ids=array_merge($ids,(array)($attrs['ids']??[])); break;
            }
            if (!empty($block['innerBlocks'])) $walk($block['innerBlocks']);
        }
    };
    $walk(parse_blocks($post->post_content));
    preg_match_all('/\bwp-image-(\d+)\b/',$post->post_content,$matches);
    $ids=array_merge($ids,$matches[1]);
    foreach (has_shortcode($post->post_content,'gallery') ? get_post_galleries($post,false) : [] as $gallery) {
        if (!empty($gallery['ids'])) $ids=array_merge($ids,wp_parse_id_list($gallery['ids']));
    }
    $ids[]=get_post_thumbnail_id($post);
    return array_values(array_filter(wp_parse_id_list($ids),static fn($id)=>$id && wp_attachment_is_image($id) && current_user_can('read_post',$id)));
}
function merge_selection($home,$before,$after) {
    // Change only the checkboxes that were edited. Keep the existing sort order.
    return array_values(array_unique(array_merge(
        array_diff($home,array_diff($before,$after)),
        array_diff($after,$before)
    )));
}
function save_galleries($new) {
    $old=get_option('ps_photos',[]);
    if($old!==$new)sb_record_galleries($old,$new);
    if (update_option('ps_photos',$new,false)) {
        if(isset(pages()['home']))clean_post_cache(pages()['home']);
        do_action('breeze_clear_all_cache');
    }
}
add_action('add_meta_boxes_post',static function($post){
    if (!can_select($post->ID)) return;
    add_meta_box('ps-post-photos',sb_text('SmartBeaver · Startseite und Vollbild'),__NAMESPACE__.'\\post_box','post','normal','high');
});
add_action('admin_enqueue_scripts',static function($hook){
    if (in_array($hook,['post.php','post-new.php'],true) && get_current_screen()->post_type==='post') {
        wp_enqueue_script('ps-post-photos',plugins_url('post-photos.js',__FILE__),[],sb_version(),true);
    }
});
function post_box($post) {
    ob_start(__NAMESPACE__.'\\sb_translate_markup');
    post_box_inner($post);
    ob_end_flush();
}
function post_box_inner($post) {
    if ($post->post_status!=='publish'||$post->post_password!=='') {
        echo '<p>Die Auswahl steht nach der Veröffentlichung des Beitrags zur Verfügung. Danach den Editor neu laden.</p>';
        return;
    }
    $ids=post_images($post);
    if (!$ids){echo '<p>Keine gespeicherten Fotos gefunden. Bitte den Beitrag mit Bildern aus der Mediathek speichern und neu laden.</p>';return;}
    $home=gallery_ids('home');
    post_labels_panel($post,$ids);
    echo '<div class="hs-picker" lang="'.esc_attr(sb_languages()['admin']).'" data-id="'.absint($post->ID).'" data-token="'.esc_attr(wp_create_nonce('ps-photos-'.$post->ID)).'">';
    echo '<p>Auswahl aus dem gespeicherten Beitrag. Änderungen werden erst mit „Startseitenbilder speichern“ öffentlich. Neue Fotos zuerst im Beitrag speichern und den Editor neu laden.</p>';
    echo '<p><button type="button" class="button" data-choice="all">Alle auswählen</button> <button type="button" class="button" data-choice="none">Auswahl aufheben</button> <strong data-total>'.count(array_intersect($ids,$home)).' von '.count($ids).' ausgewählt</strong></p>';
    echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(105px,1fr));gap:12px">';
    foreach($ids as $i=>$id){
        echo '<label style="cursor:pointer"><img style="display:block;width:100%;height:122px;object-fit:contain;background:#f5f5f5;margin-bottom:6px" src="'.esc_url(wp_get_attachment_image_url($id,'medium')).'" alt=""><input type="checkbox" value="'.absint($id).'" '.checked(in_array($id,$home,true),true,false).'> Bild '.($i+1).'</label>';
    }
    echo '</div><p><button class="button button-primary" type="button" data-choice="save">Startseitenbilder speichern</button> <span role="status"></span></p>';
    echo '<p><a href="'.esc_url(url('home')).'" target="_blank" rel="noopener">Startseite ansehen ↗</a></p></div>';
}
add_action('wp_ajax_ps_select_photos',static function(){
    $id=absint($_POST['post_id']??0);
    check_ajax_referer('ps-photos-'.$id,'token');
    if (!$id || !can_select($id)) wp_send_json_error(sb_text('Keine Berechtigung.'),403);
    $post=get_post($id);
    if ($post->post_status!=='publish'||$post->post_password!=='') wp_send_json_error(sb_text('Nur für öffentliche Beiträge.'),403);
    $valid=post_images($post);
    $before=array_filter(wp_parse_id_list(wp_unslash($_POST['before']??'')));
    $after=array_filter(wp_parse_id_list(wp_unslash($_POST['after']??'')));
    if (array_diff(array_merge($before,$after),$valid)) wp_send_json_error(sb_text('Die Bilder haben sich geändert. Bitte neu laden.'),409);
    $all=get_option('ps_photos',[]);
    $home=gallery_ids('home');
    $new=merge_selection($home,$before,$after);
    if (!$new) wp_send_json_error(sb_text('Mindestens ein Foto muss auf der Startseite bleiben.'));
    if ($new!==$home) {
        $all['home']=$new;
        save_galleries($all);
        if (gallery_ids('home')!==$new) wp_send_json_error(sb_text('Speichern fehlgeschlagen. Bitte neu laden.'));
    }
    wp_send_json_success(array_values(array_intersect($valid,$new)));
});

function post_labels_panel($post,$ids) {
    $defaults=caption_settings();
    $titles=caption_series('home');
    ?>
    <details class="hs-labels" lang="<?php echo esc_attr(sb_languages()['admin']); ?>" style="padding:12px;background:#f6f7f7;margin:12px 0" data-id="<?php echo (int)$post->ID; ?>" data-token="<?php echo esc_attr(wp_create_nonce('ps-labels-'.$post->ID)); ?>">
    <summary style="cursor:pointer;font-weight:600">Vollbild · Serienname und Modelname</summary>
    <p>Die Angaben gelten überall für dasselbe Foto, auch in der Mediathek. „Standard“ folgt SmartBeaver. Leere Seriennamen werden automatisch zugeordnet. Nur freigegebene Namen eintragen.</p>
    <div style="max-height:42vh;overflow:auto">
    <?php foreach($ids as $i=>$id):
        if(!current_user_can('edit_post',$id)) continue; ?>
        <div data-photo="<?php echo (int)$id; ?>" style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;padding:8px 0;border-bottom:1px solid #ddd">
        <div style="width:76px"><?php echo wp_get_attachment_image($id,[64,64]); ?><br>Bild <?php echo $i+1; ?></div>
        <?php foreach(['series'=>'Serienname','model'=>'Modelname'] as $key=>$name):
            $mode=get_post_meta($id,'_ps_'.$key.'_display',true); ?>
            <div style="flex:1;min-width:min(100%,260px)">
            <label><?php echo $name; ?><br><input type="text" style="width:52%" data-field="<?php echo $key; ?>_label" placeholder="<?php echo esc_attr($key==='series'?($titles[$id]??'Automatisch'):'Optional'); ?>" value="<?php echo esc_attr(get_post_meta($id,'_ps_'.$key.'_label',true)); ?>"></label>
            <select aria-label="<?php echo $name.' Bild '.($i+1); ?> anzeigen" data-field="<?php echo $key; ?>_display">
            <option value="">Standard (<?php echo $defaults[$key]?'an':'aus'; ?>)</option>
            <option value="show" <?php selected($mode,'show'); ?>>Anzeigen</option>
            <option value="hide" <?php selected($mode,'hide'); ?>>Ausblenden</option>
            </select>
            <br><button class="button-link" type="button" data-copy="<?php echo $key; ?>"><?php echo $name; ?> und Anzeige für alle übernehmen</button>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <p><button type="button" class="button button-primary" data-label-save>Vollbildangaben speichern</button> <span role="status"></span></p>
    </details>
    <?php
}
add_action('wp_ajax_ps_save_labels',static function(){
    $id=absint($_POST['post_id']??0);
    check_ajax_referer('ps-labels-'.$id,'token');
    if (!$id || !can_select($id)) wp_send_json_error(sb_text('Keine Berechtigung.'),403);
    $post=get_post($id);
    if ($post->post_status!=='publish'||$post->post_password!=='') wp_send_json_error(sb_text('Nur für öffentliche Beiträge.'),403);
    $ids=post_images($post);
    $changes=json_decode(wp_unslash((string)($_POST['changes']??'')),true);
    if (!is_array($changes)||!$changes) wp_send_json_error(sb_text('Keine Änderungen.'));
    $updates=[];
    foreach ($changes as $change) {
        [$photo,$field,$old,$value]=array_pad((array)$change,4,null);
        if (!in_array($photo,$ids,true)||!current_user_can('edit_post',$photo)) wp_send_json_error(sb_text('Foto nicht freigegeben.'),403);
        if (!in_array($field,['series_label','series_display','model_label','model_display'],true)||!is_string($value)) wp_send_json_error(sb_text('Ungültiges Feld.'));
        if (str_ends_with($field,'_display')&&!in_array($value,['','show','hide'],true)) wp_send_json_error(sb_text('Ungültige Anzeige.'));
        $key='_ps_'.$field;
        if ($old!==get_post_meta($photo,$key,true)) wp_send_json_error(sb_text('Foto wurde zwischenzeitlich geändert. Bitte neu laden.'),409);
        $updates[]=[$photo,$key,sanitize_text_field($value)];
    }
    $saved=[];
    foreach ($updates as [$photo,$key,$value]) {
        if ($value==='') delete_post_meta($photo,$key);
        else update_post_meta($photo,$key,wp_slash($value));
        $saved[]=get_post_meta($photo,$key,true);
    }
    do_action('breeze_clear_all_cache');
    if ($saved!==array_column($updates,2)) wp_send_json_error(sb_text('Nicht alles gespeichert. Bitte neu laden.'));
    wp_send_json_success($saved);
});

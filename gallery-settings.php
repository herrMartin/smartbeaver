<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_gallery_snapshot(){
    $galleries=[];
    foreach(array_merge(['home'],series_keys()) as $key)$galleries[$key]=gallery_ids($key);
    return $galleries;
}
function sb_gallery_revision($galleries){
    return hash('sha256',serialize([$galleries,get_option('smartbeaver_ps_photos',[]),caption_settings()]));
}
function sb_gallery_changes($photos,$reset,$revision){
    $current=sb_gallery_snapshot();
    if($revision!==sb_gallery_revision($current)){
        return new \WP_Error('stale',sb_i('Die Galerien haben sich geändert. Bitte neu laden.','The galleries changed. Please reload.',__('The galleries changed. Please reload.','smartbeaver')));
    }
    $selected=get_option('smartbeaver_ps_photos',[]);
    if(!is_array($selected))$selected=[];
    if(!is_array($photos)||!is_array($reset))return new \WP_Error('invalid','Invalid galleries');
    foreach($current as $key=>$ids){
        if(!array_key_exists($key,$photos))continue;
        if(!empty($reset[$key])){
            unset($selected[$key]);
            continue;
        }
        $input=$photos[$key];
        if(!is_string($input)||($input!==''&&!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D',$input))){
            return new \WP_Error('invalid',sb_i('Ungültige Bildauswahl.','Invalid photo selection.',__('Invalid photo selection.','smartbeaver')));
        }
        if($input===implode(',',$ids))continue;
        $list=$input===''?[]:array_values(wp_parse_id_list($input));
        sb_prime_photos($list);
        foreach($list as $id){
            if(in_array($id,$ids,true)&&!sb_media_displayable($id))continue;
            if(!sb_media_displayable($id)||!wp_attachment_is_image($id)||!current_user_can('read_post',$id)){
                return new \WP_Error('missing',sb_i('Bild nicht verfügbar. Bitte Auswahl prüfen.','Photo unavailable. Check your selection.',__('Photo unavailable. Check your selection.','smartbeaver')));
            }
        }
        $selected[$key]=$list;
    }
    return $selected;
}

function sb_unassigned_photos($page){
    // Read cacheable ID pages shared by every gallery edit. Do not fetch
    // metadata for already assigned images or build a large SQL exclusion list.
    $assigned=[];
    foreach(sb_gallery_snapshot() as $ids){
        foreach($ids as $id)$assigned[(int)$id]=true;
    }
    $skip=(max(1,(int)$page)-1)*24;
    $selected=[];
    $pageNumber=1;
    $before=PHP_INT_MAX;
    do{
        $query=new \WP_Query([
            'post_type'=>'attachment','post_mime_type'=>'image','post_status'=>['inherit','publish','private'],
            'fields'=>'ids','no_found_rows'=>true,'posts_per_page'=>200,'paged'=>$pageNumber++,
            'orderby'=>'ID','order'=>'DESC','update_post_term_cache'=>false,'update_post_meta_cache'=>false,
        ]);
        // Stop if another extension interferes with ID ordering or pagination.
        if(!$query->posts||(int)$query->posts[0]>=$before)break;
        $before=(int)$query->posts[count($query->posts)-1];
        foreach($query->posts as $id){
            $id=(int)$id;
            if(isset($assigned[$id]))continue;
            if($skip>0){$skip--;continue;}
            $selected[]=$id;
            if(count($selected)>24)break 2;
        }
    }while(count($query->posts)===200);
    $more=count($selected)>24;
    if($more)array_pop($selected);
    if($selected)_prime_post_caches($selected,false,true);
    $photos=[];
    foreach($selected as $id){
        $post=get_post($id);
        if(!$post)continue;

        if(!current_user_can('read_post',$post->ID)||!sb_media_displayable($post->ID)||!wp_attachment_is_image($post->ID))continue;
        $url=wp_get_attachment_image_url($post->ID,'thumbnail');
        if(!$url)continue;
        $photos[]=[
            'id'=>$post->ID,'title'=>get_the_title($post)?:'#'.$post->ID,
            'alt'=>sb_gallery_saved_alt($post->ID),'url'=>esc_url_raw($url),
            'variants'=>sb_admin_variants($post->ID),
        ];
    }
    return ['photos'=>$photos,'more'=>$more];
}

add_action('wp_ajax_smartbeaver_ps_unassigned_photos',static function(){
    check_ajax_referer('smartbeaver_ps_unassigned_photos','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    wp_send_json_success(sb_unassigned_photos(max(1,absint($_POST['page']??1))));
});

function sb_unassigned_photos_panel(){
    $targets=array_intersect_key(sb_gallery_snapshot(),pages());
    if(!$targets&&!sb_can_publish_images('page'))return;
    ?>
    <section class="sb-unassigned" data-unassigned-photos data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_unassigned_photos')); ?>">
        <h2><?php echo esc_html(sb_i('Bilder ohne Galerie','Photos without a gallery',__('Photos without a gallery','smartbeaver'))); ?></h2>
        <p><?php echo esc_html(sb_i('Hier findest du Bilder, die noch keiner SmartBeaver-Galerie zugeordnet sind. Markiere die Bilder für eine Galerie oder eine neue Seite.','These images are not yet assigned to a SmartBeaver gallery. Select images for a gallery or a new page.',__('These images are not yet assigned to a SmartBeaver gallery. Select images for a gallery or a new page.','smartbeaver'))); ?></p>
        <?php if($targets): ?>
        <div class="sb-tools">
            <label><?php echo esc_html(sb_i('Zielgalerie','Destination gallery',__('Destination gallery','smartbeaver'))); ?>
                <select data-unassigned-target>
                    <?php foreach($targets as $key=>$ids): ?>
                        <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($key==='home'?sb_i('Startseite','Homepage',__('Homepage','smartbeaver')):get_the_title(pages()[$key])); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="button" class="button" data-unassigned-add disabled><?php echo esc_html(sb_i('Auswahl hinzufügen','Add selection',__('Add selection','smartbeaver'))); ?></button>
        </div>
        <?php endif; ?>
        <div class="sb-unassigned-list" data-unassigned-list></div>
        <?php sb_publish_images_controls('page'); ?>
        <p role="status" data-unassigned-status hidden></p>
        <button type="button" class="button" data-unassigned-more><?php echo esc_html(sb_i('Bilder laden','Load photos',__('Load photos','smartbeaver'))); ?></button>
    </section>
    <?php
}

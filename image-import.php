<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_image_import_panel(){
    if(!current_user_can('upload_files'))return;
    ?>
    <div id="sb-image-import" data-action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_image_import')); ?>">
        <h2><?php echo esc_html(sb_i('Bilder importieren und verteilen','Import and place images')); ?></h2>
        <p><?php echo esc_html(sb_i('Lade neue Bilder hoch oder wähle vorhandene aus der Mediathek. Markiere sie anschließend und wähle eine Galerie, die Startseite oder eine Seite für die Bildblöcke.','Upload new images or choose existing ones from the Media Library. Select them and choose a gallery, the homepage, or a page for their image blocks.')); ?></p>
        <div class="sb-import-drop" data-drop-zone>
            <p><?php echo esc_html(sb_i('Bilddateien hier ablegen','Drop image files here')); ?></p>
            <div class="sb-tools">
                <label class="screen-reader-text" for="sb-import-files"><?php echo esc_html(sb_i('Bilddateien auswählen','Choose image files')); ?></label>
                <input id="sb-import-files" type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" multiple>
                <button type="button" class="button" data-library><?php echo esc_html(sb_i('Aus der Mediathek wählen','Choose from Media Library')); ?></button>
            </div>
        </div>
        <p class="description"><?php echo esc_html(sb_i('Neue JPEGs werden beim Import nach WebP umgewandelt und bei Bedarf auf 2880 px Höhe verkleinert. Ist eine sichere Umwandlung möglich, optimiert SmartBeaver auch PNGs.','New JPEGs are converted to WebP and reduced to 2880 px tall if needed. SmartBeaver also optimizes PNGs when it can convert them safely.')); ?></p>
        <p data-result role="status" aria-live="polite"></p>
        <div data-sort-controls hidden>
            <p><label><input type="checkbox" data-select-all> <?php echo esc_html(sb_i('Alle Bilder auswählen','Select all images')); ?></label></p>
            <ul data-images class="sb-import-images"></ul>
            <div class="sb-tools">
                <label><?php echo esc_html(sb_i('Seite oder Beitrag suchen','Find a page or post')); ?> <input type="search" data-search></label>
                <label><?php echo esc_html(sb_i('Ziel auswählen','Choose a destination')); ?> <select data-target required></select></label>
                <button type="button" class="button button-primary" data-assign><?php echo esc_html(sb_i('Ausgewählte Bilder hinzufügen','Add selected images')); ?></button>
            </div>
        </div>
    </div>
    <?php
}

function sb_import_destinations($search=''){
    $targets=[];
    $assigned=pages();
    foreach($assigned as $key=>$id){
        if($key!=='home'&&!str_starts_with($key,'series-'))continue;
        if(get_post_status($id)==='trash'||!current_user_can('edit_post',$id))continue;
        $targets[]=['id'=>'gallery:'.$key,'label'=>$key==='home'?sb_i('Startseite · Galerie','Homepage · Gallery'):
            sb_i('Galerie · ','Gallery · ').get_the_title($id)];
    }
    $posts=get_posts([
        'post_type'=>['page','post'],'post_status'=>['publish','draft','private','future','pending'],
        'numberposts'=>30,'orderby'=>'modified','s'=>$search,'update_post_term_cache'=>false,
    ]);
    foreach($posts as $post){
        if(!current_user_can('edit_post',$post->ID)||(int)($assigned['home']??0)===$post->ID)continue;
        $kind=$post->post_type==='page'?sb_i('Seite · ','Page · '):sb_i('Beitrag · ','Post · ');
        $targets[]=['id'=>'content:'.$post->ID,'label'=>$kind.(get_the_title($post)?:'#'.$post->ID)];
    }
    return $targets;
}

function sb_import_optimize_upload($upload,&$original,&$note){
    if(!in_array($upload['type'],['image/jpeg','image/png'],true))return $upload;
    $file=$upload['file'];
    try{
        $result=sb_webp_encode($file,sb_quality(get_option('ps_webp_quality',82)),SB_HEIGHT,$upload['type']);
        $path=$result['path'];
        $filename=wp_unique_filename(dirname($file),pathinfo($file,PATHINFO_FILENAME).'.webp');
        $target=dirname($file).'/'.$filename;
        try{
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Never overwrite a simultaneous upload with the same filename.
            $stream=fopen($target,'xb');
            if(!$stream)throw new \RuntimeException('write');
            try{
                $copied=readfile_to_stream_sb($path,$stream);
            }finally{
                sb_webp_close($stream);
            }
            if(!$copied||filesize($target)!==$result['filesize']){
                wp_delete_file($target);
                throw new \RuntimeException('write');
            }
        }finally{
            wp_delete_file($path);
        }
        $original=$file;
        $note=sb_i('Als WebP importiert','Imported as WebP');
        $url=substr($upload['url'],0,strrpos($upload['url'],'/')+1).rawurlencode($filename);
        return ['file'=>$target,'url'=>$url,'type'=>'image/webp'];
    }catch(\Throwable $error){
        $note=sb_i('Im Originalformat importiert','Imported in original format');
        return $upload;
    }
}

function sb_import_upload(){
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $mimes=array_intersect(get_allowed_mime_types(),['image/jpeg','image/png','image/webp','image/gif','image/avif']);
    $original='';
    $note='';
    $prepare=static function($upload,$context)use(&$original,&$note){
        return $context==='upload'?sb_import_optimize_upload($upload,$original,$note):$upload;
    };
    $size_limit=static function($threshold)use(&$original){
        return $original!==''?false:$threshold;
    };
    add_filter('wp_handle_upload',$prepare,20,2);
    add_filter('big_image_size_threshold',$size_limit,20);
    try{
        $id=media_handle_upload('image',0,[],['test_form'=>false,'mimes'=>$mimes]);
    }finally{
        remove_filter('wp_handle_upload',$prepare,20);
        remove_filter('big_image_size_threshold',$size_limit,20);
    }
    if(is_wp_error($id))return $id;
    if(!$id)return new \WP_Error('ps_import_attachment',sb_i('Der Mediathek-Eintrag konnte nicht angelegt werden.','The Media Library entry could not be created.'));
    $meta=wp_get_attachment_metadata($id);
    if($original!==''){
        $attached=get_attached_file($id);
        if(!empty($meta['width'])&&!empty($meta['height'])&&$attached&&is_file($attached)
            &&get_post_mime_type($id)==='image/webp'){
            wp_delete_file($original);
        }else{
            $note=sb_i('Importiert · Original wegen fehlender Bilddaten aufbewahrt','Imported · original kept because image metadata is missing');
        }
    }
    if(($meta['height']??0)>SB_HEIGHT){
        $mime=get_post_mime_type($id);
        $file=get_attached_file($id);
        $resized=false;
        try{
            $resized=$file&&($mime==='image/jpeg'||($mime==='image/png'&&!sb_png_animated($file)))&&sb_resize($id);
        }catch(\Throwable $error){
            // The import succeeded. Keep the attachment when optional size generation fails.
        }
        if($resized){
            update_post_meta($id,'_ps_2880',1);
        }else{
            $note=sb_i('Importiert · keine kleinere Kopie erstellt','Imported · no smaller copy created');
        }
    }
    return ['id'=>$id,'title'=>get_the_title($id)?:'#'.$id,'thumb'=>wp_get_attachment_image_url($id,'thumbnail')?:'','note'=>$note];
}

function sb_import_content_images($blocks){
    $ids=[];
    foreach($blocks as $block){
        if($block['blockName']==='core/image'&&!empty($block['attrs']['id']))$ids[]=(int)$block['attrs']['id'];
        if(!empty($block['innerBlocks']))$ids=array_merge($ids,sb_import_content_images($block['innerBlocks']));
    }
    return $ids;
}

function sb_import_assign($target,$ids){
    if(!$ids||count($ids)>100)return new \WP_Error('ps_import_selection',sb_i('Wähle bis zu 100 Bilder auf einmal.','Select up to 100 images at a time.'));
    foreach($ids as $id){
        if(!wp_attachment_is_image($id)||!current_user_can('read_post',$id)){
            return new \WP_Error('ps_import_image',sb_i('Mindestens ein Bild ist nicht mehr verfügbar.','At least one image is no longer available.'));
        }
    }
    if(str_starts_with($target,'gallery:')){
        $key=substr($target,8);
        $owner=(int)(pages()[$key]??0);
        if($owner&&($key==='home'||str_starts_with($key,'series-'))&&current_user_can('edit_post',$owner)&&get_post_status($owner)!=='trash'){
            $galleries=get_option('ps_photos',[]);
            $galleries[$key]=array_values(array_unique(array_merge(gallery_ids($key),$ids)));
            if(save_galleries($galleries))return true;
        }
    }elseif(preg_match('/^content:([1-9][0-9]*)$/D',$target,$match)){
        $post=get_post((int)$match[1]);
        if($post&&in_array($post->post_type,['page','post'],true)&&!in_array($post->post_status,['trash','auto-draft'],true)
            &&!wp_check_post_lock($post->ID)&&current_user_can('edit_post',$post->ID)){
            $existing=sb_import_content_images(parse_blocks($post->post_content));
            $markup='';
            foreach(array_diff($ids,$existing) as $id){
                $url=esc_url(wp_get_attachment_image_url($id,'large'));
                if(!$url)continue;
                $alt=esc_attr(trim((string)get_post_meta($id,'_wp_attachment_image_alt',true)));
                $markup.="\n\n".get_comment_delimited_block_content('core/image',['id'=>$id,'sizeSlug'=>'large','linkDestination'=>'none'],
                    '<figure class="wp-block-image size-large"><img src="'.$url.'" alt="'.$alt.'" class="wp-image-'.absint($id).'"/></figure>');
            }
            if($markup==='')return true;
            $updated=wp_update_post(['ID'=>$post->ID,'post_content'=>wp_slash($post->post_content.$markup)],true);
            if(!is_wp_error($updated)&&$updated){sb_clear_cache();return true;}
        }
    }
    return new \WP_Error('ps_import_target',sb_i('Das Ziel ist nicht verfügbar oder wird gerade bearbeitet.','The destination is unavailable or currently being edited.'));
}

add_action('wp_ajax_ps_image_import',static function(){
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    check_ajax_referer('ps_image_import','nonce');
    $mode=sb_post_text('mode');
    if($mode==='upload'){
        if(!isset($_FILES['image']['name'])||!is_string($_FILES['image']['name'])){
            wp_send_json_error(sb_i('Wähle eine Bilddatei innerhalb des Upload-Limits.','Choose an image within the upload limit.'),400);
        }
        $result=sb_import_upload();
    }elseif($mode==='destinations'){
        $result=sb_import_destinations(sb_post_text('query'));
    }elseif($mode==='assign'){
        require_once ABSPATH.'wp-admin/includes/post.php';
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        if(!\WP_Upgrader::create_lock('ps_import_assign',30)){
            wp_send_json_error(sb_i('Eine Zuordnung wird gerade gespeichert. Versuche es gleich erneut.','Another assignment is being saved. Try again shortly.'),409);
        }
        try{
            $result=sb_import_assign(sb_post_text('target'),wp_parse_id_list(sb_post_array('ids')));
        }finally{
            \WP_Upgrader::release_lock('ps_import_assign');
        }
    }else{
        wp_send_json_error('400',400);
    }
    if(is_wp_error($result))wp_send_json_error($result->get_error_message(),409);
    wp_send_json_success($result);
});

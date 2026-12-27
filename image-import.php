<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
require_once __DIR__.'/image-import-parallel.php';

const SB_IMPORT_HEIGHTS=[1080,1440,1920,2880];
const SB_IMPORT_QUALITIES=[75,80,85,90,92];

function sb_can_publish_images($type){
    if(!in_array($type,['page','post'],true)||!current_user_can('manage_options')||!current_user_can('upload_files'))return false;
    $caps=get_post_type_object($type)->cap;
    return current_user_can($caps->create_posts)&&current_user_can($caps->publish_posts);
}

function sb_publish_images_controls($type){
    if(!sb_can_publish_images($type))return;
    $page=$type==='page';
    ?>
    <div class="sb-publish-images" data-image-publisher hidden>
        <div class="sb-tools">
            <label><?php echo esc_html($page?sb_i('Titel der neuen Seite','New page title',__('New page title','smartbeaver')):sb_i('Titel des neuen Beitrags','New post title',__('New post title','smartbeaver'))); ?>
                <input type="text" maxlength="160" data-publish-title>
            </label>
            <button type="button" class="button" data-publish-images="<?php echo esc_attr($type); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_image_import')); ?>" disabled>
                <?php echo esc_html($page?sb_i('Seite veröffentlichen','Publish page',__('Publish page','smartbeaver')):sb_i('Beitrag veröffentlichen','Publish post',__('Publish post','smartbeaver'))); ?>
            </button>
        </div>
        <p class="description"><?php echo esc_html(sb_i('Die neue Galerie erscheint im Hauptmenü deines Portfolios.','The new gallery appears in your portfolio’s main menu.',__('The new gallery appears in your portfolio’s main menu.','smartbeaver'))); ?></p>
        <p data-publish-result role="status"></p>
    </div>
    <?php
}

function sb_image_import_panel(){
    if(!current_user_can('upload_files'))return;
    $imagick=sb_imagick_webp();
    ?>
    <div id="sb-image-import" data-action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_image_import')); ?>"
         data-limit="<?php echo (int)wp_max_upload_size(); ?>" data-drafts="<?php echo (int)current_user_can('edit_posts'); ?>">
        <div class="sbi-top">
            <h2><?php echo esc_html(sb_i('Bilder importieren','Import images',__('Import images','smartbeaver'))); ?></h2>
            <a href="#photos"><?php echo esc_html(sb_i('Galerien & Reihenfolge','Galleries & order',__('Galleries & order','smartbeaver'))); ?></a>
        </div>
        <div class="sb-import-drop" data-drop-zone>
            <span class="dashicons dashicons-upload" aria-hidden="true"></span>
            <div>
                <strong><?php echo esc_html(sb_i('Fotos hier ablegen','Drop photos here',__('Drop photos here','smartbeaver'))); ?></strong>
                <small><?php echo esc_html(sb_i('Neue Dateien landen direkt in der Mediathek.','New files go straight to the Media Library.',__('New files go straight to the Media Library.','smartbeaver'))); ?></small>
            </div>
            <div class="sbi-tools">
                <input id="sb-import-files" type="file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" multiple hidden>
                <input type="file" data-folder webkitdirectory multiple hidden>
                <button type="button" class="button button-primary" data-files><?php echo esc_html(sb_i('Fotos hochladen','Upload photos',__('Upload photos','smartbeaver'))); ?></button>
                <button type="button" class="button" data-directory hidden><?php echo esc_html(sb_i('Ordner hochladen','Upload folder',__('Upload folder','smartbeaver'))); ?></button>
                <button type="button" class="button" data-library><?php echo esc_html(sb_i('Aus der Mediathek','Media Library',__('Media Library','smartbeaver'))); ?></button>
            </div>
        </div>
        <details class="sbi-settings">
        <summary><?php echo esc_html(sb_i('Bildgröße, Qualität & Upload','Image size, quality & uploads',__('Image size, quality & uploads','smartbeaver'))); ?> <span data-settings-info></span></summary>
        <fieldset class="sb-import-settings" data-upload-settings>
            <legend class="screen-reader-text"><?php echo esc_html(sb_i('Import-Einstellungen','Import settings',__('Import settings','smartbeaver'))); ?></legend>
            <?php sb_import_slider('height',sb_i('Maximale WebP-Höhe','Maximum WebP height',__('Maximum WebP height','smartbeaver')),SB_IMPORT_HEIGHTS,3,' px'); ?>
            <?php sb_import_slider('quality',sb_i('WebP-Qualität','WebP quality',__('WebP quality','smartbeaver')),SB_IMPORT_QUALITIES,1,''); ?>
            <label>
                <?php echo esc_html(sb_i('Komprimierung (Imagick)','Compression (Imagick)',__('Compression (Imagick)','smartbeaver'))); ?>
                <select name="effort" aria-describedby="sb-import-effort-help" <?php disabled(!$imagick); ?>>
                    <option value="0"><?php echo esc_html(sb_i('Schnell','Fast',__('Fast','smartbeaver'))); ?></option>
                    <option value="3" selected><?php echo esc_html(sb_i('Ausgewogen','Balanced',__('Balanced','smartbeaver'))); ?></option>
                    <option value="6"><?php echo esc_html(sb_i('Gründlich','Thorough',__('Thorough','smartbeaver'))); ?></option>
                </select>
                <span class="description" id="sb-import-effort-help"><?php echo esc_html(sb_i('Mehr Aufwand dauert länger und kann bei gleicher Qualität kleinere Dateien ergeben.','Higher effort takes longer and can produce smaller files at the same quality.',__('Higher effort takes longer and can produce smaller files at the same quality.','smartbeaver'))); ?></span>
            </label>
            <label>
                <?php echo esc_html(sb_i('Parallele Uploads','Parallel uploads',__('Parallel uploads','smartbeaver'))); ?>
                <select name="parallel" aria-describedby="sb-import-parallel-help">
                    <option value="auto">Auto</option>
                    <option value="1">1</option><option value="2">2</option><option value="3">3</option>
                </select>
                <span class="description" id="sb-import-parallel-help"><?php echo esc_html(sb_i('Auto lädt je nach Serverleistung ein oder zwei Fotos gleichzeitig hoch.','Auto uploads one or two photos at a time, depending on server capacity.',__('Auto uploads one or two photos at a time, depending on server capacity.','smartbeaver'))); ?></span>
            </label>
        </fieldset>
        <details class="sb-import-color">
            <summary><?php echo esc_html(sb_i('Farbprofile beim Import','Color profiles on import',__('Color profiles on import','smartbeaver'))); ?></summary>
            <p><?php echo esc_html(sb_i('Imagick konvertiert unterstützte eingebettete Farbprofile in JPEG und PNG nach sRGB und schreibt das Profil in die WebP-Datei. Das gilt auch für CMYK-JPEGs mit nutzbarem Profil.','Imagick converts supported embedded color profiles in JPEG and PNG to sRGB and embeds the resulting profile in the WebP file. This includes CMYK JPEGs with a usable profile.',__('Imagick converts supported embedded color profiles in JPEG and PNG to sRGB and embeds the resulting profile in the WebP file. This includes CMYK JPEGs with a usable profile.','smartbeaver'))); ?></p>
            <p><?php echo esc_html(sb_i('GD kann bei JPEG und PNG das ursprüngliche RGB-Profil in der WebP-Datei erhalten. Wenn eine sichere Umwandlung scheitert, bleibt das Quellformat erhalten.','GD can preserve the original RGB profile of a JPEG or PNG in the WebP file. If safe conversion fails, the image stays in its source format.',__('GD can preserve the original RGB profile of a JPEG or PNG in the WebP file. If safe conversion fails, the image stays in its source format.','smartbeaver'))); ?></p>
            <p><strong><?php echo esc_html($imagick?sb_i('Auf diesem Server verfügbar: Imagick mit WebP.','Available on this server: Imagick with WebP.',__('Available on this server: Imagick with WebP.','smartbeaver')):
                (function_exists('imagewebp')?sb_i('Auf diesem Server verfügbar: GD mit WebP.','Available on this server: GD with WebP.',__('Available on this server: GD with WebP.','smartbeaver')):
                    sb_i('Dieser Server unterstützt keine WebP-Kodierung für den Import.','This server has no supported WebP encoder for imports.',__('This server has no supported WebP encoder for imports.','smartbeaver')))); ?></strong></p>
        </details>
        </details>
        <p data-result role="status" aria-live="polite"></p>
        <ul class="sb-import-progress" data-upload-details hidden></ul>
        <p data-upload-summary hidden></p>
        <div data-upload-errors hidden></div>
        <div class="sbi-intro">
            <?php foreach([sb_i('Fotos auswählen','Choose photos',__('Choose photos','smartbeaver')),sb_i('Serien zuordnen','Choose series',__('Choose series','smartbeaver')),sb_i('Prüfen und speichern','Review and save',__('Review and save','smartbeaver'))] as $i=>$step): ?>
                <span><b><?php echo (int)($i+1); ?></b><?php echo esc_html($step); ?></span>
            <?php endforeach; ?>
        </div>
        <div data-sort-controls hidden></div>
        <?php if(sb_can_publish_images('post')): ?>
        <details class="sbi-publish" hidden>
            <summary><?php echo esc_html(sb_i('Markierte Fotos direkt als neuen Beitrag veröffentlichen','Publish selected photos as a new post now',__('Publish selected photos as a new post now','smartbeaver'))); ?></summary>
            <?php sb_publish_images_controls('post'); ?>
        </details>
        <?php endif; ?>
    </div>
    <?php
}

function sb_import_slider($name,$label,$presets,$index,$unit){
    $id='sb-import-'.$name;
    ?>
    <div>
        <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
        <output for="<?php echo esc_attr($id); ?>" data-preset-output><?php echo esc_html($presets[$index].$unit); ?></output>
        <input type="range" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" min="0"
            max="<?php echo count($presets)-1; ?>" value="<?php echo (int)$index; ?>"
            data-presets="<?php echo esc_attr(wp_json_encode($presets)); ?>" data-unit="<?php echo esc_attr($unit); ?>"
            aria-valuetext="<?php echo esc_attr($presets[$index].$unit); ?>">
        <div class="sb-import-presets" aria-hidden="true"><?php foreach($presets as $value){echo '<span>'.(int)$value.'</span>';} ?></div>
    </div>
    <?php
}

function sb_import_choice(array $form,$field,$allowed,$default){
    $value=filter_var(sb_post_text($form,$field),FILTER_VALIDATE_INT);
    return in_array($value,$allowed,true)?$value:$default;
}

function sb_import_destinations($search='',$scope='all'){
    $targets=[];
    $assigned=pages();
    if($scope!=='content')foreach($assigned as $key=>$id){
        if($key!=='home'&&!str_starts_with($key,'series-'))continue;
        if(get_post_status($id)==='trash'||!current_user_can('edit_post',$id))continue;
        $name=$key==='home'?sb_i('Startseite','Homepage',__('Homepage','smartbeaver')):(get_the_title($id)?:'#'.$id);
        $target=['id'=>'gallery:'.$key,'label'=>$key==='home'?sb_i('Startseite · Galerie','Homepage · Gallery',__('Homepage · Gallery','smartbeaver')):sb_i('Galerie · ','Gallery · ').$name];
        if($scope==='galleries'){
            $ids=gallery_ids($key);
            $target+=['name'=>wp_specialchars_decode($name,ENT_QUOTES),'status'=>get_post_status($id),'photos'=>array_values($ids),
                'thumb'=>$ids?(wp_get_attachment_image_url(reset($ids),'thumbnail')?:''):''];
        }
        $targets[]=$target;
    }
    if($scope==='galleries')return $targets;
    $posts=get_posts([
        'post_type'=>['page','post'],'post_status'=>['publish','draft','private','future','pending'],
        'numberposts'=>30,'orderby'=>'modified','s'=>$search,'update_post_term_cache'=>false,
    ]);
    foreach($posts as $post){
        if(!current_user_can('edit_post',$post->ID)||(int)($assigned['home']??0)===$post->ID)continue;
        $kind=$post->post_type==='page'?sb_i('Seite · ','Page · '):sb_i('Beitrag · ','Post · ');
        $targets[]=['id'=>'content:'.$post->ID,'label'=>wp_specialchars_decode($kind.(get_the_title($post)?:'#'.$post->ID),ENT_QUOTES),
            'status'=>$post->post_status];
    }
    return $targets;
}

function sb_import_optimize_upload($upload,&$original,&$note,&$protected,$height,$quality,$effort){
    if(!in_array($upload['type'],['image/jpeg','image/png'],true))return $upload;
    $file=$upload['file'];
    try{
        $result=sb_webp_encode($file,$quality,$height,$upload['type'],$effort);
        $path=$result['path'];
        $filename=wp_unique_filename(dirname($file),pathinfo($file,PATHINFO_FILENAME).'.webp');
        $target=dirname($file).'/'.$filename;
        try{
            $stream=sb_exclusive_file($target);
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
        if($result['color']==='preserved')$protected=$target;
        $note=sb_i('Als WebP importiert','Imported as WebP',__('Imported as WebP','smartbeaver'));
        $url=substr($upload['url'],0,strrpos($upload['url'],'/')+1).rawurlencode($filename);
        return ['file'=>$target,'url'=>$url,'type'=>'image/webp'];
    }catch(\Throwable $error){
        $note=sb_i('Im Originalformat importiert','Imported in original format',__('Imported in original format','smartbeaver'));
        return $upload;
    }
}

function sb_import_size_summary($input,$output){
    $unknown=sb_i('unbekannt','unavailable',__('unavailable','smartbeaver'));
    $before=$input>0?size_format($input,2):$unknown;
    $after=$output>0?size_format($output,2):$unknown;
    if($input<=0||$output<=0){
        $change=sb_i('Änderung unbekannt','Change unavailable',__('Change unavailable','smartbeaver'));
    }elseif($input===$output){
        $change=sb_i('0 % Änderung','0% change',__('0% change','smartbeaver'));
    }else{
        $percent=abs($input-$output)*100/$input;
        $number=$percent<0.1?'< '.number_format_i18n(0.1,1):number_format_i18n($percent,1);
        $change=sprintf($output<$input?sb_i('%s %% kleiner','%s%% smaller'):sb_i('%s %% größer','%s%% larger'),$number);
    }
    return sprintf(sb_i('Vorher: %1$s · Nachher: %2$s · %3$s','Before: %1$s · After: %2$s · %3$s'),$before,$after,$change);
}

function sb_import_upload($height,$quality,$effort){
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $mimes=array_intersect(get_allowed_mime_types(),['image/jpeg','image/png','image/webp','image/gif','image/avif']);
    $original='';
    $note='';
    $protected='';
    $input_size=0;
    $prepare=static function($upload,$context)use(&$original,&$note,&$protected,&$input_size,$height,$quality,$effort){
        if($context!=='upload')return $upload;
        $input_size=wp_filesize($upload['file']);
        return sb_import_optimize_upload($upload,$original,$note,$protected,$height,$quality,$effort);
    };
    $size_limit=static function($threshold)use(&$original){
        return $original!==''?false:$threshold;
    };
    $sizes=static function($sizes,$meta,$id)use(&$protected){
        return $protected!==''&&get_attached_file($id,true)===$protected?[]:$sizes+sb_variants()+sb_preview_sizes();
    };
    $claim=static function($id)use(&$original){
        if($original!==''&&get_post_mime_type($id)==='image/webp')sb_optimizer_hold($id);
    };
    // Only the explicit studio import uses this upload directory. Keep the
    // normal WordPress uploader and let Core validate and move the new file.
    $location='/smartbeaver/imports/'.bin2hex(random_bytes(12));
    $destination=static function($uploads)use($location){
        if(!empty($uploads['error']))return $uploads;
        $base=untrailingslashit($uploads['basedir']);
        if(is_link($base.'/smartbeaver')||is_link($base.'/smartbeaver/imports')||is_link($base.$location)){
            $uploads['error']=__('SmartBeaver cannot use the selected upload directory.','smartbeaver');
            return $uploads;
        }
        $uploads['subdir']=$location;
        $uploads['path']=$base.$location;
        $uploads['url']=untrailingslashit($uploads['baseurl']).$location;
        return $uploads;
    };
    add_filter('upload_dir',$destination);
    add_action('add_attachment',$claim,1);
    add_filter('wp_handle_upload',$prepare,20,2);
    add_filter('big_image_size_threshold',$size_limit,20);
    add_filter(SmartBeaver_Integrations::IMAGE_SIZES,$sizes,20,3);
    try{
        $id=media_handle_upload('image',0,[],['test_form'=>false,'mimes'=>$mimes]);
    }finally{
        remove_filter('upload_dir',$destination);
        remove_action('add_attachment',$claim,1);
        remove_filter('wp_handle_upload',$prepare,20);
        remove_filter('big_image_size_threshold',$size_limit,20);
        remove_filter(SmartBeaver_Integrations::IMAGE_SIZES,$sizes,20);
    }
    if(is_wp_error($id))return $id;
    if(!$id)return new \WP_Error('smartbeaver_ps_import_attachment',sb_i('Der Mediathek-Eintrag konnte nicht angelegt werden.','The Media Library entry could not be created.',__('The Media Library entry could not be created.','smartbeaver')));
    $meta=wp_get_attachment_metadata($id);
    if($original!==''){
        $attached=get_attached_file($id);
        if(!empty($meta['width'])&&!empty($meta['height'])&&$attached&&is_file($attached)
            &&get_post_mime_type($id)==='image/webp'){
            wp_delete_file($original);
        }else{
            $note=sb_i('Importiert · Original wegen fehlender Bilddaten aufbewahrt','Imported · original kept because image metadata is missing',__('Imported · original kept because image metadata is missing','smartbeaver'));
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
            update_post_meta($id,'_smartbeaver_ps_2880',1);
        }else{
            $note=sb_i('Importiert · keine kleinere Kopie erstellt','Imported · no smaller copy created',__('Imported · no smaller copy created','smartbeaver'));
        }
    }
    $file=get_attached_file($id,true);
    $output_size=($file?wp_filesize($file):0)?: (int)($meta['filesize']??0);
    return ['id'=>$id,'title'=>get_the_title($id)?:'#'.$id,'thumb'=>wp_get_attachment_image_url($id,'thumbnail')?:'',
        'note'=>$note,'sizes'=>sb_import_size_summary($input_size,$output_size),
        'input_bytes'=>$input_size,'output_bytes'=>$output_size];
}

function sb_import_content_images($blocks){
    $ids=[];
    foreach($blocks as $block){
        if($block['blockName']==='core/image'&&!empty($block['attrs']['id']))$ids[]=(int)$block['attrs']['id'];
        if(!empty($block['innerBlocks']))$ids=array_merge($ids,sb_import_content_images($block['innerBlocks']));
    }
    return $ids;
}

function sb_import_image_block($id){
    $url=esc_url(wp_get_attachment_image_url($id,'large'));
    if(!$url)return '';
    $alt=esc_attr(trim((string)get_post_meta($id,'_wp_attachment_image_alt',true)));
    return get_comment_delimited_block_content('core/image',['id'=>$id,'sizeSlug'=>'large','linkDestination'=>'none'],
        '<figure class="wp-block-image size-large"><img src="'.$url.'" alt="'.$alt.'" class="wp-image-'.absint($id).'"/></figure>');
}

function sb_import_series_photos_valid($ids){
    if(!$ids||count($ids)>300)return false;
    sb_prime_photos($ids);
    foreach($ids as $image){
        if(!wp_attachment_is_image($image)||get_post_status($image)==='trash'||!current_user_can('read_post',$image)||!sb_full($image))return false;
    }
    return true;
}

function sb_import_store_series($id,$ids){
    $photos=get_option('smartbeaver_ps_photos',[]);
    $photos['series-'.$id]=$ids;
    return save_galleries($photos)&&sb_assign_series($id,'main')!=='';
}

function sb_standalone_gallery_ids($post){
    if(!$post||!in_array($post->post_type,['page','post'],true)||$post->post_status!=='publish'||$post->post_password
        ||!current_user_can('edit_post',$post->ID)||!in_array(sb_series_target($post->ID),['new','series-'.$post->ID],true)
        ||!has_block('core/gallery',$post))return [];
    $blocks=array_values(array_filter(parse_blocks($post->post_content),static fn($block)=>$block['blockName']!==null||trim($block['innerHTML'])!==''));
    if(count($blocks)!==1||$blocks[0]['blockName']!=='core/gallery')return [];
    // Keep galleries with captions, custom styles or linked images in the WordPress editor.
    if($blocks[0]['attrs']!==[]||str_contains($blocks[0]['innerHTML'],'figcaption'))return [];
    $ids=[];
    foreach($blocks[0]['innerBlocks'] as $image){
        if($image['blockName']!=='core/image'||empty($image['attrs']['id'])||($image['attrs']['linkDestination']??'none')!=='none'
            ||str_contains($image['innerHTML'],'figcaption'))return [];
        $ids[]=(int)$image['attrs']['id'];
    }
    return array_values(array_unique($ids));
}

function sb_import_convert_gallery($post){
    $ids=sb_standalone_gallery_ids($post);
    if(!$ids||wp_check_post_lock($post->ID)||!sb_import_series_photos_valid($ids)){
        return new \WP_Error('gallery',sb_i('Die Galerie ist nicht verfügbar oder wird gerade bearbeitet.','The gallery is unavailable or currently being edited.',__('The gallery is unavailable or currently being edited.','smartbeaver')));
    }
    $id=$post->ID;
    if(!sb_import_store_series($id,$ids))return sb_series_save_error();
    $updated=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>sb_series_block_markup(),'meta_input'=>[SB_SERIES_PLACED=>'1']]),true);
    if(is_wp_error($updated))return $updated;
    if(!$updated)return sb_series_save_error();
    sb_clear_cache();
    return true;
}

function sb_import_published_slug($id,$type){
    $structure=trim((string)get_option('permalink_structure'),'/');
    if(!in_array($structure,['%postname%','index.php/%postname%'],true))return '';
    $base=sanitize_title(get_post_field('post_title',$id,'raw'))?:(string)$id;
    $other=$type==='page'?'post':'page';
    for($number=1;;$number++){
        $suffix=$number===1?'':'-'.$number;
        $candidate=_truncate_post_slug($base,200-strlen($suffix)).$suffix;
        $slug=wp_unique_post_slug($candidate,$id,'publish',$type,0);
        if(!get_page_by_path($slug,OBJECT,[$other]))return $slug;
    }
}

function sb_publish_selected_images($type,$title,$selection,$request){
    if(!sb_can_publish_images($type))return new \WP_Error('access',sb_i('Du darfst diesen Inhalt nicht veröffentlichen.','You cannot publish this content.',__('You cannot publish this content.','smartbeaver')));
    if(!preg_match('/^.{1,160}$/usD',$title))return new \WP_Error('title',sb_i('Gib einen Titel mit bis zu 160 Zeichen ein.','Enter a title up to 160 characters.',__('Enter a title up to 160 characters.','smartbeaver')));
    if(!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*){0,299}$/D',$selection)||!preg_match('/^[a-f0-9]{32}$/D',$request)){
        return new \WP_Error('selection',sb_i('Wähle zwischen 1 und 300 Bildern aus.','Select between 1 and 300 images.',__('Select between 1 and 300 images.','smartbeaver')));
    }

    $key='smartbeaver_ps_publish_images_'.get_current_user_id().'_'.$request;
    $lock='smartbeaver_ps_import_series_publish';
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock($lock,60)){
        return new \WP_Error('busy',sb_i('Die Veröffentlichung läuft bereits. Versuche es gleich erneut.','Publication is already in progress. Try again shortly.',__('Publication is already in progress. Try again shortly.','smartbeaver')));
    }
    try{
        $id=(int)get_transient($key);
        if(!$id||get_post_status($id)==='draft'){
            $ids=array_values(wp_parse_id_list($selection));
            if(!sb_import_series_photos_valid($ids)){
                return new \WP_Error('image',sb_i('Mindestens ein Bild ist nicht mehr verfügbar. Prüfe deine Auswahl.','At least one image is no longer available. Check your selection.',__('At least one image is no longer available. Check your selection.','smartbeaver')));
            }
            if(!$id){
                $id=wp_insert_post(wp_slash([
                    'post_type'=>$type,'post_status'=>'draft','post_title'=>$title,'post_content'=>sb_series_block_markup(),
                    'meta_input'=>[SB_SERIES_PLACED=>'1'],
                ]),true);
                if(is_wp_error($id))return $id;
                if(!$id)return new \WP_Error('insert',sb_i('WordPress konnte den Inhalt nicht anlegen.','WordPress could not create the content.',__('WordPress could not create the content.','smartbeaver')));
                set_transient($key,$id,HOUR_IN_SECONDS);
            }
            if(!current_user_can('edit_post',$id)||!sb_import_store_series($id,$ids))return sb_series_save_error();
            $post=['ID'=>$id,'post_status'=>'publish'];
            $slug=sb_import_published_slug($id,$type);
            if($slug!=='')$post['post_name']=$slug;
            $published=wp_update_post(wp_slash($post),true);
            if(is_wp_error($published))return $published;
            sb_clear_cache();
        }elseif(get_post_status($id)==='publish'&&role($id)!=='series-'.$id){
            $converted=sb_import_convert_gallery(get_post($id));
            if(is_wp_error($converted))return $converted;
        }
        if(get_post_status($id)!=='publish'||!current_user_can('edit_post',$id)){
            return new \WP_Error('status',sb_i('WordPress hat den Inhalt nicht veröffentlicht. Prüfe seinen Status im Editor.','WordPress did not publish the content. Check its status in the editor.',__('WordPress did not publish the content. Check its status in the editor.','smartbeaver')));
        }
        $studio=admin_url('admin.php?page=smartbeaver-studio&smartbeaver_sb_gallery=series-'.absint($id).'#photos');
        return ['url'=>esc_url_raw(get_permalink($id),['http','https']),'studio'=>esc_url_raw($studio)];
    }finally{
        \WP_Upgrader::release_lock($lock);
    }
}

function sb_import_validate_ids($ids){
    if(!$ids||count($ids)>100)return new \WP_Error('smartbeaver_ps_import_selection',sb_i('Wähle bis zu 100 Bilder auf einmal.','Select up to 100 images at a time.',__('Select up to 100 images at a time.','smartbeaver')));
    sb_prime_photos($ids);
    foreach($ids as $id){
        if(!wp_attachment_is_image($id)||get_post_status($id)==='trash'||!current_user_can('read_post',$id)){
            return new \WP_Error('smartbeaver_ps_import_image',sb_i('Mindestens ein Bild ist nicht mehr verfügbar.','At least one image is no longer available.',__('At least one image is no longer available.','smartbeaver')));
        }
    }
    return true;
}

// Only create a draft at commit time. A lost response must not create another post on retry.
function sb_import_draft($title,$request,$ids){
    if(!current_user_can('edit_posts')||!current_user_can(get_post_type_object('post')->cap->create_posts)
        ||!preg_match('/^.{1,160}$/usD',$title)||!preg_match('/^[a-f0-9]{32}$/D',$request)){
        return new \WP_Error('draft',sb_i('Prüfe den Titel und deine Berechtigung für neue Serien.','Check the title and your permission to create series.',__('Check the title and your permission to create series.','smartbeaver')));
    }
    $valid=sb_import_validate_ids($ids);
    if(is_wp_error($valid))return $valid;
    $key='smartbeaver_ps_import_draft_'.get_current_user_id().'_'.$request;
    $id=(int)get_transient($key);
    if(!$id){
        $id=wp_insert_post(wp_slash(['post_type'=>'post','post_status'=>'draft','post_title'=>$title,
            'post_content'=>sb_series_block_markup(),'meta_input'=>[SB_SERIES_PLACED=>'1']]),true);
        if(is_wp_error($id))return $id;
        if(!$id)return sb_series_save_error();
        set_transient($key,$id,DAY_IN_SECONDS);
    }
    if(get_post_type($id)!=='post'||get_post_status($id)!=='draft'||!current_user_can('edit_post',$id)
        ||!in_array(sb_series_target($id),['new','series-'.$id],true)||!sb_assign_series($id))return sb_series_save_error();
    $target='gallery:series-'.$id;
    $saved=sb_import_assign($target,$ids,'draft');
    return is_wp_error($saved)?$saved:['target'=>$target];
}

function sb_import_assign($target,$ids,$status=null){
    $valid=sb_import_validate_ids($ids);
    if(is_wp_error($valid))return $valid;
    if($status!==null){
        $owner=str_starts_with($target,'gallery:')?(pages()[substr($target,8)]??0):absint(substr($target,8));
        if(!$owner||$status!==get_post_status($owner)){
            return new \WP_Error('changed',sb_i('Der Status des Ziels hat sich geändert. Bitte neu laden und prüfen.','The destination status changed. Reload and review it.',__('The destination status changed. Reload and review it.','smartbeaver')));
        }
    }
    if(str_starts_with($target,'gallery:')){
        $key=substr($target,8);
        $owner=(int)(pages()[$key]??0);
        if($owner&&($key==='home'||str_starts_with($key,'series-'))&&current_user_can('edit_post',$owner)&&get_post_status($owner)!=='trash'){
            $galleries=get_option('smartbeaver_ps_photos',[]);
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
                $block=sb_import_image_block($id);
                if($block==='')return new \WP_Error('image',sb_i('Das Bild ist nicht verfügbar.','The image is unavailable.',__('The image is unavailable.','smartbeaver')));
                $markup.="\n\n".$block;
            }
            if($markup==='')return true;
            $updated=wp_update_post(['ID'=>$post->ID,'post_content'=>wp_slash($post->post_content.$markup)],true);
            if(!is_wp_error($updated)&&$updated){sb_clear_cache();return true;}
        }
    }
    return new \WP_Error('smartbeaver_ps_import_target',sb_i('Das Ziel ist nicht verfügbar oder wird gerade bearbeitet.','The destination is unavailable or currently being edited.',__('The destination is unavailable or currently being edited.','smartbeaver')));
}

add_action('wp_ajax_smartbeaver_ps_image_import',static function(){
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    check_ajax_referer('smartbeaver_ps_image_import','nonce');
    $mode=sb_post_text($_POST,'mode');
    if($mode==='upload'){
        if(!isset($_FILES['image']['name'])||!is_string($_FILES['image']['name'])){
            wp_send_json_error(sb_i('Wähle eine Bilddatei innerhalb des Upload-Limits.','Choose an image within the upload limit.',__('Choose an image within the upload limit.','smartbeaver')),400);
        }
        $result=sb_import_upload(
            sb_import_choice($_POST,'height',SB_IMPORT_HEIGHTS,SB_HEIGHT),
            sb_import_choice($_POST,'quality',SB_IMPORT_QUALITIES,sb_quality(get_option('smartbeaver_ps_webp_quality',82))),
            sb_import_choice($_POST,'effort',[0,3,6],3)
        );
        if(!is_wp_error($result)&&sb_post_text($_POST,'auto_parallel')==='1')$result['parallel']=sb_import_parallelism();
    }elseif($mode==='destinations'){
        $result=sb_import_destinations(sb_post_text($_POST,'query'),sb_post_text($_POST,'scope'));
    }elseif($mode==='publish'){
        $result=sb_publish_selected_images(sb_post_text($_POST,'type'),sb_post_text($_POST,'title'),sb_post_text($_POST,'ids'),sb_post_text($_POST,'request'));
    }elseif(in_array($mode,['assign','distribute','draft'],true)){
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        if(!\WP_Upgrader::create_lock('smartbeaver_ps_import_assign',30)){
            wp_send_json_error(sb_i('Eine Zuordnung wird gerade gespeichert. Versuche es gleich erneut.','Another assignment is being saved. Try again shortly.',__('Another assignment is being saved. Try again shortly.','smartbeaver')),409);
        }
        try{
            $ids=wp_parse_id_list(sb_post_array($_POST,'ids'));
            $result=$mode==='draft'?sb_import_draft(sb_post_text($_POST,'title'),sb_post_text($_POST,'request'),$ids):
                sb_import_assign(sb_post_text($_POST,'target'),$ids,$mode==='distribute'?sb_post_text($_POST,'status'):null);
        }finally{
            \WP_Upgrader::release_lock('smartbeaver_ps_import_assign');
        }
    }else{
        wp_send_json_error('400',400);
    }
    if(is_wp_error($result))wp_send_json_error($result->get_error_message(),409);
    wp_send_json_success($result);
});

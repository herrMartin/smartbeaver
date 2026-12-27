<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
const SB_HEIGHT=2880;
const SB_UPLOAD_SIZE_DEFAULTS=[320,480,1280];
// Native sub-sizes created by earlier releases remain usable. New optional copies
// live in the public SmartBeaver variants directory and never replace the source.
function sb_large_copy($id,$meta=null){
    $record=get_post_meta($id,'_smartbeaver_variant_2880',true);
    if(!is_array($record)||empty($record['file'])||!is_string($record['file'])||
        !preg_match('/^'.absint($id).'-[a-f0-9]{32}\.(?:jpe?g|png|webp|avif)$/D',$record['file']))return false;
    $meta??=wp_get_attachment_metadata($id);
    if(!is_array($meta)||($record['source']??'')!==($meta['file']??null)||empty($record['width'])||
        ($meta['height']??0)<=SB_HEIGHT||($meta['width']??0)!==($record['original_width']??null)||
        ($meta['height']??0)!==($record['original_height']??null))return false;
    $uploads=wp_get_upload_dir();
    $base=$uploads['basedir'].'/smartbeaver/variants';
    if(is_link(dirname($base))||is_link($base)||!sb_local_path($base.'/'.$record['file']))return false;
    return [$uploads['baseurl'].'/smartbeaver/variants/'.$record['file'],absint($record['width']),SB_HEIGHT,true];
}
add_filter('image_downsize',static function($current,$id,$size){
    if($current||$size!=='smartbeaver-2880')return $current;
    return sb_large_copy($id)?:$current;
},10,3);
function sb_remove_variant($id,$file){
    if(!is_string($file)||!preg_match('/^'.absint($id).'-[a-f0-9]{32}\.(?:jpe?g|png|webp|avif)$/D',$file))return;
    $base=wp_get_upload_dir()['basedir'].'/smartbeaver/variants';
    if(!is_link(dirname($base))&&!is_link($base)&&sb_local_path($base.'/'.$file))wp_delete_file_from_directory($base.'/'.$file,$base);
}
add_action('delete_attachment',static function($id){
    sb_remove_variant($id,get_post_meta($id,'_smartbeaver_variant_2880',true)['file']??'');
});


function sb_sized($id,$meta=null){
    if(!get_post_meta($id,'_smartbeaver_ps_2880',true))return false;
    $meta??=wp_get_attachment_metadata($id);
    if(sb_large_copy($id,$meta))return true;
    $size=$meta['sizes']['smartbeaver-2880']??[];
    return ($meta['height']??0)>SB_HEIGHT && (int)($size['height']??0)===SB_HEIGHT && !empty($size['file']);
}
function sb_full($id){
    if(!sb_media_displayable($id))return false;
    if(sb_sized($id)){
        $url=wp_get_attachment_image_url($id,'smartbeaver-2880');
        if($url)return $url;
    }
    return wp_get_attachment_image_url($id,'full');
}
function sb_grid_image($id,$attrs){
    if(!sb_sized($id))return wp_get_attachment_image($id,'large',false,$attrs);
    $filter=static function($sources,$size,$url,$meta,$attachment)use($id){
        if((int)$attachment!==(int)$id)return $sources;
        $max=sb_large_copy($id,$meta)[1]??$meta['sizes']['smartbeaver-2880']['width']??0;
        return array_filter($sources,static fn($s)=>$s['descriptor']!=='w'||$s['value']<=$max);
    };
    add_filter('wp_calculate_image_srcset',$filter,99,5);
    try{
        $large=wp_get_attachment_image_src($id,'large');
        return wp_get_attachment_image($id,($large&&$large[2]<=SB_HEIGHT)?'large':'smartbeaver-2880',false,$attrs);
    }finally{remove_filter('wp_calculate_image_srcset',$filter,99);}
}
function sb_heights(){
    $default=[512=>true,1080=>true,1440=>true,1920=>true,1964=>true];
    $saved=get_option('smartbeaver_ps_heights',$default);
    if(!is_array($saved))return $default;
    $out=[];
    foreach($saved as $height=>$state){
        if(!is_int($height)||$height<64||$height>8192||!in_array($state,[true,false,1,0,'1','0'],true))continue;
        $out[$height]=(bool)$state;
    }
    return $out;
}
function sb_height_alias($key){
    if(!is_string($key)||!preg_match('/^(sb|smartbeaver)-height-([0-9]+)$/D',$key,$m))return $key;
    return ($m[1]==='sb'?'smartbeaver':'sb').'-height-'.$m[2];
}
function sb_global_sizes(): bool {
    return (bool)get_option('smartbeaver_global_sizes',sb_existing_defaults());
}
function sb_variants(){
    $sizes=[];
    foreach(sb_heights() as $height=>$enabled)if($enabled)$sizes['smartbeaver-height-'.$height]=['width'=>0,'height'=>(int)$height,'crop'=>false];
    return $sizes;
}
function sb_preview_sizes(){
    return [
        'smartbeaver-preview-320'=>['width'=>320,'height'=>0,'crop'=>false],
        'smartbeaver-preview-480'=>['width'=>480,'height'=>0,'crop'=>false],
        'smartbeaver-preview-640'=>['width'=>640,'height'=>0,'crop'=>false],
        'smartbeaver-preview-768'=>['width'=>768,'height'=>0,'crop'=>false],
        'smartbeaver-preview-1024'=>['width'=>1024,'height'=>0,'crop'=>false],
    ];
}
add_action('init',static function(){
    if(!sb_global_sizes())return;
    foreach(sb_variants()+sb_preview_sizes() as $name=>$args)add_image_size($name,$args['width'],$args['height'],false);
});
add_filter('image_size_names_choose',static function($names){
    if(!sb_global_sizes())return $names;
    foreach(sb_variants() as $name=>$args)$names[$name]='SmartBeaver · '.$args['height'].' px '.sb_i('Höhe','high',__('high','smartbeaver'));
    return $names;
});
add_action('admin_post_smartbeaver_ps_heights',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('smartbeaver_ps_heights');
    $items=sb_post_array($_POST,'height',isset($_POST['height'])?null:[]);
    if(!is_array($items)||count($items)>20)wp_die('Invalid sizes');
    $sizes=[];
    foreach($items as $index=>$value){
        if($value==='')continue;
        $height=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>64,'max_range'=>8192]]);
        if(!$height)wp_die('64 – 8192 px');
        $sizes[$height]=!empty($sizes[$height])||isset($_POST['enabled'][$index]);
    }
    ksort($sizes,SORT_NUMERIC);
    $retired=(array)get_option('smartbeaver_ps_retired',[]);
    foreach(sb_heights() as $old=>$state)if(!isset($sizes[$old]))$retired[$old]=false;
    update_option('smartbeaver_ps_retired',$retired,false);
    if(sb_post_text($_POST,'smartbeaver_sizes_choice')==='1')update_option('smartbeaver_global_sizes',sb_post_text($_POST,'smartbeaver_global_sizes')==='1'?'1':'0',false);
    update_option('smartbeaver_ps_heights',$sizes,false);
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&sizes_saved=1#images'));
});
function sb_height_fields(){
    ?>
    <h3><?php echo esc_html(sb_i('Zusätzliche Bildhöhen','Additional image heights',__('Additional image heights','smartbeaver'))); ?></h3>
    <?php if(sb_admin_query_flag('sizes_saved'))echo '<p role="status">'.esc_html(sb_i('Bildgrößen gespeichert.','Image sizes saved.',__('Image sizes saved.','smartbeaver'))).'</p>'; ?>
    <div class="sb-form-guide">
    <svg viewBox="0 0 165 74" width="165" height="74" aria-hidden="true" fill="currentColor">
    <path d="M4 4h44v66H4z"/><path d="M79 16h36v54H79z" opacity=".7"/><path d="M129 34h24v36h-24z" opacity=".45"/>
    <path d="M54 38h17l-5-5m5 5-5 5m-6 28h102" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
    <div><strong data-height-count></strong><p><?php echo esc_html(sb_i('Pro aktiver Höhe entsteht beim Upload eine kleinere Kopie im Originalformat, sofern das Foto groß genug ist. Jede Kopie braucht Speicherplatz.','Each enabled height creates a smaller copy with the original proportions if the upload is large enough. Each copy uses storage.',__('Each enabled height creates a smaller copy with the original proportions if the upload is large enough. Each copy uses storage.','smartbeaver'))); ?></p></div></div>
    <form id="sb-heights" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
    <?php wp_nonce_field('smartbeaver_ps_heights'); ?><input type="hidden" name="action" value="smartbeaver_ps_heights">
    <input type="hidden" name="smartbeaver_sizes_choice" value="1">
    <p><label><input type="checkbox" name="smartbeaver_global_sizes" value="1" <?php checked(sb_global_sizes()); ?>>
    <?php echo esc_html(sb_i('Galeriegrößen auch für alle regulären WordPress-Uploads erstellen','Also create gallery sizes for every regular WordPress upload',__('Also create gallery sizes for every regular WordPress upload','smartbeaver'))); ?></label></p>
    <div class="sb-height-list">
    <?php foreach(array_values(array_keys(sb_heights())) as $index=>$h): ?>
    <label><input type="checkbox" name="enabled[<?php echo esc_attr($index); ?>]" value="1" <?php checked(sb_heights()[$h]); ?>>
    <input type="number" min="64" max="8192" name="height[<?php echo esc_attr($index); ?>]" value="<?php echo (int)$h; ?>" aria-label="<?php echo esc_attr(sb_i('Höhe','Height',__('Height','smartbeaver'))).' '.(esc_html($index)+1); ?>"> px <small></small></label>
    <?php endforeach; ?>
    </div>
    <p><button class="button" type="button" id="sb-new-height"><?php echo esc_html(sb_i('Höhe hinzufügen','Add height',__('Add height','smartbeaver'))); ?></button>
    <button class="button button-primary"><?php echo esc_html(sb_i('Bildgrößen speichern','Save image sizes',__('Save image sizes','smartbeaver'))); ?></button></p></form>
    <p><?php echo esc_html(sb_i('Leere ein Feld, um eine Höhe zu entfernen. Für bereits hochgeladene Fotos zuerst speichern und dann fehlende Kopien ergänzen.','Clear a field to remove a height. For existing photos save first, then generate missing copies.',__('Clear a field to remove a height. For existing photos save first, then generate missing copies.','smartbeaver'))); ?></p>
    <button type="button" class="button" id="sb-build"><?php echo esc_html(sb_i('Fehlende Galeriegrößen erstellen','Generate missing gallery sizes',__('Generate missing gallery sizes','smartbeaver'))); ?></button>
    <button type="button" class="button" id="sb-stop" hidden><?php echo esc_html(sb_i('Anhalten','Stop',__('Stop','smartbeaver'))); ?></button>
    <output id="sb-progress" aria-live="polite"></output><hr>
    <?php
}
function sb_build_sizes($id){
    if(!sb_media_writable_source($id))return false;
    if(!wp_attachment_is_image($id)||!current_user_can('edit_post',$id)||!in_array(get_post_mime_type($id),['image/jpeg','image/webp','image/avif','image/png'],true))return false;
    $meta=wp_get_attachment_metadata($id);
    $file=get_attached_file($id);
    if(!$meta||!$file||!is_file($file))return false;
    $pending=[];
    foreach(sb_variants()+sb_preview_sizes() as $key=>$args){
        if($args['height']>=$meta['height']||$args['width']>=$meta['width'])continue;
        $alias=sb_height_alias($key);
        if(!empty($meta['sizes'][$alias]['file'])&&is_file(dirname($file).'/'.wp_basename($meta['sizes'][$alias]['file'])))continue;
        if(!empty($meta['sizes'][$key]['file'])&&is_file(dirname($file).'/'.basename($meta['sizes'][$key]['file'])))continue;
        $pending[$key]=$args;
    }
    if(!$pending)return 0;
    $editor=wp_get_image_editor($file);
    if(is_wp_error($editor))return false;
    $made=$editor->multi_resize($pending);
    if(!$made)return false;
    $meta=wp_get_attachment_metadata($id);
    $meta['sizes']=$made+($meta['sizes']??[]);
    if(!wp_update_attachment_metadata($id,$meta)&&wp_get_attachment_metadata($id)['sizes']!=$meta['sizes'])return false;
    return count($made)===count($pending)?count($made):false;
}
// Respect size-specific URL filters (CDNs, offloaded media, custom derivatives).
function sb_standard_image_urls(){
    foreach(['image_downsize','image_get_intermediate_size','wp_get_attachment_image_src',
             'wp_get_attachment_url','wp_get_attachment_metadata','get_post_metadata'] as $hook){
        if(has_filter($hook))return false;
    }
    return true;
}
function sb_candidates($id,$variants=null,$include_ratio=false){
    $meta=wp_get_attachment_metadata($id);
    if(!$meta||empty($meta['width'])||empty($meta['height']))return '';
    $list=[];
    $base=null;
    foreach($variants??sb_variants() as $size=>$args){
        $h=$args['height'];
        if(!isset($meta['sizes'][$size]))$size=sb_height_alias($size);
        if(!isset($meta['sizes'][$size])||$h>=$meta['height']||($h>SB_HEIGHT&&sb_sized($id,$meta)))continue;
        // Match image_downsize() for ordinary, named WordPress image sizes.
        // Resolve once per attachment. Never construct signed or filtered URLs.
        if($base===null){
            $url=sb_standard_image_urls()&&wp_attachment_is_image($id)?wp_get_attachment_url($id):false;
            $base=$url&&strpbrk($url,'?#')===false?wp_basename($url):'';
        }
        $entry=$meta['sizes'][$size];
        $name=$entry['file']??'';
        if($base!==''&&!empty($entry['width'])&&!empty($entry['height'])&&is_string($name)&&$name!==''&&wp_basename($name)===$name){
            $src=str_replace($base,$name,$url);
        }else{
            $src=wp_get_attachment_image_url($id,$size);
        }
        if($src)$list[$h]=esc_url_raw($src);
    }
    $ratio=$list||$include_ratio?' data-ratio="'.esc_attr($meta['width']/$meta['height']).'"':'';
    return ($list?' data-variants="'.esc_attr(wp_json_encode($list)).'"':'').$ratio;
}


function sb_image_panel(){
    ?>
    <div class="hs-section" data-tab="images" id="sb-images" data-action="smartbeaver_ps_image_check" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_image_check')); ?>">
    <h2><?php echo esc_html(sb_i('Bildgrößen','Image sizes',__('Image sizes','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Lege fest, welche Kopien bei neuen Uploads entstehen. Ergänze bei älteren Fotos nur benötigte Größen. Unter „Auslieferung“ wählst du, welche davon deine Galerien anbieten.','Choose which copies to create on upload. Fill gaps in older photos as needed. Under Delivery, choose which sizes your galleries offer.',__('Choose which copies to create on upload. Fill gaps in older photos as needed. Under Delivery, choose which sizes your galleries offer.','smartbeaver'))); ?></p>
    <p class="sb-height-advice" data-height-advice role="status" hidden></p>
    <div class="sb-tools">
        <?php sb_cleanup_link(); ?>
        <a class="button" href="#optimize"><?php echo esc_html(sb_i('Speicher je Größe prüfen','Review storage by size',__('Review storage by size','smartbeaver'))); ?></a>
        <a class="button" href="#mobile"><?php echo esc_html(sb_i('Mobile Vorschauen prüfen','Check mobile previews',__('Check mobile previews','smartbeaver'))); ?></a>
    </div>
    <details class="sb-size-task" <?php if(sb_admin_query_flag('sizes_saved')||sb_admin_query_flag('core_saved'))echo 'open'; ?>>
    <summary><span aria-hidden="true" class="dashicons dashicons-upload"></span> <?php echo esc_html(sb_i('Neue Uploads · Standardgrößen und Bildhöhen','New uploads · Default sizes and heights',__('New uploads · Default sizes and heights','smartbeaver'))); ?></summary>
    <?php sb_core_form(); sb_height_fields(); ?>
    </details>
    <details class="sb-size-task" <?php if(sb_admin_query_flag('smartbeaver_sb_preview_sizes'))echo 'open'; ?>>
    <summary><span aria-hidden="true" class="dashicons dashicons-images-alt2"></span> <?php echo esc_html(sb_i('Vorhandene Fotos · Kopien erstellen','Existing photos · Generate copies',__('Existing photos · Generate copies','smartbeaver'))); ?></summary>
    <?php sb_rebuild_panel(); ?>
    </details>
    <details class="sb-size-task">
    <summary><span aria-hidden="true" class="dashicons dashicons-search"></span> <?php echo esc_html(sb_i('Große Originale prüfen','Check large originals',__('Check large originals','smartbeaver'))); ?></summary>
    <h2><?php echo esc_html(sb_i('Bildgrößen-Check','Image size check',__('Image size check','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Die Prüfung zeigt Bilder über 2.880 px Höhe. Sie ändert keine Dateien. Eine zusätzliche Kopie behält die Proportionen bei.','The scan lists images taller than 2,880 px without changing any files. Creating a copy preserves proportions.',__('The scan lists images taller than 2,880 px without changing any files. Creating a copy preserves proportions.','smartbeaver'))); ?></p>
    <button class="button" type="button" data-scope="gallery"><?php echo esc_html(sb_i('Galerien prüfen','Check galleries',__('Check galleries','smartbeaver'))); ?></button>
    <button class="button" type="button" data-scope="library"><?php echo esc_html(sb_i('Mediathek prüfen','Check media library',__('Check media library','smartbeaver'))); ?></button>
    <p role="status" hidden></p><div class="sb-results"></div>
    </details>
    <div id="sb-delivery" hidden>
    <h3><?php echo esc_html(sb_i('Auslieferung','Delivery',__('Delivery','smartbeaver'))); ?></h3>
    <p><?php echo esc_html(sb_i('Die Zählung umfasst nutzbare Fotos im SmartBeaver-Portfolio und seinen Serien. Eingebettete Galerien in Seiten und Beiträgen sind ausgenommen. Auffällige Einträge findest du unter „Cache & Mediathek“.','Counts include usable photos in the SmartBeaver portfolio and its series. Galleries embedded in posts or pages are excluded. Check Cache & media library for problem items.',__('Counts include usable photos in the SmartBeaver portfolio and its series. Galleries embedded in posts or pages are excluded. Check Cache & media library for problem items.','smartbeaver'))); ?></p>
    <div data-delivery-list></div>
    <button class="button button-primary" type="submit" form="sb-grid" name="smartbeaver_sb_delivery" value="1"><?php echo esc_html(sb_i('Auslieferung speichern','Save delivery settings',__('Save delivery settings','smartbeaver'))); ?></button>
    </div>
    </div>
    <?php
}
function sb_report_image($id){
    if(sb_media_record($id)['issues'])return null;
    if(!wp_attachment_is_image($id)||!current_user_can('edit_post',$id))return null;
    $meta=wp_get_attachment_metadata($id);
    $height=(int)($meta['height']??0);
    $original=$height;
    if(!empty($meta['original_image'])){
        $path=wp_get_original_image_path($id);
        if($path&&is_file($path))$original=(int)(wp_getimagesize($path)[1]??$height);
    }
    if(max($height,$original)<=SB_HEIGHT)return null;
    return ['id'=>$id,'name'=>get_the_title($id)?:'#'.$id,'thumb'=>wp_get_attachment_image_url($id,'thumbnail'),
        'height'=>$height,'original'=>$original,'active'=>sb_sized($id,$meta),'edit'=>get_edit_post_link($id,'raw'),
        'can'=>in_array(get_post_mime_type($id),['image/jpeg','image/png','image/webp','image/avif'],true)];
}
function sb_resize($id){
    if(!sb_media_writable_source($id))return false;
    $meta=wp_get_attachment_metadata($id);
    if(($meta['height']??0)<=SB_HEIGHT)return false;
    $file=get_attached_file($id);
    if(!$file||!is_file($file))return false;
    if(!wp_image_editor_supports(['mime_type'=>get_post_mime_type($id)]))return false;
    $dir=dirname($file);
    if(sb_large_copy($id,$meta))return true;
    $existing=$meta['sizes']['smartbeaver-2880']??[];
    if(($existing['height']??0)==SB_HEIGHT && !empty($existing['file']) && is_file($dir.'/'.basename($existing['file'])))return true;
    $editor=wp_get_image_editor($file);
    if(is_wp_error($editor)||$editor->get_size()['height']<=SB_HEIGHT)return false;
    $ok=$editor->resize(null,SB_HEIGHT,false);
    if(is_wp_error($ok)||!$ok||$editor->get_size()['height']!==SB_HEIGHT)return false;
    $uploads=wp_upload_dir(null,false);
    if(!empty($uploads['error']))return false;
    $base=$uploads['basedir'].'/smartbeaver';
    $folder=$base.'/variants';
    if(is_link($base)||is_link($folder)||!wp_mkdir_p($folder))return false;
    $mime=get_post_mime_type($id);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/avif'=>'avif'][$mime]??null;
    if(!$ext)return false;
    $filename=absint($id).'-'.bin2hex(random_bytes(16)).'.'.$ext;
    $out=$editor->save($folder.'/'.$filename,$mime);
    if(is_wp_error($out)||empty($out['file'])||!sb_local_path($out['path'],$folder))return false;
    if($out['file']!==$filename||(int)$out['height']!==SB_HEIGHT||wp_get_attachment_metadata($id)!==$meta){
        wp_delete_file_from_directory($out['path'],$folder);
        return false;
    }
    $previous=get_post_meta($id,'_smartbeaver_variant_2880',true);
    $record=['file'=>$filename,'width'=>(int)$out['width'],'source'=>$meta['file'],
        'original_width'=>$meta['width'],'original_height'=>$meta['height']];
    if(!update_post_meta($id,'_smartbeaver_variant_2880',wp_slash($record))){
        sb_remove_variant($id,$filename);return false;
    }
    sb_remove_variant($id,$previous['file']??'');
    return true;
}

function sb_attachment_sizes($id){
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $delivery=[$grid['grid_home_files'],$grid['grid_files']];
    foreach(series_keys() as $key){
        if(in_array($id,gallery_ids($key),true))$delivery[]=sb_page_config(pages()[$key])['grid_files']??'';
    }
    $sizes=array_keys(sb_variants()+sb_preview_sizes());
    foreach(array_unique($delivery) as $selection){
        $sizes=array_merge($sizes,$selection==='auto'?['medium','medium_large','large']:explode(',',$selection));
    }
    return array_values(array_intersect(array_unique($sizes),array_keys(wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes())));
}

add_action('wp_ajax_smartbeaver_ps_image_check',static function(){
    check_ajax_referer('smartbeaver_ps_image_check','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    $scope=sb_post_text($_POST,'scope');
    if($scope==='rebuild-list'){
        $target=sanitize_key($_POST['target']??'');
        if($target==='library')wp_send_json_success(get_posts(['post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>['image/jpeg','image/webp','image/avif','image/png'],'fields'=>'ids','numberposts'=>-1]));
        if($target==='gallery')$scope='gallery-ids';
        elseif(in_array($target,array_merge(['home'],series_keys()),true))wp_send_json_success(array_values(wp_parse_id_list(gallery_ids($target))));
        else wp_send_json_error('invalid',400);
    }
    if($scope==='rebuild'){
        $keys=explode(',',sanitize_text_field(wp_unslash($_POST['keys']??'')));
        $made=sb_rebuild(absint($_POST['id']??0),$keys,sb_post_text($_POST,'mode')==='all');
        if($made===false)wp_send_json_error('generation',422);
        wp_send_json_success($made);
    }
    if($scope==='attachment'){
        $id=absint($_POST['id']??0);
        $made=sb_rebuild($id,sb_attachment_sizes($id),false);
        if($made===false)wp_send_json_error('generation',422);
        if($made)sb_clear_cache();
        wp_send_json_success($made);
    }
    if($scope==='gallery-ids'){
        $ids=[];
        foreach(array_merge(['home'],series_keys()) as $key)$ids=array_merge($ids,gallery_ids($key));
        wp_send_json_success(array_values(wp_parse_id_list($ids)));
    }
    if($scope==='generate'){
        $n=sb_build_sizes(absint($_POST['id']??0));
        if($n===false)wp_send_json_error('generation',422);
        wp_send_json_success($n);
    }
    if($scope==='refresh'){
        sb_clear_cache();
        wp_send_json_success(true);
    }
    if(in_array($scope,['resize','restore'],true)){
        $id=absint($_POST['id']??0);
        $info=sb_report_image($id);
        if(!$info||!$info['can']||$info['height']<=SB_HEIGHT)wp_send_json_error('invalid',400);
        if($scope==='resize'){
            if(!sb_resize($id))wp_send_json_error('resize',422);
            update_post_meta($id,'_smartbeaver_ps_2880',1);
        }else delete_post_meta($id,'_smartbeaver_ps_2880');
        sb_clear_cache();
        wp_send_json_success(sb_report_image($id));
    }
    $page=max(1,absint($_POST['page']??1));
    $chunk=40;
    if($scope==='library'){
        $query=new \WP_Query(['post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>'image','posts_per_page'=>$chunk,'paged'=>$page,'fields'=>'ids','orderby'=>'ID','order'=>'ASC']);
        $ids=$query->posts;
        $total=(int)$query->found_posts;
    }else{
        $all=[];
        foreach(array_merge(['home'],series_keys()) as $key)$all=array_merge($all,gallery_ids($key));
        $all=wp_parse_id_list($all);
        $total=count($all);
        $ids=array_slice($all,($page-1)*$chunk,$chunk);
    }
    sb_prime_photos($ids);
    $list=[];$skipped=0;
    foreach($ids as $id){
        try{
            if(sb_media_record($id)['issues']){$skipped++;continue;}
            $item=sb_report_image($id);
            if($item)$list[]=$item;
        }catch(\Throwable $error){$skipped++;}
    }
    wp_send_json_success(['list'=>$list,'total'=>$total,'skipped'=>$skipped,'done'=>min($total,$page*$chunk)]);
});


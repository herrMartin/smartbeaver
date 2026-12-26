<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
require_once __DIR__.'/cache-purge.php';
function sb_core(){
    $saved=(array)get_option('ps_last_sizes',[]);
    $out=[];
    foreach(['thumbnail'=>sb_i('Vorschaubild','Thumbnail'),'medium'=>sb_i('Mittel','Medium'),'large'=>sb_i('Groß','Large')] as $key=>$label){
        $w=(int)get_option($key.'_size_w');$h=(int)get_option($key.'_size_h');
        $out[$key]=['name'=>$label,'active'=>($w||$h),'w'=>$w,'h'=>$h];
        if(!$w&&!$h&&is_array($saved[$key]??null))foreach(['w','h'] as $axis){
            $v=$saved[$key][$axis]??null;
            if(is_numeric($v)&&$v>=0&&$v<=32768)$out[$key][$axis]=(int)$v;
        }
    }
    return $out;
}
function sb_core_rev(){return hash('sha256',serialize([sb_core(),get_option('thumbnail_crop'),get_option('uploads_use_yearmonth_folders')]));}
function sb_core_presets(){
    return [
        'mobile'=>['title'=>sb_i('Für mobile Galerien','For mobile galleries'),'dimensions'=>SB_UPLOAD_SIZE_DEFAULTS],
        'detail'=>['title'=>sb_i('Für größere Galerieansichten','For larger galleries'),'dimensions'=>[384,640,1600]],
    ];
}
function sb_core_form(){
    ?>
    <h3><?php echo esc_html(sb_i('Bildkopien für neue Uploads','Image copies for new uploads')); ?></h3>
    <p id="sb-core-help"><?php echo esc_html(sb_i('WordPress erstellt beim Upload nur die hier aktivierten Größen. Bestehende Bilder werden dadurch nicht geändert.','WordPress creates only the enabled sizes when you upload an image. This leaves existing images unchanged.')); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ps_core'); ?>
    <input type="hidden" name="action" value="ps_core"><input type="hidden" name="revision" value="<?php echo esc_attr(sb_core_rev()); ?>">
    <table class="sb-core-sizes" aria-describedby="sb-core-help">
        <thead><tr>
            <th scope="col"><?php echo esc_html(sb_i('Kopie erstellen','Create copy')); ?></th>
            <th scope="col"><?php echo esc_html(sb_i('Breite (px)','Width (px)')); ?></th>
            <th scope="col"><?php echo esc_html(sb_i('Höhe (px)','Height (px)')); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach(sb_core() as $key=>$size): ?>
            <tr>
                <th scope="row"><label><input type="checkbox" name="active[<?php echo esc_attr($key); ?>]" value="1" <?php checked($size['active']); ?>> <?php echo esc_html($size['name']); ?></label></th>
                <?php foreach(['w'=>sb_i('Breite','Width'),'h'=>sb_i('Höhe','Height')] as $axis=>$label): ?>
                    <td><input type="number" min="0" max="32768" required
                        aria-label="<?php echo esc_attr($size['name'].' · '.$label); ?>"
                        name="<?php echo esc_attr($axis.'['.$key.']'); ?>" value="<?php echo intval($size[$axis]); ?>"></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><label><input type="checkbox" name="crop" value="1" <?php checked(get_option('thumbnail_crop')); ?>> <?php echo esc_html(sb_i('Vorschaubild auf die eingetragenen Maße zuschneiden','Crop the thumbnail to the specified dimensions')); ?></label></p>
    <p><label><input type="checkbox" name="monthly" value="1" <?php checked(get_option('uploads_use_yearmonth_folders')); ?>> <?php echo esc_html(sb_i('Neue Dateien in Jahres- und Monatsordnern ablegen','Store new files in year and month folders')); ?></label></p>
    <p><button class="button button-primary"><?php echo esc_html(sb_i('Standardgrößen speichern','Save default sizes')); ?></button></p></form><hr>
    <h3><?php echo esc_html(sb_i('Größenvorschläge für SmartBeaver','Suggested sizes for SmartBeaver')); ?></h3>
    <p><?php echo esc_html(sb_i('Die Werte stehen für Vorschaubild, mittlere und große Kopie. Wähle die kompakteren Maße für typische mobile Galerien oder die größeren für detailreiche Ansichten.','The numbers are thumbnail, medium and large. Use the smaller sizes for typical mobile galleries or the larger sizes for more detailed previews.')); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('ps_core'); ?>
        <input type="hidden" name="action" value="ps_core"><input type="hidden" name="revision" value="<?php echo esc_attr(sb_core_rev()); ?>">
        <p class="sb-tools">
        <?php foreach(sb_core_presets() as $key=>$preset): ?>
            <button type="submit" class="button" name="preset" value="<?php echo esc_attr($key); ?>"><?php echo esc_html($preset['title'].' · '.implode(' / ',$preset['dimensions']).' px'); ?></button>
        <?php endforeach; ?>
        </p>
    </form>
    <?php
}
function sb_apply_core_preset($key,$revision){
    if($revision!==sb_core_rev()){
        return new \WP_Error('media_stale',sb_i('Die Bildgrößen haben sich geändert. Lade die Seite neu.','Image sizes have changed. Reload this page.'));
    }
    $preset=is_string($key)?(sb_core_presets()[$key]??null):null;
    if(!$preset)return new \WP_Error('media_preset',sb_i('Wähle einen gültigen Größenvorschlag.','Choose a valid image-size preset.'));
    $saved=[];
    foreach(array_combine(['thumbnail','medium','large'],$preset['dimensions']) as $size=>$px){
        $saved[$size]=['w'=>$px,'h'=>$px];
        foreach($saved[$size] as $axis=>$value)update_option($size.'_size_'.$axis,$value);
    }
    update_option('ps_last_sizes',$saved,false);
    sb_clear_cache();
    foreach(sb_core() as $size=>$values){
        if(!$values['active']||$values['w']!==$saved[$size]['w']||$values['h']!==$saved[$size]['h']){
            return new \WP_Error('media_save',sb_i('Die Bildgrößen konnten nicht vollständig gespeichert werden.','Could not save all image sizes.'));
        }
    }
    return true;
}

function sb_save_core(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('ps_core');
    $revision=sb_post_text('revision');
    if($revision!==sb_core_rev())wp_die(esc_html(sb_i('Bitte neu laden.','Please reload.')));
    $saved=[];
    $preset=sanitize_key($_POST['preset']??'');
    if(isset(sb_core_presets()[$preset])){
        $result=sb_apply_core_preset($preset,$revision);
        if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);
        sb_saved(admin_url('admin.php?page=ps-studio&core_saved=1#images'));
    }
    foreach(sb_core() as $key=>$size){
        foreach(['w','h'] as $axis){
            $value=filter_var(sb_post_array($axis)[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>32768]]);
            if($value===false)wp_die('0–32768 px');
            $saved[$key][$axis]=$value;
        }
        if(isset($_POST['active'][$key])&&!array_sum($saved[$key]))wp_die(esc_html(sb_i('Bitte eine Breite oder Höhe eingeben.','Enter a width or height.')));
    }
    update_option('ps_last_sizes',$saved,false);
    foreach($saved as $key=>$dims)foreach($dims as $axis=>$value)update_option($key.'_size_'.$axis,isset($_POST['active'][$key])?$value:0);
    update_option('thumbnail_crop',isset($_POST['crop'])?1:0);
    update_option('uploads_use_yearmonth_folders',isset($_POST['monthly'])?1:0);
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&core_saved=1#images'));
}
add_action('admin_post_ps_core',__NAMESPACE__.'\\sb_save_core');
function sb_disabled(){
    $out=[];
    foreach(sb_core() as $key=>$cfg)if(!$cfg['active'])$out[$key]=$cfg['name'];
    $all=sb_heights()+(array)get_option('ps_retired',[]);
    foreach($all as $height=>$active)if(!$active&&is_int($height)&&$height>=64&&$height<=8192)$out['sb-height-'.$height]='SmartBeaver · '.$height.' px';
    return $out;
}
function sb_opt_panel(){
    ?>
    <div class="hs-section" data-tab="optimize" id="sb-opt" data-action="ps_opt" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_opt')); ?>">
    <h2><?php echo esc_html(sb_i('Cache & Mediathek','Cache & media library')); ?></h2>
    <?php sb_page_cache_panel(); ?>
    <h3><?php echo esc_html(sb_i('Speicherbelegung','Storage usage')); ?></h3>
    <p><?php echo esc_html(sb_i('Prüft lokal erreichbare Dateien der Mediathek. Ein Scan verändert keine Dateien. Cloud-Speicher, Caches und nicht registrierte Dateien sind in der Summe nicht enthalten.','Checks local media library files without modifying them. Totals exclude cloud storage, caches and unregistered files.')); ?></p>
    <div class="sb-tools sb-storage-actions">
        <button type="button" class="button button-primary" data-mode="storage"><?php echo esc_html(sb_i('Speicher berechnen','Calculate storage')); ?></button>
        <button type="button" class="button" data-storage-stop hidden><?php echo esc_html(sb_i('Anhalten','Stop')); ?></button>
        <span id="sb-storage-progress" role="status" aria-atomic="true"></span>
    </div>
    <div id="sb-totals"></div>
    <div id="sb-insights"></div>
    <?php sb_webp_panel(); ?>
    <h3><?php echo esc_html(sb_i('Verwendung prüfen','Check usage')); ?></h3>
    <p><?php echo esc_html(sb_i('Geprüft werden unter anderem Seiten, Beiträge, Metadaten, Einstellungen und Galerien. Direkte Links von außen, individueller Code und eigene Plugin-Tabellen können fehlen. Prüfe jeden Treffer und erstelle vor dem Löschen ein Backup.','Checks include pages, posts, metadata, settings and galleries. External links, custom code and plugin tables may be missed. Review each result and make a backup before deleting.')); ?></p>
    <div class="sb-tools">
    <?php foreach(['unused'=>sb_i('Medien ohne erkannten Verweis','Media with no detected references'),'pdf'=>'PDF','font'=>sb_i('Lokale Schriften','Local fonts'),'formats'=>sb_i('Andere Bildformate','Other image formats')] as $k=>$label): ?>
    <button type="button" class="button" data-mode="<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></button>
    <?php endforeach; ?>
    </div>
    <p><?php echo esc_html(sb_i('Andere Bildformate zeigt alle Bilder außer JPG/JPEG, WebP und AVIF. Die Löschoption erscheint nur bei fehlendem Verwendungsnachweis. Bei Schriften bleiben aktive Familien sowie Theme- und Plugin-Dateien geschützt.','Other image formats lists images except JPG/JPEG, WebP and AVIF. Only items with no detected use can be deleted. Active font families and theme and plugin files are protected.')); ?></p>
    <h3><?php echo esc_html(sb_i('Deaktivierte Größen bereinigen','Clean up disabled sizes')); ?></h3>
    <?php if(sb_disabled()): ?>
    <select id="sb-disabled-size" aria-label="<?php echo esc_attr(sb_i('Deaktivierte Größe','Disabled size')); ?>"><?php foreach(sb_disabled() as $k=>$label)echo '<option value="'.esc_attr($k).'">'.esc_html($label).'</option>'; ?></select>
    <button class="button" data-mode="size"><?php echo esc_html(sb_i('Kopien prüfen','Review copies')); ?></button>
    <?php else: ?><p><?php echo esc_html(sb_i('Keine deaktivierten Größen. Ändere die Auswahl unter Bildgrößen.','No disabled sizes. Change your selection under Image sizes.')); ?></p><?php endif; ?>
    <p id="sb-opt-info" role="status" hidden></p>
    <button class="button" id="sb-halt" hidden><?php echo esc_html(sb_i('Anhalten','Stop')); ?></button>
    <div class="sb-tools" id="sb-selection" hidden>
    <label><input type="checkbox"> <?php echo esc_html(sb_i('Alle verfügbaren Treffer auswählen','Select all eligible results')); ?></label>
    <button type="button" class="button sb-danger" disabled><?php echo esc_html(sb_i('Auswahl löschen','Delete selected')); ?></button>
    <strong></strong></div>
    <div id="sb-opt-list"></div>
    </div>
    <?php
}
function sb_files($id){
    return sb_media_record($id)['files'];
}
// Label physical files, not aliases. Do not query post contents or issue
// deletion tickets during the automatic storage scan.
function sb_storage_rules(){
    $valid=true;
    // Inspect the stored value before the frontend compatibility filter discards invalid fields.
    $inspect=static function($raw)use(&$valid){
        $valid=is_array($raw)&&is_string($raw['grid_home_files']??'')&&is_string($raw['grid_files']??'');
        return $raw;
    };
    add_filter('option_ps_grid',$inspect,1);
    try{$grid=get_option('ps_grid',[]);}finally{remove_filter('option_ps_grid',$inspect,1);}
    $grid=(is_array($grid)?$grid:[])+sb_grid_defaults();
    $delivery=[$grid['grid_home_files'],$grid['grid_files']];
    try{
        foreach(sb_grid_pages() as $id=>$title)$delivery[]=sb_page_config($id)['grid_files']??'';
        foreach($delivery as $list)if(!is_string($list))$valid=false;
        $known=wp_get_registered_image_subsizes()+sb_preview_sizes()+sb_variants();
        return [sb_disabled(),$known,array_fill_keys(explode(',',implode(',',array_filter($delivery,'is_string'))),true),$valid];
    }catch(\Throwable $error){return [[],[],[],false];}
}
function sb_storage_item($id,$rules,&$totals){
    [$disabled,$registered,$selected]=$rules;
    ['main'=>$main,'files'=>$paths,'aliases'=>$aliases,'backups'=>$backups,'issues'=>$issues,'image'=>$image,'meta'=>$meta]=sb_media_record($id);
    $files=[];
    if(!$paths)$totals['missing']++;
    foreach($paths as $path=>$kind){
        $real=sb_local_path($path);
        $bytes=$real&&sb_media_readable($real)?@filesize($real):false;
        if(!$bytes){$issues[$bytes===0?'empty':$kind]=true;$totals['missing']++;continue;}
        if($image&&$kind==='main'&&!isset($issues['metadata'])&&!sb_media_matches($real,$meta))$issues['dimensions']=true;
        $totals[$kind]+=$bytes;
        $name=wp_basename($path);
        $entry=['id'=>wp_hash(wp_normalize_path($real)),'kind'=>$kind,'bytes'=>$bytes,
            'format'=>strtolower(pathinfo($name,PATHINFO_EXTENSION))];
        if($kind==='variants'){
            $keys=$aliases[$name]??[];
            $key=$keys[0]??'';
            $entry['key']=$key;
            $entry['state']=match(true){
                count($keys)!==1,isset($backups[$name])=>'shared',
                isset($selected[$key])=>'delivery',
                isset($disabled[$key])=>'disabled',
                $key==='smartbeaver-2880',isset($registered[$key])=>'active',
                default=>'legacy'
            };
        }
        $files[]=$entry;
    }
    return ['files'=>$files,'name'=>$main?wp_basename($main):'#'.$id,'id'=>$id,'issues'=>array_keys($issues),
        'edit'=>current_user_can('edit_post',$id)?get_edit_post_link($id,'raw'):null];
}
function sb_used($term,$id=0,$number=false,$font=false){
    global $wpdb;
    $pattern=$number?'(^|[^0-9])'.intval($term).'([^0-9]|$)':'%'.$wpdb->esc_like((string)$term).'%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Scan content and excerpts together against freshly saved data before deleting a media file.
    $hit=$wpdb->get_var($wpdb->prepare("SELECT ID FROM %i WHERE ID<>%d AND post_type<>'revision' AND (%d=0 OR post_type NOT IN ('wp_font_face','wp_font_family')) AND (CASE WHEN %d=1 THEN post_content REGEXP %s OR post_excerpt REGEXP %s ELSE post_content LIKE %s OR post_excerpt LIKE %s END) LIMIT 1",$wpdb->posts,$id,(int)$font,(int)$number,$pattern,$pattern,$pattern,$pattern));
    if($wpdb->last_error!==''||$hit!==null)return true;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Search all eligible metadata without loading entire serialized post records or relying on stale deletion checks.
    $hit=$wpdb->get_var($wpdb->prepare("SELECT meta_id FROM %i WHERE post_id<>%d AND (%d=0 OR meta_key<>'_wp_font_face_file') AND meta_key NOT IN ('_edit_lock','_edit_last') AND (%d=0 OR meta_key NOT IN ('_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END) LIMIT 1",$wpdb->postmeta,$id,(int)$font,(int)$number,(int)$number,$pattern,$pattern));
    if($wpdb->last_error!==''||$hit!==null)return true;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The Options API cannot search serialized values in the options table; deletion requires current results.
    $hit=$wpdb->get_var($wpdb->prepare("SELECT option_id FROM %i WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT IN ('ps_local_faces','hs_local_faces') AND (CASE WHEN %d=1 THEN option_value REGEXP %s ELSE option_value LIKE %s END) LIMIT 1",$wpdb->options,$wpdb->esc_like('_transient_').'%',$wpdb->esc_like('_site_transient_').'%',(int)$number,$pattern,$pattern));
    if($wpdb->last_error!==''||$hit!==null)return true;
    foreach([$wpdb->termmeta,$wpdb->usermeta] as $table){
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Both identifiers come from wpdb; these fresh lookups protect references outside posts.
        $hit=$wpdb->get_var($wpdb->prepare('SELECT 1 FROM %i WHERE (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END) LIMIT 1',$table,(int)$number,$pattern,$pattern));
        if($wpdb->last_error!==''||$hit!==null)return true;
    }
    return false;
}
function sb_shared($path,$id){
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Re-check shared references immediately before a file can be replaced.
    $hit=$wpdb->get_var($wpdb->prepare("SELECT meta_id FROM %i WHERE post_id<>%d AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes') AND meta_value LIKE %s LIMIT 1",$wpdb->postmeta,$id,'%'.$wpdb->esc_like(wp_basename($path)).'%'));
    return $wpdb->last_error!==''||$hit!==null;
}
function sb_stamp($type,$id,$key,$paths){
    $list=[];
    foreach($paths as $f){
        clearstatcache(true,$f);
        $list[]=[$f,filesize($f),filemtime($f)];
    }
    return wp_create_nonce('ps-opt-'.hash('sha256',serialize([$type,$id,$key,$list])));
}
function sb_info($id){
    return ['id'=>$id,'label'=>get_the_title($id)?:'#'.$id,'edit'=>get_edit_post_link($id,'raw'),'file'=>wp_basename((string)get_attached_file($id,true))];
}
function sb_opt_item($mode,$id,$key=''){
    $post=get_post($id);
    if(!$post||$post->post_type!=='attachment'||$post->post_status!=='inherit'||!current_user_can('edit_post',$id))return null;
    $mime=$post->post_mime_type;
    if($mode==='pdf'&&$mime!=='application/pdf')return null;
    if($mode==='formats'&&(!str_starts_with($mime,'image/')||in_array($mime,['image/jpeg','image/jpg','image/webp','image/avif'],true)))return null;
    if(!sb_media_complete($id))return null;
    $main=sb_local_path(get_attached_file($id,true));
    if(!$main)return null;
    $meta=wp_get_attachment_metadata($id,true)?:[];
    $info=sb_info($id);
    $allowed=current_user_can('delete_post',$id);
    if($mode==='size'){
        $rules=sb_storage_rules();
        if(!$rules[3]||!isset($rules[0][$key])||isset($rules[2][$key]))return null;
        $file=$meta['sizes'][$key]['file']??'';
        if(!$file||wp_basename($file)!==$file||!preg_match('/-\d+x\d+\.(?:jpe?g|png|gif|webp|avif)$/iD',$file))return null;
        $copy=sb_local_path(dirname($main).'/'.$file);
        if(!$copy||$copy===$main||realpath(dirname($main))!==dirname($copy))return null;
        $source=pathinfo($main,PATHINFO_FILENAME);
        $stem=preg_replace('/-(scaled|rotated)$/','',$source);
        if(!str_starts_with($file,$stem.'-'))return null;
        if(($meta['original_image']??'')===$file)return null;
        foreach($meta['sizes'] as $k=>$s)if($k!==$key&&($s['file']??'')===$file)$allowed=false;
        foreach((array)get_post_meta($id,'_wp_attachment_backup_sizes',true) as $s)if(($s['file']??'')===$file)$allowed=false;
        if(sb_used($file,$id)||sb_shared($copy,$id))$allowed=false;
        $paths=[$copy];$info['file']=$file;
    }else{
        $paths=[];
        if($post->post_parent||sb_used($id,$id,true))$allowed=false;
        if(in_array(strtolower(pathinfo($main,PATHINFO_EXTENSION)),['woff','woff2','ttf','otf','eot'],true))$allowed=false;
        foreach(sb_files($id) as $file=>$kind){
            $path=sb_local_path($file);
            if(!$path){$allowed=false;continue;}
            if($allowed&&(sb_used(wp_basename($path),$id)||sb_shared($path,$id)))$allowed=false;
            $paths[]=$path;
        }
        if(!$allowed&&$mode==='unused')return null;
    }
    $info['bytes']=array_sum(array_map('filesize',$paths));
    $info['ticket']=$allowed?sb_stamp($mode,$id,$key,$paths):'';
    return $info;
}

function sb_font_inventory(){
    $uploads=wp_get_upload_dir();
    $base=trailingslashit($uploads['baseurl']);
    $items=[];
    foreach(get_option('ps_local_faces',[]) as $family=>$faces){
        foreach($faces as $weight=>$url){
            if(!str_starts_with($url,$base))continue;
            $file=sb_local_path($uploads['basedir'].'/'.rawurldecode(substr($url,strlen($base))));
            if($file&&preg_match('/\.woff2$/iD',$file))$items[$file][]=[$family,$weight,0];
        }
    }
    $dirs=[$uploads['basedir'].'/smartbeaver-fonts'];
    if(function_exists('wp_get_font_dir')){
        $dir=wp_get_font_dir()['basedir'];
        $dirs[]=$dir;
        foreach(get_posts(['post_type'=>'wp_font_face','post_status'=>'any','numberposts'=>-1]) as $face){
            $values=get_post_meta($face->ID,'_wp_font_face_file',false);
            $settings=json_decode($face->post_content,true);
            $family=trim($settings['fontFamily']??''," \"'");
            foreach($values as $relative){
                $file=sb_local_path($dir.'/'.$relative,$dir);
                if($file)$items[$file][]=[$family,$settings['fontWeight']??'',count($values)===1?$face->ID:-1];
            }
        }
    }
    foreach($dirs as $dir)if(is_dir($dir)){
        foreach(glob($dir.'/*')?:[] as $f){
            if(!preg_match('/\.(woff2?|otf|ttf)$/iD',$f))continue;
            $file=sb_local_path($f,$dir);
            if($file&&!isset($items[$file]))$items[$file]=[['','',-1]];
        }
    }
    $fontposts=get_posts(['post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>['font/woff','font/woff2','font/ttf','font/otf','application/font-woff','application/x-font-ttf','application/x-font-opentype'],'numberposts'=>-1,'fields'=>'ids']);
    foreach($fontposts as $attachment){
        $file=sb_local_path(get_attached_file($attachment,true));
        if($file&&preg_match('/\.(woff2?|otf|ttf)$/iD',$file))$items[$file][]= [pathinfo($file,PATHINFO_FILENAME),'',-1*$attachment-1];
    }
    $result=[];
    foreach($items as $file=>$owners){
        [$family,$weight,$face]=$owners[0];
        $id=hash('sha256',$file);
        $safe=count($owners)===1&&$face!==-1&&$family!==''&&current_user_can('edit_theme_options')

            &&!sb_used($family,$face < -1?-$face-1:0,false,true)&&!sb_used(wp_basename($file),$face < -1?-$face-1:0,false,true);
        if($face < -1){
            $media=-$face-1;
            if(!current_user_can('delete_post',$media)||wp_get_post_parent_id($media)||sb_used($media,$media,true))$safe=false;
        }
        if($face>0){
            $parent=wp_get_post_parent_id($face);
            if(!current_user_can('delete_post',$face)||sb_used($face,$face,true,true)||($parent&&sb_used($parent,$parent,true,true)))$safe=false;
        }
        $result[$id]=['id'=>$id,'label'=>($family?:sb_i('Nicht zugeordnet','Unassigned')).' '.$weight,'file'=>wp_basename($file),'bytes'=>filesize($file),
            'ticket'=>$safe?sb_stamp('font',$id,'',[$file]):'','path'=>$file,'owner'=>$owners[0]];
    }
    return $result;
}
function sb_opt_remove($mode,$id,$key,$ticket){
    if(!is_string($ticket)||$ticket==='')return false;
    if($mode==='font'){
        $item=sb_font_inventory()[$id]??null;
        if(!$item||!hash_equals($item['ticket'],$ticket))return false;
        [$family,$weight,$face]=$item['owner'];
        if($face < -1)return (bool)wp_delete_attachment(-$face-1,false);
        if($face>0)return (bool)wp_delete_post($face,true);
        $faces=get_option('ps_local_faces',[]);
        $before=$faces;
        unset($faces[$family][$weight]);
        if(empty($faces[$family]))unset($faces[$family]);
        if(!update_option('ps_local_faces',$faces,false))return false;
        if(wp_delete_file_from_directory($item['path'],dirname($item['path'])))return true;
        update_option('ps_local_faces',$before,false);
        return false;
    }
    $id=absint($id);
    $item=sb_opt_item($mode,$id,$key);
    if(!$item||!hash_equals($item['ticket'],$ticket))return false;
    if($mode!=='size')return (bool)wp_delete_attachment($id,false);
    $main=sb_local_path(get_attached_file($id,true));
    $meta=wp_get_attachment_metadata($id,true);
    if(!$main||($meta['sizes'][$key]['file']??'')!==$item['file'])return false;
    $new=$meta;
    unset($new['sizes'][$key]);
    if(!update_post_meta($id,'_wp_attachment_metadata',wp_slash($new),$meta))return false;
    if(wp_delete_file_from_directory(dirname($main).'/'.$item['file'],dirname($main)))return true;
    update_post_meta($id,'_wp_attachment_metadata',wp_slash($meta),$new);
    return false;
}
add_action('wp_ajax_ps_opt',static function(){
    check_ajax_referer('ps_opt','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    $mode=sanitize_key($_POST['mode']??'');
    $key=sanitize_key($_POST['key']??'');
    if(!in_array($mode,['unused','pdf','formats','storage','font','size'],true))wp_send_json_error('invalid',400);
    if(isset($_POST['remove'])){
        if($mode==='storage'||sb_post_text('confirm')!=='delete'||!sb_opt_remove($mode,sanitize_key(sb_post_text('remove')),$key,sb_post_text('ticket')))wp_send_json_error('protected',409);
        if(!empty($_POST['last']))sb_clear_cache();
        wp_send_json_success(true);
    }
    if($mode==='font'){
        $rows=array_values(sb_font_inventory());
        foreach($rows as &$row)unset($row['path'],$row['owner']);
        unset($row);
        wp_send_json_success(['list'=>$rows,'done'=>count($rows),'total'=>count($rows)]);
    }
    $page=max(1,absint($_POST['page']??1));
    $limit=$mode==='storage'?100:15;
    $args=['post_type'=>'attachment','post_status'=>'inherit','posts_per_page'=>$limit,'paged'=>$page,'fields'=>'ids','orderby'=>'ID','order'=>'ASC'];
    if($mode==='pdf')$args['post_mime_type']='application/pdf';
    if($mode==='formats')$args['post_mime_type']='image';
    $q=new \WP_Query($args);
    $list=[];$totals=['main'=>0,'original'=>0,'variants'=>0,'backup'=>0,'missing'=>0];
    $inventory=[];
    if($mode==='storage')$rules=sb_storage_rules();
    if($q->posts)_prime_post_caches($q->posts,false,true);
    foreach($q->posts as $id){
        try{
            if($mode==='storage'){
                $inventory[]=sb_storage_item($id,$rules,$totals);
            }else{
                $info=sb_opt_item($mode,$id,$key);
                if($info)$list[]=$info;
            }
        }catch(\Throwable $error){
            if($mode==='storage')$inventory[]=['id'=>$id,'name'=>'#'.$id,'issues'=>['error'],'files'=>[]];
        }
    }
    wp_send_json_success(['totals'=>$totals,'inventory'=>$inventory,'list'=>$list,'total'=>(int)$q->found_posts,'done'=>min((int)$q->found_posts,$page*$limit)]);
});


function sb_large_sources($id){
    if(!current_user_can('delete_post',$id)||!current_user_can('edit_post',$id)||get_post_type($id)!=='attachment')return [];
    if(!sb_media_complete($id))return [];
    $main=sb_local_path(get_attached_file($id,true));
    if(!$main)return [];
    $files=['main'=>$main];
    $meta=wp_get_attachment_metadata($id,true);
    if(!empty($meta['original_image'])){
        $original=sb_local_path(wp_get_original_image_path($id,true));
        if($original&&$original!==$main&&dirname($original)===dirname($main))$files['original']=$original;
    }
    $large=[];
    foreach($files as $kind=>$file){
        $dim=wp_getimagesize($file);
        if(!$dim||$dim[1]<=SB_HEIGHT||!in_array($dim['mime'],['image/jpeg','image/webp','image/avif','image/png'],true))continue;
        if(!wp_is_writable(dirname($file))||sb_shared($file,$id))continue;
        if(!wp_image_editor_supports(['mime_type'=>$dim['mime']]))continue;
        $head=file_get_contents($file,false,null,0,4096);
        if(!$head||($dim['mime']==='image/png'&&str_contains($head,'acTL'))||($dim['mime']==='image/webp'&&str_contains($head,'ANIM'))||($dim['mime']==='image/avif'&&str_contains($head,'avis')))continue;
        $large[$kind]=$file;
    }
    return $large;
}
function sb_replace_large($id,$ticket){
    $files=sb_large_sources($id);
    if(!$files||!is_string($ticket)||!hash_equals(sb_stamp('large',$id,'',$files),$ticket))return false;
    $meta=wp_get_attachment_metadata($id,true);
    $new=$meta;
    $pending=[];$moved=[];$ok=false;
    try{
        foreach($files as $kind=>$file){
            $mime=wp_getimagesize($file)['mime'];
            $editor=wp_get_image_editor($file);
            if(is_wp_error($editor))return false;
            if($mime==='image/jpeg'&&is_wp_error($editor->maybe_exif_rotate()))return false;
            $before=$editor->get_size();
            if($before['height']<=SB_HEIGHT||is_wp_error($editor->resize(null,SB_HEIGHT,false)))return false;
            $out=$editor->save(dirname($file).'/sb-'.wp_generate_password(24,false).'.'.pathinfo($file,PATHINFO_EXTENSION),$mime);
            if(is_wp_error($out)||empty($out['path'])||!is_file($out['path']))return false;
            $pending[$kind]=$out['path'];
            $check=wp_getimagesize($out['path']);
            if(!$check||$check[1]!==SB_HEIGHT||$check['mime']!==$mime||abs($check[0]-$before['width']*SB_HEIGHT/$before['height'])>1)return false;
            if($kind==='main'){
                $new['width']=$check[0];$new['height']=$check[1];$new['filesize']=filesize($out['path']);
                if(isset($new['image_meta']))$new['image_meta']['orientation']=1;
            }
            unset($editor);
        }
        if(!hash_equals(sb_stamp('large',$id,'',$files),$ticket))return false;
        foreach($files as $kind=>$file){
            $bak=$file.'.'.wp_generate_password(24,false).'.bak';
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- The validated files are on the same filesystem; the backup must be moved atomically.
            if(!rename($file,$bak))return false;
            $moved[$kind]=$bak;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Use an atomic move without WP_Filesystem_Direct's copy-and-delete fallback.
            if(!rename($pending[$kind],$file))return false;
            unset($pending[$kind]);
        }
        if($new!==$meta&&!update_post_meta($id,'_wp_attachment_metadata',wp_slash($new),$meta))return false;
        $ok=true;
        if(isset($files['main']))delete_post_meta($id,'_ps_2880');
        return true;
    }finally{
        foreach($moved as $kind=>$bak){
            if($ok)wp_delete_file_from_directory($bak,dirname($bak));
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Restore the validated backup atomically on rollback.
            else rename($bak,$files[$kind]);
        }
        foreach($pending as $file)wp_delete_file_from_directory($file,dirname($file));
    }
}



<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_webp_root(){
    $doc=realpath($_SERVER['DOCUMENT_ROOT']??'');
    if(!$doc||empty($_SERVER['DOCUMENT_ROOT'])||dirname($doc)===$doc)return false;
    $parent=realpath(defined('SMARTBEAVER_PRIVATE_DIR')?SMARTBEAVER_PRIVATE_DIR:dirname($doc));
    if(!$parent||!wp_is_writable($parent))return false;
    $dir=$parent.'/smartbeaver-'.substr(hash('sha256',ABSPATH.'|'.get_current_blog_id()),0,20);
    if(is_link($dir)||str_starts_with(strtolower(wp_normalize_path($dir)).'/',strtolower(trailingslashit(wp_normalize_path($doc)))))return false;
    return $dir;
}
function sb_webp_download($batch){
    return add_query_arg(['action'=>'ps_webp_zip','batch'=>$batch,'_wpnonce'=>wp_create_nonce('ps_zip_'.$batch)],admin_url('admin-post.php'));
}
// A ZIP is built on demand. Only the private JPEG copies persist.
function sb_webp_backup_lock($root,$exclusive=false){
    $path=$root.'/.backups.lock';
    if(is_link($path))return false;
    $handle=@fopen($path,'c');
    if(!$handle)return false;
    if(flock($handle,($exclusive?LOCK_EX:LOCK_SH)|LOCK_NB))return $handle;
    fclose($handle);
    return false;
}
function sb_webp_delete_backup($batch){
    $root=sb_webp_root();
    if(!$root||!is_string($batch)||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))throw new \RuntimeException('invalid');
    $dir=$root.'/'.$batch;
    if(!is_dir($dir)||is_link($dir))throw new \RuntimeException('missing');
    $guard=sb_webp_backup_lock($root,true);
    if(!$guard)throw new \RuntimeException('busy');
    try{
        if(get_transient('ps_webp_active_'.$batch))throw new \RuntimeException('busy');
        // Check the entire batch before removing anything. Never follow links or recurse.
        $files=$folders=[];
        foreach(new \FilesystemIterator($dir) as $folder){
            $path=$folder->getPathname();
            if($folder->isLink()||!$folder->isDir()||!preg_match('/^[1-9][0-9]*$/D',$folder->getFilename())
                ||realpath($path)!==realpath($dir).DIRECTORY_SEPARATOR.$folder->getFilename())throw new \RuntimeException('unsafe');
            $folders[]=$path;
            foreach(new \FilesystemIterator($path) as $file){
                if(!preg_match('/\.jpe?g$/iD',$file->getFilename())||!sb_local_path($file->getPathname(),$path))throw new \RuntimeException('unsafe');
                $files[]=$file->getPathname();
            }
        }
        foreach($files as $file){
            if(!sb_local_path($file,$dir)||!wp_delete_file_from_directory($file,dirname($file))||file_exists($file))throw new \RuntimeException('delete');
        }
        foreach($folders as $folder)if(!@rmdir($folder))throw new \RuntimeException('delete');
        if(!@rmdir($dir))throw new \RuntimeException('delete');
    }finally{fclose($guard);}
}
function sb_webp_backup_row($batch){
    $root=sb_webp_root();
    if(!$root||!is_string($batch)||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))return '';
    $dir=$root.'/'.$batch;
    if(is_link($dir)||!is_dir($dir)||!glob($dir.'/*/*'))return '';
    $label=wp_date('d.m.Y H:i',filemtime($dir)).' · '.substr($batch,-6);
    return '<p class="sb-backup" data-batch="'.esc_attr($batch).'"><a href="'.esc_url(sb_webp_download($batch)).'">'.
        sb_i('JPEG-Sicherung herunterladen','Download JPEG backup').' · '.esc_html($label).' · ZIP</a>'.
        '<button type="button" class="button-link-delete" data-delete-backup="'.esc_attr(wp_create_nonce('ps_delete_backup_'.$batch)).
        '" aria-label="'.esc_attr(sb_i('Sicherung löschen','Delete backup').' · '.$label).'">'.sb_i('Löschen','Delete').'</button></p>';
}
add_action('admin_post_ps_webp_zip',static function(){
    $batch=sanitize_text_field(wp_unslash($_GET['batch']??''));
    if(!current_user_can('manage_options')||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))wp_die('403');
    check_admin_referer('ps_zip_'.$batch);
    $root=sb_webp_root();
    if(!$root||is_link($root.'/'.$batch)||!is_dir($root.'/'.$batch))wp_die('404');
    $guard=sb_webp_backup_lock($root);
    if(!$guard)wp_die(sb_i('Sicherung in Benutzung.','Backup in use.'));
    $dir=$root.'/'.$batch;
    $files=[];
    foreach(glob($dir.'/*/*')?:[] as $file){
        if(!is_link(dirname($file))&&sb_local_path($file,$dir)&&preg_match('/\.jpe?g$/iD',$file))$files[]=$file;
    }
    if(!$files)wp_die('404');
    $tmp=tempnam($root,'zip');
    if(!$tmp)wp_die('ZIP');
    try{
        if(class_exists('ZipArchive')){
            $zip=new \ZipArchive();
            if($zip->open($tmp,\ZipArchive::OVERWRITE|\ZipArchive::CREATE)!==true)wp_die('ZIP');
            foreach($files as $file)$zip->addFile($file,basename(dirname($file)).'/'.basename($file));
            if(!$zip->close())wp_die('ZIP');
        }else{
            require_once ABSPATH.'wp-admin/includes/class-pclzip.php';
            $zip=new \PclZip($tmp);
            if(!$zip->create($files,PCLZIP_OPT_REMOVE_PATH,$dir,PCLZIP_OPT_NO_COMPRESSION))wp_die('ZIP');
        }
        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="SmartBeaver-'.$batch.'.zip"');
        readfile($tmp);
    }finally{wp_delete_file($tmp);fclose($guard);}
    exit;
});
function sb_webp_panel(){
    $root=sb_webp_root();
    $ready=wp_image_editor_supports(['mime_type'=>'image/webp']);
    ?>
    <section id="sb-webp" data-action="ps_webp" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_webp')); ?>">
    <h3><?php echo sb_i('JPEG in WebP umwandeln','Convert JPEG to WebP'); ?></h3>
    <p><?php echo sb_i('WebP kann die Dateigröße deiner Fotos verringern. Vergleiche zuerst ein Bild und entscheide dann, welche JPEGs du ersetzen möchtest.','WebP can make your photo files smaller. Compare one image first, then choose which JPEGs to replace.'); ?></p>
    <?php if($ready): ?>
    <div class="sb-webp-step">
        <h4><?php echo sb_i('1. JPEGs suchen','1. Find JPEGs'); ?></h4>
        <p><?php echo sb_i('Die Suche prüft deine Mediathek und ändert keine Dateien.','The scan checks your media library without changing files.'); ?></p>
        <button type="button" class="button button-primary" data-scan><?php echo sb_i('Mediathek nach JPEGs durchsuchen','Scan media library for JPEGs'); ?></button>
    </div>
    <p role="status" aria-live="polite" data-progress></p>
    <div class="sb-webp-step" data-results hidden>
    <h4><?php echo sb_i('2. Ein Bild vergleichen','2. Compare an image'); ?></h4>
    <div class="sb-tools">
        <label><?php echo sb_i('Bild auswählen','Choose an image'); ?> <select data-photo disabled></select></label>
        <button type="button" class="button" data-sample disabled><?php echo sb_i('JPEG und WebP vergleichen','Compare JPEG and WebP'); ?></button>
    </div>
    <details class="sb-webp-quality"><summary><?php echo sb_i('Bildqualität anpassen','Adjust image quality'); ?></summary>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ps_webp_settings'); ?>
    <input type="hidden" name="action" value="ps_webp_settings">
    <label><strong><?php echo sb_i('WebP-Qualität','WebP quality'); ?> <output></output></strong>
    <input type="range" min="1" max="100" name="quality" value="<?php echo (int)get_option('ps_webp_quality',82); ?>"></label>
    <small><?php echo sb_i('82 ist ein guter Ausgangspunkt. Höhere Werte erhalten mehr Details und können größere Dateien ergeben.','82 is a good starting point. Higher values retain more detail and can produce larger files.'); ?></small>
    <button class="button" type="submit"><?php echo sb_i('Als Standard speichern','Save as default'); ?></button>
    </form>
    </details>
    <div data-preview></div>
    </div>
    <div class="sb-webp-step" data-conversion hidden>
        <h4><?php echo sb_i('3. In WebP umwandeln','3. Convert to WebP'); ?></h4>
        <p><?php echo sb_i('Die Umwandlung ersetzt Dateien und ändert ihre Adressen auf .webp. Bildabmessungen und Mediathek-Zuordnung bleiben erhalten. Externe Dateilinks und Bildmetadaten können betroffen sein.','Conversion replaces files and changes their URLs to .webp. Dimensions and media library assignments stay the same. External file links and image metadata may be affected.'); ?></p>
        <p><label><input type="checkbox" data-backup checked> <?php echo sb_i('Original-JPEGs sichern','Keep a backup of the original JPEGs'); ?></label>
        <br><small><?php echo sb_i('Die Sicherung steht danach hier als ZIP zum Download bereit.','The backup appears here as a downloadable ZIP.'); ?></small></p>
        <?php if(!$root): ?><p><?php echo sb_i('Der Server stellt keinen privaten Sicherungsordner bereit. Mit aktivierter Sicherung wird nichts ersetzt.','The server has no private backup folder. Conversion is unavailable while backup is enabled.'); ?></p><?php endif; ?>
        <div class="sb-tools">
            <button type="button" class="button button-primary" data-single disabled><?php echo sb_i('Ausgewähltes Bild ersetzen','Replace selected image'); ?></button>
            <button type="button" class="button" data-run disabled><?php echo sb_i('Alle gefundenen Bilder ersetzen','Replace all found images'); ?></button>
            <button type="button" class="button" data-stop hidden><?php echo sb_i('Anhalten','Stop'); ?></button>
        </div>
    </div>
    <details data-errors hidden><summary><?php echo sb_i('Übersprungene Bilder','Skipped images'); ?></summary><ul></ul></details>
    <?php else: ?><p><?php echo sb_i('Auf diesem Server fehlt die WebP-Unterstützung.','This server lacks WebP support.'); ?></p><?php endif; ?>
    <div data-downloads>
    <?php if($root)foreach(glob($root.'/*',GLOB_ONLYDIR)?:[] as $dir)echo sb_webp_backup_row(basename($dir)); ?>
    </div><div role="status" data-backup-status></div></section>
    <?php
}
function sb_quality(){
    $q=filter_var($_POST['quality']??0,FILTER_VALIDATE_INT);
    if(!$q||$q<1||$q>100)wp_die('1–100');
    return $q;
}
add_action('admin_post_ps_webp_settings',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('ps_webp_settings');
    update_option('ps_webp_quality',sb_quality(),false);
    sb_saved(admin_url('admin.php?page=ps-studio&quality_saved=1#optimize'));
});
function sb_webp_encode($path,$q){
    if(class_exists('Imagick')&&method_exists('Imagick','autoOrientImage')&&\Imagick::queryFormats('WEBP')){
        $tmp=dirname($path).'/sb-'.wp_generate_password(24,false).'.webp';
        $im=new \Imagick();
        try{
            $im->readImage($path);
            $im->autoOrientImage();
            $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
            foreach(['exif','xmp','iptc'] as $profile)if($im->getImageProfiles($profile,false))$im->removeImageProfile($profile);
            $im->setOption('webp:method','4');
            $im->setOption('webp:thread-level','1');
            $im->setImageFormat('webp');
            // Set both the encoder default and the current frame quality.
            if(!$im->setCompressionQuality($q)||!$im->setImageCompressionQuality($q))throw new \RuntimeException('quality');
            $im->setOption('webp:quality',(string)$q);
            $im->setOption('webp:lossless',$q===100?'true':'false');
            if(!$im->writeImage($tmp))throw new \RuntimeException('encode');
            $size=wp_getimagesize($tmp);
            if(!$size||$size['mime']!=='image/webp'||$size[0]!==$im->getImageWidth()||$size[1]!==$im->getImageHeight())throw new \RuntimeException('encode');
            return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp];
        }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);}
        finally{$im->clear();}
    }
    // If native Imagick encoding is unavailable, prefer GD's explicit WebP quality parameter.
    $prefer_gd=static fn($editors)=>array_values(array_unique(array_merge(['WP_Image_Editor_GD'],$editors)));
    if(function_exists('imagewebp'))add_filter('wp_image_editors',$prefer_gd,999);
    try{
        $editor=wp_get_image_editor($path,['mime_type'=>'image/jpeg','output_mime_type'=>'image/webp']);
    }finally{remove_filter('wp_image_editors',$prefer_gd,999);}
    if(is_wp_error($editor))throw new \RuntimeException('editor');
    if(is_wp_error($editor->maybe_exif_rotate()))throw new \RuntimeException('rotation');
    $dim=$editor->get_size();
    if(is_wp_error($editor->set_quality($q)))throw new \RuntimeException('quality');
    $tmp=dirname($path).'/sb-'.wp_generate_password(24,false).'.webp';
    $filter=static fn($quality,$mime)=>$mime==='image/webp'?$q:$quality;
    add_filter('wp_editor_set_quality',$filter,999,2);
    try{
        $result=$editor->save($tmp,'image/webp');
        $size=is_file($tmp)?wp_getimagesize($tmp):false;
        if(is_wp_error($result)||!$size||$size['mime']!=='image/webp'||$size[0]!==$dim['width']||$size[1]!==$dim['height'])throw new \RuntimeException('encode');
        return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp];
    }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);throw $e;}
    finally{remove_filter('wp_editor_set_quality',$filter,999);}
}
function sb_webp_check_paths($paths,$id){
    global $wpdb;
    // Test the same source and destination names as sb_shared in one pass per attachment.
    foreach(array_chunk(array_unique(array_map('wp_basename',$paths)),32) as $names){
        $like=implode(' OR ',array_fill(0,count($names),'meta_value LIKE %s'));
        $patterns=array_map(static fn($name)=>'%'.$wpdb->esc_like($name).'%',$names);
        if(sb_match_sql("SELECT meta_id FROM $wpdb->postmeta WHERE post_id<>%d AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes') AND ($like) LIMIT 1",$id,...$patterns))throw new \RuntimeException('conflict');
    }
}
function sb_webp_convert($id,$q,$batch){
    global $wpdb;
    if(!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id)||get_post_type($id)!=='attachment'||get_post_mime_type($id)!=='image/jpeg'||get_post_status($id)==='trash')throw new \RuntimeException('protected');
    $main=get_attached_file($id,true);
    $meta=wp_get_attachment_metadata($id,true);
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    $relative=get_post_meta($id,'_wp_attached_file',true);
    if(!$meta||!$main||!$relative||$relative!==($meta['file']??'')||!sb_local_path($main)||!preg_match('/\.jpe?g$/iD',$main))throw new \RuntimeException('metadata');
    $sources=sb_files($id);
    $pending=$created=$renames=$map=$copies=[];
    $bytes=$after=0;
    $lock=dirname($main).'/.sb-'.md5($main).'.lock';
    $handle=@fopen($lock,'x');
    if(!$handle)throw new \RuntimeException('busy');
    $keepFiles=false;
    $guard=null;
    try{
        // Find conflicts before spending time encoding any of the image sizes.
        $paths=[];
        foreach($sources as $path=>$role){
            if(!preg_match('/\.jpe?g$/iD',$path))continue;
            $target=preg_replace('/\.jpe?g$/iD','.webp',$path);
            if(!sb_local_path($path)||file_exists($target)||is_link($target)||isset($paths[$target])||(wp_getimagesize($path)['mime']??'')!=='image/jpeg')throw new \RuntimeException('conflict');
            $paths[$target]=$path;
        }
        sb_webp_check_paths(array_merge(array_keys($paths),array_values($paths)),$id);
        if($batch!==''){
            $root=sb_webp_root();
            if(!$root||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))throw new \RuntimeException('backup');
            $folder=$root.'/'.$batch.'/'.$id;
            if(!is_dir($root)&&!@mkdir($root,0700)&&!is_dir($root))throw new \RuntimeException('backup');
            $guard=sb_webp_backup_lock($root);
            if(!$guard)throw new \RuntimeException('busy');
            foreach([$root.'/'.$batch,$folder] as $dir){
                if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir)))throw new \RuntimeException('backup');
            }
        }
        foreach($paths as $target=>$path){
            $before=hash_file('sha256',$path);
            $result=sb_webp_encode($path,$q);
            $pending[$target]=$result['path'];
            unset($result['path']);
            $result['file']=wp_basename($target);
            $map[wp_basename($path)]=$result;
            $bytes+=filesize($path);$after+=$result['filesize'];
            if($batch!==''){
                $copy=$folder.'/'.basename($path);
                if(file_exists($copy)||is_link($copy)||!copy($path,$copy))throw new \RuntimeException('backup');
                $copies[]=$copy;
                if(!$before||hash_file('sha256',$copy)!==$before)throw new \RuntimeException('backup');
            }
            $renames[$path]=[$target,$before];
        }
        $next=$meta;
        $first=$map[wp_basename($main)];
        $next['file']=preg_replace('/\.jpe?g$/iD','.webp',$relative);
        foreach(['width','height','filesize'] as $k)$next[$k]=$first[$k];
        if(isset($next['image_meta']))$next['image_meta']['orientation']=1;
        if(isset($map[$next['original_image']??'']))$next['original_image']=$map[$next['original_image']]['file'];
        $rewrite=static function($sizes)use($map){
            foreach($sizes as $key=>$size)if(isset($map[$size['file']??'']))$sizes[$key]=$map[$size['file']]+$size;
            return $sizes;
        };
        $next['sizes']=$rewrite($meta['sizes']??[]);
        $oldSizes=$history?$rewrite($history):$history;
        foreach($pending as $target=>$tmp){
            // Same-directory hard links publish the verified bytes without a second copy.
            if(function_exists('link')&&@link($tmp,$target)){
                $created[]=$target;
                continue;
            }
            $out=@fopen($target,'xb');
            if(!$out)throw new \RuntimeException('conflict');
            $created[]=$target;
            try{if(!readfile_to_stream_sb($tmp,$out))throw new \RuntimeException('write');}finally{fclose($out);}
            if(hash_file('sha256',$tmp)!==hash_file('sha256',$target))throw new \RuntimeException('write');
        }
        foreach($renames as $path=>[$target,$before])if(!$before||hash_file('sha256',$path)!==$before)throw new \RuntimeException('changed');
        // Prepare the old links before committing changes to the attachment.
        $urls=get_option('ps_webp_urls',[]);
        $folder=dirname($relative)==='.'?'':dirname($relative).'/';
        foreach($map as $old=>$item)$urls[$folder.$old]=$folder.$item['file'];
        if(!update_post_meta($id,'_wp_attached_file',wp_slash($next['file']),wp_slash($relative)))throw new \RuntimeException('changed');
        $mimeChanged=false;
        try{
            if(!update_post_meta($id,'_wp_attachment_metadata',wp_slash($next),wp_slash($meta)))throw new \RuntimeException('metadata');
            if($history!==$oldSizes&&!update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($oldSizes),wp_slash($history)))throw new \RuntimeException('history');
            if(1!==$wpdb->update($wpdb->posts,['post_mime_type'=>'image/webp'],['ID'=>$id,'post_mime_type'=>'image/jpeg']))throw new \RuntimeException('mime');
            $mimeChanged=true;
            if(!update_option('ps_webp_urls',$urls,false)&&get_option('ps_webp_urls',[])!==$urls)throw new \RuntimeException('links');
            $keepFiles=true;
        }catch(\Throwable $e){
            // Preserve both file sets until all restored references have been verified.
            $keepFiles=true;
            if($mimeChanged&&1!==$wpdb->update($wpdb->posts,['post_mime_type'=>'image/jpeg'],['ID'=>$id,'post_mime_type'=>'image/webp'])){
                clean_post_cache($id);
                throw $e;
            }
            update_post_meta($id,'_wp_attached_file',wp_slash($relative),wp_slash($next['file']));
            update_post_meta($id,'_wp_attachment_metadata',wp_slash($meta),wp_slash($next));
            if($oldSizes!==$history)update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($history),wp_slash($oldSizes));
            clean_post_cache($id);
            if(get_post_meta($id,'_wp_attached_file',true)===$relative
                &&wp_get_attachment_metadata($id,true)===$meta
                &&get_post_meta($id,'_wp_attachment_backup_sizes',true)===$history)$keepFiles=false;
            throw $e;
        }
        clean_post_cache($id);
        $left=0;
        foreach($renames as $path=>[$target,$before]){
            if(hash_file('sha256',$path)===$before)wp_delete_file_from_directory($path,dirname($path));
            if(is_file($path))$left++;
        }
        return ['before'=>$bytes,'after'=>$after,'left'=>$left,'zip'=>$batch?sb_webp_download($batch):''];
    }finally{
        foreach($pending as $tmp)if(is_file($tmp))wp_delete_file($tmp);
        if(!$keepFiles)foreach(array_merge($created,$copies) as $file)wp_delete_file($file);
        if($guard)fclose($guard);
        fclose($handle);wp_delete_file($lock);
    }
}
function readfile_to_stream_sb($tmp,$out){
    $in=fopen($tmp,'rb');
    if(!$in)return false;
    try{return stream_copy_to_stream($in,$out)===filesize($tmp);}finally{fclose($in);}
}

// Keep each request short on slower hosts and retain per-photo rollback and error reporting.
function sb_webp_chunk($ids,$quality,$batch){
    $start=microtime(true);
    $results=[];
    foreach($ids as $id){
        try{
            $results[]=['id'=>$id]+sb_webp_convert($id,$quality,$batch);
        }catch(\Throwable $error){
            $results[]=['id'=>$id,'error'=>$error instanceof \RuntimeException?$error->getMessage():'error'];
        }
        if(microtime(true)-$start>=1.0)break;
    }
    return $results;
}
add_action('wp_ajax_ps_webp',static function(){
    check_ajax_referer('ps_webp','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    $mode=$_POST['mode']??'';
    $token=$_POST['batch']??'';
    $valid=is_string($token)&&preg_match('/^[a-zA-Z0-9]{20}$/D',$token);
    if($mode==='delete_backup'){
        if(!$valid||($_POST['confirm']??'')!=='delete')wp_send_json_error('invalid',400);
        check_ajax_referer('ps_delete_backup_'.$token,'deleteNonce');
        try{sb_webp_delete_backup($token);}
        catch(\Throwable $e){wp_send_json_error($e->getMessage()==='busy'?'busy':'delete',409);}
        wp_send_json_success();
    }
    if($mode==='list'){
        $ids=get_posts(['post_type'=>'attachment','post_mime_type'=>'image/jpeg','post_status'=>'inherit','numberposts'=>-1,'fields'=>'ids','orderby'=>'ID','order'=>'ASC']);
        $items=[];
        // Batch lookups and only load file metadata for permitted attachments.
        foreach(array_chunk($ids,100) as $batch){
            _prime_post_caches($batch,false,false);
            $visible=array_filter($batch,static fn($id)=>current_user_can('edit_post',$id)&&current_user_can('delete_post',$id));
            if(!$visible)continue;
            update_meta_cache('post',$visible);
            foreach($visible as $id)$items[]=['id'=>$id,'name'=>wp_basename((string)get_attached_file($id,true))];
        }
        wp_send_json_success(['items'=>$items,'batch'=>wp_generate_password(20,false),'private'=>(bool)sb_webp_root()]);
    }
    if($mode==='refresh'){
        if($valid)delete_transient('ps_webp_active_'.$token);
        do_action('breeze_clear_all_cache');
        wp_send_json_success(['batch'=>wp_generate_password(20,false)]);
    }
    if($mode==='chunk'){
        $backup=$_POST['backup']??'';
        $ids=$_POST['ids']??'';
        if(($_POST['confirm']??'')!=='replace'||!in_array($backup,['yes','no'],true)||($backup==='yes'&&!$valid)
            ||!is_string($ids)||!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*){0,2}$/D',$ids))wp_send_json_error('invalid',400);
        $q=sb_quality();
        $batch=$backup==='yes'?$token:'';
        if($batch)set_transient('ps_webp_active_'.$batch,1,2*MINUTE_IN_SECONDS);
        $results=sb_webp_chunk(array_map('intval',explode(',',$ids)),$q,$batch);
        wp_send_json_success(['items'=>$results,'row'=>$batch&&!empty($_POST['needRow'])?sb_webp_backup_row($batch):'']);
    }
    $id=absint($_POST['id']??0);
    $q=sb_quality();
    if(!$id||get_post_mime_type($id)!=='image/jpeg'||!current_user_can('edit_post',$id)||get_post_type($id)!=='attachment')wp_send_json_error('protected',409);
    try{
        if($mode==='preview'){
            nocache_headers();
            $file=sb_local_path(get_attached_file($id,true));
            if(!$file)throw new \RuntimeException('missing');
            $sample=sb_webp_encode($file,$q);
            try{
                $data=['quality'=>$q,'id'=>$id,'original'=>wp_get_attachment_url($id),'webp'=>'data:image/webp;base64,'.base64_encode(file_get_contents($sample['path'])),'before'=>filesize($file),'after'=>$sample['filesize'],'width'=>$sample['width'],'height'=>$sample['height']];
            }finally{wp_delete_file($sample['path']);}
            $data['sumBefore']=$data['before'];$data['sumAfter']=$data['after'];$data['files']=1;
            foreach(sb_files($id) as $path=>$kind){
                if($kind==='main'||!preg_match('/\.jpe?g$/iD',$path))continue;
                if(!sb_local_path($path))throw new \RuntimeException('missing');
                $variant=sb_webp_encode($path,$q);
                $data['sumBefore']+=filesize($path);
                $data['sumAfter']+=$variant['filesize'];
                $data['files']++;
                wp_delete_file($variant['path']);
            }
            wp_send_json_success($data);
        }
        if($mode==='convert'&&($_POST['confirm']??'')==='replace'&&in_array($_POST['backup']??'', ['yes','no'],true)){
            $batch=$_POST['backup']==='yes'?($_POST['batch']??''):'';
            if($_POST['backup']==='yes'&&(!$batch||!is_string($batch)))throw new \RuntimeException('backup');
            wp_send_json_success(sb_webp_convert($id,$q,$batch));
        }
    }catch(\Throwable $error){
        wp_send_json_error($error instanceof \RuntimeException?$error->getMessage():'error',409);
    }
    wp_send_json_error('invalid',400);
});


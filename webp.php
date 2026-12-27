<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
require_once __DIR__.'/webp-color.php';
require_once __DIR__.'/webp-repair.php';
require_once __DIR__.'/recovery.php';
require_once __DIR__.'/health.php';
require_once __DIR__.'/photo-editor.php';

// Use a site-specific, unguessable subdirectory. Do not write to the legacy path.
function sb_webp_root(){
    $uploads=wp_upload_dir(null,false);
    if(!empty($uploads['error'])||empty($uploads['basedir']))return false;
    $base=realpath($uploads['basedir']);
    if(!$base||!is_dir($base))return false;
    $dir=$base.'/smartbeaver';
    // The parent also holds publicly served 2880-pixel variants. Never
    // require owner-only permissions there or change an existing directory.
    if(is_link($dir)||!wp_mkdir_p($dir)||!is_dir($dir)||is_link($dir))return false;
    $key=get_option('smartbeaver_vault_key','');
    if($key===''){
        add_option('smartbeaver_vault_key',bin2hex(random_bytes(24)),'',false);
        $key=get_option('smartbeaver_vault_key','');
    }
    if(!is_string($key)||!preg_match('/^[a-f0-9]{48}$/D',$key))return false;
    $vault=$dir.'/private-'.$key;
    if(!sb_webp_private_dir($vault)||!wp_is_writable($vault))return false;
    // Protect both the folder name and its contents from directory listings.
    foreach([
        $dir.'/index.html'=>'<!-- SmartBeaver -->',
        $vault.'/index.html'=>'<!-- Private -->',
        $vault.'/.htaccess'=>"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
        $vault.'/web.config'=>'<configuration><system.webServer><security><authorization><clear/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>'
    ] as $target=>$contents){
        if(is_link($target))return false;
        if(!is_file($target)){
            $stream=sb_exclusive_file($target);
            if(!$stream)return false;
            try{if(!sb_write_bytes($stream,$contents)||!$stream->fflush())return false;}
            finally{sb_webp_close($stream);}
        }
        if(!is_file($target)||is_link($target)||hash_file('sha256',$target)!==hash('sha256',$contents))return false;
    }
    return $vault;
}
function sb_find_backup_root($batch){
    if(!is_string($batch)||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))return false;
    foreach([sb_webp_root(),sb_old_vault()] as $root){
        if($root&&!is_link($root.'/'.$batch)&&is_dir($root.'/'.$batch))return $root;
    }
    return false;
}


function sb_old_vault(){
    if(!get_option('smartbeaver_legacy_install'))return false;
    // Do not sanitize a filesystem path as text. Removing characters could change the directory.
    $doc=filter_var(wp_unslash($_SERVER['DOCUMENT_ROOT']??''),FILTER_CALLBACK,['options'=>__NAMESPACE__.'\\sb_document_root_path']);
    if(!$doc)return false;
    $parent=realpath(defined('SMARTBEAVER_PRIVATE_DIR')?SMARTBEAVER_PRIVATE_DIR:dirname($doc));
    if(!$parent)return false;
    $dir=$parent.'/smartbeaver-'.substr(hash('sha256',ABSPATH.'|'.get_current_blog_id()),0,20);
    if(is_link($dir)||str_starts_with(strtolower(wp_normalize_path($dir)).'/',strtolower(trailingslashit(wp_normalize_path($doc)))))return false;
    return is_dir($dir)?$dir:false;
}
function sb_webp_download($batch){
    return add_query_arg(['action'=>'smartbeaver_ps_webp_zip','batch'=>$batch,'_wpnonce'=>wp_create_nonce('smartbeaver_ps_zip_'.$batch)],admin_url('admin-post.php'));
}
// Keep private copies in a protected uploads subdirectory. Download archives are temporary.
function sb_webp_private_dir($dir){
    if(is_link($dir))return false;
    if(!is_dir($dir)&&!sb_local_files()->mkdir($dir,0700)&&!is_dir($dir))return false;
    if(is_link($dir)||!is_dir($dir))return false;
    if(PHP_OS_FAMILY!=='Windows'){
        clearstatcache(true,$dir);
        $mode=fileperms($dir);
        if($mode===false||($mode&0077)!==0)return false;
    }
    return true;
}
function sb_webp_backup_lock($root,$exclusive=false){
    if($root===sb_old_vault())$root=sb_webp_root();
    if(!$root)return false;
    $path=$root.'/.backups.lock';
    if(is_link($path))return false;
    try{$handle=new \SplFileObject($path,'c');}
    catch(\RuntimeException $error){return false;}
    if($handle->flock(($exclusive?LOCK_EX:LOCK_SH)|LOCK_NB))return $handle;
    sb_webp_close($handle);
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
        if(get_transient('smartbeaver_ps_webp_active_'.$batch))throw new \RuntimeException('busy');
        // Check the entire batch before removing anything. Never follow links or recurse.
        $files=$folders=[];
        foreach(new \FilesystemIterator($dir) as $folder){
            $path=$folder->getPathname();
            if($folder->isLink()||!$folder->isDir()||!preg_match('/^[1-9][0-9]*$/D',$folder->getFilename())
                ||realpath($path)!==realpath($dir).DIRECTORY_SEPARATOR.$folder->getFilename())throw new \RuntimeException('unsafe');
            $folders[]=$path;
            foreach(new \FilesystemIterator($path) as $file){
                if(!preg_match('/\.(?:jpe?g|png)$/iD',$file->getFilename())||!sb_local_path($file->getPathname(),$path))throw new \RuntimeException('unsafe');
                $files[]=$file->getPathname();
            }
        }
        foreach($files as $file){
            if(!sb_local_path($file,$dir)||!wp_delete_file_from_directory($file,dirname($file))||file_exists($file))throw new \RuntimeException('delete');
        }
        $folders[]=$dir;
        foreach($folders as $folder){
            if(!sb_remove_empty_dir($folder))throw new \RuntimeException('delete');
            if($folder!==$dir)delete_option(sb_restore_key($batch,(int)wp_basename($folder)));
        }
        delete_option('smartbeaver_sb_restore_batch_'.$batch);
        sb_health_recent($batch);
    }finally{sb_webp_close($guard);}
}
function sb_webp_backup_row($batch){
    $root=sb_find_backup_root($batch);
    if(!$root||!is_string($batch)||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))return '';
    $dir=$root.'/'.$batch;
    if(is_link($dir)||!is_dir($dir)||!glob($dir.'/*/*'))return '';
    $label=wp_date('d.m.Y H:i',filemtime($dir)).' · '.substr($batch,-6);
    return '<p class="sb-backup" data-batch="'.esc_attr($batch).'"><a href="'.esc_url(sb_webp_download($batch)).'">'.
        sb_i('Bildsicherung herunterladen','Download image backup',__('Download image backup','smartbeaver')).' · '.esc_html($label).' · ZIP</a>'.
        (get_option('smartbeaver_sb_restore_batch_'.$batch,false)?'<button type="button" class="button" data-restore-batch="'.esc_attr($batch).'">'.esc_html(sb_i('Wiederherstellen','Restore',__('Restore','smartbeaver'))).'</button>':'').
        ($root===sb_old_vault()?'':'<button type="button" class="button-link-delete" data-delete-backup="'.esc_attr(wp_create_nonce('smartbeaver_ps_delete_backup_'.$batch)).
        '" aria-label="'.esc_attr(sb_i('Sicherung löschen','Delete backup',__('Delete backup','smartbeaver')).' · '.$label).'">'.sb_i('Löschen','Delete',__('Delete','smartbeaver')).'</button>').'</p>';
}
function sb_webp_archive($tmp,$dir,$files){
    if(class_exists('ZipArchive')){
        $zip=new \ZipArchive();
        if($zip->open($tmp,\ZipArchive::OVERWRITE|\ZipArchive::CREATE)!==true)return false;
        foreach($files as $file){
            if(!$zip->addFile($file,wp_basename(dirname($file)).'/'.wp_basename($file))){
                $zip->close();
                return false;
            }
        }
        return $zip->close();
    }
    require_once ABSPATH.'wp-admin/includes/class-pclzip.php';
    $zip=new \PclZip($tmp);
    $entries=$zip->create($files,PCLZIP_OPT_REMOVE_PATH,$dir,PCLZIP_OPT_NO_COMPRESSION);
    return is_array($entries)&&count($entries)===count($files);
}
add_action('admin_post_smartbeaver_ps_webp_zip',static function(){
    $batch=sanitize_text_field(wp_unslash($_GET['batch']??''));
    if(!current_user_can('manage_options')||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))wp_die('403');
    check_admin_referer('smartbeaver_ps_zip_'.$batch);
    $root=sb_find_backup_root($batch);
    if(!$root||is_link($root.'/'.$batch)||!is_dir($root.'/'.$batch))wp_die('404');
    $guard=sb_webp_backup_lock($root);
    if(!$guard)wp_die(esc_html(sb_i('Sicherung in Benutzung.','Backup in use.',__('Backup in use.','smartbeaver'))));
    $dir=$root.'/'.$batch;
    $files=[];
    foreach(glob($dir.'/*/*')?:[] as $file){
        if(!is_link(dirname($file))&&sb_local_path($file,$dir)&&preg_match('/\.(?:jpe?g|png)$/iD',$file))$files[]=$file;
    }
    if(!$files){sb_webp_close($guard);wp_die('404');}
    $root=sb_webp_root();
    if(!$root){sb_webp_close($guard);wp_die('ZIP');}
    $tmp=tempnam($root,'zip');
    if(!$tmp||!sb_local_path($tmp,$root)){
        if($tmp)wp_delete_file($tmp);
        sb_webp_close($guard);
        wp_die('ZIP');
    }
    // Report archive errors only after finally has removed the temporary file and released the lock.
    try{
        $ready=sb_webp_archive($tmp,$dir,$files);
        if($ready){
            nocache_headers();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="SmartBeaver-'.$batch.'.zip"');
            $archive=new \SplFileObject($tmp,'rb');
            try{$ready=$archive->fpassthru()===$archive->getSize();}
            finally{unset($archive);}
        }
    }catch(\Throwable $error){
        $ready=false;
    }finally{
        wp_delete_file($tmp);
        sb_webp_close($guard);
    }
    if(!$ready)wp_die('ZIP');
    exit;
});
function sb_webp_panel(){
    $root=sb_webp_root();
    $ready=wp_image_editor_supports(['mime_type'=>'image/webp']);
    ?>
    <section id="sb-webp" data-action="smartbeaver_ps_webp" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_webp')); ?>"<?php if(sb_admin_query_flag('jpeg_scan'))echo ' data-autoscan="1"'; ?>>
    <h3><?php echo esc_html(sb_i('JPEG und PNG in WebP umwandeln','Convert JPEG and PNG to WebP',__('Convert JPEG and PNG to WebP','smartbeaver'))); ?></h3>
    <p><?php echo esc_html(sb_i('Mit farbfähigem Imagick rechnet SmartBeaver eingebettete RGB- und CMYK-Farbprofile in sRGB um. Mit GD bleiben eingebettete RGB-Profile erhalten. CMYK-Dateien ohne nutzbares Profil bleiben als JPEG erhalten.','With color-managed Imagick, SmartBeaver converts embedded RGB and CMYK profiles to sRGB. With GD, embedded RGB profiles are preserved. CMYK files without a usable profile stay as JPEGs.',__('With color-managed Imagick, SmartBeaver converts embedded RGB and CMYK profiles to sRGB. With GD, embedded RGB profiles are preserved. CMYK files without a usable profile stay as JPEGs.','smartbeaver'))); ?></p>
    <p><?php echo esc_html(sb_i('WebP kann die Dateigröße deiner Fotos verringern. Vergleiche zuerst ein Bild und entscheide dann, welche Bilder du ersetzen möchtest.','WebP can make your photo files smaller. Compare one image first, then choose which images to replace.',__('WebP can make your photo files smaller. Compare one image first, then choose which images to replace.','smartbeaver'))); ?></p>
    <?php if($ready): ?>
    <div class="sb-webp-step">
        <h4><?php echo esc_html(sb_i('1. JPEG und PNG suchen','1. Find JPEG and PNG images',__('1. Find JPEG and PNG images','smartbeaver'))); ?></h4>
        <p><?php echo esc_html(sb_i('Die Suche prüft deine Mediathek und ändert keine Dateien.','The scan checks your media library without changing files.',__('The scan checks your media library without changing files.','smartbeaver'))); ?></p>
        <button type="button" class="button button-primary" data-scan><?php echo esc_html(sb_i('Mediathek nach JPEG und PNG durchsuchen','Scan media library for JPEG and PNG images',__('Scan media library for JPEG and PNG images','smartbeaver'))); ?></button>
        <button type="button" class="button" data-webp-resume="<?php echo esc_attr(get_current_blog_id().'-'.get_current_user_id().'-'.substr(md5(home_url('/')),0,10)); ?>" hidden></button>
    </div>
    <p role="status" aria-live="polite" data-progress></p>
    <div data-review hidden>
        <div class="sb-review-filter" role="group" aria-label="<?php echo esc_attr(sb_i('Hinweise filtern','Filter issues',__('Filter issues','smartbeaver'))); ?>">
            <button type="button" class="button" data-filter="all" aria-pressed="true"></button>
            <button type="button" class="button" data-filter="repair" aria-pressed="false"></button>
            <button type="button" class="button" data-filter="manual" aria-pressed="false"></button>
        </div>
        <details data-scan-issues hidden><summary></summary><ul></ul></details>
        <details data-errors hidden><summary></summary><ul></ul></details>
    </div>
    <div class="sb-webp-step" data-results hidden>
    <h4><?php echo esc_html(sb_i('2. Bildqualität und Vergleich','2. Image quality and comparison',__('2. Image quality and comparison','smartbeaver'))); ?></h4>
    <div class="sb-tools" data-compare>
        <label><?php echo esc_html(sb_i('Bild auswählen','Choose an image',__('Choose an image','smartbeaver'))); ?> <select data-photo disabled></select></label>
        <button type="button" class="button" data-sample disabled><?php echo esc_html(sb_i('Original und WebP vergleichen','Compare original and WebP',__('Compare original and WebP','smartbeaver'))); ?></button>
    </div>
    <details class="sb-webp-quality"><summary><?php echo esc_html(sb_i('Bildqualität anpassen','Adjust image quality',__('Adjust image quality','smartbeaver'))); ?></summary>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('smartbeaver_ps_webp_settings'); ?>
    <input type="hidden" name="action" value="smartbeaver_ps_webp_settings">
    <label><strong><?php echo esc_html(sb_i('WebP-Qualität','WebP quality',__('WebP quality','smartbeaver'))); ?> <output></output></strong>
    <input type="range" min="1" max="100" name="quality" value="<?php echo (int)get_option('smartbeaver_ps_webp_quality',82); ?>"></label>
    <small><?php echo esc_html(sb_i('82 ist ein guter Ausgangspunkt. Höhere Werte erhalten mehr Details und können größere Dateien ergeben.','82 is a good starting point. Higher values retain more detail and can produce larger files.',__('82 is a good starting point. Higher values retain more detail and can produce larger files.','smartbeaver'))); ?></small>
    <button class="button" type="submit"><?php echo esc_html(sb_i('Als Standard speichern','Save as default',__('Save as default','smartbeaver'))); ?></button>
    </form>
    </details>
    <div data-preview></div>
    </div>
    <div class="sb-webp-step" data-conversion hidden>
        <p><label><input type="checkbox" data-smaller checked> <?php echo esc_html(sb_i('Nur umwandeln, wenn die WebP-Dateien des Bildes zusammen kleiner sind','Convert only when the combined WebP files are smaller',__('Convert only when the combined WebP files are smaller','smartbeaver'))); ?></label></p>
        <h4><?php echo esc_html(sb_i('3. In WebP umwandeln','3. Convert to WebP',__('3. Convert to WebP','smartbeaver'))); ?></h4>
        <p><?php echo esc_html(sb_i('SmartBeaver erstellt WebP-Kopien mit neuen Adressen. Die Medien-ID bleibt erhalten. Frühere Dateien bleiben öffentlich erreichbar und benötigen zusätzlichen Speicherplatz. Die private Sicherung ermöglicht das automatische Zurücksetzen.','SmartBeaver creates WebP copies at new URLs and keeps the media ID. Earlier files stay public and use extra storage. A private backup enables automatic rollback.',__('SmartBeaver creates WebP copies at new URLs and keeps the media ID. Earlier files stay public and use extra storage. A private backup enables automatic rollback.','smartbeaver'))); ?></p>
        <p class="description"><?php echo esc_html(sb_i('Bei Nginx oder einem CDN vor der Sicherung den direkten Webzugriff auf uploads/smartbeaver/private-* sperren und diese Ordner von der CDN-Synchronisierung ausschließen.','Before backing up on Nginx or with a CDN, block direct access to uploads/smartbeaver/private-* and exclude these directories from CDN synchronization.',__('Before backing up on Nginx or with a CDN, block direct access to uploads/smartbeaver/private-* and exclude these directories from CDN synchronization.','smartbeaver'))); ?></p>
        <p><label><input type="checkbox" data-backup checked> <?php echo esc_html(sb_i('Originale sichern','Back up original files',__('Back up original files','smartbeaver'))); ?></label>
        <br><small><?php echo esc_html(sb_i('Die Sicherung steht danach hier als ZIP zum Download bereit.','The backup appears here as a downloadable ZIP.',__('The backup appears here as a downloadable ZIP.','smartbeaver'))); ?></small></p>
        <?php if(!$root): ?><p><?php echo esc_html(sb_i('Der Server stellt keinen privaten Sicherungsordner bereit. Mit aktivierter Sicherung wird nichts ersetzt.','The server has no private backup folder. Conversion is unavailable while backup is enabled.',__('The server has no private backup folder. Conversion is unavailable while backup is enabled.','smartbeaver'))); ?></p><?php endif; ?>
        <div class="sb-tools">
            <button type="button" class="button button-primary" data-single disabled><?php echo esc_html(sb_i('Ausgewähltes Bild ersetzen','Replace selected image',__('Replace selected image','smartbeaver'))); ?></button>
            <button type="button" class="button" data-run disabled><?php echo esc_html(sb_i('Alle gefundenen Bilder ersetzen','Replace all found images',__('Replace all found images','smartbeaver'))); ?></button>
        </div>
        <div class="sb-repair-offer" data-repair-offer hidden>
            <strong><?php echo esc_html(sb_i('Übersprungene Bilder reparieren','Repair skipped images',__('Repair skipped images','smartbeaver'))); ?></strong>
            <p><?php echo esc_html(sb_i('Die Liste zeigt den Vorschlag für jedes Bild. Du kannst einzeln starten oder alle vorgeschlagenen Reparaturen bestätigen. SmartBeaver prüft jedes Bild erneut und versucht die Umwandlung einmal. Die oben gewählte Sicherung gilt auch dafür.','Review each proposal in the list. Start one repair or confirm all proposed repairs. SmartBeaver rechecks each image and attempts conversion once using your backup choice above.',__('Review each proposal in the list. Start one repair or confirm all proposed repairs. SmartBeaver rechecks each image and attempts conversion once using your backup choice above.','smartbeaver'))); ?></p>
            <button type="button" class="button" data-repair-all disabled></button>
        </div>
    </div>
    <div class="sb-webp-progress" data-conversion-progress hidden>
        <progress value="0" max="1" aria-label="<?php echo esc_attr(sb_i('Fortschritt der WebP-Umwandlung','WebP conversion progress',__('WebP conversion progress','smartbeaver'))); ?>"></progress>
        <p data-conversion-count></p>
        <p role="status" data-conversion-status></p>
        <button type="button" class="button" data-stop hidden><?php echo esc_html(sb_i('Anhalten','Stop',__('Stop','smartbeaver'))); ?></button>
    </div>
    <?php else: ?><p><?php echo esc_html(sb_i('Auf diesem Server fehlt die WebP-Unterstützung.','This server lacks WebP support.',__('This server lacks WebP support.','smartbeaver'))); ?></p><?php endif; ?>
    <div data-downloads>
    <?php foreach([$root,sb_old_vault()] as $location)if($location)foreach(glob($location.'/*',GLOB_ONLYDIR)?:[] as $dir)echo wp_kses(sb_webp_backup_row(basename($dir)),[
        'p'=>['class'=>true,'data-batch'=>true], 'a'=>['href'=>true],
        'button'=>['type'=>true,'class'=>true,'data-delete-backup'=>true,'data-restore-batch'=>true,'aria-label'=>true],
    ]); ?>
    </div><div role="status" data-backup-status></div></section>
    <?php
}
function sb_quality($value){
    $q=filter_var($value,FILTER_VALIDATE_INT);
    if(!$q||$q<1||$q>100)wp_die('1–100');
    return $q;
}
add_action('admin_post_smartbeaver_ps_webp_settings',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('smartbeaver_ps_webp_settings');
    update_option('smartbeaver_ps_webp_quality',sb_quality(sanitize_text_field(wp_unslash($_POST['quality']??''))),false);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&quality_saved=1#optimize'));
});
function sb_imagick_webp(){
    return class_exists('Imagick')&&(method_exists('Imagick','autoOrient')||method_exists('Imagick','autoOrientImage'))
        &&(bool)\Imagick::queryFormats('WEBP');
}
function sb_webp_encode($path,$q,$max_height=0,$mime='image/jpeg',$effort=null){
    $icc=$mime==='image/jpeg'?sb_jpeg_icc($path):'';
    if($mime==='image/png'&&sb_png_animated($path))throw new \RuntimeException('animated');
    $jpeg=wp_getimagesize($path);
    $cmyk=($jpeg['channels']??0)===4;
    if($cmyk&&$icc==='')throw new \RuntimeException('color_profile');
    if(sb_imagick_webp()){
        $tmp=sb_media_base().'/smartbeaver-'.wp_generate_password(24,false).'.webp';
        $im=new \Imagick();
        try{
            $im->readImage($path);
            if($mime==='image/png'){
                if($im->getNumberImages()!==1)throw new \RuntimeException('animated');
                if($im->getImageProfiles('icc',false))$icc=$im->getImageProfile('icc');
            }
            if($icc!==''){
                $srgb=file_get_contents(__DIR__.'/sRGB-v2-magic.icc');
                if(!$srgb)throw new \RuntimeException('color_profile');
                if(!$im->getImageProfiles('icc',false)&&!$im->profileImage('icc',$icc)){
                    throw new \RuntimeException('color_profile');
                }
                if(!$im->profileImage('icc',$srgb))throw new \RuntimeException('color_profile');
            }
            if(method_exists($im,'autoOrient'))$im->autoOrient();
            else $im->autoOrientImage();
            $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
            if($max_height&&$im->getImageHeight()>$max_height
                &&!$im->resizeImage(0,$max_height,\Imagick::FILTER_LANCZOS,1)){
                throw new \RuntimeException('resize');
            }
            foreach(['exif','xmp','iptc'] as $profile)if($im->getImageProfiles($profile,false))$im->removeImageProfile($profile);
            $im->setOption('webp:method',(string)($effort??($max_height?3:4)));
            $im->setOption('webp:thread-level','1');
            $im->setImageFormat('webp');
            // Set both the encoder default and the current frame quality.
            if(!$im->setCompressionQuality($q)||!$im->setImageCompressionQuality($q))throw new \RuntimeException('quality');
            $im->setOption('webp:quality',(string)$q);
            $im->setOption('webp:lossless',$q===100?'true':'false');
            if(!$im->writeImage($tmp))throw new \RuntimeException('encode');
            $size=wp_getimagesize($tmp);
            if(!$size||$size['mime']!=='image/webp'||$size[0]!==$im->getImageWidth()||$size[1]!==$im->getImageHeight())throw new \RuntimeException('encode');
            if($mime==='image/png')sb_check_transparency($path,$tmp,$mime,'image/webp');
            if($icc!==''){
                $header=file_get_contents($tmp,false,null,30,8+strlen($srgb));
                if($header!=='ICCP'.pack('V',strlen($srgb)).$srgb){
                    throw new \RuntimeException('color_profile');
                }
            }
            return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp,'color'=>$icc!==''?'srgb':'untagged'];
        }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);}
        finally{$im->clear();}
    }
    // GD can preserve RGB values but cannot convert ICC profiles.
    if($mime==='image/png')$icc=sb_png_profile($path);
    if(!in_array($mime,['image/jpeg','image/png'],true)||$cmyk||($icc!==''&&substr($icc,16,4)!=='RGB '))throw new \RuntimeException('color_profile');
    $prefer_gd=static fn($editors)=>array_values(array_unique(array_merge(['WP_Image_Editor_GD'],$editors)));
    if(function_exists('imagewebp'))add_filter('wp_image_editors',$prefer_gd,999);
    try{
        $editor=wp_get_image_editor($path,['mime_type'=>$mime,'output_mime_type'=>'image/webp']);
    }finally{remove_filter('wp_image_editors',$prefer_gd,999);}
    if(is_wp_error($editor))throw new \RuntimeException('editor');
    if($mime==='image/png')sb_expand_palette($editor,$path);
    if($mime==='image/jpeg'&&is_wp_error($editor->maybe_exif_rotate()))throw new \RuntimeException('rotation');
    if($max_height&&$editor->get_size()['height']>$max_height
        &&is_wp_error($editor->resize(null,$max_height,false)))throw new \RuntimeException('resize');
    $dim=$editor->get_size();
    if(is_wp_error($editor->set_quality($q)))throw new \RuntimeException('quality');
    $tmp=sb_media_base().'/smartbeaver-'.wp_generate_password(24,false).'.webp';
    $filter=static fn($quality,$mime)=>$mime==='image/webp'?$q:$quality;
    add_filter('wp_editor_set_quality',$filter,999,2);
    add_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX,3);
    try{
        $result=$editor->save($tmp,'image/webp');
        unset($editor);
        $size=is_file($tmp)?wp_getimagesize($tmp):false;
        if(is_wp_error($result)||!$size||$size['mime']!=='image/webp'||$size[0]!==$dim['width']||$size[1]!==$dim['height'])throw new \RuntimeException('encode');
        if($mime==='image/png')sb_check_transparency($path,$tmp,$mime,'image/webp');
        if($icc!==''){
            $profiled=sb_webp_rgb_copy($tmp,$icc,$size);
            wp_delete_file($tmp);
            $tmp=$profiled;
        }
        return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp,'color'=>$icc!==''?'preserved':'untagged'];
    }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);throw $e;}
    finally{
        remove_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX);
        remove_filter('wp_editor_set_quality',$filter,999);
    }
}
function sb_conversion_mime($path){
    return preg_match('/\.png$/iD',$path)?'image/png':'image/jpeg';
}
function sb_webp_target($path,$id){
    $stem=preg_replace('/\.(?:jpe?g|png)$/iD','',wp_basename($path));
    // Leave room for generated thumbnails. Avoid ambiguous URL and query characters.
    // Keep the WordPress size suffix separate so responsive lookups can
    // still recover an attachment from the URL of a resized copy.
    $base=preg_replace('/(?:-scaled)?(?:-\d{1,6}x\d{1,6})?$/D','',$stem);
    if(strlen($base)>180||$base===''||$base[0]==='.'||preg_match('/[^\p{L}\p{M}\p{N}_.-]/u',$base)!==0){
        $stem='sb-'.(int)$id.'-'.substr(hash('sha256',$base),0,20).substr($stem,strlen($base));
    }
    return wp_normalize_path(dirname($path)).'/'.$stem.'.webp';
}
function sb_webp_check_paths($paths,$id){
    // LIKE also matches substrings and unrelated months. Verify actual paths,
    // including references to targets that have not yet been created.
    $key=static fn($path)=>strtolower(wp_normalize_path(realpath($path)?:$path));
    $wanted=array_fill_keys(array_map($key,$paths),true);
    foreach(array_chunk(array_unique(array_map('wp_basename',$paths)),32) as $names){
        $cursor=0;
        do{
            $hits=sb_storage()->mediaOwners($names,$id,$cursor);
            if(!$hits)break;
            update_meta_cache('post',$hits);
            foreach($hits as $other){
                $cursor=(int)$other;
                $record=sb_media_record($cursor);
                foreach($record['files'] as $path=>$kind){
                    if(isset($wanted[$key($path)]))throw new \RuntimeException('shared');
                }
                if($record['unknownPaths']||!sb_webp_unique_meta($cursor))throw new \RuntimeException('ambiguous');
            }
        }while(count($hits)===100);
    }
}
function sb_webp_unique_meta($id){
    foreach(['_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes'] as $field){
        if(count(get_post_meta($id,$field,false))>1)return false;
    }
    return true;
}
// Use the same read-only preflight for inventory, preview and conversion.
function sb_webp_problem($id,$record,&$file=null){
    if(!sb_webp_unique_meta($id))return 'ambiguous';
    if($record['issues'])return 'metadata';
    if(get_post_mime_type($id)!==sb_conversion_mime($record['main'])||!preg_match('/\.(?:jpe?g|png)$/iD',$record['main']))return 'invalid_jpeg';
    foreach($record['files'] as $path=>$kind){
        $file=wp_basename($path);
        $local=sb_local_path($path);
        if(!$local||!sb_media_readable($local)||!@filesize($local))return $kind==='main'?'missing':'variant';
        if(!preg_match('/\.(?:jpe?g|png)$/iD',$path))continue;
        $size=wp_getimagesize($local);
        if(($size['mime']??'')!==sb_conversion_mime($path))return 'invalid_jpeg';
        if($size['mime']==='image/png'&&sb_png_animated($local))return 'animated';
        $entries=$kind==='main'?[$record['meta']]:[];
        foreach($record['aliases'][wp_basename($path)]??[] as $alias)$entries[]=$record['meta']['sizes'][$alias];
        foreach($entries as $entry){
            if((int)$entry['width']!==$size[0]||(int)$entry['height']!==$size[1])return 'dimensions';
        }
    }
    $file='';
    return '';
}
// Public versions are complete attachment families. Never publish over
// originals, private backup files or a different attachment's directory.
function sb_media_base(): string {
    $uploads=wp_get_upload_dir();
    if(!empty($uploads['error'])||empty($uploads['basedir']))throw new \RuntimeException('write');
    $dir=untrailingslashit(wp_normalize_path($uploads['basedir']));
    foreach(['smartbeaver','media'] as $name){
        $dir.='/'.$name;
        if(is_link($dir)||(!is_dir($dir)&&!wp_mkdir_p($dir))||is_link($dir))throw new \RuntimeException('write');
    }
    return $dir;
}
function sb_media_new_dir($id): array {
    $name=absint($id).'-'.bin2hex(random_bytes(12));
    $dir=sb_media_base().'/'.$name;
    if(file_exists($dir)||is_link($dir)||!wp_mkdir_p($dir)||is_link($dir))throw new \RuntimeException('write');
    return [$dir,'smartbeaver/media/'.$name.'/'];
}
function sb_media_version($path,$id=0): bool {
    return is_string($path)&&preg_match('~^smartbeaver/media/([1-9][0-9]*)-[a-f0-9]{24}/[^/]+$~D',$path,$matches)
        &&(!$id||(int)$matches[1]===(int)$id)&&sb_media_filename(wp_basename($path));
}
function sb_media_family($meta,$history): array {
    $files=[wp_basename($meta['file'])];
    if(!empty($meta['original_image']))$files[]=$meta['original_image'];
    foreach([$meta['sizes']??[],$history?:[]] as $set){
        if(!is_array($set))throw new \RuntimeException('metadata');
        foreach($set as $entry)$files[]=$entry['file']??'';
    }
    foreach($files as $name){
        if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/iD',$name))throw new \RuntimeException('metadata');
    }
    return array_unique($files);
}
function sb_media_lock($id): string {
    return sb_media_base().'/smartbeaver-'.absint($id).'.lock';
}


// Publish a fully staged attachment family. A null destination protects a retained WP edit backup.
function sb_media_commit($id,$mime,$output,$relative,$meta,$history,$next,$oldSizes,$pending,$renames,$missing,$map,$batch,&$created,&$keepFiles){
    [$directory,$prefix]=sb_media_new_dir($id);
    $prior=dirname(get_attached_file($id,true));
    $targets=[];
    foreach($pending as $path=>$source){
        $name=wp_basename($path);
        if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png|webp|avif)$/iD',$name))throw new \RuntimeException('metadata');
        $targets[$directory.'/'.$name]=$source;
    }
    // A native crop history and any unconverted sizes must stay usable
    // relative to the new attachment. Do not hard-link editable originals.
    foreach(sb_media_family($next,$oldSizes) as $name){
        $target=$directory.'/'.$name;
        if(isset($targets[$target]))continue;
        $source=sb_local_path($prior.'/'.$name);
        if(!$source)throw new \RuntimeException('changed');
        $targets[$target]=$source;
    }
    $pending=$targets;
    $next['file']=$prefix.wp_basename($next['file']);
    foreach($pending as $target=>$tmp){

        $out=sb_exclusive_file($target);
        if(!$out)throw new \RuntimeException(file_exists($target)?'conflict':'write');
        $created[]=$target;
        try{if(!readfile_to_stream_sb($tmp,$out))throw new \RuntimeException('write');}finally{sb_webp_close($out);}
        if(hash_file('sha256',$tmp)!==hash_file('sha256',$target))throw new \RuntimeException('write');
    }
    foreach($renames as $path=>[$target,$before])if(!$before||hash_file('sha256',$path)!==$before)throw new \RuntimeException('changed');
    clearstatcache();
    foreach($missing as $path=>$dims)if(file_exists($path)||is_link($path))throw new \RuntimeException('changed');
    clean_post_cache($id);
    $old=['path'=>$relative,'meta'=>$meta,'history'=>$history,'mime'=>$mime];
    $expected=['path'=>$next['file'],'meta'=>$next,'history'=>$oldSizes,'mime'=>$output];
    if(!sb_webp_unique_meta($id)||sb_restore_state($id)!==$old)throw new \RuntimeException('changed');
    sb_webp_check_paths(array_merge(array_keys($pending),array_keys($renames),array_keys($missing)),$id);
    // Prepare the old links before committing changes to the attachment.
    $urls=get_option('smartbeaver_ps_webp_urls',[]);
    if(!is_array($urls))throw new \RuntimeException('links');
    $oldUrls=$urls;
    $folder=dirname($relative)==='.'?'':dirname($relative).'/';
    foreach($map as $name=>$item)$urls[$folder.$name]=$prefix.$item['file'];
    // Core unslashes the new value only. The previous value is compared
    // as stored, including quotes in filenames, captions and EXIF fields.
    if(!update_post_meta($id,'_wp_attached_file',wp_slash($next['file']),$relative))throw new \RuntimeException('changed');
    $mimeChanged=false;$recorded=false;
    try{
        if(!update_post_meta($id,'_wp_attachment_metadata',wp_slash($next),$meta))throw new \RuntimeException('metadata');
        if($history!==$oldSizes&&!update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($oldSizes),$history))throw new \RuntimeException('history');
        if($mime!==$output&&!sb_change_media_mime($id,$mime,$output))throw new \RuntimeException('mime');
        $mimeChanged=$mime!==$output;
        if(!$mimeChanged)clean_post_cache($id);
        if(sb_restore_state($id)!==$expected||!sb_media_complete($id))throw new \RuntimeException('metadata');
        if($batch!==''){
            sb_restore_record($batch,$id,$old,$expected,$renames,$created,$map,$oldUrls);
            $recorded=true;
            update_option('smartbeaver_sb_restore_batch_'.$batch,1,false);
        }
        if(!update_option('smartbeaver_ps_webp_urls',$urls,false)&&get_option('smartbeaver_ps_webp_urls',[])!==$urls)throw new \RuntimeException('links');
        $keepFiles=true;
    }catch(\Throwable $e){
        // Preserve both file sets until all restored references have been verified.
        if($recorded)delete_option(sb_restore_key($batch,$id));
        $keepFiles=true;
        if($mimeChanged&&!sb_change_media_mime($id,$output,$mime)){
            clean_post_cache($id);
            throw $e;
        }
        update_post_meta($id,'_wp_attached_file',wp_slash($relative),$next['file']);
        update_post_meta($id,'_wp_attachment_metadata',wp_slash($meta),$next);
        if($oldSizes!==$history){
            if($history==='')delete_post_meta($id,'_wp_attachment_backup_sizes',$oldSizes);
            else update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($history),$oldSizes);
        }
        clean_post_cache($id);
        if(get_post_meta($id,'_wp_attached_file',true)===$relative
            &&wp_get_attachment_metadata($id,true)===$meta
            &&get_post_meta($id,'_wp_attachment_backup_sizes',true)===$history)$keepFiles=false;
        throw $e;
    }
    clean_post_cache($id);
    // Previous public URLs and original bytes remain valid.
    return ['left'=>0,'leftBytes'=>0,'retained'=>true];
}
function sb_webp_convert($id,$q,$batch,$ticket='',$smaller=false){
    $mime=get_post_mime_type($id);
    if(!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id)||get_post_type($id)!=='attachment'||!in_array($mime,['image/jpeg','image/png'],true)||get_post_status($id)==='trash')throw new \RuntimeException('protected');
    if($ticket!==''&&get_post_field('post_status',$id,'raw')!=='inherit')throw new \RuntimeException('protected');
    $record=sb_media_record($id);
    if($ticket===''){
        $problem=sb_webp_problem($id,$record);
        if($problem)throw new \RuntimeException(esc_html($problem));
    }elseif(!$record['main'])throw new \RuntimeException('changed');
    $main=$record['main'];
    $meta=$record['meta'];
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    $relative=get_post_meta($id,'_wp_attached_file',true);
    if(!$meta||!$main||!$relative||$relative!==($meta['file']??'')||!sb_local_path($main)||!preg_match('/\.(?:jpe?g|png)$/iD',$main))throw new \RuntimeException('metadata');
    $sources=$record['files'];
    $pending=$created=$renames=$map=$copies=[];
    $bytes=$after=0;
    $lock=sb_media_lock($id);
    $handle=sb_exclusive_file($lock);
    if(!$handle)throw new \RuntimeException('busy');
    $keepFiles=false;
    $guard=null;
    try{
        sb_optimizer_hold($id);
        // Find conflicts before spending time encoding any of the image sizes.
        $paths=$missing=[];
        if($ticket!==''){
            $plan=sb_webp_repair_plan($id,$record);
            if(!$plan||!hash_equals($plan['ticket'],$ticket))throw new \RuntimeException('changed');
            $paths=$plan['targets'];
            $missing=$plan['missing'];
        }else{
            foreach($sources as $path=>$role){
                if(!preg_match('/\.(?:jpe?g|png)$/iD',$path))continue;
                $target=sb_webp_target($path,$id);
                if(!sb_local_path($path)||(wp_getimagesize($path)['mime']??'')!==sb_conversion_mime($path))throw new \RuntimeException('invalid_jpeg');
                if(file_exists($target)||is_link($target)||isset($paths[$target]))throw new \RuntimeException('conflict');
                $paths[$target]=$path;
            }
            sb_webp_check_paths(array_merge(array_keys($paths),array_values($paths)),$id);
        }
        if($batch!==''){
            $root=sb_webp_root();
            if(!$root||!preg_match('/^[a-zA-Z0-9]{20}$/D',$batch))throw new \RuntimeException('backup');
            $folder=$root.'/'.$batch.'/'.$id;
            if(!sb_webp_private_dir($root))throw new \RuntimeException('backup');
            $guard=sb_webp_backup_lock($root);
            if(!$guard)throw new \RuntimeException('busy');
            foreach([$root.'/'.$batch,$folder] as $dir){
                if(!sb_webp_private_dir($dir))throw new \RuntimeException('backup');
            }
        }
        foreach($paths as $target=>$path){
            // Create a missing preview directly as WebP. No temporary JPEG or
            // intermediate metadata update can outlive a failed conversion.
            $rebuild=$missing[$path]??null;
            $before=$rebuild?null:($plan['hashes'][$path]??hash_file('sha256',$path));
            $result=$rebuild?sb_care_encode($main,$q,$rebuild[1]):sb_care_encode($path,$q);
            $pending[$target]=$result['path'];
            if($rebuild&&[$result['width'],$result['height']]!==$rebuild)throw new \RuntimeException('resize');
            unset($result['path']);
            $result['file']=wp_basename($target);
            $map[wp_basename($path)]=$result;
            $after+=$result['filesize'];
            if($rebuild)continue;
            $bytes+=filesize($path);
            if($batch!==''){
                $copy=$folder.'/'.wp_basename($path);
                sb_care_copy($path,$copy,$before);
                $copies[]=$copy;
                if(!$before||hash_file('sha256',$copy)!==$before)throw new \RuntimeException('backup');
            }
            $renames[$path]=[$target,$before];
        }
        if($smaller&&$after>=$bytes)return ['kept'=>true,'before'=>$bytes,'after'=>$bytes,'candidate'=>$after,'left'=>0];
        $next=$meta;
        $first=$map[wp_basename($main)];
        $folder=dirname($relative)==='.'?'':dirname($relative).'/';
        $next['file']=$folder.$first['file'];
        foreach(['width','height','filesize'] as $k)$next[$k]=$first[$k];
        if(is_array($next['image_meta']??null))$next['image_meta']['orientation']=1;
        if(isset($map[$next['original_image']??'']))$next['original_image']=$map[$next['original_image']]['file'];
        $rewrite=static function($sizes)use($map){
            foreach($sizes as $key=>$size)if(isset($map[$size['file']??'']))$sizes[$key]=$map[$size['file']]+$size;
            return $sizes;
        };
        $next['sizes']=$rewrite($meta['sizes']??[]);
        $oldSizes=$history?$rewrite($history):$history;
        $out=sb_media_commit($id,$mime,'image/webp',$relative,$meta,$history,$next,$oldSizes,$pending,$renames,$missing,$map,$batch,$created,$keepFiles);
        sb_optimizer_hold($id);
        return $out+['before'=>$bytes,'after'=>$after,'zip'=>$batch?sb_webp_download($batch):'','repaired'=>$ticket!==''];
    }finally{
        foreach($pending as $tmp)if(is_file($tmp))wp_delete_file($tmp);
        if(!$keepFiles)foreach(array_merge($created,$copies) as $file)wp_delete_file($file);
        if($guard)sb_webp_close($guard);
        sb_webp_close($handle);wp_delete_file($lock);
    }
}

// Keep each request short on slower hosts and retain per-photo rollback and error reporting.
function sb_webp_chunk($ids,$quality,$batch,$ticket='',$smaller=false){
    $start=microtime(true);
    $results=[];
    foreach($ids as $id){
        try{
            $results[]=['id'=>$id]+sb_webp_convert($id,$quality,$batch,$ticket,$smaller);
        }catch(\Throwable $error){
            $reason=$error instanceof \RuntimeException?$error->getMessage():'error';
            $offer=[];
            if($ticket===''&&in_array($reason,['dimensions','variant','metadata','conflict'],true)){
                try{$offer=sb_webp_repair_offer($id,sb_media_record($id),$reason);}
                catch(\Throwable $ignored){$offer=[];}
            }
            $results[]=['id'=>$id]+$offer+['error'=>$reason];
        }
        if(microtime(true)-$start>=1.0)break;
    }
    return $results;
}
add_action('wp_ajax_smartbeaver_ps_webp',static function(){
    check_ajax_referer('smartbeaver_ps_webp','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('403',403);
    $mode=sanitize_key(wp_unslash($_POST['mode']??''));
    $token=sanitize_text_field(wp_unslash($_POST['batch']??''));
    $confirm=sanitize_text_field(wp_unslash($_POST['confirm']??''));
    $backup=sanitize_text_field(wp_unslash($_POST['backup']??''));
    $valid=is_string($token)&&preg_match('/^[a-zA-Z0-9]{20}$/D',$token);
    if($mode==='delete_backup'){
        if(!$valid||$confirm!=='delete')wp_send_json_error('invalid',400);
        check_ajax_referer('smartbeaver_ps_delete_backup_'.$token,'deleteNonce');
        try{sb_webp_delete_backup($token);}
        catch(\Throwable $e){wp_send_json_error($e->getMessage()==='busy'?'busy':'delete',409);}
        wp_send_json_success();
    }
    if($mode==='check'){
        $id=absint($_POST['id']??0);
        if(!$id||get_post_type($id)!=='attachment'||get_post_field('post_status',$id,'raw')!=='inherit'
            ||!in_array(get_post_mime_type($id),['image/jpeg','image/png','image/webp'],true)
            ||!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id))wp_send_json_error('protected',403);
        wp_send_json_success(['item'=>sb_webp_inspect($id,true)]);
    }
    if($mode==='list'){
        $after=absint($_POST['after']??0);
        $ids=sb_storage()->conversionCandidates($after);
        if($ids===null)wp_send_json_error('read',500);
        $more=count($ids)>50;
        if($more)array_pop($ids);
        $items=$skipped=[];
        _prime_post_caches($ids,false,false);
        $visible=array_filter($ids,static fn($id)=>current_user_can('edit_post',$id)&&current_user_can('delete_post',$id));
        if($visible){
            update_meta_cache('post',$visible);
            foreach($visible as $id){
                $item=sb_webp_inspect($id);
                if(isset($item['error']))$skipped[]=$item;
                else $items[]=$item;
            }
        }
        wp_send_json_success(['items'=>$items,'skipped'=>$skipped,'after'=>$more?(int)end($ids):0,'batch'=>wp_generate_password(20,false),'private'=>(bool)sb_webp_root()]);
    }
    if($mode==='refresh'){
        if($valid){
            delete_transient('smartbeaver_ps_webp_active_'.$token);
            sb_health_recent($token);
        }
        sb_clear_cache();
        wp_send_json_success(['batch'=>wp_generate_password(20,false)]);
    }
    if($mode==='repair'){
        $id=absint($_POST['id']??0);
        $ticket=sanitize_text_field(wp_unslash($_POST['ticket']??''));
        if(!$id||$confirm!=='repair'||!is_string($ticket)||$ticket===''||!in_array($backup,['yes','no'],true)
            ||($backup==='yes'&&!$valid))wp_send_json_error('invalid',400);
        $q=sb_quality(sanitize_text_field(wp_unslash($_POST['quality']??'')));
        $batch=$backup==='yes'?$token:'';
        if($batch)set_transient('smartbeaver_ps_webp_active_'.$batch,1,2*MINUTE_IN_SECONDS);
        $results=sb_webp_chunk([$id],$q,$batch,$ticket,!empty($_POST['smaller']));
        wp_send_json_success(['items'=>$results,'row'=>$batch&&!empty($_POST['needRow'])?sb_webp_backup_row($batch):'']);
    }
    if($mode==='chunk'){
        $ids=sanitize_text_field(wp_unslash($_POST['ids']??''));
        if($confirm!=='replace'||!in_array($backup,['yes','no'],true)||($backup==='yes'&&!$valid)
            ||!is_string($ids)||!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*){0,2}$/D',$ids))wp_send_json_error('invalid',400);
        $q=sb_quality(sanitize_text_field(wp_unslash($_POST['quality']??'')));
        $batch=$backup==='yes'?$token:'';
        if($batch)set_transient('smartbeaver_ps_webp_active_'.$batch,1,2*MINUTE_IN_SECONDS);
        $results=sb_webp_chunk(array_map('intval',explode(',',$ids)),$q,$batch,'',!empty($_POST['smaller']));
        wp_send_json_success(['items'=>$results,'row'=>$batch&&!empty($_POST['needRow'])?sb_webp_backup_row($batch):'']);
    }
    $id=absint($_POST['id']??0);
    $q=sb_quality(sanitize_text_field(wp_unslash($_POST['quality']??'')));
    if(!$id||!in_array(get_post_mime_type($id),['image/jpeg','image/png'],true)||!current_user_can('edit_post',$id)||get_post_type($id)!=='attachment')wp_send_json_error('protected',409);
    try{
        if($mode==='preview'){
            nocache_headers();
            $problem=sb_webp_problem($id,sb_media_record($id));
            if($problem)throw new \RuntimeException($problem);
            $file=sb_local_path(get_attached_file($id,true));
            if(!$file)throw new \RuntimeException('missing');
            $sample=sb_webp_encode($file,$q,0,get_post_mime_type($id));
            try{
                $data=['quality'=>$q,'id'=>$id,'original'=>wp_get_attachment_url($id),'webp'=>'data:image/webp;base64,'.base64_encode(file_get_contents($sample['path'])),'before'=>filesize($file),'after'=>$sample['filesize'],'width'=>$sample['width'],'height'=>$sample['height'],'color'=>$sample['color']];
            }finally{wp_delete_file($sample['path']);}
            $data['sumBefore']=$data['before'];$data['sumAfter']=$data['after'];$data['files']=1;
            foreach(sb_files($id) as $path=>$kind){
                if($kind==='main'||!preg_match('/\.(?:jpe?g|png)$/iD',$path))continue;
                if(!sb_local_path($path))throw new \RuntimeException('missing');
                $variant=sb_webp_encode($path,$q,0,sb_conversion_mime($path));
                $data['sumBefore']+=filesize($path);
                $data['sumAfter']+=$variant['filesize'];
                $data['files']++;
                wp_delete_file($variant['path']);
            }
        }elseif($mode==='convert'&&$confirm==='replace'&&in_array($backup,['yes','no'],true)){
            $batch=$backup==='yes'?$token:'';
            if($backup==='yes'&&!$valid)throw new \RuntimeException('backup');
            $data=sb_webp_convert($id,$q,$batch);
        }else throw new \RuntimeException('invalid');
    }catch(\Throwable $error){
        wp_send_json_error($error instanceof \RuntimeException?$error->getMessage():'error',409);
    }
    wp_send_json_success($data);
});


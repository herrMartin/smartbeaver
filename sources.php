<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Only SmartBeaver sizes set their own crop mode at registration.
// WordPress filesystem moves can fall back to copy/delete, which breaks atomic publication and rollback.
function sb_atomic_local_move($from,$to){
    if(dirname($from)!==dirname($to)||!sb_local_path($from)||is_link($to)||file_exists($to))return false;
    return sb_local_files()->move($from,$to,false);
}
function sb_local_path($file,$root=''){
    if(!is_string($file)||!$file||str_contains($file,"\0")||wp_is_stream($file)||is_link($file)||!is_file($file))return false;
    $root=realpath($root?:wp_get_upload_dir()['basedir']);
    $real=realpath($file);
    if(!$root||!$real||!str_starts_with(wp_normalize_path($real),trailingslashit(wp_normalize_path($root))))return false;
    return $real;
}
function sb_ratio_ok($meta,$w,$h){
    $width=(int)($meta['width']??0);$height=(int)($meta['height']??0);
    return $width>0&&$height>0&&abs($w*$height-$h*$width)<=max($width,$height);
}
// Only intermediate files. WordPress normally falls back to full when an alias is missing.
function sb_sources($id,$allowed=null){
    if(!sb_media_displayable($id))return [];
    $meta=wp_get_attachment_metadata($id);
    $main=get_attached_file($id,true);
    if(!$main||empty($meta['sizes']))return [];
    $result=[];
    $limited=sb_sized($id,$meta);
    $filename=wp_basename($main);
    $dir=dirname($main);
    $root=wp_get_upload_dir()['basedir'];
    foreach($meta['sizes'] as $name=>$size){
        $alias=sb_height_alias($name);
        if($allowed!==null&&!in_array((string)$name,$allowed,true)&&!in_array($alias,$allowed,true))continue;
        if(!preg_match('/^[a-zA-Z0-9_-]+$/D',(string)$name)||in_array($name,['full','auto'],true))continue;
        $file=$size['file']??'';
        $w=(int)($size['width']??0);$h=(int)($size['height']??0);
        if(!$file||wp_basename($file)!==$file||$file===$filename||$file===($meta['original_image']??'')||$w<1||$h<1||($limited&&$h>SB_HEIGHT))continue;
        if($name!=='thumbnail'&&!sb_ratio_ok($meta,$w,$h))continue;
        if(!sb_local_path($dir.'/'.$file,$root))continue;
        $result[$name]=[$file,$w,$h];
        if($alias!==$name&&$allowed!==null&&in_array($alias,$allowed,true))$result[$alias]??=$result[$name];
    }
    return $result;
}
// Core may add auto sizing both during attachment rendering and again in
// the_content. Only our own vertical grid knows its slot before JS runs.
function sb_clean_image_sizes($image){
    if(!str_contains($image,' data-sb-grid '))return $image;
    return str_replace(' sizes="auto, ',' sizes="',$image);
}
add_filter('wp_content_img_tag',__NAMESPACE__.'\\sb_clean_image_sizes');

// Match cleanGridLayout() before the browser starts downloading. Grid rows
// are balanced, while masonry always uses the same number of columns.
function sb_clean_grid_sizes(array $grid,int $count): string {
    $count=max(1,$count);
    $max=max(1,min(8,$count,(int)$grid['grid_home_rows']));
    $rules=['(max-width: 700px) '.max(50,min(100,(int)$grid['grid_home_mobile'])).'vw'];
    $last=1;
    for($cols=2;$cols<=$max;$cols++){
        $tracks=$grid['grid_home_clean_down_layout']==='masonry'?$cols:
            (int)floor($count/ceil($count/$cols));
        if($tracks===$last)continue;
        if($cols>2)$rules[]='(max-width: '.(320*$cols-1).'px) '.ceil(100/$last).'vw';
        $last=$tracks;
    }
    $rules[]=ceil(100/$last).'vw';
    return implode(', ',$rules);
}
// When a previous layout used larger prints, Chrome can reconsider those files
// after its preload scanner has already picked the right Masonry preview.
// Bound the candidates only where a full column is guaranteed to fit. The
// original img still covers larger displays, zoom and alternate layouts.
function sb_masonry_preview(string $image,int $columns,string $sizes): string {
    if($columns<2||!class_exists('WP_HTML_Tag_Processor')||stripos($image,'<picture')!==false)return $image;
    $tag=new \WP_HTML_Tag_Processor($image);
    if(!$tag->next_tag('IMG')||$tag->get_attribute('sizes')!==$sizes)return $image;
    $set=$tag->get_attribute('srcset');
    if(!is_string($set)||$set==='')return $image;
    $files=[];
    foreach(preg_split('/(?<=w),\s*/',$set) as $entry){
        if(!preg_match('/^\s*\S+\s+(\d+)w\s*$/D',$entry,$match))return $image;
        $files[(int)$match[1]]=trim($entry);
    }
    ksort($files,SORT_NUMERIC);
    $preview=[];
    foreach($files as $width=>$entry){
        $preview[]=$entry;
        if($width>=768)break;
    }
    if(count($preview)===count($files))return $image;

    // Match the gallery's minimum column width plus room for a scrollbar.
    $min=max(701,320*$columns+32);
    $slot=ceil(100/$columns);
    $media=[];
    foreach([1,1.25,1.5,2,3] as $density){
        $max=(int)floor(100*$width/($slot*$density));
        if($max<$min)break;
        $media[]="(min-width: {$min}px) and (max-width: {$max}px) and (max-resolution: {$density}dppx)";
    }
    if(!$media)return $image;
    return '<picture style="display:contents"><source data-sb-masonry media="'.esc_attr(implode(', ',$media)).'" sizes="'.$slot.'vw" srcset="'.esc_attr(implode(', ',$preview)).'">'.$image.'</picture>';
}
function sb_source_settings($key,&$sizes=null,$page=null,$count=1){
    $page??=get_queried_object_id();
    $global=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $home=$key==='home';
    $grid=$home?$global:sb_layout_preview_config($page)+$global;
    $names=$grid[$home?'grid_home_files':'grid_files'];
    $vw=static fn($device)=>ceil(100/max(1,(int)$grid['grid_cols_'.$device])).'vw';
    $views=$home&&isset($grid['grid_home_primary'])?sb_home_views($grid):[$grid['grid_home_style']];
    $width=max(array_map(static fn($style)=>match($style){
        'line'=>62,'offset'=>43,'exhibition'=>76,'none'=>0,default=>ceil(38*(int)$grid['grid_home_scale']/100)
    },$views));
    $tablet=in_array('table',$views,true)?'(max-width: 1366px) and (pointer: coarse) '.ceil(47*(int)$grid['grid_home_scale']/100).'vw, ':'';
    // Conservative upper bound for the widest print, including free overlaps.
    $vertical=static function($layout,$density,$width)use($grid,$count){
        $columns=max(1,min($count,(int)$grid[$density]));
        $fraction=match($grid[$layout]){'table'=>min(1,1.3/$columns),'offset'=>1/$columns,default=>1};
        return ceil((int)$grid[$width]*$fraction).'vw, ';
    };
    $mobile=$vertical('grid_home_phone','grid_home_density','grid_home_mobile');
    if($grid['grid_home_tablet']!=='auto'){
        $tablet='(min-width: 701px) and (max-width: 1100px) and (orientation: portrait) and (pointer: coarse) '.
            $vertical('grid_home_tablet','grid_home_tabletdensity','grid_home_tabletwidth').$tablet;
    }
    $sideways=$grid['grid_home_phone']==='auto'?'':'(max-width: 960px) and (max-height: 500px) and (pointer: coarse) '.$mobile;
    $sizes=$home?'(max-width: 700px) '.$mobile.$sideways.$tablet.$width.'vw':
        '(max-width: 700px) '.$vw('mobile').', (max-width: 1024px) '.$vw('tablet').', '.$vw('desktop');
    return $names==='auto'?null:[explode(',',$names),$sizes];
}
function sb_source_image($id,$settings,$alt,$loading,$high){
    $url=wp_get_attachment_url($id);
    if(!$url)return '';
    $base=substr($url,0,strrpos($url,'/')+1);
    $files=[];
    $preview_names=array_keys(sb_preview_sizes());
    // Reuse already generated, proportional WordPress sizes at the same width.
    foreach(wp_get_attachment_metadata($id)['sizes']??[] as $name=>$item){
        if($name!=='thumbnail'&&in_array((int)($item['width']??0),SB_RESP_WIDTHS,true))$preview_names[]=$name;
    }
    $available=sb_sources($id,array_merge($settings[0],$preview_names));
    $sources=array_intersect_key($available,array_flip($settings[0]));
    // Keep the selected delivery sizes as the upper limit. Add previews only
    // to proportional sets that already contain a valid selected image.
    if($sources&&!isset($sources['thumbnail'])){
        $largest=max(array_column($sources,1));
        $previews=array_intersect_key($available,array_flip($preview_names));
        $sources+=array_filter($previews,static fn($preview)=>$preview[1]<$largest);
    }
    foreach($sources as [$file,$w,$h]){
        $src=esc_url($base.rawurlencode($file));
        if($src)$files[$w]??=[$src,$h];
    }
    if(!$files)return '';
    ksort($files,SORT_NUMERIC);
    $width=array_key_first($files);
    [$src,$height]=$files[$width];
    $set=[];
    foreach($files as $w=>[$u])$set[]=$u.' '.$w.'w';
    return '<img alt="'.esc_attr($alt).'" width="'.$width.'" height="'.$height.'" decoding="async" loading="'.esc_attr($loading).'"'.($high?' fetchpriority="high"':'').' sizes="'.esc_attr($settings[1]).'" srcset="'.implode(', ',$set).'" src="'.$src.'">';
}
function sb_webp_links($html){
    if(!is_string($html)||!preg_match('/\.(?:jpe?g|png|webp|avif)\b/i',$html))return $html;
    $map=get_option('smartbeaver_ps_webp_urls',[]);
    if(!is_array($map)||!$map)return $html;
    $base=trailingslashit(wp_get_upload_dir()['baseurl']);
    $relative=wp_parse_url($base,PHP_URL_PATH);
    $regex='~(?:'.preg_quote($base,'~').'|(?<![a-zA-Z0-9._/-])'.preg_quote($relative,'~').')((?:[^"<>\s?#\']+?|[^"<>\r\n,\']{1,1024}?)\.(?:jpe?g|png|webp|avif))(?=["\'\s?,#)]|$)~iu';
    return preg_replace_callback($regex,static function($m)use($map){
        $raw=html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
        $key=rawurldecode($raw);
        if(!isset($map[$key]))$key=$raw;
        $target=$key;$seen=[];
        while(isset($map[$target])){
            if(isset($seen[$target]))return $m[0];
            $seen[$target]=true;
            $target=$map[$target];
            if(!is_string($target)||(dirname($key)!==dirname($target)&&!sb_media_version($target))||!preg_match('/\.(?:webp|avif|png|jpe?g)$/iD',$target)
                ||!sb_media_filename(wp_basename($target)))return $m[0];
        }
        if($target===$key)return $m[0];
        if($target===preg_replace('/\.jpe?g$/iD','.webp',$key))return preg_replace('/\.jpe?g$/iD','.webp',$m[0]);
        if(sb_media_version($target))return substr($m[0],0,-strlen($m[1])).implode('/',array_map('rawurlencode',explode('/',$target)));
        $folder=strrpos($m[0],'/');
        return substr($m[0],0,$folder+1).rawurlencode(wp_basename($target));
    },$html)??$html;
}
add_filter('the_content',__NAMESPACE__.'\\sb_webp_links',9);
add_filter('render_block',__NAMESPACE__.'\\sb_webp_links',99);
// WordPress restores the original filename and size entries when the user
// chooses Restore Original Image. Don't redirect those paths back to the crop.
add_action('updated_post_meta',static function($metaId,$id,$key,$meta){
    if($key!=='_wp_attachment_metadata'||!is_array($meta)||!is_string($meta['file']??null))return;
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    if(($history['full-orig']['file']??null)!==wp_basename($meta['file']))return;
    $map=get_option('smartbeaver_ps_webp_urls',[]);
    if(!is_array($map)||!$map)return;
    $prefix=dirname($meta['file'])==='.'?'':dirname($meta['file']).'/';
    $paths=[$meta['file']];
    foreach(is_array($meta['sizes']??null)?$meta['sizes']:[] as $item){
        if(sb_media_filename($item['file']??null))$paths[]=$prefix.$item['file'];
    }
    $old=$map;
    foreach($paths as $path){
        if(is_string($map[$path]??null)&&str_contains(wp_basename($map[$path]),'-sb-'))unset($map[$path]);
    }
    if(sb_media_version($meta['file'],$id))foreach($map as $source=>$dest){
        if(is_string($dest)&&dirname($dest)===dirname($meta['file'])&&in_array($prefix.wp_basename($source),$paths,true)&&str_contains(wp_basename($dest),'-sb-'))unset($map[$source]);
    }
    if($map!==$old)update_option('smartbeaver_ps_webp_urls',$map,false);
},10,4);
add_action('template_redirect',static function(){
    if(!is_404())return;
    $url=wp_parse_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']??'')),PHP_URL_PATH);
    if(!is_string($url)||$url==='')return;
    $new=sb_webp_links($url);
    if($new!==$url){wp_safe_redirect($new,302);exit;}
});

// Share the per-request catalogue across the selection editor and the size controls.
function sb_admin_variants($id){
    static $cache=[];
    return $cache[$id]??=array_keys(sb_sources($id));
}
function sb_source_controls($global,$scope,$prefix='',$custom=[],&$previews=[]){
    $home=$scope==='home';
    $key=$home?'grid_home_files':'grid_files';
    $name=$prefix?$prefix.'['.$key.']':$key;
    $selected=$prefix?($custom[$key]??''):$global[$key];
    $keys=$scope==='*'?series_keys():[$scope];
    $ids=[];
    foreach($keys as $k)foreach(gallery_ids($k) as $id)$ids[$id]=$id;
    sb_prime_photos($ids);
    $ids=array_filter($ids,__NAMESPACE__.'\\sb_media_displayable');
    $catalog=[];
    foreach(array_values($ids) as $index=>$id){
        foreach(sb_admin_variants($id) as $slug)$catalog[$slug][]=$index;
    }
    $registered=(wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes());
    $labels=['thumbnail'=>sb_i('Vorschaubild','Thumbnail',__('Thumbnail','smartbeaver')),'medium'=>sb_i('Mittel','Medium',__('Medium','smartbeaver')),'medium_large'=>sb_i('Mittelgroß','Medium large',__('Medium large','smartbeaver')),'large'=>sb_i('Groß','Large',__('Large','smartbeaver'))];
    $names=array_unique(array_merge(array_keys($registered),array_keys($catalog),explode(',',$selected),explode(',',$global[$key])));
    $preview=[];
    $reuse=sb_standard_image_urls();
    foreach($ids as $id){
        if(!$reuse||!isset($previews[$id])){
            $previews[$id]=[(int)$id,esc_url_raw(wp_get_attachment_image_url($id,'thumbnail')?:''),wp_basename((string)get_attached_file($id,true))];
        }
        $preview[]=$previews[$id];
    }
    ?>
    <div class="sb-sources" data-total="<?php echo count($ids); ?>" data-pictures="<?php echo esc_attr(wp_json_encode($preview)); ?>">
    <div class="sb-devices">
    <?php foreach(['desktop'=>['desktop',sb_i('Desktop','Desktop',__('Desktop','smartbeaver'))],'tablet'=>['tablet',sb_i('Tablet / iPad','Tablet / iPad',__('Tablet / iPad','smartbeaver'))],'mobile'=>['smartphone',sb_i('Handy','Phone',__('Phone','smartbeaver'))]] as $device=>[$icon,$title]): ?>
    <div data-device="<?php echo esc_attr($device); ?>"><span aria-hidden="true" class="dashicons dashicons-<?php echo esc_attr($icon); ?>"></span>
    <div><strong><?php echo esc_html($title); ?></strong><small></small><output></output></div></div>
    <?php endforeach; ?>
    </div>
    <p><?php echo esc_html(sb_i('Beispiele für die benötigte Bildbreite bei doppelter Pixeldichte. Je nach Bildschirm und Layout lädt der Browser eine passende freigegebene Datei.','Example image widths at double pixel density. The browser selects an allowed file based on the display and layout.',__('Example image widths at double pixel density. The browser selects an allowed file based on the display and layout.','smartbeaver'))); ?></p>
    <strong><?php echo esc_html(sb_i('Freigegebene Größen','Allowed sizes',__('Allowed sizes','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('Mehrere Größen erlauben eine feinere Auswahl. Fehlt jede passende Datei, bleibt das Foto in dieser Galerie verborgen. Zugeschnittene Vorschaubilder lassen sich nur einzeln wählen.','Multiple sizes give the browser more options. Photos with no matching file stay hidden in this gallery. Cropped thumbnails can only be used alone.',__('Multiple sizes give the browser more options. Photos with no matching file stay hidden in this gallery. Cropped thumbnails can only be used alone.','smartbeaver'))); ?></p>
    <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($selected); ?>" <?php if($prefix)echo 'data-field="grid_files"'; ?>>
    <div class="sb-tools">
    <?php if($prefix): ?><button type="button" class="button" data-choice=""><?php echo esc_html(sb_i('Serienstandard übernehmen','Use series default',__('Use series default','smartbeaver'))); ?></button><?php endif; ?>
    <button type="button" class="button" data-choice="auto"><?php echo esc_html(sb_i('Automatisch · WordPress','Automatic · WordPress',__('Automatic · WordPress','smartbeaver'))); ?></button>
    <button type="button" class="button" data-responsive><?php echo esc_html(sb_i('Mehrere Größen für alle Geräte','Multiple sizes for all devices',__('Multiple sizes for all devices','smartbeaver'))); ?></button>
    </div>
    <div class="sb-file-options">
    <?php foreach($names as $slug):
        if(!$slug||$slug==='auto'||$slug==='full'||!preg_match('/^[a-zA-Z0-9_-]+$/D',(string)$slug))continue;
        $size=$registered[$slug]??[];
        $matches=$catalog[$slug]??[];
        if(!$matches&&!in_array($slug,explode(',',$selected.','.$global[$key]),true))continue;
        $text=$labels[$slug]??(sb_height_alias($slug)!==$slug?'SmartBeaver'.(!$size?' · '.absint(substr($slug,strrpos($slug,'-')+1)).' px':''):$slug);
        if($size)$text.=' · '.($size['width']?:'–').' × '.($size['height']?:'–').' px'.($slug==='thumbnail'&&$size['crop']?sb_i(' · Zuschnitt',' · cropped'):'');
        ?>
        <label><input type="checkbox" value="<?php echo esc_attr($slug); ?>" data-label="<?php echo esc_attr($labels[$slug]??$text); ?>" data-hits="<?php echo esc_attr(implode(',',$matches)); ?>"> <?php echo esc_html($text); ?> <small><?php echo count($matches).' / '.count($ids); ?></small></label>
    <?php endforeach; ?>
    </div><p role="status"></p></div>
    <?php
}
function sb_rebuild_panel(){
    ?>
    <div id="sb-rebuild">
    <p><?php echo esc_html(sb_i('Größen und Bilder wählen. „Nur fehlende ergänzen“ behält vorhandene Kopien. „Neu erzeugen“ kann sie ersetzen. Originale bleiben erhalten.','Select sizes and photos. Filling gaps keeps existing copies. Regeneration may replace them. Originals are preserved.',__('Select sizes and photos. Filling gaps keeps existing copies. Regeneration may replace them. Originals are preserved.','smartbeaver'))); ?></p>
    <div class="sb-file-options">
    <?php foreach((wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes()) as $key=>$size):
        if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$key)||$key==='full')continue; ?>
        <?php $name=['thumbnail'=>sb_i('Vorschaubild','Thumbnail',__('Thumbnail','smartbeaver')),'medium'=>sb_i('Mittel','Medium',__('Medium','smartbeaver')),'medium_large'=>sb_i('Mittelgroß','Medium large',__('Medium large','smartbeaver')),'large'=>sb_i('Groß','Large',__('Large','smartbeaver'))][$key]??(sb_height_alias($key)!==$key?'SmartBeaver':$key);
        $measure=$size['width']&&$size['height']?$size['width'].' × '.$size['height'].' px':($size['height']?$size['height'].sb_i(' px hoch',' px high'):$size['width'].sb_i(' px breit',' px wide')); ?>
        <label><input type="checkbox" value="<?php echo esc_attr($key); ?>"> <?php echo esc_html($name.' · '.$measure); ?></label>
    <?php endforeach; ?>
    </div>
    <div class="sb-tools">
    <button class="button" type="button" data-toggle-sizes><?php echo esc_html(sb_i('Alle Größen auswählen','Select all sizes',__('Select all sizes','smartbeaver'))); ?></button>
    <select aria-label="<?php echo esc_attr(sb_i('Bereich','Scope',__('Scope','smartbeaver'))); ?>" data-scope-choice>
    <option value="gallery"><?php echo esc_html(sb_i('Alle Galerien','All galleries',__('All galleries','smartbeaver'))); ?></option>
    <option value="home"><?php echo esc_html(sb_i('Startseite','Homepage',__('Homepage','smartbeaver'))); ?></option>
    <?php foreach(sb_grid_pages() as $id=>$title)echo '<option value="'.esc_attr(role($id)).'">'.esc_html($title).'</option>'; ?>
    <option value="single"><?php echo esc_html(sb_i('Einzelnes Bild','Single image',__('Single image','smartbeaver'))); ?></option>
    <option value="library"><?php echo esc_html(sb_i('Gesamte Mediathek','Entire media library',__('Entire media library','smartbeaver'))); ?></option>
    </select>
    <button class="button" type="button" data-pick-image hidden><?php echo esc_html(sb_i('Bild wählen','Select image',__('Select image','smartbeaver'))); ?></button>
    </div>
    <div class="sb-tools">
    <button class="button" type="button" data-create="missing" data-preview-sizes="<?php echo esc_attr(implode(',',array_keys(sb_preview_sizes()))); ?>"><?php echo esc_html(sb_i('Vorschauen von 320 bis 1024 px ergänzen','Generate missing previews from 320 to 1024 px',__('Generate missing previews from 320 to 1024 px','smartbeaver'))); ?></button>
    <button class="button" type="button" data-create="missing"><?php echo esc_html(sb_i('Nur fehlende ergänzen','Generate missing only',__('Generate missing only','smartbeaver'))); ?></button>
    <button class="button" type="button" data-create="all"><?php echo esc_html(sb_i('Auswahl neu erzeugen','Regenerate selected sizes',__('Regenerate selected sizes','smartbeaver'))); ?></button>
    <button class="button" type="button" data-break hidden><?php echo esc_html(sb_i('Anhalten','Stop',__('Stop','smartbeaver'))); ?></button>
    </div><p aria-live="polite"></p></div><hr>
    <?php
}
function sb_rebuild($id,$keys,$force){
    if(!sb_media_writable_source($id))return false;
    if(!current_user_can('edit_post',$id)||!wp_attachment_is_image($id)||!in_array(get_post_mime_type($id),['image/jpeg','image/webp','image/avif','image/png'],true))return false;
    $main=sb_local_path(get_attached_file($id,true));
    $meta=wp_get_attachment_metadata($id,true);
    if(!$main||!$meta||empty($meta['width'])||empty($meta['height']))return false;
    $source=sb_local_path(wp_get_original_image_path($id,true))?:$main;
    $sizes=(wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes());
    $existing=sb_sources($id);
    $made=0;
    $original=null;
    $fits=static fn($dim,$spec)=>image_resize_dimensions($dim['width'],$dim['height'],$spec['width'],$spec['height'],$spec['crop']);
    foreach(array_unique($keys) as $key){
        if(!isset($sizes[$key]))$key=sb_height_alias($key);
        if(!isset($sizes[$key])||$key==='full'||(!$force&&(isset($existing[$key])||isset($existing[sb_height_alias($key)]))))continue;
        $spec=$sizes[$key];
        // Use the editor's oriented source dimensions. Skip impossible sizes before
        // decoding the original again. Each generated file still starts from the original.
        if($original!==null&&!$fits($original,$spec))continue;
        $editor=wp_get_image_editor($source);
        if(is_wp_error($editor)||is_wp_error($editor->maybe_exif_rotate()))return false;
        if($original===null){
            $original=$editor->get_size();
            if(!$fits($original,$spec)){unset($editor);continue;}
        }
        if(is_wp_error($editor->resize($spec['width'],$spec['height'],$spec['crop'])))return false;
        $dir=dirname($main);
        $tmp=$dir.'/sb-gen-'.wp_generate_password(24,false).'.'.pathinfo($source,PATHINFO_EXTENSION);
        $out=$editor->save($tmp);
        unset($editor);
        if(is_wp_error($out)||empty($out['path'])||!sb_local_path($out['path']))return false;
        $tmp=$out['path'];
        try{
            $dim=wp_getimagesize($tmp);
            if(!$dim||$dim[0]!==$out['width']||$dim[1]!==$out['height']||($key!=='thumbnail'&&!sb_ratio_ok($meta,$dim[0],$dim[1])))return false;
            $file='sb-'.$id.'-'.substr(hash('sha256',$key),0,12).'-'.$dim[0].'x'.$dim[1].'.'.pathinfo($tmp,PATHINFO_EXTENSION);
            $old=$meta['sizes'][$key]??[];
            if(($old['width']??0)===$dim[0]&&($old['height']??0)===$dim[1]&&!empty($old['file'])&&wp_basename($old['file'])===$old['file']&&pathinfo($old['file'],PATHINFO_EXTENSION)===pathinfo($tmp,PATHINFO_EXTENSION))$file=$old['file'];
            $protected=[wp_basename($main),wp_basename($source)];
            foreach($meta['sizes']??[] as $alias=>$entry)if($key!==$alias)$protected[]=$entry['file']??'';
            foreach((array)get_post_meta($id,'_wp_attachment_backup_sizes',true) as $entry)$protected[]=$entry['file']??'';
            $target=$dir.'/'.$file;
            if(in_array($file,$protected,true)||is_link($target)||(file_exists($target)&&(($old['file']??'')!==$file||sb_shared($target,$id)))){
                $file=wp_unique_filename($dir,'sb-'.$id.'-'.$file);
                $target=$dir.'/'.$file;
            }
            if($target===$main||$target===$source||is_link($target))return false;
            $next=$meta;
            $next['sizes'][$key]=['file'=>$file,'width'=>$dim[0],'height'=>$dim[1],'mime-type'=>$dim['mime'],'filesize'=>filesize($tmp)];
            $backup=$tmp.'.bak';
            $prior=file_exists($target);
            if($prior&&(!sb_local_path($target)||!sb_atomic_local_move($target,$backup)))return false;
            if(!sb_atomic_local_move($tmp,$target)){
                if($prior)sb_atomic_local_move($backup,$target);
                return false;
            }
            if($next!==$meta&&!update_post_meta($id,'_wp_attachment_metadata',wp_slash($next),$meta)){
                wp_delete_file($target);
                if($prior)sb_atomic_local_move($backup,$target);
                return false;
            }
            if($prior)wp_delete_file($backup);
            $meta=$next;
            $made++;
        }finally{if(is_file($tmp))wp_delete_file($tmp);}
    }
    return $made;
}


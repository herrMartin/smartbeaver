<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

const SB_RESP_WIDTHS=[640,768,1024];

// Resolve local attachment paths in one batch, including WP's scaled images.
// Never derive a public URL for a different crop, external image or restricted media.
function sb_resp_path($src){
    if(!is_string($src)||strlen($src)>4096||strpbrk($src,'?#')!==false)return '';
    $base=trailingslashit(wp_get_upload_dir()['baseurl']);
    if(!str_starts_with($src,$base))return '';
    $path=rawurldecode(substr($src,strlen($base)));
    return preg_match('~^[^\\\\:\x00-\x1f]+\\.(?:webp|jpe?g|avif|png)$~iD',$path)&&!str_contains($path,'../')?$path:'';
}
// WordPress invalidates the posts generation on attachment edits and metadata
// changes. Cache only candidate IDs and relative paths, never permission decisions.
function sb_media_path_rows($paths,$includePublished){
    return sb_storage()->mediaPaths($paths,$includePublished);
}

function sb_resp_lookup($paths){
    $keys=[];
    foreach($paths as $path){
        if(!$path)continue;
        $stem=preg_replace('~-\d+x\d+(?=\.[^.]+$)~','',$path);
        foreach([$path,$stem,preg_replace('~(\.[^.]+)$~','-scaled$1',$stem)] as $key)$keys[$key]=true;
    }
    $map=[];
    foreach(sb_media_path_rows(array_keys($keys),false) as $row){
        $path=$row['meta_value'];
        $map[$path]=isset($map[$path])?0:(int)$row['post_id'];
    }
    $ids=array_filter(array_values($map));
    if($ids)update_meta_cache('post',$ids);
    $out=[];
    foreach($map as $path=>$id){
        if(!$id)continue;
        $meta=wp_get_attachment_metadata($id);
        if(!is_array($meta)||($meta['file']??'')!==$path||!is_array($meta['sizes']??[]))continue;
        $out[$path]=$id;
        $dir=substr($path,0,strlen($path)-strlen(wp_basename($path)));
        foreach($meta['sizes']??[] as $item){
            if(is_array($item)&&sb_media_filename($item['file']??null)&&sb_ratio_ok($meta,(int)($item['width']??0),(int)($item['height']??0)))
                $out[$dir.$item['file']]??=$id;
        }
    }
    return $out;
}
// WordPress normally builds srcset itself. Imported and static galleries may
// already contain width lists, so merge verified intermediate files after rendering.
function sb_resp_html($html){
    if(!is_string($html)||!str_contains($html,'srcset=')||is_admin()||is_feed()||wp_is_json_request())return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    $todo=[];$n=0;
    while($tags->next_tag('IMG')){
        ++$n;
        $set=$tags->get_attribute('srcset');
        if(!is_string($set)||!$tags->get_attribute('sizes')||!preg_match('/\s\d+w(?:,|$)/',$set))continue;
        $key=sb_resp_path($tags->get_attribute('src'));
        if(!$key)continue;
        $widths=[];
        foreach(explode(',',$set) as $item){
            if(!preg_match('/^(\S+)\s+([1-9]\d*)w$/D',trim($item),$m)||!sb_resp_path($m[1]))continue 2;
            $widths[(int)$m[2]]=$m[1];
        }
        if(!$widths)continue;
        $need=array_filter(SB_RESP_WIDTHS,static fn($w)=>$w<max(array_keys($widths))&&!isset($widths[$w]));
        if($need)$todo[$n]=[$key,$widths,$need];
    }
    if(!$todo)return $html;
    $ids=sb_resp_lookup(array_unique(array_column($todo,0)));
    if(!$ids)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);$n=0;
    while($tags->next_tag('IMG')){
        if(!isset($todo[++$n]))continue;
        [$key,$widths,$need]=$todo[$n];
        $id=$ids[$key]??0;
        if(!$id)continue;
        $meta=wp_get_attachment_metadata($id);
        if(!is_array($meta)||!is_array($meta['sizes']??[]))continue;
        $dir=dirname(get_attached_file($id,true));
        $base=trailingslashit(wp_get_upload_dir()['baseurl']).substr($key,0,strlen($key)-strlen(wp_basename($key)));
        $changed=false;
        foreach($meta['sizes']??[] as $size){
            if(!is_array($size)||!sb_media_filename($size['file']??null))continue;
            $w=(int)($size['width']??0);$h=(int)($size['height']??0);
            if(!in_array($w,$need,true)||isset($widths[$w])||!sb_ratio_ok($meta,$w,$h)||empty($size['file']))continue;
            $file=$size['file'];
            if(wp_basename($file)!==$file||!sb_local_path($dir.'/'.$file))continue;
            $widths[$w]=$base.rawurlencode($file);$changed=true;
        }
        if(!$changed)continue;
        ksort($widths,SORT_NUMERIC);$pairs=[];
        foreach($widths as $w=>$url)$pairs[]=$url.' '.$w.'w';
        $tags->set_attribute('srcset',implode(', ',$pairs));
    }
    return $tags->get_updated_html();
}
add_filter('the_content',__NAMESPACE__.'\\sb_resp_html',PHP_INT_MAX);

function sb_resp_targets($width){
    if($width==='')return SB_RESP_WIDTHS;
    $widths=array_column(sb_preview_sizes(),'width');
    if($width==='mobile')return $widths;
    return in_array($width,array_map('strval',$widths),true)?[(int)$width]:[];
}
function sb_resp_plan($id,$width='',&$problem=null){
    $targets=sb_resp_targets($width);
    if(!$targets)return null;
    if(!current_user_can('edit_post',$id)||get_post_type($id)!=='attachment'||get_post_status($id)==='trash'||
        !in_array(get_post_mime_type($id),['image/webp','image/jpeg','image/avif','image/png'],true))return null;
    if(!sb_media_writable_source($id)){$problem=true;return null;}
    $meta=wp_get_attachment_metadata($id,true);
    if(($meta['width']??0)<=min($targets)||empty($meta['height']))return null;
    $file=sb_local_path(get_attached_file($id,true));
    if(!$file)return null;
    $pending=array_filter($targets,static fn($w)=>$w<(int)$meta['width']&&(!sb_sized($id,$meta)||$w*$meta['height']/$meta['width']<=SB_HEIGHT));
    foreach($meta['sizes']??[] as $size){
        $w=(int)($size['width']??0);$h=(int)($size['height']??0);
        if(!in_array($w,$pending,true)||!sb_ratio_ok($meta,$w,$h)||empty($size['file']))continue;
        $path=sb_local_path(dirname($file).'/'.wp_basename($size['file']));
        if($path&&array_slice(wp_getimagesize($path)?:[],0,2)===[$w,$h])$pending=array_diff($pending,[$w]);
    }
    if(!$pending)return null;
    return ['id'=>$id,'name'=>wp_basename($file),'widths'=>array_values($pending),
        'token'=>wp_hash(serialize([get_current_user_id(),$id,$file,filemtime($file),$meta,$width,$pending]),'nonce')];
}

function sb_resp_make($id,$token,$width=''){
    $plan=sb_resp_plan($id,$width);
    if(!$plan||!hash_equals($plan['token'],$token))return new \WP_Error('changed','Bild geändert oder schon vollständig. Bitte erneut prüfen.');
    $keys=array_map(static fn($w)=>'smartbeaver-preview-'.$w,$plan['widths']);
    $count=sb_rebuild($id,$keys,false);
    if($count===false||sb_resp_plan($id,$width))return new \WP_Error('write','Nicht alle Größen konnten bestätigt werden. Bitte erneut prüfen.');
    return $count;
}

function sb_resp_home_ids(){
    $home=(int)get_option('page_on_front');
    $html=$home&&get_post_status($home)==='publish'?sb_webp_links((string)get_post_field('post_content',$home,'raw')):'';
    $tags=new \WP_HTML_Tag_Processor($html);$paths=[];
    while($tags->next_tag('IMG')){
        $path=sb_resp_path($tags->get_attribute('src'));
        if($path)$paths[]=$path;
    }
    $lookup=sb_resp_lookup($paths);
    $ids=[];
    foreach($paths as $path)if(!empty($lookup[$path]))$ids[]=$lookup[$path];
    if(preg_match_all('/"mediaId"\s*:\s*([1-9]\d*)/i',$html,$matches))$ids=array_merge($ids,array_map('intval',$matches[1]));
    if(function_exists(__NAMESPACE__.'\\gallery_ids'))$ids=array_merge($ids,gallery_ids('home'));
    return array_values(array_unique(array_filter(array_map('absint',$ids))));
}

add_action('wp_ajax_smartbeaver_sb_responsive',static function(){
    check_ajax_referer('smartbeaver_sb_responsive','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('Keine Berechtigung.',403);
    $mode=sb_post_text($_POST,'mode');
    $width=sb_post_text($_POST,'width');
    if(!sb_resp_targets($width))wp_send_json_error('Ungültige Breite.',400);
    if($mode==='scan'){
        $page=max(1,absint(sb_post_text($_POST,'page')));
        $scope=sb_post_text($_POST,'scope');
        if($scope==='home'){
            $all=sb_resp_home_ids();
            $ids=array_slice($all,($page-1)*30,30);$more=count($all)>30*$page;
        }else{
            $args=['post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>'image','posts_per_page'=>30,
                'orderby'=>'ID','order'=>'ASC','paged'=>$page,'fields'=>'ids','update_post_term_cache'=>false];
            if($scope==='search'){
                $term=trim(sb_post_text($_POST,'search'));
                if($term==='')wp_send_json_error('Suchbegriff fehlt.',400);
                $args['s']=$term;
                add_filter('wp_allow_query_attachment_by_filename','__return_true');
            }elseif($scope!=='all')wp_send_json_error('Unbekannte Auswahl.',400);
            $query=new \WP_Query($args);
            $ids=$query->posts;$more=$page<$query->max_num_pages;
        }
        if($ids)update_meta_cache('post',$ids);
        $rows=[];$skipped=[];
        foreach($ids as $id){
            $problem=false;
            try{
                $row=sb_resp_plan($id,$width,$problem);
                if($row)$rows[]=$row;
            }catch(\Throwable $error){$problem=true;}
            if($problem)$skipped[]=(int)$id;
        }
        wp_send_json_success(['rows'=>$rows,'checked'=>count($ids),'more'=>$more,'skipped'=>count($skipped),'problem_ids'=>$skipped]);
    }
    if($mode!=='create'||sb_post_text($_POST,'confirm')!=='1')wp_send_json_error('Bestätigung fehlt.',400);
    $id=absint(sb_post_text($_POST,'id'));
    if(!$id||!current_user_can('edit_post',$id))wp_send_json_error('Keine Berechtigung.',403);
    $lock='smartbeaver_sb_resp_lock_'.$id;
    $previous=(int)get_option($lock,0);
    if($previous&&$previous<time()-600)delete_option($lock);
    if(!add_option($lock,time(),'',false))wp_send_json_error('Bild wird bereits bearbeitet.',409);
    try{$result=sb_resp_make($id,sb_post_text($_POST,'token'),$width);}
    finally{delete_option($lock);}
    if(is_wp_error($result))wp_send_json_error($result->get_error_message(),409);
    wp_send_json_success(['made'=>$result]);
});

function sb_responsive_ui($mobile=false){
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))return;
    wp_enqueue_script('smartbeaver-sb-responsive-widths',sb_asset_url('responsive-widths.js'),[],sb_version(),true);
    ?>
    <section id="<?php echo $mobile?'sb-mobile-widths':'smartbeaver-sb-responsive-widths'; ?>" data-width-audit data-endpoint="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_responsive')); ?>" style="margin-block:24px">
        <?php if($mobile): ?>
        <h3><?php echo esc_html(sb_i('Welche Vorschauen fehlen?','Which previews are missing?',__('Which previews are missing?','smartbeaver'))); ?></h3>
        <p><?php echo esc_html(sb_i('Prüfe zuerst die Startseite. Vorhandene Kopien mit passenden Proportionen zählen mit. Eine Lücke bedeutet nur, dass diese Breite fehlt. Zusätzliche Kopien belegen Speicher.','Start with the homepage. Existing proportional copies count. A gap only means a width is missing. Extra copies use storage.',__('Start with the homepage. Existing proportional copies count. A gap only means a width is missing. Extra copies use storage.','smartbeaver'))); ?></p>
        <div class="sb-tools">
        <label><?php echo esc_html(sb_i('Breite','Width',__('Width','smartbeaver'))); ?> <select data-width-choice>
            <option value="mobile"><?php echo esc_html(sb_i('Alle fünf Breiten','All five widths',__('All five widths','smartbeaver'))); ?></option>
            <?php foreach(sb_resp_targets('mobile') as $w)printf('<option value="%d">%d px</option>',(int)$w,(int)$w); ?>
        </select></label>
        <?php else: ?>
        <h3>Responsive Bildgrößen</h3>
        <p>SmartBeaver erstellt beim Hochladen automatisch passende Vorschauen mit 640, 768 und 1024 Pixeln Breite. Für vorhandene Bilder kannst du fehlende Größen ohne Zuschnitt ergänzen. Originale bleiben erhalten.</p>
        <div class="sb-tools">
        <?php endif; ?>
        <label><?php echo esc_html(sb_i('Auswahl','Scope',__('Scope','smartbeaver'))); ?> <select data-scope>
            <option value="home"><?php echo esc_html(sb_i('Startseite','Homepage',__('Homepage','smartbeaver'))); ?></option>
            <option value="search"><?php echo esc_html(sb_i('Mediathek durchsuchen','Search media library',__('Search media library','smartbeaver'))); ?></option>
            <option value="all"><?php echo esc_html(sb_i('Gesamte Mediathek','Entire media library',__('Entire media library','smartbeaver'))); ?></option>
        </select></label>
        <input type="search" data-search aria-label="<?php echo esc_attr(sb_i('Titel oder Dateiname','Title or filename',__('Title or filename','smartbeaver'))); ?>" placeholder="<?php echo esc_attr(sb_i('Titel oder Dateiname','Title or filename',__('Title or filename','smartbeaver'))); ?>" hidden>
        <button type="button" class="button" data-scan><?php echo esc_html(sb_i('Bildgrößen prüfen','Check image sizes',__('Check image sizes','smartbeaver'))); ?></button>
        <button type="button" class="button" data-cancel hidden><?php echo esc_html(sb_i('Anhalten','Stop',__('Stop','smartbeaver'))); ?></button>
        </div>
        <p role="status" aria-live="polite"></p>
        <div data-list hidden>
            <p data-gaps></p>
            <label><input type="checkbox" data-select> <?php echo esc_html(sb_i('Alle auswählen','Select all',__('Select all','smartbeaver'))); ?></label>
            <ul style="max-height:300px;overflow:auto"></ul>
            <button type="button" class="button button-primary" data-create-widths disabled><?php echo esc_html(sb_i('Fehlende Größen erstellen','Generate missing sizes',__('Generate missing sizes','smartbeaver'))); ?></button>
        </div>
        <div role="alert"></div>
    </section>
    <?php
}

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function gp_dynamic(){
    return function_exists('generate_is_using_dynamic_typography') && generate_is_using_dynamic_typography();
}
function sb_gp_options(){
    return gp_dynamic()?(array)get_option('generate_settings',[]):[];
}
function type_rules($opts){
    $rules=[];
    foreach((array)($opts['typography']??[]) as $i=>$row){
        if(!is_array($row))continue;
        $rules['r'.$i]=[$row['selector']??'custom',$row['fontFamily']??'',$row['customSelector']??'',$row['fontWeight']??''];
    }
    return $rules;
}
function type_targets($opts){
    $targets=['body'=>['Hauptschrift','body'],'all-headings'=>['Überschriften','all-headings'],
        'primary-menu-items'=>['Navigation','primary-menu-items'],'buttons'=>['Buttons','buttons']];
    foreach(type_rules($opts) as $key=>[$selector,$font,$custom,$weight]){
        $slot=isset($targets[$selector])&&!isset($targets[$selector][2])?$selector:$key;
        $targets[$slot]=[$targets[$slot][0]??($custom?:$selector),$selector,$key,$font,(string)$weight];
    }
    return $targets;
}
add_filter('generate_typography_default_fonts',static function($fonts){
    return array_values(array_unique(array_merge($fonts,array_keys(get_option('smartbeaver_ps_local_faces',[])))));
});
function font_catalog($opts){
    $all=['System Default'=>'System','Arial'=>'System','Helvetica'=>'System','Georgia'=>'System','Verdana'=>'System','Times New Roman'=>'System','Courier New'=>'System'];
    if(function_exists('generate_typography_default_fonts')){
        foreach((array)generate_typography_default_fonts() as $stack)if(is_string($stack)&&!in_array($stack,['inherit','System Stack'],true))$all[$stack]??='System · GeneratePress';
    }
    foreach((array)($opts['font_manager']??[]) as $font){
        if(!empty($font['fontFamily']))$all[$font['fontFamily']]=empty($font['googleFont'])?'GeneratePress':'GeneratePress · Google';
    }
    foreach(type_rules($opts) as [, $font])if($font!=='')$all[$font]??='GeneratePress';
    foreach((array)wp_get_global_settings(['typography','fontFamilies']) as $set){
        foreach((array)$set as $font){
            if(is_array($font)&&!empty($font['fontFamily']))$all[$font['fontFamily']]??='WordPress';
        }
    }

    $all['Lexend Deca']='Google Fonts';
    foreach(get_option('smartbeaver_ps_local_faces',[]) as $name=>$faces)$all[$name]='Lokal · Studio';
    return array_filter($all,static fn($name)=>is_string($name)&&strlen($name)<250 && preg_match('/^[\pL\pN _.,\'"()-]+$/uD',$name)&&!preg_match('/(?:url|expression)\s*\(/i',$name),ARRAY_FILTER_USE_KEY);
}
function face_css(){
    $css='';
    $fonts=get_option('smartbeaver_ps_local_faces',[]);

    foreach($fonts as $family=>$faces){
        if(!preg_match('/^[\pL\pN _-]+$/uD',$family))continue;
        foreach($faces as $weight=>$src){
            $style=str_ends_with((string)$weight,'i')?'italic':'normal';
            $url=esc_url_raw($src,['http','https']);
            if(!$url || preg_match('/["\'<>\\\\]/',$url))continue;
            $css.='@font-face{font-family:"'.$family.'";font-weight:'.intval($weight).';font-style:'.$style.';font-display:swap;src:url("'.$url.'") format("woff2")}';
        }
    }
    return $css;
}
function sb_print_theme_fonts_with_swap(){
    $families=\WP_Font_Face_Resolver::get_fonts_from_theme_json();
    if(!$families)return;
    foreach($families as &$faces){
        foreach($faces as &$face)$face['font-display']='swap';
        unset($face);
    }
    unset($faces);
    wp_print_font_faces($families);
}
function site_type_css(){
    $local=get_option('smartbeaver_ps_type',[]);
    if(!$local)return '';
    $sync=!empty($local['sync'])&&gp_dynamic();
    $opts=sb_gp_options();
    $catalog=font_catalog($opts);
    $rules=type_targets($opts);
    $css='';
    $selectors=['body'=>'#hs-site','all-headings'=>'#hs-site :is(h1,h2,h3,h4,h5,h6)','primary-menu-items'=>'#hs-site #hs-nav,#hs-site .hs-menu','buttons'=>'#hs-site .hs-actions button,#hs-site .hs-form button'];
    $selectors['primary-sub-menu-items']='#hs-site #hs-nav details a';
    $selectors['primary-menu-toggle']='#hs-site .hs-menu';
    $selectors['footer']='#hs-site footer';
    $smallLinks=':is(.sb-legal-links,.sb-social-footer,.sb-social-contact)';
    foreach(range(1,6) as $n)$selectors['h'.$n]='#hs-site h'.$n;
    foreach($rules as $id=>[, $selector]){
        if(!isset($selectors[$selector]))continue;
        if(isset($local['sizes'][$id])){
            $size=sb_fluid($local['sizes'][$id]);
            if($sync&&isset($rules[$id][2])){
                $gpSize=$opts['typography'][substr($rules[$id][2],1)]['fontSize']??'';
                if($size!==$gpSize)$size='';
            }
            if($size!==''){
                $css.=$selectors[$selector].'{font-size:'.$size.'}';
                if($selector==='primary-menu-items'){
                    $css.='.sb-legal-links{--sb-legal-size:'.$size.'}';
                    $css.=':is(.sb-social-footer,.sb-social-contact){--sb-legal-size:max(10px,calc('.$size.' * .75))}';
                }
            }
        }
        $weight=$sync?($rules[$id][4]??''):($local['weights'][$id]??'');
        if($weight!==''&&in_array($weight,sb_weights(),true)){
            $css.=$selectors[$selector].'{font-weight:'.$weight.'}';
            if($selector==='primary-menu-items')$css.=$smallLinks.'{--sb-legal-weight:'.$weight.'}';
        }
        $name=$sync?($rules[$id][3]??''):($local[$id]??'');
        if($selector==='body'&&$name==='')$name='inherit';
        elseif($name===''||!isset($catalog[$name]))continue;
        if($name==='System Default')$name='system-ui, sans-serif';
        if(str_starts_with($catalog[$name]??'','Lokal'))$name='"'.$name.'", Arial, sans-serif';
        $css.=$selectors[$selector].'{font-family:'.$name.'}';
        if($selector==='body'||$selector==='primary-menu-items')$css.=$smallLinks.'{--sb-legal-family:'.$name.'}';
    }
    return $css;
}
add_action('wp_enqueue_scripts',static function(){
    if(!get_option('smartbeaver_ps_type',[]) && !get_option('smartbeaver_ps_local_faces',[]))return;
    wp_register_style(BASE.'-fonts',false,[],sb_version());
    wp_enqueue_style(BASE.'-fonts');
    wp_add_inline_style(BASE.'-fonts',face_css());
},30);
add_action('enqueue_block_editor_assets',static function(){
    if(!get_option('smartbeaver_ps_type',[]))return;
    wp_register_style(BASE.'-editor-fonts',false,[],sb_version());
    wp_enqueue_style(BASE.'-editor-fonts');
    wp_add_inline_style(BASE.'-editor-fonts',face_css());
});
function type_revision($opts){
    return hash('sha256',serialize([$opts['typography']??[],$opts['font_manager']??[],get_option('smartbeaver_ps_type',[])]));
}
// Interpolate between 360 and 1440 CSS pixels with rem bounds for text zoom.
function sb_fluid($pair){
    [$a,$b]=array_map('intval',$pair);
    if($a===$b)return ($a/16).'rem';
    $slope=($b-$a)/1080;
    return sprintf('clamp(%.4Frem, calc(%.6Frem %s %.6Fvw), %.4Frem)',min($a,$b)/16,($a-360*$slope)/16,$slope<0?'-':'+',abs($slope)*100,max($a,$b)/16);
}
function sb_sizes($targets,$fluid,$phone,$desktop){
    $sizes=[];
    foreach($targets as $id=>$row){
        if(empty($fluid[$id]))continue;
        foreach([$phone,$desktop] as $side){
            $px=filter_var($side[$id]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>10,'max_range'=>120]]);
            if($px===false)wp_die(esc_html(sb_text('Bitte eine Größe von 10 bis 120 px wählen.')));
            $sizes[$id][]=$px;
        }
    }
    return $sizes;
}
function sb_weights(){
    return array_merge(['','inherit','normal','bold','lighter','bolder'],array_map('strval',range(100,900,100)));
}
function update_type_rules($opts,$changes,$weights=[],$sizes=[],&$undo=[]){
    $targets=type_targets($opts);
    $opts['typography']??=[];
    $opts['font_manager']??=[];
    foreach($changes as $id=>$name){
        if(!isset($targets[$id]))continue;
        $target=$targets[$id];
        $weight=$weights[$id]??($target[4]??'');
        if(($target[3]??'')===$name && ($target[4]??'')===$weight && !isset($sizes[$id]) && !isset($undo[$id]))continue;
        if(isset($target[2])){
            $i=substr($target[2],1);
            $opts['typography'][$i]['fontFamily']=$name;
            $opts['typography'][$i]['fontWeight']=$weight;
        }else{
            $group=['body'=>'base','buttons'=>'content','all-headings'=>'content','primary-menu-items'=>'primaryNavigation'][$id];
            $opts['typography'][]=['selector'=>$id,'module'=>'core','group'=>$group,'fontFamily'=>$name,'fontWeight'=>$weight];
            $i=array_key_last($opts['typography']);
        }
        $row=&$opts['typography'][$i];
        $props=array_flip(['fontSize','fontSizeMobile','fontSizeTablet','fontSizeUnit']);
        $current=array_intersect_key($row,$props);
        if(isset($undo[$id])&&$current!=$undo[$id]['written'])unset($undo[$id]);
        if(isset($sizes[$id])){
            $undo[$id]['before']??=$current;
            $undo[$id]['written']=['fontSize'=>sb_fluid($sizes[$id]),'fontSizeMobile'=>'','fontSizeTablet'=>'','fontSizeUnit'=>'px'];
            $row=array_replace($row,$undo[$id]['written']);
        }elseif(isset($undo[$id])){
            $row=array_diff_key($row,$props)+$undo[$id]['before'];
            unset($undo[$id]);
        }
        unset($row);
        if($name!=='' && $name!=='System Default' && !in_array($name,array_column($opts['font_manager'],'fontFamily'),true)){
            $opts['font_manager'][]=['fontFamily'=>$name,'googleFont'=>false];
        }
    }
    foreach($opts['font_manager'] as &$item){
        $family=$item['fontFamily']??'';
        if(in_array($family,$changes,true) && isset(get_option('smartbeaver_ps_local_faces',[])[$family]))$item['googleFont']=false;
    }
    unset($item);
    $opts['google_font_display']='swap';
    return $opts;
}
function clear_type_cache(){
    delete_option('generate_dynamic_css_output');
    delete_option('generate_dynamic_css_cached_version');
    $cache=get_option('generatepress_dynamic_css_data',[]);
    if(isset($cache['updated_time'])){
        unset($cache['updated_time']);
        update_option('generatepress_dynamic_css_data',$cache);
    }
}
function type_guard(){
    if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
}
function type_done($synced){
    if($synced&&gp_dynamic())clear_type_cache();
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&fonts_saved=1#fonts'));
}
add_action('admin_post_smartbeaver_ps_type',static function(){
    type_guard();
    check_admin_referer('smartbeaver_ps_fonts');
    $opts=sb_gp_options();
    if(sanitize_text_field(wp_unslash($_POST['revision']??''))!==type_revision($opts))wp_die(esc_html(sb_text('Typografie wurde geändert. Bitte neu laden.')));
    $catalog=font_catalog($opts);
    $changes=map_deep(wp_unslash($_POST['font']??[]),'sanitize_text_field');
    $targets=type_targets($opts);
    if(!is_array($changes)||!isset($changes['body']))wp_die(esc_html(sb_text('Hauptschrift fehlt.')));
    foreach($changes as $id=>$name){
        if(!isset($targets[$id])||!is_string($name)||($name!==''&&!isset($catalog[$name])))wp_die(esc_html(sb_text('Unbekannte Schrift.')));
    }
    $weights=map_deep(wp_unslash($_POST['weight']??[]),'sanitize_text_field');
    if(!is_array($weights))wp_die(esc_html(sb_text('Ungültiger Name oder Schriftschnitt.')));
    foreach($weights as $id=>$w){
        if(!isset($targets[$id])||!is_string($w)||!in_array($w,sb_weights(),true))wp_die(esc_html(sb_text('Ungültiger Name oder Schriftschnitt.')));
    }
    $sizes=sb_sizes($targets,
        map_deep(wp_unslash($_POST['fluid']??[]),'sanitize_text_field'),
        map_deep(wp_unslash($_POST['phone']??[]),'sanitize_text_field'),
        map_deep(wp_unslash($_POST['desktop']??[]),'sanitize_text_field')
    );
    $undo=get_option('smartbeaver_ps_type',[])['size_restore']??[];
    foreach(array_unique($changes) as $family){
        if(in_array($catalog[$family]??'',['GeneratePress · Google','Google Fonts'],true))sb_google_import($family);
    }
    if(!empty($_POST['sync'])&&gp_dynamic()){
        $new=update_type_rules($opts,$changes,$weights,$sizes,$undo);
        if($new!==$opts){
            update_option('smartbeaver_ps_type_backup',['old'=>array_intersect_key($opts,array_flip(['typography','font_manager','google_font_display'])),'studio'=>get_option('smartbeaver_ps_type',[]),'after'=>type_revision_for_restore($new)],false);
            update_option('generate_settings',$new);
            if(get_option('generate_settings')!==$new)wp_die(esc_html(sb_text('GeneratePress konnte nicht gespeichert werden.')));
        }
        $changes['sync']=true;
    }
    $changes['sizes']=$sizes;
    $changes['size_restore']=$undo;
    $changes['weights']=$weights;
    update_option('smartbeaver_ps_type',$changes,false);
    type_done(!empty($changes['sync']));
});
function type_revision_for_restore($opts){
    return hash('sha256',serialize([$opts['typography']??[],$opts['font_manager']??[],$opts['google_font_display']??null]));
}
add_action('admin_post_smartbeaver_ps_type_restore',static function(){
    type_guard();
    check_admin_referer('smartbeaver_ps_fonts');
    if(!gp_dynamic())wp_die(esc_html(sb_i('Die Typografie-Integration ist inaktiv.','The typography integration is inactive.',__('The typography integration is inactive.','smartbeaver'))));
    $backup=get_option('smartbeaver_ps_type_backup');
    $opts=sb_gp_options();
    if(!$backup||$backup['after']!==type_revision_for_restore($opts))wp_die(esc_html(sb_text('GeneratePress wurde inzwischen geändert. Wiederherstellung abgebrochen.')));
    foreach(['typography','font_manager','google_font_display'] as $key){
        if(isset($backup['old'][$key]))$opts[$key]=$backup['old'][$key];else unset($opts[$key]);
    }
    update_option('generate_settings',$opts);
    update_option('smartbeaver_ps_type',$backup['studio'],false);
    delete_option('smartbeaver_ps_type_backup');
    type_done(true);
});
// Local snapshot of the WordPress Google Fonts collection. No third-party requests from the picker.
function sb_font_list(){
    static $list;
    return $list??=json_decode(file_get_contents(__DIR__.'/google-fonts.json'),true)?:[];
}
// The picker only needs names. Ignore a missing or outdated index after a catalogue change.
function sb_font_names(){
    $file=__DIR__.'/font-families.json';
    $index=is_readable($file)?json_decode(file_get_contents($file),true):null;
    if(is_array($index['names']??null)&&($index['catalogue']??'')===hash_file('sha256',__DIR__.'/google-fonts.json')){
        return $index['names'];
    }
    return array_keys(sb_font_list());
}
function sb_google_import($family){
    if(!current_user_can('upload_files'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    $sources=sb_font_list()[$family]??[];
    if(!$sources)wp_die(esc_html(sb_text('Google-Schrift nicht verfügbar. Bitte eine andere Schrift wählen oder eine WOFF2-Datei hochladen.')));
    $stored=get_option('smartbeaver_ps_local_faces',[])[$family]??[];
    $bad=sb_text('Lokaler Import fehlgeschlagen. Bitte die Verbindung prüfen und erneut versuchen.');
    $uploads=wp_upload_dir();
    $dir=$uploads['basedir'].'/smartbeaver-fonts';
    if($uploads['error']||!wp_mkdir_p($dir))wp_die(esc_html($bad));
    foreach($sources as $key=>$path){
        if(!preg_match('~^[a-zA-Z0-9_/-]+\.woff2$~D',$path))wp_die(esc_html($bad));
        $filename=sanitize_title($family).'-'.$key.'-'.substr(hash('sha256',$path),0,16).'.woff2';
        $file=$dir.'/'.$filename;
        if(!is_file($file)){
            $r=wp_safe_remote_get('https://fonts.gstatic.com/s/'.$path,['redirection'=>0,'timeout'=>12,'limit_response_size'=>5242881]);
            if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)wp_die(esc_html($bad));
            $data=wp_remote_retrieve_body($r);
            if(strlen($data)<48||strlen($data)>5242880||substr($data,0,4)!=='wOF2'||unpack('N',substr($data,8,4))[1]!==strlen($data))wp_die(esc_html($bad));
            $tmp=$file.'.'.wp_generate_password(12,false).'.tmp';
            if(file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!sb_atomic_local_move($tmp,$file)){
                wp_delete_file($tmp);
                wp_die(esc_html($bad));
            }
        }
        $stored[$key]=$uploads['baseurl'].'/smartbeaver-fonts/'.$filename;
    }
    $faces=get_option('smartbeaver_ps_local_faces',[]);
    $faces[$family]=$stored;
    update_option('smartbeaver_ps_local_faces',$faces,false);
    if((get_option('smartbeaver_ps_local_faces',[])[$family]??[])!==$stored)wp_die(esc_html($bad));
}
function sb_font_result($name){
    wp_send_json_success(['family'=>$name,'css'=>face_css(),'weights'=>array_values(array_filter(array_keys(get_option('smartbeaver_ps_local_faces',[])[$name]??[]),'is_numeric'))]);
}
add_action('wp_ajax_smartbeaver_ps_google',static function(){
    type_guard();
    check_admin_referer('smartbeaver_ps_fonts');
    if(!current_user_can('upload_files'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    $name=sanitize_text_field(wp_unslash($_POST['family']??''));
    sb_google_import($name);
    sb_font_result($name);
});
add_action('wp_ajax_smartbeaver_ps_font_upload',static function(){
    type_guard();
    check_admin_referer('smartbeaver_ps_fonts');
    if(!current_user_can('upload_files'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    $name=sanitize_text_field(wp_unslash($_POST['family']??''));
    $weight=filter_var(wp_unslash($_POST['weight']??0),FILTER_VALIDATE_INT);
    $file=[
        'name'=>isset($_FILES['woff']['name'])&&is_string($_FILES['woff']['name'])?sanitize_file_name($_FILES['woff']['name']):'',
        'error'=>filter_var($_FILES['woff']['error']??null,FILTER_VALIDATE_INT),
        'size'=>filter_var($_FILES['woff']['size']??null,FILTER_VALIDATE_INT),
        'tmp_name'=>filter_var($_FILES['woff']['tmp_name']??'',FILTER_CALLBACK,[
            'options'=>static fn($tmp)=>is_string($tmp)&&is_uploaded_file($tmp)?$tmp:false
        ]),
        'type'=>'font/woff2',
    ];
    if(!preg_match('/^[\pL][\pL\pN _-]{0,62}$/uD',$name)||!in_array($weight,range(100,900,100),true))wp_die(esc_html(sb_text('Ungültiger Name oder Schriftschnitt.')));
    $faces=get_option('smartbeaver_ps_local_faces',[]);
    if(!isset($faces[$name])&&isset(font_catalog(sb_gp_options())[$name]))wp_die(esc_html(sb_text('Name bereits vergeben. Bitte einen eigenen Familiennamen verwenden.')));
    if(isset($faces[$name][$weight]))wp_die(esc_html(sb_text('Dieser Schnitt ist schon vorhanden.')));
    if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)
        ||!is_uploaded_file($file['tmp_name'])||!is_int($file['size']??null)||$file['size']>5242880||$file['size']<48
        ||!is_string($file['name']??null)||strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='woff2')wp_die(esc_html(sb_text('Bitte eine WOFF2-Datei bis 5 MB wählen.')));
    $header=file_get_contents($file['tmp_name'],false,null,0,12);
    if(!is_string($header)||strlen($header)!==12||substr($header,0,4)!=='wOF2'||unpack('N',substr($header,8,4))[1]!==filesize($file['tmp_name']))wp_die(esc_html(sb_text('Ungültige WOFF2-Datei.')));
    $file['name']=sanitize_title($name).'-'.$weight.'.woff2';
    require_once ABSPATH.'wp-admin/includes/file.php';
    $allow=static fn($types)=>array_merge($types,['woff2'=>'font/woff2']);
    add_filter('upload_mimes',$allow);
    try{
        $result=wp_handle_upload($file,['test_form'=>false,'mimes'=>['woff2'=>'font/woff2']]);
    }finally{
        remove_filter('upload_mimes',$allow);
    }
    if(isset($result['error']))wp_die(esc_html($result['error']));
    $faces[$name][$weight]=$result['url'];
    update_option('smartbeaver_ps_local_faces',$faces,false);
    sb_font_result($name);
});
function type_panel(){
    if(!current_user_can('edit_theme_options'))return;
    $opts=sb_gp_options();
    $catalog=font_catalog($opts);
    $local=get_option('smartbeaver_ps_type',[]);
    $dynamic=gp_dynamic();
    $sync=$dynamic&&!empty($local['sync']);
    $action=admin_url('admin-post.php');
    ?>
    <h2>Schriften</h2>
    <p><?php echo esc_html(sb_i('Wähle zuerst die Hauptschrift. Überschriften, Menü und Buttons kannst du danach einzeln anpassen.','Start with the main font. You can then adjust headings, navigation and buttons individually.',__('Start with the main font. You can then adjust headings, navigation and buttons individually.','smartbeaver'))); ?></p>
    <div class="sb-type-guide">
    <div><div aria-hidden="true"><span style="font-family:Georgia,serif">Aa</span><span style="font-family:Arial,sans-serif">Aa</span></div>
    <strong><?php echo esc_html(sb_i('Schrift wählen','Font family',__('Font family','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('„Erben“ übernimmt die Schrift des übergeordneten Bereichs.','Inherit uses the parent’s font.',__('Inherit uses the parent’s font.','smartbeaver'))); ?></p></div>
    <div><div aria-hidden="true"><span style="font-weight:400">Aa</span><span style="font-weight:700">Aa</span></div>
    <strong><?php echo esc_html(sb_i('Gewicht','Weight',__('Weight','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('400 ist normal, 700 ist fett. „Lokal“ zeigt, welche Stärken du schon hochgeladen hast.','400 is regular and 700 is bold. Local lists the weights you have uploaded.',__('400 is regular and 700 is bold. Local lists the weights you have uploaded.','smartbeaver'))); ?></p></div>
    <div><div aria-hidden="true"><span class="dashicons dashicons-smartphone"></span><span style="font-size:16px">Aa</span><span class="dashicons dashicons-desktop"></span><span style="font-size:24px">Aa</span></div>
    <strong><?php echo esc_html(sb_i('Flexible Schriftgröße','Fluid font size',__('Fluid font size','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('Lege eine Größe für Handy und Desktop fest. Dazwischen passt sich die Schrift stufenlos an. Gleiche Werte halten sie konstant.','Set sizes for phone and desktop. Text scales smoothly between them. Use equal sizes to keep it fixed.',__('Set sizes for phone and desktop. Text scales smoothly between them. Use equal sizes to keep it fixed.','smartbeaver'))); ?></p></div>
    </div>
    <p><?php echo esc_html(sb_i('Standardmäßig gilt die Schrift deines Themes. Wählst du eine Google-Schrift, wird sie beim Speichern lokal installiert.','Your theme supplies the default font. If you choose a Google font, saving installs it locally.',__('Your theme supplies the default font. If you choose a Google font, saving installs it locally.','smartbeaver'))); ?></p>
    <?php if(sb_admin_query_flag('fonts_saved'))echo '<p role="status">Gespeichert.</p>'; ?>
    
    <details class="sb-font-help"><summary><?php echo esc_html(sb_i('Schriften ergänzen und einstellen','Adding and adjusting fonts',__('Adding and adjusting fonts','smartbeaver'))); ?></summary>
    <p><?php echo esc_html(sb_i('Ergänze fehlende Stärken über „Hochladen“. Sonst verwendet der Browser die nächste verfügbare Stärke. Die flexible Größe richtet sich nach Bildschirmbreiten von 360 bis 1440 px.','Use Upload to add missing weights. Otherwise the browser selects the nearest available weight. Fluid type scales between screen widths of 360 and 1440 px.',__('Use Upload to add missing weights. Otherwise the browser selects the nearest available weight. Fluid type scales between screen widths of 360 and 1440 px.','smartbeaver'))); ?></p>
    <?php if($dynamic): ?><p><?php echo esc_html(sb_i('„GP“ zeigt die Werte von GeneratePress. Du kannst die letzte Synchronisierung rückgängig machen, solange du dort die Typografie nicht erneut änderst.','GP shows the GeneratePress values. You can undo the last sync until the typography changes in GeneratePress.',__('GP shows the GeneratePress values. You can undo the last sync until the typography changes in GeneratePress.','smartbeaver'))); ?></p><?php endif; ?>
    <p>Lokale Studio-Schriften verwenden font-display: swap. Systemschriften benötigen keinen Download.</p>
    <p><?php echo esc_html(sb_i('Eigene Schriftangaben einzelner Blöcke bleiben erhalten.','Individual blocks keep their own font settings.',__('Individual blocks keep their own font settings.','smartbeaver'))); ?></p>
    </details>
    <form method="post" action="<?php echo esc_url($action); ?>" id="hs-type" data-faces="<?php echo esc_attr(wp_json_encode(array_map(static fn($f)=>array_values(array_filter(array_keys($f),'is_numeric')),get_option('smartbeaver_ps_local_faces',[])))); ?>">
    <input type="hidden" name="action" value="smartbeaver_ps_type">
    <input type="hidden" name="revision" value="<?php echo esc_attr(type_revision($opts)); ?>">
    <?php wp_nonce_field('smartbeaver_ps_fonts');
    foreach(type_targets($opts) as $key=>$target):
        $gp=$target[3]??'';
        $chosenWeight=$sync?($target[4]??''):($local['weights'][$key]??($target[4]??''));
        $name=$sync?$gp:($local[$key]??$gp);
        ?>
        <div class="hs-type-row">
        <label for="hs-face-<?php echo esc_attr($key); ?>"><?php echo esc_html($target[0]); if($dynamic): ?><br><small>GP · <?php echo esc_html($gp?:'Geerbt'); ?></small><?php endif; ?></label>
        <select id="hs-face-<?php echo esc_attr($key); ?>" name="font[<?php echo esc_attr($key); ?>]">
        <option value=""><?php echo $key==='body'?'Theme-Standard':'Erben'; ?></option>
        <?php if($name!==''&&!isset($catalog[$name])): ?><option value="" selected disabled>Unverändert · <?php echo esc_html($name); ?></option><?php endif; ?>
        <?php foreach($catalog as $font=>$source): ?><option value="<?php echo esc_attr($font); ?>" <?php selected($name,$font); ?>><?php echo esc_html($font.' · '.$source); ?></option><?php endforeach; ?>
        </select>
        <label class="sb-weight">Gewicht
        <select name="weight[<?php echo esc_attr($key); ?>]">
        <?php foreach(sb_weights() as $w): ?>
        <option value="<?php echo esc_attr($w); ?>" <?php selected($chosenWeight,$w); ?>><?php echo esc_html([''=>'Standard','inherit'=>'Erben','normal'=>'400 · Regular','bold'=>'700 · Bold','lighter'=>'Leichter','bolder'=>'Fetter'][$w]??$w); ?></option>
        <?php endforeach; ?>
        </select></label>
        <span>Aa · Smart 0123 ÄÖÜ</span>
        <div class="sb-import-tools"><button class="button" type="button" data-import="google">Google Fonts</button><button class="button" type="button" data-import="upload">Hochladen</button></div>
        <?php
        $preset=['body'=>[16,17],'all-headings'=>[24,42],'h1'=>[38,92],'h2'=>[23,42],'primary-menu-items'=>[16,15],'buttons'=>[14,15]];
        $pair=$local['sizes'][$key]??($preset[$target[1]]??[16,18]);
        ?>
        <div class="sb-fluid">
        <label><input type="checkbox" name="fluid[<?php echo esc_attr($key); ?>]" value="1" <?php checked(isset($local['sizes'][$key])); ?>> Flexible Schriftgröße</label>
        <div class="sb-limits">
        <?php foreach(['phone'=>'Handy','desktop'=>'Desktop'] as $side=>$label): $value=$pair[$side==='phone'?0:1]; ?>
        <label><?php echo esc_html($label); ?><output><?php echo (int)$value; ?> px</output>
        <input type="range" min="10" max="120" step="1" name="<?php echo esc_attr($side.'['.$key.']'); ?>" value="<?php echo (int)$value; ?>"></label>
        <?php endforeach; ?>
        <div class="sb-sample">Aa · SmartBeaver</div>
        </div></div>
        </div>
    <?php endforeach; ?>
    <?php if($dynamic): ?>
    <p><label><input type="checkbox" name="sync" value="1" <?php checked($sync); ?>> Auch in GeneratePress speichern und dessen Google-Font-Anzeige auf „swap“ setzen</label></p>
    <p>Beim Speichern werden ausgewählte Google-Schriften lokal installiert. Mit der Synchronisierung stellt GeneratePress diese Familien auf lokale Dateien um.</p>
    <?php else: ?><p><?php echo esc_html(sb_i('Die Auswahl gilt für dein Portfolio.','These settings apply to your portfolio.',__('These settings apply to your portfolio.','smartbeaver'))); ?></p><?php endif; ?>
    <button class="button button-primary">Schriften speichern</button>
    </form>
    <?php if($dynamic&&get_option('smartbeaver_ps_type_backup')): ?>
    <form method="post" action="<?php echo esc_url($action); ?>"><input type="hidden" name="action" value="smartbeaver_ps_type_restore"><?php wp_nonce_field('smartbeaver_ps_fonts'); ?><p><button class="button">Letzte GeneratePress-Übernahme rückgängig machen</button></p></form>
    <?php endif; ?>
    <dialog id="sb-font-dialog" aria-labelledby="sb-font-title">
    <h3 id="sb-font-title">Lokale Schrift hinzufügen</h3>
    <form data-source="google" method="post">
    <input type="hidden" name="action" value="smartbeaver_ps_google">
    <?php wp_nonce_field('smartbeaver_ps_fonts','_wpnonce',false); ?>
    <p>Wähle eine Schrift aus der Liste. Der Server lädt die verfügbaren Schnitte einmalig von Google herunter. Erst „Schriften speichern“ übernimmt die Zuordnung.</p>
    <label>Schrift suchen<input type="search" list="sb-google-list" name="family" required autocomplete="off"></label>
    <datalist id="sb-google-list" data-families="<?php echo esc_attr(implode("\n",sb_font_names())); ?>"></datalist>
    <button class="button button-primary">Lokal installieren</button>
    </form>
    <form data-source="upload" method="post" enctype="multipart/form-data" action="<?php echo esc_url($action); ?>">
    <input type="hidden" name="action" value="smartbeaver_ps_font_upload">
    <?php wp_nonce_field('smartbeaver_ps_fonts'); ?>
    <p>Für jeden normalen Schnitt eine lizenzierte, statische WOFF2-Datei bis 5 MB hochladen. Für weitere Gewichte denselben Namen verwenden.</p>
    <label>Familie <input name="family" maxlength="63" required></label>
    <label>Gewicht <select name="weight"><?php foreach(range(100,900,100) as $weight)echo '<option '.selected(400,$weight,false).'>'.(int)$weight.'</option>'; ?></select></label>
    <input type="file" name="woff" accept=".woff2" required><button class="button">Schrift hinzufügen</button>
    </form>
    <p role="status" hidden></p>
    <button class="button" type="button" data-close>Schließen</button>
    </dialog>
    <?php
}

// GeneratePress can emit hints even after the font files have been localized.
function sb_font_hints($urls,$relation){
    if(!gp_dynamic()||empty(get_option('smartbeaver_ps_type',[])['sync']))return $urls;
    if(is_admin() || !is_singular(['page','post']) || !role(get_queried_object_id()) || !in_array($relation,['preconnect','dns-prefetch'],true))return $urls;
    return array_filter($urls,static function($entry){
        $href=is_array($entry)?($entry['href']??''):$entry;
        if(!is_string($href))return true;
        if(!str_contains($href,'//'))$href='//'.$href;
        $host=strtolower(rtrim((string)wp_parse_url($href,PHP_URL_HOST),'.'));
        return !in_array($host,['fonts.gstatic.com','fonts.googleapis.com'],true);
    });
}
add_filter('wp_resource_hints',__NAMESPACE__.'\\sb_font_hints',PHP_INT_MAX,2);

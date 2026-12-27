<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
function sb_ranges(){
    return [
        'grid_cols_desktop'=>[1,8,3,'Desktop'],
        'grid_cols_tablet'=>[1,6,3,'Tablet'],
        'grid_cols_mobile'=>[1,4,1,sb_i('Mobil','Mobile',__('Mobile','smartbeaver'))],
        'grid_home_scale'=>[50,140,100,sb_i('Bildgröße','Size',__('Size','smartbeaver')),'%'],
        'grid_home_gap'=>[50,180,100,sb_i('Abstand','Spacing',__('Spacing','smartbeaver')),'%'],
        'grid_home_tilt'=>[0,15,3,sb_i('Neigung','Tilt',__('Tilt','smartbeaver')),'°'],
        'grid_home_pairwidth'=>[60,100,96,sb_i('Breite des Paars','Pair width',__('Pair width','smartbeaver')),'%'],
        'grid_home_pairgap'=>[0,48,8,sb_i('Bildabstand','Photo gap',__('Photo gap','smartbeaver')),' px'],
        'grid_home_pairsplit'=>[30,70,50,sb_i('Anteil des ersten Fotos','First photo share',__('First photo share','smartbeaver')),'%'],
        'grid_home_sag'=>[0,18,8,sb_i('Durchhang','Sag',__('Sag','smartbeaver')),'%'],
        'grid_home_print'=>[45,80,66,sb_i('Bildhöhe','Print height',__('Print height','smartbeaver')),'%'],
        'grid_home_space'=>[40,220,120,sb_i('Bildabstand','Print spacing',__('Print spacing','smartbeaver')),' px'],
        'grid_home_mat'=>[0,64,32,sb_i('Passepartout','Mat width',__('Mat width','smartbeaver')),' px'],
        'grid_home_rows'=>[1,8,4,sb_i('Clean up · Max. Spalten','Clean up · Max columns',__('Clean up · Max columns','smartbeaver'))],
        'grid_home_clean_max_rows'=>[1,8,4,sb_i('Clean up · Max. Reihen','Clean up · Max rows',__('Clean up · Max rows','smartbeaver'))],
        'grid_home_mobile'=>[50,100,100,sb_i('Breite','Width',__('Width','smartbeaver')),'%'],
        'grid_home_phonegap'=>[50,180,100,sb_i('Abstand','Spacing',__('Spacing','smartbeaver')),'%'],
        'grid_home_phonetilt'=>[0,15,7,sb_i('Neigung','Tilt',__('Tilt','smartbeaver')),'°'],
        'grid_home_tabletwidth'=>[50,100,100,sb_i('Leuchttischbreite','Table width',__('Table width','smartbeaver')),'%'],
        'grid_home_tabletgap'=>[50,180,100,sb_i('Abstand','Spacing',__('Spacing','smartbeaver')),'%'],
        'grid_home_tablettilt'=>[0,15,7,sb_i('Neigung','Tilt',__('Tilt','smartbeaver')),'°']
    ];
}
function sb_ranges_ui($global,$prefix='',$custom=[],$home=false,$device='desktop'){
    echo '<div class="sb-sliders" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:16px;margin:16px 0">';
    foreach(sb_ranges() as $key=>$spec){
        if(str_starts_with($key,'grid_home_')!==$home)continue;
        if($home){
            $group=match(true){
                str_starts_with($key,'grid_home_pair')=>'pairs',
                $key==='grid_home_mobile',str_starts_with($key,'grid_home_phone')=>'phone',
                str_starts_with($key,'grid_home_tablet')=>'tablet',
                default=>'desktop'
            };
            if($group!==$device)continue;
        }
        [$min,$max,$default,$label]=$spec;
        $unit=$spec[4]??'';
        $current=$custom[$key]??$global[$key];
        $name=$prefix?$prefix.'['.$key.']':$key;
        ?>
        <div class="sb-slider" data-key="<?php echo esc_attr($key); ?>" data-base="<?php echo (int)($prefix?$global[$key]:$default); ?>" data-unit="<?php echo esc_attr($unit); ?>">
        <label style="display:block"><strong><?php echo esc_html($label); ?></strong>
        <output style="float:right"><?php echo (int)$current.esc_html($unit); ?></output>
        <input style="width:100%;margin:8px 0" type="range" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" value="<?php echo (int)$current; ?>" <?php if(!$prefix)echo 'name="'.esc_html($key).'"'; ?>></label>
        <?php if($prefix): ?><input type="hidden" data-field="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($custom[$key]??''); ?>"><?php endif; ?>
        <button type="button" class="button-link" data-standard><?php echo esc_html(sb_i('Standard','Default',__('Default','smartbeaver'))); ?> · <span></span></button>
        </div>
        <?php
    }
    echo '</div>';
}
function sb_exhibition_fields(){
    return [
        'wall'=>[sb_i('Wandfarbe','Wall',__('Wall','smartbeaver')),['ivory'=>sb_i('Warmweiß','Warm white',__('Warm white','smartbeaver')),'white'=>sb_i('Reinweiß','White',__('White','smartbeaver')),'stone'=>sb_i('Hellgrau','Pale grey',__('Pale grey','smartbeaver'))]],
        'edge'=>[sb_i('Rahmen','Frame',__('Frame','smartbeaver')),['paper'=>sb_i('Papier · weicher Schatten','Paper · soft shadow',__('Paper · soft shadow','smartbeaver')),'fine'=>sb_i('Feine Linie · 1 px','Fine line · 1 px',__('Fine line · 1 px','smartbeaver')),'flat'=>sb_i('Ohne Schatten','Flat',__('Flat','smartbeaver'))]],
        'legend'=>[sb_i('Beschriftung','Label',__('Label','smartbeaver')),['caption'=>sb_i('Nr. und Bildunterschrift','No. and caption',__('No. and caption','smartbeaver')),'index'=>sb_i('Nur Nummer','Number only',__('Number only','smartbeaver')),'off'=>sb_i('Keine','None',__('None','smartbeaver'))]]
    ];
}
function sb_clips(){
    return ['graphite'=>sb_i('Graphit','Graphite',__('Graphite','smartbeaver')),'silver'=>sb_i('Silber','Silver',__('Silver','smartbeaver')),'brass'=>sb_i('Messing','Brass',__('Brass','smartbeaver')),'wood'=>sb_i('Holz','Wood',__('Wood','smartbeaver')),'none'=>sb_i('Ohne Clip','No clip',__('No clip','smartbeaver'))];
}
function sb_clean_formats($value){
    $formats=['1:1','3:2','5:4','16:9','2:3','4:5','9:16'];
    return array_values(array_intersect($formats,is_string($value)?explode(',',$value):[]));
}
function sb_home_default_format($preferred,array $formats){
    if($preferred==='original'||$preferred===''||!$formats)return 'original';
    if($preferred==='auto'&&$formats)return 'auto';
    return in_array($preferred,$formats,true)?$preferred:$formats[0];
}
function sb_nearest_home_format($id,array $formats){
    if(!$formats)return '';
    $meta=wp_get_attachment_metadata($id);
    if(empty($meta['width'])||empty($meta['height']))return '';
    $original=$meta['width']/$meta['height'];
    $best='';
    $nearest=INF;
    foreach($formats as $format){
        [$width,$height]=array_map('intval',explode(':',$format));
        // Compare the share of the original that the crop would keep.
        $relative=($width/$height)/$original;
        $distance=abs(log($relative));
        if($distance<$nearest){
            $nearest=$distance;
            $best=$format;
        }
    }
    return $best;
}
function sb_home_layout_names($language){
    $de=$language==='de';
    return ['clean'=>'Clean Up','table'=>$de?'Leuchttisch':'Light table',
        'offset'=>$de?'Versetzte Reihen':'Staggered rows',
        'line'=>$de?'Wäscheleine':'Clothesline','exhibition'=>$de?'Ausstellung':'Exhibition',
        'pairs'=>$de?'Bilderpaare':'Picture pairs'];
}
// Ignore malformed historical values on read. Do not repair options in place.
function sb_grid_readable($value){
    if(!is_array($value))return [];
    foreach($value as $key=>$v){
        if(!is_scalar($v)){unset($value[$key]);continue;}
        if(in_array($key,['grid_home_files','grid_files'],true)&&
            (!is_string($v)||!preg_match('/^[a-zA-Z0-9_-]+(?:,[a-zA-Z0-9_-]+)*$/D',$v)))unset($value[$key]);
    }
    return $value;
}
add_filter('option_smartbeaver_ps_grid',__NAMESPACE__.'\\sb_grid_readable');
function sb_grid_defaults(){
    $result=['grid_layout'=>'masonry','grid_series_loop'=>'1','grid_files'=>'auto','grid_home_files'=>'auto','grid_home_style'=>'table','grid_home_phone'=>'auto'];
    $result+=['grid_home_clip'=>'graphite','grid_home_cord'=>'#817d75','grid_home_density'=>'3'];
    $result+=['grid_home_tablet'=>'auto','grid_home_tabletdensity'=>'4'];
    $result+=['grid_home_clean_formats'=>'','grid_home_default_format'=>'original','grid_home_clean_scroll'=>'down'];
    $result+=['grid_home_clean_down_layout'=>'grid','grid_home_clean_right_layout'=>'masonry'];
    $result+=['grid_home_clean_photo_format'=>'original'];
    foreach(sb_ranges() as $key=>$spec)$result[$key]=(string)$spec[2];
    foreach(sb_exhibition_fields() as $key=>[, $choices])$result['grid_home_'.$key]=array_key_first($choices);
    foreach(['wide','phone'] as $side){
        foreach(['top','right','bottom','left','x','y'] as $key){
            $vertical=in_array($key,['top','bottom'],true);
            $result["grid_{$side}_{$key}"]=$side==='wide'?($key==='x'||$key==='y'?'1.35':'3'):($vertical?'20':'0');
        }
        $result['grid_'.$side.'_unit']=$side==='wide'?'vw':'px';
    }
    return $result;
}
function sb_nav_ranges(){
    return [
        'menu_alpha'=>[0,100,78,'%',sb_i('Deckkraft','Opacity',__('Opacity','smartbeaver'))],
        'menu_blur'=>[0,28,14,'px',sb_i('Unschärfe','Blur',__('Blur','smartbeaver'))],
        'menu_border'=>[0,4,1,'px',sb_i('Randstärke','Border width',__('Border width','smartbeaver'))],
        'menu_radius'=>[0,30,2,'px',sb_i('Eckenradius des Hauptmenüs','Main menu corner radius',__('Main menu corner radius','smartbeaver'))],
        'menu_pad'=>[0,32,14,'px',sb_i('Innenabstand','Padding',__('Padding','smartbeaver'))],
        'menu_gap'=>[4,60,24,'px',sb_i('Linkabstand','Link spacing',__('Link spacing','smartbeaver'))],
    ];
}
function sb_nav_defaults(){
    $defaults=['menu_style'=>'auto','menu_wrap'=>'brackets','menu_align'=>'center','menu_limit'=>'1360','menu_paper'=>'#ffffff','menu_text'=>'#191919','menu_rule'=>'#d6d5d1'];
    $defaults+=['menu_sub_radius'=>'auto','menu_joined'=>'0'];
    foreach(sb_nav_ranges() as $key=>$range)$defaults[$key]=(string)$range[2];
    return $defaults;
}
function sb_nav_css($settings){
    $limit=max(960,min(1920,(int)($settings['menu_limit']??1360)));
    $css='#hs-site{--sb-head-limit:'.$limit.'px}';
    $radius=$settings['menu_sub_radius']??'auto';
    if($radius!=='auto')$css.='#hs-site #hs-nav{--sb-sub-radius:'.max(0,min(32,(int)$radius)).'px}';
    if($settings['menu_style']!=='custom')return $css;
    return $css.'#hs-site #hs-nav{'.sb_menu_surface_css($settings).'}';
}
// Both navigation bars use the same menu settings, including glass contrast.
function sb_menu_surface_css($settings){
    $paper=sanitize_hex_color($settings['menu_paper'])?:'#ffffff';
    if(strlen($paper)===4)$paper=preg_replace('/[0-9a-f]/i','$0$0',$paper);
    $rgb=sscanf($paper,'#%02x%02x%02x');
    $linear=array_map(static function($component){
        $v=$component/255;
        return $v<=.04045?$v/12.92:(($v+.055)/1.055)**2.4;
    },$rgb);
    $icon_ink=$linear[0]*.2126+$linear[1]*.7152+$linear[2]*.0722>.179?'#000':'#fff';
    // At low opacity keep the lettering legible on dark or light photos.
    // Apply the same backdrop treatment to both halves, including when closed.
    $glass='blur(var(--sb-blur))';
    if((int)$settings['menu_blur']>0&&(int)$settings['menu_alpha']<60)
        $glass.=$icon_ink==='#000'?' contrast(.32) brightness(1.8)':' contrast(.45) brightness(.53)';
    return sb_nav_surface_properties($settings).'--sb-icon-ink:'.$icon_ink.';--sb-glass-filter:'.$glass.';';
}
function sb_nav_surface_properties($settings){
    $css='';
    foreach(['paper','text','rule'] as $name)$css.='--sb-'.$name.':'.(sanitize_hex_color($settings['menu_'.$name])?:'#ffffff').';';
    foreach(sb_nav_ranges() as $key=>[$min,$max,$base,$unit])$css.='--sb-'.substr($key,5).':'.max($min,min($max,(int)$settings[$key])).$unit.';';
    return $css;
}
function sb_links_default(){
    return ['nav_current'=>'line','nav_hover'=>'line','body_current'=>'line','body_hover'=>'line','mark_color'=>'#ffe597']+sb_nav_defaults();
}
function sb_link_marks($settings){
    $color=sanitize_hex_color($settings['mark_color'])?:'#ffe597';
    $rgb=sscanf($color,'#%02x%02x%02x');
    $ink=($rgb[0]*54+$rgb[1]*183+$rgb[2]*19)<32768?'white':'black';
    return ['none'=>'text-decoration:none','line'=>'text-decoration:underline;text-underline-offset:4px',
        'bold'=>'text-decoration:none;font-weight:700','mark'=>'text-decoration:none;background:'.$color.';color:'.$ink];
}
function sb_layout_values($fields,$kind){
    $ranges=sb_ranges();
    $choices=sb_exhibition_fields();
    $navRanges=sb_nav_ranges();
    $values=$kind==='grid'?sb_grid_defaults():sb_links_default();
    if($kind==='grid'&&!isset($fields['grid_home_phone'],$fields['grid_home_tablet'])){
        // Keep per-device settings when loading designs saved before 1.12.
        $fields+=array_intersect_key(get_option('smartbeaver_ps_grid',[]),array_flip(['grid_home_phone','grid_home_density','grid_home_phonegap','grid_home_phonetilt',
            'grid_home_tablet','grid_home_tabletdensity','grid_home_tabletwidth','grid_home_tabletgap','grid_home_tablettilt']));
    }
    if($kind==='links'){
        // Keep placement and submenu settings when importing an older design or submitting an old tab.
        $fields+=array_intersect_key(get_option('smartbeaver_ps_links',[]),array_flip(['menu_align','menu_limit','menu_sub_radius','menu_joined']));
    }
    if($kind==='grid'&&!array_key_exists('grid_home_clean_formats',$fields)){
        $fields+=array_intersect_key(get_option('smartbeaver_ps_grid',[]),['grid_home_clean_formats'=>true,'grid_home_default_format'=>true]);
    }
    if($kind==='grid'){
        $fields+=array_intersect_key(get_option('smartbeaver_ps_grid',[]),array_fill_keys([
            'grid_home_pairwidth','grid_home_pairgap','grid_home_pairsplit',
            'grid_home_clean_scroll','grid_home_clean_down_layout','grid_home_clean_right_layout','grid_home_clean_max_rows','grid_home_clean_photo_format','grid_series_loop',
        ],true));
    }
    foreach($values as $key=>$v){
        $value=$fields[$key]??$v;
        if(!is_string($value))wp_die('Invalid setting');
        if($kind==='links'){
            if(isset($navRanges[$key])){
                [$min,$max]=$navRanges[$key];
                $valid=ctype_digit($value)&&(int)$value>=$min&&(int)$value<=$max;
            }else $valid=match($key){
                'menu_style'=>in_array($value,['auto','custom'],true),
                'menu_sub_radius'=>$value==='auto'||(ctype_digit($value)&&(int)$value<=32),
                'menu_joined'=>in_array($value,['0','1'],true),
                'menu_align'=>in_array($value,['center','right'],true),
                'menu_limit'=>ctype_digit($value)&&(int)$value>=960&&(int)$value<=1920,
                'menu_wrap'=>in_array($value,['plain','brackets'],true),
                'mark_color','menu_paper','menu_text','menu_rule'=>preg_match('/^#[a-f0-9]{6}$/iD',$value),
                default=>in_array($value,['none','line','bold','mark'],true)
            };
            if(!$valid)wp_die('Invalid link style');
        }elseif(in_array($key,['grid_files','grid_home_files'],true)){
            if(!preg_match('/^[a-zA-Z0-9_-]+(?:,[a-zA-Z0-9_-]+)*$/D',$value)||strlen($value)>2048)wp_die('Invalid sizes');
            $list=explode(',',$value);
            if(in_array('full',$list,true)||(count($list)>1&&array_intersect(['thumbnail','auto'],$list)))wp_die('Invalid sizes');
        }elseif($key==='grid_home_clean_formats'){
            $value=implode(',',sb_clean_formats($value));
        }elseif($key==='grid_home_default_format'){
            $value=sb_home_default_format($value,sb_clean_formats($values['grid_home_clean_formats']));
        }elseif($key==='grid_series_loop'){
            if(!in_array($value,['0','1'],true))wp_die('Invalid series viewer setting');
        }elseif($key==='grid_home_clean_scroll'){
            if(!in_array($value,['down','right'],true))wp_die('Invalid Clean up scroll direction');
        }elseif($key==='grid_home_clean_photo_format'){
            if(!in_array($value,['original','homepage'],true))wp_die('Invalid Clean up photo format');
        }elseif(isset($ranges[$key])){
            [$min,$max]=$ranges[$key];
            if(!ctype_digit($value)||(int)$value<$min||(int)$value>$max)wp_die(esc_html(sb_i('Reglerwert prüfen.','Check slider value.',__('Check slider value.','smartbeaver'))));
        }elseif($key==='grid_home_clip'){
            if(!isset(sb_clips()[$value]))wp_die('Invalid clip');
        }elseif($key==='grid_home_cord'){
            if(!preg_match('/^#[a-f0-9]{6}$/iD',$value))wp_die('Invalid line color');
        }elseif($key==='grid_home_density'){
            if(!in_array($value,['2','3','4'],true))wp_die('Invalid phone density');
        }elseif($key==='grid_home_tabletdensity'){
            if(!in_array($value,['3','4','5'],true))wp_die('Invalid tablet density');
        }elseif($key==='grid_home_phone'||$key==='grid_home_tablet'){
            if(!in_array($value,['auto','table','offset'],true))wp_die('Invalid vertical layout');
        }elseif($key==='grid_home_style'){
            if($value==='clean'||!isset(sb_home_layout_names('en')[$value]))wp_die('Invalid shuffle layout');
        }elseif(str_starts_with($key,'grid_home_')&&isset($choices[substr($key,10)])){
            if(!isset($choices[substr($key,10)][1][$value]))wp_die('Invalid exhibition setting');
        }elseif(in_array($key,['grid_layout','grid_home_clean_down_layout','grid_home_clean_right_layout'],true)){
            if(!in_array($value,['masonry','grid'],true))wp_die('Invalid layout');
        }elseif(str_ends_with($key,'_unit')){
            if(!in_array($value,['vw','px'],true))wp_die('Invalid unit');
        }else{
            $unit=$fields[str_starts_with($key,'grid_phone_')?'grid_phone_unit':'grid_wide_unit']??'px';
            if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$value)||(float)$value>($unit==='vw'?30:300))wp_die(esc_html(sb_i('Bitte die Abstände prüfen.','Check the spacing values.',__('Check the spacing values.','smartbeaver'))));
        }
        $values[$key]=$value;
    }
    if($kind==='grid'&&(array_key_exists('grid_home_primary',$fields)||array_key_exists('grid_home_secondary',$fields))){
        $first=$fields['grid_home_primary']??null;
        $second=$fields['grid_home_secondary']??null;
        if(!is_string($first)||!is_string($second)||!sb_valid_series_views($first,$second)){
            wp_die(esc_html(sb_i('Wähle zwei verschiedene Layouts oder „Kein zweites Layout“.','Choose two different layouts or “No second layout”.',__('Choose two different layouts or “No second layout”.','smartbeaver'))));
        }
        if(($fields['grid_home_mode']??'custom')!=='legacy'||sb_home_views($values)!==[$first,$second]){
            $values=sb_home_layout_settings($values,$first,$second);
        }
    }
    return $values;
}
function sb_grid_panel(){
    $vals=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $start=sb_buttons()['start'];
    [$primary,$secondary]=sb_home_views($vals);
    $enabled_formats=sb_clean_formats($vals['grid_home_clean_formats']);
    $default_format=sb_home_default_format($vals['grid_home_default_format'],$enabled_formats);
    $format_groups=[
        sb_i('Quadrat','Square',__('Square','smartbeaver'))=>['1:1'],
        sb_i('Querformat','Landscape',__('Landscape','smartbeaver'))=>['3:2','5:4','16:9'],
        sb_i('Hochformat','Portrait',__('Portrait','smartbeaver'))=>['2:3','4:5','9:16'],
    ];
    ?>
    <div class="hs-section" data-tab="grid">
    <div class="sb-layout-heading">
    <h2><?php echo esc_html(sb_i('Galerielayouts','Gallery layouts',__('Gallery layouts','smartbeaver'))); ?></h2>
    <div class="sb-layout-choice">
    <button type="button" aria-controls="sb-home-panel" aria-pressed="true" data-jump-shuffle><?php echo esc_html(sb_i('Vollbild','Fullscreen',__('Fullscreen','smartbeaver'))); ?></button>
    <button type="button" aria-controls="sb-series-panel" aria-pressed="false"><?php echo esc_html(sb_i('Serien','Series',__('Series','smartbeaver'))); ?></button>
    </div></div>
    <?php if(sb_admin_query_flag('grid_saved'))echo '<p role="status">'.esc_html(sb_i('Galerieeinstellungen gespeichert.','Gallery settings saved.',__('Gallery settings saved.','smartbeaver'))).'</p>'; ?>
    <form method="post" id="sb-grid" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('smartbeaver_ps_grid'); ?><input type="hidden" name="action" value="smartbeaver_ps_grid">
    <div class="sb-area-body" id="sb-series-panel" hidden>
    <div class="sb-tools">
    <label><?php echo esc_html(sb_i('Standardansicht','Default layout',__('Default layout','smartbeaver'))); ?> <select name="grid_layout"><option value="masonry" <?php selected($vals['grid_layout'],'masonry'); ?>>Masonry</option><option value="grid" <?php selected($vals['grid_layout'],'grid'); ?>><?php echo esc_html(sb_i('Raster','Grid',__('Grid','smartbeaver'))); ?></option></select></label>
    <button class="button" type="button" data-try-series="all"><?php echo esc_html(sb_i('Layout ausprobieren','Try layout',__('Try layout','smartbeaver'))); ?></button>
    </div>
    <p><?php echo esc_html(sb_i('Masonry behält die Bildformate bei. Das Raster zeigt quadratische Ausschnitte. Im Seiteneditor kannst du die Ansicht je Serie ändern.','Masonry keeps image proportions. Grid uses square thumbnails. Override the layout for each series in the page editor.',__('Masonry keeps image proportions. Grid uses square thumbnails. Override the layout for each series in the page editor.','smartbeaver'))); ?></p>
    <p><label><?php echo esc_html(sb_i('Im Vollbild durch alle öffentlichen Menüserien blättern','Browse all public menu series in full screen',__('Browse all public menu series in full screen','smartbeaver'))); ?>
        <select name="grid_series_loop">
            <option value="1" <?php selected($vals['grid_series_loop'],'1'); ?>><?php echo esc_html(sb_i('Ein','On',__('On','smartbeaver'))); ?></option>
            <option value="0" <?php selected($vals['grid_series_loop'],'0'); ?>><?php echo esc_html(sb_i('Aus','Off',__('Off','smartbeaver'))); ?></option>
        </select>
    </label></p>
    <h3><?php echo esc_html(sb_i('Spalten pro Gerät','Columns by device',__('Columns by device','smartbeaver'))); ?></h3>
    <p><?php echo esc_html(sb_i('Desktop ab 1.025 px, Tablet von 701 bis 1.024 px, Mobil bis 700 px. Tablet verwendet die Desktop-Abstände.','Desktop from 1025 px, tablet 701–1024 px, mobile up to 700 px. Tablets use desktop spacing.',__('Desktop from 1025 px, tablet 701–1024 px, mobile up to 700 px. Tablets use desktop spacing.','smartbeaver'))); ?></p>
    <?php sb_ranges_ui($vals); ?>
    <details class="sb-margins"><summary><?php echo esc_html(sb_i('Ränder und Bildabstände','Margins and spacing',__('Margins and spacing','smartbeaver'))); ?></summary>
    <div class="sb-pair">
    <?php foreach(['wide'=>'Desktop','phone'=>sb_i('Handy','Phone',__('Phone','smartbeaver'))] as $device=>$name):
    $stem="grid_{$device}_"; ?>
    <fieldset><legend><?php echo esc_html($name); ?></legend>
    <label><?php echo esc_html(sb_i('Einheit','Unit',__('Unit','smartbeaver'))); ?> <select name="<?php echo esc_attr($stem); ?>unit">
    <?php foreach(['px','vw'] as $unit)echo '<option '.selected($vals[$stem.'unit'],$unit,false).'>'.esc_html($unit).'</option>'; ?>
    </select></label>
    <?php foreach(['top'=>sb_i('Oben','Top',__('Top','smartbeaver')),'right'=>sb_i('Rechts','Right',__('Right','smartbeaver')),'bottom'=>sb_i('Unten','Bottom',__('Bottom','smartbeaver')),'left'=>sb_i('Links','Left',__('Left','smartbeaver')),'x'=>sb_i('Spaltenabstand','Column gap',__('Column gap','smartbeaver')),'y'=>sb_i('Bildabstand vertikal','Vertical gap',__('Vertical gap','smartbeaver'))] as $key=>$label): ?>
    <label><?php echo esc_html($label); ?><input type="number" step="0.01" min="0" max="300" required name="<?php echo esc_attr($stem).esc_html($key); ?>" value="<?php echo esc_attr($vals[$stem.$key]); ?>"></label>
    <?php endforeach; ?>
    <div class="sb-tools">
    <button type="button" class="button" data-space="zero"><?php echo esc_html(sb_i('Randlos','Edge to edge',__('Edge to edge','smartbeaver'))); ?></button>
    <button type="button" class="button" data-space="reset"><?php echo esc_html(sb_i('Standard','Default',__('Default','smartbeaver'))); ?></button></div>
    </fieldset>
    <?php endforeach; ?></div>
    </details>
    <?php $previews=[];
    sb_source_controls($vals,'*','',[],$previews);
    sb_page_table($previews); ?>
    </div><div class="sb-area-body" id="sb-home-panel">
    <div class="sb-tools">
    <label><strong><?php echo esc_html(sb_i('Startseite · erstes Layout','Homepage · first layout',__('Homepage · first layout','smartbeaver'))); ?></strong>
    <select name="grid_home_style">
    <?php foreach(array_diff_key(sb_home_layout_names(sb_languages()['admin']),['clean'=>true]) as $value=>$label): ?>
    <option value="<?php echo esc_attr($value); ?>" <?php selected($vals['grid_home_style'],$value); ?>><?php echo esc_html($label); ?></option>
    <?php endforeach; ?>
    </select></label>
    <label data-clean-start><?php echo esc_html(sb_i('Startansicht','Opening view',__('Opening view','smartbeaver'))); ?>
    <select name="grid_home_start">
        <option value="clean" <?php selected($start,'clean'); ?>>Clean up</option>
        <option value="shuffle" <?php selected($start,'shuffle'); ?>><?php echo esc_html(sb_i('Gewähltes Layout','Selected layout',__('Selected layout','smartbeaver'))); ?></option>
    </select></label>
    <button type="button" class="button" id="sb-shuffle-preview"><?php echo esc_html(sb_i('Layout ausprobieren','Try layout',__('Try layout','smartbeaver'))); ?></button>
    </div>
    <div class="sb-desktop-pair">
        <input type="hidden" name="grid_home_mode" value="<?php echo isset($vals['grid_home_primary'])?'custom':'legacy'; ?>">
        <?php sb_fullscreen_choices(compact('primary','secondary'),sb_i('Startseite','Homepage',__('Homepage','smartbeaver')),true); ?>
        <p class="description" aria-live="polite"></p>
    </div>
    <div class="sb-pairs-jump" hidden>
        <div class="sb-pair-sample" hidden aria-hidden="true"><img alt=""><img alt=""></div>
        <div><strong><?php echo esc_html(sb_i('Bilderpaare','Picture pairs',__('Picture pairs','smartbeaver'))); ?></strong>
        <span data-pair-status aria-live="polite"></span></div>
        <a href="#pairs" class="button"><?php echo esc_html(sb_i('Bilderpaare bearbeiten','Edit picture pairs',__('Edit picture pairs','smartbeaver'))); ?></a>
    </div>
    <div data-pair-settings hidden><?php sb_ranges_ui($vals,'',[],true,'pairs'); ?></div>
    <div data-clean-settings>
    <div data-clean-options>
    <p><label><strong><?php echo esc_html(sb_i('Clean up · Scrollrichtung','Clean up · Scroll direction',__('Clean up · Scroll direction','smartbeaver'))); ?></strong>
        <select name="grid_home_clean_scroll">
            <option value="down" <?php selected($vals['grid_home_clean_scroll'],'down'); ?>><?php echo esc_html(sb_i('Nach unten','Down',__('Down','smartbeaver'))); ?></option>
            <option value="right" <?php selected($vals['grid_home_clean_scroll'],'right'); ?>><?php echo esc_html(sb_i('Nach rechts','Right',__('Right','smartbeaver'))); ?></option>
        </select>
    </label></p>
    <?php foreach(['down','right'] as $axis):
        $field='grid_home_clean_'.$axis.'_layout'; ?>
    <p data-clean-axis="<?php echo esc_attr($axis); ?>" <?php if($vals['grid_home_clean_scroll']!==$axis)echo 'hidden'; ?>>
        <label><strong><?php echo esc_html(sb_i('Clean up · Anordnung','Clean up · Arrangement',__('Clean up · Arrangement','smartbeaver'))); ?></strong>
            <select name="<?php echo esc_attr($field); ?>">
                <option value="masonry" <?php selected($vals[$field],'masonry'); ?>>Masonry</option>
                <option value="grid" <?php selected($vals[$field],'grid'); ?>><?php echo esc_html(sb_i('Raster','Grid',__('Grid','smartbeaver'))); ?></option>
            </select>
        </label>
    </p>
    <?php endforeach; ?>
    <p><label><strong><?php echo esc_html(sb_i('Clean up · Bildformat','Clean up · Photo format',__('Clean up · Photo format','smartbeaver'))); ?></strong>
        <select name="grid_home_clean_photo_format">
            <option value="original" <?php selected($vals['grid_home_clean_photo_format'],'original'); ?>><?php echo esc_html(sb_i('Originalformat','Original proportions',__('Original proportions','smartbeaver'))); ?></option>
            <option value="homepage" <?php selected($vals['grid_home_clean_photo_format'],'homepage'); ?>><?php echo esc_html(sb_i('Vollbild-Standardformat','Default fullscreen format',__('Default fullscreen format','smartbeaver'))); ?></option>
        </select>
    </label></p>
    </div>
    <p><?php echo esc_html(sb_i('Die gewählten Formate stehen in der Vorschau zur Auswahl. Mit „Automatisch“ verwendet jedes Foto das freigegebene Format, das seinem Original am nächsten kommt. Clean up kann die Originalformate direkt anzeigen.','The selected formats are available in the preview. With Automatic, each photo uses the allowed format closest to its original. Clean up can display the original proportions directly.',__('The selected formats are available in the preview. With Automatic, each photo uses the allowed format closest to its original. Clean up can display the original proportions directly.','smartbeaver'))); ?></p>
    <input type="hidden" name="grid_home_clean_formats" value="<?php echo esc_attr($vals['grid_home_clean_formats']); ?>">
    <div class="sb-clean-formats" role="group" aria-label="<?php echo esc_attr(sb_i('Bildformate für Vollbild','Fullscreen photo formats',__('Fullscreen photo formats','smartbeaver'))); ?>">
    <?php foreach($format_groups as $orientation=>$formats): ?>
        <div><strong><?php echo esc_html($orientation); ?></strong>
        <?php foreach($formats as $format): ?>
        <label><input type="checkbox" value="<?php echo esc_attr($format); ?>" data-clean-format <?php checked(in_array($format,$enabled_formats,true)); ?>> <?php echo esc_html($format); ?></label>
        <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <p><label><?php echo esc_html(sb_i('Vollbild-Standardformat','Default fullscreen format',__('Default fullscreen format','smartbeaver'))); ?>
        <select name="grid_home_default_format">
        <option value="original" <?php selected($default_format,'original'); ?>><?php echo esc_html(sb_i('Originalformat','Original proportions',__('Original proportions','smartbeaver'))); ?></option>
        <option value="auto" <?php selected($default_format,'auto'); ?> <?php if(!$enabled_formats)echo ' hidden disabled'; ?>><?php echo esc_html(sb_i('Automatisch · nächstes Originalformat','Automatic · closest to original',__('Automatic · closest to original','smartbeaver'))); ?></option>
        <?php foreach(array_merge(...array_values($format_groups)) as $format): ?>
        <option value="<?php echo esc_attr($format); ?>" <?php selected($default_format,$format); ?> <?php if(!in_array($format,$enabled_formats,true))echo ' hidden disabled'; ?>><?php echo esc_html($format); ?></option>
        <?php endforeach; ?>
        </select>
    </label></p>
    </div>
    <p data-table-note><?php echo esc_html(sb_i('Auf dem freien Leuchttisch dürfen sich Fotos überlappen. Versetzte Reihen halten die Bilder getrennt.','Photos can overlap on the free light table. Staggered rows keep them separate.',__('Photos can overlap on the free light table. Staggered rows keep them separate.','smartbeaver'))); ?></p>
    <div data-line-settings hidden>
    <p><?php echo esc_html(sb_i('Wähle einen Clip und die Farbe der Leine. Auf dem Handy hängt jedes Foto an einer eigenen Leine.','Choose a clip and a line color. On phones, each print hangs from its own line.',__('Choose a clip and a line color. On phones, each print hangs from its own line.','smartbeaver'))); ?></p>
    <label><strong><?php echo esc_html(sb_i('Clip','Clip',__('Clip','smartbeaver'))); ?></strong>
    <select name="grid_home_clip">
    <?php foreach(sb_clips() as $id=>$title): ?>
    <option value="<?php echo esc_attr($id); ?>" <?php selected($vals['grid_home_clip'],$id); ?>><?php echo esc_html($title); ?></option>
    <?php endforeach; ?>
    </select></label>
    <div class="sb-tools sb-cord">
    <label><strong><?php echo esc_html(sb_i('Leinenfarbe','Line color',__('Line color','smartbeaver'))); ?></strong> <input type="color" name="grid_home_cord" value="<?php echo esc_attr($vals['grid_home_cord']); ?>"></label>
    <?php foreach(['#343537'=>sb_i('Anthrazit','Charcoal',__('Charcoal','smartbeaver')),'#817d75'=>sb_i('Steingrau','Stone grey',__('Stone grey','smartbeaver')),'#b9bdbe'=>sb_i('Silbergrau','Silver grey',__('Silver grey','smartbeaver')),'#ab9062'=>sb_i('Champagner','Champagne',__('Champagne','smartbeaver')),'#d7cdbb'=>sb_i('Leinen','Linen',__('Linen','smartbeaver'))] as $color=>$title): ?>
    <button type="button" class="button" data-cord="<?php echo esc_attr($color); ?>" style="--swatch:<?php echo esc_attr($color); ?>"><?php echo esc_html($title); ?></button>
    <?php endforeach; ?>
    </div></div>
    <div data-exhibition hidden>
    <p><?php echo esc_html(sb_i('Die Ausstellung richtet die Fotos auf einer gemeinsamen Mittelachse aus. Die Bildhöhe passt sich dem verfügbaren Platz an. Auf dem Handy stehen die Bilder untereinander.','Exhibition aligns prints along a common centre line. Height adapts to the available space. On phones the prints stack vertically.',__('Exhibition aligns prints along a common centre line. Height adapts to the available space. On phones the prints stack vertically.','smartbeaver'))); ?></p>
    <div class="sb-tools">
    <?php foreach(sb_exhibition_fields() as $key=>[$title,$choices]): ?>
    <label><strong><?php echo esc_html($title); ?></strong>
    <select name="grid_home_<?php echo esc_attr($key); ?>">
    <?php foreach($choices as $value=>$label): ?>
    <option value="<?php echo esc_attr($value); ?>" <?php selected($vals['grid_home_'.$key],$value); ?>><?php echo esc_html($label); ?></option>
    <?php endforeach; ?>
    </select></label>
    <?php endforeach; ?>
    </div></div>
    <?php sb_ranges_ui($vals,'',[],true); ?>
    <?php foreach(['phone','tablet'] as $device):
        $tablet=$device==='tablet';
        $field='grid_home_'.$device;
        $density=$tablet?'grid_home_tabletdensity':'grid_home_density';
        $sizes=$tablet?[3,4,5]:[2,3,4];
        $labels=[sb_i('Groß','Large',__('Large','smartbeaver')),sb_i('Kompakt','Compact',__('Compact','smartbeaver')),sb_i('Klein','Small',__('Small','smartbeaver'))]; ?>
    <section class="sb-vertical-layout sb-<?php echo esc_attr($device); ?>-layout">
    <div class="sb-tools">
    <label><strong><?php echo $tablet?esc_html(sb_i('iPad im Hochformat','Portrait iPad',__('Portrait iPad','smartbeaver'))):esc_html(sb_i('Handy','Phone',__('Phone','smartbeaver'))); ?></strong>
    <select name="<?php echo esc_attr($field); ?>">
    <?php foreach(['auto'=>$tablet?sb_i('Wie Desktop','Use desktop layout',__('Use desktop layout','smartbeaver')):sb_i('Einzelbilder untereinander','Single column',__('Single column','smartbeaver')),'table'=>sb_i('Leuchttisch','Light table',__('Light table','smartbeaver')),'offset'=>sb_i('Versetzte Reihen','Staggered rows',__('Staggered rows','smartbeaver'))] as $value=>$label): ?>
    <option value="<?php echo esc_attr($value); ?>" <?php selected($vals[$field],$value); ?>><?php echo esc_html($label); ?></option>
    <?php endforeach; ?>
    </select></label>
    <button type="button" class="button" id="sb-<?php echo esc_attr($device); ?>-preview" hidden><?php echo $tablet?esc_html(sb_i('iPad-Vorschau','iPad preview',__('iPad preview','smartbeaver'))):esc_html(sb_i('Handy-Vorschau','Phone preview',__('Phone preview','smartbeaver'))); ?></button>
    </div>
    <p data-layout-note aria-live="polite"><?php echo esc_html(sb_i('Scrolle nach unten. Unten rechts wechselst du zwischen Leuchttisch und Einzelbildern.','Scroll down. Use the bottom-right button to switch between the light table and a single column.',__('Scroll down. Use the bottom-right button to switch between the light table and a single column.','smartbeaver'))); ?></p>
    <label class="sb-density"><strong><?php echo esc_html(sb_i('Bildgröße','Photo size',__('Photo size','smartbeaver'))); ?></strong>
    <select name="<?php echo esc_attr($density); ?>">
    <?php foreach($sizes as $i=>$value): ?>
    <option value="<?php echo esc_attr($value); ?>" <?php selected($vals[$density],$value); ?>><?php echo esc_html($labels[$i].' · '.$value.sb_i(' nebeneinander',' across')); ?></option>
    <?php endforeach; ?>
    </select></label>
    <?php sb_ranges_ui($vals,'',[],true,$device); ?>
    </section>
    <?php endforeach; ?>
    <?php sb_source_controls($vals,'home','',[],$previews); ?>
    </div>
    <p><button class="button button-primary"><?php echo esc_html(sb_i('Galerieeinstellungen speichern','Save gallery settings',__('Save gallery settings','smartbeaver'))); ?></button></p>
    </form></div>
    <?php
}
function sb_link_panel(){
    $values=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $sub_radius=$values['menu_sub_radius']==='auto'?($values['menu_style']==='custom'?$values['menu_radius']:10):$values['menu_sub_radius'];
    ?>
    <div id="sb-links">
    <div class="sb-menu-stage"><div class="hs-menu-preview" aria-live="polite"></div></div>
    <div class="sb-sub-sample"></div>
    <fieldset class="sb-position">
    <legend><?php echo esc_html(sb_i('Website-Breite und Menüposition','Site width and menu position',__('Site width and menu position','smartbeaver'))); ?></legend>
    <div class="sb-tools">
    <label><?php echo esc_html(sb_i('Ausrichtung','Alignment',__('Alignment','smartbeaver'))); ?> <select name="menu_align">
    <?php foreach(['center'=>sb_i('Mittig','Centered',__('Centered','smartbeaver')),'right'=>sb_i('Rechts','Right',__('Right','smartbeaver'))] as $key=>$title)echo '<option value="'.esc_attr($key).'" '.selected($values['menu_align'],$key,false).'>'.esc_html($title).'</option>'; ?>
    </select></label>
    <?php foreach([1120=>sb_i('Kompakt','Compact',__('Compact','smartbeaver')),1360=>sb_i('Standard','Standard',__('Standard','smartbeaver')),1600=>sb_i('Weit','Wide',__('Wide','smartbeaver'))] as $w=>$label): ?>
    <button class="button" type="button" data-limit="<?php echo esc_attr($w); ?>"><?php echo esc_html($label).' · '.esc_html($w).' px'; ?></button>
    <?php endforeach; ?>
    </div>
    <label class="sb-limit"><?php echo esc_html(sb_i('Maximale Website-Breite','Maximum site width',__('Maximum site width','smartbeaver'))); ?>
    <input type="range" name="menu_limit" min="960" max="1920" value="<?php echo esc_attr($values['menu_limit']); ?>"><output><?php echo (int)$values['menu_limit']; ?> px</output></label>
    <p><?php echo esc_html(sb_i('Die Startseitengalerie nutzt immer die volle Fensterbreite. Diese Grenze gilt für Unterseiten, Kopfzeile und Bedienelemente.','The homepage gallery always spans the window. This limit applies to inner pages, the header and controls.',__('The homepage gallery always spans the window. This limit applies to inner pages, the header and controls.','smartbeaver'))); ?></p>
    </fieldset>
    <h3><?php echo esc_html(sb_i('Menüstil','Menu style',__('Menu style','smartbeaver'))); ?></h3>
    <div class="sb-looks" role="group" aria-label="<?php echo esc_attr(sb_i('Menüstil','Menu style',__('Menu style','smartbeaver'))); ?>">
    <?php foreach(['auto'=>sb_i('Transparent','Transparent',__('Transparent','smartbeaver')),'glass'=>sb_i('Mattglas','Frosted glass',__('Frosted glass','smartbeaver')),'paper'=>sb_i('Papier','Paper',__('Paper','smartbeaver')),'ink'=>sb_i('Tusche','Ink',__('Ink','smartbeaver'))] as $look=>$title): ?>
    <button type="button" data-look="<?php echo esc_attr($look); ?>"><span aria-hidden="true"><i></i></span><?php echo esc_html($title); ?></button>
    <?php endforeach; ?>
    </div>
    <div class="sb-tools sb-menu-options">
    <label><?php echo esc_html(sb_i('Menüfläche','Menu surface',__('Menu surface','smartbeaver'))); ?> <select name="menu_style">
    <?php foreach(['auto'=>sb_i('Transparent · automatische Schriftfarbe','Transparent · automatic text color',__('Transparent · automatic text color','smartbeaver')),'custom'=>sb_i('Eigener Stil','Custom',__('Custom','smartbeaver'))] as $key=>$text)echo '<option value="'.esc_attr($key).'" '.selected($values['menu_style'],$key,false).'>'.esc_html($text).'</option>'; ?>
    </select></label>
    <label><?php echo esc_html(sb_i('Beschriftung','Labels',__('Labels','smartbeaver'))); ?> <select name="menu_wrap">
    <?php foreach(['brackets'=>sb_i('[ Mit Klammern ]','[ With brackets ]',__('[ With brackets ]','smartbeaver')),'plain'=>sb_i('Ohne Klammern','Plain',__('Plain','smartbeaver'))] as $key=>$text)echo '<option value="'.esc_attr($key).'" '.selected($values['menu_wrap'],$key,false).'>'.esc_html($text).'</option>'; ?>
    </select></label>
    </div>
    <p data-nav-auto><?php echo esc_html(sb_i('Über den Fotos wechselt die Schrift für jeden Menüpunkt zwischen Schwarz und Weiß. Geöffnete Untermenüs bekommen einen hellen Hintergrund.','Over photos, each menu item switches between black and white. Open submenus get a light background.',__('Over photos, each menu item switches between black and white. Open submenus get a light background.','smartbeaver'))); ?></p>
    <div data-nav-custom hidden>
    <div class="sb-tools">
    <?php foreach(['menu_paper'=>sb_i('Hintergrund','Background',__('Background','smartbeaver')),'menu_text'=>sb_i('Schrift','Text',__('Text','smartbeaver')),'menu_rule'=>sb_i('Rand','Border',__('Border','smartbeaver'))] as $key=>$text): ?>
    <label><input type="color" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($values[$key]); ?>"> <?php echo esc_html($text); ?></label>
    <?php endforeach; ?>
    </div>
    <div class="sb-nav-ranges">
    <?php foreach(sb_nav_ranges() as $key=>[$min,$max,$base,$unit,$title]): ?>
    <label><?php echo esc_html($title); ?><output></output><input type="range" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" name="<?php echo esc_attr($key); ?>" data-menu-unit="<?php echo esc_attr($unit); ?>" value="<?php echo (int)$values[$key]; ?>"></label>
    <?php endforeach; ?>
    </div>
    <p><?php echo esc_html(sb_i('Verbundene Menüs nutzen dieselbe Deckkraft. Für gute Lesbarkeit behalten getrennte Untermenüs und das Handymenü mindestens 92 % Deckkraft.','Joined menus share the same opacity. Separate dropdowns and mobile menus retain at least 92% opacity for readability.',__('Joined menus share the same opacity. Separate dropdowns and mobile menus retain at least 92% opacity for readability.','smartbeaver'))); ?></p>
    </div>
    <div class="sb-sub-style">
    <div>
    <input type="hidden" name="menu_sub_radius" value="<?php echo esc_attr($values['menu_sub_radius']); ?>">
    <input type="hidden" name="menu_joined" value="<?php echo esc_attr($values['menu_joined']); ?>">
    <label for="sb-menu-sub-radius"><strong><?php echo esc_html(sb_i('Eckenradius der Untermenüs','Submenu corner radius',__('Submenu corner radius','smartbeaver'))); ?></strong></label>
    <div class="sb-sub-range">
    <input type="range" id="sb-menu-sub-radius" min="0" max="32" value="<?php echo (int)$sub_radius; ?>" aria-describedby="sb-menu-sub-help">
    <output for="sb-menu-sub-radius"><?php echo (int)$sub_radius; ?> px</output>
    <button class="button" type="button" data-sub-reset><?php echo esc_html(sb_i('Zurücksetzen','Reset',__('Reset','smartbeaver'))); ?></button>
    </div>
    <label><input type="checkbox" id="sb-menu-joined" <?php checked($values['menu_joined'],'1'); ?>> <?php echo esc_html(sb_i('Haupt- und Untermenü verbinden','Join main menu and submenus',__('Join main menu and submenus','smartbeaver'))); ?></label>
    <p id="sb-menu-sub-help"><?php echo esc_html(sb_i('Gilt für aufklappende Menüs am Desktop. Nach dem Zurücksetzen gelten 10 px im automatischen Stil und der Radius des Hauptmenüs im eigenen Stil.','Applies to desktop dropdowns. Reset restores 10 px in automatic mode or the main menu radius in custom mode.',__('Applies to desktop dropdowns. Reset restores 10 px in automatic mode or the main menu radius in custom mode.','smartbeaver'))); ?></p>
    </div>
    <div class="sb-sub-preview" aria-hidden="true">
    <strong>Portfolio ⌄</strong>
    <div><?php echo esc_html(sb_i('Porträts','Portraits',__('Portraits','smartbeaver'))); ?><br><?php echo esc_html(sb_i('Landschaften','Landscapes',__('Landscapes','smartbeaver'))); ?></div>
    </div>
    </div>
    <details class="sb-menu-marks"><summary><?php echo esc_html(sb_i('Aktive Links und Mauszeiger','Active links and hover',__('Active links and hover','smartbeaver'))); ?></summary>
    <div class="sb-pair">
    <?php foreach(['nav'=>sb_i('Menü','Menu',__('Menu','smartbeaver')),'body'=>sb_i('Sonstige Textlinks','Other text links',__('Other text links','smartbeaver'))] as $group=>$title): ?>
    <fieldset><legend><?php echo esc_html($title); ?></legend>
    <?php foreach(['current'=>sb_i('Aktuelle Seite','Current page',__('Current page','smartbeaver')),'hover'=>sb_i('Beim Darüberfahren','On hover',__('On hover','smartbeaver'))] as $state=>$label):$field=$group.'_'.$state; ?>
    <label><?php echo esc_html($label); ?><select name="<?php echo esc_attr($field); ?>">
    <?php foreach(['none'=>sb_i('Keine','None',__('None','smartbeaver')),'line'=>sb_i('Unterstreichen','Underline',__('Underline','smartbeaver')),'bold'=>sb_i('Fett','Bold',__('Bold','smartbeaver')),'mark'=>sb_i('Markieren','Highlight',__('Highlight','smartbeaver'))] as $key=>$text)echo '<option value="'.esc_attr($key).'" '.selected($values[$field],$key,false).'>'.esc_html($text).'</option>'; ?>
    </select></label><?php endforeach; ?></fieldset><?php endforeach; ?>
    <label><?php echo esc_html(sb_i('Markierungsfarbe','Highlight color',__('Highlight color','smartbeaver'))); ?> <input type="color" name="mark_color" value="<?php echo esc_attr($values['mark_color']); ?>"></label>
    </div></details></div>
    <?php
}
function sb_layout_css(){
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $custom=sb_layout_preview_config(get_queried_object_id());
    $base=$grid;
    $grid=$custom+$grid;
    $layout=$grid['grid_layout'];
    $style=in_array($base['grid_home_style'],['offset','line','exhibition','pairs'],true)?$base['grid_home_style']:'table';
    $css='#hs-site.is-home{--sb-style:'.$style.';--sb-gap:'.(int)$base['grid_home_gap'].';--sb-tilt:'.(int)$base['grid_home_tilt'].';--sb-sag:'.(int)$base['grid_home_sag'].';--sb-scale:'.((int)$base['grid_home_scale']/100).';--sb-rows:'.(int)$base['grid_home_rows'].'}'.
        '@media(max-width:700px){#hs-site.is-home .hs-gallery .hs-shot{width:calc(var(--sb-mobile,100)*1%);margin-inline:auto}}';
    foreach(['pairwidth','pairgap','pairsplit'] as $name)$css.='#hs-site.is-home{--sb-'.$name.':'.(int)$base['grid_home_'.$name].'}';
    $phone=in_array($base['grid_home_phone'],['table','offset'],true)?$base['grid_home_phone']:'auto';
    $css.='#hs-site.is-home{--sb-phone:'.$phone.';--sb-mobile:'.(int)$base['grid_home_mobile'].';--sb-phonegap:'.(int)$base['grid_home_phonegap'].';--sb-phonetilt:'.(int)$base['grid_home_phonetilt'].';';
    $css.='--sb-clean-scroll:'.($base['grid_home_clean_scroll']==='right'?'right':'down').';';
    $css.='--sb-clean-photo-format:'.($base['grid_home_clean_photo_format']==='homepage'?'homepage':'original').';';
    foreach(['down','right'] as $axis){
        $mode=$base['grid_home_clean_'.$axis.'_layout']==='masonry'?'masonry':'grid';
        $css.='--sb-clean-'.$axis.'-layout:'.$mode.';';
    }
    $css.='--sb-clean-max-rows:'.(int)$base['grid_home_clean_max_rows'].';';
    $css.='--sb-density:'.max(2,min(4,(int)$base['grid_home_density'])).';';
    $tablet=in_array($base['grid_home_tablet'],['table','offset'],true)?$base['grid_home_tablet']:'auto';
    $css.='--sb-tablet:'.$tablet.';--sb-tabletdensity:'.max(3,min(5,(int)$base['grid_home_tabletdensity'])).';';
    foreach(['tabletwidth','tabletgap','tablettilt'] as $key)$css.='--sb-'.$key.':'.(int)$base['grid_home_'.$key].';';
    $css.='--sb-clip:'.(isset(sb_clips()[$base['grid_home_clip']])?$base['grid_home_clip']:'graphite').';';
    $css.='--sb-cord:'.(sanitize_hex_color($base['grid_home_cord'])?:'#817d75').';';
    foreach(['print','space','mat'] as $key)$css.='--sb-'.$key.':'.(int)$base['grid_home_'.$key].';';
    foreach(sb_exhibition_fields() as $key=>[, $choices]){
        $value=$base['grid_home_'.$key];
        $css.='--sb-'.$key.':'.(isset($choices[$value])?$value:array_key_first($choices)).';';
    }
    $css.='}';
    foreach(['wide'=>'min-width:701px','phone'=>'max-width:700px'] as $device=>$query){
        $stem="grid_{$device}_";
        $unit=$grid[$stem.'unit']==='vw'?'vw':'px';
        $v=static fn($k)=>(float)$grid[$stem.$k].(isset($custom[$stem.$k])?$unit:($base[$stem.'unit']==='vw'?'vw':'px'));
        $gallery='#hs-site:not(.is-home) .hs-gallery';
        $cols='var(--sb-cols)';
        $n=(int)$grid[$device==='wide'?'grid_cols_desktop':'grid_cols_mobile'];
        $css.='@media('.$query.'){'.$gallery.'{--sb-cols:'.$n.';column-count:var(--sb-cols);margin:'.$v('top').' max(0px,min(34vw,'.$v('right').') - var(--pad)) '.$v('bottom').' max(0px,min(34vw,'.$v('left').') - var(--pad));column-gap:min(12vw,'.$v('x').')}'.
            $gallery.' .hs-shot{margin-bottom:'.$v('y').'}}';
        if($layout==='grid'){

            $css.='@media('.$query.'){'.$gallery.'{display:grid;columns:auto;grid-template-columns:repeat('.$cols.',minmax(0,1fr));row-gap:'.$v('y').'}'.$gallery.' .hs-shot{aspect-ratio:1;overflow:hidden;margin:0}'.$gallery.' .hs-shot img{height:100%;object-fit:cover}}';
        }
    }
    $css.='@media(min-width:701px) and (max-width:1024px){'.$gallery.'{--sb-cols:'.(int)$grid['grid_cols_tablet'].'}}';
    // Follow the effective column count, including per-series overrides and previews.
    if(get_post_meta(get_queried_object_id(),'_smartbeaver_ps_align_menu',true)==='1'){
        $single=[];
        foreach(['desktop'=>'(min-width:1025px)','tablet'=>'(min-width:701px) and (max-width:1024px)','mobile'=>'(max-width:700px)'] as $device=>$query){
            if((int)$grid['grid_cols_'.$device]===1)$single[]=$query;
        }
        if($single){
            $css.='@media '.implode(',',$single).'{#hs-site.is-series .hs-main .hs-gallery{margin-inline:0}}';
        }
    }
    $links=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $css.=sb_nav_css($links);
    $styles=sb_link_marks($links);
    $text=':is(.hs-main,footer) a:not(.hs-shot)';
    foreach(['nav_current'=>'nav :is(a[aria-current="page"],details:has([aria-current="page"]) summary)','nav_hover'=>'nav :is(a,summary):is(:hover,:active)','body_current'=>$text.'[aria-current="page"]','body_hover'=>$text.':is(:hover,:active)'] as $key=>$selector){
        $css.='body.hs-body #hs-site '.$selector.'{'.($styles[$links[$key]]??'').'}';
    }
    return $css;
}
add_action('admin_post_smartbeaver_ps_grid',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('smartbeaver_ps_grid');
    $values=sb_form_fields($_POST,array_merge(array_keys(sb_grid_defaults()),['grid_home_start','overrides']),['overrides']);
    $start=$values['grid_home_start']??null;
    if($start!==null&&!in_array($start,['clean','shuffle'],true))wp_die('Invalid selection');
    $global=sb_layout_values($values,'grid');
    if(isset($global['grid_home_primary']))$start=$global['grid_home_primary']==='clean'?'clean':'shuffle';
    $changes=[];
    foreach(sb_grid_pages() as $id=>$title){
        if(!current_user_can('edit_post',$id)||empty($values['overrides'][$id]['present']))continue;
        $changes[$id]=sb_custom($values['overrides'][$id],$global);
    }
    foreach($changes as $id=>$custom){
        $layout=$custom['grid_layout']??'';
        unset($custom['grid_layout']);
        if($layout)update_post_meta($id,'_smartbeaver_ps_grid_layout',$layout);else delete_post_meta($id,'_smartbeaver_ps_grid_layout');
        if($custom)update_post_meta($id,'_smartbeaver_ps_grid_space',$custom);else delete_post_meta($id,'_smartbeaver_ps_grid_space');
        clean_post_cache($id);
    }
    update_option('smartbeaver_ps_grid',$global,false);
    if($start!==null&&$start!==sb_buttons()['start']){
        update_option('smartbeaver_ps_buttons',['start'=>$start]+get_option('smartbeaver_ps_buttons',[]),false);
    }
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&grid_saved=1#'.(isset($values['smartbeaver_sb_delivery'])?'images':'grid')));
});

add_action('add_meta_boxes',static function($type,$post){
    if(!in_array($type,['page','post'],true)||($type==='post'&&!str_starts_with(role($post->ID),'series-')))return;
    add_meta_box('smartbeaver_ps_series_layout','SmartBeaver · '.sb_i('Galerieansicht','Gallery layout',__('Gallery layout','smartbeaver')),static function($page){
        wp_nonce_field('smartbeaver_ps_layout_'.$page->ID,'smartbeaver_ps_grid_nonce');
        wp_enqueue_script(BASE.'-columns',sb_asset_url('layout.js'),['jquery'],sb_version(),true);
        $choice=get_post_meta($page->ID,'_smartbeaver_ps_grid_layout',true);
        echo '<select name="smartbeaver_ps_grid_override">';
        foreach([''=>sb_i('Standard übernehmen','Use default',__('Use default','smartbeaver')),'masonry'=>'Masonry','grid'=>sb_i('Raster','Grid',__('Grid','smartbeaver'))] as $value=>$label)echo '<option value="'.esc_attr($value).'" '.selected($choice,$value,false).'>'.esc_html($label).'</option>';
        echo '</select><p>'.esc_html(sb_i('Gilt für SmartBeaver-Seriengalerien. Die Startseite hat eine eigene Ansicht.','For SmartBeaver series galleries. The homepage has its own layout.',__('For SmartBeaver series galleries. The homepage has its own layout.','smartbeaver'))).'</p>';
        echo '<strong>'.esc_html(sb_i('Spalten pro Gerät','Columns by device',__('Columns by device','smartbeaver'))).'</strong>';
        sb_ranges_ui(get_option('smartbeaver_ps_grid',[])+sb_grid_defaults(),'smartbeaver_ps_columns',sb_page_config($page->ID));
        if(str_starts_with(role($page->ID),'series-')){
            $align=get_post_meta($page->ID,'_smartbeaver_ps_align_menu',true);
            echo '<input type="hidden" name="smartbeaver_ps_align_menu" value="0">';
            echo '<p><label><input type="checkbox" name="smartbeaver_ps_align_menu" value="1" '.checked($align,'1',false).'> '.esc_html(sb_i('Einspaltige Galerie am Menü ausrichten','Align single-column gallery with menu',__('Align single-column gallery with menu','smartbeaver'))).'</label></p>';
            echo '<p class="description">'.esc_html(sb_i('Bei einer Spalte ersetzen die Kanten von Überschrift und Menü die seitlichen Abstände. Auf dem Handy gilt der Menüknopf.','With one column, the heading and menu edges replace the side margins. On phones, the menu button sets the right edge.',__('With one column, the heading and menu edges replace the side margins. On phones, the menu button sets the right edge.','smartbeaver'))).'</p>';
        }
    },$type,'side','default',['__back_compat_meta_box'=>true]);
},10,2);
add_action('save_post',static function($id){
    if(get_post_type($id)!=='page'&&!str_starts_with(role($id),'series-'))return;
    if(wp_is_post_revision($id)||wp_is_post_autosave($id)||!current_user_can('edit_post',$id)||!isset($_POST['smartbeaver_ps_grid_override'])||!wp_verify_nonce(sb_post_text($_POST,'smartbeaver_ps_grid_nonce'),'smartbeaver_ps_layout_'.$id))return;
    $columns=sb_post_array($_POST,'smartbeaver_ps_columns');
    if($columns){
        $saved=sb_page_config($id);
        unset($saved['grid_layout']);
        foreach(sb_ranges() as $key=>[$lo,$hi]){
            if(!str_starts_with($key,'grid_cols_')||!isset($columns[$key]))continue;
            $n=$columns[$key];
            if($n==='')unset($saved[$key]);
            elseif(is_string($n)&&ctype_digit($n)&&(int)$n>=$lo&&(int)$n<=$hi)$saved[$key]=$n;
        }
        if($saved)update_post_meta($id,'_smartbeaver_ps_grid_space',$saved);else delete_post_meta($id,'_smartbeaver_ps_grid_space');
    }
    if(isset($_POST['smartbeaver_ps_align_menu'])&&str_starts_with(role($id),'series-')){
        if($_POST['smartbeaver_ps_align_menu']==='1')update_post_meta($id,'_smartbeaver_ps_align_menu','1');
        elseif($_POST['smartbeaver_ps_align_menu']==='0')delete_post_meta($id,'_smartbeaver_ps_align_menu');
    }
    $value=sb_post_text($_POST,'smartbeaver_ps_grid_override','invalid');
    if($value==='')delete_post_meta($id,'_smartbeaver_ps_grid_layout');
    elseif(in_array($value,['grid','masonry'],true))update_post_meta($id,'_smartbeaver_ps_grid_layout',$value);
});

function sb_grid_pages(){
    $result=[];
    foreach(pages() as $key=>$id)if($id&&str_starts_with($key,'series-')&&role($id)===$key)$result[$id]=get_the_title($id);
    return $result;
}
function sb_layout_preview_config($id){
    return apply_filters('smartbeaver_ps_layout_preview',sb_page_config($id),$id);
}
function sb_page_config($id){
    $custom=sb_grid_readable(get_post_meta($id,'_smartbeaver_ps_grid_space',true));
    $custom=array_intersect_key($custom,sb_grid_defaults());
    $layout=get_post_meta($id,'_smartbeaver_ps_grid_layout',true);
    if(in_array($layout,['grid','masonry'],true))$custom['grid_layout']=$layout;
    return $custom;
}
function sb_custom($input,$global){
    $custom=array_intersect_key(array_filter((array)$input,static fn($v)=>$v!==''),sb_grid_defaults());
    foreach(array_keys($custom) as $key)if(str_starts_with($key,'grid_home_'))unset($custom[$key]);
    return array_intersect_key(sb_layout_values($custom+array_intersect_key($global,array_flip(['grid_phone_unit','grid_wide_unit'])),'grid'),$custom);
}
function sb_page_table(&$previews=[]){
    $global=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    ?>
    <h3><?php echo esc_html(sb_i('Serien und Abweichungen','Series and overrides',__('Series and overrides','smartbeaver'))); ?></h3>
    <div class="sb-tools">
    <button type="button" class="button" data-unify><?php echo esc_html(sb_i('Standard auf alle Serien anwenden','Apply defaults to all series',__('Apply defaults to all series','smartbeaver'))); ?></button>
    <button type="button" class="button-link" data-undo-unify hidden><?php echo esc_html(sb_i('Rückgängig','Undo',__('Undo','smartbeaver'))); ?></button>
    <small data-unify-note aria-live="polite"></small>
    </div>
    <p><?php echo esc_html(sb_i('Leere Felder übernehmen den Standard oben. 0 entfernt den Abstand. Öffne eine Serie, um einzelne Werte zu ändern. Hervorgehobene Felder haben einen eigenen Wert.','Blank fields inherit the defaults above. Zero removes spacing. Expand a series to edit individual values. Highlighted fields have their own value.',__('Blank fields inherit the defaults above. Zero removes spacing. Expand a series to edit individual values. Highlighted fields have their own value.','smartbeaver'))); ?></p>
    <?php foreach(sb_grid_pages() as $id=>$title):
      if(!current_user_can('edit_post',$id))continue;
      $custom=sb_page_config($id);$prefix='overrides['.$id.']';
    ?>
    <details class="sb-page-grid">
    <summary><?php echo esc_html($title); ?> <small></small></summary>
    <input type="hidden" name="<?php echo esc_attr($prefix); ?>[present]" value="1">
    <label><?php echo esc_html(sb_i('Ansicht','Layout',__('Layout','smartbeaver'))); ?> <select name="<?php echo esc_attr($prefix); ?>[grid_layout]" data-field="grid_layout">
    <option value=""><?php echo esc_html(sb_i('Standard','Default',__('Default','smartbeaver'))); ?></option>
    <?php foreach(['masonry'=>'Masonry','grid'=>sb_i('Raster','Grid',__('Grid','smartbeaver'))] as $value=>$label)echo '<option value="'.esc_attr($value).'" '.selected($custom['grid_layout']??'',$value,false).'>'.esc_html($label).'</option>'; ?>
    </select></label>
    <?php sb_ranges_ui($global,$prefix,$custom); sb_source_controls($global,role($id),$prefix,$custom,$previews); ?>
    <?php foreach(['wide'=>'Desktop','phone'=>sb_i('Handy','Phone',__('Phone','smartbeaver'))] as $device=>$name):
    $stem="grid_{$device}_"; ?>
    <div class="sb-custom"><strong><?php echo esc_html($name); ?></strong>
    <label><?php echo esc_html(sb_i('Einheit','Unit',__('Unit','smartbeaver'))); ?><select data-field="<?php echo esc_attr($stem); ?>unit" name="<?php echo esc_attr($prefix).'['.esc_html($stem).'unit]'; ?>"><option value=""></option>
    <?php foreach(['px','vw'] as $unit)echo '<option '.selected($custom[$stem.'unit']??'',$unit,false).'>'.esc_html($unit).'</option>'; ?>
    </select></label>
    <?php foreach(['top'=>sb_i('Oben','Top',__('Top','smartbeaver')),'right'=>sb_i('Rechts','Right',__('Right','smartbeaver')),'bottom'=>sb_i('Unten','Bottom',__('Bottom','smartbeaver')),'left'=>sb_i('Links','Left',__('Left','smartbeaver')),'x'=>sb_i('Spaltenabstand','Column gap',__('Column gap','smartbeaver')),'y'=>sb_i('Vertikal','Vertical',__('Vertical','smartbeaver'))] as $suffix=>$label):$key=$stem.$suffix; ?>
    <label><?php echo esc_html($label); ?><input type="number" step="0.01" min="0" max="300" data-field="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($prefix).'['.esc_html($key).']'; ?>" value="<?php echo esc_attr($custom[$key]??''); ?>"></label>
    <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <div class="sb-tools">
    <button class="button" type="button" data-try-series="<?php echo (int)$id; ?>"><?php echo esc_html(sb_i('Diese Serie ausprobieren','Preview this series',__('Preview this series','smartbeaver'))); ?></button>
    <button class="button" type="button" data-inherit><?php echo esc_html(sb_i('Alles auf Standard setzen','Reset all to defaults',__('Reset all to defaults','smartbeaver'))); ?></button>
    </div>
    </details>
    <?php endforeach;
}


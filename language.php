<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
function sb_i($de,$en,$translation=null){
    if(is_string($translation)&&$translation!==$en&&sb_studio_language_choice()==='auto')return $translation;
    return sb_languages()['admin']==='en'?$en:$de;
}
function sb_studio_language_choice(){
    $choice=get_user_meta(get_current_user_id(),'smartbeaver_studio_language',true);
    return in_array($choice,['de','en'],true)?$choice:'auto';
}
function sb_saved_languages(): array {
    $value=get_option('smartbeaver_ps_language',[]);
    if(in_array($value,['de','en','auto'],true))return ['site'=>$value];
    return is_array($value)?$value:[];
}
function sb_site_language_choice(?array $values=null): string {
    $values??=sb_saved_languages();
    $choice=$values['site']??'en';
    return in_array($choice,['auto','de','en'],true)?$choice:'en';
}
function sb_locale_language(string $locale): string {
    return preg_match('/^de(?:[_-]|$)/i',$locale)?'de':'en';
}
function sb_languages(){
    $values=sb_saved_languages()+['admin'=>'de'];
    $site=sb_site_language_choice($values);
    // get_locale() follows the site. determine_locale() may select an administrator's profile.
    $values['site']=$site==='auto'?sb_locale_language(get_locale()):$site;
    if(is_user_logged_in()){
        $choice=sb_studio_language_choice();
        $values['admin']=$choice==='auto'?sb_locale_language(get_user_locale()):$choice;
    }
    return $values;
}
function sb_de(){return sb_languages()['site']==='de';}
function sb_site_language_changed(): void {
    if(sb_site_language_choice()==='auto')sb_clear_cache();
}
foreach(['add','update','delete'] as $smartbeaver_sb_language_event){
    add_action($smartbeaver_sb_language_event.'_option_WPLANG',__NAMESPACE__.'\\sb_site_language_changed');
}
unset($smartbeaver_sb_language_event);
function sb_layout_switch_icons(){
    return [
        'layout-pairs'=>['de'=>'Bilderpaare','en'=>'Picture pairs','shape'=>'<rect x="2" y="4" width="8" height="16" rx="1.3"/><rect x="14" y="4" width="8" height="16" rx="1.3"/><path d="M2 16l4-4 4 4m4-2 3-3 5 5"/>'],
        'layout-grid'=>['de'=>'Gleichmäßiges Raster','en'=>'Even grid','shape'=>'<path d="M2 4h5v6H2zM9.5 4h5v6h-5zM17 4h5v6h-5zM2 14h5v6H2zM9.5 14h5v6h-5zM17 14h5v6h-5z" fill="currentColor" stroke="none"/>'],
        'layout-free'=>['de'=>'Überlappende Fotos','en'=>'Overlapping photos','shape'=>'<path d="M6 17l-4-1L5 3l8 2m4 0 3-1 2 12-4 1"/><rect x="7" y="7" width="10" height="14" rx="1.2"/><path d="M10 17l2-3 2 3"/>'],
        'layout-offset'=>['de'=>'Versetzte Kacheln','en'=>'Staggered tiles','shape'=>'<path fill="currentColor" stroke="none" d="M3 2h8v12H3zM3 16h8v6H3zM13 2h8v6h-8zM13 10h8v12h-8z"/>'],
        'layout-line'=>['de'=>'Fotos an der Leine','en'=>'Photos on a line','shape'=>'<path d="M2 3q10 6 20 0M7 4v4m10-4v4"/><path d="m3.5 7 7 1.5-2 11-7-1.5zm10 1.5 7-1.5 2 11-7 1.5z"/>'],
        'layout-exhibition'=>['de'=>'Ausstellungswand','en'=>'Exhibition wall','shape'=>'<path d="M2 4h5v13H2zm7.5 3h5v7h-5zM17 4h5v13h-5zM2 21h20"/>'],
        'layout-single'=>['de'=>'Einzelbilder untereinander','en'=>'Stacked single photos','shape'=>'<rect x="5" y="2.5" width="14" height="8" rx="1"/><rect x="5" y="13.5" width="14" height="8" rx="1"/>'],
    ];
}
function sb_icons(){
    $layouts=array_map(static fn($icon)=>$icon[sb_languages()['admin']],sb_layout_switch_icons());
    return $layouts+['shuffle'=>'⤨','grid'=>'⊞','cross'=>'⤮','tiles'=>'▦','square'=>'□','circle'=>'○','star'=>'✳','plus'=>'+','arrows'=>'↔','die1'=>'⚀','die2'=>'⚁','die3'=>'⚂','die4'=>'⚃','die5'=>'⚄','die6'=>'⚅','pair'=>sb_i('Würfelpaar','Pair of dice',__('Pair of dice','smartbeaver')),'custom'=>sb_i('Eigenes Zeichen','Custom symbol',__('Custom symbol','smartbeaver')),'none'=>''];
}
function sb_dock_defaults(){
    return ['mode_corner'=>'br','mode_x'=>'3','mode_y'=>'22','arrows_corner'=>'bl','arrows_x'=>'3','arrows_y'=>'22'];
}
function sb_dock_value($key,$value){
    if(str_ends_with($key,'_corner')){
        if(!in_array($value,['tl','tr','bl','br'],true))wp_die('Invalid corner');
    }elseif(!is_string($value)||!ctype_digit($value)||(int)$value>(str_ends_with($key,'_x')?40:320))wp_die('Invalid offset');
    return $value;
}
function sb_dock_fields($cfg){
    $defaults=sb_dock_defaults();
    $corners=['tl'=>'↖ '.sb_i('Oben links','Top left',__('Top left','smartbeaver')),'tr'=>'↗ '.sb_i('Oben rechts','Top right',__('Top right','smartbeaver')),'bl'=>'↙ '.sb_i('Unten links','Bottom left',__('Bottom left','smartbeaver')),'br'=>'↘ '.sb_i('Unten rechts','Bottom right',__('Bottom right','smartbeaver'))];
    ?>
    <p><?php echo esc_html(sb_i('Wähle zuerst die Ecke. Die Regler rücken die Schaltflächen vom Rand ab. Bei Bilderpaaren stehen sie direkt unter den Fotos.','Choose a corner, then adjust the distance from each edge. In Picture pairs, controls sit below the photos.',__('Choose a corner, then adjust the distance from each edge. In Picture pairs, controls sit below the photos.','smartbeaver'))); ?></p>
    <?php foreach(['mode'=>sb_i('Galerieschalter','Gallery switch',__('Gallery switch','smartbeaver')),'arrows'=>sb_i('Galeriepfeile','Gallery arrows',__('Gallery arrows','smartbeaver'))] as $group=>$label):
      $key=$group.'_corner'; ?>
      <fieldset class="sb-dock"><legend><?php echo esc_html($label); ?></legend>
      <label><?php echo esc_html(sb_i('Ecke','Corner',__('Corner','smartbeaver'))); ?> <select name="switch[<?php echo esc_attr($key); ?>]" data-default="<?php echo esc_attr($defaults[$key]); ?>">
      <?php foreach($corners as $code=>$text)echo '<option value="'.esc_attr($code).'" '.selected($cfg[$key],$code,false).'>'.esc_html($text).'</option>'; ?>
      </select></label>
      <?php foreach(['x'=>[sb_i('Vom Seitenrand','From the side',__('From the side','smartbeaver')),40,'%'],'y'=>[sb_i('Von oben oder unten','From top or bottom',__('From top or bottom','smartbeaver')),320,'px']] as $axis=>[$title,$max,$unit]):$key=$group.'_'.$axis; ?>
      <label><?php echo esc_html($title); ?> <output><?php echo (int)$cfg[$key].' '.esc_html($unit); ?></output>
      <input type="range" min="0" max="<?php echo esc_attr($max); ?>" step="1" name="switch[<?php echo esc_attr($key); ?>]" data-default="<?php echo esc_attr($defaults[$key]); ?>" data-suffix="<?php echo esc_attr($unit); ?>" value="<?php echo (int)$cfg[$key]; ?>"></label>
      <?php endforeach; ?>
      <button type="button" class="button-link" data-dock-reset><?php echo esc_html(sb_i('Standard wiederherstellen','Restore defaults',__('Restore defaults','smartbeaver'))); ?></button>
      </fieldset>
    <?php endforeach;
}
function sb_dock_data(){
    $config=sb_buttons();
    return esc_attr(wp_json_encode(array_intersect_key($config,sb_dock_defaults())));
}


function sb_buttons(){
    $config=get_option('smartbeaver_ps_buttons',[])+sb_dock_defaults()+['start'=>'clean','shuffle_en'=>'Shuffle','clean_en'=>'Clean up','shuffle_de'=>'Mischen','clean_de'=>'Ordnen','shuffle_icon'=>'shuffle','clean_icon'=>'grid','shuffle_size'=>'18','clean_size'=>'18','shuffle_char'=>'✦','clean_char'=>'✦'];
    foreach(array_keys(sb_home_layout_names('en')) as $layout){
        $fallback=$layout==='clean'?'clean':'shuffle';
        foreach(['icon','size','char'] as $field){
            $config["desktop_{$layout}_{$field}"]??=($layout==='pairs'&&$field==='icon')?'layout-pairs':$config[$fallback.'_'.$field];
        }
    }
    foreach(['de','en'] as $code){
        foreach(sb_home_layout_names($code) as $layout=>$name)$config["desktop_{$layout}_{$code}"]??=$name;
    }
    return $config;
}
function sb_text($s){
    if(sb_languages()['admin']!=='en')return $s;
    static $words;
    $words??=require __DIR__.'/en.php';
    return $words[$s]??$s;
}
function sb_translate_markup($markup){
    if(sb_languages()['admin']!=='en')return $markup;
    $out='';
    foreach(wp_html_split($markup) as $token){
        if($token==='')continue;
        if($token[0]==='<'){
            if(preg_match('/^<input\b[^>]*type="submit"/i',$token)){
                $token=preg_replace_callback('/value="([^"]*)"/',static fn($m)=>'value="'.esc_attr(sb_text($m[1])).'"',$token);
            }
            $token=preg_replace_callback('/(aria-label|placeholder)="([^"]*)"/',static function($m){
                $v=preg_replace(['/ nach oben$/','/ nach unten$/'],[' up',' down'],$m[2]);
                if(str_ends_with($v,' zurücksetzen'))$v='Reset '.sb_text(substr($v,0,-strlen(' zurücksetzen')));
                $v=preg_replace('/^(Modelname|Serienname) Bild (\d+) anzeigen$/','Show $1 for image $2',$v);
                return $m[1].'="'.esc_attr(strtr(sb_text($v),['Serienname'=>'Series name','Modelname'=>'Model name'])).'"';
            },$token);
        }else{
            $text=trim($token);
            if($text!==''){
                $new=sb_text(html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8'));
                if($new!==html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8'))$token=str_replace($text,esc_html($new),$token);
                elseif(preg_match('/^Serienseiten auswählen \((\d+)\)$/u',$text,$m))$token='Choose series pages ('.$m[1].')';
                elseif(preg_match('/^(\d+) von (\d+) ausgewählt$/u',$text,$m))$token=$m[1].' of '.$m[2].' selected';
                elseif(preg_match('/^Bild (\d+)$/',$text,$m))$token='Image '.$m[1];
                elseif(str_starts_with($text,'GP · ')||str_starts_with($text,'Standard (')||str_contains($text,' · Lokal · Studio'))$token=strtr($token,['Geerbt'=>'Inherited','Lokal · Studio'=>'Local · Studio','Standard (an)'=>'Default (on)','Standard (aus)'=>'Default (off)']);
            }
        }
        $out.=$token;
    }
    return $out;
}
function sb_header(){
    ?>
    <div class="sb-head">
    <div class="sb-brand">
        <div class="sb-emblem"><img src="<?php echo esc_url(sb_logo_url()); ?>" width="46" height="46" alt=""></div>
        <div class="sb-brand-copy"><div class="sb-wordmark"><h1>SmartBeaver</h1><span class="sb-version"><?php echo esc_html(sb_version()); ?></span>
        <div class="sb-brand-actions"><a class="button sb-support-link" href="#project"><span class="dashicons dashicons-heart" aria-hidden="true"></span><span><?php echo esc_html(sb_i('Unterstützen','Support',__('Support','smartbeaver'))); ?></span></a></div></div>
        <div class="sb-subtitle"><?php echo esc_html(get_bloginfo('name')?:'Portable'); ?></div></div>
    </div>
    <form class="sb-language" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="smartbeaver_ps_language">
    <?php wp_nonce_field('smartbeaver_ps_language'); ?>
    <?php foreach(['admin'=>'Studio','site'=>'Website'] as $k=>$label): ?>
    <?php $choice=$k==='admin'?sb_studio_language_choice():sb_site_language_choice(); ?>
    <label><?php echo esc_html($label); ?><select name="<?php echo esc_attr($k); ?>"<?php if($k==='site'): ?> data-auto-language="<?php echo esc_attr(sb_locale_language(get_locale())); ?>"<?php endif; ?>>
        <option value="auto" <?php selected($choice,'auto'); ?>><?php echo esc_html($k==='admin'
            ?sb_i('Automatisch (WordPress-Profil)','Automatic (WordPress profile)',__('Automatic (WordPress profile)','smartbeaver'))
            :sb_i('Automatisch · WordPress','Automatic · WordPress',__('Automatic · WordPress','smartbeaver'))); ?></option>
        <option value="de" <?php selected($choice,'de'); ?>>Deutsch</option>
        <option value="en" <?php selected($choice,'en'); ?>>English</option>
    </select></label>
    <?php endforeach; ?>
    <button class="button" type="submit">Sprache speichern</button>
    </form></div>
    <?php if(sb_admin_query_flag('language_saved'))echo '<p role="status">Sprache gespeichert.</p>'; ?>
    <?php
}
add_action('admin_post_smartbeaver_ps_language',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('403')));
    check_admin_referer('smartbeaver_ps_language');
    $field=sb_post_text($_POST,'language_field');
    if(!in_array($field,['','admin','site'],true))wp_die(esc_html(sb_text('400')));
    $choices=[];
    foreach($field?[$field]:['admin','site'] as $key){
        $choice=sb_post_text($_POST,$key);
        if(!in_array($choice,['auto','en','de'],true))wp_die(esc_html(sb_text('400')));
        $choices[$key]=$choice;
    }
    if(isset($choices['admin'])){
        $id=get_current_user_id();
        if($choices['admin']==='auto')delete_user_meta($id,'smartbeaver_studio_language');
        else update_user_meta($id,'smartbeaver_studio_language',$choices['admin']);
        if(sb_studio_language_choice()!==$choices['admin'])wp_die(esc_html(sb_text('400')));
    }
    if(isset($choices['site'])){
        $values=sb_saved_languages();
        if(($values['site']??'en')!==$choices['site']){
            $values['site']=$choices['site'];
            update_option('smartbeaver_ps_language',$values,false);
            if(sb_site_language_choice()!==$choices['site'])wp_die(esc_html(sb_text('400')));
            sb_clear_cache();
        }
    }
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&language_saved=1'));
});
function sb_die($id){
    if($id==='pair')return sb_die('die3').sb_die('die5');
    $faces=['die1'=>'4','die2'=>'08','die3'=>'048','die4'=>'0268','die5'=>'02468','die6'=>'023568'];
    if(!isset($faces[$id]))return '';
    $svg='<svg aria-hidden="true" width="1em" height="1em" viewBox="0 0 24 24" fill="currentColor"><rect x="1.5" y="1.5" width="21" height="21" rx="4" fill="none" stroke="currentColor" stroke-width="2"/>';
    foreach(str_split($faces[$id]) as $p)$svg.='<circle cx="'.(6+6*($p%3)).'" cy="'.(6+6*intdiv((int)$p,3)).'" r="1.8"/>';
    return $svg.'</svg>';
}
function sb_switch_svg($id){
    $shape=sb_layout_switch_icons()[$id]['shape']??'';
    if($shape==='')return sb_die($id);
    return '<svg aria-hidden="true" focusable="false" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">'.$shape.'</svg>';
}
function sb_switch_fields(){
    $cfg=sb_buttons();
    ?>
    <div class="sb-card sb-wide sb-controls-card">
    <h2><?php echo esc_html(sb_i('Galerie bedienen','Gallery controls',__('Gallery controls','smartbeaver'))); ?></h2>
    <p class="sb-active-pair"><strong data-active-layouts></strong> <a href="#grid"><?php echo esc_html(sb_i('Ansichten ändern','Change layouts',__('Change layouts','smartbeaver'))); ?></a></p>
    <input type="hidden" name="switch[start]" value="<?php echo esc_attr($cfg['start']); ?>">
    <p><?php echo esc_html(sb_i('Der Schalter zeigt, welche Ansicht sich beim Klicken öffnet. Wähle eine Ansicht, um ihr Symbol oder ihren Namen zu ändern.','The switch shows which view opens next. Select a view to change its icon or name.',__('The switch shows which view opens next. Select a view to change its icon or name.','smartbeaver'))); ?></p>
    <p><button class="button" type="button" data-layout-icons><?php echo esc_html(sb_i('Passende Symbole für alle Layouts einsetzen','Use matching icons for all layouts',__('Use matching icons for all layouts','smartbeaver'))); ?></button> <button type="button" class="button-link" data-undo-icons hidden><?php echo esc_html(sb_i('Rückgängig','Undo',__('Undo','smartbeaver'))); ?></button></p>
    <div data-desktop-switch-settings>
    <?php foreach(sb_home_layout_names(sb_languages()['admin']) as $layout=>$name): ?>
    <details data-switch-target="<?php echo esc_attr($layout); ?>">
        <summary><span data-face-icon aria-hidden="true"></span><?php echo esc_html($name); ?></summary>
        <fieldset class="sb-switch" aria-label="<?php echo esc_attr($name); ?>">
            <?php sb_switch_option_fields($cfg,'desktop_'.$layout); ?>
        </fieldset>
    </details>
    <?php endforeach; ?>
    </div>
    <details class="sb-control-extra"><summary><?php echo esc_html(sb_i('Position von Pfeilen und Schalter am Computer','Arrow and switch positions on desktop',__('Arrow and switch positions on desktop','smartbeaver'))); ?></summary>
    <?php sb_dock_fields($cfg); ?>
    </details>
    <details class="sb-control-extra"><summary><?php echo esc_html(sb_i('Schalter für den senkrechten Leuchttisch','Vertical light table controls',__('Vertical light table controls','smartbeaver'))); ?></summary>
    <p><?php echo esc_html(sb_i('Gilt auf Handys und Tablets im Hochformat, wenn der senkrechte Leuchttisch aktiv ist.','Applies to phones and portrait tablets when the vertical light table is active.',__('Applies to phones and portrait tablets when the vertical light table is active.','smartbeaver'))); ?></p>
    <?php foreach(['clean'=>sb_i('Symbol und Beschriftung für Einzelbilder','Icon and single-photo label',__('Icon and single-photo label','smartbeaver')),'shuffle'=>sb_i('Symbol und Beschriftung für Leuchttisch','Icon and light-table label',__('Icon and light-table label','smartbeaver'))] as $key=>$name): ?>
    <fieldset class="sb-switch" data-action-key="<?php echo esc_attr($key); ?>"><legend><?php echo esc_html($name); ?></legend>
    <?php sb_switch_option_fields($cfg,$key); ?>
    </fieldset>
    <?php endforeach; ?>
    </details>
    <?php foreach(array_keys(sb_icons()) as $id):
        $svg=sb_switch_svg($id);
        if($svg==='')continue;
        ?><template data-switch-icon="<?php echo esc_attr($id); ?>"><?php
        echo wp_kses($svg,sb_icon_html()); ?></template><?php
    endforeach; ?>
    </div>
    <?php
}
function sb_switch_option_fields($cfg,$key){
    $icons=sb_icons();
    $layout_icons=array_intersect_key($icons,sb_layout_switch_icons());
    ?>
    <?php foreach(['de'=>sb_i('Beschriftung auf Deutsch','German label',__('German label','smartbeaver')),'en'=>sb_i('Beschriftung auf Englisch','English label',__('English label','smartbeaver'))] as $code=>$title): ?>
    <label><?php echo esc_html($title); ?><input type="text" name="switch[<?php echo esc_attr($key.'_'.$code); ?>]" maxlength="24" required value="<?php echo esc_attr($cfg[$key.'_'.$code]); ?>"></label>
    <?php endforeach; ?>
    <div class="sb-icon-choices" role="group" aria-label="<?php echo esc_attr(sb_i('Layouts als Symbol','Layout icons',__('Layout icons','smartbeaver'))); ?>"></div>
    <label><?php echo esc_html(sb_i('Alle Symbole','All icons',__('All icons','smartbeaver'))); ?><select name="switch[<?php echo esc_attr($key); ?>_icon]">
    <?php foreach([sb_i('Galerielayouts','Gallery layouts',__('Gallery layouts','smartbeaver'))=>$layout_icons,sb_i('Weitere Symbole','Other icons',__('Other icons','smartbeaver'))=>array_diff_key($icons,$layout_icons)] as $group=>$choices): ?>
    <optgroup label="<?php echo esc_attr($group); ?>">
        <?php foreach($choices as $id=>$glyph): ?><option value="<?php echo esc_attr($id); ?>" <?php selected($cfg[$key.'_icon'],$id); ?>><?php echo esc_html($glyph?:sb_i('Kein Symbol','No icon',__('No icon','smartbeaver'))); ?></option><?php endforeach; ?>
    </optgroup>
    <?php endforeach; ?>
    </select></label>
    <label class="sb-size"><?php echo esc_html(sb_i('Symbolgröße (px)','Icon size (px)',__('Icon size (px)','smartbeaver'))); ?><input type="number" min="12" max="48" step="1" required name="switch[<?php echo esc_attr($key); ?>_size]" value="<?php echo esc_attr($cfg[$key.'_size']); ?>"></label>
    <label class="sb-char"><?php echo esc_html(sb_i('Eigenes Zeichen','Custom symbol',__('Custom symbol','smartbeaver'))); ?><input type="text" maxlength="8" name="switch[<?php echo esc_attr($key); ?>_char]" value="<?php echo esc_attr($cfg[$key.'_char']); ?>"></label>
    <output class="sb-switch-preview"></output>
    <?php
}
function sb_switch_input(array $form){
    $posted=sb_post_array($form,'switch');
    $buttons=sb_buttons();
    foreach($buttons as $k=>$default){
        $value=$posted[$k]??$default;
        if(isset(sb_dock_defaults()[$k])){
            $buttons[$k]=sb_dock_value($k,$value);
            continue;
        }
        if(str_ends_with($k,'_size')){
            $buttons[$k]=(string)max(12,min(48,(int)$value));
            continue;
        }
        if(str_ends_with($k,'_char')){
            $char=is_string($value)?sanitize_text_field($value):'';
            $buttons[$k]=preg_match('/^\X$/u',$char) && strlen($char)<=32?$char:'✦';
            continue;
        }
        if(!is_string($value)||trim(sanitize_text_field($value))===''||strlen($value)>100)wp_die(esc_html(sb_text('Bitte die Beschriftung prüfen.')));
        if($k==='start'&&!in_array($value,['clean','shuffle'],true))wp_die('Invalid selection');
        if(str_ends_with($k,'_icon')&&!isset(sb_icons()[$value]))wp_die(esc_html(sb_text('400')));
        $buttons[$k]=sanitize_text_field($value);
    }
    return $buttons;
}
function sb_switch(){
    $cfg=sb_buttons();
    $code=sb_languages()['site'];
    echo '<button type="button" class="hs-mode">';
    foreach(['clean','shuffle'] as $key){
        echo '<span class="hs-action-'.esc_attr($key).'">';
        sb_switch_face($cfg,$key,$cfg[$key.'_'.$code]);
        echo '</span>';
    }
    foreach(array_keys(sb_home_layout_names($code)) as $layout){
        echo '<template data-switch-layout="'.esc_attr($layout).'">';
        $key='desktop_'.$layout;
        sb_switch_face($cfg,$key,$cfg[$key.'_'.$code]);
        echo '</template>';
    }
    echo '</button>';
}
function sb_switch_face($cfg,$key,$label){
    $id=$cfg[$key.'_icon'];
    $size=max(12,min(48,(int)$cfg[$key.'_size']));
    $icon=sb_switch_svg($id)?:esc_html($id==='custom'?$cfg[$key.'_char']:(sb_icons()[$id]??''));
    if($icon!=='')echo '<span aria-hidden="true" style="font-size:'.esc_attr($size).'px;display:inline-flex;gap:.12em">'.wp_kses($icon,sb_icon_html()).'</span>';
    echo '<span class="hs-mode-label">'.esc_html($label).'</span>';
}

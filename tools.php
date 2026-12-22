<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
function sb_tools(){
    $lang=sb_languages()['admin']==='en';
    ?>
    <div class="hs-section" data-tab="design">
    <?php sb_library_panel(); ?>
    <h2><?php echo esc_html(sb_i('Designvorlagen','Design presets')); ?></h2>
    <?php if(sb_admin_query_flag('preset_saved'))echo '<p role="status">'.esc_html(sb_i('Design gespeichert.','Design saved.')).'</p>'; ?>
    <p><?php echo esc_html(sb_i('Exportiert die aktuellen Werte für Hintergrund, Übergänge, Galerieschalter, Menüposition, Linkstile, allgemeine Galerieabstände und die vier Hauptschriftregeln. Bilder, Schriftdateien, Seiten, Menüeinträge und Formulare bleiben auf dieser Website.','Exports current background, transitions, gallery controls, menu position, link styles, global gallery spacing and four main typography rules. Images, font files, pages, menu links and forms stay on this site.')); ?></p>
    <p><button type="button" class="button" id="sb-export"><?php echo esc_html(sb_i('Vorlage exportieren','Export preset')); ?></button></p>
    <p><?php echo esc_html(sb_i('Eine JSON-Datei lädt die Werte in die entsprechenden Reiter. Prüfe das Ergebnis in der Live-Vorschau. Erst „Vorlage anwenden“ speichert das Design für das Portfolio. Die Theme-Einstellungen bleiben unverändert.','A JSON file fills the matching tabs. Check the live preview first. Apply preset saves the portfolio design only. Your theme settings stay unchanged.')); ?></p>
    <input type="file" id="sb-file" accept=".json,application/json">
    <p id="sb-file-status" role="status" hidden></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="sb-apply">
    <input type="hidden" name="action" value="ps_preset">
    <?php wp_nonce_field('ps_preset'); ?>
    <input type="hidden" name="design">
    <button class="button button-primary" disabled><?php echo esc_html(sb_i('Vorlage anwenden','Apply preset')); ?></button>
    </form></div>
    <dialog id="sb-live" aria-label="<?php echo esc_attr(sb_i('Live-Vorschau','Live preview')); ?>">
    <div class="sb-tools">
    <select aria-label="<?php echo esc_attr(sb_i('Seite','Page')); ?>">
    <?php foreach(pages() as $k=>$id)if($id&&role($id)===$k&&url($k)&&current_user_can('edit_post',$id)): ?>
    <option data-id="<?php echo (int)$id; ?>" data-home="<?php echo $k==='home'?'1':'0'; ?>" data-series="<?php echo str_starts_with($k,'series-')?'1':''; ?>" value="<?php echo esc_url(url($k)); ?>"><?php echo esc_html(get_the_title($id)); ?></option>
    <?php endif; ?>
    </select>
    <button type="button" class="button" data-width="1440" aria-pressed="true">Desktop</button>
    <button type="button" class="button" data-width="820" aria-pressed="false">Tablet</button>
    <button type="button" class="button" data-width="390" aria-pressed="false"><?php echo esc_html(sb_i('Handy','Phone')); ?></button>
    <button type="button" class="button" id="sb-end"><?php echo esc_html(sb_i('Schließen','Close')); ?></button>
    </div>
    <div class="sb-screen"><iframe name="sb-site-preview" title="SmartBeaver" sandbox="allow-scripts allow-same-origin"></iframe></div>
    <form target="sb-site-preview" method="post">
    <input type="hidden" name="sb_nonce" value="<?php echo esc_attr(wp_create_nonce('ps_preview')); ?>">
    <input type="hidden" name="design">
    <input type="hidden" name="scene">
    </form></dialog>
    <?php
}
function sb_data($key){
    // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The calling handlers verify the nonce and validate the decoded JSON schema.
    $raw=isset($_POST[$key])&&is_string($_POST[$key])?wp_unslash($_POST[$key]):'';
    $value=strlen($raw)<=250000?json_decode($raw,true,12):null;
    if(!is_array($value))wp_die('Invalid data', '', ['response'=>400]);
    return $value;
}
function sb_library_cover($data){
    $id=absint($data['cover']??0);
    if($id&&(!wp_attachment_is_image($id)||!current_user_can('read_post',$id)||get_post_status($id)==='trash')){
        wp_die(esc_html(sb_i('Hintergrundbild fehlt. Bitte die Vorlage prüfen.','Missing cover image. Check the preset.')));
    }
    return $id;
}
function sb_design($preview){
    $data=sb_data('design');
    if(($data['format']??'')!=='SmartBeaver/1')wp_die('Invalid preset');
    $fields=$data['fields']??[];
    if(!is_array($fields))wp_die('Invalid preset');
    $num=static function($key,$lo,$hi)use($fields){
        $n=filter_var($fields[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>$lo,'max_range'=>$hi]]);
        if($n===false)wp_die('Invalid preset');
        return $n;
    };
    $bg=[];
    $current=panel_values();
    foreach(panel_controls() as $key=>[$label,$max]){
        // Designs from before 1.10 keep the site's current transition settings.
        $legacy=in_array($key,['pagefade','photofade','studiofade'],true)&&!array_key_exists($key,$fields);
        $bg[$key]=$legacy?$current[$key]:$num($key,0,$max);
    }
    $cover=backdrop();
    if(!$preview&&isset($data['cover']))$cover['image']=sb_library_cover($data);
    $color=is_string($fields['color']??null)?sanitize_hex_color($fields['color']):'';
    if(!$color||strlen($color)!==7)wp_die('Invalid color');
    $cover['color']=$color;
    $cover['alpha']=$num('cover_alpha',0,100);
    $cover['blur']=$num('cover_blur',0,40);
    $buttons=sb_buttons();
    foreach($buttons as $k=>$old){
        $v=$fields["switch[$k]"]??$old;
        if(isset(sb_dock_defaults()[$k])){
            $buttons[$k]=sb_dock_value($k,$v);
            continue;
        }
        if(!is_string($v)||strlen($v)>100||sanitize_text_field($v)==='')wp_die('Invalid label');
        if($k==='start'&&!in_array($v,['clean','shuffle'],true))wp_die('Invalid selection');
        if(str_ends_with($k,'_icon')&&!isset(sb_icons()[$v]))wp_die('Invalid icon');
        if(str_ends_with($k,'_size')&&isset($fields["switch[$k]"]))$v=(string)$num("switch[$k]",12,48);
        if(str_ends_with($k,'_char')&&!preg_match('/^\X$/u',$v))wp_die('Invalid character');
        $buttons[$k]=sanitize_text_field($v);
    }
    $result=['background'=>$bg,'buttons'=>$buttons,'sticky_nav'=>empty($fields['sticky_nav'])?'0':'1'];
    $opts=sb_gp_options();
    $type=get_option('ps_type',[]);
    $allowed=font_catalog($opts);
    $rows=type_targets($opts);
    if(!empty($type['sync'])&&gp_dynamic()){
        foreach($rows as $id=>$row){
            $type[$id]=$row[3]??'';
            $type['weights'][$id]=$row[4]??'';
        }
    }
    $type['sync']=false;
    foreach($rows as $id=>$row){
        if(!$preview&&!in_array($id,['body','all-headings','primary-menu-items','buttons'],true))continue;
        $name=$fields["font[$id]"]??null;
        if(!is_string($name)||($name!==''&&!isset($allowed[$name])))continue;
        if(!$preview&&in_array($allowed[$name]??'',['Google Fonts','GeneratePress · Google'],true))continue;
        $type[$id]=$name;
        $weight=$fields["weight[$id]"]??'';
        if(!in_array($weight,sb_weights(),true))wp_die('Invalid weight');
        $type['weights'][$id]=$weight;
        if(empty($fields["fluid[$id]"]))unset($type['sizes'][$id]);
        else $type['sizes'][$id]=[$num("phone[$id]",10,120),$num("desktop[$id]",10,120)];
    }
    $result['type']=$type;
    $result['links']=sb_layout_values($fields,'links');
    $result['grid']=sb_layout_values($fields,'grid');
    if($preview){
        $table_width=sb_home_table_width_change($fields['home_table_width']??null,$fields['home_table_width_previous']??null);
        if($table_width!==null)$result['home_table_width']=$table_width;
        $scene=sb_data('scene');
        if(!is_array($scene['photos']??null)||!is_array($scene['menu']??null))wp_die('Invalid preview');
        $id=get_queried_object_id();
        if(isset($scene['overrides'][$id])){
            $config=sb_custom($scene['overrides'][$id],$result['grid']);
            add_filter('ps_layout_preview',static fn()=>$config);
        }
        $cover['image']=absint($scene['image']??0);
        if($cover['image']&&!current_user_can('read_post',$cover['image']))$cover['image']=0;
        $layout=nav_layout();
        foreach($layout as $group=>$known){
            $ordered=[];
            foreach((array)($scene['menu'][$group]??[]) as $item){
                $key=$item[0]??null;
                if(is_string($key)&&isset($known[$key]))$ordered[$key]=!empty($item[1]);
            }
            $layout[$group]=$ordered+$known;
        }
        $result['layout']=$layout;
        $result['menu_names']=sb_menu_names($scene['menu_names']??[],$layout);
        $photos=get_option('ps_photos',[]);
        foreach(array_merge(['home'],series_keys()) as $key){
            if(!array_key_exists($key,$scene['photos']??[]))continue;
            $ids=$scene['photos'][$key];
            if($ids===null){$photos[$key]=[];continue;}
            if(!is_array($ids))continue;
            $photos[$key]=array_values(array_filter(wp_parse_id_list($ids),static fn($id)=>$id&&wp_attachment_is_image($id)&&current_user_can('read_post',$id)));
        }
        $result['photos']=$photos;
    }
    $result['backdrop']=$cover;
    return $result;
}
add_action('admin_post_ps_preset',static function(){
    if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die('403');
    check_admin_referer('ps_preset');
    $settings=sb_design(false);
    foreach($settings as $key=>$value)update_option('ps_'.$key,$value,false);
    sb_clear_cache();
    wp_safe_redirect(admin_url('admin.php?page=ps-studio&preset_saved=1#design'));
    exit;
});
function sb_render_studio_preview($nonce){
    if(!current_user_can('manage_options')||!current_user_can('edit_post',get_queried_object_id())||!wp_verify_nonce($nonce,'ps_preview'))wp_die('403');
    sb_skip_page_cache();
    show_admin_bar(false);
    foreach(sb_design(true) as $key=>$value)add_filter('pre_option_ps_'.$key,static fn()=>$value);
    sb_studio_preview(true);
    add_action('wp_footer',static function(){
        echo '<script>document.addEventListener("click",function(e){if(e.target.closest("a:not(.hs-shot)"))e.preventDefault()},true);document.addEventListener("submit",function(e){e.preventDefault();e.stopImmediatePropagation()},true);</script>';
    });
}



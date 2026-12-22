<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/post-photos.php';
require_once __DIR__.'/manager.php';
require_once __DIR__.'/menu-sync.php';
require_once __DIR__.'/additional-menu-editor.php';
require_once __DIR__.'/starter.php';
require_once __DIR__.'/setup-assistant.php';
require_once __DIR__.'/dashboard.php';
require_once __DIR__.'/project-support.php';
require_once __DIR__.'/attachment-tools.php';
require_once __DIR__.'/media-settings.php';
require_once __DIR__.'/image-import.php';
add_action('admin_enqueue_scripts',static function(){
    if(!current_user_can('manage_options'))return;
    wp_add_inline_style('admin-menu', '#toplevel_page_ps-studio > a .wp-menu-image img {'
        .'width:20px;height:20px;box-sizing:content-box;object-fit:contain;padding:7px 0 0;opacity:1;}');
});
add_action('admin_menu',static function(){
    $icon=sb_logo_url();
    $top=add_menu_page('SmartBeaver','SmartBeaver','manage_options','ps-studio',__NAMESPACE__.'\\panel',$icon,3);
    $hook=add_media_page('SmartBeaver','SmartBeaver','manage_options',BASE,__NAMESPACE__.'\\panel');
    foreach([$top,$hook] as $screen) add_action('load-'.$screen, static function(){
        if(sb_in_media_settings()){
            add_filter('admin_body_class',static fn($class)=>$class.' sb-media-embedded');
            sb_enqueue_media_settings();
        }
        if(sb_in_customizer()){
            add_filter('admin_body_class',static fn($class)=>$class.' sb-customizer-studio');
            wp_enqueue_script(BASE.'-customizer',plugins_url('customizer.js',__FILE__),[],sb_version(),true);
            wp_enqueue_style(BASE.'-customizer',plugins_url('customizer.css',__FILE__),[],sb_version());
        }
        wp_enqueue_media();
        sb_mcp_enqueue_admin();
        if(!sb_in_media_settings())wp_enqueue_script(BASE.'-image-import',plugins_url('image-import.js',__FILE__),['media-editor'],sb_version(),true);
        wp_enqueue_script(BASE.'-social-admin',plugins_url('social-profiles-admin.js',__FILE__),[],sb_version(),true);
        wp_enqueue_script(BASE.'-frames',plugins_url('studio.js',__FILE__),[],sb_version(),true);
        wp_enqueue_script(BASE.'-manager',plugins_url('manager.js',__FILE__),['ps-design',BASE.'-frames'],sb_version(),true);
        if(current_user_can('manage_options'))sb_enqueue_share_preview();
        wp_enqueue_script(BASE.'-webp',plugins_url('webp.js',__FILE__),['jquery'],sb_version(),true);
        wp_enqueue_style(BASE.'-admin',plugins_url('admin.css',__FILE__),[],sb_version());
        wp_enqueue_script('ps-optimize',plugins_url('optimization.js',__FILE__),['jquery'],sb_version(),true);
        wp_enqueue_script('ps-grid',plugins_url('layout.js',__FILE__),['jquery'],sb_version(),true);
        wp_enqueue_script('ps-images',plugins_url('images.js',__FILE__),['jquery'],sb_version(),true);
        wp_enqueue_script('ps-design',plugins_url('design.js',__FILE__),['ps-curate'],sb_version(),true);
        wp_enqueue_script('ps-curate',plugins_url('curate.js',__FILE__),['jquery-ui-sortable','media-editor'],sb_version(),true);
    });
});
add_action('admin_post_ps_save',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('ps_edit');
    $selected=sb_gallery_changes(sb_post_array('photos',null),sb_post_array('reset'),sb_post_text('gallery_revision'));
    if(is_wp_error($selected))wp_die(esc_html($selected->get_error_message()),'',['response'=>409]);
    save_galleries($selected);
    if(get_option('ps_photos',[])!==$selected)wp_die(esc_html(sb_text('Speichern fehlgeschlagen. Bitte neu laden.')));
    if(isset($_POST['caption_defaults'])){
        $fields=['series'=>isset($_POST['series']),'model'=>isset($_POST['model'])];
        if(update_option('ps_caption_fields',$fields,false))sb_clear_cache();
        if(caption_settings()!==$fields)wp_die(esc_html(sb_text('Einstellungen konnten nicht gespeichert werden.')));
    }
    sb_saved(admin_url('admin.php?page=ps-studio&saved=1#photos'));
});
add_action('admin_post_ps_blur',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('ps_blur');
    $values=$before=panel_values();
    foreach(panel_controls() as $key=>[$label,$max]) {
        if(in_array($key,['pagefade','photofade','studiofade'],true)&&!array_key_exists($key,$_POST))continue;
        $value=filter_var(sb_post_text($key),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>$max]]);
        if ($value===false) wp_die(esc_html($label).' muss zwischen 0 und '.esc_html($max).' liegen.');
        $values[$key]=$value;
    }
    $new_cover=backdrop_input();
    $desktop_layout=sb_post_text('desktop_layout');
    if($desktop_layout!==''&&($desktop_layout==='clean'||!isset(sb_home_layout_names('en')[$desktop_layout])))wp_die('Invalid desktop layout');
    $buttons_changed=update_option('ps_buttons',sb_switch_input(),false);
    $grid_changed=false;
    if($desktop_layout!==''){
        $grid=get_option('ps_grid',[]);
        $grid_changed=update_option('ps_grid',array_replace($grid,['grid_home_style'=>$desktop_layout]),false);
    }
    $cover_changed=update_option('ps_backdrop',$new_cover,false);
    $before['studiofade']=$values['studiofade'];
    $changed=update_option('ps_background',$values,false);
    if (($changed&&$values!==$before)||$cover_changed||$buttons_changed||$grid_changed) {
        if(isset(pages()['home']))clean_post_cache(pages()['home']);
        sb_clear_cache();
    }
    if (panel_values()!==$values) wp_die(esc_html(sb_text('Die Einstellungen konnten nicht gespeichert werden.')));
    sb_saved(admin_url('admin.php?page=ps-studio&blur_saved=1#background'));
});
function sb_fade_fields($values,$photo){
    $controls=panel_controls();
    $groups=[
        'pagefade'=>[sb_i('Seitenwechsel','Page transitions'),160,560,
            sb_i('Auf allen SmartBeaver-Seiten. Beim ersten Aufruf blendet der Inhalt ein. Unterstützte Browser überblenden beim Wechsel beide Seiten.','On all SmartBeaver pages. Content fades in on first visit. Supported browsers crossfade between pages.')],
        'photofade'=>[sb_i('Vollbildfotos','Full-screen photos'),90,300,
            sb_i('Beim Öffnen und Weiterblättern im Vollbild auf der Startseite und in Serien. Die mobile Bilderliste bleibt unverändert.','When opening or browsing full-screen photos on the homepage and in series. The mobile photo list stays unchanged.')],
        'studiofade'=>[sb_i('Reiterwechsel im Studio','Studio tabs'),90,300,
            sb_i('Nur im SmartBeaver-Backend. Beim Wechsel der Bereiche und Reiter blendet der neue Inhalt ein. Die Navigation bleibt stehen.','Only in the SmartBeaver dashboard. The new content fades in when switching sections or tabs. Navigation stays in place.')]
    ];
    $labels=[sb_i('Aus','Off'),sb_i('Schnell','Fast'),sb_i('Optimal','Balanced'),sb_i('Langsam','Slow')];
    foreach($groups as $key=>[$title,$fast,$slow,$description]):
        [,$max,$normal]=$controls[$key];
        $value=$values[$key];
        ?>
        <fieldset class="sb-fade">
        <legend><?php echo esc_html($title); ?></legend>
        <p id="hs-<?php echo esc_attr($key); ?>-help"><?php echo esc_html($description); ?></p>
        <div class="sb-fade-choices">
        <?php foreach([0,$fast,$normal,$slow] as $i=>$ms): ?>
        <button type="button" data-fade="<?php echo esc_attr($ms); ?>" aria-pressed="<?php echo $ms===$value?'true':'false'; ?>"><?php echo esc_html($labels[$i]); ?><small><?php echo esc_html($ms); ?> ms</small></button>
        <?php endforeach; ?>
        </div>
        <div class="sb-fade-time">
        <input type="range" min="0" max="<?php echo esc_attr($max); ?>" step="1" id="hs-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>" data-unit="ms" aria-label="<?php echo esc_attr($title.' · '.sb_i('Dauer in Millisekunden','Duration in milliseconds')); ?>" aria-describedby="hs-<?php echo esc_attr($key); ?>-help">
        <output for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($value); ?> ms</output>
        </div>
        <button type="button" class="sb-fade-demo" aria-label="<?php echo esc_attr($title.' · '.sb_i('Vorschau abspielen','Play preview')); ?>">
         <img alt="" src="<?php echo esc_url($photo); ?>"><span>▷ &nbsp;<?php echo esc_html(sb_i('Vorschau abspielen','Play preview')); ?></span>
        </button>
        </fieldset>
    <?php endforeach;
}
function blur_panel(){
    $values=panel_values();
    $photo=plugins_url('preview-landscape.svg',__FILE__);
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="hs-blur-form">
    <input type="hidden" name="action" value="ps_blur">
    <?php wp_nonce_field('ps_blur'); ?>
    <div class="sb-card"><span class="sb-mark">01 · <?php echo esc_html(sb_i('Startseite ab 701 px Breite','Homepage from 701 px wide')); ?></span>
    <h2><?php echo esc_html(sb_i('Kontrast hinter den Bedienelementen','Contrast behind controls')); ?></h2>
    <p><strong><?php echo esc_html(sb_i('Beide Leuchttische, Wäscheleine und Raster','Both light tables, Clothesline and grid')); ?></strong><br>
    <?php echo esc_html(sb_i('Die Fläche hinter Logo, Pfeilen und Galerieschalter macht sie auf Fotos besser lesbar. Bei Exhibition bleibt nur das Logo hinterlegt.','The backdrop makes the logo, arrows and gallery switch easier to see over photos. In Exhibition only the logo keeps this backdrop.')); ?></p>
    <p><strong><?php echo esc_html(sb_i('Menü in allen Ansichten','Menu in all views')); ?></strong><br>
    <?php echo esc_html(sb_i('Die Vorschau zeigt den Menüstil „Automatisch“. Nur bei diesem Stil wirken die Regler auch auf das Menü. Andere Stile wie Mattglas bearbeitest du unter Website → Navigation.','The preview shows the Automatic menu. Only this menu style uses these controls. Edit other styles such as Frosted glass under Website → Navigation.')); ?></p>
    <div id="hs-blur-demo" style="<?php echo esc_attr(panel_vars()); ?>isolation:isolate;position:relative;display:flex;gap:22px;align-items:center;justify-content:center;height:138px;overflow:hidden;background:#333;color:white">
      <?php if($photo): ?><img alt="" src="<?php echo esc_url($photo); ?>" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2;opacity:.82"><?php endif; ?>
      <strong>[ SERIES ]</strong><strong>[ NEWS ]</strong><strong>[ ABOUT ]</strong>
    </div>
    <style>
    #hs-blur-demo strong{font:500 13px/1.45 Arial;color:white;position:relative;isolation:isolate;--fog:0 0 0;white-space:nowrap}
    #hs-blur-form .hs-control{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
    #hs-blur-form .hs-control label{width:180px}
    #hs-blur-form input[type=range]{flex:1;min-width:100px}
    #hs-blur-form output{min-width:49px;text-align:right;font-variant-numeric:tabular-nums}
    #hs-blur-demo strong::after{
  content:"";display:var(--hs-panel,none);position:absolute;z-index:-1;pointer-events:none;
  inset:calc(var(--trim-y,0px) - var(--hs-spread,8px)) calc(var(--trim-x,0px) - var(--hs-spread,8px));
  background:rgb(var(--fog) / var(--hs-opacity,0%));
  -webkit-backdrop-filter:blur(var(--hs-blur,0px));backdrop-filter:blur(var(--hs-blur,0px));
  --fade:min(12px,calc(3px + var(--hs-spread,8px) * .65));
  mask-image:linear-gradient(to right,transparent,#000 var(--fade),#000 calc(100% - var(--fade)),transparent),linear-gradient(to bottom,transparent,#000 var(--fade),#000 calc(100% - var(--fade)),transparent);
  mask-composite:intersect;
}
    </style>
    <?php foreach(panel_controls() as $key=>[$label,$max,$default,$unit]): ?>
    <?php if(in_array($key,['pagefade','photofade','studiofade'],true))continue; ?>
    <?php if($key==='contrast'): ?>
    <p><?php echo esc_html(sb_i('Die Unschärfe wirkt nur innerhalb der Fläche. Um die Fläche auszuschalten, setze Unschärfe und Deckkraft auf 0.','Blur applies only inside the backdrop. Set both blur and opacity to 0 to turn it off.')); ?></p>
    </div>
    <div class="sb-card"><span class="sb-mark">02 · <?php echo esc_html(sb_i('SmartBeaver auf allen Geräten','SmartBeaver on all devices')); ?></span><?php backdrop_fields(); ?></div>
    <?php sb_switch_fields(); ?>
    <div class="sb-card"><span class="sb-mark">04 · <?php echo esc_html(sb_i('Website und Studio','Website and studio')); ?></span><h2>Übergänge</h2>
    <p><?php echo esc_html(sb_i('Wähle ein Tempo oder stelle die Dauer mit dem Regler ein. Bei „Aus“ oder reduzierter Bewegung am Gerät erscheint der Inhalt sofort.','Choose a speed or adjust the duration with the slider. Off or reduced motion on the device shows content immediately.')); ?></p>
    <?php sb_fade_fields($values,$photo); ?>
    <h3><?php echo esc_html(sb_i('Kontrast und Navigation','Contrast and navigation')); ?></h3>
    <p><?php echo esc_html(sb_i('Der Farbwechsel bestimmt, wie schnell sich die Bedienelemente auf der Startseite an helle oder dunkle Fotos anpassen. Die Menüzeiten gelten auf allen SmartBeaver-Seiten.','The color transition sets how quickly homepage controls adapt to light or dark photos. Menu durations apply to all SmartBeaver pages.')); ?></p>
    <p><?php echo esc_html(sb_i('Bei 0 ms oder reduzierter Bewegung erfolgt der Wechsel sofort. Diese Regler ändern die Fotoanimation beim Wechsel ins Raster nicht.','Transitions are instant at 0 ms or with reduced motion. These controls do not affect the photo animation when switching to the grid.')); ?></p><?php endif; ?>
    <p class="hs-control">
        <label for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
        <input id="hs-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" type="range" min="0" max="<?php echo esc_attr($max); ?>" step="1" value="<?php echo esc_attr($values[$key]); ?>" data-unit="<?php echo esc_attr($unit); ?>">
        <output for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($values[$key]).' '.esc_html($unit); ?></output>
        <button type="button" class="button-link" data-reset="<?php echo esc_attr($default); ?>" aria-label="<?php echo esc_attr($label.' zurücksetzen'); ?>">Standard</button>
    </p>
    <?php endforeach; ?>
    </div><div class="sb-save sb-wide">
    <?php if(sb_admin_query_flag('blur_saved')) echo '<span role="status">Gespeichert.</span>'; ?>
    <button type="submit" class="button button-primary">Änderungen speichern</button></div>
    </form>
    <?php
}
add_action('admin_post_ps_captions',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('ps_captions');
    $fields=['series'=>isset($_POST['series']),'model'=>isset($_POST['model'])];
    update_option('ps_caption_fields',$fields,false);
    if (caption_settings()!==$fields) wp_die(esc_html(sb_text('Einstellungen konnten nicht gespeichert werden.')));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&captions_saved=1#captions'));
});
function caption_panel(){
    $fields=caption_settings();
    ?>
    <details class="sb-captions"><summary>Bildunterschriften im Vollbild</summary>
    <input type="hidden" name="caption_defaults" value="1">
    <div class="sb-caption-body">
    <div><p><?php echo esc_html(sb_i('Was soll neben dem Bildzähler stehen? Diese Auswahl gilt für alle Galerien.','What should appear beside the photo counter? These defaults apply to all galleries.')); ?></p>
    <?php if(sb_admin_query_flag('captions_saved')) echo '<p role="status">Anzeige gespeichert.</p>'; ?>
    <label><input type="checkbox" name="series" <?php checked($fields['series']); ?>> Serienname</label>　 
    <label><input type="checkbox" name="model" <?php checked($fields['model']); ?>> Modelname</label>
    <p><?php echo esc_html(sb_i('Fehlende Angaben bleiben leer. Einstellungen am einzelnen Foto haben Vorrang.','Missing names are omitted. Individual photo settings take priority.')); ?></p>
    <a target="_blank" rel="noopener" href="<?php echo esc_url(admin_url('upload.php')); ?>"><?php echo esc_html(sb_i('Namen in der Mediathek bearbeiten ↗','Edit names in the Media Library ↗')); ?></a></div>
    <figure><img alt="" loading="lazy" src="<?php echo esc_url(plugins_url('preview-landscape.svg',__FILE__)); ?>">
    <figcaption><?php echo esc_html(sb_i('Beispiel','Example')); ?><output aria-live="polite"></output></figcaption></figure>
    </div></details>
    <?php
}
add_filter('attachment_fields_to_edit',static function($fields,$post){
    if (!wp_attachment_is_image($post->ID) || !current_user_can('edit_post',$post->ID)) return $fields;
    $screen=get_current_screen();
    if($screen&&$screen->base==='post'&&$screen->post_type==='attachment')return $fields;
    foreach (['series'=>'Serienname','model'=>'Modelname'] as $key=>$name) {
        $field='ps_'.$key.'_label';
        $fields[$field]=['label'=>sb_text('Vollbild').' · '.sb_text($name),'input'=>'text','value'=>get_post_meta($post->ID,'_'.$field,true),
            'helps'=>sb_text($key==='series'?'Leer für automatische Zuordnung.':'Nur zur Veröffentlichung freigegebene Namen.')];
    }
    return $fields;
},10,2);
function sb_update_attachment_labels($id,$labels){
    $changed=false;
    foreach (['ps_series_label','ps_model_label'] as $field) {
        if (!isset($labels[$field]) || !is_string($labels[$field])) continue;
        $value=sanitize_text_field($labels[$field]);
        if ($value===get_post_meta($id,'_'.$field,true)) continue;
        $changed=true;
        if ($value==='') delete_post_meta($id,'_'.$field);
        else update_post_meta($id,'_'.$field,wp_slash($value));
    }
    return $changed;
}
add_filter('attachment_fields_to_save',static function($post,$attachment){
    $id=(int)$post['ID'];
    if (!current_user_can('edit_post',$id) || !wp_attachment_is_image($id)) return $post;
    if (sb_update_attachment_labels($id,wp_unslash($attachment))) sb_clear_cache();
    return $post;
},10,2);
add_action('admin_post_ps_navigation',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('ps_navigation');
    $items=[];
    $posted_order=sb_post_array('order');
    foreach(nav_layout() as $group=>$known){
        $order=$posted_order[$group]??[];
        if(!is_array($order)||count($order)!==count($known)||array_diff(array_keys($known),$order))wp_die(esc_html(sb_text('Menü unvollständig. Bitte neu laden.')));
        $items[$group]=[];
        foreach($order as $key)$items[$group][$key]=isset($_POST['visible'][$group][$key]);
    }
    $drafts_enabled=sb_menu_drafts_enabled();
    $keep_menu_only=isset($_POST['menu_drafts_present'])?isset($_POST['menu_drafts']):$drafts_enabled;
    $additional_menu=isset($_POST['additional_menu'])?absint(sb_post_text('additional_menu')):sb_additional_menu_id();
    if($additional_menu)sb_require(wp_get_nav_menu_object($additional_menu),
        'Das zusätzliche Menü ist nicht mehr verfügbar.','The additional menu is no longer available.');
    if($keep_menu_only){
        foreach(sb_menu_draft_candidates($items,$additional_menu) as $id){
            $type=get_post_type_object(get_post_type($id));
            sb_require($type&&current_user_can($type->cap->publish_posts)&&current_user_can('edit_post',$id),
                'Dir fehlt die Berechtigung, alle betroffenen Inhalte auf Entwurf zu setzen.',
                'You do not have permission to move all affected content to draft.');
        }
    }
    if(isset($_POST['menu_names']))sb_menu_save($items,wp_unslash($_POST));
    if(isset($_POST['nav_current']))update_option('ps_links',sb_layout_values(wp_unslash($_POST),'links'),false);
    update_option('ps_layout',$items,false);
    update_option('ps_additional_menu',$additional_menu);
    if(isset($_POST['sticky_present']))update_option('ps_sticky_nav',isset($_POST['sticky_nav'])?'1':'0',false);
    if(nav_layout()!==$items||sb_additional_menu_id()!==$additional_menu)wp_die(esc_html(sb_text('Menü konnte nicht gespeichert werden.')));
    if($keep_menu_only!==$drafts_enabled){
        update_option('ps_menu_drafts',$keep_menu_only?'1':'0',false);
        sb_require(sb_menu_drafts_enabled()===$keep_menu_only,
            'Die Einstellung konnte nicht gespeichert werden.','The setting could not be saved.');
    }
    remove_action('shutdown',__NAMESPACE__.'\\sb_sync_menu_drafts');
    sb_require(sb_sync_menu_drafts(),
        'Einige Inhalte konnten nicht auf Entwurf gesetzt werden. Bitte speichere das Menü erneut.',
        'Some content could not be moved to draft. Save the menu again to retry.');
    $table_width=sb_home_table_width_change(sb_post_text('home_table_width'),sb_post_text('home_table_width_previous'));
    if($table_width!==null){
        update_option('ps_home_table_width',$table_width);
        sb_require(sb_home_table_width()===$table_width,
            'Die Leuchttischbreite konnte nicht gespeichert werden.','The Free Light Table width could not be saved.');
    }
    if(isset($_POST['menu_open_target']))sb_save_menu_targets($items,sb_post_array('menu_open_target'));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&menu_saved=1#navigation'),
        ['refresh'=>$keep_menu_only||$drafts_enabled,'home_table_width'=>sb_home_table_width()]);
});
function navigation_panel(){
    $names=get_option('ps_menu_names',[]);
    $targets=sb_menu_targets();
    $open_targets=get_option('ps_menu_open_targets',[]);
    ?>
    <form method="post" id="hs-navigation" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="ps_navigation"><?php wp_nonce_field('ps_navigation'); ?>
    <h2>Navigation</h2>
    <?php sb_link_panel(); ?>
    <input type="hidden" name="sticky_present" value="1">
    <p><label><input type="checkbox" name="sticky_nav" value="1" <?php checked(get_option('ps_sticky_nav','1'),'1'); ?>> <strong>Menü beim Scrollen oben halten</strong></label></p>
    <?php if(sb_admin_query_flag('menu_saved')) echo '<p role="status">Menü gespeichert.</p>'; ?>
    <p><?php echo esc_html(sb_i('Haken setzen zum Anzeigen. Am Griff ziehen zum Sortieren. Ein neuer Name gilt für beide Menüebenen, die Seite und ihre verknüpften WordPress-Menüeinträge. Leeren entfernt nur den eigenen Menünamen.','Check to show. Drag to reorder. A new name applies to both levels, the page and its linked WordPress menu items. Clearing a name only removes the menu override.')); ?></p>
    <?php foreach(nav_layout() as $group=>$rows): ?>
    <h3><?php if($group==='main')echo esc_html(sb_i('Hauptmenü','Main menu'));else echo esc_html(sb_i('Untermenü','Submenu')).' „<span data-menu-heading>'.esc_html(sb_menu_label('main','series')).'</span>“'; ?></h3>
    <?php if($group==='main'): ?>
    <input type="hidden" name="menu_drafts_present" value="1">
    <p><label><input type="checkbox" name="menu_drafts" value="1" aria-describedby="sb-menu-drafts-help" <?php checked(sb_menu_drafts_enabled()); ?>>
        <strong><?php echo esc_html(sb_i('Inhalte außerhalb des aktiven Menüs auf Entwurf setzen','Move content outside the active menu to draft')); ?></strong>
    </label></p>
    <p class="description" id="sb-menu-drafts-help"><?php echo esc_html(sb_i(
        'Gilt für veröffentlichte und geplante Seiten und Beiträge. Startseite, Rechtstexte und ein separat platzierter Shop bleiben erreichbar. Entwürfe kannst du nach dem Wiedereinblenden selbst veröffentlichen.',
        'Applies to published and scheduled pages and posts. The homepage, legal pages and a separately positioned shop stay accessible. After restoring a menu link, you can publish the draft yourself.'
    )); ?></p>
    <?php endif; ?>
    <div class="hs-order" data-group="<?php echo esc_attr($group); ?>">
    <?php foreach($rows as $key=>$enabled):
        $label=sb_menu_default($group,$key);
        $context=($group==='main'?sb_i('Hauptmenü','Main menu'):sb_i('Untermenü','Submenu')).' · '.$label; ?>
    <div class="hs-row" data-item="<?php echo esc_attr($key); ?>">
        <span class="dashicons dashicons-menu" aria-hidden="true"></span>
        <input type="hidden" name="order[<?php echo esc_attr($group); ?>][]" value="<?php echo esc_attr($key); ?>">
        <input type="checkbox" aria-label="<?php echo esc_attr(sb_i('Anzeigen','Show').' · '.$context); ?>" name="visible[<?php echo esc_attr($group); ?>][<?php echo esc_attr($key); ?>]" value="1" <?php checked($enabled); ?>>
        <div class="sb-menu-field">
        <input type="text" class="sb-menu-name" name="menu_names[<?php echo esc_attr($group); ?>][<?php echo esc_attr($key); ?>]" maxlength="80" autocomplete="off" aria-label="<?php echo esc_attr(sb_i('Menüname','Menu name').' · '.$context); ?>" placeholder="<?php echo esc_attr($label); ?>" value="<?php echo esc_attr($names[$group][$key]??''); ?>">
        <small hidden><?php echo esc_html(sb_i('Standard','Default').' · '.$label); ?></small>
        <?php $page=$targets['pages'][$key]??null; ?>
        <span class="sb-menu-target" data-page-title="<?php echo esc_attr($page['title']??''); ?>"><?php echo esc_html($key==='series'?sb_i('Öffnet das Untermenü · Keine eigene Seite','Opens the submenu · No page'):($page?sb_i('Seite','Page').' · '.sb_menu_summary($page):sb_i('Keine Seite verknüpft','No linked page'))); ?></span>
        <?php if($key!=='series'&&$page)sb_menu_open_field('menu_open_target['.$group.']['.$key.']',$open_targets[$group][$key]??'_self',$context); ?>
        <?php if($page&&!empty($names[$group][$key])&&$page['title']!==$names[$group][$key]): ?>
        <button type="button" class="button-link" data-apply-name><?php echo esc_html(sb_i('Diesen Namen als Seitentitel übernehmen','Use this name as the page title')); ?></button>
        <?php endif; ?>
        </div>
        <button type="button" class="button-link" data-clear-name hidden aria-label="<?php echo esc_attr(sb_i('Zurücksetzen','Reset').' · '.$context); ?>"><?php echo esc_html(sb_i('Zurücksetzen','Reset')); ?></button>
        <button type="button" class="button" data-dir="up" aria-label="<?php echo esc_attr($label); ?> nach oben">↑</button>
        <button type="button" class="button" data-dir="down" aria-label="<?php echo esc_attr($label); ?> nach unten">↓</button>
    </div>
    <?php endforeach; ?>
    </div>
    <?php if($group==='main')sb_additional_menu_control(); ?>
    <?php endforeach; sb_menu_review($targets); submit_button('Menü speichern'); ?>
    </form>
    <?php sb_additional_menu_editor(); ?>
    <?php
}
function sb_pages_panel(){
    ?>
    <h2><?php echo esc_html(sb_i('Seiten','Pages')); ?></h2>
    <?php
    $sections=['home'=>[],'series'=>[],'other'=>[]];
    foreach(pages() as $key=>$id)if($id&&role($id)===$key&&current_user_can('edit_post',$id)){
        $section=$key==='home'?'home':(str_starts_with($key,'series-')?'series':'other');
        $sections[$section][$key]=$id;
    }
    foreach(['home'=>sb_i('Startseite','Homepage'),'series'=>sb_i('Serien','Series'),'other'=>sb_i('Weitere Seiten','Other pages')] as $section=>$title):
        if(!$sections[$section])continue; ?>
        <h3><?php echo esc_html($title); ?></h3>
        <?php foreach($sections[$section] as $key=>$id):
            $photos=$section==='other'?[]:gallery_ids($key);
            $published=get_post_status($id)==='publish';
            $state=$published?sb_i('Veröffentlicht','Published'):(get_post_status($id)==='draft'?sb_i('Entwurf','Draft'):get_post_status_object(get_post_status($id))->label??'');
            $path=$published?wp_parse_url(get_permalink($id),PHP_URL_PATH):'#'.$id;
            $thumb=$photos?wp_get_attachment_image($photos[0],'thumbnail',false,['loading'=>'lazy','alt'=>'','sizes'=>'48px']):'';
        ?>
        <div class="sb-page-entry">
            <div class="sb-page-thumb"><?php echo $thumb?wp_kses_post($thumb):'<span aria-hidden="true" class="dashicons dashicons-media-document"></span>'; ?></div>
            <div><strong><?php echo esc_html(get_the_title($id)); ?></strong>
            <small><?php echo esc_html($state.' · '.$path); ?></small></div>
            <div class="sb-tools">
            <?php if($section!=='other'): ?>
            <button type="button" class="button-link" data-photos="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr(sb_i('Fotos bearbeiten','Manage photos').' · '.get_the_title($id)); ?>"><?php echo count($photos).' '.(count($photos)===1?esc_html(sb_i('Foto','photo')):esc_html(sb_i('Fotos','photos'))); ?></button>
            <?php endif; ?>
            <a class="button" href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>"><?php echo esc_html(sb_i('Bearbeiten','Edit')); ?></a>
            <?php if($href=url($key)): ?><a class="button" href="<?php echo esc_url($href); ?>" target="_blank" rel="noopener"><?php echo $published?esc_html(sb_i('Ansehen ↗','View ↗')):esc_html(sb_i('Vorschau ↗','Preview ↗')); ?></a><?php endif; ?>
            </div>
            <?php sb_featured_image_form($id,'pages'); ?>
        </div>
        <?php endforeach; ?>
    <?php endforeach;
}
function panel(){
    if (!current_user_can('manage_options')) return;
    ob_start(''.__NAMESPACE__.'\\sb_translate_markup');
    $areas=sb_studio_areas();
    $embedded=sb_in_customizer();
    $media=sb_in_media_settings();
    if($media)$areas=array_intersect_key($areas,['optimize'=>true]);
    $start=$media?'images':($embedded?'grid':(isset($areas['setup'])?'setup':'background'));
    $start_area=$media?'optimize':($start==='setup'?'setup':'design');
    echo '<div class="wrap" id="ps-studio" lang="'.esc_attr(sb_languages()['admin']).'" data-start="'.esc_attr($start).'"'.($embedded?' data-customizer':'').($media?' data-media-embed':'').'>';
    if(!$media)sb_header();
    if(sb_admin_query_flag('sb_done'))echo '<p role="status">'.esc_html(sb_i('Änderung gespeichert.','Change saved.')).'</p>';
    echo '<nav class="sb-nav" aria-label="SmartBeaver"><div class="sb-nav-top"><div class="sb-areas">';
    foreach($areas as $area=>[$title,$items]){
        echo '<button type="button" class="sb-area" data-area="'.esc_attr($area).'" aria-controls="sb-area-'.esc_attr($area).'" aria-pressed="'.($area===$start_area?'true':'false').'">'.esc_html($title).'</button>';
    }
    echo '</div></div>';
    foreach($areas as $area=>[$title,$items]){
        $direct=count($items)===1&&isset($items[$area]);
        echo '<div class="sb-sub" id="sb-area-'.esc_attr($area).'" data-group="'.esc_attr($area).'"'.($direct?' data-direct style="display:none"':'').' role="group" aria-label="'.esc_attr($title).'"'.($area===$start_area?'':' hidden').'>';
        foreach($items as $slug=>$label)echo '<a class="nav-tab'.($slug===$start?' nav-tab-active':'').'" href="#'.esc_attr($slug).'"'.($slug===$start?' aria-current="page"':'').'>'.esc_html($label).'</a>';
        echo '</div>';
    }
    echo '</nav><div class="hs-section" data-tab="setup">';
    setup_panel();
    echo '</div><div class="hs-section" data-tab="background">';
    blur_panel();
    echo '</div><div class="hs-section" data-tab="fonts">';
    type_panel();
    echo '</div><div class="hs-section" data-tab="navigation">';
    navigation_panel();
    echo '</div><div class="hs-section" data-tab="pages">';
    sb_pages_panel();
    echo '</div><div class="hs-section" data-tab="social">';
    sb_social_panel();
    if(sb_tracking_allowed()){
        echo '</div><div class="hs-section" data-tab="tracking">';
        sb_tracking_panel();
    }
    echo '</div><div class="hs-section" data-tab="wordpress">';
    sb_wordpress_panel();
    echo '</div><div class="hs-section" data-tab="mobile">';
    sb_mobile_panel();
    echo '</div><div class="hs-section" data-tab="turnstile">';
    sb_turnstile_panel();
    echo '</div><div class="hs-section" data-tab="mcp">';
    sb_mcp_panel();
    echo '</div><div class="hs-section" data-tab="project">';
    sb_project_support_panel();
    if(forms_available()){
        echo '</div><div class="hs-section" data-tab="contact">';
        contact_panel();
    }
    echo '</div><div class="hs-section" data-tab="import">';
    sb_image_import_panel();
    echo '</div><div class="hs-section" data-tab="photos"><h2>Galerien &amp; Reihenfolge</h2>';
    echo '<p><a class="button" href="#import">'.esc_html(sb_i('Bilder importieren und verteilen','Import and place images')).'</a></p>';
    if(sb_admin_query_flag('saved')) echo '<p role="status">Bildauswahl gespeichert.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ps_save">';
    wp_nonce_field('ps_edit');
    caption_panel();
    echo '<p>Unter „Fotos hinzufügen“ mehrere Fotos nacheinander antippen. Nochmals antippen wählt ein Foto ab. Mit „Auswahl hinzufügen“ übernehmen, zum Sortieren ziehen und unten speichern. „Galerie leeren“ entfernt alle Bilder dieser Galerie aus der Anzeige. Die Dateien bleiben erhalten. Haken entfernen und speichern, um ein Foto nur aus dieser Auswahl zu nehmen.</p>';
    ?>
    <div class="sb-form-guide sb-crop-guide">
    <svg viewBox="0 0 174 76" width="174" height="76" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5">
      <rect x="4" y="3" width="50" height="70" rx="2"/><path opacity=".5" d="M5 58l16-17 10 8 11-11 11 12v22H5z" fill="currentColor"/>
      <circle cx="34" cy="21" r="8" fill="currentColor"/><rect x="4" y="7" width="50" height="50" stroke-dasharray="3 3"/>
      <path d="M64 37h15l-5-5m5 5-5 5"/><rect x="89" y="13" width="48" height="48" rx="2"/>
      <circle cx="118" cy="27" r="8" fill="currentColor"/><circle cx="118" cy="27" r="12"/><path opacity=".5" d="M90 56l16-17 10 8 11-11 9 10v14H90z" fill="currentColor"/>
      <path d="M148 24v24h23m-28-19h23v24"/>
    </svg>
    <div><strong><?php echo esc_html(sb_i('Welcher Teil des Fotos soll sichtbar bleiben?','Which part of the photo should stay visible?')); ?></strong>
    <p><?php echo esc_html(sb_i('Öffne „Ausschnitt“ und markiere das Motiv. So bleibt es beim Zuschneiden möglichst im Bild. Original und Vollbild bleiben erhalten.','Open Crop and mark the subject to keep it in view when cropping. The original and full-screen view stay unchanged.')); ?></p></div>
    </div>
    <?php
    $galleries=sb_gallery_snapshot();
    sb_prime_photos(array_merge(...array_values($galleries)));
    // A photo can appear in several series and on the homepage. Scope reuse to this panel.
    $thumbs=[];
    $reuse=sb_standard_image_urls()&&!has_filter('wp_get_attachment_image')&&!has_filter('wp_get_attachment_image_attributes')
        &&!has_filter('wp_calculate_image_srcset')&&!has_filter('wp_calculate_image_sizes')&&!has_filter('wp_get_loading_optimization_attributes');
    $open_gallery=sb_admin_query_text('sb_gallery');
    foreach($galleries as $k=>$ids){
        echo '<section class="hs-set" data-gallery="'.esc_attr($k).'"'.($open_gallery===$k?' data-open-gallery':'').'><h2>'.esc_html($k==='home'?'Startseite':get_the_title(pages()[$k])).'</h2><div class="hs-sort" style="display:flex;flex-wrap:wrap;gap:8px">';
        foreach(array_unique($ids) as $id){
            $variants=implode(',',sb_admin_variants($id));
            if(!$reuse||!isset($thumbs[$id])){
                $thumbs[$id]=wp_get_attachment_image($id,[75,75],false,['loading'=>'lazy','sizes'=>'75px']);
            }
            $image=$thumbs[$id];
            echo '<label style="cursor:move" data-variants="'.esc_attr($variants).'" data-focused="'.(int)is_array(get_post_meta($id,'_ps_focus',true)).'"><input type="checkbox" checked value="'.absint($id).'">'.($image?wp_kses_post($image):'#'.absint($id)).'</label>';
        }
        echo '</div><input type="hidden" name="photos['.esc_attr($k).']" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button hs-add">Fotos hinzufügen</button> <label><input type="checkbox" name="reset['.esc_attr($k).']" value="1"> Galerie leeren</label></section>';
    }
    unset($thumbs);
    sb_unassigned_photos_panel();
    echo '<input type="hidden" name="gallery_revision" value="'.esc_attr(sb_gallery_revision($galleries)).'">';
    submit_button(sb_i('Galerien und Bildunterschriften speichern','Save galleries and captions'));
    echo '</form></div>';
    sb_tools();
    sb_manager_panel();
    sb_image_panel();
    sb_opt_panel();
    sb_grid_panel();
    echo '</div>';
    ob_end_flush();
}

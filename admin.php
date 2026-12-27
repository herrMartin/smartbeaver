<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/post-photos.php';
require_once __DIR__.'/manager.php';
require_once __DIR__.'/menu-sync.php';
require_once __DIR__.'/additional-menu-editor.php';
require_once __DIR__.'/navigation-tree.php';
require_once __DIR__.'/starter.php';
require_once __DIR__.'/setup-assistant.php';
require_once __DIR__.'/dashboard.php';
require_once __DIR__.'/project-support.php';
require_once __DIR__.'/attachment-tools.php';
require_once __DIR__.'/media-settings.php';
require_once __DIR__.'/image-import.php';
require_once __DIR__.'/migration.php';
add_action('admin_enqueue_scripts',static function(){
    if(!current_user_can('manage_options'))return;
    wp_add_inline_style('admin-menu', '#toplevel_page_smartbeaver-studio > a .wp-menu-image img {'
        .'width:20px;height:20px;box-sizing:content-box;object-fit:contain;padding:7px 0 0;opacity:1;}');
});
add_action('admin_menu',static function(){
    $icon=sb_logo_url();
    $top=add_menu_page('SmartBeaver','SmartBeaver','manage_options','smartbeaver-studio',__NAMESPACE__.'\\panel',$icon,81);
    $hook=add_media_page('SmartBeaver','SmartBeaver','manage_options',BASE,__NAMESPACE__.'\\panel');
    foreach([$top,$hook] as $screen) add_action('load-'.$screen, static function(){
        if(sb_in_media_settings()){
            add_filter('admin_body_class',static fn($class)=>$class.' sb-media-embedded');
            sb_enqueue_media_settings();
        }
        if(sb_in_customizer()){
            add_filter('admin_body_class',static fn($class)=>$class.' sb-customizer-studio');
            wp_enqueue_script(BASE.'-customizer',sb_asset_url('customizer.js'),[],sb_version(),true);
            wp_enqueue_style(BASE.'-customizer',sb_asset_url('customizer.css'),[],sb_version());
        }
        wp_enqueue_media();
        sb_mcp_enqueue_admin();
        if(!sb_in_media_settings()){
            wp_enqueue_script(BASE.'-image-import',sb_asset_url('image-import.js'),['media-editor'],sb_version(),true);
            wp_enqueue_style(BASE.'-image-import',sb_asset_url('image-import.css'),[BASE.'-admin'],sb_version());
        }
        wp_enqueue_script(BASE.'-social-admin',sb_asset_url('social-profiles-admin.js'),[],sb_version(),true);
        wp_enqueue_script(BASE.'-frames',sb_asset_url('studio.js'),[],sb_version(),true);
        wp_enqueue_script(BASE.'-galleries',sb_asset_url('gallery-browser.js'),['jquery-ui-sortable'],sb_version(),true);
        wp_enqueue_script(BASE.'-manager',sb_asset_url('manager.js'),['smartbeaver-ps-design',BASE.'-frames',BASE.'-galleries'],sb_version(),true);
        wp_enqueue_script(BASE.'-series-display',sb_asset_url('series-fullscreen.js'),[BASE.'-layout-icons'],sb_version(),true);
        wp_enqueue_style(BASE.'-galleries',sb_asset_url('gallery-browser.css'),[BASE.'-admin'],sb_version());
        if(current_user_can('manage_options'))sb_enqueue_share_preview();
        wp_enqueue_script(BASE.'-webp',sb_asset_url('webp.js'),['jquery'],sb_version().'-r6',true);
        wp_enqueue_style(BASE.'-admin',sb_asset_url('admin.css'),[],sb_version());
        wp_register_style(BASE.'-studio-fonts',false,[],sb_version());
        wp_enqueue_style(BASE.'-studio-fonts');
        wp_add_inline_style(BASE.'-studio-fonts',face_css() ?: '/* SmartBeaver */');
        if(current_user_can('edit_theme_options')&&!sb_in_media_settings()){
            wp_enqueue_script(BASE.'-navigation',sb_asset_url('navigation-tree.js'),['smartbeaver-ps-curate',BASE.'-layout-icons'],sb_version(),true);
            wp_localize_script(BASE.'-navigation','smartBeaverDemos',sb_layout_demo_links());
            wp_localize_script(BASE.'-navigation','smartBeaverMedia',['nonce'=>wp_create_nonce('media-form')]);
            wp_enqueue_style(BASE.'-navigation',sb_asset_url('navigation-tree.css'),[BASE.'-admin'],sb_version());
        }
        wp_enqueue_script('smartbeaver-ps-optimize',sb_asset_url('optimization.js'),['jquery'],sb_version().'-r6',true);
        wp_enqueue_script(BASE.'-cleanup',sb_asset_url('cleanup.js'),['smartbeaver-ps-curate'],sb_version(),true);
        wp_enqueue_style(BASE.'-cleanup',sb_asset_url('cleanup.css'),[BASE.'-admin'],sb_version());
        wp_enqueue_script(BASE.'-health',sb_asset_url('health.js'),[BASE.'-webp'],sb_version().'-r6',true);
        wp_enqueue_script(BASE.'-care',sb_asset_url('care.js'),[BASE.'-health','smartbeaver-ps-curate'],sb_version(),true);
        wp_enqueue_style(BASE.'-health',sb_asset_url('health.css'),[BASE.'-admin'],sb_version());
        wp_enqueue_script('smartbeaver-ps-grid',sb_asset_url('layout.js'),['jquery',BASE.'-layout-icons'],sb_version(),true);
        wp_enqueue_script('smartbeaver-ps-images',sb_asset_url('images.js'),['jquery'],sb_version(),true);
        wp_enqueue_script('smartbeaver-ps-design',sb_asset_url('design.js'),['smartbeaver-ps-curate'],sb_version(),true);
        wp_enqueue_script('smartbeaver-ps-curate',sb_asset_url('curate.js'),['jquery-ui-sortable','media-editor'],sb_version(),true);
    });
});
add_action('admin_post_smartbeaver_ps_save',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_edit');
    $selected=sb_gallery_changes(sb_post_array($_POST,'photos',null),sb_post_array($_POST,'reset'),sb_post_text($_POST,'gallery_revision'));
    if(is_wp_error($selected))wp_die(esc_html($selected->get_error_message()),'',['response'=>409]);
    save_galleries($selected);
    if(get_option('smartbeaver_ps_photos',[])!==$selected)wp_die(esc_html(sb_text('Speichern fehlgeschlagen. Bitte neu laden.')));
    if(isset($_POST['caption_defaults'])){
        $fields=['series'=>isset($_POST['series']),'model'=>isset($_POST['model'])];
        if(update_option('smartbeaver_ps_caption_fields',$fields,false))sb_clear_cache();
        if(caption_settings()!==$fields)wp_die(esc_html(sb_text('Einstellungen konnten nicht gespeichert werden.')));
    }
    $active=sb_post_text($_POST,'active_gallery');
    $open=array_key_exists($active,sb_gallery_snapshot())?'&smartbeaver_sb_gallery='.rawurlencode($active):'';
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&saved=1'.$open.'#photos'));
});
add_action('admin_post_smartbeaver_ps_blur',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_blur');
    $values=$before=panel_values();
    foreach(panel_controls() as $key=>[$label,$max]) {
        if(in_array($key,['pagefade','photofade','studiofade'],true)&&!array_key_exists($key,$_POST))continue;
        $value=filter_var(sb_post_text($_POST,$key),FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>$max]]);
        if ($value===false) wp_die(esc_html($label).' muss zwischen 0 und '.esc_html($max).' liegen.');
        $values[$key]=$value;
    }
    $new_cover=backdrop_input($_POST);
    $desktop_layout=sb_post_text($_POST,'desktop_layout');
    if($desktop_layout!==''&&($desktop_layout==='clean'||!isset(sb_home_layout_names('en')[$desktop_layout])))wp_die('Invalid desktop layout');
    $buttons_changed=update_option('smartbeaver_ps_buttons',sb_switch_input($_POST),false);
    $grid_changed=false;
    if($desktop_layout!==''){
        $grid=get_option('smartbeaver_ps_grid',[]);
        $grid_changed=update_option('smartbeaver_ps_grid',array_replace($grid,['grid_home_style'=>$desktop_layout]),false);
    }
    $cover_changed=update_option('smartbeaver_ps_backdrop',$new_cover,false);
    $before['studiofade']=$values['studiofade'];
    $changed=update_option('smartbeaver_ps_background',$values,false);
    if (($changed&&$values!==$before)||$cover_changed||$buttons_changed||$grid_changed) {
        if(isset(pages()['home']))clean_post_cache(pages()['home']);
        sb_clear_cache();
    }
    if (panel_values()!==$values) wp_die(esc_html(sb_text('Die Einstellungen konnten nicht gespeichert werden.')));
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&blur_saved=1#background'));
});
function sb_fade_fields($values,$photo){
    $controls=panel_controls();
    $groups=[
        'pagefade'=>[sb_i('Seitenwechsel','Page transitions',__('Page transitions','smartbeaver')),160,560,
            sb_i('Wenn eine SmartBeaver-Seite erscheint.','When a SmartBeaver page opens.',__('When a SmartBeaver page opens.','smartbeaver'))],
        'photofade'=>[sb_i('Vollbildfotos','Full-screen photos',__('Full-screen photos','smartbeaver')),90,300,
            sb_i('Beim Öffnen und Blättern im Vollbild.','When opening or browsing full-screen photos.',__('When opening or browsing full-screen photos.','smartbeaver'))],
        'studiofade'=>[sb_i('Reiterwechsel im Studio','Studio tabs',__('Studio tabs','smartbeaver')),90,300,
            sb_i('Nur für dich im Studio sichtbar.','Only visible to you in Studio.',__('Only visible to you in Studio.','smartbeaver'))]
    ];
    $labels=[sb_i('Aus','Off',__('Off','smartbeaver')),sb_i('Schnell','Fast',__('Fast','smartbeaver')),sb_i('Normal','Normal',__('Normal','smartbeaver')),sb_i('Langsam','Slow',__('Slow','smartbeaver'))];
    foreach($groups as $key=>[$title,$fast,$slow,$description]):
        [,$max,$normal]=$controls[$key];
        $value=$values[$key];
        ?>
        <fieldset class="sb-fade">
        <legend><?php echo esc_html($title); ?></legend>
        <p id="hs-<?php echo esc_attr($key); ?>-help"><?php echo esc_html($description); ?></p>
        <div class="sb-fade-choices">
        <?php foreach([0,$fast,$normal,$slow] as $i=>$ms): ?>
        <button type="button" data-fade="<?php echo esc_attr($ms); ?>" aria-pressed="<?php echo $ms===$value?'true':'false'; ?>"><?php echo esc_html($labels[$i]); ?></button>
        <?php endforeach; ?>
        </div>
        <details class="sb-custom-time"><summary><?php echo esc_html(sb_i('Dauer anpassen','Adjust duration',__('Adjust duration','smartbeaver'))); ?> <span data-time></span></summary>
        <div class="sb-fade-time">
        <input type="range" min="0" max="<?php echo esc_attr($max); ?>" step="1" id="hs-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>" data-unit="ms" aria-label="<?php echo esc_attr($title.' · '.sb_i('Dauer in Millisekunden','Duration in milliseconds',__('Duration in milliseconds','smartbeaver'))); ?>" aria-describedby="hs-<?php echo esc_attr($key); ?>-help">
        <output for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($value); ?> ms</output>
        </div></details>
        <button type="button" class="sb-fade-demo" aria-label="<?php echo esc_attr($title.' · '.sb_i('Vorschau abspielen','Play preview',__('Play preview','smartbeaver'))); ?>">
         <img alt="" src="<?php echo esc_url($photo); ?>"><span><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 3l15 9-15 9z"/></svg> <?php echo esc_html(sb_i('Vorschau abspielen','Play preview',__('Play preview','smartbeaver'))); ?></span>
        </button>
        </fieldset>
    <?php endforeach;
}
function blur_panel(){
    $values=panel_values();
    $photo=plugins_url('preview-landscape.svg',__FILE__);
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="hs-blur-form">
    <input type="hidden" name="action" value="smartbeaver_ps_blur">
    <?php wp_nonce_field('smartbeaver_ps_blur'); ?>
    <div class="sb-card sb-backdrop-card"><?php backdrop_fields(); ?></div>
    <div class="sb-card sb-contrast-card">
    <h2><?php echo esc_html(sb_i('Lesbarkeit auf Fotos','Readability over photos',__('Readability over photos','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Hinterlege Logo und Schaltflächen dezent, damit sie auch auf unruhigen Fotos sichtbar bleiben.','Give the logo and controls a subtle backdrop so they stand out on busy photos.',__('Give the logo and controls a subtle backdrop so they stand out on busy photos.','smartbeaver'))); ?></p>
    <div class="sb-bg-presets" role="group" aria-label="<?php echo esc_attr(sb_i('Hinterlegung','Control backdrop',__('Control backdrop','smartbeaver'))); ?>">
    <?php foreach(['0,8,0'=>sb_i('Aus','Off',__('Off','smartbeaver')),'13,8,0'=>sb_i('Dezent','Subtle',__('Subtle','smartbeaver')),'16,14,32'=>sb_i('Deutlich','Strong',__('Strong','smartbeaver'))] as $setting=>$title): ?>
        <button type="button" data-contrast="<?php echo esc_attr($setting); ?>"><?php echo esc_html($title); ?></button>
    <?php endforeach; ?>
    </div>
    <div id="hs-blur-demo" style="<?php echo esc_attr(panel_vars()); ?>" aria-hidden="true">
        <img alt="" src="<?php echo esc_url($photo); ?>">
        <strong>← &nbsp; →</strong><strong><?php echo esc_html(sb_i('Serien','Series',__('Series','smartbeaver'))); ?></strong><strong>Clean Up</strong>
    </div>
    <details class="sb-fine"><summary><?php echo esc_html(sb_i('Hinterlegung anpassen','Customize backdrop',__('Customize backdrop','smartbeaver'))); ?></summary>
    
    <?php
    $controls=panel_controls();
    foreach([
        'blur'=>sb_i('Unschärfe','Blur',__('Blur','smartbeaver')),'spread'=>sb_i('Rand um den Text','Space around text',__('Space around text','smartbeaver')),'opacity'=>sb_i('Deckkraft','Opacity',__('Opacity','smartbeaver')),
        'contrast'=>sb_i('Farbwechsel über Fotos','Color change over photos',__('Color change over photos','smartbeaver')),'submenu'=>sb_i('Untermenü öffnen und schließen','Open and close submenus',__('Open and close submenus','smartbeaver')),'mobilemenu'=>sb_i('Handymenü öffnen und schließen','Open and close mobile menu',__('Open and close mobile menu','smartbeaver'))
    ] as $key=>$label):
        [,$max,$default,$unit]=$controls[$key];
        if($key==='contrast'): ?>
    </details>
    <p class="sb-bg-help"><?php echo esc_html(sb_i('Im Menü wirkt die Hinterlegung nur beim Stil „Automatisch“.','The menu only uses this backdrop with the Automatic style.',__('The menu only uses this backdrop with the Automatic style.','smartbeaver'))); ?> <a href="#navigation"><?php echo esc_html(sb_i('Menüstil ändern','Change menu style',__('Change menu style','smartbeaver'))); ?></a></p>
    </div>
    <div class="sb-card sb-wide sb-timing-card">
    <h2><?php echo esc_html(sb_i('Übergänge','Transitions',__('Transitions','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Wähle das Tempo und spiele eine Vorschau ab. Wenn dein Gerät Bewegungen reduziert, entfällt die Überblendung.','Choose a speed and play a preview. Fades are skipped when your device requests reduced motion.',__('Choose a speed and play a preview. Fades are skipped when your device requests reduced motion.','smartbeaver'))); ?></p>
    <div class="sb-timing-grid"><?php sb_fade_fields($values,$photo); ?></div>
    <details class="sb-fine"><summary><?php echo esc_html(sb_i('Menü und Farbwechsel','Menus and color changes',__('Menus and color changes','smartbeaver'))); ?></summary>
    <p><?php echo esc_html(sb_i('Über hellen und dunklen Fotos wechseln die Bedienelemente ihre Farbe. Bei 0 ms wechseln Farben und Menüs sofort.','Controls change color over light and dark photos. Use 0 ms for instant changes.',__('Controls change color over light and dark photos. Use 0 ms for instant changes.','smartbeaver'))); ?></p>
    <?php endif; ?>
    <p class="hs-control">
        <label for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
        <input id="hs-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" type="range" min="0" max="<?php echo esc_attr($max); ?>" step="1" value="<?php echo esc_attr($values[$key]); ?>" data-unit="<?php echo esc_attr($unit); ?>">
        <output for="hs-<?php echo esc_attr($key); ?>"><?php echo esc_html($values[$key]).' '.esc_html($unit); ?></output>
        <button type="button" class="button-link" data-reset="<?php echo esc_attr($default); ?>" aria-label="<?php echo esc_attr($label.' · '.sb_i('Zurücksetzen','Reset',__('Reset','smartbeaver'))); ?>"><?php echo esc_html(sb_i('Standard','Default',__('Default','smartbeaver'))); ?></button>
    </p>
    <?php endforeach; ?>
    </details></div>
    <?php sb_switch_fields(); ?>
    <div class="sb-save sb-wide">
    <?php if(sb_admin_query_flag('blur_saved')) echo '<span role="status">Gespeichert.</span>'; ?>
    <button type="submit" class="button button-primary">Änderungen speichern</button></div>
    </form>
    <?php
}
add_action('admin_post_smartbeaver_ps_captions',static function(){
    if (!current_user_can('manage_options')) wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_captions');
    $fields=['series'=>isset($_POST['series']),'model'=>isset($_POST['model'])];
    update_option('smartbeaver_ps_caption_fields',$fields,false);
    if (caption_settings()!==$fields) wp_die(esc_html(sb_text('Einstellungen konnten nicht gespeichert werden.')));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&captions_saved=1#captions'));
});
function caption_panel(){
    $fields=caption_settings();
    ?>
    <details class="sb-captions"><summary>Bildunterschriften im Vollbild</summary>
    <input type="hidden" name="caption_defaults" value="1">
    <div class="sb-caption-body">
    <div><p><?php echo esc_html(sb_i('Was soll neben dem Bildzähler stehen? Diese Auswahl gilt für alle Galerien.','What should appear beside the photo counter? These defaults apply to all galleries.',__('What should appear beside the photo counter? These defaults apply to all galleries.','smartbeaver'))); ?></p>
    <?php if(sb_admin_query_flag('captions_saved')) echo '<p role="status">Anzeige gespeichert.</p>'; ?>
    <label><input type="checkbox" name="series" <?php checked($fields['series']); ?>> Serienname</label>　 
    <label><input type="checkbox" name="model" <?php checked($fields['model']); ?>> Modelname</label>
    <p><?php echo esc_html(sb_i('Fehlende Angaben bleiben leer. Einstellungen am einzelnen Foto haben Vorrang.','Missing names are omitted. Individual photo settings take priority.',__('Missing names are omitted. Individual photo settings take priority.','smartbeaver'))); ?></p>
    <a target="_blank" rel="noopener" href="<?php echo esc_url(admin_url('upload.php')); ?>"><?php echo esc_html(sb_i('Namen in der Mediathek bearbeiten ↗','Edit names in the Media Library ↗',__('Edit names in the Media Library ↗','smartbeaver'))); ?></a></div>
    <figure><img alt="" loading="lazy" src="<?php echo esc_url(plugins_url('preview-landscape.svg',__FILE__)); ?>">
    <figcaption><?php echo esc_html(sb_i('Beispiel','Example',__('Example','smartbeaver'))); ?><output aria-live="polite"></output></figcaption></figure>
    </div></details>
    <?php
}
add_filter('attachment_fields_to_edit',static function($fields,$post){
    if (!wp_attachment_is_image($post->ID) || !current_user_can('edit_post',$post->ID)) return $fields;
    $screen=get_current_screen();
    if($screen&&$screen->base==='post'&&$screen->post_type==='attachment')return $fields;
    foreach (['series'=>'Serienname','model'=>'Modelname'] as $key=>$name) {
        $field='smartbeaver_ps_'.$key.'_label';
        $fields[$field]=['label'=>sb_text('Vollbild').' · '.sb_text($name),'input'=>'text','value'=>get_post_meta($post->ID,'_'.$field,true),
            'helps'=>sb_text($key==='series'?'Leer für automatische Zuordnung.':'Nur zur Veröffentlichung freigegebene Namen.')];
    }
    return $fields;
},10,2);
function sb_update_attachment_labels($id,$labels){
    $changed=false;
    foreach (['smartbeaver_ps_series_label','smartbeaver_ps_model_label'] as $field) {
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
add_action('admin_post_smartbeaver_ps_navigation',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_navigation');
    $native=sb_primary_menu_id();
    $items=nav_layout();
    if(!$native){
        $posted_order=sb_post_array($_POST,'order');
        foreach($items as $group=>$known){
            $order=$posted_order[$group]??[];
            if(!is_array($order)||count($order)!==count($known)||array_filter($order,'is_array')||array_diff(array_keys($known),$order))wp_die(esc_html(sb_text('Menü unvollständig. Bitte neu laden.')));
            $items[$group]=[];
            foreach($order as $key)$items[$group][$key]=isset($_POST['visible'][$group][$key]);
        }
    }
    $drafts_enabled=sb_menu_drafts_enabled();
    $keep_menu_only=isset($_POST['menu_drafts_present'])?isset($_POST['menu_drafts']):$drafts_enabled;
    $layout_changed=!$native&&$items!==nav_layout();
    $sync_drafts=$keep_menu_only&&(!$drafts_enabled||$layout_changed);
    if($sync_drafts){
        foreach(sb_menu_draft_candidates($items) as $id){
            $type=get_post_type_object(get_post_type($id));
            sb_require($type&&current_user_can($type->cap->publish_posts)&&current_user_can('edit_post',$id),
                'Dir fehlt die Berechtigung, alle betroffenen Inhalte auf Entwurf zu setzen.',
                'You do not have permission to move all affected content to draft.');
        }
    }
    if(!$native&&isset($_POST['menu_names']))sb_menu_save($items,sb_form_fields($_POST,['menu_names','apply_name','nav_revision','rename_post'],['menu_names','apply_name','rename_post']));
    if(isset($_POST['nav_current']))update_option('smartbeaver_ps_links',sb_layout_values(sb_form_fields($_POST,array_keys(sb_links_default())),'links'),false);
    if(!$native)update_option('smartbeaver_ps_layout',$items,false);
    if(isset($_POST['sticky_present']))update_option('smartbeaver_ps_sticky_nav',isset($_POST['sticky_nav'])?'1':'0',false);
    if(nav_layout()!==$items)wp_die(esc_html(sb_text('Menü konnte nicht gespeichert werden.')));
    if($keep_menu_only!==$drafts_enabled){
        update_option('smartbeaver_ps_menu_drafts',$keep_menu_only?'1':'0',false);
        sb_require(sb_menu_drafts_enabled()===$keep_menu_only,
            'Die Einstellung konnte nicht gespeichert werden.','The setting could not be saved.');
    }
    remove_action('shutdown',__NAMESPACE__.'\\sb_sync_menu_drafts');
    sb_require(!$sync_drafts||sb_sync_menu_drafts(),
        'Einige Inhalte konnten nicht auf Entwurf gesetzt werden. Bitte speichere das Menü erneut.',
        'Some content could not be moved to draft. Save the menu again to retry.');
    if(!$native&&isset($_POST['menu_open_target']))sb_save_menu_targets($items,sb_post_array($_POST,'menu_open_target'));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&menu_saved=1#navigation'),
        ['refresh'=>$sync_drafts||$drafts_enabled!==$keep_menu_only]);
});
function navigation_panel(){
    $names=get_option('smartbeaver_ps_menu_names',[]);
    $targets=sb_menu_targets();
    $open_targets=get_option('smartbeaver_ps_menu_open_targets',[]);
    ?>
    <h2>Navigation</h2>
    <?php sb_additional_menu_editor(); ?>
    <form method="post" id="hs-navigation" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="smartbeaver_ps_navigation"><?php wp_nonce_field('smartbeaver_ps_navigation'); ?>
    <details class="sb-tree-section"><summary><?php echo esc_html(sb_i('Aussehen und Position','Appearance and position',__('Appearance and position','smartbeaver'))); ?>
    <small><?php echo esc_html(sb_i('Menüstil, Untermenüs und Breite','Menu style, submenus and width',__('Menu style, submenus and width','smartbeaver'))); ?></small></summary>
    <?php sb_link_panel(); ?>
    <input type="hidden" name="sticky_present" value="1">
    <p><label><input type="checkbox" name="sticky_nav" value="1" <?php checked(get_option('smartbeaver_ps_sticky_nav','1'),'1'); ?>> <strong>Menü beim Scrollen oben halten</strong></label></p>
    <?php if(sb_admin_query_flag('menu_saved')) echo '<p role="status">Menü gespeichert.</p>'; ?>
    </details>
    <details class="sb-tree-section" data-policy><summary><?php echo esc_html(sb_i('Veröffentlichung von Seiten und Beiträgen','Publishing pages and posts',__('Publishing pages and posts','smartbeaver'))); ?>
    <small><?php echo esc_html(sb_menu_drafts_enabled()?sb_i('Entwurfsregel aktiv','Draft rule enabled',__('Draft rule enabled','smartbeaver')):sb_i('Unabhängig vom Menü','Independent of menu',__('Independent of menu','smartbeaver'))); ?></small></summary>
    <input type="hidden" name="menu_drafts_present" value="1">
    <p><label><input type="checkbox" name="menu_drafts" value="1" aria-describedby="sb-menu-drafts-help" <?php checked(sb_menu_drafts_enabled()); ?>>
        <strong><?php echo esc_html(sb_i('Inhalte außerhalb des aktiven Menüs auf Entwurf setzen','Move content outside the active menu to draft',__('Move content outside the active menu to draft','smartbeaver'))); ?></strong>
    </label></p>
    <p class="description" id="sb-menu-drafts-help"><?php echo esc_html(sb_i('Gilt für veröffentlichte und geplante Seiten und Beiträge. Startseite, Rechtstexte und ein separat platzierter Shop bleiben erreichbar. Entwürfe kannst du nach dem Wiedereinblenden selbst veröffentlichen.','Applies to published and scheduled pages and posts. The homepage, legal pages and a separately positioned shop stay accessible. After restoring a menu link, you can publish the draft yourself.',__('Applies to published and scheduled pages and posts. The homepage, legal pages and a separately positioned shop stay accessible. After restoring a menu link, you can publish the draft yourself.','smartbeaver'))); ?></p>
    </details>
    <details class="sb-tree-section" data-default-menu <?php if(sb_primary_menu_id())echo 'hidden'; ?>>
    <summary><?php echo esc_html(sb_i('Einfache Standardliste und Seitentitel','Basic default list and page titles',__('Basic default list and page titles','smartbeaver'))); ?></summary>
    <p><?php echo esc_html(sb_i('Haken setzen zum Anzeigen. Am Griff ziehen zum Sortieren. Ein neuer Name gilt für beide Menüebenen, die Seite und ihre verknüpften WordPress-Menüeinträge. Leeren entfernt nur den eigenen Menünamen.','Check to show. Drag to reorder. A new name applies to both levels, the page and its linked WordPress menu items. Clearing a name only removes the menu override.',__('Check to show. Drag to reorder. A new name applies to both levels, the page and its linked WordPress menu items. Clearing a name only removes the menu override.','smartbeaver'))); ?></p>
    <?php foreach(nav_layout() as $group=>$rows): ?>
    <h3><?php if($group==='main')echo esc_html(sb_i('Hauptmenü','Main menu',__('Main menu','smartbeaver')));else echo esc_html(sb_i('Untermenü','Submenu',__('Submenu','smartbeaver'))).' „<span data-menu-heading>'.esc_html(sb_menu_label('main','series')).'</span>“'; ?></h3>
    <div class="hs-order" data-group="<?php echo esc_attr($group); ?>">
    <?php foreach($rows as $key=>$enabled):
        $label=sb_menu_default($group,$key);
        $context=($group==='main'?sb_i('Hauptmenü','Main menu',__('Main menu','smartbeaver')):sb_i('Untermenü','Submenu',__('Submenu','smartbeaver'))).' · '.$label; ?>
    <div class="hs-row" data-item="<?php echo esc_attr($key); ?>">
        <span class="dashicons dashicons-menu" aria-hidden="true"></span>
        <input type="hidden" name="order[<?php echo esc_attr($group); ?>][]" value="<?php echo esc_attr($key); ?>">
        <input type="checkbox" aria-label="<?php echo esc_attr(sb_i('Anzeigen','Show',__('Show','smartbeaver')).' · '.$context); ?>" name="visible[<?php echo esc_attr($group); ?>][<?php echo esc_attr($key); ?>]" value="1" <?php checked($enabled); ?>>
        <div class="sb-menu-field">
        <input type="text" class="sb-menu-name" name="menu_names[<?php echo esc_attr($group); ?>][<?php echo esc_attr($key); ?>]" maxlength="80" autocomplete="off" aria-label="<?php echo esc_attr(sb_i('Menüname','Menu name',__('Menu name','smartbeaver')).' · '.$context); ?>" placeholder="<?php echo esc_attr($label); ?>" value="<?php echo esc_attr($names[$group][$key]??''); ?>">
        <small hidden><?php echo esc_html(sb_i('Standard','Default',__('Default','smartbeaver')).' · '.$label); ?></small>
        <?php $page=$targets['pages'][$key]??null; ?>
        <span class="sb-menu-target" data-page-title="<?php echo esc_attr($page['title']??''); ?>"><?php echo esc_html($key==='series'?sb_i('Öffnet das Untermenü · Keine eigene Seite','Opens the submenu · No page',__('Opens the submenu · No page','smartbeaver')):($page?sb_i('Seite','Page',__('Page','smartbeaver')).' · '.sb_menu_summary($page):sb_i('Keine Seite verknüpft','No linked page',__('No linked page','smartbeaver')))); ?></span>
        <?php if($key!=='series'&&$page)sb_menu_open_field('menu_open_target['.$group.']['.$key.']',$open_targets[$group][$key]??'_self',$context); ?>
        <?php if($page&&!empty($names[$group][$key])&&$page['title']!==$names[$group][$key]): ?>
        <button type="button" class="button-link" data-apply-name><?php echo esc_html(sb_i('Diesen Namen als Seitentitel übernehmen','Use this name as the page title',__('Use this name as the page title','smartbeaver'))); ?></button>
        <?php endif; ?>
        </div>
        <button type="button" class="button-link" data-clear-name hidden aria-label="<?php echo esc_attr(sb_i('Zurücksetzen','Reset',__('Reset','smartbeaver')).' · '.$context); ?>"><?php echo esc_html(sb_i('Zurücksetzen','Reset',__('Reset','smartbeaver'))); ?></button>
        <button type="button" class="button" data-dir="up" aria-label="<?php echo esc_attr($label); ?> nach oben">↑</button>
        <button type="button" class="button" data-dir="down" aria-label="<?php echo esc_attr($label); ?> nach unten">↓</button>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endforeach; sb_menu_review($targets); ?>
    </details>
    <div data-nav-settings-save><?php submit_button(sb_i('Einstellungen speichern','Save settings',__('Save settings','smartbeaver'))); ?></div>
    </form>
    <?php
}
function sb_pages_panel(){
    ?>
    <h2><?php echo esc_html(sb_i('Seiten','Pages',__('Pages','smartbeaver'))); ?></h2>
    <?php
    $sections=['home'=>[],'series'=>[],'other'=>[]];
    foreach(pages() as $key=>$id)if($id&&role($id)===$key&&current_user_can('edit_post',$id)){
        $section=$key==='home'?'home':(str_starts_with($key,'series-')?'series':'other');
        $sections[$section][$key]=$id;
    }
    if($sections['series'])update_meta_cache('post',array_values($sections['series']));
    foreach(['home'=>sb_i('Startseite','Homepage',__('Homepage','smartbeaver')),'series'=>sb_i('Serien','Series',__('Series','smartbeaver')),'other'=>sb_i('Weitere Seiten','Other pages',__('Other pages','smartbeaver'))] as $section=>$title):
        if(!$sections[$section])continue; ?>
        <h3><?php echo esc_html($title); ?></h3>
        <?php foreach($sections[$section] as $key=>$id):
            $photos=$section==='other'?[]:gallery_ids($key);
            $published=get_post_status($id)==='publish';
            $state=$published?sb_i('Veröffentlicht','Published',__('Published','smartbeaver')):(get_post_status($id)==='draft'?sb_i('Entwurf','Draft',__('Draft','smartbeaver')):get_post_status_object(get_post_status($id))->label??'');
            $path=$published?wp_parse_url(get_permalink($id),PHP_URL_PATH):'#'.$id;
            $thumb=$photos&&sb_media_displayable($photos[0])?wp_get_attachment_image($photos[0],'thumbnail',false,['loading'=>'lazy','alt'=>'','sizes'=>'48px']):'';
        ?>
        <div class="sb-page-entry">
            <div class="sb-page-thumb"><?php echo $thumb?wp_kses_post($thumb):'<span aria-hidden="true" class="dashicons dashicons-media-document"></span>'; ?></div>
            <div><strong><?php echo esc_html(get_the_title($id)); ?></strong>
            <small><?php echo esc_html($state.' · '.$path); ?></small></div>
            <div class="sb-tools">
            <?php if($section!=='other'): ?>
            <button type="button" class="button-link" data-photos="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr(sb_i('Fotos bearbeiten','Manage photos',__('Manage photos','smartbeaver')).' · '.get_the_title($id)); ?>"><?php echo count($photos).' '.(count($photos)===1?esc_html(sb_i('Foto','photo',__('photo','smartbeaver'))):esc_html(sb_i('Fotos','photos',__('photos','smartbeaver')))); ?></button>
            <?php endif; ?>
            <?php if($section==='home'): ?><a class="button" href="#grid" data-home-settings><?php echo esc_html(sb_i('Vollbild einstellen','Fullscreen settings',__('Fullscreen settings','smartbeaver'))); ?></a><?php endif; ?>
            <a class="button" href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>"><?php echo esc_html(sb_i('Bearbeiten','Edit',__('Edit','smartbeaver'))); ?></a>
            <?php if($href=url($key)): ?><a class="button" href="<?php echo esc_url($href); ?>" target="_blank" rel="noopener"><?php echo $published?esc_html(sb_i('Ansehen ↗','View ↗',__('View ↗','smartbeaver'))):esc_html(sb_i('Vorschau ↗','Preview ↗',__('Preview ↗','smartbeaver'))); ?></a><?php endif; ?>
            </div>
            <?php if($section==='series')sb_series_display_control($id,count($photos)); ?>
            <?php sb_featured_image_form($id,'pages'); ?>
        </div>
        <?php endforeach; ?>
    <?php endforeach;
}
function panel(){
    if (!current_user_can('manage_options')) return;
    ob_start(''.__NAMESPACE__.'\\sb_translate_markup');
    wp_prime_option_caches(['smartbeaver_ps_mobile','smartbeaver_ps_series','smartbeaver_ps_navigation','smartbeaver_ps_layout','smartbeaver_ps_background','smartbeaver_ps_blur_px','smartbeaver_ps_links','smartbeaver_ps_backdrop','smartbeaver_ps_sticky_nav','smartbeaver_ps_menu_names','smartbeaver_ps_menu_open_targets','smartbeaver_ps_caption_fields','smartbeaver_ps_buttons']);
    $areas=sb_studio_areas();
    $embedded=sb_in_customizer();
    $media=sb_in_media_settings();
    if($media)$areas=array_intersect_key($areas,['optimize'=>true]);
    $start=$media?'images':($embedded?'grid':(isset($areas['setup'])?'setup':(sb_care_view()==='expert'?'background':'health')));
    $start_area=$media||$start==='health'?'optimize':($start==='setup'?'setup':'design');
    echo '<div class="wrap" id="smartbeaver-studio" lang="'.esc_attr(sb_languages()['admin']).'" data-start="'.esc_attr($start).'"'.($embedded?' data-customizer':'').($media?' data-media-embed':'').'>';
    if(!$media)sb_header();
    if(!$media&&!$embedded)sb_care_guide();
    if(sb_admin_query_flag('smartbeaver_sb_done'))echo '<p role="status">'.esc_html(sb_i('Änderung gespeichert.','Change saved.',__('Change saved.','smartbeaver'))).'</p>';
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
    sb_migration_link();
    sb_svg_link();
    sb_image_import_panel();
    echo '</div><div class="hs-section" data-tab="pairs">';
    sb_pairs_panel();
    echo '</div><div class="hs-section" data-tab="photos"><h2>Galerien &amp; Reihenfolge</h2>';
    echo '<p class="sb-gallery-links"><a href="#import">'.esc_html(sb_i('Bilder importieren','Import images',__('Import images','smartbeaver'))).'</a> <a href="#pairs">'.esc_html(sb_i('Bilderpaare bearbeiten','Edit picture pairs',__('Edit picture pairs','smartbeaver'))).'</a> <a href="#series">'.esc_html(sb_i('Serien verwalten','Manage series',__('Manage series','smartbeaver'))).'</a></p>';
    if(sb_admin_query_flag('saved')) echo '<p role="status">Bildauswahl gespeichert.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="smartbeaver_ps_save">';
    wp_nonce_field('smartbeaver_ps_edit');
    caption_panel();
    echo '<details class="sb-gallery-help"><summary>'.esc_html(sb_i('Fotos sortieren und zuschneiden','Sorting and cropping photos',__('Sorting and cropping photos','smartbeaver'))).'</summary>';
    echo '<p>'.esc_html(sb_i('Ziehe ein Foto an die gewünschte Stelle. Für mehrere Fotos oder auf dem Handy markiere die Bilder und wähle ihre neue Position. Entfernte Fotos bleiben in der Mediathek.','Drag a photo into place. For multiple photos or on mobile, select photos and choose their new position. Removed photos stay in the Media Library.',__('Drag a photo into place. For multiple photos or on mobile, select photos and choose their new position. Removed photos stay in the Media Library.','smartbeaver'))).'</p>';
    ?>
    <div class="sb-form-guide sb-crop-guide">
    <svg viewBox="0 0 174 76" width="174" height="76" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5">
      <rect x="4" y="3" width="50" height="70" rx="2"/><path opacity=".5" d="M5 58l16-17 10 8 11-11 11 12v22H5z" fill="currentColor"/>
      <circle cx="34" cy="21" r="8" fill="currentColor"/><rect x="4" y="7" width="50" height="50" stroke-dasharray="3 3"/>
      <path d="M64 37h15l-5-5m5 5-5 5"/><rect x="89" y="13" width="48" height="48" rx="2"/>
      <circle cx="118" cy="27" r="8" fill="currentColor"/><circle cx="118" cy="27" r="12"/><path opacity=".5" d="M90 56l16-17 10 8 11-11 9 10v14H90z" fill="currentColor"/>
      <path d="M148 24v24h23m-28-19h23v24"/>
    </svg>
    <div><strong><?php echo esc_html(sb_i('Welcher Teil des Fotos soll sichtbar bleiben?','Which part of the photo should stay visible?',__('Which part of the photo should stay visible?','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('Öffne „Ausschnitt“ und markiere das Motiv. So bleibt es beim Zuschneiden möglichst im Bild. Original und Vollbild bleiben erhalten.','Open Crop and mark the subject to keep it in view when cropping. The original and full-screen view stay unchanged.',__('Open Crop and mark the subject to keep it in view when cropping. The original and full-screen view stay unchanged.','smartbeaver'))); ?></p></div>
    </div>
    <?php
    echo '</details>';
    $galleries=sb_gallery_snapshot();
    sb_prime_photos(array_merge(...array_values($galleries)));
    // A photo can appear in several series and on the homepage. Scope reuse to this panel.
    $thumbs=[];
    $reuse=sb_standard_image_urls()&&!has_filter('wp_get_attachment_image')&&!has_filter('wp_get_attachment_image_attributes')
        &&!has_filter('wp_calculate_image_srcset')&&!has_filter('wp_calculate_image_sizes')&&!has_filter('wp_get_loading_optimization_attributes');
    $open_gallery=sb_admin_query_text('smartbeaver_sb_gallery');
    foreach($galleries as $k=>$ids){
        echo '<section class="hs-set" data-gallery="'.esc_attr($k).'"'.($open_gallery===$k?' data-open-gallery':'').'><h2>'.esc_html($k==='home'?'Startseite':get_the_title(pages()[$k])).'</h2><div class="hs-sort" style="display:flex;flex-wrap:wrap;gap:8px">';
        foreach(array_unique($ids) as $id){
            $variants=implode(',',sb_admin_variants($id));
            if(!$reuse||!isset($thumbs[$id])){
                $thumbs[$id]=sb_media_displayable($id)?wp_get_attachment_image($id,[75,75],false,['loading'=>'lazy','sizes'=>'75px']):'';
            }
            $image=$thumbs[$id];
            $raw_file=get_post_meta($id,'_wp_attached_file',true);
            $name=trim(get_the_title($id).' '.(is_string($raw_file)?wp_basename($raw_file):''));
            echo '<label style="cursor:move" data-photo-name="'.esc_attr($name).'" data-variants="'.esc_attr($variants).'" data-focused="'.(int)is_array(get_post_meta($id,'_smartbeaver_ps_focus',true)).'"><input type="checkbox" checked value="'.absint($id).'">'.($image?wp_kses_post($image):'#'.absint($id)).'</label>';
        }
        echo '</div><input type="hidden" name="photos['.esc_attr($k).']" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button hs-add">Fotos hinzufügen</button> <label><input type="checkbox" name="reset['.esc_attr($k).']" value="1"> Galerie leeren</label></section>';
    }
    unset($thumbs);
    sb_unassigned_photos_panel();
    echo '<input type="hidden" name="gallery_revision" value="'.esc_attr(sb_gallery_revision($galleries)).'">';
    submit_button(sb_i('Änderungen speichern','Save changes',__('Save changes','smartbeaver')));
    echo '</form></div>';
    sb_tools();
    sb_manager_panel();
    sb_image_panel();
    sb_health_panel();
    sb_cleanup_panel();
    sb_opt_panel();
    sb_lazy_panel();
    sb_render_panel();
    sb_grid_panel();
    echo '</div>';
    ob_end_flush();
}

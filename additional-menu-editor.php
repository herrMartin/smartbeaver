<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

// Use the native editor for all fields, item types, screen options and locations.
// Keep the SmartBeaver-only visibility switch available in both views.
add_action('wp_nav_menu_item_custom_fields',static function($id){
    if(!current_user_can('edit_theme_options'))return;
    ?>
    <p class="description description-wide">
        <input type="hidden" name="sb_visibility_present[<?php echo (int)$id; ?>]" value="1">
        <label><input type="checkbox" name="sb_menu_visible[<?php echo (int)$id; ?>]" value="1" <?php checked(get_post_meta($id,'_sb_menu_hidden',true)!=='1'); ?>>
        <?php echo esc_html(sb_i('In SmartBeaver anzeigen','Show in SmartBeaver')); ?></label>
    </p>
    <?php
});
add_action('wp_update_nav_menu_item',static function($menu,$id){
    if(!isset($_POST['sb_visibility_present'][$id])||!current_user_can('edit_theme_options'))return;
    if(!wp_verify_nonce(sb_post_text('update-nav-menu-nonce'),'update-nav_menu'))return;
    $visible=isset($_POST['sb_menu_visible'][$id]);
    if($visible===(get_post_meta($id,'_sb_menu_hidden',true)!=='1'))return;
    if($visible)delete_post_meta($id,'_sb_menu_hidden');
    else update_post_meta($id,'_sb_menu_hidden','1');
},5,2);

add_action('admin_notices',static function(){
    if(get_current_screen()?->id!=='nav-menus'||!sb_menu_drafts_enabled())return;
    echo '<div class="notice notice-warning"><p>'.esc_html(sb_i(
        'Die SmartBeaver-Entwurfsregel ist aktiv. Wenn du Menüpositionen änderst oder Links entfernst, können Seiten und Beiträge auf Entwurf wechseln.',
        'The SmartBeaver draft rule is active. Changing menu locations or removing links can move pages and posts to draft.'
    )).'</p></div>';
});

// WordPress loads this hook after validating the form and processing the save.
add_action('admin_enqueue_scripts',static function($screen){
    if($screen!=='nav-menus.php'||!current_user_can('edit_theme_options'))return;
    $locations=sb_admin_query_text('action')==='locations'&&wp_verify_nonce(sb_post_text('_wpnonce'),'save-menu-locations');
    wp_enqueue_script(BASE.'-menu-refresh',plugins_url('menu-refresh.js',__FILE__),['nav-menu'],sb_version(),true);
    wp_localize_script(BASE.'-menu-refresh','sbMenuRefresh',[
        'saved'=>($locations||did_action('wp_update_nav_menu')||did_action('wp_delete_nav_menu'))?'1':'0',
        'warning'=>sb_i('Ein Menü wurde in einem anderen Tab gespeichert. Prüfe deine offenen Änderungen vor dem Speichern.','Another tab saved a menu. Review your unsaved changes before saving.'),
    ]);
});

// Opt into one native main menu. Keep the saved SmartBeaver layout as a fallback.
function sb_default_menu_entries(){
    $pages=pages();
    $names=get_option('ps_menu_names',[]);
    $targets=get_option('ps_menu_open_targets',[]);
    $include_shop=sb_shop_position(configuration()['shop_position'])==='menu';
    $rows=[];
    $children=nav_active('sub');
    foreach(nav_active('main') as $key){
        $group=$key==='series'?'sub':'main';
        $heading=$key==='series';
        foreach($heading?$children:[$key] as $entry){
            if($entry==='shop'&&!$include_shop)continue;
            $id=$pages[$entry]??0;
            if(!$id||role($id)!==$entry)continue;
            if($heading){
                $rows[]=['menu-item-type'=>'custom','menu-item-title'=>sb_menu_label('main','series'),'menu-item-url'=>'#'];
                $heading=false;
            }
            $rows[]=[
                'menu-item-type'=>'post_type','menu-item-object'=>get_post_type($id),'menu-item-object-id'=>$id,
                'menu-item-title'=>$names[$group][$entry]??'','menu-item-parent-id'=>$group==='sub'?1:0,
                'menu-item-target'=>($targets[$group][$entry]??'')==='_blank'?'_blank':'',
            ];
        }
    }
    return $rows;
}

add_action('admin_post_ps_copy_navigation',static function(){
    sb_require(current_user_can('manage_options')&&current_user_can('edit_theme_options'));
    check_admin_referer('ps_copy_navigation');
    $rows=sb_default_menu_entries();
    sb_require(!sb_primary_menu_id()&&$rows&&sb_post_text('revision')===hash('sha256',serialize($rows)),
        'Die Navigation hat sich geändert. Bitte neu laden.','The navigation changed. Please reload.');
    $base=sb_i('SmartBeaver Hauptmenü','SmartBeaver Main Menu');
    $name=$base;
    for($i=2;wp_get_nav_menu_object($name);$i++)$name=$base.' '.$i;
    $menu=wp_create_nav_menu($name);
    sb_require(!is_wp_error($menu)&&$menu);
    $parent=0;
    foreach($rows as $index=>$args){
        if(!empty($args['menu-item-parent-id']))$args['menu-item-parent-id']=$parent;
        $item=wp_update_nav_menu_item($menu,0,wp_slash($args+['menu-item-status'=>'publish','menu-item-position'=>$index+1]));
        if(is_wp_error($item)||!$item){
            wp_delete_nav_menu($menu);
            sb_require(false,'Übernahme fehlgeschlagen. Das bisherige Menü bleibt aktiv.','Copy failed. The previous menu is still active.');
        }
        if($args['menu-item-type']==='custom')$parent=$item;
    }
    $locations=get_nav_menu_locations();
    if(empty($locations[SB_MENU_MAIN])){
        $locations[SB_MENU_MAIN]=$menu;
        set_theme_mod('nav_menu_locations',$locations);
    }
    if(sb_primary_menu_id()!==(int)$menu){
        wp_delete_nav_menu($menu);
        sb_require(false,'Das Menü konnte nicht zugewiesen werden.','The menu could not be assigned.');
    }
    sb_go('navigation');
});

function sb_menu_overview(){
    $main=sb_primary_menu_id();
    $extra=sb_additional_menu_id();
    $names=[];
    $items=[];
    foreach(sb_active_menus() as $id){
        $menu=wp_get_nav_menu_object($id);
        if(!$menu)continue;
        $names[$id]=$menu->name;
        $groups=sb_menu_tree($id,true);
        $outline=static function($parent)use(&$outline,$groups){
            $rows=[];
            foreach($groups[$parent]??[] as $item){
                $rows[]=['label'=>wp_strip_all_tags($item->title),'children'=>$outline($item->ID)];
            }
            return $rows;
        };
        $items=array_merge($items,$outline(0));
        unset($outline);
    }
    return ['primary'=>$main,'extra'=>$extra,'items'=>$items,'names'=>$names];
}

add_action('wp_ajax_sb_menu_overview',static function(){
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    check_ajax_referer('ps_navigation','nonce');
    wp_send_json_success(sb_menu_overview());
});

function sb_additional_menu_editor(){
    $state=sb_menu_overview();
    $url=admin_url('nav-menus.php');
    $selected=$state['primary']?:$state['extra'];
    ?>
    <section id="sb-wordpress-menus" data-menus="<?php echo esc_attr(wp_json_encode($state,JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_APOS)); ?>">
        <h3><?php echo esc_html(sb_i('WordPress-Menüs','WordPress menus')); ?></h3>
        <p aria-live="polite" data-menu-status></p>
        <?php if(current_user_can('edit_theme_options')): ?>
        <p class="description"><?php echo esc_html(sb_i(
            '„SmartBeaver · Hauptmenü“ ersetzt die Standardnavigation. „SmartBeaver · Zusatzmenü“ ergänzt sie. Speichere die Änderungen direkt im WordPress-Editor. Weitere Felder findest du dort unter „Ansicht anpassen“.',
            '“SmartBeaver · Main menu” replaces the default navigation. “SmartBeaver · Additional menu” adds links. Save changes directly in the WordPress editor. Use Screen Options there to show additional fields.'
        )); ?></p>
        <div class="sb-menu-tools">
            <button type="button" class="button button-primary" data-edit-menu="primary" aria-controls="sb-menu-frame"><?php echo esc_html(sb_i('Menü bearbeiten','Edit menu')); ?></button>
            <button type="button" class="button" data-edit-menu="extra" aria-controls="sb-menu-frame" hidden><?php echo esc_html(sb_i('Zusatzmenü bearbeiten','Edit additional menu')); ?></button>
            <button type="button" class="button" data-edit-menu="new" aria-controls="sb-menu-frame"><?php echo esc_html(sb_i('Menü erstellen','Create menu')); ?></button>
            <button type="button" class="button" data-edit-menu="locations" aria-controls="sb-menu-frame"><?php echo esc_html(sb_i('Positionen verwalten','Manage locations')); ?></button>
            <a data-menu-link href="<?php echo esc_url($selected?add_query_arg('menu',$selected,$url):$url); ?>" target="_blank" rel="noopener"><?php echo esc_html(sb_i('In WordPress öffnen ↗','Open in WordPress ↗')); ?></a>
        </div>
        <?php $entries=sb_default_menu_entries(); if($entries): ?>
        <form method="post" id="sb-copy-navigation" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" <?php if($state['primary'])echo 'hidden'; ?>>
            <input type="hidden" name="action" value="ps_copy_navigation">
            <input type="hidden" name="revision" value="<?php echo esc_attr(hash('sha256',serialize($entries))); ?>">
            <?php wp_nonce_field('ps_copy_navigation'); ?>
            <p class="description"><?php echo esc_html(sb_i(
                'Du kannst aus deiner gespeicherten Standardnavigation ein neues WordPress-Hauptmenü erstellen und direkt zuweisen. Wenn du die Zuweisung entfernst, erscheint wieder die Standardnavigation.',
                'Create and assign a WordPress main menu from your saved navigation. Your previous navigation remains available as a fallback.'
            )); ?></p>
            <button type="submit" class="button"><?php echo esc_html(sb_i('Standardmenü als WordPress-Hauptmenü übernehmen','Use default navigation as WordPress main menu')); ?></button>
        </form>
        <?php endif; ?>
        <p role="status" data-editor-message hidden></p>
        <iframe id="sb-menu-frame" hidden title="<?php echo esc_attr(sb_i('WordPress-Menüeditor','WordPress menu editor')); ?>" data-url="<?php echo esc_url($url); ?>"></iframe>
        <?php endif; ?>
    </section>
    <?php
}

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

// Use the native editor for all fields, item types, screen options and locations.
// Keep the SmartBeaver-only visibility switch available in both views.
add_action('wp_nav_menu_item_custom_fields',static function($id){
    if(!current_user_can('edit_theme_options'))return;
    ?>
    <p class="description description-wide">
        <input type="hidden" name="smartbeaver_sb_visibility_present[<?php echo (int)$id; ?>]" value="1">
        <label><input type="checkbox" name="smartbeaver_sb_menu_visible[<?php echo (int)$id; ?>]" value="1" <?php checked(get_post_meta($id,'_smartbeaver_sb_menu_hidden',true)!=='1'); ?>>
        <?php echo esc_html(sb_i('In SmartBeaver anzeigen','Show in SmartBeaver',__('Show in SmartBeaver','smartbeaver'))); ?></label>
    </p>
    <?php
});
add_action('wp_update_nav_menu_item',static function($menu,$id){
    if(!isset($_POST['smartbeaver_sb_visibility_present'][$id])||!current_user_can('edit_theme_options'))return;
    if(!wp_verify_nonce(sb_post_text($_POST,'update-nav-menu-nonce'),'update-nav_menu'))return;
    $visible=isset($_POST['smartbeaver_sb_menu_visible'][$id]);
    if($visible===(get_post_meta($id,'_smartbeaver_sb_menu_hidden',true)!=='1'))return;
    if($visible)delete_post_meta($id,'_smartbeaver_sb_menu_hidden');
    else update_post_meta($id,'_smartbeaver_sb_menu_hidden','1');
},5,2);

add_action('admin_notices',static function(){
    if(get_current_screen()?->id!=='nav-menus'||!sb_menu_drafts_enabled())return;
    echo '<div class="notice notice-warning"><p>'.esc_html(sb_i('Die SmartBeaver-Entwurfsregel ist aktiv. Wenn du Menüpositionen änderst oder Links entfernst, können Seiten und Beiträge auf Entwurf wechseln.','The SmartBeaver draft rule is active. Changing menu locations or removing links can move pages and posts to draft.',__('The SmartBeaver draft rule is active. Changing menu locations or removing links can move pages and posts to draft.','smartbeaver'))).'</p></div>';
});

// WordPress loads this hook after validating the form and processing the save.
add_action('admin_enqueue_scripts',static function($screen){
    if($screen!=='nav-menus.php'||!current_user_can('edit_theme_options'))return;
    $locations=sb_admin_query_text('action')==='locations'&&wp_verify_nonce(sb_post_text($_POST,'_wpnonce'),'save-menu-locations');
    wp_enqueue_script(BASE.'-menu-refresh',sb_asset_url('menu-refresh.js'),['nav-menu'],sb_version(),true);
    wp_localize_script(BASE.'-menu-refresh','smartbeaverMenuRefresh',[
        'saved'=>($locations||did_action(SmartBeaver_Integrations::MENU_UPDATED)||did_action('wp_delete_nav_menu'))?'1':'0',
        'warning'=>sb_i('Ein Menü wurde in einem anderen Tab gespeichert. Prüfe deine offenen Änderungen vor dem Speichern.','Another tab saved a menu. Review your unsaved changes before saving.',__('Another tab saved a menu. Review your unsaved changes before saving.','smartbeaver')),
    ]);
});

// Opt into one native main menu. Keep the saved SmartBeaver layout as a fallback.
function sb_default_menu_entries(){
    $pages=pages();
    $names=get_option('smartbeaver_ps_menu_names',[]);
    $targets=get_option('smartbeaver_ps_menu_open_targets',[]);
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

function sb_additional_menu_editor(){
    $state=sb_menu_overview();
    $allowed=current_user_can('edit_theme_options');
    $classic=admin_url('nav-menus.php');
    $editor=wp_is_block_theme()||current_theme_supports('block-template-parts');
    ?>
    <section id="sb-wordpress-menus" aria-label="<?php echo esc_attr(sb_i('Menüstruktur','Menu structure',__('Menu structure','smartbeaver'))); ?>"
        data-menus="<?php echo esc_attr(wp_json_encode($state,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS)); ?>">
        <?php if($allowed): ?>
        <div id="sb-tree" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_tree')); ?>"
            data-classic="<?php echo esc_url($classic); ?>" data-site="<?php echo $editor?esc_url(admin_url('site-editor.php')):''; ?>"
            data-drafts="<?php echo (int)sb_menu_drafts_enabled(); ?>">
            <div class="sbt-top">
                <select data-choose aria-label="<?php echo esc_attr(sb_i('Menü wählen','Select menu',__('Select menu','smartbeaver'))); ?>"></select>
                <button type="button" class="button" data-new><?php echo esc_html(sb_i('Neues Menü','New menu',__('New menu','smartbeaver'))); ?></button>
                <div class="sbt-grow"></div>
                <div class="sbt-history"></div>
                <button type="button" class="button button-primary" data-save disabled><?php echo esc_html(sb_i('Menü speichern','Save menu',__('Save menu','smartbeaver'))); ?></button>
            </div>
            <div data-intro></div>
            <div class="sbt-notice" role="status" aria-live="polite"></div>
            <div class="sbt-grid" hidden>
                <div class="sbt-outline">
                    <div class="sbt-line" data-tools></div>
                    <div class="sbt-list"></div>
                    <div data-append></div>
                </div>
                <div class="sbt-side"></div>
            </div>
            <div class="sbt-links">
                <a target="_blank" rel="noopener" data-native href="<?php echo esc_url($classic); ?>"><?php echo esc_html(sb_i('WordPress-Menüs','WordPress menus',__('WordPress menus','smartbeaver'))); ?> ↗</a>
                <a target="_blank" rel="noopener" href="<?php echo esc_url(add_query_arg('action','locations',$classic)); ?>"><?php echo esc_html(sb_i('Menüpositionen','Menu locations',__('Menu locations','smartbeaver'))); ?> ↗</a>
                <?php if($editor): ?><a target="_blank" rel="noopener" href="<?php echo esc_url(admin_url('site-editor.php')); ?>"><?php echo esc_html(sb_i('Website-Editor','Site Editor',__('Site Editor','smartbeaver'))); ?> ↗</a><?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <p><?php echo esc_html(sb_i('Für WordPress-Menüs brauchst du das Recht, Theme-Einstellungen zu bearbeiten.','You need permission to edit theme options to manage WordPress menus.',__('You need permission to edit theme options to manage WordPress menus.','smartbeaver'))); ?></p>
        <?php endif; ?>
    </section>
    <?php
}

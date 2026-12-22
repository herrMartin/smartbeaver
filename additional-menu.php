<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('after_setup_theme',static function(){
    if(is_admin())add_theme_support('menus');
});

function sb_additional_menu_id(){
    return (int)get_option('ps_additional_menu',0);
}

function sb_additional_menu_items($menu=null){
    $menu??=sb_additional_menu_id();
    if(!$menu)return [];
    return array_filter(wp_get_nav_menu_items($menu)?:[],static function($item){
        return $item->type==='custom'||($item->type==='post_type'&&$item->object==='page');
    });
}

function sb_additional_menu_groups($menu=null){
    $items=sb_additional_menu_items($menu);
    $groups=[];
    foreach($items as $item)$groups[(int)$item->menu_item_parent][]=$item;
    return $groups;
}

function sb_additional_menu_page_ids($menu=null){
    $ids=[];
    $groups=sb_additional_menu_groups($menu);
    foreach($groups[0]??[] as $parent){
        foreach(array_merge([$parent],$groups[$parent->ID]??[]) as $item){
            if($item->type!=='post_type')continue;
            $post=get_post((int)$item->object_id);
            if($post&&$post->post_type==='page'&&!$post->post_password)$ids[]=$post->ID;
        }
    }
    return $ids;
}

function sb_portfolio_role($id){
    return role($id)?:($id&&in_array((int)$id,sb_additional_menu_page_ids(),true)?'page':'');
}

function sb_render_additional_menu($wrap,$existing){
    $groups=sb_additional_menu_groups();
    $link=static function($item,$top)use($wrap,$existing){
        $id=$item->type==='post_type'?(int)$item->object_id:0;
        if($id){
            $post=get_post($id);
            if(!$post||$post->post_status!=='publish'||$post->post_password||($top&&in_array($id,$existing,true)))return '';
        }
        $href=esc_url($id?get_permalink($id):$item->url,['http','https']);
        $text=trim(wp_strip_all_tags($item->title));
        if(!$href||$href==='#'||$text==='')return '';
        $label=$top?$wrap($text):$text;
        return '<a href="'.$href.'" data-label="'.esc_attr($label).'"'.
            ($id&&$id===get_queried_object_id()?' aria-current="page"':'').'>'.esc_html($label).'</a>';
    };
    foreach($groups[0]??[] as $item){
        if($item->type==='post_type'){
            $post=get_post((int)$item->object_id);
            if(!$post||$post->post_status!=='publish'||$post->post_password)continue;
        }
        $children='';
        foreach($groups[$item->ID]??[] as $child)$children.=$link($child,false);
        $text=trim(wp_strip_all_tags($item->title));
        if($children===''||$text===''){
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The link renderer escapes the label, URL and attributes.
            echo $link($item,true);
            continue;
        }
        $label=$wrap($text);
        echo '<details class="sb-series-menu"><summary data-label="'.esc_attr($label).'">'.esc_html($label).'</summary><div>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The link renderer escapes all menu item data.
        echo $link($item,false).$children;
        echo '</div></details>';
    }
}

function sb_additional_menu_outline($menu){
    $groups=sb_additional_menu_groups($menu);
    if(empty($groups[0]))return '';
    $html='<ul>';
    foreach($groups[0] as $parent){
        $html.='<li>'.esc_html(wp_strip_all_tags($parent->title));
        if(!empty($groups[$parent->ID])){
            $html.='<ul>';
            foreach($groups[$parent->ID] as $child)$html.='<li>'.esc_html(wp_strip_all_tags($child->title)).'</li>';
            $html.='</ul>';
        }
        $html.='</li>';
    }
    return $html.'</ul>';
}

add_action('wp_ajax_sb_additional_menu_outline',static function(){
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    check_ajax_referer('ps_navigation','nonce');
    wp_send_json_success(['html'=>sb_additional_menu_outline(absint(sb_admin_query_text('menu')))]);
});

function sb_additional_menu_control(){
    $id=sb_additional_menu_id();
    $url=admin_url('nav-menus.php');
    if($id)$url=add_query_arg('menu',$id,$url);
    ?>
    <p>
        <label for="sb-additional-menu"><?php echo esc_html(sb_i('Zusätzliches WordPress-Menü','Additional WordPress menu')); ?></label>
        <select id="sb-additional-menu" name="additional_menu">
            <option value="0"><?php echo esc_html(sb_i('Keins','None')); ?></option>
            <?php foreach(wp_get_nav_menus() as $menu): ?>
            <option value="<?php echo (int)$menu->term_id; ?>" <?php selected($id,$menu->term_id); ?>><?php echo esc_html($menu->name); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if(current_user_can('edit_theme_options')): ?>
        <a href="<?php echo esc_url($url); ?>"><?php echo esc_html(sb_i('WordPress-Menüs bearbeiten','Edit WordPress menus')); ?></a>
        <?php endif; ?>
    </p>
    <p class="description"><?php echo esc_html(sb_i(
        'Das WordPress-Menü ergänzt das Hauptmenü. Die erste Ebene und ihre Unterpunkte werden übernommen. Verknüpfte Seiten verwenden das SmartBeaver-Layout.',
        'The WordPress menu extends the main menu with its first level and submenu items. Linked pages use the SmartBeaver layout.'
    )); ?></p>
    <div id="sb-additional-menu-outline" class="sb-menu-outline" aria-live="polite">
        <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The outline escapes all titles.
        echo sb_additional_menu_outline($id); ?>
    </div>
    <?php if($id&&current_user_can('edit_theme_options')): ?>
    <details class="sb-additional-menu-editor">
        <summary><?php echo esc_html(sb_i('Menü hier bearbeiten','Edit menu here')); ?></summary>
        <p class="description"><?php echo esc_html(sb_i('Hier und in WordPress bearbeitest du dasselbe Menü. Änderungen werden im Menüeditor gespeichert.','This editor and WordPress use the same menu. Save changes in the menu editor.')); ?></p>
        <iframe title="<?php echo esc_attr(sb_i('WordPress-Menüeditor','WordPress menu editor')); ?>" data-menu-editor="<?php echo esc_url($url); ?>" style="width:100%;height:75vh;min-height:500px;border:1px solid #c3c4c7"></iframe>
    </details>
    <?php endif; ?>
    <?php
}

function sb_refresh_additional_menu($menu){
    if((int)$menu!==sb_additional_menu_id())return;
    sb_queue_menu_drafts();
    add_action('shutdown',__NAMESPACE__.'\\sb_clear_cache');
}
foreach(['wp_update_nav_menu','wp_update_nav_menu_item','wp_delete_nav_menu'] as $hook){
    add_action($hook,__NAMESPACE__.'\\sb_refresh_additional_menu');
}

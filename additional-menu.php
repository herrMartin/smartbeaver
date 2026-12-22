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
        return !(int)$item->menu_item_parent&&($item->type==='custom'||
            ($item->type==='post_type'&&$item->object==='page'));
    });
}

function sb_additional_menu_page_ids($menu=null){
    $ids=[];
    foreach(sb_additional_menu_items($menu) as $item){
        if($item->type!=='post_type')continue;
        $post=get_post((int)$item->object_id);
        if($post&&$post->post_type==='page'&&!$post->post_password)$ids[]=$post->ID;
    }
    return $ids;
}

function sb_portfolio_role($id){
    return role($id)?:($id&&in_array((int)$id,sb_additional_menu_page_ids(),true)?'page':'');
}

function sb_render_additional_menu($wrap,$existing){
    foreach(sb_additional_menu_items() as $item){
        $id=$item->type==='post_type'?(int)$item->object_id:0;
        if($id){
            $post=get_post($id);
            if(!$post||$post->post_status!=='publish'||$post->post_password||in_array($id,$existing,true))continue;
        }
        $href=esc_url($id?get_permalink($id):$item->url,['http','https']);
        $text=trim(wp_strip_all_tags($item->title));
        if(!$href||$text==='')continue;
        $label=$wrap($text);
        echo '<a href="'.$href.'" data-label="'.esc_attr($label).'"';
        if($id===get_queried_object_id())echo ' aria-current="page"';
        echo '>'.esc_html($label).'</a>';
    }
}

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
        'Seiten und individuelle Links der obersten Ebene erscheinen am Ende des Hauptmenüs. Verknüpfte Seiten verwenden das SmartBeaver-Layout.',
        'Top-level pages and custom links appear after the main menu items. Linked pages use the SmartBeaver layout.'
    )); ?></p>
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

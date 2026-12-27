<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/menu-visuals.php';

// Both admin screens edit the very same WordPress locations and menu items.
const SB_MENU_MAIN='smartbeaver-main';
const SB_MENU_EXTRA='smartbeaver-extra';
add_action('after_setup_theme',static function(){
    register_nav_menus([
        SB_MENU_MAIN=>sb_i('SmartBeaver · Hauptmenü','SmartBeaver · Main menu',__('SmartBeaver · Main menu','smartbeaver')),
        SB_MENU_EXTRA=>sb_i('SmartBeaver · Zusatzmenü','SmartBeaver · Additional menu',__('SmartBeaver · Additional menu','smartbeaver')),
    ]);
});

function sb_primary_menu_id(){
    return (int)(get_nav_menu_locations()[SB_MENU_MAIN]??0);
}
function sb_additional_menu_id(){
    $locations=get_nav_menu_locations();
    if(isset($locations[SB_MENU_EXTRA]))return (int)$locations[SB_MENU_EXTRA];
    // Before the first admin visit, honour the pre-2.0.55 selection.
    return get_option('smartbeaver_ps_menu_locations_migrated')?0:(int)get_option('smartbeaver_ps_additional_menu',0);
}
function sb_active_menus(){
    return array_values(array_unique(array_filter([sb_primary_menu_id(),sb_additional_menu_id()])));
}

function sb_migrate_menu_locations(){
    if(!current_user_can('edit_theme_options')||get_option('smartbeaver_ps_menu_locations_migrated'))return;
    $locations=get_nav_menu_locations();
    $legacy=(int)get_option('smartbeaver_ps_additional_menu',0);
    if(!isset($locations[SB_MENU_EXTRA])&&$legacy&&is_nav_menu($legacy)){
        $locations[SB_MENU_EXTRA]=$legacy;
        // This is a storage migration, not a change to the live menu.
        set_theme_mod('nav_menu_locations',$locations);
        if((int)(get_nav_menu_locations()[SB_MENU_EXTRA]??0)!==$legacy)return;
    }
    // Never resurrect a menu deliberately unassigned in WordPress.
    update_option('smartbeaver_ps_menu_locations_migrated',1);
}
add_action('admin_init',__NAMESPACE__.'\sb_migrate_menu_locations');

function sb_menu_open_attributes($target){
    return $target==='_blank'?' target="_blank" rel="noopener noreferrer"':' target="_self"';
}

function sb_menu_open_field($name,$target,$label){
    ?>
    <label><?php echo esc_html(sb_i('Öffnen in','Open in',__('Open in','smartbeaver'))); ?>
    <select name="<?php echo esc_attr($name); ?>" aria-label="<?php echo esc_attr(sb_i('Öffnen in','Open in',__('Open in','smartbeaver')).' · '.$label); ?>">
        <option value="_self" <?php selected($target!=='_blank'); ?>><?php echo esc_html(sb_i('Gleicher Tab','Same tab',__('Same tab','smartbeaver'))); ?></option>
        <option value="_blank" <?php selected($target,'_blank'); ?>><?php echo esc_html(sb_i('Neuer Tab','New tab',__('New tab','smartbeaver'))); ?></option>
    </select></label>
    <?php
}

function sb_save_menu_targets($layout,$posted){
    $current=get_option('smartbeaver_ps_menu_open_targets',[]);
    $targets=[];
    foreach($layout as $group=>$items){
        foreach($items as $key=>$enabled){
            if($key==='series')continue;
            $target=$posted[$group][$key]??null;
            if(!in_array($target,['_self','_blank'],true))$target=$current[$group][$key]??'_self';
            if($target==='_blank')$targets[$group][$key]=$target;
        }
    }
    update_option('smartbeaver_ps_menu_open_targets',$targets,false);
}

function sb_additional_menu_items($menu=null){
    $menu??=sb_additional_menu_id();
    if(!$menu)return [];
    return array_filter(wp_get_nav_menu_items($menu)?:[],static function($item){
        return empty($item->_invalid)&&get_post_meta($item->ID,'_smartbeaver_sb_menu_hidden',true)!=='1';
    });
}

// Only traverse from the root. Hidden parents hide their entire branch.
// Draft objects still need to be reachable for the publication policy.
function sb_menu_tree($menu,$public=false){
    // Reuse public reads for the template, viewer and navigation on the same page.
    static $trees=[];
    $reuse=$public&&!is_admin()&&did_action('template_redirect')&&(isset($_SERVER['REQUEST_METHOD'])&&is_string($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'')==='GET';
    $key=get_current_blog_id().':'.$menu;
    if($reuse&&isset($trees[$key]))return $trees[$key];
    $groups=[];
    foreach(sb_additional_menu_items($menu) as $item){
        if($item->type==='post_type'){
            $post=get_post((int)$item->object_id);
            if(!$post||$post->post_password||($public&&!is_post_publicly_viewable($post)))continue;
        }
        $groups[(int)$item->menu_item_parent][]=$item;
    }
    if($reuse)$trees[$key]=$groups;
    return $groups;
}

function sb_linked_menu_ids($pages_only=false,$public=false){
    $ids=[];
    foreach(sb_active_menus() as $menu){
        $groups=sb_menu_tree($menu,$public);
        $pending=array_reverse($groups[0]??[]);
        while($pending){
            $item=array_pop($pending);
            if($item->type==='post_type'&&(!$pages_only||$item->object==='page'))$ids[]=(int)$item->object_id;
            foreach(array_reverse($groups[$item->ID]??[]) as $child)$pending[]=$child;
        }
    }
    return array_unique($ids);
}

function sb_portfolio_role($id){
    return role($id)?:($id&&get_post_type($id)==='page'&&in_array((int)$id,sb_linked_menu_ids(true,true),true)?'page':'');
}

function sb_native_menu_link($item,$label){
    $href=is_string($item->url)?esc_url($item->url):'';
    if(!$href||$href==='#'||$label==='')return '';
    $attrs=' data-label="'.esc_attr($label).'"';
    $classes=array_filter(array_map('sanitize_html_class',(array)$item->classes));
    if($classes)$attrs.=' class="'.esc_attr(implode(' ',$classes)).'"';
    [$visual,$only]=sb_classic_visual($item);
    $title=$item->attr_title!==''?wp_strip_all_tags($item->attr_title):($only?$label:'');
    if($title!=='')$attrs.=' title="'.esc_attr($title).'"';
    $rel=preg_split('/\s+/',trim((string)$item->xfn),-1,PREG_SPLIT_NO_EMPTY);
    if($item->target!=='')$attrs.=' target="'.esc_attr($item->target).'"';
    if($item->target==='_blank'){
        $rel[]='noopener';
        $rel[]='noreferrer';
    }
    if($rel)$attrs.=' rel="'.esc_attr(implode(' ',array_unique($rel))).'"';
    $demo=sb_demo_link_key((string)$item->url);
    $choice=sb_admin_query_text('smartbeaver_sb_layout');
    if($demo!==''){
        $attrs.=' data-sb-layout-link="'.esc_attr($demo).'"';
        if($choice===$demo&&role(get_queried_object_id())==='home')$attrs.=' aria-current="page"';
    }elseif($item->type==='post_type'&&(int)$item->object_id===get_queried_object_id()
        &&($choice===''||role(get_queried_object_id())!=='home'))$attrs.=' aria-current="page"';
    $text=esc_html($label);
    return '<a href="'.$href.'"'.$attrs.'>'.$visual.($only?sb_menu_visual_label($text):$text).'</a>';
}

function sb_render_additional_menu($wrap,$existing){
    foreach(sb_active_menus() as $menu){
        $groups=sb_menu_tree($menu,true);
        // Keep a single accessible dropdown per top-level item. Nested lists
        // inside it preserve the WordPress hierarchy on touch and desktop.
        $branch=static function($parent)use(&$branch,$groups){
            $html='';
            foreach($groups[$parent]??[] as $item){
                $text=trim(wp_strip_all_tags($item->title));
                $link=sb_native_menu_link($item,$text);
                $children=$branch($item->ID);
                if(!$link&&!$children)continue;
                if(!$link){
                    [$visual,$only]=sb_classic_visual($item);
                    $label=esc_html($text);
                    $link='<span>'.$visual.($only?sb_menu_visual_label($label):$label).'</span>';
                }
                $html.='<li>'.$link.$children.'</li>';
            }
            return $html?'<ul class="sb-menu-children">'.$html.'</ul>':'';
        };
        foreach($groups[0]??[] as $item){
            $text=trim(wp_strip_all_tags($item->title));
            $children=$branch($item->ID);
            $duplicate=$item->type==='post_type'&&in_array((int)$item->object_id,$existing,true);
            if($children===''||$text===''){
                if(!$duplicate&&$text!=='')echo wp_kses(sb_native_menu_link($item,$wrap($text)),sb_menu_html());
                continue;
            }
            $label=$wrap($text);
            [$visual,$only]=sb_classic_visual($item);
            echo '<details class="sb-series-menu"><summary data-label="'.esc_attr($label).'"';
            if($only)echo ' title="'.esc_attr($text).'"';
            echo '>';
            echo wp_kses($visual,sb_menu_html());
            if($only)echo '<span class="sb-menu-visual-label">';
            echo esc_html($label);
            if($only)echo '</span>';
            echo '<span class="sb-fold" aria-hidden="true"></span></summary><div>';
            echo wp_kses(sb_native_menu_link($item,$text).$children,sb_menu_html());
            echo '</div></details>';
        }
        unset($branch);
    }
}

function sb_queue_menu_refresh(){
    if(current_user_can('manage_options'))sb_queue_menu_drafts();
    add_action('shutdown',__NAMESPACE__.'\sb_clear_cache');
}

function sb_refresh_additional_menu($menu){
    if(in_array((int)$menu,sb_active_menus(),true))sb_queue_menu_refresh();
}
foreach([SmartBeaver_Integrations::MENU_UPDATED,'wp_update_nav_menu_item','wp_delete_nav_menu'] as $smartbeaver_hook){
    add_action($smartbeaver_hook,__NAMESPACE__.'\sb_refresh_additional_menu');
}
// WordPress also saves locations without editing a menu (Manage Locations).
add_action('after_setup_theme',static function(){
    $option='theme_mods_'.get_stylesheet();
    $changed=static function($old,$new){
        foreach([SB_MENU_MAIN,SB_MENU_EXTRA] as $location){
            $previous=(int)($old['nav_menu_locations'][$location]??0);
            $next=(int)($new['nav_menu_locations'][$location]??0);
            if($location===SB_MENU_EXTRA&&!$previous&&!get_option('smartbeaver_ps_menu_locations_migrated')&&$next===(int)get_option('smartbeaver_ps_additional_menu',0))continue;
            if($previous!==$next){
                sb_queue_menu_refresh();
                break;
            }
        }
    };
    add_action('update_option_'.$option,$changed,10,2);
    add_action('add_option_'.$option,static fn($name,$value)=>$changed([],$value),10,2);
});
// Individual menu items can be removed without saving the whole menu.
add_action('before_delete_post',static function($id,$post){
    if($post->post_type!=='nav_menu_item')return;
    $menus=wp_get_object_terms($id,'nav_menu',['fields'=>'ids']);
    if(!is_wp_error($menus)&&array_intersect(sb_active_menus(),$menus))sb_queue_menu_refresh();
},10,2);

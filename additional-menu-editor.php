<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_extra_menu_rows($menu){
    $groups=sb_additional_menu_groups($menu,true);
    $rows=[];
    foreach($groups[0]??[] as $parent){
        $rows[$parent->ID]=$parent;
        foreach($groups[$parent->ID]??[] as $child)$rows[$child->ID]=$child;
    }
    return $rows;
}

function sb_extra_menu_revision($rows){
    return hash('sha256',serialize(array_map(static fn($item)=>[
        $item->ID,$item->title,$item->url,$item->target,$item->menu_item_parent,$item->menu_order,
        get_post_meta($item->ID,'_sb_menu_hidden',true)
    ],$rows)));
}

function sb_extra_parent_select($name,$parents,$selected=0,$exclude=0){
    ?>
    <select name="<?php echo esc_attr($name); ?>">
        <option value="0"><?php echo esc_html(sb_i('Hauptmenü','Main menu')); ?></option>
        <?php foreach($parents as $id=>$item): if($id===$exclude)continue; ?>
        <option value="<?php echo (int)$id; ?>" <?php selected($selected,$id); ?>><?php echo esc_html($item->title); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}

function sb_extra_menu_group($parent,$items,$parents,$groups){
    ?>
    <div class="hs-order" data-extra-order>
    <?php foreach($items as $item):
        $id=(int)$item->ID;
        $shown=get_post_meta($id,'_sb_menu_hidden',true)!=='1';
        $label=$item->title?:sb_i('Ohne Titel','Untitled');
        ?>
        <div class="hs-row">
            <span class="dashicons dashicons-menu" aria-hidden="true"></span>
            <input type="hidden" name="extra_order[<?php echo (int)$parent; ?>][]" value="<?php echo (int)$id; ?>">
            <input type="checkbox" name="extra_visible[<?php echo (int)$id; ?>]" value="1" <?php checked($shown); ?> aria-label="<?php echo esc_attr(sb_i('Anzeigen','Show').' · '.$label); ?>">
            <div class="sb-menu-field">
                <input type="text" class="sb-menu-name" name="extra_title[<?php echo (int)$id; ?>]" value="<?php echo esc_attr($item->title); ?>" maxlength="80" aria-label="<?php echo esc_attr(sb_i('Menüname','Menu name').' · '.$label); ?>">
                <?php if($item->type==='custom'&&$item->url!=='#'): ?>
                    <label><?php echo esc_html(sb_i('Linkadresse','Link URL')); ?>
                    <input type="text" inputmode="url" name="extra_url[<?php echo (int)$id; ?>]" value="<?php echo esc_attr($item->url); ?>"></label>
                <?php elseif($item->type==='post_type'): ?>
                    <span class="sb-menu-target"><?php echo esc_html(sb_i('Seite','Page').' · #'.(int)$item->object_id.' · '.wp_make_link_relative($item->url)); ?></span>
                <?php endif; ?>
                <?php if($item->type!=='custom'||$item->url!=='#')sb_menu_open_field('extra_target['.$id.']',$item->target,$label); ?>
                <?php if(empty($groups[$id])&&count($parents)>($parent?0:1)): ?>
                    <label><?php echo esc_html(sb_i('Einordnen unter','Place under')); ?> <?php sb_extra_parent_select('extra_parent['.$id.']',$parents,$parent,$id); ?></label>
                <?php endif; ?>
            </div>
            <button type="button" class="button" data-extra-dir="up" aria-label="<?php echo esc_attr($label.' '.sb_i('nach oben','move up')); ?>">↑</button>
            <button type="button" class="button" data-extra-dir="down" aria-label="<?php echo esc_attr($label.' '.sb_i('nach unten','move down')); ?>">↓</button>
        </div>
    <?php endforeach; ?>
    </div>
    <?php
}

function sb_additional_menu_editor(){
    if(!current_user_can('edit_theme_options'))return;
    $menu=sb_additional_menu_id();
    $groups=sb_additional_menu_groups($menu,true);
    $parents=[];
    foreach($groups[0]??[] as $parent)$parents[$parent->ID]=$parent;
    $rows=sb_extra_menu_rows($menu);
    ?>
    <form id="sb-extra-menu-editor" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
    <input type="hidden" name="action" value="ps_additional_menu_editor">
    <input type="hidden" name="extra_menu_id" value="<?php echo (int)$menu; ?>">
    <input type="hidden" name="extra_revision" value="<?php echo esc_attr(sb_extra_menu_revision($rows)); ?>">
    <?php wp_nonce_field('ps_additional_menu_editor'); ?>
    <h3><?php echo esc_html(sb_i('Weitere Hauptmenüpunkte','Additional main menu items')); ?></h3>
    <?php sb_extra_menu_group(0,$parents,$parents,$groups); ?>
    <?php foreach($parents as $id=>$parent): if(empty($groups[$id])&&$parent->url!=='#')continue; ?>
        <h3><?php echo esc_html(sprintf(sb_i('Untermenü „%s“','Submenu “%s”'),$parent->title)); ?></h3>
        <?php sb_extra_menu_group($id,$groups[$id]??[],$parents,$groups); ?>
    <?php endforeach; ?>
    <fieldset class="sb-extra-menu-add">
        <legend><?php echo esc_html(sb_i('Menüpunkt hinzufügen','Add menu item')); ?></legend>
        <label><?php echo esc_html(sb_i('Name','Label')); ?> <input name="extra_new_title" maxlength="80"></label>
        <label><?php echo esc_html(sb_i('Seite','Page')); ?>
            <select name="extra_new_page">
                <option value="0"><?php echo esc_html(sb_i('Keine Seite auswählen','Select no page')); ?></option>
                <?php foreach(get_pages(['post_status'=>['publish','draft','pending','future','private']]) as $page):
                    if(!current_user_can('edit_post',$page->ID))continue; ?>
                    <option value="<?php echo (int)$page->ID; ?>"><?php echo esc_html(get_the_title($page)); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?php echo esc_html(sb_i('Oder Linkadresse','Or link URL')); ?> <input type="url" name="extra_new_url" placeholder="https://"></label>
        <?php sb_menu_open_field('extra_new_target','',sb_i('Neuer Menüpunkt','New menu item')); ?>
        <label><?php echo esc_html(sb_i('Einordnen unter','Place under')); ?> <?php sb_extra_parent_select('extra_new_parent',$parents); ?></label>
        <p class="description"><?php echo esc_html(sb_i('Nur einen Namen eingeben, um ein neues Dropdown anzulegen. Anschließend lassen sich Seiten und Links darunter einordnen.','Enter just a label to create a dropdown. Then add pages and links under it.')); ?></p>
        <button type="submit" class="button" name="extra_action" value="add"><?php echo esc_html(sb_i('Menüpunkt hinzufügen','Add menu item')); ?></button>
    </fieldset>
    <?php if($rows): ?><p><button type="submit" class="button button-primary" name="extra_action" value="save"><?php echo esc_html(sb_i('Zusatzmenü speichern','Save additional menu')); ?></button></p><?php endif; ?>
    </form>
    <?php
}

function sb_extra_menu_url($url){
    $safe=esc_url_raw($url,['http','https']);
    sb_require($safe&&wp_parse_url($safe,PHP_URL_HOST)&&in_array(wp_parse_url($safe,PHP_URL_SCHEME),['http','https'],true),
        'Bitte eine vollständige HTTP- oder HTTPS-Adresse eingeben.','Enter a complete HTTP or HTTPS URL.');
    return $safe;
}

add_action('admin_post_ps_additional_menu_editor',static function(){
    sb_require(current_user_can('manage_options')&&current_user_can('edit_theme_options'));
    check_admin_referer('ps_additional_menu_editor');
    $menu=sb_additional_menu_id();
    $rows=sb_extra_menu_rows($menu);
    $groups=sb_additional_menu_groups($menu,true);
    sb_require(absint(sb_post_text('extra_menu_id'))===$menu&&sb_post_text('extra_revision')===sb_extra_menu_revision($rows),
        'Das Menü wurde zwischenzeitlich geändert. Bitte neu laden.','The menu changed since you opened it. Reload and try again.');
    if(sb_post_text('extra_action')==='add'){
        $page=absint(sb_post_text('extra_new_page'));
        $parent=absint(sb_post_text('extra_new_parent'));
        $url=sb_post_text('extra_new_url');
        $title=wp_html_excerpt(sb_post_text('extra_new_title'),80,'');
        sb_require(!$parent||(isset($rows[$parent])&&!(int)$rows[$parent]->menu_item_parent));
        sb_require(!$page||($url===''&&get_post_type($page)==='page'&&current_user_can('edit_post',$page)));
        sb_require($page||$title!=='','Bitte einen Namen eingeben.','Enter a label.');
        sb_require(!$parent||$page||$url!=='','Ein Dropdown kann nur im Hauptmenü stehen.','A dropdown must be in the main menu.');
        $url=$url!==''?sb_extra_menu_url($url):'#';
        $target=($page||$url!=='#')&&sb_post_text('extra_new_target')==='_blank'?'_blank':'';
        if(!$menu){
            $base='SmartBeaver Website';
            $name=$base;
            for($i=2;wp_get_nav_menu_object($name);$i++)$name=$base.' '.$i;
            $menu=wp_create_nav_menu($name);
            sb_require(!is_wp_error($menu)&&$menu);
            update_option('ps_additional_menu',(int)$menu);
        }
        $item=wp_update_nav_menu_item($menu,0,[
            'menu-item-title'=>$title,'menu-item-type'=>$page?'post_type':'custom','menu-item-object'=>$page?'page':'custom',
            'menu-item-object-id'=>$page,'menu-item-url'=>$page?'':$url,'menu-item-parent-id'=>$parent,'menu-item-status'=>'publish','menu-item-target'=>$target,
        ]);
        sb_require(!is_wp_error($item)&&$item);
        sb_go('navigation');
    }
    sb_require($menu&&sb_post_text('extra_action')==='save');
    $posted=sb_post_array('extra_order');
    $titles=sb_post_array('extra_title');
    $urls=sb_post_array('extra_url');
    $targets=sb_post_array('extra_target');
    $visible=sb_post_array('extra_visible');
    $parents=sb_post_array('extra_parent');
    $order=[];
    foreach($posted as $parent=>$ids){
        sb_require(is_array($ids));
        foreach($ids as $id){
            $id=absint($id);
            sb_require(isset($rows[$id])&&!isset($order[$id])&&(int)$rows[$id]->menu_item_parent===(int)$parent);
            $order[$id]=absint($parents[$id]??$parent);
        }
    }
    sb_require(count($order)===count($rows));
    $desired=[];
    $page_ids=[];
    foreach($order as $id=>$parent){
        sb_require(!$parent||($parent!==$id&&isset($order[$parent])&&!$order[$parent]&&empty($groups[$id])));
        $item=$rows[$id];
        sb_require(isset($titles[$id])&&is_string($titles[$id]));
        $title=wp_html_excerpt(sanitize_text_field($titles[$id]),80,'');
        sb_require($title!==''||$item->type==='post_type','Bitte einen Menünamen eingeben.','Enter a menu label.');
        $url=is_string($urls[$id]??null)&&$urls[$id]!==$item->url?sb_extra_menu_url($urls[$id]):$item->url;
        $target=match($targets[$id]??null){'_blank'=>'_blank','_self'=>'',default=>$item->target};
        if(isset($visible[$id])&&(!$parent||isset($visible[$parent]))&&$item->type==='post_type')$page_ids[]=(int)$item->object_id;
        $desired[$parent][$id]=[$title===$item->title?$item->post_title:$title,$url,$target];
    }
    if(sb_menu_drafts_enabled()){
        $kept=array_merge($page_ids,sb_menu_public_ids(nav_layout(),0));
        foreach(array_diff(sb_additional_menu_page_ids(),$kept) as $page){
            if(!in_array(get_post_status($page),['publish','future'],true))continue;
            sb_require(current_user_can('publish_pages')&&current_user_can('edit_post',$page));
        }
    }
    $positions=array_map(static fn($item)=>(int)$item->menu_order,$rows);
    sort($positions);
    $sequence=[];
    foreach($desired[0]??[] as $id=>$data){
        $sequence[$id]=$data;
        foreach($desired[$id]??[] as $child=>$child_data)$sequence[$child]=$child_data;
    }
    foreach($sequence as $id=>[$title,$url,$target]){
        $item=$rows[$id];
        $position=array_shift($positions);
        if($position!==(int)$item->menu_order||$order[$id] !== (int)$item->menu_item_parent||$title!==$item->post_title||$url!==$item->url||$target!==$item->target){
            $result=wp_update_nav_menu_item($menu,$id,[
                'menu-item-title'=>$title,'menu-item-type'=>$item->type,'menu-item-object'=>$item->object,'menu-item-object-id'=>$item->object_id,
                'menu-item-url'=>$url,'menu-item-parent-id'=>$order[$id],'menu-item-position'=>$position,'menu-item-status'=>'publish',
                'menu-item-target'=>$target,'menu-item-classes'=>implode(' ',$item->classes),
                'menu-item-attr-title'=>$item->attr_title,'menu-item-description'=>$item->description,'menu-item-xfn'=>$item->xfn,
            ]);
            sb_require(!is_wp_error($result)&&$result);
        }
        if(isset($visible[$id]))delete_post_meta($id,'_sb_menu_hidden');
        else update_post_meta($id,'_sb_menu_hidden','1');
    }
    sb_queue_menu_drafts();
    sb_go('navigation');
});

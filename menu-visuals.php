<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_MENU_VISUAL_META='_smartbeaver_sb_menu_visual';
const SB_MENU_VISUAL_BLOCK='smartbeaverVisual';

function sb_menu_icons(): array {
    return [
        'home'=>['Startseite','Home','M3 10.5 12 3l9 7.5M5 9v11h5v-6h4v6h5V9'],
        'gallery'=>['Galerie','Gallery','M3 4h18v16H3zM3 16l5-5 5 5 3-3 5 5M16 8h.01'],
        'camera'=>['Kamera','Camera','M3 7h4l2-3h6l2 3h4v13H3zM15 13a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z'],
        'portfolio'=>['Portfolio','Portfolio','M3 7h18v13H3zM8 7V4h8v3M3 12c5 3 13 3 18 0M12 12v4'],
        'user'=>['Über mich','About me','M20 21v-2a7 7 0 0 0-7-7h-2a7 7 0 0 0-7 7v2M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
        'team'=>['Team','Team','M17 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M22 21v-2a5 5 0 0 0-3.5-4.8M18 3a4 4 0 0 1 0 7.8M13.5 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
        'mail'=>['Kontakt / E-Mail','Contact / Email','M3 5h18v14H3zM3 6l9 7 9-7'],
        'phone'=>['Telefon','Phone','M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z'],
        'shop'=>['Shop','Shop','M5 8h14l2 13H3L5 8Zm4 1V6a3 3 0 0 1 6 0v3'],
        'book'=>['Blog / Journal','Blog / Journal','M12 5c-3-2-6-2-9-1v15c3-1 6-1 9 1 3-2 6-2 9-1V4c-3-1-6-1-9 1Zm0 0v15'],
        'page'=>['Dokument','Document','M5 3h9l5 5v13H5zM14 3v6h5M8 13h8m-8 4h8'],
        'location'=>['Standort','Location','M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Zm-5 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z'],
        'calendar'=>['Termine','Calendar','M3 6h18v15H3zM7 3v6m10-6v6M3 11h18M8 16h.01m4 0h.01m4 0h.01'],
        'globe'=>['Website / Sprache','Website / Language','M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM3 12h18M12 3c-4 5-4 13 0 18 4-5 4-13 0-18Z'],
        'link'=>['Link','Link','m10 13 4-4M9 15l-1 1a3.5 3.5 0 0 1-5-5l4-4a3.5 3.5 0 0 1 5 0m3 2 1-1a3.5 3.5 0 0 1 5 5l-4 4a3.5 3.5 0 0 1-5 0'],
        'star'=>['Highlights','Highlights','m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z'],
        'info'=>['Information','Information','M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM12 11v5m0-8h.01'],
        'grid'=>['Übersicht','Overview','M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
        'play'=>['Demo','Demo','M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM10 8l6 4-6 4Z'],
        'download'=>['Download','Download','M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5'],
        'heart'=>['Herz','Heart','M12 21 4 13C-2 6 6 0 12 6c6-6 14 0 8 7Z'],
        'expand'=>['Vollbild','Fullscreen','M4 9V4h5m6 0h5v5M4 15v5h5m6 0h5v-5'],
        'pairs'=>['Bilderpaare','Picture pairs','M3 5h7v14H3zM14 5h7v14h-7z'],
        'help'=>['Hilfe','Help','M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9.5 9a2.5 2.5 0 1 1 4.1 2c-1 .7-1.6 1.1-1.6 2.5m0 3h.01'],
    ];
}

// Optional :only and :size suffixes leave existing icon and image values valid.
function sb_menu_visual_parts($value): array {
    $empty=['','',false,0];
    if(!is_string($value)||strlen($value)>33||
        !preg_match('/^(icon|image):([a-z0-9]+)(:only)?(?::(1[2-9]|[2-5][0-9]|6[0-4]))?$/D',$value,$match))return $empty;
    [, $type, $key]=$match;
    if($type==='icon'&&!isset(sb_menu_icons()[$key]))return $empty;
    if($type==='image'&&((int)$key<1||(string)(int)$key!==$key))return $empty;
    return [$type,$key,($match[3]??'')!=='',(int)($match[4]??0)];
}

function sb_menu_visual_image(int $id,bool $editor=false): string {
    $image=get_post($id);
    if(!$image||$image->post_type!=='attachment'||!wp_attachment_is_image($image)
        ||get_post_status($image)!=='publish'||$image->post_password!==''||($editor&&!current_user_can('read_post',$id)))return '';
    if($image->post_parent){
        $parent=get_post($image->post_parent);
        if($parent&&($parent->post_password!==''||!is_post_publicly_viewable($parent)))return '';
    }
    return esc_url_raw(wp_get_attachment_image_url($id,'thumbnail')?:wp_get_attachment_url($id),['http','https']);
}

function sb_menu_visual_read($stored): array {
    [$type,$key]=sb_menu_visual_parts($stored);
    $row=['visual'=>$type!==''?$stored:''];
    if($type==='image')$row['visualSrc']=sb_menu_visual_image((int)$key,true);
    return $row;
}

// Omitted values from older clients leave existing data alone. Stale image
// references survive unrelated edits, but newly selected images must be public.
function sb_menu_visual_edit(array $row,?array $old){
    $before=$old['visual']??'';
    $value=array_key_exists('visual',$row)?$row['visual']:$before;
    [$type,$key]=sb_menu_visual_parts($value);
    [$oldType,$oldKey]=sb_menu_visual_parts($before);
    if(($value!==''&&$type==='')
        ||($value!==$before&&(!empty($old['locked'])||
            ($type==='image'&&($oldType!==$type||$oldKey!==$key)&&!sb_menu_visual_image((int)$key,true))))){
        return new \WP_Error('smartbeaver_sb_menu_visual',sb_i('Wähle ein verfügbares Symbol oder ein öffentliches Bild.','Choose an available icon or a public image.',__('Choose an available icon or a public image.','smartbeaver')));
    }
    return $value;
}

function sb_menu_visual_render($stored): array {
    [$type,$key,$only,$size]=sb_menu_visual_parts($stored);
    if(!is_admin()&&in_array($type,['icon','image'],true))wp_enqueue_style(BASE.'-menu-visuals',sb_asset_url('menu-visuals.css'),[],sb_version());
    $class='sb-menu-visual'.($only?' sb-menu-visual--only':'');
    $dimensions=$size?:18;
    $attributes=' class="'.$class.'" aria-hidden="true" width="'.$dimensions.'" height="'.$dimensions.'"';
    if($size)$attributes.=' style="--sb-menu-visual-size:'.$size.'px"';
    if($type==='icon'){
        $path=sb_menu_icons()[$key][2];
        return ['<svg'.$attributes.' focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="'.esc_attr($path).'"/></svg>',$only];
    }
    if($type==='image'&&($url=sb_menu_visual_image((int)$key))){
        return ['<img'.$attributes.' alt="" decoding="async" src="'.esc_url($url).'">',$only];
    }
    return ['',false];
}

function sb_classic_visual($item): array {
    return sb_menu_visual_render(get_post_meta($item->ID,SB_MENU_VISUAL_META,true));
}

function sb_menu_visual_label(string $label): string {
    return '<span class="sb-menu-visual-label">'.$label.'</span>';
}

function sb_menu_visual_title(string $label): string {
    return trim(wp_strip_all_tags(wp_specialchars_decode($label,ENT_QUOTES)));
}

// Both classic menu locations and the native Navigation block may be used in a footer.
// Wrap the native title before themes append their dropdown controls.
add_filter('nav_menu_item_title',static function($title,$item){
    [$visual,$only]=sb_classic_visual($item);
    return $only?$visual.sb_menu_visual_label($title):$title;
},PHP_INT_MIN,2);

add_filter('nav_menu_link_attributes',static function($attrs,$item){
    if(empty($attrs['title'])){
        [, $only]=sb_classic_visual($item);
        if($only)$attrs['title']=sb_menu_visual_title($item->title);
    }
    return $attrs;
},20,2);

add_filter('walker_nav_menu_start_el',static function($html,$item,$depth,$args){
    [$visual,$only]=sb_classic_visual($item);
    if($visual===''||$only)return $html;
    $before=(string)($args->before??'');
    $offset=str_starts_with($html,$before)?strlen($before):0;
    if(!preg_match('/<a\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i',$html,$match,PREG_OFFSET_CAPTURE,$offset))return $html;
    $insert=$match[0][1]+strlen($match[0][0]);
    return substr_replace($html,$visual,$insert,0);
},20,4);

function sb_block_visual_render($html,$block){
    [$visual,$only]=sb_menu_visual_render($block['attrs']['metadata'][SB_MENU_VISUAL_BLOCK]??'');
    if($visual==='')return $html;
    // Both core renderers place the item's own label before any nested labels.
    $label='<span class="wp-block-navigation-item__label">';
    $offset=strpos($html,$label);
    if($offset===false)return $html;
    $start=$offset+strlen($label);
    if(!$only)return substr_replace($html,$visual,$start,0);
    $prefix=new \WP_HTML_Tag_Processor(substr($html,0,$offset));
    if($prefix->next_tag(['class_name'=>'wp-block-navigation-item__content'])&&!$prefix->get_attribute('title')){
        $prefix->set_attribute('title',sb_menu_visual_title((string)($block['attrs']['label']??'')));
    }
    return $prefix->get_updated_html().$visual.'<span class="wp-block-navigation-item__label sb-menu-visual-label">'.substr($html,$start);
}
add_filter('render_block_core/navigation-link',__NAMESPACE__.'\sb_block_visual_render',5,2);
add_filter('render_block_core/navigation-submenu',__NAMESPACE__.'\sb_block_visual_render',5,2);



<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_LAYOUT_BLOCK = 'smartbeaver/portfolio-layout';

/**
 * Read the portfolio selection without changing the homepage or assigning a
 * page role. Use the same visibility rules in the editor and on the site.
 */
function sb_layout_block_home(bool $paired, bool $editor=false): array {
    $home=pages()['home']??0;
    $page=$home?get_post($home):null;
    if(!$page||$page->post_status!=='publish'||$page->post_password!==''||!is_post_publicly_viewable($page))return [];
    // A removed gallery and pairs saved in Studio for later use are not public sources.
    if(get_post_meta($home,SB_HOME_PLACED,true)&&!has_block(SB_HOME_BLOCK,$page))return [];
    if($paired&&!sb_home_uses_pairs()){
        $href=sb_layout_demo_links()['items']['pairs']['url']??'';
        if(!$href||!sb_public_layout_link($href))return [];
    }

    $items=$paired?sb_picture_pairs():gallery_ids('home');
    if(!is_array($items)||!$items)return [];
    $ids=$paired?array_merge(array_column($items,'left'),array_column($items,'right')):$items;
    $ids=array_unique(array_filter(array_map(__NAMESPACE__.'\\sb_layout_block_id',$ids)));
    sb_prime_photos($ids);
    $parents=[];
    foreach($ids as $id){
        $parent=get_post($id)->post_parent??0;
        if($parent)$parents[$parent]=$parent;
    }
    if($parents)_prime_post_caches($parents,false,false);

    $public=[];
    foreach($ids as $id){
        $parent=get_post($id)->post_parent??0;
        // Never import a draft parent's media, even during an authorized preview.
        if($parent&&(get_post($parent)->post_status??'')!=='publish')continue;
        if(sb_pair_image_available($id)&&(!$editor||current_user_can('read_post',$id)))$public[$id]=$id;
    }
    if(!$paired)return array_values($public);
    $pairs=[];
    foreach($items as $item){
        $left=sb_layout_block_id($item['left']??0);
        $right=sb_layout_block_id($item['right']??0);
        if(isset($public[$left],$public[$right])){
            $pairs[]=['left'=>$left,'right'=>$right,'title'=>sanitize_text_field($item['title']??'')];
        }
    }
    return $pairs;
}

function sb_layout_block_id($value): int {
    if(!is_int($value)&&!is_string($value))return 0;
    return max(0,(int)filter_var($value,FILTER_VALIDATE_INT));
}

function sb_render_layout_block(array $attributes): string {
    $layout=$attributes['photoLayout']??'';
    if(!is_string($layout)||!isset(sb_home_layout_names('de')[$layout]))return '';
    $paired=$layout==='pairs';
    $items=($attributes['source']??'local')==='home'
        ?sb_layout_block_home($paired)
        :($attributes[$paired?'pairs':'ids']??[]);
    if(!is_array($items)||!$items)return '';
    if($paired){
        $html=sb_pair_view($items,false);
    }else{
        $ids=array_values(array_unique(array_filter(array_map(__NAMESPACE__.'\\sb_layout_block_id',$items))));
        $html=$ids?sb_embedded_layout($layout,$ids):'';
    }
    return $html===''?'':'<div '.get_block_wrapper_attributes().'>'.$html.'</div>';
}

add_action('init',static function(){
    $handle=BASE.'-layout-block';
    wp_register_script($handle,plugins_url('layout-block.js',__FILE__),[
        'wp-blocks','wp-block-editor','wp-components','wp-core-data','wp-data','wp-element','wp-api-fetch',
        'smartbeaver-layout-icons','smartbeaver-pair-editor',
    ],sb_version(),true);
    // editor_style_handles and its dependencies are also loaded inside the canvas iframe.
    wp_register_style($handle,plugins_url('layout-block.css',__FILE__),['smartbeaver-pair-editor'],sb_version());
    $language=sb_languages()['admin'];
    $layouts=sb_home_layout_names($language);
    $title=sb_i('SmartBeaver · Vollbildlayout','SmartBeaver · Fullscreen layout');
    $attributes=[
        // "layout" is reserved for WordPress container and child layout settings.
        'photoLayout'=>['type'=>'string','enum'=>array_merge([''],array_keys($layouts)),'default'=>''],
        'source'=>['type'=>'string','enum'=>['local','home'],'default'=>'local'],
        'ids'=>['type'=>'array','items'=>['type'=>'integer','minimum'=>1],'default'=>[]],
        // An empty slot is a valid draft. The renderer only shows complete pairs.
        'pairs'=>['type'=>'array','items'=>['type'=>'object','properties'=>[
            'left'=>['type'=>'integer','minimum'=>0],
            'right'=>['type'=>'integer','minimum'=>0],
            'title'=>['type'=>'string'],
        ],'additionalProperties'=>false],'default'=>[]],
    ];
    $supports=['html'=>false,'align'=>['wide','full']];
    register_block_type(SB_LAYOUT_BLOCK,[
        'api_version'=>3,'title'=>$title,'category'=>'media','icon'=>'format-gallery',
        'attributes'=>$attributes,'supports'=>$supports,'editor_script_handles'=>[$handle],
        'editor_style_handles'=>[$handle],'render_callback'=>__NAMESPACE__.'\\sb_render_layout_block',
    ]);
    wp_add_inline_script($handle,'window.smartBeaverLayoutBlock='.wp_json_encode(
        compact('language','layouts','title','attributes','supports'),JSON_HEX_TAG|JSON_HEX_AMP
    ).';','before');
});

add_action('enqueue_block_editor_assets',static function(){
    wp_enqueue_media();
    wp_enqueue_script(BASE.'-layout-block');
});

// Only fetch the selection when a layout block is in use, never on every editor load.
add_action('rest_api_init',static function(){
    register_rest_route('smartbeaver/v1','/layout-source',[
        'methods'=>\WP_REST_Server::READABLE,
        'permission_callback'=>static fn()=>current_user_can('edit_posts')||current_user_can('edit_pages')||current_user_can('edit_theme_options'),
        'callback'=>static fn()=>rest_ensure_response([
            'ids'=>sb_layout_block_home(false,true),'pairs'=>sb_layout_block_home(true,true),
        ]),
    ]);
});

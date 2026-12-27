<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_menu_drafts_enabled(){
    return get_option('smartbeaver_ps_menu_drafts','0')==='1';
}

function sb_menu_public_ids($layout){
    $assigned=pages();
    $config=configuration();
    $keys=sb_primary_menu_id()?[]:array_filter($layout['main']);
    if(isset($keys['series']))$keys+=array_filter($layout['sub']);
    // The logo and the floating shop link sit outside the primary navigation.
    $keys['home']=true;
    if(sb_shop_position($config['shop_position'])!=='menu')$keys['shop']=true;
    $ids=sb_linked_menu_ids();
    foreach(array_intersect_key($assigned,$keys) as $key=>$id){
        if(role($id)===$key)$ids[]=(int)$id;
    }
    // WordPress and the footer can link to these pages independently of the menu.
    if(get_option('show_on_front')==='page')$ids[]=(int)get_option('page_on_front');
    $ids[]=(int)$config['imprint'];
    $ids[]=(int)($assigned['privacy']??0);
    $ids[]=(int)get_option('wp_page_for_privacy_policy');
    return array_values(array_unique(array_filter($ids)));
}

function sb_menu_draft_candidates($layout){
    $visible=sb_menu_public_ids($layout);
    $published=array_map('intval',get_posts([
        'post_type'=>['page','post'],'post_status'=>['publish','future'],
        'numberposts'=>-1,'fields'=>'ids',
        'ignore_sticky_posts'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false,
    ]));
    return array_values(array_diff($published,$visible));
}

function sb_menu_make_draft($id){
    $result=wp_update_post(['ID'=>$id,'post_status'=>'draft','edit_date'=>true],true);
    return $result===$id&&get_post_status($id)==='draft';
}

function sb_sync_menu_drafts(){
    if(!sb_menu_drafts_enabled())return true;
    $ok=true;
    $changed=false;
    $layout=nav_layout();
    $candidates=sb_menu_draft_candidates($layout);
    // Recheck the final menu once for the batch, not once per off-menu post.
    $keep=$candidates?array_fill_keys(sb_menu_public_ids($layout),true):[];
    foreach($candidates as $id){
        if(!in_array(get_post_status($id),['publish','future'],true))continue;
        if(isset($keep[$id]))continue;
        if(sb_menu_make_draft($id))$changed=true;
        else $ok=false;
    }
    if($changed)sb_clear_cache();
    return $ok;
}

// Use the final configuration after forms that save several navigation options together.
function sb_queue_menu_drafts(){
    if(sb_menu_drafts_enabled())add_action('shutdown',__NAMESPACE__.'\\sb_sync_menu_drafts');
}
foreach(['smartbeaver_ps_configuration','smartbeaver_ps_layout','smartbeaver_ps_navigation','smartbeaver_ps_series','show_on_front','page_on_front','wp_page_for_privacy_policy'] as $smartbeaver_option){
    foreach(['add_option_','update_option_','delete_option_'] as $smartbeaver_hook){
        add_action($smartbeaver_hook.$smartbeaver_option,__NAMESPACE__.'\\sb_queue_menu_drafts',10,0);
    }
}

function sb_menu_blocks_publication($type,$status,$id){
    return in_array($type,['page','post'],true)&&in_array($status,['publish','future'],true)
        &&sb_menu_drafts_enabled()&&!in_array((int)$id,sb_menu_public_ids(nav_layout()),true);
}

add_filter('wp_insert_post_data',static function($data,$post){
    if(sb_menu_blocks_publication($data['post_type'],$data['post_status'],$post['ID']??0)){
        $data['post_status']='draft';
    }
    return $data;
},PHP_INT_MAX,2);

foreach(['page','post'] as $type){
    add_filter('rest_pre_insert_'.$type,static function($post,$request)use($type){
        if(!is_wp_error($post)&&sb_menu_blocks_publication($type,$post->post_status??'',(int)$request['id'])){
            return new \WP_Error('smartbeaver_sb_menu_draft',sb_i('Füge den Inhalt zuerst zum aktiven SmartBeaver-Menü hinzu, um ihn zu veröffentlichen.','Add this content to the active SmartBeaver menu before publishing it.',__('Add this content to the active SmartBeaver menu before publishing it.','smartbeaver')),['status'=>409]);
        }
        return $post;
    },10,2);
}

// Scheduled publication uses wp_publish_post(), which bypasses wp_insert_post_data.
add_action('publish_future_post',static function($id){
    $post=get_post($id);
    if($post&&$post->post_status==='future'&&sb_menu_blocks_publication($post->post_type,'future',$post->ID)){
        sb_menu_make_draft((int)$post->ID);
    }
},0);

add_action('wp_after_insert_post',static function($id,$post){
    if(sb_menu_blocks_publication($post->post_type,$post->post_status,$id)&&sb_menu_make_draft((int)$id)){
        sb_clear_cache();
    }
},10,2);

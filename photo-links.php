<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

// Read only media references. Never render post content or run shortcodes on the homepage.
function sb_post_image_ids($post) {
    $ids=[];
    $walk=static function($blocks) use (&$walk,&$ids) {
        foreach ($blocks as $block) {
            $attrs=$block['attrs']??[];
            switch($block['blockName']){
                case 'core/image': case 'core/cover': $ids[]=$attrs['id']??0; break;
                case 'core/media-text': case 'generateblocks/media': $ids[]=$attrs['mediaId']??0; break;
                case 'generateblocks/image': $ids[]=$attrs['mediaId']??$attrs['id']??0; break;
                case 'core/gallery': $ids=array_merge($ids,(array)($attrs['ids']??[])); break;
            }
            if (!empty($block['innerBlocks'])) $walk($block['innerBlocks']);
        }
    };
    $walk(parse_blocks($post->post_content));
    preg_match_all('/\bwp-image-(\d+)\b/',$post->post_content,$matches);
    $ids=array_merge($ids,$matches[1]);
    if(str_contains($post->post_content,'[gallery')){
        preg_match_all('/'.get_shortcode_regex(['gallery']).'/s',$post->post_content,$galleries,PREG_SET_ORDER);
        foreach($galleries as $gallery){
            if($gallery[1]==='['&&$gallery[6]===']')continue;
            $attrs=shortcode_parse_atts($gallery[3]);
            $ids=array_merge($ids,wp_parse_id_list($attrs['ids']??$attrs['include']??''));
        }
    }
    $ids[]=get_post_thumbnail_id($post);
    return array_values(array_filter(wp_parse_id_list($ids)));
}

function sb_public_story($post){
    return $post && $post->post_type==='post' && $post->post_status==='publish'
        && $post->post_password==='' && is_post_publicly_viewable($post);
}

// Cache only matches for this selection. Resolve permalinks and recheck visibility at render time.
function sb_story_map($ids){
    $wanted=array_fill_keys(wp_parse_id_list($ids),true);
    if(!$wanted)return [];
    ksort($wanted);
    $photos=array_keys($wanted);
    $saved=get_transient(BASE.'_stories');
    if(($saved['photos']??null)===$photos)return $saved['matches'];
    $matches=[];
    $batch=50;
    $excluded=array_fill_keys(array_values(pages()),true);
    for($offset=0;$wanted;$offset+=$batch){
        $posts=get_posts(['post_type'=>'post','post_status'=>'publish','has_password'=>false,
            'orderby'=>['date'=>'DESC','ID'=>'DESC'],'numberposts'=>$batch,'offset'=>$offset,
            'update_post_term_cache'=>false,'suppress_filters'=>false]);
        foreach($posts as $post){
            if(isset($excluded[$post->ID])||!sb_public_story($post))continue;
            foreach(sb_post_image_ids($post) as $id){
                if(!isset($wanted[$id]))continue;
                $matches[$id]=$post->ID;
                unset($wanted[$id]);
            }
            if(!$wanted)break;
        }
        if(count($posts)<$batch)break;
    }
    set_transient(BASE.'_stories',compact('photos','matches'),DAY_IN_SECONDS);
    return $matches;
}
function sb_story_links($ids){
    $map=sb_story_map($ids);
    if(!$map)return [];
    $stories=array_unique($map);
    _prime_post_caches($stories,true,false);
    $links=[];
    foreach($stories as $id){
        $post=get_post($id);
        if(sb_public_story($post))$links[$id]=get_permalink($post);
    }
    return array_map(static fn($id)=>$links[$id]??'', $map);
}

add_action('clean_post_cache',static function($id,$post){
    if($post->post_type==='post')delete_transient(BASE.'_stories');
},10,2);
function sb_story_thumbnail_changed($meta,$id,$key){
    if($key==='_thumbnail_id'&&get_post_type($id)==='post')delete_transient(BASE.'_stories');
}
add_action('added_post_meta',__NAMESPACE__.'\\sb_story_thumbnail_changed',10,3);
add_action('updated_post_meta',__NAMESPACE__.'\\sb_story_thumbnail_changed',10,3);
add_action('deleted_post_meta',__NAMESPACE__.'\\sb_story_thumbnail_changed',10,3);

// A regular WordPress post uses the theme template. Opt linked posts into the same transition.
add_action('wp_enqueue_scripts',static function(){
    if(!is_singular('post')||role(get_queried_object_id())||!sb_public_story(get_queried_object()))return;
    $saved=get_transient(BASE.'_stories');
    if(!in_array(get_queried_object_id(),$saved['matches']??[],true))return;
    $duration=(int)panel_values()['pagefade'];
    if(!$duration)return;
    $handle=BASE.'-story-transition';
    wp_register_style($handle,false,[],sb_version());
    wp_enqueue_style($handle);
    wp_add_inline_style($handle,sb_page_transition($duration,
        '@keyframes sb-post-in{from{opacity:0}to{opacity:1}}body{animation:sb-post-in '.$duration.'ms ease-out}:root:active-view-transition body{opacity:1!important}'));
});

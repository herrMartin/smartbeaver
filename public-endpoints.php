<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_requested_public_file(){
    $uri=isset($_SERVER['REQUEST_URI'])?esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])):'';
    $path=wp_parse_url($uri,PHP_URL_PATH);
    $root=trailingslashit((string)wp_parse_url(home_url('/'),PHP_URL_PATH));
    if(!is_string($path)||!str_starts_with($path,$root))return '';
    return rtrim(substr($path,strlen($root)),'/');
}
add_action('parse_request',static function($wp){
    if(sb_requested_public_file()==='robots.txt')$wp->query_vars=['robots'=>'1'];
});
add_action('template_redirect',static function(){
    if(!is_front_page()||sb_requested_public_file()!=='llms.txt'||empty(pages()['home']))return;
    header('Content-Type: text/plain; charset=UTF-8');
    status_header(404);
    echo "Not found\n";
    exit;
},99);

function sb_portfolio_description($key){
    $post=get_post(get_queried_object_id());
    if(!$post)return '';
    $description=trim(wp_strip_all_tags($post->post_excerpt));
    if($description===''){
        $parts=array_filter(array_map(static function($block){
            return $block['blockName']==='core/paragraph'?trim(wp_strip_all_tags($block['innerHTML'])):'';
        },parse_blocks($post->post_content)));
        $description=implode(' ',$parts);
    }
    if($description===''&&$key==='home')$description=trim(wp_strip_all_tags(get_bloginfo('description')));
    if($description===''&&($key==='home'||str_starts_with($key,'series-'))){
        $name=get_bloginfo('name');
        $title=get_the_title($post);
        $description=$key==='home'
            ?(sb_de()?"Fotografisches Portfolio von $name.":"Photography portfolio by $name.")
            :(sb_de()?"Fotoserie $title im Portfolio von $name.":"$title, a photo series in the portfolio of $name.");
    }
    return wp_html_excerpt(preg_replace('/\s+/u',' ',$description),160,'…');
}
function sb_portfolio_head($key){
    // Themes and SEO plugins can already output a viewport or description.
    ob_start();
    wp_head();
    $head=ob_get_clean();
    $metadata=new \WP_HTML_Tag_Processor($head);
    $viewport=$description=false;
    while($metadata->next_tag('META')){
        $name=strtolower((string)$metadata->get_attribute('name'));
        if($name==='viewport')$viewport=true;
        if($name==='description')$description=true;
    }
    if(!$viewport)echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    $summary=$description?'':sb_portfolio_description($key);
    if($summary!=='')echo '<meta name="description" content="'.esc_attr($summary).'">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Replay the captured wp_head() output verbatim, including enqueued scripts and styles.
    echo $head;
}

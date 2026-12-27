<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Optional, reversible URL sharing for identical full-size files in the same folder.
// Both attachment IDs, captions, originals and intermediate sizes stay independent.
add_filter('wp_get_attachment_url',static function($url,$id){
    if(is_admin()||!is_string($url))return $url;
    $alias=get_post_meta($id,'_smartbeaver_sb_care_twin',true);
    if(!is_array($alias)||!is_int($alias['to']??null)||!is_string($alias['hash']??null))return $url;
    $other=$alias['to'];$from=get_post_meta($id,'_wp_attached_file',true);$to=get_post_meta($other,'_wp_attached_file',true);
    if(!is_string($from)||!is_string($to)||$from!==($alias['from']??null)||$to!==($alias['target']??null)
        ||dirname($from)!==dirname($to)||get_post_type($other)!=='attachment'||get_post_field('post_status',$other,'raw')!=='inherit')return $url;
    $uploads=wp_get_upload_dir();$base=trailingslashit($uploads['baseurl']);
    if($url!==$base.$from||!preg_match('~^[a-zA-Z0-9_./-]+$~D',$to)||str_contains($to,'..'))return $url;
    static $checked=[];
    foreach([$from,$to] as $rel){
        $path=sb_local_path(trailingslashit($uploads['basedir']).$rel);
        if(!$path||@filesize($path)!==($alias['size']??0))return $url;
        $key=$path.'|'.@filemtime($path);
        if(($checked[$key]??=hash_file('sha256',$path))!==$alias['hash'])return $url;
    }
    return $base.$to;
},8,2);

// Use exact, per-post aliases instead of rewriting serialized builder data or stored block markup.
function sb_care_content($html,$id){
    if(!$id||!is_string($html)||!str_contains($html,'<'))return $html;
    $map=get_post_meta($id,'_smartbeaver_sb_care_links',true);
    if(!is_array($map)||!$map)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    while($tags->next_tag()){
        if(!in_array($tags->get_tag(),['IMG','SOURCE'],true))continue;
        foreach(['src','data-src','data-lazy-src','srcset','data-srcset','data-lazy-srcset'] as $attr){
            $url=$tags->get_attribute($attr);
            if(!is_string($url)||$url===''||str_starts_with($url,'data:'))continue;
            $values=str_ends_with($attr,'srcset')?preg_split('/([\s,]+)/',$url,-1,PREG_SPLIT_DELIM_CAPTURE):[$url];
            foreach($values as $k=>$v){
                $next=$map[$v]??null;
                if(!is_string($next)||!preg_match('~^https?://~i',$next))continue;
                $uploads=wp_get_upload_dir();$base=trailingslashit($uploads['baseurl']);
                if(!str_starts_with($next,$base))continue;
                $rel=rawurldecode(substr($next,strlen($base)));
                if(preg_match('~[\\\\:\x00-\x1f]|(?:^|/)\.~',$rel))continue;
                $file=sb_local_path(trailingslashit($uploads['basedir']).$rel);
                if($file&&@filesize($file)&&@wp_getimagesize($file))$values[$k]=$next;
            }
            if($url!==implode('',$values))$tags->set_attribute($attr,implode('',$values));
        }
    }
    return $tags->get_updated_html();
}
add_filter('the_content',static function($html){
    return is_admin()?$html:sb_care_content($html,get_the_ID());
},9);

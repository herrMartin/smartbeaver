<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Only inspect the exact local upload being served. A named thumbnail can
// have a different aspect ratio from the parent attachment or its other sizes.
function sb_dimension_file(string $src): string {
    if($src===''||strlen($src)>4096||str_contains($src,'\\'))return '';
    $uploads=wp_get_upload_dir();
    $base=wp_parse_url($uploads['baseurl']);
    $url=wp_parse_url($src);
    if(!$base||!$url||empty($url['path'])||isset($url['user'])||isset($url['pass']))return '';
    if(isset($url['scheme'])&&!in_array(strtolower($url['scheme']),['https','http'],true))return '';
    if(isset($url['host'])){
        if(strcasecmp($url['host'],$base['host']??'')!==0||($url['port']??null)!==($base['port']??null))return '';
    }elseif(isset($url['scheme'])||!str_starts_with($src,'/')||str_starts_with($src,'//'))return '';
    $prefix=trailingslashit(rawurldecode($base['path']??''));
    $path=rawurldecode($url['path']);
    if(!str_starts_with($path,$prefix)||preg_match('~[\x00-\x1f\\\\:]|/\.{1,2}(?:/|$)~',$path))return '';
    $name=substr($path,strlen($prefix));
    if(!preg_match('/\.(?:jpe?g|gif|png|webp|avif|bmp|ico|svg)$/iD',$name))return '';
    $dir=$uploads['basedir'];
    if(!$dir||wp_is_stream($dir))return '';
    return sb_local_path(trailingslashit($dir).$name,$dir)?:'';
}

function sb_dimension_svg(string $file,int $bytes): array {
    // Reuse SmartBeaver's bounded, no-network XML reader. The media preview's
    // square fallback cannot be used to declare an unknown intrinsic size.
    if(!sb_svg_ready()||$bytes>sb_svg_limit())return [];
    $doc=sb_svg_doc(@file_get_contents($file,false,null,0,sb_svg_limit()+1));
    if(!$doc)return [];
    $root=$doc->documentElement;
    $pixels=static function($raw){
        return preg_match('/^(\d+(?:\.\d+)?)\s*(?:px)?$/iD',trim($raw),$m)?(float)$m[1]:0;
    };
    $w=$pixels($root->getAttribute('width'));
    $h=$pixels($root->getAttribute('height'));
    if(!$w||!$h){
        $box=preg_split('/[\s,]+/',trim($root->getAttribute('viewBox')));
        if(count($box)!==4||count(array_filter($box,'is_numeric'))!==4||$box[2]<=0||$box[3]<=0)return [];
        if($w)$h=$w*$box[3]/$box[2];
        elseif($h)$w=$h*$box[2]/$box[3];
        else [$w,$h]=[$box[2],$box[3]];
    }
    return [(int)round($w),(int)round($h)];
}

function sb_dimension_source(string $src,int $post_id): array {
    static $cache=[];
    $file=sb_dimension_file($src);
    if(!$file)return [];
    $mtime=@filemtime($file);
    $bytes=@filesize($file);
    if(!$mtime||!$bytes)return [];
    $key=$file.'|'.$mtime.'|'.$bytes;
    if(isset($cache[$key]))return $cache[$key];
    if($post_id>0){
        $saved=get_post_meta($post_id,'_smartbeaver_sb_image_dimensions',true);
        $entry=$saved[$src]??null;
        if(is_array($entry)&&($entry[2]??null)===$mtime&&($entry[3]??null)===$bytes
            &&is_int($entry[0]??null)&&is_int($entry[1]??null)&&$entry[0]>0&&$entry[1]>0){
            return $cache[$key]=$entry;
        }
    }
    $size=str_ends_with(strtolower($file),'.svg')?sb_dimension_svg($file,$bytes):wp_getimagesize($file);
    if(empty($size[0])||empty($size[1])||$size[0]<1||$size[1]<1)return $cache[$key]=[];
    return $cache[$key]=[(int)$size[0],(int)$size[1],$mtime,$bytes];
}

// The repair tool calls this directly and stores only the source map. Never
// serialize the modified HTML back into a Gutenberg block's saved markup.
function sb_image_dimensions(string $html,?array &$stats=null,?array &$map=null,int $post_id=0): string {
    $stats=['total'=>0,'missing'=>0,'fixed'=>0,'unresolved'=>0];
    $map=[];
    if(stripos($html,'<img')===false)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    $dimension=static fn($raw)=>is_string($raw)&&ctype_digit(trim($raw))?(int)$raw:0;
    while($tags->next_tag('IMG')){
        ++$stats['total'];
        $width=$dimension($tags->get_attribute('width'));
        $height=$dimension($tags->get_attribute('height'));
        if($width&&$height)continue;
        ++$stats['missing'];
        $src=$tags->get_attribute('src');
        $size=is_string($src)?sb_dimension_source(trim($src),$post_id):[];
        if(!$size){
            ++$stats['unresolved'];
            continue;
        }
        [$w,$h]=$size;
        if(!$width)$tags->set_attribute('width',(string)($height?max(1,round($height*$w/$h)):$w));
        if(!$height)$tags->set_attribute('height',(string)($width?max(1,round($width*$h/$w)):$h));
        $map[trim($src)]=$size;
        ++$stats['fixed'];
    }
    return $stats['fixed']?$tags->get_updated_html():$html;
}

function sb_frontend_dimensions($html){
    if(!is_string($html)||stripos($html,'<img')===false||is_admin()||wp_is_json_request())return $html;
    // A block tree in post content is processed once, after WebP and portfolio filters.
    if(current_filter()==='render_block'&&doing_filter('the_content'))return $html;
    return sb_image_dimensions($html,$stats,$map,(int)get_the_ID());
}
foreach(['the_content','render_block','widget_text_content','post_thumbnail_html'] as $smartbeaver_sb_dimension_hook){
    add_filter($smartbeaver_sb_dimension_hook,__NAMESPACE__.'\\sb_frontend_dimensions',PHP_INT_MAX);
}
unset($smartbeaver_sb_dimension_hook);

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_care_urls($text){
    if(!is_string($text))return [];
    $text=str_replace(['\/','\u002F','&quot;'],['/','/','"'],$text);
    preg_match_all('~(?:https?://|//|/)[^\s<>"\'()\\\\,]{1,2048}?\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?[^\s<>"\'()\\\\,]*)?(?=[\s<>"\'()\\\\,]|$)~i',$text,$hits);
    return array_unique($hits[0]);
}
function sb_care_refs($id,&$plans=[]){
    sb_care_permission($id);
    $p=get_post($id);
    sb_care_guard($p&&$p->post_type!=='attachment'&&$p->post_type!=='revision','protected');
    $row=['id'=>$id,'name'=>wp_strip_all_tags($p->post_title)?:'#'.$id,'type'=>'post','links'=>[],'actions'=>[],'findings'=>[]];
    if($n=sb_folder_gallery_count($p)){
        try{$url=sb_public_page_url($p,true);}
        catch(\Throwable $error){$url='';}
        $row['guest']=['url'=>$url,'count'=>$n];
    }
    $sections=['content'=>$p->post_content,'excerpt'=>$p->post_excerpt];
    sb_link_names($p->post_content,$names,false);
    if($names['fixed']||$names['manual'])$row['names']=$names;
    $ids=[(int)get_post_thumbnail_id($id)];
    $gallery=get_post_meta($id,'_product_image_gallery',true);
    if(is_string($gallery))$ids=array_merge($ids,array_map('intval',explode(',',$gallery)));
    foreach(array_unique(array_filter($ids)) as $media)if(get_post_type($media)!=='attachment')$row['links'][]=['field'=>'ID','url'=>'#'.$media,'reason'=>'missing'];
    // A keyless read returns the raw, already-primed meta strings. Avoid
    // unserializing builder fields or running a second query per post.
    $count=0;
    foreach(get_post_meta($id) as $key=>$values){
        if(in_array($key,['_smartbeaver_sb_care_links','_sb_care_links','_edit_lock','_edit_last'],true))continue;
        foreach($values as $text){
            if(!is_string($text)||!preg_match('/uploads|http|image/i',$text))continue;
            if($count>=100){$row['findings'][]='partial';break 2;}
            $sections[$key.' '.$count++]=$text;
        }
    }
    $base=trailingslashit(wp_get_upload_dir()['baseurl']);
    $folder=wp_parse_url($base,PHP_URL_PATH);$host=wp_parse_url($base,PHP_URL_HOST);
    $map=[];$existing=get_post_meta($id,'_smartbeaver_sb_care_links',true);
    $tags=new \WP_HTML_Tag_Processor($p->post_content);$safe=[];
    while($tags->next_tag()){
        if(!in_array($tags->get_tag(),['IMG','SOURCE'],true))continue;
        foreach(['src','data-src','data-lazy-src','srcset','data-srcset','data-lazy-srcset'] as $attr){
            $s=$tags->get_attribute($attr);
            if(is_string($s))foreach(preg_split('/[\s,]+/',$s) as $v)$safe[$v]=true;
        }
    }
    $seen=[];
    foreach($sections as $field=>$text){
        if(!is_string($text))continue;
        if(strlen($text)>2097152){$row['findings'][]='partial';$text=substr($text,0,2097152);}
        foreach(sb_care_urls($text) as $url){
            if(isset($seen[$url]))continue;
            $seen[$url]=true;
            if(count($seen)>500){$row['findings'][]='partial';break 2;}
            $path=wp_parse_url($url,PHP_URL_PATH);
            if(!is_string($path)||!$folder||!str_starts_with($path,$folder))continue;
            $domain=wp_parse_url($url,PHP_URL_HOST);
            $rel=substr($path,strlen($folder));
            $local=sb_care_candidate($rel);
            $valid=$local&&sb_care_picture(sb_care_local($local));
            if(str_ends_with(strtolower($path),'.svg'))continue;
            $old=$domain&&strcasecmp($domain,$host)!==0;
            $http=str_starts_with($url,'http://')&&str_starts_with($base,'https://');
            if(!$old&&!$http&&$valid&&rawurldecode($rel)===$local)continue;
            $next=$valid?$base.implode('/',array_map('rawurlencode',explode('/',$local))):'';
            if($next&&is_array($existing)&&($existing[$url]??null)===$next)continue;
            $can=$next&&$field==='content'&&isset($safe[$url])&&!str_contains($url,'?')&&!metadata_exists('post',$id,'_smartbeaver_sb_care_links');
            if($can)$map[$url]=$next;
            $row['links'][]=['field'=>$field,'url'=>strtok($url,'?'),'reason'=>$old?'domain':($http?'http':($valid?'path':'missing')),'target'=>$can?$next:''];
        }
    }
    if($map)sb_care_offer($row,$plans,'links',['map'=>$map,'stamp'=>hash('sha256',$p->post_content)]);
    return $row;
}

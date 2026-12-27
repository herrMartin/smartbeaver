<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// These names describe the link's purpose, not the image throughout the media library.
function sb_link_text($value){
    if(!is_string($value))return '';
    return trim(preg_replace('/[\s\x{00a0}\x{200b}\x{feff}]+/u',' ',html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
}
function sb_link_auto(){
    return get_option('smartbeaver_sb_auto_link_names','1')==='1';
}
function sb_link_destination($url){
    if(!is_string($url)||strlen($url)>2048)return '';
    $url=trim($url);
    if($url===''||$url[0]==='#'||preg_match('~[\x00-\x20\\\\]~',$url))return '';
    $home=wp_parse_url(home_url('/'));$parts=wp_parse_url($url);
    if(!$home||!$parts||isset($parts['user'])||isset($parts['pass']))return '';
    if(isset($parts['host'])){
        if(!in_array(strtolower($parts['scheme']??'https'),['http','https'],true)
            ||strcasecmp($home['host'],$parts['host'])!==0||($parts['port']??null)!==($home['port']??null))return '';
    }elseif(isset($parts['scheme'])||!str_starts_with($url,'/')||str_starts_with($url,'//'))return '';
    $path=$parts['path']??'/';$base=trailingslashit($home['path']??'/');
    if(!str_starts_with(trailingslashit($path),$base)||preg_match('~[\x00-\x1f\\\\]|/\.\.?(?:/|$)~',rawurldecode($path)))return '';
    $relative=ltrim(substr($path,strlen($base)),'/');
    if(preg_match('~^(?:wp-admin|wp-json|wp-content|wp-includes|wp-login\.php)(?:/|$)~i',$relative))return '';
    $query=[];wp_parse_str($parts['query']??'',$query);
    $id=0;
    foreach(['page_id','p'] as $field){
        if(!isset($query[$field]))continue;
        if(!is_string($query[$field])||!ctype_digit($query[$field])||$id)return '';
        $id=(int)$query[$field];
    }
    foreach(array_keys($query) as $key){
        if(!in_array($key,['p','page_id','fbclid','gclid'],true)&&!str_starts_with((string)$key,'utm_'))return '';
    }
    if($id&&$relative!==''&&$relative!=='index.php')return '';
    if(!$id&&!$relative){
        $id=get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
        if(!$id)return sb_link_text(wp_strip_all_tags((string)get_bloginfo('name')));
    }
    if(!$id){
        // Resolve inside WordPress, without fetching a destination page or contacting third parties.
        $id=url_to_postid(home_url('/'.$relative));
        if(!$id)return '';
        $canonical=wp_parse_url(get_permalink($id),PHP_URL_PATH);
        if(!is_string($canonical)||untrailingslashit(rawurldecode($canonical))!==untrailingslashit(rawurldecode($path)))return '';
    }
    $target=get_post($id);
    if(!$target||$target->post_status!=='publish'||$target->post_password!==''||!is_post_type_viewable($target->post_type)
        ||$target->post_type==='attachment')return '';
    return sb_link_text(wp_strip_all_tags($target->post_title));
}
function sb_link_attribute($tags,$name){
    return sb_link_text($tags->get_attribute($name));
}
function sb_link_hidden($tags){
    return $tags->get_attribute('hidden')!==null||strtolower(sb_link_attribute($tags,'aria-hidden'))==='true'
        ||preg_match('/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*hidden)\s*(?:!important)?\s*(?:;|$)/i',sb_link_attribute($tags,'style'));
}
function sb_link_names($html,&$stats=null,$apply=true){
    $stats=['fixed'=>0,'manual'=>0,'examples'=>[]];
    if(!is_string($html)||!preg_match('~<(?:a|button|input|area)\b|role\s*=\s*["\']?(?:button|link)~i',$html))return $html;
    $enabled=sb_link_auto();$changes=[];$cache=[];
    $tags=new \WP_HTML_Tag_Processor($html);$number=0;$control=null;$skip='';
    $finish=static function($c)use(&$stats,&$changes,&$cache,$enabled){
        if($c['named'])return;
        $url=$c['url'];$title='';
        if($enabled&&$url!==''){
            if(!isset($cache[$url])){
                try{$cache[$url]=sb_link_destination($url);}catch(\Throwable $e){$cache[$url]='';}
            }
            $title=$cache[$url];
        }
        if($title!==''){
            if(!empty($c['photo'])&&$c['images']===1)$changes[$c['photo']]=['alt',$title];
            else $changes[$c['n']]=[$c['attr'],$title];
            $stats['fixed']++;
        }else $stats['manual']++;
        if(count($stats['examples'])<8){
            $path=wp_parse_url($url,PHP_URL_PATH);
            $stats['examples'][]=['tag'=>$c['tag'],'path'=>is_string($path)&&str_starts_with($path,'/')?substr($path,0,180):'','title'=>$title];
        }
    };
    // Two linear passes keep changes local to the opening tag, even on long lists of overlay links.
    while($tags->next_token()){
        if($tags->get_token_type()==='#text'){
            if($control&&!$skip&&sb_link_text($tags->get_modifiable_text())!=='')$control['named']=true;
            continue;
        }
        $tag=$tags->get_tag();
        if(!$tag)continue;
        if($tags->is_tag_closer()){
            if($skip===$tag)$skip='';
            if($control&&$control['tag']===$tag){$finish($control);$control=null;$skip='';}
            continue;
        }
        $number++;
        if($control){
            if($skip!=='')continue;
            if(sb_link_hidden($tags)){
                if(!in_array($tag,['BR','IMG','HR','INPUT','WBR','SOURCE','AREA','PATH','USE'],true)&&!$tags->has_self_closing_flag())$skip=$tag;
                continue;
            }
            if($tag==='IMG'){
                $control['images']++;
                if($tags->get_attribute('alt')===null&&!in_array($tags->get_attribute('role'),['presentation','none'],true))$control['photo']=$number;
            }
            if(($tag==='IMG'&&sb_link_attribute($tags,'alt')!=='')||($tag==='TITLE'&&sb_link_text($tags->get_modifiable_text())!=='')
                ||sb_link_attribute($tags,'aria-label')!==''||sb_link_attribute($tags,'aria-labelledby')!==''||sb_link_attribute($tags,'title')!=='')$control['named']=true;
            continue;
        }
        $role=$tags->get_attribute('role');
        $input=$tag==='INPUT'&&strtolower(sb_link_attribute($tags,'type'))==='image';
        $isLink=($tag==='A'||$tag==='AREA')&&$tags->get_attribute('href')!==null;
        if(!$isLink&&!$input&&$tag!=='BUTTON'&&!in_array($role,['button','link'],true))continue;
        if(sb_link_hidden($tags)||in_array($role,['none','presentation'],true))continue;
        $alt=$input||$tag==='AREA';
        $named=sb_link_attribute($tags,'aria-label')!==''||sb_link_attribute($tags,'aria-labelledby')!==''||sb_link_attribute($tags,'title')!==''
            ||($alt&&sb_link_attribute($tags,'alt')!=='');
        $url='';
        foreach(['href','data-href','data-url','data-link','formaction'] as $attr){
            $value=$tags->get_attribute($attr);
            if(is_string($value)&&trim($value)!==''){$url=trim($value);break;}
        }
        $control=['tag'=>$tag,'n'=>$number,'named'=>$named,'url'=>$url,'attr'=>$alt?'alt':'aria-label','images'=>0];
        if($alt){$finish($control);$control=null;}
    }
    if(!$apply||!$changes)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);$number=0;
    while($tags->next_tag()){
        $number++;
        if(isset($changes[$number]))$tags->set_attribute(...$changes[$number]);
    }
    return $tags->get_updated_html();
}
function sb_link_output($html){
    static $running=false;
    if($running||!is_string($html)||is_admin()||wp_is_json_request()||is_feed()||!sb_link_auto())return $html;
    if(current_filter()==='render_block'&&doing_filter('the_content'))return $html;
    $running=true;
    try{return sb_link_names($html);}
    catch(\Throwable $e){return $html;}
    finally{$running=false;}
}
foreach(['the_content','render_block','widget_text_content','wp_nav_menu_items','wp_template_enhancement_output_buffer'] as $smartbeaver_sb_link_hook)
    add_filter($smartbeaver_sb_link_hook,__NAMESPACE__.'\\sb_link_output',PHP_INT_MAX);
unset($smartbeaver_sb_link_hook);

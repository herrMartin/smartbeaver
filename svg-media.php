<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_SVG_OPTION='smartbeaver_svg_v1';
const SB_SVG_DEFAULTS=['access'=>'off','preview'=>1,'kb'=>512];
function sb_svg_settings(){
    $saved=get_option(SB_SVG_OPTION,sb_existing_defaults()?['access'=>'uploaders']+SB_SVG_DEFAULTS:SB_SVG_DEFAULTS);
    // Incomplete legacy settings must never grant a new upload permission.
    return (is_array($saved)?$saved:[])+['access'=>'off','preview'=>0,'kb'=>512];
}
function sb_svg_ready(){
    return class_exists('DOMDocument')&&class_exists('DOMXPath')&&extension_loaded('libxml')&&is_file(__DIR__.'/svg-lib/Sanitizer.php');
}
function sb_svg_allowed($user=null){
    $user=$user?:wp_get_current_user();
    $access=sb_svg_settings()['access'];
    if(!sb_svg_ready()||!user_can($user,'upload_files'))return false;
    if(is_multisite()&&!in_array('svg',explode(' ',get_site_option('upload_filetypes','')),true))return false;
    return $access==='uploaders'||($access==='admin'&&user_can($user,'manage_options'));
}
function sb_svg_limit(){
    return min(2048,max(32,(int)sb_svg_settings()['kb']))*1024;
}
function sb_svg_doc($xml){
    if(!is_string($xml)||$xml===''||strlen($xml)>sb_svg_limit()||!preg_match('//u',$xml)||
        preg_match('/\x00|<!DOCTYPE|<!ENTITY|<\?(?!xml\s)|<\?xml[^>]*encoding\s*=\s*["\'](?!utf-8["\'])/i',$xml))return false;
    $dom=new \DOMDocument();
    if(!@$dom->loadXML($xml,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)||$dom->doctype)return false;
    $root=$dom->documentElement;
    if(!$root||$root->nodeName!=='svg'||$root->namespaceURI!=='http://www.w3.org/2000/svg'||$dom->getElementsByTagName('*')->length>5000)return false;
    return $dom;
}
function sb_svg_sanitize($xml){
    if(!sb_svg_ready())return false;
    try{
        if(!sb_svg_doc($xml))return false;
        foreach(['data/AttributeInterface','data/TagInterface','data/AllowedAttributes','data/AllowedTags','data/XPath',
                 'ElementReference/Resolver','ElementReference/Subject','ElementReference/Usage','Exceptions/NestingException',
                 'Exceptions/RegexException','Helper','Sanitizer'] as $name)require_once __DIR__.'/svg-lib/'.$name.'.php';
        $san=new \PortfolioStudio\SVGVendor\svgSanitize\Sanitizer();
        $san->removeRemoteReferences(true);
        $san->setAllowHugeFiles(false);
        $dom=sb_svg_doc($san->sanitize($xml));
        if(!$dom)return false;
        // Static artwork only. No inline embedding, CSS blocks, animation or linked resources.
        $allowed=explode(' ','svg title desc g defs path rect circle ellipse line polyline polygon text tspan linearGradient radialGradient stop clipPath mask pattern');
        $graphics=false;
        foreach($dom->getElementsByTagName('*') as $node){
            if($node->namespaceURI!=='http://www.w3.org/2000/svg'||!in_array($node->nodeName,$allowed,true))return false;
            if(in_array($node->nodeName,['path','rect','circle','ellipse','line','polyline','polygon','text'],true))$graphics=true;
            foreach($node->attributes as $attr){
                if(preg_match('/^(on|style$|href$|src$|base$)/i',$attr->localName)||$attr->namespaceURI!==null)return false;
                $value=$attr->value;
                if(strpbrk($value,"\\@")!==false||str_contains($value,'/*')||preg_match('/(?:javascript|data|https?|file)\s*:|\/\//i',$value))return false;
                if(preg_match('/url\s*\(/i',$value)&&!preg_match('/^url\(#[a-zA-Z0-9_.:-]+\)$/D',$value))return false;
            }
        }
        $out=$dom->saveXML($dom->documentElement);
        return $graphics&&$out&&strlen($out)<=sb_svg_limit()?$out:false;
    }catch(\Throwable $error){return false;}
}
function sb_svg_verified($path,$set=false){
    static $files=[];
    if($set)$files[$path]=hash_file('sha256',$path);
    return isset($files[$path])&&is_file($path)&&$files[$path]===hash_file('sha256',$path);
}
function sb_svg_filter($file){
    if(!empty($file['error'])||sb_svg_settings()['access']==='off')return $file;
    $ext=strtolower(pathinfo(sanitize_file_name($file['name']??''),PATHINFO_EXTENSION));
    if(!in_array($ext,['svg','svgz'],true)&&($file['type']??'')!=='image/svg+xml')return $file;
    $path=$file['tmp_name']??'';
    $file['error']=__('SmartBeaver: SVG rejected. Use static UTF-8 SVG without CSS or linked content and check upload permissions and size.','smartbeaver');
    if($ext!=='svg'||!sb_svg_allowed()||!is_file($path)||is_link($path)||filesize($path)>sb_svg_limit())return $file;
    if(current_filter()==='wp_handle_upload_prefilter'&&!is_uploaded_file($path))return $file;
    $clean=sb_svg_sanitize(file_get_contents($path,false,null,0,sb_svg_limit()+1));
    if(!$clean||file_put_contents($path,$clean,LOCK_EX)!==strlen($clean))return $file;
    clearstatcache(true,$path);
    if(!sb_svg_verified($path,true))return $file;
    $file['type']='image/svg+xml';
    $file['size']=strlen($clean);
    $file['error']=0;
    return $file;
}
add_filter('wp_handle_upload_prefilter',__NAMESPACE__.'\\sb_svg_filter',PHP_INT_MAX);
add_filter('wp_handle_sideload_prefilter',__NAMESPACE__.'\\sb_svg_filter',PHP_INT_MAX);
add_filter('upload_mimes',static function($types,$user=null){
    if(sb_svg_settings()['access']==='off')return $types;
    unset($types['svgz'],$types['svg']);
    if(sb_svg_allowed($user))$types['svg']='image/svg+xml';
    return $types;
},PHP_INT_MAX,2);
add_filter('wp_check_filetype_and_ext',static function($result,$path,$name,$mimes){
    if(sb_svg_settings()['access']==='off'||strtolower(pathinfo($name,PATHINFO_EXTENSION))!=='svg')return $result;
    if(sb_svg_allowed()&&sb_svg_verified($path)&&(!$mimes||wp_check_filetype($name,$mimes)['type']==='image/svg+xml')){
        return ['ext'=>'svg','type'=>'image/svg+xml','proper_filename'=>false];
    }
    return ['ext'=>false,'type'=>false,'proper_filename'=>false];
},PHP_INT_MAX,4);

function sb_svg_preview($id){
    return !empty(sb_svg_settings()['preview'])&&get_post_mime_type($id)==='image/svg+xml';
}
function sb_svg_dimensions($id){
    $fallback=[512,512];
    $file=sb_local_path(get_attached_file($id,true));
    if(!$file||!sb_svg_ready()||filesize($file)>sb_svg_limit())return $fallback;
    $dom=sb_svg_doc(file_get_contents($file,false,null,0,sb_svg_limit()+1));
    if(!$dom)return $fallback;
    $root=$dom->documentElement;
    $box=preg_split('/[\s,]+/',trim($root->getAttribute('viewBox')));
    $w=$root->getAttribute('width');$h=$root->getAttribute('height');
    if(!is_numeric($w)||!is_numeric($h))[$w,$h]=[$box[2]??0,$box[3]??0];
    return is_numeric($w)&&is_numeric($h)&&$w>=1&&$h>=1&&$w<=50000&&$h<=50000?[(int)$w,(int)$h]:$fallback;
}
add_filter('wp_prepare_attachment_for_js',static function($response,$attachment){
    if(!$response||!sb_svg_preview($attachment->ID))return $response;
    [$w,$h]=sb_svg_dimensions($attachment->ID);
    $response['type']='image';
    $response['icon']=$response['url'];
    $response['width']=$w;$response['height']=$h;
    $response['orientation']=$w>$h?'landscape':'portrait';
    $full=['url'=>$response['url'],'width'=>$w,'height'=>$h,'orientation'=>$response['orientation']];
    $response['sizes']=['full'=>$full,'thumbnail'=>$full];
    return $response;
},20,2);
add_filter('wp_get_attachment_image_src',static function($image,$id,$size){
    if(!is_admin()||!sb_svg_preview($id))return $image;
    $url=wp_get_attachment_url($id);
    if(!$url)return $image;
    [$w,$h]=sb_svg_dimensions($id);
    if(is_array($size))[$w,$h]=wp_constrain_dimensions($w,$h,(int)($size[0]??0),(int)($size[1]??0));
    return [$url,$w,$h,false];
},20,3);
add_filter('wp_mime_type_icon',static function($icon,$mime,$id=0){
    if(!is_admin()||!$id||!sb_svg_preview($id))return $icon;
    return wp_get_attachment_url($id)?:$icon;
},20,3);

if(is_admin()){
    add_action('admin_init',static function(){
        register_setting(SB_SVG_OPTION,SB_SVG_OPTION,['type'=>'array','default'=>SB_SVG_DEFAULTS,'sanitize_callback'=>static function($v){
            $access=$v['access']??'off';
            return ['access'=>in_array($access,['off','admin','uploaders'],true)?$access:'off',
                'preview'=>empty($v['preview'])?0:1,'kb'=>min(2048,max(32,(int)($v['kb']??512)))];
        }]);
    });
    add_action('admin_menu',static function(){
        add_options_page('SmartBeaver · SVG','SmartBeaver · SVG','manage_options','smartbeaver-svg',__NAMESPACE__.'\\sb_svg_panel');
    });
    function sb_svg_link(){
        if(current_user_can('manage_options'))echo '<p><a class="button" href="'.esc_url(admin_url('options-general.php?page=smartbeaver-svg')).'">'.esc_html(sb_i('SVG-Upload und Vorschau','SVG uploads and previews',__('SVG uploads and previews','smartbeaver'))).'</a></p>';
    }
    function sb_svg_panel(){
        if(!current_user_can('manage_options'))return;
        $o=sb_svg_settings();
        echo '<div class="wrap"><h1>SmartBeaver · SVG</h1>';
        echo '<p>'.esc_html(sb_i('Statische SVGs über Medien → Mediendatei hinzufügen hochladen. Die Bereinigung ist immer aktiv, wenn SmartBeaver SVG-Uploads erlaubt.','Upload static SVGs in Media → Add New. Sanitizing is always required when SmartBeaver enables SVG uploads.',__('Upload static SVGs in Media → Add New. Sanitizing is always required when SmartBeaver enables SVG uploads.','smartbeaver'))).'</p>';
        if(!sb_svg_ready())echo '<p role="alert">'.esc_html(sb_i('SVG-Upload gesperrt. DOM und libxml prüfen.','SVG uploads blocked. Check DOM and libxml.',__('SVG uploads blocked. Check DOM and libxml.','smartbeaver'))).'</p>';
        echo '<form method="post" action="options.php">';
        settings_fields(SB_SVG_OPTION);
        echo '<h2><label for="sb-svg-role">'.esc_html(sb_i('SVG-Uploads','SVG uploads',__('SVG uploads','smartbeaver'))).'</label></h2><select id="sb-svg-role" name="smartbeaver_svg_v1[access]">';
        foreach(['off'=>sb_i('Durch SmartBeaver deaktiviert','Disabled in SmartBeaver',__('Disabled in SmartBeaver','smartbeaver')),'admin'=>sb_i('Nur Administratoren','Administrators only',__('Administrators only','smartbeaver')),'uploaders'=>sb_i('Alle mit Upload-Recht','All users with upload permission',__('All users with upload permission','smartbeaver'))] as $value=>$label){
            echo '<option value="'.esc_attr($value).'" '.selected($o['access'],$value,false).'>'.esc_html($label).'</option>';
        }
        echo '</select><p><label>'.esc_html(sb_i('Maximale Dateigröße in KiB','Maximum size in KiB',__('Maximum size in KiB','smartbeaver'))).' <input type="number" min="32" max="2048" required name="smartbeaver_svg_v1[kb]" value="'.(int)$o['kb'].'"></label></p>';
        echo '<p>'.esc_html(sb_i('Nur UTF-8. CSS, externe Dateien, Animationen, SVGZ und komplexe Dokumente können abgewiesen werden. Bestehende Dateien werden nicht nachträglich bereinigt.','UTF-8 only. CSS, linked assets, animation, SVGZ and complex files may be rejected. Existing files are not retroactively sanitized.',__('UTF-8 only. CSS, linked assets, animation, SVGZ and complex files may be rejected. Existing files are not retroactively sanitized.','smartbeaver'))).'</p>';
        echo '<h2>'.esc_html(sb_i('Mediathek','Media library',__('Media library','smartbeaver'))).'</h2><label><input type="checkbox" name="smartbeaver_svg_v1[preview]" value="1" '.checked(1,$o['preview'],false).'> '.esc_html(sb_i('SVG-Vorschau in der Mediathek anzeigen','Show SVG previews in the media library',__('Show SVG previews in the media library','smartbeaver'))).'</label>';
        submit_button();
        echo '</form><a href="'.esc_url(admin_url('media-new.php')).'">'.esc_html(sb_i('Mediendatei hinzufügen','Add media file',__('Add media file','smartbeaver'))).'</a></div>';
    }
}

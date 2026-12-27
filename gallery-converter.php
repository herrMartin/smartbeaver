<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

// Compare only same-site upload paths. A basename match alone is insufficient.
function sb_gc_path($url): string {
    if(!is_string($url)||$url==='')return '';
    $url=sb_webp_links($url);
    $base=wp_get_upload_dir()['baseurl'];
    $host=wp_parse_url($url,PHP_URL_HOST);
    if($host&&$host!==wp_parse_url($base,PHP_URL_HOST))return '';
    if(!in_array(wp_parse_url($url,PHP_URL_SCHEME),[null,'http','https'],true))return '';
    $path=rawurldecode((string)wp_parse_url($url,PHP_URL_PATH));
    $root=trailingslashit((string)wp_parse_url($base,PHP_URL_PATH));
    if(!str_starts_with($path,$root)||str_contains($path,'..'))return '';
    return substr($path,strlen($root));
}
function sb_gc_media_path(int $id,string $path): bool {
    if($path==='')return false;
    $full=get_post_meta($id,'_wp_attached_file',true);
    if(!$full||dirname($path)!==dirname($full))return false;
    $meta=wp_get_attachment_metadata($id);
    $files=array_merge([wp_basename($full),$meta['original_image']??''],array_column($meta['sizes']??[],'file'));
    $file=wp_basename($path);
    return in_array($file,$files,true)||in_array(preg_replace('/\.(jpe?g|png)$/i','.webp',$file),$files,true);
}
function sb_gc_match_url($src): int {
    $path=sb_gc_path($src);
    if($path==='')return 0;
    $variants=[]; $found=[];
    foreach(array_unique([$path,preg_replace('/-\d+x\d+(?=\.[^.]+$)/','',$path)]) as $candidate){
        foreach(array_unique([$candidate,preg_replace('/\.(jpe?g|png)$/i','.webp',$candidate)]) as $file){
            $variants[]=$file;
        }
    }
    foreach(sb_media_path_rows($variants,true) as $row){
        $id=(int)$row['post_id'];
        if(sb_gc_media_path($id,$path))$found[$id]=$id;
        if(count($found)>1)return 0;
    }
    return count($found)===1?(int)reset($found):0;
}
function sb_gc_text(array &$texts,int $id,string $html): bool {
    $tag=new \WP_HTML_Tag_Processor($html);
    if(!$tag->next_tag('img'))return false;
    $alt=$tag->get_attribute('alt');
    if(is_string($alt))$texts[$id]['alt']=$alt;
    if($tag->next_tag('img'))return false;
    if(preg_match('~<figcaption\b[^>]*>(.*?)</figcaption>~is',$html,$m)){
        $texts[$id]['caption']=html_entity_decode(wp_strip_all_tags($m[1]),ENT_QUOTES|ENT_HTML5,'UTF-8');
    }
    $links=new \WP_HTML_Tag_Processor($html);
    while($links->next_tag('a')){
        $href=$links->get_attribute('href');
        if(!is_string($href)||($href!==get_attachment_link($id)&&$href!==wp_get_attachment_url($id)&&!sb_gc_media_path($id,sb_gc_path($href))))return false;
    }
    return true;
}

function sb_gc_dynamic(int $post_id,array $source): array {
    if($post_id<=0||($source['source']??'')!=='core/attached-media'||!function_exists('block_core_gallery_resolve_dynamic_source'))return [];
    $args=$source['args']??[];
    if(!is_array($args)||array_diff(array_keys($args),['orderBy','order'])||
        !in_array($args['orderBy']??'date',['date','title'],true)||
        !is_string($args['order']??'desc')||!in_array(strtolower($args['order']??'desc'),['asc','desc'],true))return [];
    return block_core_gallery_resolve_dynamic_source($source,(object)['context'=>['postId'=>$post_id]]);
}
function sb_gc_attrs(array $block,int $post_id=0): array {
    $a=$block['attrs']??[];
    $ids=[]; $texts=[];
    if($block['blockName']==='core/gallery'){
        if(!empty($a['lock'])||!empty($a['anchor'])||!empty($a['metadata']['bindings']))return [];
        $children=$block['innerBlocks'];
        if(isset($a['dynamicContent'])){
            if($children||trim($block['innerHTML'])!==''||!is_array($a['dynamicContent']))return [];
            $ids=sb_gc_dynamic($post_id,$a['dynamicContent']);
            if(!$ids)return [];
        }elseif(!$children){
            $ids=$a['ids']??[];
            if(!is_array($ids)||array_filter($ids,static fn($id)=>!is_int($id)||$id<1))return [];
            $html=$block['innerHTML'];
            if(trim($html)!==''){
                preg_match_all('~<li\b[^>]*>(.*?)</li>~is',$html,$parts);
                if(!$parts[1]||count($parts[1])!==substr_count(strtolower($html),'<img')||
                    count($parts[1])!==count($ids)||preg_match('/<figcaption\b[^>]*blocks-gallery-caption/i',$html))return [];
                foreach($parts[1] as $i=>$fragment){
                    $id=$ids[$i];$tag=new \WP_HTML_Tag_Processor($fragment);
                    if(!$tag->next_tag('img'))return [];
                    $media=$tag->get_attribute('data-id');
                    if($media!==null?(int)$media!==$id:!sb_gc_media_path($id,sb_gc_path($tag->get_attribute('src'))))return [];
                    if(!sb_gc_text($texts,$id,$fragment))return [];
                }
            }
        }else{
            if(preg_match('/<figcaption\b/i',$block['innerHTML']))return [];
            foreach($children as $child){
                if($child['blockName']!=='core/image'||$child['innerBlocks']||!empty($child['attrs']['lock'])||!empty($child['attrs']['metadata']['bindings']))return [];
                $html=$child['innerHTML'];
                $id=$child['attrs']['id']??0;
                if(!$id){
                    $tag=new \WP_HTML_Tag_Processor($html);
                    if(!$tag->next_tag('img'))return [];
                    $id=sb_gc_match_url($tag->get_attribute('src'));
                }
                if(!is_int($id)||$id<1||!sb_gc_text($texts,$id,$html))return [];
                $ids[]=$id;
            }
        }
    }elseif(in_array($block['blockName'],['core/shortcode',null],true)){
        $sc=trim($block['innerHTML']);
        if(!preg_match('/^\[gallery\s+([^\[\]]+?)\s*\/?\]$/iD',$sc,$m))return [];
        $args=shortcode_parse_atts($m[1]);
        if(!is_array($args)||!in_array($args['link']??'file',['file','none'],true)||array_diff(array_keys($args),['ids','size','columns','link','orderby'])||
            !in_array($args['orderby']??'post__in',['post__in'],true)||
            !preg_match('/^\d+(?:\s*,\s*\d+)*$/D',$args['ids']??''))return [];
        $ids=array_map('intval',explode(',',$args['ids']));
    }
    if(!$ids||count($ids)!==count(array_unique($ids)))return [];
    foreach($ids as $id){
        if(!is_int($id)||$id<1||!current_user_can('read_post',$id)||!sb_pair_image_available($id))return [];
    }
    $attrs=['photoLayout'=>'clean','source'=>'local','ids'=>array_values($ids)];
    if(isset($a['dynamicContent'])){
        $attrs['source']='attached';
        $attrs['attachedOrderBy']=$a['dynamicContent']['args']['orderBy']??'date';
        $attrs['attachedOrder']=strtolower($a['dynamicContent']['args']['order']??'desc');
    }
    if($texts)$attrs['galleryText']=$texts;
    if(in_array($a['align']??'',['wide','full'],true))$attrs['align']=$a['align'];
    return $attrs;
}

// Preserve the exact bytes outside matched blocks, including third-party blocks.
function sb_gc_plan(string $content,int $post_id=0): array {
    $count=0; $photos=0; $skip=0;
    $allowed=[];
    $walk=static function($blocks)use(&$walk,&$allowed){
        foreach($blocks as $b){
            if(in_array($b['blockName'],['core/gallery','core/shortcode'],true)){
                $allowed[]=serialize_block($b);
            }elseif($b['innerBlocks']&&empty($b['attrs']['lock'])&&!in_array($b['blockName'],['core/code','core/html','core/template-part','core/block','core/query','core/post-template'],true))$walk($b['innerBlocks']);
        }
    };
    $walk(parse_blocks($content));
    $convert=static function($match)use(&$count,&$photos,&$skip,$allowed,$post_id){
        $raw=$match[0];$blocks=parse_blocks($raw);
        if(count($blocks)!==1)return $raw;
        $block=$blocks[0];
        if($block['blockName']!==null&&!in_array(serialize_block($block),$allowed,true)){$skip++;return $raw;}
        if($block['blockName']!=='core/gallery'&&!preg_match('/^\s*\[gallery\b/i',$block['innerHTML']))return $raw;
        $attrs=sb_gc_attrs($block,$post_id);
        if(!$attrs){$skip++;return $raw;}
        $count++;$photos+=count($attrs['ids']);
        return get_comment_delimited_block_content(SB_LAYOUT_BLOCK,$attrs,'');
    };
    if(has_blocks($content)){
        $new=preg_replace_callback('~<!--\s+wp:(gallery|shortcode)\s+(?:\{.*?\}\s+)?(?:/-->|-->.*?<!--\s+/wp:\1\s+-->)~s',$convert,$content);
    }else{
        $new=preg_replace_callback('~^[ \t]*\[gallery\b[^\[\]\r\n]*\][ \t]*(?=\r?$)~mi',$convert,$content);
    }
    if(!is_string($new)||!$count)return [$content,0,0,$skip];
    // Do not partly replace a post: the site-specific layout adapters apply per post.
    if($skip||str_contains($new,'<!-- wp:gallery ')||str_contains($new,'[gallery '))return [$content,0,0,$skip+$count];
    return [$new,$count,$photos,$skip];
}

function sb_gc_links(): array {
    $home=home_url('/');
    $res=wp_safe_remote_get($home,['timeout'=>12,'redirection'=>0,'cookies'=>[]]);
    if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200)return [];
    $urls=[$home];$tags=new \WP_HTML_Tag_Processor(wp_remote_retrieve_body($res));
    while($tags->next_tag('a')){
        $href=$tags->get_attribute('href');
        if(is_string($href)&&$href!==''&&$href[0]!=='#')$urls[]=\WP_Http::make_absolute_url($href,$home);
    }
    foreach(array_unique(array_filter(get_nav_menu_locations())) as $menu){
        foreach(wp_get_nav_menu_items($menu)?:[] as $item)$urls[]=$item->url;
    }
    $out=[];
    foreach(array_unique($urls) as $url){
        if(wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url($home,PHP_URL_HOST))continue;
        $out[]=untrailingslashit(strtok($url,'#'));
    }
    return array_values(array_unique($out));
}
function sb_gc_hash(string $content): string {return hash('sha256',$content);}
function sb_gc_fail(string $message){wp_send_json_error($message,400);}
function sb_gc_public($p): bool {
    return $p&&in_array($p->post_type,['post','page'],true)&&$p->post_status==='publish'&&$p->post_password===''&&current_user_can('edit_post',$p->ID);
}
function sb_gc_write(int $id,string $expected,bool $undo): string {
    $p=get_post($id);
    if(!sb_gc_public($p)||!current_user_can('manage_options')||!current_user_can('unfiltered_html'))return 'Keine Berechtigung oder nicht öffentlich.';
    if(wp_check_post_lock($id))return 'Wird gerade bearbeitet.';
    $old=$p->post_content;
    if(!hash_equals(sb_gc_hash($old),$expected))return 'Inhalt geändert. Bitte neu prüfen.';
    $key='_smartbeaver_sb_gallery_previous';
    $backup=get_post_meta($id,$key,true);
    if($undo){
        if(!is_array($backup)||!isset($backup['content'])||($backup['after']??'')!==$expected)return 'Keine passende Sicherung.';
        $new=$backup['content'];
    }else{
        [$new,$count]=sb_gc_plan($old,$id);
        if(!$count)return 'Keine geeignete Galerie.';
        if($backup)return 'Es besteht bereits eine Sicherung. Bitte einzeln im Editor bearbeiten.';
        $copy=['content'=>$old,'after'=>sb_gc_hash($new)];
        if(!add_post_meta($id,$key,wp_slash($copy),true))return 'Sicherung fehlgeschlagen.';
    }
    $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
    $actual=get_post_field('post_content',$id,'raw');
    if(is_wp_error($result)||!$result||$actual!==$new){
        if(!$undo&&$actual===$old)delete_post_meta($id,$key);
        return 'Speicherung nicht bestätigt. Bitte Beitrag und Revisionen prüfen.';
    }
    if($undo)delete_post_meta($id,$key);
    return '';
}
add_action('wp_ajax_smartbeaver_sb_gallery_convert',static function(){
    check_ajax_referer('smartbeaver_sb_gallery_convert','nonce');
    $mode=sb_post_text($_POST,'mode');$id=absint(sb_post_text($_POST,'id'));
    if($mode==='editor'){
        $p=get_post($id);
        if(!$p||!in_array($p->post_type,['post','page'],true)||!current_user_can('edit_post',$id))sb_gc_fail('Keine Berechtigung.');
        $raw=isset($_POST['block'])&&is_string($_POST['block'])?(filter_var(wp_unslash($_POST['block']),FILTER_CALLBACK,['options'=>__NAMESPACE__.'\\sb_transport_text'])?:''):'';
        if(strlen($raw)>1000000||wp_check_invalid_utf8($raw)!==$raw)sb_gc_fail('Invalid block');
        $blocks=parse_blocks($raw);
        $attrs=count($blocks)===1?sb_gc_attrs($blocks[0],$id):[];
        if(!$attrs&&!empty($blocks[0]['attrs']['dynamicContent']))sb_gc_fail('Die dynamische Galerie liefert keine vollständig zugängliche Bildauswahl. Bitte prüfe die Bildquelle und die Zuordnung zum Beitrag.');
        if(!$attrs)sb_gc_fail('Diese Galerie enthält Sonderfunktionen oder nicht verfügbare Bilder. Sie bleibt unverändert.');
        wp_send_json_success($attrs);
    }
    if(!current_user_can('manage_options'))sb_gc_fail('Keine Berechtigung.');
    if($mode==='scan'){
        $page=max(1,absint(sb_post_text($_POST,'page')));
        $links=$page===1?sb_gc_links():[];
        $q=new \WP_Query(['post_type'=>['post','page'],'post_status'=>'publish','has_password'=>false,
            'posts_per_page'=>20,'paged'=>$page,'orderby'=>'ID','order'=>'ASC','ignore_sticky_posts'=>true]);
        $rows=[];
        foreach($q->posts as $p){
            if(!sb_gc_public($p))continue;
            $content=$p->post_content;$hash=sb_gc_hash($content);
            $backup=get_post_meta($p->ID,'_smartbeaver_sb_gallery_previous',true);
            if(!$backup&&!str_contains($content,'wp:gallery')&&!str_contains($content,'[gallery'))continue;
            [, $count,$photos,$skip]=sb_gc_plan($content,$p->ID);
            if(!$count&&!$skip&&!$backup)continue;
            $rows[]=['id'=>$p->ID,'title'=>$p->post_title,'type'=>$p->post_type,'url'=>untrailingslashit(get_permalink($p)),
                'edit'=>get_edit_post_link($p->ID,'raw'),'hash'=>$hash,'count'=>$count,'photos'=>$photos,'skip'=>$skip,
                'undo'=>is_array($backup)&&($backup['after']??'')===$hash,'backup'=>(bool)$backup];
        }
        wp_send_json_success(['rows'=>$rows,'links'=>$links,'more'=>$q->max_num_pages>$page]);
    }
    if(!in_array($mode,['convert','undo'],true))sb_gc_fail('Unbekannte Aktion.');
    $error=sb_gc_write($id,sb_post_text($_POST,'hash'),$mode==='undo');
    if($error!=='')sb_gc_fail($error);
    wp_send_json_success(['hash'=>sb_gc_hash(get_post_field('post_content',$id,'raw'))]);
});

function sb_gc_script(bool $editor){
    $handle='smartbeaver-gallery-converter';
    wp_enqueue_script($handle,sb_asset_url('gallery-converter.js'),$editor?
        ['wp-hooks','wp-element','wp-blocks','wp-block-editor','wp-components','wp-data','wp-compose','wp-editor']:[],sb_version(),true);
    wp_add_inline_script($handle,'window.smartbeaverGalleryConvert='.wp_json_encode(['url'=>admin_url('admin-ajax.php'),
        'nonce'=>wp_create_nonce('smartbeaver_sb_gallery_convert'),'editor'=>$editor]).';','before');
}
add_action('enqueue_block_editor_assets',static function(){
    $screen=get_current_screen();
    if($screen&&in_array($screen->post_type,['post','page'],true))sb_gc_script(true);
});
function sb_gc_panel(){
    if(!current_user_can('manage_options'))return;
    sb_responsive_ui();
    sb_dimensions_repair_ui();
    sb_gc_script(false);
    ?>
    <section id="sb-convert" style="border-top:1px solid #bbb;margin-top:24px;padding-top:16px">
        <h3>WordPress-Galerien umwandeln</h3>
        <p>SmartBeaver · Clean Up übernimmt die Medien in ihrer Reihenfolge. Dynamische Galerien folgen weiterhin den zugeordneten Medien. Raster und Bildausschnitt können sich ändern. Individuelle Galerieanpassungen werden durch das SmartBeaver-Layout ersetzt. Bei nicht unterstützten Galerien wird der gesamte Beitrag übersprungen. Die Umwandlung speichert veröffentlichte Inhalte direkt. Jede Änderung lässt sich hier bis zur nächsten Inhaltsänderung zurücknehmen.</p>
        <button type="button" class="button" data-scan>Galerien suchen</button>
        <div data-tools hidden>
            <p><label>Treffer filtern <input type="search" autocomplete="off" placeholder="Titel oder Adresse"></label>
            <select aria-label="Inhaltstyp"><option value="">Seiten und Beiträge</option><option value="page">Seiten</option><option value="post">Beiträge</option></select></p>
            <p><button type="button" class="button" data-scope="linked">Menü und Startseite</button>
            <button type="button" class="button" data-scope="shown">Angezeigte Treffer</button>
            <button type="button" class="button" data-scope="all">Alle veröffentlichten Seiten und Beiträge</button></p>
            <p>Jeder Button öffnet zuerst eine Vorschau. „Menü und Startseite“ erfasst direkte Links auf der Startseite und in zugewiesenen Menüs. Nur „Angezeigte Treffer“ berücksichtigt den Filter. Passwortgeschützte Inhalte sind ausgenommen.</p>
        </div>
        <p role="status" data-progress></p>
        <div data-preview hidden style="padding:14px;border:1px solid currentColor">
            <h4></h4><ol style="max-height:210px;overflow:auto"></ol>
            <button type="button" class="button button-primary" data-apply>Jetzt umwandeln</button>
            <button type="button" class="button" data-cancel>Abbrechen</button>
        </div>
        <div data-list></div><div data-errors role="alert"></div>
    </section>
    <?php
}

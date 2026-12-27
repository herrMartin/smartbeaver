<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_lazy_modes(){
    return ['images'=>['lazy','eager','original'],'galleries'=>['lazy','eager','original'],
        'videos'=>['click','lazy','eager','original']];
}
function sb_lazy_values($id=0){
    $global=(array)get_option('smartbeaver_ps_lazy_loading',[]);
    $values=[];
    foreach(sb_lazy_modes() as $key=>$choices){
        $local=$id?get_post_meta($id,'_smartbeaver_sb_lazy_'.$key,true):'';
        $values[$key]=in_array($local,$choices,true)?$local:
            (in_array($global[$key]??null,$choices,true)?$global[$key]:(sb_existing_defaults()?$choices[0]:'original'));
    }
    return $values;
}
function sb_lazy_fields(){
    $labels=['images'=>sb_i('Bilder','Images',__('Images','smartbeaver')),'galleries'=>sb_i('Galerien','Galleries',__('Galleries','smartbeaver')),'videos'=>sb_i('Videos','Videos',__('Videos','smartbeaver'))];
    $choices=['lazy'=>sb_i('Bei Annäherung laden','Load near viewport',__('Load near viewport','smartbeaver')),'eager'=>sb_i('Sofort laden','Load immediately',__('Load immediately','smartbeaver')),
        'click'=>sb_i('Player erst bei Klick laden','Load player on click',__('Load player on click','smartbeaver')),'original'=>sb_i('Unverändert lassen','Leave unchanged',__('Leave unchanged','smartbeaver'))];
    $fields=[];
    foreach(sb_lazy_modes() as $key=>$modes){
        $fields[$key]=['label'=>$labels[$key],'options'=>[]];
        foreach($modes as $mode)$fields[$key]['options'][]=['value'=>$mode,'label'=>$choices[$mode]];
    }
    return $fields;
}
function sb_lazy_register(){
    foreach(['post','page'] as $type)foreach(sb_lazy_modes() as $key=>$modes){
        register_post_meta($type,'_smartbeaver_sb_lazy_'.$key,[
            'type'=>'string','single'=>true,'default'=>'inherit',
            'show_in_rest'=>['schema'=>['type'=>'string','enum'=>array_merge(['inherit'],$modes)]],
            'auth_callback'=>static fn($allow,$name,$id)=>current_user_can('edit_post',$id)
        ]);
    }
}
add_action('init',__NAMESPACE__.'\\sb_lazy_register');
add_action('enqueue_block_editor_assets',static function(){
    $screen=get_current_screen();
    if(!$screen||$screen->base!=='post'||!in_array($screen->post_type,['post','page'],true))return;
    $handle=BASE.'-lazy-editor';
    wp_enqueue_script($handle,sb_asset_url('lazy-editor.js'),['wp-plugins','wp-editor','wp-components','wp-element','wp-data'],sb_version(),true);
    $config=['fields'=>sb_lazy_fields(),'defaults'=>sb_lazy_values(),'inherit'=>sb_i('Global','Default',__('Default','smartbeaver')),
        'help'=>sb_i('„Global“ folgt den Einstellungen unter SmartBeaver → Optimierung.','Default follows SmartBeaver → Optimization.',__('Default follows SmartBeaver → Optimization.','smartbeaver'))];
    wp_add_inline_script($handle,'window.smartbeaverLazyEditor='.wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP).';','before');
});
function sb_lazy_panel(){
    $values=sb_lazy_values();
    $help=[
        'images'=>sb_i('Einzelbilder im Inhalt. Logos und priorisierte Bilder bleiben vom verzögerten Laden ausgenommen.','Content images. Logos and high-priority images are not deferred.',__('Content images. Logos and high-priority images are not deferred.','smartbeaver')),
        'galleries'=>sb_i('SmartBeaver und WordPress-Galerien. Der Browser lädt nahe Bilder vor, damit beim Scrollen keine Lücken entstehen.','SmartBeaver and WordPress galleries. The browser preloads nearby images for scrolling.',__('SmartBeaver and WordPress galleries. The browser preloads nearby images for scrolling.','smartbeaver')),
        'videos'=>sb_i('YouTube und Vimeo. Im Klickmodus zeigt SmartBeaver eine lokale Titelkarte und lädt den externen Player erst nach dem Klick. Bei lokalen Videos bleibt das Poster sichtbar und der Film lädt erst beim Abspielen.','YouTube and Vimeo. Click mode shows a local title card until the visitor starts the external player. Local videos keep their poster and defer playback data.',__('YouTube and Vimeo. Click mode shows a local title card until the visitor starts the external player. Local videos keep their poster and defer playback data.','smartbeaver')),
    ];
    ?>
    <div class="hs-section" data-tab="lazy">
    <h2>Lazy Loading</h2>
    <p><?php echo esc_html(sb_i('Diese Vorgaben gelten für die Website. In der rechten Seitenleiste im Editor kannst du sie pro Seite oder Beitrag ändern.','Site defaults. Override them in the editor sidebar for individual posts and pages.',__('Site defaults. Override them in the editor sidebar for individual posts and pages.','smartbeaver'))); ?></p>
    <?php if(sb_admin_query_flag('lazy_saved')): ?><p role="status"><?php echo esc_html(sb_i('Einstellungen gespeichert.','Settings saved.',__('Settings saved.','smartbeaver'))); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_lazy_loading">
        <?php wp_nonce_field('smartbeaver_ps_lazy_loading'); ?>
        <?php foreach(sb_lazy_fields() as $key=>$field): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));align-items:center;gap:14px 28px;padding:20px 0;border-bottom:1px solid #dcdcde">
            <div><label for="sb-lazy-<?php echo esc_attr($key); ?>"><strong><?php echo esc_html($field['label']); ?></strong></label>
            <p style="margin:5px 0 0" id="sb-lazy-help-<?php echo esc_attr($key); ?>"><?php echo esc_html($help[$key]); ?></p></div>
            <select style="width:100%" name="<?php echo esc_attr($key); ?>" id="sb-lazy-<?php echo esc_attr($key); ?>" aria-describedby="sb-lazy-help-<?php echo esc_attr($key); ?>">
            <?php foreach($field['options'] as $opt): ?>
                <option value="<?php echo esc_attr($opt['value']); ?>" <?php selected($values[$key],$opt['value']); ?>><?php echo esc_html($opt['label']); ?></option>
            <?php endforeach; ?>
            </select>
        </div>
        <?php endforeach; ?>
        <p><?php echo esc_html(sb_i('„Unverändert lassen“ übernimmt das Ladeverhalten von WordPress, Theme und Galerie.','Leave unchanged keeps the loading behavior of WordPress, your theme and gallery.',__('Leave unchanged keeps the loading behavior of WordPress, your theme and gallery.','smartbeaver'))); ?></p>
        <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Lazy Loading speichern','Save lazy loading',__('Save lazy loading','smartbeaver'))); ?></button>
    </form></div>
    <?php
}
add_action('admin_post_smartbeaver_ps_lazy_loading',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('smartbeaver_ps_lazy_loading');
    $values=[];
    foreach(sb_lazy_modes() as $key=>$choices){
        $value=sb_post_text($_POST,$key);
        if(!in_array($value,$choices,true))wp_die('Invalid setting','',['response'=>400]);
        $values[$key]=$value;
    }
    update_option('smartbeaver_ps_lazy_loading',$values);
    if(sb_lazy_values()!==$values)wp_die('Save failed','',['response'=>500]);
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&lazy_saved=1#lazy'));
});

// Only recognised player URLs. Never transform unrelated frames, consent placeholders or maps.
function sb_lazy_provider($url){
    if(!is_string($url)||strlen($url)>3000)return [];
    if(preg_match('~^https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})(?:[?#]|$)~i',$url,$m))
        return ['YouTube',''];
    if(preg_match('~^https://player\.vimeo\.com/video/[0-9]+(?:[/?#]|$)~i',$url))return ['Vimeo',''];
    return [];
}
function sb_lazy_html(string $html,array $modes,array $assets): string {
    if(!str_contains($html,'<img')&&!str_contains($html,'<iframe')&&!str_contains($html,'<video'))return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    $depth=[];$contexts=[];$previews=[];$first=true;$galleryIndex=0;
    $tracked=['MAIN','ARTICLE','SECTION','DIV','FIGURE','A','UL','OL','HEADER','FOOTER','NAV','DIALOG','TEMPLATE','ASIDE'];
    while($tags->next_tag(['tag_closers'=>'visit'])){
        $tag=$tags->get_tag();
        if(in_array($tag,$tracked,true)){
            $depth[$tag]??=0;
            if($tags->is_tag_closer()){
                unset($contexts[$tag.':'.$depth[$tag]]);
                $depth[$tag]=max(0,$depth[$tag]-1);
                continue;
            }
            $slot=$tag.':'.(++$depth[$tag]);
            $class=(string)$tags->get_attribute('class');
            if(in_array($tag,['HEADER','FOOTER','NAV','DIALOG','TEMPLATE','ASIDE'],true)
                ||preg_match('/(?:^|\s)(?:featured-image|site-logo|wp-block-site-logo|custom-logo-link|sbl-lightbox|sb-lightbox|wp-block-post-featured-image)(?:\s|$)/',$class))$contexts[$slot]='skip';
            elseif(preg_match('/(?:^|\s)(?:sb-photo-layout|sbl-photo|hs-gallery|hs-shot|bp-photo|sb-pair-view|mpactive|wp-block-gallery|blocks-gallery-grid|gallery|gallery-item)(?:\s|$)/',$class))$contexts[$slot]='galleries';
            elseif($tag==='MAIN'||$tag==='ARTICLE'||preg_match('/(?:^|\s)(?:entry-content|wp-block-post-content|hs-main)(?:\s|$)/',$class))$contexts[$slot]='images';
            continue;
        }
        if(!in_array($tag,['IMG','IFRAME','VIDEO'],true)||$tags->is_tag_closer()||in_array('skip',$contexts,true))continue;
        if($tags->get_attribute('data-no-lazy')!==null||$tags->has_class('skip-lazy')||$tags->has_class('no-lazy'))continue;
        $gallery=in_array('galleries',$contexts,true);
        $src=$tags->get_attribute('src');
        if($tag==='IMG'){
            if(!$gallery&&!in_array('images',$contexts,true))continue;
            if(!is_string($src)||$src===''||str_starts_with($src,'data:')||$tags->has_class('custom-logo')||$tags->has_class('gb-media-mpsbrandimg'))continue;
            $mode=$modes[$gallery?'galleries':'images'];
            $priority=$tags->get_attribute('fetchpriority')==='high';
            // Keep the first content photo available to the first paint. Do not disturb
            // existing responsive auto-sizes on already deferred gallery entries.
            $early=$first;
            if($gallery&&++$galleryIndex<=2&&$tags->get_attribute('loading')==='eager')$early=true;
            if($mode==='lazy'&&($priority||($early&&$tags->get_attribute('loading')!=='lazy')))$mode='eager';
            $first=false;
            if($mode==='original')continue;
            if($mode==='eager'&&is_string($sizes=$tags->get_attribute('sizes'))&&preg_match('/^\s*auto\s*(,|$)/i',$sizes)){
                $rest=preg_replace('/^\s*auto\s*,?\s*/i','',$sizes);
                if($rest==='')$tags->remove_attribute('sizes');else $tags->set_attribute('sizes',$rest);
            }
            if($tags->get_attribute('loading')!==$mode)$tags->set_attribute('loading',$mode);
            continue;
        }
        $mode=$modes['videos'];
        if($mode==='original')continue;
        if($tag==='VIDEO'){
            if($tags->get_attribute('autoplay')!==null)continue;
            $tags->set_attribute('preload',$mode==='click'?'none':($mode==='lazy'?'metadata':'auto'));
            $tags->set_attribute('loading',$mode==='lazy'?'lazy':'eager');
            continue;
        }
        $provider=sb_lazy_provider($src);
        if(!$provider||$tags->get_attribute('srcdoc')!==null)continue;
        if($mode!=='click'){
            $tags->set_attribute('loading',$mode);
            continue;
        }
        [$name]=$provider;
        // YouTube requires the embedding origin. This frame is inert until the visitor clicks.
        if($name==='YouTube')$tags->set_attribute('referrerpolicy','strict-origin');
        $title=trim((string)$tags->get_attribute('title'))?:$name;
        $w=(int)$tags->get_attribute('width');$h=(int)$tags->get_attribute('height');
        if(!$w||!$h||$w<0||$h<0){$w=16;$h=9;}
        $marker='data-sb-embed-'.bin2hex(random_bytes(8));
        $tags->set_attribute($marker,'1');
        $tags->set_attribute('loading','eager');
        $first=false;
        $previews[$marker]='<div class="sb-video-preview" style="--sb-video-ratio:'.$w.' / '.$h.'"><a class="sb-video-start" href="'.esc_url($src).'" aria-label="'.esc_attr($assets['play'].' · '.$title).'">'
            .'<span class="sb-video-play" aria-hidden="true">▶</span><span class="sb-video-title">'.esc_html($title).'</span></a>';
    }
    $output=$tags->get_updated_html();
    if(!$previews)return $output;
    // The original iframe stays inert inside a template until the visitor starts the video.
    $pattern='~<iframe\b(?=[^<>]*\b(data-sb-embed-[a-f0-9]{16})="1")(?:[^<>"\x27]++|"[^"]*"|\x27[^\x27]*\x27)*>\s*</iframe\s*>~i';
    $output=preg_replace_callback($pattern,static function($m)use($previews){
        if(!isset($previews[$m[1]]))return $m[0];
        return $previews[$m[1]].'<template>'.str_replace($m[1].'="1"','',$m[0]).'</template></div>';
    },$output)??$output;
    return $output;
}
add_action('wp_before_include_template',static function(){
    if(is_admin()||is_feed()||wp_is_json_request()||is_embed())return;
    $modes=sb_lazy_values(is_singular(['post','page'])?get_queried_object_id():0);
    if(!array_diff($modes,['original']))return;
    $assets=['play'=>sb_i('Video abspielen','Play video',__('Play video','smartbeaver'))];
    if($modes['videos']==='click'){
        $enqueue=static function($content){
            if(is_string($content)&&preg_match('~(?:youtube(?:-nocookie)?\.com/|youtu\.be/|vimeo\.com/)~i',$content)){
                wp_enqueue_style(BASE.'-lazy-video',sb_asset_url('lazy-video.css'),[],sb_version());
                wp_enqueue_script(BASE.'-lazy-video',sb_asset_url('lazy-video.js'),[],sb_version(),['strategy'=>'defer','in_footer'=>true]);
            }
            return $content;
        };
        add_action('wp_enqueue_scripts',static function()use($enqueue){
            global $wp_query;
            foreach($wp_query->posts??[] as $post)if($post instanceof \WP_Post)$enqueue($post->post_content);
        });
        // Also cover embedded blocks and content supplied by shortcodes.
        add_filter('the_content',$enqueue,PHP_INT_MAX);
        add_filter('render_block_core/embed',$enqueue,PHP_INT_MAX);
    }
    add_filter('wp_template_enhancement_output_buffer',static fn($html)=>sb_lazy_html($html,$modes,$assets),12);
},25);

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

const SB_RENDER_KEY='smartbeaver_ps_rendering';
const SB_RENDER_DEFAULTS=['scope'=>'off','forms'=>false,'async'=>'','inline'=>'','defer'=>'','except'=>'','font'=>''];
function sb_render_fonts(){
    $out=[];
    foreach((array)get_option('smartbeaver_ps_local_faces',[]) as $family=>$faces){
        foreach((array)$faces as $weight=>$src){
            if(is_string($src)&&str_starts_with($src,trailingslashit(wp_get_upload_dir()['baseurl']).'smartbeaver-fonts/')&&str_ends_with($src,'.woff2')){
                $out[md5($src)]=[$family.' · '.$weight,$src];
            }
        }
    }
    return $out;
}
function sb_render_stored($saved){
    if(!is_array($saved))return SB_RENDER_DEFAULTS;
    $o=array_intersect_key($saved,SB_RENDER_DEFAULTS)+SB_RENDER_DEFAULTS;
    foreach(['async','inline','defer','except'] as $name)if(!is_string($o[$name]))return SB_RENDER_DEFAULTS;
    $o['forms']=in_array($o['forms'],[true,1,'1'],true);
    if(!is_string($o['font'])||($o['font']!==''&&!isset(sb_render_fonts()[$o['font']])))$o['font']='';
    return sb_render_validate($o)?:SB_RENDER_DEFAULTS;
}
function sb_render_options(){
    return sb_render_stored(get_option(SB_RENDER_KEY,[]));
}
function sb_render_handles($value){
    return array_unique(preg_split('/[\s,]+/',trim($value),-1,PREG_SPLIT_NO_EMPTY));
}
function sb_render_read(array $form){
    $o=['scope'=>sb_post_text($form,'scope'),'forms'=>sb_post_text($form,'forms')==='1','font'=>sb_post_text($form,'font')];
    foreach(['async','inline','defer','except'] as $key)$o[$key]=sb_post_text($form,$key);
    return sb_render_validate($o);
}
function sb_render_validate($o){
    if(!in_array($o['scope'],['off','home','all'],true)||($o['font']!==''&&!isset(sb_render_fonts()[$o['font']])))return false;
    foreach(['async','inline','defer','except'] as $name){
        $list=sb_render_handles($o[$name]);
        if(count($list)>80)return false;
        foreach($list as $handle)if(!preg_match('/^[a-zA-Z0-9._-]{1,120}$/D',$handle))return false;
        $o[$name]=implode(', ',$list);
    }
    if(array_intersect(sb_render_handles($o['async']),sb_render_handles($o['inline'])))return false;
    return wp_parse_args($o,SB_RENDER_DEFAULTS);
}
function sb_render_on($o,$id,$front){
    if($o['scope']==='off')return false;
    $local=$id?get_post_meta($id,'_smartbeaver_sb_render_mode',true):'';
    if($local==='off')return false;
    return $local==='on'||$o['scope']==='all'||($o['scope']==='home'&&$front);
}
function sb_render_protected($name){
    if(in_array($name,['smartbeaver','smartbeaver-pair-view','smartbeaver-layout-view','smartbeaver-series-inline','smartbeaver-series-fullscreen'],true))return true;
    return (bool)preg_match('/jquery|(?:^|[-_])(wp|core|admin|toolbar|menu|nav|navigation|offside|sticky|generate|generatepress|generateblocks|global|theme|main|layout|header|hero|gallery|lightbox|consent|captcha|turnstile|dashicons|woocommerce|checkout|cart|login|block|blocks|bootstrap|elementor)(?:$|[-_])/i',$name);
}
function sb_render_form_css($name){
    return (bool)preg_match('/^forminator-(?:icons|utilities|module-css-[0-9]+|grid-(?:default|open)|forms-default-(?:select2|base|full))$/D',$name);
}
function sb_render_local($url){
    if(!is_string($url)||$url===''||str_contains($url,'\\'))return false;
    if(str_starts_with($url,'/')&&!str_starts_with($url,'//'))return true;
    $origin=wp_parse_url(home_url('/'));$p=wp_parse_url($url);
    return isset($p['host'])&&!isset($p['user'])&&$p['host']===$origin['host']&&($p['scheme']??'')===$origin['scheme']&&($p['port']??null)===($origin['port']??null);
}
function sb_render_inline($url,$handle){
    $path=wp_parse_url($url,PHP_URL_PATH);
    if(!$path||!str_ends_with($path,'.css')||str_contains($path,'..')||str_contains($path,'%'))return '';
    foreach([plugins_url(),get_theme_root_uri()] as $n=>$base){
        $prefix=trailingslashit(wp_parse_url($base,PHP_URL_PATH));
        if(!str_starts_with($path,$prefix))continue;
        $root=$n?get_theme_root():WP_PLUGIN_DIR;
        $file=sb_local_path(trailingslashit($root).substr($path,strlen($prefix)),$root);
        if(!$file||filesize($file)>8192)return '';
        $css=file_get_contents($file);
        if(!$css||preg_match('~<|@import|@charset|url\s*\(|image-set\s*\(|sourceMappingURL~i',$css))return '';
        return $css;
    }
    return '';
}
function sb_render_style($tag,$name,$url,$media,$o){
    if(!in_array($media,['all',''],true)||!sb_render_local($url)||sb_render_protected($name)||
        in_array($name,sb_render_handles($o['except']),true)||substr_count(strtolower($tag),'<link')!==1)return $tag;
    $async=($o['forms']&&sb_render_form_css($name))||in_array($name,sb_render_handles($o['async']),true);
    $inline=in_array($name,sb_render_handles($o['inline']),true);
    if(!$async&&!$inline)return $tag;
    $p=new \WP_HTML_Tag_Processor($tag);
    if(!$p->next_tag('link')||$p->get_attribute('rel')!=='stylesheet'||$p->get_attribute('id')!==$name.'-css'||
        !in_array($p->get_attribute('media'),[null,'','all'],true)||!sb_render_local($p->get_attribute('href')))return $tag;
    foreach(['onload','integrity','disabled','nonce','title','crossorigin'] as $attr)if(null!==$p->get_attribute($attr))return $tag;
    if($inline)return $tag;
    $p->set_attribute('media','print');
    $p->set_attribute('data-sb-async','1');
    $p->set_attribute('onload',"this.onload=null;this.media='all'");
    return $p->get_updated_html().'<noscript>'.$tag.'</noscript>'."\n";
}
function sb_render_can_defer($name,$scripts){
    $item=$scripts->registered[$name]??null;
    if(!$item||!$item->src||!sb_render_local($item->src)||sb_render_protected($name)||$item->deps||
        !empty($item->extra['before'])||!empty($item->extra['after'])||!empty($item->extra['data'])||
        !empty($item->extra['strategy'])||!empty($item->textdomain)||str_starts_with($name,'forminator-'))return false;
    foreach($scripts->registered as $other)if(in_array($name,$other->deps,true))return false;
    return true;
}
function sb_render_js($o){
    $scripts=wp_scripts();
    foreach(array_diff(sb_render_handles($o['defer']),sb_render_handles($o['except'])) as $name){
        if(sb_render_can_defer($name,$scripts))wp_script_add_data($name,'strategy','defer');
    }
}
function sb_render_styles_allowed(){
    foreach(headers_list() as $header)if(stripos($header,'Content-Security-Policy:')===0)return false;
    return true;
}
function sb_render_apply($o){
    // Leave styles intact on sites enforcing a CSP that could reject the load handler.
    if(sb_render_styles_allowed()){
        // Register inline content before WP_Styles computes its inline tag.
        add_action('wp_print_styles',static function()use($o){
            $styles=wp_styles();
            foreach(sb_render_handles($o['inline']) as $name){
                $item=$styles->registered[$name]??null;
                if(!$item||!$item->src||!wp_style_is($name,'enqueued')||wp_style_is($name,'done')||
                    sb_render_protected($name)||in_array($name,sb_render_handles($o['except']),true)||
                    !in_array($item->args,['all',null,''],true)||!sb_render_local($item->src)||
                    array_intersect(['rtl','conditional','integrity','nonce','after','path','suffix'],array_keys($item->extra)))continue;
                $css=sb_render_inline($item->src,$name);
                if($css!==''&&wp_add_inline_style($name,$css))$item->src=false;
            }
        },PHP_INT_MAX);
        $used=false;
        add_filter('style_loader_tag',static function($tag,$h,$url,$media)use($o,&$used){
            $out=sb_render_style($tag,$h,$url,$media,$o);
            if($out!==$tag&&str_contains($out,'data-sb-async'))$used=true;
            return $out;
        },PHP_INT_MAX,4);
        // Fallback for an upstream CSP blocking inline event handlers.
        add_action('wp_footer',static function()use(&$used){
            if(!$used)return;
            wp_enqueue_script(BASE.'-css-fallback',sb_asset_url('render-fallback.js'),[],sb_version(),['in_footer'=>true,'strategy'=>'defer']);
        },1);
    }
    if($o['defer']!==''){
        add_action('wp_print_scripts',static fn()=>sb_render_js($o),999);
        add_action('wp_print_footer_scripts',static fn()=>sb_render_js($o),1);
    }
    if($o['font']!==''){
        $font=sb_render_fonts()[$o['font']][1]??'';
        if($font&&sb_render_local($font))add_filter('wp_preload_resources',static function($resources)use($font){
            $resources[]=['href'=>$font,'as'=>'font','type'=>'font/woff2','crossorigin'=>'anonymous'];
            return $resources;
        });
    }
}
function sb_render_trace(){
    $out=[];
    $styles=sb_render_styles_allowed();
    foreach(['css'=>wp_styles(),'js'=>wp_scripts()] as $type=>$registry){
        $required=[];
        foreach($registry->registered as $item)foreach($item->deps as $dep)$required[$dep]=true;
        foreach($registry->done as $name){
            $r=$registry->registered[$name]??null;
            if(!$r)continue;
            $eligible=$r->src&&!sb_render_protected($name)&&!str_starts_with($name,'forminator-')
                &&preg_match('/^[a-zA-Z0-9._-]{1,120}$/D',$name)&&sb_render_local($r->src);
            $css=$eligible&&$type==='css'&&$styles&&in_array($r->args,['all','',null],true)&&empty($r->extra['conditional']);
            $out[]=['type'=>$type,'name'=>$name,'deps'=>array_values($r->deps),'protected'=>sb_render_protected($name),
                    'can_async'=>$css&&!$r->deps&&!isset($required[$name]),
                    'can_inline'=>$css&&sb_render_inline($r->src,$name)!=='',
                    'can_defer'=>$eligible&&$type==='js'&&sb_render_can_defer($name,$registry),
                    'form'=>$type==='css'&&sb_render_form_css($name),'alias'=>!$r->src];
        }
    }
    wp_print_inline_script_tag(wp_json_encode($out,JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE),['type'=>'application/json','id'=>'sb-render-trace']);
}
add_action('template_redirect',static function(){
    if(is_admin()||is_feed()||is_embed()||is_preview()||is_404()||wp_is_json_request()||is_customize_preview()||(!is_front_page()&&!is_singular(['post','page']))||post_password_required())return;
    $id=is_singular()?get_queried_object_id():0;
    $o=sb_render_options();
    if(sb_admin_query_flag('smartbeaver_sb_render_test')){
        nocache_headers();
        if(!current_user_can('manage_options'))return;
        $test=sb_admin_query_text('smartbeaver_sb_render_test');
        $plan=get_transient('smartbeaver_sb_rt_'.get_current_user_id().'_'.substr($test,0,24));
        if(!$plan||!in_array($test,[$plan['key'].'-off',$plan['key'].'-on'],true))return;
        if($plan['id']?$plan['id']!==$id:!is_front_page())return;
        show_admin_bar(false);
        add_action('wp_footer',__NAMESPACE__.'\\sb_render_trace',PHP_INT_MAX);
        add_action('wp_head',static function(){
            wp_print_inline_script_tag('window.smartbeaverPreviewErrors=0;for(const type of ["error","unhandledrejection"])window.addEventListener(type,()=>window.smartbeaverPreviewErrors++);');
        },0);
        if(str_ends_with($test,'-off'))return;
        $o=$plan['options'];
        if($o['scope']==='off'&&empty($plan['live']))$o['scope']='all';
    }
    if(sb_render_on($o,$id,is_front_page()))sb_render_apply($o);
},20);

add_action('init',static function(){
    foreach(['post','page'] as $type)register_post_meta($type,'_smartbeaver_sb_render_mode',[
        'type'=>'string','single'=>true,'default'=>'inherit',
        'show_in_rest'=>['schema'=>['type'=>'string','enum'=>['inherit','off','on']]],
        'auth_callback'=>static fn($allow,$key,$id)=>current_user_can('edit_post',$id)
    ]);
});
add_action('enqueue_block_editor_assets',static function(){
    $screen=get_current_screen();
    if(!$screen||$screen->base!=='post'||!in_array($screen->post_type,['page','post'],true))return;
    wp_enqueue_script('smartbeaver-render-editor',sb_asset_url('render-editor.js'),['wp-plugins','wp-editor','wp-components','wp-element','wp-data'],sb_version(),true);
});

add_action('wp_ajax_smartbeaver_sb_rendering',static function(){
    check_ajax_referer('smartbeaver_sb_rendering','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(sb_text('Keine Berechtigung.'),403);
    $mode=sb_post_text($_POST,'mode');
    $o=sb_render_read($_POST);
    if($mode==='undo'){
        $previous=get_option('smartbeaver_ps_render_previous',false);
        $o=is_array($previous)?sb_render_stored($previous):false;
    }
    if(!$o)wp_send_json_error(sb_text('Bitte Angaben prüfen. Pro Kennung nur eine CSS-Methode wählen.'),400);
    if($mode==='preview'){
        $id=absint(sb_post_text($_POST,'target'));
        if($id&&(!in_array(get_post_type($id),['post','page'],true)||get_post_status($id)!=='publish'||get_post_field('post_password',$id)||!current_user_can('edit_post',$id)))wp_send_json_error(sb_text('Nur öffentliche Seiten oder Beiträge ohne Passwort auswählen.'),400);
        $url=$id?get_permalink($id):home_url('/');
        if(!$url||!sb_render_local($url))wp_send_json_error(sb_text('Nur lokale Vorschau möglich.'),400);
        $key=wp_generate_password(24,false,false);
        set_transient('smartbeaver_sb_rt_'.get_current_user_id().'_'.$key,['id'=>$id,'options'=>$o,'key'=>$key],10*MINUTE_IN_SECONDS);
        wp_send_json_success(['off'=>add_query_arg('smartbeaver_sb_render_test',$key.'-off',$url),'on'=>add_query_arg('smartbeaver_sb_render_test',$key.'-on',$url)]);
    }
    if(!in_array($mode,['save','undo'],true))wp_send_json_error(sb_text('Ungültige Aktion.'),400);
    $old=sb_render_options();
    if(!hash_equals(wp_hash(serialize($old)),sb_post_text($_POST,'revision')))wp_send_json_error(sb_text('Einstellungen wurden geändert. Bitte neu laden.'),409);
    if($old!==$o){
        update_option('smartbeaver_ps_render_previous',$old,false);
        update_option(SB_RENDER_KEY,$o,false);
        if(sb_render_options()!==$o)wp_send_json_error(sb_text('Speichern fehlgeschlagen.'),500);
        sb_clear_cache();
    }
    wp_send_json_success(['options'=>$o,'revision'=>wp_hash(serialize($o)),'undo'=>(bool)get_option('smartbeaver_ps_render_previous')]);
});
function sb_render_panel(){
    if(!current_user_can('manage_options'))return;
    $o=sb_render_options();
    wp_enqueue_script('smartbeaver-render-check',sb_asset_url('render-check.js'),[],sb_version(),true);
    ?>
    <div class="hs-section" data-tab="rendering" id="sb-rendering" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_sb_rendering')); ?>" data-revision="<?php echo esc_attr(wp_hash(serialize($o))); ?>">
        <h2>Rendering</h2>
        <p>Der erste Bildaufbau hat Vorrang. Menü, Theme-Grundlayout, jQuery und abhängige Skripte bleiben geschützt. Änderungen gelten erst nach dem Speichern.</p>
        <div data-config>
        <p><label><strong>Optimierung aktivieren</strong><br>
        <select name="scope">
        <?php foreach(['off'=>'Aus · auch für einzelne Seiten','home'=>'Nur Startseite und ausdrücklich aktivierte Inhalte','all'=>'Startseite, Seiten und Beiträge'] as $value=>$label): ?>
        <option value="<?php echo esc_attr($value); ?>" <?php selected($value,$o['scope']); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
        </select></label></p>
        <p><label><input name="forms" type="checkbox" value="1" <?php checked($o['forms']); ?>> Forminator-Stile asynchron laden</label><br>
        Für Formulare unterhalb des ersten Bildschirms. Bei direkt sichtbaren Formularen zuerst die Vorschau testen. Formularprüfung und Spam-Schutz bleiben aktiv.</p>
        <details style="margin:18px 0"><summary style="cursor:pointer"><strong>Weitere Dateien, Schriften und Ausnahmen</strong></summary>
        <p>WordPress-Kennungen aus dem Check mit Komma trennen. Leere Listen lassen weitere Dateien unverändert. Ausnahmen haben Vorrang.</p>
        <?php foreach(['async'=>'Zusätzliches CSS asynchron laden','inline'=>'Kleines lokales CSS einbetten (bis 8 KiB, ohne externe Verweise)','defer'=>'Eigenständiges JavaScript später ausführen (defer)','except'=>'Unverändert lassen'] as $k=>$label): ?>
        <p><label><?php echo esc_html($label); ?><br><input type="text" style="width:100%" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($o[$k]); ?>"></label></p>
        <?php endforeach; ?>
        <p><label>Eine wichtige lokale Schrift vorladen<br><select name="font"><option value="">Keine zusätzliche Schrift</option>
        <?php foreach(sb_render_fonts() as $key=>[$label,$url]): ?>
        <option value="<?php echo esc_attr($key); ?>" <?php selected($o['font'],$key); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?></select></label></p>
        </details>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" class="button button-primary" data-mode="save">Rendering speichern</button>
        <button type="button" class="button" data-mode="undo" <?php disabled(!get_option('smartbeaver_ps_render_previous')); ?>>Vorherige Einstellungen wiederherstellen</button>
        </div>
        <p role="status" aria-live="polite"></p>
        <hr><h3>Rendering-Check</h3>
        <p>Prüfe eine Seite, um Vorschläge für asynchrones CSS, eingebettete Stile und spätere Skriptausführung zu erhalten. Übernimm einzelne Dateien zum Testen und prüfe die Vorschau erneut. Erst „Rendering speichern“ ändert die Einstellungen.</p>
        <p>Bei „Aus“ simuliert der Check die Aktivierung. Seitenregeln aus Gutenberg bleiben wirksam. Die Vorschau wird nur in deinem Browser geladen.</p>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <label><?php echo esc_html(sb_i('Seite','Page',__('Page','smartbeaver'))); ?> <select data-page style="max-width:22em"><option value="0">Startseite</option>
        <?php
        $pages=get_posts(['post_type'=>['post','page'],'post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_meta_cache'=>false,'update_post_term_cache'=>false]);
        foreach($pages as $page)if(current_user_can('edit_post',$page->ID))printf('<option value="%d">%s</option>',(int)$page->ID,esc_html($page->post_title.' (#'.$page->ID.')'));
        ?></select></label>
        <label><?php echo esc_html(sb_i('Ansicht','View',__('View','smartbeaver'))); ?> <select data-width><option value="390"><?php echo esc_html(sb_i('Mobil','Mobile',__('Mobile','smartbeaver'))); ?></option><option value="1280">Desktop</option></select></label>
        <button type="button" class="button" data-mode="preview">Rendering prüfen</button>
        </div>
        <p role="alert"></p>
        <div data-report></div>
        <div data-frame style="overflow:auto;max-height:640px;margin-top:12px"></div>
    </div>
    <?php
}

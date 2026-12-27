<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Only redirect a former public URL if WordPress could not resolve it itself.
function sb_former_url($url){
    $path=wp_parse_url($url,PHP_URL_PATH)?:'/';
    parse_str((string)wp_parse_url($url,PHP_URL_QUERY),$args);
    foreach(['page_id','p'] as $name){
        if(isset($args[$name])&&is_scalar($args[$name]))return $path.'?'.$name.'='.absint($args[$name]);
    }
    return $path;
}
add_action('template_redirect',static function(){
    if(!is_404()||!in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true))return;
    $key=sb_former_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']??'')));
    $id=get_option('smartbeaver_ps_type_redirects',[])[$key]??0;
    $post=$id?get_post($id):null;
    if(!$post||$post->post_status!=='publish'||$post->post_password!==''||!in_array($post->post_type,['page','post'],true))return;
    $url=get_permalink($post);
    if($url&&sb_former_url($url)!==$key&&wp_safe_redirect($url,302,'SmartBeaver'))exit;
},5);

if(!is_admin())return;
function sb_type_label($type){
    return $type==='page'?sb_i('Seite','Page',__('Page','smartbeaver')):sb_i('Beitrag','Post',__('Post','smartbeaver'));
}
function sb_conversion_plan($id){
    $p=$id?get_post($id):null;
    if(!$p||!in_array($p->post_type,['page','post'],true)||!in_array($p->post_status,['publish','draft','pending','private','future'],true))
        return new \WP_Error('missing',sb_i('Inhalt nicht verfügbar.','Content unavailable.',__('Content unavailable.','smartbeaver')));
    $from=$p->post_type;
    $to=$from==='post'?'page':'post';
    $cap=get_post_type_object($to)->cap;
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!current_user_can($cap->create_posts)
        ||((int)$p->post_author!==get_current_user_id()&&!current_user_can($cap->edit_others_posts))
        ||(!in_array($p->post_status,['draft','pending'],true)&&!current_user_can($cap->publish_posts)))
        return new \WP_Error('rights',sb_i('Keine Berechtigung.','Insufficient permissions.',__('Insufficient permissions.','smartbeaver')));
    $role=array_search($id,pages(),true);
    $reserved=[(int)get_option('page_on_front'),(int)get_option('page_for_posts'),(int)get_option('wp_page_for_privacy_policy'),(int)configuration()['imprint'],(int)(form_binding()['page']??0)];
    if(in_array($id,$reserved,true)||($role&&!str_starts_with($role,'series-')))
        return new \WP_Error('reserved',sb_i('Diese Seite hat eine feste Funktion. Ändere zuerst die Zuordnung.','This page has a dedicated role. Change its assignment first.',__('This page has a dedicated role. Change its assignment first.','smartbeaver')));
    if($p->post_parent||($from==='page'&&get_posts(['post_type'=>'page','post_parent'=>$id,'post_status'=>array_keys(get_post_stati()),'numberposts'=>1,'fields'=>'ids'])))
        return new \WP_Error('parent',sb_i('Bitte zuerst die über- oder untergeordneten Seiten neu zuordnen.','Reassign parent or child pages first.',__('Reassign parent or child pages first.','smartbeaver')));
    if(function_exists('wp_check_post_lock')&&wp_check_post_lock($id))
        return new \WP_Error('locked',sb_i('Wird gerade bearbeitet. Bitte später erneut prüfen.','Editing in progress. Please try again later.',__('Editing in progress. Please try again later.','smartbeaver')));
    if($p->post_name!==''&&wp_unique_post_slug($p->post_name,$id,'publish',$to,0)!==$p->post_name)
        return new \WP_Error('slug',sb_i('Die Zieladresse ist belegt. Bitte zuerst die Titelform ändern.','This slug is in use. Change the slug first.',__('This slug is in use. Change the slug first.','smartbeaver')));
    $candidate=clone $p;
    $candidate->post_type=$to;
    $old=get_permalink($p);
    $new=get_permalink($candidate);
    if(!$old||!$new)return new \WP_Error('url',sb_i('Adresse nicht verfügbar.','Address unavailable.',__('Address unavailable.','smartbeaver')));
    $items=[];
    foreach(wp_get_associated_nav_menu_items($id,'post_type') as $item){
        if(in_array(get_post_status($item),['publish','draft','pending','private'],true)
            &&get_post_meta($item,'_menu_item_object',true)===$from)$items[]=(int)$item;
    }
    if($items&&!current_user_can('edit_theme_options'))return new \WP_Error('menu',sb_i('Berechtigung für Menüs erforderlich.','Menu permissions required.',__('Menu permissions required.','smartbeaver')));
    sort($items);
    $plan=compact('id','from','to','old','new','items','role');
    $plan['revision']=hash('sha256',serialize([$plan,$p->post_title,$p->post_modified_gmt,$p->post_status,$p->post_content,$p->post_password]));
    return $plan;
}
function sb_apply_type($id,$revision){
    $plan=sb_conversion_plan($id);
    if(is_wp_error($plan))return $plan;
    if($plan['revision']!==$revision)return new \WP_Error('stale',sb_i('Inhalt geändert. Bitte erneut prüfen.','Content changed. Review it again.',__('Content changed. Review it again.','smartbeaver')));
    $before=get_post($id);
    $from=$plan['from'];
    $to=$plan['to'];
    $categories=wp_get_object_terms($id,'category',['fields'=>'ids']);
    if(is_wp_error($categories))return $categories;
    $changed=[];
    $addCategory=$to==='post'&&!$categories;
    // Keep block markup, dates, revisions, fields, media and the object ID intact.
    if(!set_post_type($id,$to))return new \WP_Error('write',sb_i('Typ konnte nicht geändert werden.','Could not change the type.',__('Could not change the type.','smartbeaver')));
    $ok=true;
    if($addCategory){
        $added=wp_set_post_categories($id,[(int)get_option('default_category')]);
        $ok=!is_wp_error($added)&&!empty($added);
    }
    foreach($plan['items'] as $item){
        if(!$ok||!update_post_meta($item,'_menu_item_object',$to,$from)){$ok=false;break;}
        $changed[]=$item;
        clean_post_cache($item);
    }
    if(!$ok||get_post_type($id)!==$to){
        foreach($changed as $item)update_post_meta($item,'_menu_item_object',$from,$to);
        set_post_type($id,$from);
        if($addCategory)wp_set_object_terms($id,[],'category');
        clean_post_cache($before);
        return new \WP_Error('write',sb_i('Umwandlung fehlgeschlagen. Bitte Inhalt und Menüs prüfen.','Conversion failed. Check the content and menus.',__('Conversion failed. Check the content and menus.','smartbeaver')));
    }
    clean_post_cache($before);
    foreach(['category','post_tag'] as $tax){
        $terms=wp_get_object_terms($id,$tax,['fields'=>'tt_ids']);
        if(!is_wp_error($terms)&&$terms)wp_update_term_count_now($terms,$tax);
    }
    foreach(['page','post'] as $type)foreach(['','readable'] as $perm)wp_cache_delete(_count_posts_cache_key($type,$perm),'counts');
    if($before->post_status==='publish'&&$before->post_password===''){
        $routes=get_option('smartbeaver_ps_type_redirects',[]);
        $old=sb_former_url($plan['old']);
        $new=sb_former_url(get_permalink($id));
        unset($routes[$new]);
        if($old!==$new)$routes[$old]=$id;
        update_option('smartbeaver_ps_type_redirects',$routes,false);
    }
    delete_transient(BASE.'_stories');
    return true;
}

function sb_type_preview($id){
    $plan=sb_conversion_plan($id);
    if(is_wp_error($plan)){echo '<p role="status">'.esc_html($plan->get_error_message()).'</p>';return;}
    $post=get_post($id);
    echo '<article class="sb-entry"><h3>'.esc_html($post->post_title).' · #'.esc_html($id).'</h3>';
    echo '<p><strong>'.esc_html(sb_type_label($plan['from'])).' → '.esc_html(sb_type_label($plan['to'])).'</strong> · '.esc_html(get_post_status_object($post->post_status)->label).'</p>';
    if($post->post_status==='publish'){
        echo '<p style="overflow-wrap:anywhere">'.esc_html($plan['old']);
        if($plan['old']!==$plan['new']){
            echo '<br>→ '.esc_html($plan['new']).'</p><p>'.esc_html(sb_i('Die Zieladresse ist eine Vorschau. Prüfe manuelle Links und Blockmenüs nach der Umwandlung.','The new address is an estimate. Check manual links and block menus after conversion.',__('The new address is an estimate. Check manual links and block menus after conversion.','smartbeaver')));
        }
        echo '</p>';
    }
    echo '<p>'.esc_html(sb_i('Verknüpfte klassische Menüeinträge','Linked classic menu items',__('Linked classic menu items','smartbeaver'))).' · '.count($plan['items']).'</p>';
    if($plan['role'])echo '<p>'.esc_html(sb_i('Serie bleibt zugeordnet','Series remains assigned',__('Series remains assigned','smartbeaver'))).' · '.count(gallery_ids($plan['role'])).esc_html(sb_i(' Fotos',' photos')).'</p>';
    echo '<p>'.($plan['to']==='post'
        ?esc_html(sb_i('Veröffentlichte Beiträge können im Blog und im RSS-Feed erscheinen. Ohne Kategorie greift die WordPress-Standardkategorie.','Published posts can appear in the blog and RSS feed. WordPress adds the default category if none is set.',__('Published posts can appear in the blog and RSS feed. WordPress adds the default category if none is set.','smartbeaver')))
        :esc_html(sb_i('Als Seite erscheint dieser Inhalt nicht mehr im Beitragsarchiv. Kategorien und Schlagwörter bleiben gespeichert.','Pages leave the post archive. Categories and tags stay stored.',__('Pages leave the post archive. Categories and tags stay stored.','smartbeaver')))).'</p>';
    sb_manage_form('convert',(string)$id);
    echo '<input type="hidden" name="revision" value="'.esc_attr($plan['revision']).'"><button type="submit" class="button button-primary" data-confirm="'.esc_attr(sb_i('Diesen Inhalt jetzt umwandeln?','Convert this item now?',__('Convert this item now?','smartbeaver'))).'">'.
        ($plan['to']==='post'?esc_html(sb_i('In Beitrag umwandeln','Convert to post',__('Convert to post','smartbeaver'))):esc_html(sb_i('In Seite umwandeln','Convert to page',__('Convert to page','smartbeaver')))).'</button></form></article>';
}
function sb_types_panel(){
    ?>
    <h2><?php echo esc_html(sb_i('Seiten und Beiträge umwandeln','Convert pages and posts',__('Convert pages and posts','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Wähle einen Inhalt aus und prüfe die Änderungen. ID, Titel, Fotos, Text und Veröffentlichungsstatus bleiben erhalten.','Select one item and review the changes. Its ID, title, photos, text and publication status stay the same.',__('Select one item and review the changes. Its ID, title, photos, text and publication status stay the same.','smartbeaver'))); ?></p>
    <form class="sb-tools" data-type-search>
        <select name="kind" aria-label="<?php echo esc_attr(sb_i('Inhaltstyp','Content type',__('Content type','smartbeaver'))); ?>"><option value="page"><?php echo esc_html(sb_i('Seite → Beitrag','Page → Post',__('Page → Post','smartbeaver'))); ?></option><option value="post"><?php echo esc_html(sb_i('Beitrag → Seite','Post → Page',__('Post → Page','smartbeaver'))); ?></option></select>
        <input type="search" name="query" aria-label="<?php echo esc_attr(sb_i('Suche','Search',__('Search','smartbeaver'))); ?>" placeholder="<?php echo esc_attr(sb_i('Titel oder ID','Title or ID',__('Title or ID','smartbeaver'))); ?>">
        <button class="button"><?php echo esc_html(sb_i('Suchen','Search',__('Search','smartbeaver'))); ?></button>
    </form>
    <div data-type-result aria-live="polite"></div>
    <?php
}
add_action('wp_ajax_smartbeaver_ps_types',static function(){
    check_ajax_referer('smartbeaver_ps_types','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    $id=absint($_POST['id']??0);
    $type=sb_post_text($_POST,'kind')==='post'?'post':'page';
    $search=sanitize_text_field(wp_unslash($_POST['query']??''));
    $page=max(1,absint($_POST['list_page']??1));
    ob_start();
    if($id)sb_type_preview($id);
    else{
        $args=['post_type'=>$type,'post_status'=>['publish','draft','private','pending','future'],'posts_per_page'=>12,'paged'=>$page,
            'orderby'=>['title'=>'ASC','ID'=>'ASC'],'update_post_meta_cache'=>false,'update_post_term_cache'=>false];
        if(ctype_digit($search))$args['post__in']=[(int)$search];
        elseif($search!==''){$args['s']=$search;$args['search_columns']=['post_title'];}
        $query=new \WP_Query($args);
        $found=false;
        foreach($query->posts as $p){
            if(!current_user_can('edit_post',$p->ID))continue;
            $found=true;
            echo '<div class="sb-entry sb-tools"><strong>'.esc_html($p->post_title?:sb_i('Ohne Titel','Untitled',__('Untitled','smartbeaver'))).'</strong> · #'.absint($p->ID).' · '.esc_html(get_post_status_object($p->post_status)->label);
            echo '<button type="button" class="button" data-type-check="'.absint($p->ID).'">'.esc_html(sb_i('Prüfen','Review',__('Review','smartbeaver'))).'</button></div>';
        }
        if(!$found)echo '<p>'.esc_html(sb_i('Keine Treffer.','No results.',__('No results.','smartbeaver'))).'</p>';
        foreach([-1,1] as $step)if($page+$step>0&&$page+$step<=$query->max_num_pages)
            echo '<button type="button" class="button" data-type-page="'.(esc_attr($page)+$step).'">'.($step>0?esc_html(sb_i('Weiter','Next',__('Next','smartbeaver'))):esc_html(sb_i('Zurück','Previous',__('Previous','smartbeaver')))).'</button> ';
    }
    wp_send_json_success(ob_get_clean());
});

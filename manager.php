<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_manage_form($op,$key=''){
    echo '<form method="post" class="sb-tools" action="'.esc_url(admin_url('admin-post.php')).'">
        <input type="hidden" name="action" value="ps_manage">
        <input type="hidden" name="op" value="'.esc_attr($op).'">
        <input type="hidden" name="key" value="'.esc_attr($key).'">';
    wp_nonce_field('ps_manage_'.$op.'_'.$key,'_wpnonce',false);
}
function sb_go($tab){
    sb_clear_cache();
    wp_safe_redirect(admin_url('admin.php?page=ps-studio&sb_done=1#'.$tab));
    exit;
}
function sb_require($ok,$de='Bitte neu laden und erneut prüfen.',$en='Reload and check again.'){
    if(!$ok)wp_die(esc_html(sb_i($de,$en)),'',['response'=>409]);
}
function sb_series_create($title){
    sb_require(current_user_can('manage_options')&&current_user_can('edit_posts')&&$title!=='');
    $id=wp_insert_post(wp_slash(['post_type'=>'post','post_status'=>'draft','post_title'=>$title,'post_content'=>sb_series_block_markup(),
        'meta_input'=>[SB_SERIES_PLACED=>'1']]),true);
    sb_require(!is_wp_error($id)&&$id);
    sb_require(sb_assign_series($id)!=='');
    return $id;
}
function sb_audit($key){
    $id=pages()[$key]??0;
    $ids=gallery_ids($key);
    $cfg=get_option('ps_grid',[])+sb_grid_defaults();
    $files=$key==='home'?$cfg['grid_home_files']:(sb_page_config($id)['grid_files']??$cfg['grid_files']);
    $out=['total'=>count($ids),'ready'=>0,'missing'=>[],'size'=>[],'alt'=>[],'unverified'=>[],
          'mapped'=>$id&&role($id)===$key&&!in_array(get_post_status($id),['trash','auto-draft'],true)];
    sb_prime_photos($ids);
    foreach($ids as $photo){
        if(!wp_attachment_is_image($photo)||get_post_status($photo)==='trash'||!sb_full($photo)){
            $out['missing'][]=$photo; continue;
        }
        if(sb_gallery_saved_alt($photo)==='')$out['alt'][]=$photo;
        $path=get_attached_file($photo,true);
        if(!sb_local_path($path))$out['unverified'][]=$photo;
        elseif($files==='auto'){
            $meta=wp_get_attachment_metadata($photo);
            $large=$meta['sizes']['large']['file']??'';
            if($large&&!sb_local_path(dirname($path).'/'.wp_basename($large)))$out['size'][]=$photo;
        }
        if($files!=='auto'&&!sb_sources($photo,explode(',',$files))){
            $out['size'][]=$photo; continue;
        }
        $out['ready']++;
    }
    return $out;
}
function sb_audit_panel(){
    $issues=0;
    $reports=[];
    foreach(array_merge(isset(pages()['home'])?['home']:[],series_keys()) as $key){
        $r=sb_audit($key);
        $reports[$key]=$r;
        if(!$r['mapped']||!$r['ready']||$r['ready']!==$r['total']||$r['size']||$r['alt']||$r['unverified'])$issues++;
    }
    echo '<p role="status">'.count($reports).esc_html(sb_i(' Galerien geprüft · Hinweise bei ',' galleries checked · With notices ')).esc_html($issues).'</p>';
    foreach($reports as $key=>$r){
        $id=pages()[$key]??0;
        $title=$key==='home'?sb_i('Startseite','Homepage'):get_the_title($id);
        echo '<article class="sb-entry"><div class="sb-tools"><strong>'.esc_html($title?:$key).'</strong><span class="sb-chip'.(!$r['ready']||!$r['mapped']?' sb-alert':'').'">'.esc_html($r['ready']).' / '.esc_html($r['total']).esc_html(sb_i(' ausgewählt und passend',' eligible')).'</span></div>';
        if(!$r['mapped'])echo '<p>'.esc_html(sb_i('Seitenzuordnung fehlt oder ist ungültig.','Missing or invalid page mapping.')).'</p>';
        if(!$r['total']){
            echo '<p>'.esc_html(sb_i('Leere Auswahl.','Empty selection.'));
            echo '</p>';
        }
        foreach(['missing'=>sb_i('Medium fehlt','Missing media'),'size'=>sb_i('Passende Datei fehlt','Matching file missing'),
            'alt'=>sb_i('Automatischer Alternativtext','Automatic alt text'),'unverified'=>sb_i('Hauptdatei lokal nicht gefunden · CDN prüfen','Main file not found locally · check CDN')] as $kind=>$label){
            if(!$r[$kind])continue;
            echo '<details><summary>'.esc_html($label).' ('.count($r[$kind]).')</summary>';
            if($kind==='alt'){
                echo '<p>'.esc_html(sprintf(sb_i('Diese Bilder verwenden den Modell- und Seriennamen, sofern eingetragen. Ohne Seriennamen gilt „%s“. Öffne ein Bild, um einen eigenen Alternativtext einzutragen.','These images use the model and series names when available. Without a series name, they use “%s”. Open an image to enter your own alt text.'),sb_gallery_alt_default($key))).'</p>';
            }
            foreach($r[$kind] as $photo){
                $url=get_edit_post_link($photo,'raw');
                echo $url?'<a target="_blank" rel="noopener" href="'.esc_url($url).'">#'.(int)$photo.' '.esc_html(get_the_title($photo)).'</a> ':'#'.(int)$photo.' ';
            }
            echo '</details>';
        }
        sb_series_links($key);
        sb_featured_image_form($id,'series');
        echo '</article>';
    }
}
function sb_series_links($key){
    $id=pages()[$key]??0;
    echo '<div class="sb-tools"><button type="button" class="button" data-photos="'.esc_attr($key).'">'.esc_html(sb_i('Fotos bearbeiten','Edit photos')).'</button>';
    if($id&&role($id)===$key&&current_user_can('edit_post',$id)){
        echo '<a href="'.esc_url(get_edit_post_link($id,'raw')).'">'.(get_post_type($id)==='post'?esc_html(sb_i('Beitrag bearbeiten','Edit post')):esc_html(sb_i('Seite bearbeiten','Edit page'))).'</a>';
        if(url($key))echo '<button type="button" class="button-link" data-preview-page="'.esc_attr($id).'">'.esc_html(sb_i('Live-Vorschau','Live preview')).'</button>';
    }
    echo '</div>';
}
function sb_series_panel(){
    echo '<h2>'.esc_html(sb_i('Serien verwalten','Manage series')).'</h2><p>'.esc_html(sb_i('Neue Serien werden als WordPress-Beitrag im Entwurf angelegt. Unter „Galerien & Reihenfolge“ wählst du Fotos aus. Den Menüplatz änderst du unter „Navigation“.','New series start as draft WordPress posts. Choose photos in Galleries & order and set the menu position in Navigation.')).'</p>';
    if(sb_admin_query_flag('series_saved'))echo '<p role="status">'.esc_html(sb_i('Serientitel gespeichert.','Series title saved.')).'</p>';
    if(current_user_can('edit_posts')){
        sb_manage_form('create');
        echo '<label>'.esc_html(sb_i('Neue Serie','New series')).' <input type="text" name="title" maxlength="160" required></label><button class="button button-primary">'.esc_html(sb_i('Entwurf anlegen','Create draft')).'</button></form>';
    }
    $existing=get_posts([
        'post_type'=>['page','post'],'post_status'=>'publish','has_password'=>false,
        'numberposts'=>30,'orderby'=>'modified','update_post_term_cache'=>false,
    ]);
    $existing=array_filter($existing,static fn($post)=>sb_standalone_gallery_ids($post)!==[]);
    if($existing){
        echo '<details class="sb-entry"><summary>'.esc_html(sb_i('Vorhandene Fotogalerie übernehmen','Bring an existing photo gallery into SmartBeaver')).'</summary>';
        sb_manage_form('adopt_gallery');
        echo '<label>'.esc_html(sb_i('Seite oder Beitrag','Page or post')).' <select name="gallery_id" required><option value="">'.esc_html(sb_i('Bitte auswählen','Select a gallery')).'</option>';
        foreach($existing as $post){
            $kind=$post->post_type==='page'?sb_i('Seite','Page'):sb_i('Beitrag','Post');
            echo '<option value="'.absint($post->ID).'">'.esc_html(($post->post_title?:'#'.$post->ID).' · '.$kind.' #'.$post->ID).'</option>';
        }
        echo '</select></label><button class="button">'.esc_html(sb_i('Als Serie ins Hauptmenü übernehmen','Add series to the main menu')).'</button></form></details>';
    }
    foreach(series_keys() as $key){
        $id=pages()[$key];
        $page=get_post($id);
        if(!$page||!in_array($page->post_type,['page','post'],true)||$page->post_status==='trash')continue;
        echo '<article class="sb-entry"><div class="sb-tools"><strong>'.esc_html($page->post_title).'</strong><span class="sb-chip">'.esc_html(sb_type_label($page->post_type)).' · '.esc_html(get_post_status_object($page->post_status)->label??$page->post_status).'</span> '.count(gallery_ids($key)).esc_html(sb_i(' Fotos',' photos')).'</div>';
        sb_series_links($key);
        if(current_user_can('edit_post',$id)&&role($id)===$key){
            echo '<details><summary>'.esc_html(sb_i('Titel und Veröffentlichung','Title and publication')).'</summary>';
            sb_manage_form('series',$key);
            echo '<input type="hidden" name="revision" value="'.esc_attr(sb_page_rev($page)).'"><input aria-label="'.esc_attr(sb_i('Titel','Title')).'" type="text" maxlength="160" name="title" value="'.esc_attr($page->post_title).'" required>
                <button class="button" name="mode" value="rename">'.esc_html(sb_i('Titel speichern','Save title')).'</button>';
            if(current_user_can(get_post_type_object($page->post_type)->cap->publish_posts)&&$page->post_status==='draft'&&!$page->post_password){
                echo '<button class="button button-primary" name="mode" value="publish" data-confirm="'.esc_attr(sb_i('Serie mit den gespeicherten Bildern veröffentlichen?','Publish series with the saved photos?')).'">'.esc_html(sb_i('Veröffentlichen','Publish')).'</button>';
            }
            echo '</form></details>';
        }
        echo '</article>';
    }
}
function sb_page_rev($page){
    return hash('sha256',serialize([$page->post_title,$page->post_modified_gmt,$page->post_status,gallery_ids(role($page->ID))]));
}
function sb_change_series($key,$title,$mode,$revision){
    $id=pages()[$key]??0;
    $page=get_post($id);
    sb_require($id&&$page&&in_array($key,series_keys(),true)&&role($id)===$key&&current_user_can('edit_post',$id)
        &&sb_page_rev($page)===$revision&&$title!==''&&in_array($mode,['rename','publish'],true));
    $change=['ID'=>$id,'post_title'=>$title];
    if($mode==='publish'){
        sb_require(current_user_can(get_post_type_object($page->post_type)->cap->publish_posts)&&$page->post_status==='draft'&&!$page->post_password);
        $report=sb_audit($key);
        sb_require($report['ready']>0,'Zuerst Fotos mit passender Bildgröße auswählen.','Select photos with an available image size first.');
        $change['post_status']='publish';
    }
    sb_require(!is_wp_error(wp_update_post(wp_slash($change),true)));
    if($mode==='publish')sb_require(get_post_status($id)==='publish');
    $saved=get_post($id);
    return ['revision'=>sb_page_rev($saved),'title'=>$saved->post_title];
}

const SB_DESIGN_KEYS=['background','buttons','backdrop','type','grid','links','sticky_nav'];
function sb_design_state(){
    $data=[];
    foreach(SB_DESIGN_KEYS as $name)$data[$name]=get_option('ps_'.$name,false);
    return $data;
}
// One entry per request, including changes made by presets and tab saves.
function sb_design_before($value,$old){
    static $done=false;
    if(!$done&&$value!==$old&&current_user_can('manage_options')){
        $done=true;
        sb_require(sb_remember('design',sb_design_state()));
    }
    return $value;
}
(static function(){
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter for the existing SmartBeaver settings stored with the ps_ prefix.
    foreach(SB_DESIGN_KEYS as $name)add_filter('pre_update_option_ps_'.$name,__NAMESPACE__.'\\sb_design_before',10,2);
})();

function sb_history_rev($key){
    return hash('sha256',serialize($key==='design'?sb_design_state():gallery_ids($key)));
}
function sb_restore($key,$uid,$revision){
    $entry=get_option('ps_history',[])[$key][$uid]??null;
    sb_require($entry&&sb_history_rev($key)===$revision);
    $data=$entry['data'];
    if($key==='design'){
        sb_require(current_user_can('edit_theme_options'));
        $current=sb_design_state();
        sb_require(array_keys($data)===array_keys($current));
        sb_remember('design',$current);
        foreach($data as $name=>$value){
            if($value===false)delete_option('ps_'.$name);
            else update_option('ps_'.$name,$value,false);
        }
        sb_require(sb_design_state()===$data);
    }else{
        sb_require(in_array($key,array_merge(['home'],series_keys()),true));
        foreach($data as $id)sb_require(wp_attachment_is_image($id)&&current_user_can('read_post',$id)&&get_post_status($id)!=='trash',
            'Bild fehlt. Die aktuelle Galerie bleibt erhalten.','Missing image. Your current gallery is unchanged.');
        $all=get_option('ps_photos',[]);
        $all[$key]=$data;
        save_galleries($all);
        sb_require(gallery_ids($key)===$data);
    }
}
function sb_history_panel(){
    echo '<h2>'.esc_html(sb_i('Versionsverlauf','Version history')).'</h2><p>'.esc_html(sb_i('Bis zu zehn frühere Stände je Galerie und für das globale Design, ab der ersten Änderung. Wiederherstellen übernimmt die Bildliste als manuelle Auswahl oder das globale SmartBeaver-Design. Seiteninhalte, Theme-Einstellungen, Fokus und Serienabstände bleiben unverändert.','Up to ten previous versions per gallery and for global design, starting with the first change. Restore sets a manual photo selection or the global SmartBeaver design. Page content, theme settings, focus and series overrides stay unchanged.')).'</p>';
    $log=get_option('ps_history',[]);
    if(!$log)echo '<p>'.esc_html(sb_i('Noch keine früheren Stände.','No earlier versions yet.')).'</p>';
    foreach(array_merge(['design','home'],series_keys()) as $key){
        if(empty($log[$key]))continue;
        $title=$key==='design'?'Design':($key==='home'?sb_i('Startseite','Homepage'):get_the_title(pages()[$key]));
        echo '<details class="sb-entry"><summary>'.esc_html($title).' · '.count($log[$key]).'</summary>';
        $revision=sb_history_rev($key);
        foreach($log[$key] as $uid=>$entry){
            $data=$entry['data'];
            $user=get_userdata($entry['user']);
            echo '<div class="sb-entry"><strong>'.esc_html(wp_date('d.m.Y H:i:s',$entry['time']).' · '.($user->display_name??'–')).'</strong>';
            if($key==='design'){
                echo ' · '.esc_html(($data['backdrop']['color']??'#ffffff').' · '.($data['grid']['grid_layout']??'masonry').' · '.($data['type']['body']??'Theme'));
            }else{
                echo ' · '.count($data).esc_html(sb_i(' Fotos',' photos')).'<div class="sb-strip">';
                foreach($data as $id)echo wp_get_attachment_image($id,'thumbnail',false,['loading'=>'lazy','sizes'=>'48px'])?:'#'.(int)$id;
                echo '</div>';
            }
            sb_manage_form('restore',$key);
            echo '<input type="hidden" name="uid" value="'.esc_attr($uid).'"><input type="hidden" name="revision" value="'.esc_attr($revision).'"><button class="button" data-confirm="'.esc_attr(sb_i('Diesen Stand sofort wiederherstellen?','Restore this version now?')).'">'.esc_html(sb_i('Wiederherstellen','Restore')).'</button></form></div>';
        }
        echo '</details>';
    }
}
function sb_library_panel(){
    echo '<h2>'.esc_html(sb_i('Designbibliothek','Design library')).'</h2><p>'.esc_html(sb_i('Speichere die Einstellungen als eigenes Design. Laden ändert nur die Vorschau. „Vorlage anwenden“ übernimmt das Design für das Portfolio.','Save settings under a name. Load for preview, then select Apply preset to change the portfolio.')).'</p>';
    sb_manage_form('store');
    echo '<input type="hidden" name="design"><label>'.esc_html(sb_i('Designname','Design name')).' <input type="text" name="title" maxlength="60" required></label><button id="sb-store" class="button button-primary">'.esc_html(sb_i('Design ablegen','Save design')).'</button></form>';
    foreach(get_option('ps_library',[]) as $uid=>$item){
        echo '<div class="sb-entry">';
        sb_manage_form('remove',$uid);
        echo '<span class="sb-swatch" style="background:'.esc_attr(sanitize_hex_color($item['design']['fields']['color'])?:'#fff').'"></span><strong>'.esc_html($item['title']).'</strong> '.esc_html(wp_date('d.m.Y H:i',$item['time'])).'
        <button type="button" class="button" data-cover="'.esc_url(wp_get_attachment_image_url($item['design']['cover']??0,'large')?:'').'" data-library="'.esc_attr(wp_json_encode($item['design'])).'">'.esc_html(sb_i('Laden','Load')).'</button>
        <button class="button-link" data-confirm="'.esc_attr(sb_i('Gespeichertes Design entfernen?','Remove saved design?')).'">'.esc_html(sb_i('Entfernen','Remove')).'</button></form></div>';
    }
}
function sb_library_change($op,$key,$title){
    sb_require(current_user_can('edit_theme_options'));
    $library=get_option('ps_library',[]);
    if($op==='store'){
        sb_require($title!==''&&strlen($title)<=240&&count($library)<30,'Name erforderlich. Maximal 30 Designs.','Enter a name. Maximum 30 designs.');
        sb_design(false);
        $data=sb_data('design');
        $data['cover']=sb_library_cover($data);
        sb_require(strlen(wp_json_encode($data))<=65536);
        $library=[wp_generate_uuid4()=>['title'=>$title,'time'=>time(),'design'=>$data]]+$library;
    }else{
        sb_require($op==='remove'&&isset($library[$key]));
        unset($library[$key]);
    }
    sb_require(update_option('ps_library',$library,false));
}
add_action('admin_post_ps_manage',static function(){
    sb_require(current_user_can('manage_options'));
    $op=sanitize_key($_POST['op']??'');
    $key=sanitize_key($_POST['key']??'');
    check_admin_referer('ps_manage_'.$op.'_'.$key);
    $title=sanitize_text_field(wp_unslash($_POST['title']??''));
    $rev=sb_post_text('revision');
    switch($op){
        case 'create':sb_series_create($title);sb_go('series');break;
        case 'adopt_gallery':
            $id=absint(sb_post_text('gallery_id'));
            require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
            sb_require(\WP_Upgrader::create_lock('ps_import_series_publish',60));
            try{
                $result=sb_import_convert_gallery($id?get_post($id):null);
            }finally{
                \WP_Upgrader::release_lock('ps_import_series_publish');
            }
            if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['response'=>409,'back_link'=>true]);
            wp_safe_redirect(admin_url('admin.php?page=ps-studio&sb_done=1&sb_gallery=series-'.$id.'#photos'));
            exit;
        case 'series':
            $mode=sb_post_text('mode');
            $saved=sb_change_series($key,$title,$mode,$rev);
            if($mode==='rename'){
                sb_clear_cache();
                sb_saved(admin_url('admin.php?page=ps-studio&series_saved=1#series'),$saved);
            }
            sb_go('series');break;
        case 'restore':sb_restore($key,sanitize_key($_POST['uid']??''),$rev);sb_go('history');break;
        case 'store':case 'remove':sb_library_change($op,$key,$title);sb_go('design');break;
        case 'convert':
            $result=sb_apply_type(absint($key),$rev);
            if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['response'=>409,'back_link'=>true]);
            sb_go('types');break;
        case 'updates':sb_update_settings();sb_go('updates');break;
        default:wp_die('400');
    }
});
add_action('wp_ajax_ps_history',static function(){
    check_ajax_referer('ps_history','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    ob_start();sb_history_panel();wp_send_json_success(ob_get_clean());
});
add_action('wp_ajax_ps_audit',static function(){
    check_ajax_referer('ps_audit','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    ob_start();sb_audit_panel();wp_send_json_success(ob_get_clean());
});

function sb_focus_set($id,$x,$y){
    sb_require(current_user_can('manage_options')&&current_user_can('edit_post',$id)&&wp_attachment_is_image($id));
    $point=[];
    foreach([$x,$y] as $v){
        $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100]]);
        sb_require($n!==false);
        $point[]=$n;
    }
    update_post_meta($id,'_ps_focus',$point);
    sb_require(get_post_meta($id,'_ps_focus',true)===$point);
    sb_clear_cache();
    return $point;
}
function sb_focus_labels($id){
    return [
        'ps_model_label'=>(string)get_post_meta($id,'_ps_model_label',true),
        'ps_series_label'=>(string)get_post_meta($id,'_ps_series_label',true),
    ];
}
function sb_focus_share_targets($id){
    $photo=esc_url_raw(sb_full($id)?:'',['https','http']);
    if($photo==='')return [];
    $galleries=[];
    foreach(pages() as $key=>$page){
        if($key!=='home'&&!str_starts_with($key,'series-'))continue;
        if(!$page||!in_array($id,array_map('intval',gallery_ids($key)),true)||role($page)!==$key)continue;
        $post=get_post($page);
        if(!$post||$post->post_status!=='publish'||$post->post_password!==''||!is_post_publicly_viewable($post))continue;
        $url=esc_url_raw(get_permalink($post),['https','http']);
        if($url==='')continue;
        $galleries[]=[
            'name'=>$key==='home'?sb_i('Startseite','Homepage'):sb_i('Galerie','Gallery').' · '.get_the_title($post),
            'url'=>$url,'title'=>html_entity_decode(wp_strip_all_tags(get_the_title($post)),ENT_QUOTES,'UTF-8'),
        ];
    }
    if(!$galleries)return [];
    $targets=array_merge([['name'=>sb_i('Dieses Foto','This photo'),'url'=>$photo,'title'=>get_bloginfo('name')]],$galleries);
    $profiles=get_option('ps_social_profiles',[]);
    foreach($targets as &$target)$target['links']=sb_studio_share_links($target['url'],$profiles);
    unset($target);
    return $targets;
}
function sb_focus_views($id,$selection=null){
    $views=[];
    $grid=get_option('ps_grid',[])+sb_grid_defaults();
    $formats=sb_clean_formats($grid['grid_home_clean_formats']);
    $default_format=sb_home_default_format($grid['grid_home_default_format'],$formats);
    foreach(pages() as $key=>$page){
        $home=$key==='home';
        if(!$home&&!str_starts_with($key,'series-'))continue;
        $post=$page?get_post($page):null;
        if(!$post||$post->post_status!=='publish'||$post->post_password!=='')continue;
        $ids=array_map('intval',$selection[$key]??gallery_ids($key));
        if(!in_array($id,$ids,true)||role($page)!==$key)continue;
        $settings=sb_source_settings($key,$sizes,$page,count($ids));
        // The home frame depends on the visible index and the length of the last column.
        if(!$home)$ids=[$id];
        sb_prime_photos($ids);
        $index=null;
        $count=0;
        foreach($ids as $candidate){
            if(!sb_full($candidate)||!wp_attachment_is_image($candidate))continue;
        if(!sb_gallery_image($candidate,$settings,$sizes,'',$count,1))continue;
            if($candidate===$id)$index=$count;
            $count++;
        }
        if($index===null)continue;
        $view=$home?[
            'style'=>$grid['grid_home_style'],'phone'=>$grid['grid_home_phone'],'tablet'=>$grid['grid_home_tablet'],'index'=>$index,'count'=>$count,
            'rows'=>(int)$grid['grid_home_rows'],'scale'=>(int)$grid['grid_home_scale']/100,
            'cleanOriginal'=>$grid['grid_home_clean_photo_format']!=='homepage',
            'cleanFormats'=>$formats,'defaultFormat'=>$default_format==='auto'?sb_nearest_home_format($id,$formats):$default_format,
        ]:[
            'style'=>sb_page_config($page)['grid_layout']??$grid['grid_layout'],
            'title'=>get_the_title($page),
        ];
        if($settings&&$settings[0]===['thumbnail']){
            $thumb=wp_get_attachment_image_src($id,'thumbnail');
            if($thumb&&$thumb[2]>0&&!sb_ratio_ok(wp_get_attachment_metadata($id),$thumb[1],$thumb[2])){
                $view['thumb']=['url'=>$thumb[0],'ratio'=>$thumb[1]/$thumb[2]];
            }
        }
        $views[]=$view;
    }
    return $views;
}
function sb_focus_add_home($id,$revision){
    $page=pages()['home']??0;
    if(!$page||!current_user_can('manage_options')||!current_user_can('edit_post',$page)
        ||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id))return new \WP_Error('access');
    $current=sb_gallery_snapshot();
    if($revision!==sb_gallery_revision($current))return new \WP_Error('stale');
    $selected=get_option('ps_photos',[]);
    if(!in_array($id,$current['home'],true)){
        $current['home'][]=$id;
        $selected['home']=$current['home'];
        save_galleries($selected);
        if(get_option('ps_photos',[])!==$selected)return new \WP_Error('failed');
    }
    return ['home'=>$current['home'],'revision'=>sb_gallery_revision($current)];
}
add_action('wp_ajax_ps_focus',static function(){
    check_ajax_referer('ps_focus','nonce');
    $id=absint($_POST['id']??0);
    if(!$id||!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id))wp_send_json_error(null,403);
    $mode=sb_post_text('mode');
    if($mode==='share'){
        wp_send_json_success(sb_focus_share_targets($id));
    }
    if($mode==='save'){
        $labels=array_intersect_key(sb_post_array('labels'),sb_focus_labels($id));
        foreach($labels as $value)sb_require(is_string($value));
        if(isset($_POST['x'])||isset($_POST['y']))sb_focus_set($id,sb_post_text('x'),sb_post_text('y'));
        if(sb_update_attachment_labels($id,$labels))sb_clear_cache();
        $saved=sb_focus_labels($id);
        foreach($labels as $field=>$value)sb_require($saved[$field]===sanitize_text_field($value));
        wp_send_json_success(['labels'=>$saved]);
    }
    if($mode==='add_home'){
        $added=sb_focus_add_home($id,sb_post_text('gallery_revision'));
        if(is_wp_error($added))wp_send_json_error(null,$added->get_error_code()==='stale'?409:400);
        wp_send_json_success($added);
    }
    $selection=null;
    if(isset($_POST['photos'])){
        $reset=sb_post_array('reset');
        $photos=sb_post_array('photos');
        $selection=sb_gallery_changes($photos,$reset,sb_post_text('gallery_revision'));
        if(is_wp_error($selection))wp_send_json_error(null,409);
        if($reset)foreach(array_intersect_key($reset,pages(),$photos) as $key=>$enabled){
            if($enabled)$selection[$key]=[];
        }
    }
    wp_send_json_success([
        'url'=>wp_get_attachment_image_url($id,'full'),'point'=>get_post_meta($id,'_ps_focus',true)?:[50,50],
        'views'=>sb_focus_views($id,$selection),'labels'=>sb_focus_labels($id),
    ]);
});
function sb_manager_panel(){
    ?>
    <div class="hs-section" data-tab="series"><?php sb_series_panel(); ?></div>
    <div class="hs-section" data-tab="check" data-action="ps_audit" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_audit')); ?>">
        <h2><?php echo esc_html(sb_i('Galerie-Check','Gallery check')); ?></h2>
        <p><?php echo esc_html(sb_i('Prüft gespeicherte Zuordnungen, Bildgrößen und Alternativtexte. Die Prüfung verändert nichts. Externe Dateien lassen sich lokal nicht bestätigen.','Checks saved mappings, sizes and alternative text without making changes. Remote files cannot be verified locally.')); ?></p>
        <button type="button" class="button"><?php echo esc_html(sb_i('Erneut prüfen','Check again')); ?></button>
        <div aria-live="polite" id="sb-report"></div>
    </div>
    <div class="hs-section" data-tab="history" data-action="ps_history" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_history')); ?>" aria-live="polite"></div>
    <div class="hs-section" data-tab="types" data-action="ps_types" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_types')); ?>"><?php sb_types_panel(); ?></div>
    <div class="hs-section" data-tab="updates"><?php sb_updates_panel(); ?></div>
    <dialog id="sb-focus" aria-labelledby="sb-focus-title" data-action="ps_focus" data-nonce="<?php echo esc_attr(wp_create_nonce('ps_focus')); ?>">
        <div class="sb-focus-head">
            <h2 id="sb-focus-title"><?php echo esc_html(sb_i('Bildausschnitt festlegen','Set the crop')); ?></h2>
            <div class="sb-focus-controls">
                <?php if(!empty(pages()['home'])&&current_user_can('edit_post',pages()['home'])): ?>
                <button type="button" class="button" data-focus-home><?php echo esc_html(sb_i('Zur Startseite hinzufügen','Add to homepage')); ?></button>
                <?php endif; ?>
                <div class="sb-focus-pager">
                    <?php $previous=sb_i('Speichern und zum vorherigen Foto','Save and go to previous photo');$next=sb_i('Speichern und zum nächsten Foto','Save and go to next photo'); ?>
                    <button type="button" class="button" data-step="-1" aria-label="<?php echo esc_attr($previous); ?>" title="<?php echo esc_attr($previous); ?>">←</button>
                    <span aria-live="polite"></span>
                    <button type="button" class="button" data-step="1" aria-label="<?php echo esc_attr($next); ?>" title="<?php echo esc_attr($next); ?>">→</button>
                </div>
            </div>
        </div>
        <p><?php echo esc_html(sb_i('Ziehe den Kreis auf dein Motiv. Unter „Formate“ kannst du die Zuschnitte vergleichen. Beim Fotowechsel oder über „Fertig“ werden Ausschnitt und Namen gespeichert.','Drag the circle onto your subject. Compare crops under Formats. Switching photos or selecting Done saves the crop and names.')); ?></p>
        <div class="sb-focus-labels" hidden>
            <div class="sb-focus-label-fields">
                <?php foreach(['ps_model_label'=>sb_i('Modellname','Model name'),'ps_series_label'=>sb_i('Serienname','Series name')] as $field=>$label): ?>
                <label><?php echo esc_html($label); ?>
                    <input type="text" data-photo-label="<?php echo esc_attr($field); ?>" aria-describedby="sb-focus-label-help">
                </label>
                <?php endforeach; ?>
            </div>
            <p class="description" id="sb-focus-label-help"><?php echo esc_html(sb_i('Verwende nur zur Veröffentlichung freigegebene Namen. Bei leerem Seriennamen wird der Galeriename verwendet.','Use only names approved for publication. If the series name is blank, the gallery name is used.')); ?></p>
        </div>
        <div class="sb-crops" hidden>
            <div class="sb-original"><img alt="" draggable="false"><i></i></div>
            <div class="sb-preview-panel">
                <div class="sb-devices" role="group" aria-label="<?php echo esc_attr(sb_i('Vorschau','Preview')); ?>">
                    <?php foreach(['desktop'=>'Desktop','tablet'=>'iPad','smartphone'=>sb_i('Handy','Phone'),'image-crop'=>sb_i('Formate','Formats')] as $device=>$name): ?>
                    <button type="button" data-device="<?php echo esc_attr($device); ?>" aria-pressed="<?php echo $device==='desktop'?'true':'false'; ?>"><span class="dashicons dashicons-<?php echo esc_attr($device); ?>" aria-hidden="true"></span><?php echo esc_html($name); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="sb-dimensions"><span></span><button type="button" class="button-link" data-rotate hidden><?php echo esc_html(sb_i('Gerät drehen','Rotate device')); ?></button></div>
                <div class="sb-crop-samples" aria-live="polite"></div>
            </div>
        </div>
        <?php foreach(['x'=>'Horizontal','y'=>sb_i('Vertikal','Vertical')] as $axis=>$label): ?>
        <label><?php echo esc_html($label); ?> <input type="range" min="0" max="100" value="50" data-axis="<?php echo esc_attr($axis); ?>"><output></output></label>
        <?php endforeach; ?>
        <p role="status"></p>
        <div class="sb-tools"><button type="button" class="button" data-center><?php echo esc_html(sb_i('Mitte','Center')); ?></button>
        <button type="button" class="button" data-close-focus><?php echo esc_html(sb_i('Abbrechen','Cancel')); ?></button>
        <button type="button" class="button button-primary" data-save-focus><?php echo esc_html(sb_i('Fertig','Done')); ?></button></div>
    </dialog>
    <?php if(current_user_can('manage_options'))sb_focus_share_dialog(); ?>
    <?php
}

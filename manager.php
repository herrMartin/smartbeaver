<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

function sb_manage_form($op,$key=''){
    echo '<form method="post" class="sb-tools" action="'.esc_url(admin_url('admin-post.php')).'">
        <input type="hidden" name="action" value="smartbeaver_ps_manage">
        <input type="hidden" name="op" value="'.esc_attr($op).'">
        <input type="hidden" name="key" value="'.esc_attr($key).'">';
    wp_nonce_field('smartbeaver_ps_manage_'.$op.'_'.$key,'_wpnonce',false);
}
function sb_go($tab){
    sb_clear_cache();
    wp_safe_redirect(admin_url('admin.php?page=smartbeaver-studio&smartbeaver_sb_done=1#'.$tab));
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
    $cfg=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $files=$key==='home'?$cfg['grid_home_files']:(sb_page_config($id)['grid_files']??$cfg['grid_files']);
    $out=['total'=>count($ids),'ready'=>0,'missing'=>[],'size'=>[],'large'=>[],'alt'=>[],'unverified'=>[],
          'mapped'=>$id&&role($id)===$key&&!in_array(get_post_status($id),['trash','auto-draft'],true)];
    sb_prime_photos($ids);
    foreach($ids as $photo){
        if(!sb_full($photo)||!wp_attachment_is_image($photo)||get_post_status($photo)==='trash'){
            $out['missing'][]=$photo; continue;
        }
        if(sb_gallery_saved_alt($photo)==='')$out['alt'][]=$photo;
        $path=get_attached_file($photo,true);
        if(!sb_local_path($path))$out['unverified'][]=$photo;
        elseif($files==='auto'){
            $meta=wp_get_attachment_metadata($photo);
            $large=$meta['sizes']['large']['file']??'';
            if($large&&!sb_local_path(dirname($path).'/'.wp_basename($large)))$out['large'][]=$photo;
        }
        if($files!=='auto'&&!sb_sources($photo,explode(',',$files))){
            $out['size'][]=$photo; continue;
        }
        $out['ready']++;
    }
    return $out;
}
function sb_audit_panel(){
    $pairs=sb_picture_pairs();
    $pairIssues=[];
    foreach($pairs as $index=>$pair){
        $label=$pair['title']?:sprintf(sb_i('Paar %d','Pair %d'),$index+1);
        if(!$pair['left']||!$pair['right']){
            $pairIssues[]=$label.' · '.sb_i('Foto ergänzen','Add a photo',__('Add a photo','smartbeaver'));
        }elseif(!sb_pair_image_available($pair['left'])||!sb_pair_image_available($pair['right'])){
            $pairIssues[]=$label.' · '.sb_i('Ein Foto ist nicht öffentlich verfügbar.','A photo is not publicly available.',__('A photo is not publicly available.','smartbeaver'));
        }
    }
    if($pairs){
        echo '<details class="sb-audit-group '.($pairIssues?'sb-audit-action':'sb-audit-clear').'"'.($pairIssues?' open':'').'><summary>'.
            esc_html(sprintf(sb_i('Bilderpaare · %1$d von %2$d vollständig und öffentlich verfügbar','Picture pairs · %1$d of %2$d complete and publicly available'),count($pairs)-count($pairIssues),count($pairs))).'</summary>';
        foreach($pairIssues as $issue)echo '<p>'.esc_html($issue).'</p>';
        echo '<p><a href="#pairs">'.esc_html(sb_i('Bilderpaare bearbeiten','Edit picture pairs',__('Edit picture pairs','smartbeaver'))).'</a></p></details>';
    }
    $groups=['action'=>[],'notice'=>[],'clear'=>[]];
    foreach(array_merge(isset(pages()['home'])?['home']:[],series_keys()) as $key){
        $r=sb_audit($key);
        $action=!$r['mapped']||!$r['total']||$r['missing']||$r['size'];
        $notice=$r['large']||$r['alt']||$r['unverified'];
        $groups[$action?'action':($notice?'notice':'clear')][$key]=$r;
    }
    if(!$groups['action']&&!$groups['notice']&&!$groups['clear']){
        echo '<p class="sb-audit-status">'.esc_html(sb_i('Es sind noch keine Galerien zur Prüfung eingerichtet.','No galleries are set up for checking yet.',__('No galleries are set up for checking yet.','smartbeaver'))).'</p>';
        return;
    }

    $labels=[
        'action'=>sb_i('Handlungsbedarf','Action needed',__('Action needed','smartbeaver')),
        'notice'=>sb_i('Mit Hinweisen','With notices',__('With notices','smartbeaver')),
        'clear'=>sb_i('Ohne Befund','No findings',__('No findings','smartbeaver')),
    ];
    $findings=[
        'missing'=>[sb_i('Fotos nicht verfügbar','Unavailable photos',__('Unavailable photos','smartbeaver')),
            sb_i('Ersetze oder entferne diese Fotos über „Fotos bearbeiten“.','Use Edit photos to replace or remove these photos.',__('Use Edit photos to replace or remove these photos.','smartbeaver'))],
        'size'=>[sb_i('Keine passende Bildgröße','No matching image size',__('No matching image size','smartbeaver')),
            sb_i('Für diese Fotos wurde keine freigegebene Größe gefunden. Ergänze passende Kopien oder ändere die freigegebenen Größen.','No allowed size was found for these photos. Generate matching copies or change the allowed sizes.',__('No allowed size was found for these photos. Generate matching copies or change the allowed sizes.','smartbeaver'))],
        'large'=>[sb_i('Große Kopie lokal nicht gefunden','Large copy not found locally',__('Large copy not found locally','smartbeaver')),
            sb_i('WordPress führt für diese Fotos eine große Kopie. Prüfe bei Ladeproblemen die Datei oder ergänze die Größe.','WordPress lists a large copy for these photos. If loading fails, check the file or regenerate that size.',__('WordPress lists a large copy for these photos. If loading fails, check the file or regenerate that size.','smartbeaver'))],
        'unverified'=>[sb_i('Hauptdatei lokal nicht bestätigt','Main file unverified locally',__('Main file unverified locally','smartbeaver')),
            sb_i('Bei externem Speicher kann das erwartbar sein. Prüfe bei Bedarf in der Vorschau, ob diese Fotos laden.','This can be expected with remote storage. Use the preview if you need to check whether these photos load.',__('This can be expected with remote storage. Use the preview if you need to check whether these photos load.','smartbeaver'))],
        'alt'=>[sb_i('Automatischer Alternativtext','Automatic alt text',__('Automatic alt text','smartbeaver')),
            sb_i('SmartBeaver verwendet vorhandene Namensangaben. Öffne ein Foto, um einen eigenen Alternativtext einzutragen.','SmartBeaver uses the available names. Open a photo to enter a custom alt text.',__('SmartBeaver uses the available names. Open a photo to enter a custom alt text.','smartbeaver'))],
    ];
    $total=array_sum(array_map('count',$groups));
    $status=$total===1?sb_i('1 Galerie geprüft','1 gallery checked',__('1 gallery checked','smartbeaver')):
        sprintf(sb_i('%d Galerien geprüft','%d galleries checked'),$total);
    if(!$groups['action']&&!$pairIssues)$status.=' · '.sb_i('Kein Handlungsbedarf festgestellt','No action needed based on this check',__('No action needed based on this check','smartbeaver'));
    echo '<p class="sb-audit-status">'.esc_html($status).'</p>';

    foreach($groups as $group=>$reports){
        if(!$reports)continue;
        echo '<details class="sb-audit-group sb-audit-'.esc_attr($group).'"'.($group==='action'?' open':'').'><summary>'.
            esc_html($labels[$group].' ('.count($reports).')').'</summary>';
        foreach($reports as $key=>$r){
            $id=pages()[$key]??0;
            $title=$key==='home'?sb_i('Startseite','Homepage',__('Homepage','smartbeaver')):get_the_title($id);
            $selection=$r['total']===0?sb_i('Keine Fotos ausgewählt','No photos selected',__('No photos selected','smartbeaver')):
                sprintf(sb_i('%1$d von %2$d Fotos mit passender Quelle','%1$d of %2$d photos with a matching source'),$r['ready'],$r['total']);
            echo '<article class="sb-audit-entry"><header class="sb-audit-entry-head"><h3>'.esc_html($title?:$key).
                '</h3><span>'.esc_html($selection).'</span></header>';
            if(!$r['mapped']){
                echo '<p class="sb-audit-issue">'.esc_html(sb_i('Seitenzuordnung prüfen.','Review the page assignment.',__('Review the page assignment.','smartbeaver')));
                if($key==='home')echo ' <a href="#setup">'.esc_html(sb_i('Einrichtung öffnen','Open setup',__('Open setup','smartbeaver'))).'</a>';
                echo '</p>';
            }
            foreach($findings as $kind=>[$label,$help]){
                if(!$r[$kind])continue;
                echo '<details class="sb-audit-finding"><summary>'.esc_html($label.' ('.count($r[$kind]).')').'</summary>';
                echo '<p>'.esc_html($help);
                if($kind==='size'||$kind==='large')echo ' <a href="#images">'.esc_html(sb_i('Bildgrößen öffnen','Open image sizes',__('Open image sizes','smartbeaver'))).'</a>';
                echo '</p><ul class="sb-audit-photos">';
                foreach($r[$kind] as $photo){
                    $url=get_edit_post_link($photo,'raw');
                    $name=trim('#'.(int)$photo.' '.get_the_title($photo));
                    echo '<li>'.($url?'<a target="_blank" rel="noopener" href="'.esc_url($url).'">'.esc_html($name).'</a>':esc_html($name)).'</li>';
                }
                echo '</ul></details>';
            }
            sb_series_links($key);
            sb_featured_image_form($id,'series');
            echo '</article>';
        }
        echo '</details>';
    }
}
function sb_series_links($key){
    $id=pages()[$key]??0;
    echo '<div class="sb-tools"><button type="button" class="button" data-photos="'.esc_attr($key).'">'.esc_html(sb_i('Fotos bearbeiten','Edit photos',__('Edit photos','smartbeaver'))).'</button>';
    if($id&&role($id)===$key&&current_user_can('edit_post',$id)){
        echo '<a href="'.esc_url(get_edit_post_link($id,'raw')).'">'.(get_post_type($id)==='post'?esc_html(sb_i('Beitrag bearbeiten','Edit post',__('Edit post','smartbeaver'))):esc_html(sb_i('Seite bearbeiten','Edit page',__('Edit page','smartbeaver')))).'</a>';
        if(url($key))echo '<button type="button" class="button-link" data-preview-page="'.esc_attr($id).'">'.esc_html(sb_i('Live-Vorschau','Live preview',__('Live preview','smartbeaver'))).'</button>';
    }
    echo '</div>';
}
function sb_series_panel(){
    $existing=get_posts([
        'post_type'=>['page','post'],'post_status'=>'publish','has_password'=>false,
        'numberposts'=>30,'orderby'=>'modified','update_post_term_cache'=>false,
    ]);
    $existing=array_filter($existing,static fn($post)=>sb_standalone_gallery_ids($post)!==[]);
    $can_create=current_user_can('edit_posts');
    $series=[];
    foreach(series_keys() as $key){
        $page=get_post(pages()[$key]);
        if($page&&in_array($page->post_type,['page','post'],true)&&$page->post_status!=='trash')$series[$key]=$page;
    }
    ?>
    <h2><?php echo esc_html(sb_i('Serien verwalten','Manage series',__('Manage series','smartbeaver'))); ?></h2>
    <p class="sb-series-intro"><?php echo esc_html(sb_i('Die Reihenfolge der Fotos änderst du unter','Reorder photos under',__('Reorder photos under','smartbeaver'))); ?> <a href="#photos"><?php echo esc_html(sb_i('Galerien & Reihenfolge','Galleries & order',__('Galleries & order','smartbeaver'))); ?></a>.</p>
    <?php if(sb_admin_query_flag('series_saved')): ?>
        <p role="status"><?php echo esc_html(sb_i('Serientitel gespeichert.','Series title saved.',__('Series title saved.','smartbeaver'))); ?></p>
    <?php endif; ?>
    <?php if($can_create||$existing): ?>
    <div class="sb-series-setup">
        <?php if($can_create): ?>
            <?php sb_manage_form('create'); ?>
                <label><?php echo esc_html(sb_i('Titel der neuen Serie','New series title',__('New series title','smartbeaver'))); ?> <input type="text" name="title" maxlength="160" required></label>
                <button class="button button-primary"><?php echo esc_html(sb_i('Entwurf anlegen','Create draft',__('Create draft','smartbeaver'))); ?></button>
            </form>
            <p><?php echo esc_html(sb_i('Der Entwurf ist ein WordPress-Beitrag. Anschließend wählst du die Fotos aus.','The draft is a WordPress post. Next, choose its photos.',__('The draft is a WordPress post. Next, choose its photos.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <?php if($existing): ?>
        <details class="sb-series-adopt">
            <summary><?php echo esc_html(sb_i('Vorhandene Fotogalerie übernehmen','Use an existing photo gallery',__('Use an existing photo gallery','smartbeaver'))); ?></summary>
            <?php sb_manage_form('adopt_gallery'); ?>
                <label><?php echo esc_html(sb_i('Seite oder Beitrag','Page or post',__('Page or post','smartbeaver'))); ?>
                    <select name="gallery_id" required>
                        <option value=""><?php echo esc_html(sb_i('Bitte auswählen','Select a gallery',__('Select a gallery','smartbeaver'))); ?></option>
                        <?php foreach($existing as $post): ?>
                            <option value="<?php echo absint($post->ID); ?>"><?php echo esc_html(($post->post_title?:'#'.$post->ID).' · '.sb_type_label($post->post_type).' #'.$post->ID); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="button"><?php echo esc_html(sb_i('Als Serie ins Hauptmenü übernehmen','Add series to the main menu',__('Add series to the main menu','smartbeaver'))); ?></button>
            </form>
        </details>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if(!$series): ?>
        <p class="sb-series-empty"><?php echo esc_html(sb_i('Noch keine Serien vorhanden.','No series yet.',__('No series yet.','smartbeaver'))); ?></p>
    <?php else: ?>
    <div class="sb-series-grid">
        <?php foreach($series as $key=>$page):
            $id=$page->ID;
            $title=$page->post_title?:sb_i('Ohne Titel','Untitled',__('Untitled','smartbeaver'));
            $photos=gallery_ids($key);
            $count=count($photos);
            $first_photo=$photos[0]??0;
            $thumb=$first_photo&&current_user_can('read_post',$first_photo)&&sb_media_displayable($first_photo)&&get_post_status($first_photo)!=='trash'
                ?wp_get_attachment_image($first_photo,'thumbnail',false,['loading'=>'lazy','alt'=>'','sizes'=>'88px']):'';
            $status=match($page->post_status){
                'publish'=>sb_i('Veröffentlicht','Published',__('Published','smartbeaver')),
                'draft'=>sb_i('Entwurf','Draft',__('Draft','smartbeaver')),
                'pending'=>sb_i('Ausstehende Überprüfung','Pending review',__('Pending review','smartbeaver')),
                'private'=>sb_i('Privat','Private',__('Private','smartbeaver')),
                'future'=>sb_i('Geplant','Scheduled',__('Scheduled','smartbeaver')),
                default=>get_post_status_object($page->post_status)->label??$page->post_status,
            };
            $editable=role($id)===$key&&current_user_can('edit_post',$id);
            $can_publish=$editable&&$page->post_status==='draft'&&!$page->post_password&&current_user_can(get_post_type_object($page->post_type)->cap->publish_posts);
            $photo_action=$count?sb_i('Fotos bearbeiten','Edit photos',__('Edit photos','smartbeaver')):sb_i('Fotos wählen','Choose photos',__('Choose photos','smartbeaver'));
        ?>
        <article class="sb-entry sb-series-card">
            <div class="sb-series-head">
                <div class="sb-series-thumb" aria-hidden="true">
                    <?php echo $thumb?wp_kses_post($thumb):'<span class="dashicons dashicons-format-image"></span>'; ?>
                </div>
                <div>
                    <h3 class="sb-tools sb-series-title"><strong><?php echo esc_html($title); ?></strong></h3>
                    <div class="sb-series-meta">
                        <span class="sb-series-state" data-status="<?php echo esc_attr($page->post_status); ?>"><?php echo esc_html($status); ?></span>
                        <span><?php echo esc_html(sb_type_label($page->post_type)); ?></span>
                        <span><?php echo esc_html(number_format_i18n($count).' '.($count===1?sb_i('Foto','photo',__('photo','smartbeaver')):sb_i('Fotos','photos',__('photos','smartbeaver')))); ?></span>
                        <?php if($page->post_password): ?><span><?php echo esc_html(sb_i('Passwortgeschützt','Password protected',__('Password protected','smartbeaver'))); ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="sb-series-actions">
                <button type="button" class="button button-primary" data-photos="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr($photo_action.' · '.$title); ?>"><?php echo esc_html($photo_action); ?></button>
                <?php if($editable&&url($key)): ?>
                    <button type="button" class="button" data-preview-page="<?php echo esc_attr($id); ?>" aria-label="<?php echo esc_attr(sb_i('Vorschau','Preview',__('Preview','smartbeaver')).' · '.$title); ?>"><?php echo esc_html(sb_i('Vorschau','Preview',__('Preview','smartbeaver'))); ?></button>
                <?php endif; ?>
            </div>
            <?php if($editable): ?>
            <?php sb_series_display_control($id,$count); ?>
            <details class="sb-series-settings">
                <summary><?php echo esc_html(sb_i('Titel und Status','Title and status',__('Title and status','smartbeaver'))); ?></summary>
                <?php sb_manage_form('series',$key); ?>
                    <input type="hidden" name="revision" value="<?php echo esc_attr(sb_page_rev($page)); ?>">
                    <label><?php echo esc_html(sb_i('Serientitel','Series title',__('Series title','smartbeaver'))); ?> <input type="text" maxlength="160" name="title" value="<?php echo esc_attr($page->post_title); ?>" required></label>
                    <button class="button" name="mode" value="rename"><?php echo esc_html(sb_i('Titel speichern','Save title',__('Save title','smartbeaver'))); ?></button>
                    <?php if($can_publish): ?>
                        <button class="button" name="mode" value="publish" data-confirm="<?php echo esc_attr(sb_i('Serie mit den gespeicherten Bildern veröffentlichen?','Publish series with the saved photos?',__('Publish series with the saved photos?','smartbeaver'))); ?>" <?php disabled($count,0); ?>><?php echo esc_html(sb_i('Veröffentlichen','Publish',__('Publish','smartbeaver'))); ?></button>
                    <?php endif; ?>
                </form>
                <?php if($can_publish&&!$count): ?>
                    <p><?php echo esc_html(sb_i('Wähle mindestens ein Foto aus, um die Serie zu veröffentlichen.','Choose at least one photo to publish the series.',__('Choose at least one photo to publish the series.','smartbeaver'))); ?></p>
                <?php endif; ?>
                <a href="<?php echo esc_url(get_edit_post_link($id,'raw')); ?>"><?php echo esc_html(sb_i('In WordPress bearbeiten','Edit in WordPress',__('Edit in WordPress','smartbeaver'))); ?></a>
            </details>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif;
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
    foreach(SB_DESIGN_KEYS as $name)$data[$name]=get_option('smartbeaver_ps_'.$name,false);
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
    foreach(SB_DESIGN_KEYS as $name)add_filter('pre_update_option_smartbeaver_ps_'.$name,__NAMESPACE__.'\\sb_design_before',10,2);
})();

function sb_history_rev($key){
    return hash('sha256',serialize($key==='design'?sb_design_state():gallery_ids($key)));
}
function sb_restore($key,$uid,$revision){
    $entry=get_option('smartbeaver_ps_history',[])[$key][$uid]??null;
    sb_require($entry&&sb_history_rev($key)===$revision);
    $data=$entry['data'];
    if($key==='design'){
        sb_require(current_user_can('edit_theme_options'));
        $current=sb_design_state();
        sb_require(array_keys($data)===array_keys($current));
        sb_remember('design',$current);
        foreach($data as $name=>$value){
            if($value===false)delete_option('smartbeaver_ps_'.$name);
            else update_option('smartbeaver_ps_'.$name,$value,false);
        }
        sb_require(sb_design_state()===$data);
    }else{
        sb_require(in_array($key,array_merge(['home'],series_keys()),true));
        foreach($data as $id)sb_require(wp_attachment_is_image($id)&&current_user_can('read_post',$id)&&get_post_status($id)!=='trash',
            'Bild fehlt. Die aktuelle Galerie bleibt erhalten.','Missing image. Your current gallery is unchanged.');
        $all=get_option('smartbeaver_ps_photos',[]);
        $all[$key]=$data;
        save_galleries($all);
        sb_require(gallery_ids($key)===$data);
    }
}
function sb_history_panel(){
    echo '<h2>'.esc_html(sb_i('Versionsverlauf','Version history',__('Version history','smartbeaver'))).'</h2><p>'.esc_html(sb_i('Bis zu zehn frühere Stände je Galerie und für das globale Design, ab der ersten Änderung. Wiederherstellen übernimmt die Bildliste als manuelle Auswahl oder das globale SmartBeaver-Design. Seiteninhalte, Theme-Einstellungen, Fokus und Serienabstände bleiben unverändert.','Up to ten previous versions per gallery and for global design, starting with the first change. Restore sets a manual photo selection or the global SmartBeaver design. Page content, theme settings, focus and series overrides stay unchanged.',__('Up to ten previous versions per gallery and for global design, starting with the first change. Restore sets a manual photo selection or the global SmartBeaver design. Page content, theme settings, focus and series overrides stay unchanged.','smartbeaver'))).'</p>';
    $log=get_option('smartbeaver_ps_history',[]);
    if(!$log)echo '<p>'.esc_html(sb_i('Noch keine früheren Stände.','No earlier versions yet.',__('No earlier versions yet.','smartbeaver'))).'</p>';
    foreach(array_merge(['design','home'],series_keys()) as $key){
        if(empty($log[$key]))continue;
        $title=$key==='design'?'Design':($key==='home'?sb_i('Startseite','Homepage',__('Homepage','smartbeaver')):get_the_title(pages()[$key]));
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
                foreach($data as $id)echo sb_media_displayable($id)?(wp_get_attachment_image($id,'thumbnail',false,['loading'=>'lazy','sizes'=>'48px'])?:'#'.(int)$id):'#'.(int)$id;
                echo '</div>';
            }
            sb_manage_form('restore',$key);
            echo '<input type="hidden" name="uid" value="'.esc_attr($uid).'"><input type="hidden" name="revision" value="'.esc_attr($revision).'"><button class="button" data-confirm="'.esc_attr(sb_i('Diesen Stand sofort wiederherstellen?','Restore this version now?',__('Restore this version now?','smartbeaver'))).'">'.esc_html(sb_i('Wiederherstellen','Restore',__('Restore','smartbeaver'))).'</button></form></div>';
        }
        echo '</details>';
    }
}
function sb_library_panel(){
    echo '<h2>'.esc_html(sb_i('Designbibliothek','Design library',__('Design library','smartbeaver'))).'</h2><p>'.esc_html(sb_i('Speichere die Einstellungen als eigenes Design. Laden ändert nur die Vorschau. „Vorlage anwenden“ übernimmt das Design für das Portfolio.','Save settings under a name. Load for preview, then select Apply preset to change the portfolio.',__('Save settings under a name. Load for preview, then select Apply preset to change the portfolio.','smartbeaver'))).'</p>';
    sb_manage_form('store');
    echo '<input type="hidden" name="design"><label>'.esc_html(sb_i('Designname','Design name',__('Design name','smartbeaver'))).' <input type="text" name="title" maxlength="60" required></label><button id="sb-store" class="button button-primary">'.esc_html(sb_i('Design ablegen','Save design',__('Save design','smartbeaver'))).'</button></form>';
    foreach(get_option('smartbeaver_ps_library',[]) as $uid=>$item){
        echo '<div class="sb-entry">';
        sb_manage_form('remove',$uid);
        echo '<span class="sb-swatch" style="background:'.esc_attr(sanitize_hex_color($item['design']['fields']['color'])?:'#fff').'"></span><strong>'.esc_html($item['title']).'</strong> '.esc_html(wp_date('d.m.Y H:i',$item['time'])).'
        <button type="button" class="button" data-cover="'.esc_url(wp_get_attachment_image_url($item['design']['cover']??0,'large')?:'').'" data-library="'.esc_attr(wp_json_encode($item['design'])).'">'.esc_html(sb_i('Laden','Load',__('Load','smartbeaver'))).'</button>
        <button class="button-link" data-confirm="'.esc_attr(sb_i('Gespeichertes Design entfernen?','Remove saved design?',__('Remove saved design?','smartbeaver'))).'">'.esc_html(sb_i('Entfernen','Remove',__('Remove','smartbeaver'))).'</button></form></div>';
    }
}
function sb_library_change($op,$key,$title,?array $data){
    sb_require(current_user_can('edit_theme_options'));
    $library=get_option('smartbeaver_ps_library',[]);
    if($op==='store'){
        sb_require($title!==''&&strlen($title)<=240&&count($library)<30,'Name erforderlich. Maximal 30 Designs.','Enter a name. Maximum 30 designs.');
        sb_design($data);
        $data['cover']=sb_library_cover($data);
        sb_require(strlen(wp_json_encode($data))<=65536);
        $library=[wp_generate_uuid4()=>['title'=>$title,'time'=>time(),'design'=>$data]]+$library;
    }else{
        sb_require($op==='remove'&&isset($library[$key]));
        unset($library[$key]);
    }
    sb_require(update_option('smartbeaver_ps_library',$library,false));
}
add_action('admin_post_smartbeaver_ps_manage',static function(){
    sb_require(current_user_can('manage_options'));
    $op=sanitize_key($_POST['op']??'');
    $key=sanitize_key($_POST['key']??'');
    if($op==='updates'){
        sb_update_settings();
        sb_go('updates');
        return;
    }
    check_admin_referer('smartbeaver_ps_manage_'.$op.'_'.$key);
    $title=sanitize_text_field(wp_unslash($_POST['title']??''));
    $rev=sb_post_text($_POST,'revision');
    switch($op){
        case 'create':
            $id=sb_series_create($title);
            sb_clear_cache();
            wp_safe_redirect(admin_url('admin.php?page=smartbeaver-studio&smartbeaver_sb_done=1&smartbeaver_sb_gallery=series-'.absint($id).'#photos'));
            exit;
        case 'adopt_gallery':
            $id=absint(sb_post_text($_POST,'gallery_id'));
            require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
            sb_require(\WP_Upgrader::create_lock('smartbeaver_ps_import_series_publish',60));
            try{
                $result=sb_import_convert_gallery($id?get_post($id):null);
            }finally{
                \WP_Upgrader::release_lock('smartbeaver_ps_import_series_publish');
            }
            if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['response'=>409,'back_link'=>true]);
            wp_safe_redirect(admin_url('admin.php?page=smartbeaver-studio&smartbeaver_sb_done=1&smartbeaver_sb_gallery=series-'.$id.'#photos'));
            exit;
        case 'series':
            $mode=sb_post_text($_POST,'mode');
            $saved=sb_change_series($key,$title,$mode,$rev);
            if($mode==='rename'){
                sb_clear_cache();
                sb_saved(admin_url('admin.php?page=smartbeaver-studio&series_saved=1#series'),$saved);
            }
            sb_go('series');break;
        case 'restore':sb_restore($key,sanitize_key($_POST['uid']??''),$rev);sb_go('history');break;
        case 'store':case 'remove':
            $data=$op==='store'?sb_data('design',filter_var(wp_unslash($_POST['design']??''),FILTER_CALLBACK,['options'=>__NAMESPACE__.'\\sb_transport_text'])):null;
            sb_library_change($op,$key,$title,$data);sb_go('design');break;
        case 'convert':
            $result=sb_apply_type(absint($key),$rev);
            if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['response'=>409,'back_link'=>true]);
            sb_go('types');break;
        default:wp_die('400');
    }
});
add_action('wp_ajax_smartbeaver_ps_history',static function(){
    check_ajax_referer('smartbeaver_ps_history','nonce');
    if(!current_user_can('manage_options'))wp_send_json_error(null,403);
    ob_start();sb_history_panel();wp_send_json_success(ob_get_clean());
});
add_action('wp_ajax_smartbeaver_ps_audit',static function(){
    check_ajax_referer('smartbeaver_ps_audit','nonce');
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
    update_post_meta($id,'_smartbeaver_ps_focus',$point);
    sb_require(get_post_meta($id,'_smartbeaver_ps_focus',true)===$point);
    sb_clear_cache();
    return $point;
}
function sb_focus_labels($id){
    return [
        'smartbeaver_ps_model_label'=>(string)get_post_meta($id,'_smartbeaver_ps_model_label',true),
        'smartbeaver_ps_series_label'=>(string)get_post_meta($id,'_smartbeaver_ps_series_label',true),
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
            'name'=>$key==='home'?sb_i('Startseite','Homepage',__('Homepage','smartbeaver')):sb_i('Galerie','Gallery',__('Gallery','smartbeaver')).' · '.get_the_title($post),
            'url'=>$url,'title'=>html_entity_decode(wp_strip_all_tags(get_the_title($post)),ENT_QUOTES,'UTF-8'),
        ];
    }
    if(!$galleries)return [];
    $targets=array_merge([['name'=>sb_i('Dieses Foto','This photo',__('This photo','smartbeaver')),'url'=>$photo,'title'=>get_bloginfo('name')]],$galleries);
    $profiles=get_option('smartbeaver_ps_social_profiles',[]);
    foreach($targets as &$target)$target['links']=sb_studio_share_links($target['url'],$profiles);
    unset($target);
    return $targets;
}
function sb_focus_views($id,$selection=null){
    $views=[];
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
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
    $selected=get_option('smartbeaver_ps_photos',[]);
    if(!in_array($id,$current['home'],true)){
        $current['home'][]=$id;
        $selected['home']=$current['home'];
        save_galleries($selected);
        if(get_option('smartbeaver_ps_photos',[])!==$selected)return new \WP_Error('failed');
    }
    return ['home'=>$current['home'],'revision'=>sb_gallery_revision($current)];
}
add_action('wp_ajax_smartbeaver_ps_focus',static function(){
    check_ajax_referer('smartbeaver_ps_focus','nonce');
    $id=absint($_POST['id']??0);
    if(!$id||!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!wp_attachment_is_image($id))wp_send_json_error(null,403);
    $mode=sb_post_text($_POST,'mode');
    if($mode==='share'){
        wp_send_json_success(sb_focus_share_targets($id));
    }
    if($mode==='save'){
        $labels=array_intersect_key(sb_post_array($_POST,'labels'),sb_focus_labels($id));
        foreach($labels as $value)sb_require(is_string($value));
        if(isset($_POST['x'])||isset($_POST['y']))sb_focus_set($id,sb_post_text($_POST,'x'),sb_post_text($_POST,'y'));
        if(sb_update_attachment_labels($id,$labels))sb_clear_cache();
        $saved=sb_focus_labels($id);
        foreach($labels as $field=>$value)sb_require($saved[$field]===sanitize_text_field($value));
        wp_send_json_success(['labels'=>$saved]);
    }
    if($mode==='add_home'){
        $added=sb_focus_add_home($id,sb_post_text($_POST,'gallery_revision'));
        if(is_wp_error($added))wp_send_json_error(null,$added->get_error_code()==='stale'?409:400);
        wp_send_json_success($added);
    }
    $selection=null;
    if(isset($_POST['photos'])){
        $reset=sb_post_array($_POST,'reset');
        $photos=sb_post_array($_POST,'photos');
        $selection=sb_gallery_changes($photos,$reset,sb_post_text($_POST,'gallery_revision'));
        if(is_wp_error($selection))wp_send_json_error(null,409);
        if($reset)foreach(array_intersect_key($reset,pages(),$photos) as $key=>$enabled){
            if($enabled)$selection[$key]=[];
        }
    }
    wp_send_json_success([
        'url'=>wp_get_attachment_image_url($id,'full'),'point'=>get_post_meta($id,'_smartbeaver_ps_focus',true)?:[50,50],
        'views'=>sb_focus_views($id,$selection),'labels'=>sb_focus_labels($id),
    ]);
});
function sb_manager_panel(){
    ?>
    <div class="hs-section" data-tab="series"><?php sb_series_panel(); ?></div>
    <div class="hs-section" data-tab="check" data-action="smartbeaver_ps_audit" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_audit')); ?>">
        <h2><?php echo esc_html(sb_i('Galerieauswahl prüfen','Review gallery selection',__('Review gallery selection','smartbeaver'))); ?></h2>
        <p><?php echo esc_html(sb_i('Kontrolliere, welche Fotos und Alternativtexte den Galerien zugeordnet sind.','Check which photos and alternative text are assigned to your galleries.',__('Check which photos and alternative text are assigned to your galleries.','smartbeaver'))); ?> <a href="#health"><?php echo esc_html(sb_i('Bilddateien reparieren','Repair image files',__('Repair image files','smartbeaver'))); ?></a></p>
        <button type="button" class="button"><?php echo esc_html(sb_i('Erneut prüfen','Check again',__('Check again','smartbeaver'))); ?></button>
        <?php sb_gc_panel(); ?>
        <div aria-live="polite" id="sb-report"></div>
    </div>
    <div class="hs-section" data-tab="history" data-action="smartbeaver_ps_history" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_history')); ?>" aria-live="polite"></div>
    <div class="hs-section" data-tab="types" data-action="smartbeaver_ps_types" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_types')); ?>"><?php sb_types_panel(); ?></div>
    <div class="hs-section" data-tab="updates"><?php sb_updates_panel(); ?></div>
    <dialog id="sb-focus" aria-labelledby="sb-focus-title" data-action="smartbeaver_ps_focus" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_focus')); ?>">
        <div class="sb-focus-head">
            <h2 id="sb-focus-title"><?php echo esc_html(sb_i('Bildausschnitt festlegen','Set the crop',__('Set the crop','smartbeaver'))); ?></h2>
            <div class="sb-focus-controls">
                <?php if(!empty(pages()['home'])&&current_user_can('edit_post',pages()['home'])): ?>
                <button type="button" class="button" data-focus-home><?php echo esc_html(sb_i('Zur Startseite hinzufügen','Add to homepage',__('Add to homepage','smartbeaver'))); ?></button>
                <?php endif; ?>
                <div class="sb-focus-pager">
                    <?php $previous=sb_i('Speichern und zum vorherigen Foto','Save and go to previous photo',__('Save and go to previous photo','smartbeaver'));$next=sb_i('Speichern und zum nächsten Foto','Save and go to next photo',__('Save and go to next photo','smartbeaver')); ?>
                    <button type="button" class="button" data-step="-1" aria-label="<?php echo esc_attr($previous); ?>" title="<?php echo esc_attr($previous); ?>">←</button>
                    <span aria-live="polite"></span>
                    <button type="button" class="button" data-step="1" aria-label="<?php echo esc_attr($next); ?>" title="<?php echo esc_attr($next); ?>">→</button>
                </div>
            </div>
        </div>
        <p><?php echo esc_html(sb_i('Ziehe den Kreis auf dein Motiv. Unter „Formate“ kannst du die Zuschnitte vergleichen. Beim Fotowechsel oder über „Fertig“ werden Ausschnitt und Namen gespeichert.','Drag the circle onto your subject. Compare crops under Formats. Switching photos or selecting Done saves the crop and names.',__('Drag the circle onto your subject. Compare crops under Formats. Switching photos or selecting Done saves the crop and names.','smartbeaver'))); ?></p>
        <div class="sb-focus-labels" hidden>
            <div class="sb-focus-label-fields">
                <?php foreach(['smartbeaver_ps_model_label'=>sb_i('Modellname','Model name',__('Model name','smartbeaver')),'smartbeaver_ps_series_label'=>sb_i('Serienname','Series name',__('Series name','smartbeaver'))] as $field=>$label): ?>
                <label><?php echo esc_html($label); ?>
                    <input type="text" data-photo-label="<?php echo esc_attr($field); ?>" aria-describedby="sb-focus-label-help">
                </label>
                <?php endforeach; ?>
            </div>
            <p class="description" id="sb-focus-label-help"><?php echo esc_html(sb_i('Verwende nur zur Veröffentlichung freigegebene Namen. Bei leerem Seriennamen wird der Galeriename verwendet.','Use only names approved for publication. If the series name is blank, the gallery name is used.',__('Use only names approved for publication. If the series name is blank, the gallery name is used.','smartbeaver'))); ?></p>
        </div>
        <div class="sb-crops" hidden>
            <div class="sb-original"><img alt="" draggable="false"><i></i></div>
            <div class="sb-preview-panel">
                <div class="sb-devices" role="group" aria-label="<?php echo esc_attr(sb_i('Vorschau','Preview',__('Preview','smartbeaver'))); ?>">
                    <?php foreach(['desktop'=>'Desktop','tablet'=>'iPad','smartphone'=>sb_i('Handy','Phone',__('Phone','smartbeaver')),'image-crop'=>sb_i('Formate','Formats',__('Formats','smartbeaver'))] as $device=>$name): ?>
                    <button type="button" data-device="<?php echo esc_attr($device); ?>" aria-pressed="<?php echo $device==='desktop'?'true':'false'; ?>"><span class="dashicons dashicons-<?php echo esc_attr($device); ?>" aria-hidden="true"></span><?php echo esc_html($name); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="sb-dimensions"><span></span><button type="button" class="button-link" data-rotate hidden><?php echo esc_html(sb_i('Gerät drehen','Rotate device',__('Rotate device','smartbeaver'))); ?></button></div>
                <div class="sb-crop-samples" aria-live="polite"></div>
            </div>
        </div>
        <?php foreach(['x'=>'Horizontal','y'=>sb_i('Vertikal','Vertical',__('Vertical','smartbeaver'))] as $axis=>$label): ?>
        <label><?php echo esc_html($label); ?> <input type="range" min="0" max="100" value="50" data-axis="<?php echo esc_attr($axis); ?>"><output></output></label>
        <?php endforeach; ?>
        <p role="status"></p>
        <div class="sb-tools"><button type="button" class="button" data-center><?php echo esc_html(sb_i('Mitte','Center',__('Center','smartbeaver'))); ?></button>
        <button type="button" class="button" data-close-focus><?php echo esc_html(sb_i('Abbrechen','Cancel',__('Cancel','smartbeaver'))); ?></button>
        <button type="button" class="button button-primary" data-save-focus><?php echo esc_html(sb_i('Fertig','Done',__('Done','smartbeaver'))); ?></button></div>
    </dialog>
    <?php if(current_user_can('manage_options'))sb_focus_share_dialog(); ?>
    <?php
}

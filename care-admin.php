<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
function sb_care_view(){
    return get_user_meta(get_current_user_id(),'smartbeaver_sb_studio_view_'.get_current_blog_id(),true)==='expert'?'expert':'simple';
}
function sb_care_guide(){
    $items=['setup'=>sb_i('Einrichten','Set up',__('Set up','smartbeaver')),'photos'=>sb_i('Fotos ordnen','Arrange photos',__('Arrange photos','smartbeaver')),'series'=>sb_i('Serien verwalten','Manage series',__('Manage series','smartbeaver')),
        'grid'=>sb_i('Layout wählen','Choose layout',__('Choose layout','smartbeaver')),'health'=>sb_i('Website verbessern','Improve website',__('Improve website','smartbeaver')),'updates'=>sb_i('Updates prüfen','Check updates',__('Check updates','smartbeaver'))];
    if(function_exists(__NAMESPACE__.'\\sb_cache_plan')&&sb_cache_enabled(sb_cache_plan()))$items['optimize']=sb_i('Cache leeren','Clear cache',__('Clear cache','smartbeaver'));
    $items['cleanup']=sb_i('Alte Bildgrößen','Old image sizes',__('Old image sizes','smartbeaver'));
    ?>
    <div data-guide hidden>
        <div class="sb-choice">
            <strong><?php echo esc_html(sb_i('Was möchtest du tun?','What would you like to do?',__('What would you like to do?','smartbeaver'))); ?></strong>
            <div data-mode-slot></div>
        </div>
        <div class="sb-goals">
            <?php foreach($items as $slug=>$label)echo '<a href="#'.esc_attr($slug).'">'.esc_html($label).'</a>'; ?>
        </div>
    </div>
    <?php
}
function sb_care_panel(){
    ?>
    <div data-care hidden>
        <div class="sb-h-head">
            <button type="button" class="button button-primary" data-care-start><?php echo esc_html(sb_i('Website prüfen','Check website',__('Check website','smartbeaver'))); ?></button>
            <?php sb_cleanup_link(); ?>
            <button type="button" class="button" data-care-pause hidden></button>
            <button type="button" class="button" data-care-stop hidden><?php echo esc_html(sb_i('Lauf beenden','End run',__('End run','smartbeaver'))); ?></button>
        </div>
        <p data-care-note><?php echo esc_html(sb_i('Prüft Bilder, Verweise in Inhalten und den Server. Du entscheidest danach, was geändert wird.','Check images, content links and the server. You decide what to change after the scan.',__('Check images, content links and the server. You decide what to change after the scan.','smartbeaver'))); ?></p>
        <p role="status" data-care-status></p>
        <progress data-care-meter hidden aria-label="<?php echo esc_attr(sb_i('Website prüfen','Check website',__('Check website','smartbeaver'))); ?>"></progress>
        <div data-care-plan></div>
        <div data-care-history></div>
        <details data-care-labels>
            <summary><?php echo esc_html(sb_i('Namen für Links und Buttons','Names for links and buttons',__('Names for links and buttons','smartbeaver'))); ?></summary>
            <label class="sb-h-toggle"><input type="checkbox" data-care-names <?php checked(sb_link_auto()); ?>><span><?php echo esc_html(sb_i('Fehlende Beschriftungen automatisch aus dem Titel der Zielseite ergänzen','Use the destination page title for missing accessible names',__('Use the destination page title for missing accessible names','smartbeaver'))); ?></span></label>
            <p><?php echo esc_html(sb_i('Gilt bei der Anzeige öffentlicher Seiten. Der Name hilft Menschen, die einen Screenreader verwenden. Eigene Beschriftungen bleiben erhalten. Externe Ziele werden nicht abgerufen.','Applied on public pages to help screen reader users. Existing labels stay intact. External destinations are never fetched.',__('Applied on public pages to help screen reader users. Existing labels stay intact. External destinations are never fetched.','smartbeaver'))); ?></p>
            <div role="status" data-name-status></div>
        </details>
        <details data-care-mobile>
            <summary><?php echo esc_html(sb_i('Ladeverhalten auf sechs Bildschirmbreiten testen','Test loading at six screen widths',__('Test loading at six screen widths','smartbeaver'))); ?></summary>
            <p><?php echo esc_html(sb_i('Öffnet die Startseite im angemeldeten Browser. Eingebettete Dienste können Daten laden. Für weitere Seiten wähle die Einzelprüfung.','Opens the homepage in this signed-in browser. Embedded services may load data. Use a focused check for other pages.',__('Opens the homepage in this signed-in browser. Embedded services may load data. Use a focused check for other pages.','smartbeaver'))); ?></p>
            <button type="button" class="button" data-care-devices><?php echo esc_html(sb_i('Vorschau messen','Measure preview',__('Measure preview','smartbeaver'))); ?></button>
            <div data-care-timing aria-live="polite"></div>
            <div data-care-frame aria-hidden="true" inert></div>
        </details>
    </div>
    <?php
}
function sb_care_import($rel,$token){
    sb_care_permission();
    sb_care_guard(is_string($rel)&&preg_match('~^(?:(?:19|20)\d{2}/(?:(?:0[1-9]|1[0-2])/)?|)[^/]+$~D',$rel),'invalid');
    $row=sb_care_disk($rel);
    sb_care_guard(!empty($row['import'])&&hash_equals($row['import'],$token));
    return sb_care_new_copy($rel,$row['hash']);
}
function sb_care_new_copy($rel,$hash){
    $local=sb_care_local($rel);$info=sb_care_picture($local);
    sb_care_guard($info&&sb_care_fits($info)&&$hash&&hash_file('sha256',$local)===$hash);
    $ext=$info['mime']==='image/jpeg'?'jpg':substr($info['mime'],6);
    sb_care_guard(in_array($info['mime'],get_allowed_mime_types(),true),'protected');
    $title=pathinfo(wp_basename($rel),PATHINFO_FILENAME);
    $new=wp_normalize_path(dirname($local)).'/sb-recovered-'.wp_generate_password(20,false).'.'.$ext;
    // Create a separate, safely named photo. Never attach the only surviving file to a deletable post.
    sb_care_copy($local,$new,$hash);
    $id=wp_insert_attachment(['post_mime_type'=>$info['mime'],'post_title'=>sanitize_text_field($title),'post_status'=>'inherit'],$new,0,true);
    sb_care_guard(!is_wp_error($id)&&$id,'write');
    $data=['file'=>_wp_relative_upload_path($new),'width'=>$info[0],'height'=>$info[1],'filesize'=>filesize($new),'sizes'=>[]];
    sb_care_guard(wp_update_attachment_metadata($id,$data)&&sb_media_complete($id),'write');
    return $id;
}
function sb_care_status(){
    $job=sb_care_state();
    $release=get_option(SB_PAGE_RELEASE,[]);
    if(!is_array($release)||($release['version']??'')!==sb_version())$release=[];
    return ['view'=>sb_care_view(),'job'=>$job,'history'=>sb_care_history(),'lightboxAuto'=>sb_care_lightbox_auto(),
        'release'=>array_intersect_key($release,array_flip(['version','done','pages','skipped','failed','unconfirmed','services']))];
}
add_action('wp_ajax_smartbeaver_sb_care',static function(){
    check_ajax_referer('smartbeaver_sb_health','nonce');
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('protected',403);
    $mode=sb_post_text($_POST,'mode');$run=sb_post_text($_POST,'run');$id=(int)sb_post_text($_POST,'id');
    $ticket=sb_post_text($_POST,'ticket');$kind=sb_post_text($_POST,'kind');
    try{
        if(in_array($mode,['one','undo','apply','import','recover','stop','relink','purge','duplicate','lightbox'],true))sb_care_guard(sb_post_text($_POST,'confirm')===$mode,'confirm');
        if($mode==='view'){
            $view=sb_post_text($_POST,'view');
            sb_care_guard(in_array($view,['simple','expert'],true));
            update_user_meta(get_current_user_id(),'smartbeaver_sb_studio_view_'.get_current_blog_id(),$view);
            $out=['view'=>sb_care_view()];
        }elseif($mode==='naming'){
            $enabled=sb_post_text($_POST,'enabled');
            sb_care_guard(in_array($enabled,['1','0'],true)&&sb_post_text($_POST,'confirm')==='naming','confirm');
            update_option('smartbeaver_sb_auto_link_names',$enabled,false);
            sb_care_guard(sb_link_auto()===($enabled==='1'),'write');
            sb_clear_cache();$out=['enabled'=>sb_link_auto()];
        }elseif($mode==='lightbox_auto'){
            sb_care_guard(sb_post_text($_POST,'confirm')===$mode,'confirm');
            $out=sb_care_lightbox_auto_set(sb_post_text($_POST,'enabled'));
        }elseif($mode==='status')$out=sb_care_status();
        elseif($mode==='history')$out=['history'=>sb_care_history(max(0,(int)sb_post_text($_POST,'offset')))];
        elseif($mode==='start'){
            $restore=sb_post_text($_POST,'restore_sizes')==='1';
            if($restore)sb_care_guard(sb_post_text($_POST,'confirm')==='restore_sizes','confirm');
            $fixTypes=sb_post_text($_POST,'fix_types')==='1';
            if($fixTypes)sb_care_guard($restore&&sb_post_text($_POST,'confirm_types')==='fix_types','confirm');
            $out=sb_care_start($restore,$fixTypes);
        }
        elseif($mode==='lightbox')$out=sb_care_lightbox_job($kind,$run,$ticket);
        elseif($mode==='tick')$out=sb_care_tick(get_current_user_id(),$run);
        elseif(in_array($mode,['pause','resume','apply','stop'],true))$out=sb_care_control($mode,$run,explode(',',sb_post_text($_POST,'kinds')));
        elseif($mode==='rows'){
            $job=sb_care_state();sb_care_guard($job&&$run===$job['run']);
            $start=max(0,(int)sb_post_text($_POST,'index'));$out=['rows'=>[],'end'=>$start];
            for($i=$start;$i<min($start+12,$job['chunks']);$i++){
                $out['rows']=array_merge($out['rows'],sb_care_chunk($job,$i));$out['end']=$i+1;
            }
        }elseif($mode==='probe')$out=sb_health_probe($id);
        else {
            $target=(int)sb_post_text($_POST,'target');
            $targetToken=sb_post_text($_POST,'targetToken');
            $rel=sb_post_text($_POST,'rel');
            $fileToken=sb_post_text($_POST,'fileToken');
            $out=sb_care_locked(static function()use($mode,$id,$kind,$ticket,$target,$targetToken,$rel,$fileToken){
                $state=sb_care_state();
                sb_care_guard(!in_array($state['stage']??'',['scan','disk','apply'],true),'busy');
                if($mode==='one'&&$id>0)return ['key'=>sb_care_apply($id,$kind,$ticket)];
                if($mode==='duplicate'&&$id>0)return ['key'=>sb_care_duplicate($id,$ticket,$target,$targetToken)];
                if($mode==='purge'&&$ticket!=='')return ['removed'=>sb_care_purge($ticket)];
                if($mode==='relink'&&$id>0)return ['key'=>sb_care_relink($id,$ticket,$rel,$fileToken)];
                if($mode==='undo'&&$ticket!=='')return ['restored'=>sb_care_undo($ticket)];
                if($mode==='import')return ['id'=>sb_care_import($rel,$ticket)];
                if($mode==='recover'&&$id>0){
                    $row=sb_care_media($id);
                    foreach($row['recover']??[] as $candidate)if(hash_equals($candidate['token'],$ticket))
                        return ['id'=>sb_care_new_copy($candidate['rel'],$candidate['hash'])];
                }
                throw new \RuntimeException('invalid');
            });
        }
    }catch(\Throwable $error){
        $code=$error->getMessage();
        wp_send_json_error(in_array($code,['changed','invalid','busy','protected','backup','confirm','write','read','space','conflict','shared','editor','sizeConflict','sizeDecode'],true)?$code:'review',409);
    }
    wp_send_json_success($out);
});

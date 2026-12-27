<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// These are the historical keys owned by SmartBeaver. Never copy other plugins' ps_* options.
function sb_legacy_options(){
    return explode(' ', 'ps_additional_menu ps_backdrop ps_background ps_binding ps_blur_px ps_buttons ps_caption_fields ps_configuration ps_discussion_closed ps_featured_layout ps_feed ps_github_manifest ps_grid ps_header_logo_migrated ps_heights ps_history ps_language ps_last_check ps_last_sizes ps_layout ps_lazy_loading ps_library ps_links ps_local_faces ps_mcp_access ps_mcp_admin_generation ps_mcp_log ps_menu_drafts ps_menu_locations_migrated ps_menu_names ps_menu_open_targets ps_mobile ps_navigation ps_package ps_photos ps_picture_pairs ps_public_share_menu_removed ps_render_previous ps_rendering ps_retired ps_series ps_social_admin_cache_cleared ps_social_profiles ps_sticky_nav ps_tracking ps_turnstile ps_type ps_type_backup ps_type_redirects ps_update_source ps_webp_quality ps_webp_urls ps_wordpress_defaults_initialized sb_auto_link_names sb_lightbox_exclusions_undo sb_page_cache_release');
}
function sb_legacy_meta(){
    return explode(' ','_ps_2880 _ps_align_menu _ps_contact_form _ps_example_role _ps_focus _ps_grid_layout _ps_grid_space _ps_home_block_placed _ps_imprint_assistant _ps_model_display _ps_model_label _ps_series_block_placed _ps_series_display _ps_series_fullscreen _ps_series_label _ps_starter _sb_care_links _sb_care_twin _sb_fb_snapshot _sb_featured_layout _sb_filebird_folder _sb_gallery_previous _sb_image_dimensions _sb_lazy_images _sb_lazy_galleries _sb_lazy_videos _sb_menu_hidden _sb_menu_visual _sb_migration_parent _sb_migration_source _sb_render_mode');
}
function sb_claim_lease($key,$value){
    return sb_storage()->claim($key,$value);
}
function sb_release_lease($key,$stamp){
    return sb_storage()->release($key,$stamp);
}
// A list of names is reusable; check access and verify the actual journal
// against the current data every time it is consumed.
function sb_journal_changed($key){
    if(str_starts_with($key,'smartbeaver_sb_care_log_')||str_starts_with($key,'smartbeaver_sb_restore_'))
        wp_cache_set_last_changed('smartbeaver_journals');
}
add_action('added_option',__NAMESPACE__.'\sb_journal_changed');
add_action('deleted_option',__NAMESPACE__.'\sb_journal_changed');
function sb_journal_keys($prefix,$offset=null){
    return sb_storage()->journalKeys($prefix,$offset);
}

function sb_keys_ready(): bool {
    return get_option('smartbeaver_data_schema')==='1'&&get_option('smartbeaver_upgrade_revision')==='6';
}
// Only a recognized portfolio or a cluster of product-specific records
// authorizes importing site-wide choices. A bare ps_grid is inconclusive.
function sb_known_installation(): bool {
    $pages=get_option('ps_configuration',[])['pages']??null;
    $photos=get_option('ps_photos',[]);
    if(is_array($pages)&&array_intersect(['home','series','about','contact','shop'],array_keys($pages)))return true;
    if(is_array($photos))foreach($photos as $key=>$ids){
        if(is_array($ids)&&preg_match('/^(?:home|series-\d+)$/D',(string)$key))return true;
    }
    $matches=0;
    foreach(['ps_picture_pairs','ps_configuration','ps_photos','ps_menu_locations_migrated','ps_wordpress_defaults_initialized','ps_caption_fields','ps_grid','ps_header_logo_migrated','ps_social_admin_cache_cleared'] as $key){
        if(get_option($key,null)!==null)$matches++;
    }
    return $matches>=4||(in_array(get_option('ps_wordpress_defaults_initialized'),['1',1,true],true)&&$matches>=2);
}
function sb_legacy_contact(): bool {
    $value=get_option('ps_turnstile');
    if(!is_array($value)||!in_array($value['enabled']??null,[true,false,1,0,'1','0'],true))return false;
    foreach(['site','secret'] as $field){
        if(!is_string($value[$field]??null)||!preg_match('/^[a-zA-Z0-9_-]{1,200}$/D',$value[$field]))return false;
    }
    return !isset($value['recipient'])||$value['recipient']===''||(is_string($value['recipient'])&&is_email($value['recipient'])!==false);
}
function sb_existing_defaults(): bool {
    return get_option('smartbeaver_existing_defaults')==='1';
}
function sb_upgrade_keys($confirmed=false){
    if(!$confirmed&&sb_keys_ready())return true;
    $lock='smartbeaver_upgrade_lock';
    $stamp=time().'-'.bin2hex(random_bytes(12));
    $prior=get_option($lock,false);
    if(is_scalar($prior)&&$prior!==false&&(int)$prior<time()-max(300,(int)ini_get('max_execution_time')+60))sb_release_lease($lock,$prior);
    if(!sb_claim_lease($lock,$stamp)){
        for($i=0;$i<20;$i++){
            usleep(50000);
            wp_cache_delete('alloptions','options');wp_cache_delete('notoptions','options');
            if(!$confirmed&&sb_keys_ready())return true;
        }
        sb_upgrade_notice();return false;
    }
    try{
        if(!$confirmed&&sb_keys_ready())return true;
        $already=get_option('smartbeaver_data_schema')==='1';
        $legacy=$confirmed||(!$already&&sb_known_installation());
        if($legacy){
            $storage=sb_storage();
            if(!$storage->copyOptions()||!$storage->copyMetadata()||!$storage->copyMetadata(true)){
                sb_upgrade_notice();return false;
            }
            wp_cache_set_last_changed('smartbeaver_journals');
            add_option('smartbeaver_legacy_install','1','',false);
        }elseif(!get_option('smartbeaver_legacy_install')){
            if(sb_legacy_contact()){
                $fields=['ps_turnstile'];
                $lang=get_option('ps_language');
                if(in_array($lang,['de','en','auto'],true)||(is_array($lang)&&
                    !array_diff(array_keys($lang),['site','admin'])&&in_array($lang['site']??$lang['admin']??null,['auto','de','en'],true)))$fields[]='ps_language';
                if(!sb_storage()->copyOptions($fields)){sb_upgrade_notice();return false;}
            }
            foreach(['ps_configuration','ps_grid','ps_photos','ps_picture_pairs','ps_heights','ps_library','ps_layout','ps_rendering','ps_social_profiles','ps_type','ps_buttons','ps_mcp_access'] as $key){
                if(get_option($key,null)!==null){
                    add_option('smartbeaver_import_pending','1','',false);
                    break;
                }
            }
        }
        if($already||$legacy){
            add_option('smartbeaver_existing_defaults','1','',true);
            if(!sb_existing_defaults()){sb_upgrade_notice();return false;}
        }
        if(!add_option('smartbeaver_upgrade_revision','6','',true)&&get_option('smartbeaver_upgrade_revision')!=='6'){
            sb_upgrade_notice();return false;
        }

        if(!add_option('smartbeaver_data_schema','1','',true)&&get_option('smartbeaver_data_schema')!=='1'){
            sb_upgrade_notice();return false;
        }
        return true;
    }finally{sb_release_lease($lock,$stamp);}
}
function sb_upgrade_notice(){
    add_action('admin_notices',static function(){
        if(current_user_can('manage_options'))echo '<div class="notice notice-error"><p>'.esc_html__('SmartBeaver could not finish copying settings. The original data is still present. Check database access and reload.','smartbeaver').'</p></div>';
    });
}
function sb_restore_proof_valid($key,$data,$proof){
    if(!is_string($proof))return false;
    if(hash_equals(wp_hash($key.serialize($data)),$proof))return true;
    return get_option('smartbeaver_legacy_install')&&str_starts_with($key,'smartbeaver_')&&
        hash_equals(wp_hash(substr($key,12).serialize($data)),$proof);
}
add_action('admin_notices',static function(){
    if(!current_user_can('manage_options')||!get_option('smartbeaver_import_pending'))return;
    $screen=get_current_screen();
    if(!$screen||(!str_contains($screen->id,'smartbeaver')&&$screen->id!=='plugins'))return;
    echo '<div class="notice notice-warning"><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('smartbeaver_confirm_import');
    echo '<input type="hidden" name="action" value="smartbeaver_confirm_import"><p>'.esc_html(sb_i('Mögliche alte SmartBeaver-Daten gefunden. Nur übernehmen, wenn diese Website zuvor SmartBeaver nutzte. Fehlende Einstellungen einschließlich der Kommentarregeln und Galeriezuordnungen werden ergänzt. Vorhandene Werte bleiben erhalten.','Possible older SmartBeaver data. Import only if this site used SmartBeaver. Missing settings including comment rules and gallery assignments will be added. Existing values are kept.',__('Possible older SmartBeaver data. Import only if this site used SmartBeaver. Missing settings including comment rules and gallery assignments will be added. Existing values are kept.','smartbeaver'))).'</p><p><button class="button" name="choice" value="import">'.esc_html(sb_i('Altdaten übernehmen','Import previous settings',__('Import previous settings','smartbeaver'))).'</button> <button class="button" name="choice" value="dismiss">'.esc_html(sb_i('Überspringen','Skip',__('Skip','smartbeaver'))).'</button></p></form></div>';
});
add_action('admin_post_smartbeaver_confirm_import',static function(){
    if(!current_user_can('manage_options')||!get_option('smartbeaver_import_pending'))wp_die('403');
    check_admin_referer('smartbeaver_confirm_import');
    $choice=sb_post_text($_POST,'choice');
    if(!in_array($choice,['import','dismiss'],true))wp_die('400');
    if($choice==='import'&&!sb_upgrade_keys(true))wp_die(esc_html__('The import did not finish. Please try again.','smartbeaver'));
    delete_option('smartbeaver_import_pending');
    wp_safe_redirect(admin_url('admin.php?page=smartbeaver-studio'));exit;
});
add_action('admin_init',static function(){
    if(wp_doing_ajax()||!current_user_can('manage_options')||!isset($_SERVER['REQUEST_METHOD'])||sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))!=='GET')return;
    $links=['ps-studio'=>'admin.php?page=smartbeaver-studio','sb-migration'=>'tools.php?page=smartbeaver-migration','sb-svg'=>'options-general.php?page=smartbeaver-svg'];
    $page=sb_admin_query_text('page');
    if(!isset($links[$page]))return;
    $url=admin_url($links[$page]);
    if($page==='sb-migration'&&sb_admin_query_text('source')!=='')$url=add_query_arg('source',sanitize_key(sb_admin_query_text('source')),$url);
    wp_safe_redirect($url);exit;
});


<?php
// Run only with an isolated, disposable WordPress site as administrator.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function lc_ok($pass,$label){
    if(!$pass)throw new RuntimeException($label);
    echo "PASS $label\n";
}
function lc_refused($fn,$code){
    try{$fn();}catch(RuntimeException $e){return $e->getMessage()===$code;}
    return false;
}
$pc='powered_cache_settings';
$wpo='wpo_minify_config';
$sg='siteground_optimizer_combine_javascript_exclude';
$ls='litespeed.conf.optm-';
$active=['powered-cache/powered-cache.php','wp-optimize/wp-optimize.php','sg-cachepress/sg-cachepress.php','litespeed-cache/litespeed-cache.php','wp-super-cache/wp-cache.php'];
update_option('active_plugins',$active);
$orig=['combine_js'=>true,'js_delay'=>true,'excluded_js_files'=>"theme/foo.js\r\ncustom-script",'js_delay_exclusions'=>'',
       'js_defer_exclusions'=>'no-changes','unrelated'=>['private'=>'do-not-export']];
update_option($pc,$orig);
update_option($wpo,['enabled'=>true,'enable_js'=>true,'enable_merging_of_js'=>true,'exclude_js'=>'my-custom.js']);
update_option('siteground_optimizer_combine_javascript',1);
update_option($sg,['some-handle']);
update_option($ls.'js_comb',1);
update_option($ls.'js_defer',2);
update_option($ls.'js_exc','["custom.js"]');
update_option($ls.'js_defer_exc','[]');
$markup='<!-- wp:html --><ul class="sb-folder-gallery columns-3 sb-folder-lightbox"><li><figure><a href="/photo.jpg">Photo</a></figure></li></ul><!-- /wp:html -->';
$insert=static fn($html,$status)=>wp_insert_post(['post_type'=>'post','post_status'=>$status,'post_title'=>'Gallery','post_content'=>$html]);
$insert($markup,'draft');
$insert(str_replace(' sb-folder-lightbox','',$markup),'publish');
$insert('<p>sb-folder-lightbox</p>','publish');
lc_ok(empty(S\sb_care_system()['lightbox']),'Ignore drafts, plain galleries and text mentions');
$post=$insert($markup,'publish');
$data=S\sb_care_system()['lightbox']??[];
lc_ok(($data['pages']??0)===1 && !empty($data['ticket']),'Health check detects a live gallery and missing exclusions');
lc_ok(get_option($pc)===$orig&&!str_contains(wp_json_encode($data),'do-not-export'),'Read-only report does not disclose unrelated settings');
lc_ok(count($data['plugins'])===4,'A page cache alone is not a script optimizer');
$prefix=rtrim(dirname(wp_parse_url(S\sb_asset_url('folder-lightbox.js'),PHP_URL_PATH)),'/').'/folder-';
$rules=[$prefix.'photoswipe',$prefix.'lightbox'];
foreach(['powered_cache_delay_exclusions','powered_cache_fo_excluded_js_files','litespeed_optm_js_defer_exc','litespeed_optm_gm_js_exc','litespeed_optimize_js_excludes','rocket_delay_js_exclusions','rocket_exclude_js'] as $hook){
    $in=['mine',$rules[1]];
    $actual=apply_filters($hook,$in);
    lc_ok($actual===['mine',$rules[1],$rules[0]]&&apply_filters($hook,$actual)===$actual&&apply_filters($hook,false)===false,"Runtime protection $hook");
}
lc_ok(apply_filters('sgo_javascript_combine_exclude',['abc'])===['abc','sb-folder-photoswipe','sb-folder-lightbox','smartbeaver-sb-folder-photoswipe','smartbeaver-sb-folder-lightbox'],'SiteGround uses registered script handles');
wp_set_current_user(0);
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_change('fix',$data['ticket']),'protected'),'Deny unauthorized changes');
wp_set_current_user(1);
update_option($pc,['combine_js'=>false]+$orig);
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_change('fix',$data['ticket']),'changed')&&get_option($sg)===['some-handle'],'A stale plan cannot overwrite newer configuration');
update_option($pc,$orig);
$report=S\sb_care_lightbox_change('fix',S\sb_care_lightbox()['ticket']);
$after=get_option($pc);
lc_ok($after===array_replace($orig,['excluded_js_files'=>$orig['excluded_js_files']."\r\n".implode("\r\n",$rules),'js_delay_exclusions'=>implode("\n",$rules)]),'Powered Cache preserves custom lines, line endings and unrelated keys');
if(class_exists('PoweredCache\Optimizer\Helper')){
    foreach(['excluded_js_files','js_delay_exclusions'] as $key){
        $lines=preg_split('/\R/',$after[$key]);
        lc_ok(PoweredCache\Optimizer\Helper::matches_exclusion($lines,'<script src="https://example.test/'.$prefix.'lightbox.2.4.0.js"></script>')
            &&PoweredCache\Optimizer\Helper::matches_exclusion($lines,$prefix.'photoswipe.2.3.5.js')
            &&!PoweredCache\Optimizer\Helper::matches_exclusion($lines,$prefix.'gallery.js'),"Powered Cache matcher $key");
    }
}
lc_ok(get_option($sg)===['some-handle','sb-folder-photoswipe','sb-folder-lightbox','smartbeaver-sb-folder-photoswipe','smartbeaver-sb-folder-lightbox'],'SiteGround persists handles');
lc_ok(get_option($wpo)['exclude_js']==="my-custom.js\n".implode("\n",$rules)&&!isset(get_option($wpo)['exclude_delay_js']),'WP-Optimize only modifies enabled options');
lc_ok(json_decode(get_option($ls.'js_exc'),true)===array_merge(['custom.js'],$rules)&&json_decode(get_option($ls.'js_defer_exc'),true)===$rules,'LiteSpeed keeps JSON list format');
lc_ok(empty($report['ticket'])&&!empty($report['undo'])&&empty(S\sb_care_lightbox()['ticket']),'Second scan is idempotent and offers rollback');
$backup=get_option(S\SB_LIGHTBOX_UNDO);
$damaged=$backup;
$damaged[$pc]['fields']['excluded_js_files']='accidental change';
update_option(S\SB_LIGHTBOX_UNDO,$damaged);
$review=S\sb_care_lightbox();
lc_ok(!empty($review['backupError'])&&empty($review['undo']),'A damaged recovery record cannot restore unverified exclusions');
update_option(S\SB_LIGHTBOX_UNDO,$backup);
update_option($pc,['other'=>'new']+$after);
$undo=S\sb_care_lightbox_change('undo',$report['undo']);
lc_ok(get_option($pc)===['other'=>'new']+$orig&&get_option($sg)===['some-handle']&&get_option($ls.'js_exc')==='["custom.js"]','Undo restores only touched fields including original JSON');
update_option($pc,['js_delay_exclusions'=>['invalid']]+$orig);
update_option($ls.'js_exc','{bad}');
$bad=S\sb_care_lightbox();
lc_ok(count(array_filter($bad['plugins'],fn($p)=>$p['state']==='review'))>=2,'Malformed plugins flagged for review');
$res=S\sb_care_lightbox_change('fix',$bad['ticket']);
lc_ok(is_array(get_option($pc)['js_delay_exclusions'])&&get_option($ls.'js_exc')==='{bad}'&&get_option($sg)===['some-handle','sb-folder-photoswipe','sb-folder-lightbox','smartbeaver-sb-folder-photoswipe','smartbeaver-sb-folder-lightbox'],'Damaged configurations untouched while other plugins are fixed');
update_option($sg,['new-rule']);
$undone=S\sb_care_lightbox_change('undo',$res['undo']);
lc_ok(get_option($sg)===['new-rule']&&!empty($undone['failed']),'Rollback skips a list edited by someone else');
update_option('active_plugins',[$active[0]]);
update_option($pc,['combine_js'=>false,'js_delay'=>false,'js_defer'=>true]);
lc_ok(empty(S\sb_care_lightbox()['ticket']),'Ordinary defer alone requires no repair');
update_option($pc,['combine_js'=>true,'excluded_js_files'=>implode("\n",$rules)]);
lc_ok(empty(S\sb_care_lightbox()['ticket']),'Existing permanent rules need no edits');
update_option($pc,['combine_js'=>true,'excluded_js_files'=>"folder-photoswipe\nfolder-lightbox"]);
lc_ok(empty(S\sb_care_lightbox()['ticket']),'Short existing Powered Cache exclusions already cover these paths');
update_option($pc,['combine_js'=>true,'js_execution_method'=>'delayed']);
lc_ok(S\sb_care_lightbox()['plugins'][0]['methods']===['delay'],'Powered Cache legacy delayed mode turns off merging');
update_option($ls.'js_defer',1);
lc_ok(apply_filters('litespeed_optm_js_defer_exc',['my-script'])===['my-script'],'LiteSpeed ordinary defer stays unchanged');
update_option($ls.'js_defer',2);
update_option('active_plugins',[$active[1]]);
update_option($wpo,['enabled'=>true,'enable_merging_of_js'=>true,'exclude_js'=>['ambiguous']]);
$report=S\sb_care_lightbox();
lc_ok(empty($report['ticket'])&&$report['plugins'][0]['state']==='review','WP-Optimize requires text for its merge list, malformed arrays stay untouched');
update_option($wpo,['enabled'=>true,'enable_delay_js'=>true,'exclude_delay_js'=>['existing']]);
$report=S\sb_care_lightbox_change('fix',S\sb_care_lightbox()['ticket']);
lc_ok(get_option($wpo)['exclude_delay_js']===array_merge(['existing'],$rules),'WP-Optimize preserves supported array format for delay');
S\sb_care_lightbox_change('undo',$report['undo']);
update_option('active_plugins',['wp-rocket/wp-rocket.php','autoptimize/autoptimize.php']);
$report=S\sb_care_lightbox();
lc_ok(array_column($report['plugins'],'state')===['filter','review']&&empty($report['ticket']),'Show filter-only and manual optimizers without writing options');
update_option('active_plugins',[]);
lc_ok(empty(S\sb_care_lightbox()),'Inactive plugins have no repair');
update_option('active_plugins',[$active[0]]);
update_option($pc,['combine_js'=>true,'js_delay'=>true,'excluded_js_files'=>$rules[0]]);
$job=S\sb_care_start();
$job['stage']='done';
S\sb_care_save($job);
$token=$job['system']['lightbox']['ticket'];
lc_ok(function_exists('PortfolioStudio\sb_care_lightbox_job'),'Completed checks support one-click protection');
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_job('fix','wrong',$token),'changed'),'Reject requests for an old report');
$job=S\sb_care_lightbox_job('fix',$job['run'],$token);
lc_ok($job['system']['lightbox']['saved']===['Powered Cache']&&get_option($pc)['excluded_js_files']===implode("\n",$rules)&&
    empty(S\sb_care_state()['system']['lightbox']['ticket']),'One click stores only missing entries and updates the report');
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_job('fix',$job['run'],$token),'changed'),'Reject a replayed repair');
$job=S\sb_care_lightbox_job('undo',$job['run'],$job['system']['lightbox']['undo']);
lc_ok(!array_key_exists('js_delay_exclusions',get_option($pc))&&get_option($pc)['excluded_js_files']===$rules[0],'Undo removes fields absent before the repair');
$before=get_option($pc);
lc_ok(function_exists('PortfolioStudio\sb_care_lightbox_auto_set')&&!S\sb_care_lightbox_auto(),'Persistence on future checks is opt-in');
wp_set_current_user(0);
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_auto_set('1'),'protected'),'No automatic changes without permission');
wp_set_current_user(1);
lc_ok(lc_refused(fn()=>S\sb_care_lightbox_auto_set('wrong'),'confirm'),'Reject invalid auto setting');
lc_ok(S\sb_care_lightbox_auto_set('1')['enabled']&&get_option($pc)===$before,'Opt in without modifying existing rules');
$block=static fn($new,$old)=>$old;
$lastBackup=get_option(S\SB_LIGHTBOX_UNDO,[]);
add_filter('pre_update_option_powered_cache_settings',$block,10,2);
$job=S\sb_care_start();
remove_filter('pre_update_option_powered_cache_settings',$block,10);
lc_ok($job['stage']==='scan'&&$job['system']['lightbox']['failed']===['Powered Cache']&&get_option($pc)===$before,'An unsuccessful automatic write does not interrupt the scan');
lc_ok(get_option(S\SB_LIGHTBOX_UNDO,[])===$lastBackup,'No successful changes means no replacement of the earlier backup');
$job=S\sb_care_start();
lc_ok($job['system']['lightbox']['saved']===['Powered Cache']&&get_option($pc)['js_delay_exclusions']===implode("\n",$rules),'Next website check repairs missing rules automatically');
$job=S\sb_care_start();
lc_ok(empty($job['system']['lightbox']['saved'])&&!empty($job['system']['lightbox']['undo']),'No repeat write, backup remains available');
$job['stage']='done';
S\sb_care_save($job);
lc_ok(!S\sb_care_lightbox_auto_set('0')['enabled']&&!S\sb_care_status()['lightboxAuto'],'Disabling automation is reflected immediately');
$job=S\sb_care_lightbox_job('undo',$job['run'],$job['system']['lightbox']['undo']);
lc_ok(get_option($pc)===$before,'Automatic changes can be rolled back');



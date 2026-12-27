<?php
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function revision_case($v,$msg){if(!$v)throw new RuntimeException($msg);echo 'PASS '.$msg."\n";}
$gallery=S\sb_gallery_snapshot();
foreach(['smartbeaver_import_pending','smartbeaver_ps_turnstile','smartbeaver_ps_language','smartbeaver_legacy_install','smartbeaver_upgrade_revision'] as $name)delete_option($name);
$sample=['site'=>'Example-Key','secret'=>'dev-only','enabled'=>true,'form'=>true];
update_option('ps_turnstile',$sample);
update_option('ps_language','de');
update_option('smartbeaver_data_schema','1');
update_option('smartbeaver_svg_v1',['access'=>'admin','preview'=>0,'kb'=>256]);
update_option('smartbeaver_ps_lazy_loading',['images'=>'eager','galleries'=>'original','videos'=>'click']);
revision_case(S\sb_upgrade_keys()&&get_option('smartbeaver_ps_turnstile')===$sample&&S\sb_turnstile_ready(S\sb_turnstile_settings())&&S\sb_site_language_choice()==='de','repair incomplete R5 with existing schema');
revision_case(S\sb_svg_settings()['access']==='admin'&&S\sb_lazy_values()['images']==='eager'&&S\sb_lazy_values()['videos']==='click','explicit preferences retained');
$sample['enabled']=false;
update_option('smartbeaver_ps_turnstile',$sample);
delete_option('smartbeaver_upgrade_revision');
revision_case(S\sb_upgrade_keys()&&get_option('smartbeaver_ps_turnstile')===$sample,'keep deliberately disabled Turnstile');
revision_case(S\sb_gallery_snapshot()===$gallery,'same gallery snapshot');
$values=S\sb_form_fields(['unrelated'=>['bad'=>[]],'provider'=>'matomo','site_id'=>'43'],['provider','site_id']);
revision_case($values===['provider'=>'matomo','site_id'=>'43'],'only declared form fields');
delete_user_meta(get_current_user_id(),'smartbeaver_studio_language');
add_filter('gettext_smartbeaver',static fn($translation,$text)=>$text==='Save image sizes'?'Enregistrer':$translation,10,2);
revision_case(S\sb_i('Größen speichern','Save image sizes',__('Save image sizes','smartbeaver'))==='Enregistrer','WordPress translation in auto mode');
update_user_meta(get_current_user_id(),'smartbeaver_studio_language','de');
revision_case(S\sb_i('Größen speichern','Save image sizes',__('Save image sizes','smartbeaver'))==='Größen speichern','manual language retained');
$active=S\sb_heights();
update_option('smartbeaver_global_sizes','0');
revision_case(!S\sb_global_sizes()&&S\sb_heights()===$active,'disable global sizes without losing gallery choices');
update_option('smartbeaver_global_sizes','1');
revision_case(S\sb_global_sizes()&&S\sb_heights()===$active,'re-enable global sizes');


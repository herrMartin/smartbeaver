<?php
// Run with an isolated WordPress instance, a working administrator and SmartBeaver active.
use PortfolioStudio as S;
if(PHP_SAPI!=='cli'||!defined('SB_DISPOSABLE_TEST')||!SB_DISPOSABLE_TEST)exit;
function footer_check($ok,$label){
    if(!$ok)throw new RuntimeException("FAIL $label");
    echo "PASS $label\n";
}
function footer_page($id){
    global $wp_query,$post;
    $wp_query=new WP_Query(['page_id'=>$id,'post_type'=>'page']);
    $post=get_post($id);
    footer_check(is_singular('page')&&get_queried_object_id()===$id,'Correct page context');
}
function footer_submit($choice=null){
    $data=['action'=>'smartbeaver_ps_setup','_wpnonce'=>wp_create_nonce('smartbeaver_ps_setup'),'mapping'=>S\configuration()['pages']];
    if($choice!==null)$data['privacy_link_scope']=$choice;
    $_POST=$_REQUEST=$data;
    $redirect=static function(){throw new RuntimeException('redirect');};
    add_filter('wp_redirect',$redirect);
    try{do_action('admin_post_smartbeaver_ps_setup');}
    catch(RuntimeException $e){if($e->getMessage()!=='redirect')throw $e;}
    finally{remove_filter('wp_redirect',$redirect);}
}
$create=static fn($name)=>wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$name]);
$theme=$create('Theme');$home=$create('Home');$privacy=$create('Privacy');$notice=$create('Legal notice');
update_option('wp_page_for_privacy_policy',$privacy);
update_option('smartbeaver_ps_configuration',['pages'=>[]]);
footer_page($theme);
footer_check(S\contact_privacy_url()===get_permalink($privacy),'WordPress privacy URL is available');
footer_check(S\sb_legal_links()===[]&&!in_array('sb-has-legal-links',get_body_class(),true),'Do not inject an extra privacy link or spacing on a theme page');
update_option('smartbeaver_ps_configuration',['pages'=>['home'=>$home]]);
footer_check(S\sb_legal_links()===[],'An unrelated theme page stays untouched alongside a portfolio');
footer_page($home);
footer_check(array_column(S\sb_legal_links(),'url')===[get_permalink($privacy)],'Keep portfolio privacy link by default');
ob_start();S\setup_panel();$html=ob_get_clean();
$tags=new WP_HTML_Tag_Processor($html);
while($tags->next_tag('SELECT')&&$tags->get_attribute('name')!=='privacy_link_scope'){}
footer_check($tags->get_attribute('name')==='privacy_link_scope'&&$tags->next_tag('OPTION')
    &&$tags->get_attribute('value')==='portfolio'&&$tags->get_attribute('selected')!==null,'Show the current display scope in Setup');
footer_submit('off');
footer_check(S\sb_legal_links()===[]&&get_option('wp_page_for_privacy_policy')==$privacy&&S\contact_privacy_url()===get_permalink($privacy),'Off hides the extra link without changing the policy or form URL');
footer_submit();
footer_check(S\sb_legal_links()===[],'A previous setup form cannot reset the choice');
footer_submit('unexpected');
footer_check(S\sb_legal_links()===[],'Ignore unknown modes');
$config=S\configuration();$config['imprint']=$notice;update_option('smartbeaver_ps_configuration',$config);
footer_check(array_column(S\sb_legal_links(),'url')===[get_permalink($notice)],'Hiding Privacy leaves the legal notice available');
footer_submit('site');
footer_page($theme);
footer_check(array_column(S\sb_legal_links(),'url')===[get_permalink($notice),get_permalink($privacy)],'Site-wide display remains available by explicit choice');
wp_update_post(['ID'=>$privacy,'post_status'=>'draft']);
footer_check(array_column(S\sb_legal_links(),'url')===[get_permalink($notice)],'A draft policy cannot be exposed');
wp_update_post(['ID'=>$privacy,'post_status'=>'publish']);
footer_submit('portfolio');
footer_check(array_column(S\sb_legal_links(),'url')===[get_permalink($notice)],'Portfolio-only setting works after saving');
footer_page($home);
footer_check(count(S\sb_legal_links())===2,'Restoring the option brings the policy back on portfolio pages');

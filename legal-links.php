<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_privacy_scopes(){
    return [
        'portfolio'=>sb_i('Nur auf SmartBeaver-Portfolioseiten','Only on SmartBeaver portfolio pages',__('Only on SmartBeaver portfolio pages','smartbeaver')),
        'off'=>sb_i('Aus – das Theme zeigt den Link','Off – my theme handles the link',__('Off – my theme handles the link','smartbeaver')),
        'site'=>sb_i('Auf der ganzen Website','Across the entire website',__('Across the entire website','smartbeaver')),
    ];
}
function sb_privacy_scope($config){
    $scope=$config['privacy_link_scope']??null;
    return in_array($scope,['off','site','portfolio'],true)?$scope:'portfolio';
}
function sb_legal_links(){
    $links=[];
    $config=configuration();
    $imprint=$config['imprint']?get_post((int)$config['imprint']):null;
    if($imprint&&$imprint->post_type==='page'&&$imprint->post_status==='publish'&&$imprint->post_password===''){
        $href=get_permalink($imprint);
        if($href)$links[]=['url'=>$href,'label'=>$config['imprint_label']?: (sb_de()?'Impressum':'Legal notice')];
    }
    // A WordPress policy assignment alone does not request another fixed link in the theme.
    $scope=sb_privacy_scope($config);
    $show=$scope==='site'||($scope==='portfolio'&&is_singular(['page','post'])
        &&!post_password_required()&&sb_portfolio_role(get_queried_object_id()));
    if($show&&($privacy=contact_privacy_url())){
        $links[]=['url'=>$privacy,'label'=>sb_de()?'Datenschutz':'Privacy'];
    }
    return $links;
}

add_action('wp_enqueue_scripts',static function(){
    if(!sb_legal_links())return;
    $handle=BASE.'-legal-links';
    wp_enqueue_style($handle,sb_asset_url('legal-links.css'),[],sb_version());
    $settings=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $marks=sb_link_marks($settings);
    $css='.sb-legal-links a[aria-current="page"] .sb-legal-label{'.($marks[$settings['nav_current']]??'').'}';
    $css.='.sb-legal-links a:is(:hover,:active) .sb-legal-label{'.($marks[$settings['nav_hover']]??'').'}';
    if($settings['menu_style']==='custom')$css.='.sb-legal-links{'.sb_menu_surface_css($settings).'}';
    elseif(role(get_queried_object_id())==='home')$css.='.sb-legal-links{'.panel_vars().'}';
    wp_add_inline_style($handle,$css);
});

add_filter('body_class',static function($classes){
    if(sb_legal_links())$classes[]='sb-has-legal-links';
    return $classes;
});

add_action('wp_footer',static function(){
    $links=sb_legal_links();
    if(!$links)return;
    $settings=get_option('smartbeaver_ps_links',[])+sb_nav_defaults();
    $surface=$settings['menu_style']==='custom'?'custom':'auto';
    echo '<nav class="sb-legal-links" data-surface="'.esc_attr($surface).'" data-joined="'.(int)($settings['menu_joined']==='1').'" aria-label="'.esc_attr(sb_de()?'Rechtliche Informationen':'Legal information').'"><div class="sb-legal-menu">';
    $current=is_singular()?get_permalink(get_queried_object_id()):null;
    $brackets=$settings['menu_wrap']==='brackets';
    foreach($links as $link){
        echo '<a href="'.esc_url($link['url']).'"'.($current===$link['url']?' aria-current="page"':'').'><span class="sb-legal-label">';
        if($brackets)echo '<span aria-hidden="true">[&nbsp;</span>';
        echo esc_html($link['label']);
        if($brackets)echo '<span aria-hidden="true">&nbsp;]</span>';
        echo '</span></a>';
    }
    echo '</div></nav>';
},5);

add_action('transition_post_status',static function($status,$previous,$post){
    if($status===$previous||($status!=='publish'&&$previous!=='publish'))return;
    $config=configuration();
    $legal=[(int)$config['imprint'],(int)get_option('wp_page_for_privacy_policy'),(int)($config['pages']['privacy']??0)];
    if(in_array($post->ID,$legal,true))sb_clear_cache();
},10,3);

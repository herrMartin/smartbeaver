<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
(static function(){
$smartbeaver_key=sb_portfolio_role(get_queried_object_id());
$smartbeaver_home=$smartbeaver_key==='home';
$smartbeaver_views=$smartbeaver_home?sb_home_screens():sb_series_screens($smartbeaver_key);
$smartbeaver_canvas=$smartbeaver_home||$smartbeaver_views;
$smartbeaver_pairs=$smartbeaver_views?$smartbeaver_views[0]==='pairs':($smartbeaver_home&&sb_home_pairs_open());
$smartbeaver_clean=$smartbeaver_views?$smartbeaver_views[0]==='clean':sb_buttons()['start']==='clean';
$smartbeaver_viewer=[];
if(str_starts_with($smartbeaver_key,'series-')&&((get_option('smartbeaver_ps_grid',[])['grid_series_loop']??'1')==='1')){
    $smartbeaver_viewer=array_keys(sb_public_viewer_series());
}
$smartbeaver_items=sb_primary_menu_id()?[]:nav_active('main');
$smartbeaver_series=in_array('series',$smartbeaver_items,true)?array_filter(nav_active('sub'),static fn($smartbeaver_k)=>url($smartbeaver_k)):[];
$smartbeaver_shop_position=sb_shop_position(configuration()['shop_position']);
$smartbeaver_shop=pages()['shop']??0;
$smartbeaver_shop_url=$smartbeaver_shop&&get_post_status($smartbeaver_shop)==='publish'?url('shop'):'';
if(!$smartbeaver_shop_url||$smartbeaver_shop_position!=='menu'){
    $smartbeaver_items=array_diff($smartbeaver_items,['shop']);
    $smartbeaver_series=array_diff($smartbeaver_series,['shop']);
}
?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><?php sb_portfolio_head($smartbeaver_key); ?></head>
<body <?php body_class('hs-body'); ?>><?php wp_body_open(); ?>
<div id="hs-site" data-start="<?php echo $smartbeaver_clean?'clean':'shuffle'; ?>" data-lang="<?php echo esc_attr(sb_languages()['site']); ?>" class="<?php echo $smartbeaver_canvas?('is-home'.($smartbeaver_pairs?' sb-pairs-home':'')):(str_starts_with($smartbeaver_key,'series-')?'is-series':''); ?>"<?php
    if($smartbeaver_canvas)echo ' data-vertical-prints="'.esc_attr(wp_json_encode(SB_VERTICAL_PRINTS)).'"';
    if($smartbeaver_views)echo ($smartbeaver_home?' data-home-views':' data-series-views').'="'.esc_attr(implode(' ',$smartbeaver_views)).'"';
?>>
<?php
$smartbeaver_logo=sb_header_logo_image();
$smartbeaver_site_name=get_bloginfo('name');
$smartbeaver_show_name=!$smartbeaver_logo['src']||configuration()['logo_show_name'];
backdrop_element(); ?>
<header class="hs-top" style="--sb-logo-width:<?php echo esc_attr(sb_logo_width(configuration()['logo_width'])); ?>px" data-sticky="<?php echo get_option('smartbeaver_ps_sticky_nav','1')==='1'?'1':'0'; ?>">
<a class="hs-logo" href="<?php echo esc_url(url('home') ?: home_url('/')); ?>">
<?php if($smartbeaver_logo['src']): ?><img src="<?php echo esc_url($smartbeaver_logo['src']); ?>"<?php if($smartbeaver_logo['srcset']): ?> srcset="<?php echo esc_attr($smartbeaver_logo['srcset']); ?>" sizes="<?php echo esc_attr($smartbeaver_logo['sizes']); ?>"<?php endif; ?> alt="<?php echo esc_attr($smartbeaver_show_name?'':$smartbeaver_site_name); ?>" width="<?php echo esc_attr($smartbeaver_logo['width']); ?>" height="<?php echo esc_attr($smartbeaver_logo['height']); ?>"<?php if(configuration()['invert']): ?> data-logo-contrast<?php endif; ?>><?php endif; ?>
<?php if($smartbeaver_show_name): ?><span class="hs-logo-name"><?php echo esc_html($smartbeaver_site_name); ?></span><?php endif; ?>
</a>
<?php $smartbeaver_appearance=get_option('smartbeaver_ps_links',[])+sb_links_default();
$smartbeaver_wrap=static fn($name)=>$smartbeaver_appearance['menu_wrap']==='plain'?$name:'[ '.$name.' ]'; ?>
<button class="hs-menu" aria-expanded="false" aria-controls="hs-nav" data-plain="<?php echo (int)($smartbeaver_appearance['menu_wrap']==='plain'); ?>"><?php echo esc_html($smartbeaver_wrap(sb_de()?'Menü':'Menu')); ?></button>
<nav id="hs-nav" data-joined="<?php echo ($smartbeaver_appearance['menu_joined']??'0')==='1'?'1':'0'; ?>" data-align="<?php echo $smartbeaver_appearance['menu_align']==='right'?'right':'center'; ?>" data-surface="<?php echo $smartbeaver_appearance['menu_style']==='custom'?'custom':'auto'; ?>" aria-label="<?php echo sb_de()?'Hauptnavigation':'Main'; ?>">
<?php foreach($smartbeaver_items as $smartbeaver_k):
    $smartbeaver_label=$smartbeaver_wrap(sb_menu_label('main',$smartbeaver_k));
    if($smartbeaver_k!=='series') {link_to($smartbeaver_k,$smartbeaver_label,true,'main');continue;}
    if ($smartbeaver_series): ?><details class="sb-series-menu"><summary data-label="<?php echo esc_attr($smartbeaver_label); ?>"><?php echo esc_html($smartbeaver_label); ?><span class="sb-fold" aria-hidden="true"></span></summary><div><?php foreach ($smartbeaver_series as $smartbeaver_child) link_to($smartbeaver_child,sb_menu_label('sub',$smartbeaver_child),false,'sub'); ?></div></details><?php endif;
endforeach; ?>
<?php sb_render_additional_menu($smartbeaver_wrap,array_values(array_intersect_key(
    pages(),array_flip(array_merge($smartbeaver_items,in_array('series',$smartbeaver_items,true)?$smartbeaver_series:[]))
))); ?>
<?php sb_social_links('menu'); ?>
</nav></header>
<main class="hs-main">
<?php while (have_posts()) { the_post(); portfolio_content($smartbeaver_key); } ?>
<?php if (!$smartbeaver_canvas&&(str_starts_with($smartbeaver_key,'series-') || $smartbeaver_key==='about')): ?><div class="hs-end"><?php link_to('contact'); ?></div><?php endif; ?>
<?php if ($smartbeaver_canvas):
    $smartbeaver_grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $smartbeaver_formats=sb_clean_formats($smartbeaver_grid['grid_home_clean_formats']);
    $smartbeaver_default=sb_home_default_format($smartbeaver_grid['grid_home_default_format'],$smartbeaver_formats); ?>
    <div class="hs-actions" data-dock="<?php echo esc_attr(sb_dock_data()); ?>" data-clean-format="<?php echo esc_attr($smartbeaver_default); ?>" hidden>
        <div><button data-move="-1" aria-label="<?php echo sb_de()?'Nach links':'Scroll left'; ?>">←</button><button data-move="1" aria-label="<?php echo sb_de()?'Nach rechts':'Scroll right'; ?>">→</button></div>
        <?php if(!$smartbeaver_views||count($smartbeaver_views)>1)sb_switch(); ?>
    </div>
    <?php if($smartbeaver_home&&$smartbeaver_formats&&sb_studio_preview()): ?>
    <label class="hs-clean-format" hidden>
        <?php echo esc_html(sb_de()?'Bildformat':'Photo format'); ?>
        <select>
        <option value="original" <?php selected($smartbeaver_default,'original'); ?>><?php echo esc_html(sb_de()?'Originalformat':'Original proportions'); ?></option>
        <option value="auto" <?php selected($smartbeaver_default,'auto'); ?>><?php echo esc_html(sb_de()?'Automatisch':'Automatic'); ?></option>
        <?php foreach($smartbeaver_formats as $smartbeaver_format): ?>
            <option value="<?php echo esc_attr($smartbeaver_format); ?>" <?php selected($smartbeaver_default,$smartbeaver_format); ?>><?php echo esc_html($smartbeaver_format); ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <?php endif; ?>
<?php endif; ?>
</main>
<?php if($smartbeaver_shop_url&&$smartbeaver_shop_position!=='menu'&&$smartbeaver_key!=='shop'): ?>
    <a class="hs-shop-link" data-position="<?php echo esc_attr($smartbeaver_shop_position); ?>" href="<?php echo esc_url($smartbeaver_shop_url); ?>"><?php echo esc_html(sb_menu_label('main','shop')?:sb_menu_label('sub','shop')); ?></a>
<?php endif; ?>
<dialog aria-label="<?php echo sb_de()?'Foto':'Photograph'; ?>" class="hs-viewer"<?php if($smartbeaver_viewer): ?>
    data-series-order="<?php echo esc_attr(wp_json_encode($smartbeaver_viewer)); ?>"
    data-series-id="<?php echo absint(get_queried_object_id()); ?>"
    data-series-endpoint="<?php echo esc_url(rest_url('smartbeaver/v1/viewer-series')); ?>"
<?php endif; ?>><img alt=""><button class="hs-close" aria-label="<?php echo sb_de()?'Schließen':'Close'; ?>">×</button><button data-slide="-1" aria-label="<?php echo sb_de()?'Zurück':'Previous'; ?>">←</button><button data-slide="1" aria-label="<?php echo sb_de()?'Weiter':'Next'; ?>">→</button><output aria-live="polite"></output></dialog>
</div><?php if(sb_front_photo_actions($smartbeaver_key))sb_focus_share_dialog(); ?>
<?php wp_footer(); ?></body></html>
<?php
})();

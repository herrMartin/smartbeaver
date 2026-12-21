<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
$key=role(get_queried_object_id());
$home=$key==='home';
$items=nav_active('main');
$series=array_filter(nav_active('sub'),static fn($k)=>url($k));
?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><?php sb_portfolio_head($key); ?></head>
<body <?php body_class('hs-body'); ?>><?php wp_body_open(); ?>
<div id="hs-site" data-start="<?php echo sb_buttons()['start']==='clean'?'clean':'shuffle'; ?>" data-lang="<?php echo sb_languages()['site']; ?>" class="<?php echo $home?'is-home':(str_starts_with($key,'series-')?'is-series':''); ?>"<?php if($home)echo ' data-vertical-prints="'.esc_attr(wp_json_encode(SB_VERTICAL_PRINTS)).'"'; ?>>
<?php backdrop_element(); ?><header class="hs-top" data-sticky="<?php echo get_option('ps_sticky_nav','1')==='1'?'1':'0'; ?>">
<a class="hs-logo" href="<?php echo esc_url(url('home') ?: home_url('/')); ?>"><?php if(logo_url()): ?><img src="<?php echo esc_url(logo_url()); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" width="72" height="72"><?php else: echo esc_html(get_bloginfo('name')); endif; ?></a>
<?php $appearance=get_option('ps_links',[])+sb_links_default();
$wrap=static fn($name)=>$appearance['menu_wrap']==='plain'?$name:'[ '.$name.' ]'; ?>
<button class="hs-menu" aria-expanded="false" aria-controls="hs-nav" data-plain="<?php echo (int)($appearance['menu_wrap']==='plain'); ?>"><?php echo esc_html($wrap(sb_de()?'Menü':'Menu')); ?></button>
<nav id="hs-nav" data-align="<?php echo $appearance['menu_align']==='right'?'right':'center'; ?>" data-surface="<?php echo $appearance['menu_style']==='custom'?'custom':'auto'; ?>" aria-label="<?php echo sb_de()?'Hauptnavigation':'Main'; ?>">
<?php foreach($items as $k):
    $label=$wrap(sb_menu_label('main',$k));
    if($k!=='series') {link_to($k,$label,true);continue;}
    if ($series): ?><details class="sb-series-menu"><summary data-label="<?php echo esc_attr($label); ?>"><?php echo esc_html($label); ?></summary><div><?php foreach ($series as $child) link_to($child,sb_menu_label('sub',$child)); ?></div></details><?php endif;
endforeach; ?>
<?php sb_share_menu($key); ?>
<?php sb_social_links('menu'); ?>
</nav></header>
<main class="hs-main">
<?php while (have_posts()) { the_post(); portfolio_content($key); } ?>
<?php if($key==='contact')sb_social_links('contact'); ?>
<?php if (str_starts_with($key,'series-') || $key==='about'): ?><div class="hs-end"><?php link_to('contact'); ?></div><?php endif; ?>
<?php if ($home): ?><div class="hs-actions" data-dock="<?php echo sb_dock_data(); ?>" hidden><div><button data-move="-1" aria-label="<?php echo sb_de()?'Nach links':'Scroll left'; ?>">←</button><button data-move="1" aria-label="<?php echo sb_de()?'Nach rechts':'Scroll right'; ?>">→</button></div><?php sb_switch(); ?></div><?php endif; ?>
</main>
<dialog aria-label="<?php echo sb_de()?'Foto':'Photograph'; ?>" class="hs-viewer"><img alt=""><button class="hs-close" aria-label="<?php echo sb_de()?'Schließen':'Close'; ?>">×</button><button data-slide="-1" aria-label="<?php echo sb_de()?'Zurück':'Previous'; ?>">←</button><button data-slide="1" aria-label="<?php echo sb_de()?'Weiter':'Next'; ?>">→</button><output aria-live="polite"></output></dialog>
</div><?php wp_footer(); ?></body></html>

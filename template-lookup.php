<?php
namespace PortfolioStudio;

defined('ABSPATH') || exit;

function sb_use_direct_portfolio_template(): bool {
    if (
        (isset($_SERVER['REQUEST_METHOD'])&&is_string($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'') !== 'GET'
        || (isset($_SERVER['REQUEST_URI'])&&str_contains(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])),'?'))
        || is_user_logged_in()
        || is_preview()
        || is_customize_preview()
        || is_embed()
        || is_feed()
        || is_404()
        || !wp_is_block_theme()
        || !function_exists('_block_template_add_skip_link')
        || !is_singular(['page', 'post'])
        || post_password_required()
    ) {
        return false;
    }

    $role = role(get_queried_object_id());
    return ($role === 'home' && is_front_page()) || str_starts_with($role, 'series-');
}

function sb_preserve_portfolio_skip_link_style(bool $required = false): bool {
    static $preserve = false;
    return $preserve = $preserve || $required;
}

// WordPress passes each template hierarchy immediately before resolving it.
// Intercept only that lookup, never unrelated template parts or editor calls.
function sb_enable_portfolio_template_shortcut(): void {
    if(!sb_use_direct_portfolio_template())return;
    $pending=[];
    $before=static function($files)use(&$pending){
        $pending=array_map(static fn($name)=>preg_replace('/\.(php|html)$/','',$name),$files);
        return $files;
    };
    $done=static function($file)use(&$pending){$pending=[];return $file;};
    $lookup=static function($templates,$query,$type)use(&$pending){
        if($templates!==null||$type!=='wp_template'||!$pending||array_keys($query)!==['slug__in']
            ||empty($query['slug__in'])||$query['slug__in']!==array_slice($pending,0,count($query['slug__in'])))return $templates;
        $pending=[];
        sb_preserve_portfolio_skip_link_style(
            has_action('wp_enqueue_scripts','wp_enqueue_block_template_skip_link')!==false
            &&has_action('wp_footer','the_block_template_skip_link')!==false
        );
        return [];
    };
    $types=['frontpage','single','page','singular','privacypolicy','index'];
    foreach($types as $name){
        add_filter($name.'_template_hierarchy',$before,PHP_INT_MAX);
        add_filter($name.'_template',$done,PHP_INT_MIN);
    }
    add_filter('pre_get_block_templates',$lookup,PHP_INT_MAX-1,3);
    add_filter('template_include',static function($file)use($types,$before,$done,$lookup){
        foreach($types as $name){
            remove_filter($name.'_template_hierarchy',$before,PHP_INT_MAX);
            remove_filter($name.'_template',$done,PHP_INT_MIN);
        }
        remove_filter('pre_get_block_templates',$lookup,PHP_INT_MAX-1);
        return $file;
    },PHP_INT_MIN);
}


add_action('template_redirect', __NAMESPACE__ . '\\sb_enable_portfolio_template_shortcut', PHP_INT_MAX);
add_action('wp_enqueue_scripts', static function () {
    if (sb_preserve_portfolio_skip_link_style()) {
        wp_enqueue_style('wp-block-template-skip-link');
    }
});

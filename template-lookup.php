<?php
namespace PortfolioStudio;

defined('ABSPATH') || exit;

function sb_use_direct_portfolio_template(): bool {
    if (
        ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
        || !empty($_GET)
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

function sb_skip_portfolio_block_template_lookup($templates, $query, $type) {
    if ($templates !== null || $type !== 'wp_template' || array_keys($query) !== ['slug__in']) {
        return $templates;
    }

    // Restrict the shortcut to the main WordPress template loader. Template
    // parts and lookups made by other plugins still run through core.
    $stack = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8);
    $expected = ['apply_filters', 'get_block_templates', 'resolve_block_template', 'locate_block_template', 'get_query_template'];
    $functions = array_column($stack, 'function');
    $start = array_search('get_block_templates', $functions, true);
    if ($start === false || $start < 1 || array_slice($functions, $start - 1, count($expected)) !== $expected) {
        return $templates;
    }
    if (
        ($stack[$start + 3]['file'] ?? '') !== ABSPATH . WPINC . '/template.php'
        || ($stack[$start + 4]['file'] ?? '') !== ABSPATH . WPINC . '/template-loader.php'
    ) {
        return $templates;
    }
    // On block themes WordPress normally enqueues this stylesheet after
    // resolving a template, even when template_include selects our PHP file.
    sb_preserve_portfolio_skip_link_style(
        has_action('wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link') !== false
        && has_action('wp_footer', 'the_block_template_skip_link') !== false
    );
    return [];
}

function sb_enable_portfolio_template_shortcut(): void {
    if (!sb_use_direct_portfolio_template()) {
        return;
    }
    add_filter('pre_get_block_templates', __NAMESPACE__ . '\\sb_skip_portfolio_block_template_lookup', PHP_INT_MAX - 1, 3);
    // Remove the shortcut before template_include callbacks enqueue assets or
    // request other block templates.
    add_filter('template_include', static function ($file) {
        remove_filter('pre_get_block_templates', __NAMESPACE__ . '\\sb_skip_portfolio_block_template_lookup', PHP_INT_MAX - 1);
        return $file;
    }, PHP_INT_MIN);
}

add_action('template_redirect', __NAMESPACE__ . '\\sb_enable_portfolio_template_shortcut', PHP_INT_MAX);
add_action('wp_enqueue_scripts', static function () {
    if (sb_preserve_portfolio_skip_link_style()) {
        wp_enqueue_style('wp-block-template-skip-link');
    }
});

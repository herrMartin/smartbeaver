<?php
// Run after wp-load.php on a disposable test site with SmartBeaver enabled.
// Set REST_REQUEST before bootstrap for the REST case. Do not define WP_CLI or DOING_AJAX.
if (PHP_SAPI !== 'cli' || !defined('SB_DISPOSABLE_TEST') || SB_DISPOSABLE_TEST !== true) exit;
if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
    throw new RuntimeException('Run outside the admin-only media loader.');
}
$root = trailingslashit(wp_get_upload_dir()['baseurl']);
$target = 'smartbeaver/media/15-'.str_repeat('a', 24).'/image.webp';
update_option('smartbeaver_ps_webp_urls', [
    'a.jpg'=>'b.webp', 'c.jpg'=>$target, 'd.jpg'=>'../outside/file.jpg',
    'e.jpg'=>'f.jpg', 'f.jpg'=>'e.jpg', 'g.jpg'=>'g.webp',
]);
$html = '<!-- wp:image --><figure class="wp-block-image"><img src="'.$root.'a.jpg" alt=""/></figure><!-- /wp:image -->';
if (defined('REST_REQUEST') && REST_REQUEST) {
    wp_set_current_user(1);
    $id = wp_insert_post(['post_type'=>'post', 'post_status'=>'publish', 'post_title'=>'SmartBeaver test'], true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    $request = new WP_REST_Request('POST', '/wp/v2/posts/'.$id);
    $request->set_param('content', $html);
    $request->set_param('context', 'edit');
    $response = rest_do_request($request);
    $data = $response->get_data();
    if ($response->get_status() !== 200 || $data['content']['raw'] !== $html ||
        get_post_field('post_content', $id, 'raw') !== $html ||
        !str_contains($data['content']['rendered'], 'b.webp')) throw new RuntimeException('REST save or response failed');
}
if (!str_contains(do_blocks($html), 'b.webp')) throw new RuntimeException('Block render failed');
foreach (['a.jpg'=>'b.webp','c.jpg'=>$target,'d.jpg'=>'d.jpg','e.jpg'=>'e.jpg','g.jpg'=>'g.webp','h.jpg'=>'h.jpg'] as $src=>$dst) {
    if (PortfolioStudio\sb_webp_links($root.$src) !== $root.$dst) throw new RuntimeException('Unexpected URL for '.$src);
}
echo "PASS remapped media URLs\n";

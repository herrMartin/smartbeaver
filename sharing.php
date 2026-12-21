<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_sharing_enabled(){
    return (bool)get_option('ps_sharing_enabled',true);
}

function sb_share_menu($key){
    if(!sb_sharing_enabled()||($key!=='home'&&!str_starts_with($key,'series-')))return;
    $post=get_queried_object();
    if(!$post instanceof \WP_Post||$post->post_status!=='publish'||$post->post_password!==''||is_preview())return;

    $url=rawurlencode(get_permalink($post));
    $title=rawurlencode(get_the_title($post));
    $options=[
        'Facebook'=>'https://www.facebook.com/sharer/sharer.php?u='.$url,
        'WhatsApp'=>'https://wa.me/?text='.$url,
        sb_de()?'E-Mail':'Email'=>'mailto:?subject='.$title.'&body='.$url,
    ];
    ?>
    <details class="sb-sharing">
        <summary><?php echo sb_de()?'Teilen':'Share'; ?></summary>
        <div>
            <?php foreach($options as $label=>$link): ?>
                <a href="<?php echo esc_url($link); ?>" rel="noreferrer"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
    </details>
    <?php
}

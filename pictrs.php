<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_PICTRS_BLOCK='smartbeaver/pictrs';

function sb_https_url($value){
    if(!is_string($value)||strlen($value)>2048||preg_match('/[\x00-\x20\\\\]/',$value))return '';
    $target=wp_parse_url($value);
    if(!$target||strtolower($target['scheme']??'')!=='https'||empty($target['host'])||isset($target['user'])||isset($target['pass']))return '';
    return esc_url_raw($value,['https']);
}

function sb_pictrs_render($attrs){
    $url=sb_https_url($attrs['url']??'');
    if(!$url)return '';
    $embed=!empty($attrs['embed']);
    $host=strtolower(rtrim(wp_parse_url($url,PHP_URL_HOST),'.'));
    foreach([home_url(),site_url(),admin_url()] as $local){
        if($host===strtolower(rtrim(wp_parse_url($local,PHP_URL_HOST)??'','.')))$embed=false;
    }
    $label=trim(sanitize_text_field($attrs['label']??''))?: (sb_de()?'Shop oder Kundengalerie öffnen':'Open shop or client gallery');
    $link='<a href="'.esc_url($url).'" rel="external">'.esc_html($label).'</a>';
    if(!$embed)return '<div '.get_block_wrapper_attributes().'>'.$link.'</div>';
    wp_enqueue_script(BASE.'-pictrs-view');
    $height=max(400,min(1200,(int)($attrs['height']??700)));
    $title=trim(sanitize_text_field($attrs['title']??''))?:'Pictrs';
    $load=sb_de()?'Pictrs hier laden':'Load Pictrs here';
    $note=sb_de()?'Beim Laden wird eine Verbindung zum Pictrs-Shop hergestellt.':'Loading the embedded shop connects to Pictrs.';
    return '<div '.get_block_wrapper_attributes().'><p>'.$link.'</p><button type="button" class="wp-element-button sb-pictrs-load" hidden data-url="'.esc_url($url).'" data-height="'.$height.'" data-title="'.esc_attr($title).'">'.esc_html($load).'</button>'.
        '<p class="sb-pictrs-note" hidden>'.esc_html($note).'</p></div>';
}

add_action('init',static function(){
    wp_register_script(BASE.'-pictrs-editor',plugins_url('pictrs-editor.js',__FILE__),['wp-blocks','wp-block-editor','wp-components','wp-element'],sb_version(),true);
    wp_register_script(BASE.'-pictrs-view',sb_frontend_script('pictrs-view'),[],sb_version(),true);
    register_block_type(SB_PICTRS_BLOCK,[
        'api_version'=>3,'title'=>'Pictrs','category'=>'embed','icon'=>'format-gallery',
        'attributes'=>[
            'url'=>['type'=>'string','default'=>''],'title'=>['type'=>'string','default'=>''],
            'label'=>['type'=>'string','default'=>''],'embed'=>['type'=>'boolean','default'=>true],
            'height'=>['type'=>'number','default'=>700],
        ],
        'supports'=>['html'=>false,'align'=>['wide','full']],
        'editor_script'=>BASE.'-pictrs-editor',
        'render_callback'=>__NAMESPACE__.'\\sb_pictrs_render',
    ]);
});

add_action('enqueue_block_editor_assets',static function(){
    wp_localize_script(BASE.'-pictrs-editor','smartBeaverPictrs',['language'=>sb_languages()['admin']]);
});

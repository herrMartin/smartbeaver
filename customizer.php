<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('customize_register',static function($customizer){
    if(!current_user_can('manage_options'))return;
    $customizer->add_section('smartbeaver_design',[
        'title'=>sb_i('SmartBeaver · Gestaltung','SmartBeaver · Design'),
        'capability'=>'manage_options',
        'priority'=>35,
    ]);
    $customizer->add_control(new class($customizer,'smartbeaver_design_controls',[
        'section'=>'smartbeaver_design','settings'=>[],'capability'=>'manage_options',
    ]) extends \WP_Customize_Control{
        public function render_content(){
            $studio=admin_url('admin.php?page=ps-studio&sb_customizer=1#grid');
            ?>
            <p><?php echo esc_html(sb_i('Gestalte Galerien, Hintergrund, Übergänge und Schriften oder öffne die Designbibliothek. Die Einstellungen speichern wie im SmartBeaver-Studio.','Edit galleries, background, transitions and fonts, or open the design library. Settings save just as they do in SmartBeaver Studio.')); ?></p>
            <button type="button" class="button sb-customizer-width" aria-pressed="false"><?php echo esc_html(sb_i('Breitere Ansicht','Wider controls')); ?></button>
            <iframe id="sb-customizer-studio" loading="lazy" src="<?php echo esc_url($studio); ?>" title="<?php echo esc_attr(sb_i('SmartBeaver-Gestaltung','SmartBeaver Design')); ?>"></iframe>
            <?php
        }
    });
});

add_action('customize_controls_enqueue_scripts',static function(){
    if(!current_user_can('manage_options'))return;
    wp_enqueue_script(BASE.'-customizer',plugins_url('customizer.js',__FILE__),['customize-controls'],sb_version(),true);
    wp_enqueue_style(BASE.'-customizer',plugins_url('customizer.css',__FILE__),[],sb_version());
});

function sb_in_customizer(){
    return sb_admin_query_text('sb_customizer')==='1'&&current_user_can('manage_options');
}

add_filter('wp_redirect',static function($location){
    if(sb_post_text('sb_customizer')!=='1'||!current_user_can('manage_options'))return $location;
    $target=wp_parse_url($location);
    $admin=wp_parse_url(admin_url('admin.php'));
    if(($target['path']??null)!==$admin['path']||($target['host']??null)!==$admin['host'])return $location;
    wp_parse_str($target['query']??'',$query);
    if(($query['page']??'')!=='ps-studio')return $location;
    return add_query_arg(['sb_customizer'=>'1','sb_customizer_saved'=>'1'],$location);
});

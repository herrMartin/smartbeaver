<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_social_platforms(){
    return [
        'instagram'=>'Instagram',
        'tiktok'=>'TikTok',
        'facebook'=>'Facebook',
        'reddit'=>'Reddit',
        'twitter-x'=>'X',
        'bluesky'=>'Bluesky',
        'mastodon'=>'Mastodon',
    ];
}

function sb_social_placements(){
    return [
        'menu'=>sb_i('Icon neben Hauptmenü','Icon next to the main menu',__('Icon next to the main menu','smartbeaver')),
        'footer'=>sb_i('Icon im Fußbereich','Icon in footer',__('Icon in footer','smartbeaver')),
        'contact'=>sb_i('Kontaktseite','Contact page',__('Contact page','smartbeaver')),
    ];
}

function sb_social_profiles($placement){
    if(!is_user_logged_in()||!current_user_can('manage_options'))return [];
    $profiles=get_option('smartbeaver_ps_social_profiles',[]);
    return array_filter(is_array($profiles)?$profiles:[],static function($profile)use($placement){
        return is_array($profile)&&!empty($profile['url'])&&in_array($placement,$profile['placements']??[],true);
    });
}

function sb_social_icon($platform){
    $sprite=add_query_arg('ver',sb_version(),plugins_url('social-icons.svg',__FILE__));
    echo '<svg width="16" height="16" aria-hidden="true" focusable="false"><use href="'.esc_url($sprite.'#'.$platform).'"></use></svg>';
}

function sb_social_links($placement){
    $profiles=sb_social_profiles($placement);
    if(!$profiles)return;
    $style=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $surface=$style['menu_style']==='custom'?'custom':'auto';
    ?>
    <div class="sb-social-links sb-social-<?php echo esc_attr($placement); ?>" data-surface="<?php echo esc_attr($surface); ?>" role="group" aria-label="<?php echo esc_attr(sb_de()?'Social-Media-Profile':'Social media profiles'); ?>">
        <?php foreach(sb_social_platforms() as $key=>$label):
            if(!isset($profiles[$key]))continue;
            $description=$label.(sb_de()?' (öffnet in einem neuen Tab)':' (opens in a new tab)'); ?>
            <a href="<?php echo esc_url($profiles[$key]['url'],['https']); ?>" aria-label="<?php echo esc_attr($description); ?>" target="_blank" rel="<?php echo $key==='mastodon'?'me noopener noreferrer':'noopener noreferrer'; ?>">
                <span class="sb-social-mark">
                    <?php sb_social_icon($key); ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

function sb_contact_social_links($content){
    if(post_password_required()||!sb_social_profiles('contact'))return $content;
    ob_start();
    sb_social_links('contact');
    $links=ob_get_clean();
    $parts=wp_html_split($content);
    $heading=null;
    foreach($parts as $index=>$part){
        if(!preg_match('~^</h([1-6])\s*>$~i',$part,$tag))continue;
        $heading??=$index;
        if($tag[1]==='1'){
            $heading=$index;
            break;
        }
    }
    if($heading===null)return $links.$content;
    array_splice($parts,$heading+1,0,[$links]);
    return implode($parts);
}

function sb_social_input($input){
    $profiles=[];
    $placements=array_keys(sb_social_placements());
    foreach(sb_social_platforms() as $key=>$label){
        $profile=$input[$key]??[];
        $url=is_string($profile['url']??null)?trim($profile['url']):'';
        if($url==='')continue;
        $url=esc_url_raw($url,['https']);
        $parts=wp_parse_url($url);
        if(($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])){
            return new \WP_Error('profile_url',sprintf(sb_i('Trage für %s eine vollständige HTTPS-Adresse ein.','Enter a complete HTTPS URL for %s.'),$label));
        }
        $selected=(array)($profile['placements']??[]);
        $profiles[$key]=[
            'url'=>$url,
            'placements'=>array_values(array_filter($placements,static fn($name)=>in_array($name,$selected,true))),
        ];
    }
    return $profiles;
}

function sb_social_panel(){
    $profiles=get_option('smartbeaver_ps_social_profiles',[]);
    ?>
    <h2><?php echo esc_html(sb_i('Social-Media-Profile','Social media profiles',__('Social media profiles','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Trage die vollständige HTTPS-Adresse des Profils ein. Die gewählten Symbole neben dem Hauptmenü, am Seitenende oder auf der Kontaktseite sehen nur angemeldete Administratoren.','Enter the profile’s full HTTPS URL. Only signed-in administrators can see the selected icons next to the main menu, in the footer, or on the contact page.',__('Enter the profile’s full HTTPS URL. Only signed-in administrators can see the selected icons next to the main menu, in the footer, or on the contact page.','smartbeaver'))); ?></p>
    <?php if(sb_admin_query_flag('social_saved')): ?><p role="status"><?php echo esc_html(sb_i('Profile gespeichert.','Profiles saved.',__('Profiles saved.','smartbeaver'))); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('smartbeaver_ps_social_profiles'); ?>
        <input type="hidden" name="action" value="smartbeaver_ps_social_profiles">
        <div class="sb-profile-grid">
            <?php foreach(sb_social_platforms() as $key=>$label):
                $profile=$profiles[$key]??[];
                $url=trim($profile['url']??'');
                $placements=$url===''?[]:($profile['placements']??[]); ?>
                <fieldset class="sb-profile" data-social-profile>
                    <legend><?php sb_social_icon($key); ?> <?php echo esc_html($label); ?></legend>
                    <label class="screen-reader-text" for="sb-profile-<?php echo esc_attr($key); ?>"><?php echo esc_html($label.' '.sb_i('Profiladresse','profile URL',__('profile URL','smartbeaver'))); ?></label>
                    <input type="url" id="sb-profile-<?php echo esc_attr($key); ?>" name="profiles[<?php echo esc_attr($key); ?>][url]" placeholder="https://" value="<?php echo esc_attr($url); ?>">
                    <div class="sb-tools">
                        <?php foreach(sb_social_placements() as $placement=>$text): ?>
                            <label><input type="checkbox" name="profiles[<?php echo esc_attr($key); ?>][placements][]" value="<?php echo esc_attr($placement); ?>" <?php checked(in_array($placement,$placements,true)); disabled($url===''); ?>> <?php echo esc_html($text); ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <?php submit_button(sb_i('Profile speichern','Save profiles',__('Save profiles','smartbeaver'))); ?>
    </form>
    <?php
}

add_action('admin_post_smartbeaver_ps_social_profiles',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    check_admin_referer('smartbeaver_ps_social_profiles');
    $profiles=sb_social_input(sb_post_array($_POST,'profiles'));
    if(is_wp_error($profiles))wp_die(esc_html($profiles->get_error_message()),'',['back_link'=>true]);
    update_option('smartbeaver_ps_social_profiles',$profiles,false);
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&social_saved=1#social'));
});


add_action('wp_enqueue_scripts',static function(){
    if(!is_user_logged_in())return;
    $role=sb_portfolio_role(get_queried_object_id());
    if(!sb_social_profiles('footer')&&!($role&&sb_social_profiles('menu'))&&!($role==='contact'&&sb_social_profiles('contact')))return;
    $handle=BASE.'-social';
    wp_enqueue_style($handle,sb_asset_url('social-profiles.css'),[],sb_version());
    $style=get_option('smartbeaver_ps_links',[])+sb_links_default();
    $marks=sb_link_marks($style);
    $css='.sb-social-links a:is(:hover,:active) .sb-social-mark{'.($marks[$style['nav_hover']]??'').'}';
    if($style['nav_hover']==='line')$css.='.sb-social-links a:is(:hover,:active) svg{border-bottom:1px solid currentColor}';
    if($style['nav_hover']==='bold')$css.='.sb-social-links a:is(:hover,:active) svg{filter:drop-shadow(.4px 0 currentColor)}';
    if($style['menu_style']==='custom')$css.='.sb-social-links{'.sb_nav_surface_properties($style).'}';
    wp_add_inline_style($handle,$css);
});

add_action('wp_footer',static fn()=>sb_social_links('footer'),4);

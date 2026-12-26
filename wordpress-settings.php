<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_settings_saved($section){
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=ps-studio&wp_saved='.rawurlencode($section).'#wordpress'));
}

function sb_settings_form($section){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    echo '<input type="hidden" name="action" value="ps_wordpress"><input type="hidden" name="section" value="'.esc_attr($section).'">';
    wp_nonce_field('ps_wordpress_'.$section);
}

function sb_permalink_presets(){
    return [
        ''=>sb_i('Einfach (?p=123)','Plain (?p=123)'),
        '/%year%/%monthnum%/%day%/%postname%/'=>sb_i('Tag und Name','Day and name'),
        '/%year%/%monthnum%/%postname%/'=>sb_i('Monat und Name','Month and name'),
        '/archives/%post_id%'=>sb_i('Numerisch','Numeric'),
        '/%postname%/'=>sb_i('Beitragsname','Post name'),
    ];
}

function sb_activate_wordpress_defaults($network_wide){
    if($network_wide||get_option('ps_wordpress_defaults_initialized'))return;
    add_option('ps_discussion_closed',1,'',false);
    $core_sizes=['thumbnail'=>150,'medium'=>300,'large'=>1024];
    $stock_sizes=true;
    foreach($core_sizes as $size=>$px){
        if((int)get_option($size.'_size_w')!==$px||(int)get_option($size.'_size_h')!==$px)$stock_sizes=false;
    }
    if($stock_sizes&&!get_option('ps_last_sizes')){
        foreach(array_combine(array_keys($core_sizes),SB_UPLOAD_SIZE_DEFAULTS) as $size=>$px){
            update_option($size.'_size_w',$px);
            update_option($size.'_size_h',$px);
        }
    }

    $current=(string)get_option('permalink_structure');
    $stock=preg_match('~^/(?:index\.php/)?(?:blog/)?%year%/%monthnum%/%day%/%postname%/$~D',$current);
    if($stock){
        // WordPress installs with a date-based structure and one example post.
        $sample=get_post(1);
        $core_slug=get_translations_for_domain('default')->translate('hello-world','Default post slug');
        $sample_slugs=['hello-world',sanitize_title($core_slug)];
        $sample_ids=$sample&&$sample->post_type==='post'&&$sample->post_modified_gmt===$sample->post_date_gmt
            &&in_array($sample->post_name,$sample_slugs,true)?[$sample->ID]:[];
        $existing=get_posts([
            'post_type'=>'post',
            'post_status'=>['publish','private','future'],
            'numberposts'=>count($sample_ids)+1,
            'fields'=>'ids',
        ]);
        if(!array_diff($existing,$sample_ids)){
            $structure=str_replace('%year%/%monthnum%/%day%/','',$current);
        }
    }elseif($current===''){
        require_once ABSPATH.'wp-admin/includes/misc.php';
        $prefix=got_url_rewrite()?'':'/index.php';
        if(is_multisite()&&!is_subdomain_install()&&is_main_site())$prefix.='/blog';
        $structure=$prefix.'/%postname%/';
    }

    if(isset($structure)){
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure($structure);
        flush_rewrite_rules();
    }
    add_option('ps_wordpress_defaults_initialized',1,'',false);
}

function sb_default_site_icon_url(){
    return sb_logo_url();
}

add_filter('get_site_icon_url',static function($url,$size,$blog_id){
    if($url||is_admin()||($blog_id&&(int)$blog_id!==get_current_blog_id()))return $url;
    if((int)$size===180)return plugins_url('apple-touch-icon.png',__FILE__);
    return sb_default_site_icon_url();
},10,3);

function sb_wordpress_panel(){
    $current=(string)get_option('permalink_structure');
    $standard=preg_replace('~^/(?:index\.php/)?(?:blog/)?~','/',$current);
    $presets=sb_permalink_presets();
    $icon=(int)get_option('site_icon');
    $default_icon=sb_default_site_icon_url();
    ?>
    <h2><?php echo esc_html(sb_i('WordPress-Einstellungen','WordPress settings')); ?></h2>
    <?php if(sb_admin_query_flag('wp_saved')): ?><p role="status"><?php echo esc_html(sb_i('Einstellungen gespeichert.','Settings saved.')); ?></p><?php endif; ?>
    <section><h3><?php echo esc_html(sb_i('Beitrags- und Seitenbilder im Layout','Featured images in single views')); ?></h3>
    <?php sb_settings_form('featured_layout'); $visible=sb_featured_defaults(); ?>
    <p><?php echo esc_html(sb_i('Gilt für die Einzelansicht. Einzelne Inhalte können in der Editor-Seitenleiste abweichen. Galerien und Vorschaubilder bleiben erhalten.','Single views only. Override in the editor sidebar. Galleries and thumbnails are preserved.')); ?></p>
    <?php foreach(['post'=>sb_i('Beitragsbilder anzeigen','Show post images'),'page'=>sb_i('Seitenbilder anzeigen','Show page images')] as $type=>$label): ?>
        <p><label><input type="checkbox" name="show_<?php echo esc_attr($type); ?>" value="1" <?php checked($visible[$type]); ?>> <?php echo esc_html($label); ?></label></p>
    <?php endforeach; ?>
    <button class="button button-primary" type="submit"><?php echo esc_html(sb_i('Bildanzeige speichern','Save image visibility')); ?></button>
    </form></section>
    <section aria-labelledby="sb-user-profile-title">
        <h3 id="sb-user-profile-title"><?php echo esc_html(sb_i('Benutzerprofil','User profile')); ?></h3>
        <p><?php echo esc_html(sb_i('Im WordPress-Profil änderst du deinen Anzeigenamen, deine E-Mail-Adresse, dein Passwort und weitere persönliche Einstellungen.','Use your WordPress profile to edit your display name, email address, password, and other personal settings.')); ?></p>
        <div class="sb-tools">
            <a class="button" href="<?php echo esc_url(get_edit_profile_url(get_current_user_id())); ?>"><?php echo esc_html(sb_i('Mein Profil öffnen','Open my profile')); ?></a>
            <?php if(current_user_can('list_users')): ?>
                <a class="button" href="<?php echo esc_url(admin_url('users.php')); ?>"><?php echo esc_html(sb_i('Benutzer verwalten','Manage users')); ?></a>
            <?php endif; ?>
        </div>
    </section>
    <section id="sb-identity">
    <h3><?php echo esc_html(sb_i('Website-Identität','Site identity')); ?></h3>
    <?php sb_settings_form('identity'); ?>
        <p><label><?php echo esc_html(sb_i('Seitentitel','Site title')); ?> <input type="text" name="blogname" class="regular-text" value="<?php echo esc_attr(get_option('blogname')); ?>"></label></p>
        <p><label><?php echo esc_html(sb_i('Untertitel','Tagline')); ?> <input type="text" name="blogdescription" class="regular-text" value="<?php echo esc_attr(get_option('blogdescription')); ?>"></label></p>
        <p><strong><?php echo esc_html(sb_i('Website-Icon','Site icon')); ?></strong></p>
        <input type="hidden" name="site_icon" value="<?php echo esc_attr($icon); ?>">
        <p><img data-site-icon-preview data-default-icon="<?php echo esc_url($default_icon); ?>" width="48" height="48" alt="" src="<?php echo esc_url(get_site_icon_url(48,$default_icon)); ?>"></p>
        <p><button class="button" type="button" data-site-icon-select><?php echo esc_html(sb_i('Icon auswählen','Select icon')); ?></button> <button class="button" type="button" data-site-icon-clear <?php if(!$icon)echo 'hidden'; ?>><?php echo esc_html(sb_i('Icon entfernen','Remove icon')); ?></button></p>
        <p><?php echo esc_html(sb_i('Wähle ein quadratisches Bild mit mindestens 512 × 512 Pixeln.','Select a square image with at least 512 × 512 pixels.')); ?></p>
        <p class="description"><?php echo esc_html(sb_i('Ohne eigenes Website-Icon erscheint das SmartBeaver-Icon.','The SmartBeaver icon is used until you select a site icon.')); ?></p>
        <?php submit_button(sb_i('Website-Identität speichern','Save site identity')); ?>
    </form></section>
    <section><h3><?php echo esc_html(sb_i('Permalink-Struktur','Permalink structure')); ?></h3>
    <?php sb_settings_form('permalinks'); ?>
        <p><label><?php echo esc_html(sb_i('Struktur','Structure')); ?> <select name="preset">
            <?php foreach($presets as $value=>$label): ?><option value="<?php echo esc_attr($value); ?>" <?php selected($standard,$value); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
            <option value="custom" <?php selected(!array_key_exists($standard,$presets)); ?>><?php echo esc_html(sb_i('Individuell','Custom')); ?></option>
        </select></label></p>
        <p><label><?php echo esc_html(sb_i('Individuelle Struktur','Custom structure')); ?> <input type="text" name="structure" class="regular-text" value="<?php echo esc_attr($current); ?>" placeholder="/%category%/%postname%/"></label></p>
        <p><?php echo esc_html(sb_i('Eine neue Struktur kann die Adressen veröffentlichter Beiträge ändern.','A new structure can change the addresses of published posts.')); ?></p>
        <?php submit_button(sb_i('Permalink-Struktur speichern','Save permalink structure')); ?>
    </form></section>
    <section><h3><?php echo esc_html(sb_i('Diskussion','Discussion')); ?></h3>
    <?php sb_settings_form('discussion'); ?>
        <p><label><input type="checkbox" name="closed" <?php checked(get_option('ps_discussion_closed')); ?>> <?php echo esc_html(sb_i('Neue Kommentare und Pingbacks auf der ganzen Website deaktivieren','Disable new comments and pingbacks throughout the site')); ?></label></p>
        <?php submit_button(sb_i('Diskussionseinstellungen speichern','Save discussion settings')); ?>
    </form></section>
    <section><h3><?php echo esc_html(sb_i('Lesen','Reading')); ?></h3>
    <p><?php echo esc_html(sb_i('Für ein Portfolio empfiehlt SmartBeaver eine feste Startseite sowie 10 Beiträge je Archiv und Feed. Im Feed steht standardmäßig der ganze Text.','For a portfolio, SmartBeaver recommends a static homepage and 10 posts per archive and feed. Feeds show the full text by default.')); ?></p>
    <?php sb_settings_form('reading'); ?>
        <p><label><?php echo esc_html(sb_i('Homepage zeigt','Homepage displays')); ?> <select name="show_on_front">
            <option value="posts" <?php selected(get_option('show_on_front'),'posts'); ?>><?php echo esc_html(sb_i('Neueste Beiträge','Latest posts')); ?></option>
            <option value="page" <?php selected(get_option('show_on_front'),'page'); ?>><?php echo esc_html(sb_i('Statische Seite','Static page')); ?></option>
        </select></label></p>
        <?php foreach(['page_on_front'=>sb_i('Homepage','Homepage'),'page_for_posts'=>sb_i('Beitragsseite','Posts page')] as $option=>$label): ?>
        <p><label><?php echo esc_html($label); ?> <?php wp_dropdown_pages(['name'=>esc_html($option),'selected'=>esc_html(get_option($option)),'show_option_none'=>esc_html(sb_i('Auswählen','Select')),'option_none_value'=>0]); ?></label></p>
        <?php endforeach; ?>
        <?php foreach(['posts_per_page'=>sb_i('Beiträge pro Archivseite','Posts per archive page'),'posts_per_rss'=>sb_i('Beiträge pro Feed','Posts per feed')] as $option=>$label): ?>
        <p><label><?php echo esc_html($label); ?> <input type="number" name="<?php echo esc_attr($option); ?>" min="1" required value="<?php echo (int)get_option($option); ?>"></label></p>
        <?php endforeach; ?>
        <p><label><?php echo esc_html(sb_i('In Feeds anzeigen','For each feed item, show')); ?> <select name="rss_use_excerpt">
            <option value="0" <?php selected(get_option('rss_use_excerpt'),0); ?>><?php echo esc_html(sb_i('Ganzen Text','Full text')); ?></option>
            <option value="1" <?php selected(get_option('rss_use_excerpt'),1); ?>><?php echo esc_html(sb_i('Textauszug','Excerpt')); ?></option>
        </select></label></p>
        <p><label><input type="checkbox" name="discourage_indexing" <?php checked(!get_option('blog_public')); ?>> <?php echo esc_html(sb_i('Suchmaschinen davon abraten, die Website zu indexieren','Discourage search engines from indexing this site')); ?></label></p>
        <?php submit_button(sb_i('Leseeinstellungen speichern','Save reading settings')); ?>
        <p><button class="button" type="submit" name="reading_defaults" value="1" formnovalidate><?php echo esc_html(sb_i('Empfohlene Leseeinstellungen übernehmen','Apply recommended reading settings')); ?></button></p>
    </form></section>
    <?php if(current_user_can('manage_privacy_options'))sb_wp_privacy_panel(); ?>
    <?php
}

function sb_wp_privacy_panel(){
    $id=(int)get_option('wp_page_for_privacy_policy');
    echo '<section><h3>'.esc_html(sb_i('Datenschutz','Privacy')).'</h3>';
    sb_settings_form('privacy');
    echo '<input type="hidden" name="prior" value="'.esc_attr($id).'"><p><label>'.esc_html(sb_i('Seite für die Datenschutzerklärung','Privacy Policy page')).' ';
    wp_dropdown_pages(['name'=>'policy','selected'=>esc_html($id),'post_status'=>['draft','publish','private'],'show_option_none'=>esc_html(sb_i('Auswählen','Select')),'option_none_value'=>0]);
    echo '</label></p><p><button class="button button-primary" name="privacy_action" value="assign">'.esc_html(sb_i('Diese Seite verwenden','Use this page')).'</button> ';
    if(current_user_can(get_post_type_object('page')->cap->create_posts)){
        echo '<button class="button" name="privacy_action" value="create">'.esc_html(sb_i('Datenschutzseite erstellen','Create Privacy Policy page')).'</button> ';
    }
    if($id&&current_user_can('edit_post',$id)){
        echo '<a class="button" href="'.esc_url(get_edit_post_link($id)).'">'.esc_html(sb_i('Bearbeiten','Edit')).'</a> ';
        echo '<a class="button" href="'.esc_url(get_preview_post_link($id)).'">'.esc_html(sb_i('Vorschau','Preview')).'</a> ';
    }
    echo '<a href="'.esc_url(admin_url('options-privacy.php?tab=policyguide')).'">'.esc_html(sb_i('WordPress-Leitfaden','WordPress guide')).'</a></p></form></section>';
}

function sb_save_wp_reading($input){
    if(!empty($input['reading_defaults'])){
        update_option('posts_per_page',10);
        update_option('posts_per_rss',10);
        update_option('rss_use_excerpt',0);
        $portfolio_id=(int)(pages()['home']??0);
        $page=$portfolio_id?get_post($portfolio_id):null;
        if($page&&$page->post_type==='page'&&$page->post_status==='publish'&&$page->post_password===''){
            if((int)get_option('page_for_posts')===$portfolio_id)update_option('page_for_posts',0);
            update_option('page_on_front',$portfolio_id);
            update_option('show_on_front','page');
        }
        return;
    }
    $current=get_option('show_on_front');
    $mode=$input['show_on_front']??$current;
    $front=absint($input['page_on_front']??0);
    $posts=absint($input['page_for_posts']??0);
    $per_page=filter_var($input['posts_per_page']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $per_feed=filter_var($input['posts_per_rss']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!in_array($mode,['page','posts'],true)||($mode==='page'&&!$front)||($front&&$front===$posts)||!$per_page||!$per_feed){
        wp_die(esc_html(sb_i('Prüfe Startseite, Beitragsseite und die Anzahl der Beiträge.','Check the homepage, posts page and post counts.')),'',['back_link'=>true]);
    }
    foreach(array_filter([$front,$posts]) as $id){
        if(get_post_type($id)!=='page'||get_post_status($id)!=='publish')wp_die(esc_html(sb_i('Wähle veröffentlichte WordPress-Seiten.','Choose published WordPress pages.')),'',['back_link'=>true]);
    }
    if($posts&&role($posts))wp_die(esc_html(sb_i('Wähle als Beitragsseite eine eigene Seite ohne SmartBeaver-Rolle.','Choose a separate posts page without a SmartBeaver role.')),'',['back_link'=>true]);
    foreach(['page_on_front'=>$front,'page_for_posts'=>$posts,'show_on_front'=>$mode,'posts_per_page'=>$per_page,
        'posts_per_rss'=>$per_feed,'rss_use_excerpt'=>absint($input['rss_use_excerpt']??0)?1:0,'blog_public'=>empty($input['discourage_indexing'])?1:0] as $name=>$value){
        update_option($name,$value);
    }
}

function sb_save_wp_permalinks($input){
    global $wp_rewrite;
    $preset=$input['preset']??'';
    if(!is_string($preset)||($preset!=='custom'&&!array_key_exists($preset,sb_permalink_presets())))wp_die('400');
    $raw=$preset==='custom'?trim($input['structure']??''):$preset;
    $current=(string)get_option('permalink_structure');
    $structure='';
    if($raw!==''){
        $structure=preg_replace('~/+~','/','/'.ltrim($raw,'/'));
        if(preg_match('~[:?#\\\\\s]~',$structure)||!preg_match('~%(?:postname|post_id)%~',$structure)){
            wp_die(esc_html(sb_i('Verwende eine Pfadstruktur mit %postname% oder %post_id%.','Use a path structure with %postname% or %post_id%.')),'',['back_link'=>true]);
        }
        if($preset!=='custom'){
            $prefix=str_starts_with($current,'/index.php/')||!got_url_rewrite()?'/index.php':'';
            $blog=is_multisite()&&!is_subdomain_install()&&is_main_site()?'/blog':'';
            $structure=$prefix.$blog.$structure;
        }
    }
    $wp_rewrite->set_permalink_structure($structure);
    if((string)get_option('permalink_structure')!==$structure)wp_die(esc_html(sb_i('Die Permalink-Struktur konnte nicht gespeichert werden.','The permalink structure could not be saved.')),'',['back_link'=>true]);
    if($structure!==$current)flush_rewrite_rules();
}

function sb_save_wp_privacy($input){
    if(!current_user_can('manage_privacy_options'))wp_die('403','',['response'=>403]);
    $id=absint($input['policy']??0);
    if(($input['privacy_action']??'')==='create'){
        if(!current_user_can(get_post_type_object('page')->cap->create_posts))wp_die('403','',['response'=>403]);
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        if(!\WP_Upgrader::create_lock('ps_privacy_page',60))wp_die(esc_html(sb_i('Eine Seite wird gerade erstellt.','A page is being created.')),'',['back_link'=>true]);
        try{
            if((int)get_option('wp_page_for_privacy_policy')!==absint($input['prior']??0)){
                $id=new \WP_Error('changed',sb_i('Die Seite wurde inzwischen geändert. Bitte neu laden.','The page has changed. Please reload.'));
            }else{
                $id=wp_insert_post(wp_slash([
                    'post_type'=>'page','post_status'=>'draft','post_title'=>sb_i('Datenschutzerklärung','Privacy Policy'),
                    'post_content'=>\WP_Privacy_Policy_Content::get_default_content(),
                ]),true);
                if(!is_wp_error($id))update_option('wp_page_for_privacy_policy',$id);
            }
        }finally{
            \WP_Upgrader::release_lock('ps_privacy_page');
        }
        if(is_wp_error($id))wp_die(esc_html($id->get_error_message()),'',['back_link'=>true]);
    }else{
        if($id&&(get_post_type($id)!=='page'||!in_array(get_post_status($id),['draft','private','publish'],true)||!current_user_can('edit_post',$id))){
            wp_die(esc_html(sb_i('Wähle eine verfügbare WordPress-Seite.','Choose an available WordPress page.')),'',['back_link'=>true]);
        }
        update_option('wp_page_for_privacy_policy',$id);
    }
    if((int)get_option('wp_page_for_privacy_policy')!==$id)wp_die(esc_html(sb_i('Die Datenschutzseite konnte nicht gespeichert werden.','The privacy page could not be saved.')),'',['back_link'=>true]);
    sb_sync_wp_privacy($id);
}

function sb_sync_wp_privacy($id){
    $id=(int)$id;
    $config=configuration();
    unset($config['pages']['privacy']);
    if($id&&!in_array($id,$config['pages'],true)&&$id!==(int)$config['imprint']&&$id!==(int)get_option('page_for_posts'))$config['pages']['privacy']=$id;
    if(configuration()!==$config)update_option('ps_configuration',$config,false);
}
add_action('update_option_wp_page_for_privacy_policy',static fn($old,$id)=>sb_sync_wp_privacy($id),10,2);
add_action('add_option_wp_page_for_privacy_policy',static fn($name,$id)=>sb_sync_wp_privacy($id),10,2);

add_action('admin_post_ps_wordpress',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    $input=wp_unslash($_POST);
    $section=sanitize_key($input['section']??'');
    check_admin_referer('ps_wordpress_'.$section);
    switch($section){
        case 'featured_layout':
            $values=['post'=>isset($input['show_post']),'page'=>isset($input['show_page'])];
            update_option('ps_featured_layout',$values);
            if(sb_featured_defaults()!==$values)wp_die('Layout',['response'=>500,'back_link'=>true]);
            sb_settings_saved($section);
            break;
        case 'identity':
            $icon=absint($input['site_icon']??0);
            if($icon&&$icon!==(int)get_option('site_icon')){
                $image=wp_get_attachment_metadata($icon);
                if(!wp_attachment_is_image($icon)||!current_user_can('read_post',$icon)
                    ||($image['width']??0)<512||$image['width']!==($image['height']??0)){
                    wp_die(esc_html(sb_i('Wähle ein quadratisches Icon mit mindestens 512 × 512 Pixeln.','Choose a square icon with at least 512 × 512 pixels.')),'',['back_link'=>true]);
                }
            }
            foreach(['blogname','blogdescription'] as $name)update_option($name,sanitize_text_field($input[$name]??''));
            update_option('site_icon',$icon);
            break;
        case 'permalinks': sb_save_wp_permalinks($input); break;
        case 'discussion': update_option('ps_discussion_closed',empty($input['closed'])?0:1,false); break;
        case 'reading': sb_save_wp_reading($input); break;
        case 'privacy': sb_save_wp_privacy($input); break;
        default: wp_die('400','',['response'=>400]);
    }
    sb_settings_saved($section);
});

function sb_discussion_open($open){
    return get_option('ps_discussion_closed')?false:$open;
}
function sb_default_discussion_status($value){
    return get_option('ps_discussion_closed')?'closed':$value;
}
add_filter('comments_open',__NAMESPACE__.'\\sb_discussion_open',PHP_INT_MAX);
add_filter('pings_open',__NAMESPACE__.'\\sb_discussion_open',PHP_INT_MAX);
add_filter('pre_option_default_comment_status',__NAMESPACE__.'\\sb_default_discussion_status');
add_filter('pre_option_default_ping_status',__NAMESPACE__.'\\sb_default_discussion_status');

add_action('admin_menu',static function(){
    if(get_option('ps_discussion_closed'))remove_menu_page('edit-comments.php');
},99);

add_action('admin_bar_menu',static function($bar){
    if(get_option('ps_discussion_closed'))$bar->remove_node('comments');
},99);

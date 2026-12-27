<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/header-logo.php';
function configuration(){
    $cfg=get_option('smartbeaver_ps_configuration',[]);
    if(!is_array($cfg))$cfg=[];
    $cfg['pages']=is_array($cfg['pages']??null)?array_filter($cfg['pages'],static fn($id,$key)=>
        is_string($key)&&(is_string($id)||is_int($id))&&ctype_digit((string)$id)&&(int)$id>0,ARRAY_FILTER_USE_BOTH):[];
    return $cfg+['form'=>0,'email'=>'','logo'=>0,'logo_width'=>96,'logo_show_name'=>false,'invert'=>false,'imprint'=>0,'imprint_label'=>'','shop_position'=>'menu'];
}
function sb_shop_position($position){
    return in_array($position,['menu','bottom','left','right'],true)?$position:'menu';
}
add_action('transition_post_status',static function($status,$previous,$post){
    if($status!==$previous&&($status==='publish'||$previous==='publish')&&$post->ID===(configuration()['pages']['shop']??0)){
        sb_clear_cache();
    }
},10,3);
function pages(){
    // Keep trashed assignments in storage so WordPress can restore them with their galleries.
    static $previous=null,$changed=null,$active=[];
    $map=configuration()['pages'];
    $stamp=wp_cache_get_last_changed('posts');
    if($map!==$previous||$changed!==$stamp){
        if($map)_prime_post_caches(array_values($map),false,false);
        $active=array_filter($map,static function($id){
            $post=$id?get_post($id):null;
            return $post&&in_array($post->post_type,['page','post'],true)
                &&!in_array($post->post_status,['trash','auto-draft'],true);
        });
        $previous=$map;
        $changed=$stamp;
    }
    return $active;
}
function sb_series_roles_by_id(array $pages){
    return array_flip(array_filter($pages,static fn($key)=>str_starts_with($key,'series-'),ARRAY_FILTER_USE_KEY));
}
function page_roles(){
    return ['home'=>'Portfolio-Startseite','about'=>'Über uns','news'=>'News','contact'=>'Kontakt','privacy'=>'Datenschutz','shop'=>sb_i('Shop / Kundengalerie','Shop / client gallery',__('Shop / client gallery','smartbeaver'))];
}
function sb_setup_ready(){
    $home=pages()['home']??0;
    if(!$home||get_post_status($home)!=='publish'||get_post_field('post_password',$home,'raw')!=='')return false;
    $photos=gallery_ids('home');
    sb_prime_photos($photos);
    foreach($photos as $photo){
        if(sb_media_displayable($photo)&&wp_attachment_is_image($photo)&&get_post_status($photo)!=='trash')return true;
    }
    return false;
}
function sb_example_page($role){
    $site=esc_html(get_bloginfo('name'));
    $examples=[
        'home'=>[sb_i('Portfolio','Portfolio',__('Portfolio','smartbeaver')),[sb_i("Willkommen bei $site. Hier findest du eine Auswahl meiner fotografischen Arbeiten.","Welcome to $site. Explore a selection of my photographic work.")]],
        'about'=>[sb_i('Über uns','About',__('About','smartbeaver')),[sb_i("Hinter $site stehen Menschen, die Geschichten in Bildern erzählen.","The people behind $site tell stories in photographs."),sb_i('Hier kannst du dein Team, deine Arbeit und deine Schwerpunkte vorstellen.','Introduce your team, your work and your interests here.',__('Introduce your team, your work and your interests here.','smartbeaver'))]],
        'news'=>['News',[sb_i('Hier findest du Neuigkeiten zu meinen Fotoprojekten, Ausstellungen und Veröffentlichungen.','Find news about my photo projects, exhibitions and publications here.',__('Find news about my photo projects, exhibitions and publications here.','smartbeaver'))]],
        'contact'=>[sb_i('Kontakt','Contact',__('Contact','smartbeaver')),[sb_i('Du möchtest über ein Fotoprojekt sprechen? Schreib mir gern, worum es geht und wann du das Projekt umsetzen möchtest.','Want to talk about a photo project? Tell me what you have in mind and when you would like to do it.',__('Want to talk about a photo project? Tell me what you have in mind and when you would like to do it.','smartbeaver')),sb_i('Ergänze hier deine Kontaktmöglichkeiten.','Add your contact details here.',__('Add your contact details here.','smartbeaver'))]],
        'privacy'=>[sb_i('Datenschutz','Privacy',__('Privacy','smartbeaver')),[sb_i('Entwurf zur Bearbeitung. Ergänze die verantwortliche Stelle und beschreibe, welche Daten deine Website tatsächlich verarbeitet.','Draft for editing. Identify the data controller and describe the data your website actually processes.',__('Draft for editing. Identify the data controller and describe the data your website actually processes.','smartbeaver')),sb_i('Ergänze Angaben zu Hosting, Kontaktanfragen und den von dir eingesetzten Diensten. Prüfe den vollständigen Text vor der Veröffentlichung.','Add information about hosting, contact requests and the services you use. Review the full text before publishing.',__('Add information about hosting, contact requests and the services you use. Review the full text before publishing.','smartbeaver'))]],
        'imprint'=>[sb_i('Impressum','Legal notice',__('Legal notice','smartbeaver')),[sb_i('Entwurf zur Bearbeitung. Ergänze die zutreffenden Angaben zum Anbieter dieser Website und dessen Kontaktmöglichkeiten vor der Veröffentlichung.','Draft for editing. Add the applicable site owner and contact details before publishing.',__('Draft for editing. Add the applicable site owner and contact details before publishing.','smartbeaver'))]],
        'shop'=>[sb_i('Shop und Kundengalerien','Shop and client galleries',__('Shop and client galleries','smartbeaver')),[sb_i('Hier kannst du Fotos aus meinem Shop bestellen oder deine persönliche Auswahlgalerie öffnen.','Order photos from my shop or open your client gallery here.',__('Order photos from my shop or open your client gallery here.','smartbeaver'))]],
    ];
    [$title,$paragraphs]=$examples[$role];
    $blocks=['<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">'.esc_html($title).'</h1><!-- /wp:heading -->'];
    foreach($paragraphs as $paragraph)$blocks[]='<!-- wp:paragraph --><p>'.wp_kses($paragraph,[]).'</p><!-- /wp:paragraph -->';
    if($role==='shop')$blocks[]='<!-- wp:'.SB_PICTRS_BLOCK.' /-->';
    if($role==='home')$blocks[]=sb_home_block_markup();
    return [$title,implode("\n\n",$blocks)];
}

// Use the indexed author and status filters first. Retrieve only draft IDs,
// then prime metadata in small batches until the matching draft is found.
function sb_own_draft(string $key,string $value): int {
    $author=get_current_user_id();
    if(!$author)return 0;
    $page=1;
    do{
        $ids=get_posts([
            'post_type'=>'page','post_status'=>'draft','author'=>$author,'fields'=>'ids',
            'posts_per_page'=>48,'paged'=>$page++,'orderby'=>['date'=>'DESC','ID'=>'DESC'],
            'update_post_term_cache'=>false,
        ]);
        if(!$ids)break;
        update_meta_cache('post',$ids);
        foreach($ids as $id){
            if(in_array($value,get_post_meta($id,$key,false),true)&&current_user_can('edit_post',$id))return (int)$id;
        }
    }while(count($ids)===48);
    return 0;
}

function sb_create_example_page($role){
    $imprint=$role==='imprint';
    if(!current_user_can('manage_options')||!current_user_can(get_post_type_object('page')->cap->create_posts)||(!$imprint&&!isset(page_roles()[$role]))){
        return new \WP_Error('access',sb_i('Keine Berechtigung.','You cannot create this page.',__('You cannot create this page.','smartbeaver')));
    }
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('smartbeaver_ps_example_page',60)){
        return new \WP_Error('busy',sb_i('Eine Seite wird gerade erstellt. Bitte lade die Einrichtung neu.','A page is being created. Reload Setup.',__('A page is being created. Reload Setup.','smartbeaver')));
    }
    try{
        $config=configuration();
        $assigned=(int)($imprint?$config['imprint']:($config['pages'][$role]??0));
        if($assigned&&get_post($assigned)){
            return new \WP_Error('assigned',sb_i('Für diese Rolle gibt es bereits eine Seite.','This role already has a page.',__('This role already has a page.','smartbeaver')));
        }
        $existing=sb_own_draft('_smartbeaver_ps_example_role',$role);
        if($existing&&!in_array($existing,$config['pages'],true)){
            $id=$existing;
        }else{
            [$title,$content]=sb_example_page($role);
            $id=wp_insert_post(wp_slash([
                'post_type'=>'page','post_status'=>'draft','post_title'=>$title,'post_content'=>$content,
                'meta_input'=>['_smartbeaver_ps_example_role'=>$role]+match($role){
                    'home'=>[SB_HOME_PLACED=>'1'],'contact'=>['_smartbeaver_ps_contact_form'=>'1'],default=>[],
                },
            ]),true);
            if(is_wp_error($id))return $id;
        }
        $config=configuration();
        $assigned=(int)($imprint?$config['imprint']:($config['pages'][$role]??0));
        if($assigned&&get_post($assigned))return new \WP_Error('assigned',sb_i('Die Rolle ist inzwischen vergeben.','This role has already been assigned.',__('This role has already been assigned.','smartbeaver')));
        if($imprint)$config['imprint']=$id;
        else $config['pages'][$role]=$id;
        if(!update_option('smartbeaver_ps_configuration',$config,false)&&configuration()!==$config){
            return new \WP_Error('mapping',sb_i('Der Entwurf ist vorhanden. Die Zuordnung konnte nicht gespeichert werden.','The draft exists. The assignment could not be saved.',__('The draft exists. The assignment could not be saved.','smartbeaver')));
        }
        if($role==='privacy'&&current_user_can('manage_privacy_options'))update_option('wp_page_for_privacy_policy',$id);
        return $id;
    }finally{
        \WP_Upgrader::release_lock('smartbeaver_ps_example_page');
    }
}

add_action('admin_post_smartbeaver_ps_create_example_page',static function(){
    $role=sanitize_key($_POST['role']??'');
    check_admin_referer('smartbeaver_ps_create_example_'.$role);
    $id=sb_create_example_page($role);
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&example_page='.$id.'#setup'));
});
// A separate action keeps draft creation out of the automatic tab save.
function sb_create_home_draft(){
    if(!current_user_can('manage_options')||!current_user_can(get_post_type_object('page')->cap->create_posts)){
        return new \WP_Error('access',sb_text('Keine Berechtigung.'));
    }
    $config=configuration();
    if(!empty(pages()['home']))return new \WP_Error('assigned',sb_i('Es ist bereits eine Startseite zugeordnet.','A homepage is already assigned.',__('A homepage is already assigned.','smartbeaver')));
    $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>'Portfolio',
        'post_content'=>sb_home_block_markup(),'meta_input'=>[SB_HOME_PLACED=>'1']],true);
    if(is_wp_error($id))return $id;
    $config['pages']['home']=$id;
    if(!update_option('smartbeaver_ps_configuration',$config,false)){
        return new \WP_Error('mapping',sb_i('Der Entwurf wurde angelegt. Bitte ordne ihn unter Einrichtung zu.','The draft was created. Assign it under Setup.',__('The draft was created. Assign it under Setup.','smartbeaver')));
    }
    return $id;
}
add_action('admin_post_smartbeaver_ps_create_home',static function(){
    check_admin_referer('smartbeaver_ps_create_home');
    $id=sb_create_home_draft();
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()));
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&configured=1#setup'));
});
function setup_panel(){
    $config=configuration();
    $home=pages()['home']??0;
    $seriesPosts=get_posts(['post_type'=>'post','post_status'=>['publish','draft','private','pending','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
    $pages=get_pages(['post_status'=>['publish','draft','private','pending'],'sort_column'=>'post_title','hierarchical'=>false]);
    ?>
    <h2>Einrichtung</h2>
    <?php if(sb_admin_query_flag('wizard_pause')): ?><p role="status"><?php echo esc_html(sb_i('Fortschritt gespeichert. Du kannst im Assistenten jederzeit an dieser Stelle fortfahren.','Progress saved. You can resume the assistant at this step anytime.',__('Progress saved. You can resume the assistant at this step anytime.','smartbeaver'))); ?></p><?php endif; ?>
    <?php if(sb_admin_query_flag('wizard_next')): ?><p role="status"><?php echo esc_html(sb_i('Einrichtungsassistent abgeschlossen.','Setup assistant completed.',__('Setup assistant completed.','smartbeaver'))); ?></p><?php endif; ?>
    <?php sb_wizard_entry(); ?>
    <?php $example_id=absint(sb_admin_query_text('example_page'));
    if($example_id&&current_user_can('edit_post',$example_id)): ?>
    <p role="status"><?php echo esc_html(sb_i('Beispielseite als Entwurf erstellt.','Example page created as a draft.',__('Example page created as a draft.','smartbeaver'))); ?>
        <a href="<?php echo esc_url(get_edit_post_link($example_id)); ?>"><?php echo esc_html(sb_i('Entwurf bearbeiten','Edit draft',__('Edit draft','smartbeaver'))); ?></a></p>
    <?php endif; ?>
    <?php if(sb_admin_query_flag('configured'))echo '<p role="status">Zuordnung gespeichert.</p>'; ?>
    <?php if(!$home)sb_starter_panel(); ?>
    <p><?php echo esc_html(sb_i('Nur zugeordnete Seiten und Serien erhalten das Portfolio-Layout. Dein Theme bleibt aktiv. Bei manueller Einrichtung wählst du die Startseite unter „Einstellungen → Lesen“.','Only assigned pages and series use the portfolio layout. Your theme stays active. For manual setup, choose your homepage under Settings → Reading.',__('Only assigned pages and series use the portfolio layout. Your theme stays active. For manual setup, choose your homepage under Settings → Reading.','smartbeaver'))); ?></p>
    <?php if(!$home && current_user_can(get_post_type_object('page')->cap->create_posts)): ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="sb-form-guide">
        <input type="hidden" name="action" value="smartbeaver_ps_create_home"><?php wp_nonce_field('smartbeaver_ps_create_home'); ?>
        <div><h3><?php echo esc_html(sb_i('Mit einer leeren Seite starten','Start with a blank page',__('Start with a blank page','smartbeaver'))); ?></h3>
        <p><?php echo esc_html(sb_i('SmartBeaver erstellt „Portfolio“ als Entwurf und ordnet ihn direkt zu. Du kannst auch unten eine vorhandene Seite auswählen und die Zuordnung speichern.','SmartBeaver creates a draft called Portfolio and assigns it automatically. You can also select an existing page below and save the assignment.',__('SmartBeaver creates a draft called Portfolio and assigns it automatically. You can also select an existing page below and save the assignment.','smartbeaver'))); ?></p>
        <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Leere Portfolio-Seite anlegen','Create blank portfolio page',__('Create blank portfolio page','smartbeaver'))); ?></button></div>
    </form>
    <?php elseif($home && role($home)==='home' && current_user_can('edit_post',$home)): ?>
    <?php if(get_post_meta($home,'_smartbeaver_ps_starter',true)==='home'): ?>
    <p role="status"><?php echo esc_html(sb_i('Bearbeite die Startseite, News und die drei Beiträge unter „Galerien & Reihenfolge“. News ist eine einspaltige Serie. Das Kontaktformular sendet an die Administrationsadresse von WordPress.','Edit the homepage, News and the three posts in Galleries & order. News is a single-column series. The contact form sends to the WordPress administration email address.',__('Edit the homepage, News and the three posts in Galleries & order. News is a single-column series. The contact form sends to the WordPress administration email address.','smartbeaver'))); ?>
    <?php if($config['imprint'] && str_contains((string)get_post_field('post_content',$config['imprint']),'sb-placeholder-notice')): ?>
        <a href="<?php echo esc_url(get_edit_post_link($config['imprint'])); ?>"><?php echo esc_html(sb_i('Blindtext im Impressum ersetzen','Replace the sample legal notice',__('Replace the sample legal notice','smartbeaver'))); ?></a>
    <?php endif; ?></p>
    <?php endif; ?>
    <div class="sb-form-guide"><div>
        <h3><?php echo esc_html(get_the_title($home)); ?> · <?php echo esc_html(get_post_status_object(get_post_status($home))->label??''); ?></h3>
        <p><?php echo esc_html(sb_i('Sobald du Fotos hinzufügst, erscheint die Galerie anstelle des Seiteninhalts. Der Inhalt bleibt im Editor erhalten.','Once you add photos, the gallery replaces the page content on screen. The content stays in the editor.',__('Once you add photos, the gallery replaces the page content on screen. The content stays in the editor.','smartbeaver'))); ?></p>
        <a class="button button-primary" href="#photos"><?php echo esc_html(sb_i('Fotos auswählen','Choose photos',__('Choose photos','smartbeaver'))); ?></a>
        <a class="button" href="<?php echo esc_url(url('home')); ?>" target="_blank" rel="noopener"><?php echo esc_html(sb_i('Vorschau','Preview',__('Preview','smartbeaver'))); ?></a>
        <a class="button" href="<?php echo esc_url(get_edit_post_link($home)); ?>"><?php echo esc_html(sb_i('Seite bearbeiten','Edit page',__('Edit page','smartbeaver'))); ?></a>
    </div></div>
    <?php endif; ?>
    <?php $examples=[];
    if(current_user_can(get_post_type_object('page')->cap->create_posts)){
        foreach(array_keys(page_roles()) as $key){
            if($key==='contact')continue;
            $assigned=(int)($config['pages'][$key]??0);
            if(!$assigned||!get_post($assigned))$examples[$key]='smartbeaver-ps-example-'.$key;
        }
    }
    foreach($examples as $key=>$form_id): ?>
    <form id="<?php echo esc_attr($form_id); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_create_example_page">
        <input type="hidden" name="role" value="<?php echo esc_attr($key); ?>">
        <?php wp_nonce_field('smartbeaver_ps_create_example_'.$key); ?>
    </form>
    <?php endforeach; ?>
    <?php $contact=(int)(pages()['contact']??0);
    $contactPost=$contact?get_post($contact):null;
    $prepareContact=$contactPost
        ?current_user_can('edit_post',$contact)&&!sb_contact_has_other_form($contactPost)
        :current_user_can(get_post_type_object('page')->cap->create_posts); ?>
    <?php if($prepareContact): ?>
    <form id="ps-prepare-contact-setup" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_prepare_contact">
        <?php wp_nonce_field('smartbeaver_ps_prepare_contact'); ?>
    </form>
    <?php endif; ?>
    <?php if(current_user_can(get_post_type_object('page')->cap->create_posts)): ?>
    <form id="smartbeaver-ps-imprint-assistant" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_create_imprint_draft">
        <?php wp_nonce_field('smartbeaver_ps_create_imprint_draft'); ?>
    </form>
    <?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="smartbeaver_ps_setup"><?php wp_nonce_field('smartbeaver_ps_setup'); ?>
    <div class="sb-page-mappings">
    <?php foreach(page_roles() as $key=>$name): ?>
    <div class="sb-page-mapping">
    <label for="sb-map-<?php echo esc_attr($key); ?>"><?php echo esc_html($name); ?></label>
    <select id="sb-map-<?php echo esc_attr($key); ?>" name="mapping[<?php echo esc_attr($key); ?>]"<?php if($key==='shop')echo ' aria-describedby="sb-map-shop-help"'; ?>>
    <option value="0"><?php echo esc_html(sb_i('Nicht zugeordnet','Not assigned',__('Not assigned','smartbeaver'))); ?></option>
    <?php foreach($pages as $page): ?><option value="<?php echo absint($page->ID); ?>" <?php selected($config['pages'][$key]??0,$page->ID); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.' · '.$page->post_status.')'); ?></option><?php endforeach; ?>
    </select>
    <div class="sb-page-mapping-actions">
    <?php if(isset($examples[$key])): ?>
        <button form="<?php echo esc_attr($examples[$key]); ?>" type="submit" class="button"><?php echo esc_html(sb_i('Beispielseite erstellen','Create example page',__('Create example page','smartbeaver'))); ?></button>
    <?php elseif(isset(pages()[$key])&&current_user_can('edit_post',pages()[$key])): ?>
        <a class="button" href="<?php echo esc_url(get_edit_post_link(pages()[$key])); ?>"><?php echo esc_html(sb_i('Seite bearbeiten','Edit page',__('Edit page','smartbeaver'))); ?></a>
    <?php endif; ?>
    <?php if($key==='contact'&&$prepareContact): ?>
        <button form="ps-prepare-contact-setup" type="submit" class="button"><?php echo esc_html($contactPost
            ?sb_i('Formular und Turnstile vorbereiten','Prepare form and Turnstile',__('Prepare form and Turnstile','smartbeaver'))
            :sb_i('Kontaktseite mit Formular und Turnstile vorbereiten','Prepare Contact page with form and Turnstile',__('Prepare Contact page with form and Turnstile','smartbeaver'))); ?></button>
    <?php endif; ?>
    </div>
    <?php if($key==='contact'&&$prepareContact): ?>
        <p class="sb-page-mapping-hint description"><?php echo esc_html(sb_turnstile_help()); ?></p>
    <?php endif; ?>
    <?php if($key==='shop'): ?>
    <p id="sb-map-shop-help" class="sb-page-mapping-hint description"><?php echo esc_html(!empty(pages()['shop'])
        ?sb_i('Trage die HTTPS-Adresse deiner Galerie im Pictrs-Block der Seite ein.','Enter the HTTPS address of your gallery in the page’s Pictrs block.',__('Enter the HTTPS address of your gallery in the page’s Pictrs block.','smartbeaver'))
        :sb_i('Die Beispielseite enthält einen Pictrs-Block für die HTTPS-Adresse deiner Galerie.','The example page includes a Pictrs block for your gallery’s HTTPS address.',__('The example page includes a Pictrs block for your gallery’s HTTPS address.','smartbeaver'))); ?></p>
    <label for="sb-shop-position"><?php echo esc_html(sb_i('Shop-Link im Portfolio','Shop link in the portfolio',__('Shop link in the portfolio','smartbeaver'))); ?></label>
    <select id="sb-shop-position" name="shop_position" aria-describedby="sb-shop-position-help">
    <?php foreach(['menu'=>sb_i('Im Hauptmenü','In the main menu',__('In the main menu','smartbeaver')),'bottom'=>sb_i('Unten mittig','Bottom center',__('Bottom center','smartbeaver')),'left'=>sb_i('Am linken Seitenrand','Left edge',__('Left edge','smartbeaver')),'right'=>sb_i('Am rechten Seitenrand','Right edge',__('Right edge','smartbeaver'))] as $position=>$label): ?>
        <option value="<?php echo esc_attr($position); ?>" <?php selected(sb_shop_position($config['shop_position']),$position); ?>><?php echo esc_html($label); ?></option>
    <?php endforeach; ?>
    </select>
    <p id="sb-shop-position-help" class="sb-page-mapping-hint description"><?php echo esc_html(sb_i('Der Link erscheint nach Veröffentlichung der zugeordneten Seite. Auf schmalen Bildschirmen wandern seitliche Links nach unten in die Mitte.','The link appears once the assigned page is published. Side links move to the bottom center on narrow screens.',__('The link appears once the assigned page is published. Side links move to the bottom center on narrow screens.','smartbeaver'))); ?></p>
    <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
    <details><summary style="cursor:pointer"><strong><?php echo esc_html(sb_i('Serien auswählen','Choose series',__('Choose series','smartbeaver'))); ?> (<?php echo count(series_keys()); ?>)</strong></summary>
    <div style="max-height:300px;overflow:auto;background:white;padding:12px">
    <?php $series_roles=sb_series_roles_by_id($config['pages']);
    foreach(array_merge($pages,$seriesPosts) as $page): if(!current_user_can('edit_post',$page->ID))continue; ?><p><label><input type="checkbox" name="series_pages[]" value="<?php echo absint($page->ID); ?>" <?php checked(isset($series_roles[$page->ID])); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.') · '.sb_type_label($page->post_type)); ?></label></p><?php endforeach; ?>
    </div></details>
    <h3><?php echo esc_html(sb_i('Rechtliche Links','Legal links',__('Legal links','smartbeaver'))); ?></h3>
    <p><label for="sb-privacy-link-scope"><?php echo esc_html(sb_i('Fester Datenschutzlink am unteren Rand','Fixed privacy link at the bottom',__('Fixed privacy link at the bottom','smartbeaver'))); ?></label>
    <select id="sb-privacy-link-scope" name="privacy_link_scope" aria-describedby="sb-privacy-link-help">
    <?php foreach(sb_privacy_scopes() as $mode=>$text): ?>
        <option value="<?php echo esc_attr($mode); ?>" <?php selected(sb_privacy_scope($config),$mode); ?>><?php echo esc_html($text); ?></option>
    <?php endforeach; ?>
    </select></p>
    <p id="sb-privacy-link-help" class="description"><?php echo esc_html(sb_i('Ist deine Datenschutzerklärung bereits im Theme verlinkt, wähle „Aus“. Das betrifft nur den zusätzlichen SmartBeaver-Link. Datenschutzseite, Kontaktformular und Impressum bleiben unverändert.','If your theme already links to the privacy policy, choose “Off”. This controls only the extra SmartBeaver link. The policy page, contact form and legal notice stay unchanged.',__('If your theme already links to the privacy policy, choose “Off”. This controls only the extra SmartBeaver link. The policy page, contact form and legal notice stay unchanged.','smartbeaver'))); ?></p>
    <?php $imprintDraft=absint(sb_admin_query_text('imprint_draft'));
    if($imprintDraft&&current_user_can('edit_post',$imprintDraft)&&get_post_meta($imprintDraft,'_smartbeaver_ps_imprint_assistant',true)): ?>
        <p role="status"><?php echo esc_html($imprintDraft===(int)$config['imprint']
            ?sb_i('Impressumsentwurf erstellt und zugeordnet.','Legal notice draft created and assigned.',__('Legal notice draft created and assigned.','smartbeaver'))
            :sb_i('Impressumsentwurf erstellt. Du kannst ihn unten auswählen und die Zuordnung speichern.','Legal notice draft created. Select it below and save the assignment when ready.',__('Legal notice draft created. Select it below and save the assignment when ready.','smartbeaver'))); ?>
            <a href="<?php echo esc_url(get_edit_post_link($imprintDraft)); ?>"><?php echo esc_html(sb_i('Entwurf im Editor öffnen','Open draft in the editor',__('Open draft in the editor','smartbeaver'))); ?></a></p>
    <?php endif; ?>
    <p><label><?php echo esc_html(sb_i('Impressum','Legal notice',__('Legal notice','smartbeaver'))); ?> <select name="imprint">
    <option value="0"><?php echo esc_html(sb_i('Kein Link','No link',__('No link','smartbeaver'))); ?></option>
    <?php foreach($pages as $page): if(!current_user_can('edit_post',$page->ID))continue; ?>
    <option value="<?php echo absint($page->ID); ?>" <?php selected($config['imprint'],$page->ID); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.' · '.$page->post_status.')'); ?></option>
    <?php endforeach; ?>
    </select></label>
    <?php if($config['imprint']&&current_user_can('edit_post',(int)$config['imprint'])): ?>
        <a class="button" href="<?php echo esc_url(get_edit_post_link((int)$config['imprint'])); ?>"><?php echo esc_html(sb_i('Impressum bearbeiten','Edit legal notice',__('Edit legal notice','smartbeaver'))); ?></a>
    <?php endif; ?></p>
    <p><label><?php echo esc_html(sb_i('Linktext fürs Impressum','Legal notice link text',__('Legal notice link text','smartbeaver'))); ?> <input name="imprint_label" type="text" maxlength="60" placeholder="<?php echo sb_de()?'Impressum':'Legal notice'; ?>" value="<?php echo esc_attr($config['imprint_label']); ?>"></label></p>
    <?php sb_imprint_assistant_fields((int)$config['imprint']); ?>
    <h3>Logo</h3>
    <?php $logo_image=logo_url(); $logo_width=sb_logo_width($config['logo_width']); ?>
    <input type="hidden" id="ps-logo-id" name="logo" value="<?php echo (int)$config['logo']; ?>">
    <p id="ps-logo-preview" data-site-logo="<?php echo esc_url(logo_url(true)); ?>">
        <img <?php if($logo_image): ?>src="<?php echo esc_url($logo_image); ?>"<?php else: ?>hidden<?php endif; ?> width="<?php echo esc_attr($logo_width); ?>" alt="">
        <span <?php if($logo_image&&!$config['logo_show_name'])echo 'hidden'; ?>><?php echo esc_html(get_bloginfo('name')); ?></span>
    </p>
    <button type="button" class="button" id="ps-pick-logo">Logo auswählen</button>
    <button type="button" class="button" id="ps-clear-logo">Website-Logo verwenden</button>
    <p><label><input id="ps-logo-show-name" type="checkbox" name="logo_show_name" value="1" <?php checked($config['logo_show_name']); ?>> <?php echo esc_html(sb_i('Website-Namen neben dem Logo anzeigen','Show the site name next to the logo',__('Show the site name next to the logo','smartbeaver'))); ?></label></p>
    <div class="sb-tools sb-logo-size">
        <label for="ps-logo-width"><?php echo esc_html(sb_i('Logobreite am Desktop','Desktop logo width',__('Desktop logo width','smartbeaver'))); ?></label>
        <input id="ps-logo-width" name="logo_width" type="range" min="48" max="160" value="<?php echo esc_attr($logo_width); ?>">
        <output for="ps-logo-width" id="ps-logo-width-value"><?php echo esc_html($logo_width.' px'); ?></output>
        <?php foreach([64=>sb_i('Klein','Small',__('Small','smartbeaver')),96=>sb_i('Standard','Default',__('Default','smartbeaver')),128=>sb_i('Groß','Large',__('Large','smartbeaver'))] as $width=>$label): ?>
            <button type="button" class="button" data-logo-width="<?php echo esc_attr($width); ?>" aria-pressed="<?php echo $logo_width===$width?'true':'false'; ?>"><?php echo esc_html($label.' · '.$width.' px'); ?></button>
        <?php endforeach; ?>
    </div>
    <p><label><input type="checkbox" name="invert" <?php checked($config['invert']); ?>> Schwarzes Logo auf dunklen Fotos invertieren</label></p>
    <h3>Kontakt</h3>
    <?php if(forms_available()): ?>
    <p>Wähle das native Formular, die Zielseite und den Spam-Schutz im Reiter „Kontaktformulare“.</p>
    <p>Empfänger und Einwilligung im Formular selbst einrichten. Für die Anzeige müssen Formular und Datenschutzseite veröffentlicht sein. Bei aktivem Turnstile sind zusätzlich die Schlüssel erforderlich.</p>
    <?php else: ?>
    <p><?php echo esc_html(sb_i('Gestalte deine Kontaktseite im WordPress-Editor. Du kannst hier zusätzlich eine öffentliche E-Mail-Adresse angeben.','Build your contact page in the WordPress editor. You can also enter a public email address here.',__('Build your contact page in the WordPress editor. You can also enter a public email address here.','smartbeaver'))); ?></p>
    <?php endif; ?>
    <p><label><?php echo esc_html(sb_i('Öffentlicher E-Mail-Link als Ersatz (optional)','Public email link as fallback (optional)',__('Public email link as fallback (optional)','smartbeaver'))); ?> <input type="email" name="email" value="<?php echo esc_attr($config['email']); ?>"></label></p>
    <?php submit_button('Zuordnung speichern'); ?>
    </form>
    <?php
}
add_action('admin_post_smartbeaver_ps_setup',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_setup');
    $config=configuration();
    $series_roles=sb_series_roles_by_id($config['pages']);
    $map=[];
    foreach(page_roles() as $key=>$label){
        $id=absint($_POST['mapping'][$key]??0);
        if($id)$map[$key]=$id;
    }
    foreach(wp_parse_id_list(wp_unslash($_POST['series_pages']??[])) as $id){
        if($id)$map[$series_roles[$id]??('series-'.$id)]=$id;
    }
    if(count($map)!==count(array_unique($map)))wp_die(esc_html(sb_text('Bitte jeder Seite nur eine Rolle zuweisen.')));
    foreach($map as $key=>$id){
        $type=get_post_type($id);
        if(($type!=='page'&&($type!=='post'||!str_starts_with($key,'series-')))||!current_user_can('edit_post',$id)||$id===(int)get_option('page_for_posts'))wp_die(esc_html(sb_text('Unzulässige Seite oder Beitragsindex.')));
    }
    $logo=absint($_POST['logo']??0);
    if($logo&&(!wp_attachment_is_image($logo)||!current_user_can('read_post',$logo)))wp_die(esc_html(sb_text('Logo ungültig.')));
    $logo_width=sb_post_text($_POST,'logo_width');
    if($logo_width!==''){
        $config['logo_width']=sb_logo_width($logo_width);
        $config['logo_show_name']=sb_post_text($_POST,'logo_show_name')==='1';
    }

    $email=sanitize_email(wp_unslash($_POST['email']??''));
    $scope=sb_post_text($_POST,'privacy_link_scope');
    if(isset(sb_privacy_scopes()[$scope]))$config['privacy_link_scope']=$scope;
    if(!empty($_POST['email'])&&!is_email($email))wp_die(esc_html(sb_text('E-Mail ungültig.')));
    if(isset($_POST['imprint'])){
        $id=absint($_POST['imprint']);
        if($id&&(get_post_type($id)!=='page'||!current_user_can('edit_post',$id)||in_array($id,$map,true)||$id===(int)get_option('page_for_posts'))){
            wp_die(esc_html(sb_i('Wähle für das Impressum eine eigene Seite ohne Portfolio-Rolle.','Choose a separate page without a portfolio role for the legal notice.',__('Choose a separate page without a portfolio role for the legal notice.','smartbeaver'))));
        }
        $config['imprint']=$id;
        $config['imprint_label']=wp_html_excerpt(sanitize_text_field(wp_unslash($_POST['imprint_label']??'')),60);
    }
    // Missing form fields for trashed content are not a request to discard it.
    foreach(array_diff_key($config['pages'],$map) as $key=>$id){
        if(get_post_status($id)==='trash')$map[$key]=$id;
    }
    $shop_position=sb_shop_position(sb_post_text($_POST,'shop_position',$config['shop_position']));
    if($shop_position==='menu'&&!empty($map['shop'])&&($config['shop_position']!=='menu'||$map['shop']!==($config['pages']['shop']??0))){
        $layout=get_option('smartbeaver_ps_layout',[]);
        $layout['main']['shop']=true;
        $layout['sub']['shop']=false;
        update_option('smartbeaver_ps_layout',$layout,false);
    }
    update_option('smartbeaver_ps_configuration',array_replace($config,['pages'=>$map,'email'=>$email,'logo'=>$logo,'invert'=>isset($_POST['invert']),'shop_position'=>$shop_position]),false);
    if ($logo === (int)$config['logo']) {
        sb_prepare_header_logo();
    }
    if(($map['privacy']??0)!==($config['pages']['privacy']??0)&&current_user_can('manage_privacy_options')){
        update_option('wp_page_for_privacy_policy',(int)($map['privacy']??0));
    }
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&configured=1#setup'));
});
function sb_logo_width($width){
    return is_numeric($width)?max(48,min(160,(int)$width)):96;
}
function logo_url($site_only=false){
    $logo=($site_only?0:configuration()['logo'])?:get_theme_mod('custom_logo');
    $url=$logo?wp_get_attachment_image_url($logo,'full'):'';
    if(!$url&&function_exists('generate_get_option'))$url=generate_get_option('logo');
    return $url?:'';
}
function role($id){
    if(!$id)return '';
    $key=array_search((int)$id,pages(),true)?:'';
    $type=$key?get_post_type($id):'';
    return $type==='page'||($type==='post'&&str_starts_with($key,'series-'))?$key:'';
}
function portfolio_content($key){
    if($key==='home'){
        if(has_block(SB_HOME_BLOCK)||get_post_meta(get_the_ID(),SB_HOME_PLACED,true)){
            the_content();
            return;
        }
        $out=gallery($key,'');
        if(str_contains($out,'hs-shot')||str_contains($out,'sb-pair-view'))echo wp_kses($out,sb_gallery_html());
        elseif(is_preview()&&current_user_can('manage_options')&&trim(get_post_field('post_content',get_the_ID()))===''){
            echo '<p class="sb-empty-preview">'.esc_html(sb_i('Deine Portfolio-Seite ist bereit.','Your portfolio page is ready.',__('Your portfolio page is ready.','smartbeaver'))).' <a href="'.esc_url(admin_url('admin.php?page=smartbeaver-studio#photos')).'">'.esc_html(sb_i('Erste Fotos auswählen','Choose your first photos',__('Choose your first photos','smartbeaver'))).'</a></p>';
        }else the_content();
        return;
    }
    if(str_starts_with($key,'series-')){
        echo '<h1'.(sb_series_screens($key)?' class="sb-canvas-title"':'').'>'.esc_html(get_the_title()).'</h1>';
        the_content();
        if(!has_block(SB_SERIES_BLOCK)&&!get_post_meta(get_the_ID(),SB_SERIES_PLACED,true))echo wp_kses(gallery($key,''),sb_gallery_html());
        return;
    }
    echo '<div data-hs="'.esc_attr($key).'"><div>';
    if($key==='contact')add_filter('the_content',__NAMESPACE__.'\\sb_contact_social_links',99);
    the_content();
    if($key==='contact')remove_filter('the_content',__NAMESPACE__.'\\sb_contact_social_links',99);
    echo '</div>';
    if($key==='contact'&&!has_block('generateblocks-pro/form-render')){
        $form=render_part('',['attrs'=>['htmlAttributes'=>['data-hs'=>'form']]]);
        if(sb_starter_form_enabled(get_the_ID()))sb_starter_form();
        else echo wp_kses($form,sb_form_html());
    }
    echo '</div>';
}

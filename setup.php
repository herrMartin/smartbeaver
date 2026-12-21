<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
function configuration(){
    return get_option('ps_configuration',[])+['pages'=>[],'form'=>0,'email'=>'','logo'=>0,'invert'=>false,'imprint'=>0,'imprint_scope'=>'all','imprint_label'=>''];
}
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
function page_roles(){
    return ['home'=>'Portfolio-Startseite','about'=>'Über uns','news'=>'News','contact'=>'Kontakt','privacy'=>'Datenschutz'];
}
// A separate action keeps draft creation out of the automatic tab save.
function sb_create_home_draft(){
    if(!current_user_can('manage_options')||!current_user_can(get_post_type_object('page')->cap->create_posts)){
        return new \WP_Error('access',sb_text('Keine Berechtigung.'));
    }
    $config=configuration();
    if(!empty(pages()['home']))return new \WP_Error('assigned',sb_i('Es ist bereits eine Startseite zugeordnet.','A homepage is already assigned.'));
    $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>'Portfolio','post_content'=>''],true);
    if(is_wp_error($id))return $id;
    $config['pages']['home']=$id;
    if(!update_option('ps_configuration',$config,false)){
        return new \WP_Error('mapping',sb_i('Der Entwurf wurde angelegt. Bitte ordne ihn unter Einrichtung zu.','The draft was created. Assign it under Setup.'));
    }
    return $id;
}
add_action('admin_post_ps_create_home',static function(){
    check_admin_referer('ps_create_home');
    $id=sb_create_home_draft();
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()));
    sb_saved(admin_url('admin.php?page=ps-studio&configured=1#setup'));
});
function setup_panel(){
    $config=configuration();
    $home=pages()['home']??0;
    $seriesPosts=get_posts(['post_type'=>'post','post_status'=>['publish','draft','private','pending','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
    $pages=get_pages(['post_status'=>['publish','draft','private','pending'],'sort_column'=>'post_title','hierarchical'=>false]);
    ?>
    <h2>Einrichtung</h2>
    <?php if(isset($_GET['configured']))echo '<p role="status">Zuordnung gespeichert.</p>'; ?>
    <?php if(!$home)sb_starter_panel(); ?>
    <p><?php echo sb_i('Nur zugeordnete Seiten und Serien erhalten das Portfolio-Layout. Dein Theme bleibt aktiv. Bei manueller Einrichtung wählst du die Startseite unter „Einstellungen → Lesen“.','Only assigned pages and series use the portfolio layout. Your theme stays active. For manual setup, choose your homepage under Settings → Reading.'); ?></p>
    <?php if(!$home && current_user_can(get_post_type_object('page')->cap->create_posts)): ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="sb-form-guide">
        <input type="hidden" name="action" value="ps_create_home"><?php wp_nonce_field('ps_create_home'); ?>
        <div><h3><?php echo sb_i('Mit einer leeren Seite starten','Start with a blank page'); ?></h3>
        <p><?php echo sb_i('SmartBeaver erstellt „Portfolio“ als Entwurf und ordnet ihn direkt zu. Du kannst auch unten eine vorhandene Seite auswählen und die Zuordnung speichern.','SmartBeaver creates a draft called Portfolio and assigns it automatically. You can also select an existing page below and save the assignment.'); ?></p>
        <button type="submit" class="button button-primary"><?php echo sb_i('Leere Portfolio-Seite anlegen','Create blank portfolio page'); ?></button></div>
    </form>
    <?php elseif($home && role($home)==='home' && current_user_can('edit_post',$home)): ?>
    <?php if(get_post_meta($home,'_ps_starter',true)==='home'): ?>
    <p role="status"><?php echo sb_i('Bearbeite die Startseite, News und die drei Beiträge unter „Galerien & Reihenfolge“. News ist eine einspaltige Serie. Das Kontaktformular sendet an die Administrationsadresse von WordPress.','Edit the homepage, News and the three posts in Galleries & order. News is a single-column series. The contact form sends to the WordPress administration email address.'); ?>
    <?php if($config['imprint'] && str_contains((string)get_post_field('post_content',$config['imprint']),'sb-placeholder-notice')): ?>
        <a href="<?php echo esc_url(get_edit_post_link($config['imprint'])); ?>"><?php echo sb_i('Blindtext im Impressum ersetzen','Replace the sample legal notice'); ?></a>
    <?php endif; ?></p>
    <?php endif; ?>
    <div class="sb-form-guide"><div>
        <h3><?php echo esc_html(get_the_title($home)); ?> · <?php echo esc_html(get_post_status_object(get_post_status($home))->label??''); ?></h3>
        <p><?php echo sb_i('Sobald du Fotos hinzufügst, erscheint die Galerie anstelle des Seiteninhalts. Der Inhalt bleibt im Editor erhalten.','Once you add photos, the gallery replaces the page content on screen. The content stays in the editor.'); ?></p>
        <a class="button button-primary" href="#photos"><?php echo sb_i('Fotos auswählen','Choose photos'); ?></a>
        <a class="button" href="<?php echo esc_url(url('home')); ?>" target="_blank" rel="noopener"><?php echo sb_i('Vorschau','Preview'); ?></a>
        <a class="button" href="<?php echo esc_url(get_edit_post_link($home)); ?>"><?php echo sb_i('Seite bearbeiten','Edit page'); ?></a>
    </div></div>
    <?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="ps_setup"><?php wp_nonce_field('ps_setup'); ?>
    <?php foreach(page_roles() as $key=>$name): ?>
    <p><label><strong style="display:inline-block;width:185px"><?php echo esc_html($name); ?></strong>
    <select name="mapping[<?php echo $key; ?>]"><option value="0">Nicht zugeordnet</option>
    <?php foreach($pages as $page): ?><option value="<?php echo $page->ID; ?>" <?php selected($config['pages'][$key]??0,$page->ID); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.' · '.$page->post_status.')'); ?></option><?php endforeach; ?>
    </select></label></p>
    <?php endforeach; ?>
    <details><summary style="cursor:pointer"><strong><?php echo sb_i('Serien auswählen','Choose series'); ?> (<?php echo count(series_keys()); ?>)</strong></summary>
    <div style="max-height:300px;overflow:auto;background:white;padding:12px">
    <?php foreach(array_merge($pages,$seriesPosts) as $page): if(!current_user_can('edit_post',$page->ID))continue; ?><p><label><input type="checkbox" name="series_pages[]" value="<?php echo $page->ID; ?>" <?php checked(isset($config['pages']['series-'.$page->ID])); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.') · '.sb_type_label($page->post_type)); ?></label></p><?php endforeach; ?>
    </div></details>
    <h3><?php echo sb_i('Fußzeile','Footer'); ?></h3>
    <p><?php echo sb_i('Verlinke eine Impressumsseite. Sie behält ihr eigenes Layout. Der Link erscheint erst, wenn die Seite öffentlich und ohne Passwort erreichbar ist.','Link a legal notice page. It keeps its own layout. The link appears once the page is public and has no password.'); ?></p>
    <p><label><?php echo sb_i('Impressum','Legal notice'); ?> <select name="imprint">
    <option value="0"><?php echo sb_i('Kein Link','No link'); ?></option>
    <?php foreach($pages as $page): if(!current_user_can('edit_post',$page->ID))continue; ?>
    <option value="<?php echo $page->ID; ?>" <?php selected($config['imprint'],$page->ID); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.' · '.$page->post_status.')'); ?></option>
    <?php endforeach; ?>
    </select></label></p>
    <p><label><?php echo sb_i('Linktext','Link text'); ?> <input name="imprint_label" type="text" maxlength="60" placeholder="<?php echo sb_de()?'Impressum':'Legal notice'; ?>" value="<?php echo esc_attr($config['imprint_label']); ?>"></label>
    <label><?php echo sb_i('Anzeigen auf','Show on'); ?> <select name="imprint_scope">
    <?php foreach(['all'=>sb_i('Allen Portfolio-Seiten','All portfolio pages'),'home'=>sb_i('Nur der Portfolio-Startseite','Portfolio homepage only'),'inner'=>sb_i('Allen Portfolio-Unterseiten','All other portfolio pages')] as $value=>$label): ?>
    <option value="<?php echo $value; ?>" <?php selected($config['imprint_scope'],$value); ?>><?php echo esc_html($label); ?></option>
    <?php endforeach; ?>
    </select></label></p>
    <h3>Logo</h3>
    <input type="hidden" id="ps-logo-id" name="logo" value="<?php echo (int)$config['logo']; ?>">
    <p id="ps-logo-preview"><?php if($config['logo'])echo wp_get_attachment_image($config['logo'],[90,90]); ?></p>
    <button type="button" class="button" id="ps-pick-logo">Logo auswählen</button>
    <button type="button" class="button" id="ps-clear-logo">Website-Logo verwenden</button>
    <p><label><input type="checkbox" name="invert" <?php checked($config['invert']); ?>> Schwarzes Logo auf dunklen Fotos invertieren</label></p>
    <h3>Kontakt</h3>
    <?php if(forms_available()): ?>
    <p>Wähle das native Formular, die Zielseite und den Spam-Schutz im Reiter „Kontaktformulare“.</p>
    <p>Empfänger und Einwilligung im Formular selbst einrichten. Für die Anzeige müssen Formular und Datenschutzseite veröffentlicht sein. Bei aktivem Turnstile sind zusätzlich die Schlüssel erforderlich.</p>
    <?php else: ?>
    <p><?php echo sb_i('Gestalte deine Kontaktseite im WordPress-Editor. Du kannst hier zusätzlich eine öffentliche E-Mail-Adresse angeben.','Build your contact page in the WordPress editor. You can also enter a public email address here.'); ?></p>
    <?php endif; ?>
    <p><label><?php echo sb_i('Öffentlicher E-Mail-Link als Ersatz (optional)','Public email link as fallback (optional)'); ?> <input type="email" name="email" value="<?php echo esc_attr($config['email']); ?>"></label></p>
    <?php submit_button('Zuordnung speichern'); ?>
    </form>
    <?php
}
add_action('admin_post_ps_setup',static function(){
    if(!current_user_can('manage_options'))wp_die(sb_text('Keine Berechtigung.'));
    check_admin_referer('ps_setup');
    $map=[];
    foreach(page_roles() as $key=>$label){
        $id=absint($_POST['mapping'][$key]??0);
        if($id)$map[$key]=$id;
    }
    foreach(wp_parse_id_list(wp_unslash($_POST['series_pages']??[])) as $id)if($id)$map['series-'.$id]=$id;
    if(count($map)!==count(array_unique($map)))wp_die(sb_text('Bitte jeder Seite nur eine Rolle zuweisen.'));
    foreach($map as $key=>$id){
        $type=get_post_type($id);
        if(($type!=='page'&&($type!=='post'||!str_starts_with($key,'series-')))||!current_user_can('edit_post',$id)||$id===(int)get_option('page_for_posts'))wp_die(sb_text('Unzulässige Seite oder Beitragsindex.'));
    }
    $logo=absint($_POST['logo']??0);
    $config=configuration();
    if($logo&&(!wp_attachment_is_image($logo)||!current_user_can('read_post',$logo)))wp_die(sb_text('Logo ungültig.'));

    $email=sanitize_email(wp_unslash($_POST['email']??''));
    if(!empty($_POST['email'])&&!is_email($email))wp_die(sb_text('E-Mail ungültig.'));
    if(isset($_POST['imprint'])){
        $id=absint($_POST['imprint']);
        $scope=$_POST['imprint_scope']??'all';
        if(!in_array($scope,['all','home','inner'],true))wp_die(sb_i('Ungültige Auswahl.','Invalid selection.'));
        if($id&&(get_post_type($id)!=='page'||!current_user_can('edit_post',$id)||in_array($id,$map,true)||$id===(int)get_option('page_for_posts'))){
            wp_die(sb_i('Wähle für das Impressum eine eigene Seite ohne Portfolio-Rolle.','Choose a separate page without a portfolio role for the legal notice.'));
        }
        $config['imprint']=$id;
        $config['imprint_scope']=$scope;
        $config['imprint_label']=wp_html_excerpt(sanitize_text_field(wp_unslash($_POST['imprint_label']??'')),60);
    }
    // Missing form fields for trashed content are not a request to discard it.
    foreach(array_diff_key($config['pages'],$map) as $key=>$id){
        if(get_post_status($id)==='trash')$map[$key]=$id;
    }
    update_option('ps_configuration',array_replace($config,['pages'=>$map,'email'=>$email,'logo'=>$logo,'invert'=>isset($_POST['invert'])]),false);
    do_action('breeze_clear_all_cache');
    sb_saved(admin_url('admin.php?page=ps-studio&configured=1#setup'));
});
function sb_portfolio_footer($key){
    $links=[];
    $home=$key==='home';
    $config=configuration();
    $id=(int)$config['imprint'];
    $visible=in_array($config['imprint_scope'],['all',$home?'home':'inner'],true);
    if($id && $visible && $id!==get_queried_object_id()){
        $page=get_post($id);
        if($page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''){
            $links[get_permalink($page)]=$config['imprint_label']?:(sb_de()?'Impressum':'Legal notice');
        }
    }
    if(!$home && $key!=='privacy'){
        $privacy=url('privacy');
        if($privacy)$links[$privacy]??=get_the_title($config['pages']['privacy']);
        elseif($privacy=contact_privacy_url())$links[$privacy]??=sb_de()?'Datenschutz':'Privacy';
    }
    if(!$links)return;
    echo '<footer class="sb-footer">';
    foreach($links as $href=>$label)echo '<a href="'.esc_url($href).'">'.esc_html($label).'</a>';
    echo '</footer>';
}
function logo_url(){
    $logo=configuration()['logo']?:get_theme_mod('custom_logo');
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
        $out=gallery($key,'');
        if(str_contains($out,'hs-shot'))echo $out;
        elseif(is_preview()&&current_user_can('manage_options')&&trim(get_post_field('post_content',get_the_ID()))===''){
            echo '<p class="sb-empty-preview">'.sb_i('Deine Portfolio-Seite ist bereit.','Your portfolio page is ready.').' <a href="'.esc_url(admin_url('admin.php?page=ps-studio#photos')).'">'.sb_i('Erste Fotos auswählen','Choose your first photos').'</a></p>';
        }else the_content();
        return;
    }
    if(str_starts_with($key,'series-')){
        echo '<h1>'.esc_html(get_the_title()).'</h1>';
        the_content();
        echo gallery($key,'');
        return;
    }
    echo '<div data-hs="'.esc_attr($key).'"><div>';
    the_content();
    echo '</div>';
    if($key==='contact'&&!has_block('generateblocks-pro/form-render')){
        $form=render_part('',['attrs'=>['htmlAttributes'=>['data-hs'=>'form']]]);
        if(sb_starter_form_enabled(get_the_ID()))sb_starter_form();
        else echo $form;
    }
    echo '</div>';
}

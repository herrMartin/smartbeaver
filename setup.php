<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
function configuration(){
    return get_option('ps_configuration',[])+['pages'=>[],'form'=>0,'email'=>'','logo'=>0,'invert'=>false];
}
function pages(){
    return configuration()['pages'];
}
function page_roles(){
    return ['home'=>'Portfolio-Startseite','about'=>'Über uns','news'=>'News','contact'=>'Kontakt','privacy'=>'Datenschutz'];
}
function setup_panel(){
    $config=configuration();
    $seriesPosts=get_posts(['post_type'=>'post','post_status'=>['publish','draft','private','pending','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
    $pages=get_pages(['post_status'=>['publish','draft','private','pending'],'sort_column'=>'post_title','hierarchical'=>false]);
    ?>
    <h2>Einrichtung</h2>
    <?php if(isset($_GET['configured']))echo '<p role="status">Zuordnung gespeichert.</p>'; ?>
    <p>Nur zugeordnete Seiten erhalten das Portfolio-Layout. Vorhandene Inhalte bleiben im Editor erhalten. Wähle eine eigene, leere Portfolio-Startseite. Die WordPress-Startseite stellst du separat unter „Einstellungen → Lesen“ ein.</p>
    <p>Auf der Portfolio-Startseite erscheint die Bildauswahl anstelle des Seiteninhalts. Auf Serienseiten folgt die Galerie nach dem Inhalt. Bilder unter „Galerien & Reihenfolge“ ergänzen. Das Kontaktformular wird unter dem Kontakttext angezeigt.</p>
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
    <h3>Logo</h3>
    <input type="hidden" id="ps-logo-id" name="logo" value="<?php echo (int)$config['logo']; ?>">
    <p id="ps-logo-preview"><?php if($config['logo'])echo wp_get_attachment_image($config['logo'],[90,90]); ?></p>
    <button type="button" class="button" id="ps-pick-logo">Logo auswählen</button>
    <button type="button" class="button" id="ps-clear-logo">Website-Logo verwenden</button>
    <p><label><input type="checkbox" name="invert" <?php checked($config['invert']); ?>> Schwarzes Logo auf dunklen Fotos invertieren</label></p>
    <h3>Kontakt</h3>
    <p>Wähle das native Formular, die Zielseite und den Spam-Schutz im Reiter „Kontaktformulare“.</p>
    <p><label>Öffentlicher E-Mail-Link als Ersatz <input type="email" name="email" value="<?php echo esc_attr($config['email']); ?>"></label></p>
    <p>Empfänger und Einwilligung im Formular selbst einrichten. Für die Anzeige müssen Formular und Datenschutzseite veröffentlicht sein. Bei aktivem Turnstile sind zusätzlich die Schlüssel erforderlich.</p>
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
    $form=0;
    if($logo&&(!wp_attachment_is_image($logo)||!current_user_can('read_post',$logo)))wp_die(sb_text('Logo ungültig.'));

    $email=sanitize_email(wp_unslash($_POST['email']??''));
    if(!empty($_POST['email'])&&!is_email($email))wp_die(sb_text('E-Mail ungültig.'));
    update_option('ps_configuration',['pages'=>$map,'form'=>$form,'email'=>$email,'logo'=>$logo,'invert'=>isset($_POST['invert'])],false);
    do_action('breeze_clear_all_cache');
    sb_saved(admin_url('admin.php?page=ps-studio&configured=1#setup'));
});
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
        else the_content();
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
    if($key==='contact'&&!has_block('generateblocks-pro/form-render'))echo render_part('',['attrs'=>['htmlAttributes'=>['data-hs'=>'form']]]);
    echo '</div>';
}

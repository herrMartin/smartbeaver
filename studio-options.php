<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
function backdrop(){
    return get_option('smartbeaver_ps_backdrop',[])+['color'=>'#ffffff','image'=>0,'alpha'=>100,'blur'=>0];
}
function backdrop_element(){
    $b=backdrop();
    $url=$b['image']?wp_get_attachment_image_url($b['image'],'full'):'';
    $sample=$url?wp_get_attachment_image_url($b['image'],'medium'):'';
    echo '<div class="hs-backdrop" aria-hidden="true" style="background:'.esc_attr($b['color']).'">';
    if($url)echo '<img alt="" src="'.esc_url($url).'" data-sample="'.esc_url(wp_make_link_relative($sample?:$url)).'" style="opacity:'.intval($b['alpha']).'%;filter:blur('.intval($b['blur']).'px)">';
    echo '</div>';

}
function backdrop_fields(){
    $b=backdrop();
    $url=$b['image']?wp_get_attachment_image_url($b['image'],'large'):'';
    ?>
    <h2><?php echo esc_html(sb_i('Seitenhintergrund','Page background',__('Page background','smartbeaver'))); ?></h2>
    <p><?php echo esc_html(sb_i('Wähle die Farbe hinter deinen Fotos. Optional kannst du ein Bild darüberlegen.','Choose the color behind your photos. You can also add a background image.',__('Choose the color behind your photos. You can also add a background image.','smartbeaver'))); ?></p>
    <div class="sb-bg-palette">
    <?php foreach(['#ffffff'=>sb_i('Weiß','White',__('White','smartbeaver')),'#f4f1eb'=>sb_i('Sand','Sand',__('Sand','smartbeaver')),'#e5e9ec'=>sb_i('Nebelgrau','Mist grey',__('Mist grey','smartbeaver')),'#28292c'=>sb_i('Graphit','Graphite',__('Graphite','smartbeaver')),'#101010'=>sb_i('Schwarz','Black',__('Black','smartbeaver'))] as $color=>$text): ?>
    <button type="button" class="sb-bg-swatch" data-swatch="<?php echo esc_attr($color); ?>" style="--swatch:<?php echo esc_attr($color); ?>" aria-label="<?php echo esc_attr($text); ?>" title="<?php echo esc_attr($text); ?>"></button>
    <?php endforeach; ?>
    <label><?php echo esc_html(sb_i('Eigene Farbe','Custom color',__('Custom color','smartbeaver'))); ?> <input type="color" id="hs-color" name="color" value="<?php echo esc_attr($b['color']); ?>"></label>
    </div>
    <input type="hidden" name="backdrop_id" id="hs-background-id" value="<?php echo (int)$b['image']; ?>">
    <div id="hs-cover-preview" style="height:175px;overflow:hidden;background:<?php echo esc_attr($b['color']); ?>">
    <img alt="" <?php if($url)echo 'src="'.esc_url($url).'"'; ?> style="display:<?php echo $url?'block':'none'; ?>;width:100%;height:100%;object-fit:cover;opacity:<?php echo (int)$b['alpha']; ?>%;filter:blur(<?php echo (int)$b['blur']; ?>px)">
    </div>
    <p class="sb-cover-actions"><button class="button" id="hs-cover-pick" type="button"><?php echo esc_html(sb_i('Bild auswählen','Choose image',__('Choose image','smartbeaver'))); ?></button> <button type="button" class="button-link" id="hs-cover-clear"><?php echo esc_html(sb_i('Bild entfernen','Remove image',__('Remove image','smartbeaver'))); ?></button></p>
    <div data-cover-options>
    <?php foreach(['alpha'=>['Bilddeckkraft',100,'%'],'blur'=>['Bildunschärfe',40,'px']] as $key=>[$title,$max,$unit]): ?>
    <p class="hs-control"><label for="hs-cover-<?php echo esc_attr($key); ?>"><?php echo esc_html($title); ?></label>
    <input id="hs-cover-<?php echo esc_attr($key); ?>" type="range" name="cover_<?php echo esc_attr($key); ?>" min="0" max="<?php echo esc_attr($max); ?>" data-unit="<?php echo esc_attr($unit); ?>" value="<?php echo (int)$b[$key]; ?>"><output><?php echo (int)$b[$key].' '.esc_html($unit); ?></output></p>
    <?php endforeach; ?>
    <p><?php echo esc_html(sb_i('Bei 0 % siehst du nur die Farbe. Entfernte Bilder bleiben in der Mediathek.','At 0% only the color shows. Removed images stay in the Media Library.',__('At 0% only the color shows. Removed images stay in the Media Library.','smartbeaver'))); ?></p>
    </div>
    <p class="sb-bg-help"><?php echo esc_html(sb_i('Bei „Ausstellung“ gilt die Wandfarbe. Bilderpaare haben einen weißen Hintergrund.','Exhibition uses its wall color. Picture pairs use a white background.',__('Exhibition uses its wall color. Picture pairs use a white background.','smartbeaver'))); ?> <a href="#grid"><?php echo esc_html(sb_i('Galerielayouts öffnen','Open gallery layouts',__('Open gallery layouts','smartbeaver'))); ?></a></p>
    <?php
}
function backdrop_input(array $form){
    $color=sanitize_hex_color(sb_post_text($form,'color'));
    $image=absint(sb_post_text($form,'backdrop_id','0'));
    if(!$color||strlen($color)!==7||($image&&(!wp_attachment_is_image($image)||!current_user_can('read_post',$image))))wp_die(esc_html(sb_text('Ungültiger Hintergrund.')));
    return ['color'=>$color,'image'=>$image,'alpha'=>min(100,absint(sb_post_text($form,'cover_alpha','100'))),'blur'=>min(40,absint(sb_post_text($form,'cover_blur','0')))];
}
function forms_available(){
    return post_type_exists('gblocks_form') && \WP_Block_Type_Registry::get_instance()->is_registered('generateblocks-pro/form-render');
}
function form_binding(){
    return get_option('smartbeaver_ps_binding',['page'=>pages()['contact']??0,'form'=>configuration()['form']]);
}
function bound_form(){
    if(!forms_available())return '';
    $binding=form_binding();
    $id=(int)$binding['form'];
    if(!$id||get_post_type($id)!=='gblocks_form'||get_post_status($id)!=='publish'||get_post_field('post_password',$id)!=='')return '';
    $settings=get_post_meta($id,'_gb_form',true);
    $privacy=esc_url(contact_privacy_url());
    if(!$privacy||!is_array($settings)||!isset($settings['config'])||(!empty($settings['config']['useTurnstile'])&&!keys_ready()))return '';
    $form=do_blocks('<!-- wp:generateblocks-pro/form-render {"formId":'.$id.'} /-->');
    if(!str_contains($form,'<form'))return '';
    return '<div class="hs-form">'.str_replace('I have read the Privacy Notice.', 'I have read the <a href="'.$privacy.'" target="_blank" rel="noopener">Privacy Notice</a>.', $form).'</div>';
}
add_filter('the_content',static function($content){
    if(is_admin()||!is_page()||!in_the_loop()||!is_main_query()||!forms_available()||post_password_required())return $content;
    $page=get_queried_object_id();
    if(!$page||$page!==(int)form_binding()['page']||$page===(pages()['contact']??0)||str_contains($content,'<form'))return $content;
    return $content.bound_form();
},40);
// A native reference keeps the shared form editable from the block editor.
function sb_form_destination($post){
    return $post && in_array($post->post_type,['page','post'],true)
        && in_array($post->post_status,['publish','draft','private','pending','future'],true)
        && !in_array($post->ID,[(int)(pages()['home']??0),(int)get_option('page_for_posts')],true)
        && current_user_can('edit_post',$post->ID);
}
function sb_form_present($content,$seen=[]){
    if(preg_match('~<form\b|\[(?:contact-form-7|wpforms|gravityform|forminator_form|fluentform|ninja_form|formidable|form)\b|<!--\s*wp:(?:[\w-]+/)?(?:[\w-]*form(?:-render|-block)?|wpforms|contact-form-7)\b~i',$content))return true;
    if(!has_block('core/block',$content))return false;
    $blocks=parse_blocks($content);
    while($blocks){
        $block=array_pop($blocks);
        $ref=(int)($block['attrs']['ref']??0);
        if($block['blockName']==='core/block'&&$ref&&!isset($seen[$ref])){
            $seen[$ref]=true;
            if(sb_form_present((string)get_post_field('post_content',$ref,'raw'),$seen))return true;
        }
        foreach($block['innerBlocks'] as $child)$blocks[]=$child;
    }
    return false;
}
function sb_form_stamp($post){
    return hash('sha256',serialize([$post->ID,$post->post_status,$post->post_modified_gmt,$post->post_content,form_binding()]));
}
function sb_form_insert($id,$targets){
    $error=static fn($msg)=>new \WP_Error('placement',$msg);
    if(!current_user_can('manage_options')||!forms_available()||!$id||get_post_type($id)!=='gblocks_form'||get_post_status($id)!=='publish'
        ||get_post_field('post_password',$id)!==''||!current_user_can('edit_post',$id)||!is_array($targets)||!$targets){
        return $error(sb_i('Bitte ein veröffentlichtes Formular und mindestens ein Ziel wählen.','Select a published form and at least one destination.',__('Select a published form and at least one destination.','smartbeaver')));
    }
    $settings=get_post_meta($id,'_gb_form',true);
    if(!contact_privacy_url()||!is_array($settings['config']??null)||(!empty($settings['config']['useTurnstile'])&&!keys_ready())){
        return $error(sb_i('Bitte Datenschutzseite, Formular und Spam-Schutz prüfen.','Check the privacy page, form and spam settings.',__('Check the privacy page, form and spam settings.','smartbeaver')));
    }
    $binding=form_binding();
    $plans=[];
    foreach($targets as $target=>$stamp){
        $post=is_int($target)&&$target>0?get_post($target):null;
        if(!sb_form_destination($post)||!is_string($stamp)||!hash_equals(sb_form_stamp($post),$stamp)
            ||sb_form_present($post->post_content)||wp_check_post_lock($target)
            ||((int)$binding['page']===$target&&!empty($binding['form'])&&(int)$binding['form']!==$id)){
            return $error(sb_i('Ziel geändert, gesperrt oder bereits belegt. Bitte die Liste neu laden.','Destination changed, locked or already in use. Reload the list.',__('Destination changed, locked or already in use. Reload the list.','smartbeaver')));
        }
        $plans[$target]=$stamp;
    }
    $block=get_comment_delimited_block_content('generateblocks-pro/form-render',['formId'=>$id,'metadata'=>['name'=>'GenerateBlocks · Form']], '');
    $done=0;$converted=false;
    foreach($plans as $target=>$stamp){
        $post=get_post($target);
        if(!$post||sb_form_stamp($post)!==$stamp||wp_check_post_lock($target))break;
        $content=$post->post_content.($post->post_content!==''?"\n\n":'').$block;
        $result=wp_update_post(wp_slash(['ID'=>$target,'post_content'=>$content]),true);
        if(is_wp_error($result)||!$result||!has_block('generateblocks-pro/form-render',$target))break;
        // A converted legacy assignment must not reappear after deleting the block in WordPress.
        if((int)$binding['page']===$target)$converted=true;
        $done++;
    }
    if($converted&&form_binding()===$binding){
        $binding['page']=0;
        update_option('smartbeaver_ps_binding',$binding,false);
    }
    if($done)sb_clear_cache();
    if($done!==count($plans))return $error(sprintf(sb_i('Nach %d Änderungen gestoppt. Bitte Ziele prüfen und neu laden.','Stopped after %d changes. Check destinations and reload.'),$done));
    return $done;
}
add_action('admin_post_smartbeaver_ps_insert_forms',static function(){
    check_admin_referer('smartbeaver_ps_insert_forms');
    $done=sb_form_insert(absint(sb_post_text($_POST,'form_id','0')),sb_post_array($_POST,'destinations'));
    if(is_wp_error($done))wp_die(esc_html($done->get_error_message()),'',['response'=>409,'back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&inserted='.$done.'#contact'));
});
add_filter('render_block_generateblocks-pro/form-render',static function($html,$block){
    if(($block['attrs']['metadata']['name']??'')!=='GenerateBlocks · Form'||!$html||is_admin())return $html;
    $privacy=esc_url(contact_privacy_url());
    if($privacy)$html=str_replace('I have read the Privacy Notice.', 'I have read the <a href="'.$privacy.'" target="_blank" rel="noopener">Privacy Notice</a>.',$html);
    return '<div class="hs-form">'.$html.'</div>';
},10,2);
function contact_panel(){
    if(!forms_available())return;
    $binding=form_binding();
    $id=(int)$binding['form'];
    $policy=contact_privacy_url();
    $forms=get_posts(['post_type'=>'gblocks_form','post_status'=>['publish','draft'],'numberposts'=>-1]);
    $destinations=get_posts(['post_type'=>['page','post'],'post_status'=>['publish','draft','private','future','pending'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','update_post_term_cache'=>false]);
    $destinations=array_filter($destinations,__NAMESPACE__.'\\sb_form_destination');
    ?>
    <h2><?php echo esc_html(sb_i('Kontaktformulare','Contact forms',__('Contact forms','smartbeaver'))); ?></h2>
    <?php if(sb_admin_query_flag('inserted'))echo '<p role="status">'.sprintf(esc_html(sb_i('Formular am Ende eingefügt · %d Inhalte','Form added at the end · %d items')),absint(sb_admin_query_text('inserted'))).'</p>'; ?>
    <?php if(sb_admin_query_flag('form_saved'))echo '<p role="status">'.esc_html(sb_i('Einstellungen gespeichert.','Settings saved.',__('Settings saved.','smartbeaver'))).'</p>'; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="sb-place-form">
    <input type="hidden" name="action" value="smartbeaver_ps_insert_forms"><?php wp_nonce_field('smartbeaver_ps_insert_forms'); ?>
    <div class="sb-form-guide">
    <svg viewBox="0 0 174 76" width="174" height="76" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5">
      <rect x="3" y="12" width="51" height="52" rx="3"/><path d="M12 23h21M12 30h33v7H12zM12 43h33v11H12zM63 38h22m-6-6 6 6-6 6"/>
      <path d="M103 10h52v53M110 4h52v53" opacity=".45"/><rect x="96" y="16" width="52" height="55" rx="2"/>
      <path d="M103 24h24m-24 6h37m-37 5h31"/><rect x="103" y="42" width="37" height="23" fill="currentColor" opacity=".16"/><path d="M108 48h26m-26 6h20m-20 5h10"/>
    </svg>
    <div><strong><?php echo esc_html(sb_i('Ein Formular für mehrere Seiten','One form for multiple pages',__('One form for multiple pages','smartbeaver'))); ?></strong>
    <p><?php echo esc_html(sb_i('SmartBeaver fügt den Formularblock am Ende jedes gewählten Inhalts ein. Im WordPress-Editor kannst du ihn verschieben oder entfernen.','SmartBeaver adds a form block at the end of each selected item. Move or remove it in the WordPress editor.',__('SmartBeaver adds a form block at the end of each selected item. Move or remove it in the WordPress editor.','smartbeaver'))); ?></p></div>
    </div>
    <h3><?php echo esc_html(sb_i('1 · Formular wählen','1 · Choose a form',__('1 · Choose a form','smartbeaver'))); ?></h3>
    <div class="sb-tools">
    <select name="form_id" required aria-label="GenerateBlocks Forms"><option value=""><?php echo esc_html(sb_i('Formular wählen','Choose form',__('Choose form','smartbeaver'))); ?></option>
    <?php foreach($forms as $form):
        if(!current_user_can('edit_post',$form->ID)||$form->post_password)continue;
        $live=$form->post_status==='publish'; ?>
        <option value="<?php echo absint($form->ID); ?>" data-live="<?php echo (int)$live; ?>" data-edit="<?php echo esc_url(get_edit_post_link($form->ID,'raw')); ?>" <?php selected($id,$form->ID); ?>><?php echo esc_html($form->post_title.($live?'':' · '.sb_i('Entwurf','Draft',__('Draft','smartbeaver')))); ?></option>
    <?php endforeach; ?></select>
    <a class="button" data-original target="_blank" rel="noopener" hidden><?php echo esc_html(sb_i('Formular bearbeiten ↗','Edit form ↗',__('Edit form ↗','smartbeaver'))); ?></a>
    <a class="button" href="<?php echo esc_url(admin_url('post-new.php?post_type=gblocks_form')); ?>" target="_blank" rel="noopener"><?php echo esc_html(sb_i('Neues Formular ↗','New form ↗',__('New form ↗','smartbeaver'))); ?></a>
    </div>
    <p><?php echo esc_html(sb_i('„Formular bearbeiten“ ändert Felder und Empfänger überall, wo du dieses Formular verwendest.','Editing the form changes its fields and recipients everywhere you use it.',__('Editing the form changes its fields and recipients everywhere you use it.','smartbeaver'))); ?></p>
    <h3><?php echo esc_html(sb_i('2 · Seiten und Beiträge auswählen','2 · Select pages and posts',__('2 · Select pages and posts','smartbeaver'))); ?></h3>
    <p><?php echo esc_html(sb_i('Seiten mit Formular sind gesperrt. Bei „Automatisch“ ersetzt der Block die bisherige Einbindung desselben Formulars.','Pages with forms are unavailable. For “Automatic”, the block replaces the previous display of the same form.',__('Pages with forms are unavailable. For “Automatic”, the block replaces the previous display of the same form.','smartbeaver'))); ?></p>
    <div class="sb-tools"><input type="search" data-find-post placeholder="<?php echo esc_attr(sb_i('Titel, Pfad oder ID','Title, path or ID',__('Title, path or ID','smartbeaver'))); ?>" aria-label="<?php echo esc_attr(sb_i('Titel, Pfad oder ID','Title, path or ID',__('Title, path or ID','smartbeaver'))); ?>">
    <select data-post-kind aria-label="<?php echo esc_attr(sb_i('Inhaltstyp','Content type',__('Content type','smartbeaver'))); ?>"><option value=""><?php echo esc_html(sb_i('Alle','All',__('All','smartbeaver'))); ?></option><option value="page"><?php echo esc_html(sb_i('Seiten','Pages',__('Pages','smartbeaver'))); ?></option><option value="post"><?php echo esc_html(sb_i('Beiträge','Posts',__('Posts','smartbeaver'))); ?></option></select></div>
    <label><input type="checkbox" data-picked-only> <?php echo esc_html(sb_i('Nur Auswahl anzeigen','Show selected only',__('Show selected only','smartbeaver'))); ?></label>
    <div class="sb-destinations">
    <?php foreach($destinations as $post):
        $existing=sb_form_present($post->post_content);
        $legacy=(int)$binding['page']===$post->ID?$id:0;
        $status=get_post_status_object($post->post_status);
        $state=match($post->post_status){
            'publish'=>sb_i('Veröffentlicht','Published',__('Published','smartbeaver')),'draft'=>sb_i('Entwurf','Draft',__('Draft','smartbeaver')),
            'private'=>sb_i('Privat','Private',__('Private','smartbeaver')),'future'=>sb_i('Geplant','Scheduled',__('Scheduled','smartbeaver')),
            'pending'=>sb_i('Zur Prüfung','Pending review',__('Pending review','smartbeaver')),default=>$status->label??$post->post_status
        };
        $path=$post->post_status==='publish'?wp_parse_url(get_permalink($post),PHP_URL_PATH):'';
        $identity='#'.$post->ID.($path?' · '.$path:''); ?>
        <div data-kind="<?php echo esc_attr($post->post_type); ?>" data-legacy="<?php echo (int)$legacy; ?>" data-used="<?php echo (int)$existing; ?>">
        <label><input type="checkbox" name="destinations[<?php echo absint($post->ID); ?>]" value="<?php echo esc_attr(sb_form_stamp($post)); ?>" <?php disabled($existing); ?>>
        <span><?php echo esc_html($post->post_title?:sb_i('Ohne Titel','Untitled',__('Untitled','smartbeaver'))); ?><small> <?php echo esc_html(($post->post_type==='page'?sb_i('Seite','Page',__('Page','smartbeaver')):sb_i('Beitrag','Post',__('Post','smartbeaver'))).' · '.$state.' · '.$identity); ?></small></span></label>
        <span><i class="dashicons dashicons-<?php echo $existing?'lock':($legacy?'update':'plus-alt2'); ?>" aria-hidden="true"></i> <?php echo $existing?esc_html(sb_i('Formular vorhanden','Form present',__('Form present','smartbeaver'))):($legacy?esc_html(sb_i('Automatisch','Automatic',__('Automatic','smartbeaver'))).' · '.esc_html(get_the_title($legacy)):esc_html(sb_i('Ohne Formular','No form',__('No form','smartbeaver')))); ?></span>
        <a target="_blank" rel="noopener" href="<?php echo esc_url(get_edit_post_link($post->ID,'raw')); ?>"><?php echo esc_html(sb_i('Bearbeiten ↗','Edit ↗',__('Edit ↗','smartbeaver'))); ?></a>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="sb-tools">
    <button type="submit" class="button button-primary" disabled><?php echo esc_html(sb_i('Auswahl prüfen und einfügen','Review and insert',__('Review and insert','smartbeaver'))); ?></button>
    <span role="status"></span></div>
    <p><?php echo esc_html(sb_i('Erst nach Bestätigung wird das Formular sichtbar. Entwürfe bleiben Entwürfe.','Published pages change only after confirmation. Drafts stay drafts.',__('Published pages change only after confirmation. Drafts stay drafts.','smartbeaver'))); ?></p>
    </form>
    <details class="sb-form-extras"><summary><?php echo esc_html(sb_i('Spam-Schutz und bisherige automatische Einbindung','Spam protection and legacy automatic placement',__('Spam protection and legacy automatic placement','smartbeaver'))); ?></summary>
    <p><?php echo esc_html(sb_i('Diese ältere Option zeigt ein Formular auf einer einzelnen Seite ohne Editorblock. Nutze für mehrere Ziele die Auswahl oben.','This older option displays a form on one page without an editor block. For multiple destinations use the selection above.',__('This older option displays a form on one page without an editor block. For multiple destinations use the selection above.','smartbeaver'))); ?></p>
    <?php $pages=array_filter($destinations,static fn($p)=>$p->post_type==='page'); ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="hs-bind">
    <input type="hidden" name="action" value="smartbeaver_ps_binding"><?php wp_nonce_field('smartbeaver_ps_binding'); ?>
    <p><label>Zielseite <select name="target"><option value="0">Nicht einbinden</option>
    <?php foreach($pages as $page):
      if($page->ID===(pages()['home']??0)||$page->ID===(int)get_option('page_for_posts')||!current_user_can('edit_post',$page->ID))continue; ?>
      <option value="<?php echo absint($page->ID); ?>" <?php selected($binding['page'],$page->ID); ?>><?php echo esc_html($page->post_title.' (#'.$page->ID.' · '.($page->post_status==='publish'?wp_parse_url(get_permalink($page),PHP_URL_PATH):$page->post_status).')'); ?></option>
    <?php endforeach; ?></select></label></p>
    <p><label>GenerateBlocks Forms <select id="hs-form-id" name="form_id"><option value="0">Kein Formular</option>
    <?php foreach($forms as $form):
        if(!current_user_can('edit_post',$form->ID))continue;
        $settings=get_post_meta($form->ID,'_gb_form',true);
        $spam=!empty($settings['config']['useTurnstile'])?'Turnstile + Honeypot':'Honeypot'; ?>
        <option data-edit="<?php echo esc_url(get_edit_post_link($form->ID,'raw')); ?>" data-spam="<?php echo esc_attr($spam); ?>" value="<?php echo absint($form->ID); ?>" <?php selected($id,$form->ID); ?>><?php echo esc_html($form->post_title.' ('.$form->post_status.')'); ?></option>
    <?php endforeach; ?></select></label>
    <a class="button" id="hs-form-edit" target="_blank" rel="noopener" hidden>Formular bearbeiten ↗</a>
    <a class="button" href="<?php echo esc_url(admin_url('post-new.php?post_type=gblocks_form')); ?>" target="_blank" rel="noopener">Neues Formular ↗</a></p>
    <p>Über „Formular bearbeiten“ änderst du Felder, Empfänger, Nachrichten und Datenschutzhinweise im Original. Entwürfe erscheinen erst nach Veröffentlichung. Die Portfolio-Startseite ist für die Galerie reserviert.</p>
    <h3>Spam-Schutz</h3>
    <p><?php echo esc_html(sb_turnstile_help()); ?></p>
    <p>Aktuell <strong id="hs-current-spam"></strong> · Turnstile-Schlüssel <?php echo keys_ready()?'hinterlegt':'fehlen'; ?></p>
    <label>Schutz einstellen <select name="spam">
    <option value="keep">Einstellung des Formulars beibehalten</option>
    <option value="turnstile" <?php disabled(!keys_ready()); ?>>Honeypot + Cloudflare Turnstile</option>
    <option value="basic">Nur Honeypot</option></select></label>
    <p>Der Honeypot ist ein verstecktes Feld gegen Bots. Turnstile ergänzt die Cloudflare-Prüfung und benötigt beide Schlüssel in GenerateBlocks. Die Auswahl ändert den Schutz überall, wo dieses Formular verwendet wird.</p>
    <p>Für die Ausgabe wird eine öffentliche Datenschutzseite benötigt. <?php if($policy)echo '<a href="'.esc_url($policy).'">Datenschutzerklärung prüfen ↗</a>';else echo 'Bitte unter Einstellungen → Datenschutz einrichten.'; ?></p>
    <?php submit_button('Formular und Spam-Schutz speichern'); ?></form></details>
    <?php
}
add_action('admin_post_smartbeaver_ps_binding',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')));
    check_admin_referer('smartbeaver_ps_binding');
    if(!forms_available())wp_die(esc_html(sb_i('Die Formularintegration ist inaktiv.','The forms integration is inactive.',__('The forms integration is inactive.','smartbeaver'))));
    $page=absint($_POST['target']??0);
    $id=absint($_POST['form_id']??0);
    $spam=sb_post_text($_POST,'spam','keep');
    if($page&&(!$id||get_post_type($page)!=='page'||!current_user_can('edit_post',$page)||in_array($page,[pages()['home']??0,(int)get_option('page_for_posts')],true)))wp_die(esc_html(sb_text('Bitte Zielseite und Formular prüfen.')));
    if($id&&(get_post_type($id)!=='gblocks_form'||!current_user_can('edit_post',$id)))wp_die(esc_html(sb_text('Ungültiges Formular.')));
    if($page && $page!==(pages()['contact']??0) && has_block('generateblocks-pro/form-render',$page))wp_die(esc_html(sb_text('Diese Seite besitzt bereits einen Formularblock. Bitte im Editor bearbeiten oder eine andere Seite wählen.')));
    if($spam!=='keep'){
        if(!$id||!in_array($spam,['basic','turnstile'],true)||($spam==='turnstile'&&!keys_ready()))wp_die(esc_html(sb_text('Spam-Schutz und Schlüssel prüfen.')));
        $data=get_post_meta($id,'_gb_form',true);
        if(!is_array($data)||!is_array($data['config']??null))wp_die(esc_html(sb_text('Bitte das Formular zuerst in GenerateBlocks speichern.')));
        $data['config']['useTurnstile']=$spam==='turnstile';
        update_post_meta($id,'_gb_form',wp_slash($data));
        if((bool)(get_post_meta($id,'_gb_form',true)['config']['useTurnstile']??false)!==($spam==='turnstile'))wp_die(esc_html(sb_text('Bitte Spam-Schutz im Original prüfen.')));
    }
    update_option('smartbeaver_ps_binding',['page'=>$page,'form'=>$id],false);
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&form_saved=1#contact'));
});

function sb_menu_default($group,$key){
    if($key==='series')return sb_de()?'Serien':'Series';
    return $group==='sub'?get_the_title(pages()[$key]):navigation_label($key);
}
function sb_menu_label($group,$key){
    $names=get_option('smartbeaver_ps_menu_names',[]);
    return $names[$group][$key]??sb_menu_default($group,$key);
}
function sb_menu_names($input,$layout){
    $names=(array)get_option('smartbeaver_ps_menu_names',[]);
    foreach($layout as $group=>$rows){
        foreach($rows as $key=>$_){
            $raw=$input[$group][$key]??null;
            if(!is_string($raw))continue;
            $text=sanitize_text_field($raw);
            if($text==='')unset($names[$group][$key]);
            else $names[$group][$key]=wp_html_excerpt($text,80,'');
        }
        if(empty($names[$group]))unset($names[$group]);
    }
    return $names;
}
function nav_layout(){
    $legacy=navigation_items();
    $sub=array_values(array_diff(array_keys($legacy),['series']));
    $layout=get_option('smartbeaver_ps_layout',[]);
    $result=[];
    foreach(['main'=>array_keys($legacy),'sub'=>$sub] as $group=>$allowed){
        $order=$layout[$group]??[];
        foreach(array_unique(array_merge(array_keys($order),$allowed)) as $key){
            if(in_array($key,$allowed,true))$result[$group][$key]=$order[$key]??($legacy[$key]===$group);
        }
        $result[$group]??=[];
    }
    return $result;
}
function nav_active($group){
    return array_keys(array_filter(nav_layout()[$group]));
}

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_wizard_modes(){
    return [
        'basic'=>sb_i('Einfacher Assistent','Basic setup',__('Basic setup','smartbeaver')),
        'advanced'=>sb_i('Erweiterter Assistent','Advanced setup',__('Advanced setup','smartbeaver')),
    ];
}

function sb_wizard_steps($mode){
    return $mode==='advanced' ? [
        'design'=>sb_i('Gestaltung','Design',__('Design','smartbeaver')),
        'media'=>sb_i('Bildgrößen','Image sizes',__('Image sizes','smartbeaver')),
        'services'=>sb_i('Dienste','Services',__('Services','smartbeaver')),
        'mcp'=>sb_i('MCP-Anbindung','MCP connection',__('MCP connection','smartbeaver')),
        'checks'=>sb_i('Prüfen','Review',__('Review','smartbeaver')),
    ] : [
        'home'=>sb_i('Startseite','Homepage',__('Homepage','smartbeaver')),
        'photos'=>sb_i('Fotos','Photos',__('Photos','smartbeaver')),
        'contact'=>sb_i('Kontakt und Links','Contact and links',__('Contact and links','smartbeaver')),
        'preview'=>sb_i('Vorschau','Preview',__('Preview','smartbeaver')),
    ];
}

function sb_wizard_url($mode='', $step=''){
    $args=['page'=>'smartbeaver-ps-setup-assistant'];
    if($mode!=='')$args['mode']=$mode;
    if($step!=='')$args['step']=$step;
    return add_query_arg($args,admin_url('admin.php'));
}

function sb_wizard_progress($mode){
    return (string)get_user_option('smartbeaver_ps_wizard_'.$mode);
}

function sb_wizard_step($mode,$requested=''){
    $steps=sb_wizard_steps($mode);
    if(is_string($requested)&&isset($steps[$requested]))return $requested;
    $saved=sb_wizard_progress($mode);
    return isset($steps[$saved])?$saved:array_key_first($steps);
}

function sb_wizard_entry(){
    ?>
    <div class="sb-form-guide sb-wizard-entry"><div>
        <h3><?php echo esc_html(sb_i('Einrichtungsassistent','Setup assistant',__('Setup assistant','smartbeaver'))); ?></h3>
        <p><?php echo esc_html(sb_i('Richte deine Website Schritt für Schritt ein. Beide Assistenten merken sich, wo du aufgehört hast.','Set up your website one step at a time. Both assistants remember where you left off.',__('Set up your website one step at a time. Both assistants remember where you left off.','smartbeaver'))); ?></p>
        <div class="sb-tools">
            <?php foreach(sb_wizard_modes() as $mode=>$label):
                $resume=isset(sb_wizard_steps($mode)[sb_wizard_progress($mode)]); ?>
                <a class="button <?php echo $mode==='basic'?'button-primary':''; ?>" href="<?php echo esc_url(sb_wizard_url($mode)); ?>"><?php echo esc_html($resume?$label.' · '.sb_i('Fortsetzen','Resume',__('Resume','smartbeaver')):$label); ?></a>
            <?php endforeach; ?>
        </div>
    </div></div>
    <?php
}

function sb_wizard_register(){
    $title=sb_i('Einrichtungsassistent','Setup assistant',__('Setup assistant','smartbeaver'));
    $parent=sb_setup_ready()?'':'smartbeaver-studio';
    $screen=add_submenu_page($parent,$title,$title,'manage_options','smartbeaver-ps-setup-assistant',__NAMESPACE__.'\\sb_wizard_panel');
    if($screen)add_action('load-'.$screen,static function(){
        wp_enqueue_style(BASE.'-admin',sb_asset_url('admin.css'),[],sb_version());
        sb_mcp_enqueue_admin();
        if(sb_admin_query_text('mode')==='basic'&&sb_wizard_step('basic',sb_admin_query_text('step'))==='photos'){
            wp_enqueue_media();
            wp_enqueue_script(BASE.'-setup-assistant',sb_asset_url('setup-assistant.js'),['media-editor'],sb_version(),true);
        }
    });
}
add_action('admin_menu',__NAMESPACE__.'\\sb_wizard_register',20);

function sb_wizard_page_choices(){
    $config=configuration();
    $excluded=array_map('intval',array_values($config['pages']));
    $excluded[]=(int)$config['imprint'];
    $excluded[]=(int)get_option('page_for_posts');
    $excluded[]=(int)get_option('wp_page_for_privacy_policy');
    return array_filter(get_pages(['post_status'=>['publish','draft'],'hierarchical'=>false]),static function($page)use($excluded){
        if(in_array((int)$page->ID,$excluded,true))return false;
        return $page->post_password===''&&current_user_can('edit_post',$page->ID);
    });
}

function sb_wizard_page_field($role){
    $page=(int)(pages()[$role]??0);
    if($page){
        sb_wizard_page_status($page);
        return;
    }
    $home=$role==='home';
    $default=$home&&get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
    $choices=sb_wizard_page_choices();
    $can_create=current_user_can(get_post_type_object('page')->cap->create_posts);
    if(!$default&&$home&&$can_create)$default='draft';
    ?>
    <label class="sb-wizard-field">
        <strong><?php echo esc_html($home?sb_i('Welche Seite soll dein Portfolio zeigen?','Which page should show your portfolio?',__('Which page should show your portfolio?','smartbeaver')):sb_i('Welche Seite soll für Kontaktanfragen da sein?','Which page should visitors use to contact you?',__('Which page should visitors use to contact you?','smartbeaver'))); ?></strong>
        <select name="page_choice">
            <option value=""><?php echo esc_html(sb_i('Später auswählen','Choose later',__('Choose later','smartbeaver'))); ?></option>
            <?php if($can_create): ?>
                <option value="draft" <?php selected($default,'draft'); ?>><?php echo esc_html($home?sb_i('Neue Portfolio-Seite als Entwurf','New portfolio draft',__('New portfolio draft','smartbeaver')):sb_i('Neue Kontaktseite mit Formular als Entwurf','New Contact draft with a form',__('New Contact draft with a form','smartbeaver'))); ?></option>
            <?php endif; ?>
            <?php foreach($choices as $candidate): ?>
                <option value="<?php echo (int)$candidate->ID; ?>" <?php selected($default,$candidate->ID); ?>><?php echo esc_html(get_the_title($candidate)?:'#'.$candidate->ID); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <p class="description"><?php echo esc_html($home
        ?sb_i('Eine vorhandene Seite kann den Text behalten. Einen neuen Entwurf kannst du vor der Veröffentlichung ansehen.','An existing page can keep its text. You can preview a new draft before publishing.',__('An existing page can keep its text. You can preview a new draft before publishing.','smartbeaver'))
        :sb_i('Bestehende Seiten behalten ihren Inhalt. Ein neuer Entwurf enthält ein SmartBeaver-Kontaktformular.','Existing pages keep their content. A new draft includes a SmartBeaver contact form.',__('Existing pages keep their content. A new draft includes a SmartBeaver contact form.','smartbeaver'))); ?></p>
    <?php
}

function sb_wizard_page_status($page){
    $status=get_post_status_object(get_post_status($page));
    echo '<p><strong>'.esc_html(get_the_title($page)).'</strong>';
    if($status)echo ' · '.esc_html($status->label);
    $edit=get_edit_post_link($page,'raw');
    if($edit)echo ' <a href="'.esc_url($edit).'" target="_blank" rel="noopener">'.esc_html(sb_i('Im Editor öffnen','Open in editor',__('Open in editor','smartbeaver'))).'</a>';
    echo '</p>';
}

function sb_wizard_photos(){
    echo '<p><a class="button" target="_blank" rel="noopener" href="'.esc_url(admin_url('admin.php?page=smartbeaver-studio#import')).'">'.esc_html(sb_i('Neue Bilder importieren','Import new images',__('Import new images','smartbeaver'))).'</a></p>';
    $home=(int)(pages()['home']??0);
    if(!$home||!current_user_can('edit_post',$home)){
        echo '<p>'.esc_html(sb_i('Wähle zuerst im Schritt „Startseite“ eine Seite aus.','Choose a page in the Homepage step first.',__('Choose a page in the Homepage step first.','smartbeaver'))).'</p>';
        return;
    }
    $galleries=sb_gallery_snapshot();
    $ids=$galleries['home'];
    sb_prime_photos($ids);
    ?>
    <p><?php echo esc_html(sb_i('Wähle die Bilder für den ersten Eindruck. Du kannst Fotos aus der Mediathek auswählen oder neue hochladen.','Choose the photos visitors see first. Pick images from your media library or upload new ones.',__('Choose the photos visitors see first. Pick images from your media library or upload new ones.','smartbeaver'))); ?></p>
    <?php if(get_post_status($home)==='publish'): ?><p class="description"><?php echo esc_html(sb_i('Auf deiner veröffentlichten Portfolio-Seite werden gespeicherte Bilder sofort sichtbar.','Saved photos will appear immediately on your published portfolio page.',__('Saved photos will appear immediately on your published portfolio page.','smartbeaver'))); ?></p><?php endif; ?>
    <div data-wizard-photos>
        <input type="hidden" name="photos" value="<?php echo esc_attr(implode(',',$ids)); ?>">
        <input type="hidden" name="home_id" value="<?php echo esc_attr($home); ?>">
        <input type="hidden" name="gallery_revision" value="<?php echo esc_attr(sb_gallery_revision($galleries)); ?>">
        <ul class="sb-wizard-thumbs" aria-label="<?php echo esc_attr(sb_i('Ausgewählte Fotos','Selected photos',__('Selected photos','smartbeaver'))); ?>" data-wizard-thumbs>
            <?php foreach($ids as $id):
                $image=sb_media_displayable($id)?wp_get_attachment_image($id,[80,80],false,['alt'=>'','loading'=>'lazy','sizes'=>'80px']):'';
                if($image)echo '<li data-id="'.absint($id).'">'.wp_kses_post($image).'</li>'; ?>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="button" data-wizard-pick hidden><?php echo esc_html(sb_i('Fotos auswählen oder hochladen','Choose or upload photos',__('Choose or upload photos','smartbeaver'))); ?></button>
        <output aria-live="polite" data-wizard-count><?php echo esc_html(sprintf(sb_i('%d Fotos ausgewählt','%d photos selected'),count($ids))); ?></output>
        <noscript><p><a href="<?php echo esc_url(admin_url('admin.php?page=smartbeaver-studio#photos')); ?>"><?php echo esc_html(sb_i('Fotos im Studio auswählen','Choose photos in Studio',__('Choose photos in Studio','smartbeaver'))); ?></a></p></noscript>
    </div>
    <?php
}

function sb_wizard_links($links){
    echo '<ul class="sb-wizard-links">';
    foreach($links as [$title,$description,$tab]){
        $url=admin_url('admin.php?page=smartbeaver-studio#'.$tab);
        echo '<li><a href="'.esc_url($url).'" target="_blank" rel="noopener">'.esc_html($title).'</a><p>'.esc_html($description).'</p></li>';
    }
    echo '</ul>';
}

function sb_wizard_design_fields(){
    $style=sb_buttons()['start'];
    $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    if(isset($grid['grid_home_primary'])){
        [$first,$second]=sb_home_views($grid);
        $names=sb_home_layout_names(sb_languages()['admin']);
        sb_wizard_links([[sb_i('Startseite · Vollbild','Homepage · Fullscreen',__('Homepage · Fullscreen','smartbeaver')),$names[$first].($second==='none'?sb_i(' · Ohne Umschalter',' · No switch'):' ⇄ '.$names[$second]),'grid']]);
        echo '<input type="hidden" name="start_view" value="'.esc_attr($style).'">';
    }else{
        sb_wizard_select('start_view',sb_i('Ansicht beim Öffnen','View when the homepage opens',__('View when the homepage opens','smartbeaver')),$style,[
            'clean'=>sb_i('Clean up · geordnetes Raster','Clean up · ordered grid',__('Clean up · ordered grid','smartbeaver')),
            'shuffle'=>sb_i('Gewähltes Galerielayout','Selected gallery layout',__('Selected gallery layout','smartbeaver')),
        ],sb_i('Unter „Vollbild“ kannst du beide Layouts frei wählen und den Schalter ausblenden.','Use Fullscreen to choose both layouts or hide the switch.',__('Use Fullscreen to choose both layouts or hide the switch.','smartbeaver')));
    }
    sb_wizard_select('phone_layout',sb_i('Galerie auf dem Handy','Gallery on phones',__('Gallery on phones','smartbeaver')),$grid['grid_home_phone'],[
        'auto'=>sb_i('Automatisch','Automatic',__('Automatic','smartbeaver')),
        'table'=>sb_i('Leuchttisch · frei','Light table · Free',__('Light table · Free','smartbeaver')),
        'offset'=>sb_i('Leuchttisch · versetzt','Light table · Staggered',__('Light table · Staggered','smartbeaver')),
    ],sb_i('Legt fest, wie die Fotos auf schmalen Bildschirmen angeordnet werden.','Controls how photos are arranged on narrow screens.',__('Controls how photos are arranged on narrow screens.','smartbeaver')));
    sb_wizard_links([[sb_i('Hintergrund und Übergänge','Background and transitions',__('Background and transitions','smartbeaver')),sb_i('Passe Hintergrund und Animationen an deine Bilder an.','Match the background and animations to your photos.',__('Match the background and animations to your photos.','smartbeaver')),'background'],
        [sb_i('Schriften','Fonts',__('Fonts','smartbeaver')),sb_i('Wähle die Schrift für Überschriften, Menü und Fließtext.','Choose fonts for headings, menu labels and body text.',__('Choose fonts for headings, menu labels and body text.','smartbeaver')),'fonts']]);
}

function sb_wizard_select($name,$label,$value,$choices,$help){
    $id='sb-wizard-'.$name;
    ?>
    <label class="sb-wizard-field">
        <strong><?php echo esc_html($label); ?></strong>
        <select name="<?php echo esc_attr($name); ?>" aria-describedby="<?php echo esc_attr($id); ?>">
            <?php foreach($choices as $key=>$text): ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($value,$key); ?>><?php echo esc_html($text); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <p class="description" id="<?php echo esc_attr($id); ?>"><?php echo esc_html($help); ?></p>
    <?php
}

function sb_wizard_content($step){
    switch($step){
        case 'home':
            echo '<p>'.esc_html(sb_i('Hier legst du fest, welche Seite deine Fotos zeigt. In der Vorschau kannst du sie später als Website-Startseite festlegen.','Choose which page displays your photos. You can make it your site homepage in the Preview step.',__('Choose which page displays your photos. You can make it your site homepage in the Preview step.','smartbeaver'))).'</p>';
            sb_wizard_page_field('home');
            break;
        case 'photos': sb_wizard_photos(); break;
        case 'contact':
            sb_wizard_page_field('contact');
            sb_wizard_links([
                [sb_i('Impressum und Datenschutzerklärung','Legal notice and privacy policy',__('Legal notice and privacy policy','smartbeaver')),sb_i('Wähle die Seiten und lege fest, wo SmartBeaver den Datenschutzlink zeigen soll.','Choose the pages and where SmartBeaver should show its privacy link.',__('Choose the pages and where SmartBeaver should show its privacy link.','smartbeaver')),'setup'],
                [sb_i('Social-Media-Profile','Social media profiles',__('Social media profiles','smartbeaver')),sb_i('Füge Profil-Links hinzu und bestimme, wo ihre Icons erscheinen.','Add profile links and choose where their icons appear.',__('Add profile links and choose where their icons appear.','smartbeaver')),'social'],
            ]);
            break;
        case 'preview':
            $home=(int)(pages()['home']??0);
            if(!$home){
                echo '<p>'.esc_html(sb_i('Du hast noch keine Portfolio-Seite ausgewählt. Du kannst das jetzt nachholen oder den Assistenten später erneut öffnen.','You haven’t selected a portfolio page. You can go back now or reopen the assistant later.',__('You haven’t selected a portfolio page. You can go back now or reopen the assistant later.','smartbeaver'))).'</p>';
                break;
            }
            sb_wizard_page_status($home);
            printf('<p>%s</p>',esc_html(sprintf(sb_i('%d Fotos auf deiner Portfolio-Seite.','%d photos on your portfolio page.'),count(gallery_ids('home')))));
            $href=get_post_status($home)==='publish'?get_permalink($home):get_preview_post_link($home);
            if($href&&current_user_can('read_post',$home)){
                echo '<p><a class="button" href="'.esc_url($href).'" target="_blank" rel="noopener">'.esc_html(sb_i('Portfolio ansehen','Preview portfolio',__('Preview portfolio','smartbeaver'))).'</a></p>';
            }
            if(sb_wizard_is_front($home)){
                echo '<p>'.esc_html(sb_i('Dein Portfolio ist bereits die Website-Startseite.','Your portfolio is already the site homepage.',__('Your portfolio is already the site homepage.','smartbeaver'))).'</p>';
            }elseif(sb_wizard_can_set_front($home)){
                echo '<p>'.esc_html(sb_i('„Als Website-Startseite verwenden“ legt fest, was Besucher unter deiner Hauptadresse sehen.','“Use as site homepage” changes what visitors see at your main address.',__('“Use as site homepage” changes what visitors see at your main address.','smartbeaver'))).'</p>';
                echo '<button class="button" type="submit" name="command" value="set-front">'.esc_html(sb_i('Als Website-Startseite verwenden','Use as site homepage',__('Use as site homepage','smartbeaver'))).'</button>';
            }else{
                echo '<p>'.esc_html(sb_i('Du kannst die Seite nach ihrer Veröffentlichung als Website-Startseite festlegen.','You can set the page as your site homepage after publishing it.',__('You can set the page as your site homepage after publishing it.','smartbeaver'))).'</p>';
            }
            break;
        case 'design': sb_wizard_design_fields(); break;
        case 'mcp': sb_mcp_fields(); break;
        case 'media':
            $choices=[''=>sb_i('Aktuelle Größen behalten','Keep current sizes',__('Keep current sizes','smartbeaver'))];
            foreach(sb_core_presets() as $key=>$preset)$choices[$key]=$preset['title'].' · '.implode(' / ',$preset['dimensions']).' px';
            $sizes=sb_core();
            echo '<p>'.esc_html(sprintf(sb_i('Aktuell: Vorschau %1$s, mittel %2$s, groß %3$s.','Current: Thumbnail %1$s, medium %2$s, large %3$s.'),
                ...array_values(array_map(static fn($size)=>$size['active']?$size['w'].' × '.$size['h'].' px':sb_i('deaktiviert','disabled',__('disabled','smartbeaver')),$sizes)))).'</p>';
            sb_wizard_select('preset',sb_i('Bildgrößen für neue Uploads','Image sizes for future uploads',__('Image sizes for future uploads','smartbeaver')),'', $choices,
                sb_i('Kompaktere Größen sparen Ladevolumen. Größere Kopien zeigen auf breiten Bildschirmen mehr Details.','Smaller sizes reduce load size. Larger copies show more detail on wide screens.',__('Smaller sizes reduce load size. Larger copies show more detail on wide screens.','smartbeaver')));
            echo '<input type="hidden" name="media_revision" value="'.esc_attr(sb_core_rev()).'">';
            sb_wizard_links([[sb_i('Vorhandene Fotos prüfen','Review existing photos',__('Review existing photos','smartbeaver')),sb_i('Ergänze fehlende Bildgrößen für bereits hochgeladene Fotos.','Fill in missing image sizes for photos already uploaded.',__('Fill in missing image sizes for photos already uploaded.','smartbeaver')),'images']]);
            break;
        case 'services':
            $links=[
                [sb_i('Spam-Schutz','Spam protection',__('Spam protection','smartbeaver')),sb_i('Turnstile hilft, automatisierte Nachrichten von deiner Kontaktseite fernzuhalten.','Turnstile helps keep automated messages out of your contact form.',__('Turnstile helps keep automated messages out of your contact form.','smartbeaver')),'turnstile'],
                [sb_i('Shop oder Kundengalerie','Shop or client gallery',__('Shop or client gallery','smartbeaver')),sb_i('Bereite eine Seite vor, auf der Kunden ihren Pictrs-Shop oder ihre Auswahlgalerie öffnen können.','Prepare a page where clients can open a Pictrs shop or selection gallery.',__('Prepare a page where clients can open a Pictrs shop or selection gallery.','smartbeaver')),'setup'],
                [sb_i('Seiten-Cache','Page cache',__('Page cache','smartbeaver')),sb_i('Ein Cache liefert vorbereitete Seiten schneller an Gäste aus.','A cache serves prepared pages to visitors more quickly.',__('A cache serves prepared pages to visitors more quickly.','smartbeaver')),'optimize'],
            ];
            if(sb_tracking_allowed())array_splice($links,1,0,[[sb_i('Tracking','Analytics',__('Analytics','smartbeaver')),sb_i('Richte Umami, Matomo oder Google Analytics für Besucherstatistiken ein.','Set up Umami, Matomo or Google Analytics for visitor statistics.',__('Set up Umami, Matomo or Google Analytics for visitor statistics.','smartbeaver')),'tracking']]);
            sb_wizard_links($links);
            break;
        case 'checks':
            sb_wizard_links([
                [sb_i('Galerie-Check','Gallery check',__('Gallery check','smartbeaver')),sb_i('Finde fehlende Bildgrößen und Alternativtexte.','Find missing image sizes and alt text.',__('Find missing image sizes and alt text.','smartbeaver')),'system-check'],
                [sb_i('Mobile Optimierung','Mobile optimization',__('Mobile optimization','smartbeaver')),sb_i('Prüfe die Größe des Menüknopfs und das Linkziel der Galeriebilder.','Review the mobile menu tap target and the gallery image link destinations.',__('Review the mobile menu tap target and the gallery image link destinations.','smartbeaver')),'mobile'],
                [sb_i('WordPress-Einstellungen','WordPress settings',__('WordPress settings','smartbeaver')),sb_i('Prüfe Website-Titel, Sichtbarkeit und Diskussionseinstellungen.','Review the site title, search visibility and discussion settings.',__('Review the site title, search visibility and discussion settings.','smartbeaver')),'wordpress'],
            ]);
            break;
    }
}

function sb_wizard_panel(){
    if(!current_user_can('manage_options'))return;
    $mode=sb_admin_query_text('mode');
    $modes=sb_wizard_modes();
    ?>
    <div class="wrap" id="smartbeaver-studio" lang="<?php echo esc_attr(sb_languages()['admin']); ?>">
    <p><?php echo esc_html(sb_i('Für zugewiesene Portfolioseiten und verknüpfte Menüseiten verwendet SmartBeaver eine eigene Ganzseitenvorlage mit Kopfbereich, Navigation und Fußbereich. Der gespeicherte Seiteninhalt bleibt erhalten. Prüfe deshalb auch die Menüzielseiten in der Vorschau.','Assigned portfolio and linked menu pages use a SmartBeaver full-page template with its own header, navigation and footer. Stored page content is kept. Preview your menu destinations as well.',__('Assigned portfolio and linked menu pages use a SmartBeaver full-page template with its own header, navigation and footer. Stored page content is kept. Preview your menu destinations as well.','smartbeaver'))); ?></p>
    <h1><?php echo esc_html(sb_i('SmartBeaver Einrichtungsassistent','SmartBeaver Setup assistant',__('SmartBeaver Setup assistant','smartbeaver'))); ?></h1>
    <?php if(!is_string($mode)||!isset($modes[$mode])): sb_wizard_entry();
    else:
        $steps=sb_wizard_steps($mode);
        $step=sb_wizard_step($mode,sb_admin_query_text('step'));
        $names=array_keys($steps);
        $position=array_search($step,$names,true);
        $last=$step===array_key_last($steps);
        ?>
        <p class="sb-wizard-progress"><?php echo esc_html($modes[$mode].' · '.sprintf(sb_i('Schritt %1$d von %2$d','Step %1$d of %2$d'),$position+1,count($steps))); ?></p>
        <div class="hs-section sb-wizard-card">
            <h2><?php echo esc_html($steps[$step]); ?></h2>
            <?php if(sb_admin_query_flag('front_saved')&&$step==='preview'): ?><p role="status"><?php echo esc_html(sb_i('Website-Startseite gespeichert.','Site homepage saved.',__('Site homepage saved.','smartbeaver'))); ?></p><?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="smartbeaver_ps_wizard">
                <input type="hidden" name="mode" value="<?php echo esc_attr($mode); ?>">
                <input type="hidden" name="step" value="<?php echo esc_attr($step); ?>">
                <?php wp_nonce_field('smartbeaver_ps_wizard_'.$mode.'_'.$step); ?>
                <?php sb_wizard_content($step); ?>
                <div class="sb-tools sb-wizard-actions">
                    <button class="button button-primary" type="submit" name="command" value="next"><?php echo esc_html($last?sb_i('Assistent abschließen','Finish setup',__('Finish setup','smartbeaver')):sb_i('Speichern und weiter','Save and continue',__('Save and continue','smartbeaver'))); ?></button>
                    <button class="button" type="submit" name="command" value="pause"><?php echo esc_html(sb_i('Speichern und pausieren','Save and pause',__('Save and pause','smartbeaver'))); ?></button>
                    <?php if(!$last): ?><button class="button-link" type="submit" name="command" value="skip" formnovalidate><?php echo esc_html(sb_i('Schritt überspringen','Skip step',__('Skip step','smartbeaver'))); ?></button><?php endif; ?>
                    <?php if($position>0): ?><a href="<?php echo esc_url(sb_wizard_url($mode,$names[$position-1])); ?>"><?php echo esc_html(sb_i('Zurück','Back',__('Back','smartbeaver'))); ?></a><?php endif; ?>
                </div>
            </form>
        </div>
        <p><a href="<?php echo esc_url(sb_wizard_url()); ?>"><?php echo esc_html(sb_i('Zur Auswahl der Assistenten','Back to setup modes',__('Back to setup modes','smartbeaver'))); ?></a></p>
    <?php endif; ?>
    <p><a href="<?php echo esc_url(admin_url('admin.php?page=smartbeaver-studio#setup')); ?>"><?php echo esc_html(sb_i('Zurück zu SmartBeaver','Back to SmartBeaver',__('Back to SmartBeaver','smartbeaver'))); ?></a></p>
    </div>
    <?php
}

function sb_wizard_save_page($role,$choice){
    if($choice==='')return true;
    if(!empty(pages()[$role]))return new \WP_Error('assigned',sb_i('Inzwischen wurde eine Seite zugeordnet. Lade den Schritt neu.','A page has since been assigned. Reload this step.',__('A page has since been assigned. Reload this step.','smartbeaver')));
    if($choice==='draft')return sb_create_example_page($role);
    $id=absint($choice);
    if(!in_array($id,array_map(static fn($page)=>(int)$page->ID,sb_wizard_page_choices()),true)){
        return new \WP_Error('page',sb_i('Diese Seite steht für die Auswahl nicht zur Verfügung.','This page is unavailable for selection.',__('This page is unavailable for selection.','smartbeaver')));
    }
    $config=configuration();
    if(!empty($config['pages'][$role])){
        return new \WP_Error('assigned',sb_i('Die Seite wurde inzwischen zugeordnet.','The page has already been assigned.',__('The page has already been assigned.','smartbeaver')));
    }
    $config['pages'][$role]=$id;
    if(update_option('smartbeaver_ps_configuration',$config,false))sb_clear_cache();
    if(configuration()!==$config)return new \WP_Error('save',sb_i('Die Zuordnung konnte nicht gespeichert werden.','Could not save the page assignment.',__('Could not save the page assignment.','smartbeaver')));
    return true;
}

function sb_wizard_save_photos($input){
    $home=(int)(pages()['home']??0);
    if(!$home||$home!==absint($input['home_id']??0)||!current_user_can('edit_post',$home)){
        return new \WP_Error('home',sb_i('Die Portfolio-Seite wurde geändert. Lade den Schritt neu.','The portfolio page changed. Reload this step.',__('The portfolio page changed. Reload this step.','smartbeaver')));
    }
    $selected=sb_gallery_changes(['home'=>$input['photos']],[],$input['gallery_revision']??'');
    if(is_wp_error($selected))return $selected;
    save_galleries($selected);
    return get_option('smartbeaver_ps_photos',[])===$selected?true:new \WP_Error('save',sb_i('Die Fotos konnten nicht gespeichert werden.','Could not save the photos.',__('Could not save the photos.','smartbeaver')));
}

function sb_wizard_save_design($input){
    $start=$input['start_view']??'';
    $phone=$input['phone_layout']??'';
    if(!in_array($start,['clean','shuffle'],true)||!in_array($phone,['auto','table','offset'],true)){
        return new \WP_Error('design',sb_i('Prüfe die gewählten Ansichten.','Check the selected gallery views.',__('Check the selected gallery views.','smartbeaver')));
    }
    $buttons=get_option('smartbeaver_ps_buttons',[]);
    $changed=sb_buttons()['start']!==$start&&update_option('smartbeaver_ps_buttons',array_replace($buttons,['start'=>$start]),false);
    $grid=get_option('smartbeaver_ps_grid',[]);
    if(($grid['grid_home_phone']??sb_grid_defaults()['grid_home_phone'])!==$phone){
        $changed=update_option('smartbeaver_ps_grid',array_replace($grid,['grid_home_phone'=>$phone]),false)||$changed;
    }
    if($changed)sb_clear_cache();
    return sb_buttons()['start']===$start&&(get_option('smartbeaver_ps_grid',[])+sb_grid_defaults())['grid_home_phone']===$phone
        ?true:new \WP_Error('save',sb_i('Die Gestaltung konnte nicht gespeichert werden.','Could not save the design settings.',__('Could not save the design settings.','smartbeaver')));
}

function sb_wizard_is_front($id){
    return $id&&get_option('show_on_front')==='page'&&(int)get_option('page_on_front')===$id;
}

function sb_wizard_can_set_front($id){
    $page=$id?get_post($id):null;
    return $page&&$page->post_type==='page'&&$page->post_status==='publish'&&$page->post_password===''
        &&$id!==(int)get_option('page_for_posts')&&current_user_can('edit_post',$id);
}

add_action('admin_post_smartbeaver_ps_wizard',static function(){
    if(!current_user_can('manage_options'))wp_die('403','',['response'=>403]);
    $mode=sanitize_key(wp_unslash($_POST['mode']??''));
    $step=sanitize_key(wp_unslash($_POST['step']??''));
    check_admin_referer('smartbeaver_ps_wizard_'.$mode.'_'.$step);
    $input=['mode'=>$mode,'step'=>$step];
    foreach(['command','page_choice','home_id','photos','gallery_revision','start_view','phone_layout','preset','media_revision','mcp_access','mcp_admin'] as $name){
        if(!isset($_POST[$name]))continue;
        if(!is_string($_POST[$name]))wp_die('Invalid wizard field','',['response'=>400]);
        $input[$name]=sb_post_text($_POST,$name);
    }
    $mode=$input['mode']??null;
    $step=$input['step']??null;
    $command=$input['command']??'next';
    if(!is_string($mode)||!isset(sb_wizard_modes()[$mode])||!is_string($step)
        ||!isset(sb_wizard_steps($mode)[$step])||!in_array($command,['next','pause','skip','set-front'],true)){
        wp_die('400','',['response'=>400]);
    }
    $redirect=sb_wizard_url($mode,$step);
    if($command==='set-front'){
        $id=(int)(pages()['home']??0);
        if($step!=='preview'||!sb_wizard_can_set_front($id))wp_die('400','',['response'=>400]);
        update_option('page_on_front',$id);
        update_option('show_on_front','page');
        if(!sb_wizard_is_front($id))wp_die(esc_html(sb_i('Die Website-Startseite konnte nicht gespeichert werden.','Could not save the site homepage.',__('Could not save the site homepage.','smartbeaver'))),'',['back_link'=>true]);
        sb_clear_cache();
        $redirect=add_query_arg('front_saved',1,$redirect);
        $progress=$step;
    }else{
        if($command!=='skip'){
            $result=match($step){
                'home','contact'=>sb_wizard_save_page($step,is_string($input['page_choice']??null)?$input['page_choice']:''),
                'photos'=>isset($input['photos'])?sb_wizard_save_photos($input):true,
                'design'=>sb_wizard_save_design($input),
                'media'=>!empty($input['preset'])?sb_apply_core_preset($input['preset'],$input['media_revision']??''):true,
                'mcp'=>sb_mcp_save_access($input['mcp_access']??'',($input['mcp_admin']??'')==='1'),
                default=>true,
            };
            if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);
        }
        $steps=array_keys(sb_wizard_steps($mode));
        $progress=$command==='pause'?$step:($steps[array_search($step,$steps,true)+1]??'finished');
        $redirect=$command==='pause'||$progress==='finished'
            ?add_query_arg('wizard_'.$command,rawurlencode($mode),admin_url('admin.php?page=smartbeaver-studio#setup'))
            :sb_wizard_url($mode,$progress);
    }
    update_user_option(get_current_user_id(),'smartbeaver_ps_wizard_'.$mode,$progress);
    if(sb_wizard_progress($mode)!==$progress)wp_die(esc_html(sb_i('Der Fortschritt konnte nicht gespeichert werden.','Could not save your progress.',__('Could not save your progress.','smartbeaver'))),'',['back_link'=>true]);
    sb_saved($redirect);
});

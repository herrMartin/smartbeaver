<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// The .invalid URI is an identifier only. No package is downloaded from it.
const SB_PLUGIN = BASE.'/'.BASE.'.php';
const SB_PACKAGE = 'https://smartbeaver.invalid/'.BASE.'/';
const SB_MAX_RELEASE = 8388608;
const SB_RELEASE_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEA4/u4CttEGeWrCODehr3uMLOqvDr8MBNg
ncaARcaTCK7MHGvVK9PtSQhGg/4hjlvPhf8qlm2tCSiB0WvPgO2I6iliaCXCN+0d6eYdbrCCrj7w
JydvpxH5eLXdhIIibio1CeKHMjXgXFYfSF+8RekoIiUoT7pBPuO8BQo0T+R8OZut7TUL80SMz1cp
+PqjrDzVTKryBZ7AMt0saqU5LOoTcVdEbkh+l+MyrZnqGJJgaVP5emhsAg6eMKz9Dm9tVrGpJNl8
lMEgT9hb2fyrUNRnm/qwHwMrZ5jtY+gbHD3rpy4+bqCnZh45TYNp2ID8QLQM0wEpkNDaK52VpAcQ
bkefxV/9Ql6i+qel0dfTKhXrM0j8IeoQ+bKFT/i3IaNoTbX65z5DJhs4Lx3+xIBjvOMswZulaNRf
5/bDwhPSruuk1/13b+7SuS75VdVN0hOlB4tOE9mSE00O+9EtPoaxxoiUR0wsVAJyb9ENd1o1Gg+P
gU+udRN1H2g2CI8+N3ierx95AgMBAAE=
-----END PUBLIC KEY-----
PEM;
function sb_release($raw){
    if(!is_string($raw)||strlen($raw)>SB_MAX_RELEASE||!function_exists('openssl_verify'))return false;
    $data=json_decode($raw,true,4);
    foreach(['slug','version','zip','signature'] as $name)if(!is_string($data[$name]??null))return false;
    if($data['slug']!==BASE||!preg_match('/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D',$data['version']))return false;
    $zip=base64_decode($data['zip'],true);
    $signature=base64_decode($data['signature'],true);
    if(!$signature||!$zip||!str_starts_with($zip,"PK\x03\x04"))return false;
    $digest=hash('sha256',$zip);
    $signed=BASE."\n".$data['version']."\n".$digest;
    if(openssl_verify($signed,$signature,SB_RELEASE_KEY,OPENSSL_ALGO_SHA256)!==1)return false;
    return ['version'=>$data['version'],'zip'=>$zip,'package'=>SB_PACKAGE.$digest.'.zip'];
}
function sb_fetch_release($url){
    if(!is_string($url)||!str_starts_with($url,'https://')||!wp_http_validate_url($url))return false;
    $response=wp_safe_remote_get($url,['timeout'=>8,'redirection'=>0,'limit_response_size'=>SB_MAX_RELEASE+1]);
    if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return false;
    $body=wp_remote_retrieve_body($response);
    return sb_release($body)?$body:false;
}
function sb_offer($release){
    $new=$release&&version_compare($release['version'],sb_version(),'>');
    return ['slug'=>BASE,'version'=>$new?$release['version']:sb_version(),'requires_php'=>'8.0',
            'package'=>$new?$release['package']:'','url'=>''];
}
function sb_check_release($prior,$headers,$file){
    if($file!==SB_PLUGIN||is_multisite())return $prior;
    $url=get_option('ps_feed','');
    if($url){
        $body=sb_fetch_release($url);
        update_option('ps_last_check',['time'=>time(),'ok'=>(bool)$body],false);
        if($body)update_option('ps_package',$body,false);
        else return sb_offer(false);
    }
    return sb_offer(sb_release(get_option('ps_package','')));
}
add_filter('update_plugins_smartbeaver.invalid',__NAMESPACE__.'\\sb_check_release',10,3);
function sb_download($reply,$package,$upgrader,$extra){
    if(($extra['plugin']??'')!==SB_PLUGIN)return $reply;
    $release=sb_release(get_option('ps_package',''));
    $error=new \WP_Error('sb_release','SmartBeaver · Invalid or outdated signed update.');
    if(!$release||$package!==$release['package']||version_compare($release['version'],sb_version(),'<=')||is_multisite())return $error;
    $path=wp_tempnam(BASE.'.zip');
    if(!$path)return $error;
    if(file_put_contents($path,$release['zip'],LOCK_EX)!==strlen($release['zip'])){
        wp_delete_file($path);
        return $error;
    }
    return $path;
}
add_filter('upgrader_pre_download',__NAMESPACE__.'\\sb_download',99,4);
function sb_update_settings(){
    sb_require(!is_multisite()&&current_user_can('update_plugins')&&current_user_can('install_plugins')&&wp_is_file_mod_allowed('smartbeaver'));
    $mode=$_POST['source']??'';
    $url='';
    $raw='';
    if($mode==='https'){
        $url=esc_url_raw(trim(wp_unslash($_POST['feed']??'')),['https']);
        $raw=sb_fetch_release($url);
        sb_require($raw!==false,'Quelle nicht erreichbar oder Signatur ungültig.','Source unavailable or signature invalid.');
    }elseif($mode==='file'){
        $file=$_FILES['release']??[];
        sb_require(($file['error']??1)===UPLOAD_ERR_OK&&is_uploaded_file($file['tmp_name'])&&$file['size']<=SB_MAX_RELEASE);
        $raw=file_get_contents($file['tmp_name']);
        $release=sb_release($raw);
        sb_require($release&&version_compare($release['version'],sb_version(),'>'),'Ein neueres, signiertes Paket dieser Ausgabe ist erforderlich.','Select a newer signed release for this edition.');
    }else sb_require($mode==='clear');
    update_option('ps_feed',$url,false);
    if($raw)update_option('ps_package',$raw,false);
    else delete_option('ps_package');
    sb_require(get_option('ps_feed','')===$url&&get_option('ps_package','')===$raw);
    update_option('ps_last_check',['ok'=>true,'time'=>time()],false);
    delete_site_transient('update_plugins');
}
// WordPress uses this response for the existing "View details" iframe.
function sb_plugin_information($result,$action,$args){
    if($action!=='plugin_information'||($args->slug??'')!==BASE)return $result;
    $link=static fn($tab,$text)=>'<a href="'.esc_url(admin_url('admin.php?page=ps-studio#'.$tab)).'">'.esc_html($text).'</a>';
    $intro=sb_i(
        'Mit SmartBeaver stellst du aus Bildern der WordPress-Mediathek ein Fotografie-Portfolio zusammen. Die Startseite zeigt deine Auswahl. Eine Serie öffnet die zugehörige Galerie mit Titel und Text.',
        'SmartBeaver turns photos from the WordPress Media Library into a portfolio. Choose a selection for the homepage and give each series its own gallery, title and introduction.'
    );
    $features=[
        ['photos',sb_i('Portfolio','Portfolio'),sb_i('Fotos auswählen, sortieren und den Bildausschnitt für unterschiedliche Geräte prüfen.','Select and arrange photos, then check how they are cropped on different devices.')],
        ['grid',sb_i('Gestaltung','Design'),sb_i('Leuchttisch, Wäscheleine oder Exhibition für die Startseite ausprobieren. Serien als Masonry oder Raster zeigen. Schriften, Abstände und Übergänge anpassen.','Try a light table, clothesline or exhibition on the homepage. Display series in masonry or grid layouts. Adjust type, spacing and transitions.')],
        ['setup',sb_i('Website','Website'),sb_i('Eine leere Portfolio-Seite anlegen, Seiten zuordnen, das Menü ordnen und das Impressum in der Fußzeile verlinken.','Create a blank portfolio page, assign pages, arrange the menu and link a legal notice in the footer.')],
        ['updates',sb_i('System','System'),sb_i('Den Verlauf prüfen und eine Quelle für signierte Updates einrichten.','Review changes and configure a source for signed updates.')]
    ];
    $description='<p>'.esc_html($intro).'</p><h3>'.sb_i('Wo finde ich was?','Where do I start?').'</h3><ul>';
    foreach($features as [$tab,$title,$text]){
        $label=current_user_can('manage_options')?$link($tab,$title):esc_html($title);
        $description.='<li><strong>'.$label.'</strong> · '.esc_html($text).'</li>';
    }
    $description.='</ul>';
    $setup=sb_i('Unter „Website → Einrichtung“ eine leere Portfolio-Seite als Entwurf anlegen oder eine vorhandene Seite zuordnen. Deine WordPress-Startseite bleibt unverändert.','Under Website → Setup, create a blank portfolio draft or assign an existing page. Your WordPress front page stays unchanged.');
    $steps=[
        $setup,
        sb_i('Unter „Portfolio → Serien“ eine Serie öffnen oder als Entwurf anlegen. Titel und Text kannst du im Seiteneditor bearbeiten.','Under Portfolio → Series, open a series or create a draft. Edit its title and text in the page editor.'),
        sb_i('Bei „Galerien & Reihenfolge“ in der gewünschten Serie „Fotos hinzufügen“ öffnen. Mehrere Bilder anklicken, die Auswahl übernehmen und die Fotos in die gewünschte Reihenfolge ziehen.','In Galleries & order, choose Add photos in the series you want. Click several images, add the selection and drag the photos into order.'),
        sb_i('Über „Startseite“ einzelne Fotos zusätzlich dort zeigen. In der Live-Vorschau prüfen, dann die Auswahl speichern. Einen neuen Entwurf separat veröffentlichen.','Use Homepage to feature individual photos there too. Check the live preview, then save your selection. Publish a new draft separately.')
    ];
    $guide='<h3>'.sb_i('Die erste Serie','Your first series').'</h3><ol>';
    foreach($steps as $step)$guide.='<li>'.esc_html($step).'</li>';
    $guide.='</ol><p>'.sb_i('Du kannst mit Twenty Twenty-Five oder einem klassischen Theme starten. SmartBeaver verwendet sein Layout nur für die zugeordneten Seiten und Serien.','Start with Twenty Twenty-Five or a classic theme. SmartBeaver uses its layout only for assigned pages and series.').'</p>';
    $questions=[
        [sb_i('Brauche ich GeneratePress oder GenerateBlocks?','Do I need GeneratePress or GenerateBlocks?'),sb_i('Nein. Beide Integrationen sind optional. Mit GeneratePress kannst du die Schriften websiteweit synchronisieren. Das Forms-Modul von GenerateBlocks Pro ergänzt die Formularverwaltung. Für einen E-Mail-Link genügt die Einrichtung.','No. Both integrations are optional. GeneratePress offers site-wide font sync. The Forms module in GenerateBlocks Pro adds form management. For a public email link, use Setup.')],
        [sb_i('Wann sind meine Änderungen sichtbar?','When do changes go live?'),sb_i('Viele Einstellungen werden beim Reiterwechsel gespeichert. Auf veröffentlichten Seiten sind gespeicherte Änderungen direkt sichtbar. Neue Menünamen bestätigst du mit „Menü speichern“. Für Entwürfe bleibt eine eigene Veröffentlichung nötig.','Many settings save when you switch tabs. Saved changes appear immediately on published pages. Confirm new menu names with Save menu. Drafts still need to be published separately.')],
        [sb_i('Bleibt das Originalfoto erhalten?','Does cropping change the original?'),sb_i('Ja. „Ausschnitt“ legt den Schwerpunkt für zugeschnittene Ansichten fest. Die Originaldatei bleibt unverändert. Entfernst du ein Foto aus der Galerie, bleibt es in der Mediathek.','Crop sets the focal point for cropped views. The original file stays intact. Removing a photo from a gallery keeps it in the Media Library.')],
        [sb_i('Was ändert ein neuer Menüname?','What does renaming a menu item change?'),sb_i('Prüfe Seite, Pfad und Menüeinträge vor dem Speichern. Eine gleichlautende einfache Hauptüberschrift folgt dem Titel. Die Adresse bleibt gleich. Ein Beitrag wird nur mitgeändert, wenn du ihn auswählst.','Check the page, path and menu entries before saving. A matching plain heading follows the title. The address stays the same. A post is only renamed when you select it.')],
        [sb_i('Wo bearbeite ich ein Formular?','Where can I edit a form?'),sb_i('Im Seiten- oder Beitragseditor verschiebst du den Formularblock. Felder und Empfänger änderst du am Formular selbst. Das wirkt sich auf alle Einbindungen dieses Formulars aus.','Move the form block in the page or post editor. Edit fields and recipients on the form itself. Those changes apply everywhere that form is used.')]
    ];
    $faq='';
    foreach($questions as [$q,$a])$faq.='<h3>'.esc_html($q).'</h3><p>'.esc_html($a).'</p>';
    $notes=[
        '1.17.0'=>sb_i('Leere Portfolio-Seite anlegen, Impressum verlinken und mit Twenty Twenty-Five ohne Zusatzplugins starten.','Create a blank portfolio page, link a legal notice and start with Twenty Twenty-Five without additional plugins.'),
        '1.16.1'=>sb_i('Einspaltige Seriengalerien können an Überschrift und Menü ausgerichtet werden.','Single-column series galleries can align with the heading and menu.'),
        '1.16.0'=>sb_i('Im Vollbild mit Mausrad oder Wischen blättern und vom Startseitenfoto zur Serie oder zum Beitrag wechseln. Neue Serien starten als Beitragsentwurf. Unter System kannst du Seiten und Beiträge umwandeln.','Scroll or swipe through full-screen photos and open related series or posts from the homepage. New series start as draft posts. Convert pages and posts under System.'),
        '1.15.0'=>sb_i('Galerien und Bildprüfungen benötigen weniger Arbeit pro Foto. Das Studio lädt die Schriftauswahl bei Bedarf und nutzt Vorschauen mehrfach.','Galleries and media checks do less work per photo. Studio reuses thumbnails and builds font suggestions on demand.'),
        '1.14.1'=>sb_i('Der freie Leuchttisch behält beim Verkleinern oder Vergrößern des Desktopfensters die Anordnung und den sichtbaren Bereich bei.','The free light table keeps its arrangement and horizontal position as you resize the desktop window.'),
        '1.14.0'=>sb_i('Auf dem Handy und iPad im Hochformat wechselt der Schalter unten rechts zwischen Leuchttisch und Einzelbildern.','Switch between the light table and a single column at the bottom right on phones and portrait iPads.'),
        '1.13.1'=>sb_i('Die Vorschau zeigt bei einer vorhandenen Menübeschriftung den bisherigen Seitentitel und den neuen Namen.','When a menu already has a custom label, the preview shows the previous page title and the new name.'),
        '1.13.0'=>sb_i('Mehrere Fotos per Klick auswählen, verknüpfte Titel vor dem Umbenennen prüfen und die Anleitung direkt in der Pluginliste öffnen.','Select multiple photos with simple clicks, review linked titles before renaming and open this guide from the Plugins screen.'),
        '1.12.0'=>sb_i('Vertikaler Leuchttisch mit eigenen Einstellungen für Handy und iPad im Hochformat.','Vertical light tables with separate settings for phones and portrait iPads.'),
        '1.11.1'=>sb_i('Vorschau der Bildausschnitte pro Gerät und getrennte Fotoauswahl für Serie und Startseite.','Device-specific crop previews and separate photo selections for series and the homepage.')
    ];
    $changes='';
    foreach($notes as $version=>$note)$changes.='<h3>'.esc_html($version).'</h3><p>'.esc_html($note).'</p>';
    return (object)['name'=>'SmartBeaver','slug'=>BASE,'version'=>sb_version(),'requires_php'=>'8.0',
        'short_description'=>$intro,'sections'=>['description'=>$description,'installation'=>$guide,'faq'=>$faq,'changelog'=>$changes]];
}
add_filter('plugins_api',__NAMESPACE__.'\\sb_plugin_information',10,3);

function sb_updates_panel(){
    echo '<h2>SmartBeaver '.esc_html(sb_version()).'</h2>';
    if(is_multisite()||!current_user_can('update_plugins')||!current_user_can('install_plugins')||!wp_is_file_mod_allowed('smartbeaver')||!function_exists('openssl_verify')){
        echo '<p>'.sb_i('Benötigt eine Einzelinstallation, OpenSSL und Rechte zum Installieren und Aktualisieren.','Requires a single site, OpenSSL and permissions to install and update plugins.').'</p>';
        return;
    }
    $auto=in_array(SB_PLUGIN,(array)get_site_option('auto_update_plugins',[]),true);
    $url=get_option('ps_feed','');
    $last=get_option('ps_last_check',[]);
    $release=sb_offer(sb_release(get_option('ps_package','')));
    echo '<p role="status">'.sb_i('Automatische Updates','Automatic updates').' · '.($auto?sb_i('an','on'):sb_i('aus','off')).' · '.
        ($url?sb_i('HTTPS-Quelle','HTTPS feed'):($release['package']?sb_i('Lokales Paket','Local package'):sb_i('Keine Quelle eingerichtet','No source configured'))).
        ($release['package']?' · '.esc_html($release['version']):'').'</p>';
    if($last)echo '<p>'.esc_html(wp_date('d.m.Y H:i',$last['time'])).' · '.($last['ok']?sb_i('Einstellungen geprüft','Settings checked'):sb_i('Abruf fehlgeschlagen','Check failed')).'</p>';
    echo '<p>'.sb_i('WordPress prüft die hinterlegte Adresse bei seiner regulären Aktualisierungssuche. Alternativ ein einzelnes signiertes Update bereitstellen. Die Installation und die Freigabe automatischer Updates erfolgen in der Pluginliste.','WordPress checks the configured URL during its regular update checks. Alternatively stage a single signed update. Install it or enable automatic updates on the Plugins screen.').'</p>
    <a class="button" href="'.esc_url(admin_url('plugins.php?s=SmartBeaver')).'">'.sb_i('Pluginliste öffnen','Open Plugins').'</a>';
    sb_manage_form('updates');
    echo '<input type="url" name="feed" aria-label="HTTPS" placeholder="https://…" value="'.esc_attr($url).'" required><button class="button" name="source" value="https">'.sb_i('HTTPS-Quelle prüfen und speichern','Check and save HTTPS feed').'</button></form>';
    echo '<form method="post" class="sb-tools" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'">
        <input type="hidden" name="action" value="ps_manage"><input type="hidden" name="op" value="updates">';
    wp_nonce_field('ps_manage_updates_','_wpnonce',false);
    echo '<label>'.sb_i('Signierte Datei','Signed file').' (.json) <input type="file" accept=".json" name="release" required></label>
        <button class="button" name="source" value="file">'.sb_i('Als einzige Quelle verwenden','Use as sole source').'</button></form>';
    if($url||$release['package']){
        sb_manage_form('updates');
        echo '<button class="button-link" name="source" value="clear" data-confirm="'.sb_i('Updatequelle entfernen?','Clear update source?').'">'.sb_i('Quelle und vorgemerktes Update entfernen','Clear feed and pending update').'</button></form>';
    }
}

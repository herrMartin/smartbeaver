<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// The .invalid URI is an identifier only. No package is downloaded from it.
const SB_PLUGIN = BASE.'/'.BASE.'.php';
const SB_PACKAGE = 'https://smartbeaver.invalid/'.BASE.'/';
const SB_MAX_RELEASE = 8388608;
const SB_RELEASES = 'https://github.com/herrMartin/smartbeaver/releases/';
const SB_MANIFEST = SB_RELEASES.'latest/download/smartbeaver-manifest.json';
const SB_MANIFEST_LIMIT = 4096;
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
// The GitHub manifest and the self-contained JSON bundles sign the same message.
function sb_verified_release($data,$digest){
    if(!function_exists('openssl_verify')||!is_array($data)||($data['slug']??null)!==BASE)return false;
    if(!is_string($data['version']??null)||!preg_match('/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D',$data['version']))return false;
    if(!is_string($digest)||!preg_match('/^[a-f0-9]{64}$/D',$digest)||!is_string($data['signature']??null))return false;
    $signature=base64_decode($data['signature'],true);
    $signed=BASE."\n".$data['version']."\n".$digest;
    if(!$signature||openssl_verify($signed,$signature,SB_RELEASE_KEY,OPENSSL_ALGO_SHA256)!==1)return false;
    return ['version'=>$data['version'],'sha256'=>$digest,'package'=>SB_PACKAGE.$digest.'.zip'];
}
function sb_release($raw){
    if(!is_string($raw)||strlen($raw)>SB_MAX_RELEASE)return false;
    $data=json_decode($raw,true,4);
    if(!is_string($data['zip']??null))return false;
    $zip=base64_decode($data['zip'],true);
    if(!$zip||!str_starts_with($zip,"PK\x03\x04"))return false;
    $release=sb_verified_release($data,hash('sha256',$zip));
    return $release?$release+['zip'=>$zip]:false;
}
function sb_manifest($raw){
    if(!is_string($raw)||strlen($raw)>SB_MANIFEST_LIMIT)return false;
    $data=json_decode($raw,true,4);
    return sb_verified_release($data,$data['sha256']??null);
}
function sb_github_get($url,$limit,$timeout){
    // GitHub redirects asset requests to its download servers. No site URL in the user agent.
    $response=wp_safe_remote_get($url,[
        'timeout'=>$timeout,'redirection'=>4,'limit_response_size'=>$limit+1,
        'user-agent'=>'SmartBeaver WordPress Updater','headers'=>['Accept'=>'application/octet-stream']
    ]);
    if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return false;
    $body=wp_remote_retrieve_body($response);
    return is_string($body)&&strlen($body)<=$limit?$body:false;
}
function sb_update_source(){
    $source=get_option('smartbeaver_ps_update_source','');
    if(in_array($source,['github','https','file','clear'],true))return $source;
    // Respect sources selected before 1.17.1, including a deliberately cleared feed.
    if(get_option('smartbeaver_ps_feed',''))return 'https';
    if(get_option('smartbeaver_ps_package',''))return 'file';
    return get_option('smartbeaver_ps_feed',false)===false?'github':'clear';
}
function sb_pending_release($source){
    if($source==='github')return sb_manifest(get_option('smartbeaver_ps_github_manifest',''));
    if($source==='clear')return false;
    return sb_release(get_option('smartbeaver_ps_package',''));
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
            'package'=>$new?$release['package']:'','url'=>SB_RELEASES];
}
function sb_check_release($prior,$headers,$file){
    if($file!==SB_PLUGIN||is_multisite())return $prior;
    $source=sb_update_source();
    if($source==='clear'||!function_exists('openssl_verify'))return sb_offer(false);
    if($source==='file')return sb_offer(sb_pending_release($source));
    if($source==='github'){
        $body=sb_github_get(SB_MANIFEST,SB_MANIFEST_LIMIT,8);
        $release=sb_manifest($body);
        if($release)update_option('smartbeaver_ps_github_manifest',$body,false);
        else delete_option('smartbeaver_ps_github_manifest');
    }else{
        $body=sb_fetch_release(get_option('smartbeaver_ps_feed',''));
        $release=sb_release($body);
        if($release)update_option('smartbeaver_ps_package',$body,false);
    }
    update_option('smartbeaver_ps_last_check',['time'=>time(),'ok'=>(bool)$release],false);
    return sb_offer($release);
}
add_filter('update_plugins_smartbeaver.invalid',__NAMESPACE__.'\\sb_check_release',10,3);
function sb_download($reply,$package,$upgrader,$extra){
    if(($extra['plugin']??'')!==SB_PLUGIN)return $reply;
    $source=sb_update_source();
    $release=sb_pending_release($source);
    $error=new \WP_Error('smartbeaver_sb_release','SmartBeaver · Invalid or outdated signed update.');
    if(!$release||$package!==$release['package']||version_compare($release['version'],sb_version(),'<=')||is_multisite())return $error;
    return sb_release_file($release,$source);
}
function sb_release_file($release,$source){
    $error=new \WP_Error('smartbeaver_sb_release','SmartBeaver · Invalid signed package.');
    if($source==='github'){
        // Pin the version checked by WordPress even if a new release is published mid-update.
        $version=$release['version'];
        $url=SB_RELEASES.'download/v'.$version.'/smartbeaver-'.$version.'.zip';
        $zip=sb_github_get($url,SB_MAX_RELEASE,45);
        if(!$zip)return new \WP_Error('smartbeaver_sb_download','SmartBeaver · GitHub download failed.');
        if(!str_starts_with($zip,"PK\x03\x04")||!hash_equals($release['sha256'],hash('sha256',$zip)))return $error;
    }else $zip=$release['zip'];
    $path=wp_tempnam(BASE.'.zip');
    if(!$path)return $error;
    if(file_put_contents($path,$zip,LOCK_EX)!==strlen($zip)){
        wp_delete_file($path);
        return $error;
    }
    return $path;
}
add_filter('upgrader_pre_download',__NAMESPACE__.'\\sb_download',99,4);
function sb_update_settings(){
    sb_require(!is_multisite()&&current_user_can('update_plugins')&&current_user_can('install_plugins')&&wp_is_file_mod_allowed('smartbeaver'));
    check_admin_referer('smartbeaver_ps_manage_updates_');
    $mode=filter_var(wp_unslash($_POST['source']??''),FILTER_VALIDATE_REGEXP,[
        'options'=>['regexp'=>'/^(github|https|file|clear)$/D'],
    ]);
    sb_require(is_string($mode));
    $url='';
    $raw='';
    if($mode==='github'){
        $manifest=sb_github_get(SB_MANIFEST,SB_MANIFEST_LIMIT,8);
        sb_require(sb_manifest($manifest),'GitHub nicht erreichbar oder Signatur ungültig.','GitHub unavailable or invalid signature.');
        update_option('smartbeaver_ps_github_manifest',$manifest,false);
        sb_require(get_option('smartbeaver_ps_github_manifest')===$manifest);
    }elseif($mode==='https'){
        sb_require(isset($_POST['feed'])&&is_string($_POST['feed']));
        $url=esc_url_raw(wp_unslash($_POST['feed']),['https']);
        $raw=sb_fetch_release($url);
        sb_require($raw!==false,'Quelle nicht erreichbar oder Signatur ungültig.','Source unavailable or signature invalid.');
    }elseif($mode==='file'){
        $error=filter_var($_FILES['release']['error']??null,FILTER_VALIDATE_INT);
        $size=filter_var($_FILES['release']['size']??null,FILTER_VALIDATE_INT,[
            'options'=>['min_range'=>1,'max_range'=>SB_MAX_RELEASE],
        ]);
        $path=filter_var($_FILES['release']['tmp_name']??'',FILTER_CALLBACK,[
            'options'=>static fn($tmp)=>is_string($tmp)&&is_uploaded_file($tmp)?$tmp:false,
        ]);
        sb_require($error===UPLOAD_ERR_OK&&is_int($size)&&is_string($path)&&filesize($path)===$size);
        $raw=file_get_contents($path,false,null,0,SB_MAX_RELEASE+1);
        sb_require(is_string($raw)&&strlen($raw)===$size);
        $release=sb_release($raw);
        sb_require($release&&version_compare($release['version'],sb_version(),'>'),'Ein neueres, signiertes Paket dieser Ausgabe ist erforderlich.','Select a newer signed release for this edition.');
    }else sb_require($mode==='clear');
    if($mode!=='github')delete_option('smartbeaver_ps_github_manifest');
    update_option('smartbeaver_ps_feed',$url,false);
    if($raw)update_option('smartbeaver_ps_package',$raw,false);
    else delete_option('smartbeaver_ps_package');
    sb_require(get_option('smartbeaver_ps_feed','')===$url&&get_option('smartbeaver_ps_package','')===$raw);
    update_option('smartbeaver_ps_update_source',$mode,false);
    sb_require(sb_update_source()===$mode);
    if($mode==='clear')delete_option('smartbeaver_ps_last_check');
    else update_option('smartbeaver_ps_last_check',['ok'=>true,'time'=>time()],false);
    delete_site_transient('update_plugins');
}
// WordPress uses this response for the existing "View details" iframe.
function sb_plugin_information($result,$action,$args){
    if($action!=='plugin_information'||($args->slug??'')!==BASE)return $result;
    $link=static fn($tab,$text)=>'<a href="'.esc_url(admin_url('admin.php?page=smartbeaver-studio#'.$tab)).'">'.esc_html($text).'</a>';
    $intro=sb_i('Mit SmartBeaver stellst du aus Bildern der WordPress-Mediathek ein Fotografie-Portfolio zusammen. Die Startseite zeigt deine Auswahl. Eine Serie öffnet die zugehörige Galerie mit Titel und Text.','SmartBeaver turns photos from the WordPress Media Library into a portfolio. Choose a selection for the homepage and give each series its own gallery, title and introduction.',__('SmartBeaver turns photos from the WordPress Media Library into a portfolio. Choose a selection for the homepage and give each series its own gallery, title and introduction.','smartbeaver'));
    $features=[
        ['photos',sb_i('Portfolio','Portfolio',__('Portfolio','smartbeaver')),sb_i('Fotos auswählen, sortieren und den Bildausschnitt für unterschiedliche Geräte prüfen.','Select and arrange photos, then check how they are cropped on different devices.',__('Select and arrange photos, then check how they are cropped on different devices.','smartbeaver'))],
        ['grid',sb_i('Gestaltung','Design',__('Design','smartbeaver')),sb_i('Leuchttisch, Wäscheleine oder Exhibition für die Startseite ausprobieren. Serien als Masonry oder Raster zeigen. Schriften, Abstände und Übergänge anpassen.','Try a light table, clothesline or exhibition on the homepage. Display series in masonry or grid layouts. Adjust type, spacing and transitions.',__('Try a light table, clothesline or exhibition on the homepage. Display series in masonry or grid layouts. Adjust type, spacing and transitions.','smartbeaver'))],
        ['setup',sb_i('Website','Website',__('Website','smartbeaver')),sb_i('Eine leere Portfolio-Seite anlegen, Seiten zuordnen, das Menü ordnen und das Impressum in der Fußzeile verlinken.','Create a blank portfolio page, assign pages, arrange the menu and link a legal notice in the footer.',__('Create a blank portfolio page, assign pages, arrange the menu and link a legal notice in the footer.','smartbeaver'))],
        ['updates',sb_i('System','System',__('System','smartbeaver')),sb_i('Den Verlauf und die Suche nach signierten GitHub-Updates prüfen.','Review changes and check for signed GitHub updates.',__('Review changes and check for signed GitHub updates.','smartbeaver'))]
    ];
    $description='<p>'.esc_html($intro).'</p><h3>'.sb_i('Wo finde ich was?','Where do I start?',__('Where do I start?','smartbeaver')).'</h3><ul>';
    foreach($features as [$tab,$title,$text]){
        $label=current_user_can('manage_options')?$link($tab,$title):esc_html($title);
        $description.='<li><strong>'.$label.'</strong> · '.esc_html($text).'</li>';
    }
    $description.='</ul>';
    $setup=sb_i('Öffne „Einrichtung“, um einen leeren Portfolio-Entwurf anzulegen oder eine vorhandene Seite zuzuordnen. Wähle die öffentliche Startseite unter „WordPress → Lesen“.','Open Setup to create a blank portfolio draft or assign an existing page. Choose the public homepage in WordPress → Reading.',__('Open Setup to create a blank portfolio draft or assign an existing page. Choose the public homepage in WordPress → Reading.','smartbeaver'));
    $steps=[
        $setup,
        sb_i('Unter „Portfolio → Serien“ eine Serie öffnen oder als Entwurf anlegen. Titel und Text kannst du im Seiteneditor bearbeiten.','Under Portfolio → Series, open a series or create a draft. Edit its title and text in the page editor.',__('Under Portfolio → Series, open a series or create a draft. Edit its title and text in the page editor.','smartbeaver')),
        sb_i('Bei „Galerien & Reihenfolge“ in der gewünschten Serie „Fotos hinzufügen“ öffnen. Mehrere Bilder anklicken, die Auswahl übernehmen und die Fotos in die gewünschte Reihenfolge ziehen.','In Galleries & order, choose Add photos in the series you want. Click several images, add the selection and drag the photos into order.',__('In Galleries & order, choose Add photos in the series you want. Click several images, add the selection and drag the photos into order.','smartbeaver')),
        sb_i('Über „Startseite“ einzelne Fotos zusätzlich dort zeigen. In der Live-Vorschau prüfen, dann die Auswahl speichern. Einen neuen Entwurf separat veröffentlichen.','Use Homepage to feature individual photos there too. Check the live preview, then save your selection. Publish a new draft separately.',__('Use Homepage to feature individual photos there too. Check the live preview, then save your selection. Publish a new draft separately.','smartbeaver'))
    ];
    $guide='<h3>'.sb_i('Die erste Serie','Your first series',__('Your first series','smartbeaver')).'</h3><ol>';
    foreach($steps as $step)$guide.='<li>'.esc_html($step).'</li>';
    $guide.='</ol><p>'.sb_i('Du kannst mit Twenty Twenty-Five oder einem klassischen Theme starten. SmartBeaver verwendet sein Layout nur für die zugeordneten Seiten und Serien.','Start with Twenty Twenty-Five or a classic theme. SmartBeaver uses its layout only for assigned pages and series.',__('Start with Twenty Twenty-Five or a classic theme. SmartBeaver uses its layout only for assigned pages and series.','smartbeaver')).'</p>';
    $questions=[
        [sb_i('Wie erhalte ich Updates?','How do I get updates?',__('How do I get updates?','smartbeaver')),sb_i('Unter „System → Updates“ findest du die letzten zehn stabilen GitHub-Versionen. Dort kannst du eine frühere Version installieren und die Updatequelle ändern oder abschalten. Automatische Updates aktivierst du in der Pluginliste.','System → Updates lists the last ten stable GitHub releases. You can install an earlier version and change or disable the update source there. Enable automatic updates on the Plugins screen.',__('System → Updates lists the last ten stable GitHub releases. You can install an earlier version and change or disable the update source there. Enable automatic updates on the Plugins screen.','smartbeaver'))],
        [sb_i('Brauche ich GeneratePress oder GenerateBlocks?','Do I need GeneratePress or GenerateBlocks?',__('Do I need GeneratePress or GenerateBlocks?','smartbeaver')),sb_i('Nein. Beide Integrationen sind optional. Mit GeneratePress kannst du die Schriften websiteweit synchronisieren. Das Forms-Modul von GenerateBlocks Pro ergänzt die Formularverwaltung. Für einen E-Mail-Link genügt die Einrichtung.','No. Both integrations are optional. GeneratePress offers site-wide font sync. The Forms module in GenerateBlocks Pro adds form management. For a public email link, use Setup.',__('No. Both integrations are optional. GeneratePress offers site-wide font sync. The Forms module in GenerateBlocks Pro adds form management. For a public email link, use Setup.','smartbeaver'))],
        [sb_i('Wann sind meine Änderungen sichtbar?','When do changes go live?',__('When do changes go live?','smartbeaver')),sb_i('Viele Einstellungen werden beim Reiterwechsel gespeichert. Auf veröffentlichten Seiten sind gespeicherte Änderungen direkt sichtbar. WordPress-Menüs speicherst du im Menüeditor. Die Standardnavigation bestätigst du mit „Navigation speichern“. Für Entwürfe bleibt eine eigene Veröffentlichung nötig.','Many settings save when you switch tabs. Saved changes appear immediately on published pages. Save WordPress menus in the menu editor. Use Save navigation for the default navigation. Drafts still need to be published separately.',__('Many settings save when you switch tabs. Saved changes appear immediately on published pages. Save WordPress menus in the menu editor. Use Save navigation for the default navigation. Drafts still need to be published separately.','smartbeaver'))],
        [sb_i('Bleibt das Originalfoto erhalten?','Does cropping change the original?',__('Does cropping change the original?','smartbeaver')),sb_i('Ja. „Ausschnitt“ legt den Schwerpunkt für zugeschnittene Ansichten fest. Die Originaldatei bleibt unverändert. Entfernst du ein Foto aus der Galerie, bleibt es in der Mediathek.','Crop sets the focal point for cropped views. The original file stays intact. Removing a photo from a gallery keeps it in the Media Library.',__('Crop sets the focal point for cropped views. The original file stays intact. Removing a photo from a gallery keeps it in the Media Library.','smartbeaver'))],
        [sb_i('Was ändert ein neuer Menüname?','What does renaming a menu item change?',__('What does renaming a menu item change?','smartbeaver')),sb_i('Im WordPress-Menüeditor änderst du die Beschriftung. In der Standardnavigation prüfst du Seite, Pfad und Menüeinträge vor dem Speichern. Eine gleichlautende einfache Hauptüberschrift folgt dem Titel. Die Adresse bleibt gleich. Ein Beitrag wird nur mitgeändert, wenn du ihn auswählst.','The WordPress menu editor changes the label. For the default navigation, check the page, path and menu entries before saving. A matching plain heading follows the title. The address stays the same. A post is only renamed when you select it.',__('The WordPress menu editor changes the label. For the default navigation, check the page, path and menu entries before saving. A matching plain heading follows the title. The address stays the same. A post is only renamed when you select it.','smartbeaver'))],
        [sb_i('Wo bearbeite ich ein Formular?','Where can I edit a form?',__('Where can I edit a form?','smartbeaver')),sb_i('Im Seiten- oder Beitragseditor verschiebst du den Formularblock. Felder und Empfänger änderst du am Formular selbst. Das wirkt sich auf alle Einbindungen dieses Formulars aus.','Move the form block in the page or post editor. Edit fields and recipients on the form itself. Those changes apply everywhere that form is used.',__('Move the form block in the page or post editor. Edit fields and recipients on the form itself. Those changes apply everywhere that form is used.','smartbeaver'))]
    ];
    $faq='';
    foreach($questions as [$q,$a])$faq.='<h3>'.esc_html($q).'</h3><p>'.esc_html($a).'</p>';
    $notes=[
        '2.3.9'=>sb_i('Wenn FlyingPress nur das große Original umwandelt, erkennen Bildeditor und Gesundheitscheck das Format der skalierten Hauptdatei. SmartBeaver berichtigt widersprüchliche Angaben und kann den Zuschnitt bei unverändertem Motiv fortsetzen.','If FlyingPress converts only the full-size original, the editor and health check recognize the scaled main file’s format. SmartBeaver corrects conflicting labels and can resume a crop after verifying the source.',__('If FlyingPress converts only the full-size original, the editor and health check recognize the scaled main file’s format. SmartBeaver corrects conflicting labels and can resume a crop after verifying the source.','smartbeaver')),
        '2.3.8'=>sb_i('Der Bildeditor erkennt parallele Umwandlungen und setzt die Bearbeitung bei eindeutiger Zuordnung fort. FlyingPress, Imagify, EWWW, Smush und ShortPixel erhalten gezielte Ausnahmen. Der Gesundheitscheck kann veraltete Dateitypen berichtigen. Der Original-Link aktualisiert sich sofort.','The editor checks for concurrent conversions and resumes verified edits. SmartBeaver requests per-image exclusions in FlyingPress, Imagify, EWWW, Smush and ShortPixel. The health check can correct outdated file types. The original image link updates immediately.',__('The editor checks for concurrent conversions and resumes verified edits. SmartBeaver requests per-image exclusions in FlyingPress, Imagify, EWWW, Smush and ShortPixel. The health check can correct outdated file types. The original image link updates immediately.','smartbeaver')),
        '2.3.7'=>sb_i('Bilder in der Mediathek zuschneiden und durch WebP oder AVIF ersetzen. Die WebP-Werkzeuge unterstützen jetzt auch PNG. Der Gesundheitscheck kann Bildgrößen wieder zuordnen und fehlende Vorschauen ergänzen. Der feste Datenschutzlink erscheint standardmäßig nur auf Portfolioseiten. Unter Einrichtung → Rechtliche Links kannst du ihn ausblenden oder überall anzeigen.','Crop images in Edit Media and replace them with WebP or AVIF. WebP tools now accept PNG images. The health check can reconnect existing previews and create missing image sizes. The fixed privacy link now defaults to portfolio pages only. Use Setup → Legal links to hide it or show it across the site.',__('Crop images in Edit Media and replace them with WebP or AVIF. WebP tools now accept PNG images. The health check can reconnect existing previews and create missing image sizes. The fixed privacy link now defaults to portfolio pages only. Use Setup → Legal links to hide it or show it across the site.','smartbeaver')),
        '2.3.6'=>sb_i('Nach einem Versionswechsel leert SmartBeaver gezielt den Seiten-Cache für erkannte Galerien und Portfolioseiten. Der Gesundheitscheck kann die Lightboxen ohne Anmeldung öffnen und die Bildanzeige und Tastatursteuerung testen.','After a version change SmartBeaver targets cached gallery and portfolio pages. The website check can now open lightboxes without signing in and test image display and keyboard controls.',__('After a version change SmartBeaver targets cached gallery and portfolio pages. The website check can now open lightboxes without signing in and test image display and keyboard controls.','smartbeaver')),
        '2.3.5'=>sb_i('Der Gesundheitscheck erkennt fehlende Cache-Ausnahmen für übernommene Lightboxen. Unter „Lightbox und Cache“ kannst du sie ergänzen und die letzte Änderung zurücknehmen. Auf Wunsch speichert SmartBeaver fehlende Regeln bei jeder deiner Website-Prüfungen.','The website check finds missing cache exclusions for migrated lightboxes. Under “Lightbox and cache” you can add missing rules or undo the last change. You can also enable automatic saving for future checks.',__('The website check finds missing cache exclusions for migrated lightboxes. Under “Lightbox and cache” you can add missing rules or undo the last change. You can also enable automatic saving for future checks.','smartbeaver')),
        '2.3.4'=>sb_i('In übernommenen FileBird-Lightboxen funktionieren die Pfeiltasten und Esc schon beim Öffnen. Tab bleibt in der Lightbox. Beim Schließen kehrt der Fokus zum Bild zurück. Eine erneute Übernahme ist nicht nötig.','Migrated FileBird lightboxes accept arrow keys and Escape while opening. Tab stays in the lightbox and closing returns focus to the photo. No new migration is needed.',__('Migrated FileBird lightboxes accept arrow keys and Escape while opening. Tab stays in the lightbox and closing returns focus to the photo. No new migration is needed.','smartbeaver')),
        '2.3.3'=>sb_i('FileBird-Galerien mit Lightbox und Links zur Mediendatei können jetzt übernommen werden. Prüfe sie unter Werkzeuge → SmartBeaver · Migration erneut. Bereits übernommene Beiträge bleiben unverändert.','FileBird galleries with a lightbox and media file links can now be migrated. Run Tools → SmartBeaver · Migration again. Previously migrated posts stay unchanged.',__('FileBird galleries with a lightbox and media file links can now be migrated. Run Tools → SmartBeaver · Migration again. Previously migrated posts stay unchanged.','smartbeaver')),
        '2.3.2'=>sb_i('Unter Werkzeuge → SmartBeaver · Migration kannst du FileBird-Galerien in bestehenden Beiträgen und Seiten prüfen, sichern und gesammelt übernehmen. Lass FileBird bis zur Abschlussprüfung aktiv.','Use Tools → SmartBeaver · Migration to check, back up and migrate FileBird galleries in existing posts and pages. Keep FileBird active until the final review.',__('Use Tools → SmartBeaver · Migration to check, back up and migrate FileBird galleries in existing posts and pages. Keep FileBird active until the final review.','smartbeaver')),
        '2.3.1'=>sb_i('Die Versionsnummer steht jetzt im Namen der CSS- und JavaScript-Dateien. Damit laden Studio, Editor und Website auch bei einem CDN ohne Versionsparameter die passenden Dateien. Lade offene Tabs nach dem Update neu.','CSS and JavaScript filenames now include the release version. The Studio, editor and website load the right files even when a CDN ignores query parameters. Reload open tabs after updating.',__('CSS and JavaScript filenames now include the release version. The Studio, editor and website load the right files even when a CDN ignores query parameters. Reload open tabs after updating.','smartbeaver')),
        '2.3.0'=>sb_i('Die einfache Ansicht führt zu den wichtigsten Aufgaben. Der Website-Check speichert den Fortschritt auf dem Server, prüft Bildverweise und Dubletten und bietet überprüfbare Reparaturen mit Wiederherstellung an.','Simple view offers task shortcuts. The site check saves progress on the server, identifies broken references and duplicate images, and lets you review and restore repairs.',__('Simple view offers task shortcuts. The site check saves progress on the server, identifies broken references and duplicate images, and lets you review and restore repairs.','smartbeaver')),
        '2.2.0'=>sb_i('Der Gesundheitscheck findet Medienfehler und fehlende mobile Vorschauen. Prüfe empfohlene Reparaturen, setze unterbrochene Läufe fort und stelle neu gesicherte Umwandlungen wieder her.','The health check identifies media issues and missing mobile previews. Review suggested repairs, resume interrupted runs and restore new backed-up conversions.',__('The health check identifies media issues and missing mobile previews. Review suggested repairs, resume interrupted runs and restore new backed-up conversions.','smartbeaver')),
        '2.1.12'=>sb_i('Masonry vermeidet beim Wechsel aus anderen Layouts zusätzliche Bildabrufe. Auf hochauflösenden Displays stehen weiterhin größere Dateien zur Verfügung.','Masonry avoids extra image downloads after other layouts. Larger images remain available for high-density displays.',__('Masonry avoids extra image downloads after other layouts. Larger images remain available for high-density displays.','smartbeaver')),
        '2.1.11'=>sb_i('Clean Up berücksichtigt die Spaltenbreite schon beim Laden. Verdeckte Bilderpaare und Galerien laden erst bei Bedarf.','Clean Up accounts for column widths from the first request. Hidden pairs and galleries load on demand.',__('Clean Up accounts for column widths from the first request. Hidden pairs and galleries load on demand.','smartbeaver')),
        '2.1.10'=>sb_i('Wähle ein oder zwei Vollbildlayouts für die Startseite und tausche ihre Reihenfolge. Menüeinträge unterstützen eigene Icons aus der Mediathek und den Import von ICO-Dateien als PNG.','Choose one or two fullscreen layouts for the homepage and swap their order. Menu items now support your own icons from the Media Library and ICO imports as PNG.',__('Choose one or two fullscreen layouts for the homepage and swap their order. Menu items now support your own icons from the Media Library and ICO imports as PNG.','smartbeaver')),
        '2.1.9'=>sb_i('Serien können mit nur einem Vollbildlayout angezeigt werden. Wähle dafür unter „Sekundär“ die Option „Kein zweites Layout“.','Series can now use a single full-screen layout. Choose “No second layout” under Secondary to remove the switch.',__('Series can now use a single full-screen layout. Choose “No second layout” under Secondary to remove the switch.','smartbeaver')),
        '2.1.8'=>sb_i('Menüpunkte auf Wunsch nur als Symbol oder Bild anzeigen und die Größe einzeln einstellen. Für jede Serie zwei Vollbildlayouts wählen und ihre Reihenfolge tauschen.','Show just an icon or image for any menu item and adjust its size. Choose two full-screen layouts for each series and swap their order.',__('Show just an icon or image for any menu item and adjust its size. Choose two full-screen layouts for each series and swap their order.','smartbeaver')),
        '2.1.7'=>sb_i('Fotos aus Dateien, Ordnern oder der Mediathek auf mehrere Serien verteilen und vor dem Speichern prüfen. Menüpunkte mit Symbolen und Bildern ergänzen. Das transparente Menü passt die Schriftfarbe pro Eintrag an. Leuchttisch und Clean Up wechseln in beide Richtungen mit Animation.','Distribute photos from files, folders or the Media Library across series and review before saving. Add icons and images to menu items. Transparent menus adapt the text color of each item. Light table and Clean Up animate in both directions.',__('Distribute photos from files, folders or the Media Library across series and review before saving. Add icons and images to menu items. Transparent menus adapt the text color of each item. Light table and Clean Up animate in both directions.','smartbeaver')),
        '2.1.6'=>sb_i('Galerien durchsuchen, Fotos gemeinsam sortieren, kopieren oder verschieben und den letzten Schritt zurücknehmen. Der Leuchttisch übernimmt beim Wechsel aus Clean Up die Positionen der Fotos.','Search galleries, sort, copy or move groups of photos and undo the last step. The light table now animates from the photo positions in Clean Up.',__('Search galleries, sort, copy or move groups of photos and undo the last step. The light table now animates from the photo positions in Clean Up.','smartbeaver')),
        '2.1.5'=>sb_i('Bilderpaare mit Vorschau, Größenreglern und Wechsel zu Clean Up. Neues Dashboard mit Direktzugriffen, Serienübersicht und klarer Galerie-Check. Farben, Lesbarkeit, Symbole und Übergänge sind einfacher einzustellen. Impressum und Datenschutz übernehmen den Menüstil. Der Biber mit Schraubenzieher öffnet die Einstellungen.','Picture pairs gain a preview, sizing controls and a transition to Clean Up. Dashboard shortcuts, a clearer series overview and gallery check. Easier controls for colors, readability, icons and transitions. Legal links match the menu. The beaver with a screwdriver opens settings.',__('Picture pairs gain a preview, sizing controls and a transition to Clean Up. Dashboard shortcuts, a clearer series overview and gallery check. Easier controls for colors, readability, icons and transitions. Legal links match the menu. The beaver with a screwdriver opens settings.','smartbeaver')),
        '2.1.4'=>sb_i('Bilderpaare verwenden dieselbe Kopfzeile wie die übrigen Seiten. Bei verbundenen Menüs bleibt die gewählte Deckkraft beim Öffnen erhalten.','Picture pairs use the same header as other pages. Joined menus keep the selected opacity when opened.',__('Picture pairs use the same header as other pages. Joined menus keep the selected opacity when opened.','smartbeaver')),
        '2.1.3'=>sb_i('Der Mattglas-Effekt hinter Impressum und Datenschutz bleibt auch bei frei platzierten Fußzeilen auf die Links begrenzt.','The frosted background stays behind the legal and privacy links even when the page repositions the footer.',__('The frosted background stays behind the legal and privacy links even when the page repositions the footer.','smartbeaver')),
        '2.1.2'=>sb_i('Bei Bilderpaaren stehen Impressum und Datenschutz unter den Bedienelementen. Auf schmalen Bildschirmen bleibt das Menü auch mit WordPress-Werkzeugleiste erreichbar.','Legal and privacy links now sit below the picture pair controls. The menu stays accessible on small screens with the WordPress toolbar enabled.',__('Legal and privacy links now sit below the picture pair controls. The menu stays accessible on small screens with the WordPress toolbar enabled.','smartbeaver')),
        '2.1.1'=>sb_i('Im Menüeditor kannst du am Eintrag der Startseite alle fehlenden Vollbild-Demos auf einmal ergänzen.','In the menu editor, select the homepage to add all missing fullscreen demos at once.',__('In the menu editor, select the homepage to add all missing fullscreen demos at once.','smartbeaver')),
        '2.1.0'=>sb_i('Bilderpaare zusammenstellen, benennen und sortieren. Der Block „SmartBeaver · Vollbildlayout“ bringt alle sechs Ansichten auf Seiten und in Beiträge. Untermenüs lassen sich abrunden oder mit dem Hauptmenü verbinden. Die Website-Sprache kann WordPress folgen.','Choose, name and arrange picture pairs. The SmartBeaver · Fullscreen layout block brings all six views to pages and posts. Round the corners of submenus or join them to the main menu. Site language can now follow WordPress.',__('Choose, name and arrange picture pairs. The SmartBeaver · Fullscreen layout block brings all six views to pages and posts. Round the corners of submenus or join them to the main menu. Site language can now follow WordPress.','smartbeaver')),
        '2.0.59'=>sb_i('Beim Wechsel zum versetzten Clean-Up-Raster gleiten die Fotos auch dann bis an ihren Platz, wenn eine Scrollleiste erscheint.','Photos now finish moving into the Clean Up masonry layout even when a scrollbar appears.',__('Photos now finish moving into the Clean Up masonry layout even when a scrollbar appears.','smartbeaver')),
        '2.0.58'=>sb_i('Beim Wechsel von Clean Up zum Leuchttisch gleiten die Fotos aus dem Raster an ihren Platz. Die Einstellung für reduzierte Bewegung wird berücksichtigt.','When you switch from Clean Up to the light table, photos glide from the grid into place. The transition respects your reduced motion setting.',__('When you switch from Clean Up to the light table, photos glide from the grid into place. The transition respects your reduced motion setting.','smartbeaver')),
        '2.0.57'=>sb_i('Unter „Navigation“ kannst du WordPress-Menüs als Baum bearbeiten. Unter „Updates“ kannst du eine der letzten zehn stabilen GitHub-Versionen auswählen und installieren.','Edit WordPress menus as a tree under Navigation. Select and install one of the last ten stable GitHub releases under Updates.',__('Edit WordPress menus as a tree under Navigation. Select and install one of the last ten stable GitHub releases under Updates.','smartbeaver')),
        '2.0.56'=>sb_i('Farbige Logos behalten in allen Startseiten-Layouts ihre Originalfarben. Die optionale Invertierung gilt für rein schwarze oder rein weiße Logos auf transparentem Grund.','Color logos retain their original colors in all homepage layouts. Optional inversion applies to pure black or pure white logos on a transparent background.',__('Color logos retain their original colors in all homepage layouts. Optional inversion applies to pure black or pure white logos on a transparent background.','smartbeaver')),
        '2.0.55'=>sb_i('Startseitengalerie über die gesamte Fensterbreite und gemeinsamer WordPress-Menüeditor unter Website → Navigation.','Full-width homepage gallery and shared WordPress menu editor under Website → Navigation.',__('Full-width homepage gallery and shared WordPress menu editor under Website → Navigation.','smartbeaver')),
        '2.0.39'=>sb_i('Öffentliche Portfolio-Seiten laden mit weniger Aufwand für die Template-Suche. Kleine WebP-Varianten des Logos verkürzen den Download im Header.','Public portfolio pages do less template lookup work. Responsive WebP logo variants reduce header downloads.',__('Public portfolio pages do less template lookup work. Responsive WebP logo variants reduce header downloads.','smartbeaver')),
        '1.18.0'=>sb_i('Schnellstart für leere Websites mit 12 Beispielbildern, drei Beiträgen, News, About, Kontaktformular und Musterimpressum. Im Ausschnitt-Dialog direkt weiterblättern und Fotos zur Startseite hinzufügen.','Starter portfolio for empty sites with 12 sample images, three posts, News, About, contact form and placeholder legal notice. Save and step through crops or add photos to the homepage.',__('Starter portfolio for empty sites with 12 sample images, three posts, News, About, contact form and placeholder legal notice. Save and step through crops or add photos to the homepage.','smartbeaver')),
        '1.17.3'=>sb_i('Direktlinks am Biber-Symbol, schnellere WebP-Umwandlung und einzeln löschbare JPEG-Sicherungen. Einträge im Papierkorb bleiben ausgeblendet.','Toolbar shortcuts, faster WebP conversion and individual JPEG backup deletion. Studio hides trashed content.',__('Toolbar shortcuts, faster WebP conversion and individual JPEG backup deletion. Studio hides trashed content.','smartbeaver')),
        '1.17.2'=>sb_i('Das Biber-Symbol oben in der WordPress-Werkzeugleiste öffnet SmartBeaver direkt.','Click the beaver icon in the WordPress toolbar to open SmartBeaver.',__('Click the beaver icon in the WordPress toolbar to open SmartBeaver.','smartbeaver')),
        '1.17.1'=>sb_i('Signierte GitHub-Releases erscheinen in der WordPress-Pluginliste. Automatische Installation ist optional.','Signed GitHub releases appear on the WordPress Plugins screen. Automatic installation is optional.',__('Signed GitHub releases appear on the WordPress Plugins screen. Automatic installation is optional.','smartbeaver')),
        '1.17.0'=>sb_i('Leere Portfolio-Seite anlegen, Impressum verlinken und mit Twenty Twenty-Five ohne Zusatzplugins starten.','Create a blank portfolio page, link a legal notice and start with Twenty Twenty-Five without additional plugins.',__('Create a blank portfolio page, link a legal notice and start with Twenty Twenty-Five without additional plugins.','smartbeaver')),
        '1.16.1'=>sb_i('Einspaltige Seriengalerien können an Überschrift und Menü ausgerichtet werden.','Single-column series galleries can align with the heading and menu.',__('Single-column series galleries can align with the heading and menu.','smartbeaver')),
        '1.16.0'=>sb_i('Im Vollbild mit Mausrad oder Wischen blättern und vom Startseitenfoto zur Serie oder zum Beitrag wechseln. Neue Serien starten als Beitragsentwurf. Unter System kannst du Seiten und Beiträge umwandeln.','Scroll or swipe through full-screen photos and open related series or posts from the homepage. New series start as draft posts. Convert pages and posts under System.',__('Scroll or swipe through full-screen photos and open related series or posts from the homepage. New series start as draft posts. Convert pages and posts under System.','smartbeaver')),
        '1.15.0'=>sb_i('Galerien und Bildprüfungen benötigen weniger Arbeit pro Foto. Das Studio lädt die Schriftauswahl bei Bedarf und nutzt Vorschauen mehrfach.','Galleries and media checks do less work per photo. Studio reuses thumbnails and builds font suggestions on demand.',__('Galleries and media checks do less work per photo. Studio reuses thumbnails and builds font suggestions on demand.','smartbeaver')),
        '1.14.1'=>sb_i('Der freie Leuchttisch behält beim Verkleinern oder Vergrößern des Desktopfensters die Anordnung und den sichtbaren Bereich bei.','The free light table keeps its arrangement and horizontal position as you resize the desktop window.',__('The free light table keeps its arrangement and horizontal position as you resize the desktop window.','smartbeaver')),
        '1.14.0'=>sb_i('Auf dem Handy und iPad im Hochformat wechselt der Schalter unten rechts zwischen Leuchttisch und Einzelbildern.','Switch between the light table and a single column at the bottom right on phones and portrait iPads.',__('Switch between the light table and a single column at the bottom right on phones and portrait iPads.','smartbeaver')),
        '1.13.1'=>sb_i('Die Vorschau zeigt bei einer vorhandenen Menübeschriftung den bisherigen Seitentitel und den neuen Namen.','When a menu already has a custom label, the preview shows the previous page title and the new name.',__('When a menu already has a custom label, the preview shows the previous page title and the new name.','smartbeaver')),
        '1.13.0'=>sb_i('Mehrere Fotos per Klick auswählen, verknüpfte Titel vor dem Umbenennen prüfen und die Anleitung direkt in der Pluginliste öffnen.','Select multiple photos with simple clicks, review linked titles before renaming and open this guide from the Plugins screen.',__('Select multiple photos with simple clicks, review linked titles before renaming and open this guide from the Plugins screen.','smartbeaver')),
        '1.12.0'=>sb_i('Vertikaler Leuchttisch mit eigenen Einstellungen für Handy und iPad im Hochformat.','Vertical light tables with separate settings for phones and portrait iPads.',__('Vertical light tables with separate settings for phones and portrait iPads.','smartbeaver')),
        '1.11.1'=>sb_i('Vorschau der Bildausschnitte pro Gerät und getrennte Fotoauswahl für Serie und Startseite.','Device-specific crop previews and separate photo selections for series and the homepage.',__('Device-specific crop previews and separate photo selections for series and the homepage.','smartbeaver'))
    ];
    $changes='';
    foreach($notes as $version=>$note)$changes.='<h3>'.esc_html($version).'</h3><p>'.esc_html($note).'</p>';
    return (object)['name'=>'SmartBeaver','slug'=>BASE,'version'=>sb_version(),'requires_php'=>'8.0',
        'short_description'=>$intro,'sections'=>['description'=>$description,'installation'=>$guide,'faq'=>$faq,'changelog'=>$changes]];
}
add_filter('plugins_api',__NAMESPACE__.'\\sb_plugin_information',10,3);

if(is_admin())require_once __DIR__.'/release-history.php';

function sb_updates_panel(){
    echo '<h2>SmartBeaver '.esc_html(sb_version()).' · '.esc_html(sb_i('Installiert','Installed',__('Installed','smartbeaver'))).'</h2>';
    if(!sb_can_install_release()){
        echo '<p>'.esc_html(sb_i('Benötigt eine Einzelinstallation, OpenSSL und Rechte zum Installieren und Aktualisieren.','Requires a single site, OpenSSL and permissions to install and update plugins.',__('Requires a single site, OpenSSL and permissions to install and update plugins.','smartbeaver'))).'</p>';
        sb_release_panel(false);
        return;
    }
    $auto=in_array(SB_PLUGIN,(array)get_site_option('auto_update_plugins',[]),true);
    $source=sb_update_source();
    $labels=['github'=>'GitHub','https'=>sb_i('HTTPS-Quelle','HTTPS feed',__('HTTPS feed','smartbeaver')),'file'=>sb_i('Lokales Paket','Local package',__('Local package','smartbeaver')),'clear'=>sb_i('Aus','Off',__('Off','smartbeaver'))];
    $url=$source==='https'?get_option('smartbeaver_ps_feed',''):'';
    $last=get_option('smartbeaver_ps_last_check',[]);
    $release=sb_offer(sb_pending_release($source));
    echo '<p role="status">'.esc_html(sb_i('Quelle','Source',__('Source','smartbeaver'))).' · <strong>'.esc_html($labels[$source]).'</strong> · '.
        esc_html(sb_i('Automatische Installation','Automatic installation',__('Automatic installation','smartbeaver'))).' · '.($auto?esc_html(sb_i('an','on',__('on','smartbeaver'))):esc_html(sb_i('aus','off',__('off','smartbeaver')))).'</p>';
    if($last&&$source!=='clear'){
        $status=empty($last['ok'])?sb_i('Prüfung fehlgeschlagen','Check failed',__('Check failed','smartbeaver')):($release['package']?sb_i('Update verfügbar','Update available',__('Update available','smartbeaver')).' '.$release['version']:sb_i('Kein neueres Update','No newer update',__('No newer update','smartbeaver')));
        echo '<p>'.esc_html(wp_date('d.m.Y H:i',$last['time'])).' · '.esc_html($status).'</p>';
    }
    echo '<p>'.esc_html(sb_i('Die Suche über GitHub prüft bei der WordPress-Updatesuche eine signierte Versionsdatei. Erst bei der Installation lädt SmartBeaver das ZIP und prüft es. Automatische Updates aktivierst du in der Pluginliste.','The GitHub source checks a signed manifest during WordPress update checks. SmartBeaver downloads and verifies the ZIP at installation time. Enable auto-updates on the Plugins screen.',__('The GitHub source checks a signed manifest during WordPress update checks. SmartBeaver downloads and verifies the ZIP at installation time. Enable auto-updates on the Plugins screen.','smartbeaver'))).'</p>
    <p><a class="button" href="'.esc_url(admin_url('plugins.php?s=SmartBeaver')).'">'.esc_html(sb_i('Pluginliste öffnen','Open Plugins',__('Open Plugins','smartbeaver'))).'</a> <a href="'.esc_url(SB_RELEASES).'">'.esc_html(sb_i('Versionen auf GitHub','GitHub releases',__('GitHub releases','smartbeaver'))).'</a></p>';
    if($release['package']){
        $update=add_query_arg(['action'=>'upgrade-plugin','plugin'=>SB_PLUGIN],self_admin_url('update.php'));
        echo '<p><a class="button button-primary" href="'.esc_url(wp_nonce_url($update,'upgrade-plugin_'.SB_PLUGIN)).'">'.esc_html(sb_i('Jetzt aktualisieren','Update now',__('Update now','smartbeaver'))).'</a></p>';
    }
    sb_release_panel(true);
    echo '<h3>'.esc_html(sb_i('Updatequelle','Update source',__('Update source','smartbeaver'))).'</h3>';
    sb_manage_form('updates');
    echo '<button class="button" name="source" value="github">'.($source==='github'?esc_html(sb_i('GitHub jetzt prüfen','Check GitHub now',__('Check GitHub now','smartbeaver'))):esc_html(sb_i('GitHub prüfen und als Quelle verwenden','Check and use GitHub instead',__('Check and use GitHub instead','smartbeaver')))).'</button></form>';
    echo '<details><summary>'.esc_html(sb_i('Andere Quelle oder Updatesuche ausschalten','Other sources or disable update checks',__('Other sources or disable update checks','smartbeaver'))).'</summary>';
    sb_manage_form('updates');
    echo '<input type="url" name="feed" aria-label="HTTPS" placeholder="https://…" value="'.esc_attr($url).'" required><button class="button" name="source" value="https">'.esc_html(sb_i('HTTPS-Quelle prüfen und speichern','Check and save HTTPS feed',__('Check and save HTTPS feed','smartbeaver'))).'</button></form>';
    echo '<form method="post" class="sb-tools" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'">
        <input type="hidden" name="action" value="smartbeaver_ps_manage"><input type="hidden" name="op" value="updates">';
    wp_nonce_field('smartbeaver_ps_manage_updates_','_wpnonce',false);
    echo '<label>'.esc_html(sb_i('Signierte Datei','Signed file',__('Signed file','smartbeaver'))).' (.json) <input type="file" accept=".json" name="release" required></label>
        <button class="button" name="source" value="file">'.esc_html(sb_i('Als einzige Quelle verwenden','Use as sole source',__('Use as sole source','smartbeaver'))).'</button></form>';
    if($source!=='clear'){
        sb_manage_form('updates');
        echo '<button class="button-link" name="source" value="clear" data-confirm="'.esc_attr(sb_i('Updatequelle entfernen?','Clear update source?',__('Clear update source?','smartbeaver'))).'">'.esc_html(sb_i('Updatesuche ausschalten und vorgemerktes Update entfernen','Disable checks and clear pending update',__('Disable checks and clear pending update','smartbeaver'))).'</button></form>';
    }
    echo '</details>';
}

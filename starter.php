<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_starter_allowed(){
    foreach(['manage_options','edit_pages','publish_pages','edit_posts','publish_posts','upload_files','delete_pages','delete_posts'] as $cap){
        if(!current_user_can($cap))return false;
    }
    return true;
}

// The original WordPress welcome post, sample page and privacy draft can stay.
function sb_starter_empty(){
    $config=configuration();
    if($config['pages']||$config['imprint']||get_option('smartbeaver_ps_photos')||get_option('page_on_front')
        ||get_option('page_for_posts')||get_option('show_on_front')!=='posts')return false;
    // Check unpublished and unregistered statuses immediately before publishing.
    $rows=sb_storage()->starterCandidates();
    if($rows===null)return false;
    // Compare against WordPress's own translated install fixtures, never our UI strings.
    $core=get_translations_for_domain('default');
    foreach($rows as $item){
        $id=(int)$item->ID;
        if($item->post_type==='page' && $id===3 && $item->post_status==='draft'
            && $id===(int)get_option('wp_page_for_privacy_policy'))continue;
        if($item->post_status!=='publish')return false;
        if($id===1 && $item->post_type==='post' && in_array($item->post_title,['Hello world!',$core->translate('Hello world!'),'Hallo Welt!'],true)
            && in_array($item->post_name,['hello-world',$core->translate('hello-world'),'hallo-welt'],true))continue;
        if($id===2 && $item->post_type==='page' && in_array($item->post_title,['Sample Page',$core->translate('Sample Page'),'Beispiel-Seite'],true)
            && in_array($item->post_name,['sample-page',$core->translate('sample-page'),'beispiel-seite'],true))continue;
        return false;
    }
    return true;
}

function sb_starter_panel(){
    if(!sb_starter_allowed())return;
    if(!sb_starter_empty()){
        echo '<p>'.esc_html(sb_i('Das Beispielportfolio ist nur für leere Websites ohne eigene Seiten oder Beiträge verfügbar.','The sample portfolio is available only on an empty website without your own pages or posts.',__('The sample portfolio is available only on an empty website without your own pages or posts.','smartbeaver'))).'</p>';
        return;
    }
    ?>
    <form method="post" class="sb-starter" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_starter">
        <?php wp_nonce_field('smartbeaver_ps_starter'); ?>
        <div class="sb-starter-pics" aria-hidden="true">
            <?php foreach(range(1,12) as $n): ?>
                <img loading="lazy" alt="" src="<?php echo esc_url(plugins_url(sprintf('sample-%02d.webp',$n),__FILE__)); ?>">
            <?php endforeach; ?>
        </div>
        <div>
            <h3><?php echo esc_html(sb_i('Mit einem Beispielportfolio starten','Start with a sample portfolio',__('Start with a sample portfolio','smartbeaver'))); ?></h3>
            <p><?php echo esc_html(sb_i('Die neue Startseite zeigt 12 austauschbare Bilder. Im Menü findest du post1, post2 und post3 unter „Series“, außerdem About, News mit großen Bildern untereinander und Contact mit einem Formular.','Your new homepage shows 12 replaceable images. The menu includes post1, post2 and post3 under Series, plus About, a single-column News gallery and Contact with a form.',__('Your new homepage shows 12 replaceable images. The menu includes post1, post2 and post3 under Series, plus About, a single-column News gallery and Contact with a form.','smartbeaver'))); ?></p>
            <p><?php echo esc_html(sb_i('Nachrichten gehen an die WordPress-Administrationsadresse. Ersetze den Blindtext im verlinkten Impressum vor der Nutzung.','Messages go to the WordPress administration email address. Replace the placeholder text in the linked legal notice before use.',__('Messages go to the WordPress administration email address. Replace the placeholder text in the linked legal notice before use.','smartbeaver'))); ?></p>
            <label><input required type="checkbox" name="publish" value="yes" autocomplete="off">
                <?php echo esc_html(sb_i('5 Seiten und 3 Beiträge jetzt veröffentlichen und die Startseite festlegen.','Publish 5 pages and 3 posts now and set the homepage.',__('Publish 5 pages and 3 posts now and set the homepage.','smartbeaver'))); ?>
            </label>
            <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Beispielportfolio veröffentlichen','Publish sample portfolio',__('Publish sample portfolio','smartbeaver'))); ?></button>
        </div>
    </form>
    <?php
}

function sb_starter_images(){
    return sb_de()?[
        'Zwei Personen auf einem Weg im Abendlicht','Porträt am Washington Square','Krankenschwester mit Haube von hinten','Frau im Wasser am Lake George',
        'Nahaufnahme einer Phacelia','Hibiskusblüte','Botanische Blumenstudie','Hahnenfußblüten',
        'Ein Baum über dem Hafen von Porirua','Parthenon in Athen','Blumenwiese in Texas','Felsensiedlung im Mesa-Verde-Nationalpark',
    ]:[
        'Two people on a path in the evening light','Portrait in Washington Square','Nurse in a cap seen from behind','Woman splashing water at Lake George',
        'Close-up of a phacelia','Hibiscus flower','Botanical flower study','Northern buttercups',
        'Tree above Porirua Harbour','Parthenon in Athens','Wildflower meadow in Texas','Cliff Palace at Mesa Verde',
    ];
}

function sb_starter_import(&$media){
    require_once ABSPATH.'wp-admin/includes/image.php';
    foreach(sb_starter_images() as $index=>$alt){
        $name=sprintf('sample-%02d.webp',$index+1);
        $path=__DIR__.'/'.$name;
        if(!is_readable($path)||wp_get_image_mime($path)!=='image/webp')throw new \RuntimeException('media');
        $data=file_get_contents($path);
        if(!$data)throw new \RuntimeException('media');
        $upload=wp_upload_bits('smartbeaver-'.$name,null,$data);
        if($upload['error'])throw new \RuntimeException('media');
        $file=$upload['file'];
        $id=wp_insert_attachment([
            'post_mime_type'=>'image/webp','post_title'=>$alt,'post_status'=>'inherit',
        ],$file,0,true);
        if(!$id||is_wp_error($id)){
            wp_delete_file($file);
            throw new \RuntimeException('media');
        }
        $media[]=$id;
        update_post_meta($id,'_wp_attachment_image_alt',$alt);
        // Samples already have web dimensions. Avoid generating an entire theme's size set during setup.
        $sizes=static fn($all,$meta,$attachment)=>$attachment===$id?array_intersect_key($all,['thumbnail'=>1,'medium'=>1]):$all;
        $threshold=static fn($limit,$dimensions,$source,$attachment)=>$attachment===$id?false:$limit;
        add_filter(SmartBeaver_Integrations::IMAGE_SIZES,$sizes,PHP_INT_MAX,3);
        add_filter('big_image_size_threshold',$threshold,PHP_INT_MAX,4);
        try{
            $metadata=wp_generate_attachment_metadata($id,$file);
        }finally{
            remove_filter(SmartBeaver_Integrations::IMAGE_SIZES,$sizes,PHP_INT_MAX);
            remove_filter('big_image_size_threshold',$threshold,PHP_INT_MAX);
        }
        if(empty($metadata['width'])||empty($metadata['height']))throw new \RuntimeException('media');
        wp_update_attachment_metadata($id,$metadata);
        if(!wp_get_attachment_metadata($id)||!wp_attachment_is_image($id))throw new \RuntimeException('media');
    }
}

function sb_starter_content(){
    $heading=static fn($s)=>'<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">'.$s.'</h1><!-- /wp:heading -->';
    $paragraph=static fn($s)=>'<!-- wp:paragraph --><p>'.$s.'</p><!-- /wp:paragraph -->';
    $about=sb_de()?'Ich fotografiere Menschen, Pflanzen und Orte. Diese drei Serien zeigen, wie sich das Licht im Lauf eines Tages verändert.':
        'I photograph people, plants and places. These three series follow the changing light over the course of a day.';
    $contact=sb_de()?'Schreib mir, wenn du mehr über eine Serie erfahren oder ein gemeinsames Projekt besprechen möchtest.':
        'Get in touch about a series or tell me about a project you have in mind.';
    $notice=sb_de()?'Beispiel mit Blindtext. Bitte durch das eigene Impressum ersetzen.':'Sample text only. Replace this page with your own legal notice.';
    return [
        'home'=>['Portfolio',''],
        'about'=>['About',$heading('About').$paragraph($about)],
        'news'=>['News',''],
        'contact'=>['Contact',$heading('Contact').$paragraph($contact)],
        'imprint'=>['Impressum','<!-- wp:paragraph {"className":"sb-placeholder-notice"} --><p class="sb-placeholder-notice"><strong>'.$notice.'</strong></p><!-- /wp:paragraph -->'.
            $paragraph('Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec vitae tellus ac velit tincidunt tempus.').
            $paragraph('Praesent ac risus sit amet nibh condimentum viverra. Vivamus in purus at orci cursus sollicitudin.')],
        'post1'=>['post1',''],'post2'=>['post2',''],'post3'=>['post3',''],
    ];
}

function sb_starter_rollback_image($id){
    $file=sb_local_path(get_attached_file($id,true));
    $sizes=wp_get_attachment_metadata($id)['sizes']??[];
    if(!wp_delete_attachment($id,true)||!$file)return;
    // On Windows, core can join two absolute paths and leave the generated thumbnails behind.
    $stem=pathinfo($file,PATHINFO_FILENAME);
    if(!preg_match('/^smartbeaver-sample-\d{2}(-\d+)?$/D',$stem))return;
    foreach($sizes as $size){
        $name=$size['file']??'';
        if(!preg_match('/^'.preg_quote($stem,'/').'-\d+x\d+\.webp$/D',$name))continue;
        $path=dirname($file).'/'.$name;
        if(sb_local_path($path))wp_delete_file_from_directory($path,dirname($file));
    }
}

function sb_starter_create(){
    if(!sb_starter_allowed())return new \WP_Error('access',sb_text('Keine Berechtigung.'));
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('smartbeaver_ps_starter',15*MINUTE_IN_SECONDS)){
        return new \WP_Error('busy',sb_i('Die Einrichtung läuft bereits.','Setup is already running.',__('Setup is already running.','smartbeaver')));
    }
    $media=$ids=$changed=[];
    try{
        $blocked=new \WP_Error('existing',sb_i('Diese Website ist nicht mehr leer. Bitte lade die Einrichtung neu.','This site is no longer empty. Reload Setup.',__('This site is no longer empty. Reload Setup.','smartbeaver')));
        if(!sb_starter_empty())return $blocked;
        $config=configuration();
        sb_starter_import($media);
        if(!sb_starter_empty()||configuration()!==$config)throw new \RuntimeException('existing');
        foreach(sb_starter_content() as $key=>[$title,$body]){
            $series=$key==='news'||str_starts_with($key,'post');
            $home=$key==='home';
            $id=wp_insert_post(wp_slash([
                'post_type'=>str_starts_with($key,'post')?'post':'page',
                'post_status'=>'draft','post_title'=>$title,
                'post_content'=>$home?sb_home_block_markup():($series?sb_series_block_markup():$body),
                'comment_status'=>'closed','ping_status'=>'closed',
                'meta_input'=>['_smartbeaver_ps_starter'=>$key]+($home?[SB_HOME_PLACED=>'1']:($series?[SB_SERIES_PLACED=>'1']:[])),
            ]),true);
            if(!$id||is_wp_error($id))throw new \RuntimeException('content');
            $ids[$key]=$id;
            if(!current_user_can('publish_post',$id)||get_post_meta($id,'_smartbeaver_ps_starter',true)!==$key)throw new \RuntimeException('content');
        }
        // News uses the normal series editor and single-column controls, but has its own main menu link.
        $news='series-'.$ids['news'];
        $map=['home'=>$ids['home'],'about'=>$ids['about'],'contact'=>$ids['contact'],$news=>$ids['news']];
        $photos=['home'=>[],$news=>[$media[8],$media[5],$media[0]]];
        $main=['series'=>true,'about'=>true,$news=>true,'contact'=>true];
        $sub=[];
        foreach(array_chunk($media,4) as $index=>$group){
            $post=$ids['post'.($index+1)];
            $key='series-'.$post;
            $map[$key]=$post;
            $photos[$key]=$group;
            $main[$key]=false;
            $sub[$key]=true;
        }
        // Alternate the three subjects across the homepage.
        for($i=0;$i<4;$i++)array_push($photos['home'],$media[$i],$media[$i+4],$media[$i+8]);
        $sub+=['about'=>false,$news=>false,'contact'=>false];
        $config['pages']=$map;
        $config['imprint']=$ids['imprint'];
        $config['imprint_label']='Impressum';
        $columns=['grid_cols_desktop'=>1,'grid_cols_tablet'=>1,'grid_cols_mobile'=>1];
        foreach(['_smartbeaver_ps_grid_space'=>$columns,'_smartbeaver_ps_grid_layout'=>'masonry','_smartbeaver_ps_align_menu'=>'1'] as $name=>$value){
            if(!update_post_meta($ids['news'],$name,$value))throw new \RuntimeException('content');
        }
        $set=static function($key,$value)use(&$changed){
            $old=get_option($key,null);
            if($old===$value)return;
            if(!update_option($key,$value))throw new \RuntimeException('options');
            $changed[$key]=$old;
        };
        $set('smartbeaver_ps_photos',$photos);
        $set('smartbeaver_ps_layout',compact('main','sub'));
        $set('smartbeaver_ps_configuration',$config);
        foreach($ids as $id){
            $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
            if(!$result||is_wp_error($result)||get_post_status($id)!=='publish')throw new \RuntimeException('content');
        }
        $set('page_on_front',$ids['home']);
        $set('show_on_front','page');
        return $ids;
    }catch(\Throwable $error){
        // Roll back only this run. Never remove any pre-existing media or posts.
        foreach(array_reverse($changed,true) as $name=>$old){
            if($old===null)delete_option($name);
            else update_option($name,$old);
        }
        foreach(array_reverse($ids) as $id)wp_delete_post($id,true);
        foreach($media as $id)sb_starter_rollback_image($id);
        if($error->getMessage()==='existing')return $blocked;
        return new \WP_Error('setup',sb_i('Einrichtung fehlgeschlagen. Prüfe Schreibrechte, WebP-Unterstützung und freien Speicher.','Setup failed. Check write permissions, WebP support and available space.',__('Setup failed. Check write permissions, WebP support and available space.','smartbeaver')));
    }finally{
        \WP_Upgrader::release_lock('smartbeaver_ps_starter');
    }
}

add_action('admin_post_smartbeaver_ps_starter',static function(){
    check_admin_referer('smartbeaver_ps_starter');
    if(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST'||sanitize_text_field(wp_unslash($_POST['publish']??''))!=='yes'){
        wp_die(esc_html(sb_i('Bitte bestätige die Veröffentlichung.','Please confirm publication.',__('Please confirm publication.','smartbeaver'))));
    }
    $result=sb_starter_create();
    if(is_wp_error($result))wp_die(esc_html($result->get_error_message()));
    sb_clear_cache();
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&configured=1#setup'));
});

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/filebird-migration.php';

// FileBird 6.x virtual folders. Only read the current site's media tables.
function sb_migration_allowed(){
    return current_user_can('manage_options')&&current_user_can('upload_files')&&current_user_can('edit_posts');
}
function sb_migration_link(){
    if(!sb_migration_allowed())return;
    echo '<p><a class="button" href="'.esc_url(admin_url('tools.php?page=sb-migration')).'">'.esc_html(sb_i('Migrationsassistent','Migration wizard')).'</a></p>';
}
add_action('admin_menu',static function(){
    if(sb_migration_allowed())add_management_page(sb_i('SmartBeaver · Migration','SmartBeaver · Migration'),sb_i('SmartBeaver · Migration','SmartBeaver · Migration'),'manage_options','sb-migration',__NAMESPACE__.'\\sb_migration_panel');
});

function sb_migration_filebird(){
    global $wpdb;
    $table=$wpdb->prefix.'fbv';
    if(!preg_match('/^[a-zA-Z0-9_]+$/D',$table))return [];
    $relations=$table.'_attachment_folder';
    $tables=$wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table).'%'));
    if(!in_array($table,$tables,true)||!in_array($relations,$tables,true))return [];
    // Only fixed table suffixes and a validated WordPress table prefix enter SQL.
    $fields=$wpdb->get_col("SHOW COLUMNS FROM $table");
    $links=$wpdb->get_col("SHOW COLUMNS FROM $relations");
    if(array_diff(['id','name','parent'],$fields)||array_diff(['folder_id','attachment_id'],$links))return [];
    $where=in_array('post_type',$fields,true)?" WHERE post_type='attachment'":'';
    if(in_array('created_by',$fields,true))$where.=($where?' AND ':' WHERE ').$wpdb->prepare('created_by IN (0,%d)',get_current_user_id());
    $folders=$wpdb->get_results("SELECT id,name,parent FROM $table$where ORDER BY id",OBJECT_K);
    if(!$folders)return [];
    $pairs=$wpdb->get_results("SELECT folder_id,attachment_id FROM $relations ORDER BY folder_id,attachment_id");
    if($wpdb->last_error)return [];
    $rows=[];
    foreach($folders as $folder){
        $id=(int)$folder->id;
        $name=sanitize_text_field(html_entity_decode($folder->name,ENT_QUOTES|ENT_HTML5,'UTF-8'));
        if($id>0&&$name!=='')$rows[$id]=['name'=>$name,'parent'=>(int)$folder->parent,'ids'=>[]];
    }
    foreach($pairs as $pair){
        $id=(int)$pair->folder_id;
        $photo=(int)$pair->attachment_id;
        if(isset($rows[$id])&&$photo>0)$rows[$id]['ids'][$photo]=$photo;
    }
    return $rows;
}


function sb_migration_sources(){
    $sources=['filebird'=>'FileBird','rml'=>'Real Media Library','folders'=>'Folders · Premio','eml'=>'Enhanced Media Library'];
    foreach((array)get_option('wpuxss_eml_taxonomies',[]) as $tax=>$args){
        if(!empty($args['eml_media'])&&is_string($tax)&&sanitize_key($tax)===$tax&&!in_array($tax,['media_category','media_folder'],true)){
            $sources['eml-'.$tax]='Enhanced Media Library · '.$tax;
        }
    }
    return $sources;
}

function sb_migration_taxonomy($taxonomy){
    global $wpdb;
    // Keep virtual folders accessible after deactivation. Restrict results to attachments.
    $terms=$wpdb->get_results($wpdb->prepare(
        "SELECT t.term_id, t.name, tt.parent, tt.term_taxonomy_id
         FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
         WHERE tt.taxonomy=%s ORDER BY t.term_id",$taxonomy));
    if(!$terms||$wpdb->last_error)return [];
    $rows=[];
    foreach($terms as $term){
        $id=(int)$term->term_id;
        $name=sanitize_text_field(html_entity_decode($term->name,ENT_QUOTES|ENT_HTML5,'UTF-8'));
        if($name!==''&&$id>0)$rows[$id]=['name'=>$name,'parent'=>(int)$term->parent,'ids'=>[]];
    }
    $pairs=$wpdb->get_results($wpdb->prepare(
        "SELECT tt.term_id,r.object_id FROM {$wpdb->term_relationships} r
         INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id
         INNER JOIN {$wpdb->posts} p ON p.ID=r.object_id
         WHERE tt.taxonomy=%s AND p.post_type='attachment' ORDER BY tt.term_id,r.object_id",$taxonomy));
    if($wpdb->last_error)return [];
    foreach($pairs as $pair){
        $id=(int)$pair->term_id;
        $media=(int)$pair->object_id;
        if(isset($rows[$id]))$rows[$id]['ids'][$media]=$media;
    }
    return $rows;
}

function sb_migration_rml(){
    if(!function_exists('wp_rml_objects')||!function_exists('wp_rml_get_attachments'))return [];
    $rows=[];
    foreach(wp_rml_objects() as $folder){
        $id=(int)$folder->getId();
        if($id<1)continue;
        $name=sanitize_text_field($folder->getName());
        if($name==='')continue;
        $ids=wp_rml_get_attachments($id);
        if(!is_array($ids))continue;
        $photos=[];
        foreach($ids as $item){
            $a=$item instanceof \WP_Post?(int)$item->ID:(int)$item;
            if($a>0)$photos[$a]=$a;
        }
        $rows[$id]=['name'=>$name,'parent'=>max(0,(int)$folder->getParent()),'ids'=>$photos];
    }
    return $rows;
}

function sb_migration_read($source){
    if(!isset(sb_migration_sources()[$source]))return [];
    switch($source){
        case 'filebird':return sb_migration_filebird();
        case 'rml':return sb_migration_rml();
        case 'folders':return sb_migration_taxonomy('media_folder');
        case 'eml':return sb_migration_taxonomy('media_category');
        default:return sb_migration_taxonomy(substr($source,4));
    }
}

function sb_migration_origin($source){
    return $source==='filebird'?'_sb_filebird_folder':'_sb_migration_'.$source;
}

function sb_migration_url($source){
    return add_query_arg('source',$source,admin_url('tools.php?page=sb-migration'));
}

function sb_migration_choose(){
    $sources=sb_migration_sources();
    $selected=sb_admin_query_text('source');
    echo '<div class="wrap"><h1>'.esc_html(sb_i('SmartBeaver · Migrationsassistent','SmartBeaver · Migration wizard')).'</h1>';
    echo '<p><a href="'.esc_url(admin_url('admin.php?page=ps-studio#series')).'">'.esc_html(sb_i('Serien verwalten','Manage series')).'</a></p>';
    sb_fb_panel();
    echo '<h2>'.esc_html(sb_i('Ordner als neue Serien importieren','Import folders as new series')).'</h2>';
    echo '<p>'.esc_html(sb_i('1. Quelle wählen','1. Choose a source')).'</p>';
    echo '<p>'.esc_html(sb_i('Vorhandene Zuordnungen dieser Website. Real Media Library muss aktiv sein.','Stored assignments on this site. Real Media Library must be active.')).'</p>';
    $choice=[];
    foreach($sources as $key=>$label){
        try{
            $items=sb_migration_read($key);
        }catch(\Throwable $error){
            echo '<p>'.esc_html($label.' · '.sb_i('Lesefehler','Read error')).'</p>';
            continue;
        }
        if($selected===$key)$choice=$items;
        if(!$items){
            echo '<p>'.esc_html($label.' · '.sb_i('Keine Daten erkannt','No data detected')).'</p>';
            continue;
        }
        echo '<p><a class="button '.($selected===$key?'button-primary':'').'" href="'.esc_url(sb_migration_url($key)).'">'.esc_html($label).' · '.count($items).'</a></p>';
    }
    if(!$choice){echo '</div>';return [];}
    echo '<h2>'.esc_html('2. '.$sources[$selected].' · '.sb_i('Auswahl prüfen','Review selection')).'</h2>';
    return [$selected,$choice];
}

function sb_migration_plan($rows,$source='filebird'){
    $origin=sb_migration_origin($source);
    $titles=[];$origins=[];
    $pages=pages();
    foreach(series_keys() as $key){
        $id=$pages[$key];
        $titles[get_post_field('post_title',$id,'raw')][]=$id;
    }
    $existing=get_posts(['post_type'=>'post','post_status'=>array_keys(get_post_stati()),'posts_per_page'=>-1,
        'meta_key'=>$origin,'fields'=>'ids','no_found_rows'=>true]);
    foreach($existing as $id)$origins[(int)get_post_meta($id,$origin,true)]=$id;
    $ids=[];
    foreach($rows as $row)$ids+=$row['ids'];
    foreach(array_chunk(array_values($ids),200) as $chunk)sb_prime_photos($chunk);
    $reserved=[];
    foreach($rows as $fid=>&$row){
        $row['original']=$row['name'];
        $row['photos']=[];$row['skip']=[];
        foreach($row['ids'] as $a){
            $post=get_post($a);
            if(!$post||$post->post_type!=='attachment'||$post->post_status==='trash'||!current_user_can('read_post',$a)){
                $row['skip'][$a]=sb_i('nicht verfügbar','unavailable');
            }elseif(!wp_attachment_is_image($a)||$post->post_mime_type==='image/svg+xml'||!sb_full($a)){
                $row['skip'][$a]=$post->post_mime_type?:'–';
            }elseif(!sb_local_path(get_attached_file($a,true))){
                $row['skip'][$a]=sb_i('Original lokal nicht verfügbar','Original not available locally');
            }else $row['photos'][]=$a;
        }
        $row['existing']=$origins[$fid]??0;
        $row['reason']='';
        if($row['existing']){
            $key='series-'.$row['existing'];
            $same=isset($pages[$key])&&array_map('intval',gallery_ids($key))===$row['photos'];
            $row['reason']=$same?sb_i('Schon importiert','Already imported'):sb_i('Abweichung – manuell prüfen','Difference – review manually');
        }
        elseif(isset($titles[$row['name']])){
            foreach($titles[$row['name']] as $id){
                if(array_map('intval',gallery_ids('series-'.$id))===$row['photos']){
                    $row['existing']=$id;
                    break;
                }
            }
            if($row['existing'])$row['reason']=sb_i('Identische Serie','Identical series');
        }
        if(!$row['reason']&&(isset($titles[$row['name']])||isset($reserved[$row['name']]))){
            $row['name'].=' · '.sb_migration_sources()[$source].' #'.$fid;
            if(isset($titles[$row['name']])||isset($reserved[$row['name']]))$row['reason']=sb_i('Titel belegt','Title in use');
        }
        if($row['reason'])continue;
        $reserved[$row['name']]=true;
        if(count($row['photos'])>300)$row['reason']=sb_i('Über 300 Fotos','Over 300 photos');
        elseif($row['ids']&&!$row['photos'])$row['reason']=sb_i('Keine passenden Bilder','No compatible images');
    }
    unset($row);
    return $rows;
}

function sb_migration_create($fid,$row,$source='filebird'){
    $origin=sb_migration_origin($source);
    if(!sb_migration_allowed()||$row['reason']!==''||$row['existing']||$fid<1)return 0;
    $id=wp_insert_post(wp_slash(['post_type'=>'post','post_status'=>'draft','post_title'=>$row['name'],
        'post_content'=>sb_series_block_markup(),'meta_input'=>[SB_SERIES_PLACED=>'1',$origin=>$fid,
        '_sb_migration_parent'=>$row['parent'],'_sb_migration_source'=>$source]]),true);
    if(!$id||is_wp_error($id))return 0;
    $key='series-'.$id;
    if(get_post_status($id)!=='draft'||(int)get_post_meta($id,$origin,true)!==$fid||
        sb_assign_series($id)!==$key)return 0;
    $photos=get_option('ps_photos',[]);
    if(!empty($photos[$key]))return 0;
    $photos[$key]=$row['photos'];
    if(!save_galleries($photos)||gallery_ids($key)!==$row['photos']||(pages()[$key]??0)!==$id)return 0;
    return $id;
}

function sb_migration_panel(){
    if(!sb_migration_allowed())wp_die('403','',['response'=>403]);
    $choice=sb_migration_choose();
    if(!$choice)return;
    [$source,$data]=$choice;
    $rows=sb_migration_plan($data,$source);
    $nonce='sb_migration_'.$source.'_'.hash('sha256',serialize($rows));
    if(isset($_POST['sb_migration_create'])){
        check_admin_referer($nonce);
        $selected=array_map('absint',array_keys(sb_post_array('folders',[])));
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        sb_require(\WP_Upgrader::create_lock('sb_migration_import',300));
        $done=0;$failed=[];
        try{
            $fresh=sb_migration_plan(sb_migration_read($source),$source);
            if($fresh!==$rows){
                echo '<p>'.esc_html(sb_i('Ordner geändert. Bitte neu laden.','Folders changed. Please reload.')).'</p></div>';
                return;
            }
            $used=[];
            foreach($fresh as $fid=>$row){
                if(!in_array($fid,$selected,true)||$row['reason']!=='')continue;
                if(isset($used[$row['name']])||!sb_migration_create($fid,$row,$source)){
                    $failed[]=$fid;
                    continue;
                }
                $used[$row['name']]=true;
                $done++;
            }
        }finally{\WP_Upgrader::release_lock('sb_migration_import');}
        echo '<p role="status">'.esc_html(sb_i('Geprüfte neue Entwürfe','Verified new drafts').' · '.$done).'</p>';
        if($failed)echo '<p role="alert">'.esc_html(sb_i('Ordner und mögliche Teilentwürfe prüfen','Check folders and possible incomplete drafts').' · '.implode(', ',$failed)).'</p>';
        echo '<p><a href="'.esc_url(sb_migration_url($source)).'">'.esc_html(sb_i('Ergebnis neu prüfen','Recheck results')).'</a></p></div>';
        return;
    }
    echo '<p>'.esc_html(sb_i('Jeder ausgewählte Ordner wird zu einem eigenen Entwurf. Unterordner werden getrennt übernommen. Bestehende Medien bleiben am Platz. Real Media Library liefert die Reihenfolge, sonst gilt die Medien-ID. Bei Namenskonflikten wird der Titel ergänzt.','Each selected folder becomes a separate draft. Subfolders stay separate. Media follow Real Media Library order or otherwise ID order. Conflicting titles get a suffix.')).'</p>';
    echo '<p>'.esc_html(sb_i('Leere Ordner lassen sich einzeln auswählen. Ausnahmen werden nicht übernommen. Bestehende Serien bleiben unverändert.','Empty folders can be selected individually. Exceptions are skipped. Existing series stay unchanged.')).'</p>';
    echo '<form method="post">';
    wp_nonce_field($nonce);
    echo '<table class="widefat striped"><thead><tr><th><label><input id="sb-fb-all" type="checkbox"> '.esc_html(sb_i('Alle mit Fotos','All with photos')).'</label></th>';
    foreach([sb_i('Serientitel','Series title'),sb_i('Fotos','Photos'),sb_i('Ausnahmen','Exceptions'),'Status'] as $label)echo '<th>'.esc_html($label).'</th>';
    echo '</tr></thead><tbody>';
    foreach($rows as $fid=>$row){
        echo '<tr><td>';
        if(!$row['reason'])echo '<input type="checkbox" class="'.($row['photos']?'sb-fb-photo':'sb-fb-empty').'" name="folders['.(int)$fid.']" value="1" aria-label="'.esc_attr($row['name']).'">';
        $prefix=$row['parent']?'#'.$row['parent'].' → ':'';
        echo '</td><td>'.esc_html($prefix.$row['name'].' (#'.$fid.')').'</td><td>'.count($row['photos']).' / '.count($row['ids']).'</td><td>';
        foreach($row['skip'] as $a=>$reason)echo esc_html('#'.$a.' · '.$reason).'<br>';
        echo '</td><td>'.esc_html($row['reason']?:sb_i('Neuer Entwurf','New draft'));
        if($row['existing'])echo ' #'.(int)$row['existing'];
        echo '</td></tr>';
    }
    echo '</tbody></table>';
    submit_button(sb_i('3. Auswahl als Entwürfe importieren','3. Import selection as drafts'),'primary','sb_migration_create');
    echo '</form></div>';
    wp_print_inline_script_tag("document.getElementById('sb-fb-all').addEventListener('change',function(){document.querySelectorAll('.sb-fb-photo').forEach(el=>el.checked=this.checked);});");
}

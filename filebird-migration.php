<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_FB_BLOCK = 'filebird/block-filebird-gallery';
const SB_FB_BACKUP = '_sb_fb_snapshot';

function sb_fb_require($ok, string $de, string $en): void {
    if (!$ok) throw new \DomainException(sb_i($de, $en));
}

// Keep the original byte offsets. Re-serializing an entire post can rewrite unrelated blocks.
function sb_fb_ranges(string $content): array {
    $stack = $ranges = [];
    $parser = new \WP_Block_Parser();
    $parser->document = $content;
    $parser->offset = 0;
    $invalid = sb_i('Unvollständige Blockstruktur. Beitrag im Editor prüfen.', 'Incomplete block structure. Review in the editor.');
    while (true) {
        [$kind, $name, $attrs, $start, $length] = $parser->next_token();
        if ($kind === 'no-more-tokens') break;
        $parser->offset = $start + $length;
        if ($kind === 'block-closer') {
            $open = array_pop($stack);
            if (!$open || $open[0] !== $name) throw new \DomainException($invalid);
            if ($name !== SB_FB_BLOCK) continue;
            [, $attrs, $begin, $inner] = $open;
            $fallback = trim(substr($content, $inner, $start - $inner));
            // FileBird 6 saves an empty list. Older blocks may contain hand-edited fallback content.
            sb_fb_require($fallback === '' || preg_match('~^<ul(?:\s+class="[a-zA-Z0-9 _-]*")?\s*>\s*</ul>$~D', $fallback),
                'Gespeicherte Zusatzinhalte im Galerieblock prüfen.', 'Review extra content saved inside this gallery.');
            $ranges[] = [$begin, $parser->offset, $attrs];
        } elseif ($kind === 'block-opener') {
            if (count($stack) > 200) throw new \DomainException($invalid);
            $stack[] = [$name, $attrs, $start, $parser->offset];
        } elseif ($name === SB_FB_BLOCK) {
            $ranges[] = [$start, $parser->offset, $attrs];
        }
    }
    if ($stack) throw new \DomainException($invalid);
    return $ranges;
}

// Read only the chosen folders, including missing relations. A successful partial render
// is not evidence that every file is still available.
function sb_fb_members(array $folders): array {
    global $wpdb;
    $table = $wpdb->prefix.'fbv';
    sb_fb_require($folders && count($folders) <= 100 && preg_match('/^[a-zA-Z0-9_]+$/D', $table),
        'Ordnerauswahl prüfen.', 'Review folder selection.');
    $numbers = [];
    foreach ($folders as $folder) {
        sb_fb_require((is_int($folder) || is_string($folder)) && (int)$folder > 0 && (string)(int)$folder === (string)$folder,
            'Ungültige Ordner-ID.', 'Invalid folder ID.');
        $numbers[(int)$folder] = (int)$folder;
    }
    $list = implode(',', $numbers);
    $links = $table.'_attachment_folder';
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT f.id, a.attachment_id FROM %i f LEFT JOIN %i a ON a.folder_id=f.id
         WHERE f.id IN ($list) AND f.created_by IN (0,%d) LIMIT 1001", $table, $links, get_current_user_id()));
    sb_fb_require(!$wpdb->last_error && $rows && count($rows) <= 1000,
        'Ordnerzugriff und Größe prüfen (max. 1.000 Zuordnungen).', 'Check folder access and size (up to 1,000 assignments).');
    $ids = [];
    foreach ($rows as $row) {
        $id = (int)$row->attachment_id;
        $media = $id > 0 ? get_post($id) : null;
        sb_fb_require($media && $media->post_type === 'attachment' && $media->post_status === 'inherit'
            && current_user_can('read_post',$id) && $media->post_password === '',
            'Fehlenden oder geschützten Eintrag prüfen · #'.$id, 'Review missing or protected item · #'.$id);
        unset($numbers[(int)$row->id]);
        if (!wp_attachment_is_image($id)) continue;
        $record = sb_media_record($id);
        sb_fb_require($record['image'] && !$record['unknownPaths'] && sb_local_path($record['main']) && sb_media_readable($record['main'])
            && @getimagesize($record['main']), 'Bilddatei oder Metadaten prüfen · #'.$id, 'Check image file or metadata · #'.$id);
        $ids[$id] = $id;
    }
    sb_fb_require(!$numbers && $ids, 'Ordner fehlt oder ist leer. Zuordnung prüfen.', 'Missing or empty folder. Check assignments.');
    return $ids;
}

function sb_fb_gallery($attrs, int &$total): string {
    $type = \WP_Block_Type_Registry::get_instance()->get_registered(SB_FB_BLOCK);
    sb_fb_require($type && $type->is_dynamic(), 'FileBird für die Übernahme aktivieren.', 'Activate FileBird for migration.');
    $keys = ['selectedFolder','sortBy','sortType','columns','layout','isCropped','sizeSlug','hasCaption','linkTo',
        'hasLightbox','images','imagesRemoved','captions','spaceAroundImage','imgMinWidth','align'];
    sb_fb_require(is_array($attrs) && !array_diff(array_keys($attrs),$keys) && is_array($attrs['selectedFolder'] ?? null)
        && empty($attrs['images']) && empty($attrs['imagesRemoved']) && empty($attrs['captions']),
        'Zusatzfunktionen oder Bildauswahl im Editor prüfen.', 'Review extra options or image selection in the editor.');
    $a = $type->prepare_attributes_for_render($attrs);
    $lightbox = $a['hasLightbox'] ?? false;
    sb_fb_require(is_bool($lightbox) && (!$lightbox || ($a['linkTo'] ?? '') === 'media'),
        'Für die Lightbox muss jedes Bild auf seine Mediendatei verlinken.', 'Lightbox images must link to their media files.');
    $layout = $a['layout'] ?? '';
    foreach ($attrs as $key=>$value) {
        sb_fb_require(isset($a[$key]) && $a[$key] === $value, 'Ungültige Galerieoption · '.$key, 'Invalid gallery option · '.$key);
    }
    sb_fb_require(in_array($layout,['grid','masonry','flex'],true)
        && in_array($a['sortType'] ?? '',['ASC','DESC'],true)
        && in_array($a['sortBy'] ?? '',['date','title','ID','modified','file_name','menu_order','name'],true)
        && in_array($a['linkTo'] ?? '',['none','attachment','media'],true)
        && in_array($a['align'] ?? '',['','center','left','right','wide','full'],true)
        && is_int($a['columns']) && $a['columns'] >= 1 && $a['columns'] <= 20
        && is_numeric($a['spaceAroundImage']) && is_numeric($a['imgMinWidth']) && is_string($a['sizeSlug']),
        'Layout oder Sortierung im Editor prüfen.', 'Review the layout or sort order in the editor.');
    $ids = sb_fb_members($a['selectedFolder']);
    $total += count($ids);
    sb_fb_require($total <= 1000, 'Mehr als 1.000 Bilder im Beitrag. Bitte aufteilen.', 'Split posts with more than 1,000 images.');

    // Ask the installed renderer for its actual order (including ties and multi-folder queries).
    // Only take verified IDs from it, never copy arbitrary rendered HTML into a post.
    $level = ob_get_level();
    try {
        $html = render_block(['blockName'=>SB_FB_BLOCK,'attrs'=>$attrs,'innerBlocks'=>[],'innerHTML'=>'','innerContent'=>[]]);
    } finally {
        while (ob_get_level() > $level) ob_end_clean();
    }
    $tags = new \WP_HTML_Tag_Processor($html);
    $items = '';
    while ($tags->next_tag('img')) {
        preg_match('/\bwp-image-(\d+)\b/',(string)$tags->get_attribute('class'),$match);
        $id = (int)($match[1] ?? 0);
        sb_fb_require(isset($ids[$id]), 'Abweichende Bildauswahl. Ordner prüfen.', 'Image selection differs. Check folders.');
        unset($ids[$id]);
        $full = wp_get_attachment_image_src($id,'full');
        $img = wp_get_attachment_image_src($id,$a['sizeSlug'] ?: 'full') ?: $full;
        $alt = $tags->get_attribute('alt');
        $src = $tags->get_attribute('src');
        $file = get_attached_file($id,true);
        if (!empty($img[3])) {
            $meta = wp_get_attachment_metadata($id);
            $name = $meta['sizes'][$a['sizeSlug']]['file'] ?? '';
            $file = sb_media_filename($name) ? dirname($file).'/'.$name : '';
        }
        sb_fb_require($full && $img && is_string($alt) && $src === $img[0] && sb_local_path($file) && @getimagesize($file)
            && $tags->get_attribute('data-full-src') === $full[0] && esc_url($src),
            'Bildgröße oder Adresse prüfen · #'.$id, 'Check image size or URL · #'.$id);
        $link = match ($a['linkTo']) {
            'media'=>$full[0], 'attachment'=>get_attachment_link($id), default=>''
        };
        sb_fb_require($a['linkTo']==='none' || ($link && esc_url($link)), 'Bildlink prüfen.', 'Check image link.');
        $dimensions = '';
        if ($lightbox) {
            sb_fb_require((int)$full[1] > 0 && (int)$full[2] > 0
                && (string)$tags->get_attribute('data-full-width') === (string)$full[1]
                && (string)$tags->get_attribute('data-full-height') === (string)$full[2]
                && esc_url($link,['http','https']),
                'Maße oder Link der Vollansicht prüfen · #'.$id, 'Review full image size or link · #'.$id);
            $dimensions = ' data-full-width="'.(int)$full[1].'" data-full-height="'.(int)$full[2].'"';
        }
        $caption = get_post_field('post_excerpt',$id,'raw');
        $items .= '<li class="blocks-gallery-item"><figure>'.($link ? '<a href="'.esc_url($link).'">' : '')
            .'<img src="'.esc_url($src).'" alt="'.esc_attr($alt).'" width="'.(int)$img[1].'" height="'.(int)$img[2]
            .'" class="wp-image-'.$id.'"'.$dimensions.'>'.($link ? '</a>' : '');
        if ($a['hasCaption'] && !empty($caption)) {
            sb_fb_require(!str_contains($caption,'<!--') && !preg_match('~</?(?:ul|li|figure|figcaption|img|script|style)\b~i',$caption),
                'Komplexe Bildunterschrift prüfen · #'.$id, 'Review complex caption · #'.$id);
            $items .= '<figcaption class="blocks-gallery-item__caption">'.wp_kses_post($caption).'</figcaption>';
        }
        $items .= '</figure></li>';
    }
    sb_fb_require(!$ids, 'FileBird zeigt nur einen Teil der Bilder. Ordner prüfen.', 'FileBird shows only some images. Check folders.');
    $class = 'sb-folder-gallery '.($layout==='flex' ? 'wp-block-gallery blocks-gallery-grid' : 'layout-'.$layout)
        .' columns-'.$a['columns'].($a['isCropped'] ? ' is-cropped' : '').(!empty($a['align']) ? ' align'.$a['align'] : '');
    if ($lightbox) $class .= ' sb-folder-lightbox';
    $style = '--columns:'.$a['columns'].';--space:'.(float)$a['spaceAroundImage'].'px;--min-width:'.(float)$a['imgMinWidth'].'px';
    // Store real markup in a core block so images still render without either plugin.
    return '<!-- wp:html -->'."\n".'<ul class="'.esc_attr($class).'" style="'.esc_attr($style).'">'
        .str_replace(['[',']'],['&#91;','&#93;'],$items).'</ul>'."\n".'<!-- /wp:html -->';
}

function sb_fb_convert(string $content): array {
    $ranges = sb_fb_ranges($content);
    $cursor = $images = 0;
    $new = '';
    foreach ($ranges as [$begin,$end,$attrs]) {
        sb_fb_require($begin >= $cursor, 'Überlappende Blöcke prüfen.', 'Review overlapping blocks.');
        $new .= substr($content,$cursor,$begin-$cursor).sb_fb_gallery($attrs,$images);
        $cursor = $end;
    }
    $new .= substr($content,$cursor);
    sb_fb_require($ranges && !sb_fb_reference($new), 'Weitere FileBird-Verweise oder Shortcodes im Editor prüfen.',
        'Review other FileBird references or shortcodes in the editor.');
    return [$new,count($ranges),$images];
}

function sb_fb_reference(string $text): bool {
    return (bool)preg_match('~(?:wp:\s*filebird/|\[\s*(?:filebird|fbv)[\w-]*\b|filebird-block-filebird-gallery|wp-block-filebird-)~i',$text);
}

// Keyset scan, including drafts, templates and reusable blocks. Never turn a DB error
// into an empty result or report that all plugin dependencies have been removed.
function sb_fb_scan(int $after): array {
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p WHERE p.ID > %d AND p.post_type <> 'revision'
        AND p.post_status NOT IN ('trash','auto-draft') AND
        (LOWER(p.post_content) LIKE %s OR LOWER(p.post_content) LIKE %s OR EXISTS
        (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key=%s))
        ORDER BY p.ID LIMIT 40", $after,'%filebird%','%fbv%',SB_FB_BACKUP));
    sb_fb_require(!$wpdb->last_error && is_array($ids), 'Datenbankprüfung unvollständig.', 'Database check incomplete.');
    return ['ids'=>array_map('intval',$ids),'more'=>count($ids)===40];
}

function sb_fb_allowed(int $id): bool {
    return $id > 0 && sb_migration_allowed() && current_user_can('unfiltered_html') && current_user_can('edit_post',$id);
}
function sb_fb_review(int $id, string $reason): array {
    return ['id'=>$id,'state'=>'review','message'=>$reason];
}
function sb_fb_original(int $id): ?string {
    if (!sb_fb_allowed($id)) return null;
    foreach (array_reverse(get_post_meta($id,SB_FB_BACKUP,false)) as $copy) {
        if (is_array($copy) && is_string($copy['original'] ?? null)
            && ($copy['before'] ?? '') === hash('sha256',$copy['original'])) return $copy['original'];
    }
    return null;
}
add_action('admin_post_sb_fb_original',static function(){
    $id = absint(sb_admin_query_text('post'));
    check_admin_referer('sb_fb_original_'.$id);
    $original = sb_fb_original($id);
    if ($original === null) wp_die('403','',['response'=>403]);
    nocache_headers();
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="smartbeaver-original-'.$id.'.txt"');
    echo $original; // Raw byte-for-byte download, never output in a page.
    exit;
});
function sb_fb_plan(int $id, &$change): array {
    $change = null;
    $post = get_post($id);
    sb_fb_require($post && sb_fb_allowed($id),'Berechtigung fehlt. Als Administrator prüfen.', 'Insufficient permission. Review as administrator.');
    $old = $post->post_content;
    $copies = get_post_meta($id,SB_FB_BACKUP,false);
    $reference = sb_fb_reference($old);
    if (!$copies && !$reference) return ['id'=>$id,'state'=>'ignore'];
    $row = ['id'=>$id,'title'=>wp_strip_all_tags($post->post_title),'edit'=>get_edit_post_link($id,'raw'),
        'view'=>$post->post_status==='publish' ? get_permalink($id) : ''];
    sb_fb_require(in_array($post->post_type,['post','page'],true) && in_array($post->post_status,['publish','draft','future','pending','private'],true)
        && $post->post_password === '', 'Geschützter Inhalt oder anderer Beitragstyp. Manuell prüfen.', 'Protected content or another post type. Review manually.');
    sb_fb_require(strlen($old) <= 4194304 && !wp_check_post_lock($id),
        'Beitrag ist geöffnet oder zu groß. Später einzeln prüfen.', 'Post is open or too large. Review separately.');
    sb_fb_require(!sb_menu_blocks_publication($post->post_type,$post->post_status,$id),
        'Menüregel würde diesen Beitrag auf Entwurf setzen. Zuerst Menü prüfen.',
        'A menu rule would unpublish this post. Check the menu first.');
    $hash = hash('sha256',$old);
    $context = $id.':'.$post->post_type.':'.$post->post_status.':';
    if (!$reference) {
        foreach ($copies as $copy) {
            if (is_array($copy) && ($copy['after'] ?? '') === $hash && is_string($copy['original'] ?? null)
                && ($copy['before'] ?? '') === hash('sha256',$copy['original'])) {
                $change = [$post,$copy['original'],$copy];
                return $row + ['state'=>'converted','token'=>hash('sha256','restore:'.$context.$hash.':'.$copy['before']),
                    'count'=>$copy['count'],'images'=>$copy['images']];
            }
        }
        throw new \DomainException(sb_i('Inhalt oder Sicherung geändert. Keine automatische Wiederherstellung.','Content or backup changed. Automatic restore disabled.'));
    }
    [$new,$count,$images] = sb_fb_convert($old);
    sb_fb_require(strlen($new) <= 4194304,'Ergebnis zu groß. Beitrag aufteilen.', 'Result too large. Split this post.');
    $copy = ['before'=>$hash,'original'=>$old,'after'=>hash('sha256',$new),'count'=>$count,'images'=>$images];
    $change = [$post,$new,$copy];
    return $row + ['state'=>'ready','count'=>$count,'images'=>$images,'token'=>hash('sha256','apply:'.$context.$hash.':'.$copy['after'])];
}
function sb_fb_inspect(int $id, &$change=null): array {
    try {
        $row = sb_fb_plan($id,$change);
    } catch (\Throwable $e) {
        $change = null;
        $row = sb_fb_review($id,$e instanceof \DomainException ? $e->getMessage() :
            sb_i('Quelldaten konnten nicht gelesen werden. Beitrag einzeln prüfen.', 'Could not read the source. Review this post.'));
        if ($id>0 && current_user_can('edit_post',$id)) {
            $row['title'] = wp_strip_all_tags((string)get_post_field('post_title',$id,'raw'));
            $row['edit'] = get_edit_post_link($id,'raw');
        }
    }
    if ($id>0 && sb_fb_original($id)!==null) {
        $row['download'] = add_query_arg(['action'=>'sb_fb_original','post'=>$id,'_wpnonce'=>wp_create_nonce('sb_fb_original_'.$id)],admin_url('admin-post.php'));
    }
    return $row;
}

function sb_fb_apply(int $id, string $token, bool $undo): array {
    global $wpdb;
    if (!sb_fb_allowed($id)) return sb_fb_review($id,sb_i('Zugriff verweigert.', 'Access denied.'));
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    $lock = 'sb_fb_'.$id;
    if (!\WP_Upgrader::create_lock($lock,300)) return sb_fb_review($id,sb_i('Übernahme läuft. Neu prüfen.', 'Migration in progress. Recheck.'));
    try {
        $row = sb_fb_inspect($id,$change);
        sb_fb_require($change && $row['state']===($undo?'converted':'ready') && hash_equals($row['token'],$token),
            'Beitrag, Galerie oder Sicherung geändert. Neu prüfen.', 'Post, gallery or backup changed. Recheck.');
        [$post,$new,$copy] = $change;
        if ($undo) {
            [$rendered] = sb_fb_convert($new);
            sb_fb_require($rendered===$post->post_content,'FileBird-Ausgabe hat sich geändert. Original herunterladen und prüfen.',
                'FileBird output changed. Download and review the original.');
        }
        if (!$undo && !in_array($copy,get_post_meta($id,SB_FB_BACKUP,false),true)) {
            sb_fb_require(add_post_meta($id,SB_FB_BACKUP,wp_slash($copy)),'Sicherung fehlgeschlagen. Keine Änderung.', 'Backup failed. Nothing changed.');
        }
        // Verify the persisted copy rather than trusting a cached metadata response.
        wp_cache_delete($id,'post_meta');
        sb_fb_require(in_array($copy,get_post_meta($id,SB_FB_BACKUP,false),true) && !wp_check_post_lock($id),
            'Sicherung oder Bearbeitungssperre prüfen.', 'Check the backup or editing lock.');
        // An atomic compare-and-swap closes the gap between preview and write. HEX on
        // both sides prevents case-insensitive database collations accepting stale text.
        $affected = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->posts} SET post_content=%s,post_modified=%s,post_modified_gmt=%s
             WHERE ID=%d AND post_type=%s AND post_status=%s AND post_password='' AND HEX(post_content)=HEX(%s)",
            $new,current_time('mysql'),current_time('mysql',true),$id,$post->post_type,$post->post_status,$post->post_content));
        clean_post_cache($id);
        sb_fb_require($affected===1 && get_post_field('post_content',$id,'raw')===$new,
            'Schreibkonflikt. Beitrag und Sicherung prüfen.', 'Write conflict. Check the post and backup.');
        wp_after_insert_post($id,true,$post);
        $result = sb_fb_inspect($id);
        if ($undo && get_post_field('post_content',$id,'raw')===$new) $result['restored'] = true;
        return $result;
    } catch (\Throwable $e) {
        return sb_fb_review($id,$e instanceof \DomainException ? $e->getMessage() :
            sb_i('Speicherung nicht bestätigt. Beitrag und Sicherung prüfen.', 'Save not confirmed. Check the post and backup.'));
    } finally {
        \WP_Upgrader::release_lock($lock);
    }
}

// Look for additional embeds in widget settings and builder metadata, never expose their contents.
function sb_fb_external(): bool {
    global $wpdb;
    foreach (['widget_block','widget_text','widget_custom_html'] as $key) {
        if (sb_fb_reference(serialize(get_option($key,[])))) return true;
    }
    $data = $wpdb->get_var($wpdb->prepare(
        "SELECT m.post_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID=m.post_id
         WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft')
         AND m.meta_key NOT IN (%s,'_sb_gallery_previous','_edit_lock','_edit_last')
         AND (LOWER(m.meta_value) LIKE %s OR LOWER(m.meta_value) LIKE %s OR LOWER(m.meta_value) LIKE %s) LIMIT 1",
        SB_FB_BACKUP,'%filebird/%','%[filebird%','%[fbv%'));
    sb_fb_require(!$wpdb->last_error,'Zusatzfelder konnten nicht geprüft werden.', 'Could not check custom fields.');
    return (bool)$data;
}

add_action('wp_ajax_sb_fb_gallery',static function(){
    check_ajax_referer('sb_fb_gallery','nonce');
    if (!sb_migration_allowed()) wp_send_json_error(null,403);
    $mode = sb_post_text('mode');
    $id = absint(sb_post_text('id'));
    try {
        if ($mode==='scan') wp_send_json_success(sb_fb_scan($id));
        if ($mode==='external') wp_send_json_success(['found'=>sb_fb_external()]);
        if (!$id) wp_send_json_error(null,400);
        if ($mode==='preview') wp_send_json_success(sb_fb_inspect($id));
        if (!sb_fb_allowed($id)) wp_send_json_error(null,403);
        if ($mode==='apply' || $mode==='restore') {
            wp_send_json_success(sb_fb_apply($id,sb_post_text('token'),$mode==='restore'));
        }
    } catch (\Throwable $e) {
        wp_send_json_error(null,500);
    }
    wp_send_json_error(null,400);
});

function sb_fb_panel(): void {
    wp_enqueue_script('sb-fb-migration',sb_asset_url('filebird-migration.js'),[],sb_version(),true);
    $strings = [
        'ready'=>sb_i('Bereit','Ready'), 'converted'=>sb_i('Gesichert und übernommen','Backed up and migrated'),
        'review'=>sb_i('Prüfen','Review'), 'apply'=>sb_i('Übernehmen','Migrate'), 'restore'=>sb_i('Original wiederherstellen','Restore original'),
        'images'=>sb_i('Bilder','Images'),'galleries'=>sb_i('Galerien','Galleries'),
        'busy'=>sb_i('Prüfe Inhalte …','Checking content…'),'saving'=>sb_i('Übernehme …','Migrating…'),
        'external'=>sb_i('Weitere FileBird-Verweise in Widgets oder Zusatzfeldern prüfen.', 'Review other FileBird references in widgets or custom fields.'),
        'keep'=>sb_i('FileBird aktiv lassen. Offene Einträge stehen unten.', 'Keep FileBird active. See pending items below.'),
        'clear'=>sb_i('Keine offenen FileBird-Galerien in den geprüften Inhalten gefunden. Kontrolliere die Ansicht auf der Website vor dem Deaktivieren.',
            'No outstanding FileBird galleries found in the checked content. Check the site before deactivating FileBird.'),
        'error'=>sb_i('Prüfung unvollständig. FileBird aktiv lassen und erneut prüfen.', 'Incomplete check. Keep FileBird active and scan again.'),
        'confirm'=>sb_i('Diese Beiträge und Seiten jetzt sichern und die geprüften Galerien direkt im Inhalt ersetzen?', 'Back up these posts and pages and replace the checked galleries in place now?'),
        'undo'=>sb_i('Den gesicherten Inhalt wiederherstellen? Für die Originalgalerien muss FileBird aktiv sein.', 'Restore the saved content? FileBird must be active to display the original galleries.'),
        'view'=>sb_i('Ansehen','View'),'edit'=>sb_i('Bearbeiten','Edit'),
        'download'=>sb_i('Originaltext herunterladen','Download original content'),
    ];
    wp_localize_script('sb-fb-migration','sbFolderMigration',$strings);
    ?>
    <style>#sb-fb [hidden]{display:none!important}#sb-fb .button{white-space:normal;height:auto}#sb-fb [data-fb-list] article{border-top:1px solid #dcdcde;padding:12px 0;overflow-wrap:anywhere}#sb-fb [data-fb-list] a{margin-right:12px}</style>
    <section id="sb-fb" class="card" style="max-width:980px" data-nonce="<?php echo esc_attr(wp_create_nonce('sb_fb_gallery')); ?>">
        <h2><?php echo esc_html(sb_i('FileBird-Galerien in bestehenden Beiträgen und Seiten','FileBird galleries in existing posts and pages')); ?></h2>
        <p><?php echo esc_html(sb_i('Lass FileBird aktiv. Die Prüfung ändert nichts. Nach deiner Bestätigung sichert SmartBeaver jeden Beitrag und ersetzt die Galerien an derselben Stelle durch feste Bildlisten. Spätere Änderungen im Ordner werden nicht synchronisiert.',
            'Keep FileBird active. Scanning is read-only. After confirmation SmartBeaver backs up each post and replaces its galleries in place with fixed image lists. Later folder changes are not synced.')); ?></p>
        <p><?php echo esc_html(sb_i('Bei Unklarheiten bleibt der ganze Beitrag unverändert. Eine Wiederherstellung ist bis zur nächsten Inhaltsänderung möglich. Halte zusätzlich ein Datenbank-Backup bereit.',
            'Uncertain posts are left intact. Restore is available until the content changes. Keep a separate database backup.')); ?></p>
        <p><button type="button" class="button" data-fb-scan><?php echo esc_html(sb_i('Galerien prüfen','Check galleries')); ?></button>
        <button type="button" class="button button-primary" data-fb-apply hidden><?php echo esc_html(sb_i('Alle geprüften Galerien übernehmen','Migrate all ready galleries')); ?></button></p>
        <p role="status" aria-live="polite"></p>
        <p data-fb-extra></p>
        <div data-fb-list></div>
        <details><summary><?php echo esc_html(sb_i('Was wird geprüft?', 'What is checked?')); ?></summary>
        <p><?php echo esc_html(sb_i('Aktuelle WordPress-Inhalte einschließlich Entwürfen und Vorlagen, Text-, HTML- und Block-Widgets sowie typische Verweise in Zusatzfeldern. Papierkorb, Revisionen, Theme-Code und fremde Tabellen sind ausgenommen. SmartBeaver übernimmt die Lightbox bei Links zur Mediendatei. Prüfe die Vollbildansicht und ob du die FileBird-Ordner noch brauchst.',
            'Current WordPress content including drafts and templates, text, HTML and block widgets and common custom-field references. Excludes trash, revisions, theme code and third-party tables. SmartBeaver preserves the lightbox for media file links. Check full-screen viewing and whether you still need FileBird folders.')); ?></p></details>
    </section>
    <?php
}

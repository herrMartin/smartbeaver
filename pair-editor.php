<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('init',static function(){
    wp_register_script('smartbeaver-pair-editor',sb_asset_url('pair-editor.js'),['media-editor'],sb_version(),true);
    wp_register_style('smartbeaver-pair-editor',sb_asset_url('pair-editor.css'),[],sb_version());
},5);

add_action('admin_enqueue_scripts',static function(){
    if(!wp_script_is('smartbeaver-ps-curate','enqueued')||sb_in_media_settings())return;
    wp_enqueue_media();
    wp_enqueue_script('smartbeaver-pair-editor');
    wp_enqueue_style('smartbeaver-pair-editor');
});

// Gutenberg can render the block in a separate editor canvas.
add_action('enqueue_block_assets',static function(){
    if(is_admin())wp_enqueue_style('smartbeaver-pair-editor');
});

// Keep unfinished pairs editable. A zero is an empty slot, never a request for the current post.
function sb_picture_pairs(): array {
    $stored=get_option('smartbeaver_ps_picture_pairs',[]);
    $pairs=[];
    foreach(is_array($stored)?$stored:[] as $pair){
        if(!is_array($pair))continue;
        $pairs[]=[
            'left'=>is_int($pair['left']??null)?max(0,$pair['left']):0,
            'right'=>is_int($pair['right']??null)?max(0,$pair['right']):0,
            'title'=>is_string($pair['title']??null)?$pair['title']:'',
        ];
    }
    return $pairs;
}

function sb_pairs_revision(array $pairs): string {
    return hash('sha256',serialize($pairs));
}

function sb_pair_photo_available(int $id): bool {
    return $id>0&&sb_media_displayable($id)&&wp_attachment_is_image($id)&&get_post_status($id)!=='trash'&&current_user_can('read_post',$id);
}

function sb_pairs_decode(string $json){
    // Decode rows as objects so a broken request such as {} cannot clear the list.
    $rows=json_decode($json,false,8);
    $invalid=new \WP_Error('invalid',sb_i('Bitte prüfe die Bilderpaare.','Please check the photo pairs.',__('Please check the photo pairs.','smartbeaver')));
    if(!is_array($rows))return $invalid;
    $pairs=$ids=[];
    foreach($rows as $row){
        if(!is_object($row)||!is_string($row->title??null))return $invalid;
        foreach(['left','right'] as $side){
            $id=$row->$side??null;
            if(!is_int($id)||$id<0)return $invalid;
            if($id)$ids[$id]=$id;
        }
        $pairs[]=['left'=>$row->left,'right'=>$row->right,'title'=>sanitize_text_field($row->title)];
    }
    sb_prime_photos(array_values($ids));
    foreach($ids as $id){
        if(!sb_pair_photo_available($id)){
            return new \WP_Error('missing',sprintf(sb_i('Foto #%d ist nicht verfügbar. Bitte ersetze es.','Photo #%d is unavailable. Please replace it.'),$id));
        }
    }
    return $pairs;
}

add_action('admin_post_smartbeaver_ps_pairs',static function(){
    if(!current_user_can('manage_options'))wp_die(esc_html(sb_text('Keine Berechtigung.')),'',['response'=>403]);
    check_admin_referer('smartbeaver_ps_pairs');
    $previous=sb_picture_pairs();
    if(sb_post_text($_POST,'revision')!==sb_pairs_revision($previous)){
        wp_die(esc_html(sb_i('Die Bilderpaare wurden inzwischen geändert. Bitte lade die Seite neu.','The photo pairs have changed. Please reload the page.',__('The photo pairs have changed. Please reload the page.','smartbeaver'))),'',['response'=>409]);
    }
    $pairs=sb_pairs_decode(is_string($_POST['pairs']??null)?(filter_var(wp_unslash($_POST['pairs']),FILTER_CALLBACK,['options'=>__NAMESPACE__.'\\sb_transport_text'])?:''):'');
    if(is_wp_error($pairs))wp_die(esc_html($pairs->get_error_message()),'',['response'=>400]);
    if($pairs!==$previous){
        if(!update_option('smartbeaver_ps_picture_pairs',$pairs,false)&&sb_picture_pairs()!==$pairs){
            wp_die(esc_html(sb_text('Speichern fehlgeschlagen. Bitte neu laden.')),'',['response'=>500]);
        }
        if(isset(pages()['home']))clean_post_cache(pages()['home']);
        sb_clear_cache();
    }
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&pairs_saved=1#pairs'),['revision'=>sb_pairs_revision($pairs)]);
});

// Only suggest the original starter photographs if all six are already on this homepage.
function sb_pairs_examples(array $home): array {
    $samples=[];
    foreach($home as $id){
        $file=get_attached_file($id,true);
        if(!$file||!preg_match('/^(?:smartbeaver-)?sample-(0[124569])(?:-[0-9]+)?\.webp$/D',basename($file),$match))continue;
        $source=__DIR__.'/sample-'.$match[1].'.webp';
        if(!wp_is_stream($file)&&is_readable($file)&&is_readable($source)&&hash_file('sha256',$file)===hash_file('sha256',$source)){
            $samples[(int)$match[1]]=$id;
        }
    }
    if(count($samples)!==6)return [];
    return [
        ['left'=>$samples[4],'right'=>$samples[6],'title'=>sb_i('In Bewegung','In motion',__('In motion','smartbeaver'))],
        ['left'=>$samples[1],'right'=>$samples[9],'title'=>sb_i('Im Wind','In the wind',__('In the wind','smartbeaver'))],
        ['left'=>$samples[2],'right'=>$samples[5],'title'=>sb_i('Feine Linien','Fine lines',__('Fine lines','smartbeaver'))],
    ];
}

function sb_pairs_panel(){
    $pairs=sb_picture_pairs();
    $home=array_values(wp_parse_id_list(gallery_ids('home')));
    $ids=array_unique(array_filter(array_merge($home,array_column($pairs,'left'),array_column($pairs,'right'))));
    sb_prime_photos($ids);
    $previews=[];
    foreach($ids as $id){
        if(!sb_pair_photo_available($id))continue;
        $url=wp_get_attachment_image_url($id,'medium');
        if($url)$previews[$id]=esc_url_raw($url);
    }
    $home=array_values(array_intersect($home,array_keys($previews)));
    $examples=$pairs?[]:sb_pairs_examples($home);
    ?>
    <p><a href="#photos">← <?php echo esc_html(sb_i('Galerien & Reihenfolge','Galleries & order',__('Galleries & order','smartbeaver'))); ?></a></p>
    <h2 class="sb-pairs-heading">
        <svg viewBox="0 0 96 48" width="48" height="24" fill="currentColor" aria-hidden="true"><path d="M6 4h35v34H6zM6 42h24v3H6z"/><path opacity=".55" d="M45 4h45v34H45zM34 42h10v3H34z"/></svg>
        <?php echo esc_html(sb_i('Bilderpaare','Picture pairs',__('Picture pairs','smartbeaver'))); ?>
    </h2>
    <p><?php echo esc_html(sb_i('Wähle für jedes Paar ein linkes und ein rechtes Foto. Die Startgalerie bleibt unverändert. Im Layout „Bilderpaare“ erscheinen nur vollständige Paare.','Choose a left and a right photo for each pair. The homepage gallery stays unchanged. Only complete pairs appear in the Photo pairs layout.',__('Choose a left and a right photo for each pair. The homepage gallery stays unchanged. Only complete pairs appear in the Photo pairs layout.','smartbeaver'))); ?></p>
    <form method="post" id="sb-pairs" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="smartbeaver_ps_pairs">
        <?php wp_nonce_field('smartbeaver_ps_pairs'); ?>
        <input type="hidden" name="revision" value="<?php echo esc_attr(sb_pairs_revision($pairs)); ?>">
        <input type="hidden" name="pairs" value="<?php echo esc_attr(wp_json_encode($pairs,JSON_HEX_AMP)); ?>">
        <?php if(sb_admin_query_flag('pairs_saved')): ?>
            <p role="status" data-pairs-saved><?php echo esc_html(sb_i('Bilderpaare gespeichert.','Photo pairs saved.',__('Photo pairs saved.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <div data-pair-editor data-home="<?php echo esc_attr(wp_json_encode($home)); ?>"
            data-examples="<?php echo esc_attr(wp_json_encode($examples,JSON_HEX_AMP)); ?>"
            data-previews="<?php echo esc_attr(wp_json_encode($previews,JSON_HEX_AMP)); ?>">
            <noscript><?php echo esc_html(sb_i('Bitte aktiviere JavaScript, um Bilderpaare zu bearbeiten.','Enable JavaScript to edit photo pairs.',__('Enable JavaScript to edit photo pairs.','smartbeaver'))); ?></noscript>
        </div>
        <div class="sb-save">
            <a href="#grid"><?php echo esc_html(sb_i('Zu den Vollbildlayouts','Go to fullscreen layouts',__('Go to fullscreen layouts','smartbeaver'))); ?></a>
            <button type="submit" class="button button-primary"><?php echo esc_html(sb_i('Bilderpaare speichern','Save photo pairs',__('Save photo pairs','smartbeaver'))); ?></button>
        </div>
    </form>
    <?php
}

<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_SERIES_FULLSCREEN = '_smartbeaver_ps_series_fullscreen';

function sb_valid_series_views(string $first,string $second): bool {
    $layouts=sb_home_layout_names('en');
    // An explicit choice keeps incomplete requests from disabling the switch.
    return isset($layouts[$first])&&($second==='none'||($first!==$second&&isset($layouts[$second])));
}

function sb_series_display(int $id): array {
    $value=get_post_meta($id,SB_SERIES_FULLSCREEN,true);
    if(is_array($value)&&isset($value['enabled'],$value['primary'],$value['secondary'])
        &&is_bool($value['enabled'])&&is_string($value['primary'])&&is_string($value['secondary'])
        &&sb_valid_series_views($value['primary'],$value['secondary']))return $value;
    return ['enabled'=>false,'primary'=>'clean','secondary'=>'table'];
}

function sb_series_has_gallery(int $id): bool {
    // Older series can still render the automatic gallery. Respect a deliberately removed block.
    return !get_post_meta($id,SB_SERIES_PLACED,true)||has_block(SB_SERIES_BLOCK,$id);
}

function sb_series_screens(string $key): array {
    if(!str_starts_with($key,'series-')||!($id=pages()[$key]??0))return [];
    $value=sb_series_display($id);
    if(!$value['enabled']||!gallery_ids($key)||!sb_series_has_gallery($id))return [];
    return $value['secondary']==='none'?[$value['primary']]:[$value['primary'],$value['secondary']];
}

function sb_series_display_revision(array $value): string {
    return hash('sha256',serialize($value));
}

function sb_store_series_display(int $id,string $enabled,string $primary,string $secondary,string $revision){
    if(!$id||!current_user_can('manage_options')||!current_user_can('edit_post',$id)
        ||!str_starts_with(role($id),'series-')||get_post_status($id)==='trash'){
        return new \WP_Error('access',sb_i('Du kannst diese Serie nicht bearbeiten.','You cannot edit this series.',__('You cannot edit this series.','smartbeaver')),403);
    }
    if(!in_array($enabled,['0','1'],true)||!sb_valid_series_views($primary,$secondary)){
        return new \WP_Error('layout',sb_i('Wähle ein Hauptlayout und bei Bedarf ein anderes zweites Layout.','Choose a primary layout and, optionally, a different secondary layout.',__('Choose a primary layout and, optionally, a different secondary layout.','smartbeaver')),400);
    }
    $current=sb_series_display($id);
    $next=['enabled'=>$enabled==='1','primary'=>$primary,'secondary'=>$secondary];
    if($next!==$current){
        $conflict=new \WP_Error('stale',sb_i('Das Layout hat sich geändert. Lade die Seite neu.','The layout changed. Please reload this page.',__('The layout changed. Please reload this page.','smartbeaver')),409);
        if($revision!==sb_series_display_revision($current))return $conflict;
        $stored=get_post_meta($id,SB_SERIES_FULLSCREEN,true);
        $saved=metadata_exists('post',$id,SB_SERIES_FULLSCREEN)
            ?update_post_meta($id,SB_SERIES_FULLSCREEN,$next,$stored)
            :add_post_meta($id,SB_SERIES_FULLSCREEN,$next,true);
        if(!$saved&&sb_series_display($id)!==$next)return $conflict;
        clean_post_cache($id);
        sb_clear_cache();
    }
    return ['revision'=>sb_series_display_revision($next)];
}

add_action('wp_ajax_smartbeaver_ps_series_display',static function(){
    $id=absint($_POST['id']??0);
    check_ajax_referer('smartbeaver_ps_series_display_'.$id,'nonce');
    $result=sb_store_series_display($id,sb_post_text($_POST,'enabled'),sb_post_text($_POST,'primary'),sb_post_text($_POST,'secondary'),sb_post_text($_POST,'revision'));
    if(is_wp_error($result))wp_send_json_error($result->get_error_message(),$result->get_error_data());
    wp_send_json_success($result);
});

function sb_fullscreen_choices(array $value,string $title,bool $home=false): void {
    $layouts=sb_home_layout_names(sb_languages()['admin']);
    ?>
    <div class="sb-view-choices">
    <?php foreach(['primary'=>sb_i('Primär · beim Öffnen','Primary · on opening',__('Primary · on opening','smartbeaver')),'secondary'=>sb_i('Sekundär · optional','Secondary · optional',__('Secondary · optional','smartbeaver'))] as $slot=>$label): ?>
        <?php if($slot==='secondary'): $swap=sb_i('Layouts tauschen','Swap layouts',__('Swap layouts','smartbeaver')); ?>
        <button type="button" class="sb-view-swap" title="<?php echo esc_attr($swap); ?>" aria-label="<?php echo esc_attr($swap.' · '.$title); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h17l-4-4M21 16H4l4 4"/></svg></button>
        <?php endif; ?>
        <label><?php echo esc_html($label); ?>
            <span><svg viewBox="0 0 96 48" aria-hidden="true" fill="currentColor"></svg>
            <select <?php if($home)echo 'name="grid_home_'.esc_attr($slot).'"'; ?> data-slot="<?php echo esc_attr($slot); ?>" aria-label="<?php echo esc_attr($label.' · '.$title); ?>">
            <?php if($slot==='secondary'): ?>
                <option value="none" <?php selected($value[$slot],'none'); ?>><?php echo esc_html(sb_i('Kein zweites Layout','No second layout',__('No second layout','smartbeaver'))); ?></option>
            <?php endif; ?>
            <?php foreach($layouts as $name=>$text): ?>
                <option value="<?php echo esc_attr($name); ?>" <?php selected($value[$slot],$name); ?>><?php echo esc_html($text); ?></option>
            <?php endforeach; ?>
            </select></span>
        </label>
    <?php endforeach; ?>
    </div>
    <?php
}

// One component and a single post meta record, shared by Portfolio and Website.
function sb_series_display_control(int $id,int $count): void {
    $value=sb_series_display($id);
    $title=get_the_title($id);
    $uid=wp_unique_id('sb-view-');
    $has_gallery=sb_series_has_gallery($id);
    ?>
    <div class="sb-series-view" data-series-view="<?php echo esc_attr($id); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('smartbeaver_ps_series_display_'.$id)); ?>" data-revision="<?php echo esc_attr(sb_series_display_revision($value)); ?>">
        <div class="sb-view-head">
            <button type="button" class="sb-view-toggle" role="switch" aria-checked="<?php echo $value['enabled']?'true':'false'; ?>" aria-controls="<?php echo esc_attr($uid); ?>" aria-label="<?php echo esc_attr(sb_i('Vollbild','Full screen',__('Full screen','smartbeaver')).' · '.$title); ?>"><span aria-hidden="true"></span><?php echo esc_html(sb_i('Vollbild','Full screen',__('Full screen','smartbeaver'))); ?></button>
            <span class="sb-view-status" role="status" aria-live="polite"></span>
        </div>
        <div class="sb-view-options" id="<?php echo esc_attr($uid); ?>" <?php if(!$value['enabled'])echo 'hidden'; ?>>
            <?php sb_fullscreen_choices($value,$title); ?>
            <p data-view-single-hint <?php if($value['secondary']!=='none')echo 'hidden'; ?>><?php echo esc_html(sb_i('Die Serie erscheint ohne Layoutschalter.','The series displays without a layout switch.',__('The series displays without a layout switch.','smartbeaver'))); ?></p>
            <?php if(!$has_gallery): ?>
                <p><?php echo esc_html(sb_i('Füge im WordPress-Editor den Block „SmartBeaver-Seriengalerie“ wieder ein, damit das Layout erscheint.','Restore the SmartBeaver Series Gallery block in WordPress to display this layout.',__('Restore the SmartBeaver Series Gallery block in WordPress to display this layout.','smartbeaver'))); ?></p>
            <?php elseif(!$count): ?>
                <p><?php echo esc_html(sb_i('Das Layout wird sichtbar, sobald du Fotos auswählst.','The layout appears once you choose photos.',__('The layout appears once you choose photos.','smartbeaver'))); ?></p>
            <?php else: ?>
                <p data-view-pair-hint hidden><?php echo esc_html(sb_i('Je zwei aufeinanderfolgende Fotos bilden ein Paar. Ein letztes einzelnes Foto steht für sich.','Consecutive photos form pairs. An unpaired last photo appears on its own.',__('Consecutive photos form pairs. An unpaired last photo appears on its own.','smartbeaver'))); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function sb_series_pair_panel(array $views,array $ids): string {
    if(!in_array('pairs',$views,true))return '';
    $ids=wp_parse_id_list($ids);
    sb_prime_photos($ids);
    $ids=array_values(array_filter($ids,__NAMESPACE__.'\\sb_pair_image_available'));
    $pairs=[];
    $title=get_the_title(get_queried_object_id());
    foreach(array_chunk($ids,2) as $group){
        $pairs[]=['left'=>$group[0],'right'=>$group[1]??0,'title'=>$title];
    }
    $view=sb_pair_view($pairs,false,true);
    if($view==='')return '';
    return '<div data-sb-home-pairs'.($views[0]==='pairs'?'':' hidden').'>'.$view.'</div>';
}

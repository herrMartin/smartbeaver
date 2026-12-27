<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

add_action('init',static function(){
    wp_register_script(BASE.'-layout-icons',sb_asset_url('layout-icons.js'),[],sb_version(),true);
},5);

// Older sites store one free layout and the position of Clean Up in separate options.
// Keep that behaviour (including device overrides) until the editor chooses new views.
function sb_home_views(?array $grid=null): array {
    $grid??=get_option('smartbeaver_ps_grid',[]);
    $first=$grid['grid_home_primary']??null;
    $second=$grid['grid_home_secondary']??null;
    if(is_string($first)&&is_string($second)&&sb_valid_series_views($first,$second))return [$first,$second];
    $style=$grid['grid_home_style']??'table';
    if(!is_string($style)||$style==='clean'||!isset(sb_home_layout_names('en')[$style]))$style='table';
    return sb_buttons()['start']==='clean'?['clean',$style]:[$style,'clean'];
}

function sb_home_layout_settings(array $grid,string $first,string $second): array {
    $grid['grid_home_primary']=$first;
    $grid['grid_home_secondary']=$second;
    // Keep an equivalent free layout available to older presets and the image sizing code.
    $grid['grid_home_style']=$first!=='clean'?$first:($second!=='none'?$second:($grid['grid_home_style']??'table'));
    return $grid;
}

function sb_home_screens(): array {
    $grid=get_option('smartbeaver_ps_grid',[]);
    if(!isset($grid['grid_home_primary'],$grid['grid_home_secondary']))return [];
    $views=array_values(array_diff(sb_home_views($grid),['none']));
    if(!in_array('pairs',$views,true))return $views;
    if(!sb_studio_preview()){
        $complete=false;
        foreach(sb_picture_pairs() as $pair){
            if($pair['left']&&$pair['right']&&sb_pair_image_available($pair['left'])&&sb_pair_image_available($pair['right'])){
                $complete=true;
                break;
            }
        }
        if(!$complete)return array_values(array_diff($views,['pairs']))?:['clean'];
    }
    return gallery_ids('home')?$views:['pairs'];
}

function sb_home_uses_pairs(): bool {
    return in_array('pairs',sb_home_views(),true)||sb_studio_preview();
}

function sb_home_pairs_open(): bool {
    $views=sb_home_views();
    return in_array('pairs',$views,true)&&($views[0]==='pairs'||!gallery_ids('home'))&&sb_picture_pairs()!==[];
}

function sb_home_pair_panel(): string {
    if(!sb_home_uses_pairs())return '';
    $open=sb_home_pairs_open();
    $view=sb_pair_view(sb_picture_pairs(),true,false,$open);
    if($view===''&&sb_studio_preview()){
        $view='<p class="sb-empty-preview">'.esc_html(sb_i('Lege unter „Galerien & Reihenfolge → Bilderpaare bearbeiten“ zuerst ein Paar aus zwei Fotos an.','Add two photos to your first pair under Galleries & order → Edit picture pairs.',__('Add two photos to your first pair under Galleries & order → Edit picture pairs.','smartbeaver'))).'</p>';
    }
    if($view==='')return '';
    return '<div data-sb-home-pairs'.($open?'':' hidden').'>'.$view.'</div>';
}

// Each demo is a normal WordPress menu link. No duplicate pages or global setting writes.
function sb_layout_demo_links(): array {
    $id=pages()['home']??0;
    $home=$id?get_post($id):null;
    if(!$home||$home->post_password!==''||!is_post_publicly_viewable($home))return [];
    $href=get_permalink($home);
    if(!$href)return [];
    $items=[];
    foreach(sb_home_layout_names(sb_languages()['site']) as $layout=>$name){
        $items[$layout]=['label'=>$name,'url'=>add_query_arg('smartbeaver_sb_layout',$layout,$href)];
    }
    return ['id'=>(int)$id,'home'=>$href,'items'=>$items];
}

function sb_public_layout_link(string $href): bool {
    if($href==='')return false;
    foreach(sb_active_menus() as $menu){
        $groups=sb_menu_tree($menu,true);
        $queue=[0];$visited=[];
        while($queue){
            $parent=array_pop($queue);
            if(isset($visited[$parent]))continue;
            $visited[$parent]=true;
            foreach($groups[$parent]??[] as $item){
                if($item->type==='custom'&&$item->url===$href)return true;
                $queue[]=(int)$item->ID;
            }
        }
    }
    return false;
}

function sb_demo_link_key(string $url): string {
    if(!str_contains($url,'smartbeaver_sb_layout='))return '';
    foreach(sb_layout_demo_links()['items']??[] as $name=>$item){
        if($item['url']===$url)return $name;
    }
    return '';
}

add_action('template_redirect',static function(){
    $choice=sb_admin_query_text('smartbeaver_sb_layout');
    if($choice===''||!is_singular('page')||is_preview()||sb_studio_preview()
        ||get_queried_object_id()!==(int)(pages()['home']??0)||post_password_required())return;
    $links=sb_layout_demo_links();
    $href=$links['items'][$choice]['url']??'';
    // Unpublished work in the pairs editor is not made public by guessing a parameter.
    if(!$href||!sb_public_layout_link($href))return;
    sb_skip_page_cache();
    add_filter('option_smartbeaver_ps_grid', $override=static function($saved)use($choice){
        $grid=(array)$saved;
        // A public demo link explicitly requests a layout, without changing the saved selection.
        if(isset($grid['grid_home_primary'],$grid['grid_home_secondary'])){
            [$first,$second]=sb_home_views($grid);
            $next=$second==='none'||$choice===$first?$second:$first;
            $grid=sb_home_layout_settings($grid,$choice,$next);
        }
        if($choice!=='clean')$grid['grid_home_style']=$choice;
        $mobile=in_array($choice,['table','offset'],true)?$choice:'auto';
        $grid['grid_home_phone']=$grid['grid_home_tablet']=$mobile;
        return $grid;
    });
    add_filter('default_option_smartbeaver_ps_grid',$override);
    add_filter('option_smartbeaver_ps_buttons',$opening=static fn($saved)=>['start'=>$choice==='clean'?'clean':'shuffle']+(array)$saved);
    add_filter('default_option_smartbeaver_ps_buttons',$opening);
    add_filter('document_title_parts',static function($parts)use($links,$choice){
        $parts['title']=$links['items'][$choice]['label'].' · '.get_bloginfo('name');
        return $parts;
    });
},3);

function sb_enqueue_embedded_layout(): void {
    wp_enqueue_style(BASE.'-layout-view',sb_asset_url('layout-view.css'),[],sb_version());
    // studio.js publishes its geometry helpers but mounts its page controls only on #hs-site.
    if(!wp_script_is(BASE,'registered'))wp_register_script(BASE,sb_frontend_script('studio'),[],sb_portfolio_asset_version(),true);
    wp_enqueue_script(BASE.'-series-inline',sb_asset_url('series-inline.js'),[],sb_version(),true);
    wp_enqueue_script(BASE.'-layout-view',sb_frontend_script('layout-view'),[BASE,BASE.'-series-inline'],sb_version(),true);
}

function sb_embedded_layout(string $layout,array $ids,array $texts=[],array $custom=[],int $post_id=0): string {
    if(!in_array($layout,['clean','table','offset','line','exhibition'],true))return '';
    $ids=array_values(array_filter(wp_parse_id_list($ids)));
    sb_prime_photos($ids);
    $photos='';
    $de=sb_de();
    $grid=$custom+get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $background=sb_block_background($custom['grid_home_background']??'');
    $layouts=sb_home_layout_names(sb_languages()['site']);
    $series=($custom['grid_home_mode']??'home')==='series';
    if($series){
        $layout='clean';
        $grid['grid_home_files']=$custom['grid_home_files']??$grid['grid_files'];
        $grid['grid_home_clean_photo_format']='original';
    }
    $secondary=$custom['grid_home_secondary']??'none';
    if($series||$secondary===$layout||$secondary==='pairs'||!isset($layouts[$secondary]))$secondary='none';
    $name=$series?($de?'Fotoserie':'Photo series'):$layouts[$layout];
    $formats=sb_clean_formats($grid['grid_home_clean_formats']);
    $format=$layout==='clean'&&$secondary==='none'&&$grid['grid_home_clean_photo_format']==='original'
        ?'original':sb_home_default_format($grid['grid_home_default_format'],$formats);
    $widths=['clean'=>40,'table'=>42,'offset'=>48,'line'=>60,'exhibition'=>80];
    $sizes='(max-width: 600px) 96vw, '.max($widths[$layout],$widths[$secondary]??0).'vw';
    $props=$series?sb_inline_series_options($grid,$custom,$post_id):['mode'=>'home','secondary'=>$secondary];
    if($series){
        $size=static fn($device)=>ceil(100/max(1,$props['cols_'.$device])).'vw';
        $sizes='(max-width: 700px) '.$size('mobile').', (max-width: 1024px) '.$size('tablet').', '.$size('desktop');
    }
    $count=0;
    $phone_limit=(int)sb_mobile_settings()['preview_width'];
    foreach($ids as $id){
        if(!sb_pair_image_available($id))continue;
        $title=trim(wp_strip_all_tags((string)wp_get_attachment_caption($id),true));
        if(is_string($texts[$id]['caption']??null))$title=wp_strip_all_tags($texts[$id]['caption'],true);
        $alt=sb_gallery_photo_alt($id,$title?:($de?'Foto ':'Photo ').($count+1));
        if(is_string($texts[$id]['alt']??null))$alt=$texts[$id]['alt'];
        $files=$grid['grid_home_files'];
        $image=$files!=='auto'?sb_source_image($id,[explode(',',$files),'auto, '.$sizes],$alt,'lazy',false):'';
        if(!$image)$image=sb_grid_image($id,['alt'=>$alt,'sizes'=>$sizes,'loading'=>'lazy','decoding'=>'async']);
        if(!$image)continue;
        $image=sb_mobile_preview($image,$phone_limit);
        $focus=get_post_meta($id,'_smartbeaver_ps_focus',true);
        $style='';
        if(is_array($focus)&&is_numeric($focus[0]??null)&&is_numeric($focus[1]??null)){
            $style=' style="--sbl-x:'.max(0,min(100,(int)$focus[0])).'%;--sbl-y:'.max(0,min(100,(int)$focus[1])).'%"';
        }
        $frame=$format==='auto'?sb_nearest_home_format($id,$formats):$format;
        if(preg_match('/^([1-9]\d*):([1-9]\d*)$/D',$frame,$parts))$style.=' data-ratio="'.esc_attr($parts[1]/$parts[2]).'"';
        $photos.='<a class="sbl-photo" href="'.esc_url(sb_full($id),['http','https']).'"'.$style
            .' data-label="'.esc_attr($title).'" aria-label="'.esc_attr($de?$alt.' vergrößern':'Enlarge '.$alt).'">'.$image.'</a>';
        $count++;
    }
    if(!$count)return '';
    sb_enqueue_embedded_layout();
    foreach(['phone','tablet','density','tabletdensity','tabletwidth','tabletgap','tablettilt','mobile','phonegap','phonetilt'] as $setting)$props[$setting]=$grid['grid_home_'.$setting];
    foreach(['scale','gap','tilt','sag','rows','print','space','mat','clean_max_rows'] as $setting)$props[$setting]=(int)$grid['grid_home_'.$setting];
    foreach(['clean_scroll','clean_down_layout','clean_right_layout','clean_photo_format','wall','edge','legend','clip'] as $setting)$props[$setting]=(string)$grid['grid_home_'.$setting];
    $prev=$de?'Zurück':'Previous';
    $next=$de?'Weiter':'Next';
    ob_start(); ?>
    <section class="sb-photo-layout" aria-label="<?php echo esc_attr($name); ?>" data-sbl-layout="<?php echo esc_attr($layout); ?>" data-options="<?php echo esc_attr(wp_json_encode($props)); ?>" style="--sb-cord:<?php echo esc_attr(sanitize_hex_color($grid['grid_home_cord'])?:'#817d75'); ?>">
        <?php if($secondary!=='none'): ?>
            <div class="sbl-switch" hidden role="group" aria-label="<?php echo esc_attr($de?'Ansicht wechseln':'Switch view'); ?>">
                <?php foreach([$layout,$secondary] as $view): ?>
                    <button type="button" data-sbl-view="<?php echo esc_attr($view); ?>" aria-pressed="<?php echo $view===$layout?'true':'false'; ?>"><?php echo esc_html($layouts[$view]); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="sbl-track"<?php if($background!==''): ?> style="background:<?php echo esc_attr($background); ?>"<?php endif; ?>><?php echo wp_kses_post($photos); ?></div>
        <div class="sbl-controls" hidden>
            <button type="button" aria-label="<?php echo esc_attr($prev); ?>" data-pan="-1">←</button>
            <button type="button" aria-label="<?php echo esc_attr($next); ?>" data-pan="1">→</button>
        </div>
        <dialog class="sbl-lightbox" aria-label="<?php echo esc_attr($de?'Foto im Vollbild':'Full-screen photo'); ?>">
            <img alt="">
            <button type="button" data-dismiss aria-label="<?php echo esc_attr($de?'Schließen':'Close'); ?>" autofocus>×</button>
            <?php if($count>1||!empty($props['viewer_series'])): ?>
                <button type="button" data-step="-1" aria-label="<?php echo esc_attr($prev); ?>">←</button>
                <button type="button" data-step="1" aria-label="<?php echo esc_attr($next); ?>">→</button>
            <?php endif; ?>
            <output aria-live="polite"></output>
        </dialog>
    </section>
    <?php return ob_get_clean();
}

add_action('wp_enqueue_scripts',static function(){
    if(!is_singular()||post_password_required())return;
    $post=get_queried_object();
    if(!$post instanceof \WP_Post||!has_block('smartbeaver/portfolio-layout',$post))return;
    // Register styles before wp_head, including sites using classic themes.
    $visit=static function($blocks)use(&$visit){
        foreach($blocks as $block){
            if($block['blockName']==='smartbeaver/portfolio-layout'){
                if(($block['attrs']['photoLayout']??'')==='pairs')sb_enqueue_pair_view();
                else sb_enqueue_embedded_layout();
            }
            if($block['innerBlocks'])$visit($block['innerBlocks']);
        }
    };
    $visit(parse_blocks($post->post_content));
});

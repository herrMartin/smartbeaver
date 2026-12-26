<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_enqueue_pair_view(): void {
    $handle=BASE.'-pair-view';
    wp_enqueue_style($handle,plugins_url('pair-view.css',__FILE__),[],sb_version());
    wp_enqueue_script($handle,plugins_url('pair-view.js',__FILE__),[],sb_version(),true);
}

function sb_pair_image_available(int $id): bool {
    if($id<1)return false;
    $image=get_post($id);
    if(!$image||$image->post_type!=='attachment'||$image->post_password!==''
        ||!in_array($image->post_status,['inherit','publish'],true)||!sb_media_displayable($id)||!wp_attachment_is_image($id))return false;

    // WordPress can resolve an inherited status to publish even for missing or trashed parents.
    $preview=false;
    if($image->post_parent){
        $parent=get_post($image->post_parent);
        if(!$parent||$parent->ID===$id||$parent->post_password!=='')return false;
        if($parent->post_status!=='publish'||!is_post_publicly_viewable($parent)){
            $preview=in_array($parent->post_status,['draft','pending','future','private'],true)
                &&is_preview()&&get_queried_object_id()===$parent->ID
                &&current_user_can('edit_post',$parent->ID)&&current_user_can('read_post',$id);
            if(!$preview)return false;
        }
    }
    return ($preview||get_post_status($image)==='publish')&&esc_url_raw(sb_full($id)?:'',['http','https'])!=='';
}

function sb_pair_heading(string $title): string {
    $space=strrpos($title,' ');
    if($space===false)return esc_html($title);
    return esc_html(substr($title,0,$space)).' <em>'.esc_html(substr($title,$space+1)).'</em>';
}

function sb_pair_view(array $pairs, bool $home=false, bool $series=false, bool $visible=true,?string $files=null, string $background=''): string {
    $items=$ids=[];
    foreach($pairs as $pair){
        if(!is_array($pair))continue;
        $left=$pair['left']??0;
        $right=$pair['right']??0;
        if(!is_int($left)||!is_int($right)||$left<1||($right<1&&!($series&&$right===0)))continue;
        $title=is_string($pair['title']??null)?trim(wp_strip_all_tags($pair['title'],true)):'';
        $items[]=[$left,$right,$title];
        $ids[]=$left;
        if($right)$ids[]=$right;
    }
    if(!$items)return '';
    sb_prime_photos($ids);
    $parents=[];
    foreach(array_unique($ids) as $id){
        $parent=get_post($id)->post_parent??0;
        if($parent)$parents[]=$parent;
    }
    if($parents)_prime_post_caches(array_unique($parents),false,false);

    $de=sb_de();
    $label=$series&&count($ids)===1?($de?'Fotografie':'Photograph'):($de?'Bildpaar':'Photo pair');
    $settings=sb_source_settings($home?'home':'series',$sizes,null,count($ids));
    if($files!==null)$settings=$files==='auto'?null:[explode(',',$files),'100vw'];
    $valid=$slides=[];
    foreach($items as [$left,$right,$title]){
        if(!($valid[$left]??=sb_pair_image_available($left))||($right&&!($valid[$right]??=sb_pair_image_available($right))))continue;
        $i=count($slides);
        if($title==='')$title=$label.' '.sprintf('%02d',$i+1);
        $photos='';
        foreach(array_filter([$left,$right]) as $side=>$id){
            $name=trim(wp_strip_all_tags(get_post_field('post_title',$id,'raw'),true));
            if($name==='')$name=trim(wp_strip_all_tags((string)wp_get_attachment_caption($id),true));
            if($name==='')$name=($de?'Foto ':'Photo ').sprintf('%02d',$i*2+$side+1);
            $alt=sb_gallery_photo_alt($id,$name);
            $sizes='(max-width: 550px) 100vw, 65vw';
            // Slot zero sets fetchpriority=high. Reserve that hint for the homepage hero.
            $slot=$i*2+$side+($home?0:1);
            $img=sb_gallery_image($id,$settings,$sizes,$alt,$slot,$home&&$visible?2:0);
            if(!$img&&$files!==null)$img=sb_gallery_image($id,null,$sizes,$alt,$slot,0);
            if(!$img)continue 2;
            $focus=get_post_meta($id,'_ps_focus',true);
            $style='';
            if(is_array($focus)&&is_numeric($focus[0]??null)&&is_numeric($focus[1]??null)){
                $x=max(0,min(100,(int)$focus[0]));
                $y=max(0,min(100,(int)$focus[1]));
                $style=' style="--sb-fx:'.$x.'%;--sb-fy:'.$y.'%"';
            }
            $action=$de?$alt.' vergrößern':'Enlarge '.$alt;
            $photos.='<a class="bp-photo" href="'.esc_url(sb_full($id),['http','https']).'" data-name="'.esc_attr($name).'" aria-label="'.esc_attr($action).'"'.$style.'>'
                .$img.'<span class="bp-zoom"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M5 11v8h8M11 5h8v8"/></svg></span></a>';
        }
        $slides[]='<div class="bp-pair" data-title="'.esc_attr($title).'"'.($i?' hidden':'').'>'.$photos.'</div>';
        if(!$i)$first=$title;
    }
    if(!$slides)return '';
    sb_enqueue_pair_view();
    $count=count($slides);
    $heading=$home?'h1':'h2';
    $back=$de?'Zum Bildpaar':'Back to pair';
    if($background!=='')$background=sb_block_background($background);
    ob_start();
    ?>
    <section class="sb-pair-view" lang="<?php echo $de?'de':'en'; ?>" aria-label="<?php echo $de?'Bilderpaare':'Photo pairs'; ?>">
        <div class="bp-stage"<?php if($background!==''): ?> style="background:<?php echo esc_attr($background); ?>"<?php endif; ?>>
            <?php
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped attachment markup from the gallery renderer above.
            echo implode('',$slides);
            ?>
            <button type="button" class="bp-single" hidden aria-label="<?php echo esc_attr($back); ?>"></button>
            <div class="bp-index" hidden></div>
        </div>
        <div class="bp-caption" data-view="pair">
            <div class="bp-copy" aria-live="polite" aria-atomic="true">
                <div class="bp-overline"><?php echo esc_html($label.sprintf(' 01 / %02d',$count)); ?></div>
                <<?php echo $heading; ?> class="bp-title"><?php echo sb_pair_heading($first); ?></<?php echo $heading; ?>>
            </div>
            <div class="bp-tools" hidden>
                <button class="bp-text" type="button">
                    <svg class="bp-gridicon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 5h8v14H2zM14 5h8v14h-8zM5 2h14"/></svg>
                    <svg class="bp-closeicon" hidden viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M5 19 19 5"/></svg>
                    <span><?php echo $de?'Alle Paare':'All pairs'; ?></span>
                </button>
                <button class="bp-round bp-prev" type="button" aria-label="<?php echo $de?'Vorheriges Bildpaar':'Previous pair'; ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12H3m7-7-7 7 7 7"/></svg></button>
                <button class="bp-round bp-next" type="button" aria-label="<?php echo $de?'Nächstes Bildpaar':'Next pair'; ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18m-7-7 7 7-7 7"/></svg></button>
            </div>
        </div>
    </section>
    <?php
    return trim(ob_get_clean());
}

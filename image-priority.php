<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_VERTICAL_PRINTS=[
    [1.18,-.03,-.12,-.87],[.79,.09,.04,.68],[1.08,-.05,-.10,-.31],
    [1.24,.03,-.17,.95],[.94,.04,.03,-.58],[.82,-.14,-.12,.24],
    [1.15,.12,-.02,-.96],[.91,-.12,-.16,.52],[1.23,.05,-.13,-.23],
    [.77,.10,.08,.82],[1.08,-.07,-.09,.39],[1.19,.08,-.13,-.66],
];

// Match the vertical print dimensions used by Studio on a typical phone at first paint.
function sb_mobile_priority_index($ratios,$grid){
    $count=count($ratios);
    if($count<2)return 0;
    $free=$grid['grid_home_phone']==='table';
    $columns=min($count,max(2,min(5,(int)$grid['grid_home_density'])));
    $gap=(float)$grid['grid_home_phonegap']/100;
    $tilt=(float)$grid['grid_home_phonetilt'];
    $pad=2.8;
    $pitch=(100-2*$pad)/$columns;
    $gutter=$pitch*.078*$gap;
    $bottom=19000/max(50,(int)$grid['grid_home_mobile']);
    $cursors=[];
    for($lane=0;$lane<$columns;$lane++)$cursors[]=$pad+$lane*$pitch*($free?.17:.28);
    $previousTop=0;
    $winner=0;
    $largest=0;
    foreach($ratios as $index=>$aspect){
        [$size,,$space,$turn]=SB_VERTICAL_PRINTS[$index%count(SB_VERTICAL_PRINTS)];
        $lane=$index<$columns?$index:array_search(min($cursors),$cursors,true);
        $top=max($cursors[$lane],$previousTop+$pitch*.035);
        if($top>=$bottom)break;
        $previousTop=$top;
        $rad=deg2rad($turn*$tilt*($free?1:.72));
        $cos=cos($rad);
        $sin=abs(sin($rad));
        $bleed=$free?$pitch*.18:0;
        $span=min(100-$pad,$pad+($lane+1)*$pitch+$bleed)-max($pad,$pad+$lane*$pitch-$bleed);
        $target=$free?$pitch*($size+.16*(1-$gap)):$pitch-$gutter;
        $width=min(min($target,$span)/($cos+$sin/$aspect),$aspect*$pitch*2);
        $height=$width/$aspect;
        $boxWidth=$width*$cos+$height*$sin;
        $boxHeight=$height*$cos+$width*$sin;
        $visible=$boxWidth*min($boxHeight,$bottom-$top);
        if($visible>$largest){$largest=$visible;$winner=$index;}
        $spacing=$free?$pitch*($space+.24*($gap-1)):$gutter;
        $cursors[$lane]=$top+$boxHeight+max(-$boxHeight*.18,$spacing);
    }
    return $winner;
}

function sb_mobile_priority_hint($cards,$grid){
    if(count($cards)<2)return '';
    $ratios=array_column($cards,'ratio');
    $index=sb_mobile_priority_index($ratios,$grid);
    if(!$index)return '';
    $image=$cards[$index]['tag'];
    $src=esc_url($image->get_attribute('src')??'');
    if(!$src)return '';
    $srcset=$image->get_attribute('srcset');
    $sizes=preg_replace('/^auto\s*,\s*/i','',(string)$image->get_attribute('sizes'));
    $responsive=$srcset&&$sizes?' imagesrcset="'.esc_attr($srcset).'" imagesizes="'.esc_attr($sizes).'"':'';
    return '<link rel="preload" as="image" fetchpriority="high" media="(max-width: 700px)"'.($responsive?:' href="'.$src.'"').'>';
}

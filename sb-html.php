<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Restrict inline graphics to the built-in geometric primitives. No references,
// scripting, event attributes, foreign objects or external resources.
function sb_icon_html(): array {
    $paint=['fill'=>true,'stroke'=>true,'stroke-width'=>true,'stroke-linecap'=>true,'stroke-linejoin'=>true];
    return [
        'svg'=>$paint+array_fill_keys(['class','style','width','height','viewbox','focusable','aria-hidden','hidden'],true),
        'path'=>$paint+['d'=>true],
        'rect'=>$paint+array_fill_keys(['x','y','width','height','rx','ry'],true),
        'circle'=>$paint+['cx'=>true,'cy'=>true,'r'=>true],
    ];
}
function sb_menu_html(): array {
    $base=array_fill_keys(['class','style','data-*','aria-label','aria-hidden','title','hidden'],true);
    return sb_icon_html()+[
        'a'=>$base+array_fill_keys(['href','target','rel','aria-current'],true),
        'ul'=>$base,'li'=>$base,'span'=>$base,
        'img'=>$base+array_fill_keys(['src','alt','width','height','decoding'],true),
    ];
}
function sb_gallery_html(): array {
    $html=sb_menu_html();
    $base=array_fill_keys(['class','id','style','lang','role','data-*','aria-label','aria-live','aria-atomic','aria-haspopup','aria-hidden','hidden','tabindex'],true);
    foreach(['section','div','span','h1','h2','em','summary','strong','p','br','figure','figcaption','picture'] as $tag)$html[$tag]=$base;
    $html['details']=$base+['name'=>true,'open'=>true];
    $html['button']=$base+['type'=>true,'disabled'=>true,'title'=>true,'aria-expanded'=>true,'aria-pressed'=>true];
    $html['img']+=array_fill_keys(['loading','srcset','sizes','fetchpriority','crossorigin','referrerpolicy','itemprop','role','id'],true);
    $html['source']=$base+array_fill_keys(['src','srcset','sizes','type','media','width','height'],true);
    $html['link']=array_fill_keys(['href','as','media','fetchpriority','imagesrcset','imagesizes'],true)+['rel'=>['values'=>['preload'],'required'=>true]];
    return $html;
}
function sb_form_html(): array {
    $html=sb_icon_html()+wp_kses_allowed_html('post');
    $field=array_fill_keys(['class','style','name','id','hidden','role','title','data-*','aria-label','aria-labelledby','aria-describedby','aria-required','aria-invalid','aria-live','aria-hidden','tabindex','disabled','required','autocomplete','readonly','placeholder','minlength','maxlength','form'],true);
    $html['form']=$field+array_fill_keys(['action','method','enctype','novalidate','accept-charset','target'],true);
    $html['input']=$field+array_fill_keys(['type','value','size','checked','multiple','accept','min','max','step','pattern','inputmode','list','autofocus'],true);
    $html['textarea']=$field+['rows'=>true,'cols'=>true];
    $html['button']=$field+['type'=>true,'value'=>true];
    $html['label']=$field+['for'=>true];
    $html['select']=$field+['multiple'=>true,'size'=>true];
    $html['option']=$field+['value'=>true,'selected'=>true,'label'=>true];
    $html['optgroup']=$field+['label'=>true];
    $html['fieldset']=$html['legend']=$field;
    return $html;
}

<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;
require_once __DIR__.'/menu-visuals.php';

// Only wp_navigation posts belong to this editor. Never expand a ref or edit a template.
function sb_block_access(int $id){
    $type=get_post_type_object('wp_navigation');
    if($type&&current_user_can('edit_theme_options')){
        if(!$id&&current_user_can($type->cap->create_posts)&&current_user_can($type->cap->publish_posts))return null;
        $post=$id>0?get_post($id):null;
        if($post&&$post->post_type==='wp_navigation'&&current_user_can('edit_post',$id)
            &&in_array($post->post_status,['publish','draft','pending','private','future'],true))return $post;
    }
    return new \WP_Error('smartbeaver_sb_block_access',sb_i('Dieses Blockmenü kann nicht bearbeitet werden.','You cannot edit this block menu.',__('You cannot edit this block menu.','smartbeaver')));
}

function sb_block_revision($post){
    return hash('sha256',serialize([$post->ID,$post->post_status,$post->post_name,$post->post_title,
        $post->post_modified_gmt,$post->post_content]));
}

function sb_block_invalid(){
    return new \WP_Error('smartbeaver_sb_block_invalid',sb_i('Bitte die Einträge und Ziele des Blockmenüs prüfen.','Please check the block menu items and their destinations.',__('Please check the block menu items and their destinations.','smartbeaver')));
}

// Walk the spans already identified by parse_blocks(). Retain the original bytes of opaque
// subtrees and the JSON object/array distinction (the PHP block parser turns {} into []).
function sb_block_spans(&$block,$source,&$offset,$depth=0){
    if($depth>128)return false;
    $start=$offset;
    if($block['blockName']===null){
        $offset+=strlen($block['innerHTML']);
    }else{
        $end=strpos($source,'-->',$offset);
        if($end===false||substr($source,$offset,4)!=='<!--'||!is_array($block['attrs']))return false;
        $open=substr($source,$offset,$end-$offset);
        $offset=$end+3;
        if($block['attrs']){
            $first=strpos($open,'{');
            $last=strrpos($open,'}');
            if($first===false||$last===false)return false;
            $attrs=json_decode(substr($open,$first,$last-$first+1));
            if(!is_object($attrs))return false;
            $block['originalAttrs']=(array)$attrs;
        }
        $index=0;
        foreach($block['innerContent'] as $chunk){
            if(is_string($chunk))$offset+=strlen($chunk);
            elseif(!sb_block_spans($block['innerBlocks'][$index++],$source,$offset,$depth+1))return false;
        }
        if(!str_ends_with(rtrim($open),'/')){
            $end=strpos($source,'-->',$offset);
            if($end===false||!preg_match('~^<!--\s+/wp:([^\s]+)\s*$~',substr($source,$offset,$end-$offset),$match)
                ||$block['blockName']!==(str_contains($match[1],'/')?$match[1]:'core/'.$match[1]))return false;
            $offset=$end+3;
        }
    }
    $block['span']=[$start,$offset-$start];
    return true;
}

function sb_block_index($block,$parent,&$items,&$nodes){
    $key='b'.(count($items)+1);
    $name=$block['blockName'];
    $a=$block['attrs'];
    $locked=!in_array($name,['core/navigation-link','core/navigation-submenu'],true)
        ||trim($block['innerHTML'])!==''||isset($a['ref'])||!empty($a['metadata']['bindings'])||!empty($a['templateLock'])
        ||!empty($a['lock']['move'])||!empty($a['lock']['remove'])
        ||!is_string($a['label']??'')||!is_string($a['url']??'');
    $row=['key'=>$key,'parent'=>$parent,'kind'=>'other','objectId'=>0,'label'=>'','url'=>'','blank'=>false,'hidden'=>false];
    if($locked){
        $type=$name?\WP_Block_Type_Registry::get_instance()->get_registered($name):null;
        $row['typeLabel']=sb_i('Geschützter Block','Protected block',__('Protected block','smartbeaver'));
        $row['label']=$type->title??$name??'HTML';
        $row['locked']=$row['fixed']=true;
    }else{
        $row+=sb_menu_visual_read($a['metadata'][SB_MENU_VISUAL_BLOCK]??'');
        $row['label']=html_entity_decode(wp_strip_all_tags($a['label']??''),ENT_QUOTES|ENT_HTML5,'UTF-8');
        $row['url']=$a['url']??'';
        $row['blank']=!empty($a['opensInNewTab']);
        $kind=$a['kind']??'';
        $type=$a['type']??'';
        if(is_numeric($a['id']??null)&&($kind==='post-type'||($kind===''&&in_array($type,['post','page'],true)))){
            $row['kind']='post';
            $row['objectId']=(int)$a['id'];
            $object=is_string($type)?get_post_type_object($type):null;
            $row['typeLabel']=$object->labels->singular_name??sb_i('Verknüpfter Inhalt','Linked content',__('Linked content','smartbeaver'));
        }elseif(empty($a['id'])&&in_array($kind,['','custom'],true)&&in_array($type,['','custom'],true)){
            $row['kind']=$row['url']===''?'group':'custom';
            $row['typeLabel']=$row['kind']==='group'?sb_i('Gruppe','Group',__('Group','smartbeaver')):sb_i('Individueller Link','Custom link',__('Custom link','smartbeaver'));
        }else{
            $row['typeLabel']=sb_i('WordPress-Link','WordPress link',__('WordPress link','smartbeaver'));
        }
    }
    $items[]=$row;
    $nodes[$key]=$block;
    if(!$locked)foreach($block['innerBlocks'] as $child)sb_block_index($child,$key,$items,$nodes);
}

function sb_block_snapshot($post,&$nodes){
    $nodes=[''=>['blockName'=>null,'attrs'=>[],'innerBlocks'=>[],'innerContent'=>[]]];
    $items=[];
    $offset=0;
    $source=$post->post_content??'';
    foreach(parse_blocks($source) as $block){
        if(!sb_block_spans($block,$source,$offset))return sb_block_invalid();
        if($block['blockName']===null&&trim($block['innerHTML'])===''){
            $nodes['']['innerContent'][]=$block['innerHTML'];
            continue;
        }
        $nodes['']['innerContent'][]=null;
        sb_block_index($block,'',$items,$nodes);
    }
    if($offset!==strlen($source))return sb_block_invalid();
    return ['id'=>$post->ID??0,'name'=>$post->post_title??'','revision'=>$post?sb_block_revision($post):'','items'=>$items];
}

function sb_block_read(int $id){
    $post=sb_block_access($id);
    return is_wp_error($post)?$post:sb_block_snapshot($post,$nodes);
}

// Only fields exposed by the editor may change. IDs, post types, bindings, rich labels
// and all other native attributes come from the server-side block, never from the client.
function sb_block_edit($row,$old,$node){
    $kind=$row['kind'];
    if(!empty($row['hidden']))return sb_block_invalid();
    $visual=sb_menu_visual_edit($row,$old);
    if(is_wp_error($visual))return $visual;
    if($old){
        if($old['objectId']!==$row['objectId'])return sb_block_invalid();
        if(!empty($old['locked'])){
            foreach(['parent','label','url','kind','blank'] as $field)if($old[$field]!==$row[$field])return sb_block_invalid();
            return $node;
        }
        if(in_array($old['kind'],['post','other'],true)){
            if($kind!==$old['kind']||$row['url']!==$old['url'])return sb_block_invalid();
        }elseif(!in_array($kind,['custom','group'],true))return sb_block_invalid();
    }else{
        $node=['blockName'=>'core/navigation-link','attrs'=>[],'innerBlocks'=>[],'innerContent'=>[]];
        if($kind==='post'){
            $target=$row['objectId']>0?get_post($row['objectId']):null;
            $type=$target?get_post_type_object($target->post_type):null;
            if(!$type||!$type->show_in_nav_menus||!is_post_type_viewable($type)||$target->post_status!=='publish'
                ||!current_user_can('read_post',$target->ID)||!($url=get_permalink($target)))return sb_block_invalid();
            $node['attrs']=['kind'=>'post-type','type'=>$target->post_type,'id'=>$target->ID,'url'=>$url];
        }elseif(in_array($kind,['group','custom'],true)&&!$row['objectId']){
            $node['attrs']=['kind'=>'custom','type'=>'custom'];
        }else return sb_block_invalid();
    }
    $attrs=$node['originalAttrs']??$node['attrs'];
    if($visual!==($old['visual']??'')){
        $metadata=$attrs['metadata']??new \stdClass();
        if(!is_object($metadata))return sb_block_invalid();
        $metadata=clone $metadata;
        if($visual==='')unset($metadata->{SB_MENU_VISUAL_BLOCK});
        else $metadata->{SB_MENU_VISUAL_BLOCK}=$visual;
        if(get_object_vars($metadata))$attrs['metadata']=$metadata;
        else unset($attrs['metadata']);
    }
    if(!$old||$row['label']!==$old['label']){
        $label=trim($row['label']);
        if(empty($label)||wp_strip_all_tags($label,true)!==$label)return sb_block_invalid();
        $attrs['label']=esc_html($label);
    }
    if(!$old||$row['blank']!==$old['blank'])$attrs['opensInNewTab']=$row['blank'];
    if($kind==='group'&&$row['url']!=='')return sb_block_invalid();
    if(in_array($kind,['custom','group'],true)&&(!$old||$row['url']!==$old['url']||$kind!==$old['kind'])){
        if($kind==='group')unset($attrs['url']);
        elseif(!sb_tree_url($row['url'])||$row['url']==='')return sb_block_invalid();
        else $attrs['url']=$row['url'];
    }
    if(!$old||$attrs!==($node['originalAttrs']??$node['attrs'])||($row['parent']==='')!==($old['parent']===''))unset($node['span']);
    $node['attrs']=$attrs;
    return $node;
}

function sb_block_children(&$node,$children){
    $node['innerBlocks']=$children;
    // Keep existing whitespace in place when only the order changed.
    if(count(array_keys($node['innerContent'],null,true))===count($children))return;
    $node['innerContent']=[];
    foreach($children as $index=>$child){
        if($index)$node['innerContent'][]="\n\n";
        $node['innerContent'][]=null;
    }
}

function sb_block_content($source,$nodes,$items,$data){
    $old=array_column($items,null,'key');
    $before=$children=[];
    foreach($items as $item)$before[$item['parent']][]=$item['key'];
    $rows=[];
    foreach($data['items'] as $row){
        $key=$row['key'];
        $parent=$row['parent'];
        if(isset($rows[$key])||(!isset($old[$key])&&!preg_match('/^n[0-9]+$/D',$key))
            ||($parent!==''&&(!isset($rows[$parent])||!empty($old[$parent]['locked']))))return sb_block_invalid();
        $node=sb_block_edit($row,$old[$key]??null,$nodes[$key]??null);
        if(is_wp_error($node))return $node;
        $rows[$key]=$row;
        $nodes[$key]=$node;
        $children[$parent][]=$key;
    }
    // A truncated payload must never delete anything. Every omission requires an explicit removal.
    $removed=array_diff_key($old,$rows);
    $remove=$data['remove']??[];
    if(count($removed)!==count($remove)||array_diff(array_keys($removed),$remove))return sb_block_invalid();
    foreach($removed as $item)if(!empty($item['locked']))return sb_block_invalid();
    // Editable siblings may pass a protected block. Protected siblings keep their relative order.
    $fixed=[];
    foreach($old as $key=>$item)if(!empty($item['fixed']))$fixed[$item['parent']][]=$key;
    foreach($fixed as $parent=>$keys)if(array_values(array_intersect($children[$parent],$keys))!==$keys)return sb_block_invalid();

    // Parents precede children in the request. Rebuild bottom up so unchanged subtrees
    // (including plugin blocks, synced patterns and their children) can pass through verbatim.
    $dirty=[];
    foreach(array_reverse($rows,true) as $key=>$row){
        $node=$nodes[$key];
        $parent=$row['parent'];
        if(isset($node['span'])&&!isset($dirty[$key])&&($before[$key]??[])===($children[$key]??[])){
            $raw=substr($source,...$node['span']);
            $nodes[$key]=['blockName'=>null,'attrs'=>[],'innerContent'=>[$raw],'innerBlocks'=>[]];
            continue;
        }
        $dirty[$parent]=true;
        $submenu=!empty($children[$key])||$row['kind']==='group';
        $node['blockName']=$submenu?'core/navigation-submenu':'core/navigation-link';
        unset($node['attrs'][$submenu?'isTopLevelLink':'isTopLevelItem']);
        $node['attrs'][$submenu?'isTopLevelItem':'isTopLevelLink']=$parent==='';
        if(!$submenu)unset($node['attrs']['isParentSubmenu']);
        sb_block_children($node,array_map(static fn($k)=>$nodes[$k],$children[$key]??[]));
        $nodes[$key]=$node;
    }
    if(!isset($dirty[''])&&($children['']??[])===($before['']??[]))return $source;
    sb_block_children($nodes[''],array_map(static fn($k)=>$nodes[$k],$children['']??[]));
    return serialize_blocks([$nodes['']]);
}

function sb_block_save(int $id,array $data){
    $post=sb_block_access($id);
    if(is_wp_error($post))return $post;
    $state=sb_block_snapshot($post,$nodes);
    if(is_wp_error($state))return $state;
    $conflict=new \WP_Error('smartbeaver_sb_block_conflict',sb_i('Das Blockmenü wurde inzwischen geändert. Bitte neu laden.','The block menu changed elsewhere. Please reload.',__('The block menu changed elsewhere. Please reload.','smartbeaver')));
    if(($data['revision']??null)!==$state['revision'])return $conflict;
    $content=sb_block_content($post->post_content??'',$nodes,$state['items'],$data);
    if(is_wp_error($content))return $content;
    if($id){
        if(!function_exists('wp_check_post_lock'))require_once ABSPATH.'wp-admin/includes/post.php';
        $locked=new \WP_Error('smartbeaver_sb_block_lock',sb_i('Jemand bearbeitet dieses Blockmenü. Versuche es später erneut.','Someone is editing this block menu. Try again later.',__('Someone is editing this block menu. Try again later.','smartbeaver')));
        if(wp_check_post_lock($id))return $locked;
        if($post->post_content===$content)return $state;
        // A newly created navigation may have no prior revision yet.
        $revision=wp_save_post_revision($id);
        if(is_wp_error($revision))return $revision;
        wp_cache_delete($id,'posts');
        wp_cache_delete($id,'post_meta');
        $latest=sb_block_access($id);
        if(is_wp_error($latest)||sb_block_revision($latest)!==$state['revision'])return $conflict;
        if(wp_check_post_lock($id))return $locked;
        $fields=['ID'=>$id,'post_content'=>$content];
    }else{
        $name=trim($data['name']??'');
        if($name===''||sanitize_text_field($name)!==$name||$content==='')return sb_block_invalid();
        $fields=['post_type'=>'wp_navigation','post_title'=>$name,'post_status'=>'publish','post_content'=>$content];
    }

    // Let core run its content filters. Abort before the write if sanitization would strip
    // data from an existing block, e.g. for a user without unfiltered_html on multisite.
    $guard=static function($empty,$candidate)use($id,$content){
        if($candidate['post_type']!=='wp_navigation'||(int)($candidate['ID']??0)!==$id)return $empty;
        return $empty||wp_unslash($candidate['post_content'])!==$content;
    };
    add_filter('wp_insert_post_empty_content',$guard,PHP_INT_MAX,2);
    try{
        $saved=$id?wp_update_post(wp_slash($fields),true):wp_insert_post(wp_slash($fields),true);
    }finally{
        remove_filter('wp_insert_post_empty_content',$guard,PHP_INT_MAX);
    }
    if(is_wp_error($saved)||!$saved||get_post_field('post_content',$saved,'raw')!==$content){
        return new \WP_Error('smartbeaver_sb_block_save',sb_i('WordPress konnte das Blockmenü nicht unverändert speichern. Bitte die aktuelle Fassung prüfen.','WordPress could not save the block menu as supplied. Please review the current version.',__('WordPress could not save the block menu as supplied. Please review the current version.','smartbeaver')));
    }
    return sb_block_read($saved);
}
